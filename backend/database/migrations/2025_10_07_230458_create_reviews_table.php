<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->nullable();          // ID order: BJxxxxxxxxxxxx710
            $table->unsignedBigInteger('user_id')->nullable(); // user id (optional)
            $table->string('whatsapp', 30)->nullable();      // nomor WA
            $table->string('product_name')->nullable();      // nama game / judul produk
            $table->string('product')->nullable();           // varian produk
            $table->text('comment')->nullable();             // komentar
            $table->unsignedTinyInteger('rating')->default(5); // 1-5
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
