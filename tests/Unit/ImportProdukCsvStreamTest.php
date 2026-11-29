<?php

namespace Tests\Unit;

use App\Modules\Wms\Services\ImportProdukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProdukCsvStreamTest extends TestCase
{
    use RefreshDatabase;

    public function test_stream_csv_menghasilkan_baris_tanpa_menumpuk_array_penuh(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'import-produk-').'.csv';
        file_put_contents($path, "sku;nama;harga_jual\nSKU-STREAM-1;Barang Satu;1000\nSKU-STREAM-2;Barang Dua;2000\n");

        try {
            $stream = app(ImportProdukService::class)->streamRows($path);
            $this->assertInstanceOf(\Generator::class, $stream);

            $rows = iterator_to_array($stream, false);
            $this->assertCount(2, $rows);
            $this->assertSame('SKU-STREAM-1', $rows[0]['sku']);
            $this->assertSame('Barang Dua', $rows[1]['nama']);

            $chunks = iterator_to_array(app(ImportProdukService::class)->chunkRows(
                app(ImportProdukService::class)->streamRows($path),
                1
            ), false);
            $this->assertCount(2, $chunks);
            $this->assertCount(1, $chunks[0]);
        } finally {
            @unlink($path);
        }
    }
}
