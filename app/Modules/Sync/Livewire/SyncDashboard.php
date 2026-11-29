<?php

namespace App\Modules\Sync\Livewire;

use App\Modules\Sync\Http\Controllers\SyncStatusController;
use App\Modules\Sync\Models\HybridSyncInbox;
use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Services\SyncClientMonitorService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.backoffice')]
class SyncDashboard extends Component
{
    public array $status = [];

    public array $outbox = [];

    public array $inbox = [];

    public array $tables = [];

    public array $clients = [];

    public int $inboxCount = 0;

    public string $message = '';

    public string $filter = 'semua';

    public ?array $detail = null;

    public function mount(): void
    {
        $this->refreshStatus(probe: true);
    }

    /** Dipanggil wire:poll tiap 5 detik — tanpa probe agar tidak menembak HTTP tiap refresh. */
    public function refreshStatus(bool $probe = false): void
    {
        $this->status = app(SyncStatusController::class)->buildStatusData(probeRemote: $probe);

        try {
            $this->clients = app(SyncClientMonitorService::class)->snapshot();
        } catch (\Throwable) {
            $this->clients = [];
        }
        $this->inboxCount = HybridSyncInbox::count();

        $this->outbox = HybridSyncOutbox::query()
            ->latest()
            ->limit(50)
            ->get(['sync_uuid', 'event_type', 'entity_type', 'entity_id', 'status', 'attempts', 'last_error', 'created_at', 'updated_at', 'synced_at'])
            ->map(fn ($row) => [
                'sync_uuid' => (string) $row->sync_uuid,
                'event_type' => (string) $row->event_type,
                'entity' => trim(((string) $row->entity_type).' #'.$row->entity_id),
                'status' => (string) $row->status,
                'attempts' => (int) $row->attempts,
                'error' => (string) ($row->last_error ?? ''),
                'created_at' => optional($row->created_at)->format('d M H:i:s'),
                'updated_at' => optional($row->updated_at)->format('d M H:i:s'),
                'synced_at' => optional($row->synced_at)->format('d M H:i:s') ?: '-',
                'problem' => in_array($row->status, ['failed', 'pending', 'processing'], true),
            ])
            ->all();

        $this->inbox = HybridSyncInbox::query()
            ->latest()
            ->limit(50)
            ->get(['sync_uuid', 'event_type', 'source_node', 'status', 'error_message', 'created_at', 'processed_at'])
            ->map(fn ($row) => [
                'sync_uuid' => (string) $row->sync_uuid,
                'event_type' => (string) $row->event_type,
                'source_node' => (string) $row->source_node,
                'status' => (string) $row->status,
                'error' => (string) ($row->error_message ?? ''),
                'created_at' => optional($row->created_at)->format('d M H:i:s'),
                'processed_at' => optional($row->processed_at)->format('d M H:i:s') ?: '-',
                'problem' => $row->status !== 'processed',
            ])
            ->all();

        try {
            $this->tables = app(SyncStatusController::class)->buildStatusData()['tables'] ?? [];
        } catch (\Throwable) {
            $this->tables = [];
        }
    }

    /** Buka panel detail event (payload lengkap) dari baris yang diklik. */
    public function lihatDetail(string $kind, string $syncUuid): void
    {
        $uuid = trim($syncUuid);
        if ($uuid === '') {
            return;
        }

        if ($kind === 'client') {
            $node = $uuid;
            $client = collect($this->clients)->firstWhere('node_id', $node);
            if (! is_array($client)) {
                return;
            }

            $this->detail = [
                'kind' => 'Detail Client / Node',
                'title' => $node,
                'status' => $client['online'] ? 'online' : 'offline',
                'rows' => [
                    ['Status', $client['online'] ? 'ONLINE' : 'OFFLINE'],
                    ['Terakhir terlihat', $client['last_seen_relative'].' ('.$client['last_seen'].')'],
                    ['Permintaan sync', (string) $client['requests']],
                    ['Jenis request terakhir', strtoupper($client['last_kind'])],
                    ['Event terakhir', $client['last_event_type']],
                    ['IP', $client['ip']],
                    ['Mulai dikenal', $client['first_seen']],
                    ['Total event diterima', (string) $client['total_events']],
                    ['Event 24 jam', (string) $client['events_24h']],
                    ['Gagal 24 jam', (string) $client['failed_24h']],
                    ['Total gagal', (string) $client['failed']],
                ],
                'payload' => json_encode(
                    app(SyncClientMonitorService::class)->recentEvents($node),
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ) ?: '-',
            ];

            return;
        }

        if ($kind === 'inbox') {
            $row = HybridSyncInbox::where('sync_uuid', $uuid)->first();
            if (! $row) {
                return;
            }

            $this->detail = [
                'kind' => 'Event Masuk (Inbox)',
                'title' => (string) $row->event_type,
                'status' => (string) $row->status,
                'rows' => [
                    ['Sync UUID', (string) $row->sync_uuid],
                    ['Sumber', (string) $row->source_node],
                    ['Dibuat', optional($row->created_at)->format('d M Y H:i:s')],
                    ['Diproses', optional($row->processed_at)->format('d M Y H:i:s')],
                    ['Error', (string) ($row->error_message ?? '-')],
                ],
                'payload' => 'payload_hash: '.(string) $row->payload_hash,
            ];

            return;
        }

        $row = HybridSyncOutbox::where('sync_uuid', $uuid)->first();
        if (! $row) {
            return;
        }

        $this->detail = [
            'kind' => 'Antrean Keluar (Outbox)',
            'title' => (string) $row->event_type,
            'status' => (string) $row->status,
            'rows' => [
                ['Sync UUID', (string) $row->sync_uuid],
                ['Entitas', trim(((string) $row->entity_type).' #'.$row->entity_id)],
                ['Cabang', (string) ($row->cabang_id ?? '-')],
                ['Attempt', (string) $row->attempts],
                ['Dibuat', optional($row->created_at)->format('d M Y H:i:s')],
                ['Diubah', optional($row->updated_at)->format('d M Y H:i:s')],
                ['Tersinkron', optional($row->synced_at)->format('d M Y H:i:s') ?: '-'],
                ['Error', (string) ($row->last_error ?? '-')],
            ],
            'payload' => $this->ringkasPayload($row->payload),
        ];
    }

    public function tutupDetail(): void
    {
        $this->detail = null;
    }

    public function triggerSync(): void
    {
        $this->authorize('pengaturan.manage');

        if (! ($this->status['enabled'] ?? false)) {
            $this->message = 'Sinkronisasi tidak aktif.';

            return;
        }

        try {
            if (($this->status['node_role'] ?? '') === 'primary_store') {
                Artisan::call('sync:flush', ['--batch' => true, '--sync-now' => true]);
                Artisan::call('sync:pull', ['--all' => true]);
            } else {
                Artisan::call('sync:flush', ['--batch' => true, '--sync-now' => true]);
            }
            $this->message = 'Sinkronisasi manual berhasil dijalankan.';
        } catch (\Throwable $e) {
            $this->message = 'Gagal: '.$e->getMessage();
        }

        $this->refreshStatus(probe: true);
    }

    public function bootstrap(): void
    {
        $this->authorize('pengaturan.manage');

        if (($this->status['node_role'] ?? '') !== 'primary_store') {
            $this->message = 'Bootstrap hanya untuk node client (primary_store).';

            return;
        }

        try {
            Artisan::call('sync:bootstrap', ['--limit' => 200]);
            $this->message = 'Bootstrap dari cloud selesai.';
        } catch (\Throwable $e) {
            $this->message = 'Gagal bootstrap: '.$e->getMessage();
        }

        $this->refreshStatus(probe: true);
    }

    public function render()
    {
        return view('modules.sync.livewire.sync-dashboard');
    }

    /** Payload bisa berisi base64 gambar besar — batasi tampilan panel. */
    private function ringkasPayload(mixed $payload): string
    {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($json)) {
            return '-';
        }

        return mb_strlen($json) > 8000
            ? mb_substr($json, 0, 8000)."\n… (dipotong, ".mb_strlen($json).' karakter)'
            : $json;
    }
}
