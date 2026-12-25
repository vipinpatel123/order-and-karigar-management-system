<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false)->after('status');
        });

        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->string('category', 100)->nullable()->after('item_name');
            $table->decimal('min_wt', 12, 3)->nullable()->after('expected_wt');
            $table->decimal('max_wt', 12, 3)->nullable()->after('min_wt');
            $table->decimal('rate', 14, 2)->default(0)->after('making_charges');
            $table->string('voice_note_path')->nullable()->after('photo_path');
            $table->unsignedInteger('assigned_qty')->default(0)->after('qty');
            $table->unsignedInteger('received_qty')->default(0)->after('assigned_qty');
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->dropColumn('is_draft');
        });

        Schema::table('customer_order_items', function (Blueprint $table) {
            $table->dropColumn([
                'category',
                'min_wt',
                'max_wt',
                'rate',
                'voice_note_path',
                'assigned_qty',
                'received_qty',
            ]);
        });
    }
};
