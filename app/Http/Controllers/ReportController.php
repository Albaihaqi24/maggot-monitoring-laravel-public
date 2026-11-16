<?php

namespace App\Http\Controllers;

use App\Models\BiomassLog;
use App\Models\Expense;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\IssueReport;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\WasteIntakeLog;
use App\Services\FinanceService;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function finance(Request $request, FinanceService $service): StreamedResponse
    {
        Gate::authorize('manage');
        abort_unless($service->available(), 503, 'Fitur keuangan belum tersedia.');
        $input = $request->validate(['month' => 'required|date_format:Y-m']);
        [$from, $until] = Clock::month($input['month']);

        return response()->streamDownload(function () use ($from, $until): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['jenis', 'waktu_utc', 'referensi_penjualan', 'batch', 'produk', 'pembeli', 'kontak', 'jumlah_kg', 'harga_rp_kg', 'nilai_penjualan_rp', 'pembayaran_rp', 'biaya_rp', 'metode_atau_kategori', 'keterangan'], ',', '"', '');
            $write = function (array $row) use ($stream): void {
                $safe = array_map(function (mixed $value): string {
                    $text = (string) ($value ?? '');

                    return preg_match('/^[\s]*[=+@-]/', $text) ? "'".$text : $text;
                }, $row);
                fputcsv($stream, $safe, ',', '"', '');
            };
            foreach (Sale::query()->with('harvest.batch')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->lazyById(500) as $sale) {
                $write(['penjualan', $sale->occurred_at->utc()->toIso8601String(), $sale->reference(), $sale->harvest->batch->code, $sale->product, $sale->buyer_name, $sale->buyer_contact, $sale->quantity_kg, $sale->unit_price, $sale->total, '', '', '', $sale->description]);
            }
            foreach (SalePayment::query()->with('sale.harvest.batch')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->lazyById(500) as $payment) {
                $sale = $payment->sale;
                $write(['pembayaran', $payment->occurred_at->utc()->toIso8601String(), $sale->reference(), $sale->harvest->batch->code, $sale->product, $sale->buyer_name, $sale->buyer_contact, '', '', '', $payment->amount, '', $payment->method, $payment->description]);
            }
            foreach (Expense::query()->with('batch')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->lazyById(500) as $expense) {
                $write(['biaya', $expense->occurred_at->utc()->toIso8601String(), '', $expense->batch?->code, '', '', '', '', '', '', '', $expense->amount, $expense->category, $expense->description]);
            }
            fclose($stream);
        }, 'keuangan-'.$input['month'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('manage');
        $dates = $request->validate(['from' => 'required|date_format:Y-m-d', 'until' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $from = Clock::utc($dates['from'].'T00:00');
        $until = Clock::utc($dates['until'].'T00:00')->addDay();

        return response()->streamDownload(function () use ($from, $until): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['jenis', 'waktu_utc', 'batch_id', 'petugas_id', 'kg', 'maggot_kg', 'kasgot_kg', 'harga_maggot_rp_kg', 'harga_kasgot_rp_kg', 'keterangan'], ',', '"', '');
            foreach (['sampah' => WasteIntakeLog::class, 'pakan' => FeedingLog::class, 'biomassa' => BiomassLog::class, 'panen' => HarvestLog::class, 'masalah' => IssueReport::class] as $kind => $model) {
                foreach ($model::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->lazyById(500) as $record) {
                    $note = $record->type ?? $record->description ?? '';
                    $row = [$kind, $record->occurred_at->utc()->toIso8601String(), $record->batch_id ?? '', $record->user_id ?? '', $record->weight_kg ?? '',
                        $record->maggot_kg ?? '', $record->kasgot_kg ?? '', $record->maggot_price ?? '', $record->kasgot_price ?? '',
                        preg_match('/^[\s]*[=+@-]/', $note) ? "'".$note : $note];
                    fputcsv($stream, $row, ',', '"', '');
                }
            }
            fclose($stream);
        }, 'maggot-'.$dates['from'].'-'.$dates['until'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
