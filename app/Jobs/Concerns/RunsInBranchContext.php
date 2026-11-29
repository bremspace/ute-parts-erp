<?php

namespace App\Jobs\Concerns;

use App\Http\Middleware\EnsureJobBranchContext;

/**
 * Trait untuk job queue yang membawa properti `$cabangId`.
 *
 * Queue worker tidak punya session HTTP. Job middleware ini memastikan
 * `currentCabangId()` dan CabangScope memakai cabang dari payload job,
 * lalu context dibersihkan supaya tidak bocor ke job berikutnya.
 */
trait RunsInBranchContext
{
    /** @return array<int, class-string> */
    public function middleware(): array
    {
        return [EnsureJobBranchContext::class];
    }
}
