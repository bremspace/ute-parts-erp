<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\ProdukSatuanKonversi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogProductBadgesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        app(WebKonsumenService::class)->clearCache();
    }

    public function test_badge_katalog_bisa_diatur_dan_harga_box_dihitung_otomatis(): void
    {
        $kualitas = KualitasProduk::firstOrCreate([
            'nama' => 'Original Test Badge',
        ], [
            'is_active' => true,
        ]);

        $produk = Produk::create([
            'nama' => 'LCD Test',
            'slug' => 'lcd-test-badge',
            'barcode' => 'BADGE-1',
            'kategori' => 'Umum',
            'kondisi' => 'baru',
            'satuan' => 'pcs',
            'kualitas_id' => $kualitas->id,
            'harga_beli' => 5000,
            'harga_jual_retail' => 10000,
            'is_active' => true,
        ]);

        ProdukSatuanKonversi::create([
            'produk_id' => $produk->id,
            'satuan_kode' => 'box',
            'satuan_asal' => 'pcs',
            'faktor_konversi' => 10,
            'harga_jual' => 90000,
        ]);

        app(WebKonsumenService::class)->saveSettings([
            'catalog_badges' => [
                'kualitas' => true,
                'kondisi' => true,
                'stok' => true,
                'garansi' => false,
                'box_price' => true,
                'box_saving' => true,
            ],
        ]);

        $produk->load(['kualitas', 'tipeHps', 'satuanKonversi']);
        $badges = app(WebKonsumenService::class)->productBadges($produk, [
            'harga' => 10000.0,
            'harga_dasar' => 12000.0,
            'diskon_nominal' => 2000.0,
            'tier' => 'retail',
        ], 3);

        $labels = array_column($badges, 'label');

        $this->assertContains('Original Test Badge', $labels);
        $this->assertContains('Baru', $labels);
        $this->assertNotContains('Garansi Toko', $labels);

        $box = app(WebKonsumenService::class)->boxPriceInfo($produk, [
            'harga' => 10000.0,
            'harga_dasar' => 12000.0,
            'diskon_nominal' => 2000.0,
            'tier' => 'retail',
        ]);
        $this->assertSame('Rp 90.000 / box · Hemat Rp 10.000', $box['label'] ?? null);
    }

    public function test_semua_badge_bisa_dimatikan(): void
    {
        app(WebKonsumenService::class)->saveSettings([
            'catalog_badges' => [
                'kualitas' => false,
                'kondisi' => false,
                'stok' => false,
                'tier' => false,
                'garansi' => false,
                'kompatibilitas' => false,
                'box_price' => false,
            ],
        ]);

        Cache::flush();
        app(WebKonsumenService::class)->clearCache();

        $produk = Produk::create([
            'nama' => 'LCD Kosong Badge',
            'slug' => 'lcd-kosong-badge',
            'barcode' => 'BADGE-2',
            'kategori' => 'Umum',
            'kondisi' => 'baru',
            'satuan' => 'pcs',
            'harga_jual_retail' => 10000,
            'is_active' => true,
        ]);
        $produk->load(['kualitas', 'tipeHps', 'satuanKonversi']);

        $this->assertSame([], app(WebKonsumenService::class)->productBadges($produk, [
            'harga' => 10000.0,
            'harga_dasar' => 10000.0,
            'diskon_nominal' => 0.0,
            'tier' => 'retail',
        ], 5));
    }
}
