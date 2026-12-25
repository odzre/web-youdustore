<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom harga guest ke tabel products.
     * Guest = user yang belum login, biasanya harga lebih tinggi
     * supaya mendorong user untuk register/login.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->bigInteger('selling_price_guest')->default(0)->after('selling_price');
            $table->bigInteger('profit_guest')->default(0)->after('profit');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['selling_price_guest', 'profit_guest']);
        });
    }
};
