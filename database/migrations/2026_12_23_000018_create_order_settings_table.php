<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_settings', function (Blueprint $table) {
            $table->id();
            $table->string('default_format', 20)->default('a4');
            $table->json('status_formats')->nullable();
            $table->string('receipt_title', 100)->default('ORDER RECEIPT');
            $table->boolean('show_shop_header')->default(true);
            $table->boolean('show_order_remark')->default(true);
            $table->boolean('show_advance_balance')->default(true);
            $table->boolean('show_signature_lines')->default(true);
            $table->boolean('show_urgent_tag')->default(true);
            $table->json('enabled_columns')->nullable();

            $table->string('logo_path')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->string('shop_name', 150)->nullable();
            $table->string('shop_address', 255)->nullable();
            $table->string('shop_phone', 20)->nullable();
            $table->string('shop_email', 150)->nullable();
            $table->string('shop_gstin', 30)->nullable();
            $table->string('header_color', 20)->default('#FF7900');
            $table->string('footer_text', 255)->nullable();

            $table->string('order_prefix', 20)->default('ORD');
            $table->unsignedTinyInteger('number_padding')->default(4);
            $table->unsignedBigInteger('next_order_number')->default(1);
            $table->string('number_separator', 5)->default('-');

            $table->json('terms_conditions')->nullable();
            $table->string('declaration_text', 255)->nullable();
            $table->boolean('show_terms')->default(true);
            $table->boolean('show_declaration')->default(true);
            $table->boolean('show_customer_signature')->default(true);
            $table->boolean('show_authorised_signature')->default(true);
            $table->boolean('show_cash_due')->default(true);
            $table->boolean('show_gold_due')->default(true);
            $table->boolean('show_silver_due')->default(true);
            $table->boolean('show_advance_breakdown')->default(true);
            $table->string('thank_you_message', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_settings');
    }
};
