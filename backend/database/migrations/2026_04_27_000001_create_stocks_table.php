<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('type', 50); // apps_premium / voucher
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('pin')->nullable();
            $table->string('voucher_code')->nullable();
            $table->string('status', 20)->default('available'); // available / sold
            $table->string('order_id')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->index(['product_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
