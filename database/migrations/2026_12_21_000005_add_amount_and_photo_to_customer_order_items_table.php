<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->decimal('estimated_amount', 14, 2)->default(0)->after('making_charges');
            $table->string('photo_path')->nullable()->after('estimated_amount');
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->dropColumn(['estimated_amount', 'photo_path']);
        });
    }
};
