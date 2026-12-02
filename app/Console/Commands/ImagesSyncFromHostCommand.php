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
                    'is_primary' => false,
                ])
                ->filter(fn ($i) => $i['url'] !== '')
                ->all();

            if ($urls === []) {
                $skipped += $group->count();

                continue;
            }

            $foto = $this->gabungkanFoto($produk->foto, $urls);
            if ($foto === (is_array($produk->foto) ? array_values($produk->foto) : null)) {
                $skipped += $group->count();

                continue;
            }

            $utama = collect($foto)->first(fn ($f) => ! empty($f['is_primary'])) ?? $foto[0];

            $produk->update([
                'gambar' => $utama['url'],
                'foto' => $foto,
            ]);
            $updated++;
        }

        Cache::put('images:sync-from-host:last', now(), now()->addDays(1));

        $this->info("Selesai: {$updated} produk diperbarui, {$skipped} file dilewati, {$missing} missing.");

        return Command::SUCCESS;
    }

    /**
     * Gabungkan daftar file host dengan foto yang sudah tersimpan.
     *
     * Urutan dan foto utama pilihan user dipertahankan. Scanner hanya
     * menambah file baru di host dan membuang file yang sudah tidak ada —
     * sehingga edit manual tidak akan ditimpa tiap 20 menit.
     *
     * @param  array<int, array<string, mixed>>  $dariHost
     * @return array<int, array<string, mixed>>
     */
    private function gabungkanFoto(mixed $tersimpan, array $dariHost): array
    {
        $lama = is_array($tersimpan)
            ? $tersimpan
            : (json_decode((string) $tersimpan, true) ?: []);
        $lama = array_values(array_filter($lama, 'is_array'));

        $utamaLama = '';
        foreach ($lama as $f) {
            if (! empty($f['is_primary']) && ! empty($f['url'])) {
                $utamaLama = (string) $f['url'];
                break;
            }
        }

        // URL hasil upload bisa membawa ?v= cache-buster — samakan hanya path-nya.
        $kunci = fn ($url) => parse_url((string) $url, PHP_URL_PATH) ?: (string) $url;

        $urlHost = collect($dariHost)->keyBy(fn ($f) => $kunci($f['url']));
        $foto = [];
        foreach ($lama as $f) {
            $k = $kunci($f['url'] ?? '');
            if ($k === '' || ! isset($urlHost[$k])) {
                continue;
            }
            $f['is_primary'] = false;
            $foto[] = $f;
        }

        $terpakai = array_map(fn ($url) => $kunci($url), array_column($foto, 'url'));
        foreach ($dariHost as $f) {
            if (in_array($kunci($f['url']), $terpakai, true)) {
                continue;
            }
            $foto[] = $f;
        }

        if ($foto === []) {
            return [];
        }

        $utama = $utamaLama !== '' && collect($foto)->contains(fn ($f) => $kunci($f['url']) === $kunci($utamaLama))
            ? $utamaLama
            : $foto[0]['url'];
        foreach ($foto as &$f) {
            $f['is_primary'] = $kunci($f['url']) === $kunci($utama);
        }
        unset($f);

        return $foto;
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
