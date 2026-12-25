<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_item_id')->constrained('customer_order_items')->cascadeOnDelete();
            $table->string('attachment_type', 20); // image, voice
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('duration_sec')->default(0);
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name', 120);
            $table->string('account_number', 50)->nullable();
            $table->string('ifsc_code', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('bank_accounts')->insert([
            ['bank_name' => 'HDFC Bank', 'account_number' => 'XXXX1024', 'ifsc_code' => 'HDFC0001024', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['bank_name' => 'ICICI Bank', 'account_number' => 'XXXX4412', 'ifsc_code' => 'ICIC0004412', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['bank_name' => 'SBI Business', 'account_number' => 'XXXX8890', 'ifsc_code' => 'SBIN0008890', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['bank_name' => 'UPI / QR', 'account_number' => null, 'ifsc_code' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('order_item_attachments');
    }
};
