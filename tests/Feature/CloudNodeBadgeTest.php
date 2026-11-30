<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CloudNodeBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(KonfigurasiService::class)->set('app_setup_completed', true);
    }

    public function test_cloud_node_badge_dan_tombol_ganti_terlihat_untuk_hq(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'cloud_storefront',
            'sync.node_id' => 'NODE-01',
            'app.name' => 'UTEPARTS',
        ]);

        $cabang = Cabang::create([
            'nama' => 'PUSAT',
            'kode' => 'CBG-TEST-CLOUD',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']));
        $user->cabangs()->attach($cabang->id, ['is_default' => true]);

        $this->actingAs($user)
            ->withSession(['cabang_id' => $cabang->id, 'cabang_nama' => $cabang->nama])
            ->get('/app/sync')
            ->assertOk()
            ->assertSee('CLOUD')
            ->assertSee('UTEPARTS')
            ->assertSee('Ganti');
    }

    public function test_client_node_badge_menampilkan_node_id(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.node_id' => 'CIBOLANG-01',
            'app.name' => 'UTEPARTS',
        ]);

        $cabang = Cabang::create([
            'nama' => 'CIBOLANG',
            'kode' => 'CBG-TEST-CLIENT',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'pos.view', 'guard_name' => 'web']));
        $user->cabangs()->attach($cabang->id, ['is_default' => true]);

        $this->actingAs($user)
            ->withSession(['cabang_id' => $cabang->id, 'cabang_nama' => $cabang->nama])
            ->get('/app/sync')
            ->assertOk()
            ->assertSee('CLIENT')
            ->assertSee('CIBOLANG-01')
            ->assertDontSee('CLOUD ·');
    }
}
