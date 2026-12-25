<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karigars', function (Blueprint $table) {
            if (! Schema::hasColumn('karigars', 'alternate_phone')) {
                $table->string('alternate_phone', 20)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('karigars', 'address')) {
                $table->text('address')->nullable()->after('specialty');
            }
            if (! Schema::hasColumn('karigars', 'remarks')) {
                $table->text('remarks')->nullable()->after('address');
            }
            if (! Schema::hasColumn('karigars', 'cash_balance')) {
                $table->decimal('cash_balance', 12, 2)->default(0)->after('default_wastage_pct');
            }
            if (! Schema::hasColumn('karigars', 'gold_balance')) {
                $table->decimal('gold_balance', 12, 3)->default(0)->after('cash_balance');
            }
            if (! Schema::hasColumn('karigars', 'silver_balance')) {
                $table->decimal('silver_balance', 12, 3)->default(0)->after('gold_balance');
            }
        });

        Schema::table('karigar_jobs', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_order_id')->nullable()->change();
            $table->unsignedBigInteger('customer_order_item_id')->nullable()->change();

            if (! Schema::hasColumn('karigar_jobs', 'job_source')) {
                $table->string('job_source', 20)->default('order')->index()->after('job_no');
            }
            if (! Schema::hasColumn('karigar_jobs', 'is_urgent')) {
                $table->boolean('is_urgent')->default(false)->index()->after('job_source');
            }
            if (! Schema::hasColumn('karigar_jobs', 'other_charges')) {
                $table->decimal('other_charges', 12, 2)->default(0)->after('labour_details');
            }
            if (! Schema::hasColumn('karigar_jobs', 'total_labour_amount')) {
                $table->decimal('total_labour_amount', 12, 2)->default(0)->after('other_charges');
            }
            if (! Schema::hasColumn('karigar_jobs', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0)->after('total_labour_amount');
            }
            if (! Schema::hasColumn('karigar_jobs', 'cash_advance')) {
                $table->decimal('cash_advance', 12, 2)->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('karigar_jobs', 'online_advance')) {
                $table->decimal('online_advance', 12, 2)->default(0)->after('cash_advance');
            }
            if (! Schema::hasColumn('karigar_jobs', 'gold_advance_gm')) {
                $table->decimal('gold_advance_gm', 12, 3)->default(0)->after('online_advance');
            }
            if (! Schema::hasColumn('karigar_jobs', 'silver_advance_gm')) {
                $table->decimal('silver_advance_gm', 12, 3)->default(0)->after('gold_advance_gm');
            }
            if (! Schema::hasColumn('karigar_jobs', 'total_paid')) {
                $table->decimal('total_paid', 12, 2)->default(0)->after('silver_advance_gm');
            }
            if (! Schema::hasColumn('karigar_jobs', 'purchased_qty')) {
                $table->unsignedInteger('purchased_qty')->default(0)->after('received_qty');
            }
            if (! Schema::hasColumn('karigar_jobs', 'sold_qty')) {
                $table->unsignedInteger('sold_qty')->default(0)->after('purchased_qty');
            }
            if (! Schema::hasColumn('karigar_jobs', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (! Schema::hasTable('karigar_job_items')) {
            Schema::create('karigar_job_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
                $table->string('metal', 30)->default('Gold');
                $table->string('carat', 20)->nullable();
                $table->string('purity', 30)->nullable();
                $table->decimal('purity_pct', 6, 3)->default(91.670);
                $table->decimal('metal_rate', 12, 2)->default(0);
                $table->string('jewellery_type', 100)->nullable();
                $table->string('item_name', 255);
                $table->string('size', 50)->nullable();
                $table->unsignedInteger('qty')->default(1);
                $table->unsignedInteger('received_qty')->default(0);
                $table->unsignedInteger('purchased_qty')->default(0);
                $table->unsignedInteger('sold_qty')->default(0);
                $table->decimal('gross_wt', 12, 3)->default(0);
                $table->decimal('less_wt', 12, 3)->default(0);
                $table->decimal('wastage_wt', 12, 3)->default(0);
                $table->decimal('wastage_pct', 6, 3)->default(0);
                $table->decimal('net_wt', 12, 3)->default(0);
                $table->decimal('fine_wt', 12, 3)->default(0);
                $table->decimal('making_charges', 12, 2)->default(0);
                $table->string('making_unit', 20)->default('per_gram');
                $table->decimal('labour_charges', 12, 2)->default(0);
                $table->decimal('item_total', 12, 2)->default(0);
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('purchase_bill_id')->nullable();
                $table->unsignedBigInteger('sell_bill_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('karigar_job_attachments')) {
            Schema::create('karigar_job_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
                $table->foreignId('karigar_job_item_id')->nullable()->constrained('karigar_job_items')->nullOnDelete();
                $table->string('attachment_type', 20);
                $table->string('file_path', 500);
                $table->string('original_name', 255)->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('duration_seconds')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('karigar_job_advances')) {
            Schema::create('karigar_job_advances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karigar_job_id')->constrained('karigar_jobs')->cascadeOnDelete();
                $table->string('payment_mode', 30);
                $table->unsignedBigInteger('bank_account_id')->nullable();
                $table->string('bank_name', 120)->nullable();
                $table->string('reference_no', 100)->nullable();
                $table->string('metal_type', 30)->nullable();
                $table->string('jewellery_type', 100)->nullable();
                $table->decimal('gross_wt', 12, 3)->default(0);
                $table->decimal('net_wt', 12, 3)->default(0);
                $table->decimal('tunch_pct', 6, 3)->default(0);
                $table->decimal('fine_wt', 12, 3)->default(0);
                $table->decimal('rate_per_gm', 12, 2)->default(0);
                $table->decimal('amount', 12, 2)->default(0);
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('karigar_ledger_entries')) {
            Schema::create('karigar_ledger_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karigar_id')->constrained('karigars')->cascadeOnDelete();
                $table->foreignId('karigar_job_id')->nullable()->constrained('karigar_jobs')->nullOnDelete();
                $table->string('entry_type', 30);
                $table->string('metal', 20)->nullable();
                $table->decimal('gross_wt', 12, 3)->default(0);
                $table->decimal('fine_wt', 12, 3)->default(0);
                $table->decimal('cash_amount', 12, 2)->default(0);
                $table->string('direction', 10)->default('debit');
                $table->date('entry_date');
                $table->string('unique_key', 120)->nullable()->unique();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('karigar_work_receipts', function (Blueprint $table) {
            if (! Schema::hasColumn('karigar_work_receipts', 'karigar_job_item_id')) {
                $table->unsignedBigInteger('karigar_job_item_id')->nullable()->after('karigar_job_id');
            }
        });

        Schema::table('purchase_bills', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_bills', 'karigar_job_id')) {
                $table->unsignedBigInteger('karigar_job_id')->nullable()->after('customer_order_id');
            }
        });

        Schema::table('purchase_bill_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_bill_items', 'karigar_job_item_id')) {
                $table->unsignedBigInteger('karigar_job_item_id')->nullable()->after('customer_order_item_id');
            }
        });

        Schema::table('sell_bills', function (Blueprint $table) {
            if (! Schema::hasColumn('sell_bills', 'karigar_job_id')) {
                $table->unsignedBigInteger('karigar_job_id')->nullable()->after('customer_order_id');
            }
        });

        Schema::table('sell_bill_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sell_bill_items', 'karigar_job_item_id')) {
                $table->unsignedBigInteger('karigar_job_item_id')->nullable()->after('customer_order_item_id');
            }
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_items', 'karigar_job_item_id')) {
                $table->unsignedBigInteger('karigar_job_item_id')->nullable()->after('customer_order_item_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_items', 'karigar_job_item_id')) {
                $table->dropColumn('karigar_job_item_id');
            }
        });
        Schema::table('sell_bill_items', function (Blueprint $table) {
            if (Schema::hasColumn('sell_bill_items', 'karigar_job_item_id')) {
                $table->dropColumn('karigar_job_item_id');
            }
        });
        Schema::table('sell_bills', function (Blueprint $table) {
            if (Schema::hasColumn('sell_bills', 'karigar_job_id')) {
                $table->dropColumn('karigar_job_id');
            }
        });
        Schema::table('purchase_bill_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_bill_items', 'karigar_job_item_id')) {
                $table->dropColumn('karigar_job_item_id');
            }
        });
        Schema::table('purchase_bills', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_bills', 'karigar_job_id')) {
                $table->dropColumn('karigar_job_id');
            }
        });
        Schema::table('karigar_work_receipts', function (Blueprint $table) {
            if (Schema::hasColumn('karigar_work_receipts', 'karigar_job_item_id')) {
                $table->dropColumn('karigar_job_item_id');
            }
        });
        Schema::dropIfExists('karigar_ledger_entries');
        Schema::dropIfExists('karigar_job_advances');
        Schema::dropIfExists('karigar_job_attachments');
        Schema::dropIfExists('karigar_job_items');
    }
};
