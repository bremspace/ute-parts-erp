<?php

namespace App\Console\Commands;

use App\Modules\Sync\Jobs\BatchPushHybridSyncJob;
use App\Modules\Sync\Jobs\PushHybridSyncJob;
use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Providers\SyncServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class SyncFlushCommand extends Command
{
    private const BOOTSTRAP_STALE_SECONDS = 4200;

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sync:flush {--batch : Kirim dalam batch massal (BatchPushHybridSyncJob)} {--chunk=50 : Ukuran batch per request} {--sync-now : Jalankan langsung tanpa menunggu queue worker}';

    /**
     * The console command description.
     */
    protected $description = 'Kirim ulang semua item outbox hybrid sync yang berstatus pending atau failed';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        SyncServiceProvider::refreshRuntimeConfigIfChanged();

        // Bootstrap sedang menulis DB lokal — jangan push outbox lama ke cloud.
        if ($this->bootstrapSedangJalan()) {
            $this->info('Bootstrap cloud sedang berjalan — sync:flush dilewati.');

            return Command::SUCCESS;
        }

        if (! config('sync.enabled')) {
            $this->warn('Hybrid sync sedang dinonaktifkan (SYNC_ENABLED=false).');

            return Command::SUCCESS;
        }

        if (empty(config('sync.remote_url'))) {
            $this->info('SYNC_REMOTE_URL belum dikonfigurasi — tidak ada target push.');

            return Command::SUCCESS;
        }

        // Pulihkan item 'processing' yang menggantung > 5 menit akibat crash worker
        HybridSyncOutbox::where('status', 'processing')
            ->where('updated_at', '<=', now()->subMinutes(5))
            ->update(['status' => 'pending']);

        $items = HybridSyncOutbox::whereIn('status', ['pending', 'failed'])
            ->where('attempts', '<', 10)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($items->isEmpty()) {
            $this->info('Tidak ada item outbox pending atau failed.');

            return Command::SUCCESS;
        }

        $this->info("Ditemukan {$items->count()} item outbox untuk diproses ulang.");

        $syncNow = (bool) $this->option('sync-now');

        if ($this->option('batch') || $syncNow) {
            $chunkSize = max(1, (int) $this->option('chunk'));
            $chunks = $items->pluck('id')->chunk($chunkSize);

            foreach ($chunks as $chunkIds) {
                if ($syncNow) {
                    BatchPushHybridSyncJob::dispatchSync($chunkIds->all());
                } else {
                    BatchPushHybridSyncJob::dispatch($chunkIds->all());
                }
            }

            $modeLabel = $syncNow ? 'dieksekusi langsung' : 'didispatch ke antrean queue';
            $this->info("Berhasil {$chunks->count()} BatchPushHybridSyncJob ({$items->count()} total item) {$modeLabel}.");

            return Command::SUCCESS;
        }

        foreach ($items as $item) {
            PushHybridSyncJob::dispatch($item->id);
        }

        $this->info("Berhasil mendispatch {$items->count()} PushHybridSyncJob ke antrean queue.");

        return Command::SUCCESS;
    }

    private function bootstrapSedangJalan(): bool
    {
        $path = storage_path('framework/sync-bootstrap-progress.json');
        if (! File::exists($path)) {
            return false;
        }

        $progress = json_decode((string) File::get($path), true);
        if (! is_array($progress) || ($progress['status'] ?? null) !== 'running') {
            return false;
        }

        $updated = $progress['updated_at'] ?? null;
        if ($updated === null) {
            return true;
        }

        try {
            return Carbon::parse((string) $updated)->gte(now()->subSeconds(self::BOOTSTRAP_STALE_SECONDS));
        } catch (\Throwable) {
            return true;
        }
    }
}
