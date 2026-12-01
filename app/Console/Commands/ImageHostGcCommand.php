<?php

namespace App\Console\Commands;

use App\Modules\Wms\Services\ProductImageHostService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImageHostGcCommand extends Command
{
    protected $signature = 'image-host:gc
        {--days=7 : Minimum age in days before an unreferenced file is deleted}
        {--dry-run : List orphan files without deleting them (default)}';

    protected $description = 'Hapus file orphan di host gambar (img.uteparts.id) yang tidak lagi direferensikan produk';

    public function handle(ProductImageHostService $host): int
    {
        if (! $host->enabled() || $host->baseUrl() === '') {
            $this->warn('Host gambar tidak aktif. GC dilewati.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days)->getTimestamp();

        $referenced = $this->referencedFileNames();
        $files = $host->files();

        $orphans = [];
        foreach ($files as $file) {
            $name = (string) ($file['name'] ?? '');
            if ($name === '' || isset($referenced[$name])) {
                continue;
            }

            $mtime = strtotime((string) ($file['mtime'] ?? ''));
            if ($mtime === false || $mtime > $cutoff) {
                continue;
            }

            $orphans[] = $name;
        }

        $this->info('Dipindai: '.count($files).' file, direferensikan: '.count($referenced).', orphan kandidat: '.count($orphans));

        if ($dryRun) {
            foreach ($orphans as $name) {
                $this->line('  [dry-run] '.$name);
            }
            $this->info('Dry-run: tidak ada file yang dihapus. Jalankan tanpa --dry-run untuk menghapus.');

            return self::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;
        foreach ($orphans as $name) {
            if ($host->delete($name)) {
                $deleted++;
            } else {
                $failed++;
                $this->warn('Gagal hapus: '.$name);
            }
        }

        $this->info("Selesai. dihapus={$deleted} gagal={$failed}");

        return self::SUCCESS;
    }

    /** @return array<string, true> */
    private function referencedFileNames(): array
    {
        $names = [];

        foreach (DB::table('produk')->get(['gambar', 'foto']) as $row) {
            $this->collectReferencedNames($names, $row->gambar);
            $this->collectReferencedNames($names, $row->foto);
        }

        return $names;
    }

    private function collectReferencedNames(array &$names, mixed $value): void
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                $name = basename(parse_url($value, PHP_URL_PATH) ?: $value);
                if ($name !== '' && $name !== '.') {
                    $names[$name] = true;
                }

                return;
            }
        }

        if (! is_array($value)) {
            return;
        }

        foreach ($value as $item) {
            if (is_array($item)) {
                foreach (['url', 'thumb', 'path', 'thumb_path'] as $key) {
                    $name = $this->nameFromValue($item[$key] ?? null);
                    if ($name !== null) {
                        $names[$name] = true;
                    }
                }
            } else {
                $name = $this->nameFromValue($item);
                if ($name !== null) {
                    $names[$name] = true;
                }
            }
        }
    }

    private function nameFromValue(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $path = parse_url($value, PHP_URL_PATH);
        $name = basename($path ?: $value);

        return $name !== '' && $name !== '.' ? $name : null;
    }
}
