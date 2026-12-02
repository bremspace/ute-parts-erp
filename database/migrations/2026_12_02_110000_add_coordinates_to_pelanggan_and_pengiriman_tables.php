<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Titik lokasi konsumen & titik tujuan pengiriman (untuk kurir/sameday manual). */
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('alamat');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('pengiriman', function (Blueprint $table) {
            $table->decimal('latitude_tujuan', 10, 7)->nullable()->after('alamat_tujuan');
            $table->decimal('longitude_tujuan', 10, 7)->nullable()->after('latitude_tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('pengiriman', function (Blueprint $table) {
            $table->dropColumn(['latitude_tujuan', 'longitude_tujuan']);
        });
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
