<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 60)->unique();
            $table->foreignId('customer_order_item_id')->nullable()->constrained('customer_order_items')->nullOnDelete();
            $table->string('item_name');
            $table->string('metal', 30)->default('Gold');
            $table->string('purity', 30)->default('22K');
            $table->unsignedInteger('qty')->default(0);
            $table->decimal('gross_wt', 12, 3)->default(0);
            $table->decimal('net_wt', 12, 3)->default(0);
            $table->decimal('fine_wt', 12, 3)->default(0);
            $table->string('status', 30)->default('in_stock')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('movement_type', 20); // in, out, reversal
            $table->unsignedInteger('qty');
            $table->decimal('weight', 12, 3)->default(0);
            $table->string('reference_type', 60);
            $table->unsignedBigInteger('reference_id');
            $table->string('unique_key', 120)->unique();
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no', 50)->unique();
            $table->foreignId('customer_order_id')->nullable()->constrained('customer_orders')->nullOnDelete();
            $table->foreignId('karigar_id')->nullable()->constrained('karigars')->nullOnDelete();
            $table->string('karigar_job_no', 50)->nullable();
            $table->string('supplier_name');
            $table->date('bill_date');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('payment_mode', 30)->default('Cash');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_bill_id')->constrained('purchase_bills')->cascadeOnDelete();
            $table->foreignId('customer_order_item_id')->nullable()->constrained('customer_order_items')->nullOnDelete();
            $table->string('item_name');
            $table->string('metal', 30)->default('Gold');
            $table->string('purity', 30)->default('22K');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('net_wt', 12, 3)->default(0);
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('making_charges', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sell_bills', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 50)->unique();
            $table->foreignId('customer_order_id')->nullable()->constrained('customer_orders')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->date('bill_date');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('balance_due', 14, 2)->default(0);
            $table->string('payment_mode', 30)->default('Cash');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sell_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sell_bill_id')->constrained('sell_bills')->cascadeOnDelete();
            $table->foreignId('customer_order_item_id')->nullable()->constrained('customer_order_items')->nullOnDelete();
            $table->string('item_name');
            $table->string('metal', 30)->default('Gold');
            $table->string('purity', 30)->default('22K');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('net_wt', 12, 3)->default(0);
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('making_charges', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 60)->index();
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id');
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('sell_bill_items');
        Schema::dropIfExists('sell_bills');
        Schema::dropIfExists('purchase_bill_items');
        Schema::dropIfExists('purchase_bills');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_items');
    }
};
