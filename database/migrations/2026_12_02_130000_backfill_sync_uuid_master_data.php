<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Isi sync_uuid master data yang masih kosong secara deterministik.
 *
 * Cloud dan client dipetakan ke UUID yang SAMA dari natural key (nama/slug),
 * sehingga produk tidak lagi bergantung pada master "nama" yang bisa diubah.
 * UUID yang sudah ada tidak disentuh.
 */
return new class extends Migration
{
    /** @return array<int, array{0: string, 1: string, 2: string}> */
    private function spec(): array
    {
        return [
            ['brands', 'brand', 'nama'],
            ['kategori_produk', 'kategori', 'slug'],
            ['kualitas_produk', 'kualitas', 'nama'],
        ];
    }

    private function uuid(string $naturalKey): string
    {
        $hash = md5($naturalKey);

        return substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-5'.substr($hash, 13, 3)
            .'-'.substr($hash, 16, 4).'-'.substr($hash, 20, 12);
    }

    private function naturalValue(object $row, string $column): string
    {
        return mb_strtolower(trim((string) ($row->{$column} ?? '')));
    }

    public function up(): void
    {
        foreach ($this->spec() as [$table, $prefix, $keyColumn]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sync_uuid')
                || ! Schema::hasColumn($table, $keyColumn)) {
                continue;
            }

            $used = DB::table($table)->whereNotNull('sync_uuid')
                ->pluck('sync_uuid')->filter()->map(fn ($v) => (string) $v)->all();

            $rows = DB::table($table)->whereNull('sync_uuid')->orWhere('sync_uuid', '')->orderBy('id')->get();
            foreach ($rows as $row) {
                $natural = $this->naturalValue($row, $keyColumn);
                if ($natural === '') {
                    continue;
                }

                $candidate = $this->uuid($prefix.'|'.$natural);
                $suffix = 1;
                while (in_array($candidate, $used, true)) {
                    $candidate = $this->uuid($prefix.'|'.$natural.'|'.$suffix++);
                }

                DB::table($table)->where('id', $row->id)->update(['sync_uuid' => $candidate]);
                $used[] = $candidate;
            }
        }
    }

    public function down(): void
    {
        foreach ($this->spec() as [$table, $prefix, $keyColumn]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sync_uuid')
                || ! Schema::hasColumn($table, $keyColumn)) {
                continue;
            }

            foreach (DB::table($table)->whereNotNull('sync_uuid')->get() as $row) {
                $natural = $this->naturalValue($row, $keyColumn);
                if ($natural !== '' && (string) $row->sync_uuid === $this->uuid($prefix.'|'.$natural)) {
                    DB::table($table)->where('id', $row->id)->update(['sync_uuid' => null]);
                }
            }
        }
    }
};
