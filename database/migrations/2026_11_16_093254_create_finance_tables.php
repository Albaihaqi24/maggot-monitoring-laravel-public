<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('harvest_log_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('product', 12);
            $table->string('buyer_name', 160);
            $table->string('buyer_contact', 160)->default('');
            $table->decimal('quantity_kg', 12, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('total', 20, 2);
            $table->dateTime('occurred_at')->index();
            $table->string('description', 1000)->default('');
            $table->uuid('request_id')->unique();
            $table->char('payload_hash', 64);
            $table->timestamps();
            $table->index(['harvest_log_id', 'product']);
        });
        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 20, 2);
            $table->string('method', 20);
            $table->dateTime('occurred_at')->index();
            $table->string('description', 1000)->default('');
            $table->uuid('request_id')->unique();
            $table->char('payload_hash', 64);
            $table->timestamps();
        });
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('category', 30);
            $table->decimal('amount', 20, 2);
            $table->dateTime('occurred_at')->index();
            $table->string('description', 1000);
            $table->uuid('request_id')->unique();
            $table->char('payload_hash', 64);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE sales ADD CONSTRAINT sales_values_check CHECK (product IN ('maggot','kasgot') AND quantity_kg > 0 AND unit_price > 0 AND total > 0 AND total = ROUND(quantity_kg * unit_price, 2))");
        DB::statement("ALTER TABLE sale_payments ADD CONSTRAINT sale_payments_values_check CHECK (amount > 0 AND method IN ('cash','transfer','other'))");
        DB::statement("ALTER TABLE expenses ADD CONSTRAINT expenses_values_check CHECK (amount > 0 AND category IN ('pakan','transport','upah','listrik','perawatan','pajak','lainnya'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('sales');
    }
};
