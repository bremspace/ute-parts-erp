<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_penjualan_item', function (Blueprint $table): void {
            if (! Schema::hasColumn('return_penjualan_item', 'label_token')) {
                $table->string('label_token', 64)->nullable()->unique()->after('status_karantina');
            }
            if (! Schema::hasColumn('return_penjualan_item', 'label_printed_at')) {
                $table->timestamp('label_printed_at')->nullable()->after('label_token');
            }
        });

        foreach (DB::table('return_penjualan_item')->whereNull('label_token')->pluck('id') as $id) {
            DB::table('return_penjualan_item')->where('id', $id)->update([
                'label_token' => Str::random(40),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('return_penjualan_item', function (Blueprint $table): void {
            $table->dropColumn(['label_token', 'label_printed_at']);
        });
    }
};
