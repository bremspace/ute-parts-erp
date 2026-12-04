<?php

namespace Tests\Feature;

use App\Modules\Wms\Models\KategoriProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KategoriUrutanTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategori_baru_tanpa_urutan_otomatis_di_akhir_sibling(): void
    {
        $parent = KategoriProduk::create(['nama' => 'Parent Urutan', 'urutan' => 1]);

        $a = KategoriProduk::create(['nama' => 'Anak A', 'parent_id' => $parent->id]);
        $b = KategoriProduk::create(['nama' => 'Anak B', 'parent_id' => $parent->id]);

        $this->assertSame(1, (int) $a->urutan);
        $this->assertSame(2, (int) $b->urutan);
    }

    public function test_backfill_mengisi_urutan_lama_yang_masih_nol(): void
    {
        $parent = KategoriProduk::create(['nama' => 'Parent Lama', 'urutan' => 1]);

        $idA = DB::table('kategori_produk')->insertGetId([
            'nama' => 'Lama A',
            'slug' => 'lama-a',
            'parent_id' => $parent->id,
            'urutan' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $idB = DB::table('kategori_produk')->insertGetId([
            'nama' => 'Lama B',
            'slug' => 'lama-b',
            'parent_id' => $parent->id,
            'urutan' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::put('shop.categories.tree.v1', ['stale' => true], 3600);

        Artisan::call('kategori:backfill-urutan', ['--force' => true]);

        $this->assertFalse(Cache::has('shop.categories.tree.v1'));
        $this->assertSame(1, (int) DB::table('kategori_produk')->where('id', $idA)->value('urutan'));
        $this->assertSame(2, (int) DB::table('kategori_produk')->where('id', $idB)->value('urutan'));
    }
}
