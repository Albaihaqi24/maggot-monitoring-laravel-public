<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Expense;
use App\Models\HarvestLog;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\FinanceService;
use App\Support\Clock;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Finance extends Component
{
    use WithPagination;

    public string $month = '';

    public string $tab = 'sale';

    public array $sale = [];

    public array $payment = [];

    public array $expense = [];

    #[Locked]
    public array $requestIds = [];

    public function mount(): void
    {
        Gate::authorize('manage');
        $this->month = Clock::localNow()->format('Y-m');
        foreach (['sale', 'payment', 'expense'] as $kind) {
            $this->resetForm($kind);
        }
    }

    public function resetForm(string $kind): void
    {
        Gate::authorize('manage');
        abort_unless(in_array($kind, ['sale', 'payment', 'expense'], true), 422);
        $this->{$kind} = match ($kind) {
            'sale' => ['harvest_log_id' => '', 'product' => 'maggot', 'buyer_name' => '', 'buyer_contact' => '', 'quantity_kg' => '', 'unit_price' => ''],
            'payment' => ['sale_id' => '', 'amount' => '', 'method' => 'cash'],
            'expense' => ['batch_id' => '', 'amount' => '', 'category' => 'lainnya'],
        } + ['occurred_at' => Clock::inputNow(), 'description' => ''];
        $this->requestIds[$kind] = (string) Str::uuid();
        $this->resetValidation();
    }

    public function updatedMonth(): void
    {
        foreach (['salesPage', 'paymentsPage', 'expensesPage'] as $page) {
            $this->resetPage($page);
        }
    }

    public function save(string $kind, FinanceService $service): void
    {
        Gate::authorize('manage');
        abort_unless(in_array($kind, ['sale', 'payment', 'expense'], true), 422);
        $record = $service->record(auth()->user(), $kind, $this->{$kind}, $this->requestIds[$kind]);
        $this->month = $record->occurred_at->timezone(config('maggot.timezone'))->format('Y-m');
        $this->resetForm($kind);
        if ($kind === 'sale') {
            $this->payment['sale_id'] = (string) $record->id;
        }
        $this->updatedMonth();
        session()->flash('status', 'Catatan keuangan berhasil disimpan.');
    }

    public function render(): View
    {
        Gate::authorize('manage');
        $service = app(FinanceService::class);
        if (! $service->available()) {
            return view('livewire.finance', ['ready' => false]);
        }
        Validator::make(['month' => $this->month, 'tab' => $this->tab], [
            'month' => 'required|date_format:Y-m', 'tab' => 'required|in:sale,payment,expense',
        ])->validate();
        [$from, $until] = Clock::month($this->month);
        $preview = '0.00';
        $quantity = str_replace(',', '.', (string) ($this->sale['quantity_kg'] ?? ''));
        $price = str_replace(',', '.', (string) ($this->sale['unit_price'] ?? ''));
        if (preg_match('/^\d{1,7}(\.\d{1,3})?$/', $quantity) && preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price)) {
            $preview = Decimal::saleTotal($quantity, $price);
        }

        return view('livewire.finance', [
            'ready' => true, 'summary' => $service->summary(auth()->user(), $this->month), 'preview' => $preview,
            'harvests' => HarvestLog::query()->with('batch')
                ->withSum(['sales as sold_maggot_kg' => fn (Builder $query): Builder => $query->where('product', 'maggot')], 'quantity_kg')
                ->withSum(['sales as sold_kasgot_kg' => fn (Builder $query): Builder => $query->where('product', 'kasgot')], 'quantity_kg')
                ->orderByDesc('occurred_at')->get(),
            'unpaidSales' => Sale::query()->withSum('payments', 'amount')->latest('id')->get()
                ->filter(fn (Sale $sale): bool => bccomp($sale->total, (string) ($sale->payments_sum_amount ?? 0), 2) > 0),
            'sales' => Sale::query()->with('harvest.batch')->withSum('payments', 'amount')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->latest('occurred_at')->latest('id')->paginate(8, ['*'], 'salesPage'),
            'payments' => SalePayment::query()->with('sale')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->latest('occurred_at')->latest('id')->paginate(8, ['*'], 'paymentsPage'),
            'expenses' => Expense::query()->with('batch')->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->latest('occurred_at')->latest('id')->paginate(8, ['*'], 'expensesPage'),
            'batches' => Batch::query()->orderBy('code')->get(['id', 'code']),
        ]);
    }
}
