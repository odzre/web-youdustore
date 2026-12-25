<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'selling_price_seller')) {
                $table->bigInteger('selling_price_seller')->nullable()->after('selling_price_reseller');
            }
            if (!Schema::hasColumn('products', 'profit_seller')) {
                $table->decimal('profit_seller', 20, 2)->nullable()->after('profit_reseller');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'selling_price_seller')) {
                $table->dropColumn('selling_price_seller');
            }
            if (Schema::hasColumn('products', 'profit_seller')) {
                $table->dropColumn('profit_seller');
            }
        });
    }
};