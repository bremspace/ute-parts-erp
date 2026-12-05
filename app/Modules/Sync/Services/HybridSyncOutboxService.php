<?php

namespace App\Modules\Sync\Services;

use App\Modules\Sync\Jobs\PushHybridSyncJob;
use App\Modules\Sync\Models\HybridSyncOutbox;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class HybridSyncOutboxService
{
    /**
     * Tabel CMS/master yang hanya dipublikasikan cloud. Node client (primary_store)
     * adalah konsumen: jangan mengirim perubahan master ke cloud — itu memicu
     * konflik duplicate key dan bertentangan dengan peran cloud sebagai master.
     */
    private const CLOUD_ONLY_TABLES = [
        'cabang',
        'web_konsumen_settings',
        'web_articles',
        'web_banners',
        'web_faqs',
        'web_reviews',
    ];

    /**
     * Enqueue data to outbox and dispatch background push job only when node acts as active pusher.
     */
    public function enqueue(string $eventType, Model $entity, array $payload, ?int $cabangId = null): ?HybridSyncOutbox
    {
        if (SyncExecutionGuard::isSuppressed() || ! config('sync.enabled')) {
            return null;
        }

        if (config('sync.node_role') === 'primary_store') {
            $table = explode('.', $eventType, 2)[0];
            if (in_array($table, self::CLOUD_ONLY_TABLES, true)) {
                return null;
            }
        }

        // Self-healing runtime: database node lama bisa punya migrasi "ran"
        // tanpa tabel sync. Pastikan tersedia sebelum menulis event pertama.
        app(SyncSchemaService::class)->ensureTables();

        $outbox = HybridSyncOutbox::create([
            'sync_uuid' => (string) Str::uuid(),
            'event_type' => $eventType,
            'entity_type' => get_class($entity),
            'entity_id' => $entity->getKey() ?? 0,
            'cabang_id' => $cabangId,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        // Kedua peran boleh push bila remote_url tersedia. Jika gagal (misal cloud
        // tidak bisa menjangkau primary_store di balik NAT), item tetap di outbox
        // dan bisa ditarik via sync:pull dari sisi lokal.
        if (! empty(config('sync.remote_url'))) {
            PushHybridSyncJob::dispatch($outbox->id);
        }

        return $outbox;
    }

    /** Enqueue event sistem tanpa model Eloquent (mis. dataset wilayah). */
    public function enqueueSystemEvent(string $eventType, array $payload): ?HybridSyncOutbox
    {
        if (SyncExecutionGuard::isSuppressed() || ! config('sync.enabled')) {
            return null;
        }

        app(SyncSchemaService::class)->ensureTables();

        $outbox = HybridSyncOutbox::create([
            'sync_uuid' => (string) Str::uuid(),
            'event_type' => $eventType,
            'entity_type' => 'system',
            'entity_id' => 0,
            'cabang_id' => null,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
        ]);

        if (! empty(config('sync.remote_url'))) {
            PushHybridSyncJob::dispatch($outbox->id);
        }

        return $outbox;
    }

    /**
     * Get pending or failed items for retry/pull.
     */
    public function getPendingItems(int $limit = 50): Collection
    {
        return HybridSyncOutbox::whereIn('status', ['pending', 'failed'])
            ->where('attempts', '<', 10)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();
    }
}
