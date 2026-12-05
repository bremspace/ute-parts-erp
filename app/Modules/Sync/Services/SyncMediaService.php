<?php

namespace App\Modules\Sync\Services;

use App\Modules\Pos\Models\ReturnPenjualanItem;
use App\Modules\Sync\Services\HybridSyncOutboxService;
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
            $items = $this->photoItemsWithIndex($row);

            foreach ($items as $item) {
                $path = $item['path'];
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
                        'index' => $item['index'],
                        'is_primary' => $item['is_primary'],
                        '_meta' => $attributes,
                    ]
                );

                Cache::put($cacheKey, true, now()->addDays(30));
                $queued++;
            }
        }

        return ['scanned' => $scanned, 'queued' => $queued, 'skipped' => $skipped];
    }

    /**
     * Foto bukti retur dipakai halaman detail publik (QR label). File ini tidak
     * masuk alur media produk, jadi dikirim dengan event khusus.
     *
     * @return array{ scanned: int, queued: int, skipped: int }
     */
    public function syncReturPhotos(int $limit = 200): array
    {
        $scanned = 0;
        $queued = 0;
        $skipped = 0;

        $items = ReturnPenjualanItem::query()
            ->whereNotNull('foto_bukti')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get(['id', 'sync_uuid', 'foto_bukti', 'label_token']);

        foreach ($items as $row) {
            foreach ($this->returPhotoPaths($row->foto_bukti) as $path) {
                $scanned++;

                if (! Storage::disk('public')->exists($path)) {
                    $skipped++;

                    continue;
                }

                $cacheKey = self::CACHE_PREFIX.'retur:'.md5($path);
                if (Cache::has($cacheKey)) {
                    $skipped++;

                    continue;
                }

                $bytes = Storage::disk('public')->get($path);
                if ($bytes === '' || strlen($bytes) > 10 * 1024 * 1024) {
                    $skipped++;

                    continue;
                }

                app(HybridSyncOutboxService::class)->enqueue('retur_media.upload', $row, [
                    'path' => $path,
                    'base64' => base64_encode($bytes),
                    'item_sync_uuid' => $row->sync_uuid ?: null,
                    'label_token' => $row->label_token,
                ]);

                Cache::put($cacheKey, true, now()->addDays(30));
                $queued++;
            }
        }

        return ['scanned' => $scanned, 'queued' => $queued, 'skipped' => $skipped];
    }

    /** @return list<string> */
    private function returPhotoPaths(mixed $foto): array
    {
        $paths = [];
        foreach ((array) $foto as $entry) {
            if (is_array($entry)) {
                $entry = $entry['path'] ?? $entry['url'] ?? $entry['thumb'] ?? '';
            }
            $path = trim((string) $entry);
            if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                continue;
            }
            $path = ltrim(str_replace('\\', '/', $path), '/');
            if (str_starts_with($path, 'storage/')) {
                $path = substr($path, 8);
            }
            $paths[] = $path;
        }

        return array_values(array_unique($paths));
    }

    /**
     * @return array<int, array{index: int, path: string, is_primary: bool}>
     */
    private function photoItemsWithIndex(Produk $produk): array
    {
        $items = [];
        $index = 1;

        $foto = $produk->foto;
        if (is_string($foto)) {
            $decoded = json_decode($foto, true);
            $foto = is_array($decoded) ? $decoded : [$foto];
        }

        if (is_array($foto)) {
            foreach (array_values($foto) as $i => $item) {
                $position = $i + 1;
                if (is_array($item)) {
                    foreach (['path', 'thumb_path', 'url', 'thumb'] as $key) {
                        $path = $this->toStoragePath($item[$key] ?? null);
                        if ($path !== null) {
                            $items[] = [
                                'index' => $position,
                                'path' => $path,
                                'is_primary' => (bool) ($item['is_primary'] ?? ($position === 1)),
                            ];
                            break;
                        }
                    }
                } else {
                    $path = $this->toStoragePath($item);
                    if ($path !== null) {
                        $items[] = [
                            'index' => $position,
                            'path' => $path,
                            'is_primary' => $position === 1,
                        ];
                    }
                }
                $index++;
            }
        }

        $gambarPath = $this->toStoragePath($produk->gambar);
        if ($gambarPath !== null) {
            $already = false;
            foreach ($items as $item) {
                if ($item['path'] === $gambarPath) {
                    $already = true;
                    break;
                }
            }
            if (! $already) {
                $items[] = [
                    'index' => 1,
                    'path' => $gambarPath,
                    'is_primary' => true,
                ];
            }
        }

        // Unique paths, keep first index.
        $unique = [];
        foreach ($items as $item) {
            if (! isset($unique[$item['path']])) {
                $unique[$item['path']] = $item;
            }
        }

        return array_values($unique);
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
