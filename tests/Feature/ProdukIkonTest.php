<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Services\ProdukService;
use Database\Seeders\AkunCoaSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProdukIkonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AkunCoaSeeder::class);
        $cabang = Cabang::create(['nama' => 'Cabang Utama', 'kode' => 'CBG-01', 'is_active' => true]);
        Gudang::create(['cabang_id' => $cabang->id, 'nama' => 'Gudang Pusat', 'kode' => 'GDG-01', 'is_active' => true]);
        $user = User::create([
            'name' => 'Admin Ikon',
            'email' => 'admin-ikon@test.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $user->assignRole('super-admin');
        $user->cabangs()->attach($cabang->id);
        session(['cabang_id' => $cabang->id]);
        $this->actingAs($user, 'web');
    }

    public function test_ikon_produk_bisa_disimpan_dan_diubah(): void
    {
        $service = app(ProdukService::class);

        $produk = $service->buatProduk(
            nama: 'Produk Ikon',
            kategori: 'Umum',
            brand: null,
            model: null,
            kondisi: 'baru',
            hargaBeli: 1000,
            hargaJual: 2000,
            ikon: '🔧'
        );

        $this->assertSame('🔧', $produk->fresh()->ikon);

        $service->updateProduk(
            produkId: $produk->id,
            nama: 'Produk Ikon',
            kategori: 'Umum',
            brand: null,
            model: null,
            kondisi: 'baru',
            hargaBeli: 1000,
            hargaJual: 2000,
            ikon: '📦'
        );

        $this->assertSame('📦', $produk->fresh()->ikon);
    }

    public function test_ikon_kosong_disimpan_null(): void
    {
        $produk = app(ProdukService::class)->buatProduk(
            nama: 'Tanpa Ikon',
            kategori: 'Umum',
            brand: null,
            model: null,
            kondisi: 'baru',
            hargaBeli: 1000,
            hargaJual: 2000,
            ikon: '   '
        );

        $this->assertNull($produk->fresh()->ikon);
    }
}
