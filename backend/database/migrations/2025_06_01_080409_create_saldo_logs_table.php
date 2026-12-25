<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSaldoLogsTable extends Migration
{
    public function up()
    {
        Schema::create('saldo_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['debit', 'credit']); 
            $table->decimal('amount', 16, 2);

            // ✅ Tambahan kolom saldo sebelum & sesudah transaksi
            $table->decimal('amount_before', 16, 2)->nullable();
            $table->decimal('amount_after', 16, 2)->nullable();

            $table->string('description')->nullable();
            $table->string('order_id')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('saldo_logs');
    }
}
