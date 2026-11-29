<?php

namespace App\Modules\Sync\Services;

use App\Modules\Pos\Models\Transaksi;
use Illuminate\Support\Facades\DB;

/**
 * Kirim balik status order online yang diproses kasir lokal ke cloud.
 * Sengaja ringan: hanya status/catatan/waktu bayar, tanpa stok & jurnal
 * (keduanya sudah dibuat di lokal saat transaksi diproses).
 */
class OnlineOrderStatusSyncService
{
    public function kirim(Transaksi $transaksi): void
    {
        if (! config('sync.enabled') || config('sync.node_role') !== 'primary_store') {
            return;
        }

        $emit = function () use ($transaksi): void {
            try {
                $fresh = Transaksi::find($transaksi->id);
                if (! $fresh) {
                    return;
                }

                app(HybridSyncOutboxService::class)->enqueue(
                    'order.online_status',
                    $fresh,
                    [
                        'no_transaksi' => (string) $fresh->no_transaksi,
                        'status' => (string) $fresh->status,
                        'catatan' => $fresh->catatan,
                        'paid_at' => $fresh->paid_at?->toIso8601String(),
                        'updated_at' => $fresh->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    ],
                    $fresh->cabang_id
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal mengirim status order online: '.$e->getMessage());
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($emit);
        } else {
            $emit();
        }
    }
}
