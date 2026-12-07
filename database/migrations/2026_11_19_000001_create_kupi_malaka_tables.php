<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->string('id')->primary(); // nasi, kuning, mihun, sagu, kwetiau, lauk, kopi, nonkopi, teh, cemilan
            $table->string('name');
            $table->string('group'); // Makanan, Minuman, Lainnya
            $table->string('addon_type'); // nasi, mi, lauk, kopi, nonkopi, teh, cemilan
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('addon_type'); // nasi, mi, lauk, kopi, nonkopi, teh, cemilan
            $table->string('name');
            $table->integer('price')->default(0);
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('category_id');
            $table->string('name');
            $table->integer('price');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->json('excluded_addons')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // e.g. #KM-1234
            $table->string('customer_name');
            $table->string('table_number')->default('-');
            $table->enum('order_type', ['Dine In', 'Take Away'])->default('Dine In');
            $table->enum('payment_method', ['Cash', 'QRIS'])->default('Cash');
            $table->enum('status', ['Menunggu Pembayaran', 'Sudah Dibayar', 'Selesai', 'Dibatalkan'])->default('Menunggu Pembayaran');
            $table->integer('total_amount')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->string('menu_name');
            $table->integer('price');
            $table->integer('quantity')->default(1);
            $table->integer('subtotal')->default(0);
            $table->json('addons_detail')->nullable(); // [{"name": "Telur", "price": 3000, "qty": 1}]
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_name')->default('Admin Kasir');
            $table->string('action'); // e.g. 'Konfirmasi Pembayaran #KM-1024', 'Login ke sistem'
            $table->string('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('categories');
    }
};
