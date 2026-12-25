<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE orders 
            MODIFY payment_status 
            ENUM('UNPAID','PAID','EXPIRED','FAILED','REFUNDED')
            DEFAULT 'UNPAID'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE orders 
            MODIFY payment_status 
            ENUM('UNPAID','PAID','EXPIRED','FAILED')
            DEFAULT 'UNPAID'
        ");
    }
};
