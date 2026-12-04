<?php

namespace App\Console\Commands;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Sync\Providers\SyncServiceProvider;
use App\Modules\Sync\Services\HybridSyncProcessorService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class SyncBootstrapCommand extends Command
{
    protected $signature = 'sync:bootstrap
        {--table= : Hanya bootstrap satu tabel}
        {--limit=200 : Jumlah baris per halaman}
        {--force : Paksa seed penuh (transaksi + snapshot stok) walau data lokal sudah ada}';

    protected $description = 'Tarik data canonical dari cloud ke client (primary_store) sekali saat awal';

    public function handle(HybridSyncProcessorService $processor): int
    {
        SyncServiceProvider::forceRefreshRuntimeConfig();

        if (! config('sync.enabled')) {
            $this->tulisProgressGagal('Hybrid sync sedang dinonaktifkan (SYNC_ENABLED=false).');
            $this->warn('Hybrid sync sedang dinonaktifkan (SYNC_ENABLED=false).');

            return Command::SUCCESS;
        }

        if (config('sync.node_role') !== 'primary_store') {
            $this->tulisProgressGagal('sync:bootstrap hanya dijalankan pada node client (primary_store).');
            $this->warn('sync:bootstrap hanya dijalankan pada node client (primary_store).');

            return Command::SUCCESS;
        }

        $remoteUrl = rtrim((string) config('sync.remote_url'), '/');
        if ($remoteUrl === '') {
            $this->tulisProgressGagal('SYNC_REMOTE_URL belum dikonfigurasi.');
            $this->error('SYNC_REMOTE_URL belum dikonfigurasi.');

            return Command::FAILURE;
        }

        $secret = (string) config('sync.api_secret', '');
        $nodeId = (string) config('sync.node_id', 'STORE-01');
        $limit = max(1, min(500, (int) $this->option('limit')));

        $tablesResponse = $this->signedGet($remoteUrl.'/api/internal/sync/bootstrap', [], $nodeId, $secret);
        if ($tablesResponse === null || ! $tablesResponse->successful()) {
            $status = $tablesResponse?->status();
            $detail = $tablesResponse?->json('message');
            $pesan = 'Gagal mengambil daftar tabel bootstrap dari cloud'
                .($status ? ' (HTTP '.$status.')' : ' (cloud tidak dapat dihubungi)')
                .($detail ? ' — '.(string) $detail : '');
            $this->tulisProgressGagal($pesan);
            $this->error($pesan);

            return Command::FAILURE;
        }

        $tables = collect($tablesResponse->json('data.tables', []));

        // [CLIENT-FIRST] User/cabang ditarik lebih dulu agar akun bisa login dan
        // UI bisa dipakai selagi bootstrap berjalan di background. Tabel lain
        // mengikuti urutan dari cloud.
        $prioritas = [
            'users' => 0,
            'cabang' => 1,
            'user_cabang' => 2,
            'karyawan' => 3,
            'pelanggan' => 4,
            'tier_memberships' => 5,
            'gudang' => 6,
            'akun_coa' => 7,
            'supplier' => 8,
        ];
        $tables = $tables->sortBy(function ($info) use ($prioritas) {
            $nama = (string) ($info['table'] ?? '');

            return $prioritas[$nama] ?? 100;
        })->values();

        $onlyTable = $this->option('table');
        $force = (bool) $this->option('force');
        $isFresh = ! Schema::hasTable('produk') || DB::table('produk')->count() === 0;
        $fullSeed = $force || $isFresh;

        if ($fullSeed && $onlyTable === null) {
            $seedTables = $tables->whereIn('table', ['transaksi', 'stok_items'])->pluck('table')->all();
            if (! in_array('transaksi', $seedTables, true) || ! in_array('stok_items', $seedTables, true)) {
                $this->warn('Cloud belum menyediakan seed transaksi/stok. Deploy kode sync terbaru ke cloud agar seed penuh bekerja.');
            }
        }

        if (! $fullSeed && $onlyTable === null) {
            $this->info('Data lokal sudah ada — bootstrap hanya master data. Gunakan --force untuk seed penuh.');
            $tables = $tables->whereNotIn('table', ['transaksi', 'stok_items']);
        }

        if ($onlyTable) {
            $tables = $tables->where('table', $onlyTable);
        }

        if ($tables->isEmpty()) {
            $this->warn('Tidak ada tabel canonical untuk di-bootstrap.');

            return Command::SUCCESS;
        }

        $progressFile = storage_path('framework/sync-bootstrap-progress.json');
        $startedAt = microtime(true);
        $startedIso = now()->toIso8601String();
        $overallTotal = (int) $tables->sum('count');
        $overallProcessed = 0;
        $tablesDone = 0;
        $tablesTotal = $tables->count();

        $failedEvents = 0;
        $writeProgress = function (string $status, string $table, int $tableDone, int $tableCount, string $message = '') use ($progressFile, $startedAt, $startedIso, &$overallProcessed, $overallTotal, &$tablesDone, $tablesTotal, &$failedEvents): void {
            $elapsed = max(0.001, microtime(true) - $startedAt);
            $remaining = max(0, $overallTotal - $overallProcessed);
            $rate = $overallProcessed / $elapsed;
            $eta = $rate > 0 ? (int) round($remaining / $rate) : null;
            $percent = $overallTotal > 0 ? min(100, round($overallProcessed / $overallTotal * 100, 1)) : 0;

            File::put($progressFile, json_encode([
                'status' => $status,
                'started_at' => $startedIso,
                'updated_at' => now()->toIso8601String(),
                'finished_at' => $status === 'running' ? null : now()->toIso8601String(),
                'current_table' => $table,
                'table_processed' => $tableDone,
                'table_total' => $tableCount,
                'tables_done' => $tablesDone,
                'tables_total' => $tablesTotal,
                'overall_processed' => $overallProcessed,
                'overall_total' => $overallTotal,
                'percent' => $percent,
                'elapsed_seconds' => (int) round($elapsed),
                'eta_seconds' => $eta,
                'message' => $message,
                'failed_events' => $failedEvents,
            ], JSON_UNESCAPED_SLASHES));
        };

        $writeProgress('running', '', 0, 0, 'Menyiapkan tarik data dari cloud');

        $total = 0;
        // Event yang gagal karena FK belum tersedia ditunda, bukan dibuang.
        // Urutan bootstrap tidak bisa memuaskan semua referensi sekaligus.
        $deferred = [];
        foreach ($tables as $info) {
            $table = (string) $info['table'];
            $count = (int) ($info['count'] ?? 0);
            $offset = 0;
            $tableProcessed = 0;

            $this->info("Bootstrap {$table} ({$count} baris)...");

            do {
                $query = ['table' => $table, 'limit' => $limit, 'offset' => $offset];
                $response = $this->signedGet($remoteUrl.'/api/internal/sync/bootstrap', $query, $nodeId, $secret);
                if ($response === null || ! $response->successful()) {
                    $this->error("Gagal mengambil {$table} offset {$offset}.");
                    $writeProgress('failed', $table, $tableProcessed, $count, "Gagal mengambil {$table} offset {$offset}");
                    break;
                }

                $events = $response->json('data.events', []);
                if (! is_array($events) || $events === []) {
                    break;
                }

                foreach ($events as $event) {
                    // Cloud lama bisa mengirim sync_uuid kosong pada master lawas.
                    // Beri UUID deterministik agar event tetap idempotent saat di-seed.
                    if (! is_array($event) || empty($event['sync_uuid'])) {
                        if (! is_array($event)) {
                            continue;
                        }
                        $event['sync_uuid'] = 'seed-'.substr(
                            sha1($table.'|'.json_encode($event['payload'] ?? [])),
                            0,
                            31
                        );
                    }

                    $result = $processor->process($event);
                    if ($result['success']) {
                        $tableProcessed++;
                        $total++;
                    } else {
                        $deferred[] = $event;
                        $this->warn('Gagal proses '.(string) ($event['sync_uuid'] ?? '-').': '.$result['message']);
                    }
                }

                $overallProcessed += count($events);
                $offset += count($events);
                $writeProgress('running', $table, $tableProcessed, $count, "Memproses {$table}");
            } while ($offset < $count);

            $tablesDone++;
            $this->info("  {$table}: {$tableProcessed} baris tersinkron.");
            $writeProgress('running', $table, $tableProcessed, $count, "Selesai {$table}");
        }

        // Setelah semua tabel masuk, FK yang tadinya belum ada kini tersedia.
        // Beberapa pass diperlukan bila event induk sendiri ikut tertunda.
        $pass = 0;
        while ($deferred !== [] && $pass < 3) {
            $pass++;
            $this->info('Retry pass '.$pass.' — '.count($deferred).' event yang menunggu referensi...');
            $next = [];
            foreach ($deferred as $event) {
                $result = $processor->process($event);
                if ($result['success']) {
                    $total++;
                } else {
                    $next[] = $event;
                    $this->warn('Masih gagal '.(string) ($event['sync_uuid'] ?? '-').': '.$result['message']);
                }
            }
            $deferred = $next;
        }
        $failedEvents = count($deferred);

        $statusAkhir = $failedEvents > 0 ? 'failed' : 'done';
        $pesanAkhir = $failedEvents > 0
            ? "Tarik data selesai dengan {$failedEvents} event gagal."
            : 'Tarik data dari cloud selesai';
        $writeProgress($statusAkhir, '', $overallProcessed, $overallTotal, $pesanAkhir);
        Cache::put('hybrid_sync:remote_reachable', true, now()->addMinutes(5));
        $this->info("Bootstrap selesai: {$total} record tersinkron dari cloud. Gagal: {$failedEvents}.");

        if ($failedEvents === 0 && $fullSeed && $onlyTable === null) {
            File::put(storage_path('.synced_from_cloud'), now()->toIso8601String());
            self::tandaiSetupClientSelesai();
        }

        return Command::SUCCESS;
    }

    /**
     * Client adalah konsumen: setup wizard tidak boleh jalan karena akan membuat
     * cabang/user/jurnal lokal yang bertabrakan dengan data cloud. Tandai setup
     * selesai setelah bootstrap penuh dari cloud.
     */
    public static function tandaiSetupClientSelesai(): void
    {
        if (config('sync.node_role') !== 'primary_store') {
            return;
        }
        if (! config('sync.client_mode') && ! File::exists(storage_path('.synced_from_cloud'))) {
            return;
        }

        app(KonfigurasiService::class)->set(
            'app_setup_completed',
            true,
            'Client tidak menjalankan setup wizard; semua data bersumber dari cloud.'
        );
    }

    /** Tulis status gagal supaya UI tidak macet di "Menyiapkan proses…". */
    private function tulisProgressGagal(string $pesan): void
    {
        $path = storage_path('framework/sync-bootstrap-progress.json');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, json_encode([
            'status' => 'failed',
            'started_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'finished_at' => now()->toIso8601String(),
            'current_table' => '',
            'table_processed' => 0,
            'table_total' => 0,
            'tables_done' => 0,
            'tables_total' => 0,
            'overall_processed' => 0,
            'overall_total' => 0,
            'percent' => 0,
            'eta_seconds' => null,
            'message' => $pesan,
        ], JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function signedGet(string $url, array $query, string $nodeId, string $secret): ?Response
    {
        $timestamp = (string) time();
        // URL dan HMAC WAJIB memakai query string yang sama. Cloud verifikasi
        // terhadap getQueryString() apa adanya, jadi sort di satu tempat ini.
        ksort($query);
        $queryString = http_build_query($query);
        if ($queryString !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?').$queryString;
        }
        $signature = hash_hmac('sha256', $timestamp.'.'.$queryString, $secret);

        try {
            return Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Sync-Node' => $nodeId,
                    'X-Sync-Timestamp' => $timestamp,
                    'X-Sync-Signature' => $signature,
                ])
                ->get($url);
        } catch (\Throwable $e) {
            $this->error('Koneksi cloud gagal: '.$e->getMessage());

            return null;
        }
    }
}
