<?php

namespace Tests\Feature;

use App\Modules\Sync\Services\HybridSyncProcessorService;
use App\Modules\Sync\Services\SyncMediaService;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Services\ProductImageHostService;
use App\Modules\Wms\Services\ProductImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductImageHostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'imagehost.enabled' => true,
            'imagehost.url' => 'https://img.uteparts.id',
            'imagehost.token' => 'test-machine-token',
        ]);
    }

    public function test_sanitize_sku_menghasilkan_nama_file_aman(): void
    {
        $this->assertSame('039438', ProductImageService::sanitizeSku(' 039438 '));
        $this->assertSame('abc-123', ProductImageService::sanitizeSku('ABC/123'));
        $this->assertSame('produk', ProductImageService::sanitizeSku('!!!'));
    }

    public function test_upload_memakai_sku_dan_index(): void
    {
        Http::fake([
            'https://img.uteparts.id/api/upload' => Http::response([
                'success' => true,
                'data' => [
                    'url' => 'https://img.uteparts.id/produk/039438-2.webp',
                    'thumb' => 'https://img.uteparts.id/produk/039438-2-thumb.webp',
                    'path' => 'produk/039438-2.webp',
                    'thumb_path' => 'produk/039438-2-thumb.webp',
                ],
            ]),
        ]);

        $result = app(ProductImageHostService::class)->upload('039438', 2, 'fake-webp-bytes', 'image/webp');

        $this->assertSame('https://img.uteparts.id/produk/039438-2.webp', $result['url']);
        Http::assertSent(fn ($request) => $request->url() === 'https://img.uteparts.id/api/upload'
            && $request->header('X-SKU')[0] === '039438'
            && $request->header('X-Index')[0] === '2');
    }

    public function test_scanner_mendaftarkan_file_manual_ke_produk(): void
    {
        $produk = Produk::create([
            'nama' => 'Produk Img',
            'slug' => 'produk-img',
            'harga_beli' => 1000,
            'harga_jual_retail' => 2000,
            'satuan' => 'pcs',
            'is_active' => true,
        ]);
        SkuVariant::create(['produk_id' => $produk->id, 'sku' => '039438', 'is_active' => true]);

        Http::fake([
            'https://img.uteparts.id/api/files' => Http::response([
                'success' => true,
                'data' => ['files' => [
                    ['name' => '039438.webp', 'url' => 'https://img.uteparts.id/produk/039438.webp', 'thumb' => 'https://img.uteparts.id/produk/039438-thumb.webp'],
                    ['name' => '039438-2.webp', 'url' => 'https://img.uteparts.id/produk/039438-2.webp', 'thumb' => 'https://img.uteparts.id/produk/039438-2-thumb.webp'],
                    ['name' => '039438-thumb.webp', 'url' => 'https://img.uteparts.id/produk/039438-thumb.webp', 'thumb' => 'https://img.uteparts.id/produk/039438-thumb.webp'],
                ]],
            ]),
        ]);

        Artisan::call('images:sync-from-host', ['--force' => true]);

        $produk->refresh();
        $this->assertSame('https://img.uteparts.id/produk/039438.webp', $produk->gambar);
        $foto = is_array($produk->foto) ? $produk->foto : (json_decode((string) $produk->foto, true) ?: []);
        $this->assertCount(2, $foto);
        $this->assertSame('https://img.uteparts.id/produk/039438-2.webp', $foto[1]['url']);
    }

    public function test_media_upload_dilewati_saat_host_aktif(): void
    {
        $result = app(SyncMediaService::class)->syncProdukPhotos();

        $this->assertSame(['scanned' => 0, 'queued' => 0, 'skipped' => 0], $result);
    }

    public function test_upload_baru_local_mau_masuk_outbox_media(): void
    {
        config(['imagehost.enabled' => false]);
        Storage::fake('public');
        config(['sync.enabled' => true, 'sync.node_role' => 'primary_store']);
        Storage::disk('public')->put('produk/test.webp', str_repeat('x', 32));

        Produk::create([
            'nama' => 'Produk Upload Baru',
            'slug' => 'produk-upload-baru',
            'harga_beli' => 1000,
            'harga_jual_retail' => 2000,
            'satuan' => 'pcs',
            'is_active' => true,
            'gambar' => '/storage/produk/test.webp',
        ]);

        $result = app(SyncMediaService::class)->syncProdukPhotos(500);

        $this->assertSame(1, $result['queued']);
        $this->assertDatabaseHas('hybrid_sync_outbox', ['event_type' => 'media.upload']);
    }

    public function test_media_upload_memakai_sync_uuid_bukan_id_lokal(): void
    {
        config(['sync.node_role' => 'cloud_storefront']);
        Http::fake([
            'https://img.uteparts.id/api/upload' => Http::response([
                'success' => true,
                'data' => [
                    'url' => 'https://img.uteparts.id/produk/sku-uiq76b.webp',
                    'thumb' => 'https://img.uteparts.id/produk/sku-uiq76b-thumb.webp',
                    'path' => 'produk/sku-uiq76b.webp',
                    'thumb_path' => 'produk/sku-uiq76b-thumb.webp',
                ],
            ]),
        ]);

        $produk = Produk::create([
            'nama' => 'Produk Cloud',
            'slug' => 'produk-cloud',
            'harga_beli' => 1000,
            'harga_jual_retail' => 2000,
            'satuan' => 'pcs',
            'is_active' => true,
        ]);
        // sync_uuid sengaja di-set lewat query builder: kolom ini bukan fillable
        // dan observer akan mengisi UUID baru bila dikirim lewat create().
        DB::table('produk')->where('id', $produk->id)->update(['sync_uuid' => 'abc-123']);
        SkuVariant::create(['produk_id' => $produk->id, 'sku' => 'SKU-UIQ76B', 'is_active' => true]);

        $im = imagecreatetruecolor(20, 20);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 0, 0));
        ob_start();
        imagepng($im);
        $bytes = ob_get_clean();
        imagedestroy($im);

        app(HybridSyncProcessorService::class)->process([
            'sync_uuid' => (string) Str::uuid(),
            'event_type' => 'media.upload',
            'source_node' => 'CLIENT-01',
            'created_at' => now()->toIso8601String(),
            'payload' => [
                'path' => 'produk/abc.webp',
                'base64' => base64_encode($bytes),
                'produk_id' => 999999, // ID lokal client yang salah di cloud
                'produk_sync_uuid' => 'abc-123',
                '_meta' => ['gambar' => '/storage/produk/abc.webp'],
            ],
        ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://img.uteparts.id/api/upload'
            && $request->header('X-SKU')[0] === 'sku-uiq76b');
        $this->assertStringStartsWith('https://img.uteparts.id/produk/sku-uiq76b.webp', $produk->fresh()->gambar);
    }

    public function test_scanner_tidak_menimpa_foto_utama_pilihan_user(): void
    {
        $produk = Produk::create([
            'nama' => 'Produk Foto Manual',
            'slug' => 'produk-foto-manual',
            'harga_beli' => 1000,
            'harga_jual_retail' => 2000,
            'satuan' => 'pcs',
            'is_active' => true,
        ]);
        SkuVariant::create(['produk_id' => $produk->id, 'sku' => '039438', 'is_active' => true]);

        DB::table('produk')->where('id', $produk->id)->update([
            'gambar' => 'https://img.uteparts.id/produk/039438-2.webp',
            'foto' => json_encode([
                ['url' => 'https://img.uteparts.id/produk/039438.webp', 'is_primary' => false],
                ['url' => 'https://img.uteparts.id/produk/039438-2.webp', 'is_primary' => true],
            ]),
        ]);

        Http::fake([
            'https://img.uteparts.id/api/files' => Http::response([
                'success' => true,
                'data' => ['files' => [
                    ['name' => '039438.webp', 'url' => 'https://img.uteparts.id/produk/039438.webp', 'thumb' => 'https://img.uteparts.id/produk/039438-thumb.webp'],
                    ['name' => '039438-2.webp', 'url' => 'https://img.uteparts.id/produk/039438-2.webp', 'thumb' => 'https://img.uteparts.id/produk/039438-2-thumb.webp'],
                ]],
            ]),
        ]);

        Artisan::call('images:sync-from-host', ['--force' => true]);

        $produk->refresh();
        $this->assertSame('https://img.uteparts.id/produk/039438-2.webp', $produk->gambar);
        $foto = is_array($produk->foto) ? $produk->foto : (json_decode((string) $produk->foto, true) ?: []);
        $utama = collect($foto)->first(fn ($f) => ! empty($f['is_primary']));
        $this->assertSame('https://img.uteparts.id/produk/039438-2.webp', $utama['url']);
        $this->assertCount(2, $foto);
    }

    public function test_hapus_foto_juga_menghapus_file_di_host(): void
    {
        Http::fake([
            'https://img.uteparts.id/api/delete' => Http::response(['success' => true]),
        ]);

        app(ProductImageService::class)->hapusFoto(
            'https://img.uteparts.id/produk/039438-2.webp',
            'https://img.uteparts.id/produk/039438-2-thumb.webp'
        );

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://img.uteparts.id/api/delete'
            && $request['name'] === '039438-2.webp');
        Http::assertSent(fn ($request) => $request->url() === 'https://img.uteparts.id/api/delete'
            && $request['name'] === '039438-2-thumb.webp');
    }
}
