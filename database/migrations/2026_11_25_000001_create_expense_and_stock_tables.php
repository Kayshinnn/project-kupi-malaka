<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Bahan Baku & Stok (Ingredients & Stock)
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('Bahan Baku Makanan'); // Bahan Baku Makanan, Bahan Minuman, Operasional & Kebersihan, Kemasan & Perlengkapan
            $table->string('unit')->default('kg'); // kg, g, L, ml, pcs, pack, ikat, kaleng, botol
            $table->decimal('current_stock', 10, 2)->default(0);
            $table->decimal('minimum_stock', 10, 2)->default(5);
            $table->decimal('last_purchased_price', 12, 2)->default(0);
            $table->timestamps();
        });

        // 2. Tabel Transaksi Belanja Harian (Expense / Purchase Transactions)
        Schema::create('expense_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique(); // e.g. TRX-BLJ-20261125-0001
            $table->dateTime('transaction_date');
            $table->string('buyer_name');
            $table->string('payment_method')->default('Tunai'); // Tunai, Transfer Bank
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->enum('status', ['tersimpan', 'draft'])->default('tersimpan');
            $table->string('receipt_photo')->nullable(); // file path in public/storage
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        // 3. Tabel Detail Item Belanja (Expense Items)
        Schema::create('expense_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('expense_transactions')->onDelete('cascade');
            $table->unsignedBigInteger('ingredient_id')->nullable();
            $table->string('item_name');
            $table->string('category')->default('Bahan Baku Makanan');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit')->default('kg');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('ingredient_id')->references('id')->on('ingredients')->onDelete('set null');
        });

        // 4. Tabel Mutasi Stok (Stock Mutations History)
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->onDelete('cascade');
            $table->enum('type', ['masuk', 'keluar', 'penyesuaian'])->default('masuk');
            $table->decimal('quantity', 10, 2);
            $table->decimal('stock_before', 10, 2)->default(0);
            $table->decimal('stock_after', 10, 2)->default(0);
            $table->string('reference_type')->default('purchase'); // purchase, usage, adjustment
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
        Schema::dropIfExists('expense_items');
        Schema::dropIfExists('expense_transactions');
        Schema::dropIfExists('ingredients');
    }
};
