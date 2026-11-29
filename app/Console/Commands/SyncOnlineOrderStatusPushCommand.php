<?php

namespace App\Console\Commands;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Sync\Services\OnlineOrderStatusSyncService;
use Illuminate\Console\Command;

class SyncOnlineOrderStatusPushCommand extends Command
{
    protected $signature = 'sync:online-status-push';

    protected $description = 'Kirim ulang status semua order online lokal ke cloud (aman, tanpa data master)';

    public function handle(): int
    {
        if (! config('sync.enabled') || config('sync.node_role') !== 'primary_store') {
            $this->warn('Perintah ini hanya untuk node client (primary_store) dengan sync aktif.');

            return self::SUCCESS;
        }

        $jumlah = 0;
        foreach (Transaksi::query()
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')->orWhere('sumber', 'like', 'channel:%');
            })
            ->orderBy('id')
            ->get() as $trx) {
            app(OnlineOrderStatusSyncService::class)->kirim($trx);
            $jumlah++;
        }

        $this->info("Selesai. {$jumlah} status order online masuk antrean. Jalankan sync:flush --batch untuk mengirim.");

        return self::SUCCESS;
    }
}
