<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // sumber order: api, website, panel, dsb
            $table->string('source')->nullable()->after('provider');

            // penanda sandbox order
            $table->boolean('is_sandbox')->default(false)->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['source', 'is_sandbox']);
        });
    }
};
