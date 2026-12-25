<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profits', function (Blueprint $table) {
            $table->decimal('profit_guest_percentage', 8, 2)->default(0)->after('profit_platinum_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('profits', function (Blueprint $table) {
            $table->dropColumn('profit_guest_percentage');
        });
    }
};
