<?php

namespace App\Modules\Wms\Livewire;

use App\Models\UserPreference;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Pos\Models\HargaTier;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Wms\Livewire\Concerns\ManagesProdukExcel;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\SatuanUnit;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Models\Supplier;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Wms\Services\ExportMasterProdukService;
use App\Modules\Wms\Services\MarginGuardService;
use App\Modules\Wms\Services\ProcurementService;
use App\Modules\Wms\Services\ProductImageService;
use App\Modules\Wms\Services\ProdukService;
use App\Modules\Wms\Services\ScanResolverService;
use App\Support\NomorTeleponIndonesia;
use App\Support\WhatsAppHelper;
use App\Traits\ParsesNominal;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Facades\Excel;

/**
 * [F1-8 / S-01] Tab "Master Produk" — dipecah dari WmsDashboard (paritas perilaku).
 */
class ProdukTab extends Component
{
    use ManagesProdukExcel;
    use ParsesNominal;
    use PunyaRiwayatAktivitas;
    use WithFileUploads;
    use WithPagination;

    // Produk tab filters
    public string $produkSearch = '';

    public ?int $filterKategoriId = null;

    public string $filterKategoriSort = 'urutan'; // 'urutan' | 'nama'

    public ?int $filterBrandId = null;

    public ?int $filterKualitasId = null;

    public ?int $filterTipeHpId = null;

    public ?string $filterBrandKompatibel = null;

    public ?string $filterModelKompatibel = null;

    public ?string $filterKondisi = null;

    public ?string $filterSatuan = null;

    public ?string $filterAbcClass = null;

    public ?int $filterSupplierId = null;

    public bool $filterHanyaReadyStok = false;

    public string $filterTierHarga = 'retail'; // retail, reseller, agen, atau tier_{id}

    public ?string $filterSku = null;

    public ?float $filterMinHarga = null;

    public ?float $filterMaxHarga = null;

    public ?float $filterMinHargaBeli = null;

    public ?float $filterMaxHargaBeli = null;

    public string $filterStokStatus = 'semua'; // 'semua', 'ready', 'menipis', 'habis'

    public string $filterStatusAktif = 'semua'; // 'semua', 'aktif', 'nonaktif'

    public int $perPage = 25;

    public bool $infiniteScroll = false;

    public array $selectedProdukIds = [];

    public bool $selectAll = false;

    // Sorting
    public string $sortBy = 'nama';

    public string $sortDir = 'asc';

    public string $sortPreset = 'nama_asc';

    // Bulk Edit Modal
    public bool $showBulkEditModal = false;

    // Find & Replace Modal
    public bool $showFindReplaceModal = false;

    public string $findReplaceField = 'nama';

    public string $findText = '';

    public string $replaceText = '';

    public bool $findReplaceCaseSensitive = false;

    public int $findReplacePreviewCount = 0;

    public bool $findReplaceHasPreviewed = false;

    public array $bulkEditFields = [
        'ikon' => false,
        'kategori_id' => false,
        'brand_id' => false,
        'kualitas_id' => false,
        'kondisi' => false,
        'satuan' => false,
        'abc_class' => false,
        'is_active' => false,
        'harga_fleksibel' => false,
        'sn' => false,
        'penyesuaian_harga' => false,
        'rak_id' => false,
        'supplier_id' => false,
        'gudang_id' => false,
        'tipe_hp' => false,
        'min_stock' => false,
        'kena_pajak' => false,
    ];

    public array $bulkEditForm = [
        'ikon' => '',
        'kategori_id' => null,
        'brand_id' => null,
        'supplier_id' => null,
        'kualitas_id' => null,
        'kondisi' => 'baru',
        'satuan' => 'pcs',
        'abc_class' => 'B',
        'is_active' => 1,
        'harga_fleksibel' => 0,
        'sn' => 0,
        'tipe_penyesuaian_harga' => 'margin_persen', // 'margin_persen' | 'tambah_persen' | 'potong_persen' | 'tambah_nominal' | 'potong_nominal'
        'nilai_penyesuaian_harga' => 0,
        'rak_id' => null,
        'gudang_id' => null,
        'tipe_hp_ids' => [],
        'tipe_hp_mode' => 'tambah',
        'min_stock' => 0,
        'reorder_point' => 0,
        'kena_pajak' => 1,
    ];

    // Salin Data Modal & Preferences
    public bool $showSalinDataModal = false;

    public array $salinOptions = [
        'nama' => true,
        'harga' => true,
        'sku' => false,
        'kualitas' => false,
        'kompatibilitas' => false,
        'kondisi' => false,
        'stok' => false,
        'rak' => false,
        'kategori' => false,
        'brand' => false,
        'garansi' => false,
        'deskripsi' => false,
        'format' => 'teks', // 'teks' (Chat WA / Catatan) | 'tsv' (Excel / Spreadsheet)
        'gaya' => 'ringkas',   // 'ringkas' (1 Baris Ringkas per Produk dipisahkan strip) | 'list' (Multi-baris Detail)
        'tier' => 'default', // 'default' (Ikuti Filter Saat Ini) | 'retail' | 'reseller' | 'agen' | 'tier_{id}' | 'semua'
    ];

    public string $waNomorTujuan = '';

    // Filter toggle preferences (checkbox custom)
    public array $visibleFilters = [
        'kategori' => true,
        'brand' => true,
        'kualitas' => false,
        'tipe_hp' => false,
        'brand_kompatibel' => false,
        'model_kompatibel' => false,
        'kondisi' => false,
        'satuan' => false,
        'abc_class' => false,
        'stok' => false,
        'harga' => false,
        'status' => false,
        'tier' => true,
        'supplier' => false,
    ];

    public bool $showCustomFilterSettings = false;

    // Column visibility preferences (checkbox custom kolom tabel master produk)
    public array $visibleColumns = [
        'checkbox' => true,
        'produk' => true,
        'kategori' => false,
        'brand' => false,
        'kompatibilitas' => false,
        'supplier' => false,
        'sku' => true,
        'harga_beli' => false,
        'harga_jual' => true,
        'stok' => true,
        'gudang' => true,
        'reorder' => false,
        'spesifikasi' => false,
        'status' => false,
        'aksi' => true,
    ];

    // Gudang yang disembunyikan di kolom "Gudang & Rak" (kosong = tampilkan semua)
    public array $hiddenGudangs = [];

    public bool $showColumnSettings = false;

    // Foto Uploads (Tambah Produk)
    public $fotoUploads = [];

    public $fotoKameraUpload = null;

    // Stok tab filter default (dipakai modal tambah stok) — sama dgn mount shell lama
    public ?int $filterGudangId = null;

    // New Produk Modal (Tambah Produk — sinkron Akunting)
    public bool $showProdukModal = false;

    public array $produkForm = [
        'nama' => '', 'ikon' => '', 'barcode' => '', 'kategori' => '', 'kategori_id' => null, 'brand_kompatibel' => '', 'model_kompatibel' => '',
        'kondisi' => 'baru', 'berat' => 0, 'harga_beli' => 0, 'harga_jual_retail' => 0,
        'sku' => '', 'gudang_id' => null, 'rak_id' => null, 'stok_awal' => 0, 'stok_minimum' => 0,
        'deskripsi' => '',
        // [T-44]
        'brand_id' => null, 'kualitas_id' => null, 'supplier_id' => null, 'satuan_kode' => 'pcs',
        'tipe_hp_ids' => [], 'produk_kompatibel_ids' => [],
        'harga_tier' => [
            'retail' => ['nominal_tetap' => 0, 'persen_diskon' => null],
            'reseller' => ['nominal_tetap' => null, 'persen_diskon' => null],
            'agen' => ['nominal_tetap' => null, 'persen_diskon' => null],
        ],
        'harga_tier_tier_id' => null,
        // [HARGA FLEKSIBEL]
        'harga_fleksibel' => false,
        // [F2-3] Serial number tracking
        'sn' => false,
        // [HARGA BELI & JUAL DINAMIS]
        'metode_harga_beli' => 'average',
        'margin_persen' => null,
        'hitung_dari_margin' => false,
        'multi_satuan' => [],
        // [VARIAN PRODUK]
        'variants' => [],
        // [MULTI BARCODE & OPSI SKU]
        'barcode_alt_input' => '',
        'barcode_alt_list' => [],
        'opsi_sku' => 'otomatis', // 'otomatis' | 'barcode' | 'manual'
        // [PROCUREMENT: ABC, ROP, Min-Max, JIT]
        'abc_class' => 'B',
        'reorder_point' => null,
        'min_stock' => null,
        'max_stock' => null,
        'is_ondemand' => false,
    ];

    // Edit Produk Modal
    public bool $showEditProdukModal = false;

    public ?int $editProdukId = null;

    // Quick-Scan Barcode Inputs (Mesin Scanner Gun & Kamera)
    public string $scanBarcodeAltInput = '';

    public string $scanBarcodeAltEdit = '';

    public array $editProdukForm = [];

    public string $autoAbcKeterangan = '';

    public array $editStokItems = [];

    public array $editStokRaks = [];

    public array $editFotoExisting = [];

    public $editFotoUploads = [];

    public $editFotoKameraUpload = null;

    // Kompatibilitas Smartphone Picker (Merek HP & Tipe HP Terpisah — Multi Select & Search)
    public ?string $kompatibelMerekHp = null;

    public ?int $kompatibelTipeHpId = null;

    public array $kompatibelSelectedTipeHpIds = [];

    public string $searchTipeHpCreate = '';

    public ?string $editKompatibelMerekHp = null;

    public ?int $editKompatibelTipeHpId = null;

    public array $editKompatibelSelectedTipeHpIds = [];

    public string $searchTipeHpEdit = '';

    // Quick Add Modal (Kategori, Brand, Kualitas, Satuan, Kondisi, Tipe HP)
    public bool $showQuickAddModal = false;

    public string $quickAddTipe = 'kategori';

    public ?string $quickAddSelectedMerk = '';

    public ?string $quickAddSelectedModel = '';

    public array $quickAddForm = [
        'nama' => '',
        'kode' => '',
        'parent_id' => null,
        'keterangan' => '',
        'merk' => '',
        'model' => '',
        'kode_produk' => '',
    ];

    // Tambah Stok Modal (pembelian — sinkron Akunting)
    public bool $showTambahStokModal = false;

    public ?int $stokProdukId = null;

    // [F2-3] Flag sn produk target tambah stok — kontrol UI input SN di modal
    public bool $stokProdukSn = false;

    public array $tambahStokForm = [
        'gudang_id' => null, 'rak_id' => null, 'qty' => 1, 'harga_beli' => 0, 'keterangan' => 'Pembelian dari supplier',
        // [F2-3]
        'sn' => '',
    ];

    // Initial Stok / Saldo Awal Modal (untuk produk baru belum ada mutasi)
    public bool $showSaldoAwalModal = false;

    public ?int $saldoAwalProdukId = null;

    public ?string $saldoAwalProdukNama = '';

    public bool $saldoAwalProdukSn = false;

    public array $saldoAwalForm = [
        'gudang_id' => null,
        'rak_id' => null,
        'qty' => 1,
        'harga_beli' => 0,
        'sn' => '',
        'keterangan' => 'Saldo awal inventori produk',
    ];

    // [T-43] Import master produk Excel
    public bool $showImportModal = false;

    public $importFile = null;

    public string $importStep = 'upload'; // upload → preview → selesai

    public string $importFormat = 'standar'; // 'standar' | 'sid_retail'

    public ?int $gudangTokoId = null;

    public ?int $gudangPusatId = null;

    public array $importPreview = [];

    public array $aksiKemiripan = [];

    public string $importFilePath = '';

    public int $importLogId = 0;

    public ?array $activeImportLog = null;

    public function mount()
    {
        $this->loadUserPreferences();

        $config = app(KonfigurasiService::class);
        $resellerDef = $config->resellerDefaultPersen();
        $agenDef = $config->agenDefaultPersen();
        $this->produkForm['harga_tier']['reseller']['persen_diskon'] = $resellerDef;
        $this->produkForm['harga_tier']['agen']['persen_diskon'] = $agenDef;
    }

    public function loadUserPreferences(): void
    {
        $userId = auth()->id();
        if ($userId) {
            $prefs = UserPreference::getManyPrefs($userId, [
                'wms_produk_tab_custom_filters',
                'wms_produk_tab_visible_columns',
                'wms_produk_tab_hidden_gudangs',
                'wms_produk_tab_infinite_scroll',
            ]);
            if (is_array($prefs['wms_produk_tab_custom_filters'] ?? null)) {
                $this->visibleFilters = array_merge($this->visibleFilters, $prefs['wms_produk_tab_custom_filters']);
            }
            if (is_array($prefs['wms_produk_tab_visible_columns'] ?? null)) {
                $this->visibleColumns = array_merge($this->visibleColumns, $prefs['wms_produk_tab_visible_columns']);
            }
            if (is_array($prefs['wms_produk_tab_hidden_gudangs'] ?? null)) {
                $this->hiddenGudangs = $prefs['wms_produk_tab_hidden_gudangs'];
            }
            if (array_key_exists('wms_produk_tab_infinite_scroll', $prefs) && $prefs['wms_produk_tab_infinite_scroll'] !== null) {
                $this->infiniteScroll = (bool) $prefs['wms_produk_tab_infinite_scroll'];
            }
        }
    }

    public function updatedInfiniteScroll(): void
    {
        if ($userId = auth()->id()) {
            UserPreference::setPref($userId, 'wms_produk_tab_infinite_scroll', $this->infiniteScroll);
        }
    }

    public function toggleColumn(string $key): void
    {
        if (array_key_exists($key, $this->visibleColumns)) {
            // Kolom produk wajib tampil
            if ($key === 'produk') {
                return;
            }
            $this->visibleColumns[$key] = ! $this->visibleColumns[$key];
            $this->simpanPreferensiKolom();
        }
    }

    public function showAllColumns(): void
    {
        foreach ($this->visibleColumns as $k => $v) {
            $this->visibleColumns[$k] = true;
        }
        $this->simpanPreferensiKolom();
    }

    public function resetColumns(): void
    {
        $this->visibleColumns = [
            'checkbox' => true,
            'produk' => true,
            'kategori' => false,
            'brand' => false,
            'kompatibilitas' => false,
            'supplier' => false,
            'sku' => true,
            'harga_beli' => false,
            'harga_jual' => true,
            'stok' => true,
            'gudang' => true,
            'reorder' => false,
            'spesifikasi' => false,
            'status' => false,
            'aksi' => true,
        ];
        $this->simpanPreferensiKolom();
    }

    protected function simpanPreferensiKolom(): void
    {
        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'wms_produk_tab_visible_columns', $this->visibleColumns);
        }
    }

    public function toggleHiddenGudang(int $gudangId): void
    {
        if (in_array($gudangId, $this->hiddenGudangs, true)) {
            $this->hiddenGudangs = array_values(array_diff($this->hiddenGudangs, [$gudangId]));
        } else {
            $this->hiddenGudangs[] = $gudangId;
        }
        $this->simpanPreferensiGudang();
    }

    public function showAllGudangs(): void
    {
        $this->hiddenGudangs = [];
        $this->simpanPreferensiGudang();
    }

    protected function simpanPreferensiGudang(): void
    {
        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'wms_produk_tab_hidden_gudangs', $this->hiddenGudangs);
        }
    }

    /**
     * Helper: apakah gudang tertentu ditampilkan di kolom "Gudang & Rak".
     * Kosong = tampilkan semua.
     */
    public function isGudangVisible(int $gudangId): bool
    {
        return ! in_array($gudangId, $this->hiddenGudangs, true);
    }

    public function toggleFilter(string $key): void
    {
        $targetKey = match ($key) {
            'merk_hp' => 'brand_kompatibel',
            'tipe_hp' => 'model_kompatibel',
            default => $key,
        };

        if (array_key_exists($targetKey, $this->visibleFilters)) {
            $this->visibleFilters[$targetKey] = ! $this->visibleFilters[$targetKey];
            if (! $this->visibleFilters[$targetKey]) {
                match ($targetKey) {
                    'kategori' => $this->filterKategoriId = null,
                    'brand' => $this->filterBrandId = null,
                    'kualitas' => $this->filterKualitasId = null,
                    'brand_kompatibel' => $this->filterBrandKompatibel = null,
                    'model_kompatibel' => [
                        $this->filterModelKompatibel = null,
                        $this->filterTipeHpId = null,
                    ],
                    'kondisi' => $this->filterKondisi = null,
                    'satuan' => $this->filterSatuan = null,
                    'abc_class' => $this->filterAbcClass = null,
                    'stok' => [
                        $this->filterHanyaReadyStok = false,
                        $this->filterStokStatus = 'semua',
                    ],
                    'harga' => [
                        $this->filterMinHarga = null,
                        $this->filterMaxHarga = null,
                    ],
                    'status' => $this->filterStatusAktif = 'semua',
                    'tier' => $this->filterTierHarga = 'retail',
                    'supplier' => $this->filterSupplierId = null,
                    default => null,
                };
                $this->resetPage();
            }
            $this->simpanPreferensi();
        }
    }

    public function resetCustomFilters(): void
    {
        $this->visibleFilters = [
            'kategori' => true,
            'brand' => true,
            'kualitas' => false,
            'tipe_hp' => false,
            'brand_kompatibel' => false,
            'model_kompatibel' => false,
            'kondisi' => false,
            'satuan' => false,
            'abc_class' => false,
            'stok' => false,
            'harga' => false,
            'status' => false,
            'tier' => true,
            'supplier' => false,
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
        $this->filterSupplierId = null;
        $this->filterHanyaReadyStok = false;
        $this->filterStokStatus = 'semua';
        $this->filterMinHarga = null;
        $this->filterMaxHarga = null;
        $this->filterStatusAktif = 'semua';
        $this->filterTierHarga = 'retail';
        $this->resetPage();

        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'wms_produk_tab_custom_filters', $this->visibleFilters);
        }
    }

    public function updatedFilterBrandId($value): void
    {
        $this->resetPage();
        if ($this->filterKualitasId) {
            $k = KualitasProduk::find($this->filterKualitasId);
            if ($k && $k->brand_id && $value && (int) $k->brand_id !== (int) $value) {
                $this->filterKualitasId = null;
            }
        }
    }

    public function updatedProdukFormBrandId($value): void
    {
        if (! empty($this->produkForm['kualitas_id'])) {
            $k = KualitasProduk::find($this->produkForm['kualitas_id']);
            if ($k && $k->brand_id && $value && (int) $k->brand_id !== (int) $value) {
                $this->produkForm['kualitas_id'] = null;
            }
        }
    }

    public function updatedProdukFormKualitasId($value): void
    {
        if ($value) {
            $k = KualitasProduk::find($value);
            if ($k && $k->brand_id) {
                $this->produkForm['brand_id'] = $k->brand_id;
            }
        }
    }

    public function updatedEditProdukFormBrandId($value): void
    {
        if (! empty($this->editProdukForm['kualitas_id'])) {
            $k = KualitasProduk::find($this->editProdukForm['kualitas_id']);
            if ($k && $k->brand_id && $value && (int) $k->brand_id !== (int) $value) {
                $this->editProdukForm['kualitas_id'] = null;
            }
        }
    }

    public function updatedEditProdukFormKualitasId($value): void
    {
        if ($value) {
            $k = KualitasProduk::find($value);
            if ($k && $k->brand_id) {
                $this->editProdukForm['brand_id'] = $k->brand_id;
            }
        }
    }

    protected function simpanPreferensi(): void
    {
        $userId = auth()->id();
        if ($userId) {
            UserPreference::setPref($userId, 'wms_produk_tab_custom_filters', $this->visibleFilters);
        }
    }

    /**
     * [T-40] Guard role: super-admin atau owner.
     */
    protected function isSuperAdmin(): bool
    {
        return isSuperAdminOrOwner();
    }

    // Quick action header "+ Tambah Produk" (dari shell WmsDashboard via $dispatch)
    #[On('wms-produk-modal')]
    public function openProdukModal()
    {
        $config = app(KonfigurasiService::class);
        $resellerDef = $config->resellerDefaultPersen();
        $agenDef = $config->agenDefaultPersen();

        $this->produkForm = [
            'nama' => '', 'barcode' => '', 'kategori' => '', 'kategori_id' => null, 'brand_kompatibel' => '', 'model_kompatibel' => '',
            'kondisi' => 'baru', 'berat' => 0, 'harga_beli' => 0, 'harga_jual_retail' => 0,
            'sku' => '', 'gudang_id' => null, 'stok_awal' => 0, 'stok_minimum' => 0,
            'deskripsi' => '',
            // [T-44]
            'brand_id' => null, 'kualitas_id' => null, 'supplier_id' => null, 'satuan_kode' => 'pcs',
            'tipe_hp_ids' => [], 'produk_kompatibel_ids' => [], 'harga_tier' => [
                'retail' => ['nominal_tetap' => 0, 'persen_diskon' => null],
                'reseller' => ['nominal_tetap' => null, 'persen_diskon' => $resellerDef],
                'agen' => ['nominal_tetap' => null, 'persen_diskon' => $agenDef],
            ],
            'harga_tier_tier_id' => null,
            // [HARGA FLEKSIBEL]
            'harga_fleksibel' => false,
            // [F2-3]
            'sn' => false,
            // [HARGA BELI & JUAL DINAMIS]
            'metode_harga_beli' => 'average',
            'margin_persen' => null,
            'hitung_dari_margin' => false,
            'multi_satuan' => [],
            // [MULTI BARCODE & OPSI SKU]
            'barcode_alt_input' => '',
            'barcode_alt_list' => [],
            'opsi_sku' => 'otomatis',
            // [PROCUREMENT: ABC, ROP, Min-Max, JIT]
            'abc_class' => 'B',
            'reorder_point' => null,
            'min_stock' => null,
            'max_stock' => null,
            'is_ondemand' => false,
        ];
        $this->fotoUploads = [];
        $this->fotoKameraUpload = null;
        $this->kompatibelMerekHp = null;
        $this->kompatibelTipeHpId = null;
        $this->kompatibelSelectedTipeHpIds = [];
        $this->searchTipeHpCreate = '';
        $this->showProdukModal = true;
    }

    public function updatedKompatibelMerekHp(): void
    {
        $this->kompatibelTipeHpId = null;
        $this->kompatibelSelectedTipeHpIds = [];
        $this->searchTipeHpCreate = '';
    }

    public function updatedEditKompatibelMerekHp(): void
    {
        $this->editKompatibelTipeHpId = null;
        $this->editKompatibelSelectedTipeHpIds = [];
        $this->searchTipeHpEdit = '';
    }

    public function pilihSemuaTipeHp(string $target = 'create'): void
    {
        $merek = $target === 'edit' ? $this->editKompatibelMerekHp : $this->kompatibelMerekHp;
        $search = $target === 'edit' ? $this->searchTipeHpEdit : $this->searchTipeHpCreate;

        if (empty($merek)) {
            return;
        }

        $query = TipeHp::where('is_active', true)->where('merk', $merek);
        if (! empty($search)) {
            $query->where('model', 'like', '%'.trim($search).'%');
        }

        $ids = $query->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($target === 'edit') {
            $this->editKompatibelSelectedTipeHpIds = array_values(array_unique(array_merge(
                array_map('intval', $this->editKompatibelSelectedTipeHpIds),
                $ids
            )));
        } else {
            $this->kompatibelSelectedTipeHpIds = array_values(array_unique(array_merge(
                array_map('intval', $this->kompatibelSelectedTipeHpIds),
                $ids
            )));
        }
    }

    public function batalPilihSemuaTipeHp(string $target = 'create'): void
    {
        if ($target === 'edit') {
            $this->editKompatibelSelectedTipeHpIds = [];
        } else {
            $this->kompatibelSelectedTipeHpIds = [];
        }
    }

    public function tambahKompatibelKeForm(string $target = 'create'): void
    {
        $selectedIds = $target === 'edit'
            ? $this->editKompatibelSelectedTipeHpIds
            : $this->kompatibelSelectedTipeHpIds;

        // Fallback jika single-select ID diisi
        $singleId = $target === 'edit' ? $this->editKompatibelTipeHpId : $this->kompatibelTipeHpId;
        if (empty($selectedIds) && $singleId) {
            $selectedIds = [$singleId];
        }

        if (empty($selectedIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih satu atau beberapa Tipe HP terlebih dahulu.']);

            return;
        }

        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $current = array_map('intval', (array) ($this->{$formKey}['tipe_hp_ids'] ?? []));

        $addedCount = 0;
        foreach ($selectedIds as $id) {
            $idInt = (int) $id;
            if ($idInt > 0 && ! in_array($idInt, $current, true)) {
                $current[] = $idInt;
                $addedCount++;
            }
        }

        $this->{$formKey}['tipe_hp_ids'] = array_values(array_unique($current));

        // Sinkronkan brand_kompatibel dan model_kompatibel ringkasan
        if (! empty($current)) {
            $allTipes = TipeHp::whereIn('id', $current)->get();
            $merks = $allTipes->pluck('merk')->filter()->unique()->values();
            $models = $allTipes->pluck('model')->filter()->unique()->values();
            $this->{$formKey}['brand_kompatibel'] = $merks->isNotEmpty() ? $merks->implode(', ') : null;
            $this->{$formKey}['model_kompatibel'] = $models->isNotEmpty() ? $models->implode(', ') : null;
        }

        if ($target === 'edit') {
            $this->editKompatibelTipeHpId = null;
            $this->editKompatibelSelectedTipeHpIds = [];
        } else {
            $this->kompatibelTipeHpId = null;
            $this->kompatibelSelectedTipeHpIds = [];
        }

        if ($addedCount > 0) {
            $this->dispatch('alert', ['type' => 'success', 'message' => "{$addedCount} Tipe HP berhasil ditambahkan ke daftar kompatibilitas."]);
        } else {
            $th = TipeHp::find($selectedIds[0] ?? null);
            $label = $th ? "{$th->merk} {$th->model}" : 'Tipe HP';
            $this->dispatch('alert', ['type' => 'warning', 'message' => "{$label} sudah ada di daftar kompatibilitas produk ini."]);
        }
    }

    public function hapusKompatibelDariForm(int $tipeHpId, string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $current = array_map('intval', (array) ($this->{$formKey}['tipe_hp_ids'] ?? []));
        $filtered = array_values(array_filter($current, fn ($id) => (int) $id !== (int) $tipeHpId));
        $this->{$formKey}['tipe_hp_ids'] = $filtered;

        if ($target === 'edit') {
            $this->editKompatibelSelectedTipeHpIds = array_values(array_filter(
                array_map('intval', $this->editKompatibelSelectedTipeHpIds),
                fn ($id) => (int) $id !== (int) $tipeHpId
            ));
        } else {
            $this->kompatibelSelectedTipeHpIds = array_values(array_filter(
                array_map('intval', $this->kompatibelSelectedTipeHpIds),
                fn ($id) => (int) $id !== (int) $tipeHpId
            ));
        }

        if (! empty($filtered)) {
            $allTipes = TipeHp::whereIn('id', $filtered)->get();
            $merks = $allTipes->pluck('merk')->filter()->unique()->values();
            $models = $allTipes->pluck('model')->filter()->unique()->values();
            $this->{$formKey}['brand_kompatibel'] = $merks->isNotEmpty() ? $merks->implode(', ') : null;
            $this->{$formKey}['model_kompatibel'] = $models->isNotEmpty() ? $models->implode(', ') : null;
        } else {
            $this->{$formKey}['brand_kompatibel'] = null;
            $this->{$formKey}['model_kompatibel'] = null;
        }
    }

    public function produkHargaJualBerubah()
    {
        $harga = $this->parseNominal($this->produkForm['harga_jual_retail'] ?? 0);
        // Isi otomatis harga tier retail bila belum di-set manual
        if (! $this->produkForm['harga_tier']['retail']['nominal_tetap']
            && $harga > 0) {
            $this->produkForm['harga_tier']['retail']['nominal_tetap'] = $harga;
        }
    }

    public function updatedProdukFormMarginPersen($value): void
    {
        $margin = is_numeric($value) ? (float) $value : 0;
        $hargaBeli = $this->parseNominal($this->produkForm['harga_beli'] ?? 0);
        if ($hargaBeli > 0 && $margin > 0) {
            $hargaJual = round($hargaBeli * (1 + ($margin / 100)));
            $this->produkForm['harga_jual_retail'] = $hargaJual;
            $this->produkForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
        }
    }

    public function updatedProdukFormHargaBeli($value): void
    {
        $hargaBeli = $this->parseNominal($value);
        if (! empty($this->produkForm['hitung_dari_margin']) && ! empty($this->produkForm['margin_persen'])) {
            $margin = (float) $this->produkForm['margin_persen'];
            $hargaJual = round($hargaBeli * (1 + ($margin / 100)));
            $this->produkForm['harga_jual_retail'] = $hargaJual;
            $this->produkForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
        } elseif ($hargaBeli > 0 && ! empty($this->produkForm['harga_jual_retail'])) {
            $hargaJual = $this->parseNominal($this->produkForm['harga_jual_retail']);
            if ($hargaJual >= $hargaBeli) {
                $this->produkForm['margin_persen'] = round((($hargaJual - $hargaBeli) / $hargaBeli) * 100, 2);
            }
        }
        $this->hitungKonversiMultiSatuan('create');
    }

    public function updatedProdukFormHitungDariMargin($value): void
    {
        if ($value && ! empty($this->produkForm['margin_persen'])) {
            $this->updatedProdukFormMarginPersen($this->produkForm['margin_persen']);
        }
    }

    public function syncTierHargaDariRetail(string $mode = 'create'): void
    {
        $formKey = $mode === 'create' ? 'produkForm' : 'editProdukForm';
        $retail = (float) $this->parseNominal($this->{$formKey}['harga_jual_retail'] ?? 0);
        $this->{$formKey}['harga_tier']['retail']['nominal_tetap'] = $retail;

        $config = app(KonfigurasiService::class);
        $defaultPersen = [
            'reseller' => $config->resellerDefaultPersen(),
            'agen' => $config->agenDefaultPersen(),
        ];

        foreach (['reseller', 'agen'] as $tipe) {
            $persen = $this->{$formKey}['harga_tier'][$tipe]['persen_diskon'] ?? null;
            $nominal = $this->{$formKey}['harga_tier'][$tipe]['nominal_tetap'] ?? null;

            if ($persen !== null && $persen !== '') {
                $p = (float) $persen;
                $this->{$formKey}['harga_tier'][$tipe]['nominal_tetap'] = $retail > 0 ? max(0, round($retail * (1 - ($p / 100)))) : 0;
            } elseif ($nominal !== null && $nominal !== '') {
                $nom = (float) $this->parseNominal($nominal);
                if ($retail > 0) {
                    $this->{$formKey}['harga_tier'][$tipe]['persen_diskon'] = round((($retail - $nom) / $retail) * 100, 2);
                }
            } else {
                $defP = $defaultPersen[$tipe] ?? 0;
                $this->{$formKey}['harga_tier'][$tipe]['persen_diskon'] = $defP;
                $this->{$formKey}['harga_tier'][$tipe]['nominal_tetap'] = $retail > 0 ? max(0, round($retail * (1 - ($defP / 100)))) : 0;
            }
        }
    }

    public function syncBiDirectionalHargaTier(string $mode, string $tipe, string $field, mixed $val): void
    {
        $formKey = $mode === 'create' ? 'produkForm' : 'editProdukForm';
        $retail = (float) $this->parseNominal($this->{$formKey}['harga_jual_retail'] ?? 0);

        if ($field === 'nominal_tetap') {
            $nom = (float) $this->parseNominal($val);
            $this->{$formKey}['harga_tier'][$tipe]['nominal_tetap'] = $nom;
            if ($retail > 0) {
                $this->{$formKey}['harga_tier'][$tipe]['persen_diskon'] = round((($retail - $nom) / $retail) * 100, 2);
            }
        } elseif ($field === 'persen_diskon') {
            $persen = is_numeric($val) ? (float) $val : 0;
            $this->{$formKey}['harga_tier'][$tipe]['persen_diskon'] = $persen;
            if ($retail > 0) {
                $this->{$formKey}['harga_tier'][$tipe]['nominal_tetap'] = max(0, round($retail * (1 - ($persen / 100))));
            }
        }
    }

    public function updated($property, $value): void
    {
        if (preg_match('/^(produkForm|editProdukForm)\.harga_tier\.(reseller|agen)\.(nominal_tetap|persen_diskon)$/', $property, $matches)) {
            $mode = $matches[1] === 'produkForm' ? 'create' : 'edit';
            $tipe = $matches[2];
            $field = $matches[3];
            $this->syncBiDirectionalHargaTier($mode, $tipe, $field, $value);
        }
    }

    public function updatedProdukFormHargaJualRetail($value): void
    {
        $hargaJual = $this->parseNominal($value);
        $this->produkForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
        $hargaBeli = $this->parseNominal($this->produkForm['harga_beli'] ?? 0);
        if ($hargaBeli > 0 && empty($this->produkForm['hitung_dari_margin'])) {
            $this->produkForm['margin_persen'] = round((($hargaJual - $hargaBeli) / $hargaBeli) * 100, 2);
        }
        $this->syncTierHargaDariRetail('create');
        $this->hitungKonversiMultiSatuan('create');
    }

    public function updatedEditProdukFormMarginPersen($value): void
    {
        $margin = is_numeric($value) ? (float) $value : 0;
        $hargaBeli = $this->parseNominal($this->editProdukForm['harga_beli'] ?? 0);
        if ($hargaBeli > 0 && $margin > 0) {
            $hargaJual = round($hargaBeli * (1 + ($margin / 100)));
            $this->editProdukForm['harga_jual_retail'] = $hargaJual;
            $this->editProdukForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
            $this->syncTierHargaDariRetail('edit');
            $this->hitungKonversiMultiSatuan('edit');
        }
    }

    public function updatedEditProdukFormHargaBeli($value): void
    {
        $hargaBeli = $this->parseNominal($value);
        if (! empty($this->editProdukForm['hitung_dari_margin']) && ! empty($this->editProdukForm['margin_persen'])) {
            $margin = (float) $this->editProdukForm['margin_persen'];
            $hargaJual = round($hargaBeli * (1 + ($margin / 100)));
            $this->editProdukForm['harga_jual_retail'] = $hargaJual;
            $this->editProdukForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
        } elseif ($hargaBeli > 0 && ! empty($this->editProdukForm['harga_jual_retail'])) {
            $hargaJual = $this->parseNominal($this->editProdukForm['harga_jual_retail']);
            if ($hargaJual >= $hargaBeli) {
                $this->editProdukForm['margin_persen'] = round((($hargaJual - $hargaBeli) / $hargaBeli) * 100, 2);
            }
        }
        $this->hitungKonversiMultiSatuan('edit');
    }

    public function updatedEditProdukFormHitungDariMargin($value): void
    {
        if ($value && ! empty($this->editProdukForm['margin_persen'])) {
            $this->updatedEditProdukFormMarginPersen($this->editProdukForm['margin_persen']);
        }
    }

    public function updatedEditProdukFormHargaJualRetail($value): void
    {
        $hargaJual = $this->parseNominal($value);
        $this->editProdukForm['harga_tier']['retail']['nominal_tetap'] = $hargaJual;
        $hargaBeli = $this->parseNominal($this->editProdukForm['harga_beli'] ?? 0);
        if ($hargaBeli > 0 && empty($this->editProdukForm['hitung_dari_margin'])) {
            $this->editProdukForm['margin_persen'] = round((($hargaJual - $hargaBeli) / $hargaBeli) * 100, 2);
        }
        $this->syncTierHargaDariRetail('edit');
        $this->hitungKonversiMultiSatuan('edit');
    }

    public function getMarginGuardCreateProperty(): array
    {
        $beli = (float) $this->parseNominal($this->produkForm['harga_beli'] ?? 0);
        $jual = (float) $this->parseNominal($this->produkForm['harga_jual_retail'] ?? 0);
        $kategori = $this->produkForm['kategori'] ?? null;

        return app(MarginGuardService::class)->evaluasiHarga($beli, $jual, $kategori);
    }

    public function getMarginGuardEditProperty(): array
    {
        $beli = (float) $this->parseNominal($this->editProdukForm['harga_beli'] ?? 0);
        $jual = (float) $this->parseNominal($this->editProdukForm['harga_jual_retail'] ?? 0);
        $kategori = $this->editProdukForm['kategori'] ?? null;

        return app(MarginGuardService::class)->evaluasiHarga($beli, $jual, $kategori);
    }

    public function updatedProdukFormOpsiSku($val): void
    {
        if ($val === 'barcode') {
            $this->produkForm['sku'] = $this->produkForm['barcode'] ?? '';
        } elseif ($val === 'otomatis') {
            $this->produkForm['sku'] = '';
        }
    }

    public function updatedProdukFormBarcode($val): void
    {
        if (($this->produkForm['opsi_sku'] ?? '') === 'barcode') {
            $this->produkForm['sku'] = trim((string) $val);
        }
    }

    public function updatedEditProdukFormOpsiSku($val): void
    {
        if ($val === 'barcode') {
            $this->editProdukForm['sku'] = $this->editProdukForm['barcode'] ?? '';
        } elseif ($val === 'otomatis') {
            $this->editProdukForm['sku'] = '';
        }
    }

    public function updatedEditProdukFormBarcode($val): void
    {
        if (($this->editProdukForm['opsi_sku'] ?? '') === 'barcode') {
            $this->editProdukForm['sku'] = trim((string) $val);
        }
    }

    public function tambahBarcodeAltField(string $formType = 'tambah'): void
    {
        if ($formType === 'tambah') {
            if (! isset($this->produkForm['barcode_alt_list']) || ! is_array($this->produkForm['barcode_alt_list'])) {
                $this->produkForm['barcode_alt_list'] = [];
            }
            $this->produkForm['barcode_alt_list'][] = '';
        } else {
            if (! isset($this->editProdukForm['barcode_alt_list']) || ! is_array($this->editProdukForm['barcode_alt_list'])) {
                $this->editProdukForm['barcode_alt_list'] = [];
            }
            $this->editProdukForm['barcode_alt_list'][] = '';
        }
    }

    public function hapusBarcodeAltField(int $index, string $formType = 'tambah'): void
    {
        if ($formType === 'tambah') {
            if (isset($this->produkForm['barcode_alt_list'][$index])) {
                unset($this->produkForm['barcode_alt_list'][$index]);
                $this->produkForm['barcode_alt_list'] = array_values($this->produkForm['barcode_alt_list']);
            }
        } else {
            if (isset($this->editProdukForm['barcode_alt_list'][$index])) {
                unset($this->editProdukForm['barcode_alt_list'][$index]);
                $this->editProdukForm['barcode_alt_list'] = array_values($this->editProdukForm['barcode_alt_list']);
            }
        }
    }

    public function tambahBarcodeAltDariScan(string $formType = 'edit', ?string $code = null): void
    {
        $raw = $code !== null
            ? $code
            : ($formType === 'tambah' ? $this->scanBarcodeAltInput : $this->scanBarcodeAltEdit);

        $clean = app(ScanResolverService::class)->bersihkanBarcode((string) $raw);
        if (empty($clean)) {
            return;
        }

        $formKey = $formType === 'tambah' ? 'produkForm' : 'editProdukForm';
        if (! isset($this->{$formKey}['barcode_alt_list']) || ! is_array($this->{$formKey}['barcode_alt_list'])) {
            $this->{$formKey}['barcode_alt_list'] = [];
        }

        $currentList = (array) $this->{$formKey}['barcode_alt_list'];

        // Cek 1: Apakah sama dengan barcode utama produk
        $mainBarcode = trim((string) ($this->{$formKey}['barcode'] ?? ''));
        if (! empty($mainBarcode) && strcasecmp($mainBarcode, $clean) === 0) {
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Kode '{$clean}' sudah menjadi Barcode Utama produk ini.",
            ]);
            $this->resetScanBarcodeAltInput($formType);

            return;
        }

        // Cek 2: Apakah sudah ada di list barcode_alt
        foreach ($currentList as $existing) {
            if (strcasecmp(trim((string) $existing), $clean) === 0) {
                $this->dispatch('alert', [
                    'type' => 'info',
                    'message' => "Barcode '{$clean}' sudah terdaftar dalam daftar barcode tambahan produk ini.",
                ]);
                $this->resetScanBarcodeAltInput($formType);

                return;
            }
        }

        $currentList[] = $clean;
        $this->{$formKey}['barcode_alt_list'] = array_values($currentList);

        $this->resetScanBarcodeAltInput($formType);
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Barcode '{$clean}' berhasil ditambahkan ke multi-barcode.",
        ]);
        $this->dispatch('barcode-alt-added', ['barcode' => $clean, 'formType' => $formType]);
    }

    protected function resetScanBarcodeAltInput(string $formType): void
    {
        if ($formType === 'tambah') {
            $this->scanBarcodeAltInput = '';
        } else {
            $this->scanBarcodeAltEdit = '';
        }
    }

    public function terapkanRekomendasiMargin(string $mode = 'create'): void
    {
        if (! isSuperAdminOrOwner() && ! $this->boleh('wms.create', 'Anda tidak memiliki izin mengubah harga produk.')) {
            return;
        }

        $formKey = $mode === 'create' ? 'produkForm' : 'editProdukForm';
        $eval = $mode === 'create' ? $this->marginGuardCreate : $this->marginGuardEdit;
        $rekomendasi = $eval['rekomendasi_harga'] ?? 0;

        if ($rekomendasi > 0) {
            $this->{$formKey}['harga_jual_retail'] = $rekomendasi;
            $this->{$formKey}['harga_tier']['retail']['nominal_tetap'] = $rekomendasi;
            $beli = (float) $this->parseNominal($this->{$formKey}['harga_beli'] ?? 0);
            if ($beli > 0) {
                $this->{$formKey}['margin_persen'] = round((($rekomendasi - $beli) / $beli) * 100, 2);
            }
            $this->syncTierHargaDariRetail($mode);
            $this->hitungKonversiMultiSatuan($mode);
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => 'Harga jual retail disesuaikan ke rekomendasi aman: Rp '.number_format($rekomendasi, 0, ',', '.'),
            ]);
        }
    }

    /** Antrekan foto hasil upload lokal ke cloud segera setelah produk disimpan. */
    private function flushMediaUploadKeCloud(): void
    {
        if (! config('sync.enabled') || config('sync.node_role') !== 'primary_store') {
            return;
        }

        try {
            Artisan::call('sync:media-upload', ['--limit' => 20]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengantrekan upload media: '.$e->getMessage());
        }
    }

    public function simpanProduk()
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin menambah produk.')) {
            return;
        }

        $this->produkForm['harga_beli'] = $this->parseNominal($this->produkForm['harga_beli'] ?? 0);
        $this->produkForm['harga_jual_retail'] = $this->parseNominal($this->produkForm['harga_jual_retail'] ?? 0);
        $this->syncTierHargaDariRetail('create');

        // [MARGIN GUARD] Proteksi harga jual di bawah HPP modal saat pembuatan produk manual
        $hargaBeliAwal = (float) $this->produkForm['harga_beli'];
        $hargaJualAwal = (float) $this->produkForm['harga_jual_retail'];
        if ($hargaBeliAwal > 0 && $hargaJualAwal <= $hargaBeliAwal) {
            $marginGuard = app(MarginGuardService::class);
            $rekomendasi = $marginGuard->hitungHargaAman($hargaBeliAwal, $this->produkForm['kategori'] ?? null);
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => sprintf(
                    'Harga jual (Rp %s) tidak boleh lebih rendah atau sama dengan HPP modal (Rp %s). Toko pasti rugi langsung! Rekomendasi aman: Rp %s.',
                    number_format($hargaJualAwal, 0, ',', '.'),
                    number_format($hargaBeliAwal, 0, ',', '.'),
                    number_format($rekomendasi, 0, ',', '.')
                ),
            ]);

            return;
        }

        if (isset($this->produkForm['harga_tier'])) {
            foreach ($this->produkForm['harga_tier'] as $k => $tier) {
                if (isset($tier['nominal_tetap']) && $tier['nominal_tetap'] !== '' && $tier['nominal_tetap'] !== null) {
                    $this->produkForm['harga_tier'][$k]['nominal_tetap'] = $this->parseNominal($tier['nominal_tetap']);
                }
            }
        }

        // Normalisasi barcode/SKU kosong supaya aturan unique tidak mengecek string kosong.
        $barcodeForm = trim((string) ($this->produkForm['barcode'] ?? ''));
        $this->produkForm['barcode'] = $barcodeForm !== '' ? $barcodeForm : null;
        if (($this->produkForm['opsi_sku'] ?? '') === 'barcode') {
            $this->produkForm['sku'] = $this->produkForm['barcode'];
        } elseif (($this->produkForm['opsi_sku'] ?? 'otomatis') === 'otomatis') {
            $this->produkForm['sku'] = null;
        }

        $this->validate([
            'produkForm.nama' => 'required|string',
            'produkForm.ikon' => 'nullable|string|max:32',
            'produkForm.barcode' => 'nullable|string|max:50|unique:produk,barcode',
            'produkForm.satuan_kode' => 'required|exists:satuan_unit,kode',
            'produkForm.harga_beli' => 'required|numeric|min:0',
            'produkForm.harga_jual_retail' => 'required|numeric|min:0',
            'fotoUploads.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,heic,heif,bmp|max:20480',
            // [T-44] minimal 1 harga tier (retail wajib isi)
            'produkForm.harga_tier.retail.nominal_tetap' => 'nullable|numeric|min:0',
            // [HARGA FLEKSIBEL]
            'produkForm.harga_fleksibel' => 'boolean',
            // [F2-3]
            'produkForm.sn' => 'boolean',
        ], [
            'produkForm.barcode.unique' => 'Barcode sudah digunakan produk lain. Kosongkan atau gunakan barcode berbeda.',
            'produkForm.barcode.max' => 'Barcode maksimal 50 karakter.',
        ]);

        // [T-44] minimal 1 harga tier: retail (fallback ke harga_jual) atau salah satu tipe lain
        $adaHargaTier = collect($this->produkForm['harga_tier'])
            ->contains(fn ($t) => ($t['nominal_tetap'] ?? null) !== null || ($t['persen_diskon'] ?? null) !== null);
        if (! $adaHargaTier) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Minimal 1 harga tier wajib diisi (retail / reseller / agen)']);

            return;
        }

        // [T-40] Stok awal (pembelian manual) hanya boleh diinput super-admin —
        // stok masuk wajib via PO Supplier utk role lain.
        if (! $this->isSuperAdmin() && ((int) $this->produkForm['stok_awal'] > 0 || $this->produkForm['gudang_id'])) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Stok masuk hanya via PO Supplier — stok awal hanya boleh diatur super-admin']);

            return;
        }

        // [HARGA FLEKSIBEL] Guard: hanya superadmin boleh set harga_fleksibel = true
        if ((bool) $this->produkForm['harga_fleksibel'] && ! auth()->user()?->hasPermissionTo('atur-harga-fleksibel')) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya superadmin yang boleh mengaktifkan harga fleksibel']);

            return;
        }

        // [F2-3] Produk SN: stok awal tanpa input SN tidak diizinkan — stok masuk
        // wajib lewat modal "+ Stok" (form-nya menyediakan input SN bila sn=true).
        if ((bool) $this->produkForm['sn'] && (int) $this->produkForm['stok_awal'] > 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk SN — kosongkan stok awal, lalu tambah stok via "+ Stok" (wajib isi nomor seri)']);

            return;
        }

        // Proses foto terkompresi WebP
        $fotoList = [];
        if (! empty($this->fotoUploads)) {
            $imgService = app(ProductImageService::class);
            $sku = (string) ($this->produkForm['sku'] ?? '');
            foreach ($this->fotoUploads as $idx => $file) {
                $saved = $imgService->prosesKeHost($file, $sku, $idx + 1);
                $saved['is_primary'] = ($idx === 0);
                $fotoList[] = $saved;
            }
        }

        // Pastikan harga tier retail selalu sinkron dengan harga jual retail
        $this->produkForm['harga_tier']['retail']['nominal_tetap'] = (float) $this->produkForm['harga_jual_retail'];

        // Pastikan brand & model kompatibel sinkron dari seluruh Tipe HP yang dipilih
        $this->produkForm['tipe_hp_ids'] = array_values(array_unique(array_map('intval', (array) ($this->produkForm['tipe_hp_ids'] ?? []))));
        if (! empty($this->produkForm['tipe_hp_ids'])) {
            $allTipes = TipeHp::whereIn('id', $this->produkForm['tipe_hp_ids'])->get();
            $merks = $allTipes->pluck('merk')->filter()->unique()->values();
            $models = $allTipes->pluck('model')->filter()->unique()->values();
            $this->produkForm['brand_kompatibel'] = $merks->isNotEmpty() ? $merks->implode(', ') : null;
            $this->produkForm['model_kompatibel'] = $models->isNotEmpty() ? $models->implode(', ') : null;
        } else {
            $this->produkForm['brand_kompatibel'] = null;
            $this->produkForm['model_kompatibel'] = null;
        }

        $scanResolver = app(ScanResolverService::class);

        $barcodeToCheck = ! empty($this->produkForm['barcode']) ? $scanResolver->bersihkanBarcode((string) $this->produkForm['barcode']) : '';
        if (! empty($barcodeToCheck)) {
            $variantConflict = SkuVariant::where('barcode', $barcodeToCheck)->exists();
            if ($variantConflict) {
                $this->addError('produkForm.barcode', 'Barcode ini sudah digunakan oleh varian produk lain.');

                return;
            }
        }

        $minStokVal = ! empty($this->produkForm['min_stock']) ? (int) $this->produkForm['min_stock'] : (int) $this->produkForm['stok_minimum'];

        if (! empty($this->produkForm['multi_satuan'])) {
            foreach ($this->produkForm['multi_satuan'] as $k => $ms) {
                if (isset($ms['harga_jual']) && $ms['harga_jual'] !== '' && $ms['harga_jual'] !== null) {
                    $this->produkForm['multi_satuan'][$k]['harga_jual'] = $this->parseNominal($ms['harga_jual']);
                }
                if (isset($ms['harga_beli']) && $ms['harga_beli'] !== '' && $ms['harga_beli'] !== null) {
                    $this->produkForm['multi_satuan'][$k]['harga_beli'] = $this->parseNominal($ms['harga_beli']);
                }
            }
        }

        $altList = [];
        if (! empty($this->produkForm['barcode_alt_list']) && is_array($this->produkForm['barcode_alt_list'])) {
            $altList = array_values(array_unique(array_filter(array_map(fn ($b) => $scanResolver->bersihkanBarcode((string) $b), $this->produkForm['barcode_alt_list']))));
        } elseif (! empty($this->produkForm['barcode_alt_input'])) {
            $raws = preg_split('/[,;\n]+/', (string) $this->produkForm['barcode_alt_input']);
            $altList = array_values(array_unique(array_filter(array_map(fn ($b) => $scanResolver->bersihkanBarcode((string) $b), $raws))));
        }

        try {
            $produk = app(ProdukService::class)->buatProduk(
                nama: $this->produkForm['nama'],
                kategori: $this->produkForm['kategori'] ?: 'Umum',
                brand: $this->produkForm['brand_kompatibel'] ?: null,
                model: $this->produkForm['model_kompatibel'] ?: null,
                kondisi: $this->produkForm['kondisi'],
                hargaBeli: (float) $this->produkForm['harga_beli'],
                hargaJual: (float) $this->produkForm['harga_jual_retail'],
                sku: $this->produkForm['sku'] ?: null,
                gudangId: $this->produkForm['gudang_id'] ?: null,
                stokAwal: (int) $this->produkForm['stok_awal'],
                stokMinimum: $minStokVal,
                userId: auth()->id(),
                brandId: $this->produkForm['brand_id'] ?: null,
                kualitasId: $this->produkForm['kualitas_id'] ?: null,
                satuanKode: $this->produkForm['satuan_kode'],
                tipeHpIds: $this->produkForm['tipe_hp_ids'] ?: [],
                hargaTier: $this->produkForm['harga_tier'],
                hargaFleksibel: (bool) $this->produkForm['harga_fleksibel'],
                sn: (bool) $this->produkForm['sn'], // [F2-3]
                kategoriId: $this->produkForm['kategori_id'] ?: null,
                foto: $fotoList,
                deskripsi: $this->produkForm['deskripsi'] ?: null,
                produkKompatibelIds: $this->produkForm['produk_kompatibel_ids'] ?: [],
                abcClass: $this->produkForm['abc_class'] ?? 'B',
                reorderPoint: ! empty($this->produkForm['reorder_point']) ? (int) $this->produkForm['reorder_point'] : null,
                minStock: ! empty($this->produkForm['min_stock']) ? (int) $this->produkForm['min_stock'] : null,
                maxStock: ! empty($this->produkForm['max_stock']) ? (int) $this->produkForm['max_stock'] : null,
                isOndemand: (bool) ($this->produkForm['is_ondemand'] ?? false),
                barcode: ! empty($this->produkForm['barcode']) ? $scanResolver->bersihkanBarcode((string) $this->produkForm['barcode']) : null,
                metodeHargaBeli: $this->produkForm['metode_harga_beli'] ?? 'average',
                marginPersen: ! empty($this->produkForm['margin_persen']) ? (float) $this->produkForm['margin_persen'] : null,
                rakId: ! empty($this->produkForm['rak_id']) ? (int) $this->produkForm['rak_id'] : null,
                multiSatuan: $this->produkForm['multi_satuan'] ?? [],
                supplierId: ! empty($this->produkForm['supplier_id']) ? (int) $this->produkForm['supplier_id'] : null,
                barcodeAlt: $altList,
                opsiSku: $this->produkForm['opsi_sku'] ?? 'otomatis',
                ikon: $this->produkForm['ikon'] ?? null,
                berat: ! empty($this->produkForm['berat']) ? (float) $this->produkForm['berat'] : 0
            );
            $this->simpanVariants($produk, $this->produkForm['variants'] ?? []);

            $this->showProdukModal = false;
            $this->fotoUploads = [];
            $this->fotoKameraUpload = null;
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => 'Produk tersimpan'.((int) $this->produkForm['stok_awal'] > 0 ? ' + jurnal pembelian dibuat' : ''),
            ]);
            $this->flushMediaUploadKeCloud();
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function openEditProdukModal(int $produkId)
    {
        $p = Produk::with(['brand', 'kualitas', 'tipeHps', 'produkKompatibel', 'hargaTier', 'skuVariants', 'satuanKonversi'])->findOrFail($produkId);
        $this->editProdukId = $p->id;

        $tierMap = [
            'retail' => ['nominal_tetap' => (float) $p->harga_jual_retail, 'persen_diskon' => null],
            'reseller' => ['nominal_tetap' => null, 'persen_diskon' => null],
            'agen' => ['nominal_tetap' => null, 'persen_diskon' => null],
        ];
        foreach ($p->hargaTier as $ht) {
            if ($ht->tipe_konsumen && isset($tierMap[$ht->tipe_konsumen])) {
                $tierMap[$ht->tipe_konsumen] = [
                    'nominal_tetap' => $ht->nominal_tetap ? (float) $ht->nominal_tetap : null,
                    'persen_diskon' => $ht->persen_diskon ? (float) $ht->persen_diskon : null,
                ];
            }
        }

        $config = app(KonfigurasiService::class);
        $resellerDef = $config->resellerDefaultPersen();
        $agenDef = $config->agenDefaultPersen();
        $retailHarga = (float) $p->harga_jual_retail;

        foreach (['reseller' => $resellerDef, 'agen' => $agenDef] as $t => $defP) {
            if ($tierMap[$t]['persen_diskon'] === null && $tierMap[$t]['nominal_tetap'] === null) {
                $tierMap[$t]['persen_diskon'] = $defP;
                $tierMap[$t]['nominal_tetap'] = $retailHarga > 0 ? max(0, round($retailHarga * (1 - ($defP / 100)))) : 0;
            } elseif ($tierMap[$t]['persen_diskon'] !== null && $tierMap[$t]['nominal_tetap'] === null) {
                $tierMap[$t]['nominal_tetap'] = $retailHarga > 0 ? max(0, round($retailHarga * (1 - ($tierMap[$t]['persen_diskon'] / 100)))) : 0;
            } elseif ($tierMap[$t]['nominal_tetap'] !== null && $tierMap[$t]['persen_diskon'] === null && $retailHarga > 0) {
                $tierMap[$t]['persen_diskon'] = round((($retailHarga - $tierMap[$t]['nominal_tetap']) / $retailHarga) * 100, 2);
            }
        }

        $existingCodes = SatuanUnit::pluck('kode')->map(fn ($k) => strtolower($k))->all();

        $tipeHpIds = $p->tipeHps->pluck('id')->all();

        // Resolusi otomatis / migrasi legacy hanya jika relasi pivot tipeHps masih kosong
        if (empty($tipeHpIds)) {
            if (is_array($p->kompatibilitas_hp) && ! empty($p->kompatibilitas_hp)) {
                foreach ($p->kompatibilitas_hp as $kh) {
                    if (is_array($kh) && ! empty($kh['model'])) {
                        $m = trim((string) ($kh['merk'] ?? $p->brand_kompatibel ?? 'Universal'));
                        $mod = trim((string) $kh['model']);
                        $alias = trim((string) ($kh['kode_produk'] ?? ''));

                        // Cek existing alias / model di TipeHp agar tidak membuat dobel record
                        $matched = TipeHp::where(function ($q) use ($m, $mod, $alias) {
                            $q->where(function ($sub) use ($m, $mod) {
                                $sub->where('merk', $m)->where('model', $mod);
                            });
                            if ($alias !== '') {
                                $q->orWhere('kode_produk', $alias);
                            }
                            $q->orWhere('model', $mod)
                                ->orWhere('nama', $mod);
                        })->first();

                        if (! $matched) {
                            $matched = TipeHp::create([
                                'merk' => $m,
                                'model' => $mod,
                                'kode_produk' => $alias ?: null,
                                'nama' => $m.' '.$mod.($alias ? " ({$alias})" : ''),
                                'is_active' => true,
                            ]);
                        }
                        $tipeHpIds[] = $matched->id;
                    }
                }
            }

            // Resolusi otomatis dari brand_kompatibel & model_kompatibel (comma-separated string)
            if (empty($tipeHpIds) && ! empty($p->model_kompatibel)) {
                $m = trim((string) ($p->brand_kompatibel ?: 'Universal'));
                $brandParts = preg_split('/[,;\/]+/', $m);
                $primaryBrand = trim($brandParts[0] ?? 'Universal') ?: 'Universal';
                $models = preg_split('/[,;\/]+/', (string) $p->model_kompatibel);
                foreach ($models as $mod) {
                    $mod = trim($mod);
                    if ($mod !== '') {
                        $matched = TipeHp::where(function ($q) use ($primaryBrand, $mod) {
                            $q->where(function ($sub) use ($primaryBrand, $mod) {
                                $sub->where('merk', $primaryBrand)->where('model', $mod);
                            })
                                ->orWhere('kode_produk', $mod)
                                ->orWhere('model', $mod)
                                ->orWhere('nama', $mod);
                        })->first();

                        if (! $matched) {
                            $matched = TipeHp::create([
                                'merk' => $primaryBrand,
                                'model' => $mod,
                                'nama' => $primaryBrand.' '.$mod,
                                'is_active' => true,
                            ]);
                        }
                        $tipeHpIds[] = $matched->id;
                    }
                }
            }

            if (! empty($tipeHpIds)) {
                $p->tipeHps()->syncWithoutDetaching($tipeHpIds);
            }
        }

        $tipeHpIds = array_values(array_unique(array_map('intval', $tipeHpIds)));

        if (! empty($tipeHpIds)) {
            $allLoadedTipes = TipeHp::whereIn('id', $tipeHpIds)->get();
            $merks = $allLoadedTipes->pluck('merk')->filter()->unique()->values();
            $models = $allLoadedTipes->pluck('model')->filter()->unique()->values();
            $formBrand = $merks->isNotEmpty() ? $merks->implode(', ') : $p->brand_kompatibel;
            $formModel = $models->isNotEmpty() ? $models->implode(', ') : $p->model_kompatibel;
        } else {
            $formBrand = null;
            $formModel = null;
        }

        $defaultMerekHp = null;
        if (! empty($tipeHpIds)) {
            $defaultMerekHp = TipeHp::whereIn('id', $tipeHpIds)->value('merk');
        }
        $this->editKompatibelMerekHp = $defaultMerekHp ?: ($p->brand_kompatibel ?: null);
        $this->editKompatibelTipeHpId = null;
        $this->editKompatibelSelectedTipeHpIds = [];
        $this->searchTipeHpEdit = '';

        $altBarcodes = [];
        if ($p->barcodes && $p->barcodes->count() > 1) {
            $altBarcodes = $p->barcodes->sortBy('urutan')->skip(1)->pluck('barcode')->filter()->values()->all();
        } elseif (is_array($p->barcode_alt) && ! empty($p->barcode_alt)) {
            $altBarcodes = array_values(array_filter($p->barcode_alt));
        } elseif (! empty($p->barcode_alt_string)) {
            $altBarcodes = array_values(array_filter(array_map('trim', explode(',', $p->barcode_alt_string))));
        }

        $this->editProdukForm = [
            'nama' => $p->nama,
            'ikon' => $p->ikon ?? '',
            'sku' => $p->skuVariants->first()?->sku ?? '',
            'barcode' => $p->barcode ?? '',
            'kategori' => $p->kategori,
            'kategori_id' => $p->kategori_id,
            'brand_kompatibel' => $formBrand,
            'model_kompatibel' => $formModel,
            'kondisi' => $p->kondisi,
            'satuan_kode' => $p->satuan ?: 'pcs',
            'berat' => (float) ($p->berat ?? 0),
            'harga_beli' => (float) $p->harga_beli,
            'harga_jual_retail' => (float) $p->harga_jual_retail,
            'variants' => $p->skuVariants->map(function ($v) {
                return [
                    'id' => $v->id,
                    'nama_varian' => $v->nama_varian ?? '',
                    'sku' => $v->sku ?? '',
                    'barcode' => $v->barcode ?? '',
                    'atribut' => is_array($v->atribut)
                        ? collect($v->atribut)->map(fn ($val, $key) => $key.'='.$val)->implode('; ')
                        : (string) ($v->atribut ?? ''),
                    'harga_beli' => $v->harga_beli !== null ? (float) $v->harga_beli : 0,
                    'harga_jual_retail' => $v->harga_jual_retail !== null ? (float) $v->harga_jual_retail : 0,
                    'is_active' => (bool) $v->is_active,
                ];
            })->all(),
            'brand_id' => $p->brand_id,
            'kualitas_id' => $p->kualitas_id,
            'supplier_id' => $p->supplier_id,
            'tipe_hp_ids' => $tipeHpIds,
            'produk_kompatibel_ids' => $p->produkKompatibel->pluck('id')->all(),
            'harga_tier' => $tierMap,
            'harga_fleksibel' => (bool) $p->harga_fleksibel,
            'sn' => (bool) $p->sn,
            'metode_harga_beli' => $p->metode_harga_beli ?? 'manual',
            'margin_persen' => $p->margin_persen !== null ? (float) $p->margin_persen : null,
            'hitung_dari_margin' => $p->margin_persen !== null && (float) $p->margin_persen > 0,
            'multi_satuan' => $p->satuanKonversi->map(function ($sk) use ($existingCodes, $p) {
                $faktor = (float) $sk->faktor_konversi > 0 ? (float) $sk->faktor_konversi : 1.0;
                $hargaRetail = (float) $p->harga_jual_retail;
                $hargaKotorAuto = round($faktor * $hargaRetail);
                $isManual = ($sk->harga_jual !== null && (float) $sk->harga_jual > 0 && abs((float) $sk->harga_jual - $hargaKotorAuto) > 0.01);
                $diskonPersen = 0.0;
                if (! $isManual && $hargaKotorAuto > 0 && $sk->harga_jual !== null && (float) $sk->harga_jual < $hargaKotorAuto) {
                    $diskonPersen = round((($hargaKotorAuto - (float) $sk->harga_jual) / $hargaKotorAuto) * 100, 1);
                }

                return [
                    'id' => $sk->id,
                    'satuan_kode' => $sk->satuan_kode,
                    'satuan_asal' => $sk->satuan_asal,
                    'pengali' => (float) $sk->pengali + 0,
                    'faktor_konversi' => $faktor + 0,
                    'mode_harga' => $isManual ? 'manual' : 'auto',
                    'diskon_persen' => $diskonPersen,
                    'harga_beli' => $sk->harga_beli !== null ? (float) $sk->harga_beli : null,
                    'harga_jual' => $sk->harga_jual !== null ? (float) $sk->harga_jual : null,
                    'barcode' => $sk->barcode ?? '',
                    'is_satuan_beli' => (bool) $sk->is_satuan_beli,
                    'is_satuan_jual' => (bool) $sk->is_satuan_jual,
                    'is_custom' => ! in_array(strtolower($sk->satuan_kode), $existingCodes, true),
                ];
            })->toArray(),
            'deskripsi' => $p->deskripsi ?? '',
            // [MULTI BARCODE & OPSI SKU]
            'barcode_alt_input' => implode(', ', $altBarcodes),
            'barcode_alt_list' => $altBarcodes,
            'opsi_sku' => (! empty($p->barcode) && ($p->skuVariants->first()?->sku === $p->barcode)) ? 'barcode' : 'manual',
            // [PROCUREMENT: ABC, ROP, Min-Max, JIT]
            'abc_class' => $p->abc_class ?: 'B',
            'reorder_point' => $p->reorder_point,
            'min_stock' => $p->min_stock,
            'max_stock' => $p->max_stock,
            'is_ondemand' => (bool) $p->is_ondemand,
        ];

        $this->editFotoExisting = $p->galeri_foto;
        $this->editFotoUploads = [];
        $this->editFotoKameraUpload = null;

        // Load lokasi rak & stok per gudang untuk produk ini (pastikan ada slot gudang cabang agar rak selalu bisa diatur/dikosongkan)
        $cabangId = session('cabang_id');
        $gudangsCabang = Gudang::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))->where('is_active', true)->get();
        $variantId = $p->skuVariants()->value('id');

        if ($gudangsCabang->isNotEmpty()) {
            foreach ($gudangsCabang as $gc) {
                // Cari stok item yang valid untuk varian ini di gudang ini
                $existingStok = StokItem::where('produk_id', $p->id)
                    ->where('gudang_id', $gc->id)
                    ->when($variantId, fn ($q) => $q->where('sku_variant_id', $variantId))
                    ->first();

                // Cari apakah ada baris duplicate/orphan (sku_variant_id IS NULL)
                $orphanNulls = StokItem::where('produk_id', $p->id)
                    ->where('gudang_id', $gc->id)
                    ->whereNull('sku_variant_id')
                    ->get();

                if ($existingStok) {
                    // Jika stok varian sudah ada, bersihkan baris orphan
                    foreach ($orphanNulls as $orphan) {
                        if ($orphan->id !== $existingStok->id) {
                            if ((int) $orphan->jumlah > 0 && (int) $existingStok->jumlah === 0) {
                                $existingStok->update(['jumlah' => (int) $orphan->jumlah]);
                            }
                            $orphan->delete();
                        }
                    }
                } elseif ($orphanNulls->isNotEmpty()) {
                    // Jika belum ada stok varian, gunakan baris orphan pertama
                    $adopter = $orphanNulls->first();
                    if ($variantId) {
                        $adopter->update(['sku_variant_id' => $variantId]);
                    }
                    $existingStok = $adopter;

                    foreach ($orphanNulls->slice(1) as $orphan) {
                        if ((int) $orphan->jumlah > 0 && (int) $existingStok->jumlah === 0) {
                            $existingStok->update(['jumlah' => (int) $orphan->jumlah]);
                        }
                        $orphan->delete();
                    }
                } else {
                    StokItem::create([
                        'produk_id' => $p->id,
                        'sku_variant_id' => $variantId,
                        'gudang_id' => $gc->id,
                        'jumlah' => 0,
                        'jumlah_minimum' => $p->min_stock ?? 0,
                        'rak_id' => null,
                    ]);
                }
            }
        }

        // Bersihkan duplikat dummy (jumlah 0 & tanpa varian) jika sudah ada stok item lain di gudang yang sama
        $semuaStok = StokItem::where('produk_id', $p->id)->get();
        foreach ($semuaStok->groupBy('gudang_id') as $gId => $items) {
            if ($items->count() > 1) {
                $hasActive = $items->first(fn ($item) => (int) $item->jumlah > 0 || ! is_null($item->sku_variant_id));
                if ($hasActive) {
                    $dummies = $items->filter(fn ($item) => $item->id !== $hasActive->id && (int) $item->jumlah === 0 && is_null($item->sku_variant_id));
                    foreach ($dummies as $dummy) {
                        $dummy->delete();
                    }
                }
            }
        }

        $stokList = StokItem::with(['gudang', 'rak'])
            ->where('produk_id', $p->id)
            ->when($cabangId, fn ($q) => $q->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))
            ->get();

        $this->editStokItems = $stokList->map(function ($si) {
            return [
                'id' => $si->id,
                'gudang_id' => $si->gudang_id,
                'gudang_nama' => $si->gudang?->nama ?? '-',
                'jumlah' => $si->jumlah,
                'rak_id' => $si->rak_id,
                'rak_nama' => $si->rak ? $si->rak->nama.' ('.$si->rak->kode.')' : '— Belum diset',
            ];
        })->toArray();

        $this->editStokRaks = [];
        foreach ($this->editStokItems as $item) {
            $this->editStokRaks[$item['id']] = $item['rak_id'];
        }

        // Ambil data analisis WMS otomatis untuk panduan staf
        try {
            $autoInfo = app(ProcurementService::class)->hitungParameterProdukOtomatis($p->id, session('cabang_id'), 90);
            $this->autoAbcKeterangan = $autoInfo['keterangan'] ?? '';
        } catch (\Throwable $e) {
            $this->autoAbcKeterangan = '';
        }

        $this->showEditProdukModal = true;
    }

    public function simpanRakStokItem(int $stokItemId, ?int $rakId = null): void
    {
        $stok = StokItem::find($stokItemId);
        if ($stok) {
            $val = $rakId !== null ? $rakId : ($this->editStokRaks[$stokItemId] ?? null);
            $finalRakId = (! empty($val) && (int) $val > 0) ? (int) $val : null;
            $stok->update(['rak_id' => $finalRakId]);
            $this->editStokRaks[$stokItemId] = $finalRakId;

            foreach ($this->editStokItems as &$si) {
                if ($si['id'] === $stokItemId) {
                    $si['rak_id'] = $finalRakId;
                    $rak = $finalRakId ? Rak::find($finalRakId) : null;
                    $si['rak_nama'] = $rak ? $rak->nama.' ('.$rak->kode.')' : '— Belum diset';
                }
            }
            unset($si);

            $this->dispatch('alert', ['type' => 'success', 'message' => 'Lokasi rak produk berhasil diperbarui']);
        }
    }

    public function setFotoUtama(int $index)
    {
        foreach ($this->editFotoExisting as $i => &$item) {
            $item['is_primary'] = ($i === $index);
        }
    }

    public function hapusFotoItem(int $index)
    {
        if (isset($this->editFotoExisting[$index])) {
            $foto = $this->editFotoExisting[$index];
            app(ProductImageService::class)->hapusFoto($foto['url'], $foto['thumb'] ?? null);
            unset($this->editFotoExisting[$index]);
            $this->editFotoExisting = array_values($this->editFotoExisting);
            if (! empty($this->editFotoExisting) && ! collect($this->editFotoExisting)->contains('is_primary', true)) {
                $this->editFotoExisting[0]['is_primary'] = true;
            }
        }
    }

    public function updatedFotoKameraUpload($file): void
    {
        if ($file) {
            $this->validateOnly('fotoKameraUpload', [
                'fotoKameraUpload' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,heic,heif,bmp|max:20480',
            ]);
            $this->fotoUploads[] = $file;
            $this->fotoKameraUpload = null;
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Foto kamera berhasil ditambahkan ke daftar!']);
        }
    }

    public function updatedEditFotoKameraUpload($file): void
    {
        if ($file) {
            $this->validateOnly('editFotoKameraUpload', [
                'editFotoKameraUpload' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,heic,heif,bmp|max:20480',
            ]);
            $this->editFotoUploads[] = $file;
            $this->editFotoKameraUpload = null;
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Foto kamera berhasil ditambahkan ke daftar!']);
        }
    }

    public function hapusFotoUploadBaru(int $index): void
    {
        if (isset($this->fotoUploads[$index])) {
            unset($this->fotoUploads[$index]);
            $this->fotoUploads = array_values($this->fotoUploads);
        }
    }

    public function hapusEditFotoUploadBaru(int $index): void
    {
        if (isset($this->editFotoUploads[$index])) {
            unset($this->editFotoUploads[$index]);
            $this->editFotoUploads = array_values($this->editFotoUploads);
        }
    }

    public function simpanEditProduk()
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengedit produk.')) {
            return;
        }

        $this->editProdukForm['harga_beli'] = $this->parseNominal($this->editProdukForm['harga_beli'] ?? 0);
        $this->editProdukForm['harga_jual_retail'] = $this->parseNominal($this->editProdukForm['harga_jual_retail'] ?? 0);

        // [MARGIN GUARD] Proteksi harga jual di bawah HPP modal saat edit produk manual
        $hargaBeliEdit = (float) $this->editProdukForm['harga_beli'];
        $hargaJualEdit = (float) $this->editProdukForm['harga_jual_retail'];
        if ($hargaBeliEdit > 0 && $hargaJualEdit <= $hargaBeliEdit) {
            $marginGuard = app(MarginGuardService::class);
            $rekomendasi = $marginGuard->hitungHargaAman($hargaBeliEdit, $this->editProdukForm['kategori'] ?? null);
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => sprintf(
                    'Harga jual (Rp %s) tidak boleh lebih rendah atau sama dengan HPP modal (Rp %s). Toko pasti rugi langsung! Rekomendasi aman: Rp %s.',
                    number_format($hargaJualEdit, 0, ',', '.'),
                    number_format($hargaBeliEdit, 0, ',', '.'),
                    number_format($rekomendasi, 0, ',', '.')
                ),
            ]);

            return;
        }
        if (isset($this->editProdukForm['harga_tier'])) {
            foreach ($this->editProdukForm['harga_tier'] as $k => $tier) {
                if (isset($tier['nominal_tetap']) && $tier['nominal_tetap'] !== '' && $tier['nominal_tetap'] !== null) {
                    $this->editProdukForm['harga_tier'][$k]['nominal_tetap'] = $this->parseNominal($tier['nominal_tetap']);
                }
            }
        }

        $primaryVariant = SkuVariant::where('produk_id', $this->editProdukId)->first();
        $primaryVariantId = $primaryVariant?->id;

        $this->validate([
            'editProdukForm.nama' => 'required|string',
            'editProdukForm.ikon' => 'nullable|string|max:32',
            'editProdukForm.sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sku_variants', 'sku')->ignore($primaryVariantId),
            ],
            'editProdukForm.barcode' => 'nullable|string|max:50|unique:produk,barcode,'.$this->editProdukId,
            'editProdukForm.harga_beli' => 'required|numeric|min:0',
            'editProdukForm.harga_jual_retail' => 'required|numeric|min:0',
            'editFotoUploads.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,heic,heif,bmp|max:20480',
        ], [
            'editProdukForm.sku.unique' => 'Kode SKU sudah digunakan oleh produk lain.',
        ]);

        $imageService = app(ProductImageService::class);
        $fotoList = $this->editFotoExisting;

        if (! empty($this->editFotoUploads)) {
            $sku = (string) ($this->editProdukForm['sku'] ?? '');
            $index = count($fotoList) + 1;
            foreach ($this->editFotoUploads as $file) {
                $saved = $imageService->prosesKeHost($file, $sku, $index++);
                $saved['is_primary'] = empty($fotoList) || $saved['is_primary'];
                $fotoList[] = $saved;
            }
        }

        // Pastikan harga tier retail selalu sinkron dengan harga jual retail
        $this->editProdukForm['harga_tier']['retail']['nominal_tetap'] = (float) $this->editProdukForm['harga_jual_retail'];
        $this->syncTierHargaDariRetail('edit');

        if (isset($this->editProdukForm['harga_tier'])) {
            foreach ($this->editProdukForm['harga_tier'] as $k => $tier) {
                if (isset($tier['nominal_tetap']) && $tier['nominal_tetap'] !== '' && $tier['nominal_tetap'] !== null) {
                    $this->editProdukForm['harga_tier'][$k]['nominal_tetap'] = $this->parseNominal($tier['nominal_tetap']);
                }
            }
        }

        // Pastikan brand & model kompatibel sinkron dari seluruh Tipe HP yang dipilih
        $this->editProdukForm['tipe_hp_ids'] = array_values(array_unique(array_map('intval', (array) ($this->editProdukForm['tipe_hp_ids'] ?? []))));
        if (! empty($this->editProdukForm['tipe_hp_ids'])) {
            $allTipes = TipeHp::whereIn('id', $this->editProdukForm['tipe_hp_ids'])->get();
            $merks = $allTipes->pluck('merk')->filter()->unique()->values();
            $models = $allTipes->pluck('model')->filter()->unique()->values();
            $this->editProdukForm['brand_kompatibel'] = $merks->isNotEmpty() ? $merks->implode(', ') : null;
            $this->editProdukForm['model_kompatibel'] = $models->isNotEmpty() ? $models->implode(', ') : null;
        } else {
            $this->editProdukForm['brand_kompatibel'] = null;
            $this->editProdukForm['model_kompatibel'] = null;
        }

        if (! empty($this->editProdukForm['multi_satuan'])) {
            foreach ($this->editProdukForm['multi_satuan'] as $k => $ms) {
                if (isset($ms['harga_jual']) && $ms['harga_jual'] !== '' && $ms['harga_jual'] !== null) {
                    $this->editProdukForm['multi_satuan'][$k]['harga_jual'] = $this->parseNominal($ms['harga_jual']);
                }
                if (isset($ms['harga_beli']) && $ms['harga_beli'] !== '' && $ms['harga_beli'] !== null) {
                    $this->editProdukForm['multi_satuan'][$k]['harga_beli'] = $this->parseNominal($ms['harga_beli']);
                }
            }
        }

        $scanResolver = app(ScanResolverService::class);

        $barcodeToCheck = isset($this->editProdukForm['barcode']) ? $scanResolver->bersihkanBarcode((string) $this->editProdukForm['barcode']) : '';
        if (! empty($barcodeToCheck)) {
            $variantConflict = SkuVariant::where('barcode', $barcodeToCheck)
                ->where('produk_id', '!=', $this->editProdukId)
                ->exists();
            if ($variantConflict) {
                $this->addError('editProdukForm.barcode', 'Barcode ini sudah digunakan oleh varian produk lain.');

                return;
            }
        }

        $altList = [];
        if (isset($this->editProdukForm['barcode_alt_list']) && is_array($this->editProdukForm['barcode_alt_list'])) {
            $altList = array_values(array_unique(array_filter(array_map(fn ($b) => $scanResolver->bersihkanBarcode((string) $b), $this->editProdukForm['barcode_alt_list']))));
        } elseif (isset($this->editProdukForm['barcode_alt_input'])) {
            $raws = preg_split('/[,;\n]+/', (string) $this->editProdukForm['barcode_alt_input']);
            $altList = array_values(array_unique(array_filter(array_map(fn ($b) => $scanResolver->bersihkanBarcode((string) $b), $raws))));
        }

        try {
            $produk = app(ProdukService::class)->updateProduk(
                produkId: $this->editProdukId,
                nama: $this->editProdukForm['nama'],
                kategori: $this->editProdukForm['kategori'] ?? null,
                brand: $this->editProdukForm['brand_kompatibel'] ?: null,
                model: $this->editProdukForm['model_kompatibel'] ?: null,
                kondisi: $this->editProdukForm['kondisi'] ?? 'baru',
                hargaBeli: (float) $this->editProdukForm['harga_beli'],
                hargaJual: (float) $this->editProdukForm['harga_jual_retail'],
                brandId: $this->editProdukForm['brand_id'] ?: null,
                kualitasId: $this->editProdukForm['kualitas_id'] ?: null,
                satuanKode: $this->editProdukForm['satuan_kode'] ?? 'pcs',
                tipeHpIds: $this->editProdukForm['tipe_hp_ids'] ?: [],
                hargaTier: $this->editProdukForm['harga_tier'] ?: [],
                hargaFleksibel: (bool) ($this->editProdukForm['harga_fleksibel'] ?? false),
                sn: (bool) ($this->editProdukForm['sn'] ?? false),
                kategoriId: $this->editProdukForm['kategori_id'] ?: null,
                foto: $fotoList,
                deskripsi: $this->editProdukForm['deskripsi'] ?: null,
                produkKompatibelIds: $this->editProdukForm['produk_kompatibel_ids'] ?: [],
                abcClass: $this->editProdukForm['abc_class'] ?? 'B',
                reorderPoint: ! empty($this->editProdukForm['reorder_point']) ? (int) $this->editProdukForm['reorder_point'] : null,
                minStock: ! empty($this->editProdukForm['min_stock']) ? (int) $this->editProdukForm['min_stock'] : null,
                maxStock: ! empty($this->editProdukForm['max_stock']) ? (int) $this->editProdukForm['max_stock'] : null,
                isOndemand: (bool) ($this->editProdukForm['is_ondemand'] ?? false),
                barcode: isset($this->editProdukForm['barcode']) ? ($scanResolver->bersihkanBarcode((string) $this->editProdukForm['barcode']) ?: null) : null,
                metodeHargaBeli: $this->editProdukForm['metode_harga_beli'] ?? 'manual',
                marginPersen: ! empty($this->editProdukForm['margin_persen']) ? (float) $this->editProdukForm['margin_persen'] : null,
                multiSatuan: $this->editProdukForm['multi_satuan'] ?? [],
                supplierId: ! empty($this->editProdukForm['supplier_id']) ? (int) $this->editProdukForm['supplier_id'] : null,
                sku: isset($this->editProdukForm['sku']) ? trim((string) $this->editProdukForm['sku']) : null,
                barcodeAlt: $altList,
                opsiSku: $this->editProdukForm['opsi_sku'] ?? 'manual',
                ikon: $this->editProdukForm['ikon'] ?? null,
                berat: ! empty($this->editProdukForm['berat']) ? (float) $this->editProdukForm['berat'] : 0
            );
            $this->simpanVariants($produk, $this->editProdukForm['variants'] ?? []);

            // Simpan perubahan lokasi rak stok per gudang
            if (! empty($this->editStokRaks)) {
                foreach ($this->editStokRaks as $stokId => $rId) {
                    $finalRId = (! empty($rId) && (int) $rId > 0) ? (int) $rId : null;
                    StokItem::where('id', $stokId)->update(['rak_id' => $finalRId]);
                }
            }

            $this->showEditProdukModal = false;
            $this->editFotoUploads = [];
            $this->editFotoKameraUpload = null;
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Master produk berhasil diperbarui']);
            $this->flushMediaUploadKeCloud();
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function addVariant(string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $this->{$formKey}['variants'][] = [
            'id' => null,
            'nama_varian' => '',
            'sku' => '',
            'barcode' => '',
            'atribut' => '',
            'harga_beli' => 0,
            'harga_jual_retail' => 0,
            'is_active' => true,
        ];
    }

    public function removeVariant(int $index, string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        unset($this->{$formKey}['variants'][$index]);
        $this->{$formKey}['variants'] = array_values($this->{$formKey}['variants']);
    }

    /** Simpan varian produk: upsert menurut id, hapus baris yang dihapus dari form. */
    private function simpanVariants(Produk $produk, array $rows): void
    {
        $ids = [];

        foreach ($rows as $row) {
            $sku = trim((string) ($row['sku'] ?? ''));
            if ($sku === '') {
                continue;
            }

            $id = ! empty($row['id']) ? (int) $row['id'] : null;
            $cek = SkuVariant::where('sku', $sku);
            if ($id) {
                $cek->where('id', '!=', $id);
            }
            if ($cek->exists()) {
                throw new \Exception("SKU varian '{$sku}' sudah dipakai produk lain.");
            }

            $atribut = [];
            foreach (preg_split('/[;,\n]+/', (string) ($row['atribut'] ?? '')) ?: [] as $potongan) {
                $potongan = trim($potongan);
                if ($potongan === '') {
                    continue;
                }
                $bagian = explode('=', $potongan, 2);
                $atribut[trim($bagian[0])] = isset($bagian[1]) ? trim($bagian[1]) : '';
            }

            $data = [
                'produk_id' => $produk->id,
                'sku' => $sku,
                'nama_varian' => trim((string) ($row['nama_varian'] ?? '')) ?: null,
                'barcode' => trim((string) ($row['barcode'] ?? '')) ?: null,
                'atribut' => $atribut ?: null,
                'harga_beli' => $this->parseNominal($row['harga_beli'] ?? 0),
                'harga_jual_retail' => $this->parseNominal($row['harga_jual_retail'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ];

            $varian = $id ? SkuVariant::find($id) : null;
            if ($varian && $varian->produk_id === $produk->id) {
                $varian->update($data);
            } else {
                $varian = SkuVariant::create($data);
            }
            $ids[] = $varian->id;
        }

        $query = SkuVariant::where('produk_id', $produk->id);
        if ($ids !== []) {
            $query->whereNotIn('id', $ids);
        }
        $query->delete();
    }

    public function addMultiSatuan(string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $base = $this->{$formKey}['satuan_kode'] ?? 'pcs';

        $currentRows = $this->{$formKey}['multi_satuan'] ?? [];
        $lastRow = ! empty($currentRows) ? end($currentRows) : null;
        $satuanAsal = ! empty($lastRow['satuan_kode']) ? $lastRow['satuan_kode'] : $base;

        $this->{$formKey}['multi_satuan'][] = [
            'satuan_kode' => '',
            'satuan_asal' => $satuanAsal,
            'pengali' => 10,
            'faktor_konversi' => 10,
            'mode_harga' => 'auto',
            'diskon_persen' => 0,
            'harga_beli' => null,
            'harga_jual' => null,
            'barcode' => '',
            'is_satuan_beli' => empty($currentRows),
            'is_satuan_jual' => true,
            'is_custom' => false,
        ];

        $this->hitungKonversiMultiSatuan($target);
    }

    public function setModeHargaMultiSatuan(string $target, int $index, string $mode): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        if (isset($this->{$formKey}['multi_satuan'][$index])) {
            $this->{$formKey}['multi_satuan'][$index]['mode_harga'] = $mode;
            $this->hitungKonversiMultiSatuan($target);
        }
    }

    public function pilihSatuanUnit(string $target, int $index, string $val): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        if ($val === '__custom__') {
            $this->{$formKey}['multi_satuan'][$index]['is_custom'] = true;
            $this->{$formKey}['multi_satuan'][$index]['satuan_kode'] = '';
        } else {
            $this->{$formKey}['multi_satuan'][$index]['is_custom'] = false;
            $this->{$formKey}['multi_satuan'][$index]['satuan_kode'] = strtolower(trim($val));
            $this->hitungKonversiMultiSatuan($target);
        }
    }

    public function batalCustomSatuan(string $target, int $index): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $this->{$formKey}['multi_satuan'][$index]['is_custom'] = false;
        $this->{$formKey}['multi_satuan'][$index]['satuan_kode'] = '';
        $this->hitungKonversiMultiSatuan($target);
    }

    public function toggleSatuanBeli(string $target, int $index): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $current = ! empty($this->{$formKey}['multi_satuan'][$index]['is_satuan_beli']);
        foreach ($this->{$formKey}['multi_satuan'] as $i => $row) {
            $this->{$formKey}['multi_satuan'][$i]['is_satuan_beli'] = ($i === $index && ! $current);
        }
    }

    public function removeMultiSatuan(int $index, string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        unset($this->{$formKey}['multi_satuan'][$index]);
        $this->{$formKey}['multi_satuan'] = array_values($this->{$formKey}['multi_satuan']);
        $this->hitungKonversiMultiSatuan($target);
    }

    public function hitungKonversiMultiSatuan(string $target = 'create'): void
    {
        $formKey = $target === 'edit' ? 'editProdukForm' : 'produkForm';
        $base = strtolower(trim($this->{$formKey}['satuan_kode'] ?? 'pcs')) ?: 'pcs';
        $hargaJualDasar = $this->parseNominal($this->{$formKey}['harga_jual_retail'] ?? 0);
        $hargaBeliDasar = $this->parseNominal($this->{$formKey}['harga_beli'] ?? 0);

        $factors = [$base => 1.0];

        if (empty($this->{$formKey}['multi_satuan'])) {
            return;
        }

        foreach ($this->{$formKey}['multi_satuan'] as $idx => $row) {
            $kode = strtolower(trim($row['satuan_kode'] ?? ''));
            $asal = strtolower(trim($row['satuan_asal'] ?? $base)) ?: $base;

            if ($asal === $kode) {
                $asal = $base;
                $this->{$formKey}['multi_satuan'][$idx]['satuan_asal'] = $base;
            }

            $pengali = max(0.0001, (float) ($row['pengali'] ?? 1));

            $parentFactor = $factors[$asal] ?? 1.0;
            $faktorKonversi = round($pengali * $parentFactor, 4);

            if ($kode) {
                $factors[$kode] = $faktorKonversi;
            }

            $this->{$formKey}['multi_satuan'][$idx]['faktor_konversi'] = $faktorKonversi;

            // Mode perhitungan harga multi satuan: auto vs manual
            $modeHarga = $row['mode_harga'] ?? 'auto';
            if ($modeHarga === 'auto') {
                $diskon = isset($row['diskon_persen']) ? (float) $row['diskon_persen'] : 0.0;
                $totalKotor = $faktorKonversi * $hargaJualDasar;
                $potongan = ($totalKotor * max(0, min(100, $diskon))) / 100;
                $hargaFinal = max(0, round($totalKotor - $potongan));

                $this->{$formKey}['multi_satuan'][$idx]['harga_jual'] = $hargaFinal;
                $this->{$formKey}['multi_satuan'][$idx]['harga_beli'] = round($faktorKonversi * $hargaBeliDasar);
            }
        }
    }

    public function updatedProdukFormSatuanKode($value): void
    {
        $this->hitungKonversiMultiSatuan('create');
    }

    public function updatedEditProdukFormSatuanKode($value): void
    {
        $this->hitungKonversiMultiSatuan('edit');
    }

    public function hapusProduk(int $produkId): void
    {
        if (! $this->isSuperAdmin()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang berhak menghapus master data produk.']);

            return;
        }

        $produk = Produk::find($produkId);
        if (! $produk) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan.']);

            return;
        }

        // 1. Cek sisa stok fisik
        $stokFisik = (int) StokItem::where('produk_id', $produkId)->sum('jumlah');
        if ($stokFisik > 0) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Tidak dapat menghapus produk '{$produk->nama}'. Masih ada sisa stok fisik sebanyak {$stokFisik} unit. Kosongkan stok terlebih dahulu via transfer atau opname.",
            ]);

            return;
        }

        // 2. Cek riwayat transaksi/mutasi yang terhubung (hanya transaksi sah yang terjadi sejak produk dibuat)
        $prodCreatedAt = $produk->created_at;
        $validTime = fn ($q) => $prodCreatedAt ? $q->where('created_at', '>=', $prodCreatedAt->copy()->subSeconds(30)) : $q;

        $hasTransaksi = Schema::hasTable('transaksi_item') && DB::table('transaksi_item')->where('produk_id', $produkId)->where($validTime)->exists();
        $hasPo = Schema::hasTable('purchase_order_item') && DB::table('purchase_order_item')->where('produk_id', $produkId)->where($validTime)->exists();
        $hasServis = (Schema::hasTable('tiket_servis_item') && DB::table('tiket_servis_item')->where('produk_id', $produkId)->where($validTime)->exists())
            || (Schema::hasTable('servis_sparepart') && DB::table('servis_sparepart')->where('produk_id', $produkId)->where($validTime)->exists());
        $hasTransfer = Schema::hasTable('stok_transfer_item') && DB::table('stok_transfer_item')->where('produk_id', $produkId)->where($validTime)->exists();
        $hasOpname = Schema::hasTable('stok_opname_item') && DB::table('stok_opname_item')->where('produk_id', $produkId)->where($validTime)->exists();

        if ($hasTransaksi || $hasPo || $hasServis || $hasTransfer || $hasOpname) {
            $produk->update(['is_active' => false]);
            activity()
                ->performedOn($produk)
                ->causedBy(auth()->user())
                ->log("Produk '{$produk->nama}' dinonaktifkan karena memiliki riwayat transaksi/mutasi.");

            if ($this->editProdukId === $produkId) {
                $this->showEditProdukModal = false;
                $this->editProdukId = null;
            }

            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Produk '{$produk->nama}' memiliki riwayat transaksi/mutasi sehingga tidak dapat dihapus permanen demi keutuhan data audit & akuntansi. Status produk berhasil diubah menjadi NONAKTIF.",
            ]);

            return;
        }

        // 3. Jika bersih dari riwayat transaksi dan stok = 0, hapus permanen
        try {
            DB::transaction(function () use ($produk, $produkId) {
                HargaTier::where('produk_id', $produkId)->delete();
                StokItem::where('produk_id', $produkId)->delete();
                SkuVariant::where('produk_id', $produkId)->delete();
                if (Schema::hasTable('sid_import_maps')) {
                    DB::table('sid_import_maps')->where('entity_type', 'produk')->where('entity_id', $produkId)->delete();
                }

                if (! empty($produk->foto)) {
                    $fotos = is_array($produk->foto) ? $produk->foto : json_decode((string) $produk->foto, true);
                    if (is_array($fotos)) {
                        $imgService = app(ProductImageService::class);
                        foreach ($fotos as $f) {
                            if (isset($f['url'])) {
                                $imgService->hapusFoto($f['url'], $f['thumb'] ?? null);
                            }
                        }
                    }
                }

                $produk->forceDelete();
            });

            if ($this->editProdukId === $produkId) {
                $this->showEditProdukModal = false;
                $this->editProdukId = null;
            }

            $this->dispatch('alert', ['type' => 'success', 'message' => "Produk '{$produk->nama}' berhasil dihapus permanen."]);
        } catch (\Exception $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal menghapus produk: '.$e->getMessage()]);
        }
    }

    public function updatedProdukFormTipeHpIds($value): void
    {
        if (! empty($value) && is_array($value)) {
            $first = TipeHp::find($value[0] ?? null);
            if ($first) {
                if (empty($this->produkForm['brand_kompatibel'])) {
                    $this->produkForm['brand_kompatibel'] = $first->merk;
                }
                if (empty($this->produkForm['model_kompatibel'])) {
                    $this->produkForm['model_kompatibel'] = $first->model;
                }
            }
        }
    }

    public function updatedEditProdukFormTipeHpIds($value): void
    {
        if (! empty($value) && is_array($value)) {
            $first = TipeHp::find($value[0] ?? null);
            if ($first) {
                if (empty($this->editProdukForm['brand_kompatibel'])) {
                    $this->editProdukForm['brand_kompatibel'] = $first->merk;
                }
                if (empty($this->editProdukForm['model_kompatibel'])) {
                    $this->editProdukForm['model_kompatibel'] = $first->model;
                }
            }
        }
    }

    public function openQuickAdd(string $tipe): void
    {
        $this->quickAddTipe = $tipe;
        $defaultMerk = '';
        $defaultModel = '';
        $defaultBrandId = null;
        if ($tipe === 'tipe_hp') {
            $defaultMerk = $this->showEditProdukModal
                ? ($this->editKompatibelMerekHp ?: ($this->editProdukForm['brand_kompatibel'] ?? ''))
                : ($this->kompatibelMerekHp ?: ($this->produkForm['brand_kompatibel'] ?? ''));
            $defaultModel = $this->showEditProdukModal
                ? ($this->editProdukForm['model_kompatibel'] ?? '')
                : ($this->produkForm['model_kompatibel'] ?? '');

            $this->quickAddSelectedMerk = $defaultMerk;
            $this->quickAddSelectedModel = $defaultModel;
        } else {
            $this->quickAddSelectedMerk = '';
            $this->quickAddSelectedModel = '';
            if ($tipe === 'kualitas') {
                $defaultBrandId = $this->showEditProdukModal
                    ? ($this->editProdukForm['brand_id'] ?? null)
                    : ($this->produkForm['brand_id'] ?? null);
            }
        }

        $this->quickAddForm = [
            'nama' => '',
            'kode' => '',
            'parent_id' => null,
            'keterangan' => '',
            'brand_id' => $defaultBrandId,
            'merk' => $defaultMerk,
            'model' => $defaultModel,
            'kode_produk' => '',
            'telepon' => '',
            'kontak' => '',
            'alamat' => '',
        ];
        $this->showQuickAddModal = true;
    }

    public function updatedQuickAddSelectedMerk($value): void
    {
        if ($value && $value !== '__custom__') {
            $this->quickAddForm['merk'] = $value;
        } elseif ($value === '__custom__') {
            $this->quickAddForm['merk'] = '';
        }
        $this->quickAddSelectedModel = '';
        $this->quickAddForm['model'] = '';
    }

    public function updatedQuickAddSelectedModel($value): void
    {
        if ($value && $value !== '__custom__') {
            $this->quickAddForm['model'] = $value;
        } elseif ($value === '__custom__') {
            $this->quickAddForm['model'] = '';
        }
    }

    public function simpanQuickAdd(): void
    {
        if ($this->quickAddTipe === 'tipe_hp') {
            if (! empty($this->quickAddSelectedMerk) && $this->quickAddSelectedMerk !== '__custom__' && empty($this->quickAddForm['merk'])) {
                $this->quickAddForm['merk'] = $this->quickAddSelectedMerk;
            }
            if (! empty($this->quickAddSelectedModel) && $this->quickAddSelectedModel !== '__custom__' && empty($this->quickAddForm['model'])) {
                $this->quickAddForm['model'] = $this->quickAddSelectedModel;
            }

            $this->validate([
                'quickAddForm.merk' => 'required|string|max:100',
                'quickAddForm.model' => 'required|string|max:100',
                'quickAddForm.kode_produk' => 'nullable|string|max:100',
            ]);
        } else {
            $this->validate([
                'quickAddForm.nama' => 'required|string|max:255',
            ]);
        }

        $nama = trim($this->quickAddForm['nama']);

        switch ($this->quickAddTipe) {
            case 'tipe_hp':
                $merk = trim($this->quickAddForm['merk']);
                $model = trim($this->quickAddForm['model']);
                $kodeProduk = trim((string) ($this->quickAddForm['kode_produk'] ?? '')) ?: null;
                $namaLengkap = $nama ?: TipeHp::formatNamaTampilan($merk, $model, null, $kodeProduk);

                $query = TipeHp::whereRaw('LOWER(TRIM(merk)) = ? AND LOWER(TRIM(model)) = ?', [strtolower($merk), strtolower($model)]);
                if ($kodeProduk) {
                    $query->whereRaw('LOWER(TRIM(kode_produk)) = ?', [strtolower($kodeProduk)]);
                } else {
                    $query->where(fn ($q) => $q->whereNull('kode_produk')->orWhere('kode_produk', ''));
                }
                $existingTipe = $query->first();

                $tipe = $existingTipe ?? TipeHp::create([
                    'merk' => $merk,
                    'model' => $model,
                    'kode_produk' => $kodeProduk,
                    'nama' => $namaLengkap,
                    'is_active' => true,
                ]);

                if ($this->showEditProdukModal) {
                    $cur = array_map('intval', (array) ($this->editProdukForm['tipe_hp_ids'] ?? []));
                    if (! in_array($tipe->id, $cur, true)) {
                        $cur[] = $tipe->id;
                    }
                    $this->editProdukForm['tipe_hp_ids'] = array_values(array_unique($cur));
                    $this->editKompatibelMerekHp = $tipe->merk;
                    $this->editKompatibelTipeHpId = $tipe->id;
                    if (empty($this->editProdukForm['brand_kompatibel'])) {
                        $this->editProdukForm['brand_kompatibel'] = $tipe->merk;
                    }
                    if (empty($this->editProdukForm['model_kompatibel'])) {
                        $this->editProdukForm['model_kompatibel'] = $tipe->model;
                    }
                } else {
                    $cur = array_map('intval', (array) ($this->produkForm['tipe_hp_ids'] ?? []));
                    if (! in_array($tipe->id, $cur, true)) {
                        $cur[] = $tipe->id;
                    }
                    $this->produkForm['tipe_hp_ids'] = array_values(array_unique($cur));
                    $this->kompatibelMerekHp = $tipe->merk;
                    $this->kompatibelTipeHpId = $tipe->id;
                    if (empty($this->produkForm['brand_kompatibel'])) {
                        $this->produkForm['brand_kompatibel'] = $tipe->merk;
                    }
                    if (empty($this->produkForm['model_kompatibel'])) {
                        $this->produkForm['model_kompatibel'] = $tipe->model;
                    }
                }
                $pesan = "Tipe HP '{$tipe->nama}' berhasil ditambahkan";
                break;
            case 'kategori':
                $parentId = $this->quickAddForm['parent_id'] ? (int) $this->quickAddForm['parent_id'] : null;
                if ($parentId) {
                    $pKat = KategoriProduk::find($parentId);
                    if ($pKat && $pKat->depth >= 2) {
                        $this->dispatch('alert', ['type' => 'error', 'message' => 'Hirarki kategori maksimal 3 tahap.']);

                        return;
                    }
                }
                $existingKat = KategoriProduk::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
                    ->where(function ($q) use ($parentId) {
                        if ($parentId === null) {
                            $q->whereNull('parent_id');
                        } else {
                            $q->where('parent_id', $parentId);
                        }
                    })
                    ->first();
                $kat = $existingKat ?? KategoriProduk::create([
                    'nama' => $nama,
                    'parent_id' => $parentId,
                    'is_active' => true,
                ]);
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['kategori_id'] = $kat->id;
                    $this->editProdukForm['kategori'] = $kat->nama;
                } else {
                    $this->produkForm['kategori_id'] = $kat->id;
                    $this->produkForm['kategori'] = $kat->nama;
                }
                $pesan = "Kategori '{$nama}' berhasil ditambahkan";
                break;

            case 'brand':
                $existingBrand = Brand::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])->first();
                $brand = $existingBrand ?? Brand::create([
                    'nama' => $nama,
                    'keterangan' => $this->quickAddForm['keterangan'] ?: null,
                    'is_active' => true,
                ]);
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['brand_id'] = $brand->id;
                } else {
                    $this->produkForm['brand_id'] = $brand->id;
                }
                $pesan = "Brand '{$nama}' berhasil ditambahkan";
                break;

            case 'kualitas':
                $brandId = ! empty($this->quickAddForm['brand_id']) ? (int) $this->quickAddForm['brand_id'] : null;
                $existingKualitas = KualitasProduk::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
                    ->where(function ($q) use ($brandId) {
                        if ($brandId === null) {
                            $q->whereNull('brand_id');
                        } else {
                            $q->where('brand_id', $brandId);
                        }
                    })
                    ->first();
                $kualitas = $existingKualitas ?? KualitasProduk::create([
                    'nama' => $nama,
                    'brand_id' => $brandId,
                    'keterangan' => $this->quickAddForm['keterangan'] ?: null,
                    'is_active' => true,
                ]);
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['kualitas_id'] = $kualitas->id;
                    if ($brandId) {
                        $this->editProdukForm['brand_id'] = $brandId;
                    }
                } else {
                    $this->produkForm['kualitas_id'] = $kualitas->id;
                    if ($brandId) {
                        $this->produkForm['brand_id'] = $brandId;
                    }
                }
                $pesan = "Kualitas '{$nama}'".($brandId ? ' untuk Brand terkait' : ' (Universal)').' berhasil ditambahkan';
                break;

            case 'satuan':
                $kode = strtolower(trim($this->quickAddForm['kode'] ?: $nama));
                $existingSatuan = SatuanUnit::whereRaw('LOWER(TRIM(kode)) = ? OR LOWER(TRIM(nama)) = ?', [$kode, strtolower($nama)])->first();
                $satuan = $existingSatuan ?? SatuanUnit::create([
                    'kode' => $kode,
                    'nama' => $nama,
                    'is_active' => true,
                ]);
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['satuan_kode'] = $satuan->kode;
                } else {
                    $this->produkForm['satuan_kode'] = $satuan->kode;
                }
                $pesan = "Satuan '{$satuan->kode}' berhasil ditambahkan";
                break;

            case 'kondisi':
                $kode = Str::slug($nama, '_');
                if (empty($kode)) {
                    $kode = 'kondisi_'.time();
                }
                $config = app(KonfigurasiService::class);
                $list = $config->get('master_produk_kondisi_list') ?? [
                    ['kode' => 'baru', 'nama' => 'Baru', 'warna' => 'emerald', 'hex' => '#10b981', 'keterangan' => 'Baru (Segel Pabrik / Fresh Stock)', 'is_active' => true],
                    ['kode' => 'oem', 'nama' => 'OEM', 'warna' => 'blue', 'hex' => '#3b82f6', 'keterangan' => 'OEM (Original Equipment Manufacturer)', 'is_active' => true],
                    ['kode' => 'compatible', 'nama' => 'Compatible', 'warna' => 'cyan', 'hex' => '#06b6d4', 'keterangan' => 'Compatible (Part Pihak Ketiga Berkualitas)', 'is_active' => true],
                    ['kode' => 'bekas', 'nama' => 'Bekas / Copotan', 'warna' => 'amber', 'hex' => '#f59e0b', 'keterangan' => 'Bekas / Copotan Unit Mesin Normal', 'is_active' => true],
                    ['kode' => 'rusak', 'nama' => 'Rusak / Kanibal', 'warna' => 'rose', 'hex' => '#ef4444', 'keterangan' => 'Rusak / Bahan Kanibal Part Teknisi', 'is_active' => true],
                ];
                $ada = false;
                foreach ($list as &$k) {
                    if ($k['kode'] === $kode) {
                        $k['nama'] = $nama;
                        $ada = true;
                        break;
                    }
                }
                if (! $ada) {
                    $list[] = [
                        'kode' => $kode,
                        'nama' => $nama,
                        'warna' => 'emerald',
                        'hex' => '#10b981',
                        'keterangan' => $nama,
                        'is_active' => true,
                    ];
                }
                $config->set('master_produk_kondisi_list', $list);
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['kondisi'] = $kode;
                } else {
                    $this->produkForm['kondisi'] = $kode;
                }
                $pesan = "Kondisi '{$nama}' berhasil ditambahkan";
                break;

            case 'supplier':
                $teleponSupplier = ! empty($this->quickAddForm['telepon']) ? trim($this->quickAddForm['telepon']) : null;
                if ($teleponSupplier) {
                    $teleponSupplier = NomorTeleponIndonesia::standar($teleponSupplier);
                }
                $supplier = Supplier::firstOrCreate(
                    ['nama' => $nama],
                    [
                        'telepon' => $teleponSupplier,
                        'kontak' => ! empty($this->quickAddForm['kontak']) ? trim($this->quickAddForm['kontak']) : null,
                        'alamat' => ! empty($this->quickAddForm['alamat']) ? trim($this->quickAddForm['alamat']) : null,
                        'termin_hari' => 30,
                        'is_active' => true,
                    ]
                );
                if ($supplier->wasRecentlyCreated) {
                    app(AuditService::class)->catat('Supplier', 'create', $supplier->id, "Supplier {$supplier->nama} ditambahkan via Quick Add Produk");
                }
                if ($this->showEditProdukModal) {
                    $this->editProdukForm['supplier_id'] = $supplier->id;
                } else {
                    $this->produkForm['supplier_id'] = $supplier->id;
                }
                $pesan = "Supplier '{$nama}' berhasil didaftarkan dan dipilih";
                break;

            default:
                $pesan = 'Data berhasil ditambahkan';
        }

        $this->showQuickAddModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    public function orderPo(int $produkId): void
    {
        session()->flash('wms_order_produk_id', $produkId);
        $this->dispatch('wms-pindah-tab', tab: 'po');
        $this->dispatch('order-po-produk', produkId: $produkId);
    }

    public function openTambahStokModal(int $produkId): void
    {
        $this->orderPo($produkId);
    }

    public function openSaldoAwalModal(int $produkId): void
    {
        if (! $this->isSuperAdmin()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Input saldo awal produk hanya boleh dilakukan oleh Super Admin / Owner']);

            return;
        }

        $cabangId = session('cabang_id');
        $produk = Produk::withCount('stokLogs')
            ->withSum([
                'stokItems as total_stok' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId))),
            ], 'jumlah')
            ->findOrFail($produkId);

        if ((int) $produk->stok_logs_count > 0 || (int) $produk->total_stok > 0) {
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Produk '{$produk->nama}' sudah memiliki riwayat mutasi / stok fisik. Penambahan stok berikutnya wajib melalui Purchase Order (PO) atau Opname.",
            ]);

            return;
        }

        $gudangsCabang = Gudang::where('cabang_id', $cabangId ?: 1)->where('is_active', true)->get();
        $defaultGudangId = $gudangsCabang->firstWhere('kode', 'GD-TOKO')?->id ?? $gudangsCabang->first()?->id;

        $this->saldoAwalProdukId = $produk->id;
        $this->saldoAwalProdukNama = $produk->nama;
        $this->saldoAwalProdukSn = (bool) $produk->sn;
        $this->saldoAwalForm = [
            'gudang_id' => $defaultGudangId,
            'rak_id' => null,
            'qty' => 1,
            'harga_beli' => (float) $produk->harga_beli,
            'sn' => '',
            'keterangan' => 'Saldo awal inventori produk',
        ];

        $this->showSaldoAwalModal = true;
    }

    public function simpanSaldoAwal(): void
    {
        if (! $this->isSuperAdmin()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang boleh memasukkan saldo awal']);

            return;
        }

        if (! $this->saldoAwalProdukId) {
            return;
        }

        $produk = Produk::withCount('stokLogs')->findOrFail($this->saldoAwalProdukId);

        if ((int) $produk->stok_logs_count > 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk ini sudah memiliki mutasi stok. Saldo awal ditolak.']);
            $this->showSaldoAwalModal = false;

            return;
        }

        $this->validate([
            'saldoAwalForm.gudang_id' => 'required|exists:gudang,id',
            'saldoAwalForm.qty' => 'required|integer|min:1',
            'saldoAwalForm.harga_beli' => 'required|numeric|min:0',
        ]);

        $qty = (int) $this->saldoAwalForm['qty'];
        $snList = null;

        if ($this->saldoAwalProdukSn) {
            $snRaw = trim((string) ($this->saldoAwalForm['sn'] ?? ''));
            if ($snRaw === '') {
                $this->dispatch('alert', ['type' => 'error', 'message' => "Produk SN aktif: wajib menginput {$qty} nomor seri unik (pisahkan per baris/koma)."]);

                return;
            }

            $snParts = preg_split('/[\r\n,]+/', $snRaw);
            $snList = array_values(array_filter(array_map('trim', $snParts)));

            if (count($snList) !== $qty) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Jumlah SN ('.count($snList).") tidak sesuai dengan Qty ({$qty})."]);

                return;
            }

            if (count($snList) !== count(array_unique($snList))) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Terdapat duplikasi nomor seri dalam daftar yang diinput.']);

                return;
            }
        }

        try {
            $variant = $produk->skuVariants()->first();
            $keterangan = trim($this->saldoAwalForm['keterangan']) ?: "Saldo awal inventori produk: {$produk->nama}";

            app(ProdukService::class)->inisialisasiStokAwal(
                produkId: $produk->id,
                variantId: $variant?->id,
                gudangId: (int) $this->saldoAwalForm['gudang_id'],
                qty: $qty,
                hargaBeli: (float) $this->saldoAwalForm['harga_beli'],
                keterangan: $keterangan,
                userId: auth()->id(),
                rakId: ! empty($this->saldoAwalForm['rak_id']) ? (int) $this->saldoAwalForm['rak_id'] : null,
                snList: $snList
            );

            // Update harga beli master jika disesuaikan saat input saldo awal
            if ((float) $this->saldoAwalForm['harga_beli'] > 0 && (float) $this->saldoAwalForm['harga_beli'] !== (float) $produk->harga_beli) {
                $produk->update(['harga_beli' => (float) $this->saldoAwalForm['harga_beli']]);
            }

            $this->showSaldoAwalModal = false;
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Saldo awal {$qty} {$produk->satuan} berhasil diinisialisasi + Jurnal Persediaan vs Modal Pemilik berhasil diposting.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal simpan saldo awal: '.$e->getMessage()]);
        }
    }

    // [T-15] Generate barcode utk produk (api paralel ke WMS-14)
    public function generateBarcodeProduk(int $id)
    {
        $produk = Produk::findOrFail($id);

        if (empty($produk->barcode)) {
            $checksum = substr(hash('crc32b', (string) $produk->id), 0, 4);
            $produk->update(['barcode' => sprintf('UTP-%05d-%s', $produk->id, strtoupper($checksum))]);
        }

        $variant = $produk->skuVariants()->first();
        if ($variant && empty($variant->barcode)) {
            $variant->update(['barcode' => $produk->barcode.'-'.$variant->id]);
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barcode: '.$produk->fresh()->barcode]);
    }

    // Generate barcode acak unik untuk form Tambah/Edit Produk
    public function generateBarcodeForm(string $target = 'create'): void
    {
        do {
            $candidate = '899'.str_pad((string) random_int(1, 999999999), 9, '0', STR_PAD_LEFT);
        } while (Produk::where('barcode', $candidate)->exists() || SkuVariant::where('barcode', $candidate)->exists());

        if ($target === 'create') {
            $this->produkForm['barcode'] = $candidate;
        } else {
            $this->editProdukForm['barcode'] = $candidate;
        }
        $this->dispatch('alert', ['type' => 'info', 'message' => "Kode barcode dibuat: {$candidate}"]);
    }

    // ==================== IMPORT / EXPORT EXCEL (Didelegasikan ke ManagesProdukExcel) ====================

    public function updatingProdukSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterKategoriId()
    {
        $this->resetPage();
    }

    public function updatingFilterBrandId()
    {
        $this->resetPage();
    }

    public function updatingFilterTierHarga()
    {
        $this->resetPage();
    }

    public function updatingFilterKualitasId()
    {
        $this->resetPage();
    }

    public function updatedFilterTipeHpId($val): void
    {
        $this->resetPage();
        if (! empty($val)) {
            $th = TipeHp::find($val);
            if ($th) {
                $this->filterBrandKompatibel = $th->merk;
                $this->filterModelKompatibel = $th->model;
            }
        }
    }

    public function updatedFilterBrandKompatibel($val): void
    {
        $this->resetPage();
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

    public function updatedFilterModelKompatibel($val): void
    {
        $this->resetPage();
        if (! empty($val) && empty($this->filterBrandKompatibel)) {
            $th = TipeHp::where('model', $val)->first();
            if ($th) {
                $this->filterBrandKompatibel = $th->merk;
            } else {
                $prod = Produk::where('model_kompatibel', $val)->first();
                if ($prod && $prod->brand_kompatibel) {
                    $this->filterBrandKompatibel = $prod->brand_kompatibel;
                }
            }
        }
    }

    public function updatingFilterKondisi()
    {
        $this->resetPage();
    }

    public function updatingFilterSatuan()
    {
        $this->resetPage();
    }

    public function updatingFilterAbcClass()
    {
        $this->resetPage();
    }

    public function updatingFilterHanyaReadyStok()
    {
        $this->resetPage();
    }

    public function updatingFilterSupplierId()
    {
        $this->resetPage();
    }

    public function updatingFilterSku()
    {
        $this->resetPage();
    }

    public function updatingFilterMinHarga()
    {
        $this->resetPage();
    }

    public function updatingFilterMaxHarga()
    {
        $this->resetPage();
    }

    public function updatingFilterMinHargaBeli()
    {
        $this->resetPage();
    }

    public function updatingFilterMaxHargaBeli()
    {
        $this->resetPage();
    }

    public function updatingFilterStokStatus()
    {
        $this->resetPage();
    }

    public function updatingFilterStatusAktif()
    {
        $this->resetPage();
    }

    public function updatingFilterGudangId()
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedSelectAll($value): void
    {
        $currentPageIds = array_map('intval', $this->getCurrentPageProdukIds());
        $currentSelected = array_map('intval', $this->selectedProdukIds);

        if ($value) {
            $this->selectedProdukIds = array_values(array_unique(array_merge($currentSelected, $currentPageIds)));
        } else {
            $this->selectedProdukIds = array_values(array_diff($currentSelected, $currentPageIds));
        }
    }

    #[On('produk-muat-lebih')]
    public function muatLebihBanyak(): void
    {
        if (! $this->infiniteScroll) {
            return;
        }

        $this->perPage += 25;
    }

    public function sortByColumn(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = in_array($column, ['harga_beli', 'harga_jual', 'harga_jual_retail', 'stok', 'total_stok', 'created_at', 'terbaru']) ? 'desc' : 'asc';
        }

        $this->sortPreset = "{$this->sortBy}_{$this->sortDir}";
        $this->resetPage();
    }

    public function updatedSortPreset($value): void
    {
        if ($value === 'relevansi') {
            $this->sortBy = 'relevansi';
            $this->sortDir = 'desc';
            $this->resetPage();

            return;
        }

        $parts = explode('_', (string) $value);
        $dir = array_pop($parts);
        $col = implode('_', $parts);

        if (in_array($dir, ['asc', 'desc'])) {
            $this->sortDir = $dir;
            $this->sortBy = $col ?: 'nama';
        }
        $this->resetPage();
    }

    public function getActiveFilterCountProperty(): int
    {
        $count = 0;
        if (! empty($this->produkSearch)) {
            $count++;
        }
        if ($this->filterKategoriId) {
            $count++;
        }
        if ($this->filterBrandId) {
            $count++;
        }
        if ($this->filterKualitasId) {
            $count++;
        }
        if ($this->filterBrandKompatibel) {
            $count++;
        }
        if ($this->filterModelKompatibel) {
            $count++;
        }
        if ($this->filterTipeHpId && ! $this->filterBrandKompatibel && ! $this->filterModelKompatibel) {
            $count++;
        }
        if ($this->filterKondisi) {
            $count++;
        }
        if ($this->filterSatuan) {
            $count++;
        }
        if ($this->filterAbcClass) {
            $count++;
        }
        if ($this->filterHanyaReadyStok || $this->filterStokStatus !== 'semua') {
            $count++;
        }
        if ($this->filterTierHarga !== 'retail') {
            $count++;
        }
        if (! empty($this->filterSku)) {
            $count++;
        }
        if ($this->filterMinHarga !== null && $this->filterMinHarga !== '') {
            $count++;
        }
        if ($this->filterMaxHarga !== null && $this->filterMaxHarga !== '') {
            $count++;
        }
        if ($this->filterMinHargaBeli !== null && $this->filterMinHargaBeli !== '') {
            $count++;
        }
        if ($this->filterMaxHargaBeli !== null && $this->filterMaxHargaBeli !== '') {
            $count++;
        }
        if ($this->filterStatusAktif !== 'semua') {
            $count++;
        }
        if ($this->filterGudangId) {
            $count++;
        }
        if ($this->filterSupplierId) {
            $count++;
        }

        return $count;
    }

    public function resetSingleFilter(string $key): void
    {
        match ($key) {
            'search', 'produk' => $this->produkSearch = '',
            'kategori' => $this->filterKategoriId = null,
            'brand' => $this->filterBrandId = null,
            'kualitas' => $this->filterKualitasId = null,
            'tipe_hp' => $this->filterTipeHpId = null,
            'brand_kompatibel', 'merk_hp' => $this->filterBrandKompatibel = null,
            'model_kompatibel' => $this->filterModelKompatibel = null,
            'kondisi' => $this->filterKondisi = null,
            'satuan' => $this->filterSatuan = null,
            'abc_class' => $this->filterAbcClass = null,
            'stok' => $this->filterHanyaReadyStok = false,
            'supplier' => $this->filterSupplierId = null,
            'gudang' => $this->filterGudangId = null,
            'status' => $this->filterStatusAktif = 'semua',
            default => $this->resetFilterKolom($key),
        };
        $this->resetPage();
    }

    public function resetFilterKolom(string $kolom): void
    {
        match ($kolom) {
            'produk' => [
                $this->produkSearch = '',
                $this->filterBrandId = null,
                $this->filterKategoriId = null,
                $this->filterKualitasId = null,
            ],
            'kategori' => $this->filterKategoriId = null,
            'brand' => [
                $this->filterBrandId = null,
                $this->filterKualitasId = null,
            ],
            'kompatibilitas' => [
                $this->filterTipeHpId = null,
                $this->filterBrandKompatibel = null,
                $this->filterModelKompatibel = null,
            ],
            'sku' => $this->filterSku = null,
            'harga' => [
                $this->filterMinHarga = null,
                $this->filterMaxHarga = null,
                $this->filterTierHarga = 'retail',
            ],
            'harga_beli' => [
                $this->filterMinHargaBeli = null,
                $this->filterMaxHargaBeli = null,
            ],
            'stok' => [
                $this->filterStokStatus = 'semua',
                $this->filterHanyaReadyStok = false,
            ],
            'gudang' => $this->filterGudangId = null,
            'reorder' => [
                $this->filterAbcClass = null,
            ],
            'spesifikasi' => [
                $this->filterKondisi = null,
                $this->filterSatuan = null,
            ],
            'supplier' => $this->filterSupplierId = null,
            'status' => $this->filterStatusAktif = 'semua',
            default => null,
        };
        $this->resetPage();
    }

    public function resetSemuaFilter(): void
    {
        $this->produkSearch = '';
        $this->filterKategoriId = null;
        $this->filterBrandId = null;
        $this->filterKualitasId = null;
        $this->filterTipeHpId = null;
        $this->filterBrandKompatibel = null;
        $this->filterModelKompatibel = null;
        $this->filterKondisi = null;
        $this->filterSatuan = null;
        $this->filterAbcClass = null;
        $this->filterSupplierId = null;
        $this->filterHanyaReadyStok = false;
        $this->filterTierHarga = 'retail';
        $this->filterSku = null;
        $this->filterMinHarga = null;
        $this->filterMaxHarga = null;
        $this->filterMinHargaBeli = null;
        $this->filterMaxHargaBeli = null;
        $this->filterStokStatus = 'semua';
        $this->filterStatusAktif = 'semua';
        $this->filterGudangId = null;
        $this->sortBy = 'nama';
        $this->sortDir = 'asc';
        $this->sortPreset = 'nama_asc';
        $this->resetPage();
    }

    public function selectAllMatching(): void
    {
        $this->selectedProdukIds = array_map('intval', $this->getFilteredProdukQuery()->pluck('id')->all());
        $this->selectAll = true;
    }

    public function clearSelected(): void
    {
        $this->selectedProdukIds = [];
        $this->selectAll = false;
    }

    public function getLabelTierAktifProperty(): string
    {
        if ($this->filterTierHarga === 'reseller') {
            return 'Reseller';
        }
        if ($this->filterTierHarga === 'agen') {
            return 'Agen';
        }
        if (str_starts_with($this->filterTierHarga, 'tier_')) {
            $tierId = (int) str_replace('tier_', '', $this->filterTierHarga);
            $tierObj = TierMembership::find($tierId);

            return $tierObj ? 'Tier '.$tierObj->nama : 'Tier Khusus';
        }

        return 'Retail Standar';
    }

    public function resolveHargaTierProduk(Produk $p, ?string $filterTier = null): array
    {
        $filterTier = $filterTier ?? $this->filterTierHarga;
        $hargaJual = (float) $p->harga_jual_retail;
        $hargaFinal = $hargaJual;
        $tierLabel = 'Retail Standar';

        if ($filterTier === 'reseller') {
            $tierLabel = 'Reseller';
            $ht = $p->hargaTier->first(fn ($h) => $h->tipe_konsumen === 'reseller' || ($h->is_reseller && ! $h->tier_membership_id));
            if ($ht) {
                if ($ht->nominal_tetap !== null) {
                    $hargaFinal = (float) $ht->nominal_tetap;
                } elseif ($ht->persen_diskon !== null) {
                    $hargaFinal = round($hargaJual * (1 - (float) $ht->persen_diskon / 100), 2);
                } elseif ($ht->harga !== null) {
                    $hargaFinal = (float) $ht->harga;
                }
            }
        } elseif ($filterTier === 'agen') {
            $tierLabel = 'Agen';
            $ht = $p->hargaTier->first(fn ($h) => $h->tipe_konsumen === 'agen');
            if ($ht) {
                if ($ht->nominal_tetap !== null) {
                    $hargaFinal = (float) $ht->nominal_tetap;
                } elseif ($ht->persen_diskon !== null) {
                    $hargaFinal = round($hargaJual * (1 - (float) $ht->persen_diskon / 100), 2);
                }
            }
        } elseif (str_starts_with($filterTier, 'tier_')) {
            $tierId = (int) str_replace('tier_', '', $filterTier);
            $tierObj = TierMembership::find($tierId);
            $tierLabel = $tierObj ? 'Tier '.$tierObj->nama : 'Tier Khusus';

            $ht = $p->hargaTier->first(fn ($h) => (int) $h->tier_membership_id === $tierId);
            if ($ht) {
                if ($ht->nominal_tetap !== null) {
                    $hargaFinal = (float) $ht->nominal_tetap;
                } elseif ($ht->persen_diskon !== null) {
                    $hargaFinal = round($hargaJual * (1 - (float) $ht->persen_diskon / 100), 2);
                } elseif ($ht->harga !== null) {
                    $hargaFinal = (float) $ht->harga;
                }
            } elseif ($tierObj && (float) $tierObj->diskon_persen > 0) {
                $diskon = round(($hargaJual * (float) $tierObj->diskon_persen) / 100, 2);
                $hargaFinal = max(0, $hargaJual - $diskon);
            }
        }

        return [
            'harga' => $hargaFinal,
            'label' => $tierLabel,
        ];
    }

    public function copySingleProduk(int $produkId): void
    {
        $cabangId = session('cabang_id');
        $p = Produk::with([
            'skuVariants',
            'hargaTier.tierMembership',
            'kategoriRelasi',
            'brand',
            'kualitas',
            'tipeHps',
            'stokItems' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->with('rak'),
        ])->find($produkId);

        if (! $p) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan.']);

            return;
        }

        $tierInfo = $this->resolveHargaTierProduk($p);
        $hargaFmt = 'Rp '.number_format($tierInfo['harga'], 0, ',', '.');
        $text = $this->formatTeksProduk($p, $this->salinOptions);

        $this->dispatch('salin-teks', teks: $text, message: "Harga '{$p->nama}' ({$hargaFmt}) berhasil disalin!");
    }

    public function openSalinDataModal(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $this->showSalinDataModal = true;
    }

    public function closeSalinDataModal(): void
    {
        $this->showSalinDataModal = false;
    }

    public function formatTeksProduk(Produk $p, array $options): string
    {
        $hasNama = ! empty($options['nama']);
        $hasHarga = ! empty($options['harga']);
        $hasSku = ! empty($options['sku']);
        $hasKualitas = ! empty($options['kualitas']);
        $hasKompatibilitas = ! empty($options['kompatibilitas']);
        $hasKondisi = ! empty($options['kondisi']);
        $hasStok = ! empty($options['stok']);
        $hasRak = ! empty($options['rak']);
        $hasKategori = ! empty($options['kategori']);
        $hasBrand = ! empty($options['brand']);
        $hasGaransi = ! empty($options['garansi']);
        $hasDeskripsi = ! empty($options['deskripsi']);

        $tierOption = $options['tier'] ?? 'default';
        $hargaLines = [];

        if ($hasHarga) {
            if ($tierOption === 'semua') {
                $htRetail = $this->resolveHargaTierProduk($p, 'retail');
                $htReseller = $this->resolveHargaTierProduk($p, 'reseller');
                $htAgen = $this->resolveHargaTierProduk($p, 'agen');
                $hargaLines[] = 'Retail: Rp '.number_format($htRetail['harga'], 0, ',', '.');
                $hargaLines[] = 'Reseller: Rp '.number_format($htReseller['harga'], 0, ',', '.');
                $hargaLines[] = 'Agen: Rp '.number_format($htAgen['harga'], 0, ',', '.');

                if ($p->relationLoaded('hargaTier')) {
                    $extraTiers = $p->hargaTier->filter(fn ($ht) => ! empty($ht->tier_membership_id) && $ht->tierMembership?->is_active);
                    foreach ($extraTiers as $ht) {
                        $tmName = $ht->tierMembership->nama;
                        $res = $this->resolveHargaTierProduk($p, 'tier_'.$ht->tier_membership_id);
                        $hargaLines[] = "{$tmName}: Rp ".number_format($res['harga'], 0, ',', '.');
                    }
                }
            } else {
                $filterTier = $tierOption === 'default' ? null : $tierOption;
                $tierInfo = $this->resolveHargaTierProduk($p, $filterTier);
                // Tanpa keterangan tier seperti (Retail Standar) - pelanggan tidak perlu tahu itu tier apa
                $hargaLines[] = 'Rp '.number_format($tierInfo['harga'], 0, ',', '.');
            }
        }

        $sku = $p->relationLoaded('skuVariants') ? $p->skuVariants->first()?->sku : null;
        $sku = $sku ?? $p->barcode ?? ($p->getAttribute('sku') ?: null);

        $stok = $p->relationLoaded('stokItems') ? $p->stokItems->sum('jumlah') : $p->stok_total;
        $raks = $p->relationLoaded('stokItems') ? $p->stokItems->map(fn ($s) => $s->rak ? $s->rak->kode : null)->filter()->unique()->implode(', ') : null;
        $brand = $p->brand?->nama ?? (is_string($p->brand) ? $p->brand : null);
        $kat = $p->kategoriRelasi?->nama ?? $p->kategori;
        $kualitas = $p->kualitas?->nama ?? ($p->kualitas_id ? KualitasProduk::where('id', $p->kualitas_id)->value('nama') : null);

        $kompatibel = trim(($p->brand_kompatibel ?? '').' '.($p->model_kompatibel ?? ''));
        if (empty($kompatibel) && ! empty($p->kompatibilitas_hp) && is_array($p->kompatibilitas_hp)) {
            $kompatibel = collect($p->kompatibilitas_hp)->map(fn ($k) => trim(($k['merk'] ?? '').' '.($k['model'] ?? '')))->filter()->implode(', ');
        }
        if (empty($kompatibel) && $p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) {
            $kompatibel = $p->tipeHps->map(fn ($t) => trim("{$t->merk} {$t->model}"))->filter()->implode(', ');
        }

        $kondisi = ! empty($p->kondisi) ? ucfirst($p->kondisi) : null;
        $garansi = ! empty($p->garansi) ? $p->garansi.' bln' : null;
        $deskripsi = ! empty($p->deskripsi) ? trim(strip_tags($p->deskripsi)) : null;

        $gaya = $options['gaya'] ?? 'ringkas';

        // Format 1 baris per produk dipisahkan oleh strip (-)
        if ($gaya === 'ringkas') {
            $parts = [];
            if ($hasNama) {
                $parts[] = "- *{$p->nama}*";
            }
            if ($hasSku && ! empty($sku)) {
                $parts[] = "[{$sku}]";
            }
            if (! empty($hargaLines)) {
                $parts[] = implode(' - ', $hargaLines);
            }
            if ($hasKualitas && ! empty($kualitas)) {
                $parts[] = "Kualitas: {$kualitas}";
            }
            if ($hasKompatibilitas && ! empty($kompatibel)) {
                $parts[] = "Kompatibel: {$kompatibel}";
            }
            if ($hasKondisi && ! empty($kondisi)) {
                $parts[] = "Kondisi: {$kondisi}";
            }
            if ($hasStok) {
                $parts[] = "Stok: {$stok}";
            }
            if ($hasRak && ! empty($raks)) {
                $parts[] = "Rak: {$raks}";
            }
            if ($hasBrand && ! empty($brand)) {
                $parts[] = "Brand: {$brand}";
            }
            if ($hasKategori && ! empty($kat)) {
                $parts[] = "Kategori: {$kat}";
            }
            if ($hasGaransi && ! empty($garansi)) {
                $parts[] = "Garansi: {$garansi}";
            }
            if ($hasDeskripsi && ! empty($deskripsi)) {
                $parts[] = "Catatan: {$deskripsi}";
            }

            if (empty($parts)) {
                return "- {$p->nama}";
            }

            $first = array_shift($parts);
            if (! str_starts_with($first, '- ')) {
                $first = "- {$first}";
            }
            array_unshift($parts, $first);

            return implode(' - ', $parts);
        }

        // Susun baris rapi terstruktur dengan bullet strip (-)
        $lines = [];

        $titleParts = [];
        if ($hasNama) {
            $titleParts[] = "*{$p->nama}*";
        }
        if ($hasSku && ! empty($sku)) {
            $titleParts[] = "[{$sku}]";
        }
        if (! empty($titleParts)) {
            $lines[] = '- '.implode(' ', $titleParts);
        }

        foreach ($hargaLines as $hl) {
            $lines[] = "  - {$hl}";
        }
        if ($hasKualitas && ! empty($kualitas)) {
            $lines[] = "  - Kualitas: {$kualitas}";
        }
        if ($hasKompatibilitas && ! empty($kompatibel)) {
            $lines[] = "  - Kompatibel: {$kompatibel}";
        }
        if ($hasKondisi && ! empty($kondisi)) {
            $lines[] = "  - Kondisi: {$kondisi}";
        }
        if ($hasStok) {
            $lines[] = "  - Stok: {$stok}";
        }
        if ($hasRak && ! empty($raks)) {
            $lines[] = "  - Rak: {$raks}";
        }
        if ($hasBrand && ! empty($brand)) {
            $lines[] = "  - Brand: {$brand}";
        }
        if ($hasKategori && ! empty($kat)) {
            $lines[] = "  - Kategori: {$kat}";
        }
        if ($hasGaransi && ! empty($garansi)) {
            $lines[] = "  - Garansi: {$garansi}";
        }
        if ($hasDeskripsi && ! empty($deskripsi)) {
            $lines[] = "  - Catatan: {$deskripsi}";
        }

        return implode("\n", $lines) ?: "- {$p->nama}";
    }

    public function eksekusiSalinData(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $cabangId = session('cabang_id');
        $produks = Produk::with([
            'skuVariants',
            'hargaTier.tierMembership',
            'kategoriRelasi',
            'brand',
            'kualitas',
            'tipeHps',
            'stokItems' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->with('rak'),
        ])
            ->whereIn('id', $this->selectedProdukIds)
            ->orderBy('nama')
            ->get();

        if ($produks->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk terpilih tidak ditemukan.']);

            return;
        }

        $isTsv = ($this->salinOptions['format'] ?? 'teks') === 'tsv';
        $lines = [];

        if ($isTsv) {
            $headers = [];
            if (! empty($this->salinOptions['nama'])) {
                $headers[] = 'Nama Produk';
            }
            if (! empty($this->salinOptions['sku'])) {
                $headers[] = 'SKU';
            }
            if (! empty($this->salinOptions['harga'])) {
                $headers[] = 'Harga';
            }
            if (! empty($this->salinOptions['kualitas'])) {
                $headers[] = 'Kualitas';
            }
            if (! empty($this->salinOptions['kompatibilitas'])) {
                $headers[] = 'Kompatibilitas';
            }
            if (! empty($this->salinOptions['kondisi'])) {
                $headers[] = 'Kondisi';
            }
            if (! empty($this->salinOptions['stok'])) {
                $headers[] = 'Stok Ready';
            }
            if (! empty($this->salinOptions['rak'])) {
                $headers[] = 'Lokasi Rak';
            }
            if (! empty($this->salinOptions['kategori'])) {
                $headers[] = 'Kategori';
            }
            if (! empty($this->salinOptions['brand'])) {
                $headers[] = 'Brand';
            }
            if (! empty($this->salinOptions['garansi'])) {
                $headers[] = 'Garansi';
            }
            if (! empty($this->salinOptions['deskripsi'])) {
                $headers[] = 'Deskripsi';
            }
            $lines[] = implode("\t", $headers);

            foreach ($produks as $p) {
                $cols = [];
                $tierInfo = $this->resolveHargaTierProduk($p);
                $sku = $p->relationLoaded('skuVariants') ? $p->skuVariants->first()?->sku : null;
                $sku = $sku ?? $p->barcode ?? ($p->getAttribute('sku') ?: null);

                $kualitas = $p->kualitas?->nama ?? ($p->kualitas_id ? KualitasProduk::where('id', $p->kualitas_id)->value('nama') : '-');
                $kompatibel = trim(($p->brand_kompatibel ?? '').' '.($p->model_kompatibel ?? ''));
                if (empty($kompatibel) && ! empty($p->kompatibilitas_hp) && is_array($p->kompatibilitas_hp)) {
                    $kompatibel = collect($p->kompatibilitas_hp)->map(fn ($k) => trim(($k['merk'] ?? '').' '.($k['model'] ?? '')))->filter()->implode(', ');
                }
                if (empty($kompatibel) && $p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) {
                    $kompatibel = $p->tipeHps->map(fn ($t) => trim("{$t->merk} {$t->model}"))->filter()->implode(', ');
                }

                if (! empty($this->salinOptions['nama'])) {
                    $cols[] = $p->nama;
                }
                if (! empty($this->salinOptions['sku'])) {
                    $cols[] = $sku ?? '-';
                }
                if (! empty($this->salinOptions['harga'])) {
                    $cols[] = (string) $tierInfo['harga'];
                }
                if (! empty($this->salinOptions['kualitas'])) {
                    $cols[] = $kualitas ?: '-';
                }
                if (! empty($this->salinOptions['kompatibilitas'])) {
                    $cols[] = $kompatibel ?: '-';
                }
                if (! empty($this->salinOptions['kondisi'])) {
                    $cols[] = $p->kondisi ? ucfirst($p->kondisi) : '-';
                }
                if (! empty($this->salinOptions['stok'])) {
                    $cols[] = (string) $p->stokItems->sum('jumlah');
                }
                if (! empty($this->salinOptions['rak'])) {
                    $rak = $p->stokItems->map(fn ($s) => $s->rak ? $s->rak->kode : null)->filter()->unique()->implode(', ');
                    $cols[] = $rak ?: '-';
                }
                if (! empty($this->salinOptions['kategori'])) {
                    $cols[] = $p->kategoriRelasi?->nama ?? $p->kategori ?? '-';
                }
                if (! empty($this->salinOptions['brand'])) {
                    $cols[] = $p->brand?->nama ?? (is_string($p->brand) ? $p->brand : '-');
                }
                if (! empty($this->salinOptions['garansi'])) {
                    $cols[] = $p->garansi ? $p->garansi.' bln' : '-';
                }
                if (! empty($this->salinOptions['deskripsi'])) {
                    $cols[] = $p->deskripsi ? str_replace(["\r", "\n", "\t"], ' ', strip_tags($p->deskripsi)) : '-';
                }
                $lines[] = implode("\t", $cols);
            }
        } else {
            foreach ($produks as $p) {
                $lines[] = $this->formatTeksProduk($p, $this->salinOptions);
            }
        }

        $separator = $isTsv ? "\n" : "\n\n";
        $text = implode($separator, $lines);

        $this->dispatch('salin-teks', teks: $text, message: "{$produks->count()} data produk berhasil disalin ke clipboard!");
        $this->showSalinDataModal = false;
    }

    public function kirimLangsungWa(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $cabangId = session('cabang_id');
        $produks = Produk::with([
            'skuVariants',
            'hargaTier.tierMembership',
            'kategoriRelasi',
            'brand',
            'kualitas',
            'tipeHps',
            'stokItems' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->with('rak'),
        ])
            ->whereIn('id', $this->selectedProdukIds)
            ->orderBy('nama')
            ->get();

        if ($produks->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk terpilih tidak ditemukan.']);

            return;
        }

        $lines = [];
        foreach ($produks as $p) {
            $lines[] = $this->formatTeksProduk($p, $this->salinOptions);
        }

        $text = implode("\n\n", $lines);
        $waLink = WhatsAppHelper::buatLink($this->waNomorTujuan ?: null, $text);

        $this->dispatch('salin-teks', teks: $text, message: "{$produks->count()} data produk disalin & membuka WhatsApp...");
        $this->dispatch('buka-tab-baru', url: $waLink);
        $this->showSalinDataModal = false;
    }

    public function salinHargaTerpilih(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $cabangId = session('cabang_id');
        $produks = Produk::with([
            'skuVariants',
            'hargaTier.tierMembership',
            'kategoriRelasi',
            'brand',
            'kualitas',
            'tipeHps',
            'stokItems' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->with('rak'),
        ])
            ->whereIn('id', $this->selectedProdukIds)
            ->orderBy('nama')
            ->get();

        if ($produks->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk terpilih tidak ditemukan.']);

            return;
        }

        $lines = [];
        foreach ($produks as $p) {
            $lines[] = $this->formatTeksProduk($p, $this->salinOptions);
        }

        // Pisahkan tiap produk dengan 1 baris kosong (\n\n) agar rapi di WhatsApp
        $text = implode("\n\n", $lines);

        $this->dispatch('salin-teks', teks: $text, message: "{$produks->count()} harga produk berhasil disalin ke clipboard!");
    }

    public function cetakBarcodeTerpilih(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $ids = implode(',', $this->selectedProdukIds);
        $url = route('barcode.print').'?ids='.$ids;
        $this->dispatch('buka-tab-baru', url: $url);
    }

    public function hapusProdukMasal(): void
    {
        if (! $this->isSuperAdmin()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang berhak menghapus master data produk.']);

            return;
        }

        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih produk yang akan dihapus terlebih dahulu.']);

            return;
        }

        $produks = Produk::whereIn('id', $this->selectedProdukIds)->get();
        if ($produks->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak ada produk valid yang ditemukan.']);

            return;
        }

        $countPermanen = 0;
        $countNonaktif = 0;
        $countGagalStok = 0;
        $imgService = app(ProductImageService::class);

        foreach ($produks as $produk) {
            $produkId = $produk->id;

            // 1. Cek sisa stok fisik
            $stokFisik = (int) StokItem::where('produk_id', $produkId)->sum('jumlah');
            if ($stokFisik > 0) {
                $countGagalStok++;

                continue;
            }

            // 2. Cek riwayat transaksi/mutasi (hanya transaksi sah yang terjadi sejak produk dibuat)
            $prodCreatedAt = $produk->created_at;
            $validTime = fn ($q) => $prodCreatedAt ? $q->where('created_at', '>=', $prodCreatedAt->copy()->subSeconds(30)) : $q;

            $hasTransaksi = Schema::hasTable('transaksi_item') && DB::table('transaksi_item')->where('produk_id', $produkId)->where($validTime)->exists();
            $hasPo = Schema::hasTable('purchase_order_item') && DB::table('purchase_order_item')->where('produk_id', $produkId)->where($validTime)->exists();
            $hasServis = (Schema::hasTable('tiket_servis_item') && DB::table('tiket_servis_item')->where('produk_id', $produkId)->where($validTime)->exists())
                || (Schema::hasTable('servis_sparepart') && DB::table('servis_sparepart')->where('produk_id', $produkId)->where($validTime)->exists());
            $hasTransfer = Schema::hasTable('stok_transfer_item') && DB::table('stok_transfer_item')->where('produk_id', $produkId)->where($validTime)->exists();
            $hasOpname = Schema::hasTable('stok_opname_item') && DB::table('stok_opname_item')->where('produk_id', $produkId)->where($validTime)->exists();

            if ($hasTransaksi || $hasPo || $hasServis || $hasTransfer || $hasOpname) {
                $produk->update(['is_active' => false]);
                activity()
                    ->performedOn($produk)
                    ->causedBy(auth()->user())
                    ->log("Produk '{$produk->nama}' dinonaktifkan via aksi masal karena memiliki riwayat transaksi/mutasi.");
                $countNonaktif++;

                continue;
            }

            // 3. Hapus permanen
            try {
                DB::transaction(function () use ($produk, $produkId, $imgService) {
                    HargaTier::where('produk_id', $produkId)->delete();
                    StokItem::where('produk_id', $produkId)->delete();
                    SkuVariant::where('produk_id', $produkId)->delete();
                    if (Schema::hasTable('sid_import_maps')) {
                        DB::table('sid_import_maps')->where('entity_type', 'produk')->where('entity_id', $produkId)->delete();
                    }

                    if (! empty($produk->foto)) {
                        $fotos = is_array($produk->foto) ? $produk->foto : json_decode((string) $produk->foto, true);
                        if (is_array($fotos)) {
                            foreach ($fotos as $f) {
                                if (isset($f['url'])) {
                                    $imgService->hapusFoto($f['url'], $f['thumb'] ?? null);
                                }
                            }
                        }
                    }

                    $produk->forceDelete();
                });
                $countPermanen++;
            } catch (\Throwable $e) {
                // skip on error
            }
        }

        $this->selectedProdukIds = [];
        $this->selectAll = false;

        $msgParts = [];
        if ($countPermanen > 0) {
            $msgParts[] = "{$countPermanen} dihapus permanen";
        }
        if ($countNonaktif > 0) {
            $msgParts[] = "{$countNonaktif} dinonaktifkan (karena riwayat transaksi)";
        }
        if ($countGagalStok > 0) {
            $msgParts[] = "{$countGagalStok} dilewati (masih ada sisa stok fisik)";
        }

        $type = ($countPermanen > 0 || $countNonaktif > 0) ? 'success' : 'error';
        $pesan = ! empty($msgParts)
            ? 'Aksi masal selesai: '.implode(', ', $msgParts).'.'
            : 'Tidak ada produk yang berhasil diproses.';

        $this->dispatch('alert', ['type' => $type, 'message' => $pesan]);
    }

    public function hitungOtomatisParameterEdit(): void
    {
        if (! $this->editProdukId) {
            return;
        }

        $cabangId = session('cabang_id');
        $res = app(ProcurementService::class)->hitungParameterProdukOtomatis($this->editProdukId, $cabangId, 90);

        if ($res) {
            $this->editProdukForm['abc_class'] = $res['rekomendasi_abc'];
            $this->editProdukForm['reorder_point'] = $res['rekomendasi_rop'];
            $this->editProdukForm['min_stock'] = $res['rekomendasi_min'];
            $this->editProdukForm['max_stock'] = $res['rekomendasi_max'];
            $this->autoAbcKeterangan = $res['keterangan'] ?? '';

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Kelas {$res['rekomendasi_abc']} dihitung otomatis (ADU: {$res['adu']}/hari, ROP: {$res['rekomendasi_rop']})",
            ]);
        }
    }

    // ===== FIND & REPLACE NAMA PRODUK =====
    public function openFindReplaceModal(): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengedit produk secara masal.')) {
            return;
        }

        $this->findReplaceField = 'nama';
        $this->findText = '';
        $this->replaceText = '';
        $this->findReplaceCaseSensitive = false;
        $this->findReplacePreviewCount = 0;
        $this->findReplaceHasPreviewed = false;
        $this->showFindReplaceModal = true;
    }

    public function closeFindReplaceModal(): void
    {
        $this->showFindReplaceModal = false;
    }

    public function previewFindReplace(): void
    {
        if (trim($this->findText) === '') {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Teks yang dicari tidak boleh kosong.']);

            return;
        }

        $field = in_array($this->findReplaceField, ['nama', 'brand_kompatibel', 'model_kompatibel'], true)
            ? $this->findReplaceField
            : 'nama';

        $query = Produk::query();
        if ($this->findReplaceCaseSensitive) {
            $query->where($field, 'like', '%'.$this->findText.'%');
        } else {
            $query->whereRaw('LOWER('.$field.') LIKE ?', ['%'.mb_strtolower($this->findText).'%']);
        }

        $this->findReplacePreviewCount = $query->count();
        $this->findReplaceHasPreviewed = true;
    }

    public function executeFindReplace(): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengedit produk secara masal.')) {
            return;
        }

        if (trim($this->findText) === '') {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Teks yang dicari tidak boleh kosong.']);

            return;
        }

        $field = in_array($this->findReplaceField, ['nama', 'brand_kompatibel', 'model_kompatibel'], true)
            ? $this->findReplaceField
            : 'nama';

        $products = Produk::query();
        if ($this->findReplaceCaseSensitive) {
            $products->where($field, 'like', '%'.$this->findText.'%');
        } else {
            $products->whereRaw('LOWER('.$field.') LIKE ?', ['%'.mb_strtolower($this->findText).'%']);
        }

        $count = 0;
        foreach ($products->get() as $produk) {
            $original = (string) $produk->{$field};
            if ($this->findReplaceCaseSensitive) {
                $new = str_replace($this->findText, $this->replaceText, $original);
            } else {
                $new = str_ireplace($this->findText, $this->replaceText, $original);
            }
            if ($new !== $original) {
                $produk->{$field} = $new;
                $produk->save();
                $count++;
            }
        }

        $this->showFindReplaceModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => "Find & Replace selesai: {$count} produk diperbarui."]);
        $this->resetPage();
    }

    public function openBulkEditModal(): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengedit produk secara masal.')) {
            return;
        }

        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $this->bulkEditFields = [
            'ikon' => false,
            'kategori_id' => false,
            'brand_id' => false,
            'kualitas_id' => false,
            'kondisi' => false,
            'satuan' => false,
            'abc_class' => false,
            'is_active' => false,
            'harga_fleksibel' => false,
            'sn' => false,
            'penyesuaian_harga' => false,
            'rak_id' => false,
            'gudang_id' => false,
            'tipe_hp' => false,
            'min_stock' => false,
            'kena_pajak' => false,
        ];

        $this->bulkEditForm = [
            'ikon' => '',
            'kategori_id' => null,
            'brand_id' => null,
            'kualitas_id' => null,
            'kondisi' => 'baru',
            'satuan' => 'pcs',
            'abc_class' => 'B',
            'is_active' => 1,
            'harga_fleksibel' => 0,
            'sn' => 0,
            'tipe_penyesuaian_harga' => 'margin_persen',
            'nilai_penyesuaian_harga' => 0,
            'rak_id' => null,
            'gudang_id' => null,
            'tipe_hp_ids' => [],
            'tipe_hp_mode' => 'tambah',
            'min_stock' => 0,
            'reorder_point' => 0,
            'kena_pajak' => 1,
        ];

        $this->showBulkEditModal = true;
    }

    public function closeBulkEditModal(): void
    {
        $this->showBulkEditModal = false;
    }

    public function simpanBulkEdit(): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengedit produk secara masal.')) {
            return;
        }

        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $activeFields = array_filter($this->bulkEditFields);
        if (empty($activeFields)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Centang minimal satu kolom yang ingin diubah secara masal.']);

            return;
        }

        $produks = Produk::whereIn('id', $this->selectedProdukIds)->get();
        if ($produks->isEmpty()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak ada produk terpilih yang valid.']);

            return;
        }

        $kategoriNama = null;
        if (! empty($this->bulkEditFields['kategori_id']) && $this->bulkEditForm['kategori_id']) {
            $kategoriNama = KategoriProduk::find($this->bulkEditForm['kategori_id'])?->nama;
        }

        $brandKompatibel = null;
        if (! empty($this->bulkEditFields['brand_id']) && $this->bulkEditForm['brand_id']) {
            $brandKompatibel = Brand::find($this->bulkEditForm['brand_id'])?->nama;
        }

        $targetRakId = ! empty($activeFields['rak_id']) ? ($this->bulkEditForm['rak_id'] ?: null) : null;
        $pindahRak = ! empty($activeFields['rak_id']);
        $targetRak = $targetRakId ? Rak::find($targetRakId) : null;
        $cabangId = session('cabang_id');

        DB::transaction(function () use ($produks, $activeFields, $kategoriNama, $brandKompatibel, $pindahRak, $targetRak, $cabangId) {
            foreach ($produks as $p) {
                $updates = [];

                if (! empty($activeFields['ikon'])) {
                    $ikon = trim((string) ($this->bulkEditForm['ikon'] ?? ''));
                    $updates['ikon'] = $ikon === '' ? null : mb_substr($ikon, 0, 8);
                }

                if (! empty($activeFields['kategori_id'])) {
                    $updates['kategori_id'] = $this->bulkEditForm['kategori_id'] ?: null;
                    if ($kategoriNama) {
                        $updates['kategori'] = $kategoriNama;
                    }
                }

                if (! empty($activeFields['brand_id'])) {
                    $updates['brand_id'] = $this->bulkEditForm['brand_id'] ?: null;
                    if ($brandKompatibel) {
                        $updates['brand_kompatibel'] = $brandKompatibel;
                    }
                }

                if (! empty($activeFields['kualitas_id'])) {
                    $updates['kualitas_id'] = $this->bulkEditForm['kualitas_id'] ?: null;
                }

                if (! empty($activeFields['supplier_id'])) {
                    $updates['supplier_id'] = $this->bulkEditForm['supplier_id'] ?: null;
                }

                if (! empty($activeFields['kondisi'])) {
                    $updates['kondisi'] = $this->bulkEditForm['kondisi'];
                }

                if (! empty($activeFields['satuan'])) {
                    $updates['satuan'] = $this->bulkEditForm['satuan'];
                }

                if (! empty($activeFields['abc_class'])) {
                    $updates['abc_class'] = $this->bulkEditForm['abc_class'];
                }

                if (! empty($activeFields['is_active'])) {
                    $updates['is_active'] = (bool) $this->bulkEditForm['is_active'];
                }

                if (! empty($activeFields['harga_fleksibel'])) {
                    $updates['harga_fleksibel'] = (bool) $this->bulkEditForm['harga_fleksibel'];
                }

                if (! empty($activeFields['sn'])) {
                    $updates['sn'] = (bool) $this->bulkEditForm['sn'];
                }

                if (! empty($activeFields['penyesuaian_harga'])) {
                    $tipe = $this->bulkEditForm['tipe_penyesuaian_harga'] ?? 'margin_persen';
                    $nilai = (float) $this->bulkEditForm['nilai_penyesuaian_harga'];
                    $hargaBeli = (float) $p->harga_beli;
                    $hargaJual = (float) $p->harga_jual_retail;

                    if ($tipe === 'margin_persen') {
                        $updates['margin_persen'] = $nilai;
                        if ($hargaBeli > 0) {
                            $updates['harga_jual_retail'] = round($hargaBeli * (1 + ($nilai / 100)));
                        }
                    } elseif ($tipe === 'tambah_persen') {
                        $updates['harga_jual_retail'] = round($hargaJual * (1 + ($nilai / 100)));
                    } elseif ($tipe === 'potong_persen') {
                        $updates['harga_jual_retail'] = max(0, round($hargaJual * (1 - ($nilai / 100))));
                    } elseif ($tipe === 'tambah_nominal') {
                        $updates['harga_jual_retail'] = max(0, $hargaJual + $nilai);
                    } elseif ($tipe === 'potong_nominal') {
                        $updates['harga_jual_retail'] = max(0, $hargaJual - $nilai);
                    }

                    if (isset($updates['harga_jual_retail'])) {
                        HargaTier::updateOrCreate(
                            ['produk_id' => $p->id, 'tipe_konsumen' => 'retail'],
                            ['nominal_tetap' => $updates['harga_jual_retail']]
                        );
                    }
                }

                if (! empty($activeFields['min_stock'])) {
                    $minStock = max(0, (int) $this->bulkEditForm['min_stock']);
                    $reorderPoint = max(0, (int) $this->bulkEditForm['reorder_point']);
                    $updates['min_stock'] = $minStock;
                    $updates['reorder_point'] = $reorderPoint;
                    StokItem::where('produk_id', $p->id)->update(['jumlah_minimum' => $minStock]);
                }

                if (! empty($activeFields['kena_pajak'])) {
                    $updates['kena_pajak'] = (bool) $this->bulkEditForm['kena_pajak'];
                }

                if (! empty($updates)) {
                    $p->update($updates);
                }

                if (! empty($activeFields['gudang_id'])) {
                    $gudangId = (int) $this->bulkEditForm['gudang_id'];
                    if ($gudangId > 0 && Gudang::where('id', $gudangId)->exists()) {
                        $variantId = $p->skuVariants()->value('id');
                        $minStock = isset($updates['min_stock']) ? $updates['min_stock'] : ($p->min_stock ?? 0);
                        StokItem::firstOrCreate(
                            [
                                'produk_id' => $p->id,
                                'sku_variant_id' => $variantId,
                                'gudang_id' => $gudangId,
                            ],
                            [
                                'jumlah' => 0,
                                'jumlah_minimum' => $minStock,
                            ]
                        );
                    }
                }

                if (! empty($activeFields['tipe_hp'])) {
                    $tipeHpIds = array_values(array_filter(array_map('intval', (array) ($this->bulkEditForm['tipe_hp_ids'] ?? []))));
                    $mode = $this->bulkEditForm['tipe_hp_mode'] ?? 'tambah';
                    if ($mode === 'ganti') {
                        $p->tipeHps()->sync($tipeHpIds);
                    } else {
                        $p->tipeHps()->syncWithoutDetaching($tipeHpIds);
                    }

                    $p->load('tipeHps');
                    if ($p->tipeHps->isNotEmpty()) {
                        $modelKompatibel = $p->tipeHps->pluck('model')->filter()->unique()->values()->implode(', ');
                        $brandKompatibel = $p->tipeHps->pluck('merk')->filter()->unique()->values()->implode(', ');
                        $kompatibilitasHp = $p->tipeHps->map(fn ($t) => [
                            'merk' => $t->merk,
                            'model' => $t->model,
                            'nama' => $t->nama,
                            'kode_produk' => $t->kode_produk,
                        ])->toArray();
                        $p->update([
                            'model_kompatibel' => $modelKompatibel ?: null,
                            'brand_kompatibel' => $brandKompatibel ?: null,
                            'kompatibilitas_hp' => $kompatibilitasHp,
                        ]);
                    } else {
                        $p->update([
                            'model_kompatibel' => null,
                            'brand_kompatibel' => null,
                            'kompatibilitas_hp' => null,
                        ]);
                    }
                }

                if ($pindahRak) {
                    if ($targetRak) {
                        $variantId = $p->skuVariants()->value('id');
                        $stok = StokItem::where('produk_id', $p->id)
                            ->where('gudang_id', $targetRak->gudang_id)
                            ->first();

                        if (! $stok) {
                            $stok = StokItem::create([
                                'produk_id' => $p->id,
                                'gudang_id' => $targetRak->gudang_id,
                                'sku_variant_id' => $variantId,
                                'jumlah' => 0,
                                'jumlah_minimum' => $p->stok_minimum ?? 0,
                                'rak_id' => $targetRak->id,
                            ]);
                        } else {
                            $stok->update(['rak_id' => $targetRak->id]);
                            if (is_null($stok->sku_variant_id) && $variantId) {
                                $stok->update(['sku_variant_id' => $variantId]);
                            }
                        }
                    } else {
                        StokItem::where('produk_id', $p->id)
                            ->when($cabangId, fn ($q) => $q->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))
                            ->update(['rak_id' => null]);
                    }
                }
            }
        });

        activity()
            ->causedBy(auth()->user())
            ->log('Bulk edit diterapkan pada '.count($produks).' master produk.');

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Berhasil memperbarui '.count($produks).' produk terpilih secara masal.',
        ]);

        $this->selectedProdukIds = [];
        $this->selectAll = false;
        $this->showBulkEditModal = false;
    }

    public function duplikatProduk(int $id): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin menduplikasi produk.')) {
            return;
        }

        $source = Produk::with(['hargaTier', 'skuVariants', 'satuanKonversi', 'tipeHps', 'produkKompatibel'])->find($id);
        if (! $source) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan.']);

            return;
        }

        try {
            $clone = DB::transaction(function () use ($source) {
                // Bersihkan suffix salinan lama untuk mencegah penumpukan "... (Salinan) (Salinan)"
                $cleanBase = trim(preg_replace('/\s*\(Salinan(?:\s+\d+)?\)$/i', '', $source->nama));

                $existingNames = Produk::where('nama', $cleanBase)
                    ->orWhere('nama', 'like', $cleanBase.' (Salinan%')
                    ->pluck('nama')
                    ->all();

                $taken = [];
                $pattern = '#^'.preg_quote($cleanBase, '#').'\s*\(Salinan(?:\s+(\d+))?\)$#i';
                foreach ($existingNames as $name) {
                    if (preg_match($pattern, $name, $matches)) {
                        $taken[] = isset($matches[1]) ? (int) $matches[1] : 1;
                    }
                }

                if (! in_array(1, $taken, true)) {
                    $uniqueName = $cleanBase.' (Salinan)';
                } else {
                    $nextNum = (! empty($taken) ? max($taken) : 1) + 1;
                    $uniqueName = $cleanBase.' (Salinan '.$nextNum.')';
                }

                $sourceVariant = $source->skuVariants->first();
                $cleanSku = $sourceVariant?->sku
                    ? preg_replace('/-COPY(-\d+)?$/i', '', $sourceVariant->sku)
                    : 'SKU-'.strtoupper(Str::random(6));

                $newProduk = $source->replicate([
                    'slug',
                    'barcode',
                ]);
                $newProduk->nama = $uniqueName;
                $newProduk->save();

                $newSku = $cleanSku.'-COPY-'.$newProduk->id;
                $counter = 1;
                while (SkuVariant::where('sku', $newSku)->exists()) {
                    $newSku = $cleanSku.'-COPY-'.$newProduk->id.'-'.$counter++;
                }

                SkuVariant::create([
                    'produk_id' => $newProduk->id,
                    'sku' => $newSku,
                    'nama_varian' => $sourceVariant?->nama_varian ?? 'Default',
                    'satuan_kode' => $sourceVariant?->satuan_kode ?? ($newProduk->satuan ?: 'pcs'),
                    'harga_beli' => $newProduk->harga_beli,
                    'harga_jual_retail' => $newProduk->harga_jual_retail,
                    'is_active' => true,
                ]);

                foreach ($source->hargaTier as $ht) {
                    $newHt = $ht->replicate();
                    $newHt->produk_id = $newProduk->id;
                    $newHt->save();
                }

                if ($source->tipeHps->isNotEmpty()) {
                    $newProduk->tipeHps()->sync($source->tipeHps->pluck('id'));
                }

                if ($source->produkKompatibel->isNotEmpty()) {
                    $newProduk->produkKompatibel()->sync($source->produkKompatibel->pluck('id'));
                }

                foreach ($source->satuanKonversi as $sk) {
                    $newSk = $sk->replicate();
                    $newSk->produk_id = $newProduk->id;
                    $newSk->save();
                }

                activity()
                    ->performedOn($newProduk)
                    ->causedBy(auth()->user())
                    ->log("Menduplikasi produk dari '{$source->nama}' (ID: {$source->id})");

                return $newProduk;
            });

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Produk '{$source->nama}' berhasil diduplikasi sebagai '{$clone->nama}'!",
            ]);

            $this->openEditProdukModal($clone->id);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal menduplikasi produk: '.$e->getMessage(),
            ]);
        }
    }

    public function toggleStatusAktif(int $id): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengubah status produk.')) {
            return;
        }

        $p = Produk::find($id);
        if (! $p) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan.']);

            return;
        }

        $p->is_active = ! $p->is_active;
        $p->save();

        $statusLabel = $p->is_active ? 'diaktifkan' : 'dinonaktifkan';
        activity()
            ->performedOn($p)
            ->causedBy(auth()->user())
            ->log("Status produk '{$p->nama}' diubah menjadi {$statusLabel}.");

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Produk '{$p->nama}' berhasil {$statusLabel}.",
        ]);
    }

    public function bulkSetStatus(bool $status): void
    {
        if (! $this->boleh('wms.create', 'Anda tidak memiliki izin mengubah status produk.')) {
            return;
        }

        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk terlebih dahulu.']);

            return;
        }

        $count = Produk::whereIn('id', $this->selectedProdukIds)->update(['is_active' => $status]);
        $statusLabel = $status ? 'diaktifkan' : 'dinonaktifkan';

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "{$count} produk terpilih berhasil {$statusLabel}.",
        ]);

        $this->selectedProdukIds = [];
        $this->selectAll = false;
    }

    public function autoKlasifikasiAbcTerpilih(): void
    {
        if (empty($this->selectedProdukIds)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih produk terlebih dahulu.']);

            return;
        }

        $cabangId = session('cabang_id');
        $res = app(ProcurementService::class)->sinkronisasiKelasAbcOtomatis($cabangId, $this->selectedProdukIds, 90);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Klasifikasi otomatis selesai untuk {$res['total_updated']} produk terpilih (Kelas A: {$res['breakdown']['A']}, B: {$res['breakdown']['B']}, C: {$res['breakdown']['C']}).",
        ]);
    }

    #[On('wms-auto-abc')]
    public function autoKlasifikasiAbcSemua(): void
    {
        $cabangId = session('cabang_id');
        $res = app(ProcurementService::class)->sinkronisasiKelasAbcOtomatis($cabangId, [], 90);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Klasifikasi WMS otomatis berhasil diterapkan untuk {$res['total_updated']} produk (Kelas A: {$res['breakdown']['A']}, B: {$res['breakdown']['B']}, C: {$res['breakdown']['C']}).",
        ]);
    }

    protected function getFilteredProdukQuery()
    {
        $selectedKategoriIds = [];
        $kategoriNama = null;
        if ($this->filterKategoriId) {
            $kat = KategoriProduk::find($this->filterKategoriId);
            if ($kat) {
                $selectedKategoriIds = $kat->semuaKeturunanIds();
                $kategoriNama = $kat->nama;
            }
        }

        $cabangId = session('cabang_id');

        $query = Produk::with([
            'skuVariants',
            'stokItems' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->with(['gudang', 'rak']),
            'brand',
            'kualitas',
            'supplier',
            'tipeHps',
            'kategoriRelasi',
            'hargaTier.tierMembership',
            'satuanKonversi',
        ])
            ->withExists('stokLogs as has_stok_logs')
            ->withSum([
                'stokItems as total_stok' => fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId))),
            ], 'jumlah')
            ->when($this->produkSearch, function ($q) {
                $term = preg_replace('/\s+/', ' ', trim($this->produkSearch));
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw("REPLACE(produk.nama, '  ', ' ') LIKE ?", ["%{$term}%"])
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
                                $sq->where('barcode', '=', $term)
                                    ->orWhere('sku', '=', $term);
                            })
                            ->select('produk_id')
                        )
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('nama', 'like', "%{$term}%"));
                });
            });

        if (! empty($selectedKategoriIds)) {
            $query->where(function ($q) use ($selectedKategoriIds, $kategoriNama) {
                $q->whereIn('kategori_id', $selectedKategoriIds);
                if ($kategoriNama) {
                    $q->orWhere('kategori', $kategoriNama);
                }
            });
        }

        if ($this->filterBrandId) {
            $query->where('brand_id', $this->filterBrandId);
        }

        if ($this->filterKualitasId) {
            $query->where('kualitas_id', $this->filterKualitasId);
        }

        $merk = trim((string) $this->filterBrandKompatibel);
        $model = trim((string) $this->filterModelKompatibel);

        if ($merk !== '' && $model !== '') {
            $query->where(function ($q) use ($merk, $model) {
                // 1. Kolom langsung produk cocok keduanya secara presisi (atau substring jika multi-kompatibilitas)
                $q->where(function ($sub) use ($merk, $model) {
                    $sub->where(function ($bq) use ($merk) {
                        $bq->where('brand_kompatibel', $merk)
                            ->orWhere('brand_kompatibel', 'like', "%{$merk}%");
                    })->where(function ($mq) use ($model) {
                        $mq->where('model_kompatibel', $model)
                            ->orWhere('model_kompatibel', 'like', "%{$model}%");
                    });
                })
                // 2. Relasi pivot tipe_hp di mana satu record tipe_hp memenuhi merk & model sekaligus
                    ->orWhereHas('tipeHps', function ($th) use ($merk, $model) {
                        $th->where('tipe_hp.merk', $merk)
                            ->where('tipe_hp.model', $model);
                    })
                // 3. JSON kompatibilitas_hp mengandung merk dan model
                    ->orWhere(function ($sub) use ($merk, $model) {
                        $sub->where('kompatibilitas_hp', 'like', "%{$merk}%")
                            ->where('kompatibilitas_hp', 'like', "%{$model}%");
                    })
                // 4. Kompatibilitas silang antar produk (substitusi langsung)
                    ->orWhereHas('produkKompatibel', function ($sub) use ($merk, $model) {
                        $sub->where(function ($sq) use ($merk, $model) {
                            $sq->where(function ($bq) use ($merk) {
                                $bq->where('brand_kompatibel', $merk)->orWhere('brand_kompatibel', 'like', "%{$merk}%");
                            })->where(function ($mq) use ($model) {
                                $mq->where('model_kompatibel', $model)->orWhere('model_kompatibel', 'like', "%{$model}%");
                            })
                                ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.merk', $merk)->where('tipe_hp.model', $model))
                                ->orWhere(fn ($jq) => $jq->where('kompatibilitas_hp', 'like', "%{$merk}%")->where('kompatibilitas_hp', 'like', "%{$model}%"));
                        });
                    })
                    ->orWhereHas('disubstitusiOleh', function ($sub) use ($merk, $model) {
                        $sub->where(function ($sq) use ($merk, $model) {
                            $sq->where(function ($bq) use ($merk) {
                                $bq->where('brand_kompatibel', $merk)->orWhere('brand_kompatibel', 'like', "%{$merk}%");
                            })->where(function ($mq) use ($model) {
                                $mq->where('model_kompatibel', $model)->orWhere('model_kompatibel', 'like', "%{$model}%");
                            })
                                ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.merk', $merk)->where('tipe_hp.model', $model))
                                ->orWhere(fn ($jq) => $jq->where('kompatibilitas_hp', 'like', "%{$merk}%")->where('kompatibilitas_hp', 'like', "%{$model}%"));
                        });
                    });
            });
        } elseif ($merk !== '') {
            $query->where(function ($q) use ($merk) {
                $q->where('brand_kompatibel', $merk)
                    ->orWhere('brand_kompatibel', 'like', "%{$merk}%")
                    ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.merk', $merk))
                    ->orWhere('kompatibilitas_hp', 'like', "%{$merk}%");
            });
        } elseif ($model !== '') {
            $query->where(function ($q) use ($model) {
                $q->where('model_kompatibel', $model)
                    ->orWhere('model_kompatibel', 'like', "%{$model}%")
                    ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.model', $model))
                    ->orWhere('kompatibilitas_hp', 'like', "%{$model}%")
                    ->orWhereHas('produkKompatibel', function ($sub) use ($model) {
                        $sub->where('model_kompatibel', $model)
                            ->orWhere('model_kompatibel', 'like', "%{$model}%")
                            ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.model', $model))
                            ->orWhere('kompatibilitas_hp', 'like', "%{$model}%");
                    })
                    ->orWhereHas('disubstitusiOleh', function ($sub) use ($model) {
                        $sub->where('model_kompatibel', $model)
                            ->orWhere('model_kompatibel', 'like', "%{$model}%")
                            ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.model', $model))
                            ->orWhere('kompatibilitas_hp', 'like', "%{$model}%");
                    });
            });
        } elseif ($this->filterTipeHpId) {
            $targetTipe = TipeHp::find($this->filterTipeHpId);
            if ($targetTipe) {
                $tMerk = $targetTipe->merk;
                $tModel = $targetTipe->model;
                $query->where(function ($q) use ($targetTipe, $tMerk, $tModel) {
                    $q->whereHas('tipeHps', fn ($th) => $th->where('tipe_hp.id', $targetTipe->id))
                        ->orWhere(function ($sub) use ($tMerk, $tModel) {
                            $sub->where('brand_kompatibel', $tMerk)->where('model_kompatibel', $tModel);
                        })
                        ->orWhere(function ($sub) use ($tMerk, $tModel) {
                            $sub->where('kompatibilitas_hp', 'like', "%{$tMerk}%")
                                ->where('kompatibilitas_hp', 'like', "%{$tModel}%");
                        })
                        ->orWhereHas('produkKompatibel', function ($sub) use ($tMerk, $tModel) {
                            $sub->where('brand_kompatibel', $tMerk)->where('model_kompatibel', $tModel)
                                ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.merk', $tMerk)->where('tipe_hp.model', $tModel));
                        })
                        ->orWhereHas('disubstitusiOleh', function ($sub) use ($tMerk, $tModel) {
                            $sub->where('brand_kompatibel', $tMerk)->where('model_kompatibel', $tModel)
                                ->orWhereHas('tipeHps', fn ($th) => $th->where('tipe_hp.merk', $tMerk)->where('tipe_hp.model', $tModel));
                        });
                });
            }
        }

        if ($this->filterKondisi) {
            $query->where('kondisi', $this->filterKondisi);
        }

        if ($this->filterSatuan) {
            $query->where('satuan', $this->filterSatuan);
        }

        if ($this->filterAbcClass) {
            $query->where('abc_class', $this->filterAbcClass);
        }

        if ($this->filterSupplierId) {
            $query->where('supplier_id', $this->filterSupplierId);
        }

        if ($this->filterHanyaReadyStok) {
            $query->whereHas('stokItems', fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->where('jumlah', '>', 0));
        }

        // Filter Kolom Tambahan (Header List Produk)
        if (! empty($this->filterSku)) {
            $skuTerm = trim($this->filterSku);
            $query->where(function ($q) use ($skuTerm) {
                $q->where('barcode', 'like', "%{$skuTerm}%")
                    ->orWhereIn('id', SkuVariant::query()
                        ->where('barcode', 'like', "%{$skuTerm}%")
                        ->orWhere('sku', 'like', "%{$skuTerm}%")
                        ->select('produk_id')
                    );
            });
        }

        if ($this->filterMinHarga !== null && $this->filterMinHarga !== '') {
            $query->where('harga_jual_retail', '>=', (float) $this->filterMinHarga);
        }

        if ($this->filterMaxHarga !== null && $this->filterMaxHarga !== '') {
            $query->where('harga_jual_retail', '<=', (float) $this->filterMaxHarga);
        }

        if ($this->filterMinHargaBeli !== null && $this->filterMinHargaBeli !== '') {
            $query->where('harga_beli', '>=', (float) $this->filterMinHargaBeli);
        }

        if ($this->filterMaxHargaBeli !== null && $this->filterMaxHargaBeli !== '') {
            $query->where('harga_beli', '<=', (float) $this->filterMaxHargaBeli);
        }

        if ($this->filterStokStatus === 'ready') {
            $query->whereHas('stokItems', fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->where('jumlah', '>', 0));
        } elseif ($this->filterStokStatus === 'menipis') {
            $query->where(function ($mq) use ($cabangId) {
                $mq->whereHas('stokItems', function ($q) use ($cabangId) {
                    $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))
                        ->where('jumlah', '>', 0)
                        ->where(function ($subQ) {
                            $subQ->whereColumn('jumlah', '<=', 'jumlah_minimum')
                                ->orWhere('jumlah', '<=', 5);
                        });
                })->orWhere(function ($oq) {
                    $oq->whereNotNull('min_stock')
                        ->whereHas('stokItems', fn ($sq) => $sq->where('jumlah', '>', 0)->whereColumn('jumlah', '<=', 'produk.min_stock'));
                });
            });
        } elseif ($this->filterStokStatus === 'habis') {
            $query->whereDoesntHave('stokItems', fn ($q) => $q->when($cabangId, fn ($sub) => $sub->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))->where('jumlah', '>', 0));
        }

        if ($this->filterStatusAktif === 'aktif') {
            $query->where('is_active', true);
        } elseif ($this->filterStatusAktif === 'nonaktif') {
            $query->where('is_active', false);
        }

        if ($this->filterGudangId) {
            $query->whereHas('stokItems', fn ($q) => $q->where('gudang_id', $this->filterGudangId));
        }

        // Prioritaskan kecocokan relevansi saat pencarian aktif kecuali pengguna memilih pengurutan eksplisit (harga, stok, tanggal)
        $hasSearch = ! empty(trim((string) $this->produkSearch));
        $explicitSort = in_array($this->sortBy, ['harga_beli', 'harga', 'harga_jual', 'harga_jual_retail', 'stok', 'total_stok', 'created_at', 'terbaru', 'sku', 'abc_class', 'reorder_point', 'rop']);

        if ($hasSearch && ! $explicitSort) {
            $query->urutkanRelevansi($this->produkSearch);
        } elseif (! $hasSearch && ($model !== '' || $this->filterTipeHpId) && ! $explicitSort) {
            // [T-44b] Hierarki kompatibilitas murni filter: Primary target A11 teratas, cross-compatible A15 dibawahnya
            $targetSortingModel = $model !== '' ? $model : (TipeHp::find($this->filterTipeHpId)?->model ?? '');
            $targetSortingMerk = $merk !== '' ? $merk : (TipeHp::find($this->filterTipeHpId)?->merk ?? null);
            if ($targetSortingModel !== '') {
                $query->urutkanKompatibilitas($targetSortingModel, $targetSortingMerk);
            }
        }

        // Apply secondary / explicit sorting
        match ($this->sortBy) {
            'relevansi' => null,
            'sku' => $query->orderBy(
                SkuVariant::select('sku')->whereColumn('sku_variants.produk_id', 'produk.id')->limit(1),
                $this->sortDir
            ),
            'harga_beli' => $query->orderBy('harga_beli', $this->sortDir),
            'harga', 'harga_jual', 'harga_jual_retail' => $query->orderBy('harga_jual_retail', $this->sortDir),
            'stok', 'total_stok' => $query->orderBy('total_stok', $this->sortDir),
            'kategori' => $query->leftJoin('kategori_produk', 'produk.kategori_id', '=', 'kategori_produk.id')
                ->select('produk.*')
                ->orderBy('kategori_produk.nama', $this->sortDir),
            'brand' => $query->leftJoin('brands', 'produk.brand_id', '=', 'brands.id')
                ->select('produk.*')
                ->orderBy('brands.nama', $this->sortDir),
            'created_at', 'terbaru' => $query->orderBy('created_at', $this->sortDir),
            'abc_class' => $query->orderBy('abc_class', $this->sortDir)->orderBy('nama', 'asc'),
            'reorder_point', 'rop' => $query->orderBy('reorder_point', $this->sortDir),
            'kondisi' => $query->orderBy('kondisi', $this->sortDir),
            'satuan' => $query->orderBy('satuan', $this->sortDir),
            'status', 'is_active' => $query->orderBy('is_active', $this->sortDir),
            default => $hasSearch ? null : $query->orderBy('is_active', 'desc')->orderBy('nama', $this->sortDir),
        };

        return $query;
    }

    protected function getCurrentPageProdukIds(): array
    {
        return $this->getFilteredProdukQuery()
            ->paginate($this->perPage)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    // ==================== EXPORT PRICELIST / MASTER (Didelegasikan ke ManagesProdukExcel) ====================

    protected function buatReferensiSistem(): array
    {
        return app(ExportMasterProdukService::class)->buatReferensiSistem();
    }

    protected function buatPetunjukImport(): array
    {
        return app(ExportMasterProdukService::class)->buatPetunjukImport();
    }

    protected function buatContohTambahTipeBaru(): array
    {
        return app(ExportMasterProdukService::class)->buatContohTambahTipeBaru();
    }

    protected function boleh(string $permission, string $pesan = 'Anda tidak memiliki hak akses untuk tindakan ini.'): bool
    {
        if (auth()->user()?->can($permission)) {
            return true;
        }

        $this->dispatch('alert', ['type' => 'error', 'message' => $pesan]);

        return false;
    }

    public function render()
    {
        $kategoriTree = KategoriProduk::getTree();

        $produks = $this->getFilteredProdukQuery()
            ->paginate($this->perPage);

        $cabangId = session('cabang_id');
        $gudangs = Gudang::when($cabangId, fn ($q, $c) => $q->where('cabang_id', $c))
            ->where('is_active', true)
            ->get();

        $config = app(KonfigurasiService::class);
        $savedKondisi = $config->get('master_produk_kondisi_list');
        $defaultKondisi = [
            ['kode' => 'baru', 'nama' => 'Baru', 'warna' => 'emerald', 'hex' => '#10b981', 'keterangan' => 'Baru (Segel Pabrik / Fresh Stock)'],
            ['kode' => 'oem', 'nama' => 'OEM', 'warna' => 'blue', 'hex' => '#3b82f6', 'keterangan' => 'OEM (Original Equipment Manufacturer)'],
            ['kode' => 'compatible', 'nama' => 'Compatible', 'warna' => 'cyan', 'hex' => '#06b6d4', 'keterangan' => 'Compatible (Part Pihak Ketiga Berkualitas)'],
            ['kode' => 'bekas', 'nama' => 'Bekas / Copotan', 'warna' => 'amber', 'hex' => '#f59e0b', 'keterangan' => 'Bekas / Copotan Unit Mesin Normal'],
            ['kode' => 'rusak', 'nama' => 'Rusak / Kanibal', 'warna' => 'rose', 'hex' => '#ef4444', 'keterangan' => 'Rusak / Bahan Kanibal Part Teknisi'],
        ];

        $defMap = collect($defaultKondisi)->keyBy('kode');
        $kondisiList = (is_array($savedKondisi) && ! empty($savedKondisi))
            ? array_values(array_map(function ($k) use ($defMap) {
                $def = $defMap->get($k['kode'] ?? '');

                return [
                    'kode' => $k['kode'] ?? 'baru',
                    'nama' => $k['nama'] ?? 'Baru',
                    'warna' => $k['warna'] ?? ($def['warna'] ?? 'emerald'),
                    'hex' => $k['hex'] ?? ($def['hex'] ?? '#10b981'),
                    'keterangan' => $k['keterangan'] ?? ($def['keterangan'] ?? 'Kondisi Suku Cadang'),
                    'is_active' => $k['is_active'] ?? true,
                ];
            }, array_filter($savedKondisi, fn ($k) => ($k['is_active'] ?? true))))
            : $defaultKondisi;

        $needsAnyModal = $this->showProdukModal || $this->showEditProdukModal || $this->showQuickAddModal || $this->showBulkEditModal || $this->showSaldoAwalModal;
        $needsCreateOrEdit = $this->showProdukModal || $this->showEditProdukModal;

        $merekHpOptions = ($needsCreateOrEdit || $this->showQuickAddModal)
            ? TipeHp::where('is_active', true)
                ->distinct()
                ->orderBy('merk')
                ->pluck('merk')
                ->filter()
                ->values()
                ->all()
            : [];

        $tipeHpCreateOptions = ! empty($this->kompatibelMerekHp)
            ? TipeHp::where('is_active', true)
                ->where('merk', $this->kompatibelMerekHp)
                ->when($this->searchTipeHpCreate, fn ($q) => $q->where('model', 'like', '%'.trim($this->searchTipeHpCreate).'%'))
                ->orderBy('model')
                ->get()
            : collect();

        $tipeHpEditOptions = ! empty($this->editKompatibelMerekHp)
            ? TipeHp::where('is_active', true)
                ->where('merk', $this->editKompatibelMerekHp)
                ->when($this->searchTipeHpEdit, fn ($q) => $q->where('model', 'like', '%'.trim($this->searchTipeHpEdit).'%'))
                ->orderBy('model')
                ->get()
            : collect();

        $selectedCreateTipeHps = ($this->showProdukModal && ! empty($this->produkForm['tipe_hp_ids']))
            ? TipeHp::whereIn('id', (array) $this->produkForm['tipe_hp_ids'])->orderBy('merk')->orderBy('model')->get()
            : collect();

        $selectedEditTipeHps = ($this->showEditProdukModal && ! empty($this->editProdukForm['tipe_hp_ids']))
            ? TipeHp::whereIn('id', (array) $this->editProdukForm['tipe_hp_ids'])->orderBy('merk')->orderBy('model')->get()
            : collect();

        $tipeHpList = $this->showBulkEditModal
            ? TipeHp::where('is_active', true)
                ->when($this->filterBrandKompatibel, fn ($q) => $q->where('merk', $this->filterBrandKompatibel))
                ->orderBy('merk')
                ->orderBy('model')
                ->get()
            : collect();
        $tipeHpOptions = [];

        $selectedIds = $needsCreateOrEdit
            ? array_filter(array_merge(
                (array) ($this->produkForm['produk_kompatibel_ids'] ?? []),
                (array) ($this->editProdukForm['produk_kompatibel_ids'] ?? [])
            ))
            : [];

        $selectedProduk = ! empty($selectedIds)
            ? Produk::whereIn('id', $selectedIds)->select('id', 'nama')->get()
            : collect();

        $topProduk = $needsCreateOrEdit
            ? Produk::where('is_active', true)
                ->select('id', 'nama')
                ->orderBy('nama')
                ->limit(100)
                ->get()
            : collect();

        $allProdukList = $selectedProduk->merge($topProduk)->unique('id')->values();
        $allProdukOptions = $allProdukList->map(fn ($p) => [
            'id' => $p->id,
            'label' => $p->nama,
        ])->all();

        // 1. Merk HP Kompatibel — hanya dari master TipeHp (atribut), bukan free-text produk
        $brandKompatibelList = TipeHp::query()
            ->where('is_active', true)
            ->distinct()
            ->orderBy('merk')
            ->pluck('merk')
            ->map(fn ($m) => trim((string) $m))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // 2. Tipe HP Kompatibel (Model smartphone aktif di sistem, cascading jika Merk HP dipilih)
        $selectedMerk = $this->filterBrandKompatibel;

        $modelKompatibelList = Cache::remember('wms_model_kompatibel_list_'.md5((string) $selectedMerk), 1800, function () use ($selectedMerk) {
            $kompatJsonList = Produk::query()
                ->whereNotNull('kompatibilitas_hp')
                ->pluck('kompatibilitas_hp');

            $modelHpQuery = Produk::query()
                ->whereNotNull('model_kompatibel')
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

            $modelHpDariProduk = $modelHpQuery->pluck('model_kompatibel')
                ->flatMap(fn ($m) => preg_split('/[,;\/]+/', (string) $m))
                ->map(fn ($m) => trim($m))
                ->filter();

            $modelHpDariRelasi = TipeHp::query()
                ->where('is_active', true)
                ->when($selectedMerk, fn ($q) => $q->where('merk', $selectedMerk))
                ->distinct()
                ->pluck('model');

            $modelHpJson = collect();
            foreach ($kompatJsonList as $kJson) {
                if (is_array($kJson)) {
                    foreach ($kJson as $item) {
                        if (! empty($item['model'])) {
                            if (empty($selectedMerk) || strcasecmp(trim((string) ($item['merk'] ?? '')), $selectedMerk) === 0) {
                                $models = preg_split('/[,;\/]+/', (string) $item['model']);
                                foreach ($models as $mod) {
                                    $mod = trim($mod);
                                    if ($mod !== '') {
                                        $modelHpJson->push($mod);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            $rawModels = $modelHpDariProduk
                ->merge($modelHpDariRelasi)
                ->merge($modelHpJson)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return TipeHp::sortModelsByBrandAndAlphabet($rawModels, $selectedMerk);
        });

        $groupedMkWms = TipeHp::groupModelsByBrand($modelKompatibelList, $this->filterBrandKompatibel ?: null);

        // 3. Filter data pendukung agar seluruh master data aktif terintegrasi penuh
        $allBrands = Brand::where('is_active', true)->orderBy('nama')->get();
        $brandsMaster = $allBrands;

        $kualitasFilterOptions = KualitasProduk::with('brand')
            ->where('is_active', true)
            ->when($this->filterBrandId, fn ($q) => $q->forBrand($this->filterBrandId))
            ->orderByRaw('brand_id IS NULL ASC')
            ->orderBy('nama')
            ->get();

        $kualitasCreateOptions = ($this->showProdukModal || ! empty($this->produkForm['brand_id']))
            ? KualitasProduk::with('brand')
                ->where('is_active', true)
                ->forBrand(! empty($this->produkForm['brand_id']) ? (int) $this->produkForm['brand_id'] : null)
                ->orderByRaw('brand_id IS NULL ASC')
                ->orderBy('nama')
                ->get()
            : collect();

        $kualitasEditOptions = ($this->showEditProdukModal || ! empty($this->editProdukForm['brand_id']))
            ? KualitasProduk::with('brand')
                ->where('is_active', true)
                ->forBrand(! empty($this->editProdukForm['brand_id']) ? (int) $this->editProdukForm['brand_id'] : null)
                ->orderByRaw('brand_id IS NULL ASC')
                ->orderBy('nama')
                ->get()
            : collect();

        $suppliersMaster = Supplier::where('is_active', true)->orderBy('nama')->get();
        $satuanUnitsMaster = SatuanUnit::where('is_active', true)->orderBy('kode')->get();
        $kondisiListMaster = $kondisiList;

        $cabangId = session('cabang_id') ?? auth()->user()?->cabang_id ?? 1;
        $gudangsCabang = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->get();

        $quickAddMerk = trim($this->quickAddForm['merk'] ?? $this->quickAddSelectedMerk ?? '');
        $quickAddExistingModels = ($this->showQuickAddModal && ! empty($quickAddMerk) && $quickAddMerk !== '__custom__')
            ? TipeHp::where('is_active', true)
                ->where('merk', $quickAddMerk)
                ->distinct()
                ->orderBy('model')
                ->pluck('model')
                ->filter()
                ->values()
                ->all()
            : [];

        $selectedProduksPreview = [];
        if ($this->showBulkEditModal && ! empty($this->selectedProdukIds)) {
            $selectedProduksPreview = Produk::with('skuVariants')
                ->whereIn('id', $this->selectedProdukIds)
                ->get();
        }

        return view('modules.wms.livewire.produk-tab', [
            'selectedProduksPreview' => $selectedProduksPreview,
            'gudangs' => $gudangs,
            'gudangsCabang' => $gudangsCabang,
            'hiddenGudangs' => $this->hiddenGudangs,
            'raks' => $needsAnyModal ? Rak::with('gudang')->get() : collect(),
            'produks' => $produks,
            'perPage' => $this->perPage,
            'selectedProdukIds' => $this->selectedProdukIds,
            'selectAll' => $this->selectAll,
            'labelTierAktif' => $this->labelTierAktif,
            'activeFilterCount' => $this->activeFilterCount,
            'sortBy' => $this->sortBy,
            'sortDir' => $this->sortDir,
            'sortPreset' => $this->sortPreset,
            'filterSku' => $this->filterSku,
            'filterMinHarga' => $this->filterMinHarga,
            'filterMaxHarga' => $this->filterMaxHarga,
            'filterStokStatus' => $this->filterStokStatus,
            'filterStatusAktif' => $this->filterStatusAktif,
            'filterGudangId' => $this->filterGudangId,
            'filterSupplierId' => $this->filterSupplierId,
            'kategoriTree' => $kategoriTree,
            'tierMemberships' => TierMembership::where('is_active', true)->orderBy('urutan')->get(),
            // [T-44] master data pendukung terkalibrasi ke master produk
            'brands' => $brandsMaster,
            'allBrands' => $allBrands,
            'kualitasList' => $kualitasFilterOptions,
            'kualitasCreateList' => $kualitasCreateOptions,
            'kualitasEditList' => $kualitasEditOptions,
            'satuanUnits' => $satuanUnitsMaster,
            'suppliers' => $suppliersMaster,
            'kondisiList' => $kondisiListMaster,
            'merekHpOptions' => $merekHpOptions,
            'tipeHpCreateOptions' => $tipeHpCreateOptions,
            'tipeHpEditOptions' => $tipeHpEditOptions,
            'selectedCreateTipeHps' => $selectedCreateTipeHps,
            'selectedEditTipeHps' => $selectedEditTipeHps,
            'tipeHpList' => $tipeHpList,
            'tipeHpOptions' => $tipeHpOptions,
            'allProdukList' => $allProdukList,
            'allProdukOptions' => $allProdukOptions,
            'brandKompatibelList' => $brandKompatibelList,
            'modelKompatibelList' => $modelKompatibelList,
            'groupedMkWms' => $groupedMkWms,
            'quickAddExistingModels' => $quickAddExistingModels,
            'marginGuardCreate' => $this->marginGuardCreate,
            'marginGuardEdit' => $this->marginGuardEdit,
        ]);
    }
}
