<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class KategoriBackfillUrutanCommand extends Command
{
    protected $signature = 'kategori:backfill-urutan {--force : Jalankan perubahan (default: dry-run)}';

    protected $description = 'Isi urutan kategori yang masih 0/null tanpa mengubah urutan manual yang sudah ada';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $rows = DB::table('kategori_produk')
            ->select('id', 'parent_id', 'urutan', 'nama')
            ->orderBy('id')
            ->get();

        $missing = $rows->filter(fn ($r) => (int) ($r->urutan ?? 0) <= 0);
        if ($missing->isEmpty()) {
            $this->info('Tidak ada kategori dengan urutan kosong. Tidak ada perubahan.');

            return self::SUCCESS;
        }

        $updates = [];
        foreach ($missing->groupBy(fn ($r) => (int) ($r->parent_id ?? 0)) as $sibling) {
            $parentId = (int) ($sibling->first()->parent_id ?? 0);
            $next = (int) (DB::table('kategori_produk')
                ->where(function ($q) use ($parentId) {
                    if ($parentId === 0) {
                        $q->whereNull('parent_id')->orWhere('parent_id', 0);
                    } else {
                        $q->where('parent_id', $parentId);
                    }
                })
                ->where('urutan', '>', 0)
                ->max('urutan') ?? 0);

            foreach ($sibling as $row) {
                $next++;
                $updates[$row->id] = $next;
                $this->line(sprintf('  #%d %s -> urutan %d', $row->id, $row->nama, $next));
            }
        }

        if (! $force) {
            $this->warn('DRY-RUN: '.count($updates).' kategori akan diubah. Jalankan dengan --force untuk menyimpan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($updates) {
            foreach ($updates as $id => $urutan) {
                DB::table('kategori_produk')->where('id', $id)->update(['urutan' => $urutan]);
            }
        });

        Cache::forget('shop.categories.tree.v1');

        $this->info('Selesai: '.count($updates).' kategori diberi urutan.');

        return self::SUCCESS;
    }
}
