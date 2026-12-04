<?php

namespace App\Modules\Sync\Livewire;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Sync\Jobs\BootstrapFromCloudJob;
use App\Modules\Sync\Providers\SyncServiceProvider;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.bootstrap', ['title' => 'Inisialisasi Client — UTEParts'])]
class ClientBootstrap extends Component
{
    /**
     * Worker sync:bootstrap punya timeout 3600 detik. Ambang progres mandeg
     * harus lebih besar itu supaya form tidak kebuka saat worker masih jalan.
     */
    private const STALE_PROGRESS_SECONDS = 4200;

    public string $remoteUrl = '';

    public string $nodeId = 'STORE-01';

    public string $secret = '';

    public ?string $errorMessage = null;

    public bool $started = false;

    public bool $syncDone = false;

    public bool $checked = false;

    public ?string $checkMessage = null;

    public ?array $progress = null;

    public function mount(): void
    {
        $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
        $this->remoteUrl = (string) ($saved['remote_url'] ?? config('sync.remote_url', ''));
        $this->nodeId = (string) ($saved['node_id'] ?? config('sync.node_id', 'STORE-01'));
        $punyaSecret = is_array($saved) && filled($saved['api_secret'] ?? null);

        $this->refreshProgress();

        // Setelah secret tersimpan atau proses pernah dimulai, reload halaman
        // harus melanjutkan progres — bukan menampilkan form lagi.
        // Form kunci harus muncul bila secret belum ada. Jangan paksa started
        // hanya karena node ini client — itu menyembunyikan input key.
        if ($punyaSecret || $this->progress !== null) {
            $this->started = true;
        }

        if ($this->syncDone) {
            $this->redirectRoute(auth()->check() ? 'dashboard' : 'login');
        }
    }

    public function refreshProgress(): void
    {
        $path = storage_path('framework/sync-bootstrap-progress.json');
        $decoded = File::exists($path) ? json_decode((string) File::get($path), true) : null;
        $this->progress = is_array($decoded) ? $decoded : null;

        // Worker bisa mati tanpa sempat menulis status gagal. Tandai sebagai
        // failed hanya setelah melewati timeout worker, supaya form tetap
        // terkunci selama bootstrap besar masih berjalan dan halaman di-reload.
        if (($this->progress['status'] ?? null) === 'running') {
            $updated = $this->progress['updated_at'] ?? null;
            try {
                if ($updated === null || Carbon::parse((string) $updated)->lt(now()->subSeconds(self::STALE_PROGRESS_SECONDS))) {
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

    public function isRunning(): bool
    {
        return ($this->progress['status'] ?? null) === 'running';
    }

    /**
     * Secret hanya boleh diedit ketika cloud menolaknya (kode beda),
     * bukan saat proses berjalan atau sukses.
     */
    public function bisaEditSecret(): bool
    {
        if ($this->syncDone || $this->isRunning()) {
            return false;
        }

        $pesan = (string) ($this->progress['message'] ?? '').' '.(string) $this->errorMessage;

        return preg_match('/401|tanda tangan|secret|tidak cocok/i', $pesan) === 1;
    }

    public function resetFromConfig(): void
    {
        if ($this->isRunning()) {
            $this->errorMessage = 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.';

            return;
        }

        $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
        $this->remoteUrl = (string) ($saved['remote_url'] ?? config('sync.remote_url', ''));
        $this->nodeId = (string) ($saved['node_id'] ?? config('sync.node_id', 'STORE-01'));
    }

    /**
     * Cek koneksi + daftar tabel cloud tanpa menarik data. Dipanggil setelah
     * secret disimpan, sebelum tombol Jalankan Bootstrap muncul.
     */
    public function checkConnection(): void
    {
        $this->checked = false;
        $this->checkMessage = null;

        if ($this->isRunning()) {
            $this->errorMessage = 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.';

            return;
        }
        if (! $this->bisaKelola()) {
            $this->errorMessage = 'Akun ini tidak memiliki izin untuk inisialisasi client.';

            return;
        }

        $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
        if (! is_array($saved)) {
            $this->errorMessage = 'Konfigurasi sync belum tersimpan. Simpan secret dulu.';

            return;
        }

        $remoteUrl = rtrim((string) ($saved['remote_url'] ?? config('sync.remote_url', '')), '/');
        $nodeId = (string) ($saved['node_id'] ?? config('sync.node_id', 'STORE-01'));
        try {
            $secret = Crypt::decryptString((string) ($saved['api_secret'] ?? ''));
        } catch (DecryptException) {
            $secret = (string) ($saved['api_secret'] ?? '');
        }

        if ($remoteUrl === '' || $nodeId === '' || $secret === '') {
            $this->errorMessage = 'Remote URL, Node ID, dan Shared Secret wajib diisi.';

            return;
        }

        $timestamp = (string) time();
        $headers = [
            'Accept' => 'application/json',
            'X-Sync-Node' => $nodeId,
            'X-Sync-Timestamp' => $timestamp,
            'X-Sync-Signature' => hash_hmac('sha256', $timestamp.'.', $secret),
        ];

        try {
            $health = Http::timeout(15)->withHeaders($headers)->get($remoteUrl.'/api/internal/sync/health');
            if ($health->status() === 401) {
                $this->errorMessage = 'Shared Secret tidak cocok dengan cloud. Perbarui secret lalu cek lagi.';

                return;
            }
            if (! $health->successful()) {
                $this->errorMessage = 'Cloud menolak koneksi (HTTP '.$health->status().').';

                return;
            }
            if (($health->json('data.node_role') ?? null) !== 'cloud_storefront') {
                $this->errorMessage = 'Node tujuan bukan cloud_storefront. Periksa Remote URL.';

                return;
            }

            $tables = Http::timeout(15)->withHeaders($headers)->get($remoteUrl.'/api/internal/sync/bootstrap');
            if (! $tables->successful()) {
                $this->errorMessage = 'Cek daftar tabel gagal (HTTP '.$tables->status().').';

                return;
            }

            $jumlahTabel = count($tables->json('data.tables', []));
            if ($jumlahTabel === 0) {
                $this->errorMessage = 'Cloud tidak mengirim tabel canonical untuk di-bootstrap.';

                return;
            }
        } catch (\Throwable $e) {
            $this->errorMessage = 'Cloud tidak dapat dihubungi: '.$e->getMessage();

            return;
        }

        $this->errorMessage = null;
        $this->checked = true;
        $this->checkMessage = 'Koneksi OK. '.$jumlahTabel.' tabel siap ditarik dari cloud.';
    }

    public function runBootstrap(): void
    {
        if ($this->isRunning()) {
            $this->errorMessage = 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.';

            return;
        }
        if ($this->syncDone) {
            $this->errorMessage = 'Bootstrap sudah selesai.';

            return;
        }
        if (! $this->checked) {
            $this->errorMessage = 'Jalankan cek koneksi dulu sebelum bootstrap.';

            return;
        }
        if (! $this->bisaKelola()) {
            $this->errorMessage = 'Akun ini tidak memiliki izin untuk inisialisasi client.';

            return;
        }

        $progressPath = storage_path('framework/sync-bootstrap-progress.json');
        if (File::exists($progressPath)) {
            File::delete($progressPath);
        }
        $this->progress = null;
        $this->checked = false;
        $this->checkMessage = null;
        $this->errorMessage = null;
        $this->started = true;

        BootstrapFromCloudJob::dispatch();
    }

    public function saveSecret(): void
    {
        if ($this->isRunning()) {
            $this->errorMessage = 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.';

            return;
        }

        if (! $this->bisaEditSecret()) {
            $this->errorMessage = 'Secret hanya bisa diubah saat proses gagal karena secret tidak cocok.';

            return;
        }

        if (! $this->bisaKelola()) {
            $this->errorMessage = 'Akun ini tidak memiliki izin untuk inisialisasi client.';

            return;
        }

        $this->resetErrorBag();
        $secret = trim($this->secret);
        $remoteUrl = rtrim(trim($this->remoteUrl), '/');
        $nodeId = trim($this->nodeId);

        if ($secret === '') {
            $this->errorMessage = 'Shared Secret baru wajib diisi.';

            return;
        }
        if ($remoteUrl === '' || $nodeId === '') {
            $this->errorMessage = 'Remote URL, Node ID, dan Shared Secret wajib diisi.';

            return;
        }

        $error = $this->verifyAndPersist($remoteUrl, $nodeId, $secret);
        if ($error !== null) {
            $this->errorMessage = $error;

            return;
        }

        $this->secret = '';
    }

    public function start(): void
    {
        if ($this->isRunning()) {
            $this->errorMessage = 'Sinkronisasi sedang berjalan. Form terkunci sampai proses selesai.';

            return;
        }

        if (! $this->bisaKelola()) {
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

        if ($secret === '' && $this->bisaEditSecret()) {
            $this->errorMessage = 'Secret tidak cocok. Isi Shared Secret baru lewat form "Perbarui Shared Secret".';

            return;
        }

        if ($remoteUrl === '' || $nodeId === '' || $secret === '') {
            $this->errorMessage = 'Remote URL, Node ID, dan Shared Secret wajib diisi.';

            return;
        }

        $error = $this->verifyAndPersist($remoteUrl, $nodeId, $secret);
        if ($error !== null) {
            $this->errorMessage = $error;
        }
    }

    private function bisaKelola(): bool
    {
        // Client belum tersinkron: belum ada user lokal sama sekali. Form key
        // harus bisa dipakai tanpa login agar tidak terjadi deadlock.
        if (config('sync.node_role') === 'primary_store'
            && (bool) config('sync.client_mode')
            && ! File::exists(storage_path('.synced_from_cloud'))) {
            return true;
        }

        $user = auth()->user();

        return $user !== null
            && ($user->hasRole(['super-admin', 'owner']) || $user->can('pengaturan.manage'));
    }

    /**
     * Verifikasi secret ke cloud dan simpan konfigurasi. Tidak menjalankan
     * bootstrap — user harus menekan tombol Cek lalu Jalankan Bootstrap.
     * Return null bila sukses, atau pesan error untuk ditampilkan.
     */
    private function verifyAndPersist(string $remoteUrl, string $nodeId, string $secret): ?string
    {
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
            return 'Cloud tidak dapat dihubungi: '.$e->getMessage();
        }

        if ($response->status() === 401) {
            return 'Shared Secret tidak cocok dengan cloud. Minta secret yang persis sama dari server cloud, lalu coba lagi.';
        }
        if (! $response->successful()) {
            return 'Cloud menolak koneksi (HTTP '.$response->status().').';
        }

        $cloud = $response->json('data', []);
        if (($cloud['node_role'] ?? null) !== 'cloud_storefront') {
            return 'Node tujuan bukan cloud_storefront. Periksa kembali Remote URL.';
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

        $this->started = true;
        $this->syncDone = false;
        $this->checked = false;
        $this->checkMessage = null;
        $this->errorMessage = null;

        // Progres lama (misal worker mati di tengah jalan) tidak boleh
        // menghalangi percobaan baru.
        $progressPath = storage_path('framework/sync-bootstrap-progress.json');
        if (File::exists($progressPath)) {
            File::delete($progressPath);
        }
        $this->progress = null;

        return null;
    }

    public function render()
    {
        return view('modules.sync.livewire.client-bootstrap');
    }
}
