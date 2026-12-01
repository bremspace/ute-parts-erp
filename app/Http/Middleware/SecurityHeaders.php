<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security Headers Middleware
 *
 * Adds security headers to all responses per ADR 0006 / T-28 requirements.
 * CSP policy configured for Laravel 13 + Livewire + Alpine.js + Vite.
 * Supports CSP nonce for inline scripts/styles (Livewire 3 @nonce support).
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Generate CSP nonce for this request
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        // [FIX] Sediakan nonce yang sama ke Vite/Livewire. Tanpa ini `@livewireStyles`
        // me-render <style> TANPA nonce → diblokir CSP `style-src` → aturan bawaan
        // Livewire `[wire\:loading]{display:none}` tidak pernah diterapkan →
        // elemen wire:loading (mis. "Memuat modul WMS...") terlihat selamanya.
        Vite::useCspNonce($nonce);

        $response = $next($request);

        // Content Security Policy
        // Livewire 3 supports @nonce directive for inline scripts/styles
        // Alpine.js still needs 'unsafe-eval' for x-data expressions
        $csp = $this->buildCsp($request, $nonce);

        $response->headers->set('Content-Security-Policy', $csp);

        // HTTP Strict Transport Security (HSTS)
        // JANGAN aktifkan HSTS untuk IP address (self-signed cert membuat browser stuck di HTTPS dicoret)
        $host = $request->getHost();
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;

        if ($isIp) {
            // Bersihkan memori HSTS browser jika sebelumnya pernah tercatat
            $response->headers->set('Strict-Transport-Security', 'max-age=0');
        } elseif ($request->isSecure() && config('app.force_https')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Referrer Policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions Policy (Feature Policy) - camera=(self) wajib aktif untuk Barcode Scanner (POS, WMS, Servis)
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()');

        // Remove server header
        $response->headers->remove('Server');
        $response->headers->remove('X-Powered-By');

        return $response;
    }

    /**
     * Build CSP policy based on environment
     */
    protected function buildCsp(Request $request, string $nonce): string
    {
        $isLocal = $request->getHost() === 'localhost' || $request->getHost() === '127.0.0.1' || str_starts_with($request->getHost(), '192.168.');

        $directives = [
            "default-src 'self'",
            // [SECURITY] Inline <script> wajib nonce; 'unsafe-inline' dibuang (redundan bila
            // nonce ada, dan melonggarkan XSS). 'unsafe-eval' masih diperlukan Alpine.js.
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            // Catatan: script-src-attr 'unsafe-inline' sementara dipertahankan karena masih
            // ada ~59 inline event handler (onclick=window.print() dll) di halaman print/error/2FA.
            // Untuk menghapusnya, migrasikan handler tsb ke addEventListener + nonce.
            "script-src-attr 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.googleapis.com https://fonts.bunny.net",
            "img-src 'self' data: https:",
            // QZ Tray: websocket lokal (8181–8190) + fallback localhost.qz.io
            "connect-src 'self'".($isLocal
                ? ' ws://localhost:5173 http://localhost:5173'
                    .' ws://localhost:8181 wss://localhost:8181'
                    .' ws://localhost:8182 wss://localhost:8182'
                    .' ws://localhost:8183 wss://localhost:8183'
                    .' ws://localhost:8184 wss://localhost:8184'
                    .' ws://localhost.qz.io wss://localhost.qz.io'
                    .' http://127.0.0.1:19190 http://localhost:19190'
                : ''),
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        // Add Vite dev server in local development
        if ($isLocal) {
            $directives[] = "script-src-elem 'self' 'nonce-{$nonce}' http://localhost:5173";
            $directives[] = "style-src-elem 'self' 'unsafe-inline' https://fonts.bunny.net http://localhost:5173";
        }

        return implode('; ', $directives);
    }
}
