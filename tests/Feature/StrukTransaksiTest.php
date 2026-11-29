<?php

namespace Tests\Feature;

use App\Modules\Notifikasi\Services\WaTemplateService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Models\TransaksiItem;
use App\Modules\Pos\Services\EscPosWriter;
use App\Modules\Pos\Services\StrukTransaksiService;
use App\Modules\Wms\Models\Produk;
use Tests\TestCase;

class StrukTransaksiTest extends TestCase
{
    private function transaksiUji(): Transaksi
    {
        $box = new TransaksiItem([
            'produk_id' => 1, 'jumlah' => 1, 'satuan' => 'box', 'konversi' => 10,
            'harga_satuan' => 130000, 'harga_retail' => 13130, 'subtotal' => 130000,
        ]);
        $box->setRelation('produk', new Produk([
            'nama' => 'Barang Box', 'sku' => 'BOX', 'satuan' => 'pcs', 'harga_jual_retail' => 13130,
        ]));

        $member = new TransaksiItem([
            'produk_id' => 2, 'jumlah' => 2, 'satuan' => 'pcs', 'konversi' => 1,
            'harga_satuan' => 90000, 'harga_retail' => 100000,
            'diskon_nominal' => 10000, 'subtotal' => 180000,
        ]);
        $member->setRelation('produk', new Produk([
            'nama' => 'Barang Member', 'sku' => 'MBR', 'satuan' => 'pcs', 'harga_jual_retail' => 100000,
        ]));

        $trx = new Transaksi([
            'no_transaksi' => 'TEST-STRUK', 'subtotal' => 310000,
            'diskon_partai' => 5000, 'diskon_poin' => 2000,
            'diskon_nominal' => 1000, 'diskon_persen' => 10,
            'pajak_nominal' => 0, 'total_akhir' => 271000,
        ]);
        $trx->setRelation('items', collect([$box, $member]));

        return $trx;
    }

    public function test_perhitungan_diskon_seimbang(): void
    {
        $d = app(StrukTransaksiService::class)->build($this->transaksiUji());

        $this->assertEquals(1300, $d['diskon_kemasan']);
        $this->assertEquals(20000, $d['diskon_member']);
        $this->assertEquals(32000, $d['diskon_kasir']);
        $this->assertEquals(271000, $d['dpp']);
        $this->assertEqualsWithDelta(
            0.0,
            $d['subtotal_retail'] - $d['diskon_member'] - $d['diskon_kemasan'] - $d['subtotal'],
            0.01
        );
        $this->assertEqualsWithDelta(
            0.0,
            $d['subtotal'] - $d['diskon_partai'] - $d['diskon_poin'] - $d['diskon_kasir'] + $d['pajak'] - $d['total'],
            0.01
        );
    }

    public function test_label_struk_wa_seragam(): void
    {
        $d = app(StrukTransaksiService::class)->build($this->transaksiUji());
        $wa = app(WaTemplateService::class);
        $method = new \ReflectionMethod($wa, 'formatRincianStruk');
        $method->setAccessible(true);

        $rincian = $method->invoke($wa, $d);
        $this->assertStringContainsString('Subtotal sebelum diskon: Rp 331.300', $rincian);
        $this->assertStringContainsString('Diskon Member: -Rp 20.000', $rincian);
        $this->assertStringContainsString('Diskon Kemasan: -Rp 1.300', $rincian);
        $this->assertStringContainsString('Diskon Partai: -Rp 5.000', $rincian);
        $this->assertStringContainsString('Tukar Poin: -Rp 2.000', $rincian);
        $this->assertStringContainsString('Diskon Kasir (10%): -Rp 32.000', $rincian);
        $this->assertStringNotContainsString('Potongan Tier', $rincian);
        $this->assertStringNotContainsString('Diskon Box', $rincian);
    }

    public function test_label_struk_thermal_seragam(): void
    {
        $d = app(StrukTransaksiService::class)->build($this->transaksiUji());
        $bytes = app(EscPosWriter::class)->receipt(array_merge($d, [
            'no_transaksi' => 'TEST-STRUK', 'kasir' => 'Uji', 'cabang' => 'Uji',
            'pelanggan' => 'Uji', 'metode' => 'TUNAI',
            'bayar' => $d['total'], 'kembali' => 0,
            'tipe_konsumen' => 'member', 'tier' => 'Member',
        ]));

        foreach ([
            'Subtotal sebelum diskon:', 'Diskon Member:', 'Diskon Kemasan:',
            'Diskon Partai:', 'Tukar Poin', 'Diskon Kasir (10%):',
        ] as $label) {
            $this->assertStringContainsString($label, $bytes);
        }
        $this->assertStringNotContainsString('Potongan Member (Tier)', $bytes);
        $this->assertStringNotContainsString('Diskon Box/Kemasan', $bytes);
    }
}
