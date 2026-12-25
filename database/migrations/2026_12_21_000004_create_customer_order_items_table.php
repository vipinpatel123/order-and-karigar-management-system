<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_id')->constrained('customer_orders')->cascadeOnDelete();
            $table->string('item_name');
            $table->string('purity', 30)->default('22K (916)');
            $table->decimal('expected_wt', 12, 3)->default(0);
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('purchased_qty')->default(0);
            $table->unsignedInteger('sold_qty')->default(0);
            $table->unsignedInteger('delivered_qty')->default(0);

            $table->foreignId('karigar_id')->nullable()->constrained('karigars')->nullOnDelete();
            $table->string('karigar_job_no', 50)->nullable()->index();
            $table->decimal('issued_gold_wt', 12, 3)->default(0);
            $table->decimal('received_wt', 12, 3)->default(0);
            $table->decimal('wastage_wt', 12, 3)->default(0);
            $table->decimal('making_charges', 12, 2)->default(0);

            $table->unsignedBigInteger('purchase_bill_id')->nullable()->index();
            $table->unsignedBigInteger('sell_bill_id')->nullable()->index();
            $table->string('status', 30)->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_items');
    }
};
