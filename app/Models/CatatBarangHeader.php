<?php

namespace App\Models;

use App\Modules\Rbac\Models\Cabang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatatBarangHeader extends Model
{
    protected $table = 'catat_barang_headers';

    protected $fillable = [
        'cabang_id',
        'user_id',
        'keterangan',
        'tanggal',
        'status',
        'kolom_export',
        'selesai_at',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'selesai_at' => 'datetime',
        'kolom_export' => 'array',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(CatatBarang::class, 'catat_barang_header_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
