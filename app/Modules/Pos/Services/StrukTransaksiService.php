<?php

namespace App\Modules\Pos\Services;

use App\Modules\Pos\Models\Transaksi;

/**
 * Satu-satunya sumber data diskon untuk struk (WA, thermal, cetak ulang, online).
 *
 * Database transaksi tidak menyimpan diskon member/kemasan per transaksi, jadi
 * keduanya diurai dari selisih harga retail vs harga jual tiap item. Item yang
 * dibeli dalam satuan konversi (box/dus) dibaca sebagai diskon kemasan; sisanya
 * diskon member.
 */
class StrukTransaksiService
{
    private function breakdownTeks($item, int $qty, float $konversi, string $satuan): string
    {
        if ($konversi <= 1 || $qty <= 0) {
            return '';
        }
        $box = intdiv($qty, (int) round($konversi));
        $sisa = $qty % (int) round($konversi);
        if ($box <= 0) {
            return '';
        }

        return $box.' '.strtoupper($satuan).($sisa > 0 ? ' + '.$sisa.' PCS' : '');
    }

    /** @return array<string, mixed> */
    public function build(Transaksi $transaksi): array
    {
        $transaksi->loadMissing(['items.produk']);

        $items = [];
        $diskonMember = 0.0;
        $diskonKemasan = 0.0;

        foreach ($transaksi->items as $item) {
            $hargaJual = (float) $item->harga_satuan;
            $retailDasar = (float) ($item->produk?->harga_jual_retail
                ?: ($item->harga_retail ?: ($hargaJual + (float) $item->diskon_nominal)));
            $qty = (int) $item->jumlah;
            $konversi = (float) ($item->konversi ?? 1);
            $satuan = (string) ($item->satuan ?: 'pcs');

            // Sama dengan logika cetak ulang lama: harga retail master dikonversi
            // ke satuan jual (box/dus) sebelum dibandingkan dengan harga jual.
            $retailPerUnit = $retailDasar;
            if ($konversi > 1 && $satuan !== ($item->produk?->satuan ?: 'pcs')) {
                $retailPerUnit = round($retailDasar * $konversi, 2);
            }
            $subtotalRetail = round($retailPerUnit * $qty, 2);
            $subtotal = (float) $item->subtotal;
            $selisih = max(0.0, round($subtotalRetail - $subtotal, 2));
            $adalahKemasan = $konversi > 1 && strtolower($satuan) !== 'pcs';

            if ($adalahKemasan) {
                $diskonKemasan += $selisih;
            } else {
                $diskonMember += $selisih;
            }

            $items[] = [
                'nama' => $item->produk?->nama ?? 'Produk',
                'sku' => $item->produk?->sku ?? '-',
                'qty' => $qty,
                'jumlah' => $qty,
                'satuan' => $satuan,
                'konversi' => $konversi,
                'harga' => $hargaJual,
                'harga_retail' => $retailPerUnit,
                'diskon_per_unit' => max(0.0, round($retailPerUnit - $hargaJual, 2)),
                'diskon_total' => $selisih,
                'subtotal_retail' => $subtotalRetail,
                'subtotal' => $subtotal,
                'breakdown' => $this->breakdownTeks($item, $qty, $konversi, $satuan),
                'alasan_harga' => $adalahKemasan ? 'Diskon Kemasan' : 'Diskon Member',
                'catatan' => $item->catatan ?: null,
            ];
        }

        $subtotalRetail = round(array_sum(array_column($items, 'subtotal_retail')), 2);
        $subtotal = (float) $transaksi->subtotal;
        $diskonPartai = (float) ($transaksi->diskon_partai ?? 0);
        $diskonVoucher = (float) ($transaksi->diskon_voucher ?? 0);
        $diskonPoin = (float) ($transaksi->diskon_poin ?? 0);
        $diskonPersen = (float) ($transaksi->diskon_persen ?? 0);
        $diskonKasir = (float) ($transaksi->diskon_nominal ?? 0);
        if ($diskonPersen > 0) {
            $diskonKasir += round($subtotal * $diskonPersen / 100, 2);
        }

        // Pastikan total potongan item selalu sama dengan selisih retail-subtotal
        // walaupun ada pembulatan per item.
        $selisihTotal = round($subtotalRetail - $subtotal, 2);
        $terhitung = round($diskonMember + $diskonKemasan, 2);
        if (abs($selisihTotal - $terhitung) > 0.01) {
            $diskonMember = max(0.0, round($diskonMember + ($selisihTotal - $terhitung), 2));
        }

        // Hitung ulang dari komponen yang tampil di struk. Data lama kadang
        // menyimpan dpp yang tidak lagi cocok setelah diskon diubah.
        $dpp = max(0.0, round($subtotal - $diskonPartai - $diskonVoucher - $diskonPoin - $diskonKasir, 2));

        return [
            'items' => $items,
            'subtotal_retail' => $subtotalRetail,
            'subtotal' => $subtotal,
            'diskon_member' => round($diskonMember, 2),
            'diskon_kemasan' => round($diskonKemasan, 2),
            // Alias lama supaya caller/template lama tidak putus.
            'diskon_tier' => round($diskonMember, 2),
            'diskon_box' => round($diskonKemasan, 2),
            'diskon_partai' => $diskonPartai,
            'diskon_voucher' => $diskonVoucher,
            'voucher' => $transaksi->voucher_kode ? "{$transaksi->voucher_kode} (-Rp ".number_format($diskonVoucher, 0, ',', '.').')' : null,
            'diskon_poin' => $diskonPoin,
            'diskon_persen' => $diskonPersen,
            'diskon_kasir' => round($diskonKasir, 2),
            'diskon' => round($diskonKasir, 2),
            'dpp' => $dpp,
            'pajak' => (float) ($transaksi->pajak_nominal ?? 0),
            'total' => (float) $transaksi->total_akhir,
            'hemat_total' => round($diskonMember + $diskonKemasan + $diskonPartai + $diskonVoucher + $diskonPoin + $diskonKasir, 2),
        ];
    }
}
