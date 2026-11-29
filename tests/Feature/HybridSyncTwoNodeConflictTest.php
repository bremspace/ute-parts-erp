<?php

namespace Tests\Feature;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Sync\Services\HybridSyncProcessorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Simulasi dua node (cloud + client) tanpa menyentuh data cloud asli:
 * event order.online_status diproses bergantian lewat processor yang sama.
 */
class HybridSyncTwoNodeConflictTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sync.enabled' => true,
            'sync.api_secret' => 'test-secret-key-12345',
            'sync.node_id' => 'STORE-TEST-01',
            'sync.node_role' => 'primary_store',
        ]);
    }

    public function test_konflik_status_dua_node_diselesaikan_dengan_prioritas(): void
    {
        $cabang = Cabang::create(['kode' => 'CBG-2NODE', 'nama' => 'Cabang Dua Node', 'is_active' => true]);

        $transaksi = Transaksi::create([
            'no_transaksi' => 'ONL-2NODE-001',
            'cabang_id' => $cabang->id,
            'sumber' => 'online',
            'subtotal' => 100000,
            'total_akhir' => 100000,
            'metode_bayar' => 'qris',
            'jumlah_bayar' => 100000,
            'kembalian' => 0,
            'status' => 'diproses',
        ]);

        $processor = app(HybridSyncProcessorService::class);

        $kirim = function (string $sourceNode, string $status) use ($processor): void {
            $result = $processor->process([
                'sync_uuid' => (string) Str::uuid(),
                'event_type' => 'order.online_status',
                'entity_type' => 'transaksi',
                'source_node' => $sourceNode,
                'created_at' => now()->toIso8601String(),
                'payload' => [
                    'no_transaksi' => 'ONL-2NODE-001',
                    'status' => $status,
                    'catatan' => "status dari {$sourceNode}",
                ],
            ]);
            $this->assertTrue($result['success'], $result['message'] ?? '');
        };

        // Cloud terlambat mengirim status negatif → tidak boleh menimpa.
        $kirim('CLOUD-01', 'kadaluarsa');
        $this->assertSame('diproses', $transaksi->fresh()->status);

        // Client offline menyelesaikan order → status lebih tinggi menang.
        $kirim('STORE-01', 'selesai');
        $this->assertSame('selesai', $transaksi->fresh()->status);

        // Cloud mengirim batal setelahnya → tetap kalah.
        $kirim('CLOUD-01', 'batal');
        $this->assertSame('selesai', $transaksi->fresh()->status);
    }
}
