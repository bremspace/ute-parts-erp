<?php

namespace App\Modules\Pos\Services;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Pos\Models\ReturnPenjualanItem;
use App\Modules\Rbac\Models\AktivitasLog;
use App\Modules\Wms\Models\Produk;
use Illuminate\Support\Facades\Storage;

class ReturLabelService
{
    /**
     * @return array<string, mixed>|null
     */
    public function detail(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $item = ReturnPenjualanItem::where('label_token', $token)
            ->with([
                'produk',
                'skuVariant',
                'gudang',
                'rak',
                'supplier',
                'returnPembelian',
                'returnPenjualan.transaksi.pelanggan',
                'returnPenjualan.tukarTransaksi.items.produk',
                'returnPenjualan.cabang',
                'returnPenjualan.user',
            ])
            ->first();

        if (! $item || ! $item->returnPenjualan) {
            return null;
        }

        $retur = $item->returnPenjualan;
        $cfg = app(KonfigurasiService::class)->getLabelReturConfig();

        $tukarPayload = collect($item->tukar_items_payload ?? [])
            ->filter(fn ($t) => is_array($t))
            ->map(fn (array $t) => [
                'produk' => Produk::find((int) ($t['produk_id'] ?? 0))?->nama ?? '-',
                'jumlah' => (float) ($t['jumlah'] ?? 0),
                'harga_satuan' => (float) ($t['harga_satuan'] ?? 0),
            ])
            ->all();

        $audit = [];
        if (! empty($cfg['show_audit'])) {
            $audit = AktivitasLog::where('subject_type', $retur->getMorphClass())
                ->where('subject_id', $retur->id)
                ->latest()
                ->limit(8)
                ->get(['description', 'created_at'])
                ->map(fn ($log) => [
                    'waktu' => optional($log->created_at)->format('d/m/Y H:i:s'),
                    'keterangan' => (string) $log->description,
                ])
                ->all();
        }

        $pelanggan = $retur->pelanggan?->nama ?? $retur->transaksi?->pelanggan?->nama ?? 'Umum';
        $kontak = null;
        if (! empty($cfg['show_customer'])) {
            $kontak = $retur->pelanggan?->telepon ?? $retur->transaksi?->pelanggan?->telepon ?? null;
        }

        return [
            'token' => $item->label_token,
            'config' => $cfg,
            'url_detail' => rtrim((string) ($cfg['public_base_url'] ?: url('/')), '/').'/retur-label/'.$item->label_token,
            'url_cetak' => rtrim((string) ($cfg['public_base_url'] ?: url('/')), '/').'/retur-label/'.$item->label_token.'/print',
            'retur' => [
                'id' => $retur->id,
                'no_return' => $retur->no_return,
                'no_transaksi_asal' => $retur->transaksi?->no_transaksi ?? '-',
                'no_transaksi_tukar' => $retur->tukarTransaksi?->no_transaksi ?? '-',
                'tanggal' => optional($retur->tanggal)->format('d/m/Y') ?: '-',
                'status' => $retur->status,
                'tipe_penyelesaian' => $retur->tipe_penyelesaian,
                'metode_pengembalian' => $retur->metode_pengembalian,
                'metode_bayar_selisih' => $retur->metode_bayar_selisih,
                'jumlah' => (float) $retur->jumlah,
                'selisih_nominal' => (float) ($retur->selisih_nominal ?? 0),
                'jumlah_bayar_selisih' => (float) ($retur->jumlah_bayar_selisih ?? 0),
                'kembalian_selisih' => (float) ($retur->kembalian_selisih ?? 0),
                'alasan' => $retur->alasan,
                'catatan_qc' => $retur->catatan_qc,
                'channel' => $retur->channel,
                'kasir' => $retur->user?->name ?? '-',
                'cabang' => $retur->cabang?->nama ?? '-',
                'pelanggan' => $pelanggan,
                'telepon_pelanggan' => $kontak,
                'dibuat' => optional($retur->created_at)->format('d/m/Y H:i:s'),
                'sync_uuid' => $retur->sync_uuid,
            ],
            'item' => [
                'id' => $item->id,
                'produk' => $item->produk?->nama ?? '-',
                'kode_produk' => $item->produk?->kode ?? '-',
                'barcode_produk' => $item->produk?->barcode ?? '-',
                'sku' => $item->skuVariant?->sku ?? $item->produk?->skuVariants->first()?->sku ?? '-',
                'satuan' => $item->satuan,
                'konversi' => (float) $item->konversi,
                'jumlah' => (float) $item->jumlah,
                'harga_satuan' => (float) $item->harga_satuan,
                'subtotal' => (float) $item->subtotal,
                'ppn_nominal' => (float) $item->ppn_nominal,
                'hpp' => (float) $item->hpp,
                'kondisi_barang' => strtoupper((string) $item->kondisi_barang),
                'alasan' => $item->alasan,
                'status_karantina' => $item->status_karantina,
                'gudang' => $item->gudang?->nama ?? '-',
                'gudang_kode' => $item->gudang?->kode ?? '-',
                'rak' => $item->rak ? trim(($item->rak->kode ?? '').' '.($item->rak->nama ?? '')) : '-',
                'supplier' => $item->supplier?->nama ?? '-',
                'return_pembelian' => $item->returnPembelian?->no_return ?? ($item->return_pembelian_id ? '#'.$item->return_pembelian_id : '-'),
                'nomor_seri' => array_values(array_filter((array) ($item->nomor_seri ?? []))),
                'tukar_items' => $tukarPayload,
                'sync_uuid' => $item->sync_uuid,
                'dibuat' => optional($item->created_at)->format('d/m/Y H:i:s'),
                'diupdate' => optional($item->updated_at)->format('d/m/Y H:i:s'),
            ],
            'foto' => $this->fotoUrls([
                ...(array) ($item->foto_bukti ?? []),
                ...(array) ($retur->foto_bukti ?? []),
            ]),
            'audit' => $audit,
        ];
    }

    /**
     * @param  array<int, mixed>  $foto
     * @return list<string>
     */
    private function fotoUrls(array $foto): array
    {
        $urls = [];
        foreach ($foto as $entry) {
            if (is_array($entry)) {
                $entry = $entry['url'] ?? $entry['path'] ?? $entry['thumb'] ?? '';
            }
            $path = trim((string) $entry);
            if ($path === '') {
                continue;
            }
            $urls[] = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
                ? $path
                : Storage::url($path);
        }

        return array_values(array_unique($urls));
    }
}
