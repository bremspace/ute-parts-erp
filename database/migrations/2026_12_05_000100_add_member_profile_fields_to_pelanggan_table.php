<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table): void {
            $table->string('nama_toko', 255)->nullable()->after('nama');
            $table->string('jenis_identitas', 20)->nullable()->after('no_identitas');
            $table->string('foto_selfie', 255)->nullable()->after('foto_identitas');
            $table->string('tempat_lahir', 100)->nullable()->after('tanggal_lahir');
            $table->enum('jenis_kelamin', ['laki-laki', 'perempuan'])->nullable()->after('tempat_lahir');
            $table->string('provinsi', 100)->nullable()->after('alamat');
            $table->string('kecamatan', 100)->nullable()->after('kota');
            $table->string('kode_pos', 10)->nullable()->after('kecamatan');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table): void {
            $table->dropColumn([
                'nama_toko',
                'jenis_identitas',
                'foto_selfie',
                'tempat_lahir',
                'jenis_kelamin',
                'provinsi',
                'kecamatan',
                'kode_pos',
            ]);
        });
    }
};
