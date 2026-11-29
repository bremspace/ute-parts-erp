<?php

namespace App\Console\Commands;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\OnlineOrderStatusSyncService;
use App\Modules\Sync\Services\SyncBootstrapService;
use Illuminate\Console\Command;

/**
 * Kirim seluruh data lokal ke cloud lewat outbox.
 *
 * Dipakai hanya saat memang diperlukan (mis. node lama belum pernah push).
 * TIDAK dijadwalkan otomatis karena dapat menimpa master cloud dengan data
 * lokal yang lebih lama.
 */
class SyncPushAllCommand extends Command
{
    protected $signature = 'sync:push-all
        {--table=* : Batasi pada tabel tertentu (boleh diulang)}
        {--limit=500 : Baris per halaman}';

    protected $description = 'Push semua data lokal ke cloud lewat antrean sync';

    public function handle(SyncBootstrapService $bootstrap): int
    {
        if (! config('sync.enabled')) {
            $this->error('Hybrid sync nonaktif.');

            return self::FAILURE;
        }

        $semua = collect($bootstrap->tables())->pluck('table')->all();
        $tableOption = array_values((array) $this->option('table'));
        $tables = $tableOption !== []
            ? array_values(array_intersect($tableOption, $semua))
            : $semua;
        $limit = max(1, min(500, (int) $this->option('limit')));

        $total = 0;
        $outbox = app(HybridSyncOutboxService::class);

        foreach ($tables as $table) {
            $offset = 0;
            $jumlah = 0;
            do {
                $events = $bootstrap->export($table, $limit, $offset);
                foreach ($events as $event) {
                    $payload = $event['payload'] ?? [];
                    if (! is_array($payload)) {
                        continue;
                    }

                    $modelClass = (string) ($event['entity_type'] ?? '');
                    if (! class_exists($modelClass)) {
                        continue;
                    }

                    $outbox->enqueue(
                        (string) ($event['event_type'] ?? "{$table}.upsert"),
                        new $modelClass,
                        $payload,
                        $payload['cabang_id'] ?? null
                    );
                    $jumlah++;
                    $total++;
                }
                $offset += $limit;
            } while (count($events) === $limit);

            $this->line("{$table}: {$jumlah} baris masuk antrean.");
        }

        // Status order online yang diproses kasir lokal tidak ikut event transaksi.pos,
        // jadi dikirim terpisah agar cloud tidak mandek di status lama.
        $jumlahStatus = 0;
        foreach (Transaksi::query()
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')->orWhere('sumber', 'like', 'channel:%');
            })
            ->orderBy('id')
            ->get() as $trx) {
            app(OnlineOrderStatusSyncService::class)->kirim($trx);
            $jumlahStatus++;
        }

        $this->info("Selesai. Total {$total} event + {$jumlahStatus} status order masuk antrean. Jalankan sync:flush --batch untuk mengirim.");

        return self::SUCCESS;
    }
}
