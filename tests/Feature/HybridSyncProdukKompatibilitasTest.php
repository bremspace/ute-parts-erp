<?php

namespace Tests\Feature;

use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Services\HybridSyncProcessorService;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Wms\Services\ProdukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HybridSyncProdukKompatibilitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_produk_upsert_menyalin_relasi_kompatibilitas_hp_ke_client(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.remote_url' => 'https://uteparts.id',
        ]);

        $tipe = TipeHp::create([
            'merk' => 'Infinix',
            'model' => 'Smart 4 Plus',
            'kode_produk' => 'X655',
            'nama' => 'Infinix Smart 4 Plus (X655)',
            'is_active' => true,
        ]);
        $tipeUuid = (string) Str::uuid();
        $tipe->setAttribute('sync_uuid', $tipeUuid);
        $tipe->saveQuietly();

        $produkUuid = (string) Str::uuid();
        $payload = [
            'id' => 4326,
            'sync_uuid' => $produkUuid,
            'nama' => 'LCD Smart 4 Plus',
            'slug' => 'lcd-smart-4-plus',
            'barcode' => '030523',
            'kondisi' => 'baru',
            'satuan' => 'pcs',
            'harga_beli' => 0,
            'harga_jual_retail' => 0,
            'kompatibilitas_hp' => [[
                'merk' => 'Infinix',
                'model' => 'Smart 4 Plus',
                'nama' => 'Infinix Smart 4 Plus (X655)',
                'kode_produk' => 'X655',
            ]],
            'tipe_hps' => [[
                'id' => 730,
                'sync_uuid' => $tipeUuid,
                'merk' => 'Infinix',
                'model' => 'Smart 4 Plus',
                'nama' => 'Infinix Smart 4 Plus (X655)',
                'kode_produk' => 'X655',
            ]],
            'updated_at' => now()->toIso8601String(),
        ];

        $hasil = app(HybridSyncProcessorService::class)->process([
            'sync_uuid' => (string) Str::uuid(),
            'event_type' => 'produk.upsert',
            'source_node' => 'CLOUD',
            'payload' => $payload,
        ]);

        $this->assertTrue($hasil['success'], $hasil['message']);
        $produkId = Produk::where('sync_uuid', $produkUuid)->value('id');
        $this->assertNotNull($produkId);
        $this->assertDatabaseHas('kompatibilitas_produk_tipe_hp', [
            'produk_id' => (int) $produkId,
            'tipe_hp_id' => $tipe->id,
        ]);
    }

    public function test_observer_produk_mengirim_relasi_tipe_hps(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'cloud_storefront',
            'sync.remote_url' => '',
        ]);

        $tipe = TipeHp::create([
            'merk' => 'Infinix',
            'model' => 'Smart 4 Plus',
            'kode_produk' => 'X655',
            'nama' => 'Infinix Smart 4 Plus (X655)',
            'is_active' => true,
        ]);

        $produk = Produk::create([
            'nama' => 'LCD Smart 4 Plus',
            'slug' => 'lcd-smart-4-plus-obs',
            'barcode' => 'BC-KOMP-1',
            'kategori' => 'Umum',
            'kondisi' => 'baru',
            'satuan' => 'pcs',
            'harga_beli' => 0,
            'harga_jual_retail' => 0,
            'is_active' => true,
        ]);

        app(ProdukService::class)->updateProduk(
            produkId: $produk->id,
            nama: $produk->nama,
            kategori: 'Umum',
            brand: null,
            model: null,
            kondisi: 'baru',
            hargaBeli: 0,
            hargaJual: 0,
            tipeHpIds: [$tipe->id]
        );

        $outbox = HybridSyncOutbox::where('event_type', 'produk.upsert')
            ->where('entity_id', $produk->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($tipe->id, $outbox->payload['tipe_hps'][0]['id'] ?? null);
    }
}
