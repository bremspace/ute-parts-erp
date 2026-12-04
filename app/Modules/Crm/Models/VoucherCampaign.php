<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Traits\CatatAktivitas;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'kode_prefix', 'kode_utama', 'nama', 'deskripsi', 'mode_kode',
    'tipe_potongan', 'nilai_potongan', 'max_diskon_nominal', 'min_belanja',
    'kuota_total', 'kuota_terpakai', 'batas_per_pelanggan',
    'target_audiens', 'target_tier_ids', 'izinkan_reseller_agen',
    'bisa_digabung_tier', 'bisa_digabung_partai', 'bisa_digabung_poin',
    'kanal_berlaku', 'cabang_ids', 'kategori_ids', 'produk_ids', 'exclude_produk_ids',
    'khusus_pelanggan_baru', 'sumber_kampanye',
    'mulai_at', 'berakhir_at', 'hari_berlaku', 'jam_mulai', 'jam_selesai',
    'status', 'melewati_margin_guard',
    'created_by', 'cabang_pembuat_id', 'approved_by', 'approved_at', 'catatan_approval',
])]
class VoucherCampaign extends Model
{
    use CatatAktivitas;
    use LogsActivity;

    protected $table = 'voucher_campaigns';

    public function getActivitylogOptions(): LogOptions
    {
        return $this->opsilogAktivitas('Voucher Campaign');
    }

    protected $casts = [
        'nilai_potongan' => 'decimal:2',
        'max_diskon_nominal' => 'decimal:2',
        'min_belanja' => 'decimal:2',
        'kuota_total' => 'integer',
        'kuota_terpakai' => 'integer',
        'batas_per_pelanggan' => 'integer',
        'target_tier_ids' => 'array',
        'izinkan_reseller_agen' => 'boolean',
        'bisa_digabung_tier' => 'boolean',
        'bisa_digabung_partai' => 'boolean',
        'bisa_digabung_poin' => 'boolean',
        'kanal_berlaku' => 'array',
        'cabang_ids' => 'array',
        'kategori_ids' => 'array',
        'produk_ids' => 'array',
        'exclude_produk_ids' => 'array',
        'khusus_pelanggan_baru' => 'boolean',
        'mulai_at' => 'datetime',
        'berakhir_at' => 'datetime',
        'hari_berlaku' => 'array',
        'melewati_margin_guard' => 'boolean',
        'approved_at' => 'datetime',
    ];

    /** @return HasMany<VoucherCode, $this> */
    public function codes(): HasMany
    {
        return $this->hasMany(VoucherCode::class, 'voucher_campaign_id');
    }

    /** @return HasMany<VoucherRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class, 'voucher_campaign_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<Cabang, $this> */
    public function cabangPembuat(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_pembuat_id');
    }

    public function sisaKuota(): ?int
    {
        if ($this->kuota_total === null) {
            return null;
        }

        return max(0, (int) $this->kuota_total - (int) $this->kuota_terpakai);
    }

    public function isSedangBerlaku(): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        $now = now();
        if ($this->mulai_at && $now->lessThan($this->mulai_at)) {
            return false;
        }
        if ($this->berakhir_at && $now->greaterThan($this->berakhir_at)) {
            return false;
        }

        return true;
    }
}
