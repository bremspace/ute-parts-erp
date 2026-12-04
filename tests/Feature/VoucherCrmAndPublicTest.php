<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Livewire\CrmDashboard;
use App\Modules\Crm\Livewire\VoucherManager;
use App\Modules\Crm\Models\KampanyeBroadcast;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\RbacBootstrapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VoucherCrmAndPublicTest extends TestCase
{
    use RefreshDatabase;

    private User $marketing;

    private User $kasir;

    private Cabang $cabang;

    protected function setUp(): void
    {
        parent::setUp();
        app(RbacBootstrapService::class)->bootstrap();

        $this->cabang = Cabang::create(['nama' => 'Cabang Pusat', 'kode' => 'CBG-01', 'is_active' => true]);

        $this->marketing = User::factory()->create();
        $this->marketing->assignRole('marketing');

        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
    }

    public function test_halaman_crm_voucher_dapat_diakses_marketing_dan_ditolak_untuk_kasir(): void
    {
        $this->actingAs($this->kasir)->get('/app/crm/voucher')->assertStatus(403);
        $this->actingAs($this->marketing)->get('/app/crm/voucher')->assertOk();
    }

    public function test_voucher_manager_buat_voucher_dan_buka_qr_modal(): void
    {
        $this->actingAs($this->marketing);
        session(['cabang_id' => $this->cabang->id]);

        Livewire::test(VoucherManager::class)
            ->call('bukaModalBuat')
            ->set('nama', 'Promo IG Awal Bulan')
            ->set('modeKode', 'single_public')
            ->set('kodeUtama', 'IGBREM10')
            ->set('tipePotongan', 'nominal')
            ->set('nilaiPotongan', '10000')
            ->set('kuotaTotal', '50')
            ->call('simpanVoucher')
            ->assertSet('showFormModal', false)
            ->assertSet('showQrModal', true)
            ->assertSet('qrKode', 'IGBREM10');

        $this->assertDatabaseHas('voucher_campaigns', [
            'nama' => 'Promo IG Awal Bulan',
            'kode_utama' => 'IGBREM10',
            'status' => 'aktif',
        ]);
    }

    public function test_broadcast_dengan_voucher_batch_unik_mengganti_placeholder_dan_tanpa_prefix_broadcast(): void
    {
        $this->actingAs($this->marketing);

        $pelanggan = Pelanggan::create([
            'nama' => 'Andi Member',
            'telepon' => '6281234567001',
            'tipe_konsumen' => 'retail',
            'status' => 'aktif',
        ]);

        $campaign = app(VoucherService::class)->buatKampanye([
            'nama' => 'VIP Batch',
            'mode_kode' => 'unique_batch',
            'kode_prefix' => 'VIP',
            'jumlah_kode' => 3,
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 25000,
        ], $this->marketing);

        Livewire::test(CrmDashboard::class, ['tab' => 'broadcast'])
            ->set('broadcastJudul', 'Kejutan Member')
            ->set('broadcastPesan', 'Halo {nama}, kode Anda {kode_voucher} senilai {nilai_voucher} di {link_voucher}')
            ->set('broadcastChannel', 'wa')
            ->set('broadcastVoucherCampaignId', $campaign->id)
            ->call('kirimBroadcast');

        $kampanye = KampanyeBroadcast::firstOrFail();
        $this->assertEquals($campaign->id, $kampanye->voucher_campaign_id);
        $this->assertStringNotContainsString('[Broadcast]', $kampanye->pesan);

        $assignedCode = VoucherCode::where('voucher_campaign_id', $campaign->id)
            ->where('assigned_pelanggan_id', $pelanggan->id)
            ->first();
        $this->assertNotNull($assignedCode);

        $notif = NotifikasiKeluar::where('kampanye_broadcast_id', $kampanye->id)->firstOrFail();
        $this->assertStringContainsString($assignedCode->kode, $notif->konten);
        $this->assertStringContainsString('/v/'.$assignedCode->kode, $notif->konten);
    }

    public function test_public_voucher_landing_page_dan_lead_capture_berfungsi(): void
    {
        $campaign = app(VoucherService::class)->buatKampanye([
            'nama' => 'Promo TikTok',
            'mode_kode' => 'single_public',
            'kode_utama' => 'TIKTOK15',
            'tipe_potongan' => 'nominal',
            'nilai_potongan' => 15000,
            'kuota_total' => 20,
        ], $this->marketing);

        $this->get('/v/TIKTOK15')
            ->assertOk()
            ->assertSee('TIKTOK15')
            ->assertSee('Promo TikTok');

        $this->post('/v/TIKTOK15/claim-lead', [
            'nama' => 'Rina TikTok',
            'telepon' => '081288887777',
        ])->assertRedirect();

        $this->assertDatabaseHas('pelanggan', [
            'nama' => 'Rina TikTok',
            'telepon' => '6281288887777',
        ]);

        $this->assertDatabaseHas('notifikasi_keluar', [
            'tujuan' => '6281288887777',
            'tipe' => 'wa',
        ]);
    }
}
