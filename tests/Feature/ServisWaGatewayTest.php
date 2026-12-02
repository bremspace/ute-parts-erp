<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Notifikasi\Services\CloudWaService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Servis\Livewire\ServisBoard;
use App\Modules\Servis\Models\TiketServis;
use Database\Seeders\CabangSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class ServisWaGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CabangSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $cabang = Cabang::first();
        $user = User::create([
            'name' => 'Admin WA Servis',
            'email' => 'admin-wa-servis@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole('super-admin');
        $user->cabangs()->attach($cabang->id);
        session(['cabang_id' => $cabang->id]);
        $this->actingAs($user, 'web');
    }

    public function test_kirim_wa_gateway_approval_menyertakan_link_tracking(): void
    {
        $tiket = TiketServis::create([
            'no_tiket' => 'SRV-WA-'.Str::upper(Str::random(6)),
            'cabang_id' => Cabang::first()->id,
            'nama_pelanggan' => 'Pelanggan WA',
            'telepon_pelanggan' => '081234567890',
            'jenis_hp' => 'iPhone 13',
            'tipe_kunci' => 'tidak_ada',
            'keluhan' => 'Ganti LCD',
            'status' => 'menunggu_approval',
            'sumber' => 'walkin',
            'estimasi_biaya' => 250000,
            'token_approval' => 'token-tracking-'.Str::random(8),
        ]);

        $gateway = Mockery::mock(CloudWaService::class);
        $gateway->shouldReceive('kirim')
            ->once()
            ->withArgs(function ($tujuan, $judul, $konten, $payload) use ($tiket) {
                return $tujuan === '081234567890'
                    && str_contains((string) $judul, $tiket->no_tiket)
                    && str_contains((string) $konten, '/tracking/'.$tiket->token_approval)
                    && ($payload['wa_template'] ?? '') === 'servis_estimasi_approval'
                    && str_contains((string) ($payload['wa_vars']['link_approve'] ?? ''), '/tracking/'.$tiket->token_approval)
                    && ($payload['audience'] ?? '') === 'pelanggan';
            })
            ->andReturn(true);
        $this->app->instance(CloudWaService::class, $gateway);

        Livewire::test(ServisBoard::class)
            ->set('selectedTiketId', $tiket->id)
            ->call('kirimWaGateway', 'approval')
            ->assertSet('selectedTiketId', $tiket->id);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
