<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Profit columns perlu DECIMAL supaya bisa simpan desimal (contoh: 0.2% dari harga kecil)
        // Selling price tetap BIGINT karena pakai ceil() → selalu integer
        DB::statement('ALTER TABLE products MODIFY profit DECIMAL(20,2) NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_gold DECIMAL(20,2) NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_platinum DECIMAL(20,2) NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_reseller DECIMAL(20,2) NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_guest DECIMAL(20,2) NULL DEFAULT 0');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE products MODIFY profit BIGINT NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_gold BIGINT NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_platinum BIGINT NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_reseller BIGINT NULL DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_guest BIGINT NULL DEFAULT 0');
    }
};
