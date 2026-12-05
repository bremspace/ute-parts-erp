<?php

namespace App\Console\Commands;

use App\Modules\Sync\Providers\SyncServiceProvider;
use App\Modules\Sync\Services\SyncBackfillService;
use Illuminate\Console\Command;

class SyncBackfillCommand extends Command
{
    protected $signature = 'sync:backfill
        {--table=* : Batasi pada tabel tertentu (boleh diulang); kosong = semua tabel dua arah}
        {--limit=1000 : Maksimum baris per tabel}';

    protected $description = 'Kirim ulang baris lama yang tidak punya sync_uuid ke cloud';

    public function handle(SyncBackfillService $service): int
    {
        SyncServiceProvider::refreshRuntimeConfigIfChanged();

        $tables = array_values(array_filter(array_map('strval', (array) $this->option('table'))));
        if ($tables === []) {
            $tables = array_values(array_map('strval', (array) config('sync.bidirectional_tables', [])));
        }

        $result = $service->backfill($tables, (int) $this->option('limit'));

        $this->info(sprintf(
            'Backfill selesai: tabel=%d, baris=%d, dilewati=%d, error=%d.',
            $result['tables'],
            $result['rows'],
            $result['skipped'],
            count($result['errors'])
        ));

        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return $result['errors'] !== [] ? self::FAILURE : self::SUCCESS;
    }
}
