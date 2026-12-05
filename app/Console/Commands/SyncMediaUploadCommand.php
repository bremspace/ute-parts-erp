<?php

namespace App\Console\Commands;

use App\Modules\Sync\Services\SyncMediaService;
use Illuminate\Console\Command;

class SyncMediaUploadCommand extends Command
{
    protected $signature = 'sync:media-upload {--limit=200 : Maksimum produk yang dipindai sekali jalan}';

    protected $description = 'Kirim foto produk hasil upload lokal ke cloud';

    public function handle(SyncMediaService $service): int
    {
        if (! config('sync.enabled') || config('sync.node_role') !== 'primary_store') {
            $this->line('Media upload hanya berjalan pada node client (primary_store) dengan sync aktif.');

            return self::SUCCESS;
        }

        $result = $service->syncProdukPhotos((int) $this->option('limit'));
        $this->info("Foto produk: dipindai={$result['scanned']} dikirim={$result['queued']} dilewati={$result['skipped']}.");

        $retur = $service->syncReturPhotos((int) $this->option('limit'));
        $this->info("Foto bukti retur: dipindai={$retur['scanned']} dikirim={$retur['queued']} dilewati={$retur['skipped']}.");

        return self::SUCCESS;
    }
}
