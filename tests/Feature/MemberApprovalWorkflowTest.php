<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Workflow\Livewire\ApprovalInbox;
use App\Modules\Workflow\Models\ApprovalRequest;
use App\Modules\Workflow\Models\ApprovalRule;
use App\Modules\Workflow\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MemberApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        ApprovalRule::firstOrCreate(
            ['entity_type' => 'member', 'level' => 1],
            [
                'cabang_id' => null,
                'min_amount' => 0,
                'max_amount' => null,
                'approver_role' => 'owner',
                'is_aktif' => true,
            ]
        );
    }

    public function test_registrasi_member_menjadi_pending_dan_antre_ke_approval_owner(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $otp = null;
        config(['services.wa' => ['url' => 'https://wa.test/send', 'token' => 'tok']]);
        Http::fake([
            'https://wa.test/send' => function ($req) use (&$otp) {
                preg_match('/(\d{6})/', (string) ($req['message'] ?? ''), $m);
                $otp = $m[1] ?? null;

                return Http::response(['status' => true], 200);
            },
        ]);

        $this->post('/daftar-pelanggan', [
            'nama' => 'Budi Konsumen',
            'telepon' => '081234567890',
            'password' => 'secret123',
        ])->assertRedirect();

        $response = $this->post('/daftar-pelanggan', ['otp' => $otp]);

        $response->assertRedirect('/login-pelanggan');
        $response->assertSessionHas('info');

        $pelanggan = Pelanggan::where('telepon', '6281234567890')->first();
        $this->assertNotNull($pelanggan);
        $this->assertEquals('pending', $pelanggan->status);

        $requestApproval = ApprovalRequest::where('entity_type', 'member')
            ->where('entity_id', $pelanggan->id)
            ->first();

        $this->assertNotNull($requestApproval);
        $this->assertEquals('pending', $requestApproval->status);
        $this->assertEquals('Budi Konsumen', $requestApproval->payload_json['nama']);
    }

    public function test_member_pending_tidak_bisa_login(): void
    {
        $pelanggan = Pelanggan::create([
            'nama' => 'Pending Member',
            'telepon' => '089988776655',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $response = $this->post('/login-pelanggan', [
            'telepon' => '089988776655',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('telepon');
        $this->assertGuest('customer');
    }

    public function test_owner_approve_member_bisa_login(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $pelanggan = Pelanggan::create([
            'nama' => 'Calon Member',
            'telepon' => '081122334455',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->ajukan('member', $pelanggan->id, null, ['nama' => $pelanggan->nama], $owner->id);

        $this->assertNotNull($req);

        // Owner melakukan approval
        $approvalService->proses($req->id, 'disetujui', $owner->id, 'Member valid dan disetujui');

        $pelanggan->refresh();
        $this->assertEquals('aktif', $pelanggan->status);
        $this->assertEquals($owner->id, $pelanggan->approved_by);

        // Setelah di-approve, member bisa login
        $response = $this->post('/login-pelanggan', [
            'telepon' => '081122334455',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticatedAs($pelanggan, 'customer');
    }

    public function test_owner_tolak_member_tidak_bisa_login(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $pelanggan = Pelanggan::create([
            'nama' => 'Member Ditolak',
            'telepon' => '085566778899',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->ajukan('member', $pelanggan->id, null, ['nama' => $pelanggan->nama], $owner->id);

        // Owner menolak pendaftaran
        $approvalService->proses($req->id, 'ditolak', $owner->id, 'Data tidak valid');

        $pelanggan->refresh();
        $this->assertEquals('ditolak', $pelanggan->status);
        $this->assertEquals('Data tidak valid', $pelanggan->catatan_approval);

        // Member ditolak dilarang login
        $response = $this->post('/login-pelanggan', [
            'telepon' => '085566778899',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('telepon');
        $this->assertGuest('customer');
    }

    public function test_owner_approve_member_dengan_kategori_agen_dan_tier(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $tier = TierMembership::firstOrCreate(
            ['kode' => 'gold'],
            ['nama' => 'Gold', 'min_belanja_12bulan' => 5000000, 'diskon_persen' => 5, 'poin_multiplier' => 1.5, 'urutan' => 2, 'is_active' => true]
        );

        $pelanggan = Pelanggan::create([
            'nama' => 'Calon Agen Toko',
            'telepon' => '087711223344',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->ajukan('member', $pelanggan->id, null, ['nama' => $pelanggan->nama], $owner->id);

        $approvalService->proses($req->id, 'disetujui', $owner->id, 'Disetujui sebagai mitra Agen B2B', [
            'tipe_konsumen' => 'agen',
            'tier_membership_id' => $tier->id,
        ]);

        $pelanggan->refresh();
        $this->assertEquals('aktif', $pelanggan->status);
        $this->assertEquals('agen', $pelanggan->tipe_konsumen);
        $this->assertTrue((bool) $pelanggan->is_reseller);
        $this->assertEquals($tier->id, $pelanggan->tier_membership_id);
        $this->assertNotEmpty($pelanggan->kode_agen);
        $this->assertStringStartsWith('AGN-', $pelanggan->kode_agen);
    }

    public function test_owner_approve_member_dengan_kategori_reseller(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $pelanggan = Pelanggan::create([
            'nama' => 'Calon Reseller',
            'telepon' => '087755667788',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->ajukan('member', $pelanggan->id, null, ['nama' => $pelanggan->nama], $owner->id);

        $approvalService->proses($req->id, 'disetujui', $owner->id, 'Disetujui reseller', [
            'tipe_konsumen' => 'reseller',
        ]);

        $pelanggan->refresh();
        $this->assertEquals('aktif', $pelanggan->status);
        $this->assertEquals('reseller', $pelanggan->tipe_konsumen);
        $this->assertTrue((bool) $pelanggan->is_reseller);
        $this->assertNull($pelanggan->kode_agen);
    }

    public function test_owner_mengubah_kategori_member_dari_agen_kembali_ke_member_biasa(): void
    {
        $pelanggan = Pelanggan::create([
            'nama' => 'Agen Turun ke Biasa',
            'telepon' => '087799881122',
            'password' => Hash::make('secret123'),
            'status' => 'aktif',
            'tipe_konsumen' => 'agen',
            'is_reseller' => true,
            'kode_agen' => 'AGN-TEST01',
        ]);

        $pelangganService = app(PelangganService::class);
        $pelangganService->update($pelanggan, [
            'nama' => 'Agen Turun ke Biasa',
            'telepon' => '087799881122',
            'tipe_konsumen' => 'retail',
        ]);

        $pelanggan->refresh();
        $this->assertEquals('retail', $pelanggan->tipe_konsumen);
        $this->assertFalse((bool) $pelanggan->is_reseller);
        $this->assertNull($pelanggan->kode_agen);
    }

    public function test_approval_inbox_livewire_dapat_menyetujui_member_dengan_kategori_pilihan(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $pelanggan = Pelanggan::create([
            'nama' => 'Livewire Member',
            'telepon' => '081299887766',
            'password' => Hash::make('secret123'),
            'status' => 'pending',
        ]);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->ajukan('member', $pelanggan->id, null, ['nama' => $pelanggan->nama, 'telepon' => $pelanggan->telepon], $owner->id);

        Livewire::actingAs($owner)
            ->test(ApprovalInbox::class)
            ->call('openApproveMemberModal', $req->id)
            ->assertSet('showApproveMemberModal', true)
            ->set('memberApprovalForm.tipe_konsumen', 'agen')
            ->set('memberApprovalForm.catatan', 'Disetujui via modal')
            ->call('confirmApproveMember')
            ->assertSet('showApproveMemberModal', false);

        $pelanggan->refresh();
        $this->assertEquals('aktif', $pelanggan->status);
        $this->assertEquals('agen', $pelanggan->tipe_konsumen);
        $this->assertTrue((bool) $pelanggan->is_reseller);
        $this->assertNotEmpty($pelanggan->kode_agen);
    }

    public function test_registrasi_member_tier_null_dan_approver_bisa_memilih_gold_atau_tanpa_tier(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $goldTier = TierMembership::where('kode', 'gold')->first()
            ?? TierMembership::create([
                'kode' => 'gold',
                'nama' => 'Gold',
                'min_belanja_12bulan' => 2000000,
                'diskon_persen' => 5.0,
                'poin_multiplier' => 1.5,
                'urutan' => 2,
                'is_active' => true,
            ]);

        // 1. Registrasi member baru
        $otp = null;
        config(['services.wa' => ['url' => 'https://wa.test/send', 'token' => 'tok']]);
        Http::fake([
            'https://wa.test/send' => function ($req) use (&$otp) {
                preg_match('/(\d{6})/', (string) ($req['message'] ?? ''), $m);
                $otp = $m[1] ?? null;

                return Http::response(['status' => true], 200);
            },
        ]);

        $this->post('/daftar-pelanggan', [
            'nama' => 'Member Baru Tanpa Default Silver',
            'telepon' => '089912345678',
            'password' => 'secret123',
        ])->assertRedirect();

        $this->post('/daftar-pelanggan', ['otp' => $otp])->assertRedirect();

        $pelanggan = Pelanggan::where('telepon', '6289912345678')->first();
        $this->assertNotNull($pelanggan);
        $this->assertEquals('pending', $pelanggan->status);
        $this->assertNull($pelanggan->tier_membership_id, 'Member pending registrasi tidak boleh default ke Silver.');

        $req = ApprovalRequest::where('entity_type', 'member')->where('entity_id', $pelanggan->id)->first();
        $this->assertNotNull($req);

        // 2. Approver memilih Gold
        Livewire::actingAs($owner)
            ->test(ApprovalInbox::class)
            ->call('openApproveMemberModal', $req->id)
            ->set('memberApprovalForm.tier_membership_id', $goldTier->id)
            ->call('confirmApproveMember');

        $pelanggan->refresh();
        $this->assertEquals('aktif', $pelanggan->status);
        $this->assertEquals($goldTier->id, $pelanggan->tier_membership_id);

        // 3. Test memilih tanpa tier (null)
        $otp = null;
        $this->post('/daftar-pelanggan', [
            'nama' => 'Member Tanpa Tier',
            'telepon' => '089987654321',
            'password' => 'secret123',
        ])->assertRedirect();
        $this->post('/daftar-pelanggan', ['otp' => $otp])->assertRedirect();
        $pelanggan2 = Pelanggan::where('telepon', '6289987654321')->first();
        $req2 = ApprovalRequest::where('entity_type', 'member')->where('entity_id', $pelanggan2->id)->first();

        Livewire::actingAs($owner)
            ->test(ApprovalInbox::class)
            ->call('openApproveMemberModal', $req2->id)
            ->set('memberApprovalForm.tier_membership_id', '')
            ->call('confirmApproveMember');

        $pelanggan2->refresh();
        $this->assertEquals('aktif', $pelanggan2->status);
        $this->assertNull($pelanggan2->tier_membership_id, 'Member disetujui tanpa tier tidak boleh jatuh ke Silver.');
    }
}
