<?php

namespace Tests\Feature;

use App\Modules\Sync\Services\SyncClientMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncClientMonitorReconnectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bersihkan();
    }

    protected function tearDown(): void
    {
        $this->bersihkan();
        parent::tearDown();
    }

    private function bersihkan(): void
    {
        @unlink(storage_path('framework/sync-clients.json'));
        @unlink(storage_path('framework/sync-clients-dismissed.json'));
    }

    public function test_node_yang_dihapus_harus_muncul_lagi_saat_reconnect(): void
    {
        $monitor = app(SyncClientMonitorService::class);

        $monitor->touch('STORE-01', 'pull');
        $this->assertSame(['STORE-01'], array_column($monitor->snapshot(), 'node_id'));

        $monitor->forget('STORE-01');
        $this->assertSame([], $monitor->snapshot());

        $monitor->touch('STORE-01', 'pull');
        $this->assertSame(
            ['STORE-01'],
            array_column($monitor->snapshot(), 'node_id'),
            'Client yang konek lagi setelah dihapus harus terbaca di daftar pantauan.'
        );
    }
}
