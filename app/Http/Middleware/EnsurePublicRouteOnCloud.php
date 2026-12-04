<?php

namespace App\Http\Middleware;

use App\Support\PublicUrl;
use App\Support\SyncInternalClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zona konsumen (publik) hanya dilayani cloud. Di node toko, request dialihkan
 * ke domain publik supaya akun, OTP, sesi, dan notifikasi punya satu sumber.
 */
class EnsurePublicRouteOnCloud
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SyncInternalClient::isClientNode()) {
            // Client belum tersinkron harus masuk ke form bootstrap, bukan ke cloud.
            // Setelah marker sync ada, rute publik tetap dialihkan ke domain cloud.
            if ((bool) config('sync.client_mode') && ! file_exists(storage_path('.synced_from_cloud'))) {
                return redirect()->route('client.bootstrap');
            }

            return redirect()->away(PublicUrl::to(ltrim($request->getRequestUri(), '/')));
        }

        return $next($request);
    }
}
