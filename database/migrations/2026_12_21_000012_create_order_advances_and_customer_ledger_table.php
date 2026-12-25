<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_id')->constrained('customer_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('payment_type', 20); // cash, online, gold, silver
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('metal_wt', 12, 3)->default(0);
            $table->string('payment_mode', 50)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->date('payment_date');
            $table->string('narration', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('customer_order_id')->nullable()->constrained('customer_orders')->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('payment_type', 30);
            $table->decimal('cash_credit', 14, 2)->default(0);
            $table->decimal('cash_debit', 14, 2)->default(0);
            $table->decimal('gold_credit', 12, 3)->default(0);
            $table->decimal('gold_debit', 12, 3)->default(0);
            $table->decimal('silver_credit', 12, 3)->default(0);
            $table->decimal('silver_debit', 12, 3)->default(0);
            $table->string('payment_mode', 50)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->string('narration', 500)->nullable();
            $table->string('unique_key', 120)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_ledger_entries');
        Schema::dropIfExists('order_advances');
    }
};
