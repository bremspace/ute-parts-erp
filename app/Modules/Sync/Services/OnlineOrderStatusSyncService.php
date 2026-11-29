<?php

namespace App\Modules\Sync\Services;

use App\Modules\Pos\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Kirim status order online antar node (lokal ↔ cloud).
 *
 * Sengaja ringan: hanya status/catatan/waktu bayar/metode bayar, tanpa stok &
 * jurnal (keduanya sudah dibuat di node yang memproses transaksi).
 */
class OnlineOrderStatusSyncService
{
    /**
     * Prioritas status. Dipakai supaya status negatif (kadaluarsa/batal) dari
     * cloud tidak menimpa status pemenuhan yang sudah lebih lanjut di lokal,
     * dan sebaliknya status sukses lokal selalu menang atas kadaluarsa cloud.
     */
    private const RANK = [
        'menunggu_pembayaran' => 1,
        'menunggu' => 1,
        'kadaluarsa' => 2,
        'batal' => 2,
        'dibatalkan' => 2,
        'gagal' => 2,
        'void' => 2,
        'lunas' => 3,
        'paid' => 3,
        'diproses' => 4,
        'dikirim' => 5,
        'siap_diambil' => 5,
        'selesai' => 6,
    ];

    public static function statusRank(string $status): int
    {
        return self::RANK[strtolower(trim($status))] ?? 0;
    }

    /** Status masuk boleh menimpa status saat ini? */
    public static function bolehTimpa(string $statusSaatIni, string $statusMasuk): bool
    {
        if (strtolower(trim($statusSaatIni)) === strtolower(trim($statusMasuk))) {
            return false;
        }

        return self::statusRank($statusMasuk) >= self::statusRank($statusSaatIni);
    }

    public function kirim(Transaksi $transaksi): void
    {
        if (! config('sync.enabled')) {
            return;
        }

        $role = (string) config('sync.node_role');
        if (! in_array($role, ['primary_store', 'cloud_storefront'], true)) {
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
                        'metode_bayar' => (string) ($fresh->metode_bayar ?? ''),
                        'updated_at' => $fresh->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    ],
                    $fresh->cabang_id
                );
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim status order online: '.$e->getMessage());
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($emit);
        } else {
            $emit();
        }
    }
}
