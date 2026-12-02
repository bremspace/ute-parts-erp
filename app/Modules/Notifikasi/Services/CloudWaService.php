<?php

namespace App\Modules\Notifikasi\Services;

use App\Support\SyncInternalClient;

/**
 * Satu pintu kirim WA: dari client diteruskan ke cloud, dari cloud langsung
 * memakai NotificationService (gateway WA terkonfigurasi di cloud).
 */
class CloudWaService
{
    public function kirim(
        string $tujuan,
        string $judul,
        string $konten = '',
        array $payload = []
    ): bool {
        if (! SyncInternalClient::isClientNode()) {
            try {
                app(NotificationService::class)->kirim(
                    'wa',
                    $tujuan,
                    $judul,
                    $konten,
                    array_merge($payload, ['_dari_cloud' => true])
                );

                return true;
            } catch (\Throwable $e) {
                report($e);

                return false;
            }
        }

        return SyncInternalClient::post('/api/internal/wa/kirim', [
            'tujuan' => $tujuan,
            'judul' => $judul,
            'konten' => $konten,
            'payload' => $payload,
        ]) !== null;
    }
}
