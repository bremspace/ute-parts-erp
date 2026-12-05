<?php

namespace App\Models;

use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatBarang extends Model
{
    protected $table = 'catat_barang';

    protected $fillable = [
        'cabang_id',
        'user_id',
        'produk_id',
        'supplier_id',
        'rak_id',
        'tujuan',
        'barcode',
        'nama_barang',
        'jumlah',
        'catatan',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
    ];

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Wms\Models\Rak::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
