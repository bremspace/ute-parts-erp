<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('no_identitas', 32)->nullable()->after('email');
            $table->string('foto_identitas')->nullable()->after('no_identitas');
            $table->timestamp('telepon_terverifikasi_pada')->nullable()->after('foto_identitas');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropColumn(['no_identitas', 'foto_identitas', 'telepon_terverifikasi_pada']);
        });
    }
};
