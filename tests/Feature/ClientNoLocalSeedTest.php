<?php

namespace Tests\Feature;

use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Wms\Models\KategoriProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientNoLocalSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_mode_tidak_mengirim_master_lokal_ke_outbox(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.client_mode' => true,
        ]);

        KategoriProduk::create([
            'nama' => 'Kategori Lokal Uji',
            'slug' => 'kategori-lokal-uji',
            'is_active' => true,
        ]);

        $this->assertSame(0, HybridSyncOutbox::where('event_type', 'kategori_produk.upsert')->count());
    }

    public function test_halaman_bootstrap_bisa_dibuka_tanpa_login_sebelum_sync(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.client_mode' => true,
        ]);

        $this->get('/app/client-bootstrap')->assertOk()->assertSee('Shared Secret');
    }
}
