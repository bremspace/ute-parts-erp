<?php

namespace App\Modules\Sync\Services;

use App\Modules\Sync\BackofficeSyncRegistry;
use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Observers\BackofficeModelSyncObserver;
use Illuminate\Support\Facades\Schema;

class SyncBackfillService
{
    /**
     * Kirim ulang baris lama yang dibuat sebelum tabelnya dicentang sebagai
     * dua arah. Baris tanpa sync_uuid tidak pernah melewati observer, jadi
     * tidak punya event di outbox.
     *
     * @param  list<string>  $tables
     * @return array{tables:int, rows:int, skipped:int, errors:list<string>}
     */
    public function backfill(array $tables, int $limit = 1000): array
    {
        $result = ['tables' => 0, 'rows' => 0, 'skipped' => 0, 'errors' => []];

        if (! config('sync.enabled') || config('sync.node_role') !== 'primary_store' || empty(config('sync.remote_url'))) {
            $result['errors'][] = 'Backfill hanya berjalan di client (primary_store) dengan sync aktif dan remote_url terisi.';

            return $result;
        }

        $registry = BackofficeSyncRegistry::tables();
        $observer = app(BackofficeModelSyncObserver::class);

        foreach (array_values(array_unique(array_filter(array_map('strval', $tables)))) as $table) {
            $modelClass = $registry[$table]['model'] ?? null;
            if (! is_string($modelClass) || ! class_exists($modelClass)) {
                $result['skipped']++;

                continue;
            }

            $model = new $modelClass;
            if (! Schema::hasColumn($model->getTable(), 'sync_uuid')) {
                $result['skipped']++;

                continue;
            }

            $result['tables']++;

            $rows = $modelClass::whereNull('sync_uuid')->orderBy('id')->limit(max(1, $limit))->get();
            foreach ($rows as $row) {
                $sudahAda = HybridSyncOutbox::where('entity_type', $modelClass)
                    ->where('entity_id', $row->getKey())
                    ->exists();
                if ($sudahAda) {
                    continue;
                }

                try {
                    $observer->created($row);
                    $result['rows']++;
                } catch (\Throwable $e) {
                    $result['errors'][] = $table.'#'.$row->getKey().': '.$e->getMessage();
                }
            }
        }

        return $result;
    }
}
