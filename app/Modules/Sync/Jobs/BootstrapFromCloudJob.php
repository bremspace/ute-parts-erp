<?php

namespace App\Modules\Sync\Jobs;

use App\Modules\Sync\Providers\SyncServiceProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class BootstrapFromCloudJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct()
    {
        $this->onQueue('default');
    }

    public function handle(): void
    {
        // Pastikan worker memakai secret/config terbaru yang baru disimpan wizard.
        SyncServiceProvider::forceRefreshRuntimeConfig();
        Artisan::call('sync:bootstrap', ['--force' => true]);
    }

    public function failed(\Throwable $exception): void
    {
        $path = storage_path('framework/sync-bootstrap-progress.json');
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, json_encode([
            'status' => 'failed',
            'updated_at' => now()->toIso8601String(),
            'finished_at' => now()->toIso8601String(),
            'percent' => 0,
            'message' => 'Proses bootstrap berhenti: '.$exception->getMessage(),
        ], JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
