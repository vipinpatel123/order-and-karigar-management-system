<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_settings', function (Blueprint $table) {
            $table->string('logo_demo', 30)->nullable()->after('logo_path');
            $table->string('signature_path')->nullable()->after('logo_demo');
            $table->string('signature_demo', 30)->nullable()->after('signature_path');
            $table->string('watermark_path')->nullable()->after('signature_demo');
            $table->string('watermark_demo', 30)->nullable()->after('watermark_path');
            $table->unsignedTinyInteger('watermark_opacity')->default(6)->after('watermark_demo');
            $table->string('shop_tagline', 120)->nullable()->after('shop_name');
            $table->string('numbering_mode', 20)->default('simple')->after('order_prefix');
            $table->string('fy_format', 10)->default('full')->after('number_separator');
            $table->string('due_balance_format', 20)->default('both')->after('show_silver_due');
        });
    }

    public function down(): void
    {
        Schema::table('order_settings', function (Blueprint $table) {
            $table->dropColumn([
                'logo_demo',
                'signature_path',
                'signature_demo',
                'watermark_path',
                'watermark_demo',
                'watermark_opacity',
                'shop_tagline',
                'numbering_mode',
                'fy_format',
                'due_balance_format',
            ]);
        });
    }
};
