<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->bigInteger('selling_price_reseller')->nullable()->after('selling_price_platinum');
            $table->bigInteger('profit_reseller')->nullable()->after('profit_platinum');
        });

        Schema::table('profits', function (Blueprint $table) {
            $table->decimal('profit_reseller_percentage', 5, 2)->nullable()->after('profit_platinum_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['selling_price_reseller', 'profit_reseller']);
        });

        Schema::table('profits', function (Blueprint $table) {
            $table->dropColumn('profit_reseller_percentage');
        });
    }
};
