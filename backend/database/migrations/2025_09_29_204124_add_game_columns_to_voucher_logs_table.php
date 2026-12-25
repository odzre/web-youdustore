<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('voucher_logs', function (Blueprint $table) {
            $table->string('id_games')->nullable()->after('order_id');
            $table->string('server_games')->nullable()->after('id_games');
        });
    }

    public function down()
    {
        Schema::table('voucher_logs', function (Blueprint $table) {
            $table->dropColumn(['id_games', 'server_games']);
        });
    }
};
