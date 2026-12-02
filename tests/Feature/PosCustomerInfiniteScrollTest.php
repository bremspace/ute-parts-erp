<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Pos\Livewire\PosKasir;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosCustomerInfiniteScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_pelanggan_kasir_dimuat_bertahap(): void
    {
        $cabang = Cabang::create(['kode' => 'CBG-POS', 'nama' => 'Cabang POS', 'is_active' => true]);
        $user = User::factory()->create();
        $this->actingAs($user);
        session(['cabang_id' => $cabang->id]);

        foreach (range(1, 12) as $i) {
            Pelanggan::create([
                'nama' => 'Pelanggan '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'telepon' => '0812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'status' => 'aktif',
            ]);
        }

        $component = Livewire::test(PosKasir::class);

        $component->assertSet('pelangganLimit', 8);
        $this->assertCount(8, $component->instance()->getPelangganCariProperty());

        $component->call('loadMorePelanggan')
            ->assertSet('pelangganLimit', 16);
        $this->assertCount(12, $component->instance()->getPelangganCariProperty());

        $component->set('pelangganSearch', 'Pelanggan 12')
            ->assertSet('pelangganLimit', 8);
    }
}
