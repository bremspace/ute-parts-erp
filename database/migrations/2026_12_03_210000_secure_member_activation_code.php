<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pelanggan_kode_aktivasi') || Schema::hasColumn('pelanggan_kode_aktivasi', 'kode_hash')) {
            return;
        }

        Schema::table('pelanggan_kode_aktivasi', function (Blueprint $table): void {
            $table->string('kode_hash', 255)->nullable()->after('kode');
            $table->unsignedSmallInteger('attempts')->default(0)->after('kode_hash');
            $table->timestamp('locked_until')->nullable()->after('attempts');
            $table->index(['pelanggan_id', 'kode_hash']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('pelanggan_kode_aktivasi') && Schema::hasColumn('pelanggan_kode_aktivasi', 'kode_hash')) {
            Schema::table('pelanggan_kode_aktivasi', function (Blueprint $table): void {
                $table->dropIndex(['pelanggan_id', 'kode_hash']);
                $table->dropColumn(['kode_hash', 'attempts', 'locked_until']);
            });
        }
    }
};
