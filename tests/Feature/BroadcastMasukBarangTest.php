<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\BroadcastMasukBarangService;
use App\Modules\Notifikasi\Services\WaTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BroadcastMasukBarangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_broadcast_barang_baru_kirim_wa_dan_inapp_ke_penerima_tercentang(): void
    {
        $role = Role::findOrCreate('staff-gudang', 'web');
        $user = User::factory()->create([
            'name' => 'Staff Gudang',
            'phone' => '081234567890',
            'is_active' => true,
        ]);
        $user->assignRole($role);

        app(KonfigurasiService::class)->set(WaTemplateService::CONFIG_KEY, [
            'events' => [
                'barang_baru' => [
                    'enabled' => true,
                    'template' => 'BARANG BARU: {nama_produk}',
                ],
            ],
        ]);

        app(BroadcastMasukBarangService::class)->simpanPenerima('barang_baru', ['staff-gudang'], []);

        app(BroadcastMasukBarangService::class)->kirim('barang_baru', [
            'nama_produk' => 'LCD iPhone 13',
        ]);

        $logs = NotifikasiKeluar::where('user_id', $user->id)->get();
        $this->assertCount(2, $logs);
        $this->assertContains('wa', $logs->pluck('tipe')->all());
        $this->assertContains('inapp', $logs->pluck('tipe')->all());
        $this->assertTrue($logs->contains(fn ($log) => ($log->payload['wa_template'] ?? null) === 'barang_baru'));
    }

    public function test_tidak_mengirim_bila_tidak_ada_penerima_atau_template_mati(): void
    {
        app(KonfigurasiService::class)->set(WaTemplateService::CONFIG_KEY, [
            'events' => ['barang_baru' => ['enabled' => true, 'template' => '{nama_produk}']],
        ]);

        app(BroadcastMasukBarangService::class)->kirim('barang_baru', ['nama_produk' => 'LCD']);
        $this->assertSame(0, NotifikasiKeluar::count());
    }
}
