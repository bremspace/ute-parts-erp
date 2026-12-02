<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kode pos tujuan wajib untuk order kurir/sameday Biteship. */
    public function up(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->string('kode_pos_tujuan', 10)->nullable()->after('alamat_tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dropColumn('kode_pos_tujuan');
        });
    }
};
