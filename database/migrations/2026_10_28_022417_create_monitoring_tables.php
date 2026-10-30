<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['owner', 'operator'])->default('operator')->index();
            $table->enum('status', ['pending', 'active', 'inactive'])->default('pending')->index();
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->decimal('maggot_price', 12, 2)->default(0);
            $table->decimal('kasgot_price', 12, 2)->default(0);
            $table->decimal('temperature_min', 6, 2)->nullable()->default(25);
            $table->decimal('temperature_max', 6, 2)->nullable()->default(35);
            $table->decimal('air_humidity_min', 5, 2)->nullable()->default(60);
            $table->decimal('air_humidity_max', 5, 2)->nullable()->default(85);
            $table->decimal('media_humidity_min', 5, 2)->nullable();
            $table->decimal('media_humidity_max', 5, 2)->nullable();
            $table->boolean('thresholds_confirmed')->default(false);
            $table->unsignedSmallInteger('stale_minutes')->default(30);
            $table->text('sop');
            $table->timestamps();
        });
        DB::table('settings')->insert(['id' => 1, 'sop' => 'Contoh SOP: periksa sensor, kondisi media, dan ventilasi. Owner harus menyesuaikan petunjuk sebelum digunakan.', 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('batches', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('rack', 80);
            $table->decimal('egg_weight_grams', 12, 3);
            $table->date('started_on');
            $table->date('estimated_harvest_on');
            $table->enum('status', ['active', 'ready', 'completed', 'cancelled'])->default('active')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('waste_intake_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 80);
            $table->decimal('weight_kg', 12, 3);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
        Schema::create('sensor_devices', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->char('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->enum('kind', ['feeding', 'harvest', 'cleaning', 'general']);
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('due_at')->index();
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending')->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('feeding_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('waste_intake_log_id')->constrained()->restrictOnDelete();
            $table->foreignId('task_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('weight_kg', 12, 3);
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
        Schema::create('biomass_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('weight_kg', 12, 3);
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
        Schema::create('harvest_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('task_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('maggot_kg', 12, 3);
            $table->decimal('kasgot_kg', 12, 3);
            $table->decimal('maggot_price', 12, 2);
            $table->decimal('kasgot_price', 12, 2);
            $table->boolean('final_harvest')->default(false);
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
        Schema::create('sensor_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sensor_device_id')->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->char('payload_hash', 64);
            $table->decimal('temperature', 6, 2);
            $table->decimal('air_humidity', 5, 2);
            $table->decimal('media_humidity', 5, 2)->nullable();
            $table->enum('source', ['device', 'demo'])->default('device');
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
            $table->unique(['sensor_device_id', 'request_id']);
        });
        Schema::create('issue_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('severity', ['low', 'medium', 'high']);
            $table->text('description');
            $table->enum('status', ['open', 'resolved'])->default('open')->index();
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sensor_device_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
        Schema::create('operation_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 30);
            $table->char('payload_hash', 64);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('created_at')->useCurrent();
        });
        foreach ([
            'settings' => ['id = 1', 'maggot_price >= 0 AND kasgot_price >= 0', 'stale_minutes BETWEEN 1 AND 1440', 'temperature_min IS NULL OR temperature_max IS NULL OR temperature_min <= temperature_max', 'air_humidity_min IS NULL OR air_humidity_max IS NULL OR air_humidity_min <= air_humidity_max', 'media_humidity_min IS NULL OR media_humidity_max IS NULL OR media_humidity_min <= media_humidity_max'],
            'batches' => ['egg_weight_grams >= 0', 'estimated_harvest_on >= started_on'],
            'waste_intake_logs' => ['weight_kg > 0'],
            'feeding_logs' => ['weight_kg > 0'],
            'biomass_logs' => ['weight_kg >= 0'],
            'harvest_logs' => ['maggot_kg >= 0 AND kasgot_kg >= 0 AND (maggot_kg > 0 OR kasgot_kg > 0)', 'maggot_price >= 0 AND kasgot_price >= 0'],
            'sensor_logs' => ['temperature BETWEEN -20 AND 100', 'air_humidity BETWEEN 0 AND 100', 'media_humidity IS NULL OR media_humidity BETWEEN 0 AND 100'],
            'tasks' => ["kind NOT IN ('feeding','harvest') OR batch_id IS NOT NULL"],
        ] as $table => $constraints) {
            foreach ($constraints as $index => $constraint) {
                DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$table}_check_{$index}` CHECK ({$constraint})");
            }
        }
        DB::unprepared("CREATE TRIGGER activity_logs_no_update BEFORE UPDATE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Activity log tidak dapat diubah'");
        DB::unprepared("CREATE TRIGGER activity_logs_no_delete BEFORE DELETE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Activity log tidak dapat dihapus'");
    }

    public function down(): void
    {
        foreach (['operation_receipts', 'activity_logs', 'issue_reports', 'sensor_logs', 'harvest_logs', 'biomass_logs', 'feeding_logs', 'tasks', 'sensor_devices', 'waste_intake_logs', 'batches', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'status']);
        });
    }
};
