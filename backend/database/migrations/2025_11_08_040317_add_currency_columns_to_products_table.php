<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // ✅ Tambah kolom currency saja
            if (!Schema::hasColumn('products', 'currency')) {
                $table->string('currency', 10)
                    ->default('IDR')
                    ->after('selling_price_platinum');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'currency')) {
                $table->dropColumn('currency');
            }
        });
    }
};
