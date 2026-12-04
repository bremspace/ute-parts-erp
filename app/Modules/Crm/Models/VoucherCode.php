<?php

namespace App\Modules\Crm\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'voucher_campaign_id', 'kode', 'assigned_pelanggan_id',
    'max_pakai', 'terpakai_count', 'status', 'diklaim_at',
])]
class VoucherCode extends Model
{
    protected $table = 'voucher_codes';

    protected $casts = [
        'max_pakai' => 'integer',
        'terpakai_count' => 'integer',
        'diklaim_at' => 'datetime',
    ];

    /** @return BelongsTo<VoucherCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VoucherCampaign::class, 'voucher_campaign_id');
    }

    /** @return BelongsTo<Pelanggan, $this> */
    public function assignedPelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'assigned_pelanggan_id');
    }

    /** @return HasMany<VoucherRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class, 'voucher_code_id');
    }
}
