<?php

namespace App\Modules\Sync\Jobs;

use App\Modules\Sync\Providers\SyncServiceProvider;
use App\Modules\Sync\Services\SyncBackfillService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncBackfillTablesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  list<string>  $tables
     */
    public function __construct(public array $tables)
    {
        $this->onQueue('default');
    }

    public function handle(SyncBackfillService $service): void
    {
        SyncServiceProvider::forceRefreshRuntimeConfig();

        $result = $service->backfill($this->tables);
        Log::info('[HybridSync] Backfill tabel baru', $result);
    }
}
