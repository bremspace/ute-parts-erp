<?php

namespace App\Modules\Marketplace\Jobs;

use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Marketplace\Services\BiteshipService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Buat order kurir Biteship setelah pembayaran lunas. Idempoten per tracking_id. */
class BiteshipOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $pengirimanId) {}

    public function handle(BiteshipService $biteship): void
    {
        $pengiriman = Pengiriman::with('transaksi.items.produk')->find($this->pengirimanId);

        if (! $pengiriman || ! $pengiriman->transaksi
            || $pengiriman->transaksi->status !== 'lunas'
            || $pengiriman->tracking_id) {
            return;
        }

        if (! $biteship->isConfigured() || empty($pengiriman->kurir)
            || empty($pengiriman->layanan) || empty($pengiriman->kode_pos_tujuan)) {
            return;
        }

        $items = $pengiriman->transaksi->items->map(fn ($i) => [
            'produk_id' => $i->produk_id,
            'jumlah' => (int) $i->jumlah,
        ])->values()->all();

        $origins = $biteship->resolveOrigins($items);
        $origin = $origins[0] ?? null;
        if (! $origin) {
            Log::warning('[Biteship] Tidak ada origin dengan stok/koordinat untuk pengiriman #'.$pengiriman->id);

            return;
        }

        $biteshipItems = $pengiriman->transaksi->items->map(fn ($i) => [
            'name' => $i->produk?->nama ?? 'Item',
            'description' => $i->produk?->kategori ?? 'Sparepart',
            'value' => (int) round($i->produk?->harga_jual_retail ?? 0),
            'length' => 15, 'width' => 10, 'height' => 3,
            'weight' => 200,
            'quantity' => (int) $i->jumlah,
        ])->values()->all();

        try {
            $order = $biteship->createOrder([
                'order_id' => $pengiriman->transaksi->no_transaksi,
                'origin_coordinates' => [$origin],
                'destination' => [
                    'contact_name' => $pengiriman->nama_penerima,
                    'contact_phone' => $pengiriman->telepon_tujuan,
                    'address' => $pengiriman->alamat_tujuan,
                    'postal_code' => $pengiriman->kode_pos_tujuan,
                ],
                'courier_company' => $pengiriman->kurir,
                'courier_type' => $pengiriman->layanan,
                'items' => $biteshipItems,
            ], $pengiriman);

            $pengiriman->update([
                'tracking_id' => $order['tracking_id'],
                'status' => 'dikirim',
            ]);
        } catch (Throwable $e) {
            Log::warning('[Biteship] Gagal membuat order untuk pengiriman #'.$pengiriman->id.': '.$e->getMessage());

            throw $e; // retry oleh queue
        }
    }
}
