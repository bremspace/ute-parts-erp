<?php

namespace App\Modules\Crm\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Dropdown wilayah Indonesia (provinsi → kabupaten/kota → kecamatan).
 * Dataset lokal agar tetap dipakai saat client offline.
 */
class IndonesiaRegionService
{
    private const CACHE_KEY = 'crm:wilayah-indonesia:v1';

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
