<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah dari ENUM ke VARCHAR agar bisa menampung type apapun
        // (Turkey, Brazil, PH, Global, Umum, Akun, Prepaid, Manual, dll)
        DB::statement("ALTER TABLE orders MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'Umum'");
    }

    public function down(): void
    {
        // Rollback ke ENUM sebelumnya
        DB::statement("ALTER TABLE orders MODIFY `type` ENUM('Umum','Akun','Prepaid','Manual') NOT NULL DEFAULT 'Umum'");
    }
};
