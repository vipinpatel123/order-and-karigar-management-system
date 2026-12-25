<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karigar_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_no', 50)->unique();
            $table->foreignId('customer_order_id')->constrained('customer_orders')->cascadeOnDelete();
            $table->foreignId('customer_order_item_id')->constrained('customer_order_items')->cascadeOnDelete();
            $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
            $table->unsignedInteger('assigned_qty');
            $table->unsignedInteger('received_qty')->default(0);
            $table->decimal('issued_wt', 12, 3)->default(0);
            $table->date('issue_date');
            $table->date('expected_completion_date')->nullable();
            $table->string('labour_details')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 30)->default('assigned')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karigar_jobs');
    }
};
