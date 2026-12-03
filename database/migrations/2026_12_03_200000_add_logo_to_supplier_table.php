<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('supplier') || Schema::hasColumn('supplier', 'logo')) {
            return;
        }

        Schema::table('supplier', function (Blueprint $table): void {
            $table->string('logo')->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier') && Schema::hasColumn('supplier', 'logo')) {
            Schema::table('supplier', function (Blueprint $table): void {
                $table->dropColumn('logo');
            });
        }
    }
};
