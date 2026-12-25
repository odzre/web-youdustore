<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_logins', function (Blueprint $table) {
            $table->uuid('device_id')->nullable()->index()->after('user_id');
            $table->boolean('is_current_device')->default(false)->after('device_id');
            $table->timestamp('expired_at')->nullable()->after('last_active');
            $table->string('region')->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('user_logins', function (Blueprint $table) {
            $table->dropColumn([
                'device_id',
                'is_current_device',
                'expired_at',
                'region'
            ]);
        });
    }
};
