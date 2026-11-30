<?php

namespace App\Modules\Sync\Services;

use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Services\ProductImageHostService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Kirim file media yang benar-benar ada di node lokal ke cloud.
 *
 * Foto master cloud tidak perlu dikirim (file tidak ada di lokal — client
 * langsung memakai URL cloud). Yang dikirim hanya foto hasil upload lokal.
 */
class SyncMediaService
{
    private const CACHE_PREFIX = 'sync:media:uploaded:';

    /** @return array{ scanned: int, queued: int, skipped: int } */
    public function syncProdukPhotos(int $limit = 200): array
    {
        // Saat host gambar eksternal aktif, file tidak lagi dikirim lewat
        // media.upload. Client memakai URL absolut dari DB cloud.
        if (app(ProductImageHostService::class)->enabled()) {
            return ['scanned' => 0, 'queued' => 0, 'skipped' => 0];
        }

        $scanned = 0;
        $queued = 0;
        $skipped = 0;

        // Hanya produk yang benar-benar punya file lokal yang perlu dikirim.
        // Urutkan dari ID terbesar: upload baru selalu masuk halaman pertama.
        $produk = Produk::query()
            ->where(function ($q) {
                $q->where('gambar', 'like', '/storage/%')
                    ->orWhere('foto', 'like', '%/storage/%');
            })
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get(['id', 'sync_uuid', 'foto', 'gambar']);

        foreach ($produk as $row) {
            $scanned++;
            $paths = $this->pathsFromProduk($row);

            foreach (array_unique($paths) as $path) {
                if (! Storage::disk('public')->exists($path)) {
                    continue;
                }

                $cacheKey = self::CACHE_PREFIX.md5($path);
                if (Cache::has($cacheKey)) {
                    $skipped++;

                    continue;
                }

                $bytes = Storage::disk('public')->get($path);
                if ($bytes === '' || strlen($bytes) > 3 * 1024 * 1024) {
                    $skipped++;

                    continue;
                }

                $attributes = [];
                if ($row->foto) {
                    $attributes['foto'] = $row->foto;
                }
                if ($row->gambar) {
                    $attributes['gambar'] = $row->gambar;
                }

                app(HybridSyncOutboxService::class)->enqueue(
                    'media.upload',
                    $row,
                    [
                        'path' => $path,
                        'base64' => base64_encode($bytes),
                        'produk_id' => (int) $row->id,
                        'produk_sync_uuid' => $row->getAttribute('sync_uuid') ?: null,
                        '_meta' => $attributes,
                    ]
                );

                Cache::put($cacheKey, true, now()->addDays(30));
                $queued++;
            }
        }

        return ['scanned' => $scanned, 'queued' => $queued, 'skipped' => $skipped];
    }

    /** @return array<int, string> */
    private function pathsFromProduk(Produk $produk): array
    {
        $paths = [];
        $foto = $produk->foto;
        if (is_string($foto)) {
            $decoded = json_decode($foto, true);
            $foto = is_array($decoded) ? $decoded : [$foto];
        }

        if (is_array($foto)) {
            foreach ($foto as $item) {
                if (is_array($item)) {
                    foreach (['path', 'thumb_path', 'url', 'thumb'] as $key) {
                        $path = $this->toStoragePath($item[$key] ?? null);
                        if ($path !== null) {
                            $paths[] = $path;
                        }
                    }
                } else {
                    $path = $this->toStoragePath($item);
                    if ($path !== null) {
                        $paths[] = $path;
                    }
                }
            }
        }

        $path = $this->toStoragePath($produk->gambar);
        if ($path !== null) {
            $paths[] = $path;
        }

        return array_values(array_filter($paths));
    }

    private function toStoragePath(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        if (! str_starts_with($value, '/storage/') && ! str_starts_with($value, 'storage/')) {
            return null;
        }

        $path = ltrim(substr($value, strpos($value, 'storage/') + 8), '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        return $path;
    }
}
