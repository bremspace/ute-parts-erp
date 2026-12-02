<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Marketplace\Livewire\ShopPage;
use App\Modules\Rbac\Livewire\SettingsRbac;
use App\Modules\Rbac\Models\Cabang;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CabangMapTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(string $permission): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $cabang = Cabang::create(['nama' => 'C1', 'kode' => 'C1', 'is_active' => true]);
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin'.random_int(1, 999999).'@t.com',
            'password' => Hash::make('x'),
            'is_active' => true,
        ]);
        Permission::firstOrCreate(['name' => $permission]);
        $role = Role::firstOrCreate(['name' => 'r-'.$permission]);
        $role->givePermissionTo($permission);
        $user->assignRole($role);
        $user->cabangs()->attach($cabang->id);
        session(['cabang_id' => $cabang->id]);
        $this->actingAs($user, 'web');

        return $user;
    }

    public function test_tabel_cabang_memiliki_kolom_koordinat(): void
    {
        $this->assertTrue(Schema::hasColumn('cabang', 'latitude'));
        $this->assertTrue(Schema::hasColumn('cabang', 'longitude'));
    }

    public function test_koordinat_cabang_bisa_disimpan_dari_cms(): void
    {
        $this->userWith('cabang.manage');

        Livewire::test(SettingsRbac::class)
            ->set('cabangForm.nama', 'Toko Utama')
            ->set('cabangForm.kode', 'CBG-MAP')
            ->set('cabangForm.latitude', '-6.2088000')
            ->set('cabangForm.longitude', '106.8456000')
            ->call('saveCabang')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('cabang', [
            'kode' => 'CBG-MAP',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);
    }

    public function test_satu_koordinat_saja_ditolak(): void
    {
        $this->userWith('cabang.manage');

        Livewire::test(SettingsRbac::class)
            ->set('cabangForm.nama', 'Toko Setengah')
            ->set('cabangForm.kode', 'CBG-SETENGAH')
            ->set('cabangForm.latitude', '-6.2000000')
            ->call('saveCabang')
            ->assertHasErrors('cabangForm.latitude');

        $this->assertDatabaseMissing('cabang', ['kode' => 'CBG-SETENGAH']);
    }

    public function test_katalog_hanya_memuat_cabang_aktif_yang_berkoordinat(): void
    {
        Cabang::create([
            'nama' => 'Toko A', 'kode' => 'MAP-A', 'is_active' => true,
            'latitude' => -6.2, 'longitude' => 106.8,
        ]);
        Cabang::create([
            'nama' => 'Toko Nonaktif', 'kode' => 'MAP-B', 'is_active' => false,
            'latitude' => -6.3, 'longitude' => 106.9,
        ]);
        Cabang::create([
            'nama' => 'Toko Tanpa Titik', 'kode' => 'MAP-C', 'is_active' => true,
        ]);

        Livewire::test(ShopPage::class)->assertViewHas('tokoLocations', function ($locations) {
            return count($locations) === 1
                && $locations[0]['nama'] === 'Toko A'
                && abs($locations[0]['lat'] - (-6.2)) < 0.0001;
        });
    }
}
