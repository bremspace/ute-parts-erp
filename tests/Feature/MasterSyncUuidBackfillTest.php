<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterSyncUuidBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_uuid_master_diisi_deterministik(): void
    {
        DB::table('brands')->insert(['nama' => 'OEM Backfill', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('kategori_produk')->insert([
            'nama' => 'Pinset Backfill', 'slug' => 'pinset-backfill', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('kualitas_produk')->insert(['nama' => 'Standar Backfill', 'created_at' => now(), 'updated_at' => now()]);

        $migration = require database_path('migrations/2026_12_02_130000_backfill_sync_uuid_master_data.php');
        $migration->up();

        $brandUuid = DB::table('brands')->where('nama', 'OEM Backfill')->value('sync_uuid');
        $kategoriUuid = DB::table('kategori_produk')->where('slug', 'pinset-backfill')->value('sync_uuid');
        $kualitasUuid = DB::table('kualitas_produk')->where('nama', 'Standar Backfill')->value('sync_uuid');

        $this->assertNotEmpty($brandUuid);
        $this->assertNotEmpty($kategoriUuid);
        $this->assertNotEmpty($kualitasUuid);
        $this->assertSame(36, strlen((string) $brandUuid));

        $hash = md5('brand|'.mb_strtolower('OEM Backfill'));
        $expected = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-5'.substr($hash, 13, 3)
            .'-'.substr($hash, 16, 4).'-'.substr($hash, 20, 12);
        $this->assertSame($expected, $brandUuid);

        // UUID yang sudah ada tidak boleh ditimpa.
        DB::table('brands')->where('nama', 'OEM Backfill')->update(['sync_uuid' => 'existing-uuid-test']);
        $migration->up();
        $this->assertSame('existing-uuid-test', DB::table('brands')->where('nama', 'OEM Backfill')->value('sync_uuid'));
    }
}
