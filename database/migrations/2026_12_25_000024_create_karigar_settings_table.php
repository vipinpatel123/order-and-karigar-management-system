<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('karigar_settings')) {
            Schema::create('karigar_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id')->nullable()->index();

                // 1. General Settings
                $table->string('default_metal', 20)->default('Gold');
                $table->string('default_stock_source', 20)->default('bullion');
                $table->unsignedInteger('default_delivery_days')->default(7);
                $table->boolean('deduct_shop_stock_default')->default(false);
                $table->boolean('show_karigar_mobile')->default(true);
                $table->boolean('enable_order_linking')->default(true);
                $table->string('default_work_jobs_view', 20)->default('table');
                $table->unsignedInteger('default_per_page')->default(10);

                // 2. Gold & CD Settings
                $table->decimal('default_cd_purity', 6, 2)->default(99.50);
                $table->decimal('default_tunch_pct', 6, 2)->default(91.67);
                $table->decimal('default_wastage_pct', 6, 2)->default(0.00);
                $table->unsignedTinyInteger('weight_precision')->default(3);
                $table->decimal('default_settlement_cd_purity', 6, 2)->default(99.50);
                $table->boolean('show_gold_formulas')->default(true);
                $table->boolean('display_actual_gold_loss')->default(true);
                $table->boolean('display_agreed_wastage')->default(true);
                $table->boolean('display_gold_give_take')->default(true);

                // 3. Numbering & 4. Print Format
                $table->json('numbering_config')->nullable();
                $table->json('print_formats')->nullable();
                $table->json('print_fields')->nullable();

                // 5. Logo & Branding
                $table->string('shop_name')->nullable();
                $table->text('shop_address')->nullable();
                $table->string('shop_phone', 30)->nullable();
                $table->string('shop_tagline', 120)->nullable();
                $table->string('logo_path')->nullable();
                $table->string('signature_path')->nullable();
                $table->string('seal_path')->nullable();
                $table->string('watermark_path')->nullable();
                $table->unsignedTinyInteger('watermark_opacity')->default(6);

                // 6. Advance & Settlement
                $table->string('default_advance_type', 30)->default('regular_advance');
                $table->string('default_payment_mode', 20)->default('Cash');
                $table->unsignedBigInteger('default_bank_account_id')->nullable();
                $table->string('default_recovery_method', 30)->default('cash');
                $table->boolean('show_voucher_recovery_history')->default(true);
                $table->boolean('show_outstanding_advance')->default(true);
                $table->boolean('show_gold_settlement_balance')->default(true);
                $table->boolean('show_labour_settlement_details')->default(true);
                $table->boolean('require_settlement_remarks')->default(false);

                // 7. Terms & Conditions
                $table->text('terms_work_issue')->nullable();
                $table->text('terms_work_receipt')->nullable();
                $table->text('terms_gold_settlement')->nullable();
                $table->text('terms_advance_voucher')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('karigar_settings');
    }
};
