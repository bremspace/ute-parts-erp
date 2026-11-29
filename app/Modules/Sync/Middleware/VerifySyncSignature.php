<?php

namespace App\Modules\Sync\Middleware;

use App\Modules\Sync\Providers\SyncServiceProvider;
use App\Modules\Sync\Services\SyncClientMonitorService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class VerifySyncSignature
{
    /**
     * Toleransi drift timestamp (dalam detik) untuk mencegah replay attack.
     */
    public const MAX_TIMESTAMP_DRIFT_SECONDS = 300; // 5 menit

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        SyncServiceProvider::refreshRuntimeConfigIfChanged();

        $isHealth = $request->is('api/internal/sync/health');

        // Health endpoint tetap mengizinkan pengecekan status meski sync.enabled = false
        // agar panel pengaturan admin bisa melihat status remote node.
        if (! config('sync.enabled') && ! $isHealth) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Sinkronisasi hybrid sedang dinonaktifkan pada node ini.',
            ], 503);
        }

        $apiSecret = (string) config('sync.api_secret', '');

        if ($apiSecret === '') {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Konfigurasi sync secret tidak ditemukan.',
            ], 401);
        }

        $node = $request->header('X-Sync-Node');
        $signature = $request->header('X-Sync-Signature');
        $timestamp = $request->header('X-Sync-Timestamp');

        // Health endpoint: wajib node+signature tapi skip timestamp drift check; rate-limited 60/menit per IP.
        if ($isHealth) {
            $key = 'sync-health:'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, 60)) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Terlalu banyak permintaan health check. Coba lagi nanti.',
                ], 429);
            }
            RateLimiter::hit($key, 60);

            if (empty($node) || empty($signature)) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Header autentikasi sync tidak lengkap.',
                ], 401);
            }

            // Health: verifikasi secret saja tanpa timestamp drift (GET, payload kosong)
            $expectedSignature = hash_hmac('sha256', (string) $timestamp.'.'.(string) $request->getQueryString(), $apiSecret);
            if (! hash_equals($expectedSignature, (string) $signature)) {
                return response()->json([
                    'success' => false,
                    'data' => null,
                    'message' => 'Tanda tangan tidak valid.',
                ], 401);
            }

            $this->catatKehadiran($request, (string) $node);

            return $next($request);
        }

        if (empty($node) || empty($signature) || empty($timestamp) || ! ctype_digit((string) $timestamp)) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Header autentikasi sync tidak lengkap.',
            ], 401);
        }

        $requestTime = (int) $timestamp;
        if (abs(time() - $requestTime) > self::MAX_TIMESTAMP_DRIFT_SECONDS) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Timestamp request sync kadaluarsa atau tidak valid.',
            ], 401);
        }

        // Untuk GET sertakan query string agar parameter filter (cabang_id/limit) tidak bisa dimodifikasi in-flight.
        $payloadToVerify = $request->isMethod('GET')
            ? (string) ($request->getQueryString() ?? '')
            : (string) $request->getContent();

        $expectedSignature = hash_hmac('sha256', $timestamp.'.'.$payloadToVerify, $apiSecret);

        if (! hash_equals($expectedSignature, (string) $signature)) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Tanda tangan tidak valid.',
            ], 401);
        }

        $this->catatKehadiran($request, (string) $node);

        return $next($request);
    }

    /** Catat node yang baru saja terverifikasi agar cloud bisa menampilkan client online. */
    private function catatKehadiran(Request $request, string $node): void
    {
        try {
            $kind = 'sync';
            foreach (['health', 'push-batch', 'push', 'pull', 'ack', 'bootstrap'] as $candidate) {
                if ($request->is('api/internal/sync/'.$candidate)) {
                    $kind = $candidate;

                    break;
                }
            }

            $events = $request->input('events');
            $eventType = '';
            if (is_array($events) && is_array($events[0] ?? null)) {
                $eventType = (string) ($events[0]['event_type'] ?? '');
            }
            if ($eventType === '') {
                $eventType = (string) ($request->input('event_type') ?? '');
            }

            app(SyncClientMonitorService::class)->touch($node, $kind, $eventType, $request->ip());
        } catch (\Throwable) {
            // Monitoring tidak boleh menggagalkan request sinkronisasi.
        }
    }
}
