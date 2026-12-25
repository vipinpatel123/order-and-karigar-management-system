<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->decimal('other_charges', 14, 2)->default(0)->after('notes');
            $table->decimal('total_amount', 14, 2)->default(0)->after('other_charges');
            $table->decimal('paid_amount', 14, 2)->default(0)->after('total_amount');
            $table->decimal('balance_due', 14, 2)->default(0)->after('paid_amount');
            $table->boolean('is_estimate')->default(true)->after('balance_due');
        });

        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->string('metal', 30)->default('Gold')->after('category');
            $table->string('carat', 20)->default('22K')->after('metal');
            $table->decimal('purity_pct', 6, 3)->default(91.670)->after('purity');
            $table->decimal('gold_rate', 14, 2)->default(0)->after('purity_pct');
            $table->string('jewellery_type', 100)->nullable()->after('gold_rate');
            $table->string('size', 50)->nullable()->after('jewellery_type');
            $table->string('item_remark', 500)->nullable()->after('size');

            $table->decimal('gross_wt', 12, 3)->default(0)->after('expected_wt');
            $table->decimal('less_wt', 12, 3)->default(0)->after('gross_wt');
            $table->decimal('wastage_pct', 6, 3)->default(0)->after('less_wt');
            $table->decimal('net_wt', 12, 3)->default(0)->after('wastage_pct');
            $table->decimal('fine_wt', 12, 3)->default(0)->after('net_wt');
            $table->string('making_unit', 20)->default('per_gram')->after('making_charges');
            $table->decimal('labour_amount', 14, 2)->default(0)->after('making_unit');
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->dropColumn(['other_charges', 'total_amount', 'paid_amount', 'balance_due', 'is_estimate']);
        });

        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->dropColumn([
                'metal', 'carat', 'purity_pct', 'gold_rate', 'jewellery_type', 'size', 'item_remark',
                'gross_wt', 'less_wt', 'wastage_pct', 'net_wt', 'fine_wt', 'making_unit', 'labour_amount',
            ]);
        });
    }
};
