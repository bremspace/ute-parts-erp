<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->string('tujuan', 100)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->string('tujuan', 100)->default('catat')->change();
        });
    }
};
