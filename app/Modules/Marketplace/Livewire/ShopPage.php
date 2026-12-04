<?php

namespace App\Modules\Marketplace\Livewire;

use App\Modules\Marketplace\Models\WebReview;
use App\Modules\Marketplace\Services\CartService;
use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Pos\Services\PricingService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Wms\Services\SmartSearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read string|null $activeCategoryName
 * @property-read array<string, mixed> $facetedOptions
 * @property-read array<int, mixed> $kualitasList
 * @property-read mixed $categories
 * @property-read array<int, string> $hpMerkList
 * @property-read array<int, string> $hpModelList
 * @property-read mixed $brands
 * @property-read bool $lazyLoadEnabled
 * @property-read bool $infiniteScrollEnabled
 * @property-read int $catalogPerPage
 * @property-read string|null $fotoDefault
 * @property-read mixed $products
 * @property-read Collection<int, Produk> $relatedProducts
 * @property-read Produk|null $productDetail
 * @property-read array<string, mixed> $stokSummary
 * @property-read array<int, mixed> $stokPerCabang
 * @property-read array<int, mixed> $stokPerVariant
 * @property-read int $stokTotal
 * @property-read array<string, mixed> $hargaInfo
 * @property-read Collection<int, array<string, mixed>> $searchSuggestions
 * @property-read bool $searchSuggestionsHasMore
 */
class ShopPage extends Component
{
    use WithPagination;

    /**
     * TTL cache dropdown kompatibilitas HP (detik).
     *
     * [B-15a] Dropdown HP di katalog dibaca sekali per render; sumbernya
     * (produk + JSON kompatibilitas_hp) jarang berubah, jadi 1 jam cukup.
     * CATATAN: cache TIDAK di-invalidate otomatis saat produk berubah (Produk
     * ada di modul Wms, di luar scope perbaikan ini) — worst case dropdown
     * tertinggal ≤ 1 jam; hasil & urutan tidak pernah berubah.
     */
    private const HP_LIST_CACHE_TTL = 3600;

    public ?string $slug = null; // bila ada → halaman detail

    // Catalog filters with URL binding for clean permalink architecture & SEO
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $filterKategori = '';

    public string $filterKategoriSort = 'urutan';

    #[Url(as: 'kondisi', except: '')]
    public string $filterKondisi = '';

    #[Url(as: 'brand', except: '')]
    public string $filterBrand = '';

    #[Url(as: 'hpMerk', except: '')]
    public string $filterHpMerk = '';

    #[Url(as: 'hpModel', except: '')]
    public string $filterHpModel = '';

    #[Url(as: 'kualitas', except: '')]
    public string $filterKualitas = '';

    #[Url(as: 'stok', except: '')]
    public string $filterStok = '';

    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    /** Halaman tambahan yang sudah dimuat saat infinite scroll aktif. */
    public int $loadedPages = 1;

    /** Jumlah suggestion keyword yang sudah dimuat (auto-load saat scroll). */
    public int $suggestionLimit = 6;

    private ?array $suggestionsDataMemo = null;

    #[Url(as: 'hargaMax', except: null)]
    public ?int $hargaMax = null;

    // Detail: pilihan varian & qty
    public ?int $selectedVariantId = null;

    public ?string $selectedSatuan = null; // satuan_kode yang dipilih pembeli

    #[Url(as: 'tipe', except: null)]
    public ?string $selectedGadgetModel = null;

    public int $qty = 1;

    // Review submission state (pada detail produk)
    public int $reviewRating = 5;

    public string $reviewJudul = '';

    public string $reviewIsi = '';

    public bool $reviewSuccess = false;

    /**
     * [B-15a] Memo per-instance untuk {@see getStokSummaryProperty()}.
     *
     * Livewire v4 hanya memoize computed property lewat `__get`; pemanggilan
     * method `getStokXProperty()` langsung (blade / test / computed lain)
     * menghitung ulang. Tanpa memo ini, 3 computed (stokTotal, stokPerCabang,
     * stokPerVariant) = 3 query agregat untuk 1 produk.
     *
     * Sifat `private` → tidak pernah ikut snapshot/hydrate Livewire
     * (`Component::all()` hanya public props), jadi mustahil basi antar
     * request; `mount()` juga meresetnya eksplisit.
     *
     * @var array{perCabang: array, total: int, perVariant: array}|null
     */
    private ?array $stokSummaryMemo = null;

    public function mount(?string $slug = null, ?string $kategori = null, ?string $hpModel = null): void
    {
        $this->slug = $slug;
        $this->stokSummaryMemo = null;

        if ($kategori) {
            $this->filterKategori = $this->resolveKategoriParam($kategori);
        }
        if ($hpModel) {
            $this->filterHpModel = TipeHp::resolveModelBySlug($hpModel);
        }

        // Support query parameters on direct landing
        if (request()->has('kategori') && empty($this->filterKategori)) {
            $this->filterKategori = (string) request()->query('kategori');
        }
        if (request()->has('category') && empty($this->filterKategori)) {
            $this->filterKategori = (string) request()->query('category');
        }
        if (request()->has('hpModel') && empty($this->filterHpModel)) {
            $this->filterHpModel = (string) request()->query('hpModel');
        }
        if (request()->has('hpMerk') && empty($this->filterHpMerk)) {
            $this->filterHpMerk = (string) request()->query('hpMerk');
        }
        if (request()->has('brand') && empty($this->filterBrand)) {
            $this->filterBrand = (string) request()->query('brand');
        }
        if (request()->has('q') && empty($this->search)) {
            $this->search = (string) request()->query('q');
        }
        if (request()->has('search') && empty($this->search)) {
            $this->search = (string) request()->query('search');
        }
        if (request()->has('kondisi') && empty($this->filterKondisi)) {
            $this->filterKondisi = (string) request()->query('kondisi');
        }
        if (request()->has('sort') && empty($this->sort)) {
            $this->sort = (string) request()->query('sort');
        }
        if (request()->has('tipe') && empty($this->selectedGadgetModel)) {
            $this->selectedGadgetModel = (string) request()->query('tipe');
        }
        if (! empty($this->selectedGadgetModel) && $this->slug) {
            $this->resolveAndMatchSelectedGadget($this->selectedGadgetModel);
        }
    }

    protected function resolveKategoriParam(string $kat): string
    {
        $kategori = KategoriProduk::where('slug', $kat)
            ->orWhere('nama', $kat)
            ->orWhere('id', is_numeric($kat) ? (int) $kat : 0)
            ->first();

        if ($kategori) {
            return (string) $kategori->id;
        }

        return str_replace('-', ' ', urldecode($kat));
    }

    public function setFilterKategori(string $kategori): void
    {
        $this->filterKategori = ($this->filterKategori === $kategori) ? '' : $kategori;
        $this->loadedPages = 1;
        $this->resetPage();
    }

    public function setFilterHpModel(string $model): void
    {
        $this->filterHpModel = ($this->filterHpModel === $model) ? '' : $model;
        $this->loadedPages = 1;
        $this->resetPage();
    }

    public function setFilterBrand(string $brand): void
    {
        $this->filterBrand = ($this->filterBrand === $brand) ? '' : $brand;
        $this->loadedPages = 1;
        $this->resetPage();
    }

    public function getActiveCategoryNameProperty(): ?string
    {
        if (empty($this->filterKategori)) {
            return null;
        }

        if (is_numeric($this->filterKategori)) {
            $cat = KategoriProduk::find($this->filterKategori);

            return $cat?->nama ?? $this->filterKategori;
        }

        return ucwords(str_replace(['-', '_'], ' ', $this->filterKategori));
    }

    public function updated(string $propertyName, mixed $value): void
    {
        $filterProps = [
            'search', 'filterKategori', 'filterKondisi', 'filterBrand',
            'filterHpMerk', 'filterHpModel', 'filterKualitas', 'filterStok',
            'hargaMax', 'sort', 'selectedGadgetModel',
        ];

        if (in_array($propertyName, $filterProps, true)) {
            $this->loadedPages = 1;
            $this->resetPage();
        }
        if ($propertyName === 'search') {
            $this->suggestionLimit = 6;
            $this->suggestionsDataMemo = null;
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
        $this->suggestionLimit = 6;
        $this->suggestionsDataMemo = null;
    }

    public function updatedFilterKategori()
    {
        $this->resetPage();
    }

    public function updatedFilterBrand()
    {
        $this->resetPage();
    }

    public function updatedFilterKondisi()
    {
        $this->resetPage();
    }

    public function updatedFilterHpMerk()
    {
        // Reset model HP jika ganti merk agar tidak terjadi filter zonk
        $this->filterHpModel = '';
        $this->resetPage();
    }

    public function updatedFilterHpModel()
    {
        $this->resetPage();
    }

    public function updatedFilterKualitas()
    {
        $this->resetPage();
    }

    public function updatedFilterStok()
    {
        $this->resetPage();
    }

    public function updatedHargaMax()
    {
        $this->resetPage();
    }

    public function updatedSort()
    {
        $this->resetPage();
    }

    public function resetSingleFilter(string $key): void
    {
        match ($key) {
            'search' => $this->search = '',
            'kategori' => $this->filterKategori = '',
            'kondisi' => $this->filterKondisi = '',
            'brand' => $this->filterBrand = '',
            'hpMerk' => $this->filterHpMerk = '',
            'hpModel' => $this->filterHpModel = '',
            'kualitas' => $this->filterKualitas = '',
            'stok' => $this->filterStok = '',
            'hargaMax' => $this->hargaMax = null,
            'sort' => $this->sort = '',
            default => null,
        };
        $this->loadedPages = 1;
        $this->resetPage();
    }

    public function resetAllFilters(): void
    {
        $this->search = '';
        $this->filterKategori = '';
        $this->filterKondisi = '';
        $this->filterBrand = '';
        $this->filterHpMerk = '';
        $this->filterHpModel = '';
        $this->filterKualitas = '';
        $this->filterStok = '';
        $this->hargaMax = null;
        $this->sort = '';
        $this->loadedPages = 1;
        $this->resetPage();
    }

    public function getFacetedOptionsProperty(): array
    {
        return app(SmartSearchService::class)->getFacetedOptions([
            'kategori' => $this->filterKategori,
            'brand' => $this->filterBrand,
            'kondisi' => $this->filterKondisi,
            'hpMerk' => $this->filterHpMerk,
            'hpModel' => $this->filterHpModel,
            'kualitas' => $this->filterKualitas,
            'stok' => $this->filterStok,
            'hargaMax' => $this->hargaMax,
        ], $this->search);
    }

    public function getKualitasListProperty(): array
    {
        return Cache::remember('shop.kualitas.list.v1', self::HP_LIST_CACHE_TTL, function () {
            return KualitasProduk::where('is_active', true)->orderBy('nama')->get()->all();
        });
    }

    public function getCategoriesProperty(): mixed
    {
        return Cache::remember('shop.categories.tree.v1', self::HP_LIST_CACHE_TTL, function () {
            $kat = KategoriProduk::where('is_active', true)
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get();

            if ($kat->isNotEmpty()) {
                $grouped = $kat->groupBy('parent_id');
                foreach ($kat as $item) {
                    $item->setRelation('children', $grouped->get($item->id, collect()));
                }
                $roots = $grouped->get(null, collect())->merge($grouped->get(0, collect()))->merge($grouped->get('', collect()));

                return $roots;
            }

            return Produk::where('is_active', true)->distinct()->orderBy('kategori')->pluck('kategori')->filter()->values();
        });
    }

    public function getHpMerkListProperty(): array
    {
        return Cache::remember(
            'shop.hp.merk-list.v1',
            self::HP_LIST_CACHE_TTL,
            fn (): array => TipeHp::where('is_active', true)->distinct()->orderBy('merk')->pluck('merk')->filter()->values()->all()
        );
    }

    public function getHpModelListProperty(): array
    {
        return Cache::remember(
            'shop.hp.model-list.v1'.($this->filterHpMerk ? ':'.$this->filterHpMerk : ''),
            self::HP_LIST_CACHE_TTL,
            function (): array {
                $query = Produk::where('is_active', true)
                    ->whereNotNull('kompatibilitas_hp')
                    ->where('kompatibilitas_hp', '!=', '[]');

                if ($this->filterHpMerk) {
                    if (DB::connection()->getDriverName() === 'sqlite') {
                        $query->where('kompatibilitas_hp', 'like', '%"merk":"'.$this->filterHpMerk.'"%');
                    } else {
                        $query->whereRaw('JSON_CONTAINS(kompatibilitas_hp, ?)', [json_encode(['merk' => $this->filterHpMerk])]);
                    }
                }

                return $this->hpListValues('model', $query);
            }
        );
    }

    private function hpListValues(string $field, ?Builder $query = null): array
    {
        $rows = ($query ?? Produk::where('is_active', true)
            ->whereNotNull('kompatibilitas_hp')
            ->where('kompatibilitas_hp', '!=', '[]'))
            ->pluck('kompatibilitas_hp');

        return collect($rows)
            ->flatMap(function ($json) use ($field): Collection {
                $decoded = is_array($json) ? $json : json_decode((string) $json, true);

                return collect(is_array($decoded) ? $decoded : [])->pluck($field);
            })
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public function getBrandsProperty(): mixed
    {
        return Cache::remember('shop.brands.list.v2', self::HP_LIST_CACHE_TTL, function () {
            return Brand::where('is_active', true)->orderBy('nama')->pluck('nama')->filter()->values()->all();
        });
    }

    public function getLazyLoadEnabledProperty(): bool
    {
        return (bool) app(WebKonsumenService::class)->get('catalog_lazy_load', true);
    }

    public function getInfiniteScrollEnabledProperty(): bool
    {
        return (bool) app(WebKonsumenService::class)->get('catalog_infinite_scroll', false);
    }

    public function loadMoreSuggestions(): void
    {
        if (mb_strlen(trim($this->search)) < 2 || ! $this->suggestionsData()['has_more']) {
            return;
        }

        $this->suggestionLimit = min(120, $this->suggestionLimit + 6);
        $this->suggestionsDataMemo = null;
    }

    public function loadMoreProducts(): void
    {
        if (! $this->infiniteScrollEnabled) {
            return;
        }

        $this->loadedPages = min(50, $this->loadedPages + 1);
    }

    /**
     * Jumlah produk per halaman katalog dari pengaturan web konsumen.
     */
    public function getCatalogPerPageProperty(): int
    {
        $perPage = (int) app(WebKonsumenService::class)->get('catalog_per_page', 24);

        return max(6, min(96, $perPage > 0 ? $perPage : 24));
    }

    /**
     * Foto default saat produk belum punya foto dan opsi aktif di pengaturan.
     */
    public function getFotoDefaultProperty(): ?string
    {
        if (! app(WebKonsumenService::class)->get('default_product_photo', false)) {
            return null;
        }

        $custom = (string) (app(WebKonsumenService::class)->get('default_product_photo_url', '') ?: '');

        return $custom !== '' ? $custom : '/images/default-product.svg';
    }

    public function getProductsProperty()
    {
        // [B-15a] withSum (bukan withCount) supaya total stok per kartu datang
        // dari subquery — SUM(jumlah) — tanpa query per produk.
        // Diurutkan dari ketersediaan stok (tersedia > habis) dan produk terlaris.
        $query = Produk::where('is_active', true)
            ->withSum('stokItems', 'jumlah')
            ->with(['hargaTier', 'skuVariants', 'satuanKonversi', 'kualitas', 'tipeHps']);

        $filters = [
            // Pencarian teks memakai logika suggestion yang ketat (model + merek spesifik),
            // bukan filterKatalog lama yang menyatukan semua keyword jadi satu daftar TipeHp.
            'search' => '',
            'auto_relevance' => false,
            'kategori' => $this->filterKategori,
            'kondisi' => $this->filterKondisi,
            'brand' => $this->filterBrand,
            'hpMerk' => $this->filterHpMerk,
            'hpModel' => $this->filterHpModel,
            'kualitas' => $this->filterKualitas,
            'stok' => $this->filterStok,
            'harga_max' => $this->hargaMax,
        ];
        $query->filterKatalog($filters);

        if (trim($this->search) !== '') {
            app(SmartSearchService::class)
                ->applySuggestionSearch($query, $this->search);
        }

        // [CMS] Sembunyikan produk kosong (stok 0) jika diaktifkan di pengaturan web-konsumen
        $hideOutOfStock = (bool) app(WebKonsumenService::class)->get('hide_out_of_stock', false);
        if ($hideOutOfStock) {
            $query->whereHas('stokItems', function ($sq) {
                $sq->where('jumlah', '>', 0);
            });
        }

        // Urutan: dropdown user > relevansi dgn keyword (default saat search aktif) > kompatibilitas HP > default (ready-stok & terlaris)
        if ($this->sort === 'termurah') {
            $query->orderBy('harga_jual_retail', 'asc');
        } elseif ($this->sort === 'termahal') {
            $query->orderBy('harga_jual_retail', 'desc');
        } elseif ($this->sort === 'terbaru') {
            $query->latest('produk.id');
        } elseif ($this->sort === 'terlaris') {
            $query->urutTerlaris();
        } elseif (! empty($this->search)) {
            $query->urutkanRelevansi($this->search);
        } elseif (! $this->sort && $this->filterHpModel) {
            $query->urutkanKompatibilitas($this->filterHpModel, $this->filterHpMerk ?: null);
        } else {
            $query->urutKetersediaanDanTerlaris();
        }

        $perPage = $this->infiniteScrollEnabled
            ? $this->catalogPerPage * $this->loadedPages
            : $this->catalogPerPage;

        return $query->paginate($perPage);
    }

    /**
     * Auto suggestion pencarian katalog (mobile/tablet).
     * Token cocok di nama/model/brand utama, SKU/barcode eksplisit, atau
     * kompatibilitas tipe HP spesifik (model + merek), bukan perluasan merek saja.
     */
    private function suggestionsData(): array
    {
        if ($this->suggestionsDataMemo !== null) {
            return $this->suggestionsDataMemo;
        }

        $q = trim($this->search);
        if (mb_strlen($q) < 2) {
            return $this->suggestionsDataMemo = ['rows' => collect(), 'has_more' => false];
        }

        $searchService = app(SmartSearchService::class);
        $rows = Produk::query()
            ->where('produk.is_active', true)
            ->withSum('stokItems', 'jumlah')
            ->with(['hargaTier', 'satuanKonversi', 'kualitas', 'tipeHps']);
        $searchService->applySuggestionSearch($rows, $q);
        $searchService->applyRelevanceRanking($rows, $q);
        $rows = $rows->limit($this->suggestionLimit + 1)->get();

        $hasMore = $rows->count() > $this->suggestionLimit;
        $rows = $rows->take($this->suggestionLimit)->toBase()->map(function (Produk $p) {
            $price = app(PricingService::class)->resolve($p, auth('customer')->user());
            $kompatibel = $p->daftarKompatibel;
            $fit = $kompatibel->join(', ');
            $fitNeedExpand = mb_strlen($fit) > 70;
            $fitShort = $fitNeedExpand
                ? $kompatibel->take(2)->join(', ').($kompatibel->count() > 2 ? ' +'.($kompatibel->count() - 2) : '')
                : $fit;

            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'sku' => $p->sku,
                'slug' => $p->slug,
                'gambar' => $p->thumbnail_url ?: $p->gambar ?: $this->fotoDefault,
                'harga' => (float) $price['harga'],
                'stok' => (int) ($p->stok_items_sum_jumlah ?? 0),
                'kategori' => (string) ($p->kategori ?: $p->kategoriRelasi?->nama ?: ''),
                'kompatibel' => $fit,
                'kompatibel_short' => $fitShort,
                'kompatibel_need_expand' => $fitNeedExpand,
                'kompatibel_count' => $kompatibel->count(),
                'kualitas' => (string) ($p->kualitas?->nama ?: $p->kondisi ?: ''),
            ];
        });

        return $this->suggestionsDataMemo = ['rows' => $rows, 'has_more' => $hasMore];
    }

    #[Computed]
    public function searchSuggestions(): Collection
    {
        return $this->suggestionsData()['rows'];
    }

    #[Computed]
    public function searchSuggestionsHasMore(): bool
    {
        return (bool) $this->suggestionsData()['has_more'];
    }

    public function getProductDetailProperty(): ?Produk
    {
        if (! $this->slug) {
            return null;
        }

        return Produk::where('slug', $this->slug)
            ->where('is_active', true)
            ->with(['hargaTier', 'skuVariants' => fn ($q) => $q->where('is_active', true), 'tipeHps', 'satuanKonversi', 'kualitas'])
            ->first();
    }

    /**
     * [B-15a] Ringkasan stok produk dari SATU query.
     *
     * Sebelumnya 3 sumber terpisah (stok per cabang + total + per varian) =
     * 3 query + 1 query per varian. Sekarang satu scan `stok_items` (LEFT JOIN
     * gudang + cabang, tanpa filter gudang agar total/varian tetap sama seperti
     * `StokItem::where('produk_id', …)->sum('jumlah')`) diturunkan di PHP:
     *
     * - perCabang  → sama dengan getStokPerCabangProperty() lama (group by
     *   cabang_id, nama/alamat dari cabang pertama pada grup, urutan kemunculan
     *   baris stok id ASC).
     * - total      → sama dengan getStokTotalProperty() lama.
     * - perVariant → total stok per sku_variant_id (pengganti query per varian).
     *
     * Hasil di-memoize per instance (`$stokSummaryMemo`) supaya 3 computed
     * yang memakainya (stokTotal / stokPerCabang / stokPerVariant) =
     * 1 query, bukan 3. Angka & urutannya tetap identik dengan query lama.
     *
     * @return array{perCabang: array<int, array{cabang: ?string, alamat: ?string, stok: int}>, total: int, perVariant: array<int, int>}
     */
    public function getStokSummaryProperty(): array
    {
        if ($this->stokSummaryMemo !== null) {
            return $this->stokSummaryMemo;
        }

        $produk = $this->productDetail;
        if (! $produk) {
            return $this->stokSummaryMemo = ['perCabang' => [], 'total' => 0, 'perVariant' => []];
        }

        $rows = DB::table('stok_items as si')
            ->leftJoin('gudang as g', 'g.id', '=', 'si.gudang_id')
            ->leftJoin('cabang as c', 'c.id', '=', 'g.cabang_id')
            ->where('si.produk_id', $produk->id)
            ->orderBy('si.id')
            ->get(['si.sku_variant_id', 'si.jumlah', 'g.cabang_id', 'c.nama as cabang_nama', 'c.alamat as cabang_alamat']);

        $cabangGroups = [];
        $perVariant = [];
        $total = 0;

        foreach ($rows as $row) {
            $jumlah = (int) $row->jumlah;
            $total += $jumlah;

            if ($row->sku_variant_id !== null) {
                $vid = (int) $row->sku_variant_id;
                $perVariant[$vid] = ($perVariant[$vid] ?? 0) + $jumlah;
            }

            // Grouping legacy: by gudang->cabang_id, nama/alamat dari baris
            // pertama grup, urutan = kemunculan baris stok (id ASC).
            $key = $row->cabang_id === null ? '~null~' : 'c'.$row->cabang_id;
            if (! array_key_exists($key, $cabangGroups)) {
                $cabangGroups[$key] = [
                    'cabang' => $row->cabang_nama,
                    'alamat' => $row->cabang_alamat,
                    'stok' => 0,
                ];
            }
            $cabangGroups[$key]['stok'] += $jumlah;
        }

        return $this->stokSummaryMemo = [
            'perCabang' => array_values($cabangGroups),
            'total' => $total,
            'perVariant' => $perVariant,
        ];
    }

    public function getStokPerCabangProperty(): array
    {
        return $this->stokSummary['perCabang'];
    }

    public function getStokPerVariantProperty(): array
    {
        return $this->stokSummary['perVariant'];
    }

    public function getStokTotalProperty(): int
    {
        return (int) ($this->stokSummary['total'] ?? 0);
    }

    public function getHargaInfoProperty(): array
    {
        $produk = $this->productDetail;
        if (! $produk) {
            return [];
        }

        $customer = auth('customer')->user();
        $variant = $this->selectedVariantId ? SkuVariant::find($this->selectedVariantId) : null;

        return app(PricingService::class)->resolve($produk, $customer, $variant);
    }

    public function selectGadgetModel(string $gadgetModel): void
    {
        $gadgetModel = trim($gadgetModel);
        if ($this->selectedGadgetModel === $gadgetModel) {
            $this->selectedGadgetModel = null;

            return;
        }

        $this->resolveAndMatchSelectedGadget($gadgetModel);
    }

    public function resolveAndMatchSelectedGadget(string $gadgetModel): void
    {
        $target = trim($gadgetModel);
        if ($target === '') {
            $this->selectedGadgetModel = null;

            return;
        }

        $p = $this->productDetail;
        $canonical = $target;

        if ($p && $p->relationLoaded('tipeHps') && $p->tipeHps->isNotEmpty()) {
            $targetSlug = Str::slug($target);
            foreach ($p->tipeHps as $thp) {
                $thpNama = trim("{$thp->merk} {$thp->model}");
                if (Str::slug($thpNama) === $targetSlug ||
                    Str::slug($thp->model) === $targetSlug ||
                    strcasecmp($thpNama, $target) === 0 ||
                    strcasecmp($thp->model, $target) === 0) {
                    $canonical = $thpNama;
                    break;
                }
            }
        }

        $this->selectedGadgetModel = $canonical;

        // Auto-match SKU Variant jika ada varian yang namanya relevan dengan model gadget
        if ($p && $p->skuVariants->isNotEmpty()) {
            $gNama = strtolower($canonical);
            $matchedVariant = $p->skuVariants->first(function ($v) use ($gNama) {
                $vNama = strtolower($v->nama_varian);

                return str_contains($vNama, $gNama) || str_contains($gNama, $vNama);
            });

            if ($matchedVariant) {
                $this->selectedVariantId = $matchedVariant->id;
            }
        }
    }

    public function updatedQty($value): void
    {
        if ((int) $value < 1) {
            $this->qty = 1;
        } else {
            $this->qty = (int) $value;
        }
    }

    private function resolveFirstInStockVariantId(Produk $produk): ?int
    {
        $activeVariants = $produk->skuVariants->where('is_active', true);
        if ($activeVariants->isEmpty()) {
            return null;
        }

        $stokPerVariant = StokItem::where('produk_id', $produk->id)
            ->whereNotNull('sku_variant_id')
            ->selectRaw('sku_variant_id, SUM(jumlah) as total')
            ->groupBy('sku_variant_id')
            ->pluck('total', 'sku_variant_id');

        return $activeVariants->first(fn ($v) => (int) ($stokPerVariant[$v->id] ?? 0) > 0)?->id
            ?? $activeVariants->first()?->id;
    }

    public function addToCart(?int $produkId = null, ?int $variantId = null)
    {
        $produk = $produkId ? Produk::with('skuVariants')->find($produkId) : $this->productDetail;
        if (! $produk) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk tidak ditemukan']);

            return;
        }

        $stokTersedia = (int) StokItem::where('produk_id', $produk->id)->sum('jumlah');
        if ($stokTersedia <= 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk ini sedang habis stok.']);

            return;
        }

        $activeVariantId = $produkId
            ? ($variantId ?? $this->resolveFirstInStockVariantId($produk))
            : ($this->selectedVariantId ?? $this->resolveFirstInStockVariantId($produk));

        $rawQty = $produkId ? 1 : max(1, $this->qty);
        $satuan = $this->selectedSatuan ?: ($produk->satuan ?: 'pcs');
        $faktor = 1.0;
        foreach ($produk->getDaftarSatuan() as $s) {
            if (strcasecmp($s['satuan_kode'], $satuan) === 0) {
                $faktor = (float) ($s['faktor_konversi'] ?? 1.0);
                break;
            }
        }
        $itemQty = (int) ceil($rawQty * $faktor);
        if ($itemQty < 1) {
            $itemQty = 1;
        }
        $catatan = (! $produkId || ($this->productDetail && $produkId === $this->productDetail->id)) && $this->selectedGadgetModel
            ? "Model: {$this->selectedGadgetModel}"
            : null;

        try {
            app(CartService::class)->isi(
                $produk->id,
                $activeVariantId,
                $itemQty,
                $catatan,
                $satuan
            );
            $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
            $this->dispatch('alert', ['type' => 'success', 'message' => Str::limit($produk->nama, 48).' berhasil ditambahkan ke keranjang']);
        } catch (\Exception $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function beliLangsung(?int $produkId = null)
    {
        $produk = $produkId ? Produk::with('skuVariants')->find($produkId) : $this->productDetail;
        if (! $produk) {
            return;
        }

        $stokTersedia = (int) StokItem::where('produk_id', $produk->id)->sum('jumlah');
        if ($stokTersedia <= 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Produk ini sedang habis stok.']);

            return;
        }

        $activeVariantId = $produkId
            ? $this->resolveFirstInStockVariantId($produk)
            : ($this->selectedVariantId ?? $this->resolveFirstInStockVariantId($produk));

        $catatan = (! $produkId || ($this->productDetail && $produkId === $this->productDetail->id)) && $this->selectedGadgetModel
            ? "Model: {$this->selectedGadgetModel}"
            : null;

        $rawQtyBl = $produkId ? 1 : max(1, $this->qty);
        $satuanBl = $this->selectedSatuan ?: ($produk->satuan ?: 'pcs');
        $faktorBl = 1.0;
        foreach ($produk->getDaftarSatuan() as $s) {
            if (strcasecmp($s['satuan_kode'], $satuanBl) === 0) {
                $faktorBl = (float) ($s['faktor_konversi'] ?? 1.0);
                break;
            }
        }
        $itemQtyBl = (int) ceil($rawQtyBl * $faktorBl);
        if ($itemQtyBl < 1) {
            $itemQtyBl = 1;
        }

        try {
            app(CartService::class)->isi(
                $produk->id,
                $activeVariantId,
                $itemQtyBl,
                $catatan,
                $satuanBl
            );
            $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());

            return redirect()->to('/checkout');
        } catch (\Exception $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function submitReview(): void
    {
        if (! auth('customer')->check()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Silakan login terlebih dahulu untuk menulis ulasan.']);

            return;
        }

        $this->validate([
            'reviewRating' => 'required|integer|min:1|max:5',
            'reviewJudul' => 'nullable|string|max:150',
            'reviewIsi' => 'required|string|min:5|max:1000',
        ]);

        $produk = $this->productDetail;
        if (! $produk) {
            return;
        }

        WebReview::create([
            'pelanggan_id' => auth('customer')->id(),
            'produk_id' => $produk->id,
            'tipe_ulasan' => 'produk',
            'rating' => $this->reviewRating,
            'judul_ulasan' => $this->reviewJudul ?: null,
            'isi_ulasan' => $this->reviewIsi,
            'is_approved' => false, // Moderasi
            'is_verified_purchase' => true,
        ]);

        $this->reviewJudul = '';
        $this->reviewIsi = '';
        $this->reviewSuccess = true;
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Ulasan Anda berhasil dikirim dan menunggu verifikasi tim kami.',
        ]);
    }

    /**
     * Produk terkait untuk halaman detail: tipe HP kompatibel yang sama lebih dulu,
     * lalu dilengkapi kategori dari CMS (atau kategori default).
     *
     * @return Collection<int, Produk>
     */
    public function getRelatedProductsProperty(): Collection
    {
        $produk = $this->productDetail;
        if (! $produk) {
            return collect();
        }

        $cfg = (array) app(WebKonsumenService::class)->get('related_products', []);
        if (! (bool) ($cfg['active'] ?? true)) {
            return collect();
        }

        $mode = in_array($cfg['mode'] ?? null, ['compatible', 'kategori', 'both'], true) ? $cfg['mode'] : 'both';
        $limit = max(4, min(12, (int) ($cfg['limit'] ?? 8)));

        $produk->loadMissing('tipeHps');
        $tipeIds = $produk->tipeHps->pluck('id')->filter()->unique()->values()->all();
        $modelNames = $produk->tipeHps->pluck('model')->filter()->unique()->values()->all();
        if (empty($modelNames) && ! empty($produk->model_kompatibel)) {
            $modelNames = array_values(array_filter(array_map('trim', explode(',', (string) $produk->model_kompatibel))));
        }
        $familyNames = [];
        foreach ($modelNames as $modelName) {
            if (preg_match('/^([A-Za-z]+\s+\d+)/', $modelName, $m)) {
                $familyNames[] = $m[1];
            }
        }
        $familyNames = array_values(array_unique($familyNames));

        $kategoriIds = array_values(array_filter(array_map('strval', (array) ($cfg['kategori'] ?? []))));
        if (empty($kategoriIds)) {
            $defaultNames = [
                'LCD TOUCHSREEN',
                'TOUCHSCREEN (hanya touchscreen)',
                'PCB CHARGER / BOARD CHARGER / PAPAN CAS',
                'BATTERY',
                'FLEXIBLE',
                'CAMERA',
                'IC & Chipset',
            ];
            $kategoriIds = KategoriProduk::query()
                ->where('is_active', true)
                ->whereIn('nama', $defaultNames)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();
        }
        if ($produk->kategori_id) {
            $kategoriIds[] = (string) $produk->kategori_id;
        }
        $kategoriIds = array_values(array_unique(array_filter($kategoriIds)));

        $baseQuery = fn () => Produk::query()
            ->select('produk.*')
            ->where('produk.is_active', true)
            ->where('produk.id', '!=', $produk->id)
            ->withSum('stokItems', 'jumlah')
            ->with(['tipeHps', 'kualitas']);

        $applyCompatible = function ($q) use ($tipeIds, $modelNames, $familyNames): void {
            if (! empty($tipeIds)) {
                $q->whereHas('tipeHps', fn ($hq) => $hq->whereIn('tipe_hp.id', $tipeIds));
            }
            foreach (array_merge($modelNames, $familyNames) as $model) {
                $needle = '%'.$model.'%';
                $q->orWhere('produk.model_kompatibel', 'like', $needle)
                    ->orWhere('produk.nama', 'like', $needle)
                    ->orWhere('produk.kompatibilitas_hp', 'like', $needle);
            }
        };

        $compatibleItems = collect();
        $categoryItems = collect();

        if ($mode !== 'kategori') {
            $compatibleItems = $baseQuery()
                ->where($applyCompatible)
                ->orderByRaw('COALESCE(stok_items_sum_jumlah, 0) > 0 DESC')
                ->limit($limit)
                ->get();
        }

        if ($mode !== 'compatible' && ! empty($kategoriIds)) {
            $categoryItems = $baseQuery()
                ->whereIn('produk.kategori_id', $kategoriIds)
                ->whereNotIn('produk.id', $compatibleItems->pluck('id')->all())
                ->orderByRaw('COALESCE(stok_items_sum_jumlah, 0) > 0 DESC')
                ->limit($limit)
                ->get();
        }

        return $compatibleItems
            ->concat($categoryItems)
            ->unique('id')
            ->map(function (Produk $p) use ($tipeIds, $modelNames, $familyNames, $kategoriIds): array {
                $score = 0;
                if (! empty($tipeIds) && $p->tipeHps->contains(fn ($t) => in_array($t->id, $tipeIds, true))) {
                    $score += 100;
                }
                $hay = strtolower(trim(
                    (string) $p->model_kompatibel.' '.(string) $p->nama.' '.(string) json_encode($p->kompatibilitas_hp)
                ));
                foreach ($modelNames as $modelName) {
                    if ($hay !== '' && str_contains($hay, strtolower($modelName))) {
                        $score += 50;
                    }
                }
                foreach ($familyNames as $familyName) {
                    if ($hay !== '' && str_contains($hay, strtolower($familyName))) {
                        $score += 25;
                    }
                }
                if ($p->kategori_id && in_array((string) $p->kategori_id, $kategoriIds, true)) {
                    $score += 10;
                }
                if ((int) ($p->stok_items_sum_jumlah ?? 0) > 0) {
                    $score += 5;
                }

                return ['produk' => $p, 'score' => $score];
            })
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('produk')
            ->values();
    }

    public function render()
    {
        if ($this->slug) {
            $webService = app(WebKonsumenService::class);
            $reviews = WebReview::with('pelanggan')
                ->where('produk_id', $this->productDetail?->id)
                ->where('is_approved', true)
                ->latest()
                ->get();

            return view('modules.marketplace.livewire.shop-detail', [
                'produk' => $this->productDetail,
                'hargaInfo' => $this->hargaInfo,
                'stokPerCabang' => $this->stokPerCabang,
                'stokPerVariant' => $this->stokPerVariant,
                'stokTotal' => $this->stokTotal,
                'selectedGadgetModel' => $this->selectedGadgetModel,
                'webConfig' => $webService->getAll(),
                'reviews' => $reviews,
                'fotoDefault' => $this->fotoDefault,
                'relatedProducts' => $this->relatedProducts,
                'relatedTitle' => trim((string) (app(WebKonsumenService::class)->get('related_products', [])['judul'] ?? '')) ?: 'Produk Terkait',
            ])->layout('layouts.marketplace', ['title' => $this->productDetail?->nama ?? 'Produk']);
        }

        $webService = app(WebKonsumenService::class);
        $webConfig = $webService->getAll();

        $featuredIds = array_values(array_filter(array_map('strval', (array) ($webConfig['featured_categories'] ?? []))));
        if (! array_key_exists('featured_categories', $webConfig)) {
            // Belum pernah diatur dari CMS: pakai kategori utama yang paling sering dicari.
            $featuredNames = [
                'LCD TOUCHSREEN',
                'TOUCHSCREEN (hanya touchscreen)',
                'PCB CHARGER / BOARD CHARGER / PAPAN CAS',
                'PCB CHARGER',
                'BATTERY',
                'FLEXIBLE',
                'CAMERA',
                'IC & Chipset',
            ];
            $featuredIds = KategoriProduk::query()
                ->where('is_active', true)
                ->whereIn('nama', $featuredNames)
                ->get(['id', 'nama'])
                ->sortBy(fn ($k) => array_search($k->nama, $featuredNames, true))
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();
        }
        $featuredOptions = $featuredIds === []
            ? []
            : KategoriProduk::whereIn('id', $featuredIds)
                ->get(['id', 'nama'])
                ->sortBy(fn ($k) => array_search((string) $k->id, $featuredIds, true))
                ->map(fn ($k): array => ['value' => (string) $k->id, 'label' => (string) $k->nama])
                ->values()
                ->all();

        $metaTitle = 'Katalog Sparepart — '.($webConfig['store_name'] ?? 'Bremspace');
        if ($this->activeCategoryName && $this->filterHpModel) {
            $modelLabel = TipeHp::resolveLabelForModel($this->filterHpModel, $this->filterHpMerk ?: null);
            $metaTitle = "Sparepart {$this->activeCategoryName} {$modelLabel} — ".($webConfig['store_name'] ?? 'Bremspace');
        } elseif ($this->filterHpModel) {
            $modelLabel = TipeHp::resolveLabelForModel($this->filterHpModel, $this->filterHpMerk ?: null);
            $metaTitle = "Katalog Suku Cadang {$modelLabel} — ".($webConfig['store_name'] ?? 'Bremspace');
        } elseif ($this->activeCategoryName) {
            $metaTitle = "Katalog {$this->activeCategoryName} — ".($webConfig['store_name'] ?? 'Bremspace');
        }

        /** @var array<int, string> $hpModelList */
        $hpModelList = (array) Cache::remember(
            'shop.hp.merged-models.v1'.($this->filterHpMerk ? ':'.$this->filterHpMerk : ''),
            self::HP_LIST_CACHE_TTL,
            function (): array {
                $extraModels = TipeHp::whereHas('produk', fn ($q) => $q->where('is_active', true))
                    ->when($this->filterHpMerk, fn ($q) => $q->where('merk', $this->filterHpMerk))
                    ->pluck('model')
                    ->all();

                $q = Produk::where('is_active', true)
                    ->whereNotNull('model_kompatibel')
                    ->where('model_kompatibel', '!=', '');
                if ($this->filterHpMerk) {
                    $q->where('brand_kompatibel', $this->filterHpMerk);
                }
                $extraFromProduk = $q->pluck('model_kompatibel')
                    ->flatMap(fn ($m) => preg_split('/[,;\/]+/', (string) $m))
                    ->map(fn ($m) => trim($m))
                    ->filter()
                    ->all();

                $merged = [];
                foreach (array_merge($this->getHpModelListProperty(), $extraModels, $extraFromProduk) as $item) {
                    $modelStr = trim((string) $item);
                    if ($modelStr !== '') {
                        $merged[$modelStr] = true;
                    }
                }
                $allModels = array_keys($merged);
                sort($allModels);

                return $allModels;
            }
        );

        return view('modules.marketplace.livewire.shop-catalog', [
            'categories' => $this->categories,
            'brands' => $this->brands,
            'hpMerkList' => $this->hpMerkList,
            'hpModelList' => $hpModelList,
            'kualitasList' => $this->kualitasList,
            'products' => $this->products,
            'webConfig' => $webConfig,
            'featuredCategories' => $featuredOptions,
            'webBanners' => $webService->getActiveBanners(),
            'tokoLocations' => $this->getTokoLocations(),
            'activeCategoryName' => $this->activeCategoryName,
            'filterKategori' => $this->filterKategori,
            'filterKategoriSort' => $this->filterKategoriSort,
            'filterHpModel' => $this->filterHpModel,
            'filterHpMerk' => $this->filterHpMerk,
            'filterBrand' => $this->filterBrand,
            'filterKondisi' => $this->filterKondisi,
            'search' => $this->search,
            'searchSuggestions' => $this->searchSuggestions,
            'suggestionHasMore' => $this->searchSuggestionsHasMore,
            'suggestionLimit' => $this->suggestionLimit,
            'fotoDefault' => $this->fotoDefault,
            'lazyLoad' => $this->lazyLoadEnabled,
            'infiniteScroll' => $this->infiniteScrollEnabled,
            'loadedPages' => $this->loadedPages,
        ])->layout('layouts.marketplace', [
            'title' => $metaTitle,
        ]);
    }

    /** @return array<int, array{nama: string, alamat: ?string, telepon: ?string, lat: float, lng: float}> */
    private function getTokoLocations(): array
    {
        try {
            return Cabang::query()
                ->where('is_active', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('nama')
                ->get(['nama', 'alamat', 'telepon', 'latitude', 'longitude'])
                ->map(fn ($c) => [
                    'nama' => $c->nama,
                    'alamat' => $c->alamat,
                    'telepon' => $c->telepon,
                    'lat' => (float) $c->latitude,
                    'lng' => (float) $c->longitude,
                ])->toArray();
        } catch (QueryException) {
            // shortcut: fallback saat migrasi koordinat cabang belum dijalankan
            return [];
        }
    }
}
