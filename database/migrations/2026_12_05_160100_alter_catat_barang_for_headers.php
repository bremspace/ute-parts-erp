<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->foreignId('catat_barang_header_id')->nullable()->after('id')->constrained('catat_barang_headers')->nullOnDelete();
            $table->decimal('harga_beli', 14, 2)->default(0)->after('jumlah');
            $table->index('catat_barang_header_id');
        });

        // Baris lama dipindah ke header per cabang + tanggal agar history tetap terbaca.
        $rows = DB::table('catat_barang')->whereNull('catat_barang_header_id')->get();
        foreach ($rows->groupBy(fn ($r) => ($r->cabang_id ?? 0).'|'.Carbon::parse($r->created_at)->toDateString()) as $key => $group) {
            [$cabangId, $tanggal] = explode('|', $key);
            $headerId = DB::table('catat_barang_headers')->insertGetId([
                'cabang_id' => $cabangId === '0' ? null : (int) $cabangId,
                'user_id' => null,
                'keterangan' => 'Catatan lama ('.$tanggal.')',
                'tanggal' => $tanggal.' 00:00:00',
                'status' => 'selesai',
                'kolom_export' => null,
                'selesai_at' => $tanggal.' 23:59:59',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('catat_barang')->whereIn('id', $group->pluck('id')->all())
                ->update(['catat_barang_header_id' => $headerId, 'harga_beli' => 0]);
        }
    }

    public function down(): void
    {
        Schema::table('catat_barang', function (Blueprint $table) {
            $table->dropIndex(['catat_barang_header_id']);
            $table->dropForeign(['catat_barang_header_id']);
            $table->dropColumn(['catat_barang_header_id', 'harga_beli']);
        });
    }
};
