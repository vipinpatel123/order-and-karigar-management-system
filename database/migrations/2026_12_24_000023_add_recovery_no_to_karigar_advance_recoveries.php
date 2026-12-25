<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karigar_advance_recoveries', function (Blueprint $table) {
            if (! Schema::hasColumn('karigar_advance_recoveries', 'recovery_no')) {
                $table->string('recovery_no', 50)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('karigar_advance_recoveries', 'payment_mode')) {
                $table->string('payment_mode', 20)->nullable()->after('recovery_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('karigar_advance_recoveries', function (Blueprint $table) {
            if (Schema::hasColumn('karigar_advance_recoveries', 'payment_mode')) {
                $table->dropColumn('payment_mode');
            }
            if (Schema::hasColumn('karigar_advance_recoveries', 'recovery_no')) {
                $table->dropColumn('recovery_no');
            }
        });
    }
};
