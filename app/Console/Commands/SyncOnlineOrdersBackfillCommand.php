<?php

namespace App\Console\Commands;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Sync\Observers\OrderOnlinePaidSyncObserver;
use App\Modules\Sync\Observers\PelangganSyncObserver;
use App\Modules\Sync\Observers\TiketServisSyncObserver;
use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\SyncBootstrapService;
use App\Modules\Wms\Models\StokItem;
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
        {--limit=200 : Maksimum order yang diproses sekali jalan}
        {--stok-limit=6000 : Maksimum baris stok yang dikirim ulang (0 = lewati)}';

    protected $description = 'Backfill order online, logo/favicon, dan password pelanggan ke client';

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
                'kadaluarsa', 'batal', 'dibatalkan', 'gagal', 'void',
            ])
            ->whereHas('items')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $jumlahBaru = 0;
        $jumlahLunas = 0;
        $jumlahStatus = 0;
        $jumlahGagal = 0;

        foreach ($orders as $transaksi) {
            try {
                $status = strtolower((string) $transaksi->status);

                if ($status === 'menunggu_pembayaran') {
                    $observer->enqueueOrderNew($transaksi, $force);
                    $jumlahBaru++;
                } elseif (in_array($status, ['lunas', 'paid', 'selesai'], true)) {
                    $observer->enqueueOrderPaid($transaksi, $force);
                    $jumlahLunas++;
                } else {
                    // Order terminal/diproses harus ada dulu di client sebelum
                    // status akhirnya dikirim.
                    $observer->enqueueOrderNew($transaksi, $force);
                    $jumlahBaru++;
                }

                $observer->enqueueOrderStatus($transaksi, force: true);
                $jumlahStatus++;
            } catch (Throwable $e) {
                $jumlahGagal++;
                $this->warn('Gagal: '.$transaksi->no_transaksi.' — '.$e->getMessage());
            }
        }

        // Logo & favicon dari CMS juga ikut dikirim ulang (kunci sekarang masuk allowlist).
        $jumlahConfig = 0;
        $config = app(KonfigurasiService::class);
        foreach (KonfigurasiService::SYNCABLE_EXACT_KEYS as $kunci) {
            $nilai = $config->get($kunci);
            if ($nilai === null || $nilai === '') {
                continue;
            }
            $config->set($kunci, $nilai);
            $jumlahConfig++;
        }

        // Pelanggan cloud perlu password hash agar bisa login di client.
        $jumlahPelanggan = 0;
        foreach (Pelanggan::whereNotNull('password')->limit($limit)->get() as $pelanggan) {
            try {
                app(PelangganSyncObserver::class)->enqueueForBackfill($pelanggan);
                $jumlahPelanggan++;
            } catch (Throwable $e) {
                $jumlahGagal++;
            }
        }

        // Tiket servis (termasuk booking online) agar kasir/client melihat antrean.
        $jumlahServis = 0;
        foreach (TiketServis::query()->orderBy('id')->limit($limit)->get() as $tiket) {
            try {
                app(TiketServisSyncObserver::class)->enqueueForBackfill($tiket);
                $jumlahServis++;
            } catch (Throwable $e) {
                $jumlahGagal++;
            }
        }

        // Stok absolut + rak: client sering punya jumlah 0 / rak kosong karena
        // snapshot lama diambil sebelum data cloud terisi.
        $jumlahStok = 0;
        $stokLimit = max(0, (int) $this->option('stok-limit'));
        if ($stokLimit > 0) {
            $bootstrap = app(SyncBootstrapService::class);
            $outbox = app(HybridSyncOutboxService::class);
            for ($offset = 0; $offset < $stokLimit; $offset += 500) {
                $events = $bootstrap->export('stok_items', min(500, $stokLimit - $offset), $offset);
                if ($events === []) {
                    break;
                }
                foreach ($events as $event) {
                    $outbox->enqueue(
                        'stok.snapshot',
                        new StokItem,
                        $event['payload'],
                        $event['payload']['cabang_id'] ?? null
                    );
                    $jumlahStok++;
                }
            }
        }

        $this->info("Selesai. order.baru={$jumlahBaru} order.lunas={$jumlahLunas} status={$jumlahStatus} konfigurasi={$jumlahConfig} pelanggan={$jumlahPelanggan} servis={$jumlahServis} stok={$jumlahStok} gagal={$jumlahGagal}.");
        $this->line('Client akan menarik event ini lewat sync:pull (maks 1 menit).');

        return self::SUCCESS;
    }
}
