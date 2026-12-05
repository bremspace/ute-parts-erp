<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catat_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('produk_id')->nullable()->constrained('produk')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->nullOnDelete();
            $table->string('barcode', 100);
            $table->string('nama_barang');
            $table->decimal('jumlah', 12, 2)->default(1);
            $table->string('catatan', 500)->nullable();
            $table->timestamps();

            $table->index(['cabang_id', 'created_at']);
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catat_barang');
    }
};
