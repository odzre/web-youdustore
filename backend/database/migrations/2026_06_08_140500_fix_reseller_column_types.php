<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix column types to match existing tier columns (bigInteger)
        DB::statement('ALTER TABLE products MODIFY selling_price_reseller BIGINT NULL DEFAULT NULL');
        DB::statement('ALTER TABLE products MODIFY profit_reseller BIGINT NULL DEFAULT NULL');
        DB::statement('ALTER TABLE profits MODIFY profit_reseller_percentage DECIMAL(5,2) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE products MODIFY selling_price_reseller DECIMAL(20,2) DEFAULT 0');
        DB::statement('ALTER TABLE products MODIFY profit_reseller DECIMAL(20,2) DEFAULT 0');
        DB::statement('ALTER TABLE profits MODIFY profit_reseller_percentage DECIMAL(8,2) DEFAULT 0');
    }
};
