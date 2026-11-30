<?php

namespace App\Console\Commands;

use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Services\ProductImageHostService;
use App\Modules\Wms\Services\ProductImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImagesBackfillToHostCommand extends Command
{
    protected $signature = 'images:backfill-to-host {--limit=0 : 0 = semua}';

    protected $description = 'Upload foto lama dari storage lokal ke host gambar dengan nama SKU';

    public function handle(ProductImageHostService $host): int
    {
        if (! $host->enabled()) {
            $this->warn('Host gambar belum aktif.');

            return Command::SUCCESS;
        }

        $query = Produk::query()
            ->where(function ($q) {
                $q->whereNotNull('gambar')->where('gambar', '!=', '')
                    ->orWhereNotNull('foto')->where('foto', '!=', '');
            })
            ->orderBy('id');

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $query->limit($limit);
        }

        $ok = 0;
        $skip = 0;
        $fail = 0;

        foreach ($query->get(['id', 'gambar', 'foto']) as $produk) {
            $sku = ProductImageService::sanitizeSku(
                (string) (SkuVariant::where('produk_id', $produk->id)->value('sku') ?: 'produk-'.$produk->id)
            );

            $paths = [];
            $primaryPath = $this->toPath($produk->gambar);
            if ($primaryPath) {
                $paths[1] = $primaryPath;
            }

            $foto = $produk->foto;
            if (! is_array($foto)) {
                $raw = $produk->getRawOriginal('foto');
                $foto = is_string($raw) ? json_decode($raw, true) : [];
            }
            $foto = is_array($foto) ? $foto : [];
            $index = $primaryPath ? 2 : 1;
            foreach ($foto as $item) {
                $raw = is_array($item) ? ($item['url'] ?? $item['path'] ?? null) : $item;
                $path = $this->toPath($raw);
                if ($path && ! in_array($path, $paths, true)) {
                    $paths[$index++] = $path;
                }
            }

            if ($paths === []) {
                $skip++;

                continue;
            }

            $urls = [];
            foreach ($paths as $idx => $path) {
                $bytes = Storage::disk('public')->get($path);
                if ($bytes === '' || strlen($bytes) < 16) {
                    $skip++;

                    continue;
                }
                try {
                    $uploaded = $host->upload($sku, $idx, $bytes, 'image/webp');
                    $thumbPath = preg_replace('/\.webp$/', '_thumb.webp', $path);
                    if ($thumbPath && Storage::disk('public')->exists($thumbPath)) {
                        $host->upload($sku, $idx, Storage::disk('public')->get($thumbPath), 'image/webp', true);
                    }
                    $urls[] = [
                        'url' => $uploaded['url'],
                        'thumb' => $uploaded['thumb'],
                        'path' => null,
                        'thumb_path' => null,
                        'is_primary' => $idx === 1,
                    ];
                    $ok++;
                } catch (\Throwable $e) {
                    $fail++;
                    $this->warn("Gagal {$sku}-{$idx}: ".$e->getMessage());
                }
            }

            if ($urls !== []) {
                $produk->update([
                    'gambar' => $urls[0]['url'],
                    'foto' => $urls,
                ]);
            }
        }

        $this->info("Selesai: {$ok} file diupload, {$skip} dilewati, {$fail} gagal.");

        return Command::SUCCESS;
    }

    private function toPath(mixed $value): ?string
    {
        if (! is_string($value) || ! str_starts_with($value, '/storage/')) {
            return null;
        }
        $path = substr($value, strlen('/storage/'));
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        return Storage::disk('public')->exists($path) ? $path : null;
    }
}
