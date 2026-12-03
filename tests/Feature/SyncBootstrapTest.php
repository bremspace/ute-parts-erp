<?php

namespace Tests\Feature;

use App\Console\Commands\SyncBootstrapCommand;
use App\Models\User;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Sync\Services\HybridSyncProcessorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SyncBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_cloud_endpoint_mengembalikan_daftar_tabel_bootstrap(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'cloud_storefront',
            'sync.node_id' => 'CLOUD-TEST',
            'sync.api_secret' => 'rahasia-bersama-yang-cukup-panjang',
        ]);

        $query = '';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$query, (string) config('sync.api_secret'));

        $response = $this->withHeaders([
            'X-Sync-Node' => 'STORE-TEST',
            'X-Sync-Timestamp' => $timestamp,
            'X-Sync-Signature' => $signature,
        ])->getJson('/api/internal/sync/bootstrap');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['tables']]);

        $this->assertContains(
            'kategori_produk',
            collect($response->json('data.tables'))->pluck('table')->all()
        );
    }

    public function test_bootstrap_ditolak_dari_node_client(): void
    {
        config([
            'sync.enabled' => true,
            'sync.node_role' => 'primary_store',
            'sync.node_id' => 'STORE-TEST',
            'sync.api_secret' => 'rahasia-bersama-yang-cukup-panjang',
        ]);

        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.', (string) config('sync.api_secret'));

        $this->withHeaders([
            'X-Sync-Node' => 'CLOUD-TEST',
            'X-Sync-Timestamp' => $timestamp,
            'X-Sync-Signature' => $signature,
        ])->getJson('/api/internal/sync/bootstrap')
            ->assertStatus(403);
    }

    public function test_halaman_indikator_sync_dapat_diakses(): void
    {
        $permission = Permission::firstOrCreate(['name' => 'pengaturan.manage', 'guard_name' => 'web']);
        $cabang = Cabang::create([
            'nama' => 'Cabang Sync Test',
            'kode' => 'CBG-SYNC',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $user->cabangs()->attach($cabang->id, ['is_default' => true]);

        $this->actingAs($user)
            ->withSession(['cabang_id' => $cabang->id, 'cabang_nama' => $cabang->nama])
            ->get('/app/sync')
            ->assertOk()
            ->assertSee('Peran Sinkronisasi');
    }

    public function test_sync_pull_dilewati_saat_bootstrap_sedang_berjalan(): void
    {
        config([
            'sync.enabled' => true,
            'sync.remote_url' => 'https://cloud.bremspace.test',
            'sync.api_secret' => 'rahasia-bersama-yang-cukup-panjang',
        ]);
        Http::fake();

        $path = storage_path('framework/sync-bootstrap-progress.json');
        File::put($path, json_encode([
            'status' => 'running',
            'updated_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));

        try {
            $this->artisan('sync:pull')
                ->expectsOutput('Bootstrap cloud sedang berjalan — sync:pull dilewati.')
                ->assertExitCode(0);

            Http::assertNothingSent();
        } finally {
            File::delete($path);
        }
    }

    public function test_sync_pull_jalan_lagi_saat_progres_bootstrap_stale(): void
    {
        config([
            'sync.enabled' => true,
            'sync.remote_url' => 'https://cloud.bremspace.test',
            'sync.api_secret' => 'rahasia-bersama-yang-cukup-panjang',
        ]);
        Http::fake([
            'https://cloud.bremspace.test/api/internal/sync/pull*' => Http::response([
                'success' => true,
                'data' => [],
            ], 200),
        ]);

        $path = storage_path('framework/sync-bootstrap-progress.json');
        File::put($path, json_encode([
            'status' => 'running',
            'updated_at' => now()->subMinutes(90)->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));

        try {
            $this->artisan('sync:pull')
                ->expectsOutputToContain('Sinkronisasi pull selesai')
                ->assertExitCode(0);
        } finally {
            File::delete($path);
        }
    }

    public function test_sync_flush_dilewati_saat_bootstrap_sedang_berjalan(): void
    {
        config([
            'sync.enabled' => true,
            'sync.remote_url' => 'https://cloud.bremspace.test',
        ]);
        Bus::fake();

        $path = storage_path('framework/sync-bootstrap-progress.json');
        File::put($path, json_encode([
            'status' => 'running',
            'updated_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));

        try {
            $this->artisan('sync:flush')
                ->expectsOutput('Bootstrap cloud sedang berjalan — sync:flush dilewati.')
                ->assertExitCode(0);

            Bus::assertNothingDispatched();
        } finally {
            File::delete($path);
        }
    }

    public function test_event_role_upsert_menyinkronkan_role_dan_permission(): void
    {
        config(['sync.node_role' => 'primary_store']);

        $processor = app(HybridSyncProcessorService::class);

        $hasil = $processor->process([
            'sync_uuid' => 'test-role-upsert-'.uniqid(),
            'event_type' => 'role.upsert',
            'source_node' => 'CLOUD-TEST',
            'payload' => [
                'name' => 'koordinator-test',
                'guard_name' => 'web',
                'permissions' => ['crm.view', 'pos.view'],
                'updated_at' => now()->toIso8601String(),
            ],
        ]);

        $this->assertTrue($hasil['success']);
        $role = Role::where('name', 'koordinator-test')->first();
        $this->assertNotNull($role);
        $this->assertEqualsCanonicalizing(['crm.view', 'pos.view'], $role->permissions()->pluck('name')->all());

        $hasilHapus = $processor->process([
            'sync_uuid' => 'test-role-delete-'.uniqid(),
            'event_type' => 'role.upsert',
            'source_node' => 'CLOUD-TEST',
            'payload' => [
                'name' => 'koordinator-test',
                'guard_name' => 'web',
                'deleted' => true,
                'deleted_at' => now()->toIso8601String(),
                'updated_at' => now()->toIso8601String(),
            ],
        ]);

        $this->assertTrue($hasilHapus['success']);
        $this->assertDatabaseMissing('roles', ['name' => 'koordinator-test']);
    }

    public function test_event_user_upsert_deleted_menghapus_user_di_client(): void
    {
        config(['sync.node_role' => 'primary_store']);

        $user = User::factory()->create(['email' => 'hapus-sync@test.local']);

        $hasil = app(HybridSyncProcessorService::class)->process([
            'sync_uuid' => 'test-user-delete-'.uniqid(),
            'event_type' => 'user.upsert',
            'source_node' => 'CLOUD-TEST',
            'payload' => [
                'email' => $user->email,
                'name' => $user->name,
                'deleted' => true,
                'deleted_at' => now()->toIso8601String(),
                'updated_at' => now()->toIso8601String(),
            ],
        ]);

        $this->assertTrue($hasil['success']);
        $this->assertDatabaseMissing('users', ['email' => 'hapus-sync@test.local']);
    }

    public function test_signed_get_memakai_query_terurut_sama_dengan_url_dan_hmac(): void
    {
        $secret = 'rahasia-bersama-yang-cukup-panjang';
        config(['sync.api_secret' => $secret]);
        Http::fake(['*' => Http::response(['success' => true])]);

        $command = app(SyncBootstrapCommand::class);
        $method = new ReflectionMethod($command, 'signedGet');
        $method->invoke(
            $command,
            'https://cloud.test/api/internal/sync/bootstrap',
            ['table' => 'produk', 'limit' => 100, 'offset' => 200],
            'STORE-TEST',
            $secret,
        );

        Http::assertSent(function ($request) use ($secret): bool {
            $url = $request->url();
            $query = (string) (parse_url($url, PHP_URL_QUERY) ?? '');
            $timestamp = (string) ($request->header('X-Sync-Timestamp')[0] ?? '');
            $signature = (string) ($request->header('X-Sync-Signature')[0] ?? '');

            return $url === 'https://cloud.test/api/internal/sync/bootstrap?limit=100&offset=200&table=produk'
                && hash_equals(hash_hmac('sha256', $timestamp.'.'.$query, $secret), $signature);
        });
    }
}
