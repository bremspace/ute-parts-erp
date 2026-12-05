<?php

namespace App\Modules\Crm\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Dropdown wilayah Indonesia (provinsi → kabupaten/kota → kecamatan).
 * Dataset lokal agar tetap dipakai saat client offline.
 */
class IndonesiaRegionService
{
    private const CACHE_KEY = 'crm:wilayah-indonesia:v2';
    private const ZIP_CACHE_KEY = 'crm:wilayah-kodepos:v1';

    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $path = base_path('database/data/wilayah-indonesia.json');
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
            $path = base_path('database/data/wilayah-kodepos.json');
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
