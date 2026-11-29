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
            return;
        }

        $this->enqueueOrderPaid($transaksi);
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

        // Hanya kirim event sekali saat transisi unpaid -> paid/lunas/selesai
        // agar lunas -> selesai saat pengiriman tidak mengirim order.online_paid ganda.
        if (in_array($oldStatus, self::PAID_STATUSES, true)) {
            return;
        }

        if (! in_array($newStatus, self::PAID_STATUSES, true)) {
            return;
        }

        $this->enqueueOrderPaid($transaksi);
    }

    private function isOnlineSource(Transaksi $transaksi): bool
    {
        $sumber = strtolower((string) ($transaksi->sumber ?? ''));

        return $sumber === 'marketplace' || str_starts_with($sumber, 'channel:');
    }

    /** Kirim order baru (belum lunas) ke client agar tampil di Pesanan Online kasir. */
    public function enqueueOrderNew(Transaksi $transaksi): void
    {
        $sudahAda = HybridSyncOutbox::query()
            ->where('event_type', 'order.online_new')
            ->where('entity_type', Transaksi::class)
            ->where('entity_id', $transaksi->id)
            ->exists();
        if ($sudahAda) {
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
    public function enqueueOrderPaid(Transaksi $transaksi): void
    {
        // Idempoten: satu transaksi hanya boleh punya satu event order.online_paid.
        $sudahAda = HybridSyncOutbox::query()
            ->where('event_type', 'order.online_paid')
            ->where('entity_type', Transaksi::class)
            ->where('entity_id', $transaksi->id)
            ->exists();
        if ($sudahAda) {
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
}
