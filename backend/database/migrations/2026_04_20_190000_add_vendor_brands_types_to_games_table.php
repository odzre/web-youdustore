<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->json('vendors')->nullable()->after('brand');
            $table->json('brands')->nullable()->after('vendors');
            $table->json('types')->nullable()->after('brands');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['vendors', 'brands', 'types']);
        });
    }
};
