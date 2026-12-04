<?php

namespace App\Modules\Wms\Models;

use App\Modules\Marketplace\Models\WebReview;
use App\Modules\Omnichannel\Models\ChannelProductMapping;
use App\Modules\Pos\Models\HargaTier;
use App\Modules\Pos\Models\TransaksiItem;
use App\Modules\Rbac\Traits\CatatAktivitas;
use App\Modules\Wms\Services\SmartSearchService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string|null $kode_lama
 * @property-read string|null $kode Alias kode legacy; tidak ada di skema migrasi (Eloquent mengembalikan null bila absen).
 * @property-read float|null $harga_jual Harga jual legacy; tidak ada di skema migrasi (Eloquent mengembalikan null bila absen).
 */
#[Fillable([
    'nama', 'slug', 'barcode', 'barcode_alt', 'deskripsi', 'kategori', 'kategori_id', 'brand_kompatibel',
    'model_kompatibel', 'kondisi', 'satuan', 'harga_beli',
    'metode_harga_beli', 'harga_jual_retail', 'margin_persen', 'gambar', 'foto', 'ikon', 'meta_title', 'meta_description',
    'kompatibilitas_hp', 'is_active',
    // [T-44]
    'brand_id', 'kualitas_id', 'supplier_id',
    // [HARGA FLEKSIBEL]
    'harga_fleksibel',
    // [F2-3] Serial number tracking
    'sn',
    // [PROCUREMENT: ABC, ROP, Min-Max, JIT]
    'abc_class', 'reorder_point', 'min_stock', 'max_stock', 'is_ondemand',
    // Pajak
    'kena_pajak',
])]
class Produk extends Model
{
    /**
     * @property string $nama
     * @property string|null $slug
     * @property string|null $barcode
     * @property string|null $barcode_alt
     * @property string|null $kode_lama
     * @property string|null $deskripsi
     * @property string|null $kategori
     * @property int|null $kategori_id
     * @property string|null $brand_kompatibel
     * @property string|null $model_kompatibel
     * @property string|null $kondisi
     * @property string $satuan
     * @property float $harga_beli
     * @property string|null $metode_harga_beli
     * @property float $harga_jual_retail
     * @property float|null $margin_persen
     * @property string|null $gambar
     * @property string|null $foto
     * @property string|null $ikon Emoji/pictogram pendek untuk master produk (backoffice)
     * @property string|null $meta_title
     * @property string|null $meta_description
     * @property string|null $kompatibilitas_hp
     * @property bool $is_active
     * @property int|null $brand_id
     * @property int|null $kualitas_id
     * @property int|null $supplier_id
     * @property bool $harga_fleksibel
     * @property string|null $sn
     * @property string|null $abc_class
     * @property int|null $reorder_point
     * @property int|null $min_stock
     * @property int|null $max_stock
     * @property bool $is_ondemand
     * @property bool $kena_pajak
     */
    use CatatAktivitas;

    use LogsActivity;
    use SoftDeletes;

    protected $table = 'produk';

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->slug) && ! empty($model->nama)) {
                $base = Str::limit(Str::slug($model->nama), 180, '') ?: 'produk';
                $slug = $base;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$counter++;
                }
                $model->slug = $slug;
            }
        });

        static::saving(function (self $model) {
            if (empty($model->kategori_id) && ! empty($model->kategori)) {
                $kat = KategoriProduk::where('nama', $model->kategori)
                    ->orWhere('slug', Str::slug($model->kategori))
                    ->first();

                if (! $kat) {
                    $katStr = strtolower($model->kategori);
                    $allKat = KategoriProduk::where('is_active', true)->get();
                    foreach ($allKat as $k) {
                        $kNama = strtolower($k->nama);
                        if (str_contains($katStr, 'lcd') && str_contains($kNama, 'lcd')) {
                            $kat = $k;
                            break;
                        }
                        if (str_contains($katStr, 'baterai') && str_contains($kNama, 'baterai')) {
                            $kat = $k;
                            break;
                        }
                        if ((str_contains($katStr, 'flex') || str_contains($katStr, 'board')) && (str_contains($kNama, 'flex') || str_contains($kNama, 'fleksibel') || str_contains($kNama, 'board'))) {
                            $kat = $k;
                            break;
                        }
                        if (str_contains($katStr, 'kamera') && str_contains($kNama, 'kamera')) {
                            $kat = $k;
                            break;
                        }
                        if (str_contains($katStr, 'ic') && str_contains($kNama, 'ic')) {
                            $kat = $k;
                            break;
                        }
                        if (str_contains($katStr, 'tools') && str_contains($kNama, 'tools')) {
                            $kat = $k;
                            break;
                        }
                    }
                }

                if ($kat) {
                    $model->kategori_id = $kat->id;
                }
            } elseif (! empty($model->kategori_id) && empty($model->kategori)) {
                $kat = KategoriProduk::find($model->kategori_id);
                if ($kat) {
                    $model->kategori = $kat->nama;
                }
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return $this->opsilogAktivitas('Produk');
    }

    protected $casts = [
        'is_active' => 'boolean',
        'sn' => 'boolean', // [F2-3] wajib SN di GRN/POS/servis
        'harga_beli' => 'decimal:2',
        'metode_harga_beli' => 'string',
        'harga_jual_retail' => 'decimal:2',
        'margin_persen' => 'decimal:2',
        'foto' => 'array', // [T-11]
        'barcode_alt' => 'array', // Multi Barcode / QR tambahan
        'kompatibilitas_hp' => 'array', // [T-11] terstruktur [{merk, model}]
        'is_ondemand' => 'boolean',
        'reorder_point' => 'integer',
        'min_stock' => 'integer',
        'max_stock' => 'integer',
        'kena_pajak' => 'boolean',
    ];

    /**
     * @return HasMany<SkuVariant, $this>
     */
    public function skuVariants(): HasMany
    {
        return $this->hasMany(SkuVariant::class)->orderBy('is_active', 'desc');
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ProdukBarcode::class, 'produk_id')->orderBy('urutan');
    }

    /**
     * Sinkronisasi daftar barcode ke format barcode_1, barcode_2, barcode_3, dst.
     * barcode_1 adalah barcode utama; barcode_2 dst adalah alternatif.
     * Otomatis memperbarui kolom 'barcode', 'barcode_alt', dan tabel 'produk_barcodes'.
     *
     * @param  array<int|string, string>  $barcodes
     */
    public function syncBarcodes(array $barcodes, ?string $sku = null): void
    {
        $cleanList = [];
        foreach ($barcodes as $val) {
            $valTrim = trim((string) $val);
            if ($valTrim !== '' && ! in_array($valTrim, $cleanList, true)) {
                $cleanList[] = $valTrim;
            }
        }

        $targetSku = $sku ?: ($this->skuVariants->first()?->sku ?? $this->kode);

        if (empty($cleanList)) {
            $this->barcode = null;
            $this->barcode_alt = null;
            $this->saveQuietly();
            $this->barcodes()->delete();

            return;
        }

        $utama = $cleanList[0];
        $altMap = [];
        for ($i = 1; $i < count($cleanList); $i++) {
            $idx = $i + 1;
            $altMap["barcode_{$idx}"] = $cleanList[$i];
        }

        $this->barcode = $utama;
        $this->barcode_alt = ! empty($altMap) ? $altMap : null;
        $this->saveQuietly();

        // Re-sync tabel produk_barcodes
        $this->barcodes()->delete();

        $now = now();
        $inserts = [];
        foreach ($cleanList as $index => $bc) {
            $urutan = $index + 1;
            $inserts[] = [
                'produk_id' => $this->id,
                'sku' => $targetSku,
                'barcode' => $bc,
                'label' => "barcode_{$urutan}",
                'urutan' => $urutan,
                'is_utama' => $urutan === 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        ProdukBarcode::insert($inserts);
    }

    /**
     * Peta terstruktur barcode produk: ['barcode_1' => '...', 'barcode_2' => '...'].
     *
     * @return array<string, string>
     */
    public function getBarcodeFormatMapAttribute(): array
    {
        $all = $this->all_barcodes;
        $map = [];
        foreach ($all as $idx => $bc) {
            $num = $idx + 1;
            $map["barcode_{$num}"] = $bc;
        }

        return $map;
    }

    /**
     * SKU Produk utama (diambil dari varian aktif pertama).
     */
    public function getSkuAttribute(): ?string
    {
        if ($this->relationLoaded('skuVariants')) {
            return $this->skuVariants->first()?->sku;
        }

        return $this->attributes['sku'] ?? $this->attributes['barcode'] ?? null;
    }

    /**
     * Alias kode produk (SKU varian utama, barcode, atau kode lama).
     */
    public function getKodeProdukAttribute(): ?string
    {
        return $this->sku ?: ($this->barcode ?: $this->kode_lama);
    }

    /**
     * Hitung total stok dari relasi stokItems jika sudah loaded, atau agregasi query jika belum.
     */
    public function getStokTotalAttribute(): int
    {
        if ($this->relationLoaded('stokItems')) {
            return (int) $this->stokItems->sum('jumlah');
        }

        return (int) $this->stokItems()->sum('jumlah');
    }

    /**
     * Seluruh barcode produk (barcode utama + barcode alternatif / QR tambahan).
     *
     * @return array<int, string>
     */
    public function getAllBarcodesAttribute(): array
    {
        if ($this->relationLoaded('barcodes') && $this->barcodes->isNotEmpty()) {
            return $this->barcodes->pluck('barcode')->all();
        }

        $barcodes = [];
        if (! empty($this->barcode)) {
            $barcodes[] = trim((string) $this->barcode);
        }
        if (! empty($this->barcode_alt) && is_array($this->barcode_alt)) {
            foreach ($this->barcode_alt as $alt) {
                $trimmed = trim((string) $alt);
                if ($trimmed !== '' && ! in_array($trimmed, $barcodes, true)) {
                    $barcodes[] = $trimmed;
                }
            }
        }

        return $barcodes;
    }

    /**
     * Cek apakah kode cocok dengan barcode utama atau salah satu barcode alternatif.
     */
    public function hasBarcode(string $code): bool
    {
        $clean = trim($code);
        if ($clean === '') {
            return false;
        }

        return in_array($clean, $this->all_barcodes, true);
    }

    /**
     * Representasi string barcode alternatif (dipisahkan koma).
     */
    public function getBarcodeAltStringAttribute(): string
    {
        return ! empty($this->barcode_alt) && is_array($this->barcode_alt)
            ? implode(', ', array_filter($this->barcode_alt))
            : '';
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<KualitasProduk, $this>
     */
    public function kualitas(): BelongsTo
    {
        return $this->belongsTo(KualitasProduk::class, 'kualitas_id');
    }

    /**
     * @return BelongsTo<KategoriProduk, $this>
     */
    public function kategoriRelasi(): BelongsTo
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function produkKompatibel(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'kompatibilitas_antar_produk',
            'produk_id',
            'kompatibel_produk_id'
        )->withPivot('catatan')->withTimestamps();
    }

    public function disubstitusiOleh(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'kompatibilitas_antar_produk',
            'kompatibel_produk_id',
            'produk_id'
        )->withPivot('catatan')->withTimestamps();
    }

    /**
     * @return BelongsToMany<TipeHp, $this>
     */
    public function tipeHps(): BelongsToMany
    {
        return $this->belongsToMany(
            TipeHp::class,
            'kompatibilitas_produk_tipe_hp',
            'produk_id',
            'tipe_hp_id'
        );
    }

    /**
     * Daftar tipe HP kompatibel yang terformat rapi ({Merk} {Model}).
     * Selaras antara Master Produk, POS Kasir, dan Katalog Online.
     *
     * @return Collection<int, covariant string>
     */
    public function getDaftarKompatibelAttribute(): Collection
    {
        if ($this->relationLoaded('tipeHps')) {
            return $this->tipeHps->map(fn ($t) => $t->nama_tampilan)->filter()->unique()->values();
        }

        if ($this->tipeHps()->exists()) {
            return $this->tipeHps()->get()->map(fn ($t) => $t->nama_tampilan)->filter()->unique()->values();
        }

        if (is_array($this->kompatibilitas_hp) && ! empty($this->kompatibilitas_hp)) {
            return collect($this->kompatibilitas_hp)->map(fn ($t) => TipeHp::formatNamaTampilan($t['merk'] ?? '', $t['model'] ?? '', $t['nama'] ?? null, $t['kode_produk'] ?? null))->filter()->unique()->values();
        }

        if (! empty($this->model_kompatibel)) {
            $m = trim((string) ($this->brand_kompatibel ?? ''));
            $rawModels = array_filter(array_map('trim', explode(',', (string) $this->model_kompatibel)));

            return collect($rawModels)->map(fn ($mod) => TipeHp::resolveLabelForModel($mod, $m))->filter()->unique()->values();
        }

        return collect();
    }

    public function channelMappings(): HasMany
    {
        return $this->hasMany(ChannelProductMapping::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * @return HasMany<ProdukSatuanKonversi, $this>
     */
    public function satuanKonversi(): HasMany
    {
        return $this->hasMany(ProdukSatuanKonversi::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Daftar seluruh opsi satuan produk (satuan dasar + konversi) beserta faktor konversi ke satuan dasar.
     */
    public function getDaftarSatuan(): array
    {
        $base = $this->satuan ?: 'pcs';
        $list = [
            [
                'satuan_kode' => $base,
                'satuan_asal' => $base,
                'pengali' => 1.0,
                'faktor_konversi' => 1.0,
                'is_dasar' => true,
                'label' => "{$base} (Dasar)",
                'keterangan' => "1 {$base} (satuan dasar)",
                'harga_beli' => (float) $this->harga_beli,
                'harga_jual' => (float) $this->harga_jual_retail,
                'barcode' => $this->barcode,
            ],
        ];

        foreach ($this->satuanKonversi as $k) {
            $fk = (float) $k->faktor_konversi ?: 1.0;
            $hb = $k->harga_beli !== null ? (float) $k->harga_beli : round((float) $this->harga_beli * $fk, 2);
            $hj = $k->harga_jual !== null ? (float) $k->harga_jual : round((float) $this->harga_jual_retail * $fk, 2);

            $keterangan = "1 {$k->satuan_kode} = ".((float) $k->pengali + 0)." {$k->satuan_asal}";
            if (strtolower($k->satuan_asal) !== strtolower($base)) {
                $keterangan .= ' = '.($fk + 0)." {$base}";
            }

            $list[] = [
                'id' => $k->id,
                'satuan_kode' => $k->satuan_kode,
                'satuan_asal' => $k->satuan_asal,
                'pengali' => (float) $k->pengali,
                'faktor_konversi' => $fk,
                'is_dasar' => false,
                'label' => "{$k->satuan_kode} ({$keterangan})",
                'keterangan' => $keterangan,
                'harga_beli' => $hb,
                'harga_jual' => $hj,
                'barcode' => $k->barcode,
            ];
        }

        return $list;
    }

    public function konversiKeBaseUnit(float $jumlah, string $satuanKode): float
    {
        $base = $this->satuan ?: 'pcs';
        if (strtolower(trim($satuanKode)) === strtolower(trim($base))) {
            return $jumlah;
        }

        $konv = $this->satuanKonversi()->where('satuan_kode', $satuanKode)->first();
        if ($konv && (float) $konv->faktor_konversi > 0) {
            return $jumlah * (float) $konv->faktor_konversi;
        }

        return $jumlah;
    }

    public function konversiDariBaseUnit(float $jumlahBase, string $satuanKode): float
    {
        $base = $this->satuan ?: 'pcs';
        if (strtolower(trim($satuanKode)) === strtolower(trim($base))) {
            return $jumlahBase;
        }

        $konv = $this->satuanKonversi()->where('satuan_kode', $satuanKode)->first();
        if ($konv && (float) $konv->faktor_konversi > 0) {
            return $jumlahBase / (float) $konv->faktor_konversi;
        }

        return $jumlahBase;
    }

    public function stokItems(): HasMany
    {
        return $this->hasMany(StokItem::class);
    }

    public function hargaTier(): HasMany
    {
        return $this->hasMany(HargaTier::class);
    }

    public function nomorSeris(): HasMany
    {
        return $this->hasMany(NomorSeri::class);
    }

    public function transaksiItems(): HasMany
    {
        return $this->hasMany(TransaksiItem::class);
    }

    public function stokLogs(): HasMany
    {
        return $this->hasMany(StokLog::class);
    }

    /**
     * Normalisasi URL foto agar selalu adaptif terhadap domain, skema (HTTP/HTTPS),
     * dan port aktif, serta dapat memverifikasi keberadaan file di storage.
     */
    public static function formatFotoUrl(?string $url, bool $checkFileExists = false): ?string
    {
        if (empty($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Data URI atau blob (preview client-side)
        if (str_starts_with($trimmed, 'data:') || str_starts_with($trimmed, 'blob:')) {
            return $trimmed;
        }

        // Ekstrak path storage relatif jika URL merupakan link storage
        $relStoragePath = null;
        if (str_starts_with($trimmed, '/storage/')) {
            $relStoragePath = substr($trimmed, 9);
        } elseif (str_starts_with($trimmed, 'storage/')) {
            $relStoragePath = substr($trimmed, 8);
        } elseif (preg_match('#https?://[^/]+/storage/(.+)#i', $trimmed, $m)) {
            $relStoragePath = $m[1];
        } elseif (! str_starts_with($trimmed, 'http://') && ! str_starts_with($trimmed, 'https://') && ! str_starts_with($trimmed, '/')) {
            $relStoragePath = $trimmed;
        }

        if ($relStoragePath !== null) {
            $cleanPath = ltrim(urldecode($relStoragePath), '/');
            $clientMode = (bool) config('sync.client_mode');
            $fileLokalAda = Storage::disk('public')->exists($cleanPath);

            if ($checkFileExists && ! $fileLokalAda && ! $clientMode) {
                return null;
            }

            // Foto yang benar-benar di-upload di node ini tetap pakai file lokal.
            if ($fileLokalAda) {
                return '/storage/'.$cleanPath;
            }

            // Node client tidak punya file upload lokal — foto diambil dari cloud.
            if ($clientMode) {
                $remote = rtrim((string) config('sync.remote_url'), '/');
                if ($remote !== '') {
                    return $remote.'/storage/'.$cleanPath;
                }
            }

            return '/storage/'.$cleanPath;
        }

        // URL eksternal: upgrade http ke https jika halaman saat ini berjalan di https
        if (request()?->isSecure() && str_starts_with($trimmed, 'http://')) {
            return preg_replace('/^http:/i', 'https:', $trimmed);
        }

        return $trimmed;
    }

    /**
     * URL Foto Utama (WebP atau fallback ke gambar atau null).
     */
    public function getFotoUtamaAttribute(): ?string
    {
        if (is_array($this->foto) && count($this->foto) > 0) {
            foreach ($this->foto as $f) {
                if (is_array($f) && ! empty($f['is_primary']) && ! empty($f['url'])) {
                    return self::formatFotoUrl($f['url']);
                }
            }
            $pertama = $this->foto[0];
            if (is_array($pertama) && ! empty($pertama['url'])) {
                return self::formatFotoUrl($pertama['url']);
            }
            if (is_string($pertama)) {
                return self::formatFotoUrl($pertama);
            }
        }

        return self::formatFotoUrl($this->gambar ?: null);
    }

    /**
     * URL Thumbnail Foto (WebP thumb ultra-ringan 250px atau fallback).
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if (is_array($this->foto) && count($this->foto) > 0) {
            foreach ($this->foto as $f) {
                if (is_array($f) && ! empty($f['is_primary'])) {
                    $target = $f['thumb'] ?? $f['url'] ?? null;

                    return self::formatFotoUrl($target);
                }
            }
            $pertama = $this->foto[0];
            if (is_array($pertama)) {
                $target = $pertama['thumb'] ?? $pertama['url'] ?? null;

                return self::formatFotoUrl($target);
            }
            if (is_string($pertama)) {
                return self::formatFotoUrl($pertama);
            }
        }

        return self::formatFotoUrl($this->gambar ?: null);
    }

    /**
     * Normalisasi Galeri Foto untuk UI Marketplace & Backoffice.
     *
     * @return array<int, array{url: string, thumb: string, path: ?string, thumb_path: ?string, is_primary: bool}>
     */
    public function getGaleriFotoAttribute(): array
    {
        $hasil = [];
        if (is_array($this->foto)) {
            foreach ($this->foto as $index => $item) {
                if (is_array($item) && ! empty($item['url'])) {
                    $url = self::formatFotoUrl($item['url']);
                    $thumb = self::formatFotoUrl($item['thumb'] ?? $item['url']);
                    if ($url) {
                        $hasil[] = [
                            'url' => $url,
                            'thumb' => $thumb ?? $url,
                            'path' => $item['path'] ?? null,
                            'thumb_path' => $item['thumb_path'] ?? null,
                            'is_primary' => (bool) ($item['is_primary'] ?? ($index === 0)),
                        ];
                    }
                } elseif (is_string($item) && $item !== '') {
                    $url = self::formatFotoUrl($item);
                    if ($url) {
                        $hasil[] = [
                            'url' => $url,
                            'thumb' => $url,
                            'path' => null,
                            'thumb_path' => null,
                            'is_primary' => $index === 0,
                        ];
                    }
                }
            }
        }

        if (empty($hasil) && $this->gambar) {
            $url = self::formatFotoUrl($this->gambar);
            if ($url) {
                $hasil[] = [
                    'url' => $url,
                    'thumb' => $url,
                    'path' => null,
                    'thumb_path' => null,
                    'is_primary' => true,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Scope query pencarian optimal untuk ratusan ribu item.
     * Menggunakan SmartSearchService terpusat: multi-word AND, sinonim sparepart HP,
     * subquery terindeks (uncorrelated) untuk menghindari N+1 subquery dan full scan per-row.
     */
    public function scopeCariPintar($query, ?string $q)
    {
        return app(SmartSearchService::class)->applySmartSearch($query, $q);
    }

    /**
     * Urutkan hasil pencarian berdasarkan skor kecocokan tertinggi (relevance-based ranking).
     * Dikelola oleh SmartSearchService terpusat.
     */
    public function scopeUrutkanRelevansi($query, ?string $q)
    {
        return app(SmartSearchService::class)->applyRelevanceRanking($query, $q);
    }

    /**
     * Terapkan kumpulan filter katalog dan pencarian cerdas secara terpusat.
     * Digunakan secara global di POS Kasir, Shop Marketplace, WMS Master Produk, dan Modal Global.
     */
    public function scopeFilterKatalog($query, array $filters = [])
    {
        return app(SmartSearchService::class)->applyCatalogFilters($query, $filters);
    }

    /**
     * Urutkan hasil berdasarkan prioritas kompatibilitas saat filter Tipe HP aktif tanpa search input:
     * 1. Exact primary model (model_kompatibel cocok persis) -> paling atas (misal semua LCD A11 dari brand OG, Braderpart, Crown)
     * 2. Nama memuat model kompatibel -> urutan kedua
     * 3. Kompatibel silang / multi-kompatibel (lewat relasi tipeHps, kompatibilitas_antar_produk, atau JSON) -> tepat di bawahnya (misal LCD A15 yang kompatibel A11)
     */
    public function scopeUrutkanKompatibilitas($query, string $model, ?string $merk = null)
    {
        $targetModel = trim($model);
        if ($targetModel === '') {
            return $query;
        }

        $targetMerk = $merk ? trim($merk) : null;
        $cases = [];
        $bindings = [];

        // 1. Model Utama Cocok Persis (+200)
        $cases[] = 'CASE WHEN LOWER(produk.model_kompatibel) = LOWER(?) THEN 200 ELSE 0 END';
        $bindings[] = $targetModel;

        // 2. Nama Produk Mengandung Model (+100)
        $cases[] = 'CASE WHEN LOWER(produk.nama) LIKE LOWER(?) THEN 100 ELSE 0 END';
        $bindings[] = '%'.$targetModel.'%';

        // 3. Relasi Tipe HP Cocok (+50)
        if ($targetMerk) {
            $cases[] = 'CASE WHEN EXISTS (SELECT 1 FROM tipe_hp JOIN kompatibilitas_produk_tipe_hp ON kompatibilitas_produk_tipe_hp.tipe_hp_id = tipe_hp.id WHERE kompatibilitas_produk_tipe_hp.produk_id = produk.id AND LOWER(tipe_hp.merk) = LOWER(?) AND LOWER(tipe_hp.model) = LOWER(?)) THEN 50 ELSE 0 END';
            $bindings[] = $targetMerk;
            $bindings[] = $targetModel;
        } else {
            $cases[] = 'CASE WHEN EXISTS (SELECT 1 FROM tipe_hp JOIN kompatibilitas_produk_tipe_hp ON kompatibilitas_produk_tipe_hp.tipe_hp_id = tipe_hp.id WHERE kompatibilitas_produk_tipe_hp.produk_id = produk.id AND LOWER(tipe_hp.model) = LOWER(?)) THEN 50 ELSE 0 END';
            $bindings[] = $targetModel;
        }

        // 4. Kompatibilitas Antar Produk / Substitusi Silang (+40)
        $cases[] = 'CASE WHEN EXISTS (SELECT 1 FROM kompatibilitas_antar_produk kap JOIN produk p_sub ON kap.kompatibel_produk_id = p_sub.id WHERE kap.produk_id = produk.id AND (LOWER(p_sub.model_kompatibel) = LOWER(?) OR LOWER(p_sub.nama) LIKE LOWER(?))) THEN 40 ELSE 0 END';
        $bindings[] = $targetModel;
        $bindings[] = '%'.$targetModel.'%';

        $cases[] = 'CASE WHEN EXISTS (SELECT 1 FROM kompatibilitas_antar_produk kap JOIN produk p_sub ON kap.produk_id = p_sub.id WHERE kap.kompatibel_produk_id = produk.id AND (LOWER(p_sub.model_kompatibel) = LOWER(?) OR LOWER(p_sub.nama) LIKE LOWER(?))) THEN 40 ELSE 0 END';
        $bindings[] = $targetModel;
        $bindings[] = '%'.$targetModel.'%';

        // 5. JSON Kompatibilitas HP (+30)
        $cases[] = 'CASE WHEN LOWER(produk.kompatibilitas_hp) LIKE LOWER(?) THEN 30 ELSE 0 END';
        $bindings[] = '%'.$targetModel.'%';

        $sql = '('.implode(' + ', $cases).')';

        return $query->orderByRaw($sql.' DESC', $bindings);
    }

    /**
     * Urutkan produk berdasarkan ketersediaan stok (tersedia > habis) dan terlaris (total terjual terbanyak).
     * Memudahkan kasir menemukan fast-moving item yang ready stock dan membantu pelanggan toko online.
     */
    public function scopeUrutKetersediaanDanTerlaris($query, ?int $gudangId = null, ?int $cabangId = null)
    {
        // Agregasi 1x lewat derived LEFT JOIN (menggantikan 3 correlated subquery per baris produk)
        $stokAgg = StokItem::query()
            ->selectRaw('stok_items.produk_id, COALESCE(SUM(stok_items.jumlah), 0) as stok_katalog')
            ->groupBy('stok_items.produk_id');

        if ($gudangId) {
            $stokAgg->where('stok_items.gudang_id', $gudangId);
        } elseif ($cabangId) {
            $stokAgg->whereIn('stok_items.gudang_id', function ($gq) use ($cabangId) {
                $gq->select('id')->from('gudang')->where('cabang_id', $cabangId);
            });
        }

        $terjualAgg = TransaksiItem::query()
            ->selectRaw('transaksi_item.produk_id, COALESCE(SUM(transaksi_item.jumlah), 0) as total_terjual')
            ->groupBy('transaksi_item.produk_id');

        if (empty($query->getQuery()->columns)) {
            $query->select('produk.*');
        }

        return $query
            ->leftJoinSub($stokAgg, 'sk_sort', 'sk_sort.produk_id', '=', 'produk.id')
            ->leftJoinSub($terjualAgg, 'tt_sort', 'tt_sort.produk_id', '=', 'produk.id')
            ->addSelect([
                DB::raw('COALESCE(sk_sort.stok_katalog, 0) as stok_katalog'),
                DB::raw('COALESCE(tt_sort.total_terjual, 0) as total_terjual'),
            ])
            ->orderByRaw('CASE WHEN COALESCE(sk_sort.stok_katalog, 0) > 0 THEN 1 ELSE 0 END DESC')
            ->orderByRaw('COALESCE(tt_sort.total_terjual, 0) DESC')
            ->orderByRaw('COALESCE(sk_sort.stok_katalog, 0) DESC')
            ->orderBy('produk.id', 'asc');
    }

    /**
     * Urutkan murni oleh jumlah terjual dengan alias yang tersedia.
     * Dipakai filter "Terlaris" agar tidak ORDER BY kolom yang belum di-select.
     */
    /**
     * @param  Builder<Produk>  $query
     * @return Builder<Produk>
     */
    public function scopeUrutTerlaris(Builder $query): Builder
    {
        $terjualSubquery = TransaksiItem::query()
            ->selectRaw('COALESCE(SUM(transaksi_item.jumlah), 0)')
            ->whereColumn('transaksi_item.produk_id', 'produk.id');
        $stokSubquery = StokItem::query()
            ->selectRaw('COALESCE(SUM(stok_items.jumlah), 0)')
            ->whereColumn('stok_items.produk_id', 'produk.id');

        if (empty($query->getQuery()->columns)) {
            $query->select('produk.*');
        }

        return $query
            ->selectSub($terjualSubquery, 'total_terjual')
            ->selectSub($stokSubquery, 'stok_katalog')
            ->orderByDesc('total_terjual')
            ->orderByDesc('stok_katalog')
            ->orderBy('produk.id', 'asc');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(WebReview::class, 'produk_id');
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true);
    }
}
