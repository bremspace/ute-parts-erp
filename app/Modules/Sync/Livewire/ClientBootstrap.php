<?php

namespace App\Modules\Sync\Livewire;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Sync\Jobs\BootstrapFromCloudJob;
use App\Modules\Sync\Providers\SyncServiceProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.backoffice', ['header' => 'Inisialisasi Client — Hubungkan ke Cloud'])]
class ClientBootstrap extends Component
{
    public string $remoteUrl = '';

    public string $nodeId = 'STORE-01';

    public string $secret = '';

    public ?string $errorMessage = null;

    public bool $started = false;

    public bool $syncDone = false;

    public ?array $progress = null;

    public function mount(): void
    {
        $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
        $punyaSecret = false;
        if (is_array($saved)) {
            $this->remoteUrl = (string) ($saved['remote_url'] ?? config('sync.remote_url', ''));
            $this->nodeId = (string) ($saved['node_id'] ?? config('sync.node_id', 'STORE-01'));
            $punyaSecret = filled($saved['api_secret'] ?? null);
        }

        $this->refreshProgress();

        // Setelah secret tersimpan atau proses pernah dimulai, reload halaman
        // harus melanjutkan progres — bukan menampilkan form lagi.
        if ($punyaSecret || $this->progress !== null) {
            $this->started = true;
        }

        if ($this->syncDone) {
            $this->redirectRoute('setup.wizard');
        }
    }

    public function refreshProgress(): void
    {
        $path = storage_path('framework/sync-bootstrap-progress.json');
        $decoded = File::exists($path) ? json_decode((string) File::get($path), true) : null;
        $this->progress = is_array($decoded) ? $decoded : null;

        // Worker bisa mati tanpa sempat menulis status gagal. Tandai sebagai
        // failed setelah 10 menit tidak ada progres supaya tombol retry muncul.
        if (($this->progress['status'] ?? null) === 'running') {
            $updated = $this->progress['updated_at'] ?? null;
            try {
                if ($updated === null || Carbon::parse((string) $updated)->lt(now()->subMinutes(10))) {
                    $this->progress['status'] = 'failed';
                    $this->progress['message'] = 'Proses bootstrap terhenti. Silakan coba ulang.';
                }
            } catch (\Throwable) {
                $this->progress['status'] = 'failed';
                $this->progress['message'] = 'Progres bootstrap tidak valid. Silakan coba ulang.';
            }
        }

        $this->syncDone = File::exists(storage_path('.synced_from_cloud'))
            || ($this->progress['status'] ?? null) === 'done';
    }

    public function start(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole(['super-admin', 'owner']) && ! $user->can('pengaturan.manage'))) {
            $this->errorMessage = 'Akun ini tidak memiliki izin untuk inisialisasi client.';

            return;
        }

        $this->resetErrorBag();
        $this->errorMessage = null;

        $remoteUrl = rtrim(trim($this->remoteUrl), '/');
        $nodeId = trim($this->nodeId);
        $secret = trim($this->secret);

        // Tombol "Coba Ulang" dipakai setelah reload, saat input secret kosong.
        // Ambil secret tersimpan dari DB supaya user tidak perlu mengetik ulang.
        if ($secret === '') {
            $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
            if (is_array($saved)) {
                try {
                    $secret = Crypt::decryptString((string) ($saved['api_secret'] ?? ''));
                } catch (DecryptException) {
                    $secret = (string) ($saved['api_secret'] ?? '');
                }
            }
        }

        if ($remoteUrl === '' || $nodeId === '' || $secret === '') {
            $this->errorMessage = 'Remote URL, Node ID, dan Shared Secret wajib diisi.';

            return;
        }

        // Validasi secret terhadap cloud SEBELUM menyimpan/menarik data.
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.', $secret);

        try {
            $response = Http::timeout(15)->withHeaders([
                'Accept' => 'application/json',
                'X-Sync-Node' => $nodeId,
                'X-Sync-Timestamp' => $timestamp,
                'X-Sync-Signature' => $signature,
            ])->get($remoteUrl.'/api/internal/sync/health');
        } catch (\Throwable $e) {
            $this->errorMessage = 'Cloud tidak dapat dihubungi: '.$e->getMessage();

            return;
        }

        if (! $response->successful()) {
            $this->errorMessage = $response->status() === 401
                ? 'Shared Secret tidak cocok dengan cloud. Minta secret yang persis sama dari server cloud, lalu coba lagi.'
                : 'Cloud menolak koneksi (HTTP '.$response->status().').';

            return;
        }

        $cloud = $response->json('data', []);
        if (($cloud['node_role'] ?? null) !== 'cloud_storefront') {
            $this->errorMessage = 'Node tujuan bukan cloud_storefront. Periksa kembali Remote URL.';

            return;
        }

        app(KonfigurasiService::class)->set('hybrid_sync_config', [
            'enabled' => true,
            'node_role' => 'primary_store',
            'node_id' => $nodeId,
            'remote_url' => $remoteUrl,
            'api_secret' => Crypt::encryptString($secret),
            'pull_interval_seconds' => 30,
        ], 'Konfigurasi Asymmetric Hybrid Sync');

        // optimize:clear juga menghapus cache versi konfigurasi. Lakukan dulu,
        // baru tandai versi supaya worker tahu harus memuat config dari DB.
        Artisan::call('optimize:clear');
        SyncServiceProvider::markRuntimeConfigUpdated();
        Cache::forget('hybrid_sync:remote_reachable');

        $this->secret = '';
        $this->started = true;

        // Progres lama (misal worker mati di tengah jalan) tidak boleh
        // menghalangi percobaan baru.
        $progressPath = storage_path('framework/sync-bootstrap-progress.json');
        if (File::exists($progressPath)) {
            File::delete($progressPath);
        }
        $this->progress = null;

        BootstrapFromCloudJob::dispatch();
    }

    public function render()
    {
        return view('modules.sync.livewire.client-bootstrap');
    }
}
