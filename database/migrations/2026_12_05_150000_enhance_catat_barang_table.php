<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->foreignId('rak_id')->nullable()->after('supplier_id')->constrained('rak')->nullOnDelete();
            $table->string('tujuan', 20)->default('catat')->after('jumlah');
            $table->index(['cabang_id', 'tujuan']);
        });
    }

    public function down(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->dropIndex(['cabang_id', 'tujuan']);
            $table->dropForeign(['rak_id']);
            $table->dropColumn(['rak_id', 'tujuan']);
        });
    }
};
