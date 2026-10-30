<?php

namespace Tests\Feature;

use App\Livewire\OperatorDashboard;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\IssueReport;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Services\DashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-28T05:00:00Z'));
    }

    public function test_metrics_use_actual_feed_same_completed_cohort_and_historical_price(): void
    {
        $owner = User::factory()->owner()->create();
        $done = Batch::factory()->create(['status' => 'completed', 'completed_at' => now(), 'archived_at' => now()]);
        $active = Batch::factory()->create();
        $intake = WasteIntakeLog::factory()->create(['weight_kg' => '2000']);
        FeedingLog::factory()->create(['batch_id' => $done->id, 'waste_intake_log_id' => $intake->id, 'weight_kg' => '100']);
        FeedingLog::factory()->create(['batch_id' => $active->id, 'waste_intake_log_id' => $intake->id, 'weight_kg' => '900']);
        HarvestLog::factory()->create(['batch_id' => $done->id, 'maggot_kg' => '20', 'kasgot_kg' => '10', 'maggot_price' => '12000', 'kasgot_price' => '1000']);
        HarvestLog::factory()->create(['batch_id' => $active->id, 'maggot_kg' => '10', 'kasgot_kg' => '0', 'maggot_price' => '10000', 'kasgot_price' => '1000']);
        $kpi = app(DashboardService::class)->ownerKpis($owner, '2026-10');
        $this->assertSame('5.000', $kpi['fcr']);
        $this->assertSame('1.000', $kpi['fed_tons']);
        $this->assertSame(0, bccomp('350000', $kpi['income'], 2));
        $this->assertSame(1, $kpi['active_batches']);
        $this->assertSame(0, bccomp('30', $kpi['maggot_kg'], 3));
    }

    public function test_missing_feed_or_zero_yield_makes_fcr_unavailable(): void
    {
        $owner = User::factory()->owner()->create();
        $done = Batch::factory()->create(['status' => 'completed']);
        HarvestLog::factory()->create(['batch_id' => $done->id]);
        $this->assertNull(app(DashboardService::class)->ownerKpis($owner, '2026-10')['fcr']);
    }

    public function test_monthly_period_uses_wib_boundaries_and_excludes_next_month(): void
    {
        $owner = User::factory()->owner()->create();
        $intake = WasteIntakeLog::factory()->create(['weight_kg' => '1000', 'occurred_at' => '2026-09-01 00:00:00']);
        foreach (['2026-09-30 16:59:00', '2026-09-30 17:00:00', '2026-10-31 16:59:00', '2026-10-31 17:00:00'] as $time) {
            FeedingLog::factory()->create(['waste_intake_log_id' => $intake->id, 'weight_kg' => '10', 'occurred_at' => $time]);
        }
        $this->assertSame(0, bccomp('20', app(DashboardService::class)->ownerKpis($owner, '2026-10')['fed_kg'], 3));
    }

    public function test_dashboard_charts_use_manual_biomass_and_feeding_logs_only(): void
    {
        $owner = User::factory()->owner()->create();
        $batch = Batch::factory()->create();
        $waste = WasteIntakeLog::factory()->create();
        BiomassLog::factory()->create(['batch_id' => $batch->id, 'weight_kg' => '2.500']);
        FeedingLog::factory()->create(['batch_id' => $batch->id, 'waste_intake_log_id' => $waste->id, 'weight_kg' => '3.250']);
        HarvestLog::factory()->create(['batch_id' => $batch->id, 'maggot_kg' => '1.250', 'kasgot_kg' => '0.750']);
        $charts = app(DashboardService::class)->charts($owner, '2026-10', $batch->id);

        $this->assertSame(['biomass', 'feeding', 'harvest'], array_keys($charts));
        $this->assertSame(['2.500'], $charts['biomass']['values']);
        $this->assertSame(['3.250'], $charts['feeding']['values']);
        $this->assertSame(['1.250'], $charts['harvest']['maggot']);
        $this->assertSame(['0.750'], $charts['harvest']['kasgot']);
    }

    public static function ownerPages(): array
    {
        return array_map(fn ($path) => [$path], ['/owner', '/batches', '/tasks', '/operators', '/settings', '/operations', '/profile', '/operator']);
    }

    #[DataProvider('ownerPages')]
    public function test_owner_pages_render_with_real_records(string $path): void
    {
        $owner = User::factory()->owner()->create();
        $batch = Batch::factory()->create(['created_by' => $owner->id]);
        BiomassLog::factory()->create(['batch_id' => $batch->id]);
        $this->actingAs($owner)->get($path)->assertOk();
    }

    public function test_sensor_management_and_ingestion_routes_are_removed(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get('/devices')->assertNotFound();
        $this->postJson('/api/v1/sensor-readings', [])->assertNotFound();
        $this->actingAs($owner)->get('/owner')->assertOk()
            ->assertDontSee('Perangkat sensor')
            ->assertDontSee('Kondisi lingkungan')
            ->assertDontSee('Suhu (°C)');
    }

    public function test_dashboard_hides_retired_device_audit_without_removing_history(): void
    {
        $owner = User::factory()->owner()->create();
        ActivityLog::factory()->create(['user_id' => $owner->id, 'action' => 'batch.created', 'entity_type' => 'batches']);
        ActivityLog::factory()->create(['user_id' => $owner->id, 'action' => 'device.created', 'entity_type' => 'sensor_devices']);

        $this->actingAs($owner)->get('/owner')->assertOk()->assertSee('Batch dibuat')->assertDontSee('device.created');
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_operator_history_is_scoped_and_hides_financial_values(): void
    {
        $user = User::factory()->active()->create();
        $other = User::factory()->active()->create();
        IssueReport::factory()->create(['user_id' => $user->id, 'description' => 'MY-ISSUE']);
        IssueReport::factory()->create(['user_id' => $other->id, 'description' => 'PRIVATE-OTHER-ISSUE']);
        Livewire::actingAs($user)->test(OperatorDashboard::class)->set('historyKind', 'issue')->assertSee('MY-ISSUE')->assertDontSee('PRIVATE-OTHER-ISSUE')->assertDontSee('Estimasi pendapatan')->assertDontSee('maggot_price');
    }

    public function test_csv_date_range_and_formula_escape_are_owner_only(): void
    {
        $owner = User::factory()->owner()->create();
        WasteIntakeLog::factory()->create(['type' => '=HYPERLINK("bad")', 'occurred_at' => '2026-10-27 18:00:00']);
        WasteIntakeLog::factory()->create(['type' => 'OUTSIDE-RANGE', 'occurred_at' => '2026-10-26 18:00:00']);
        $response = $this->actingAs($owner)->get('/reports.csv?from=2026-10-28&until=2026-10-28')->assertOk()->assertDownload('maggot-2026-10-28-2026-10-28.csv');
        $csv = $response->streamedContent();
        $rows = array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), explode("\n", trim(ltrim($csv, "\xEF\xBB\xBF"))));
        $this->assertSame(['jenis', 'waktu_utc', 'batch_id', 'petugas_id', 'kg', 'maggot_kg', 'kasgot_kg', 'harga_maggot_rp_kg', 'harga_kasgot_rp_kg', 'keterangan'], $rows[0]);
        $this->assertCount(10, $rows[1]);
        $this->assertSame('sampah', $rows[1][0]);
        $this->assertSame('\'=HYPERLINK("bad")', trim($rows[1][9]));
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('OUTSIDE-RANGE', $csv);
    }
}
