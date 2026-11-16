<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\HarvestLog;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Support\Clock;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public const CATEGORIES = ['pakan', 'transport', 'upah', 'listrik', 'perawatan', 'pajak', 'lainnya'];

    public function __construct(private AuditService $audit) {}

    public function available(): bool
    {
        return Schema::hasTable('sales') && Schema::hasTable('sale_payments') && Schema::hasTable('expenses');
    }

    public function record(User $actor, string $kind, array $input, string $requestId): Model
    {
        Gate::forUser($actor)->authorize('manage');
        abort_unless($this->available(), 503, 'Fitur keuangan belum tersedia.');
        Validator::make(['request_id' => $requestId], ['request_id' => 'required|uuid'])->validate();
        foreach (['quantity_kg', 'unit_price', 'amount'] as $key) {
            if (isset($input[$key]) && is_scalar($input[$key])) {
                $input[$key] = str_replace(',', '.', trim((string) $input[$key]));
            }
        }
        $money = ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:1000000000000000'];
        $rules = match ($kind) {
            'sale' => [
                'harvest_log_id' => 'required|integer|exists:harvest_logs,id',
                'product' => ['required', Rule::in(['maggot', 'kasgot'])],
                'buyer_name' => 'required|string|max:160', 'buyer_contact' => 'nullable|string|max:160',
                'quantity_kg' => 'required|numeric|decimal:0,3|min:0.001|max:1000000',
                'unit_price' => 'required|numeric|decimal:0,2|min:0.01|max:1000000000',
            ],
            'payment' => ['sale_id' => 'required|integer|exists:sales,id', 'amount' => $money, 'method' => ['required', Rule::in(['cash', 'transfer', 'other'])]],
            'expense' => ['batch_id' => 'nullable|integer|exists:batches,id', 'amount' => $money, 'category' => ['required', Rule::in(self::CATEGORIES)]],
            default => throw ValidationException::withMessages(['kind' => 'Jenis catatan keuangan tidak valid.']),
        };
        $data = Validator::make($input, $rules + [
            'occurred_at' => 'required|date_format:Y-m-d\TH:i',
            'description' => ($kind === 'expense' ? 'required' : 'nullable').'|string|max:1000',
        ])->validate();
        $occurred = Clock::utc($data['occurred_at']);
        if ($occurred->year < 2000 || $occurred->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['occurred_at' => 'Tanggal harus antara tahun 2000 dan waktu sekarang.']);
        }
        $data['occurred_at'] = $occurred->format('Y-m-d H:i:s');
        $data['description'] = trim($data['description'] ?? '');
        foreach (['harvest_log_id', 'sale_id', 'batch_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] ? (int) $data[$key] : null;
            }
        }
        foreach (['amount', 'unit_price', 'quantity_kg'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = bcadd($data[$key], '0', $key === 'quantity_kg' ? 3 : 2);
            }
        }
        if ($kind === 'sale') {
            $data['buyer_name'] = trim($data['buyer_name']);
            $data['buyer_contact'] = trim($data['buyer_contact'] ?? '');
            if ($data['buyer_name'] === '') {
                throw ValidationException::withMessages(['buyer_name' => 'Nama pembeli wajib diisi.']);
            }
        }
        if ($kind === 'expense' && $data['description'] === '') {
            throw ValidationException::withMessages(['description' => 'Keterangan biaya wajib diisi.']);
        }
        ksort($data);
        $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $model = match ($kind) {
            'sale' => Sale::class, 'payment' => SalePayment::class, 'expense' => Expense::class
        };

        return DB::transaction(function () use ($actor, $kind, $data, $requestId, $fingerprint, $model, $occurred): Model {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('manage');
            $previous = $model::query()->where('request_id', $requestId)->first();
            if ($previous) {
                if ($previous->user_id !== $actor->id || ! hash_equals($previous->payload_hash, $fingerprint)) {
                    throw ValidationException::withMessages(['request_id' => 'Permintaan sudah dipakai dengan data berbeda.']);
                }

                return $previous;
            }
            if ($kind === 'sale') {
                $harvest = HarvestLog::query()->lockForUpdate()->findOrFail($data['harvest_log_id']);
                if ($occurred->lt($harvest->occurred_at)) {
                    throw ValidationException::withMessages(['occurred_at' => 'Penjualan tidak boleh mendahului panen.']);
                }
                $sold = Decimal::sum($harvest->sales()->where('product', $data['product'])->lockForUpdate()->pluck('quantity_kg'));
                $stock = bcsub((string) $harvest->{$data['product'].'_kg'}, $sold, 3);
                if (bccomp($data['quantity_kg'], $stock, 3) > 0) {
                    throw ValidationException::withMessages(['quantity_kg' => 'Jumlah terjual melebihi sisa hasil panen.']);
                }
                $data['total'] = Decimal::saleTotal($data['quantity_kg'], $data['unit_price']);
                if (bccomp($data['total'], '0', 2) <= 0) {
                    throw ValidationException::withMessages(['unit_price' => 'Nilai penjualan setelah pembulatan minimal Rp 0,01.']);
                }
            }
            if ($kind === 'payment') {
                $sale = Sale::query()->lockForUpdate()->findOrFail($data['sale_id']);
                if ($occurred->lt($sale->occurred_at)) {
                    throw ValidationException::withMessages(['occurred_at' => 'Pembayaran tidak boleh mendahului penjualan.']);
                }
                $balance = bcsub($sale->total, Decimal::sum($sale->payments()->lockForUpdate()->pluck('amount'), 2), 2);
                if (bccomp($data['amount'], $balance, 2) > 0) {
                    throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi sisa tagihan.']);
                }
            }
            $record = $model::query()->create($data + ['user_id' => $actor->id, 'request_id' => $requestId, 'payload_hash' => $fingerprint]);
            $this->audit->record($actor, $kind.'.recorded', $record);

            return $record;
        }, 3);
    }

    public function summary(User $actor, string $month): array
    {
        Gate::forUser($actor)->authorize('manage');
        Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->validate();
        [$from, $until] = Clock::month($month);
        $sales = (string) Sale::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->sum('total');
        $paid = (string) SalePayment::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->sum('amount');
        $expenses = (string) Expense::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->sum('amount');

        return [
            'sales' => $sales, 'paid' => $paid, 'expenses' => $expenses,
            'profit' => bcsub($sales, $expenses, 2), 'cash' => bcsub($paid, $expenses, 2),
            'receivables' => bcsub((string) Sale::query()->sum('total'), (string) SalePayment::query()->sum('amount'), 2),
        ];
    }
}
