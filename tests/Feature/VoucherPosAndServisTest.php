<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Pos\Services\PosCheckoutService;
use App\Modules\Pos\Services\ReturnPenjualanService;
use App\Modules\Pos\Services\StrukTransaksiService;
use App\Modules\Pos\Services\TransaksiVoidService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\RbacBootstrapService;
use App\Modules\Servis\Models\JenisServis;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Servis\Services\ServisService;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\ScanResolverService;
use Database\Seeders\AkunCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherPosAndServisTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Cabang $cabang;

    private Gudang $gudang;

    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();
        app(RbacBootstrapService::class)->bootstrap();
        (new AkunCoaSeeder)->run();

        $this->cabang = Cabang::create(['nama' => 'Cabang Pusat', 'kode' => 'CBG-01', 'is_active' => true]);
        $this->gudang = Gudang::create(['cabang_id' => $this->cabang->id, 'nama' => 'Gudang Utama', 'kode' => 'GDG-01', 'is_active' => true]);

        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');

        $this->produk = Produk::create([
            'nama' => 'LCD iPhone 13',
            'sku' => 'LCD-IP13',
            'harga_beli' => 300000,
            'harga_jual_retail' => 500000,
            'satuan' => 'pcs',
            'is_active' => true,
        ]);

        StokItem::create([
            'produk_id' => $this->produk->id,
            'gudang_id' => $this->gudang->id,
            'jumlah' => 10,
        ]);
    }

    public function test_scan_resolver_mengenali_url_dan_kode_voucher(): void
    {
        app(VoucherService::class)->buatKampanye([
            'nama' => 'Scan Promo',
            'mode_kode' => 'single_public',
            'kode_utama' => 'SCAN20',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 20000,
        ], $this->owner);

        $resolver = app(ScanResolverService::class);
        $resUrl = $resolver->resolveVoucher('https://bremspace.com/v/SCAN20');
        $this->assertTrue($resUrl['found']);
        $this->assertEquals('promo_voucher', $resUrl['type']);
        $this->assertEquals('SCAN20', $resUrl['kode']);
    }

    public function test_pos_checkout_struk_retur_dan_void_terintegrasi_voucher(): void
    {
        $campaign = app(VoucherService::class)->buatKampanye([
            'nama' => 'POS Diskon 50rb',
            'mode_kode' => 'single_public',
            'kode_utama' => 'POS50',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 50000,
            'kuota_total' => 5,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        $trx = app(PosCheckoutService::class)->checkout([
            'cabang_id' => $this->cabang->id,
            'kasir_id' => $this->owner->id,
            'gudang_id' => $this->gudang->id,
            'subtotal' => 500000,
            'voucher_kode' => 'POS50',
            'voucher_klaim_nama' => 'Walkin IG',
            'voucher_klaim_telepon' => '081277776666',
            'dpp' => 450000,
            'pajak_nominal' => 0,
            'total_akhir' => 450000,
            'metode_bayar' => 'tunai',
            'jumlah_bayar' => 450000,
            'kembalian' => 0,
        ], [[
            'produk_id' => $this->produk->id,
            'jumlah' => 1,
            'harga_satuan' => 500000,
            'subtotal' => 500000,
        ]]);

        $this->assertEquals('POS50', $trx->voucher_kode);
        $this->assertEquals(50000.0, (float) $trx->diskon_voucher);
        $this->assertNotNull($trx->pelanggan_id);
        $this->assertEquals(1, $campaign->fresh()->kuota_terpakai);

        // Struk
        $struk = app(StrukTransaksiService::class)->build($trx);
        $this->assertEquals(50000.0, $struk['diskon_voucher']);
        $this->assertStringContainsString('POS50', (string) $struk['voucher']);
        $this->assertEquals(450000.0, $struk['dpp']);

        // Void mengembalikan kuota voucher
        app(TransaksiVoidService::class)->voidTransaksi($trx, $this->owner, 'Salah input');
        $this->assertEquals(0, $campaign->fresh()->kuota_terpakai);
        $this->assertDatabaseHas('voucher_redemptions', [
            'transaksi_id' => $trx->id,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_retur_penjualan_menghitung_refund_neto_setelah_voucher(): void
    {
        app(VoucherService::class)->buatKampanye([
            'nama' => 'Retur Test 100rb',
            'mode_kode' => 'single_public',
            'kode_utama' => 'NET100',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 100000,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        $member = Pelanggan::create([
            'nama' => 'Pelanggan Retur',
            'telepon' => '6281255554444',
            'tipe_konsumen' => 'retail',
            'status' => 'aktif',
        ]);

        $trx = app(PosCheckoutService::class)->checkout([
            'cabang_id' => $this->cabang->id,
            'kasir_id' => $this->owner->id,
            'pelanggan_id' => $member->id,
            'gudang_id' => $this->gudang->id,
            'subtotal' => 500000,
            'voucher_kode' => 'NET100',
            'dpp' => 400000,
            'pajak_nominal' => 0,
            'total_akhir' => 400000,
            'metode_bayar' => 'tunai',
            'jumlah_bayar' => 400000,
            'kembalian' => 0,
        ], [[
            'produk_id' => $this->produk->id,
            'jumlah' => 1,
            'harga_satuan' => 500000,
            'subtotal' => 500000,
        ]]);

        $item = $trx->items()->firstOrFail();
        $retur = app(ReturnPenjualanService::class)->buatRetur(
            $trx,
            [['transaksi_item_id' => $item->id, 'jumlah' => 1, 'kondisi_barang' => 'baik', 'alasan' => 'Tidak cocok', 'tipe_penyelesaian' => 'refund']],
            'Tidak cocok',
            'kas',
            $this->owner->id
        );

        // Refund neto = 400.000 (bukan 500.000)
        $this->assertEquals(400000.0, (float) $retur->jumlah);
    }

    public function test_pelunasan_tiket_servis_dengan_voucher_promo(): void
    {
        $campaign = app(VoucherService::class)->buatKampanye([
            'nama' => 'Servis Hemat 25rb',
            'mode_kode' => 'single_public',
            'kode_utama' => 'SERVIS25',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 25000,
            'kanal_berlaku' => ['servis'],
        ], $this->owner);

        $jenis = JenisServis::create(['kode' => 'SRV-BTR', 'nama' => 'Ganti Baterai', 'biaya_jasa' => 150000, 'durasi_garansi_hari' => 30, 'is_active' => true]);
        $member = Pelanggan::create(['nama' => 'User Servis', 'telepon' => '6281233339999', 'tipe_konsumen' => 'retail', 'status' => 'aktif']);

        $tiket = TiketServis::create([
            'no_tiket' => 'SRV-TEST-001',
            'cabang_id' => $this->cabang->id,
            'jenis_servis_id' => $jenis->id,
            'pelanggan_id' => $member->id,
            'nama_pelanggan' => $member->nama,
            'telepon_pelanggan' => $member->telepon,
            'jenis_hp' => 'iPhone 13',
            'keluhan' => 'Baterai boros',
            'status' => 'selesai',
            'estimasi_biaya' => 150000,
            'tanggal_selesai' => now(),
            'dpp' => 150000,
            'ppn_nominal' => 0,
            'ppn_percent' => 0,
            'status_pembayaran' => 'belum_bayar',
        ]);

        // Tagihan bersih 150.000 - voucher 25.000 = 125.000
        $updated = app(ServisService::class)->bayar($tiket, 'transfer', $this->owner, 'Bayar via QRIS', null, null, 125000.0, 'SERVIS25');

        $this->assertEquals('lunas', $updated->status_pembayaran);
        $this->assertEquals('SERVIS25', $updated->promo_voucher_kode);
        $this->assertEquals(25000.0, (float) $updated->diskon_voucher_promo);
        $this->assertEquals(1, $campaign->fresh()->kuota_terpakai);
        $this->assertDatabaseHas('voucher_redemptions', [
            'tiket_servis_id' => $tiket->id,
            'kanal' => 'servis',
            'status' => 'claimed',
        ]);
    }
}
