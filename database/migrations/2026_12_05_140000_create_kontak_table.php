<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('telepon', 20);
            $table->text('alamat')->nullable();
            $table->string('grup', 100)->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamps();

            $table->index(['cabang_id', 'grup']);
            $table->index('telepon');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak');
    }
};
