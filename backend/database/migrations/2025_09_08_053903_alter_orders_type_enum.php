<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
    {
        // ✅ tambahkan Prepaid + Manual
        DB::statement("ALTER TABLE orders MODIFY `type` ENUM('Umum','Akun','Prepaid','Manual') NOT NULL DEFAULT 'Umum'");
    }

    public function down(): void
    {
        // rollback ke kondisi lama (cuma Umum + Akun)
        DB::statement("ALTER TABLE orders MODIFY `type` ENUM('Umum','Akun') NOT NULL DEFAULT 'Umum'");
    }
};
