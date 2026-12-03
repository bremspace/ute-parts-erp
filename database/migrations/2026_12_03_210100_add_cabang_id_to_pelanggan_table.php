<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pelanggan') || Schema::hasColumn('pelanggan', 'cabang_id')) {
            return;
        }

        Schema::table('pelanggan', function (Blueprint $table): void {
            $table->foreignId('cabang_id')->nullable()->after('id')->constrained('cabang')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('pelanggan') && Schema::hasColumn('pelanggan', 'cabang_id')) {
            Schema::table('pelanggan', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('cabang_id');
            });
        }
    }
};
