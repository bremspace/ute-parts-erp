<?php

namespace App\Http\Middleware;

use App\Support\PublicUrl;
use App\Support\SyncInternalClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Webhook dari pihak luar (Duitku, QRIS, marketplace) harus diproses cloud.
 * Node toko meneruskan body & header apa adanya; idempotensi tetap di cloud.
 */
class ForwardPublicWebhookToCloud
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SyncInternalClient::isClientNode()) {
            return $next($request);
        }

        try {
            $headers = [];
            foreach ($request->headers->all() as $name => $values) {
                $lower = strtolower($name);
                if (in_array($lower, ['host', 'content-length', 'connection', 'x-forwarded-for', 'x-forwarded-host', 'x-forwarded-proto'], true)) {
                    continue;
                }
                $headers[$name] = $values[0] ?? '';
            }

            $response = Http::timeout(20)
                ->withHeaders($headers)
                ->withBody($request->getContent(), $request->header('Content-Type', 'application/octet-stream'))
                ->post(PublicUrl::to(ltrim($request->getRequestUri(), '/')));

            return response($response->body(), $response->status())
                ->header('Content-Type', $response->header('Content-Type') ?: 'text/plain');
        } catch (Throwable $e) {
            Log::warning('Gagal meneruskan webhook ke cloud: '.$request->path().' — '.$e->getMessage());

            return response('Webhook sementara tidak tersedia.', 502);
        }
    }
}
