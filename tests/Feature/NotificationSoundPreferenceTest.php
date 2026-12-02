<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserPreference;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Livewire\NotificationCenter;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class NotificationSoundPreferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_preset_suara_tersimpan_per_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(NotificationCenter::class)
            ->call('setSoundEnabled', false)
            ->call('setSoundPreset', 'bell')
            ->call('setEventSound', 'transaksi', 'urgent')
            ->call('setEventSound', 'member', 'success')
            ->assertDispatched('ute:sound-config');

        $this->assertFalse(UserPreference::getPref($user->id, 'notification_sound_enabled', true));
        $this->assertSame('bell', UserPreference::getPref($user->id, 'notification_sound_preset'));
        $this->assertSame([
            'transaksi' => 'urgent',
            'member' => 'success',
        ], UserPreference::getPref($user->id, 'notification_sound_events'));
    }

    public function test_preset_tidak_valid_ditolak(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(NotificationCenter::class)
            ->call('setSoundPreset', 'mp3-random')
            ->assertHasNoErrors();

        $this->assertNull(UserPreference::getPref($user->id, 'notification_sound_preset'));
    }

    public function test_member_terdaftar_membuat_notifikasi_kategori_member(): void
    {
        // ApprovalService butuh pemohon — tanpa user, create() return lebih awal.
        User::factory()->create();

        $gateway = Mockery::mock(WhatsAppGatewayService::class);
        $gateway->shouldReceive('kirim')->andReturn(['ok' => true]);
        $this->app->instance(WhatsAppGatewayService::class, $gateway);

        app(PelangganService::class)->create([
            'nama' => 'Member Suara',
            'telepon' => '081233344455',
            'password' => 'secret123',
            'is_registrasi_mandiri' => true,
        ]);

        $this->assertDatabaseHas('notifikasi_keluar', [
            'judul' => 'Member Baru Terdaftar',
            'kategori' => 'member',
        ]);
    }

    public function test_event_member_tersedia_di_pengaturan(): void
    {
        $this->assertArrayHasKey('member', NotificationCenter::$availableEvents);
        $this->assertArrayHasKey('silent', NotificationCenter::$soundPresets);
    }
}
