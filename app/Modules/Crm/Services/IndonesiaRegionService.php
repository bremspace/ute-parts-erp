<?php

namespace App\Modules\Crm\Services;

use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\SyncExecutionGuard;
use Illuminate\Support\Facades\Cache;

/**
 * Dropdown wilayah Indonesia (provinsi → kabupaten/kota → kecamatan).
 * Dataset lokal agar tetap dipakai saat client offline.
 */
class IndonesiaRegionService
{
    private const CACHE_KEY = 'crm:wilayah-indonesia:v2';

    private const ZIP_CACHE_KEY = 'crm:wilayah-kodepos:v1';

    private const SOURCE_LABEL = 'Open Admin Data (CC-BY-4.0)';

    private const TREE_API = 'https://api.github.com/repos/open-admin-data/indonesia-administrative-divisions/git/trees/main?recursive=1';

    private const RAW_BASE = 'https://raw.githubusercontent.com/open-admin-data/indonesia-administrative-divisions/main/';

    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $path = $this->dataPath('wilayah-indonesia.json');
            if (! is_file($path)) {
                return [];
            }
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        });
    }

    public function provinces(): array
    {
        return $this->options(1, null);
    }

    public function regencies(?string $provinceId): array
    {
        return $this->options(2, $provinceId);
    }

    public function districts(?string $regencyId): array
    {
        return $this->options(3, $regencyId);
    }

    public function name(?string $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }
        foreach ($this->all() as $row) {
            if ((string) $row['id'] === $id) {
                return (string) $row['name'];
            }
        }

        return null;
    }

    public function idByName(?string $name, ?int $level = null): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }
        foreach ($this->all() as $row) {
            if (strcasecmp((string) $row['name'], $name) !== 0) {
                continue;
            }
            if ($level !== null && (int) $row['level'] !== $level) {
                continue;
            }

            return (string) $row['id'];
        }

        return null;
    }

    /** Isi dropdown + kode pos dari kode pos yang diketik. */
    public function byPostalCode(?string $code): ?array
    {
        $code = preg_replace('/\D/', '', (string) $code);
        if ($code === null || $code === '') {
            return null;
        }

        $row = $this->postal()['by_code'][$code] ?? null;
        if ($row === null) {
            return null;
        }

        return [
            'provinsi_id' => $row['p'] ?? null,
            'kota_id' => $row['r'] ?? null,
            'kecamatan_id' => $row['d'] ?? null,
            'kode_pos' => $code,
            'kelurahan' => $row['v'] ?? null,
        ];
    }

    public function postalForDistrict(?string $districtId): ?string
    {
        if ($districtId === null || $districtId === '') {
            return null;
        }

        return $this->postal()['by_district'][$districtId] ?? null;
    }

    /** Kecamatan terdekat dari titik koordinat (dataset lokal, tanpa API eksternal). */
    public function nearest(float $lat, float $lon): ?array
    {
        $best = null;
        $bestDistance = INF;
        foreach ($this->all() as $row) {
            if ((int) $row['level'] !== 3 || ! isset($row['lat'], $row['lon'])) {
                continue;
            }
            $distance = $this->distance($lat, $lon, (float) $row['lat'], (float) $row['lon']);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $row;
            }
        }
        if ($best === null) {
            return null;
        }

        $districtId = (string) $best['id'];
        $regencyId = (string) ($best['parent'] ?? '');
        $zip = $this->postalForDistrict($districtId);
        $village = $zip ? $this->byPostalCode($zip) : null;
        $provinceId = null;
        foreach ($this->all() as $row) {
            if ((string) $row['id'] === $regencyId) {
                $provinceId = (string) ($row['parent'] ?? '') ?: null;
                break;
            }
        }

        return [
            'provinsi_id' => $provinceId,
            'kota_id' => $regencyId ?: null,
            'kecamatan_id' => $districtId,
            'kode_pos' => $zip,
            'kelurahan' => $village['kelurahan'] ?? null,
        ];
    }

    private function postal(): array
    {
        return Cache::rememberForever(self::ZIP_CACHE_KEY, function (): array {
            $path = $this->dataPath('wilayah-kodepos.json');
            if (! is_file($path)) {
                return ['by_code' => [], 'by_district' => []];
            }
            $decoded = json_decode((string) file_get_contents($path), true);

            return [
                'by_code' => is_array($decoded['by_code'] ?? null) ? $decoded['by_code'] : [],
                'by_district' => is_array($decoded['by_district'] ?? null) ? $decoded['by_district'] : [],
            ];
        });
    }

    /** Ringkasan dataset yang sedang dipakai (untuk ditampilkan di pengaturan). */
    public function status(): array
    {
        $runtimeDir = storage_path('app/wilayah');
        $metaPath = $runtimeDir.'/wilayah-meta.json';
        $meta = is_file($metaPath) ? json_decode((string) file_get_contents($metaPath), true) : [];

        $regions = $this->all();
        $provinces = 0;
        $districts = 0;
        foreach ($regions as $row) {
            if ((int) ($row['level'] ?? 0) === 1) {
                $provinces++;
            }
            if ((int) ($row['level'] ?? 0) === 3) {
                $districts++;
            }
        }

        return [
            'source' => self::SOURCE_LABEL,
            'refreshed_at' => $meta['refreshed_at'] ?? null,
            'source_commit' => $meta['source_commit'] ?? null,
            'checksums' => $meta['checksums'] ?? [],
            'is_runtime' => is_file($metaPath),
            'provinces' => $provinces,
            'districts' => $districts,
            'zip_codes' => count($this->postal()['by_code']),
        ];
    }

    /**
     * Tarik dataset terbaru dari sumber, rebuild file lokal, lalu pakai versi baru.
     * File bawaan repo tidak diubah; runtime memakai storage/app/wilayah.
     */
    public function refresh(?string $commit = null): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }
        $commit = $commit !== null && preg_match('/^[0-9a-f]{40}$/i', $commit) ? $commit : null;
        $treeUrl = $commit !== null
            ? 'https://api.github.com/repos/open-admin-data/indonesia-administrative-divisions/git/trees/'.$commit.'?recursive=1'
            : self::TREE_API;
        $rawBase = $commit !== null
            ? 'https://raw.githubusercontent.com/open-admin-data/indonesia-administrative-divisions/'.$commit.'/'
            : self::RAW_BASE;

        $runtimeDir = storage_path('app/wilayah');
        if (! is_dir($runtimeDir) && ! mkdir($runtimeDir, 0775, true) && ! is_dir($runtimeDir)) {
            throw new \RuntimeException('Folder storage/app/wilayah tidak bisa dibuat. Periksa izin tulis storage.');
        }
        if (! is_writable($runtimeDir)) {
            throw new \RuntimeException('Folder storage/app/wilayah tidak bisa ditulis. Periksa izin tulis storage.');
        }
        $sourceDir = $runtimeDir.'/source';
        if (! is_dir($sourceDir) && ! mkdir($sourceDir, 0775, true) && ! is_dir($sourceDir)) {
            throw new \RuntimeException('Folder cache sumber tidak bisa dibuat.');
        }

        $treeRaw = $this->httpGet($treeUrl);
        $tree = $treeRaw !== null ? json_decode($treeRaw, true) : null;
        if (! is_array($tree['tree'] ?? null)) {
            throw new \RuntimeException('Gagal mengambil daftar sumber data wilayah.');
        }

        $files = [];
        foreach ($tree['tree'] as $node) {
            $path = (string) ($node['path'] ?? '');
            if (($node['type'] ?? '') !== 'blob') {
                continue;
            }
            if ($path === 'data/all-flat.json' || str_starts_with($path, 'data/village-by-province/') && str_ends_with($path, '.json')) {
                $files[$path] = (string) ($node['sha'] ?? '');
            }
        }
        if (! isset($files['data/all-flat.json']) || count($files) < 10) {
            throw new \RuntimeException('Struktur sumber data wilayah berubah. Update dibatalkan.');
        }

        $metaPath = $runtimeDir.'/wilayah-meta.json';
        $meta = is_file($metaPath) ? json_decode((string) file_get_contents($metaPath), true) : [];
        $knownSha = is_array($meta['files'] ?? null) ? $meta['files'] : [];
        $downloaded = 0;
        foreach ($files as $path => $sha) {
            $local = $sourceDir.'/'.str_replace('/', '__', $path);
            if (is_file($local) && ($knownSha[$path] ?? '') === $sha) {
                continue;
            }
            $raw = $this->httpGet($rawBase.$path);
            if ($raw === null || json_decode($raw, true) === null) {
                throw new \RuntimeException('Gagal mengunduh '.$path.'. Data lama tetap dipakai.');
            }
            $tmp = $local.'.tmp';
            file_put_contents($tmp, $raw);
            rename($tmp, $local);
            $downloaded++;
        }

        $flatPath = $sourceDir.'/data__all-flat.json';
        $flat = json_decode((string) file_get_contents($flatPath), true);
        if (! is_array($flat['data'] ?? null)) {
            throw new \RuntimeException('Data provinsi/kecamatan tidak valid. Update dibatalkan.');
        }
        $regions = [];
        $levels = [1 => 0, 2 => 0, 3 => 0];
        foreach ($flat['data'] as $row) {
            $level = (int) ($row['level'] ?? 0);
            if (isset($levels[$level])) {
                $levels[$level]++;
            }
            $regions[] = [
                'id' => (string) $row['id'],
                'level' => $level,
                'name' => (string) ($row['name']['local'] ?? ''),
                'parent' => isset($row['parent']['id']) ? (string) $row['parent']['id'] : null,
                'lat' => isset($row['geo']['lat']) ? (float) $row['geo']['lat'] : null,
                'lon' => isset($row['geo']['lon']) ? (float) $row['geo']['lon'] : null,
            ];
        }

        $byCode = [];
        $byDistrict = [];
        foreach (glob($sourceDir.'/data__village-by-province__*.json') as $file) {
            $villages = json_decode((string) file_get_contents($file), true);
            if (! is_array($villages)) {
                continue;
            }
            foreach ($villages as $village) {
                $zips = $village['zip_codes'] ?? [];
                if (! is_array($zips) || $zips === []) {
                    continue;
                }
                $ids = [];
                foreach (($village['ancestors'] ?? []) as $ancestor) {
                    $ids[(int) ($ancestor['level'] ?? 0)] = (string) ($ancestor['id'] ?? '');
                }
                $entry = [
                    'p' => $ids[1] ?? null,
                    'r' => $ids[2] ?? null,
                    'd' => $ids[3] ?? null,
                    'v' => (string) ($village['name']['local'] ?? ''),
                    'lat' => isset($village['geo']['lat']) ? (float) $village['geo']['lat'] : null,
                    'lon' => isset($village['geo']['lon']) ? (float) $village['geo']['lon'] : null,
                ];
                if ($entry['d'] !== null && ! isset($byDistrict[$entry['d']])) {
                    $byDistrict[$entry['d']] = (string) $zips[0];
                }
                foreach ($zips as $zip) {
                    $zip = preg_replace('/\D/', '', (string) $zip);
                    if ($zip !== '' && ! isset($byCode[$zip])) {
                        $byCode[$zip] = $entry;
                    }
                }
            }
        }
        ksort($byCode);
        if ($levels[1] < 30 || $levels[3] < 5000 || count($byCode) < 1000) {
            throw new \RuntimeException('Jumlah data wilayah tidak wajar. Update dibatalkan.');
        }

        $stamp = date('Ymd_His');
        $backupDir = $runtimeDir.'/backup/'.$stamp;
        foreach (['wilayah-indonesia.json', 'wilayah-kodepos.json', 'wilayah-meta.json'] as $name) {
            if (! is_file($runtimeDir.'/'.$name)) {
                continue;
            }
            if (! is_dir($backupDir)) {
                mkdir($backupDir, 0775, true);
            }
            copy($runtimeDir.'/'.$name, $backupDir.'/'.$name);
        }

        $regionJson = json_encode(['attribution' => self::SOURCE_LABEL, 'data' => $regions], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $zipJson = json_encode(['attribution' => self::SOURCE_LABEL, 'by_code' => $byCode, 'by_district' => $byDistrict], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $checksums = [
            'wilayah-indonesia.json' => hash('sha256', (string) $regionJson),
            'wilayah-kodepos.json' => hash('sha256', (string) $zipJson),
        ];
        $newMeta = [
            'source' => self::SOURCE_LABEL,
            'refreshed_at' => now()->toIso8601String(),
            'source_commit' => (string) ($tree['sha'] ?? ''),
            'checksums' => $checksums,
            'files' => $files,
            'counts' => [
                'provinces' => $levels[1],
                'regencies' => $levels[2],
                'districts' => $levels[3],
                'zip_codes' => count($byCode),
            ],
        ];
        $this->writeJsonAtomic($runtimeDir.'/wilayah-indonesia.json', ['attribution' => self::SOURCE_LABEL, 'data' => $regions]);
        $this->writeJsonAtomic($runtimeDir.'/wilayah-kodepos.json', ['attribution' => self::SOURCE_LABEL, 'by_code' => $byCode, 'by_district' => $byDistrict]);
        $this->writeJsonAtomic($metaPath, $newMeta);
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::ZIP_CACHE_KEY);
        $this->pruneBackups($runtimeDir.'/backup');

        $result = [
            'refreshed_at' => $newMeta['refreshed_at'],
            'source_commit' => $newMeta['source_commit'],
            'checksums' => $checksums,
            'downloaded' => $downloaded,
            'provinces' => $levels[1],
            'regencies' => $levels[2],
            'districts' => $levels[3],
            'zip_codes' => count($byCode),
        ];

        if (! SyncExecutionGuard::isSuppressed() && config('sync.enabled')) {
            app(HybridSyncOutboxService::class)->enqueueSystemEvent('wilayah.upsert', [
                'source_commit' => $result['source_commit'],
                'checksums' => $checksums,
                'counts' => $result,
                '_meta' => ['timestamp' => $result['refreshed_at']],
            ]);
        }

        return $result;
    }

    private function dataPath(string $name): string
    {
        $runtime = storage_path('app/wilayah/'.$name);

        return is_file($runtime) ? $runtime : base_path('database/data/'.$name);
    }

    private function httpGet(string $url): ?string
    {
        if (! function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_USERAGENT => 'UteParts-ERP/1.0 (wilayah dataset update)',
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $status >= 200 && $status < 300 && is_string($body) ? $body : null;
    }

    private function writeJsonAtomic(string $path, array $data): void
    {
        $tmp = $path.'.tmp';
        $bytes = file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if ($bytes === false) {
            throw new \RuntimeException('Gagal menulis '.$path.'. Periksa izin tulis storage.');
        }
        rename($tmp, $path);
    }

    private function pruneBackups(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $folders = glob($dir.'/*', GLOB_ONLYDIR);
        rsort($folders);
        foreach (array_slice($folders, 3) as $old) {
            foreach (glob($old.'/*') as $file) {
                @unlink($file);
            }
            @rmdir($old);
        }
    }

    private function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function options(int $level, ?string $parent): array
    {
        $options = [];
        foreach ($this->all() as $row) {
            if ((int) $row['level'] !== $level) {
                continue;
            }
            if ($parent !== null && (string) ($row['parent'] ?? '') !== $parent) {
                continue;
            }
            $options[(string) $row['id']] = (string) $row['name'];
        }

        return $options;
    }
}
