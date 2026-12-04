<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Servis\Models\TiketServis;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'voucher_campaign_id', 'voucher_code_id', 'kode_dipakai', 'kanal',
    'transaksi_id', 'tiket_servis_id', 'cabang_id', 'pelanggan_id',
    'klaim_nama', 'klaim_telepon', 'subtotal_sebelum_voucher', 'nilai_diskon',
    'status', 'kasir_id', 'reserved_until', 'claimed_at',
])]
class VoucherRedemption extends Model
{
    protected $table = 'voucher_redemptions';

    protected $casts = [
        'subtotal_sebelum_voucher' => 'decimal:2',
        'nilai_diskon' => 'decimal:2',
        'reserved_until' => 'datetime',
        'claimed_at' => 'datetime',
    ];

    /** @return BelongsTo<VoucherCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VoucherCampaign::class, 'voucher_campaign_id');
    }

    /** @return BelongsTo<VoucherCode, $this> */
    public function code(): BelongsTo
    {
        return $this->belongsTo(VoucherCode::class, 'voucher_code_id');
    }

    /** @return BelongsTo<Pelanggan, $this> */
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    /** @return BelongsTo<Transaksi, $this> */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    /** @return BelongsTo<TiketServis, $this> */
    public function tiketServis(): BelongsTo
    {
        return $this->belongsTo(TiketServis::class, 'tiket_servis_id');
    }

    /** @return BelongsTo<Cabang, $this> */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /** @return BelongsTo<User, $this> */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }
}
