<?php

namespace Tests\Unit;

use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\ProdukBiayaCabang;
use App\Modules\Wms\Services\ProdukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HppCabangTest extends TestCase
{
    use RefreshDatabase;

    public function test_hpp_memakai_biaya_average_per_cabang_dan_fallback_ke_master(): void
    {
        $cabang = Cabang::create([
            'nama' => 'Cabang HPP',
            'kode' => 'CBG-HPP-01',
            'is_active' => true,
        ]);

        $produk = Produk::create([
            'nama' => 'Produk HPP Test',
            'slug' => 'produk-hpp-test',
            'harga_beli' => 10000,
            'harga_jual_retail' => 15000,
            'is_active' => true,
        ]);

        ProdukBiayaCabang::create([
            'produk_id' => $produk->id,
            'cabang_id' => $cabang->id,
            'harga_beli' => 12500,
        ]);

        $service = app(ProdukService::class);

        $this->assertSame(12500.0, $service->hppCabang($produk->id, $cabang->id, 10000.0));
        $this->assertSame(10000.0, $service->hppCabang($produk->id, null, 10000.0));

        $cabangLain = Cabang::create([
            'nama' => 'Cabang HPP Lain',
            'kode' => 'CBG-HPP-02',
            'is_active' => true,
        ]);

        $this->assertSame(10000.0, $service->hppCabang($produk->id, $cabangLain->id, 10000.0));
    }
}
