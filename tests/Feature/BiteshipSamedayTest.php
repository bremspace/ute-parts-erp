<?php

namespace Tests\Feature;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Marketplace\Jobs\BiteshipOrderJob;
use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Marketplace\Services\BiteshipService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\StokItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BiteshipSamedayTest extends TestCase
{
    use RefreshDatabase;

    private function siapCabang(): array
    {
        $cabang = Cabang::create([
            'kode' => 'CBG-BS', 'nama' => 'Cabang Biteship', 'is_active' => true,
            'latitude' => -6.2, 'longitude' => 106.8,
        ]);
        $gudang = Gudang::create([
            'cabang_id' => $cabang->id, 'kode' => 'GDG-BS', 'nama' => 'Gudang Biteship', 'is_active' => true,
        ]);
        $produk = Produk::create([
            'kode' => 'PRD-BS', 'nama' => 'LCD Test', 'slug' => 'lcd-test',
            'kategori' => 'LCD', 'kondisi' => 'baru',
            'harga_beli' => 50000, 'harga_jual_retail' => 100000, 'is_active' => true,
        ]);
        StokItem::create([
            'cabang_id' => $cabang->id, 'gudang_id' => $gudang->id, 'produk_id' => $produk->id,
            'jumlah' => 10, 'kondisi' => 'baik',
        ]);

        return [$cabang, $produk];
    }

    public function test_origin_memakai_koordinat_cabang_asli(): void
    {
        [$cabang, $produk] = $this->siapCabang();

        $origins = app(BiteshipService::class)->resolveOrigins([
            ['produk_id' => $produk->id, 'jumlah' => 1],
        ]);

        $this->assertSame([[-6.2, 106.8]], $origins);
    }

    public function test_job_membuat_order_biteship_setelah_pembayaran_lunas(): void
    {
        app(KonfigurasiService::class)->set('biteship_gateway_config', [
            'api_key' => 'bite_test_key',
            'origin_type' => 'closest_branch',
        ], 'Biteship test');

        [$cabang, $produk] = $this->siapCabang();
        $pelanggan = Pelanggan::create([
            'nama' => 'Customer Sameday', 'telepon' => '081200009999', 'status' => 'aktif',
        ]);
        $trx = Transaksi::create([
            'no_transaksi' => 'MP-BS-0001', 'cabang_id' => $cabang->id,
            'pelanggan_id' => $pelanggan->id, 'status' => 'lunas',
            'total_akhir' => 100000, 'subtotal' => 100000,
            'jumlah_bayar' => 100000, 'kembalian' => 0,
            'diskon_nominal' => 0, 'pajak_nominal' => 0,
        ]);
        DB::table('transaksi_item')->insert([
            'transaksi_id' => $trx->id, 'produk_id' => $produk->id, 'jumlah' => 1,
            'harga_satuan' => 100000, 'subtotal' => 100000, 'hpp' => 50000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $pengiriman = Pengiriman::create([
            'transaksi_id' => $trx->id, 'kurir' => 'Gojek', 'layanan' => 'Instant',
            'ongkir' => 15000, 'nama_penerima' => $pelanggan->nama,
            'alamat_tujuan' => 'Jl. Test No. 1', 'kode_pos_tujuan' => '12345',
            'telepon_tujuan' => $pelanggan->telepon, 'status' => 'pending',
        ]);

        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'order_id' => 'BPS-1', 'tracking_id' => 'TRK-BS-1', 'status' => 'pending',
            ], 200),
        ]);

        (new BiteshipOrderJob($pengiriman->id))->handle(app(BiteshipService::class));

        $this->assertDatabaseHas('pengiriman', [
            'id' => $pengiriman->id,
            'tracking_id' => 'TRK-BS-1',
            'status' => 'dikirim',
        ]);
        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/orders')
                && $request['courier_company'] === 'Gojek'
                && $request['destination']['postal_code'] === '12345';
        });
    }
}
