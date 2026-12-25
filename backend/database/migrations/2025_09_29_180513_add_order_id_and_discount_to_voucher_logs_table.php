<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('voucher_logs', 'order_id')) {
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            }
            if (!Schema::hasColumn('voucher_logs', 'discount')) {
                $table->integer('discount')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('voucher_logs', function (Blueprint $table) {
            if (Schema::hasColumn('voucher_logs', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
            if (Schema::hasColumn('voucher_logs', 'discount')) {
                $table->dropColumn('discount');
            }
        });
    }
};
