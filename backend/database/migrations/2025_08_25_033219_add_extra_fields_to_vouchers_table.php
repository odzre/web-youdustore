<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('vouchers', 'min_amount')) {
                $table->integer('min_amount')->nullable()->after('max_discount');
            }
            if (!Schema::hasColumn('vouchers', 'max_daily_usage')) {
                $table->integer('max_daily_usage')->nullable()->after('usage_limit');
            }
            if (!Schema::hasColumn('vouchers', 'max_usage_per_id')) {
                $table->integer('max_usage_per_id')->nullable()->after('max_daily_usage');
            }
            if (!Schema::hasColumn('vouchers', 'max_usage_per_ip')) {
                $table->integer('max_usage_per_ip')->nullable()->after('max_usage_per_id');
            }
            if (!Schema::hasColumn('vouchers', 'max_usage_per_device')) {
                $table->integer('max_usage_per_device')->nullable()->after('max_usage_per_ip');
            }
            if (!Schema::hasColumn('vouchers', 'note')) {
                $table->string('note')->nullable()->after('max_usage_per_device');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'min_amount',
                'max_daily_usage',
                'max_usage_per_id',
                'max_usage_per_ip',
                'max_usage_per_device',
                'note',
            ]);
        });
    }
};
