<?php

namespace App\Modules\Sync\Services;

use App\Models\User;
use App\Modules\Akunting\Models\KasMutasiLaci;
use App\Modules\Akunting\Models\KasSesi;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Support\Facades\DB;

/**
 * Emitter eksplisit untuk data kas laci.
 *
 * KasSesiState menulis dengan query builder (sengaja, agar operasi kasir
 * tetap cepat & tidak terikat observer Eloquent). Karena itu event sync
 * tidak terbit otomatis. Service ini menjembataninya setelah transaksi
 * kas berhasil di-commit.
 */
class KasSyncService
{
    public function enqueueSesi(int $sesiId): void
    {
        if (! config('sync.enabled')) {
            return;
        }

        $row = DB::table('kas_sesi')->where('id', $sesiId)->first();
        if (! $row) {
            return;
        }

        $payload = (array) $row;
        $payload['_refs'] = $this->refs((int) $row->cabang_id, $row->user_id ? (int) $row->user_id : null);

        app(HybridSyncOutboxService::class)->enqueue(
            'kas_sesi.upsert',
            KasSesi::find($sesiId) ?: new KasSesi,
            $payload,
            (int) $row->cabang_id
        );
    }

    public function enqueueMutasi(int $mutasiId): void
    {
        if (! config('sync.enabled')) {
            return;
        }

        $row = DB::table('kas_mutasi_laci')->where('id', $mutasiId)->first();
        if (! $row) {
            return;
        }

        $sesi = DB::table('kas_sesi')->where('id', $row->kas_sesi_id)->first();
        $payload = (array) $row;
        $payload['_refs'] = [
            'cabang_id' => $row->cabang_id ? $this->cabangRef((int) $row->cabang_id) : null,
            'kas_sesi_id' => $sesi ? [
                'id' => (int) $sesi->id,
                'cabang_id' => (int) $sesi->cabang_id,
                'dibuka_at' => (string) $sesi->dibuka_at,
            ] : ['id' => (int) $row->kas_sesi_id],
            'user_id' => $row->user_id ? $this->userRef((int) $row->user_id) : null,
        ];
        $payload['_refs'] = array_filter($payload['_refs']);

        app(HybridSyncOutboxService::class)->enqueue(
            'kas_mutasi_laci.upsert',
            KasMutasiLaci::find($mutasiId) ?: new KasMutasiLaci,
            $payload,
            $row->cabang_id ? (int) $row->cabang_id : null
        );
    }

    private function refs(int $cabangId, ?int $userId): array
    {
        $refs = [
            'cabang_id' => $this->cabangRef($cabangId),
        ];
        if ($userId) {
            $refs['user_id'] = $this->userRef($userId);
        }

        return array_filter($refs);
    }

    private function cabangRef(int $cabangId): array
    {
        $cabang = Cabang::query()->withoutGlobalScopes()->whereKey($cabangId)->first();

        return [
            'id' => $cabangId,
            'kode' => $cabang?->kode,
        ];
    }

    private function userRef(int $userId): array
    {
        $user = User::query()->whereKey($userId)->first();

        return [
            'id' => $userId,
            'email' => $user?->email,
        ];
    }
}
