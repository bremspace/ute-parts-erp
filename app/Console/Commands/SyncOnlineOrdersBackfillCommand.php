<?php

namespace App\Console\Commands;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Sync\Observers\OrderOnlinePaidSyncObserver;
use Illuminate\Console\Command;
use Throwable;

/**
 * Kirim ulang event order online lama yang dibuat sebelum fitur sync tersedia.
 * Aman dijalankan berulang: observer punya dedupe, dan handler di client
 * idempoten (transaksi lunas dilewati, order baru hanya memperbaiki catatan).
 */
class SyncOnlineOrdersBackfillCommand extends Command
{
    protected $signature = 'sync:online-orders-backfill
        {--force : Kirim ulang walau event sudah pernah dibuat (dipakai untuk perbaikan catatan)}
        {--limit=200 : Maksimum order yang diproses sekali jalan}';

    protected $description = 'Backfill event order online ke client (order.online_new / order.online_paid)';

    public function handle(OrderOnlinePaidSyncObserver $observer): int
    {
        if (! config('sync.enabled')) {
            $this->warn('Hybrid sync sedang nonaktif (SYNC_ENABLED=false).');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $limit = max(1, (int) $this->option('limit'));

        $orders = Transaksi::query()
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')
                    ->orWhere('sumber', 'like', 'channel:%');
            })
            ->whereIn('status', [
                'menunggu_pembayaran', 'lunas', 'diproses',
                'dikirim', 'siap_diambil', 'selesai',
            ])
            ->whereHas('items')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $jumlahBaru = 0;
        $jumlahLunas = 0;
        $jumlahGagal = 0;

        foreach ($orders as $transaksi) {
            try {
                if (strtolower((string) $transaksi->status) === 'menunggu_pembayaran') {
                    $observer->enqueueOrderNew($transaksi, $force);
                    $jumlahBaru++;
                } else {
                    $observer->enqueueOrderPaid($transaksi, $force);
                    $jumlahLunas++;
                }
            } catch (Throwable $e) {
                $jumlahGagal++;
                $this->warn('Gagal: '.$transaksi->no_transaksi.' — '.$e->getMessage());
            }
        }

        $this->info("Selesai. order.baru={$jumlahBaru} order.lunas={$jumlahLunas} gagal={$jumlahGagal}.");
        $this->line('Client akan menarik event ini lewat sync:pull (maks 1 menit).');

        return self::SUCCESS;
    }
}
