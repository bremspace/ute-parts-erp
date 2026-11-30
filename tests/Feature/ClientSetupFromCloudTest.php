<?php

namespace Tests\Feature;

use App\Console\Commands\SyncBootstrapCommand;
use App\Models\User;
use App\Modules\Akunting\Models\JurnalHeader;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Marketplace\Models\WebKonsumenSetting;
use App\Modules\Rbac\Livewire\SetupWizard;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientSetupFromCloudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.client_mode' => true,
            'sync.node_id' => 'CIBOLANG-01',
        ]);

        app(KonfigurasiService::class)->set('app_setup_completed', false);
    }

    public function test_setup_wizard_client_tidak_membuat_data_lokal(): void
    {
        $cabang = Cabang::create([
            'nama' => 'CIBOLANG',
            'kode' => 'CBG-CLIENT',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']));
        $user->cabangs()->attach($cabang->id, ['is_default' => true]);

        $sebelum = [
            'cabang' => Cabang::count(),
            'user' => User::count(),
            'jurnal' => JurnalHeader::count(),
            'web' => WebKonsumenSetting::count(),
        ];

        $this->actingAs($user)
            ->withSession(['cabang_id' => $cabang->id, 'cabang_nama' => $cabang->nama])
            ->get('/app/setup-wizard')
            ->assertRedirect('/app/dashboard');

        $this->assertSame($sebelum, [
            'cabang' => Cabang::count(),
            'user' => User::count(),
            'jurnal' => JurnalHeader::count(),
            'web' => WebKonsumenSetting::count(),
        ]);
    }

    public function test_panggil_selesaikan_setup_tetap_tidak_menulis_data(): void
    {
        $cabang = Cabang::create([
            'nama' => 'CIBOLANG',
            'kode' => 'CBG-CLIENT-2',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']));
        $user->cabangs()->attach($cabang->id, ['is_default' => true]);

        $this->actingAs($user);
        $sebelum = Cabang::count();

        Livewire::test(SetupWizard::class)->call('selesaikanSetup');

        $this->assertSame($sebelum, Cabang::count());
    }

    public function test_flag_setup_client_hanya_diset_di_node_client(): void
    {
        $config = app(KonfigurasiService::class);
        $config->set('app_setup_completed', false);

        SyncBootstrapCommand::tandaiSetupClientSelesai();
        $this->assertTrue((bool) $config->get('app_setup_completed'));

        $config->set('app_setup_completed', false);
        config(['sync.node_role' => 'cloud_storefront', 'sync.client_mode' => false]);

        SyncBootstrapCommand::tandaiSetupClientSelesai();
        $this->assertFalse((bool) $config->get('app_setup_completed'));
    }
}
