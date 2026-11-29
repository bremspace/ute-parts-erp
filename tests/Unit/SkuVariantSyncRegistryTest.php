<?php

namespace Tests\Unit;

use App\Modules\Sync\BackofficeSyncRegistry;
use App\Modules\Wms\Models\SkuVariant;
use Tests\TestCase;

class SkuVariantSyncRegistryTest extends TestCase
{
    public function test_sku_variants_terdaftar_sebagai_tabel_sinkronisasi_backoffice(): void
    {
        $tables = BackofficeSyncRegistry::tables();

        $this->assertArrayHasKey('sku_variants', $tables);
        $this->assertSame(SkuVariant::class, $tables['sku_variants']['model']);
        $this->assertSame([['produk_id', 'sku']], $tables['sku_variants']['unique']);
    }
}
