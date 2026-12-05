<?php

namespace App\Modules\Crm\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Upload foto identitas member ke img.uteparts.id sebagai file privat.
 * File disimpan di luar web root host gambar dan diakses lewat URL bertanda tangan.
 */
class MemberPhotoService
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TTL = 2592000; // 30 hari

    public function enabled(): bool
    {
        return (bool) config('imagehost.enabled') && (string) config('imagehost.token', '') !== '';
    }

    public function upload(UploadedFile $file, string $scope): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Host gambar privat belum dikonfigurasi.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran foto maksimal 10MB.');
        }

        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) {
            throw new RuntimeException('Gagal membaca file foto.');
        }

        $response = Http::timeout((int) config('imagehost.timeout', 30))
            ->withHeaders([
                'Authorization' => 'Bearer '.(string) config('imagehost.token'),
                'X-Private' => '1',
                'X-Scope' => $scope,
                'Accept' => 'application/json',
            ])
            ->withBody($bytes, 'application/octet-stream')
            ->post(rtrim((string) config('imagehost.url'), '/').'/api/upload');

        if (! $response->successful() || ! $response->json('success')) {
            throw new RuntimeException('Upload foto gagal: '.$response->body());
        }

        $path = (string) ($response->json('data.path') ?? '');
        if ($path === '') {
            throw new RuntimeException('Host gambar tidak mengembalikan path.');
        }

        return $path;
    }

    public function url(?string $path): string
    {
        if ($path === '' || $path === null) {
            return '';
        }
        $token = (string) config('imagehost.token', '');
        if ($token === '') {
            return '';
        }

        $exp = time() + self::TTL;
        $sig = hash_hmac('sha256', $path.'|'.$exp, hash('sha256', $token));

        return rtrim((string) config('imagehost.url'), '/')
            .'/api/private-file?p='.rawurlencode($path)
            .'&e='.$exp.'&s='.$sig;
    }
}
