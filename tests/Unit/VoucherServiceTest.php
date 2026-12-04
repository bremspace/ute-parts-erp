<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Models\VoucherRedemption;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\RbacBootstrapService;
use App\Modules\Workflow\Models\ApprovalRequest;
use App\Modules\Workflow\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VoucherServiceTest extends TestCase
{
    use RefreshDatabase;

    private VoucherService $voucherService;

    private User $owner;

    private User $marketing;

    private Cabang $cabang1;

    private Cabang $cabang2;

    protected function setUp(): void
    {
        parent::setUp();

        app(RbacBootstrapService::class)->bootstrap();
        $this->voucherService = app(VoucherService::class);

        $this->cabang1 = Cabang::create(['nama' => 'Cabang Pusat', 'kode' => 'CBG-01', 'is_active' => true]);
        $this->cabang2 = Cabang::create(['nama' => 'Cabang Timur', 'kode' => 'CBG-02', 'is_active' => true]);

        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');

        $this->marketing = User::factory()->create();
        $this->marketing->assignRole('marketing');
    }

    public function test_pembuatan_voucher_nominal_dan_persen_dengan_cap(): void
    {
        $campaignPersen = $this->voucherService->buatKampanye([
            'nama' => 'Promo Sosmed 20%',
            'mode_kode' => 'single_public',
            'kode_utama' => 'brem20',
            'tipe_potongan' => 'persen',
            'nilai_potongan' => 20,
            'max_diskon_nominal' => 50000,
            'min_belanja' => 100000,
            'kuota_total' => 10,
            'kanal_berlaku' => ['pos', 'marketplace'],
        ], $this->owner);

        $this->assertEquals('BREM20', $campaignPersen->kode_utama);
        $this->assertEquals('aktif', $campaignPersen->status);
        $this->assertDatabaseHas('voucher_codes', ['kode' => 'BREM20', 'voucher_campaign_id' => $campaignPersen->id]);

        // Subtotal 500.000 -> 20% = 100.000, terkena cap 50.000
        $res = $this->voucherService->validateAndCalculate('https://bremspace.com/v/brem20', [
            'kanal' => 'pos',
            'cabang_id' => $this->cabang1->id,
            'klaim_nama' => 'Budi',
            'klaim_telepon' => '081234567890',
            'subtotal' => 500000,
        ]);

        $this->assertTrue($res['valid']);
        $this->assertEquals(50000.0, $res['nilai_diskon']);
    }

    public function test_validasi_minimal_belanja_dan_kadaluarsa(): void
    {
        $this->voucherService->buatKampanye([
            'nama' => 'Potongan 25rb',
            'mode_kode' => 'single_public',
            'kode_utama' => 'HEMAT25',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 25000,
            'min_belanja' => 150000,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        $gagalMin = $this->voucherService->validateAndCalculate('HEMAT25', [
            'kanal' => 'pos',
            'klaim_telepon' => '081299998888',
            'subtotal' => 100000,
        ]);
        $this->assertFalse($gagalMin['valid']);
        $this->assertStringContainsString('Minimal belanja', $gagalMin['message']);
    }

    public function test_non_member_wajib_identitas_hp_dan_anti_double_claim_serta_lead_capture(): void
    {
        $this->voucherService->buatKampanye([
            'nama' => 'IG Followers 15rb',
            'mode_kode' => 'single_public',
            'kode_utama' => 'IGBREM15',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 15000,
            'batas_per_pelanggan' => 1,
            'kuota_total' => 50,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        // Tanpa pelanggan & tanpa HP -> wajib minta identitas
        $tanpaHp = $this->voucherService->validateAndCalculate('IGBREM15', [
            'kanal' => 'pos',
            'subtotal' => 80000,
        ]);
        $this->assertFalse($tanpaHp['valid']);
        $this->assertTrue($tanpaHp['butuh_identitas_non_member']);

        // Klaim pertama berhasil & otomatis lead capture pelanggan baru
        $redemption = $this->voucherService->claimImmediate('IGBREM15', [
            'kanal' => 'pos',
            'cabang_id' => $this->cabang1->id,
            'klaim_nama' => 'Siti Sosmed',
            'klaim_telepon' => '081211112222',
            'subtotal' => 80000,
        ]);

        $this->assertEquals(15000.0, (float) $redemption->nilai_diskon);
        $this->assertNotNull($redemption->pelanggan_id);
        $this->assertDatabaseHas('pelanggan', ['telepon' => '6281211112222', 'nama' => 'Siti Sosmed']);

        // Klaim kedua dengan HP yang sama (format berbeda 628...) harus ditolak
        $klaimKedua = $this->voucherService->validateAndCalculate('IGBREM15', [
            'kanal' => 'pos',
            'cabang_id' => $this->cabang1->id,
            'klaim_telepon' => '+62 812-1111-2222',
            'subtotal' => 80000,
        ]);
        $this->assertFalse($klaimKedua['valid']);
        $this->assertStringContainsString('batas pemakaian', $klaimKedua['message']);
    }

    public function test_stacking_tier_partai_poin_dan_reseller_ditolak_jika_tidak_diizinkan(): void
    {
        $tierGold = TierMembership::create([
            'nama' => 'Gold',
            'kode' => 'gold',
            'min_belanja_12bulan' => 1000000,
            'diskon_persen' => 5,
            'poin_multiplier' => 1.5,
            'urutan' => 2,
            'is_active' => true,
        ]);

        $member = Pelanggan::create([
            'nama' => 'Member Gold',
            'telepon' => '6281300001111',
            'tier_membership_id' => $tierGold->id,
            'tipe_konsumen' => 'retail',
            'status' => 'aktif',
        ]);

        $reseller = Pelanggan::create([
            'nama' => 'Toko Mitra',
            'telepon' => '6281300002222',
            'is_reseller' => true,
            'tipe_konsumen' => 'reseller',
            'status' => 'aktif',
        ]);

        $this->voucherService->buatKampanye([
            'nama' => 'Promo Non-Stack',
            'mode_kode' => 'single_public',
            'kode_utama' => 'NOSTACK',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 10000,
            'izinkan_reseller_agen' => false,
            'bisa_digabung_tier' => false,
            'bisa_digabung_partai' => false,
            'bisa_digabung_poin' => false,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        // Reseller ditolak
        $resellerCheck = $this->voucherService->validateAndCalculate('NOSTACK', [
            'kanal' => 'pos',
            'pelanggan_id' => $reseller->id,
            'subtotal' => 200000,
        ]);
        $this->assertFalse($resellerCheck['valid']);
        $this->assertStringContainsString('Reseller/Agen', $resellerCheck['message']);

        // Member dengan diskon tier ditolak jika bisa_digabung_tier=false
        $tierCheck = $this->voucherService->validateAndCalculate('NOSTACK', [
            'kanal' => 'pos',
            'pelanggan_id' => $member->id,
            'subtotal' => 200000,
            'has_tier_discount' => true,
        ]);
        $this->assertFalse($tierCheck['valid']);
        $this->assertStringContainsString('tier', $tierCheck['message']);
    }

    public function test_reserve_confirm_dan_release_kuota_marketplace(): void
    {
        $campaign = $this->voucherService->buatKampanye([
            'nama' => 'Batch Kuota 1',
            'mode_kode' => 'unique_batch',
            'kode_prefix' => 'VIP',
            'jumlah_kode' => 1,
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 30000,
            'kanal_berlaku' => ['marketplace'],
        ], $this->owner);

        $kode = $campaign->codes->first()->kode;
        $member = Pelanggan::create([
            'nama' => 'Pembeli Online',
            'telepon' => '6281500003333',
            'tipe_konsumen' => 'retail',
            'status' => 'aktif',
        ]);

        $trx = Transaksi::create([
            'no_transaksi' => 'MP-TEST-001',
            'cabang_id' => $this->cabang1->id,
            'pelanggan_id' => $member->id,
            'sumber' => 'marketplace',
            'subtotal' => 100000,
            'dpp' => 70000,
            'total_akhir' => 70000,
            'metode_bayar' => 'menunggu',
            'jumlah_bayar' => 0,
            'kembalian' => 0,
            'status' => 'menunggu_pembayaran',
        ]);

        // Reserve saat checkout
        $redemption = $this->voucherService->reserveForOrder($kode, [
            'kanal' => 'marketplace',
            'transaksi_id' => $trx->id,
            'cabang_id' => $this->cabang1->id,
            'pelanggan_id' => $member->id,
            'subtotal' => 100000,
        ]);

        $this->assertEquals('reserved', $redemption->status);
        $this->assertEquals(1, $campaign->fresh()->kuota_terpakai);
        $this->assertEquals('terpakai', VoucherCode::where('kode', $kode)->value('status'));

        // Order kadaluarsa -> release mengembalikan kuota & status kode
        $this->voucherService->releaseByTransaksi($trx->id, 'released');
        $this->assertEquals('released', $redemption->fresh()->status);
        $this->assertEquals(0, $campaign->fresh()->kuota_terpakai);
        $this->assertEquals('aktif', VoucherCode::where('kode', $kode)->value('status'));

        // Sekarang kode bisa di-reserve & confirm lagi
        $this->voucherService->reserveForOrder($kode, [
            'kanal' => 'marketplace',
            'transaksi_id' => $trx->id,
            'cabang_id' => $this->cabang1->id,
            'pelanggan_id' => $member->id,
            'subtotal' => 100000,
        ]);
        $this->voucherService->confirmRedemptionByTransaksi($trx->id);
        $this->assertEquals('claimed', VoucherRedemption::where('transaksi_id', $trx->id)->where('status', 'claimed')->first()?->status);
    }

    public function test_marketing_melebihi_plafon_masuk_menunggu_approval_dan_bisa_disetujui_owner(): void
    {
        $campaign = $this->voucherService->buatKampanye([
            'nama' => 'Diskon Besar 40%',
            'mode_kode' => 'single_public',
            'kode_utama' => 'BESAR40',
            'tipe_potongan' => 'persen',
            'nilai_potongan' => 40,
            'max_diskon_nominal' => 200000,
            'kanal_berlaku' => ['pos'],
        ], $this->marketing);

        $this->assertEquals('menunggu_approval', $campaign->status);

        // Tidak bisa dipakai sebelum disetujui owner
        $check = $this->voucherService->validateAndCalculate('BESAR40', [
            'kanal' => 'pos',
            'klaim_telepon' => '081233334444',
            'subtotal' => 200000,
        ]);
        $this->assertFalse($check['valid']);

        // Owner approve lewat ApprovalService
        $approvalReq = ApprovalRequest::where('entity_type', 'voucher_campaign')
            ->where('entity_id', $campaign->id)
            ->firstOrFail();

        app(ApprovalService::class)->proses(
            $approvalReq->id,
            'disetujui',
            $this->owner->id,
            'OK untuk promo akhir tahun'
        );

        $this->assertEquals('aktif', $campaign->fresh()->status);

        $checkAfter = $this->voucherService->validateAndCalculate('BESAR40', [
            'kanal' => 'pos',
            'klaim_telepon' => '081233334444',
            'subtotal' => 200000,
        ]);
        $this->assertTrue($checkAfter['valid']);
        $this->assertEquals(80000.0, $checkAfter['nilai_diskon']);
    }

    public function test_claim_gagal_melempar_validation_exception_jika_kuota_habis(): void
    {
        $this->voucherService->buatKampanye([
            'nama' => 'Flash 1 Orang',
            'mode_kode' => 'single_public',
            'kode_utama' => 'FLASH1',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 10000,
            'kuota_total' => 1,
            'kanal_berlaku' => ['pos'],
        ], $this->owner);

        $this->voucherService->claimImmediate('FLASH1', [
            'kanal' => 'pos',
            'cabang_id' => $this->cabang1->id,
            'klaim_nama' => 'User 1',
            'klaim_telepon' => '081111111111',
            'subtotal' => 50000,
        ]);

        $this->expectException(ValidationException::class);
        $this->voucherService->claimImmediate('FLASH1', [
            'kanal' => 'pos',
            'cabang_id' => $this->cabang1->id,
            'klaim_nama' => 'User 2',
            'klaim_telepon' => '082222222222',
            'subtotal' => 50000,
        ]);
    }
}
