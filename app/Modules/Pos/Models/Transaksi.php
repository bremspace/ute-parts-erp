<?php

namespace App\Modules\Pos\Models;

use App\Models\User;
use App\Modules\Akunting\Models\Piutang;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Omnichannel\Models\ChannelOrder;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Traits\CatatAktivitas;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Wms\Models\Gudang;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $no_transaksi
 */
#[Fillable([
    'no_transaksi', 'cabang_id', 'kasir_id', 'pelanggan_id', 'tiket_servis_id', 'gudang_id',
    'sumber', 'subtotal', 'diskon_persen', 'diskon_nominal', 'diskon_poin', 'poin_ditukar', 'diskon_partai',
    'voucher_campaign_id', 'voucher_code_id', 'voucher_kode', 'diskon_voucher',
    'mode_reward_mitra', 'komisi_mitra_nominal', 'dpp', 'pajak_nominal', 'ppn_nominal',
    'total_akhir', 'metode_bayar', 'jumlah_bayar', 'kembalian', 'split_detail',
    'status', 'catatan',
    'durasi_garansi_hari', 'garansi_teks', 'garansi_berakhir_pada', 'catatan_garansi',
    // [B-10f] Kolom payment Duitku (migrasi 2026_09_16_000027) TIDAK ADA di
    // tabel payment terpisah — semuanya langsung di tabel `transaksi`. Ketiganya
    // sebelumnya tertinggal dari daftar fillable sehingga Eloquent SILENTLY
    // membuang nilainya (webhook PaymentController + seeder demo): paid_at hilang
    // diam-diam, payment_reference/payment_url juga. Sumber kebenaran paid_at
    // tetap `transaksi.paid_at` (tidak ada duplikasi ke tabel lain).
    'diskon_manual_authorized_by_id', 'diskon_manual_alasan',
    'payment_reference', 'payment_url', 'paid_at',
    'void_by_id', 'void_at', 'void_alasan',
    'expires_at',
    'offline_uuid', 'is_offline', 'client_created_at', 'synced_at', 'sync_status', 'discrepancy_amount',
])]
class Transaksi extends Model
{
    use CatatAktivitas;
    use LogsActivity;

    protected $table = 'transaksi';

    public function getActivitylogOptions(): LogOptions
    {
        return $this->opsilogAktivitas('Transaksi');
    }

    protected $casts = [
        'subtotal' => 'decimal:2',
        'diskon_persen' => 'decimal:2',
        'diskon_nominal' => 'decimal:2',
        'diskon_poin' => 'decimal:2',
        'poin_ditukar' => 'integer',
        'diskon_partai' => 'decimal:2',
        'diskon_voucher' => 'decimal:2',
        'komisi_mitra_nominal' => 'decimal:2',
        'dpp' => 'decimal:2',
        'pajak_nominal' => 'decimal:2',
        'ppn_nominal' => 'decimal:2',
        'total_akhir' => 'decimal:2',
        'jumlah_bayar' => 'decimal:2',
        'kembalian' => 'decimal:2',
        'split_detail' => 'array',
        // [B-10f] paid_at kini benar-benar tersimpan (sebelumnya dibuang fillable)
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'void_at' => 'datetime',
        'garansi_berakhir_pada' => 'date',
        'is_offline' => 'boolean',
        'client_created_at' => 'datetime',
        'synced_at' => 'datetime',
        'discrepancy_amount' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Cabang, $this>
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    /**
     * @return BelongsTo<Pelanggan, $this>
     */
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class);
    }

    /**
     * @return HasMany<TransaksiItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransaksiItem::class);
    }

    public function tiketServis(): BelongsTo
    {
        return $this->belongsTo(TiketServis::class, 'tiket_servis_id');
    }

    public function pengiriman(): HasOne
    {
        return $this->hasOne(Pengiriman::class, 'transaksi_id');
    }

    public function channelOrder(): HasOne
    {
        return $this->hasOne(ChannelOrder::class, 'transaksi_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_by_id');
    }

    public function diskonAuthorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diskon_manual_authorized_by_id');
    }

    public function returnPenjualan(): HasMany
    {
        return $this->hasMany(ReturnPenjualan::class, 'transaksi_id');
    }

    public function piutang(): HasOne
    {
        return $this->hasOne(Piutang::class, 'transaksi_id');
    }
}
