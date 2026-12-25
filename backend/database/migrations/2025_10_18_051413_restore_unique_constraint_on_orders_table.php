<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Hapus index unik di ref_id jika mau diganti ulang
            try {
                DB::statement('ALTER TABLE orders DROP INDEX orders_ref_id_unique');
            } catch (\Throwable $e) {
                // abaikan kalau sudah tidak ada
            }

            // Tambahkan constraint unik kembali di order_id dan ref_id
            try {
                DB::statement('ALTER TABLE orders ADD UNIQUE INDEX orders_order_id_unique (order_id)');
            } catch (\Throwable $e) {
                // abaikan kalau sudah ada
            }

            try {
                DB::statement('ALTER TABLE orders ADD UNIQUE INDEX orders_ref_id_unique (ref_id)');
            } catch (\Throwable $e) {
                // abaikan kalau sudah ada
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Hapus kembali unik kalau di-rollback
            try {
                DB::statement('ALTER TABLE orders DROP INDEX orders_order_id_unique');
            } catch (\Throwable $e) {
                // abaikan
            }

            try {
                DB::statement('ALTER TABLE orders DROP INDEX orders_ref_id_unique');
            } catch (\Throwable $e) {
                // abaikan
            }
        });
    }
};
