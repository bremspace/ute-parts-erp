<?php

namespace App\Modules\Sync\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rekam kehadiran node yang menembak endpoint internal sync.
 *
 * Cloud memakai ini untuk tahu client mana yang masih terhubung. Data presence
 * disimpan di satu file ringan (bukan tabel/migrasi) karena hanya dipakai untuk
 * monitoring; statistik event tetap diambil dari hybrid_sync_inbox.
 */
class SyncClientMonitorService
{
    /** Node dianggap online bila ada request dalam jendela ini. */
    public const ONLINE_WINDOW_SECONDS = 120;

    private const KEEP_DAYS = 7;

    public function touch(string $nodeId, string $kind, string $eventType = '', ?string $ip = null): void
    {
        $nodeId = trim($nodeId);
        if ($nodeId === '') {
            return;
        }

        // Node yang sudah dihapus dari pantauan boleh muncul lagi begitu ia
        // benar-benar menghubungi cloud. Tanpa ini, daftar dismissed bersifat
        // permanen dan client reconnect tidak pernah terbaca.
        $dismissed = $this->dismissed();
        if (in_array($nodeId, $dismissed, true)) {
            $this->writeDismissed(array_values(array_filter(
                $dismissed,
                fn ($id) => $id !== $nodeId
            )));
        }

        $data = $this->read();
        $now = now()->toIso8601String();
        $row = $data[$nodeId] ?? [
            'node_id' => $nodeId,
            'first_seen' => $now,
            'requests' => 0,
        ];

        $row['last_seen'] = $now;
        $row['last_kind'] = $kind;
        if ($eventType !== '') {
            $row['last_event_type'] = $eventType;
        }
        if ($ip !== null && $ip !== '') {
            $row['ip'] = $ip;
        }
        $row['requests'] = (int) ($row['requests'] ?? 0) + 1;
        $data[$nodeId] = $row;

        foreach ($data as $key => $value) {
            $last = $value['last_seen'] ?? null;
            if (! is_string($last)) {
                continue;
            }
            if (Carbon::parse($last)->lt(now()->subDays(self::KEEP_DAYS))) {
                unset($data[$key]);
            }
        }

        $this->write($data);
    }

    /** @return array<int, array<string, mixed>> */
    public function snapshot(): array
    {
        $presence = $this->read();

        $totals = DB::table('hybrid_sync_inbox')
            ->selectRaw("source_node, COUNT(*) total, SUM(status = 'processed') processed, SUM(status = 'failed') failed, MAX(created_at) last_at")
            ->groupBy('source_node')
            ->get()
            ->keyBy('source_node');

        $recent = DB::table('hybrid_sync_inbox')
            ->where('created_at', '>=', now()->subDay())
            ->selectRaw("source_node, COUNT(*) total, SUM(status = 'failed') failed, MAX(created_at) last_at")
            ->groupBy('source_node')
            ->get()
            ->keyBy('source_node');

        $dismissed = $this->dismissed();
        $nodeIds = array_values(array_unique(array_merge(
            array_keys($presence),
            $totals->keys()->all()
        )));
        $nodeIds = array_values(array_filter(
            $nodeIds,
            fn ($id) => ! in_array((string) $id, $dismissed, true)
        ));

        $latest = [];
        if ($nodeIds !== []) {
            $maxIds = DB::table('hybrid_sync_inbox')
                ->whereIn('source_node', $nodeIds)
                ->selectRaw('source_node, MAX(id) AS max_id')
                ->groupBy('source_node')
                ->pluck('max_id')
                ->all();

            if ($maxIds !== []) {
                $latest = DB::table('hybrid_sync_inbox')
                    ->whereIn('id', $maxIds)
                    ->get(['id', 'source_node', 'event_type', 'status', 'created_at'])
                    ->keyBy('source_node');
            }
        }

        $clients = [];
        foreach ($nodeIds as $nodeId) {
            $p = $presence[$nodeId] ?? [];
            $all = $totals->get($nodeId);
            $day = $recent->get($nodeId);
            $lastRow = $latest[$nodeId] ?? null;
            $lastSeen = (string) ($p['last_seen'] ?? ($all->last_at ?? ''));

            $clients[] = [
                'node_id' => $nodeId,
                'online' => $lastSeen !== '' && Carbon::parse($lastSeen)->gte(now()->subSeconds(self::ONLINE_WINDOW_SECONDS)),
                'last_seen' => $lastSeen,
                'last_seen_relative' => $this->relative($lastSeen),
                'last_kind' => (string) ($p['last_kind'] ?? '-'),
                'last_event_type' => (string) ($p['last_event_type'] ?? ($lastRow->event_type ?? '-')),
                'ip' => (string) ($p['ip'] ?? '-'),
                'requests' => (int) ($p['requests'] ?? 0),
                'first_seen' => (string) ($p['first_seen'] ?? '-'),
                'total_events' => (int) ($all->total ?? 0),
                'processed' => (int) ($all->processed ?? 0),
                'failed' => (int) ($all->failed ?? 0),
                'events_24h' => (int) ($day->total ?? 0),
                'failed_24h' => (int) ($day->failed ?? 0),
                'last_event_status' => (string) ($lastRow->status ?? '-'),
                'last_event_at' => $lastRow ? (string) $lastRow->created_at : '-',
            ];
        }

        usort($clients, function ($a, $b) {
            if ($a['online'] !== $b['online']) {
                return $a['online'] ? -1 : 1;
            }

            return strcmp((string) $b['last_seen'], (string) $a['last_seen']);
        });

        return $clients;
    }

    /** @return array<int, array<string, mixed>> */
    public function recentEvents(string $nodeId, int $limit = 8): array
    {
        return DB::table('hybrid_sync_inbox')
            ->where('source_node', $nodeId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['event_type', 'status', 'error_message', 'created_at'])
            ->map(fn ($row) => [
                'event_type' => (string) $row->event_type,
                'status' => (string) $row->status,
                'error' => (string) ($row->error_message ?? ''),
                'created_at' => (string) $row->created_at,
            ])
            ->all();
    }

    /**
     * Sembunyikan node dari daftar pantauan. Riwayat event di hybrid_sync_inbox
     * sengaja TIDAK dihapus — itu arsip penting untuk audit.
     */
    public function forget(string $nodeId): void
    {
        $nodeId = trim($nodeId);
        if ($nodeId === '') {
            return;
        }

        $data = $this->read();
        unset($data[$nodeId]);
        $this->write($data);

        $dismissed = $this->dismissed();
        if (! in_array($nodeId, $dismissed, true)) {
            $dismissed[] = $nodeId;
            $this->writeDismissed($dismissed);
        }
    }

    /** @return array<int, string> */
    public function dismissed(): array
    {
        $raw = @file_get_contents($this->dismissedPath());
        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    private function dismissedPath(): string
    {
        return storage_path('framework/sync-clients-dismissed.json');
    }

    /** @param array<int, string> $list */
    private function writeDismissed(array $list): void
    {
        $path = $this->dismissedPath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, json_encode(array_values($list), JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function path(): string
    {
        return storage_path('framework/sync-clients.json');
    }

    /** @return array<string, array<string, mixed>> */
    private function read(): array
    {
        $raw = @file_get_contents($this->path());
        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, array<string, mixed>> $data */
    private function write(array $data): void
    {
        $path = $this->path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        @file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function relative(string $timestamp): string
    {
        if ($timestamp === '' || $timestamp === '-') {
            return '-';
        }

        try {
            $seconds = max(0, now()->getTimestamp() - Carbon::parse($timestamp)->getTimestamp());
        } catch (\Throwable) {
            return '-';
        }

        return match (true) {
            $seconds < 10 => 'baru saja',
            $seconds < 60 => "{$seconds} detik lalu",
            $seconds < 3600 => floor($seconds / 60).' menit lalu',
            $seconds < 86400 => floor($seconds / 3600).' jam lalu',
            default => floor($seconds / 86400).' hari lalu',
        };
    }
}
