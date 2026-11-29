<?php

namespace App\Modules\Sync\Observers;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Observers\Concerns\SyncsModelEvents;

class OrderOnlinePaidSyncObserver
{
    use SyncsModelEvents;

    private const PAID_STATUSES = ['paid', 'lunas', 'selesai'];

    public function created(Transaksi $transaksi): void
    {
        if (config('sync.node_role') !== 'cloud_storefront') {
            return;
        }

        if (! $this->isOnlineSource($transaksi)) {
            return;
        }

        $status = strtolower((string) $transaksi->status);

        // Order baru yang belum lunas tetap dikirim supaya kasir di client
        // melihat & menyiapkannya lewat halaman Pesanan Online.
        if ($status === 'menunggu_pembayaran') {
            $this->enqueueOrderNew($transaksi);

            return;
        }

        if (! in_array($status, self::PAID_STATUSES, true)) {
            $this->enqueueOrderStatus($transaksi, force: true);

            return;
        }

        $this->enqueueOrderPaid($transaksi);
        $this->enqueueOrderStatus($transaksi, force: true);
    }

    public function updated(Transaksi $transaksi): void
    {
        if (config('sync.node_role') !== 'cloud_storefront') {
            return;
        }

        if (! $this->isOnlineSource($transaksi)) {
            return;
        }

        if (! $transaksi->wasChanged('status')) {
            return;
        }

        $oldStatus = strtolower((string) $transaksi->getOriginal('status'));
        $newStatus = strtolower((string) $transaksi->status);

        // Status ringan dikirim untuk SEMUA transisi (termasuk kadaluarsa/batal,
        // lunas → selesai, dan diproses/dikirim) agar node lawan tidak mandek.
        $this->enqueueOrderStatus($transaksi, force: true);

        // order.online_paid hanya sekali saat unpaid -> paid, karena event itu
        // memotong stok & membuat jurnal di client.
        if (in_array($oldStatus, self::PAID_STATUSES, true)) {
            return;
        }

        if (! in_array($newStatus, self::PAID_STATUSES, true)) {
            return;
        }

        $this->enqueueOrderPaid($transaksi);
    }

    private function sudahPunyaEvent(string $eventType, Transaksi $transaksi): bool
    {
        return HybridSyncOutbox::query()
            ->where('event_type', $eventType)
            ->where('entity_type', Transaksi::class)
            ->where('entity_id', $transaksi->id)
            ->exists();
    }

    private function isOnlineSource(Transaksi $transaksi): bool
    {
        $sumber = strtolower((string) ($transaksi->sumber ?? ''));

        return $sumber === 'marketplace' || str_starts_with($sumber, 'channel:');
    }

    /** Kirim order baru (belum lunas) ke client agar tampil di Pesanan Online kasir. */
    public function enqueueOrderNew(Transaksi $transaksi, bool $force = false): void
    {
        if (! $force && $this->sudahPunyaEvent('order.online_new', $transaksi)) {
            return;
        }

        $this->enqueueModelEvent(
            $transaksi,
            'order.online_new',
            fn (Transaksi $model): array => $this->buildTransaksiPosPayload($model, poinHandledAtSource: true),
            cabangId: $transaksi->cabang_id,
            logLabel: 'OrderOnlineNewSyncObserver'
        );
    }

    /**
     * Dipanggil observer saat status berubah, atau eksplisit oleh payment webhook /
     * omnichannel service agar event tidak bergantung pada observer saja.
     */
    public function enqueueOrderPaid(Transaksi $transaksi, bool $force = false): void
    {
        if (! $force && $this->sudahPunyaEvent('order.online_paid', $transaksi)) {
            return;
        }

        $this->enqueueModelEvent(
            $transaksi,
            'order.online_paid',
            fn (Transaksi $model): array => $this->buildTransaksiPosPayload($model, poinHandledAtSource: true),
            cabangId: $transaksi->cabang_id,
            logLabel: 'OrderOnlinePaidSyncObserver'
        );
    }

    /**
     * Status ringan untuk semua tahapan. Tidak menyentuh stok/jurnal, jadi aman
     * dikirim berulang pada setiap perubahan status.
     */
    public function enqueueOrderStatus(Transaksi $transaksi, bool $force = false): void
    {
        if (! $force && $this->sudahPunyaEvent('order.online_status', $transaksi)) {
            return;
        }

        $this->enqueueModelEvent(
            $transaksi,
            'order.online_status',
            fn (Transaksi $model): array => [
                'no_transaksi' => (string) $model->no_transaksi,
                'status' => (string) $model->status,
                'catatan' => $model->catatan,
                'paid_at' => $model->paid_at?->toIso8601String(),
                'metode_bayar' => (string) ($model->metode_bayar ?? ''),
                'cabang_id' => $model->cabang_id,
            ],
            cabangId: $transaksi->cabang_id,
            logLabel: 'OrderOnlineStatusSyncObserver'
        );
    }
}
