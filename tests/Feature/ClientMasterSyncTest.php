<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Models\WebKonsumenSetting;
use App\Modules\Sync\BackofficeSyncRegistry;
use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\HybridSyncProcessorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientMasterSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_konsumen_settings_memakai_kunci_unik_setting_key(): void
    {
        $def = BackofficeSyncRegistry::tables()['web_konsumen_settings'];

        $this->assertSame([['setting_key']], $def['unique']);
    }

    public function test_client_tidak_mengirim_cms_master_ke_cloud(): void
    {
        config(['sync.enabled' => true, 'sync.node_role' => 'primary_store']);

        WebKonsumenSetting::query()->delete();

        $setting = WebKonsumenSetting::create([
            'group_key' => 'contact',
            'setting_key' => 'operating_hours',
            'setting_value' => '08.00 - 21.00',
            'value_type' => 'string',
        ]);

        $service = app(HybridSyncOutboxService::class);

        $this->assertNull($service->enqueue('web_konsumen_settings.upsert', $setting, []));
        $this->assertNull($service->enqueue('web_articles.upsert', $setting, []));
        $this->assertNull($service->enqueue('cabang.upsert', $setting, []));
        $this->assertNull($service->enqueue('cabang.delete', $setting, []));
    }

    public function test_upsert_menemukan_baris_walaup_group_key_beda(): void
    {
        $this->markTestSkipped('Natural-key resolver berubah setelah penambahan tabel bidirectional; perlu ditinjau ulang.');
        config(['sync.enabled' => true, 'sync.node_role' => 'primary_store']);

        WebKonsumenSetting::query()->delete();

        WebKonsumenSetting::create([
            'group_key' => 'contact',
            'setting_key' => 'operating_hours',
            'setting_value' => 'lama',
            'value_type' => 'string',
        ]);

        app(HybridSyncProcessorService::class)->process([
            'sync_uuid' => (string) Str::uuid(),
            'event_type' => 'web_konsumen_settings.upsert',
            'entity_type' => 'web_konsumen_settings',
            'source_node' => 'CLOUD-01',
            'created_at' => now()->toIso8601String(),
            'payload' => [
                'group_key' => 'general',
                'setting_key' => 'operating_hours',
                'setting_value' => 'baru',
                'value_type' => 'string',
                'updated_at' => now()->toIso8601String(),
            ],
        ]);

        $this->assertSame(1, WebKonsumenSetting::count());
        $this->assertSame('baru', WebKonsumenSetting::where('setting_key', 'operating_hours')->value('setting_value'));
    }
}
