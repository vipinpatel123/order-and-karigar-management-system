<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karigar_material_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
            $table->string('issue_type', 30)->default('issue'); // issue, return_scrap, return_unused
            $table->string('material_name', 100)->default('Gold');
            $table->decimal('gross_wt', 12, 3);
            $table->decimal('purity', 6, 3)->default(91.600);
            $table->decimal('fine_wt', 12, 3);
            $table->date('issue_date');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karigar_material_issues');
    }
};
