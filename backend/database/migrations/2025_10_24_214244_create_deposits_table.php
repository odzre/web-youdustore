<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('invoice_number')->unique();         // reff_id Tokopay
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('payment_method_id')->nullable();

            // Info pembayaran
            $table->string('payment_name');                     // Nama channel
            $table->string('payment_method');                   // Kode channel (QRIS_CUSTOM, BRIVA, dsb)
            $table->string('payment_code')->nullable();         // Bisa QR link / nomor VA / checkout URL
            $table->bigInteger('amount');                       // Nominal
            $table->bigInteger('fee')->default(0);              // Biaya tambahan
            $table->bigInteger('total_amount');                 // Total bayar
            $table->enum('payment_status', ['UNPAID', 'PAID', 'EXPIRED', 'FAILED'])->default('UNPAID');
            $table->json('payment_instructions')->nullable();   // Panduan Tokopay
            $table->string('status_desc')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('payment_method_id')->references('id')->on('payment_methods')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
