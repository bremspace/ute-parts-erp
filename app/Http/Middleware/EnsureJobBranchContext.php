<?php

namespace App\Http\Middleware;

use App\Services\BranchContextManager;
use Closure;

/**
 * Job middleware: pastikan cabang aktif tersedia di queue worker.
 *
 * Queue worker tidak punya session HTTP. Job yang membawa properti
 * `$cabangId` / `$cabang_id` otomatis dijalankan dalam context cabang itu,
 * sehingga GlobalScope dan helper currentCabangId() tidak jatuh ke
 * "cabang pertama" yang kebetulan ada di database.
 */
class EnsureJobBranchContext
{
    public function handle(object $job, Closure $next): mixed
    {
        $cabangId = $job->cabangId ?? $job->cabang_id ?? null;

        $context = app(BranchContextManager::class);
        if ($cabangId !== null && is_numeric($cabangId)) {
            $context->setActiveCabangId((int) $cabangId);
        }

        try {
            return $next($job);
        } finally {
            // Worker adalah long-running process: jangan bocorkan context job
            // sebelumnya ke job berikutnya.
            $context->clear();
        }
    }
}
