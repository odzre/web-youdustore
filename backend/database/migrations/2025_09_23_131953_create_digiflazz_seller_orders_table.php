<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('digiflazz_seller_orders', function (Blueprint $table) {
            $table->id();

            $table->string('order_id')->unique();
            $table->string('ref_id')->nullable()->index();
            $table->string('reference_number')->nullable();

            $table->string('provider')->nullable();
            $table->string('product')->nullable();
            $table->string('code_product')->nullable();
            $table->string('type')->nullable();

            $table->string('target')->nullable();
            $table->string('zone')->nullable();
            $table->string('username')->nullable();

            $table->enum('buy_status', ['Pending', 'Proses', 'Sukses', 'Gagal'])->default('Pending');
            $table->double('price', 16, 2)->default(0);
            $table->double('seller_price', 16, 2)->default(0);
            $table->double('profit', 16, 2)->default(0);

            $table->string('serial_number')->nullable();
            $table->text('df_message')->nullable();
            $table->text('note')->nullable();

            $table->timestamps(); // created_at, updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('digiflazz_seller_orders');
    }
};
