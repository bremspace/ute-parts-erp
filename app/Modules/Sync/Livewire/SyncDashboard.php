<?php

namespace App\Modules\Sync\Livewire;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Sync\Http\Controllers\SyncStatusController;
use App\Modules\Sync\Models\HybridSyncInbox;
use App\Modules\Sync\Models\HybridSyncOutbox;
use App\Modules\Sync\Services\SyncClientMonitorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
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

    /** @var array<int, string> Peta id cabang -> "KODE — NAMA". */
    public array $cabangs = [];

    /** @var array<string, int> Peta node_id -> cabang_id yang diatur manual. */
    public array $nodeCabang = [];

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

        // Peta cabang & node harus siap dulu supaya label client/event benar
        // sejak render pertama (sebelum poll 5 detik berikutnya).
        try {
            $this->cabangs = Cabang::query()
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama'])
                ->mapWithKeys(fn ($c) => [$c->id => trim(((string) $c->kode).' — '.((string) $c->nama), ' —')])
                ->all();
        } catch (\Throwable) {
            $this->cabangs = [];
        }

        try {
            $saved = app(KonfigurasiService::class)->get('sync_node_cabang');
            $this->nodeCabang = is_array($saved) ? array_filter($saved, 'is_numeric') : [];
        } catch (\Throwable) {
            $this->nodeCabang = [];
        }

        try {
            $this->clients = collect(app(SyncClientMonitorService::class)->snapshot())
                ->map(function (array $client): array {
                    $client['cabang'] = $this->cabangDariNode((string) $client['node_id']);

                    return $client;
                })
                ->all();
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
                'event_label' => $this->labelEvent((string) $row->event_type),
                'entity_label' => $this->labelEntity((string) $row->entity_type, $row->entity_id),
                'status_label' => $this->labelStatus((string) $row->status),
                'waktu_relatif' => $this->waktuRelatif($row->created_at),
                'error_saran' => $this->saranError((string) ($row->last_error ?? '')),
                'ringkasan' => $this->ringkasanKeluar($row),
                'cabang_label' => $this->labelCabang($row->cabang_id),
                'dari_server' => ($this->status['node_role'] ?? '') === 'cloud_storefront'
                    ? 'Cloud '.($this->status['node_id'] ?? '')
                    : 'Client '.($this->status['node_id'] ?? ''),
                'ke_server' => ($this->status['node_role'] ?? '') === 'cloud_storefront'
                    ? 'Client yang menarik data'
                    : 'Cloud uteparts.id',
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
                'event_label' => $this->labelEvent((string) $row->event_type),
                'status_label' => $this->labelStatus((string) $row->status),
                'waktu_relatif' => $this->waktuRelatif($row->created_at),
                'error_saran' => $this->saranError((string) ($row->error_message ?? '')),
                'ringkasan' => $this->ringkasanMasuk($row),
                'cabang_label' => $this->cabangDariNode((string) $row->source_node),
                'dari_server' => 'Client '.(string) $row->source_node,
                'ke_server' => ($this->status['node_role'] ?? '') === 'cloud_storefront'
                    ? 'Cloud '.($this->status['node_id'] ?? '')
                    : 'Client '.($this->status['node_id'] ?? ''),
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
                'ringkasan' => $client['online']
                    ? "Client {$node} sedang terhubung dan rutin mengirim data ke cloud."
                    : "Client {$node} sudah tidak terhubung. Terakhir terlihat ".$client['last_seen_relative'].'.',
                'rows' => [
                    ['Status', $client['online'] ? 'ONLINE' : 'OFFLINE'],
                    ['Peran', 'Client / toko lokal'],
                    ['Cabang', $client['cabang'] ?? 'Belum ditentukan'],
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
                'title' => $this->labelEvent((string) $row->event_type),
                'status' => (string) $row->status,
                'ringkasan' => $this->ringkasanMasuk($row),
                'rows' => [
                    ['ID sinkronisasi', (string) $row->sync_uuid],
                    ['Dari server', 'Client '.(string) $row->source_node],
                    ['Ke server', ($this->status['node_role'] ?? '') === 'cloud_storefront' ? 'Cloud '.($this->status['node_id'] ?? '') : 'Client '.($this->status['node_id'] ?? '')],
                    ['Cabang', $this->cabangDariNode((string) $row->source_node)],
                    ['Status', $this->labelStatus((string) $row->status)],
                    ['Diterima', optional($row->created_at)->format('d M Y H:i:s').' ('.$this->waktuRelatif($row->created_at).')'],
                    ['Diproses', optional($row->processed_at)->format('d M Y H:i:s')],
                    ['Kesalahan', (string) ($row->error_message ?? '-')],
                    ['Saran', $this->saranError((string) ($row->error_message ?? '')) ?: '-'],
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
            'title' => $this->labelEvent((string) $row->event_type),
            'status' => (string) $row->status,
            'ringkasan' => $this->ringkasanKeluar($row),
            'rows' => [
                ['ID sinkronisasi', (string) $row->sync_uuid],
                ['Data yang dikirim', $this->labelEntity((string) $row->entity_type, $row->entity_id)],
                ['Dari server', ($this->status['node_role'] ?? '') === 'cloud_storefront' ? 'Cloud '.($this->status['node_id'] ?? '') : 'Client '.($this->status['node_id'] ?? '')],
                ['Ke server', ($this->status['node_role'] ?? '') === 'cloud_storefront' ? 'Client yang menarik data' : 'Cloud uteparts.id'],
                ['Cabang', $this->labelCabang($row->cabang_id)],
                ['Status', $this->labelStatus((string) $row->status)],
                ['Percobaan kirim', (string) $row->attempts],
                ['Dibuat', optional($row->created_at)->format('d M Y H:i:s').' ('.$this->waktuRelatif($row->created_at).')'],
                ['Terakhir diubah', optional($row->updated_at)->format('d M Y H:i:s')],
                ['Tersinkron', optional($row->synced_at)->format('d M Y H:i:s') ?: '-'],
                ['Kesalahan', (string) ($row->last_error ?? '-')],
                ['Saran', $this->saranError((string) ($row->last_error ?? '')) ?: '-'],
            ],
            'payload' => $this->ringkasPayload($row->payload),
        ];
    }

    public function tutupDetail(): void
    {
        $this->detail = null;
    }

    /** Sembunyikan client yang sudah tidak aktif dari daftar pantauan. */
    public function hapusClient(string $nodeId): void
    {
        $this->authorize('pengaturan.manage');

        $nodeId = trim($nodeId);
        if ($nodeId === '') {
            return;
        }

        app(SyncClientMonitorService::class)->forget($nodeId);
        $this->message = "Client {$nodeId} dihapus dari daftar pantauan. Riwayat event tetap tersimpan.";
        $this->refreshStatus(probe: false);
    }

    /** Tentukan cabang untuk sebuah node agar label di dashboard tidak menebak-nebak. */
    public function setClientCabang(string $nodeId, mixed $cabangId): void
    {
        $this->authorize('pengaturan.manage');

        $nodeId = trim($nodeId);
        $cabangId = (int) $cabangId;
        if ($nodeId === '' || $cabangId < 1 || ! isset($this->cabangs[$cabangId])) {
            $this->message = 'Cabang tidak valid.';

            return;
        }

        $peta = $this->nodeCabang;
        $peta[$nodeId] = $cabangId;
        app(KonfigurasiService::class)->set('sync_node_cabang', $peta, 'Pemetaan node sync ke cabang');
        $this->message = "Client {$nodeId} sekarang ditandai sebagai {$this->cabangs[$cabangId]}.";
        $this->refreshStatus(probe: false);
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

    private function labelCabang(mixed $id): string
    {
        if ($id === null || $id === '') {
            return 'Semua cabang';
        }

        return $this->cabangs[(int) $id] ?? 'Cabang #'.$id;
    }

    /** Petakan node ke cabang: pakai kode/nama bila bisa, otherwise cabang tunggal. */
    private function cabangDariNode(string $nodeId): string
    {
        if (isset($this->nodeCabang[$nodeId], $this->cabangs[(int) $this->nodeCabang[$nodeId]])) {
            return $this->cabangs[(int) $this->nodeCabang[$nodeId]];
        }
        if ($this->cabangs === []) {
            return 'Belum ditentukan';
        }
        if (count($this->cabangs) === 1) {
            return (string) reset($this->cabangs);
        }

        $atas = mb_strtoupper($nodeId);
        foreach ($this->cabangs as $label) {
            foreach (explode('—', $label) as $potongan) {
                $potongan = trim($potongan);
                if ($potongan !== '' && mb_strpos($atas, mb_strtoupper($potongan)) !== false) {
                    return $label;
                }
            }
        }

        return 'Belum ditentukan — pilih di daftar client';
    }

    /** Nama event yang bisa dibaca orang awam, bukan kode teknis. */
    private function labelEvent(string $event): string
    {
        $peta = [
            'produk.upsert' => 'Data produk diperbarui',
            'tipe_hp.upsert' => 'Tipe HP diperbarui',
            'pelanggan.upsert' => 'Data pelanggan diperbarui',
            'servis.update' => 'Status servis diubah',
            'servis.estimasi' => 'Estimasi servis dikirim',
            'transaksi.pos' => 'Transaksi kasir dikirim',
            'transaksi.pos_cloud' => 'Transaksi toko diterima cloud',
            'transaksi.void' => 'Transaksi dibatalkan',
            'notifikasi_keluar.upsert' => 'Notifikasi keluar dicatat',
            'stok.mutasi' => 'Perubahan stok',
            'stok.snapshot' => 'Stok keseluruhan',
            'order.online_new' => 'Pesanan online baru',
            'order.online_paid' => 'Pesanan online lunas',
            'order.online_status' => 'Status pesanan online berubah',
            'jurnal.upsert' => 'Jurnal akuntansi diperbarui',
            'user.upsert' => 'Akun pengguna diperbarui',
            'role.upsert' => 'Role & hak akses diperbarui',
            'cabang.upsert' => 'Data cabang diperbarui',
            'media.upload' => 'Foto produk diunggah',
            'media.delete' => 'Foto produk dihapus',
            'web_konsumen_settings.upsert' => 'Pengaturan toko online diubah',
            'audit_logs.upsert' => 'Log aktivitas dikirim',
            'harga_tier.upsert' => 'Harga bertingkat diperbarui',
            'brand.upsert' => 'Brand produk diperbarui',
            'kategori.upsert' => 'Kategori produk diperbarui',
            'satuan.upsert' => 'Satuan produk diperbarui',
            'kualitas.upsert' => 'Grade kualitas diperbarui',
        ];

        if (isset($peta[$event])) {
            return $peta[$event];
        }

        return 'Perubahan '.Str::replace(['.', '_'], ' ', $event);
    }

    /** Nama entitas tanpa nama class PHP. */
    private function labelEntity(string $type, mixed $id): string
    {
        $nama = class_basename($type) ?: $type;
        $peta = [
            'Produk' => 'Produk',
            'SkuVariant' => 'Varian produk',
            'TiketServis' => 'Tiket servis',
            'Transaksi' => 'Transaksi',
            'NotifikasiKeluar' => 'Notifikasi',
            'JurnalHeader' => 'Jurnal',
            'Pelanggan' => 'Pelanggan',
            'User' => 'Pengguna',
            'StokItem' => 'Stok',
            'OrderOnline' => 'Pesanan online',
        ];

        return ($peta[$nama] ?? Str::headline($nama)).' #'.$id;
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            'synced' => 'Tersinkron',
            'processed' => 'Sudah diproses',
            'pending' => 'Menunggu dikirim',
            'processing' => 'Sedang diproses',
            'failed', 'error' => 'Gagal',
            default => Str::ucfirst($status),
        };
    }

    private function waktuRelatif(mixed $timestamp): string
    {
        if (! $timestamp) {
            return '-';
        }

        try {
            return Carbon::parse((string) $timestamp)->diffForHumans();
        } catch (\Throwable) {
            return '-';
        }
    }

    /** Saran perbaikan singkat untuk error yang paling sering muncul. */
    private function saranError(string $error): string
    {
        if ($error === '') {
            return '';
        }

        $aturan = [
            'Disk got full' => 'Disk server penuh. Bersihkan file sementara / backup lama.',
            'No space left' => 'Disk server penuh. Bersihkan file sementara / backup lama.',
            'MISCONF Redis' => 'Redis gagal menyimpan data. Cek disk & service Redis.',
            'Unknown column' => 'Struktur database antar node belum sama. Jalankan migrate di node tujuan.',
            'Duplicate entry' => 'Data sudah ada di tujuan. Biasanya aman, tapi cek apakah isinya sudah sesuai.',
            'Referensi relasi' => 'Data induk belum tersedia di tujuan. Event akan dicoba lagi setelah data induk masuk.',
            'foreign key constraint' => 'Data yang terkait belum ada di tujuan. Periksa urutan sinkronisasi.',
            'SQLSTATE' => 'Ada masalah query di database tujuan. Periksa log aplikasi.',
        ];

        foreach ($aturan as $kunci => $saran) {
            if (stripos($error, $kunci) !== false) {
                return $saran;
            }
        }

        return 'Periksa log aplikasi pada node tujuan untuk detail teknis.';
    }

    private function ringkasanKeluar(mixed $row): string
    {
        $event = $this->labelEvent((string) $row->event_type);
        $entitas = $this->labelEntity((string) $row->entity_type, $row->entity_id);
        $status = $this->labelStatus((string) $row->status);

        return "Perubahan {$event} untuk {$entitas} dikirim dari node ini ke cloud. Status: {$status}.";
    }

    private function ringkasanMasuk(mixed $row): string
    {
        $event = $this->labelEvent((string) $row->event_type);
        $sumber = (string) $row->source_node;
        $status = $this->labelStatus((string) $row->status);

        return "Cloud menerima {$event} dari client {$sumber}. Status: {$status}.";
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
