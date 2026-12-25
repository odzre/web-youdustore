<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // ✅ foreign key ke vouchers
            if (!Schema::hasColumn('orders', 'voucher_id')) {
                $table->foreignId('voucher_id')
                    ->nullable()
                    ->constrained('vouchers')
                    ->nullOnDelete()
                    ->after('payment_method');
            }

            // ✅ kode voucher
            if (!Schema::hasColumn('orders', 'code_voucher')) {
                $table->string('code_voucher')
                    ->nullable()
                    ->after('voucher_id');
            }

            // ✅ jumlah diskon dari voucher
            if (!Schema::hasColumn('orders', 'discount_voucher')) {
                $table->integer('discount_voucher')
                    ->default(0)
                    ->after('code_voucher');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'voucher_id')) {
                $table->dropConstrainedForeignId('voucher_id');
            }

            if (Schema::hasColumn('orders', 'code_voucher')) {
                $table->dropColumn('code_voucher');
            }

            if (Schema::hasColumn('orders', 'discount_voucher')) {
                $table->dropColumn('discount_voucher');
            }
        });
    }
};
