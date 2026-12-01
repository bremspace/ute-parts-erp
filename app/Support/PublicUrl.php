<?php

namespace App\Support;

/**
 * URL yang dipakai konsumen harus selalu mengarah ke node publik (cloud),
 * bukan ke alamat LAN/localhost toko.
 */
class PublicUrl
{
    public static function base(): string
    {
        $configured = trim((string) config('sync.public_url', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        // Client hybrid tahu alamat cloud lewat sync.remote_url.
        if (config('sync.node_role') === 'primary_store') {
            $remote = trim((string) config('sync.remote_url', ''));
            if ($remote !== '') {
                return rtrim($remote, '/');
            }
        }

        return rtrim((string) config('app.url', ''), '/');
    }

    public static function to(string $path): string
    {
        return self::base().'/'.ltrim($path, '/');
    }
}
