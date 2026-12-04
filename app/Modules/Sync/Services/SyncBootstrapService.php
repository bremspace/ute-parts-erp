<?php

namespace App\Modules\Sync\Services;

use App\Models\User;
use App\Modules\Akunting\Models\AkunCOA;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Pos\Models\HargaTier;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Servis\Models\JenisServis;
use App\Modules\Sync\BackofficeSyncRegistry;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\ProdukBarcode;
use App\Modules\Wms\Models\ProdukSatuanKonversi;
use App\Modules\Wms\Models\SatuanUnit;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Models\Supplier;
use App\Modules\Wms\Models\TipeHp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data canonical yang boleh di-bootstrap dari cloud ke client.
 *
 * Hanya tabel yang punya sync_uuid yang ikut. Kolom sensitif/terenkripsi
 * sengaja dibuang supaya APP_KEY tiap node tidak perlu sama.
 */
class SyncBootstrapService
{
    /** @var array<string, class-string<Model>> */
    public const MODEL_MAP = [
        'kategori_produk' => KategoriProduk::class,
        'brands' => Brand::class,
        'kualitas_produk' => KualitasProduk::class,
        'satuan_unit' => SatuanUnit::class,
        'tipe_hp' => TipeHp::class,
        'produk' => Produk::class,
        'sku_variants' => SkuVariant::class,
        'produk_satuan_konversi' => ProdukSatuanKonversi::class,
        'produk_barcode' => ProdukBarcode::class,
        'harga_tier' => HargaTier::class,
        'pelanggan' => Pelanggan::class,
        'tier_memberships' => TierMembership::class,
        'cabang' => Cabang::class,
        'gudang' => Gudang::class,
        'supplier' => Supplier::class,
        'akun_coa' => AkunCOA::class,
        'jenis_servis' => JenisServis::class,
    ];

    /**
     * Tabel tambahan untuk "seed penuh" dari cloud ke client.
     * Sengaja dipisah dari MODEL_MAP karena tidak punya sync_uuid fisik.
     */
    private const SEED_TABLES = ['users', 'transaksi', 'stok_items'];

    private const SENSITIVE = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_backup_codes',
        'api_token',
        'api_key',
        'api_secret',
        'token',
        'secret',
    ];

    /** @return array<int, array{table: string, count: int}> */
    public function tables(): array
    {
        $out = [];
        foreach (array_keys(self::MODEL_MAP) as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sync_uuid')) {
                continue;
            }
            $out[] = [
                'table' => $table,
                'count' => (int) DB::table($table)->count(),
            ];
        }

        // Semua tabel bisnis backoffice yang punya definisi sinkronisasi generik.
        $already = array_merge(array_keys(self::MODEL_MAP), self::SEED_TABLES);
        foreach (array_keys(BackofficeSyncRegistry::tables()) as $table) {
            if (in_array($table, $already, true) || ! Schema::hasTable($table)) {
                continue;
            }
            $out[] = [
                'table' => $table,
                'count' => (int) DB::table($table)->count(),
            ];
        }

        // Urutan penting: user dulu, transaksi, stok snapshot terakhir agar angka cloud yang menang.
        foreach (self::SEED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $out[] = [
                'table' => $table,
                'count' => (int) DB::table($table)->count(),
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function export(string $table, int $limit, int $offset): array
    {
        if ($table === 'users') {
            return $this->exportUsers($limit, $offset);
        }
        if ($table === 'transaksi') {
            return $this->exportTransaksi($limit, $offset);
        }
        if ($table === 'stok_items') {
            return $this->exportStokSnapshot($limit, $offset);
        }
        if (isset(BackofficeSyncRegistry::tables()[$table])) {
            return $this->exportRegistryTable($table, $limit, $offset);
        }

        $modelClass = self::MODEL_MAP[$table] ?? null;
        if ($modelClass === null || ! class_exists($modelClass)) {
            return [];
        }
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sync_uuid')) {
            return [];
        }

        $columns = Schema::getColumnListing($table);
        $select = array_values(array_filter($columns, function (string $column) use ($table): bool {
            // Password customer sengaja ikut supaya pelanggan cloud bisa login di client.
            if ($table === 'pelanggan' && $column === 'password') {
                return true;
            }
            foreach (self::SENSITIVE as $needle) {
                if ($column === $needle || str_ends_with($column, '_'.$needle)) {
                    return false;
                }
            }

            return true;
        }));

        return $modelClass::query()
            ->orderBy('id')
            ->limit(max(1, min(500, $limit)))
            ->offset(max(0, $offset))
            ->get($select)
            ->map(function (Model $row) use ($table): array {
                $attributes = $row->getAttributes();
                foreach (['id', 'created_by', 'updated_by'] as $key) {
                    unset($attributes[$key]);
                }
                $attributes['_refs'] = $this->buildForeignRefs($table, $attributes);

                return [
                    'sync_uuid' => (string) ($attributes['sync_uuid'] ?? ''),
                    'event_type' => $table.'.upsert',
                    'entity_type' => self::MODEL_MAP[$table],
                    'payload' => $attributes,
                    'source_node' => (string) config('sync.node_id', 'CLOUD'),
                    'created_at' => now()->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * Bangun referensi natural key untuk FK agar processor bisa memetakan ID
     * cloud ke ID lokal walaupun urutan seed berbeda.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, array<string, mixed>>
     */
    private function buildForeignRefs(string $table, array $row): array
    {
        $def = BackofficeSyncRegistry::tables()[$table] ?? [];
        $fkDefs = array_merge(BackofficeSyncRegistry::foreignKeyDefinitions(), $def['extra_fks'] ?? []);
        $refs = [];

        foreach ($fkDefs as $column => $fkDef) {
            if (empty($row[$column])) {
                continue;
            }

            $targetClass = $fkDef['model'] ?? null;
            if (! is_string($targetClass) || ! class_exists($targetClass)) {
                continue;
            }

            $target = new $targetClass;
            $targetTable = $target->getTable();
            if (! Schema::hasTable($targetTable)) {
                continue;
            }

            $natural = (array) ($fkDef['natural'] ?? []);
            $select = array_values(array_unique(array_merge(['id'], $natural)));
            if (Schema::hasColumn($targetTable, 'sync_uuid')) {
                $select[] = 'sync_uuid';
            }

            $targetRow = DB::table($targetTable)->where('id', $row[$column])->first($select);
            if (! $targetRow) {
                continue;
            }

            $ref = [];
            foreach ($natural as $natCol) {
                if (($targetRow->{$natCol} ?? null) !== null) {
                    $ref[$natCol] = $targetRow->{$natCol};
                }
            }
            if (! empty($targetRow->sync_uuid)) {
                $ref['sync_uuid'] = $targetRow->sync_uuid;
            }
            if ($ref !== []) {
                $refs[$column] = $ref;
            }
        }

        return $refs;
    }

    /**
     * Ekspor generik tabel bisnis backoffice lewat definisi BackofficeSyncRegistry.
     *
     * @return array<int, array<string, mixed>>
     */
    private function exportRegistryTable(string $table, int $limit, int $offset): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }

        $columns = Schema::getColumnListing($table);
        $sensitive = array_flip(BackofficeSyncRegistry::SENSITIVE_COLUMNS);
        $generated = array_flip(BackofficeSyncRegistry::GENERATED_COLUMNS);
        $select = array_values(array_filter(
            $columns,
            static fn (string $c): bool => ! isset($sensitive[$c]) && ! isset($generated[$c])
        ));
        $orderColumn = in_array('id', $columns, true) ? 'id' : ($columns[0] ?? 'id');

        $rows = DB::table($table)
            ->orderBy($orderColumn)
            ->limit(max(1, min(500, $limit)))
            ->offset(max(0, $offset))
            ->get($select);

        // Baris yatim di cloud (induk sudah dihapus) tidak boleh dikirim —
        // processor pasti menolak FK non-nullable dan bootstrap jadi gagal.
        if ($table === 'karyawan_riwayat') {
            $rows = $rows->filter(fn ($r) => $r->karyawan_id !== null
                && DB::table('karyawan')->where('id', $r->karyawan_id)->exists())->values();
        }
        if ($table === 'web_reviews') {
            $rows = $rows->filter(fn ($r) => $r->pelanggan_id !== null
                && DB::table('pelanggan')->where('id', $r->pelanggan_id)->exists())->values();
        }

        $def = BackofficeSyncRegistry::tables()[$table];
        $entityType = $def['model'] ?? null;

        return $rows->map(function ($row) use ($table, $entityType): array {
            $attributes = (array) $row;
            $syncUuid = (string) ($attributes['sync_uuid'] ?? '');
            $attributes['_refs'] = $this->buildForeignRefs($table, $attributes);

            return [
                'sync_uuid' => $syncUuid,
                'event_type' => $table.'.upsert',
                'entity_type' => $entityType,
                'source_node' => (string) config('sync.node_id', 'CLOUD'),
                'created_at' => now()->toIso8601String(),
                'payload' => $attributes,
            ];
        })->all();
    }

    /**
     * Direktori user cloud: identitas + hash password + role.
     * Field 2FA / remember_token / token sengaja tidak diekspor.
     *
     * @return array<int, array<string, mixed>>
     */
    private function exportUsers(int $limit, int $offset): array
    {
        $rows = DB::table('users')
            ->orderBy('id')
            ->limit(max(1, min(500, $limit)))
            ->offset(max(0, $offset))
            ->get(['id', 'email', 'name', 'password', 'is_active', 'email_verified_at', 'updated_at']);

        return $rows->map(function ($row): array {
            $roles = DB::table('model_has_roles as mhr')
                ->join('roles as r', 'r.id', '=', 'mhr.role_id')
                ->where('mhr.model_type', User::class)
                ->where('mhr.model_id', $row->id)
                ->pluck('r.name')
                ->all();

            return [
                'sync_uuid' => 'usr-'.md5(strtolower((string) $row->email)),
                'event_type' => 'user.upsert',
                'entity_type' => User::class,
                'source_node' => (string) config('sync.node_id', 'CLOUD'),
                'created_at' => now()->toIso8601String(),
                'payload' => [
                    'email' => strtolower((string) $row->email),
                    'name' => (string) $row->name,
                    'password' => (string) $row->password,
                    'is_active' => (bool) $row->is_active,
                    'email_verified_at' => $row->email_verified_at ? (string) $row->email_verified_at : null,
                    'roles' => $roles,
                    'updated_at' => $row->updated_at ? (string) $row->updated_at : null,
                ],
            ];
        })->all();
    }

    /**
     * Riwayat transaksi cloud untuk seed client baru.
     * seed_mode=true membuat processor meng-upsert transaksi TANPA memotong stok,
     * karena angka stok akhir diambil dari snapshot stok terpisah.
     *
     * @return array<int, array<string, mixed>>
     */
    private function exportTransaksi(int $limit, int $offset): array
    {
        $rows = Transaksi::query()
            ->with(['items.produk', 'items.skuVariant', 'kasir', 'pelanggan'])
            ->orderBy('id')
            ->limit(max(1, min(500, $limit)))
            ->offset(max(0, $offset))
            ->get();

        return $rows->map(function (Transaksi $trx): array {
            $items = $trx->items->map(function ($item): array {
                $produk = $item->produk;
                $variant = $item->skuVariant;

                return [
                    'produk_id' => (int) $item->produk_id,
                    'produk_sync_uuid' => $produk?->getAttribute('sync_uuid'),
                    'produk_slug' => $produk?->getAttribute('slug'),
                    'produk_barcode' => $produk?->getAttribute('barcode'),
                    'sku_variant_id' => $item->sku_variant_id ? (int) $item->sku_variant_id : null,
                    'sku_variant_sku' => $variant?->getAttribute('sku'),
                    'jumlah' => (float) $item->jumlah,
                    'satuan' => (string) ($item->satuan ?: ($produk?->getAttribute('satuan') ?: 'pcs')),
                    'konversi' => max(0.0001, (float) ($item->konversi ?? 1)),
                    'harga_satuan' => (float) $item->harga_satuan,
                    'diskon_nominal' => (float) ($item->diskon_nominal ?? 0),
                    'subtotal' => (float) $item->subtotal,
                    'harga_final' => $item->getAttribute('harga_final') !== null ? (float) $item->harga_final : null,
                    'hpp' => (float) ($item->hpp ?? 0),
                    'catatan' => $item->catatan,
                ];
            })->all();

            $no = (string) ($trx->no_transaksi ?: $trx->id);

            return [
                'sync_uuid' => 'seed-trx-'.$trx->id,
                'event_type' => 'transaksi.pos_cloud',
                'entity_type' => Transaksi::class,
                'source_node' => (string) config('sync.node_id', 'CLOUD'),
                'created_at' => now()->toIso8601String(),
                'payload' => [
                    'id' => (int) $trx->id,
                    'no_transaksi' => $no,
                    'nomor_transaksi' => $no,
                    'offline_uuid' => $trx->offline_uuid,
                    'sumber' => (string) ($trx->sumber ?: 'pos'),
                    'status' => (string) $trx->status,
                    'cabang_id' => $trx->cabang_id ? (int) $trx->cabang_id : null,
                    'kasir_id' => $trx->kasir_id ? (int) $trx->kasir_id : null,
                    'kasir_email' => $trx->kasir?->getAttribute('email'),
                    'kasir_nama' => $trx->kasir?->getAttribute('name'),
                    'pelanggan_id' => $trx->pelanggan_id ? (int) $trx->pelanggan_id : null,
                    'pelanggan_telepon' => $trx->pelanggan?->getAttribute('telepon'),
                    'pelanggan_nama' => $trx->pelanggan?->getAttribute('nama'),
                    'subtotal' => (float) $trx->subtotal,
                    'diskon_persen' => (float) ($trx->diskon_persen ?? 0),
                    'diskon_nominal' => (float) ($trx->diskon_nominal ?? 0),
                    'diskon_poin' => (float) ($trx->diskon_poin ?? 0),
                    'diskon_partai' => (float) ($trx->diskon_partai ?? 0),
                    'total_akhir' => (float) $trx->total_akhir,
                    'metode_bayar' => (string) ($trx->metode_bayar ?: 'tunai'),
                    'jumlah_bayar' => (float) ($trx->jumlah_bayar ?? $trx->total_akhir),
                    'kembalian' => (float) ($trx->kembalian ?? 0),
                    'catatan' => $trx->catatan,
                    'paid_at' => $trx->paid_at?->toIso8601String(),
                    'created_at' => $trx->created_at?->toIso8601String() ?? now()->toIso8601String(),
                    'updated_at' => $trx->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    'items' => $items,
                    'poin_handled_at_source' => true,
                    'seed_mode' => true,
                ],
            ];
        })->all();
    }

    /**
     * Snapshot stok absolut (bukan delta) untuk seed client baru.
     *
     * @return array<int, array<string, mixed>>
     */
    private function exportStokSnapshot(int $limit, int $offset): array
    {
        $rows = DB::table('stok_items as si')
            ->join('produk as p', 'p.id', '=', 'si.produk_id')
            ->join('gudang as g', 'g.id', '=', 'si.gudang_id')
            ->leftJoin('sku_variants as sv', 'sv.id', '=', 'si.sku_variant_id')
            ->leftJoin('rak as r', 'r.id', '=', 'si.rak_id')
            ->select([
                'si.id as stok_id',
                'si.produk_id',
                'p.sync_uuid as produk_sync_uuid',
                'p.barcode as produk_barcode',
                'si.sku_variant_id',
                'sv.sku as sku_variant_sku',
                'si.gudang_id',
                'si.rak_id',
                'r.kode as rak_kode',
                'g.kode as gudang_kode',
                'g.cabang_id',
                'si.jumlah',
            ])
            ->orderBy('si.id')
            ->limit(max(1, min(500, $limit)))
            ->offset(max(0, $offset))
            ->get();

        return $rows->map(function ($row): array {
            $gudangId = (int) $row->gudang_id;
            $produkId = (int) $row->produk_id;
            $variantId = $row->sku_variant_id ? (int) $row->sku_variant_id : 0;

            return [
                'sync_uuid' => 'stk-'.md5("{$gudangId}:{$produkId}:{$variantId}"),
                'event_type' => 'stok.snapshot',
                'entity_type' => StokItem::class,
                'source_node' => (string) config('sync.node_id', 'CLOUD'),
                'created_at' => now()->toIso8601String(),
                'payload' => [
                    'produk_id' => $produkId,
                    'produk_sync_uuid' => $row->produk_sync_uuid,
                    'produk_barcode' => $row->produk_barcode,
                    'sku_variant_id' => $variantId ?: null,
                    'sku_variant_sku' => $row->sku_variant_sku,
                    'gudang_id' => $gudangId,
                    'gudang_kode' => $row->gudang_kode,
                    'rak_id' => $row->rak_id ? (int) $row->rak_id : null,
                    'rak_kode' => $row->rak_kode ?: null,
                    'cabang_id' => $row->cabang_id ? (int) $row->cabang_id : null,
                    'jumlah' => (int) $row->jumlah,
                    'seed_mode' => true,
                ],
            ];
        })->all();
    }
}
