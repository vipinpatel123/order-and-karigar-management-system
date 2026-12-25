<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karigar_job_items', function (Blueprint $table) {
            if (! Schema::hasColumn('karigar_job_items', 'customer_order_item_id')) {
                $table->unsignedBigInteger('customer_order_item_id')->nullable()->after('karigar_job_id');
            }
            if (! Schema::hasColumn('karigar_job_items', 'stone_wt')) {
                $table->decimal('stone_wt', 12, 3)->default(0)->after('less_wt');
            }
            if (! Schema::hasColumn('karigar_job_items', 'cd_purity')) {
                $table->decimal('cd_purity', 6, 3)->default(99.500)->after('fine_wt');
            }
            if (! Schema::hasColumn('karigar_job_items', 'cd_wt')) {
                $table->decimal('cd_wt', 12, 3)->default(0)->after('cd_purity');
            }
        });

        Schema::table('karigar_work_receipts', function (Blueprint $table) {
            if (! Schema::hasColumn('karigar_work_receipts', 'unused_metal_wt')) {
                $table->decimal('unused_metal_wt', 12, 3)->default(0)->after('fine_wt');
            }
            if (! Schema::hasColumn('karigar_work_receipts', 'unused_metal_fine')) {
                $table->decimal('unused_metal_fine', 12, 3)->default(0)->after('unused_metal_wt');
            }
            if (! Schema::hasColumn('karigar_work_receipts', 'scrap_wt')) {
                $table->decimal('scrap_wt', 12, 3)->default(0)->after('unused_metal_fine');
            }
            if (! Schema::hasColumn('karigar_work_receipts', 'scrap_fine')) {
                $table->decimal('scrap_fine', 12, 3)->default(0)->after('scrap_wt');
            }
        });

        Schema::table('karigar_jobs', function (Blueprint $table) {
            if (! Schema::hasColumn('karigar_jobs', 'gold_settled')) {
                $table->boolean('gold_settled')->default(false)->after('status');
            }
            if (! Schema::hasColumn('karigar_jobs', 'labour_settled')) {
                $table->boolean('labour_settled')->default(false)->after('gold_settled');
            }
            if (! Schema::hasColumn('karigar_jobs', 'labour_paid_amount')) {
                $table->decimal('labour_paid_amount', 12, 2)->default(0)->after('total_labour_amount');
            }
        });

        if (! Schema::hasTable('karigar_gold_settlements')) {
            Schema::create('karigar_gold_settlements', function (Blueprint $table) {
                $table->id();
                $table->string('settlement_no', 50)->unique();
                $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
                $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
                $table->date('settlement_date');
                $table->decimal('issued_fine_wt', 12, 3)->default(0);
                $table->decimal('finished_fine_wt', 12, 3)->default(0);
                $table->decimal('unused_fine_wt', 12, 3)->default(0);
                $table->decimal('scrap_fine_wt', 12, 3)->default(0);
                $table->decimal('actual_gold_loss', 12, 3)->default(0);
                $table->decimal('agreed_wastage_wt', 12, 3)->default(0);
                $table->decimal('excess_or_shortage_wt', 12, 3)->default(0);
                $table->string('direction', 30)->default('balanced');
                $table->decimal('cd_purity', 6, 3)->default(99.500);
                $table->decimal('cd_wt', 12, 3)->default(0);
                $table->decimal('cash_equivalent', 12, 2)->default(0);
                $table->string('settlement_mode', 20)->default('metal');
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('karigar_advance_vouchers')) {
            Schema::create('karigar_advance_vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('voucher_no', 50)->unique();
                $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
                $table->foreignId('karigar_job_id')->nullable()->constrained('karigar_jobs')->nullOnDelete();
                $table->date('voucher_date');
                $table->string('voucher_type', 30)->index(); // regular_advance | emergency_fund
                $table->decimal('amount', 12, 2);
                $table->decimal('recovered_amount', 12, 2)->default(0);
                $table->decimal('outstanding_amount', 12, 2);
                $table->string('recovery_status', 20)->default('pending')->index(); // pending | partial | recovered
                $table->string('payment_mode', 20)->default('Cash');
                $table->unsignedBigInteger('bank_account_id')->nullable();
                $table->string('payment_reference', 120)->nullable();
                $table->text('narration');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('karigar_advance_recoveries')) {
            Schema::create('karigar_advance_recoveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karigar_advance_voucher_id')->constrained('karigar_advance_vouchers')->cascadeOnDelete();
                $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
                $table->foreignId('karigar_job_id')->nullable()->constrained('karigar_jobs')->nullOnDelete();
                $table->date('recovery_date');
                $table->decimal('amount', 12, 2);
                $table->string('recovery_method', 30); // labour_deduction | cash | bank
                $table->unsignedBigInteger('bank_account_id')->nullable();
                $table->string('reference_no', 120)->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('karigar_labour_payments')) {
            Schema::create('karigar_labour_payments', function (Blueprint $table) {
                $table->id();
                $table->string('payment_no', 50)->unique();
                $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
                $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
                $table->date('payment_date');
                $table->string('calc_basis', 20)->default('per_gram');
                $table->decimal('total_labour', 12, 2)->default(0);
                $table->decimal('other_charges', 12, 2)->default(0);
                $table->decimal('advance_recovery', 12, 2)->default(0);
                $table->decimal('net_payable', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->string('payment_mode', 20)->default('Cash');
                $table->unsignedBigInteger('bank_account_id')->nullable();
                $table->string('reference_no', 120)->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('karigar_labour_payments');
        Schema::dropIfExists('karigar_advance_recoveries');
        Schema::dropIfExists('karigar_advance_vouchers');
        Schema::dropIfExists('karigar_gold_settlements');
    }
};
