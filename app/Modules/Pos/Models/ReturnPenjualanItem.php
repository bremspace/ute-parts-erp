<?php

namespace App\Modules\Pos\Models;

use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\ReturnPembelian;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\Supplier;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'return_penjualan_id', 'produk_id', 'sku_variant_id', 'jumlah',
    'harga_satuan', 'subtotal', 'ppn_nominal', 'hpp', 'kondisi_barang', 'nomor_seri',
    'supplier_id', 'status_karantina', 'return_pembelian_id',
    'alasan', 'tipe_penyelesaian', 'metode_pengembalian',
    'tukar_items_payload', 'selisih_nominal', 'foto_bukti',
    'gudang_id', 'rak_id',
    'satuan', 'konversi',
    'label_token', 'label_printed_at',
])]
class ReturnPenjualanItem extends Model
{
    protected $table = 'return_penjualan_item';

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if (empty($item->label_token)) {
                $item->label_token = Str::random(40);
            }
        });
    }

    protected $casts = [
        'jumlah' => 'decimal:2',
        'konversi' => 'decimal:4',
        'harga_satuan' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'ppn_nominal' => 'decimal:2',
        'hpp' => 'decimal:2',
        'selisih_nominal' => 'decimal:2',
        'nomor_seri' => 'array',
        'tukar_items_payload' => 'array',
        'foto_bukti' => 'array',
        'label_printed_at' => 'datetime',
    ];

    public function returnPenjualan(): BelongsTo
    {
        return $this->belongsTo(ReturnPenjualan::class);
    }

    /**
     * @return BelongsTo<Produk, $this>
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function skuVariant(): BelongsTo
    {
        return $this->belongsTo(SkuVariant::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Gudang, $this> */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class);
    }

    public function returnPembelian(): BelongsTo
    {
        return $this->belongsTo(ReturnPembelian::class);
    }

    /** @return BelongsTo<Rak, $this> */
    public function rak(): BelongsTo
    {
        return $this->belongsTo(Rak::class);
    }
}
