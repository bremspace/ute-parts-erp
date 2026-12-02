<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('produk') || Schema::hasColumn('produk', 'ikon')) {
            return;
        }

        Schema::table('produk', function (Blueprint $table): void {
            $table->string('ikon', 32)->nullable()->after('gambar');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('produk') && Schema::hasColumn('produk', 'ikon')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->dropColumn('ikon');
            });
        }
    }
};
