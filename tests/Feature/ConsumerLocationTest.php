<?php

namespace Tests\Feature;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Marketplace\Livewire\CustomerAccount;
use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Marketplace\Services\OrderService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\StokItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ConsumerLocationTest extends TestCase
{
    use RefreshDatabase;

    private function buatPelanggan(): Pelanggan
    {
        $pelanggan = Pelanggan::create([
            'nama' => 'Pelanggan Lokasi',
            'telepon' => '081299998888',
            'password' => Hash::make('secret123'),
            'status' => 'aktif',
            'alamat' => 'Jl. Mawar No. 12',
        ]);
        $this->actingAs($pelanggan, 'customer');

        return $pelanggan;
    }

    public function test_kolom_koordinat_tersedia(): void
    {
        $this->assertTrue(Schema::hasColumn('pelanggan', 'latitude'));
        $this->assertTrue(Schema::hasColumn('pelanggan', 'longitude'));
        $this->assertTrue(Schema::hasColumn('pengiriman', 'latitude_tujuan'));
        $this->assertTrue(Schema::hasColumn('pengiriman', 'longitude_tujuan'));
    }

    public function test_profil_menyimpan_titik_lokasi_konsumen(): void
    {
        $pelanggan = $this->buatPelanggan();

        Livewire::test(CustomerAccount::class)
            ->set('latitude', '-6.3000000')
            ->set('longitude', '106.7000000')
            ->call('simpanProfil')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('pelanggan', [
            'id' => $pelanggan->id,
            'latitude' => -6.3,
            'longitude' => 106.7,
        ]);
    }

    public function test_satu_koordinat_saja_ditolak_di_profil(): void
    {
        $pelanggan = $this->buatPelanggan();

        Livewire::test(CustomerAccount::class)
            ->set('latitude', '-6.3000000')
            ->call('simpanProfil')
            ->assertHasErrors('latitude');

        $this->assertDatabaseMissing('pelanggan', [
            'id' => $pelanggan->id,
            'latitude' => -6.3,
        ]);
    }

    public function test_koordinat_tujuan_tersimpan_di_pengiriman(): void
    {
        $cabang = Cabang::create([
            'kode' => 'LOC-'.Str::random(4),
            'nama' => 'Cabang Lokasi',
            'is_active' => true,
        ]);
        $gudang = Gudang::create([
            'cabang_id' => $cabang->id,
            'kode' => 'GDG-'.Str::random(4),
            'nama' => 'Gudang Lokasi',
            'is_active' => true,
        ]);
        $produk = Produk::create([
            'kode' => 'PRD-'.Str::random(6),
            'nama' => 'Baterai Lokasi',
            'slug' => 'baterai-lokasi-'.Str::random(4),
            'kategori' => 'Sparepart',
            'kondisi' => 'baru',
            'harga_beli' => 70000,
            'harga_jual_retail' => 100000,
            'is_active' => true,
        ]);
        StokItem::create([
            'cabang_id' => $cabang->id,
            'gudang_id' => $gudang->id,
            'produk_id' => $produk->id,
            'jumlah' => 10,
            'kondisi' => 'baik',
        ]);

        $pelanggan = Pelanggan::create([
            'nama' => 'Pelanggan Kirim',
            'telepon' => '081277776666',
            'status' => 'aktif',
            'alamat' => 'Jl. Kirim No. 3',
        ]);

        $order = app(OrderService::class)->buatOrder(
            $pelanggan,
            [['produk_id' => $produk->id, 'sku_variant_id' => null, 'jumlah' => 1]],
            $cabang->id,
            'pengiriman',
            '',
            [
                'nama_penerima' => $pelanggan->nama,
                'telepon_tujuan' => $pelanggan->telepon,
                'alamat_tujuan' => 'Jl. Kirim No. 3',
                'latitude' => -6.2500000,
                'longitude' => 106.7500000,
            ]
        );

        $this->assertDatabaseHas('pengiriman', [
            'transaksi_id' => $order->id,
            'latitude_tujuan' => -6.25,
            'longitude_tujuan' => 106.75,
        ]);
        $this->assertNotNull(Pengiriman::where('transaksi_id', $order->id)->first());
    }
}
