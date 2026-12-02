<?php

namespace Tests\Feature;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Notifikasi\Services\CloudWaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CloudWaShortcutTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_cloud_mengirim_wa_bertanda_tangan(): void
    {
        config(['sync.enabled' => true, 'sync.api_secret' => 'rahasia-test']);
        Queue::fake();

        $pelanggan = Pelanggan::create([
            'nama' => 'WA Cloud', 'telepon' => '081299991111', 'status' => 'aktif',
        ]);

        $body = json_encode([
            'tujuan' => $pelanggan->telepon,
            'judul' => 'Struk WA Cloud',
            'konten' => 'Ringkasan transaksi',
            'payload' => ['audience' => 'pelanggan', 'kategori' => 'transaksi'],
        ], JSON_UNESCAPED_UNICODE);
        $ts = (string) time();

        $this->call('POST', '/api/internal/wa/kirim', [], [], [], [
            'HTTP_X_SYNC_NODE' => 'STORE-01',
            'HTTP_X_SYNC_TIMESTAMP' => $ts,
            'HTTP_X_SYNC_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$body, 'rahasia-test'),
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertSuccessful()->assertJsonPath('success', true);

        $this->assertDatabaseHas('notifikasi_keluar', [
            'tipe' => 'wa',
            'judul' => 'Struk WA Cloud',
            'tujuan' => '6281299991111',
        ]);
    }

    public function test_client_meneruskan_wa_ke_cloud(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.remote_url' => 'https://uteparts.id',
            'sync.api_secret' => 'rahasia-test',
            'sync.node_id' => 'STORE-01',
        ]);

        Http::fake([
            'https://uteparts.id/api/internal/wa/kirim' => Http::response([
                'success' => true, 'data' => ['notifikasi_id' => 1],
            ], 200),
        ]);

        $berhasil = app(CloudWaService::class)->kirim(
            '081299991111',
            'Judul WA',
            'Isi pesan',
            ['audience' => 'pelanggan', 'kategori' => 'transaksi']
        );

        $this->assertTrue($berhasil);
        Http::assertSent(function (Request $request) {
            $body = json_decode($request->body(), true);

            return str_contains($request->url(), '/api/internal/wa/kirim')
                && ($body['judul'] ?? '') === 'Judul WA'
                && ($body['tujuan'] ?? '') === '081299991111'
                && $request->hasHeader('X-Sync-Signature');
        });
    }
}
