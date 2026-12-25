<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_advances', function (Blueprint $table) {
            $table->string('metal_sub_type', 50)->nullable()->after('payment_mode');
            $table->string('jewellery_type', 100)->nullable()->after('metal_sub_type');
            $table->decimal('gross_wt', 12, 3)->default(0)->after('jewellery_type');
            $table->decimal('net_wt', 12, 3)->default(0)->after('gross_wt');
            $table->decimal('tunch', 6, 3)->default(0)->after('net_wt');
            $table->decimal('rate', 14, 2)->default(0)->after('tunch');
        });
    }

    public function down(): void
    {
        Schema::table('order_advances', function (Blueprint $table) {
            $table->dropColumn(['metal_sub_type', 'jewellery_type', 'gross_wt', 'net_wt', 'tunch', 'rate']);
        });
    }
};
