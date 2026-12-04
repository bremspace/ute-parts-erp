<?php

namespace App\Modules\Crm\Jobs;

use App\Modules\Crm\Models\KampanyeBroadcast;
use App\Modules\Crm\Services\BroadcastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchBroadcastKampanyeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $kampanyeId
    ) {}

    public function handle(BroadcastService $broadcastService): void
    {
        $kampanye = KampanyeBroadcast::find($this->kampanyeId);
        if (! $kampanye || $kampanye->status === 'terkirim') {
            return;
        }

        $broadcastService->kirimSekarang($kampanye);
    }
}
