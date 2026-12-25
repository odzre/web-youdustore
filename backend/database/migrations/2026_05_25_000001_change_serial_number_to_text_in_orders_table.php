<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Change serial_number from VARCHAR(255) to TEXT
     * to support multiple serial numbers for multi-quantity stock orders.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('serial_number')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('serial_number')->nullable()->change();
        });
    }
};
