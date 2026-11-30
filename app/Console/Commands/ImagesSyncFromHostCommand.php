<?php

namespace App\Console\Commands;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Services\ProductImageHostService;
use App\Modules\Wms\Services\ProductImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ImagesSyncFromHostCommand extends Command
{
    protected $signature = 'images:sync-from-host
        {--force : Abaikan jeda interval dan jalankan sekarang}';

    protected $description = 'Sinkronkan daftar file gambar dari img.uteparts.id ke data produk cloud';

    public function handle(ProductImageHostService $host, KonfigurasiService $config): int
    {
        if (! $host->enabled()) {
            $this->warn('Host gambar belum dikonfigurasi. Skip.');

            return Command::SUCCESS;
        }

        $interval = max(1, (int) ($config->get('image_scan_interval_minutes', 20) ?: 20));
        if (! $this->option('force')) {
            $last = Cache::get('images:sync-from-host:last');
            if ($last && now()->diffInMinutes($last) < $interval) {
                return Command::SUCCESS;
            }
        }

        try {
            $files = collect($host->files());
        } catch (\Throwable $e) {
            $this->error('Gagal membaca host gambar: '.$e->getMessage());

            return Command::FAILURE;
        }

        $updated = 0;
        $skipped = 0;
        $missing = 0;

        foreach ($files->groupBy(fn ($f) => $this->skuFromFile((string) ($f['name'] ?? ''))) as $sku => $group) {
            if ($sku === '' || $sku === 'produk') {
                $skipped += $group->count();

                continue;
            }

            $variant = SkuVariant::where('sku', $sku)->first();
            $produk = $variant?->produk;
            if (! $produk) {
                $skipped += $group->count();

                continue;
            }

            $urls = $group
                ->filter(fn ($f) => ! str_contains((string) ($f['name'] ?? ''), '-thumb.'))
                ->sortBy(fn ($f) => $this->indexFromFile((string) ($f['name'] ?? '')))
                ->values()
                ->map(fn ($f) => [
                    'url' => (string) ($f['url'] ?? ''),
                    'thumb' => (string) ($f['thumb'] ?? ($f['url'] ?? '')),
                    'path' => null,
                    'thumb_path' => null,
                    'is_primary' => $this->indexFromFile((string) ($f['name'] ?? '')) === 1,
                ])
                ->filter(fn ($i) => $i['url'] !== '')
                ->all();

            if ($urls === []) {
                $skipped += $group->count();

                continue;
            }

            $produk->update([
                'gambar' => $urls[0]['url'],
                'foto' => $urls,
            ]);
            $updated++;
        }

        Cache::put('images:sync-from-host:last', now(), now()->addDays(1));

        $this->info("Selesai: {$updated} produk diperbarui, {$skipped} file dilewati, {$missing} missing.");

        return Command::SUCCESS;
    }

    private function skuFromFile(string $name): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = preg_replace('/[_\-\s]\d+$/', '', $base) ?? $base;
        $base = preg_replace('/-thumb$/', '', $base) ?? $base;

        return ProductImageService::sanitizeSku($base);
    }

    private function indexFromFile(string $name): int
    {
        $base = pathinfo($name, PATHINFO_FILENAME);

        return preg_match('/[_\-\s](\d+)$/', $base, $m) ? max(1, (int) $m[1]) : 1;
    }
}
