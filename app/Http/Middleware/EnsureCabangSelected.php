<?php

namespace App\Http\Middleware;

use App\Modules\Rbac\Models\Cabang;
use App\Modules\Sync\Services\SyncExecutionGuard;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Rak;
use App\Services\BranchContextManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class EnsureCabangSelected
{
    /**
     * Memastikan request terotentikasi memiliki context cabang_id dan cabang_nama yang sah di session.
     * Bila belum di-set atau cabang sebelumnya tidak valid lagi untuk user, otomatis inisialisasi ke cabang default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Endpoint otentikasi/preferensi non-operasional dikecualikan dari pemblokiran cabang
        if ($request->is('api/select-branch') || $request->is('api/user/theme') || $request->is('api/logout') || $request->is('logout')) {
            return $next($request);
        }

        $cabangId = session('cabang_id');

        // Validasi: cabang_id harus ada dan user harus berhak mengakses cabang tersebut
        if (! $cabangId || ! $user->bisaAksesCabang((int) $cabangId)) {
            $defaultCabang = $user->cabangDefault();

            // Client sync: cabang berasal dari cloud. Jangan pernah membuat
            // CBG-01 lokal karena akan ter-push balik ke cloud.
            $clientSynced = config('sync.node_role') === 'primary_store'
                && (bool) config('sync.client_mode')
                && File::exists(storage_path('.synced_from_cloud'));

            if ($clientSynced && ! $defaultCabang) {
                $defaultCabang = $user->cabangs()->first() ?? Cabang::where('is_active', true)->first();
            }

            // Self-Healing Anti-Lockout: Jika belum ada cabang di sistem sama sekali (misal pasca reset)
            if (! $defaultCabang && ! $clientSynced) {
                try {
                    $defaultCabang = Cabang::firstOrCreate(
                        ['kode' => 'CBG-01'],
                        ['nama' => 'Cabang Pusat', 'is_active' => true]
                    );

                    if (! $user->cabangs()->where('cabang_id', $defaultCabang->id)->exists()) {
                        $user->cabangs()->attach($defaultCabang->id, ['is_default' => true]);
                    }
                } catch (\Throwable) {
                    $defaultCabang = null;
                }
            }

            if ($defaultCabang) {
                session([
                    'cabang_id' => $defaultCabang->id,
                    'cabang_nama' => $defaultCabang->nama,
                ]);
            } else {
                // User tidak memiliki akses cabang aktif manapun
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda belum memiliki penugasan cabang. Hubungi administrator.',
                    ], 403);
                }

                abort(403, 'Akun Anda belum memiliki penugasan cabang. Hubungi administrator.');
            }
        }

        // Sinkronisasi ke BranchContextManager singleton untuk runtime lifecycle
        if (session()->has('cabang_id')) {
            $activeCabangId = (int) session('cabang_id');
            app(BranchContextManager::class)->setActiveCabangId($activeCabangId);
            $this->ensureDefaultWarehouseAndShelf($activeCabangId);
        }

        return $next($request);
    }

    /**
     * Pastikan cabang aktif memiliki gudang utama & rak default (Anti-Wipe Self-Healing).
     */
    protected function ensureDefaultWarehouseAndShelf(int $cabangId): void
    {
        $cacheKey = "cabang-wh-shelf-ok:{$cabangId}";
        if (Cache::has($cacheKey)) {
            return;
        }

        try {
            SyncExecutionGuard::runWithoutSync(function () use ($cabangId): void {
                $gudang = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->first();
                if (! $gudang) {
                    $baseKode = $cabangId > 1 ? "GDG-C{$cabangId}-01" : 'GDG-01';
                    $gudang = Gudang::firstOrCreate(
                        ['kode' => $baseKode],
                        ['cabang_id' => $cabangId, 'nama' => 'Gudang Utama', 'is_active' => true]
                    );
                }

                if ($gudang && ! Rak::where('gudang_id', $gudang->id)->where('is_active', true)->exists()) {
                    $baseRak = "RAK-DEF-G{$gudang->id}";
                    Rak::firstOrCreate(
                        ['kode' => $baseRak],
                        ['gudang_id' => $gudang->id, 'nama' => 'Rak Utama', 'is_active' => true]
                    );
                }
            });

            Cache::put($cacheKey, true, 300);
        } catch (\Throwable) {
        }
    }
}
