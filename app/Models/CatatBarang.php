<?php

namespace App\Models;

use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\Supplier;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatBarang extends Model
{
    protected $table = 'catat_barang';

    protected $fillable = [
        'catat_barang_header_id',
        'cabang_id',
        'user_id',
        'produk_id',
        'supplier_id',
        'rak_id',
        'tujuan',
        'barcode',
        'nama_barang',
        'jumlah',
        'harga_beli',
        'catatan',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'harga_beli' => 'decimal:2',
    ];

    public function header(): BelongsTo
    {
        return $this->belongsTo(CatatBarangHeader::class, 'catat_barang_header_id');
    }

    public function jumlahLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->formatAngka($this->jumlah));
    }

    public function hargaBeliLabel(): Attribute
    {
        return Attribute::get(fn (): string => 'Rp '.$this->formatAngka($this->harga_beli));
    }

    private function formatAngka(mixed $value): string
    {
        $nominal = (float) $value;
        if (abs($nominal - round($nominal)) < 0.005) {
            return number_format(round($nominal), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($nominal, 2, ',', '.'), '0'), ',');
    }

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
        return $this->belongsTo(Rak::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
