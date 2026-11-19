<?php

namespace Tests\Feature;

use App\Livewire\Finance;
use App\Models\HarvestLog;
use App\Models\Sale;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FinanceService;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-16T08:00:00Z'));
    }

    private function saleInput(HarvestLog $harvest, array $extra = []): array
    {
        return $extra + ['harvest_log_id' => $harvest->id, 'product' => 'maggot', 'buyer_name' => 'Pembeli A', 'quantity_kg' => '2.125', 'unit_price' => '12000.50', 'occurred_at' => Clock::inputNow(), 'description' => ''];
    }

    private function record(User $owner, string $kind, array $data, ?string $id = null): Model
    {
        return app(FinanceService::class)->record($owner, $kind, $data, $id ?? (string) Str::uuid());
    }

    public function test_sales_payments_expenses_profit_and_idempotency(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create(['maggot_kg' => '10', 'kasgot_kg' => '5']);
        $id = (string) Str::uuid();
        $input = $this->saleInput($harvest);
        $sale = $this->record($owner, 'sale', $input, $id);
        $this->assertSame('25501.06', $sale->total);
        $this->assertSame($sale->id, $this->record($owner, 'sale', $input, $id)->id);
        $payment = ['sale_id' => $sale->id, 'amount' => '10000', 'method' => 'cash', 'occurred_at' => Clock::inputNow()];
        $paymentId = (string) Str::uuid();
        $first = $this->record($owner, 'payment', $payment, $paymentId);
        $this->assertSame($first->id, $this->record($owner, 'payment', $payment, $paymentId)->id);
        $expense = ['batch_id' => '', 'category' => 'transport', 'amount' => '5000', 'description' => 'Ongkos kirim', 'occurred_at' => Clock::inputNow()];
        $expenseId = (string) Str::uuid();
        $cost = $this->record($owner, 'expense', $expense, $expenseId);
        $this->assertSame($cost->id, $this->record($owner, 'expense', $expense, $expenseId)->id);
        $summary = app(FinanceService::class)->summary($owner, '2026-11');
        $this->assertSame('20501.06', $summary['profit']);
        $this->assertSame('5000.00', $summary['cash']);
        $this->assertSame('15501.06', $summary['receivables']);
        $this->record($owner, 'payment', array_replace($payment, ['amount' => '15501.06']));
        $this->assertSame('0.00', app(FinanceService::class)->summary($owner, '2026-11')['receivables']);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_payments', 2);
        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseHas('activity_logs', ['action' => 'sale.recorded', 'entity_id' => $sale->id, 'user_id' => $owner->id]);
    }

    public function test_stock_is_separate_per_product_and_cannot_be_oversold(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create(['maggot_kg' => '3', 'kasgot_kg' => '5']);
        $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '3']));
        $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '5', 'product' => 'kasgot']));
        try {
            $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '0.001']));
            $this->fail('Stok habis harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity_kg', $exception->errors());
        }
        $this->assertDatabaseCount('sales', 2);
    }

    public function test_payment_cannot_exceed_balance_or_precede_sale(): void
    {
        $owner = User::factory()->owner()->create();
        $sale = $this->record($owner, 'sale', $this->saleInput(HarvestLog::factory()->create(), ['quantity_kg' => '1', 'unit_price' => '100']));
        $input = ['sale_id' => $sale->id, 'amount' => '40', 'method' => 'cash', 'occurred_at' => Clock::inputNow()];
        $this->record($owner, 'payment', $input);
        foreach ([['amount' => '61'], ['occurred_at' => '2026-11-15T12:00']] as $invalid) {
            try {
                $this->record($owner, 'payment', array_replace($input, $invalid));
                $this->fail('Pembayaran tidak valid harus ditolak.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('sale_payments', 1);
            }
        }
    }

    public function test_same_request_cannot_be_reused_with_changed_data(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create();
        $id = (string) Str::uuid();
        $this->record($owner, 'sale', $this->saleInput($harvest), $id);
        $this->expectException(ValidationException::class);
        $this->record($owner, 'sale', $this->saleInput($harvest, ['buyer_name' => 'Pembeli berbeda']), $id);
    }

    public static function invalidSales(): array
    {
        return [
            'zero weight' => [['quantity_kg' => '0']], 'negative price' => [['unit_price' => '-1']],
            'excess precision' => [['quantity_kg' => '1.2345']], 'tiny rounded total' => [['quantity_kg' => '0.001', 'unit_price' => '0.01']],
            'before harvest' => [['occurred_at' => '2026-11-15T08:00']], 'future date' => [['occurred_at' => '2026-11-17T08:00']],
            'bad product' => [['product' => 'unknown']], 'blank buyer' => [['buyer_name' => '   ']],
        ];
    }

    #[DataProvider('invalidSales')]
    public function test_invalid_sales_are_rejected(array $changes): void
    {
        $owner = User::factory()->owner()->create();
        $this->expectException(ValidationException::class);
        $this->record($owner, 'sale', $this->saleInput(HarvestLog::factory()->create(), $changes));
    }

    public function test_financial_periods_use_wib_and_cash_is_separate_from_sales(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create(['maggot_kg' => '10', 'occurred_at' => '2026-09-01 00:00:00']);
        $first = $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '1', 'unit_price' => '100', 'occurred_at' => '2026-10-01T00:00']));
        $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '1', 'unit_price' => '200', 'occurred_at' => '2026-10-31T23:59']));
        $this->record($owner, 'sale', $this->saleInput($harvest, ['quantity_kg' => '1', 'unit_price' => '300', 'occurred_at' => '2026-11-01T00:00']));
        $this->record($owner, 'payment', ['sale_id' => $first->id, 'amount' => '20', 'method' => 'transfer', 'occurred_at' => '2026-10-01T00:00']);
        $this->record($owner, 'payment', ['sale_id' => $first->id, 'amount' => '40', 'method' => 'transfer', 'occurred_at' => '2026-11-01T00:00']);
        $this->record($owner, 'expense', ['category' => 'upah', 'amount' => '10', 'description' => 'Upah', 'occurred_at' => '2026-10-31T23:59']);
        $october = app(FinanceService::class)->summary($owner, '2026-10');
        $this->assertSame(0, bccomp('300', $october['sales'], 2));
        $this->assertSame(0, bccomp('20', $october['paid'], 2));
        $this->assertSame('290.00', $october['profit']);
        $this->assertSame('10.00', $october['cash']);
        $this->assertSame('540.00', $october['receivables']);
    }

    public function test_finance_routes_and_livewire_are_owner_only(): void
    {
        $this->get('/finance')->assertRedirect(route('login'));
        $operator = User::factory()->active()->create();
        $this->actingAs($operator)->get('/finance')->assertRedirect(route('session.recover'));
        $this->actingAs($operator)->get('/finance.csv?month=2026-11')->assertRedirect(route('session.recover'));
        Livewire::actingAs($operator)->test(Finance::class)->assertForbidden();
        try {
            $this->record($operator, 'expense', ['amount' => '1']);
            $this->fail('Operator tidak boleh mencatat keuangan.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('expenses', 0);
        }
    }

    public function test_livewire_save_refresh_payment_expense_and_safe_export(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create();
        $component = Livewire::actingAs($owner)->test(Finance::class)
            ->set('sale', $this->saleInput($harvest, ['buyer_name' => '=SUM(1,2)', 'quantity_kg' => '1', 'unit_price' => '100']))
            ->call('save', 'sale')->assertHasNoErrors();
        $sale = Sale::query()->firstOrFail();
        $component->assertSee($sale->reference());
        $component->set('payment', ['sale_id' => (string) $sale->id, 'amount' => '100', 'method' => 'cash', 'occurred_at' => Clock::inputNow()])
            ->call('save', 'payment')->assertHasNoErrors()->assertSee('Lunas');
        $component->set('expense', ['category' => 'listrik', 'amount' => '20', 'description' => 'Biaya listrik', 'occurred_at' => Clock::inputNow()])
            ->call('save', 'expense')->assertHasNoErrors()->assertSee('Biaya listrik');
        $this->actingAs($owner)->get('/finance')->assertOk()->assertSee('Biaya listrik')->assertSee('Lunas');
        $response = $this->actingAs($owner)->get('/finance.csv?month=2026-11')->assertOk();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $response->streamedContent());
        rewind($stream);
        $headers = fgetcsv($stream, 0, ',', '"', '');
        $saleRow = fgetcsv($stream, 0, ',', '"', '');
        $this->assertCount(14, $headers);
        $this->assertSame("'=SUM(1,2)", $saleRow[5]);
        $this->assertSame('100.00', $saleRow[9]);
        fclose($stream);
    }

    public function test_revoked_owner_cannot_submit_existing_component(): void
    {
        $owner = User::factory()->owner()->create();
        $component = Livewire::actingAs($owner)->test(Finance::class);
        $owner->forceFill(['status' => 'inactive'])->save();
        $component->call('save', 'expense')->assertForbidden();
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_sale_and_stock_reservation_roll_back_if_audit_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $harvest = HarvestLog::factory()->create();
        $audit = \Mockery::mock(AuditService::class);
        $audit->shouldReceive('record')->once()->andThrow(new \RuntimeException('Audit failure'));
        try {
            (new FinanceService($audit))->record($owner, 'sale', $this->saleInput($harvest), (string) Str::uuid());
            $this->fail('Audit gagal harus membatalkan transaksi.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit failure', $exception->getMessage());
        }
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(0, bccomp('0', (string) $harvest->sales()->sum('quantity_kg'), 3));
    }

    public static function invalidAmounts(): array
    {
        return [['0'], ['-10'], ['0.001']];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_expense_amounts_are_rejected(string $amount): void
    {
        $owner = User::factory()->owner()->create();
        $this->expectException(ValidationException::class);
        $this->record($owner, 'expense', ['amount' => $amount, 'category' => 'pakan', 'description' => 'Pakan', 'occurred_at' => Clock::inputNow()]);
    }

    public function test_not_activated_database_shows_notice_without_finance_queries(): void
    {
        $owner = User::factory()->owner()->create();
        $this->mock(FinanceService::class, function ($mock): void {
            $mock->shouldReceive('available')->andReturnFalse();
        });
        $this->actingAs($owner)->get('/finance')->assertOk()->assertSee('belum diaktifkan');
    }
}
