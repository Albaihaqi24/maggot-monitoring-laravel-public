<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\User;
use App\Services\ManagementService;
use App\Services\OperationsService;
use App\Support\Clock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DemoSeeder hanya diizinkan di local/testing.');
        }
        $owner = User::query()->where('role', 'owner')->where('status', 'active')->firstOrFail();
        if (Batch::query()->where('code', 'DEMO-001')->exists()) {
            $this->command?->warn('Demo sudah ada; tidak menggandakan data.');

            return;
        }
        $operator = User::query()->where('role', 'operator')->where('status', 'active')->first()
            ?? throw new \RuntimeException('Demo memerlukan Operator aktif yang sudah disetujui Owner.');
        DB::transaction(function () use ($owner, $operator): void {
            $manage = app(ManagementService::class);
            $ops = app(OperationsService::class);
            $batch = $manage->saveBatch($owner, ['code' => 'DEMO-001', 'rack' => 'DEMO · Rak contoh', 'egg_weight_grams' => '20', 'started_on' => Clock::localNow()->subDays(7)->toDateString(), 'estimated_harvest_on' => Clock::localNow()->addDays(7)->toDateString()]);
            $waste = $ops->record($operator, 'waste', ['type' => 'DEMO · Sisa sayuran', 'weight_kg' => '100', 'occurred_at' => Clock::localNow()->subDays(2)->format('Y-m-d\TH:i')], (string) Str::uuid());
            $ops->record($operator, 'feeding', ['batch_id' => $batch->id, 'waste_intake_log_id' => $waste->id, 'weight_kg' => '20', 'occurred_at' => Clock::localNow()->subDay()->format('Y-m-d\TH:i')], (string) Str::uuid());
            $ops->record($operator, 'biomass', ['batch_id' => $batch->id, 'weight_kg' => '3', 'occurred_at' => Clock::inputNow()], (string) Str::uuid());
        });
        $this->command?->warn('Data operasional DEMO ditambahkan secara eksplisit.');
    }
}
