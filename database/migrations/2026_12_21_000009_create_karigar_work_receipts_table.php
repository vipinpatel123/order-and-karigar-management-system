<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karigar_work_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 50)->unique();
            $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
            $table->unsignedInteger('received_qty');
            $table->decimal('gross_wt', 12, 3);
            $table->decimal('stone_wt', 12, 3)->default(0);
            $table->decimal('net_wt', 12, 3);
            $table->decimal('tunch', 6, 3)->default(91.600);
            $table->decimal('wastage_pct', 6, 3)->default(0);
            $table->decimal('wastage_wt', 12, 3)->default(0);
            $table->decimal('cd_purity', 6, 3)->default(91.600);
            $table->decimal('cd_wt', 12, 3)->default(0);
            $table->decimal('fine_wt', 12, 3)->default(0);
            $table->decimal('labour_amount', 12, 2)->default(0);
            $table->date('receipt_date');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karigar_work_receipts');
    }
};
