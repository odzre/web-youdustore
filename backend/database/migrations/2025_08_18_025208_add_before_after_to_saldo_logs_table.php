<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('saldo_logs', function (Blueprint $table) {
            // tambahkan kolom hanya kalau belum ada
            if (!Schema::hasColumn('saldo_logs', 'amount_before')) {
                $table->decimal('amount_before', 16, 2)->default(0)->after('amount');
            }

            if (!Schema::hasColumn('saldo_logs', 'amount_after')) {
                $table->decimal('amount_after', 16, 2)->default(0)->after('amount_before');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saldo_logs', function (Blueprint $table) {
            if (Schema::hasColumn('saldo_logs', 'amount_before')) {
                $table->dropColumn('amount_before');
            }
            if (Schema::hasColumn('saldo_logs', 'amount_after')) {
                $table->dropColumn('amount_after');
            }
        });
    }
};
