<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\IssueReport;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Models\WasteIntakeLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Fixture khusus pemeriksaan browser pada database testing, bukan data produksi. */
class BrowserTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'maggot_monitoring_test' || config('database.connections.mysql.username') !== 'maggot_test') {
            throw new \RuntimeException('Fixture browser hanya untuk maggot_monitoring_test / maggot_test.');
        }
        if (User::query()->where('email', 'browser-owner@example.test')->exists()) {
            $this->command?->info('Fixture browser sudah tersedia.');

            return;
        }
        DB::transaction(function (): void {
            $owner = User::factory()->owner()->create(['name' => 'Owner Uji Browser', 'email' => 'browser-owner@example.test', 'password' => 'BrowserOnly-2026!']);
            $operator = User::factory()->active()->create(['name' => 'Operator Uji Browser', 'email' => 'browser-operator@example.test', 'password' => 'BrowserOnly-2026!']);
            User::factory()->create(['name' => 'Operator Pending', 'email' => 'browser-pending@example.test', 'password' => 'BrowserOnly-2026!']);
            $active = Batch::factory()->create(['code' => 'UI-ACTIVE', 'rack' => 'Rak uji A', 'created_by' => $owner->id]);
            $ready = Batch::factory()->create(['code' => 'UI-READY', 'rack' => 'Rak uji B', 'status' => 'ready', 'created_by' => $owner->id]);
            $done = Batch::factory()->create(['code' => 'UI-DONE', 'created_by' => $owner->id, 'status' => 'completed', 'completed_at' => now()]);
            $waste = WasteIntakeLog::factory()->create(['type' => 'Stok pengujian browser', 'weight_kg' => '1000', 'user_id' => $operator->id]);
            FeedingLog::factory()->create(['batch_id' => $done->id, 'waste_intake_log_id' => $waste->id, 'user_id' => $operator->id, 'weight_kg' => '100']);
            HarvestLog::factory()->create(['batch_id' => $done->id, 'user_id' => $operator->id, 'maggot_kg' => '20', 'kasgot_kg' => '10', 'maggot_price' => '12000', 'kasgot_price' => '1000']);
            BiomassLog::factory()->create(['batch_id' => $active->id, 'user_id' => $operator->id, 'weight_kg' => '2.5']);
            Task::factory()->create(['title' => 'Checklist kebersihan browser', 'kind' => 'cleaning', 'assigned_to' => $operator->id, 'created_by' => $owner->id]);
            Task::factory()->create(['title' => 'Pakan browser', 'kind' => 'feeding', 'batch_id' => $active->id, 'assigned_to' => $operator->id, 'created_by' => $owner->id]);
            Task::factory()->create(['title' => 'Panen browser', 'kind' => 'harvest', 'batch_id' => $ready->id, 'assigned_to' => $operator->id, 'created_by' => $owner->id, 'due_at' => now()->subHour()]);
            IssueReport::factory()->create(['user_id' => $operator->id, 'batch_id' => $active->id, 'description' => 'Periksa ventilasi pada fixture pengujian.']);
            Setting::current()->update(['maggot_price' => '12000', 'kasgot_price' => '1000']);
        });
        $this->command?->info('Fixture browser disiapkan hanya di MySQL testing.');
    }
}
