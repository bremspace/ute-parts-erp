<?php

namespace App\Modules\Wms\Services;

use App\Modules\Crm\Services\KonfigurasiService;
use Illuminate\Support\Facades\Http;

/**
 * Jembatan ke host gambar khusus (img.uteparts.id).
 *
 * Semua tulisan gambar dari aplikasi (cloud maupun client lewat cloud)
 * lewat sini. Client tidak pernah menyimpan token host gambar.
 */
class ProductImageHostService
{
    public function enabled(): bool
    {
        $saved = $this->savedConfig();

        return (bool) ($saved['enabled'] ?? config('imagehost.enabled', false));
    }

    public function baseUrl(): string
    {
        $saved = $this->savedConfig();
        $url = trim((string) ($saved['url'] ?? config('imagehost.url', '')));

        return rtrim($url, '/');
    }

    public function token(): string
    {
        $saved = $this->savedConfig();

        return (string) ($saved['token'] ?? config('imagehost.token', ''));
    }

    /**
     * Upload bytes WebP dengan nama deterministik berbasis SKU.
     *
     * @return array{url: string, thumb: string, path: string, thumb_path: string}
     */
    public function upload(string $sku, int $index, string $bytes, string $mime = 'image/webp', bool $thumb = false): array
    {
        if (! $this->enabled() || $this->baseUrl() === '') {
            throw new \RuntimeException('Host gambar belum dikonfigurasi.');
        }

        $response = Http::timeout((int) config('imagehost.timeout', 20))
            ->withHeaders([
                'Authorization' => 'Bearer '.$this->token(),
                'X-SKU' => $sku,
                'X-Index' => (string) $index,
                'X-Thumb' => $thumb ? '1' : '0',
                'Content-Type' => $mime,
                'Accept' => 'application/json',
            ])
            ->withBody($bytes)
            ->post($this->baseUrl().'/api/upload');

        if (! $response->successful() || ! $response->json('success')) {
            throw new \RuntimeException('Gagal upload ke host gambar: '.$response->body());
        }

        $data = $response->json('data', []);

        return [
            'url' => (string) ($data['url'] ?? ''),
            'thumb' => (string) ($data['thumb'] ?? $data['url'] ?? ''),
            'path' => (string) ($data['path'] ?? ''),
            'thumb_path' => (string) ($data['thumb_path'] ?? ''),
        ];
    }

    /**
     * Hapus satu file dari host gambar.
     *
     * @return bool true jika file tidak ada lagi di host.
     */
    public function delete(string $name): bool
    {
        if (! $this->enabled() || $this->baseUrl() === '') {
            return false;
        }

        $name = basename($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return false;
        }

        try {
            $response = Http::timeout((int) config('imagehost.timeout', 20))
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->token(),
                    'Accept' => 'application/json',
                ])
                ->post($this->baseUrl().'/api/delete', ['name' => $name]);

            if ($response->successful() && ($response->json('success') ?? false)) {
                return true;
            }

            // Beberapa host memakai DELETE /api/files/{name}.
            $response = Http::timeout((int) config('imagehost.timeout', 20))
                ->withHeaders([
                    'Authorization' => 'Bearer '.$this->token(),
                    'Accept' => 'application/json',
                ])
                ->delete($this->baseUrl().'/api/files/'.rawurlencode($name));

            return $response->successful() && ($response->json('success') ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function files(): array
    {
        if (! $this->enabled() || $this->baseUrl() === '') {
            return [];
        }

        $response = Http::timeout((int) config('imagehost.timeout', 20))
            ->withHeaders([
                'Authorization' => 'Bearer '.$this->token(),
                'Accept' => 'application/json',
            ])
            ->get($this->baseUrl().'/api/files');

        if (! $response->successful() || ! $response->json('success')) {
            throw new \RuntimeException('Gagal membaca daftar file host gambar: '.$response->body());
        }

        $files = $response->json('data.files', []);

        return is_array($files) ? $files : [];
    }

    /** @return array<string, mixed> */
    private function savedConfig(): array
    {
        try {
            // Worker queue adalah proses panjang: memo/cache bisa menyimpan
            // config lama. Selalu segarkan sebelum membaca kredensial host.
            app(KonfigurasiService::class)->flushMemoryCache();

            $saved = app(KonfigurasiService::class)->get('image_host_config');

            return is_array($saved) ? $saved : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
