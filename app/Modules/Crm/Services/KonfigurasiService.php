<?php

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Models\TierMembership;
use App\Modules\Reseller\Models\KomisiSkema;
use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\SyncExecutionGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * [T-22] Konfigurasi operasional (strategi loyalitas) — editable tanpa deploy.
 * Tabel `konfigurasi`: kunci → nilai (JSON utk kompleks).
 * Perubahan hanya berlaku untuk transaksi baru (tidak retroaktif).
 */
class KonfigurasiService
{
    /**
     * Prefiks kunci konfigurasi bisnis yang aman & perlu disinkronkan dua arah.
     * Kredensial gateway / DB / hybrid_sync_config Sengaja TIDAK masuk daftar ini.
     *
     * @var list<string>
     */
    /** Kunci tunggal yang aman disalin (bukan kredensial). */
    public const SYNCABLE_EXACT_KEYS = ['app_logo', 'app_favicon'];

    public const SYNCABLE_KEY_PREFIXES = [
        'pajak_',
        'ppn_',
        'poin_',
        'diskon_',
        'reseller_',
        'agen_',
        'mitra_',
        'harga_partai_',
        'margin_guard_',
        'payment_gateway_fee_',
        'komisi_agen_',
        'payment_mp_',
        'voucher_',
        'member_',
    ];

    public static function isSyncAllowedKey(string $kunci): bool
    {
        if (in_array($kunci, self::SYNCABLE_EXACT_KEYS, true)) {
            return true;
        }

        foreach (self::SYNCABLE_KEY_PREFIXES as $prefix) {
            if (str_starts_with($kunci, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function dispatchSyncIfAllowed(string $kunci, string $rawNilai, ?string $deskripsi = null): void
    {
        if (! self::isSyncAllowedKey($kunci) || SyncExecutionGuard::isSuppressed() || ! config('sync.enabled')) {
            return;
        }

        try {
            $stub = new class extends Model
            {
                protected $table = 'konfigurasi';
            };
            $rowId = DB::table('konfigurasi')->where('kunci', $kunci)->value('id');
            $stub->forceFill(['id' => (int) ($rowId ?? 0)]);

            app(HybridSyncOutboxService::class)->enqueue(
                'konfigurasi.upsert',
                $stub,
                [
                    'kunci' => $kunci,
                    'nilai' => $rawNilai,
                    'deskripsi' => $deskripsi,
                    'updated_at' => now()->toIso8601String(),
                ]
            );
        } catch (\Throwable) {
            // Tabel outbox / migrasi mungkin belum ada saat instalasi awal.
        }
    }

    /**
     * [B-15d] TTL cache konfigurasi. Nilai konfigurasi jarang berubah (di-set dari
     * halaman Pengaturan / API CRM), jadi 5 menit aman; setiap `set()` wajib
     * forget key terkait (lihat set()) supaya perubahan tetap langsung berlaku.
     */
    private const CACHE_TTL = 300;

    private const CACHE_PREFIX = 'crm-konfigurasi:';

    /** @var array<string, array{nilai: mixed}> */
    private array $requestMemo = [];

    public function get(string $kunci, mixed $default = null): mixed
    {
        // Request-scoped RAM memoization mencegah SELECT berulang ke CACHE_STORE=database dalam 1 HTTP request
        // Dinonaktifkan pada driver array (unit test) agar tidak bentrok dengan manipulasi DB langsung di test.
        $useRequestMemo = config('cache.default') !== 'array';
        if ($useRequestMemo && array_key_exists($kunci, $this->requestMemo)) {
            return $this->requestMemo[$kunci]['nilai'];
        }

        // [B-15d] Cache per-kunci (invalidasi di set()) — 1 query per kunci hilang.
        //
        // Nilai dibungkus array `['nilai' => …]`: `Cache::remember()` memakai
        // `! is_null($value)` sebagai penanda hit, jadi nilai NULL (kunci yang
        // belum pernah disimpan) akan MISS terus-menerus dan query terus kena.
        $hit = Cache::remember(
            self::CACHE_PREFIX.$kunci,
            self::CACHE_TTL,
            fn (): array => ['nilai' => $this->ambilNilai($kunci) ?? $default]
        );

        if ($useRequestMemo) {
            $this->requestMemo[$kunci] = $hit;
        }

        return $hit['nilai'];
    }

    /**
     * [B-15d] Ambil banyak kunci dalam SATU query (`whereIn`).
     * Dipakai CrmController::config() GET yang butuh 5 kunci sekaligus —
     * sebelumnya 5 query (1 per kunci), sekarang 1.
     *
     * @param  array<int, string>  $kunci
     * @return array<string, mixed> hanya kunci yang ADA di tabel konfigurasi
     */
    public function getMany(array $kunci): array
    {
        $kunci = array_values(array_unique($kunci));
        if ($kunci === []) {
            return [];
        }

        $rows = DB::table('konfigurasi')->whereIn('kunci', $kunci)->get();
        $hasil = [];
        foreach ($rows as $row) {
            $hasil[$row->kunci] = $this->decode((string) $row->nilai);
        }

        if (config('cache.default') !== 'array') {
            foreach ($kunci as $k) {
                $this->requestMemo[$k] = ['nilai' => $hasil[$k] ?? null];
            }
        }

        return $hasil;
    }

    public function set(string $kunci, mixed $nilai, ?string $deskripsi = null): void
    {
        $existing = DB::table('konfigurasi')->where('kunci', $kunci)->first();
        $now = now();

        $encoded = is_scalar($nilai) ? (string) $nilai : (string) json_encode($nilai);

        if ($existing) {
            DB::table('konfigurasi')->where('kunci', $kunci)->update([
                'nilai' => $encoded,
                'deskripsi' => $deskripsi,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('konfigurasi')->insert([
                'kunci' => $kunci,
                'nilai' => $encoded,
                'deskripsi' => $deskripsi,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // [B-15d] Invalidasi cache WAJIB di titik tulis (satu-satunya jalur tulis).
        unset($this->requestMemo[$kunci]);
        Cache::forget(self::CACHE_PREFIX.$kunci);

        self::dispatchSyncIfAllowed($kunci, $encoded, $deskripsi);
    }

    public function flushMemoryCache(): void
    {
        $this->requestMemo = [];
    }

    /**
     * [B-15d] Baca 1 kunci langsung dari DB (tanpa cache) — dipakai `get()`.
     */
    private function ambilNilai(string $kunci): mixed
    {
        $row = DB::table('konfigurasi')->where('kunci', $kunci)->first();
        if (! $row) {
            return null;
        }

        return $this->decode((string) $row->nilai);
    }

    /**
     * Nilai konfigurasi disimpan sebagai string; string JSON → decode, selain itu
     * dikembalikan apa adanya (paritas dgn perilaku lama).
     */
    private function decode(string $val): mixed
    {
        $decoded = json_decode($val, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $val;
    }

    /**
     * Default strategi (dipakai PricingService/TierService bila config kosong).
     */
    public function defaults(): array
    {
        return [
            'poin_earn_persen' => 5,          // % dari nominal transaksi → poin
            'poin_redeem_rupiah' => 100,       // 1 poin = Rp X diskon
            'diskon_silver' => 3,
            'diskon_gold' => 5,
            'diskon_platinum' => 10,
            'reseller_default_persen' => 5.0, // default % diskon reseller dari retail
            'agen_default_persen' => 10.0,    // default % diskon agen dari retail
            'mitra_dapat_poin' => false,      // mitra tidak dapat poin loyalty untuk mencegah dobel benefit
            'mitra_reward_mode' => 'diskon_langsung', // diskon_langsung | komisi_akumulasi
            'harga_partai_aktif' => true,
            'harga_partai_berlaku_untuk' => 'semua', // semua (keduanya) | member (member saja) | umum (umum saja)
            'harga_partai_min_qty' => 5,      // minimal qty 1 produk (atau akumulasi)
            'harga_partai_qty_diskon_persen' => 3.0, // diskon % harga partai berbasis qty
            'harga_partai_min_nominal' => 1000000.0, // minimal belanja keranjang
            'harga_partai_nominal_diskon_persen' => 2.0, // diskon % harga partai berbasis nominal belanja
            'margin_guard_buffer_persen' => 5.0, // buffer operasional, packing, & toleransi pembulatan (%)
            'payment_gateway_fee_persen' => 0.0, // biaya MDR/transaksi gateway toko (%)
            'poin_maks_potongan_persen' => 50.0, // batas maksimal transaksi dipotong poin (%)
            'komisi_agen_default_persen' => 5.0, // estimasi komisi default agen (%)
            'voucher_auto_approve_max_persen' => 15.0,
            'voucher_auto_approve_max_nominal' => 100000.0,
            'voucher_wajib_approval_jika_margin_warning' => true,
        ];
    }

    public function marginGuardBufferPersen(): float
    {
        return (float) ($this->get('margin_guard_buffer_persen') ?? 5.0);
    }

    public function paymentGatewayFeePersen(): float
    {
        return (float) ($this->get('payment_gateway_fee_persen') ?? 0.0);
    }

    public function poinMaksPotonganPersen(): float
    {
        return (float) ($this->get('poin_maks_potongan_persen') ?? 50.0);
    }

    public function komisiAgenDefaultPersen(): float
    {
        return (float) ($this->get('komisi_agen_default_persen') ?? 5.0);
    }

    /**
     * [SSOT] Single Source of Truth ringkasan seluruh komponen potongan, komisi,
     * dan beban biaya pengurang nilai harga produk di seluruh sistem.
     */
    public function getRingkasanPotonganSistem(?string $kategori = null): array
    {
        // 1. Diskon member tier tertinggi yang aktif
        $maxTierDiskon = 0.0;
        if (class_exists(TierMembership::class)) {
            $maxTierDiskon = (float) (TierMembership::where('is_active', true)->max('diskon_persen') ?? 10.0);
        }

        // 2. Diskon mitra default
        $diskonReseller = $this->resellerDefaultPersen();
        $diskonAgen = $this->agenDefaultPersen();
        $maxMitraDiskon = max($maxTierDiskon, $diskonAgen, $diskonReseller);

        // 3. Diskon partai (jika diaktifkan)
        $diskonPartai = 0.0;
        if ($this->hargaPartaiAktif()) {
            $diskonPartai = $this->hargaPartaiMaxDiskonPersen();
        }

        // 4. Komisi penjualan tertinggi aktif
        $komisiPersen = $this->komisiAgenDefaultPersen();
        if (class_exists(KomisiSkema::class)) {
            $komisiQuery = KomisiSkema::where('trigger_tipe', 'penjualan')
                ->where('is_aktif', true)
                ->where('tipe', 'persen');

            if ($kategori) {
                $komisiQuery->where(function ($q) use ($kategori) {
                    $q->whereNull('kategori')->orWhere('kategori', $kategori);
                });
            }

            $maxKomisiDb = $komisiQuery->max('nilai');
            if ($maxKomisiDb !== null && (float) $maxKomisiDb > 0) {
                $komisiPersen = (float) $maxKomisiDb;
            }
        }

        // 5. Buffer biaya operasional, packaging & margin error
        $bufferPersen = $this->marginGuardBufferPersen();

        // 6. Biaya MDR / payment gateway toko
        $gatewayFeePersen = $this->paymentGatewayFeePersen();

        // 7. Maksimal potongan poin per transaksi
        $poinMaksPotongan = $this->poinMaksPotonganPersen();

        // Total akumulasi beban potongan maksimal yang wajib diantisipasi oleh harga retail
        // [SSOT] Diskon partai diakumulasikan karena dapat dipicu saat pembelian partai (baik umum maupun member)
        $totalPotonganPersen = min(60.0, round($maxMitraDiskon + $diskonPartai + $komisiPersen + $bufferPersen + $gatewayFeePersen, 2));

        // Minimum markup % yang dibutuhkan: (P / (100 - P)) * 100
        $faktorPembagi = max(0.1, (100 - $totalPotonganPersen) / 100);
        $minMarkupPersen = round(((1 / $faktorPembagi) - 1) * 100, 2);

        return [
            'max_tier_diskon' => $maxTierDiskon,
            'diskon_reseller' => $diskonReseller,
            'diskon_agen' => $diskonAgen,
            'max_mitra_diskon' => $maxMitraDiskon,
            'diskon_partai_max' => $diskonPartai,
            'komisi_persen' => $komisiPersen,
            'buffer_biaya_persen' => $bufferPersen,
            'gateway_fee_persen' => $gatewayFeePersen,
            'poin_maks_potongan_persen' => $poinMaksPotongan,
            'total_potongan_persen' => $totalPotonganPersen,
            'min_markup_persen' => $minMarkupPersen,
        ];
    }

    public function resellerDefaultPersen(): float
    {
        return (float) ($this->get('reseller_default_persen') ?? 5.0);
    }

    public function agenDefaultPersen(): float
    {
        return (float) ($this->get('agen_default_persen') ?? 10.0);
    }

    public function mitraDapatPoin(): bool
    {
        $val = $this->get('mitra_dapat_poin');
        if ($val === null) {
            return false;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function mitraRewardMode(): string
    {
        return (string) ($this->get('mitra_reward_mode') ?? 'diskon_langsung');
    }

    public function hargaPartaiAktif(): bool
    {
        $val = $this->get('harga_partai_aktif');
        if ($val === null) {
            return true;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function hargaPartaiBerlakuUntuk(): string
    {
        $val = $this->get('harga_partai_berlaku_untuk');

        return ! empty($val) ? (string) $val : 'semua';
    }

    public function hargaPartaiMinQty(): int
    {
        return (int) ($this->get('harga_partai_min_qty') ?? 5);
    }

    public function hargaPartaiQtyDiskonPersen(): float
    {
        return (float) ($this->get('harga_partai_qty_diskon_persen') ?? 3.0);
    }

    public function hargaPartaiMinNominal(): float
    {
        return (float) ($this->get('harga_partai_min_nominal') ?? 1000000.0);
    }

    public function hargaPartaiNominalDiskonPersen(): float
    {
        return (float) ($this->get('harga_partai_nominal_diskon_persen') ?? 2.0);
    }

    /**
     * Daftar tier kuantitas harga partai (diurutkan dari min_qty terbesar ke terkecil).
     *
     * @return array<int, array{min_qty: int, diskon_persen: float}>
     */
    public function hargaPartaiTiersQty(): array
    {
        $raw = $this->get('harga_partai_tiers_qty');
        if (! empty($raw)) {
            $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
            if (is_array($decoded) && count($decoded) > 0) {
                $cleaned = [];
                foreach ($decoded as $t) {
                    $q = (int) ($t['min_qty'] ?? 0);
                    $d = (float) ($t['diskon_persen'] ?? 0);
                    if ($q > 0 && $d > 0) {
                        $cleaned[] = ['min_qty' => $q, 'diskon_persen' => $d];
                    }
                }
                if (count($cleaned) > 0) {
                    usort($cleaned, fn ($a, $b) => ($b['min_qty'] <=> $a['min_qty']));

                    return $cleaned;
                }
            }
        }

        // Fallback backward-compatible ke nilai tunggal
        $minQty = $this->hargaPartaiMinQty();
        $diskon = $this->hargaPartaiQtyDiskonPersen();
        if ($minQty > 0 && $diskon > 0) {
            return [['min_qty' => $minQty, 'diskon_persen' => $diskon]];
        }

        return [];
    }

    /**
     * Daftar tier nominal belanja harga partai (diurutkan dari min_nominal terbesar ke terkecil).
     *
     * @return array<int, array{min_nominal: float, diskon_persen: float}>
     */
    public function hargaPartaiTiersNominal(): array
    {
        $raw = $this->get('harga_partai_tiers_nominal');
        if (! empty($raw)) {
            $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
            if (is_array($decoded) && count($decoded) > 0) {
                $cleaned = [];
                foreach ($decoded as $t) {
                    $nom = (float) ($t['min_nominal'] ?? 0);
                    $d = (float) ($t['diskon_persen'] ?? 0);
                    if ($nom > 0 && $d > 0) {
                        $cleaned[] = ['min_nominal' => $nom, 'diskon_persen' => $d];
                    }
                }
                if (count($cleaned) > 0) {
                    usort($cleaned, fn ($a, $b) => ($b['min_nominal'] <=> $a['min_nominal']));

                    return $cleaned;
                }
            }
        }

        // Fallback backward-compatible ke nilai tunggal
        $minNominal = $this->hargaPartaiMinNominal();
        $diskon = $this->hargaPartaiNominalDiskonPersen();
        if ($minNominal > 0 && $diskon > 0) {
            return [['min_nominal' => $minNominal, 'diskon_persen' => $diskon]];
        }

        return [];
    }

    /**
     * Ambil diskon partai maksimal dari seluruh skema tier yang aktif.
     */
    public function hargaPartaiMaxDiskonPersen(): float
    {
        if (! $this->hargaPartaiAktif()) {
            return 0.0;
        }

        $maxQty = 0.0;
        foreach ($this->hargaPartaiTiersQty() as $t) {
            $maxQty = max($maxQty, (float) ($t['diskon_persen'] ?? 0));
        }

        $maxNominal = 0.0;
        foreach ($this->hargaPartaiTiersNominal() as $t) {
            $maxNominal = max($maxNominal, (float) ($t['diskon_persen'] ?? 0));
        }

        return max($maxQty, $maxNominal);
    }

    public function poinEarnPersen(): float
    {
        return (float) ($this->get('poin_earn_persen') ?? 0);
    }

    public function poinRedeemRupiah(): float
    {
        return (float) ($this->get('poin_redeem_rupiah') ?? 100.0);
    }

    /**
     * Apakah Pajak Otomatis diaktifkan di cabang ini?
     * Returning nullable utk backward compatibility.
     */
    public function getPpnEnabled(?int $cabangId = null): ?bool
    {
        $key = $cabangId ? "ppn_enabled.{$cabangId}" : 'ppn_enabled';
        $val = $this->get($key);

        return $val === null ? null : (bool) $val;
    }

    /**
     * Persen PPN utk cabang ini (default 11).
     */
    public function getPpnPercent(?int $cabangId = null): float
    {
        $key = $cabangId ? "ppn_percent.{$cabangId}" : 'ppn_percent';

        return (float) ($this->get($key) ?? 11);
    }

    /**
     * Simpan konfigurasi Pajak Otomatis.
     */
    public function setPpn(?int $cabangId, bool $enabled, float $percent): void
    {
        $this->set("ppn_enabled.{$cabangId}", $enabled, 'Pajak Otomatis diaktifkan di cabang');
        $this->set("ppn_percent.{$cabangId}", $percent, 'Persen PPN per cabang');
    }

    /**
     * Setup konfigurasi PPN default (idempotent).
     */
    public function seedPpnDefaults(): void
    {
        $this->set('ppn_enabled', false, 'Aktifkan Pajak Otomatis per cabang');
        $this->set('ppn_percent', 11, 'Persen PPN nasional default');
    }

    /**
     * Konfigurasi cetak label QR barcode produk.
     * Default preset 33mm x 15mm sesuai kebutuhan label rak/produk.
     */
    public function getLabelQrConfig(): array
    {
        $default = [
            'preset' => '33x15',
            'width' => 33.0,
            'height' => 15.0,
            'margin_top' => 1.0,
            'margin_bottom' => 1.0,
            'margin_left' => 1.5,
            'margin_right' => 1.5,
            'show_brand' => true,
            'show_price' => true,
            'show_sku' => true,
            // Printer Hardware (peta printer)
            'thermal_printer_name' => '',
            'thermal_bluetooth_mac' => '',
            'thermal_auto_print' => false,
        ];

        $cfg = $this->get('label_qr_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    public function getBrandName(): string
    {
        return (string) ($this->get('app_brand_name') ?? $this->getStrukConfig()['nama_toko'] ?? config('app.name', 'BREMSPACE'));
    }

    public function getAppLogo(): ?string
    {
        return $this->get('app_logo');
    }

    public function getAppFavicon(): ?string
    {
        try {
            return $this->get('app_favicon');
        } catch (\Throwable) {
            // Error page bisa dirender saat DB belum tersedia.
            return null;
        }
    }

    /**
     * Konfigurasi struk kasir / POS thermal print.
     * Default lebar 80mm, lengkap dengan header toko, QR code retur, dan garansi.
     */
    public function getStrukConfig(): array
    {
        $default = [
            // Header Toko
            'nama_toko' => 'BREMSPACE',
            'slogan' => 'Pusat Sparepart & Servis Gadget',
            'alamat' => 'Jl. Veteran No. 12',
            'telepon' => '6281234567890',
            'website_medsos' => 'www.bremspace.com',
            'logo_url' => $this->get('app_logo'),

            // Komponen Informasi
            'show_cabang' => true,
            'show_kasir' => true,
            'show_pelanggan' => true,
            'show_waktu' => true,
            'show_subtotal_breakdown' => true,

            // QR Code Faktur Retur & Garansi
            'show_qr_retur' => true,
            'qr_size' => 4,
            'qr_caption' => 'Scan QR ini untuk retur & klaim garansi',

            // Footer & Ketentuan
            'footer_text' => 'Terima kasih atas kunjungan Anda!',
            'kebijakan_retur' => 'Maksimal klaim retur / garansi 3 hari dengan membawa struk ber-QR ini.',
            'catatan_kaki' => 'Segel toko wajib utuh & fisik barang tidak cacat.',

            // Format Cetak
            'default_width' => '80mm',
            'font_size' => 'small',
            'auto_print' => false,

            // Thermal Printer Hardware
            'thermal_printer_name' => '',    // CUPS printer name (e.g., 'POS-58', 'TM-T20')
            'thermal_bluetooth_mac' => '',   // Bluetooth MAC for Web Bluetooth (e.g., 'AA:BB:CC:DD:EE:FF')
            'thermal_auto_print' => false,   // Auto-print per transaction (alias of auto_print)
            'thermal_print_mode' => 'direct', // direct | browser
        ];

        $cfg = $this->get('struk_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    /**
     * Konfigurasi format cetak dokumen WMS (Purchase Order, Bukti GRN, Berita Acara).
     * Default format: Setengah A4 (A5 portrait) dengan margin 8mm.
     */
    public function getWmsDocConfig(): array
    {
        $default = [
            'paper_size' => 'a5', // a5, a4
            'orientation' => 'portrait', // portrait, landscape
            'margin_mm' => 8,
            'font_size' => '10pt',
            'show_kop' => true,
            'show_ttd' => true,
            // Printer Hardware
            'thermal_printer_name' => '',
            'thermal_bluetooth_mac' => '',
            'thermal_auto_print' => false,
        ];

        $cfg = $this->get('wms_doc_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    /**
     * SOT Identitas & Kop Surat Cetak Universal.
     * Digunakan bersama oleh Struk, Label, Dokumen WMS, Slip Gaji, dan Laporan.
     */
    public function getPrintHeader(): array
    {
        $struk = $this->getStrukConfig();

        return [
            'nama_toko' => $struk['nama_toko'] ?? 'BREMSPACE',
            'slogan' => $struk['slogan'] ?? 'Pusat Sparepart & Servis Gadget',
            'alamat' => $struk['alamat'] ?? 'Jl. Veteran No. 12',
            'telepon' => $struk['telepon'] ?? '6281234567890',
            'website_medsos' => $struk['website_medsos'] ?? 'www.bremspace.com',
        ];
    }

    /**
     * Konfigurasi format cetak Slip Gaji HR & Payroll.
     */
    public function getSlipGajiConfig(): array
    {
        $default = [
            'paper_size' => 'a5', // a5, a4, 80mm
            'orientation' => 'portrait', // portrait, landscape
            'margin_mm' => 8,
            'font_size' => '10pt',
            'show_kop' => true,
            'show_komisi_detail' => true,
            'show_potongan' => true,
            'show_ttd' => true,
            'catatan_kaki' => 'Dokumen ini bersifat rahasia dan diterbitkan secara elektronik oleh sistem ERP.',
            // Printer Hardware
            'thermal_printer_name' => '',
            'thermal_bluetooth_mac' => '',
            'thermal_auto_print' => false,
        ];

        $cfg = $this->get('slip_gaji_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    /**
     * Konfigurasi format cetak Laporan Keuangan & Operasional.
     */
    public function getLaporanDocConfig(): array
    {
        $default = [
            'paper_size' => 'a4', // a4, f4, letter
            'orientation' => 'landscape', // landscape, portrait
            'margin_mm' => 10,
            'font_size' => '9pt',
            'show_kop' => true,
            'show_ttd' => true,
            'show_audit_footer' => true,
            'jabatan_pembuat' => 'Staf Akuntansi / Kasir',
            'jabatan_pemeriksa' => 'Kepala Cabang / Spv',
            'jabatan_penyetuju' => 'Owner / Direktur',
            // Printer Hardware
            'thermal_printer_name' => '',
            'thermal_bluetooth_mac' => '',
            'thermal_auto_print' => false,
        ];

        $cfg = $this->get('laporan_doc_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    /**
     * Konfigurasi format cetak Label Pengiriman Ekspedisi (Pesanan Online).
     */
    /**
     * Label stiker untuk barang hasil retur konsumen.
     * QR di label mengarah ke halaman detail publik (bisa dibagikan ke supplier).
     */
    public function getLabelReturConfig(): array
    {
        $default = [
            'preset' => '33x15',
            'width' => 33.0,
            'height' => 15.0,
            'margin_top' => 1.0,
            'margin_bottom' => 1.0,
            'margin_left' => 1.5,
            'margin_right' => 1.5,
            'copies' => 1,
            'auto_print' => false,
            'public_base_url' => 'https://uteparts.id',
            'show_customer' => false,
            'show_photos' => true,
            'show_audit' => true,
            'catatan' => 'BARANG RETUR — TIDAK DIJUAL. Simpan di gudang karantina sampai ada keputusan retur supplier.',
            'thermal_printer_name' => '',
        ];

        $cfg = $this->get('label_retur_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }

    public function getLabelPengirimanConfig(): array
    {
        $default = [
            'paper_size' => '100x150', // 100x150, 80x100, 80mm, a6
            'margin_mm' => 5,
            'show_sender' => true,
            'show_item_list' => true,
            'show_qr_resi' => true,
            'show_fragile_warning' => true,
            'catatan_pengiriman' => 'FRAGILE: Barang Elektronik & Sparepart HP. Jangan dibanting / ditindih beban berat.',
            // Printer Hardware
            'thermal_printer_name' => '',
            'thermal_bluetooth_mac' => '',
            'thermal_auto_print' => false,
        ];

        $cfg = $this->get('label_pengiriman_config');

        return is_array($cfg) ? array_merge($default, $cfg) : $default;
    }
}
