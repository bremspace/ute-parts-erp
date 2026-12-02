<?php

namespace Tests\Feature;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Support\PublicUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsumerNotificationCloudTest extends TestCase
{
    use RefreshDatabase;

    private function setClientNode(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.remote_url' => 'https://uteparts.id',
            'sync.public_url' => '',
            'sync.api_secret' => 'rahasia-test',
            'sync.node_id' => 'STORE-01',
        ]);
    }

    public function test_url_konsumen_memakai_domain_cloud(): void
    {
        $this->setClientNode();

        $this->assertSame('https://uteparts.id/aktivasi-akun', PublicUrl::to('/aktivasi-akun'));

        config(['sync.public_url' => 'https://public.example/']);
        $this->assertSame('https://public.example/login-pelanggan', PublicUrl::to('/login-pelanggan'));
    }

    public function test_client_mengarahkan_registrasi_dan_aktivasi_ke_cloud(): void
    {
        $this->setClientNode();

        $this->get('/daftar-pelanggan')->assertRedirect('https://uteparts.id/daftar-pelanggan');
        $this->get('/aktivasi-akun')->assertRedirect('https://uteparts.id/aktivasi-akun');
        $this->post('/daftar-pelanggan', ['telepon' => '081234567890'])
            ->assertRedirect('https://uteparts.id/daftar-pelanggan');
    }

    public function test_semua_zona_publik_lain_juga_ke_cloud_dari_client(): void
    {
        $this->setClientNode();

        foreach (['/shop', '/login-pelanggan', '/cart', '/checkout', '/account'] as $path) {
            $this->get($path)->assertRedirect('https://uteparts.id'.$path);
        }
    }

    public function test_webhook_diteruskan_ke_cloud_dari_client(): void
    {
        $this->setClientNode();

        Http::fake([
            'https://uteparts.id/webhook/duitku' => Http::response('OK', 200, ['Content-Type' => 'text/plain']),
        ]);

        $this->call('POST', '/webhook/duitku', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], 'signature=abc')
            ->assertStatus(200);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/webhook/duitku')
            && $request->body() === 'signature=abc');
    }

    public function test_meta_mobile_tidak_mematikan_zoom(): void
    {
        $this->get('/daftar-pelanggan')
            ->assertSuccessful()
            ->assertSee('viewport-fit=cover', false)
            ->assertDontSee('user-scalable=no', false);
    }

    public function test_notifikasi_konsumen_didelegasikan_ke_cloud_dan_url_diganti(): void
    {
        $this->setClientNode();

        Http::fake([
            'https://uteparts.id/api/internal/member/notifikasi' => Http::response([
                'success' => true,
                'data' => ['notifikasi_id' => 99],
            ], 200),
        ]);

        $hasil = app(NotificationService::class)->kirim(
            'wa',
            '081234567890',
            'Kode Aktivasi',
            '',
            [
                'audience' => 'pelanggan',
                'wa_template' => 'member_kode_aktivasi',
                'wa_vars' => ['url_aktivasi' => url('/aktivasi-akun')],
            ]
        );

        $this->assertNull($hasil, 'Notifikasi dikirim di cloud, bukan dicatat di lokal.');
        $this->assertDatabaseMissing('notifikasi_keluar', ['judul' => 'Kode Aktivasi']);

        Http::assertSent(function (Request $request) {
            $body = json_decode($request->body(), true);

            return str_contains($request->url(), '/api/internal/member/notifikasi')
                && ($body['payload']['wa_vars']['url_aktivasi'] ?? '') === 'https://uteparts.id/aktivasi-akun'
                && $request->hasHeader('X-Sync-Signature');
        });
    }

    public function test_kode_aktivasi_dibuat_di_cloud_saat_client(): void
    {
        $this->setClientNode();

        Http::fake([
            'https://uteparts.id/api/internal/member/aktivasi-kode' => Http::response([
                'success' => true,
                'data' => ['kode' => '123456'],
            ], 200),
        ]);

        $pelanggan = Pelanggan::create([
            'nama' => 'Member Tanpa Sandi',
            'telepon' => '081234567890',
            'status' => 'pending',
        ]);

        $kode = app(PelangganService::class)->buatKodeAktivasi($pelanggan);

        $this->assertSame('123456', $kode);
        $this->assertDatabaseMissing('pelanggan_kode_aktivasi', ['pelanggan_id' => $pelanggan->id]);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/internal/member/aktivasi-kode'));
    }

    public function test_cloud_menerima_notifikasi_konsumen_bertanda_tangan(): void
    {
        config(['sync.enabled' => true, 'sync.api_secret' => 'rahasia-test']);

        $pelanggan = Pelanggan::create([
            'nama' => 'Pelanggan Cloud',
            'telepon' => '081234567890',
            'status' => 'aktif',
        ]);

        $body = json_encode([
            'tujuan' => $pelanggan->telepon,
            'judul' => 'Notifikasi dari toko',
            'konten' => '',
            'payload' => [
                'audience' => 'pelanggan',
                'kategori' => 'membership',
                'wa_template' => '__template_tidak_aktif__',
                'wa_vars' => ['nama' => $pelanggan->nama],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $ts = (string) time();
        $tandaTangan = hash_hmac('sha256', $ts.'.'.$body, 'rahasia-test');

        $this->call(
            'POST',
            '/api/internal/member/notifikasi',
            [],
            [],
            [],
            [
                'HTTP_X_SYNC_NODE' => 'STORE-01',
                'HTTP_X_SYNC_TIMESTAMP' => $ts,
                'HTTP_X_SYNC_SIGNATURE' => $tandaTangan,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body
        )->assertSuccessful()->assertJsonPath('success', true);

        $this->assertDatabaseHas('notifikasi_keluar', [
            'judul' => 'Notifikasi dari toko',
            'tujuan' => '081234567890',
        ]);
    }

    public function test_cloud_dapat_membuat_kode_aktivasi_untuk_client(): void
    {
        config(['sync.enabled' => true, 'sync.api_secret' => 'rahasia-test']);

        $pelanggan = Pelanggan::create([
            'nama' => 'Member Aktivasi Cloud',
            'telepon' => '081355566677',
            'status' => 'pending',
        ]);

        $body = json_encode(['telepon' => $pelanggan->telepon], JSON_UNESCAPED_UNICODE);
        $ts = (string) time();

        $res = $this->call(
            'POST',
            '/api/internal/member/aktivasi-kode',
            [],
            [],
            [],
            [
                'HTTP_X_SYNC_NODE' => 'STORE-01',
                'HTTP_X_SYNC_TIMESTAMP' => $ts,
                'HTTP_X_SYNC_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$body, 'rahasia-test'),
                'CONTENT_TYPE' => 'application/json',
            ],
            $body
        );

        $res->assertSuccessful()->assertJsonPath('success', true);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $res->json('data.kode'));
        $this->assertDatabaseHas('pelanggan_kode_aktivasi', ['pelanggan_id' => $pelanggan->id]);
    }
}
