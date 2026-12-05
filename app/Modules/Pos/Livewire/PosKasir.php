<?php

namespace App\Modules\Pos\Livewire;

use App\Models\User;
use App\Models\UserPreference;
use App\Modules\Akunting\Models\AkunCOA;
use App\Modules\Akunting\Models\Piutang;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Crm\Services\PartaiPricingService;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Notifikasi\Services\WaTemplateService;
use App\Modules\Pos\Jobs\PrintThermalJob;
use App\Modules\Pos\Livewire\Concerns\ManagesHoldTransactions;
use App\Modules\Pos\Livewire\Concerns\ManagesKasLaci;
use App\Modules\Pos\Livewire\Concerns\ManagesVoucherPos;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\HargaFleksibelService;
use App\Modules\Pos\Services\KasSesiState;
use App\Modules\Pos\Services\PembayaranPesananOnlineService;
use App\Modules\Pos\Services\PosCheckoutService;
use App\Modules\Pos\Services\PricingService;
use App\Modules\Pos\Services\QrisService;
use App\Modules\Pos\Services\StrukTransaksiService;
use App\Modules\Pos\Services\TransaksiSequenceService;
use App\Modules\Pos\Services\TransaksiVoidService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\TransactionActivityLogService;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Servis\Services\ServisService;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SatuanUnit;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Wms\Services\LokasiBarangService;
use App\Modules\Wms\Services\NomorSeriService;
use App\Modules\Wms\Services\ScanResolverService;
use App\Modules\Wms\Services\StockReservationService;
use App\Support\NomorTeleponIndonesia;
use App\Traits\ParsesNominal;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class PosKasir extends Component
{
    use ManagesHoldTransactions;
    use ManagesKasLaci;
    use ManagesVoucherPos;
    use ParsesNominal;
    use PunyaRiwayatAktivitas;

    /** [B-02/P1-5] Jumlah produk per muat katalog (lazy load pagination). */
    public const BATAS_PRODUK_AWAL = 20;

    /**
     * [B-02] Stok saat belum ada gudang aktif = 0 (bukan batas longgar).
     * Kebijakan owner final: stok 0 = produk TIDAK BISA DIPILIH (hard-block,
     * backorder dibatalkan). Nilai 0 ikut Testosterone "satu kriteria stok"
     * supaya kartu katalog & addToCart() tidak punya jalan bypass lewat
     * "gudang belum dipilih" — pemanggil wajib pesan "Pilih gudang terlebih
     * dahulu".
     */
    public const STOK_TANPA_GUDANG = 0;

    // [T-09] state sesi kas
    public $kasAktif = null;

    // Search & Filter state
    public string $search = '';

    // Filter values
    public ?int $filterKategoriId = null;

    public ?int $filterBrandId = null;

    public ?int $filterKualitasId = null;

    public ?int $filterTipeHpId = null;

    public ?string $filterBrandKompatibel = null;

    public ?string $filterModelKompatibel = null;

    public ?string $filterKondisi = null;

    public ?string $filterSatuan = null;

    public ?string $filterAbcClass = null;

    public bool $filterHanyaReadyStok = false;

    public string $filterStokStatus = 'semua'; // 'semua', 'ready', 'menipis', 'habis'

    // Filter toggle preferences (checkbox custom)
    public array $visibleFilters = [
        'kategori' => false,
        'brand' => false,
        'kualitas' => false,
        'tipe_hp' => false,
        'brand_kompatibel' => false,
        'model_kompatibel' => false,
        'kondisi' => false,
        'satuan' => false,
        'abc_class' => false,
        'stok' => false,
    ];

    public bool $showCustomFilterSettings = false;

    // [B-02/P1-5] Batas katalog yang dimuat (load-more "Muat lebih banyak")
    public int $batasProduk = self::BATAS_PRODUK_AWAL;

    public bool $adaLebihBanyak = false;

    public ?int $selectedCustomerId = null;

    public ?int $selectedGudangId = null;

    // Cart state: [item_key => ['produk_id', 'sku_variant_id', 'nama', 'varian', 'harga', 'qty', 'diskon', 'subtotal', 'stok_max']]
    public array $cart = [];

    // Summary state
    public float $diskonPersen = 0.0;

    public float $diskonNominal = 0.0;

    public int $poinDitukar = 0;

    public float $diskonPoin = 0.0;

    public float $diskonPartai = 0.0;

    /** Persentase partai yang benar-benar dipakai PartaiPricingService. */
    public float $diskonPartaiPersen = 0.0;

    public string $alasanPartai = '';

    public string $modeRewardMitra = 'diskon_langsung'; // diskon_langsung | komisi_akumulasi

    // Diskon langsung modal state & Otorisasi Owner/Super Admin
    public bool $showDiskonModal = false;

    public string $tipeDiskonPilihan = 'persen'; // persen | nominal

    public float $tempDiskonPersen = 0.0;

    public string $tempDiskonNominal = '0';

    public ?int $diskonManualAuthorizedById = null;

    public string $diskonManualAuthorizedByName = '';

    public string $diskonManualAlasan = '';

    public string $diskonSupervisorAuth = '';

    public string $diskonSupervisorPassword = '';

    public float $pajakNominal = 0.0;

    // [F1-2][H11] DPP kanonik (PajakService::hitungPenjualan): exclusive = subtotal - diskon;
    // inclusive = net/(1+persen). totalAkhir = dpp + pajakNominal (benar utk kedua mode).
    public float $dpp = 0.0;

    public float $ppnPersen = 0.0;

    // Payment modal state
    public bool $showPaymentModal = false;

    public string $metodeBayar = 'tunai'; // tunai, transfer, qris, split

    public mixed $jumlahBayar = 0.0;

    public string $catatan = '';

    // Split payment details
    public mixed $splitTunai = 0.0;

    public mixed $splitNonTunai = 0.0;

    public string $splitMetodeNonTunai = 'qris';

    // Receipt modal state
    public bool $showReceiptModal = false;

    public ?int $completedTransactionId = null;

    public ?array $receiptData = null;

    // Riwayat transaksi modal state
    public bool $showRiwayatTransaksiModal = false;

    public string $riwayatSearch = '';

    // [VOID TRANSAKSI] State Modal Otorisasi Void
    public bool $showVoidModal = false;

    public ?int $voidTransaksiId = null;

    public ?string $voidNoTransaksi = null;

    public float $voidTotalAkhir = 0;

    public string $voidAlasan = '';

    public string $voidSupervisorAuth = '';

    public string $voidSupervisorPassword = '';

    // [T-03] Transaksi ditahan (park)
    public bool $showDitahanPanel = false;

    // [T-08] Pencarian & tambah pelanggan quick
    public string $pelangganSearch = '';

    /** Pencarian pelanggan di kasir dimuat bertahap (infinite scroll). */
    public int $pelangganLimit = 8;

    public bool $showPelangganBaruModal = false;

    public array $pelangganBaruForm = [
        'nama' => '', 'telepon' => '', 'email' => '', 'alamat' => '',
        'tanggal_lahir' => '', 'is_reseller' => false, 'tipe_konsumen' => 'retail',
        'kode_agen' => '', 'referral_kode' => '',
    ];

    // [T-09] Kas sesi modal
    public bool $showKasModal = false;

    // Pengaturan Garansi Sparepart Manual saat Transaksi & Serah Terima Online
    public string $garansiPilihan = '3_hari'; // '3_hari', '7_hari', '14_hari', '30_hari', 'custom', 'tanpa_garansi'

    public ?int $garansiCustomHari = 3;

    public string $catatanGaransi = '';

    public bool $konfirmasiGaransiOnline = false;

    public bool $kasModeBuka = true;

    // Raw input values (user types "1.000.000" → stored as "1000000")
    public string $kasSaldoAwalRaw = '';

    public string $kasSaldoFisikRaw = '';

    // Parsed numeric values for backend
    public float $kasSaldoAwal = 0;

    public float $kasSaldoFisik = 0;

    public ?array $kasHasil = null;

    // [T-33] sumber saldo awal sesi: manual | carryover (diisi dari sesi tutup sebelumnya)
    public string $kasSumber = 'manual';

    // [KAS-LACI] Sumber dana dropdown + pending approval state
    public array $akunSumberList = [];

    public string $selectedAkunSumber = '110-01';

    public bool $kasPendingApproval = false;

    // [KAS-LACI-MUTASI] Modal Mutasi Kas Laci (In/Out non-POS)
    public bool $showMutasiKasModal = false;

    public string $mutasiJenis = 'keluar'; // 'masuk' | 'keluar'

    public string $mutasiNominalRaw = '';

    public float $mutasiNominal = 0;

    public string $mutasiAkunLawan = '';

    public string $mutasiKeterangan = '';

    public array $mutasiKategoriList = [];

    public array $riwayatMutasiSesi = [];

    // [F2-3] Scan/autocomplete nomor seri utk item keranjang sn=true
    public string $snSearch = '';

    public string $snItemKey = '';

    // Harga fleksibel permission guard
    public bool $canHargaFleksibel = false;

    // [POS-SERVIS] Integrasi pembayaran servis di kasir POS
    public bool $showBayarServisModal = false;

    public string $searchServis = '';

    public ?int $selectedServisId = null;

    public ?array $selectedServisDetail = null;

    public string $servisMetodeBayar = 'tunai';

    public mixed $servisJumlahBayar = 0;

    public mixed $servisKembalian = 0;

    public mixed $servisSplitTunai = 0;

    public mixed $servisSplitNonTunai = 0;

    public string $servisSplitMetodeNonTunai = 'qris';

    public bool $servisUbahStatusDiambil = true;

    public string $servisCatatan = '';

    // [POS-ONLINE-PICKUP] Pembayaran pesanan online (bayar di toko / pickup) dari layar kasir
    public bool $showPesananOnlineModal = false;

    public string $pencarianPesananOnline = '';

    public ?int $pesananOnlineTerpilih = null;

    public string $metodeBayarOnline = 'tunai'; // tunai | qris | transfer

    public mixed $nominalBayarOnline = 0;

    // [POS-QRIS] Integrasi QRIS Dinamis Toko
    public ?string $qrisKasirSvg = null;

    public ?string $qrisMerchantName = null;

    public bool $qrisTersedia = false;

    public bool $qrisTerbayarOtomatis = false;

    public ?string $waQrisUrl = null;

    public ?string $qrisCustomerPhone = null;

    public ?string $qrisInvoice = null;

    public function mount()
    {
        // Set default gudang dari active session cabang
        $cabangId = session('cabang_id');
        if ($cabangId) {
            $this->selectedGudangId = Gudang::where('cabang_id', $cabangId)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderByRaw("CASE WHEN LOWER(nama) LIKE '%toko%' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->value('id');
        }

        $this->loadUserPreferences();
        $this->validasiGudangCabang();

        // [T-09] Deteksi sesi kas terbuka utk user/cabang
        $this->checkKasSesi();

        // [T-09] Auto-open modal buka kas saat masuk POS bila sesi belum aktif (transaksi tunai diblokir)
        if (! app(KasSesiState::class)->isActiveSesi()) {
            $this->bukaKasModal();
        }

        // Harga fleksibel permission
        $this->canHargaFleksibel = auth()->user()?->hasPermissionTo('atur-harga-fleksibel') ?? false;

        // [POS-SERVIS] Direct link dari Kanban Servis / Riwayat
        if (request()->has('bayar_servis_id')) {
            $this->bukaBayarServisModal((int) request()->query('bayar_servis_id'));
        } elseif (request()->has('tiket_servis_id')) {
            $this->bukaBayarServisModal((int) request()->query('tiket_servis_id'));
        }

        // [POS-ONLINE-PICKUP] Direct link dari notifikasi / Pesanan Online index
        if (request()->has('pesanan_online_id') || request()->has('pickup_id')) {
            $orderId = (int) (request()->query('pesanan_online_id') ?: request()->query('pickup_id'));
            $this->bukaPesananOnlineModal();
            if ($orderId > 0) {
                $this->pilihPesananOnline($orderId);
            }
        } elseif (request()->boolean('pesanan_online')) {
            $this->bukaPesananOnlineModal();
        }

        // [POS-RETUR] Direct link untuk proses retur penjualan -> arahkan ke halaman dedicated /app/pos/retur
        if (request()->has('retur_id') || request()->has('transaksi_retur_id')) {
            $returTrxId = (int) (request()->query('retur_id') ?: request()->query('transaksi_retur_id'));
            if ($returTrxId > 0) {
                return redirect()->to("/app/pos/retur?transaksi_id={$returTrxId}");
            }
        } elseif (request()->boolean('retur')) {
            return redirect()->to('/app/pos/retur');
        }

        // [AUTO-RESTORE] Pulihkan draft transaksi & checkout jika kasir me-refresh browser
        if (! app()->runningUnitTests() || config('pos.test_auto_restore')) {
            if (! request()->has('bayar_servis_id') && ! request()->has('tiket_servis_id') && ! request()->has('pesanan_online_id') && ! request()->has('pickup_id')) {
                $this->pulihkanDraftCheckout();
            }
        }
    }

    /**
     * Livewire lifecycle hook — simpan draft state otomatis setiap siklus render selesai.
     */
    public function dehydrate(): void
    {
        $this->simpanDraftCheckout();
    }

    private function getDraftCacheKey(): string
    {
        $userId = auth()->id() ?? 0;
        $cabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;

        return "pos_draft_{$userId}_{$cabangId}";
    }

    public function simpanDraftCheckout(): void
    {
        if (empty($this->cart)) {
            $this->hapusDraftCheckout();

            return;
        }

        $draft = [
            'cart' => $this->cart,
            'selectedCustomerId' => $this->selectedCustomerId,
            'selectedGudangId' => $this->selectedGudangId,
            'diskonPersen' => $this->diskonPersen,
            'diskonNominal' => $this->diskonNominal,
            'diskonManualAuthorizedById' => $this->diskonManualAuthorizedById,
            'diskonManualAuthorizedByName' => $this->diskonManualAuthorizedByName,
            'diskonManualAlasan' => $this->diskonManualAlasan,
            'poinDitukar' => $this->poinDitukar,
            'diskonPoin' => $this->diskonPoin,
            'diskonPartai' => $this->diskonPartai,
            'diskonPartaiPersen' => $this->diskonPartaiPersen,
            'alasanPartai' => $this->alasanPartai,
            'voucherKodeAktif' => $this->voucherKodeAktif,
            'voucherKlaimNama' => $this->voucherKlaimNama,
            'voucherKlaimTelepon' => $this->voucherKlaimTelepon,
            'showPaymentModal' => $this->showPaymentModal,
            'metodeBayar' => $this->metodeBayar,
            'jumlahBayar' => $this->jumlahBayar,
            'catatan' => $this->catatan,
            'splitTunai' => $this->splitTunai,
            'splitNonTunai' => $this->splitNonTunai,
            'splitMetodeNonTunai' => $this->splitMetodeNonTunai,
            'qrisKasirSvg' => $this->qrisKasirSvg,
            'qrisMerchantName' => $this->qrisMerchantName,
            'qrisTersedia' => $this->qrisTersedia,
            'qrisInvoice' => $this->qrisInvoice,
            'qrisCustomerPhone' => $this->qrisCustomerPhone,
            'qrisTerbayarOtomatis' => $this->qrisTerbayarOtomatis,
            'saved_at' => now()->timestamp,
        ];

        Cache::put($this->getDraftCacheKey(), $draft, 86400);
    }

    public function pulihkanDraftCheckout(): void
    {
        $draft = Cache::get($this->getDraftCacheKey());
        if (! is_array($draft) || empty($draft['cart'])) {
            return;
        }

        $restoredCart = $draft['cart'] ?? [];
        foreach ($restoredCart as $k => $item) {
            if (empty($item['sku']) && ! empty($item['produk_id'])) {
                $p = Produk::with('skuVariants')->find($item['produk_id']);
                $v = ! empty($item['sku_variant_id']) ? SkuVariant::find($item['sku_variant_id']) : null;
                $restoredCart[$k]['sku'] = $v?->sku ?: ($p?->sku ?: ($p?->barcode ?: ($p?->kode_lama ?: 'PRD-'.str_pad((string) $item['produk_id'], 6, '0', STR_PAD_LEFT))));
            }
        }

        $this->cart = $restoredCart;
        $this->selectedCustomerId = $draft['selectedCustomerId'] ?? null;
        if (! empty($draft['selectedGudangId'])) {
            $this->selectedGudangId = $draft['selectedGudangId'];
        }
        $this->diskonPersen = (float) ($draft['diskonPersen'] ?? 0);
        $this->diskonNominal = (float) ($draft['diskonNominal'] ?? 0);
        $this->diskonManualAuthorizedById = $draft['diskonManualAuthorizedById'] ?? null;
        $this->diskonManualAuthorizedByName = $draft['diskonManualAuthorizedByName'] ?? '';
        $this->diskonManualAlasan = $draft['diskonManualAlasan'] ?? '';
        $this->poinDitukar = (int) ($draft['poinDitukar'] ?? 0);
        $this->diskonPoin = (float) ($draft['diskonPoin'] ?? 0);
        $this->diskonPartai = (float) ($draft['diskonPartai'] ?? 0);
        $this->diskonPartaiPersen = (float) ($draft['diskonPartaiPersen'] ?? 0);
        $this->alasanPartai = $draft['alasanPartai'] ?? '';
        $this->voucherKodeAktif = (string) ($draft['voucherKodeAktif'] ?? '');
        $this->voucherKodeInput = $this->voucherKodeAktif;
        $this->voucherKlaimNama = (string) ($draft['voucherKlaimNama'] ?? '');
        $this->voucherKlaimTelepon = (string) ($draft['voucherKlaimTelepon'] ?? '');
        $this->revalidasiVoucherAktif();

        if (! empty($draft['showPaymentModal'])) {
            $this->showPaymentModal = true;
            $this->metodeBayar = $draft['metodeBayar'] ?? 'tunai';
            $this->jumlahBayar = $draft['jumlahBayar'] ?? 0.0;
            $this->catatan = $draft['catatan'] ?? '';
            $this->splitTunai = $draft['splitTunai'] ?? 0.0;
            $this->splitNonTunai = $draft['splitNonTunai'] ?? 0.0;
            $this->splitMetodeNonTunai = $draft['splitMetodeNonTunai'] ?? 'qris';

            $this->qrisKasirSvg = $draft['qrisKasirSvg'] ?? null;
            $this->qrisMerchantName = $draft['qrisMerchantName'] ?? '';
            $this->qrisTersedia = (bool) ($draft['qrisTersedia'] ?? false);
            $this->qrisInvoice = $draft['qrisInvoice'] ?? null;
            $this->qrisCustomerPhone = $draft['qrisCustomerPhone'] ?? null;
            $this->qrisTerbayarOtomatis = (bool) ($draft['qrisTerbayarOtomatis'] ?? false);
        }

        $this->resetComputedTotals();
        $this->recalcPajak();

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Draft transaksi kasir sebelumnya berhasil dipulihkan otomatis.',
        ]);
    }

    public function hapusDraftCheckout(): void
    {
        Cache::forget($this->getDraftCacheKey());
    }

    public function loadUserPreferences(): void
    {
        $userId = auth()->id();
        if ($userId) {
            $prefs = UserPreference::getManyPrefs($userId, [
                'pos_kasir_custom_filters',
                'pos_kasir_selected_gudang_id',
            ]);
            if (is_array($prefs['pos_kasir_custom_filters'] ?? null)) {
                $this->visibleFilters = array_merge($this->visibleFilters, $prefs['pos_kasir_custom_filters']);
            }

            // Load saved warehouse preference
            $savedGudangId = $prefs['pos_kasir_selected_gudang_id'] ?? null;
            if ($savedGudangId && Gudang::where('id', $savedGudangId)->where('cabang_id', session('cabang_id'))->exists()) {
                $this->selectedGudangId = (int) $savedGudangId;
            }
        }
    }

    public function updatedSelectedGudangId(): void
    {
        $userId = auth()->id();
        if ($userId && $this->selectedGudangId) {
            UserPreference::setPref($userId, 'pos_kasir_selected_gudang_id', $this->selectedGudangId);
        }
    }

    public function updatedVisibleFilters(): void
    {
        $this->simpanPreferensi();
    }

    public function toggle(string $property): void
    {
        if (property_exists($this, $property)) {
            $this->$property = ! $this->$property;
        }
    }

    public function toggleFilter(string $key): void
    {
        if ($key === 'tipe_hp') {
            $key = 'model_kompatibel';
        }

        if (array_key_exists($key, $this->visibleFilters)) {
            $this->visibleFilters[$key] = ! $this->visibleFilters[$key];
            if ($key === 'model_kompatibel') {
                $this->visibleFilters['tipe_hp'] = false;
            }
            if (! $this->visibleFilters[$key]) {
                match ($key) {
                    'kategori' => $this->filterKategoriId = null,
                    'brand' => $this->filterBrandId = null,
                    'kualitas' => $this->filterKualitasId = null,
                    'tipe_hp', 'model_kompatibel' => [
                        $this->filterTipeHpId = null,
                        $this->filterModelKompatibel = null,
                    ],
                    'brand_kompatibel' => $this->filterBrandKompatibel = null,
                    'kondisi' => $this->filterKondisi = null,
                    'satuan' => $this->filterSatuan = null,
                    'abc_class' => $this->filterAbcClass = null,
                    'stok' => [
                        $this->filterHanyaReadyStok = false,
                        $this->filterStokStatus = 'semua',
                    ],
                    default => null,
                };
                $this->batasProduk = self::BATAS_PRODUK_AWAL;
            }
            $this->simpanPreferensi();
        }
    }

    public function resetCustomFilters(): void
    {
        $this->visibleFilters = [
            'kategori' => false,
            'brand' => false,
            'kualitas' => false,
            'tipe_hp' => false,
            'brand_kompatibel' => false,
            'model_kompatibel' => false,
            'kondisi' => false,
            'satuan' => false,
            'abc_class' => false,
            'stok' => false,
        ];

        $this->filterKategoriId = null;
        $this->filterBrandId = null;
        $this->filterKualitasId = null;
        $this->filterTipeHpId = null;
        $this->filterBrandKompatibel = null;
        $this->filterModelKompatibel = null;
        $this->filterKondisi = null;
        $this->filterSatuan = null;
        $this->filterAbcClass = null;
        $this->filterHanyaReadyStok = false;
        $this->filterStokStatus = 'semua';
        $this->batasProduk = self::BATAS_PRODUK_AWAL;

        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'pos_kasir_custom_filters', $this->visibleFilters);
        }
    }

    public function resetFilterValues(): void
    {
        $this->filterKategoriId = null;
        $this->filterBrandId = null;
        $this->filterKualitasId = null;
        $this->filterTipeHpId = null;
        $this->filterBrandKompatibel = null;
        $this->filterModelKompatibel = null;
        $this->filterKondisi = null;
        $this->filterSatuan = null;
        $this->filterAbcClass = null;
        $this->filterHanyaReadyStok = false;
        $this->filterStokStatus = 'semua';
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function resetSingleFilter(string $key): void
    {
        match ($key) {
            'search' => $this->search = '',
            'kategori' => $this->filterKategoriId = null,
            'brand' => $this->filterBrandId = null,
            'kualitas' => $this->filterKualitasId = null,
            'tipe_hp' => $this->filterTipeHpId = null,
            'brand_kompatibel' => $this->filterBrandKompatibel = null,
            'model_kompatibel' => $this->filterModelKompatibel = null,
            'kondisi' => $this->filterKondisi = null,
            'satuan' => $this->filterSatuan = null,
            'abc_class' => $this->filterAbcClass = null,
            'stok' => [
                $this->filterHanyaReadyStok = false,
                $this->filterStokStatus = 'semua',
            ],
            default => null,
        };
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    protected function simpanPreferensi(): void
    {
        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'pos_kasir_custom_filters', $this->visibleFilters);
        }
    }

    public function updatedFilterKategoriId(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function updatedFilterBrandId(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
        if ($this->filterKualitasId) {
            $k = KualitasProduk::find($this->filterKualitasId);
            if ($k && $k->brand_id && $this->filterBrandId && (int) $k->brand_id !== (int) $this->filterBrandId) {
                $this->filterKualitasId = null;
            }
        }
    }

    public function updatedFilterKualitasId(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function updatedFilterTipeHpId($val = null): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
        if (! empty($val)) {
            $th = TipeHp::find($val);
            if ($th) {
                $this->filterBrandKompatibel = $th->merk;
                $this->filterModelKompatibel = $th->model;
            }
        }
    }

    public function updatedFilterBrandKompatibel($val = null): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
        if (! empty($val)) {
            if ($this->filterTipeHpId) {
                $th = TipeHp::find($this->filterTipeHpId);
                if ($th && strcasecmp($th->merk, $val) !== 0) {
                    $this->filterTipeHpId = null;
                }
            }
            if ($this->filterModelKompatibel) {
                $exists = TipeHp::where('merk', $val)->where('model', $this->filterModelKompatibel)->exists()
                    || Produk::where('brand_kompatibel', $val)->where('model_kompatibel', $this->filterModelKompatibel)->exists();
                if (! $exists) {
                    $this->filterModelKompatibel = null;
                }
            }
        }
    }

    public function updatedFilterModelKompatibel($val = null): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
        if (! empty($val) && empty($this->filterBrandKompatibel)) {
            $brand = TipeHp::resolveBrandForModel($val);
            if ($brand && ! in_array(strtolower($brand), ['universal', 'lainnya'], true)) {
                $this->filterBrandKompatibel = $brand;
            }
        }
    }

    public function updatedFilterKondisi(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function updatedFilterSatuan(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function updatedFilterAbcClass(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    public function updatedFilterHanyaReadyStok(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    /**
     * [B-02/P1-2] Gudang wajib milik cabang aktif (session cabang_id).
     * selectedGudangId adalah prop publik Livewire → bisa di-tamper lintas cabang;
     * bila tidak valid → reset ke gudang cabang ini + pesan Indonesia.
     */
    private function validasiGudangCabang(): void
    {
        $cabangId = session('cabang_id');
        if (! $cabangId) {
            return;
        }

        if ($this->selectedGudangId
            && Gudang::where('id', $this->selectedGudangId)->where('cabang_id', $cabangId)->exists()) {
            return;
        }

        $gudangCabang = Gudang::where('cabang_id', $cabangId)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByRaw("CASE WHEN LOWER(nama) LIKE '%toko%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->value('id');

        if ($this->selectedGudangId !== $gudangCabang) {
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => 'Gudang tidak sesuai cabang aktif — diganti ke gudang cabang ini',
            ]);
        }

        $this->selectedGudangId = $gudangCabang;
    }

    /**
     * [B-02/P0-1] SATU kriteria stok utk gauge kartu, addToCart() & updateQty():
     * - varian terisi (scan barcode) → baris varian eksak;
     * - tanpa varian (klik kartu) → agregat produk+gudang (SUM seluruh baris varian),
     *   sama persis dgn angka yang dilihat kasir di kartu.
     *
     * Tanpa gudang → 0 (STOK_TANPA_GUDANG): produk tidak boleh dipilih sebelum
     * kasir memilih gudang.
     */
    private function hitungStokTersedia(int $produkId, ?int $variantId, ?int $gudangId): int
    {
        if (! $gudangId) {
            return self::STOK_TANPA_GUDANG;
        }

        $stokFisik = (int) StokItem::where('produk_id', $produkId)
            ->where('gudang_id', $gudangId)
            ->when($variantId, fn ($q) => $q->where('sku_variant_id', $variantId))
            ->sum('jumlah');

        $gudang = Gudang::find($gudangId);
        if (! $gudang) {
            return $stokFisik;
        }

        $reserved = app(StockReservationService::class)->getActiveReservation(
            $gudang->cabang_id,
            $produkId,
            $variantId
        );

        return max(0, $stokFisik - $reserved);
    }

    /**
     * [B-02/P1-5] Peta stok per produk utk katalog (sekali query — hindari N+1
     * saat load-more), kriteria sama dgn hitungStokTersedia().
     *
     * @return array<int, int>
     */
    private function petaStokKatalog(Collection $products): array
    {
        if (! $this->selectedGudangId || $products->isEmpty()) {
            return [];
        }

        return StokItem::whereIn('produk_id', $products->pluck('id'))
            ->where('gudang_id', $this->selectedGudangId)
            ->groupBy('produk_id')
            ->selectRaw('produk_id, SUM(jumlah) AS total')
            ->pluck('total', 'produk_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    private function petaRakKatalog(Collection $products): array
    {
        if (! $this->selectedGudangId || $products->isEmpty()) {
            return [];
        }

        return DB::table('stok_items')
            ->whereIn('stok_items.produk_id', $products->pluck('id'))
            ->where('stok_items.gudang_id', $this->selectedGudangId)
            ->whereNotNull('stok_items.rak_id')
            ->join('rak', 'rak.id', '=', 'stok_items.rak_id')
            ->select('stok_items.produk_id', 'rak.nama as rak_nama', 'rak.kode as rak_kode')
            ->distinct()
            ->get()
            ->groupBy('produk_id')
            ->map(function ($items) {
                return $items->map(function ($item) {
                    return ! empty($item->rak_kode) ? (string) $item->rak_kode : (string) $item->rak_nama;
                })->filter()->unique()->values()->all();
            })
            ->all();
    }

    public function checkKasSesi(): void
    {
        $svc = app(KasSesiState::class);
        $this->kasAktif = $svc->sesiKasAktif();

        // [KAS-LACI] Cek apakah ada sesi berstatus menunggu_approval untuk kasir ini
        if (! $this->kasAktif) {
            $cabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;
            $this->kasPendingApproval = DB::table('kas_sesi')
                ->where('cabang_id', $cabangId)
                ->where('status', 'menunggu_approval')
                ->where('user_id', auth()->id())
                ->exists();
        } else {
            $this->kasPendingApproval = false;
        }
    }

    public function getKasAktifProperty()
    {
        return app(KasSesiState::class)->sesiKasAktif();
    }

    public function getCustomerProperty()
    {
        return $this->selectedCustomerId
            ? Pelanggan::with('tierMembership')->find($this->selectedCustomerId)
            : null;
    }

    public function getSubtotalRetailProperty(): float
    {
        return array_reduce(
            $this->cart,
            fn ($carry, $item) => $carry + (((float) ($item['harga_pcs'] ?? $item['harga_dasar'] ?? $item['harga'])) * (int) ($item['qty'] ?? 1)),
            0.0
        );
    }

    public function getDiskonTierTotalProperty(): float
    {
        if ($this->modeRewardMitra === 'komisi_akumulasi') {
            return 0.0;
        }

        return (float) array_sum(array_map(
            fn ($it) => ((float) ($it['diskon'] ?? 0)) * ((int) ($it['qty'] ?? 1)),
            $this->cart
        ));
    }

    public function getTotalDiskonProperty(): float
    {
        return max(0.0,
            $this->diskonTierTotal
            + $this->getPotonganKemasanProperty()
            + (float) $this->diskonPartai
            + (float) $this->diskonVoucher
            + (float) $this->diskonPoin
            + (float) $this->diskonTotal
        );
    }

    public function getTotalDiskonDppProperty(): float
    {
        // Subtotal sudah bersih setelah potongan kemasan dan diskon tier member,
        // jadi DPP tidak boleh mengurangkan keduanya dua kali.
        return max(0.0, $this->getTotalDiskonProperty() - $this->getPotonganKemasanProperty() - $this->getDiskonTierTotalProperty());
    }

    public function getHematTotalProperty(): float
    {
        return $this->getTotalDiskonProperty();
    }

    public function getPotensiKomisiTotalProperty(): float
    {
        if ($this->modeRewardMitra !== 'komisi_akumulasi') {
            return 0.0;
        }

        return array_reduce(
            $this->cart,
            fn ($carry, $it) => $carry + ((float) ($it['potensi_komisi'] ?? 0) * (int) ($it['qty'] ?? 1)),
            0.0
        );
    }

    public function getSubtotalProperty(): float
    {
        return array_reduce($this->cart, fn ($carry, $item) => $carry + ($item['subtotal'] ?? 0), 0.0);
    }

    public function getTotalAkhirProperty(): float
    {
        // [H11] Pakai DPP kanonik tersimpan (recalcPajak/hitungPenjualan) — inclusive
        // sudah diekstrak di sana; menghitung ulang subtotal-diskon lalu menambah PPN
        // membuat harga inclusive ditagih dobel.
        return max(0.0, $this->dpp + $this->pajakNominal);
    }

    /**
     * Rekonsiliasi otomatis PPN per cabang (diaktifkan via konfigurasi pajak_enabled).
     * Dipanggil setelah cart / diskon berubah (add/update/remove/setHargaFleksibel/clear/updatedDiskon*).
     * [F1-2][H11] Definisi KANONIK PajakService::hitungPenjualan (sama dgn Marketplace
     * & API POS): exclusive → total = DPP + PPN; inclusive → harga sudah termasuk PPN,
     * DPP diekstrak dari net dan total TIDAK ditambah PPN lagi.
     */
    private function recalcPajak(): void
    {
        $this->revalidasiVoucherAktif();

        // Pastikan poin ditukar tidak melebihi sisa tagihan belanja dan cap SSOT persentase maksimal
        if ($this->poinDitukar > 0) {
            $saldo = (int) ($this->customer?->poin_loyalty ?? 0);
            $konversi = app(PelangganService::class)->nilaiTukarPoinPelanggan($this->customer);
            $diskonSebelumPoin = $this->diskonNominal + $this->diskonPartai + $this->diskonVoucher;
            if ($this->diskonPersen > 0) {
                $diskonSebelumPoin += round(($this->subtotal * $this->diskonPersen) / 100, 2);
            }
            $konfig = app(KonfigurasiService::class);
            $maksPersenPoin = $konfig->poinMaksPotonganPersen();
            $capRupiahPoin = round(($this->subtotal * $maksPersenPoin) / 100, 2);
            $maksRupiah = min($capRupiahPoin, max(0.0, $this->subtotal - $diskonSebelumPoin));
            $maksPoin = $konversi > 0 ? (int) floor($maksRupiah / $konversi) : 0;
            $this->poinDitukar = min($saldo, min($this->poinDitukar, $maksPoin));
            $this->diskonPoin = round($this->poinDitukar * $konversi, 2);
        }

        $cabangId = session('cabang_id');
        $pajakService = app(PajakService::class);

        if (! $cabangId || ! $pajakService->enabled($cabangId)) {
            $this->dpp = max(0.0, $this->subtotal - $this->getTotalDiskonDppProperty());
            $this->pajakNominal = 0.0;
            $this->ppnPersen = 0.0;

            return;
        }

        // [H11] inclusive: dpp = net/(1+persen), ppn = net - dpp, total = net.
        // getTotalAkhirProperty (dpp + pajakNominal) benar utk kedua mode.
        $result = $pajakService->hitungPenjualan($cabangId, $this->subtotal, $this->getTotalDiskonDppProperty());
        $this->dpp = (float) $result['dpp'];
        $this->pajakNominal = (float) $result['ppn_nominal'];
        $this->ppnPersen = (float) $result['ppn_percent'];
    }

    // [F1-2] Diskon berubah → wajib rehitung PPN (DPP berubah)
    public function updatedDiskonPersen(): void
    {
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function updatedDiskonNominal(): void
    {
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function updatedPoinDitukar(mixed $val): void
    {
        $val = max(0, (int) $val);
        $saldo = (int) ($this->customer?->poin_loyalty ?? 0);
        $konversi = app(PelangganService::class)->nilaiTukarPoinPelanggan($this->customer);

        if ($konversi <= 0 || ! $this->customer) {
            $this->poinDitukar = 0;
            $this->diskonPoin = 0.0;
            $this->resetComputedTotals();
            $this->recalcPajak();

            return;
        }

        $diskonSebelumPoin = $this->diskonNominal + $this->diskonPartai;
        if ($this->diskonPersen > 0) {
            $diskonSebelumPoin += round(($this->subtotal * $this->diskonPersen) / 100, 2);
        }
        $konfig = app(KonfigurasiService::class);
        $maksPersenPoin = $konfig->poinMaksPotonganPersen();
        $capRupiahPoin = round(($this->subtotal * $maksPersenPoin) / 100, 2);
        $maksRupiah = min($capRupiahPoin, max(0.0, $this->subtotal - $diskonSebelumPoin));
        $maksPoin = (int) floor($maksRupiah / $konversi);

        $this->poinDitukar = min($saldo, min($val, $maksPoin));
        $this->diskonPoin = round($this->poinDitukar * $konversi, 2);

        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function tukarSemuaPoin(): void
    {
        $saldo = (int) ($this->customer?->poin_loyalty ?? 0);
        $this->updatedPoinDitukar($saldo);
    }

    public function batalTukarPoin(): void
    {
        $this->poinDitukar = 0;
        $this->diskonPoin = 0.0;
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function toggleModeRewardMitra(): void
    {
        $this->modeRewardMitra = ($this->modeRewardMitra === 'diskon_langsung') ? 'komisi_akumulasi' : 'diskon_langsung';
        $this->recalculateCartPrices();
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function setModeRewardMitra(string $mode): void
    {
        $this->modeRewardMitra = in_array($mode, ['diskon_langsung', 'komisi_akumulasi'], true) ? $mode : 'diskon_langsung';
        $this->recalculateCartPrices();
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function getIsUserOwnerOrSuperAdminProperty(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole(['super-admin', 'owner']);
    }

    public function toggleModePoinMember(): void
    {
        if ($this->poinDitukar > 0) {
            $this->batalTukarPoin();
        } else {
            $this->tukarSemuaPoin();
        }
    }

    public function openDiskonModal(): void
    {
        $this->tempDiskonPersen = $this->diskonPersen;
        $this->tempDiskonNominal = $this->diskonNominal > 0 ? (string) (int) $this->diskonNominal : '0';
        $this->tipeDiskonPilihan = ($this->diskonNominal > 0 && $this->diskonPersen <= 0) ? 'nominal' : 'persen';
        $this->diskonSupervisorPassword = '';
        $this->showDiskonModal = true;
    }

    public function closeDiskonModal(): void
    {
        $this->showDiskonModal = false;
    }

    public function terapkanDiskonLangsung(): void
    {
        $targetDiskonPersen = 0.0;
        $targetDiskonNominal = 0.0;

        if ($this->tipeDiskonPilihan === 'persen') {
            $targetDiskonPersen = max(0.0, min(100.0, (float) $this->tempDiskonPersen));
        } else {
            $targetDiskonNominal = max(0.0, (float) $this->parseNominal($this->tempDiskonNominal));
        }

        $adaDiskonManual = ($targetDiskonPersen > 0 || $targetDiskonNominal > 0);

        // Diskon manual kasir bersifat opsional dan KHUSUS dengan otorisasi Owner/Superadmin
        if ($adaDiskonManual) {
            if ($this->isUserOwnerOrSuperAdmin) {
                // User login adalah Owner atau Super Admin
                $this->diskonManualAuthorizedById = auth()->id();
                $this->diskonManualAuthorizedByName = auth()->user()->name ?? 'Owner/Super Admin';
            } else {
                // Kasir biasa wajib otorisasi kredensial Owner / Super Admin
                try {
                    $supervisor = $this->verifikasiOtorisasiOwnerSuperAdmin(
                        $this->diskonSupervisorAuth,
                        $this->diskonSupervisorPassword
                    );
                    $this->diskonManualAuthorizedById = $supervisor->id;
                    $this->diskonManualAuthorizedByName = $supervisor->name;
                    $this->diskonSupervisorPassword = '';
                } catch (\Exception $e) {
                    $this->dispatch('alert', [
                        'type' => 'error',
                        'message' => 'Otorisasi Diskon Gagal: '.$e->getMessage(),
                    ]);

                    return;
                }
            }
        } else {
            $this->diskonManualAuthorizedById = null;
            $this->diskonManualAuthorizedByName = '';
            $this->diskonManualAlasan = '';
            $this->diskonSupervisorAuth = '';
            $this->diskonSupervisorPassword = '';
        }

        $this->diskonPersen = $targetDiskonPersen;
        $this->diskonNominal = $targetDiskonNominal;

        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->showDiskonModal = false;

        $potongan = $this->diskonNominal + ($this->diskonPersen > 0 ? round(($this->subtotal * $this->diskonPersen) / 100, 2) : 0);
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => $potongan > 0
                ? 'Diskon manual kasir berhasil diterapkan: -Rp '.number_format($potongan, 0, ',', '.').($this->diskonManualAuthorizedByName ? " (Otorisasi: {$this->diskonManualAuthorizedByName})" : '')
                : 'Diskon manual dihapus',
        ]);
    }

    public function resetDiskonLangsung(): void
    {
        $this->diskonPersen = 0.0;
        $this->diskonNominal = 0.0;
        $this->tempDiskonPersen = 0.0;
        $this->tempDiskonNominal = '0';
        $this->diskonManualAuthorizedById = null;
        $this->diskonManualAuthorizedByName = '';
        $this->diskonManualAlasan = '';
        $this->diskonSupervisorAuth = '';
        $this->diskonSupervisorPassword = '';
        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->showDiskonModal = false;

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Diskon manual kasir di-reset',
        ]);
    }

    protected function verifikasiOtorisasiOwnerSuperAdmin(string $authInput, string $password): User
    {
        $authInput = trim($authInput);
        if (empty($authInput) || empty($password)) {
            throw new \Exception('Username/Email dan Password Owner/Super Admin wajib diisi.');
        }

        $user = User::where('email', $authInput)
            ->orWhere('name', $authInput)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new \Exception('Kredensial Owner/Super Admin salah atau user tidak ditemukan.');
        }

        if (! $user->hasRole(['super-admin', 'owner'])) {
            throw new \Exception("User '{$user->name}' bukan Owner atau Super Admin. Diskon manual kasir hanya boleh diotorisasi oleh Owner atau Super Admin.");
        }

        return $user;
    }

    public function setPresetDiskonPersen(float $p): void
    {
        $this->tipeDiskonPilihan = 'persen';
        $this->tempDiskonPersen = $p;
    }

    public function setPresetDiskonNominal(float $n): void
    {
        $this->tipeDiskonPilihan = 'nominal';
        $this->tempDiskonNominal = (string) (int) $n;
    }

    public function hitungDiskonPartai(): void
    {
        $partaiService = app(PartaiPricingService::class);
        $hasil = $partaiService->hitung($this->cart, $this->customer, $this->modeRewardMitra);

        $this->diskonPartai = $hasil['diskon_nominal'];
        $this->diskonPartaiPersen = (float) $hasil['persen'];
        $this->alasanPartai = $hasil['alasan'];
    }

    public function recalculateCartPrices(): void
    {
        $pricingService = app(PricingService::class);
        foreach ($this->cart as $key => $item) {
            $produk = Produk::with('satuanKonversi')->find($item['produk_id']);
            $variant = $item['sku_variant_id'] ? SkuVariant::find($item['sku_variant_id']) : null;
            if ($produk) {
                $pricing = $pricingService->resolve($produk, $this->customer, $variant, $this->modeRewardMitra);
                $baseHarga = (float) $pricing['harga'];
                $satuanDasar = $produk->satuan ?: 'pcs';
                $satuanTarget = $item['satuan'] ?? $satuanDasar;
                $konversi = max(0.0001, (float) ($item['konversi'] ?? 1));

                if ($satuanTarget !== $satuanDasar) {
                    $sk = $produk->satuanKonversi ? $produk->satuanKonversi->firstWhere('satuan_kode', $satuanTarget) : null;
                    if ($sk && $sk->harga_jual > 0) {
                        $hargaTierSatuan = round($baseHarga * $konversi, 2);
                        $harga = min((float) $sk->harga_jual, $hargaTierSatuan);
                    } else {
                        $harga = round($baseHarga * $konversi, 2);
                    }
                } else {
                    $harga = $baseHarga;
                }

                $this->cart[$key]['harga'] = $harga;
                $this->cart[$key]['harga_dasar'] = (float) ($pricing['harga_dasar'] * $konversi);
                $this->cart[$key]['diskon'] = (float) ($pricing['diskon_nominal'] ?? 0.0) * $konversi;
                $this->cart[$key]['potensi_komisi'] = (float) ($pricing['potensi_komisi'] ?? 0.0) * $konversi;
                $this->cart[$key]['tier_nama'] = $pricing['tier'] ?? null;
                $this->cart[$key]['subtotal'] = $this->cart[$key]['qty'] * $harga;
            }
        }
    }

    /**
     * Reset Livewire memoized computed property cache.
     * Wajib dipanggil saat cart/diskon berubah agar getter getXxxProperty()
     * mengevaluasi state keranjang terbaru pada request yang sama.
     */
    private function resetComputedTotals(): void
    {
        unset(
            $this->subtotal,
            $this->subtotalRetail,
            $this->diskonTierTotal,
            $this->potensiKomisiTotal,
            $this->hematTotal,
            $this->totalAkhir,
            $this->total,
            $this->diskonTotal,
            $this->totalBayar,
            $this->kembalian,
            $this->customer
        );
    }

    // For cart partial
    public function getTotalProperty(): float
    {
        return $this->subtotal;
    }

    public function getDiskonTotalProperty(): float
    {
        // Hanya diskon manual dari kasir. Partai/poin/tier/kemasan punya getter
        // sendiri dan dijumlahkan di totalDiskon agar label tidak tumpang tindih.
        $diskon = (float) $this->diskonNominal;
        if ($this->diskonPersen > 0) {
            $diskon += round(($this->subtotal * (float) $this->diskonPersen) / 100, 2);
        }

        return min($this->subtotal, $diskon);
    }

    public function getTotalBayarProperty(): float
    {
        return $this->totalAkhir;
    }

    public function getKembalianProperty(): float
    {
        if ($this->metodeBayar === 'tunai') {
            $bayar = (float) $this->parseNominal($this->jumlahBayar);

            return max(0.0, $bayar - (float) $this->totalAkhir);
        }
        if ($this->metodeBayar === 'split') {
            $tunai = (float) $this->parseNominal($this->splitTunai);
            $nonTunai = (float) $this->parseNominal($this->splitNonTunai);
            $totalBayar = $tunai + $nonTunai;

            return max(0.0, $totalBayar - (float) $this->totalAkhir);
        }

        return 0.0;
    }

    /** [T-07] Enter = scan barcode/QR code/SKU exact-match → auto add ke keranjang. */
    public function scanEnter(): void
    {
        $raw = trim($this->search);
        if ($raw === '') {
            return;
        }

        $resolver = app(ScanResolverService::class);
        $result = $resolver->resolveProduct($raw);

        if ($result['found'] && $result['produk']) {
            if ($result['type'] === 'variant' && $result['variant']) {
                $this->addToCart($result['produk']->id, $result['variant']->id);
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => "Item '{$result['variant']->nama_varian}' ditambahkan ke keranjang.",
                ]);
            } elseif ($result['type'] === 'satuan_konversi' && $result['satuan_kode']) {
                $this->addToCart($result['produk']->id, null, $result['satuan_kode']);
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => "Item '{$result['produk']->nama}' ({$result['satuan_kode']}) ditambahkan ke keranjang.",
                ]);
            } else {
                $this->addToCart($result['produk']->id);
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => "Produk '{$result['produk']->nama}' ditambahkan ke keranjang.",
                ]);
            }

            $this->search = '';

            return;
        }

        $voucherHit = $resolver->resolveVoucher($raw);
        if ($voucherHit['found']) {
            $this->search = '';
            $this->terapkanVoucher($voucherHit['kode']);

            return;
        }

        // Jika tidak ditemukan: KOSONGKAN kembali search agar katalog kasir TIDAK hilang/freeze
        $this->search = '';

        $clean = $result['search_term'] ?: $raw;
        $this->dispatch('alert', [
            'type' => 'warning',
            'message' => "Barcode/QR '{$clean}' belum terdaftar di sistem.",
        ]);

        $this->dispatch('ute:barcode-not-found', ['code' => $clean]);
    }

    /**
     * Scan dari hardwareScanner (keyboard wedge) lewat event ute:barcode-scanned.
     * Renderless + refresh di-debounce supaya burst scan tidak menumpuk render.
     */
    #[Renderless]
    public function scanBarcodeDirect(string $code): void
    {
        $this->search = trim($code);
        $this->scanEnter();
        $this->dispatch('pos-scan-selesai');
        $this->dispatch('pos-scan-berhasil');
    }

    /**
     * Enter di kolom scan: barcode/SKU dikenali → langsung masuk keranjang.
     * Renderless = scanner tidak mem-blok UI saat burst scan berturut; browser
     * yang menjadwalkan refresh setelah scanner selesai (lihat blade).
     */
    #[Renderless]
    public function scanAtauCari(string $code): void
    {
        $code = trim($code);
        if ($code === '') {
            return;
        }
        $result = app(ScanResolverService::class)->resolveProduct($code);
        $this->search = $code;
        if ($result['found']) {
            $this->scanEnter();
            $this->dispatch('pos-scan-berhasil');
        }
        $this->dispatch('pos-scan-selesai');
    }

    /**
     * [B-02/P0-1] Hard-block stok kosong (kebijakan owner final — backorder
     * dibatalkan): produk dgn stok 0 di gudang aktif TIDAK BOLEH masuk keranjang.
     * Pesan berbahasa Indonesia; kalau masalahnya gudang belum dipilih, kasir
     * diberi tahu untuk memilih gudang lebih dulu.
     */
    private function blokirStokKosong(Produk $produk): void
    {
        $this->dispatch('alert', [
            'type' => 'error',
            'message' => $this->selectedGudangId
                ? "Stok {$produk->nama} habis di gudang ini — pilih gudang lain yang punya stok."
                : "Pilih gudang terlebih dahulu untuk melihat & memakai stok {$produk->nama}.",
        ]);
    }

    public function addToCart(int $produkId, ?int $variantId = null, ?string $satuanKode = null)
    {
        $produk = Produk::with(['satuanKonversi', 'skuVariants'])->findOrFail($produkId);
        $variant = $variantId ? SkuVariant::find($variantId) : null;
        $itemSku = $variant?->sku ?: ($produk->sku ?: ($produk->barcode ?: ($produk->kode_lama ?: 'PRD-'.str_pad((string) $produk->id, 6, '0', STR_PAD_LEFT))));

        // [B-02/P1-2] Gudang terpilih wajib milik cabang aktif (anti tamper lintas cabang)
        $this->validasiGudangCabang();

        // Resolusi satuan & daftar satuan multi-satuan
        $satuanDasar = $produk->satuan ?: 'pcs';
        $satuanTarget = $satuanKode ?: $satuanDasar;

        // Resolusi harga dasar
        $pricingService = app(PricingService::class);
        $pricing = $pricingService->resolve($produk, $this->customer, $variant, $this->modeRewardMitra);
        $baseHarga = (float) $pricing['harga'];

        $daftarSatuan = [
            [
                'satuan_kode' => $satuanDasar,
                'faktor_konversi' => 1.0,
                'harga_jual' => $baseHarga,
                'is_dasar' => true,
                'label' => strtoupper($satuanDasar).' (1 '.$satuanDasar.')',
            ],
        ];

        $konversiDipakai = null;
        if ($produk->satuanKonversi && $produk->satuanKonversi->isNotEmpty()) {
            foreach ($produk->satuanKonversi as $sk) {
                $bisaJual = ($sk->getAttribute('is_satuan_jual') === null || (bool) $sk->is_satuan_jual || $sk->satuan_kode === $satuanTarget);
                if ($bisaJual) {
                    $fKonv = max(0.0001, (float) $sk->faktor_konversi);
                    $hargaKonv = $sk->harga_jual > 0
                        ? (float) $sk->harga_jual
                        : round($baseHarga * $fKonv, 2);

                    $daftarSatuan[] = [
                        'satuan_kode' => $sk->satuan_kode,
                        'faktor_konversi' => $fKonv,
                        'harga_jual' => $hargaKonv,
                        'is_dasar' => false,
                        'label' => strtoupper($sk->satuan_kode).' ('.$fKonv.' '.$satuanDasar.')',
                    ];

                    if ($sk->satuan_kode === $satuanTarget) {
                        $konversiDipakai = $sk;
                    }
                }
            }
        }

        $faktorKonversi = 1.0;
        if ($satuanTarget !== $satuanDasar && $konversiDipakai) {
            $faktorKonversi = max(0.0001, (float) $konversiDipakai->faktor_konversi);
            if ($konversiDipakai->harga_jual > 0) {
                $hargaTierSatuan = round($baseHarga * $faktorKonversi, 2);
                $harga = min((float) $konversiDipakai->harga_jual, $hargaTierSatuan);
            } else {
                $harga = round($baseHarga * $faktorKonversi, 2);
            }
        } else {
            $harga = $baseHarga;
        }

        // Harga fleksibel: hanya superadmin boleh input manual
        if ($produk->harga_fleksibel) {
            if (! $this->canHargaFleksibel) {
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => "{$produk->nama} harga fleksibel — perlu superadmin untuk menginput harga",
                ]);

                return;
            }

            $hargaMin = app(HargaFleksibelService::class)->hargaMinimum($produk);
            $harga = max($harga, $hargaMin * $faktorKonversi);
        }

        // Cek stok fisik di gudang aktif
        $stokTersedia = $this->hitungStokTersedia($produkId, $variantId, $this->selectedGudangId);
        $stokMaxSatuan = (int) floor($stokTersedia / $faktorKonversi);

        if ($stokMaxSatuan <= 0) {
            $this->blokirStokKosong($produk);

            return;
        }

        // Qty selalu dalam satuan dasar (pcs). Kalau tambah per box, langsung
        // masukkan jumlah pcs-nya agar tidak rancu saat qty diubah.
        $qtyTambah = (int) round($faktorKonversi);
        $itemKey = ($variantId ? "{$produkId}-{$variantId}" : "{$produkId}-0");

        if (isset($this->cart[$itemKey])) {
            if ($this->cart[$itemKey]['qty'] + $qtyTambah > $stokMaxSatuan) {
                $pesan = $faktorKonversi > 1
                    ? "Stok {$produk->nama} maksimal {$stokMaxSatuan} {$satuanTarget} di gudang ini (tersedia {$stokTersedia} {$satuanDasar})"
                    : "Stok {$produk->nama} maksimal {$stokTersedia} unit di gudang ini";

                $this->dispatch('alert', [
                    'type' => 'warning',
                    'message' => $pesan,
                ]);

                return;
            }
            $this->cart[$itemKey]['qty'] += $qtyTambah;
            $this->cart[$itemKey]['stok_max'] = $stokMaxSatuan;
            if (empty($this->cart[$itemKey]['sku'])) {
                $this->cart[$itemKey]['sku'] = $itemSku;
            }
            $this->rehitungHargaBox($itemKey);
            if (! ($this->cart[$itemKey]['box_faktor'] ?? 0)) {
                $this->cart[$itemKey]['subtotal'] = $this->cart[$itemKey]['qty'] * $this->cart[$itemKey]['harga'];
            }
        } else {
            $this->cart[$itemKey] = [
                'produk_id' => $produkId,
                'sku_variant_id' => $variantId,
                'sku' => $itemSku,
                'nama' => $produk->nama,
                'varian' => $variant?->nama_varian ?? 'Standar',
                'satuan' => $satuanDasar,
                'satuan_dasar' => $satuanDasar,
                'konversi' => 1.0,
                'daftar_satuan' => $daftarSatuan,
                'harga' => $baseHarga,
                'harga_pcs' => $baseHarga,
                'box_faktor' => $faktorKonversi > 1 ? (int) round($faktorKonversi) : 0,
                'box_harga' => $faktorKonversi > 1 ? $harga : 0,
                'sisa_pcs' => 0,
                'potongan_kemasan' => 0,
                'breakdown' => $faktorKonversi > 1 ? '1 '.$satuanTarget : '',
                'alasan_harga' => $faktorKonversi > 1 ? 'Harga Kemasan / Per Box' : null,
                'harga_dasar' => (float) ($pricing['harga_dasar'] * $faktorKonversi),
                'qty' => $qtyTambah,
                'diskon' => (float) ($pricing['diskon_nominal'] ?? 0.0),
                'potensi_komisi' => (float) ($pricing['potensi_komisi'] ?? 0.0),
                'tier_nama' => $pricing['tier'] ?? null,
                'subtotal' => $faktorKonversi > 1 ? $harga : $baseHarga,
                'stok_max' => $stokMaxSatuan,
                'flex' => (bool) $produk->harga_fleksibel,
                'sn' => (bool) $produk->sn,
                'sn_list' => [],
            ];
            $this->rehitungHargaBox($itemKey);
        }

        // Reset computed properties cache & recalc pajak SETELAH item masuk keranjang
        $this->resetComputedTotals();
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    /** Ubah catatan item keranjang (Model Gadget / Info Tambahan). */
    public function setCatatanItem(string $itemKey, string $catatan): void
    {
        if (isset($this->cart[$itemKey])) {
            $this->cart[$itemKey]['catatan'] = trim($catatan);
        }
    }

    /** Total potongan kemasan dari semua item di keranjang. */
    public function getPotonganKemasanProperty(): float
    {
        return (float) array_sum(array_column($this->cart, 'potongan_kemasan'));
    }

    /** Ringkasan qty kemasan + sisa pcs, mengikuti format keranjang marketplace. */
    public function breakdownItem(array $item): string
    {
        $faktor = max(1, (int) round((float) ($item['box_faktor'] ?? $item['konversi'] ?? 1)));
        $qty = max(0, (int) ($item['qty'] ?? 0));
        if ($faktor <= 1 || $qty <= 0) {
            return '';
        }

        $box = intdiv($qty, $faktor);
        $sisa = $qty % $faktor;
        if ($box <= 0) {
            return '';
        }

        // Qty disimpan dalam pcs, jadi label kemasan harus tetap BOX.
        return $box.' BOX'.($sisa > 0 ? ' + '.$sisa.' PCS' : '');
    }

    /** Hitung ulang harga efektif per pcs & breakdown setelah qty berubah. */
    private function rehitungHargaBox(string $itemKey): void
    {
        if (! isset($this->cart[$itemKey])) {
            return;
        }
        $item = &$this->cart[$itemKey];

        $faktor = max(0, (int) round((float) ($item['box_faktor'] ?? 0)));
        $boxHarga = (float) ($item['box_harga'] ?? 0);
        if ($faktor < 2 || $boxHarga <= 0) {
            return;
        }

        $hargaPcs = (float) ($item['harga_pcs'] ?? $item['harga'] ?? 0);
        $qty = max(0, (int) ($item['qty'] ?? 0));
        $boxes = intdiv($qty, $faktor);
        $sisa = $qty % $faktor;

        $item['satuan'] = $item['satuan_dasar'] ?? 'pcs';
        $item['konversi'] = 1.0;
        $item['qty_satuan'] = $boxes;
        $item['sisa_pcs'] = $sisa;

        if ($boxes > 0 && $qty > 0) {
            $total = ($boxes * $boxHarga) + ($sisa * $hargaPcs);
            $item['harga'] = $total / $qty;
            $item['subtotal'] = $total;
            $item['potongan_kemasan'] = max(0, ($qty * $hargaPcs) - $total);
            $item['breakdown'] = $boxes.' box'.($sisa > 0 ? ' + '.$sisa.' pcs' : '');
            $item['alasan_harga'] = 'Harga Kemasan / Per Box';
            $item['diskon'] = 0;
        } else {
            $item['harga'] = $hargaPcs;
            $item['subtotal'] = $qty * $hargaPcs;
            $item['potongan_kemasan'] = 0;
            $item['breakdown'] = '';
            $item['alasan_harga'] = '';
        }
    }

    /** Label potongan: kemasan bila beli per satuan, tier/member bila bukan. */
    public function labelPotonganItem(array $item): string
    {
        $faktor = max(1, (int) round((float) ($item['box_faktor'] ?? $item['konversi'] ?? 1)));
        $satuan = strtolower((string) ($item['satuan'] ?? 'pcs'));

        return ($faktor > 1 && $satuan !== 'pcs') ? 'Diskon Kemasan' : 'Diskon Member';
    }

    /** Ubah satuan item keranjang (Multi-Satuan POS). */
    public function ubahSatuanItem(string $itemKey, string $newSatuanKode): void
    {
        if (! isset($this->cart[$itemKey])) {
            return;
        }

        $item = $this->cart[$itemKey];
        $produk = Produk::with('satuanKonversi')->find($item['produk_id']);
        if (! $produk) {
            return;
        }

        $satuanDasar = $produk->satuan ?: 'pcs';
        $variant = $item['sku_variant_id'] ? SkuVariant::find($item['sku_variant_id']) : null;
        $pricing = app(PricingService::class)->resolve($produk, $this->customer, $variant, $this->modeRewardMitra);
        $baseHarga = (float) $pricing['harga'];

        $faktorKonversi = 1.0;
        $harga = $baseHarga;

        if ($newSatuanKode !== $satuanDasar) {
            $sk = $produk->satuanKonversi ? $produk->satuanKonversi->firstWhere('satuan_kode', $newSatuanKode) : null;
            if (! $sk) {
                return;
            }
            $faktorKonversi = max(0.0001, (float) $sk->faktor_konversi);
            if ($sk->harga_jual > 0) {
                $hargaTierSatuan = round($baseHarga * $faktorKonversi, 2);
                $harga = min((float) $sk->harga_jual, $hargaTierSatuan);
            } else {
                $harga = round($baseHarga * $faktorKonversi, 2);
            }
        }

        // Cek stok riil gudang aktif untuk satuan baru
        $stokTersedia = $this->hitungStokTersedia((int) $item['produk_id'], $item['sku_variant_id'] ?: null, $this->selectedGudangId);
        $maxQty = (int) floor($stokTersedia / $faktorKonversi);

        if ($maxQty <= 0) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Stok {$produk->nama} tidak mencukupi untuk satuan {$newSatuanKode} di gudang ini (tersedia {$stokTersedia} {$satuanDasar})",
            ]);

            return;
        }

        $currentQty = (int) $item['qty'];
        $newQty = max(1, min($currentQty, $maxQty));

        $satuanSuffix = ($newSatuanKode !== $satuanDasar) ? "-{$newSatuanKode}" : '';
        $newItemKey = ($item['sku_variant_id'] ? "{$item['produk_id']}-{$item['sku_variant_id']}" : "{$item['produk_id']}-0").$satuanSuffix;

        $item['satuan'] = $satuanDasar;
        $item['satuan_dasar'] = $satuanDasar;
        $item['konversi'] = 1.0;
        $item['harga'] = $baseHarga;
        $item['harga_pcs'] = $baseHarga;
        $item['box_faktor'] = $faktorKonversi > 1 ? (int) round($faktorKonversi) : 0;
        $item['box_harga'] = $faktorKonversi > 1 ? $harga : 0;
        $item['sisa_pcs'] = 0;
        $item['breakdown'] = '';
        $item['alasan_harga'] = null;
        $item['harga_dasar'] = (float) ($pricing['harga_dasar'] * $faktorKonversi);
        $item['diskon'] = (float) ($pricing['diskon_nominal'] ?? 0.0);
        $item['potensi_komisi'] = (float) ($pricing['potensi_komisi'] ?? 0.0);
        $item['qty'] = $faktorKonversi > 1 ? $currentQty * (int) round($faktorKonversi) : $newQty;
        $item['stok_max'] = $faktorKonversi > 1 ? (int) floor($stokTersedia) : $maxQty;
        $item['subtotal'] = $item['qty'] * $baseHarga;

        if ($newItemKey !== $itemKey) {
            unset($this->cart[$itemKey]);
            if (isset($this->cart[$newItemKey])) {
                $mergedQty = min($this->cart[$newItemKey]['qty'] + $newQty, $maxQty);
                $item['qty'] = $mergedQty;
                $item['subtotal'] = $mergedQty * $harga;
            }
            $this->cart[$newItemKey] = $item;
        } else {
            $this->cart[$itemKey] = $item;
        }
        $this->rehitungHargaBox($newItemKey);

        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Satuan {$produk->nama} diubah ke {$newSatuanKode} (1 {$newSatuanKode} = {$faktorKonversi} {$satuanDasar})",
        ]);
    }

    /** [B-02/P1-5] Load-more katalog (seluruh produk aktif bisa diakses). */
    public function muatLebihBanyak(): void
    {
        $this->batasProduk += self::BATAS_PRODUK_AWAL;
    }

    /** Pencarian berubah → muat ulang katalog dari awal (batas default). */
    public function updatingSearch(): void
    {
        $this->batasProduk = self::BATAS_PRODUK_AWAL;
    }

    // ==================== [F2-3] NOMOR SERI ====================

    /** Autocomplete SN tersedia utk item keranjang aktif (scope cabang + produk). */
    public function getSnCariProperty()
    {
        if ($this->snItemKey === '' || ! isset($this->cart[$this->snItemKey])) {
            return collect();
        }

        return app(NomorSeriService::class)->cariTersedia(
            (int) (session('cabang_id') ?? 0) ?: null,
            (int) $this->cart[$this->snItemKey]['produk_id'],
            trim($this->snSearch)
        );
    }

    public function setSnItemKey(string $itemKey): void
    {
        if ($this->snItemKey !== $itemKey) {
            $this->snItemKey = $itemKey;
            $this->snSearch = '';
        }
    }

    /** Tambah SN dari input scan/teks (Enter / tombol +). */
    public function pilihSn(string $itemKey): void
    {
        $this->tambahSnKeItem($itemKey, trim($this->snSearch));
    }

    /** Tambah SN dari daftar hasil autocomplete. */
    public function pilihSnLangsung(string $itemKey, string $sn): void
    {
        $this->tambahSnKeItem($itemKey, trim($sn));
    }

    public function hapusSn(string $itemKey, int $idx): void
    {
        if (! isset($this->cart[$itemKey]['sn_list'])) {
            return;
        }
        unset($this->cart[$itemKey]['sn_list'][$idx]);
        $this->cart[$itemKey]['sn_list'] = array_values($this->cart[$itemKey]['sn_list']);
    }

    private function tambahSnKeItem(string $itemKey, string $sn): void
    {
        if ($sn === '' || ! isset($this->cart[$itemKey])) {
            return;
        }

        // [P2-2] SN hanya boleh masuk ke item yang sedang aktif di input SN —
        // snSearch di-typed utk item A tidak boleh masuk ke item B (payload
        // klien bisa memanggil pilihSn/pilihSnLangsung dgn itemKey sembarang).
        if ($itemKey !== $this->snItemKey) {
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => 'SN tidak ditambahkan — pencarian SN sedang aktif untuk item lain',
            ]);

            return;
        }

        $list = $this->cart[$itemKey]['sn_list'] ?? [];
        if (in_array($sn, $list, true)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => "SN {$sn} sudah dipilih"]);

            return;
        }
        if (count($list) >= (int) $this->cart[$itemKey]['qty']) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Jumlah SN sudah sama dengan qty — kurangi qty atau hapus SN dulu']);

            return;
        }

        $this->cart[$itemKey]['sn_list'] = [...$list, $sn];
        $this->snSearch = '';
    }

    /**
     * [P1-3] Flag sn TIDAK dipercaya dari state publik Livewire ($cart bisa
     * di-tamper client → sn=false utk melewat klaim). Selalu derive ulang dari
     * data produk di server — pola sama dgn resumeDitahan.
     */
    private function snProdukDariItem(array $item): bool
    {
        return (bool) (Produk::find($item['produk_id'] ?? 0)?->sn);
    }

    /** [F2-3] Gate sebelum modal bayar — item sn=true wajib SN lengkap (== qty). */
    private function validasiSnKeranjang(): ?string
    {
        foreach ($this->cart as $item) {
            if (! $this->snProdukDariItem($item)) {
                continue;
            }
            $jumlah = count($item['sn_list'] ?? []);
            $qty = (int) $item['qty'];
            if ($jumlah !== $qty) {
                return "Produk {$item['nama']} wajib {$qty} nomor seri — baru terisi {$jumlah}. Scan/tambah SN dulu.";
            }
        }

        return null;
    }

    /**
     * [B-02/P0-1] Batas keras qty = stok RIIL di gudang aktif (kriteria sama
     * dgn addToCart). `stok_max` di keranjang adalah prop publik Livewire yang
     * bisa di-tamper client → selalu dihitung ulang dari database, bukan
     * dipercaya. Stok 0 = item tidak boleh ada → item dibuang dari keranjang
     * (mis. setelah pindah gudang / resume transaksi ditahan).
     */
    public function updateQty(string $itemKey, int $delta)
    {
        if (! isset($this->cart[$itemKey])) {
            return;
        }

        $newQty = (int) $this->cart[$itemKey]['qty'] + $delta;
        if ($newQty <= 0) {
            $this->removeFromCart($itemKey);

            return;
        }

        $item = $this->cart[$itemKey];
        $stokMax = $this->hitungStokTersedia(
            (int) $item['produk_id'],
            $item['sku_variant_id'] ?: null,
            $this->selectedGudangId
        );

        $konversi = max(0.0001, (float) ($item['konversi'] ?? 1));
        $stokMaxSatuan = (int) floor($stokMax / $konversi);

        // Stok habis (atau gudang belum dipilih) → tidak boleh ada item sama sekali
        if ($stokMaxSatuan <= 0) {
            $this->removeFromCart($itemKey);
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => $this->selectedGudangId
                    ? "Stok {$item['nama']} habis di gudang ini — item dihapus dari keranjang. Pilih gudang lain yang punya stok."
                    : 'Pilih gudang terlebih dahulu — item dihapus dari keranjang.',
            ]);

            return;
        }

        if ($newQty > $stokMaxSatuan) {
            $pesan = $konversi > 1
                ? "Stok {$item['nama']} maksimal {$stokMaxSatuan} {$item['satuan']} di gudang ini (tersedia {$stokMax} unit dasar)"
                : "Stok {$item['nama']} maksimal {$stokMaxSatuan} unit di gudang ini";

            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => $pesan,
            ]);

            return;
        }

        // Sinkronkan batas keras di keranjang (dipakai cart-content & resume)
        $this->cart[$itemKey]['stok_max'] = $stokMaxSatuan;
        $this->cart[$itemKey]['qty'] = $newQty;

        // Qty selalu pcs. Hitung ulang harga efektif + breakdown kemasan bila ada.
        $this->rehitungHargaBox($itemKey);
        if (! ($this->cart[$itemKey]['box_faktor'] ?? 0)) {
            $this->cart[$itemKey]['subtotal'] = $newQty * $this->cart[$itemKey]['harga'];
        }

        // [P2-1] Qty turun → sn_list dipangkas (keep first N) agar count == qty
        // segera, bukan baru ketahuan di gate bayar. Qty naik tidak di-fill —
        // gate di openPaymentModal tetap menghitung ulang count == qty.
        $snList = array_values($this->cart[$itemKey]['sn_list'] ?? []);
        if (count($snList) > $newQty) {
            $terbuang = count($snList) - $newQty;
            $this->cart[$itemKey]['sn_list'] = array_slice($snList, 0, $newQty);
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "{$terbuang} SN dihapus dari {$this->cart[$itemKey]['nama']} karena qty dikurangi",
            ]);
        }

        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function removeFromCart(string $itemKey)
    {
        unset($this->cart[$itemKey]);
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function clearCart()
    {
        $this->cart = [];
        $this->diskonPersen = 0.0;
        $this->diskonNominal = 0.0;
        $this->diskonManualAuthorizedById = null;
        $this->diskonManualAuthorizedByName = '';
        $this->diskonManualAlasan = '';
        $this->diskonSupervisorAuth = '';
        $this->diskonSupervisorPassword = '';
        $this->poinDitukar = 0;
        $this->diskonPoin = 0.0;
        $this->diskonPartai = 0.0;
        $this->diskonPartaiPersen = 0.0;
        $this->alasanPartai = '';
        $this->resetVoucherState();
        $this->pajakNominal = 0.0;
        $this->dpp = 0.0;
        $this->ppnPersen = 0.0;
        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->hapusDraftCheckout();
    }

    /**
     * Update harga item fleksibel di keranjang (hanya superadmin).
     */
    public function setHargaFleksibel(string $itemKey, float $harga): void
    {
        if (! isset($this->cart[$itemKey])) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Item tidak ditemukan di keranjang']);

            return;
        }

        $item = $this->cart[$itemKey];
        if (! $item['flex']) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Item ini tidak menggunakan harga fleksibel']);

            return;
        }

        $produk = Produk::find($item['produk_id']);
        if (! $produk) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan']);

            return;
        }

        // Validasi input
        if ($harga < 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Harga tidak boleh negatif']);

            return;
        }

        try {
            app(HargaFleksibelService::class)->validasi($produk, $harga, auth()->user());
        } catch (ValidationException $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);

            return;
        }

        $this->cart[$itemKey]['harga'] = $harga;
        $this->cart[$itemKey]['subtotal'] = $this->cart[$itemKey]['qty'] * $harga;
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Harga fleksibel diupdate']);
    }

    /**
     * Set kuantitas item keranjang langsung secara numerik (mempermudah pembelian partai).
     */
    public function setQty(string $itemKey, int|string $qty): void
    {
        if (! isset($this->cart[$itemKey])) {
            return;
        }

        $targetQty = (int) $qty;
        if ($targetQty <= 0) {
            $this->removeFromCart($itemKey);

            return;
        }

        $delta = $targetQty - (int) $this->cart[$itemKey]['qty'];
        if ($delta !== 0) {
            $this->updateQty($itemKey, $delta);
        }
    }

    /**
     * Validasi seluruh keranjang: item fleksibel sudah punya harga valid.
     * Dipanggil di awal saveTransaksi/processTransaction.
     */
    private function validasiCartHargaFleksibel(): ?string
    {
        foreach ($this->cart as $item) {
            if (! ($item['flex'] ?? false)) {
                continue;
            }

            $produk = Produk::find($item['produk_id']);
            if (! $produk) {
                return 'Produk tidak ditemukan di keranjang';
            }

            // Harga sudah diset saat addToCart (harga minimum), tapi guard double-check
            try {
                app(HargaFleksibelService::class)->validasi($produk, (float) $item['harga'], auth()->user());
            } catch (ValidationException $e) {
                return $e->getMessage();
            }
        }

        return null;
    }

    public function setPelanggan(?int $customerId)
    {
        if ($customerId) {
            $cust = Pelanggan::find($customerId);
            if (! $cust || ! in_array($cust->status, ['aktif', 'approved'], true)) {
                $statusLabel = strtoupper($cust->status ?? 'BELUM AKTIF');
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => "Pelanggan '{$cust?->nama}' masih berstatus {$statusLabel} (menunggu approval) dan tidak dapat digunakan untuk transaksi.",
                ]);

                return;
            }
        }

        $this->selectedCustomerId = $customerId;
        $this->pelangganSearch = '';
        $this->poinDitukar = 0;
        $this->diskonPoin = 0.0;
        $this->resetComputedTotals();

        $customer = $this->customer;
        if ($customer) {
            $tipe = app(PelangganService::class)->tipeKonsumen($customer);
            if ($tipe === 'reseller' || $tipe === 'agen') {
                $this->modeRewardMitra = app(PelangganService::class)->modeRewardMitra($customer);
            } else {
                $this->modeRewardMitra = 'diskon_langsung';
            }
        } else {
            $this->modeRewardMitra = 'diskon_langsung';
        }

        $this->recalculateCartPrices();
        $this->resetComputedTotals();
        $this->hitungDiskonPartai();
        $this->resetComputedTotals();
        $this->recalcPajak();
    }

    public function setGaransiPilihan(string $pilihan, ?int $customHari = null): void
    {
        $this->garansiPilihan = $pilihan;
        if ($customHari !== null) {
            $this->garansiCustomHari = $customHari;
        }
    }

    public function hitungDurasiGaransiHari(): int
    {
        return match ($this->garansiPilihan) {
            '3_hari' => 3,
            '7_hari' => 7,
            '14_hari' => 14,
            '30_hari' => 30,
            'tanpa_garansi' => 0,
            'custom' => max(0, (int) ($this->garansiCustomHari ?? 0)),
            default => 3,
        };
    }

    public function generateGaransiTeks(int $durasiHari): string
    {
        if ($durasiHari <= 0) {
            return 'Tanpa Garansi';
        }

        $tanggalBerakhir = now()->addDays($durasiHari)->format('d/m/Y');

        return "{$durasiHari} Hari Toko (s/d {$tanggalBerakhir})";
    }

    public function openPaymentModal()
    {
        if (empty($this->cart)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Keranjang transaksi masih kosong']);

            return;
        }

        // Validasi member aktif: jika memilih member, wajib berstatus 'aktif'
        if ($this->selectedCustomerId) {
            $cust = Pelanggan::find($this->selectedCustomerId);
            if (! $cust || ! in_array($cust->status, ['aktif', 'approved'], true)) {
                $statusLabel = strtoupper($cust->status ?? 'BELUM AKTIF');
                $this->selectedCustomerId = null;
                $this->resetComputedTotals();
                $this->recalcPajak();
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => "Pelanggan berstatus {$statusLabel} (belum diverifikasi/diapprove). Pelanggan dilepas dari transaksi.",
                ]);

                return;
            }
        }

        // [F2-3] Item sn=true wajib SN lengkap sebelum bayar
        $snError = $this->validasiSnKeranjang();
        if ($snError) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $snError]);

            return;
        }

        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->jumlahBayar = $this->totalAkhir > 0 ? number_format($this->totalAkhir, 0, ',', '.') : '0';
        $this->splitTunai = $this->totalAkhir > 0 ? number_format($this->totalAkhir, 0, ',', '.') : '0';
        $this->splitNonTunai = '0';
        $this->qrisTerbayarOtomatis = false;

        if ($this->metodeBayar === 'qris') {
            $this->refreshQrisKasir((float) $this->totalAkhir);
        }

        $this->showPaymentModal = true;
    }

    public function setQuickCash(float $nominal)
    {
        $this->jumlahBayar = number_format($nominal, 0, ',', '.');
        unset($this->kembalian);
    }

    public function updatedMetodeBayar(): void
    {
        unset($this->kembalian);
        $this->qrisTerbayarOtomatis = false;

        if ($this->metodeBayar === 'split') {
            $tunaiVal = (float) $this->parseNominal($this->splitTunai);
            $nonTunaiVal = (float) $this->parseNominal($this->splitNonTunai);
            if ($tunaiVal <= 0 && $nonTunaiVal <= 0) {
                $this->splitTunai = $this->totalAkhir > 0 ? number_format($this->totalAkhir, 0, ',', '.') : '0';
                $this->splitNonTunai = '0';
            }
            if ($this->splitMetodeNonTunai === 'qris') {
                $this->refreshQrisKasir((float) $this->parseNominal($this->splitNonTunai));
            }
        } elseif ($this->metodeBayar === 'qris') {
            $this->refreshQrisKasir((float) $this->totalAkhir);
        }
    }

    public function updatedJumlahBayar($value): void
    {
        unset($this->kembalian);
    }

    public function updatedSplitTunai($value): void
    {
        $total = (float) $this->totalAkhir;
        $tunai = (float) $this->parseNominal($value);
        if ($tunai < 0) {
            $tunai = 0.0;
        } elseif ($tunai > $total) {
            $tunai = $total;
        }
        $nonTunai = max(0.0, $total - $tunai);

        $this->splitTunai = number_format($tunai, 0, ',', '.');
        $this->splitNonTunai = number_format($nonTunai, 0, ',', '.');
        unset($this->kembalian);

        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir($nonTunai);
        }
    }

    public function updatedSplitNonTunai($value): void
    {
        $total = (float) $this->totalAkhir;
        $nonTunai = (float) $this->parseNominal($value);
        if ($nonTunai < 0) {
            $nonTunai = 0.0;
        } elseif ($nonTunai > $total) {
            $nonTunai = $total;
        }
        $tunai = max(0.0, $total - $nonTunai);

        $this->splitNonTunai = number_format($nonTunai, 0, ',', '.');
        $this->splitTunai = number_format($tunai, 0, ',', '.');
        unset($this->kembalian);

        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir($nonTunai);
        }
    }

    public function updatedSplitMetodeNonTunai(): void
    {
        unset($this->kembalian);
        $this->qrisTerbayarOtomatis = false;
        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir((float) $this->parseNominal($this->splitNonTunai));
        }
    }

    public function quickSplitHalf(): void
    {
        $total = (float) $this->totalAkhir;
        $half = round($total / 2);
        $this->splitTunai = number_format($half, 0, ',', '.');
        $this->splitNonTunai = number_format($total - $half, 0, ',', '.');
        unset($this->kembalian);

        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir((float) ($total - $half));
        }
    }

    public function quickSplitTunaiPas(): void
    {
        $this->splitTunai = number_format($this->totalAkhir, 0, ',', '.');
        $this->splitNonTunai = '0';
        unset($this->kembalian);

        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir(0);
        }
    }

    public function quickSplitNonTunaiPas(): void
    {
        $this->splitTunai = '0';
        $this->splitNonTunai = number_format($this->totalAkhir, 0, ',', '.');
        unset($this->kembalian);

        if ($this->splitMetodeNonTunai === 'qris') {
            $this->refreshQrisKasir((float) $this->totalAkhir);
        }
    }

    public function refreshQrisKasir(float|int $nominal, ?string $invoice = null): void
    {
        $cabangId = session('cabang_id');
        $qrisService = app(QrisService::class);
        $qris = $qrisService->getActiveQris($cabangId);

        if (! $qris || ! $qris->is_active || $nominal <= 0) {
            $this->qrisKasirSvg = null;
            $this->qrisTersedia = (bool) ($qris && $qris->is_active);
            $this->qrisMerchantName = $qris?->merchant_name;
            $this->waQrisUrl = null;
            $this->qrisInvoice = null;

            return;
        }

        $this->qrisTersedia = true;
        $this->qrisMerchantName = $qris->merchant_name;
        $inv = $invoice ?: ('INV-'.date('YmdHis'));
        $this->qrisInvoice = $inv;

        if (blank($this->qrisCustomerPhone) && filled($this->customer?->telepon)) {
            $this->qrisCustomerPhone = $this->customer->telepon;
        }

        try {
            $dynamicPayload = $qrisService->generateDynamic($qris->payload_static, $nominal, $inv);
            $this->qrisKasirSvg = $qrisService->renderSvg($dynamicPayload, 200);

            $storeName = $qris->merchant_name ?: config('app.name', 'Bremspace');
            $msg = $qrisService->formatWhatsAppMessage(
                $storeName,
                $inv,
                $nominal,
                $this->customer?->nama ?? 'Pelanggan'
            );

            $cleanPhone = NomorTeleponIndonesia::standar($this->qrisCustomerPhone);

            $this->waQrisUrl = filled($cleanPhone)
                ? 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($msg)
                : 'https://wa.me/?text='.rawurlencode($msg);
        } catch (\Throwable $e) {
            $this->qrisKasirSvg = null;
        }
    }

    public function updatedQrisCustomerPhone(): void
    {
        $nominal = 0;
        if ($this->metodeBayar === 'qris') {
            $nominal = (int) round((float) $this->totalAkhir);
        } elseif ($this->metodeBayar === 'split' && $this->splitMetodeNonTunai === 'qris') {
            $nominal = (int) round((float) $this->parseNominal($this->splitNonTunai));
        }

        if ($nominal <= 0 || ! $this->qrisTersedia) {
            return;
        }

        $cabangId = session('cabang_id');
        $qrisService = app(QrisService::class);
        $qris = $qrisService->getActiveQris($cabangId);
        $storeName = $qris?->merchant_name ?: config('app.name', 'Bremspace');
        $inv = $this->qrisInvoice ?: ('INV-'.date('YmdHis'));

        $msg = $qrisService->formatWhatsAppMessage(
            $storeName,
            $inv,
            $nominal,
            $this->customer?->nama ?? 'Pelanggan'
        );

        $cleanPhone = NomorTeleponIndonesia::standar($this->qrisCustomerPhone);

        $this->waQrisUrl = filled($cleanPhone)
            ? 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($msg)
            : 'https://wa.me/?text='.rawurlencode($msg);
    }

    public function cekStatusQrisOtomatis(bool $isManual = false): void
    {
        $this->cekStatusQris($isManual);
    }

    public function cekStatusQrisManual(): void
    {
        $this->cekStatusQris(true);
    }

    public function cekStatusQris(bool $isManual = false): void
    {
        // 1. Skenario Modal Pembayaran Servis
        if ($this->showBayarServisModal && $this->selectedServisDetail) {
            $nominalServis = 0;
            if ($this->servisMetodeBayar === 'qris') {
                $nominalServis = (int) round((float) ($this->selectedServisDetail['total'] ?? 0));
            } elseif ($this->servisMetodeBayar === 'split' && $this->servisSplitMetodeNonTunai === 'qris') {
                $nominalServis = (int) round((float) $this->parseNominal($this->servisSplitNonTunai));
            }

            if ($nominalServis > 0) {
                $payment = Cache::get("qris_payment_{$nominalServis}");
                if ($payment) {
                    $this->qrisTerbayarOtomatis = true;
                    Cache::forget("qris_payment_{$nominalServis}");
                    $this->dispatch('alert', [
                        'type' => 'success',
                        'message' => 'Pembayaran QRIS servis sebesar Rp '.number_format($nominalServis, 0, ',', '.').' terdeteksi LUNAS! Transaksi otomatis diselesaikan.',
                    ]);
                    $this->prosesBayarServis();

                    return;
                }

                if ($isManual) {
                    $latest = Cache::get('qris_latest_payment');
                    if ($latest && ! empty($latest['nominal']) && (int) $latest['nominal'] !== $nominalServis) {
                        $this->dispatch('alert', [
                            'type' => 'warning',
                            'message' => 'Belum lunas. Terdeteksi notifikasi QRIS masuk terakhir Rp '.number_format((float) $latest['nominal'], 0, ',', '.').', sedangkan tagihan servis Rp '.number_format($nominalServis, 0, ',', '.').'.',
                        ]);
                    } else {
                        $this->dispatch('alert', [
                            'type' => 'info',
                            'message' => 'Pembayaran QRIS servis Rp '.number_format($nominalServis, 0, ',', '.').' belum terdeteksi masuk. Sistem terus memantau otomatis...',
                        ]);
                    }

                    return;
                }
            } elseif ($isManual) {
                $this->dispatch('alert', [
                    'type' => 'warning',
                    'message' => 'Nominal tagihan servis belum valid atau Rp 0.',
                ]);

                return;
            }
        }

        // 2. Skenario Modal Pembayaran Kasir Belanja POS
        $nominal = 0;
        if ($this->metodeBayar === 'qris') {
            $nominal = (int) round((float) $this->totalAkhir);
        } elseif ($this->metodeBayar === 'split' && $this->splitMetodeNonTunai === 'qris') {
            $nominal = (int) round((float) $this->parseNominal($this->splitNonTunai));
        }

        if ($nominal <= 0) {
            if ($isManual) {
                $this->dispatch('alert', [
                    'type' => 'warning',
                    'message' => 'Nominal tagihan QRIS belum ditentukan atau bernilai Rp 0.',
                ]);
            }

            return;
        }

        $payment = Cache::get("qris_payment_{$nominal}");
        if ($payment) {
            $this->qrisTerbayarOtomatis = true;
            Cache::forget("qris_payment_{$nominal}");

            // Auto-complete transaksi jika modal pembayaran kasir aktif
            if ($this->showPaymentModal) {
                $this->jumlahBayar = number_format($this->totalAkhir, 0, ',', '.');
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => 'Pembayaran QRIS sebesar Rp '.number_format($nominal, 0, ',', '.').' terdeteksi LUNAS! Transaksi otomatis diselesaikan.',
                ]);
                $this->processTransaction();
            } else {
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => 'Pembayaran QRIS sebesar Rp '.number_format($nominal, 0, ',', '.').' terdeteksi LUNAS!',
                ]);
            }

            return;
        }

        if ($isManual) {
            $latest = Cache::get('qris_latest_payment');
            if ($latest && ! empty($latest['nominal']) && (int) $latest['nominal'] !== $nominal) {
                $this->dispatch('alert', [
                    'type' => 'warning',
                    'message' => 'Belum lunas. Terdeteksi notifikasi masuk terakhir Rp '.number_format((float) $latest['nominal'], 0, ',', '.').', sedangkan tagihan transaksi saat ini Rp '.number_format($nominal, 0, ',', '.').'.',
                ]);
            } else {
                $this->dispatch('alert', [
                    'type' => 'info',
                    'message' => 'Pembayaran QRIS sebesar Rp '.number_format($nominal, 0, ',', '.').' belum terdeteksi masuk. Sistem terus memantau otomatis...',
                ]);
            }
        }
    }

    public function kirimQrisViaWhatsApp(): void
    {
        $custPhone = $this->qrisCustomerPhone ?: ($this->customer?->telepon ?? null);

        $nominal = $this->metodeBayar === 'qris'
            ? (float) $this->totalAkhir
            : (float) $this->parseNominal($this->splitNonTunai);

        if ($nominal <= 0) {
            return;
        }

        $cabangId = session('cabang_id');
        $qrisService = app(QrisService::class);
        $qris = $qrisService->getActiveQris($cabangId);
        $storeName = $qris?->merchant_name ?: config('app.name', 'Bremspace');
        $inv = $this->qrisInvoice ?: ('INV-'.date('YmdHis'));

        $pesan = $qrisService->formatWhatsAppMessage(
            $storeName,
            $inv,
            $nominal,
            $this->customer?->nama ?? 'Pelanggan'
        );

        $cleanPhone = NomorTeleponIndonesia::standar($custPhone);

        if (filled($cleanPhone)) {
            try {
                $notifService = app(NotificationService::class);
                $notifService->kirim(
                    'wa',
                    $cleanPhone,
                    'Tagihan Pembayaran QRIS Toko',
                    $pesan,
                    [
                        'cabang_id' => $cabangId,
                        'kategori' => 'transaksi',
                        'pelanggan_id' => $this->selectedCustomerId,
                        'invoice' => $inv,
                        'wa_template' => 'tagihan_qris',
                        'wa_judul' => 'Tagihan Pembayaran QRIS Toko',
                        'wa_vars' => [
                            'nama' => $this->customer?->nama ?? 'Pelanggan',
                            'invoice' => $inv,
                            'total' => number_format((float) $nominal, 0, ',', '.'),
                            'qr_url' => '',
                        ],
                    ]
                );
            } catch (\Throwable $e) {
            }

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Membuka WhatsApp untuk nomor {$cleanPhone}...",
            ]);
        }

        $targetUrl = filled($cleanPhone)
            ? 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($pesan)
            : 'https://wa.me/?text='.rawurlencode($pesan);

        $this->dispatch('open-url', ['url' => $targetUrl]);
    }

    /**
     * [B-02/P0-1] Gate stok sebelum potong: seluruh item keranjang harus punya
     * stok >= qty di gudang aktif. Tanpa gate ini, kegagalan baru ketahuan
     * setelah transaksi dibuat lalu di-rollback (pesan teknis "Stok tidak
     * mencukupi (produk ID …)"). Stok selalu dihitung ulang dari database —
     * `stok_max` di keranjang adalah prop publik Livewire yang bisa di-tamper.
     */
    private function validasiStokKeranjang(): ?string
    {
        $dibutuhkanPerProduk = [];
        $namaProduk = [];

        foreach ($this->cart as $item) {
            $pId = (int) $item['produk_id'];
            $vId = $item['sku_variant_id'] ?: 0;
            $prodKey = "{$pId}-{$vId}";
            $konversi = max(0.0001, (float) ($item['konversi'] ?? 1));
            $qtyDasar = (int) round($item['qty'] * $konversi);

            $dibutuhkanPerProduk[$prodKey] = ($dibutuhkanPerProduk[$prodKey] ?? 0) + $qtyDasar;
            $namaProduk[$prodKey] = $item['nama'];
        }

        foreach ($dibutuhkanPerProduk as $prodKey => $totalQtyDasar) {
            [$pId, $vId] = explode('-', $prodKey);
            $stokTersedia = $this->hitungStokTersedia(
                (int) $pId,
                $vId ? (int) $vId : null,
                $this->selectedGudangId
            );

            if ($stokTersedia <= 0) {
                return $this->selectedGudangId
                    ? "Stok {$namaProduk[$prodKey]} habis di gudang ini — hapus dari keranjang atau pilih gudang lain."
                    : 'Pilih gudang terlebih dahulu sebelum membayar.';
            }

            if ($totalQtyDasar > $stokTersedia) {
                return "Stok {$namaProduk[$prodKey]} tidak cukup — tersedia {$stokTersedia} unit dasar, total keranjang {$totalQtyDasar} unit dasar.";
            }
        }

        return null;
    }

    public function processTransaction()
    {
        if (empty($this->cart)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Keranjang masih kosong']);

            return;
        }

        $cabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;

        // [B-02/P1-2] Gudang wajib milik cabang aktif — validasi ulang sebelum potong stok
        $this->validasiGudangCabang();

        // [F2-3] Item sn=true wajib SN lengkap sebelum proses transaksi
        $snError = $this->validasiSnKeranjang();
        if ($snError) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $snError]);

            return;
        }

        // [B-02/P0-1] Hard-block stok: tidak ada lagi jalur backorder di POS
        $stokError = $this->validasiStokKeranjang();
        if ($stokError) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $stokError]);

            return;
        }

        // Validasi harga fleksibel di keranjang
        $flexError = $this->validasiCartHargaFleksibel();
        if ($flexError) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $flexError]);

            return;
        }

        // Validasi status member aktif: transaksi tidak boleh menggunakan pelanggan pending/unapproved
        if (! empty($this->selectedCustomerId)) {
            $cust = Pelanggan::find($this->selectedCustomerId);
            if (! $cust || ! in_array($cust->status, ['aktif', 'approved'], true)) {
                $statusLabel = strtoupper($cust?->status ?? 'BELUM AKTIF');
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => "Pelanggan berstatus {$statusLabel} dan belum diverifikasi/diapprove. Transaksi tidak dapat dilanjutkan.",
                ]);

                return;
            }
        }

        // Validasi kasbon / piutang wajib memilih pelanggan
        if ($this->metodeBayar === 'piutang') {
            if (empty($this->selectedCustomerId)) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Pilih pelanggan terlebih dahulu untuk transaksi kasbon / piutang']);

                return;
            }

            $cust = Pelanggan::find($this->selectedCustomerId);
            if ($cust && (float) $cust->max_piutang > 0) {
                $saldoSaatIni = (float) ($cust->saldo_piutang ?? 0);
                if (($saldoSaatIni + (float) $this->totalAkhir) > (float) $cust->max_piutang) {
                    $sisaPlafon = max(0.0, (float) $cust->max_piutang - $saldoSaatIni);
                    $this->dispatch('alert', [
                        'type' => 'error',
                        'message' => 'Transaksi melebihi plafon kasbon pelanggan! Sisa plafon: Rp '.number_format($sisaPlafon, 0, ',', '.'),
                    ]);

                    return;
                }
            }
        }

        // [T-09] Validasi sesi kas utk pembayaran tunai (sama dgn API POS-01) — wajib buka kas dulu
        if ($this->metodeBayar === 'tunai' && ! app(KasSesiState::class)->isActiveSesi()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kas belum dibuka — buka sesi kas terlebih dahulu sebelum transaksi tunai']);
            $this->bukaKasModal();

            return;
        }

        $totalAkhir = (float) $this->totalAkhir;
        $jumlahBayarInput = (float) $this->parseNominal($this->jumlahBayar);
        $splitTunaiVal = (float) $this->parseNominal($this->splitTunai);
        $splitNonTunaiVal = (float) $this->parseNominal($this->splitNonTunai);

        if ($this->metodeBayar === 'tunai' && $jumlahBayarInput < $totalAkhir) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Jumlah bayar kurang dari total belanja']);

            return;
        }

        if ($this->metodeBayar === 'split' && abs(($splitTunaiVal + $splitNonTunaiVal) - $totalAkhir) > 0.01) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Total nominal split harus tepat sesuai nilai faktur (Rp '.number_format($totalAkhir, 0, ',', '.').')']);

            return;
        }

        $this->jumlahBayar = $jumlahBayarInput;
        $this->splitTunai = $splitTunaiVal;
        $this->splitNonTunai = $splitNonTunaiVal;

        if ($this->metodeBayar === 'tunai') {
            $jumlahBayarFinal = $jumlahBayarInput;
            $kembalianFinal = max(0.0, $jumlahBayarInput - $totalAkhir);
        } elseif ($this->metodeBayar === 'split') {
            $jumlahBayarFinal = $splitTunaiVal + $splitNonTunaiVal;
            $kembalianFinal = max(0.0, $jumlahBayarFinal - $totalAkhir);
        } elseif ($this->metodeBayar === 'piutang') {
            $jumlahBayarFinal = 0.0;
            $kembalianFinal = 0.0;
        } else {
            // transfer / qris
            $jumlahBayarFinal = $totalAkhir;
            $kembalianFinal = 0.0;
        }

        try {
            DB::transaction(function () use ($cabangId, $totalAkhir, $jumlahBayarFinal, $kembalianFinal) {
                $durasiGaransi = $this->hitungDurasiGaransiHari();
                $garansiTeks = $this->generateGaransiTeks($durasiGaransi);
                $garansiBerakhir = $durasiGaransi > 0 ? now()->addDays($durasiGaransi)->toDateString() : null;

                $totalKomisiMitra = array_reduce(
                    $this->cart,
                    fn ($carry, $it) => $carry + ((float) ($it['potensi_komisi'] ?? 0) * (int) ($it['qty'] ?? 1)),
                    0.0
                );

                $splitData = $this->metodeBayar === 'split' ? [
                    'tunai' => $this->splitTunai,
                    'non_tunai' => $this->splitNonTunai,
                    'metode_non_tunai' => $this->splitMetodeNonTunai,
                ] : null;

                $itemsPayload = array_map(function ($item) {
                    return [
                        'produk_id' => $item['produk_id'],
                        'sku_variant_id' => $item['sku_variant_id'],
                        'jumlah' => $item['qty'],
                        'satuan' => $item['satuan'] ?? null,
                        'konversi' => max(0.0001, (float) ($item['konversi'] ?? 1)),
                        'harga_satuan' => (float) $item['harga'],
                        'diskon_nominal' => (float) ($item['diskon'] ?? 0),
                        'subtotal' => (float) $item['subtotal'],
                        'catatan' => $item['catatan'] ?? null,
                        'sn_list' => $item['sn_list'] ?? [],
                        'has_sn' => (bool) $this->snProdukDariItem($item),
                    ];
                }, $this->cart);

                $pelangganSaatTransaksi = $this->selectedCustomerId ? Pelanggan::with('tierMembership')->find($this->selectedCustomerId) : null;
                $namaTierTransaksi = $pelangganSaatTransaksi?->tierMembership?->nama;
                $tipeKonsumenTransaksi = $pelangganSaatTransaksi ? app(PelangganService::class)->tipeKonsumen($pelangganSaatTransaksi) : 'retail';

                $transaksi = app(PosCheckoutService::class)->checkout([
                    'cabang_id' => $cabangId,
                    'kasir_id' => auth()->id() ?? 1,
                    'pelanggan_id' => $this->selectedCustomerId,
                    'gudang_id' => $this->selectedGudangId,
                    'sumber' => 'pos',
                    'subtotal' => (float) $this->subtotal,
                    'diskon_persen' => (float) $this->diskonPersen,
                    'diskon_nominal' => (float) $this->diskonNominal,
                    'diskon_manual_authorized_by_id' => $this->diskonManualAuthorizedById,
                    'diskon_manual_alasan' => $this->diskonManualAlasan ?: null,
                    'diskon_poin' => (float) $this->diskonPoin,
                    'poin_ditukar' => (int) $this->poinDitukar,
                    'diskon_partai' => (float) $this->diskonPartai,
                    'voucher_kode' => $this->voucherKodeAktif ?: null,
                    'voucher_klaim_nama' => $this->voucherKlaimNama ?: null,
                    'voucher_klaim_telepon' => $this->voucherKlaimTelepon ?: null,
                    'mode_reward_mitra' => $this->modeRewardMitra,
                    'komisi_mitra_nominal' => $totalKomisiMitra,
                    'dpp' => (float) $this->dpp,
                    'pajak_nominal' => (float) $this->pajakNominal,
                    'total_akhir' => (float) $totalAkhir,
                    'metode_bayar' => $this->metodeBayar,
                    'jumlah_bayar' => (float) $jumlahBayarFinal,
                    'kembalian' => (float) $kembalianFinal,
                    'split_detail' => $splitData,
                    'catatan' => $this->catatan,
                    'durasi_garansi_hari' => $durasiGaransi,
                    'garansi_teks' => $garansiTeks,
                    'garansi_berakhir_pada' => $garansiBerakhir,
                    'catatan_garansi' => $this->catatanGaransi ?: null,
                ], $itemsPayload);

                $pelangganModel = $this->selectedCustomerId ? Pelanggan::find($this->selectedCustomerId) : null;
                $saldoPoin = $pelangganModel?->poin_loyalty ?? ($pelangganSaatTransaksi?->poin_loyalty ?? 0);

                $itemsReceipt = array_map(function ($it) {
                    // Untuk item hasil auto-konversi box, harga_dasar = harga box.
                    // Struk memakai harga retail PER PCS (harga_pcs), bukan harga box.
                    $hargaDasar = (float) ($it['harga_pcs'] ?? $it['harga_dasar'] ?? $it['harga']);
                    $hargaSatuan = (float) ($it['harga'] ?? 0);
                    $qty = (int) ($it['qty'] ?? 1);
                    $diskonPerUnit = max(0, $hargaDasar - $hargaSatuan);
                    $diskonTotal = $diskonPerUnit * $qty;
                    $isBox = (int) ($it['box_faktor'] ?? 0) > 1;

                    return array_merge($it, [
                        'satuan' => $isBox ? 'pcs' : ($it['satuan'] ?? 'pcs'),
                        'harga_retail' => $hargaDasar,
                        'breakdown' => $this->breakdownItem($it),
                        'alasan_harga' => $it['alasan_harga'] ?? null,
                        'diskon_per_unit' => $diskonPerUnit,
                        'diskon_total' => $diskonTotal,
                        'subtotal_retail' => $hargaDasar * $qty,
                    ]);
                }, array_values($this->cart));

                $totalRetail = array_sum(array_column($itemsReceipt, 'subtotal_retail'));
                // Potongan kemasan diambil langsung dari field item, bukan dari sisa
                // selisih retail-subtotal (biar tidak salah label jadi potongan member).
                $diskonBoxStruk = (float) array_sum(array_column($itemsReceipt, 'potongan_kemasan'));
                $totalDiskonTier = (float) array_sum(array_map(
                    fn ($it) => ((float) ($it['diskon'] ?? 0)) * ((int) ($it['qty'] ?? 1)),
                    $itemsReceipt
                ));

                $sisaPoin = $saldoPoin;
                $diskonTierStruk = ($this->modeRewardMitra === 'komisi_akumulasi' ? 0.0 : $totalDiskonTier);
                $diskonKasirLangsung = $this->diskonNominal;
                if ($this->diskonPersen > 0) {
                    $diskonKasirLangsung += round(($this->subtotal * $this->diskonPersen) / 100, 2);
                }
                $diskonVoucherStruk = (float) ($transaksi->diskon_voucher ?? 0);
                $hematTotal = $diskonTierStruk + $diskonBoxStruk + $this->diskonPartai + $diskonVoucherStruk + $this->diskonPoin + $diskonKasirLangsung;

                $isPiutang = in_array(strtolower($this->metodeBayar), ['piutang', 'kasbon']);
                $jatuhTempoTgl = $isPiutang ? now()->addDays(30)->format('d/m/Y') : null;

                $this->receiptData = [
                    'no_transaksi' => $transaksi->no_transaksi,
                    'waktu' => now()->format('d/m/Y H:i'),
                    'kasir' => auth()->user()?->name ?? 'Kasir',
                    'pelanggan' => $pelangganSaatTransaksi?->nama ?? 'Umum',
                    'pelanggan_id' => $pelangganSaatTransaksi?->id,
                    'telepon' => $pelangganSaatTransaksi?->telepon ?? null,
                    'tier' => $namaTierTransaksi ?? ($tipeKonsumenTransaksi === 'reseller' ? 'Reseller' : ($tipeKonsumenTransaksi === 'agen' ? 'Agen' : 'Retail')),
                    'tipe_konsumen' => $tipeKonsumenTransaksi,
                    'saldo_poin' => $sisaPoin,
                    'poin_ditukar' => $this->poinDitukar,
                    'diskon_poin' => $this->diskonPoin,
                    'diskon_partai' => $this->diskonPartai,
                    'diskon_partai_persen' => $this->diskonPartaiPersen,
                    'alasan_partai' => $this->alasanPartai,
                    'diskon_voucher' => $diskonVoucherStruk,
                    'voucher' => $transaksi->voucher_kode ? "{$transaksi->voucher_kode} (-Rp ".number_format($diskonVoucherStruk, 0, ',', '.').')' : null,
                    'mode_reward_mitra' => $this->modeRewardMitra,
                    'komisi_mitra_nominal' => $totalKomisiMitra,
                    'items' => $itemsReceipt,
                    'subtotal_retail' => $totalRetail,
                    'diskon_member' => $diskonTierStruk,
                    'diskon_kemasan' => $diskonBoxStruk,
                    'diskon_tier' => $diskonTierStruk,
                    'diskon_box' => $diskonBoxStruk,
                    'subtotal' => $this->subtotal,
                    'diskon' => $diskonKasirLangsung,
                    'diskon_kasir' => $diskonKasirLangsung,
                    'diskon_nominal' => $this->diskonNominal,
                    'diskon_persen' => $this->diskonPersen,
                    'diskon_manual_authorized_by' => $this->diskonManualAuthorizedByName ?: ($this->diskonManualAuthorizedById ? User::find($this->diskonManualAuthorizedById)?->name : null),
                    'diskon_manual_alasan' => $this->diskonManualAlasan ?: null,
                    'dpp' => $this->dpp,
                    'pajak' => $this->pajakNominal,
                    'ppn_persen' => $this->ppnPersen,
                    'total' => $totalAkhir,
                    'bayar' => $jumlahBayarFinal,
                    'kembali' => $kembalianFinal,
                    'hemat_total' => $hematTotal,
                    'metode' => strtoupper($this->metodeBayar),
                    'is_piutang' => $isPiutang,
                    'jatuh_tempo' => $jatuhTempoTgl,
                    'sisa_piutang' => $isPiutang ? $totalAkhir : 0,
                    'garansi' => $garansiTeks,
                    'cabang' => session('cabang_nama') ?? auth()->user()?->cabang?->nama ?? null,
                ];

                $this->completedTransactionId = $transaksi->id;

                // Auto-print struk jika dikonfigurasi
                $strukConfig = app(KonfigurasiService::class)->getStrukConfig();
                $autoPrint = ! empty($strukConfig['auto_print']) || ! empty($strukConfig['thermal_auto_print']);
                if ($autoPrint) {
                    PrintThermalJob::dispatch($transaksi->id);
                }
            });

            // Struk otomatis via WA gateway — SETELAH commit, tidak memperlambat
            // transaksi. Guest tanpa nomor telepon sengaja dilewati.
            if (! empty($this->receiptData['telepon'])) {
                try {
                    app(NotificationService::class)->kirim(
                        'wa',
                        $this->receiptData['telepon'],
                        'Struk Pembelian',
                        '',
                        [
                            'pelanggan_id' => $this->receiptData['pelanggan_id'] ?? null,
                            'audience' => 'pelanggan',
                            'kategori' => 'transaksi',
                            'cabang_id' => session('cabang_id'),
                            'wa_template' => 'transaksi_kasir_selesai',
                            'wa_judul' => 'Struk Pembelian',
                            'wa_vars' => app(WaTemplateService::class)->varsStrukKasir($this->receiptData),
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengantrekan struk WA kasir: '.$e->getMessage());
                }
            }

            $this->showPaymentModal = false;
            $this->showReceiptModal = true;
            $this->clearCart();
            $this->checkKasSesi();
        } catch (\Exception $e) {
            Log::error('PosKasir::processTransaction exception: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal memproses transaksi: '.$e->getMessage()]);
        }
    }

    public function bukaRiwayatTransaksi(): void
    {
        $this->showRiwayatTransaksiModal = true;
    }

    public function tutupRiwayatTransaksi(): void
    {
        $this->showRiwayatTransaksiModal = false;
    }

    public function lihatDetailTransaksi(int $id): void
    {
        $cabangId = (int) (session('cabang_id') ?: auth()->user()?->cabang_id ?: Cabang::value('id'));
        $transaksi = Transaksi::with(['items.produk', 'pelanggan.tierMembership', 'kasir', 'cabang', 'pengiriman', 'piutang'])
            ->where('cabang_id', $cabangId)
            ->findOrFail($id);

        $pelanggan = $transaksi->pelanggan;
        $saldoPoin = $pelanggan?->poin_loyalty ?? 0;
        $tipeKonsumen = $pelanggan ? app(PelangganService::class)->tipeKonsumen($pelanggan) : 'retail';

        $isPiutang = in_array(strtolower($transaksi->metode_bayar ?? ''), ['piutang', 'kasbon']) || (bool) $transaksi->piutang;
        $piutangModel = $transaksi->piutang;
        $jatuhTempoTgl = $piutangModel?->jatuh_tempo ? Carbon::parse($piutangModel->jatuh_tempo)->format('d/m/Y') : ($isPiutang ? $transaksi->created_at?->copy()->addDays(30)->format('d/m/Y') : null);
        $sisaPiutang = $piutangModel ? (float) $piutangModel->sisa_piutang : ($isPiutang ? (float) $transaksi->total_akhir : 0);

        $strukData = app(StrukTransaksiService::class)->build($transaksi);
        $items = $strukData['items'];
        foreach ($items as $index => $baris) {
            $item = $transaksi->items[$index] ?? null;
            if ($item) {
                $items[$index]['catatan'] = trim((string) ($item->catatan ?? '').' '.(string) ($item->catatanPicking() ?? '')) ?: null;
            }
        }

        $subtotalRetail = $strukData['subtotal_retail'];
        $modeReward = $transaksi->mode_reward_mitra ?? 'diskon_langsung';
        $diskonTier = $strukData['diskon_member'];
        $diskonPartai = $strukData['diskon_partai'];
        $diskonPoin = $strukData['diskon_poin'];
        $poinDitukar = (int) ($transaksi->poin_ditukar ?? 0);
        $komisiMitra = (float) ($transaksi->komisi_mitra_nominal ?? 0);
        $diskonKasir = $strukData['diskon_kasir'];
        $hematTotal = $strukData['hemat_total'];

        $isPickup = str_contains(strtolower($transaksi->catatan ?? ''), 'ambil_ke_toko');
        $ongkir = (float) ($transaksi->pengiriman?->ongkir ?? 0);
        $kurir = $isPickup ? 'Ambil di Toko (Pickup)' : ($transaksi->pengiriman?->kurir ?? ($transaksi->sumber !== 'pos' ? 'Ekspedisi' : null));
        $resi = $transaksi->pengiriman?->tracking_id ?? null;
        $alamat = $transaksi->pengiriman?->alamat_tujuan ?? $transaksi->pelanggan?->alamat ?? null;

        $this->receiptData = [
            'no_transaksi' => $transaksi->no_transaksi,
            'waktu' => $transaksi->created_at?->format('d/m/Y H:i'),
            'kasir' => $transaksi->kasir?->name ?? ($transaksi->sumber === 'marketplace' ? 'Web Store' : 'Kasir'),
            'pelanggan' => $transaksi->pelanggan?->nama ?? 'Umum',
            'telepon' => $transaksi->pelanggan?->telepon ?? null,
            'alamat' => $alamat,
            'kurir' => $kurir,
            'resi' => $resi,
            'is_pickup' => $isPickup,
            'sumber' => $transaksi->sumber,
            'ongkir' => $ongkir,
            'tier' => $transaksi->pelanggan?->tierMembership?->nama ?? ($tipeKonsumen === 'reseller' ? 'Reseller' : ($tipeKonsumen === 'agen' ? 'Agen' : 'Retail')),
            'tipe_konsumen' => $tipeKonsumen,
            'saldo_poin' => $saldoPoin,
            'poin_ditukar' => $poinDitukar,
            'diskon_poin' => $diskonPoin,
            'diskon_partai' => $diskonPartai,
            'mode_reward_mitra' => $modeReward,
            'komisi_mitra_nominal' => $komisiMitra,
            'items' => $items,
            'subtotal_retail' => $subtotalRetail,
            'diskon_member' => $diskonTier,
            'diskon_kemasan' => $strukData['diskon_kemasan'],
            'diskon_tier' => $diskonTier,
            'diskon_box' => $strukData['diskon_kemasan'],
            'subtotal' => $strukData['subtotal'],
            'diskon' => $diskonKasir,
            'diskon_kasir' => $diskonKasir,
            'diskon_nominal' => (float) $transaksi->diskon_nominal,
            'diskon_persen' => $strukData['diskon_persen'],
            'dpp' => $strukData['dpp'],
            'pajak' => $strukData['pajak'],
            'ppn_persen' => (float) $transaksi->pajak_persen,
            'total' => $strukData['total'],
            'bayar' => (float) $transaksi->jumlah_bayar,
            'kembali' => (float) $transaksi->kembalian,
            'hemat_total' => $hematTotal,
            'metode' => strtoupper($transaksi->metode_bayar ?? 'TUNAI'),
            'is_piutang' => $isPiutang,
            'jatuh_tempo' => $jatuhTempoTgl,
            'sisa_piutang' => $sisaPiutang,
            'status' => $transaksi->status,
            'void_alasan' => $transaksi->void_alasan,
            'garansi' => $transaksi->garansi_teks,
            'cabang' => $transaksi->cabang?->nama ?? session('cabang_nama') ?? null,
        ];

        $this->completedTransactionId = $transaksi->id;
        $this->showReceiptModal = true;
    }

    /** [VOID TRANSAKSI] Buka modal otorisasi void transaksi. */
    public function bukaVoidModal(int $id): void
    {
        $cabangId = session('cabang_id');
        $transaksi = Transaksi::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where('id', $id)
            ->first();

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Transaksi tidak ditemukan']);

            return;
        }

        if ($transaksi->status !== 'selesai') {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Hanya transaksi berstatus 'selesai' yang dapat di-void (status saat ini: {$transaksi->status})"]);

            return;
        }

        $this->voidTransaksiId = $transaksi->id;
        $this->voidNoTransaksi = $transaksi->no_transaksi;
        $this->voidTotalAkhir = (float) $transaksi->total_akhir;
        $this->voidAlasan = '';
        $this->voidSupervisorAuth = '';
        $this->voidSupervisorPassword = '';
        $this->resetValidation(['voidAlasan', 'voidSupervisorAuth', 'voidSupervisorPassword']);

        $this->showVoidModal = true;
    }

    public function tutupVoidModal(): void
    {
        $this->showVoidModal = false;
        $this->voidTransaksiId = null;
        $this->voidNoTransaksi = null;
    }

    /** [VOID TRANSAKSI] Eksekusi void dengan otorisasi supervisor / admin. */
    public function prosesVoidTransaksi(): void
    {
        $this->validate([
            'voidAlasan' => 'required|string|min:4|max:255',
            'voidSupervisorAuth' => 'required|string',
            'voidSupervisorPassword' => 'required|string',
        ], [
            'voidAlasan.required' => 'Alasan pembatalan (void) wajib diisi',
            'voidAlasan.min' => 'Alasan minimal 4 karakter',
            'voidSupervisorAuth.required' => 'Username/Email Supervisor wajib diisi',
            'voidSupervisorPassword.required' => 'Password Supervisor wajib diisi',
        ]);

        if (! $this->voidTransaksiId) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak ada transaksi yang dipilih untuk di-void']);

            return;
        }

        $cabangId = session('cabang_id');
        $transaksi = Transaksi::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where('id', $this->voidTransaksiId)
            ->first();

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Data transaksi tidak ditemukan']);

            return;
        }

        try {
            $voidService = app(TransaksiVoidService::class);

            // Verifikasi kredensial supervisor
            $supervisor = $voidService->verifikasiSupervisor($this->voidSupervisorAuth, $this->voidSupervisorPassword);

            // Jalankan alur void lengkap
            $voidService->voidTransaksi($transaksi, $supervisor, $this->voidAlasan);

            $noTrx = $transaksi->no_transaksi;
            $this->tutupVoidModal();

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Transaksi {$noTrx} berhasil di-VOID oleh {$supervisor->name}. Stok dan pembukuan jurnal telah dibalikkan.",
            ]);
        } catch (\Exception $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getRiwayatTransaksiHariIniProperty()
    {
        $cabangId = session('cabang_id') ?: auth()->user()?->cabangs()->first()?->id ?: Cabang::value('id');
        $search = trim($this->riwayatSearch);

        return Transaksi::with(['pelanggan', 'kasir'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->when(! empty($search), function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%"));
                });
            }, function ($q) {
                $q->whereDate('created_at', now()->toDateString());
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    // ==================== [T-03] PARK / TAHAN (Didelegasikan ke ManagesHoldTransactions) ====================

    // ==================== [T-08] PELANGGAN QUICK-ADD ====================

    /** [T-18] Dipanggil komponen <x-customer-picker> → buka modal create pelanggan. */
    public function openPelangganBaru()
    {
        $this->pelangganBaruForm = [
            'nama' => '', 'telepon' => '', 'email' => '', 'alamat' => '',
            'tanggal_lahir' => '', 'is_reseller' => false, 'tipe_konsumen' => 'retail',
            'kode_agen' => '', 'referral_kode' => '',
        ];
        $this->showPelangganBaruModal = true;
    }

    public function getPelangganCariProperty()
    {
        $term = trim($this->pelangganSearch);

        return Pelanggan::with('tierMembership')
            ->whereIn('status', ['aktif', 'approved'])
            ->when(strlen($term) >= 1, function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('nama', 'like', "%{$term}%")
                        ->orWhere('telepon', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->latest('updated_at')
            ->limit($this->pelangganLimit)
            ->get();
    }

    public function updatedPelangganSearch(): void
    {
        // Keyword berubah → mulai lagi dari awal supaya tidak ada hasil lama tercampur.
        $this->pelangganLimit = 8;
    }

    public function loadMorePelanggan(): void
    {
        $this->pelangganLimit = min($this->pelangganLimit + 8, 200);
    }

    public function simpanPelangganBaru()
    {
        try {
            $pelanggan = app(PelangganService::class)->create(
                $this->pelangganBaruForm,
                session('cabang_id'),
                auth()->id()
            );

            $this->showPelangganBaruModal = false;
            $this->pelangganBaruForm = [
                'nama' => '', 'telepon' => '', 'email' => '', 'alamat' => '',
                'tanggal_lahir' => '', 'is_reseller' => false, 'tipe_konsumen' => 'retail',
                'kode_agen' => '', 'referral_kode' => '',
            ];

            if ($pelanggan->status === 'aktif' || $pelanggan->status === 'approved') {
                $this->setPelanggan($pelanggan->id);
                $this->dispatch('alert', [
                    'type' => 'success',
                    'message' => 'Pelanggan baru disimpan & dipilih (sinkron ke CRM)',
                ]);
            } else {
                $this->selectedCustomerId = null;
                $this->dispatch('alert', [
                    'type' => 'warning',
                    'message' => "Pelanggan baru '{$pelanggan->nama}' diajukan ke Approval Owner (Status: PENDING). Transaksi belum dapat menggunakan member ini sampai diverifikasi/disetujui.",
                ]);
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        } catch (\Exception $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // ==================== [T-09] KAS SESI ====================

    public function bukaKasModal()
    {
        $this->resetValidation(['kasSaldoAwal', 'kasSaldoFisik']);
        $this->kasModeBuka = true;
        $this->kasHasil = null;

        // [T-33] Carryover: saldo awal shift berikutnya = saldo_akhir_fisik sesi tutup terakhir
        // (prioritas sesi milik kasir ini, fallback sesi bersama legacy user_id NULL)
        $cabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;

        $prev = DB::table('kas_sesi')
            ->where('cabang_id', $cabangId)
            ->where('status', 'tutup')
            ->whereNotNull('saldo_akhir_fisik')
            ->where('user_id', auth()->id())
            ->latest('id')
            ->first();

        if (! $prev) {
            $prev = DB::table('kas_sesi')
                ->where('cabang_id', $cabangId)
                ->where('status', 'tutup')
                ->whereNotNull('saldo_akhir_fisik')
                ->whereNull('user_id')
                ->latest('id')
                ->first();
        }

        $this->kasSumber = $prev ? 'carryover' : 'manual';
        $this->kasSaldoAwal = $prev ? (float) $prev->saldo_akhir_fisik : 0;
        $this->kasSaldoAwalRaw = $this->formatNominal($this->kasSaldoAwal);
        $this->formatKasSaldoAwal(); // Ensure display is formatted

        // [KAS-LACI] Muat daftar sumber dana aktif (kas & bank, kecuali Kas Laci)
        $this->akunSumberList = AkunCOA::withSaldo()
            ->where('is_active', true)
            ->whereIn('kelompok', ['kas', 'bank'])
            ->where('kode', '!=', '110-04')
            ->orderBy('kode')
            ->get()
            ->map(fn ($a) => [
                'kode' => $a->kode,
                'nama' => $a->nama,
                'saldo' => $a->saldo_normal === 'debit'
                    ? (float) (($a->saldo_debit ?? 0) - ($a->saldo_kredit ?? 0))
                    : (float) (($a->saldo_kredit ?? 0) - ($a->saldo_debit ?? 0)),
            ])
            ->toArray();

        $this->selectedAkunSumber = '110-01'; // default Kas Besar
        $this->showKasModal = true;
    }

    public function tutupKasModal()
    {
        $this->resetValidation(['kasSaldoAwalRaw', 'kasSaldoFisikRaw']);
        $this->kasModeBuka = false;
        // [KAS-LACI / BLIND COUNT] Kosongkan input saldo fisik — kasir wajib hitung manual,
        // tidak boleh melihat saldo sistem sebelum input.
        $this->kasSaldoFisik = 0;
        $this->kasSaldoFisikRaw = '';
        $this->kasHasil = null;
        $this->showKasModal = true;
    }

    // --- [POS-SERVIS] Integrasi Pembayaran Servis di Kasir POS ---

    public function getDaftarServisSiapBayarProperty()
    {
        $cabangId = session('cabang_id');

        return TiketServis::with(['pelanggan', 'items.produk', 'spareparts.produk', 'estimasiItems.produk'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->whereIn('status', ['selesai', 'diambil'])
            ->where('status_pembayaran', '!=', 'lunas')
            ->when($this->searchServis, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('no_tiket', 'like', "%{$this->searchServis}%")
                        ->orWhere('jenis_hp', 'like', "%{$this->searchServis}%")
                        ->orWhere('seri_hp', 'like', "%{$this->searchServis}%")
                        ->orWhere('nama_pelanggan', 'like', "%{$this->searchServis}%")
                        ->orWhere('telepon_pelanggan', 'like', "%{$this->searchServis}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$this->searchServis}%")->orWhere('telepon', 'like', "%{$this->searchServis}%"));
                });
            })
            ->latest()
            ->limit(20)
            ->get();
    }

    public function bukaBayarServisModal(?int $id = null): void
    {
        $this->showBayarServisModal = true;
        if ($id) {
            $this->pilihTiketServis($id);
        }
    }

    public function tutupBayarServisModal(): void
    {
        $this->showBayarServisModal = false;
        $this->selectedServisId = null;
        $this->selectedServisDetail = null;
        $this->searchServis = '';
    }

    public function pilihTiketServis(int $id): void
    {
        $cabangId = session('cabang_id');
        $tiket = TiketServis::with(['pelanggan', 'items.produk', 'spareparts.produk', 'estimasiItems.produk'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($id);

        $this->selectedServisId = $tiket->id;
        $rincian = $tiket->getRincianBiayaLengkap();
        $jasa = $rincian['total_jasa'];
        $part = $rincian['total_part'];
        $total = $rincian['total'];
        $rincianItems = $rincian['items'];

        $this->selectedServisDetail = [
            'id' => $tiket->id,
            'no_tiket' => $tiket->no_tiket,
            'pelanggan_nama' => $tiket->pelanggan?->nama ?? $tiket->nama_pelanggan ?? 'Pelanggan Umum',
            'pelanggan_telepon' => $tiket->pelanggan?->telepon ?? $tiket->telepon_pelanggan ?? '-',
            'jenis_hp' => $tiket->jenis_hp,
            'seri_hp' => $tiket->seri_hp,
            'keluhan' => $tiket->keluhan,
            'status' => $tiket->status,
            'status_pembayaran' => $tiket->status_pembayaran,
            'jasa' => $jasa,
            'part' => $part,
            'total' => $total,
            'items' => $rincianItems,
        ];

        $this->servisJumlahBayar = $total;
        $this->servisSplitTunai = $total;
        $this->servisSplitNonTunai = 0;
        $this->hitungKembalianServis();
    }

    public function hitungKembalianServis(): void
    {
        if (! $this->selectedServisDetail) {
            $this->servisKembalian = 0;

            return;
        }

        $total = (float) $this->selectedServisDetail['total'];

        if ($this->servisMetodeBayar === 'tunai') {
            $bayar = (float) $this->parseNominal($this->servisJumlahBayar);
            $this->servisKembalian = max(0, $bayar - $total);
        } elseif ($this->servisMetodeBayar === 'split') {
            $tunai = (float) $this->parseNominal($this->servisSplitTunai);
            $nonTunai = (float) $this->parseNominal($this->servisSplitNonTunai);
            $this->servisKembalian = max(0, ($tunai + $nonTunai) - $total);
        } else {
            $this->servisKembalian = 0;
        }
    }

    public function updatedServisJumlahBayar(): void
    {
        $this->hitungKembalianServis();
    }

    public function updatedServisMetodeBayar(): void
    {
        $this->hitungKembalianServis();
        if ($this->servisMetodeBayar === 'qris' && $this->selectedServisDetail) {
            $this->refreshQrisKasir((float) $this->selectedServisDetail['total'], $this->selectedServisDetail['no_tiket'] ?? null);
        }
    }

    public function updatedServisSplitTunai(): void
    {
        if ($this->selectedServisDetail) {
            $total = (float) $this->selectedServisDetail['total'];
            $tunai = (float) $this->parseNominal($this->servisSplitTunai);
            if ($tunai < 0) {
                $tunai = 0.0;
            } elseif ($tunai > $total) {
                $tunai = $total;
            }
            $sisaNonTunai = max(0.0, $total - $tunai);
            $this->servisSplitTunai = number_format($tunai, 0, ',', '.');
            $this->servisSplitNonTunai = number_format($sisaNonTunai, 0, ',', '.');
        }
        $this->hitungKembalianServis();
    }

    public function updatedServisSplitNonTunai(): void
    {
        if ($this->selectedServisDetail) {
            $total = (float) $this->selectedServisDetail['total'];
            $nonTunai = (float) $this->parseNominal($this->servisSplitNonTunai);
            if ($nonTunai < 0) {
                $nonTunai = 0.0;
            } elseif ($nonTunai > $total) {
                $nonTunai = $total;
            }
            $sisaTunai = max(0.0, $total - $nonTunai);
            $this->servisSplitNonTunai = number_format($nonTunai, 0, ',', '.');
            $this->servisSplitTunai = number_format($sisaTunai, 0, ',', '.');
        }
        $this->hitungKembalianServis();
    }

    public function prosesBayarServis(): void
    {
        // [P2-1/T-04] Pelunasan servis di kasir POS dibguard sama dengan
        // ServisBoard: permission `servis.payment` (dulu TANPA gate sama sekali).
        if (! auth()->user()?->can('servis.payment')) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda tidak punya izin memproses pembayaran servis']);

            return;
        }

        if (! $this->selectedServisDetail || ! $this->selectedServisId) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pilih tiket servis terlebih dahulu']);

            return;
        }

        $cabangId = session('cabang_id') ?? auth()->user()?->cabangs()->first()?->id ?? 1;
        $total = (float) $this->selectedServisDetail['total'];

        // Validasi sesi kas untuk tunai / split tunai
        $adaPorsiTunai = $this->servisMetodeBayar === 'tunai' || ($this->servisMetodeBayar === 'split' && (float) $this->parseNominal($this->servisSplitTunai) > 0);
        if ($adaPorsiTunai && ! app(KasSesiState::class)->isActiveSesi()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kas belum dibuka — buka sesi kas terlebih dahulu sebelum menerima pembayaran tunai']);
            $this->bukaKasModal();

            return;
        }

        // Validasi kecukupan bayar
        $jumlahBayar = (float) $this->parseNominal($this->servisJumlahBayar);
        $splitTunai = (float) $this->parseNominal($this->servisSplitTunai);
        $splitNonTunai = (float) $this->parseNominal($this->servisSplitNonTunai);

        if ($this->servisMetodeBayar === 'tunai' && $jumlahBayar < $total) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Jumlah bayar kurang dari total tagihan servis']);

            return;
        }

        if ($this->servisMetodeBayar === 'split' && abs(($splitTunai + $splitNonTunai) - $total) > 0.01) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Total pembayaran split servis harus tepat sesuai faktur (Rp '.number_format($total, 0, ',', '.').')']);

            return;
        }

        $splitData = $this->servisMetodeBayar === 'split' ? [
            'tunai' => $splitTunai,
            'non_tunai' => $splitNonTunai,
            'metode_non_tunai' => $this->servisSplitMetodeNonTunai,
        ] : null;

        try {
            DB::transaction(function () use ($cabangId, $total, $jumlahBayar, $splitTunai, $splitNonTunai, $splitData) {
                $tiket = TiketServis::whereKey($this->selectedServisId)->lockForUpdate()->firstOrFail();

                $noTransaksi = app(TransaksiSequenceService::class)->generateNoTransaksi($cabangId);

                $transaksi = Transaksi::create([
                    'no_transaksi' => $noTransaksi,
                    'cabang_id' => $cabangId,
                    'kasir_id' => auth()->id() ?? 1,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'sumber' => 'servis',
                    'tiket_servis_id' => $tiket->id,
                    'subtotal' => $total,
                    'diskon_persen' => 0,
                    'diskon_nominal' => 0,
                    'dpp' => $total,
                    'pajak_nominal' => 0,
                    'ppn_nominal' => 0,
                    'total_akhir' => $total,
                    'metode_bayar' => $this->servisMetodeBayar,
                    'jumlah_bayar' => $this->servisMetodeBayar === 'split' ? ($splitTunai + $splitNonTunai) : $jumlahBayar,
                    'kembalian' => $this->servisKembalian,
                    'split_detail' => $splitData,
                    'status' => 'selesai',
                    'catatan' => "Pelunasan Servis {$tiket->no_tiket} ({$tiket->jenis_hp})".($this->servisCatatan ? ' - '.$this->servisCatatan : ''),
                ]);

                // Eksekusi pelunasan tiket servis (jurnal kas/bank debit, piutang kredit)
                app(ServisService::class)->bayar(
                    $tiket,
                    $this->servisMetodeBayar,
                    auth()->user(),
                    $this->servisCatatan ?: "Kasir POS {$noTransaksi}",
                    $splitData,
                    $transaksi->id,
                    $total
                );

                // Update status ke 'diambil' jika unit diserahkan
                if ($this->servisUbahStatusDiambil && $tiket->status === 'selesai') {
                    app(ServisService::class)->updateStatus(
                        $tiket,
                        'diambil',
                        auth()->user(),
                        "Unit diserahkan kepada pelanggan saat pelunasan di kasir POS ({$noTransaksi})"
                    );
                }

                // Catat audit trail pelunasan servis (termasuk split pembayaran jika ada)
                try {
                    app(TransactionActivityLogService::class)->catatPenjualan($transaksi);
                } catch (\Throwable $e) {
                    Log::warning('Gagal mencatat audit log pelunasan servis kasir: '.$e->getMessage());
                }

                // Data struk thermal POS
                $this->receiptData = [
                    'no_transaksi' => $transaksi->no_transaksi,
                    'no_tiket' => $tiket->no_tiket,
                    'jenis_hp' => $tiket->jenis_hp,
                    'seri_hp' => $tiket->seri_hp ?? '',
                    'waktu' => now()->format('d/m/Y H:i'),
                    'kasir' => auth()->user()?->name ?? 'Kasir',
                    'pelanggan' => $this->selectedServisDetail['pelanggan_nama'],
                    'telepon' => $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? null,
                    'tier' => 'Servis HP ('.$tiket->jenis_hp.')',
                    'items' => $this->selectedServisDetail['items'],
                    'subtotal_jasa' => (float) ($this->selectedServisDetail['jasa'] ?? 0),
                    'subtotal_part' => (float) ($this->selectedServisDetail['part'] ?? 0),
                    'subtotal' => $total,
                    'diskon' => 0,
                    'dpp' => $total,
                    'pajak' => 0,
                    'ppn_persen' => 0,
                    'total' => $total,
                    'bayar' => $transaksi->jumlah_bayar,
                    'kembali' => $this->servisKembalian,
                    'sisa_tagihan' => 0,
                    'metode' => strtoupper($this->servisMetodeBayar),
                    'status_pembayaran' => 'lunas',
                    'is_lunas' => true,
                    'is_spk' => false,
                    'tipe_struk' => 'kwitansi',
                    'label_struk' => 'KWITANSI PELUNASAN SERVIS',
                    'garansi' => $tiket->garansi?->durasi_hari ? $tiket->garansi->durasi_hari.' Hari' : null,
                    'cabang' => $transaksi->cabang?->nama ?? 'Bremspace',
                ];

                $this->completedTransactionId = $transaksi->id;
            });

            $this->showBayarServisModal = false;
            $this->showReceiptModal = true;
            $this->checkKasSesi();
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Pembayaran servis berhasil diproses di kasir POS.']);
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal memproses pembayaran servis: '.$e->getMessage()]);
        }
    }

    // ==================== [POS-ONLINE-PICKUP] PESANAN ONLINE BAYAR DI TOKO ====================

    /**
     * Query dasar: pesanan marketplace/channel pada cabang aktif, status
     * `menunggu_pembayaran` (menunggu bayar di toko) ATAU `lunas` (sudah bayar
     * online, menunggu serah terima). Metode ambil di toko (pickup kasir) —
     * deteksi selaraskan PesananOnlineIndex: kolom catatan memuat 'ambil_ke_toko'.
     * Sumber: 'marketplace' (web konsumen) atau 'channel:*' (omnichannel).
     */
    private function queryPesananOnlinePickup()
    {
        return Transaksi::with(['pelanggan', 'items.produk'])
            ->where('cabang_id', session('cabang_id'))
            ->whereIn('status', ['menunggu_pembayaran', 'lunas'])
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')
                    ->orWhere('sumber', 'like', 'channel:%');
            })
            ->where('catatan', 'like', '%ambil_ke_toko%');
    }

    /** Jumlah order pickup (menunggu bayar / menunggu serah) utk badge tombol entry (computed, segar tiap render). */
    public function getJumlahPesananOnlineProperty(): int
    {
        return (int) $this->queryPesananOnlinePickup()->count();
    }

    /** Hasil pencarian pesanan online pickup (no. order / pelanggan / telepon / resi / channel ID), limit 15. */
    public function getPesananOnlineHasilProperty()
    {
        $query = $this->queryPesananOnlinePickup();

        $term = trim($this->pencarianPesananOnline);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like) {
                $q->where('no_transaksi', 'like', $like)
                    ->orWhereHas('pelanggan', fn ($sub) => $sub->where('nama', 'like', $like)->orWhere('telepon', 'like', $like))
                    ->orWhereHas('pengiriman', fn ($sub) => $sub->where('tracking_id', 'like', $like))
                    ->orWhereHas('channelOrder', fn ($sub) => $sub->where('channel_order_id', 'like', $like));
            });
        }

        return $query->latest()->limit(15)->get();
    }

    /** Detail ringkas order terpilih utk modal bayar/serah (guard cabang/status/pickup di server). */
    public function getPesananOnlineDetailProperty(): ?array
    {
        if (! $this->pesananOnlineTerpilih) {
            return null;
        }

        $trx = $this->queryPesananOnlinePickup()->whereKey($this->pesananOnlineTerpilih)->first();
        if (! $trx) {
            return null;
        }

        $lokasi = app(LokasiBarangService::class)->peta(
            $trx->items->pluck('produk_id'),
            $trx->gudang_id ?: $this->selectedGudangId
        );

        return [
            'id' => $trx->id,
            'no_transaksi' => $trx->no_transaksi,
            'pelanggan_nama' => $trx->pelanggan?->nama ?? 'Konsumen Umum',
            'pelanggan_telepon' => $trx->pelanggan?->telepon ?? '-',
            'waktu' => $trx->created_at?->format('d/m/Y H:i'),
            'total' => (float) $trx->total_akhir,
            'jumlah_item' => (int) $trx->items->sum(fn ($it) => $it->qtyDasar()),
            'items' => $trx->items->map(fn ($it) => [
                'nama' => $it->produk?->nama ?? 'Produk',
                'jumlah' => (int) $it->jumlah,
                'satuan' => (string) ($it->satuan ?: 'pcs'),
                'konversi' => (float) ($it->konversi ?? 1),
                'qty_dasar' => $it->qtyDasar(),
                'qty_label' => $it->qtyLabel(),
                'subtotal' => (float) $it->subtotal,
                'lokasi' => $lokasi[$it->produk_id] ?? [],
                'sku' => $it->produk?->sku ?? '-',
            ])->values()->all(),
            // [T-SERAH] Sudah lunas online → mode serah terima (bukan bayar)
            'sudah_lunas' => $trx->status === 'lunas',
            'status' => $trx->status,
            'metode_bayar' => strtoupper($trx->metode_bayar ?? '-'),
            'tanggal_bayar' => $trx->paid_at?->format('d/m/Y H:i'),
        ];
    }

    /** Kembalian otomatis utk pembayaran tunai pesanan online (computed). */
    public function getKembalianOnlineProperty(): float
    {
        $detail = $this->pesananOnlineDetail;
        if (! $detail || $this->metodeBayarOnline !== 'tunai') {
            return 0;
        }

        return max(0, (float) $this->parseNominal($this->nominalBayarOnline) - (float) $detail['total']);
    }

    public function bukaPesananOnlineModal(): void
    {
        $this->resetPesananOnlineState();
        $this->showPesananOnlineModal = true;
    }

    public function tutupPesananOnlineModal(): void
    {
        $this->showPesananOnlineModal = false;
        $this->resetPesananOnlineState();
    }

    private function resetPesananOnlineState(): void
    {
        $this->pencarianPesananOnline = '';
        $this->pesananOnlineTerpilih = null;
        $this->metodeBayarOnline = 'tunai';
        $this->nominalBayarOnline = 0;
        $this->konfirmasiGaransiOnline = false;
    }

    public function pilihPesananOnline(int $id): void
    {
        $this->konfirmasiGaransiOnline = false;
        // Guard server-side: order harus lolos filter cabang / status / pickup
        if (! $this->queryPesananOnlinePickup()->whereKey($id)->exists()) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Pesanan tidak ditemukan atau bukan pesanan pickup (menunggu bayar / lunas menunggu serah) di cabang ini',
            ]);

            return;
        }

        $this->pesananOnlineTerpilih = $id;
        $this->metodeBayarOnline = 'tunai';
        // Default nominal diterima = total tagihan (pola "uang pas" di payment modal)
        $total = (float) $this->queryPesananOnlinePickup()->whereKey($id)->value('total_akhir');
        $this->nominalBayarOnline = $total > 0 ? number_format($total, 0, ',', '.') : '0';
    }

    /** Enter di input pencarian → pilih hasil pertama. */
    public function pilihPesananOnlinePertama(): void
    {
        $pertama = $this->pesananOnlineHasil->first();
        if ($pertama) {
            $this->pilihPesananOnline((int) $pertama->id);
        }
    }

    /** Kembali ke daftar hasil dari tampilan bayar (ganti pesanan). */
    public function kembaliKeDaftarPesananOnline(): void
    {
        $this->pesananOnlineTerpilih = null;
        $this->metodeBayarOnline = 'tunai';
        $this->nominalBayarOnline = 0;
    }

    public function setNominalBayarOnline(float $nominal): void
    {
        $this->nominalBayarOnline = number_format($nominal, 0, ',', '.');
    }

    public function updatedNominalBayarOnline($value): void
    {
        // Biarkan teks input apa adanya (pola updatedJumlahBayar — format ribuan tidak reset)
    }

    public function updatedMetodeBayarOnline(): void
    {
        // KembalianOnline dihitung ulang otomatis via computed property
    }

    /**
     * Eksekusi pembayaran pesanan online pickup via service beku:
     * PembayaranPesananOnlineService::bayarDiToko() — service melakukan semua
     * (validasi status/pickup, potong stok, jurnal, status→selesai, kasir_id,
     * sesi kas, notifikasi konsumen). UI hanya lookup + metode + hasil.
     * Setelah sukses: struk bukti serah terima pickup dicetak via modal struk
     * generik kasir (showReceiptModal + receiptData).
     * RuntimeException (Bahasa Indonesia) → alert error, modal tetap terbuka.
     */
    public function bayarOnlineOrder(): void
    {
        $detail = $this->pesananOnlineDetail;
        if (! $detail || ! $this->pesananOnlineTerpilih) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pilih pesanan online terlebih dahulu']);

            return;
        }

        if (! $this->konfirmasiGaransiOnline) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Kasir wajib mengonfirmasi telah menginfokan T&C & masa garansi sparepart ke pelanggan saat penyerahan barang.',
            ]);

            return;
        }

        // Anti-tamper: order lunas tidak boleh dibayar ulang di kasir
        if (! empty($detail['sudah_lunas'])) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Pesanan {$detail['no_transaksi']} sudah lunas — gunakan tombol 'Serahkan Barang'.",
            ]);

            return;
        }

        $transaksi = Transaksi::find($this->pesananOnlineTerpilih);
        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pesanan tidak ditemukan']);

            return;
        }

        $nominalDiterima = $this->metodeBayarOnline === 'tunai'
            ? (float) $this->parseNominal($this->nominalBayarOnline)
            : (float) $detail['total'];

        // Validasi cepat di UI (service tetap penentu akhir)
        if ($this->metodeBayarOnline === 'tunai' && $nominalDiterima < (float) $detail['total']) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Jumlah bayar kurang dari total tagihan']);

            return;
        }

        try {
            $service = app(PembayaranPesananOnlineService::class);
            $hasil = $service->bayarDiToko($transaksi, $this->metodeBayarOnline, $nominalDiterima);
            // Serah terima fisik saat bayar di konter — samakan jalur PesananOnlineIndex
            $service->kirimNotifikasiSerahTerima($transaksi);

            if (! $transaksi->durasi_garansi_hari) {
                $transaksi->update([
                    'durasi_garansi_hari' => 3,
                    'garansi_teks' => '3 Hari Toko (Sesuai T&C Penyerahan)',
                    'garansi_berakhir_pada' => now()->addDays(3)->toDateString(),
                ]);
            }
        } catch (\RuntimeException $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);

            return;
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal memproses pembayaran pesanan online: '.$e->getMessage(),
            ]);

            return;
        }

        $kembalian = (float) ($hasil['kembalian'] ?? 0);
        $pesanSukses = "Pembayaran {$detail['no_transaksi']} berhasil — barang dapat diserahkan.";
        if ($kembalian > 0) {
            $pesanSukses .= ' Kembalian Rp '.number_format($kembalian, 0, ',', '.');
        }

        // Struk bukti serah terima pickup (modal struk generik kasir)
        $this->siapkanStrukPickupOnline($transaksi->fresh(['items.produk', 'pelanggan', 'cabang']), $kembalian);

        // Tutup modal + bersihkan state. Riwayat hari-ini (computed prop) dan
        // badge jumlah order ikut segar otomatis pada render berikutnya.
        $this->tutupPesananOnlineModal();
        $this->showReceiptModal = true;
        $this->checkKasSesi();
        $this->dispatch('alert', ['type' => 'success', 'message' => $pesanSukses]);
    }

    /**
     * Serahkan pesanan online pickup YANG SUDAH LUNAS (tanpa pembayaran baru).
     * Delegasi ke `PembayaranPesananOnlineService::serahkanDiToko()` —
     * single source of truth handover (status→selesai, tanpa potong stok,
     * tanpa jurnal kas, tanpa kasir_id, notifikasi konsumen serah terima).
     * Guard server-side: cabang session + status lunas + pickup + sumber online.
     */
    public function serahkanPesananOnline(): void
    {
        if (! $this->konfirmasiGaransiOnline) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Kasir wajib mengonfirmasi telah menginfokan T&C & masa garansi sparepart ke pelanggan saat penyerahan barang.',
            ]);

            return;
        }

        // Guard anti-tamper: harus lolos query cabang/status/pickup/sumber dulu
        $transaksi = $this->queryPesananOnlinePickup()
            ->whereKey($this->pesananOnlineTerpilih)
            ->where('status', 'lunas')
            ->first();

        if (! $transaksi) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Pesanan tidak ditemukan atau bukan pesanan pickup lunas menunggu serah terima',
            ]);

            return;
        }

        try {
            app(PembayaranPesananOnlineService::class)->serahkanDiToko($transaksi);

            if (! $transaksi->durasi_garansi_hari) {
                $transaksi->update([
                    'durasi_garansi_hari' => 3,
                    'garansi_teks' => '3 Hari Toko (Sesuai T&C Penyerahan)',
                    'garansi_berakhir_pada' => now()->addDays(3)->toDateString(),
                ]);
            }
        } catch (\RuntimeException $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);

            return;
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal menyerahkan pesanan online: '.$e->getMessage(),
            ]);

            return;
        }

        $pesanSukses = "Pesanan {$transaksi->no_transaksi} telah diserahkan kepada konsumen.";

        // Struk bukti serah terima pickup (tanpa pembayaran baru di kasir)
        $this->siapkanStrukPickupOnline($transaksi->fresh(['items.produk', 'pelanggan', 'cabang']));

        $this->tutupPesananOnlineModal();
        $this->showReceiptModal = true;
        $this->dispatch('alert', ['type' => 'success', 'message' => $pesanSukses]);
    }

    /**
     * Susun `receiptData` bukti serah terima pesanan online pickup — memakai
     * MEKANISME struk generik kasir yang sama dengan Bayar Servis / penjualan:
     * state `showReceiptModal` + partial `partials.thermal-receipt-modal`
     * (preview 58mm, cetak Web/BLE 58mm & 80mm, kirim struk via WhatsApp).
     *
     * @param  float  $kembalian  kembalian uang diterima (null bila handover tanpa bayar baru)
     */
    private function siapkanStrukPickupOnline(Transaksi $transaksi, ?float $kembalian = null): void
    {
        $ongkir = (float) ($transaksi->pengiriman?->ongkir ?? 0);
        $strukData = app(StrukTransaksiService::class)->build($transaksi);

        $this->receiptData = [
            'no_transaksi' => $transaksi->no_transaksi,
            'cabang' => $transaksi->cabang?->nama,
            'waktu' => now()->format('d/m/Y H:i'),
            'kasir' => auth()->user()?->name ?? 'Kasir',
            'pelanggan' => $transaksi->pelanggan?->nama ?? 'Konsumen Umum',
            'telepon_pelanggan' => $transaksi->pelanggan?->telepon ?? null,
            'alamat_pelanggan' => 'Konter Toko (Pickup)',
            'label_struk' => 'BUKTI PENYERAHAN PESANAN ONLINE (PICKUP)',
            'kurir' => 'Ambil di Toko (Pickup)',
            'resi' => $transaksi->pengiriman?->tracking_id ?? '-',
            'is_pickup' => true,
            'sumber' => 'Pesanan Online',
            'tier' => 'Ambil di Toko (Pickup Online)',
            'items' => $transaksi->items->map(fn ($it) => [
                'nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'qty' => (int) $it->jumlah,
                'harga' => (float) $it->harga_satuan,
                'subtotal' => (float) $it->subtotal,
                'catatan' => $it->catatan,
            ])->values()->all(),
            'subtotal' => $strukData['subtotal'],
            'subtotal_retail' => $strukData['subtotal_retail'],
            'diskon_member' => $strukData['diskon_member'],
            'diskon_kemasan' => $strukData['diskon_kemasan'],
            'diskon_partai' => $strukData['diskon_partai'],
            'diskon_poin' => $strukData['diskon_poin'],
            'diskon_kasir' => $strukData['diskon_kasir'],
            'diskon_persen' => $strukData['diskon_persen'],
            'ongkir' => $ongkir,
            'diskon' => $strukData['diskon'],
            'dpp' => (float) ($transaksi->dpp ?? $transaksi->total_akhir),
            'pajak' => (float) ($transaksi->pajak_nominal ?? 0),
            'ppn_persen' => (float) ($transaksi->pajak_persen ?? 0),
            'total' => (float) $transaksi->total_akhir,
            'bayar' => (float) ($transaksi->jumlah_bayar ?: $transaksi->total_akhir),
            'kembali' => (float) ($kembalian ?? $transaksi->kembalian ?? 0),
            // Handover (tanpa bayar baru) ditandai jelas di baris BAYAR struk
            'metode' => $kembalian === null
                ? 'SUDAH DIBAYAR ONLINE'
                : strtoupper($transaksi->metode_bayar ?? 'TUNAI'),
            'garansi' => $transaksi->garansi_teks ?: '3 Hari Toko (Sesuai T&C Penyerahan)',
        ];

        $this->completedTransactionId = $transaksi->id;
    }

    public function render()
    {
        $productsQuery = Produk::query()
            ->where('is_active', true)
            ->with([
                'skuVariants' => fn ($q) => $q->where('is_active', true),
                'tipeHps',
                'satuanKonversi' => fn ($q) => $q->where(fn ($sub) => $sub->where('is_satuan_jual', true)->orWhereNull('is_satuan_jual'))->orderBy('urutan'),
                'kategoriRelasi',
                'hargaTier',
                'brand',
                'kualitas',
                'supplier',
            ]);

        $filters = [
            // Pencarian ditangani manual di bawah, pakai kriteria sama seperti
            // WMS master produk (frasa utuh + barcode/SKU exact), bukan OR
            // per-kata SmartSearch yang mudah "nyasar".
            'search' => '',
            'auto_relevance' => false,
            'kategori_id' => $this->visibleFilters['kategori'] ? $this->filterKategoriId : null,
            'brand_id' => $this->visibleFilters['brand'] ? $this->filterBrandId : null,
            'kualitas_id' => $this->visibleFilters['kualitas'] ? $this->filterKualitasId : null,
            'tipe_hp_id' => $this->visibleFilters['tipe_hp'] ? $this->filterTipeHpId : null,
            'brand_kompatibel' => $this->visibleFilters['brand_kompatibel'] ? $this->filterBrandKompatibel : null,
            'model_kompatibel' => ($this->visibleFilters['model_kompatibel'] || $this->visibleFilters['tipe_hp']) ? $this->filterModelKompatibel : null,
            'kondisi' => $this->visibleFilters['kondisi'] ? $this->filterKondisi : null,
            'satuan' => $this->visibleFilters['satuan'] ? $this->filterSatuan : null,
            'abc_class' => $this->visibleFilters['abc_class'] ? $this->filterAbcClass : null,
            'stok_status' => $this->visibleFilters['stok'] && $this->filterStokStatus !== 'semua' ? $this->filterStokStatus : null,
            'hanya_ready_stok' => $this->visibleFilters['stok'] && ($this->filterHanyaReadyStok || $this->filterStokStatus === 'ready'),
            'cabang_id' => session('cabang_id'),
            'gudang_id' => $this->selectedGudangId,
        ];

        $productsQuery->filterKatalog($filters);

        if (trim($this->search) !== '') {
            $term = preg_replace('/\s+/', ' ', trim($this->search));
            $productsQuery->where(function ($q) use ($term) {
                $q->whereRaw("REPLACE(produk.nama, '  ', ' ') LIKE ?", ["%{$term}%"])
                    ->orWhere('produk.nama', 'like', "%{$term}%")
                    ->orWhere('produk.brand_kompatibel', 'like', "%{$term}%")
                    ->orWhere('produk.model_kompatibel', 'like', "%{$term}%")
                    ->orWhere('produk.barcode', '=', $term)
                    ->orWhere('produk.barcode_alt', 'like', "%{$term}%")
                    ->orWhereExists(function ($ex) use ($term) {
                        $ex->select(DB::raw(1))
                            ->from('produk_barcodes')
                            ->whereColumn('produk_barcodes.produk_id', 'produk.id')
                            ->where('produk_barcodes.barcode', '=', $term);
                    })
                    ->orWhereIn('produk.id', SkuVariant::query()
                        ->where('is_active', true)
                        ->where(function ($sq) use ($term) {
                            $sq->where('barcode', '=', $term)->orWhere('sku', '=', $term);
                        })
                        ->select('produk_id'))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('nama', 'like', "%{$term}%"));
            });
            $productsQuery->urutkanRelevansi($this->search);
        } else {
            // Urutan "stok + terlaris" meng-agregasi seluruh katalog & transaksi
            // pada SETIAP render (~100ms di cloud dengan ribuan SKU). POS butuh
            // responsif; katalog cukup diurutkan by ID.
            $productsQuery->orderBy('produk.id');
        }

        // [B-02/P1-5] Load-more: ambil batas+1 utk tahu masih ada sisanya
        $products = $productsQuery->take($this->batasProduk + 1)->get();
        $this->adaLebihBanyak = $products->count() > $this->batasProduk;
        $products = $products->take($this->batasProduk)->values();

        $customers = Pelanggan::with('tierMembership')->whereIn('status', ['aktif', 'approved'])->take(10)->get();

        // [B-02/P1-2] Dropdown gudang HANYA milik cabang aktif
        $gudangs = Gudang::where('cabang_id', session('cabang_id'))
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        // [B-02/P0-2] Peta stok katalog — kriteria sama dgn addToCart (satu query)
        $stokPerProduk = $this->petaStokKatalog($products);
        $rakPerProduk = $this->petaRakKatalog($products);

        // Cache master filter data 5 menit untuk kecepatan render Livewire
        $brandKompatibelList = Cache::remember('pos_filter_brand_kompatibel', 300, function () {
            // Samakan dengan WMS inventori: hanya dari master TipeHp (merk HP aktif)
            return TipeHp::where('is_active', true)
                ->distinct()
                ->orderBy('merk')
                ->pluck('merk')
                ->map(fn ($m) => trim((string) $m))
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        $selectedMerk = $this->filterBrandKompatibel;
        $modelHpQuery = Produk::whereNotNull('model_kompatibel')
            ->where('model_kompatibel', '!=', '');

        if (! empty($selectedMerk)) {
            $modelHpQuery->where(fn ($sub) => $sub->where('brand_kompatibel', $selectedMerk)->orWhere('brand_kompatibel', 'like', "%{$selectedMerk}%"))
                ->whereDoesntHave('tipeHps')
                ->where(function ($q) {
                    $q->whereNull('kompatibilitas_hp')
                        ->orWhere('kompatibilitas_hp', '[]')
                        ->orWhere('kompatibilitas_hp', '');
                });
        }

        $rawModelList = Cache::remember('pos_filter_model_kompatibel_raw_'.md5((string) $selectedMerk), 300, function () use ($modelHpQuery, $selectedMerk) {
            return TipeHp::where('is_active', true)
                ->when($selectedMerk, fn ($q) => $q->where('merk', $selectedMerk))
                ->distinct()
                ->pluck('model')
                ->merge(
                    $modelHpQuery->pluck('model_kompatibel')
                        ->flatMap(fn ($m) => preg_split('/[,;\/]+/', (string) $m))
                        ->map(fn ($m) => trim($m))
                )
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        $modelKompatibelList = TipeHp::sortModelsByBrandAndAlphabet($rawModelList, $selectedMerk);

        $config = app(KonfigurasiService::class);
        $kondisiList = $config->get('master_produk_kondisi_list') ?? [
            ['kode' => 'baru', 'nama' => 'Baru'],
            ['kode' => 'oem', 'nama' => 'OEM'],
            ['kode' => 'compatible', 'nama' => 'Compatible'],
            ['kode' => 'bekas', 'nama' => 'Bekas / Copotan'],
        ];

        $kategoriList = KategoriProduk::getTree();
        $brandList = Brand::where('is_active', true)->orderBy('nama')->get();
        $kualitasList = KualitasProduk::with('brand')
            ->where('is_active', true)
            ->when($this->filterBrandId, fn ($q) => $q->forBrand($this->filterBrandId))
            ->orderByRaw('brand_id IS NULL ASC')
            ->orderBy('nama')
            ->get();
        $tipeHpList = TipeHp::where('is_active', true)
            ->when($this->filterBrandKompatibel, fn ($q) => $q->where('merk', $this->filterBrandKompatibel))
            ->orderBy('merk')
            ->orderBy('model')
            ->get();
        $satuanList = SatuanUnit::where('is_active', true)->orderBy('nama')->get();

        // Explicitly pass all data needed by the view
        return view('modules.pos.livewire.pos-kasir', [
            'products' => $products,
            'gudangs' => $gudangs,
            'stokPerProduk' => $stokPerProduk,
            'rakPerProduk' => $rakPerProduk,
            'adaLebihBanyak' => $this->adaLebihBanyak,
            'batasProduk' => $this->batasProduk,
            'customers' => $customers,
            'pelangganCari' => $this->pelangganCari,
            'ditahanList' => $this->ditahanList,
            'kasAktif' => $this->kasAktif,
            'total' => $this->total,
            'diskonTotal' => $this->diskonTotal,
            'dpp' => $this->dpp,
            'pajakNominal' => $this->pajakNominal,
            'ppnPersen' => $this->ppnPersen,
            'pajakNama' => app(PajakService::class)->getNama(session('cabang_id')),
            'totalBayar' => $this->totalBayar,
            'subtotal' => $this->subtotal,
            'totalAkhir' => $this->totalAkhir,
            'kembalian' => $this->kembalian,
            'customer' => $this->customer,
            'riwayatTransaksiHariIni' => $this->riwayatTransaksiHariIni,
            // [F2-3] computed props SN — pass eksplisit (WAIBS)
            'snCari' => $this->snCari,
            'snItemKey' => $this->snItemKey,
            'daftarServisSiapBayar' => $this->showBayarServisModal ? $this->daftarServisSiapBayar : collect(),
            // [POS-ONLINE-PICKUP] computed props pesanan online — pass eksplisit (WAIBS)
            'jumlahPesananOnline' => $this->jumlahPesananOnline,
            'pesananOnlineHasil' => $this->pesananOnlineHasil,
            'pesananOnlineDetail' => $this->pesananOnlineDetail,
            'kembalianOnline' => $this->kembalianOnline,
            'kategoriList' => $kategoriList,
            'brandList' => $brandList,
            'kualitasList' => $kualitasList,
            'tipeHpList' => $tipeHpList,
            'brandKompatibelList' => $brandKompatibelList,
            'modelKompatibelList' => $modelKompatibelList,
            'kondisiList' => $kondisiList,
            'satuanList' => $satuanList,
            'qrisKasirSvg' => $this->qrisKasirSvg,
            'qrisMerchantName' => $this->qrisMerchantName,
            'qrisTersedia' => $this->qrisTersedia,
            'qrisTerbayarOtomatis' => $this->qrisTerbayarOtomatis,
            'waQrisUrl' => $this->waQrisUrl,
            'qrisCustomerPhone' => $this->qrisCustomerPhone,
            'qrisInvoice' => $this->qrisInvoice,
        ])->layout('layouts.backoffice', ['header' => 'Kasir Point of Sale (POS)']);
    }
}
