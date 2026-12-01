<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Sync\Jobs\BootstrapFromCloudJob;
use App\Modules\Sync\Livewire\ClientBootstrap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ClientBootstrapSecretTest extends TestCase
{
    use RefreshDatabase;

    private string $progressPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->progressPath = storage_path('framework/sync-bootstrap-progress.json');
        File::delete($this->progressPath);
        File::delete(storage_path('.synced_from_cloud'));

        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.node_id' => 'STORE-TEST',
            'sync.remote_url' => 'https://cloud.bremspace.test',
            'sync.api_secret' => 'secret-lama',
            'sync.client_mode' => true,
        ]);

        $permission = Permission::firstOrCreate(['name' => 'pengaturan.manage', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        File::delete($this->progressPath);
        File::delete(storage_path('.synced_from_cloud'));

        parent::tearDown();
    }

    private function tulisProgres(string $status, string $pesan, ?string $updatedAt = null): void
    {
        File::put($this->progressPath, json_encode([
            'status' => $status,
            'message' => $pesan,
            'percent' => 0,
            'updated_at' => $updatedAt ?? now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));
    }

    public function test_saat_running_form_terkunci_dan_tidak_bisa_start_atau_simpan(): void
    {
        Bus::fake();
        Http::fake();
        $this->tulisProgres('running', 'Menarik tabel kategori_produk');

        Livewire::test(ClientBootstrap::class)
            ->assertSet('started', true)
            ->call('start')
            ->assertSet('errorMessage', 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.')
            ->call('saveSecret')
            ->assertSet('errorMessage', 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.')
            ->call('checkConnection')
            ->assertSet('errorMessage', 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.')
            ->call('runBootstrap')
            ->assertSet('errorMessage', 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.');

        Bus::assertNotDispatched(BootstrapFromCloudJob::class);
        $this->assertSame('running', json_decode((string) File::get($this->progressPath), true)['status']);
    }

    public function test_save_secret_tidak_langsung_jalan_harus_cek_dulu(): void
    {
        Bus::fake();
        $this->tulisProgres('failed', 'Gagal mengambil daftar tabel bootstrap dari cloud (HTTP 401) — Tanda tangan tidak valid.');

        Http::fake([
            'https://cloud.bremspace.test/api/internal/sync/health' => Http::response([
                'success' => true,
                'data' => ['node_role' => 'cloud_storefront'],
            ], 200),
            'https://cloud.bremspace.test/api/internal/sync/bootstrap' => Http::response([
                'success' => true,
                'data' => ['tables' => [['table' => 'produk', 'count' => 10]]],
            ], 200),
        ]);

        $component = Livewire::test(ClientBootstrap::class)
            ->assertSet('started', true);

        $this->assertTrue($component->instance()->bisaEditSecret());

        $component->set('secret', 'secret-baru-yang-sama-dengan-cloud')
            ->call('saveSecret')
            ->assertSet('errorMessage', null)
            ->assertSet('started', true)
            ->assertSet('secret', '')
            ->assertSet('checked', false);

        Bus::assertNotDispatched(BootstrapFromCloudJob::class);
        $this->assertFileDoesNotExist($this->progressPath);

        $component->call('runBootstrap')
            ->assertSet('errorMessage', 'Jalankan cek koneksi dulu sebelum bootstrap.');

        Bus::assertNotDispatched(BootstrapFromCloudJob::class);

        $component->call('checkConnection')
            ->assertSet('checked', true)
            ->assertSet('errorMessage', null)
            ->call('runBootstrap')
            ->assertSet('checked', false);

        Bus::assertDispatched(BootstrapFromCloudJob::class);
    }

    public function test_save_dengan_secret_salah_tetap_gagal_dan_tidak_dispatch(): void
    {
        Bus::fake();
        $this->tulisProgres('failed', 'Gagal mengambil daftar tabel bootstrap dari cloud (HTTP 401) — Tanda tangan tidak valid.');

        Http::fake([
            'https://cloud.bremspace.test/api/internal/sync/health' => Http::response([
                'success' => false,
                'message' => 'Tanda tangan tidak valid.',
            ], 401),
        ]);

        Livewire::test(ClientBootstrap::class)
            ->set('secret', 'secret-salah')
            ->call('saveSecret')
            ->assertSet('errorMessage', 'Shared Secret tidak cocok dengan cloud. Minta secret yang persis sama dari server cloud, lalu coba lagi.')
            ->assertSet('secret', 'secret-salah');

        Bus::assertNotDispatched(BootstrapFromCloudJob::class);
    }

    public function test_gagal_bukan_karena_secret_tidak_bisa_edit_secret(): void
    {
        Bus::fake();
        $this->tulisProgres('failed', 'Cloud tidak dapat dihubungi (connection timeout).');

        $component = Livewire::test(ClientBootstrap::class);
        $this->assertFalse($component->instance()->bisaEditSecret());

        $component->call('saveSecret')
            ->assertSet('errorMessage', 'Secret hanya bisa diubah saat proses gagal karena secret tidak cocok.');

        Bus::assertNotDispatched(BootstrapFromCloudJob::class);
    }

    public function test_remote_url_dan_node_id_bisa_diisi_manual_saat_gagal_secret(): void
    {
        Bus::fake();
        $this->tulisProgres('failed', 'Gagal mengambil daftar tabel bootstrap dari cloud (HTTP 401) — Tanda tangan tidak valid.');

        Http::fake([
            'https://cloud-lain.test/api/internal/sync/health' => Http::response([
                'success' => true,
                'data' => ['node_role' => 'cloud_storefront'],
            ], 200),
            'https://cloud-lain.test/api/internal/sync/bootstrap' => Http::response([
                'success' => true,
                'data' => ['tables' => [['table' => 'produk', 'count' => 10]]],
            ], 200),
        ]);

        Livewire::test(ClientBootstrap::class)
            ->set('remoteUrl', 'https://cloud-lain.test')
            ->set('nodeId', 'STORE-02')
            ->set('secret', 'secret-baru')
            ->call('saveSecret')
            ->assertSet('errorMessage', null)
            ->call('checkConnection')
            ->assertSet('checked', true)
            ->call('runBootstrap');

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://cloud-lain.test/api/internal/sync/')
                && ($request->header('X-Sync-Node')[0] ?? '') === 'STORE-02';
        });
        Bus::assertDispatched(BootstrapFromCloudJob::class);
    }

    public function test_reset_from_config_mengembalikan_url_dan_node_id(): void
    {
        $this->tulisProgres('failed', 'Gagal mengambil daftar tabel bootstrap dari cloud (HTTP 401).');

        Livewire::test(ClientBootstrap::class)
            ->set('remoteUrl', 'https://salah.test')
            ->set('nodeId', 'SALAH-01')
            ->call('resetFromConfig')
            ->assertSet('remoteUrl', 'https://cloud.bremspace.test')
            ->assertSet('nodeId', 'STORE-TEST');
    }
}
