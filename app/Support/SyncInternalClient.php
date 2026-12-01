<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Panggil API internal cloud dengan tanda tangan sync yang sama seperti OTP. */
class SyncInternalClient
{
    public static function isClientNode(): bool
    {
        return config('sync.node_role') === 'primary_store'
            && trim((string) config('sync.remote_url', '')) !== '';
    }

    /** @return array<string, mixed>|null null bila gagal (sudah dicatat di log) */
    public static function post(string $path, array $payload): ?array
    {
        try {
            $raw = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($raw === false) {
                throw new RuntimeException('Gagal encode payload sync.');
            }
            $ts = (string) time();
            $signature = hash_hmac('sha256', $ts.'.'.$raw, (string) config('sync.api_secret', ''));

            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Sync-Node' => (string) config('sync.node_id', ''),
                'X-Sync-Timestamp' => $ts,
                'X-Sync-Signature' => $signature,
            ])->withBody($raw, 'application/json')
                ->post(rtrim((string) config('sync.remote_url', ''), '/').$path);

            if (! $response->successful() || ! ($response->json('success') ?? false)) {
                throw new RuntimeException('HTTP '.$response->status().': '.(string) ($response->json('message') ?? ''));
            }

            return $response->json('data') ?? [];
        } catch (Throwable $e) {
            // Jangan log payload — isinya bisa berisi data konsumen.
            Log::warning('SyncInternalClient gagal: '.$path.' — '.$e->getMessage());

            return null;
        }
    }
}
