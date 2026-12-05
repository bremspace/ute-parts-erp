<?php

namespace App\Modules\Marketplace\Livewire;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Marketplace\Models\WebArticle;
use App\Modules\Marketplace\Models\WebBanner;
use App\Modules\Marketplace\Models\WebFaq;
use App\Modules\Marketplace\Models\WebReview;
use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Servis\Models\JenisServis;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Services\SmartSearchService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class WebKonsumenSettings extends Component
{
    use WithFileUploads;
    use WithPagination;

    public const VALID_TABS = ['hero', 'branding', 'banner', 'stok', 'panduan', 'review', 'faq', 'kontak', 'pembayaran', 'footer', 'preview'];

    public string $activeTab = 'hero'; // hero, branding, banner, stok, panduan, review, faq, kontak, pembayaran, preview

    public string $previewDevice = 'desktop'; // desktop, mobile

    // Upload temporary files
    public $uploadLogo = null;

    public $uploadAppLogo = null;

    public $uploadAppFavicon = null;

    public $uploadLoginBg = null;

    public $uploadHeroBg = null;

    public mixed $uploadDefaultProductPhoto = null;

    /** Daftar logo + nama supplier/mitra yang ditampilkan di footer toko. */
    public string $supplierNama = '';

    public mixed $uploadSupplierLogo = null;

    public array $supplierLogos = [];

    public $uploadBannerDesktop = null;

    public $uploadBannerMobile = null;

    public $uploadBannerVideoDesktop = null;

    public $uploadBannerVideoMobile = null;

    // Form states
    public array $brandingForm = [
        'store_logo_url' => '/images/ut-mark.svg',
        'app_logo_url' => '',
        'app_favicon_url' => '',
        'store_phone' => '',
        'store_address' => '',
        'member_id_prefix' => 'UTE',
        'store_identity_position' => 'footer', // header | footer | both | hidden
        'topbar_active' => true,
        'topbar_text' => 'Garansi Resmi Toko & Kirim Cepat se-Indonesia',
        'topbar_url' => '',
        'customer_login_bg_image' => '',
        'customer_login_bg_overlay' => 'scrim_dark', // scrim_dark, scrim_heavy, frosted_glass

        // SEO
        'seo_title' => '',
        'seo_description' => '',
        'seo_keywords' => '',
    ];

    public array $heroForm = [
        'hero_active' => true,
        'hero_display_mode' => 'hero_standard', // hero_standard, carousel_replace, hero_and_carousel
        'hero_bg_image' => '',
        'hero_bg_overlay' => 'scrim_dark', // scrim_dark, scrim_heavy, glass_card
        'hero_badge_text' => 'Official Quality Parts & Repair Center',
        'hero_headline' => "Suku Cadang Presisi.\nGaransi Nyata Toko Resmi.",
        'hero_subheadline' => 'Layar LCD grade OEM, modul baterai densitas tinggi, hingga sparepart IC dengan kalibrasi uji pabrik.',
        'hero_right_widget' => 'member_card',
        'hero_features' => [],
        'hero_stats' => [],
    ];

    /** Kategori unggulan yang tampil sebagai pill cepat di atas filter katalog. */
    public array $featuredCategories = [];

    /** Urutan manual ID kategori unggulan (dipisah koma). */
    public string $featuredOrder = '';

    /** Daftar kategori utama yang bisa dipilih sebagai unggulan. */
    public array $kategoriPilihan = [];

    /** Badge pada kartu produk katalog. Semarik-marik bisa dimatikan per item dari CMS. */
    public array $badgeForm = [
        'kualitas' => true,
        'kondisi' => true,
        'stok' => true,
        'tier' => true,
        'garansi' => true,
        'garansi_text' => 'Garansi Toko',
        'kompatibilitas' => true,
        'diskon' => true,
        'box_price' => true,
        'box_saving' => true,
    ];

    /** Blok produk terkait di halaman detail: aturan kompatibilitas HP + fallback kategori. */
    public array $relatedForm = [
        'active' => true,
        'mode' => 'both', // compatible | kategori | both
        'judul' => 'Produk Terkait',
        'limit' => 8,
        'kategori' => [],
    ];

    public array $stockForm = [
        'stock_display_mode' => 'threshold_only',
        'stock_threshold_limit' => 5,
        'show_branch_breakdown' => true,
        'show_sold_counter' => true,
        'show_tier_teaser' => true,
        'catalog_per_page' => 24,
        'hide_out_of_stock' => false,
        'default_product_photo' => false,
        'default_product_photo_url' => '',
        'catalog_lazy_load' => true,
        'catalog_infinite_scroll' => false,
        'allowed_filters' => [
            'enabled' => true,
            'kategori' => true,
            'kondisi' => true,
            'hp' => true,
            'brand' => true,
            'harga' => true,
            'kualitas' => true,
            'stok' => true,
        ],
    ];

    public array $contactForm = [
        'wa_floating_active' => true,
        'wa_number' => '6281299505350',
        'wa_default_msg' => 'Halo Admin, saya ingin tanya sparepart / produk...',
        'operating_hours' => 'Senin - Sabtu: 08.00 - 21.00 WIB',
        'social_links' => [
            'instagram' => '',
            'tiktok' => '',
            'shopee' => '',
            'tokopedia' => '',
        ],
        'popup_active' => false,
        'popup_banner_id' => '',
        'popup_frequency' => 'once_per_day',
    ];

    public array $paymentForm = [
        'payment_mp_duitku_enabled' => true,
        'payment_mp_qris_toko_enabled' => true,
    ];

    public array $footerForm = [
        'footer_columns' => 4,
        'footer_show_trust' => true,
        'footer_show_links' => true,
        'footer_show_suppliers' => true,
        'footer_show_contact' => true,
        'footer_show_social' => true,
        'footer_tagline' => '',
        'footer_copyright' => '',
    ];

    public array $footerLinks = [];

    public string $footerLinkLabel = '';

    public string $footerLinkUrl = '';

    // Banner Modal State
    public bool $bannerModalOpen = false;

    public array $bannerForm = [
        'id' => null,
        'judul' => '',
        'badge_label' => '',
        'tipe_media' => 'image', // image, gif, video
        'gambar_desktop' => '',
        'gambar_mobile' => '',
        'video_desktop' => '',
        'video_mobile' => '',
        'target_url' => '',
        'posisi' => 'hero_slider',
        'urutan' => 1,
        'is_active' => true,
        'tanggal_mulai' => null,
        'tanggal_selesai' => null,
    ];

    // Knowledge Base / Panduan State
    public bool $articleModalOpen = false;

    public string $articleSearch = '';

    public string $articleKategoriFilter = '';

    public $uploadArticleCover = null;

    public $uploadArticleVideo = null;

    // Smart Search untuk Part & Jasa di Modal Artikel
    public string $partSearchQuery = '';

    public string $servisSearchQuery = '';

    public array $articleForm = [
        'id' => null,
        'judul' => '',
        'slug' => '',
        'kategori' => 'panduan_servis',
        'ringkasan' => '',
        'konten_lengkap' => '',
        'tipe_media_cover' => 'image', // image, gif, video
        'cover_image' => '',
        'cover_video' => '',
        'youtube_url' => '',
        'produk_terkait_ids' => [],
        'rekomendasi_servis_id' => null,
        'meta_title' => '',
        'meta_description' => '',
        'is_published' => true,
    ];

    // Review & Moderasi State
    public string $reviewFilter = 'all'; // all, pending, approved, featured

    public string $reviewTipe = 'all'; // all, produk, servis

    public bool $tanggapanModalOpen = false;

    public ?int $selectedReviewId = null;

    public string $adminTanggapanText = '';

    // FAQ State
    public bool $faqModalOpen = false;

    public array $faqForm = [
        'id' => null,
        'kategori' => 'garansi',
        'pertanyaan' => '',
        'jawaban' => '',
        'urutan' => 1,
        'is_active' => true,
    ];

    public function mount(WebKonsumenService $service, ?string $tab = null): void
    {
        $tabParam = $tab ?: request('tab');
        if ($tabParam && in_array($tabParam, self::VALID_TABS, true)) {
            $this->activeTab = $tabParam;
        }

        $settings = $service->getAll();

        // Populate Branding
        $crmConfig = app(KonfigurasiService::class);
        $this->brandingForm['app_logo_url'] = (string) ($crmConfig->get('app_logo') ?? '');
        $this->brandingForm['app_favicon_url'] = (string) ($crmConfig->get('app_favicon') ?? '');
        $this->brandingForm['store_logo_url'] = $settings['store_logo_url'] ?? '/images/ut-mark.svg';
        $this->supplierLogos = is_array($settings['supplier_logos'] ?? null) ? array_values($settings['supplier_logos']) : [];
        $this->brandingForm['store_phone'] = (string) ($settings['store_phone'] ?? '');
        $this->brandingForm['store_address'] = (string) ($settings['store_address'] ?? '');
        $this->brandingForm['member_id_prefix'] = strtoupper((string) ($settings['member_id_prefix'] ?? 'UTE'));
        $pos = (string) ($settings['store_identity_position'] ?? 'footer');
        $this->brandingForm['store_identity_position'] = in_array($pos, ['header', 'footer', 'both', 'hidden'], true) ? $pos : 'both';
        $this->brandingForm['topbar_active'] = (bool) ($settings['topbar_active'] ?? true);
        $this->brandingForm['topbar_text'] = $settings['topbar_text'] ?? '';
        $this->brandingForm['topbar_url'] = $settings['topbar_url'] ?? '';
        $this->brandingForm['customer_login_bg_image'] = $settings['customer_login_bg_image'] ?? '';
        $this->brandingForm['customer_login_bg_overlay'] = $settings['customer_login_bg_overlay'] ?? 'scrim_dark';

        // SEO
        $this->brandingForm['seo_title'] = $settings['seo_title'] ?? '';
        $this->brandingForm['seo_description'] = $settings['seo_description'] ?? '';
        $this->brandingForm['seo_keywords'] = $settings['seo_keywords'] ?? '';
        // Helper defensive parsing array
        $asArray = function ($val, array $default): array {
            if (is_array($val)) {
                return $val;
            }
            if (is_string($val) && $val !== '') {
                $decoded = json_decode($val, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }

            return $default;
        };

        // Populate Footer
        $this->footerForm['footer_columns'] = (int) ($settings['footer_columns'] ?? 4);
        $this->footerForm['footer_show_trust'] = (bool) ($settings['footer_show_trust'] ?? true);
        $this->footerForm['footer_show_links'] = (bool) ($settings['footer_show_links'] ?? true);
        $this->footerForm['footer_show_suppliers'] = (bool) ($settings['footer_show_suppliers'] ?? true);
        $this->footerForm['footer_show_contact'] = (bool) ($settings['footer_show_contact'] ?? true);
        $this->footerForm['footer_show_social'] = (bool) ($settings['footer_show_social'] ?? true);
        $this->footerForm['footer_tagline'] = (string) ($settings['footer_tagline'] ?? '');
        $this->footerForm['footer_copyright'] = (string) ($settings['footer_copyright'] ?? '');
        $this->footerLinks = $asArray($settings['footer_links'] ?? null, [
            ['label' => 'Katalog Sparepart', 'url' => url('/')],
            ['label' => 'Panduan Lab', 'url' => route('panduan.index')],
            ['label' => 'Booking Servis', 'url' => route('servis.booking')],
            ['label' => 'Lacak Servis', 'url' => url('/tracking')],
            ['label' => 'Akun & Membership', 'url' => route('customer.account')],
        ]);

        // Populate Hero
        $this->heroForm['hero_active'] = (bool) ($settings['hero_active'] ?? true);
        $this->heroForm['hero_display_mode'] = $settings['hero_display_mode'] ?? 'hero_standard';
        $this->heroForm['hero_bg_image'] = $settings['hero_bg_image'] ?? '';
        $this->heroForm['hero_bg_overlay'] = $settings['hero_bg_overlay'] ?? 'scrim_dark';
        $this->heroForm['hero_badge_text'] = $settings['hero_badge_text'] ?? '';
        $this->heroForm['hero_headline'] = $settings['hero_headline'] ?? '';
        $this->heroForm['hero_subheadline'] = $settings['hero_subheadline'] ?? '';
        $this->heroForm['hero_right_widget'] = $settings['hero_right_widget'] ?? 'member_card';
        $this->heroForm['hero_features'] = $asArray($settings['hero_features'] ?? null, [
            ['icon' => 'qc', 'text' => '100% Diagnostic QC Passed'],
            ['icon' => 'shield', 'text' => 'Garansi Ganti Unit'],
            ['icon' => 'clock', 'text' => 'Ambil Cepat di Cabang'],
        ]);
        $this->heroForm['hero_stats'] = $asArray($settings['hero_stats'] ?? null, [
            ['label' => 'Item Terkatalog', 'type' => 'dynamic_catalog', 'val' => ''],
            ['label' => 'Pick-up Center', 'type' => 'fixed', 'val' => '5 Cabang'],
            ['label' => 'Kepuasan', 'type' => 'fixed', 'val' => '99.4%'],
        ]);

        // Populate Stock & Catalog
        $this->stockForm['stock_display_mode'] = $settings['stock_display_mode'] ?? 'threshold_only';
        $this->stockForm['stock_threshold_limit'] = (int) ($settings['stock_threshold_limit'] ?? 5);
        $this->stockForm['show_branch_breakdown'] = (bool) ($settings['show_branch_breakdown'] ?? true);
        $this->stockForm['show_sold_counter'] = (bool) ($settings['show_sold_counter'] ?? true);
        $this->stockForm['show_tier_teaser'] = (bool) ($settings['show_tier_teaser'] ?? true);
        $this->stockForm['catalog_per_page'] = (int) ($settings['catalog_per_page'] ?? 24);
        $this->stockForm['hide_out_of_stock'] = (bool) ($settings['hide_out_of_stock'] ?? false);
        $this->stockForm['default_product_photo'] = (bool) ($settings['default_product_photo'] ?? false);
        $this->stockForm['default_product_photo_url'] = (string) ($settings['default_product_photo_url'] ?? '');
        $this->stockForm['catalog_lazy_load'] = (bool) ($settings['catalog_lazy_load'] ?? true);
        $this->stockForm['catalog_infinite_scroll'] = (bool) ($settings['catalog_infinite_scroll'] ?? false);
        $allowedFilters = $asArray($settings['allowed_filters'] ?? null, []);
        if (! empty($allowedFilters)) {
            $this->stockForm['allowed_filters'] = array_merge($this->stockForm['allowed_filters'], $allowedFilters);
        }

        // Populate Product Card Badges
        $savedBadges = $asArray($settings['catalog_badges'] ?? null, []);
        $this->badgeForm = array_merge($this->badgeForm, $savedBadges);

        // Populate Produk Terkait
        $savedRelated = $asArray($settings['related_products'] ?? null, []);
        $this->relatedForm = array_merge($this->relatedForm, $savedRelated);
        $this->relatedForm['active'] = (bool) $this->relatedForm['active'];
        $this->relatedForm['limit'] = max(4, min(12, (int) $this->relatedForm['limit']));
        $this->relatedForm['kategori'] = array_values(array_filter(array_map('strval', $asArray($this->relatedForm['kategori'] ?? null, []))));

        // Populate Kategori Unggulan
        $this->featuredCategories = array_values(array_filter(
            array_map('strval', $asArray($settings['featured_categories'] ?? null, []))
        ));
        $this->featuredOrder = implode(',', $this->featuredCategories);
        $this->kategoriPilihan = KategoriProduk::query()
            ->where(function ($q) {
                $q->whereNull('parent_id')->orWhere('parent_id', 0);
            })
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn ($k): array => ['value' => (string) $k->id, 'label' => (string) $k->nama])
            ->all();

        // Populate Contact & Popup
        $this->contactForm['wa_floating_active'] = (bool) ($settings['wa_floating_active'] ?? true);
        $this->contactForm['wa_number'] = $settings['wa_number'] ?? ($settings['store_phone'] ?? '');
        $this->contactForm['wa_default_msg'] = $settings['wa_default_msg'] ?? '';
        $this->contactForm['operating_hours'] = $settings['operating_hours'] ?? '';
        $socialLinks = $asArray($settings['social_links'] ?? null, []);
        if (! empty($socialLinks)) {
            $this->contactForm['social_links'] = array_merge($this->contactForm['social_links'], $socialLinks);
        }
        $this->contactForm['popup_active'] = (bool) ($settings['popup_active'] ?? false);
        $this->contactForm['popup_banner_id'] = (string) ($settings['popup_banner_id'] ?? '');
        $this->contactForm['popup_frequency'] = $settings['popup_frequency'] ?? 'once_per_day';

        // Populate Payment Options (KonfigurasiService adalah runtime source of truth)
        $crmConfig = app(KonfigurasiService::class);
        $crmDuitku = $crmConfig->get('payment_mp_duitku_enabled');
        $crmQrisToko = $crmConfig->get('payment_mp_qris_toko_enabled');
        $this->paymentForm['payment_mp_duitku_enabled'] = $crmDuitku !== null
            ? (bool) $crmDuitku
            : (bool) ($settings['payment_mp_duitku_enabled'] ?? true);
        $this->paymentForm['payment_mp_qris_toko_enabled'] = $crmQrisToko !== null
            ? (bool) $crmQrisToko
            : (bool) ($settings['payment_mp_qris_toko_enabled'] ?? true);
    }

    public function updatedPaymentForm(mixed $value, string $key): void
    {
        if (! in_array($key, ['payment_mp_duitku_enabled', 'payment_mp_qris_toko_enabled'], true)) {
            return;
        }

        $this->persistPaymentChannels(app(WebKonsumenService::class));
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Status saluran pembayaran marketplace langsung diperbarui.',
        ]);
    }

    public function savePaymentChannels(WebKonsumenService $service): void
    {
        $this->persistPaymentChannels($service);
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan saluran pembayaran marketplace berhasil disimpan.',
        ]);
    }

    private function persistPaymentChannels(WebKonsumenService $service): void
    {
        $duitkuEnabled = (bool) ($this->paymentForm['payment_mp_duitku_enabled'] ?? false);
        $qrisTokoEnabled = (bool) ($this->paymentForm['payment_mp_qris_toko_enabled'] ?? false);

        $service->saveSettings([
            'payment_mp_duitku_enabled' => $duitkuEnabled,
            'payment_mp_qris_toko_enabled' => $qrisTokoEnabled,
        ], Auth::id());

        $crmConfig = app(KonfigurasiService::class);
        $crmConfig->set('payment_mp_duitku_enabled', $duitkuEnabled, 'Aktivasi Gateway Duitku MP');
        $crmConfig->set('payment_mp_qris_toko_enabled', $qrisTokoEnabled, 'Aktivasi QRIS Dinamis Toko MP');
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, self::VALID_TABS, true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->dispatch('tab-changed', tab: $tab, url: url('/app/pengaturan/web-konsumen/'.$tab));
    }

    public function setDevice(string $device): void
    {
        $this->previewDevice = $device;
    }

    public function removeDefaultProductPhoto(): void
    {
        $this->stockForm['default_product_photo_url'] = '';
        $this->uploadDefaultProductPhoto = null;
    }

    public function removeHeroBg(): void
    {
        $this->heroForm['hero_bg_image'] = '';
        $this->uploadHeroBg = null;
    }

    public function removeLoginBg(): void
    {
        $this->brandingForm['customer_login_bg_image'] = '';
        $this->uploadLoginBg = null;
    }

    public function removeAppLogo(): void
    {
        $this->brandingForm['app_logo_url'] = '';
        $this->uploadAppLogo = null;
    }

    public function removeAppFavicon(): void
    {
        $this->brandingForm['app_favicon_url'] = '';
        $this->uploadAppFavicon = null;
    }

    public function tambahFooterLink(): void
    {
        $this->validate([
            'footerLinkLabel' => 'required|string|max:60',
            'footerLinkUrl' => 'required|string|max:255',
        ]);

        $this->footerLinks[] = [
            'label' => trim($this->footerLinkLabel),
            'url' => trim($this->footerLinkUrl),
        ];
        $this->footerLinkLabel = '';
        $this->footerLinkUrl = '';
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Tautan footer ditambahkan. Klik Simpan Perubahan.']);
    }

    public function hapusFooterLink(int $index): void
    {
        unset($this->footerLinks[$index]);
        $this->footerLinks = array_values($this->footerLinks);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Tautan footer dihapus. Klik Simpan Perubahan.']);
    }

    public function tambahSupplierLogo(): void
    {
        $this->validate([
            'supplierNama' => 'required|string|max:100',
            'uploadSupplierLogo' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ]);

        $path = $this->uploadSupplierLogo->store('web-konsumen/supplier', 'public');
        $this->supplierLogos[] = [
            'nama' => trim($this->supplierNama),
            'logo' => '/storage/'.$path,
        ];

        $this->supplierNama = '';
        $this->uploadSupplierLogo = null;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Supplier ditambahkan. Klik Simpan Perubahan agar tampil di toko.']);
    }

    public function hapusSupplierLogo(int $index): void
    {
        $foto = $this->supplierLogos[$index]['logo'] ?? null;
        if ($foto && str_starts_with((string) $foto, '/storage/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', (string) $foto));
        }
        unset($this->supplierLogos[$index]);
        $this->supplierLogos = array_values($this->supplierLogos);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Supplier dihapus. Klik Simpan Perubahan.']);
    }

    /** Gabungkan urutan manual dengan checkbox unggulan tanpa duplikat. */
    private function featuredCategoriesOrdered(): array
    {
        $selected = array_values(array_filter(array_map('strval', $this->featuredCategories)));
        $ordered = [];

        foreach (explode(',', $this->featuredOrder) as $id) {
            $id = trim($id);
            if ($id !== '' && in_array($id, $selected, true) && ! in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }

        foreach ($selected as $id) {
            if (! in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }

        return $ordered;
    }

    public function save(WebKonsumenService $service, AuditService $audit): void
    {
        // Semua upload gambar wajib divalidasi di server. accept="image/*" di HTML
        // bisa dilewati, jadi tanpa rule ini file .php bisa mendarat di disk publik.
        // SVG diizinkan khusus logo (sesuai petunjuk UI), format lain tetap raster.
        $this->validate([
            'uploadLogo' => 'nullable|mimes:jpeg,png,jpg,webp,gif,svg|max:2048',
            'uploadAppLogo' => 'nullable|mimes:jpeg,png,jpg,webp,gif,svg|max:2048',
            'uploadAppFavicon' => 'nullable|mimes:jpeg,png,jpg,webp,svg|max:1024',
            'uploadLoginBg' => 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192',
            'uploadHeroBg' => 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192',
            'uploadDefaultProductPhoto' => 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192',
            'uploadSupplierLogo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ]);

        // Handle upload logo bila ada
        if ($this->uploadLogo) {
            $path = $this->uploadLogo->store('web-konsumen', 'public');
            $this->brandingForm['store_logo_url'] = '/storage/'.$path;
            $this->uploadLogo = null;
        }

        // Logo backoffice (dipakai <x-ui.logo> di sidebar)
        if ($this->uploadAppLogo) {
            $path = $this->uploadAppLogo->store('web-konsumen', 'public');
            $this->brandingForm['app_logo_url'] = '/storage/'.$path;
            $this->uploadAppLogo = null;
        }

        // Favicon aplikasi
        if ($this->uploadAppFavicon) {
            $path = $this->uploadAppFavicon->store('web-konsumen', 'public');
            $this->brandingForm['app_favicon_url'] = '/storage/'.$path;
            $this->uploadAppFavicon = null;
        }

        // Handle upload customer login background bila ada
        if ($this->uploadLoginBg) {
            $path = $this->uploadLoginBg->store('web-konsumen', 'public');
            $this->brandingForm['customer_login_bg_image'] = '/storage/'.$path;
            $this->uploadLoginBg = null;
        }

        // Handle upload hero background bila ada
        if ($this->uploadHeroBg) {
            $path = $this->uploadHeroBg->store('web-konsumen', 'public');
            $this->heroForm['hero_bg_image'] = '/storage/'.$path;
            $this->uploadHeroBg = null;
        }

        // Handle upload foto default produk bila ada
        if ($this->uploadDefaultProductPhoto) {
            $path = $this->uploadDefaultProductPhoto->store('web-konsumen', 'public');
            $this->stockForm['default_product_photo_url'] = '/storage/'.$path;
            $this->uploadDefaultProductPhoto = null;
        }

        $before = $service->getAll();

        $payload = [
            // Branding
            'store_logo_url' => $this->brandingForm['store_logo_url'],
            'store_phone' => (string) $this->brandingForm['store_phone'],
            'store_address' => (string) $this->brandingForm['store_address'],
            'member_id_prefix' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($this->brandingForm['member_id_prefix'] ?? 'UTE')) ?: 'UTE'),
            'store_identity_position' => in_array($this->brandingForm['store_identity_position'] ?? 'footer', ['header', 'footer', 'both', 'hidden'], true)
                ? $this->brandingForm['store_identity_position']
                : 'footer',
            'topbar_active' => $this->brandingForm['topbar_active'],
            'topbar_text' => $this->brandingForm['topbar_text'],
            'topbar_url' => $this->brandingForm['topbar_url'],
            'customer_login_bg_image' => $this->brandingForm['customer_login_bg_image'],
            'customer_login_bg_overlay' => $this->brandingForm['customer_login_bg_overlay'],
            'supplier_logos' => $this->supplierLogos,

            // Footer
            'footer_columns' => (int) $this->footerForm['footer_columns'],
            'footer_show_trust' => (bool) $this->footerForm['footer_show_trust'],
            'footer_show_links' => (bool) $this->footerForm['footer_show_links'],
            'footer_show_suppliers' => (bool) $this->footerForm['footer_show_suppliers'],
            'footer_show_contact' => (bool) $this->footerForm['footer_show_contact'],
            'footer_show_social' => (bool) $this->footerForm['footer_show_social'],
            'footer_tagline' => (string) $this->footerForm['footer_tagline'],
            'footer_copyright' => (string) $this->footerForm['footer_copyright'],
            'footer_links' => $this->footerLinks,

            // SEO
            'seo_title' => $this->brandingForm['seo_title'],
            'seo_description' => $this->brandingForm['seo_description'],
            'seo_keywords' => $this->brandingForm['seo_keywords'],
            // Hero
            'hero_active' => $this->heroForm['hero_active'],
            'hero_display_mode' => $this->heroForm['hero_display_mode'],
            'hero_bg_image' => $this->heroForm['hero_bg_image'],
            'hero_bg_overlay' => $this->heroForm['hero_bg_overlay'],
            'hero_badge_text' => $this->heroForm['hero_badge_text'],
            'hero_headline' => $this->heroForm['hero_headline'],
            'hero_subheadline' => $this->heroForm['hero_subheadline'],
            'hero_right_widget' => $this->heroForm['hero_right_widget'],
            'hero_features' => $this->heroForm['hero_features'],
            'hero_stats' => $this->heroForm['hero_stats'],

            // Stock
            'stock_display_mode' => $this->stockForm['stock_display_mode'],
            'stock_threshold_limit' => $this->stockForm['stock_threshold_limit'],
            'show_branch_breakdown' => $this->stockForm['show_branch_breakdown'],
            'show_sold_counter' => $this->stockForm['show_sold_counter'],

            // Catalog
            'show_tier_teaser' => $this->stockForm['show_tier_teaser'],
            'catalog_per_page' => $this->stockForm['catalog_per_page'],
            'hide_out_of_stock' => (bool) $this->stockForm['hide_out_of_stock'],
            'default_product_photo' => (bool) $this->stockForm['default_product_photo'],
            'default_product_photo_url' => (string) $this->stockForm['default_product_photo_url'],
            'catalog_lazy_load' => (bool) $this->stockForm['catalog_lazy_load'],
            'catalog_infinite_scroll' => (bool) $this->stockForm['catalog_infinite_scroll'],
            'allowed_filters' => $this->stockForm['allowed_filters'],

            // Product card badges
            'catalog_badges' => $this->badgeForm,

            // Produk terkait di halaman detail
            'related_products' => [
                'active' => (bool) $this->relatedForm['active'],
                'mode' => in_array($this->relatedForm['mode'], ['compatible', 'kategori', 'both'], true) ? $this->relatedForm['mode'] : 'both',
                'judul' => trim((string) ($this->relatedForm['judul'] ?? '')) ?: 'Produk Terkait',
                'limit' => max(4, min(12, (int) $this->relatedForm['limit'])),
                'kategori' => array_values(array_filter(array_map('strval', (array) ($this->relatedForm['kategori'] ?? [])))),
            ],

            // Kategori unggulan (urutan manual menang, sisanya dari checkbox)
            'featured_categories' => $this->featuredCategoriesOrdered(),

            // Contact & Popup
            'wa_floating_active' => $this->contactForm['wa_floating_active'],
            'wa_number' => $this->contactForm['wa_number'],
            'wa_default_msg' => $this->contactForm['wa_default_msg'],
            'operating_hours' => $this->contactForm['operating_hours'],
            'social_links' => $this->contactForm['social_links'],
            'popup_active' => $this->contactForm['popup_active'],
            'popup_banner_id' => $this->contactForm['popup_banner_id'],
            'popup_frequency' => $this->contactForm['popup_frequency'],

            // Pembayaran MP Toko
            'payment_mp_duitku_enabled' => (bool) $this->paymentForm['payment_mp_duitku_enabled'],
            'payment_mp_qris_toko_enabled' => (bool) $this->paymentForm['payment_mp_qris_toko_enabled'],
        ];

        $service->saveSettings($payload, Auth::id());

        // Sinkronisasi ke KonfigurasiService
        $crmConfig = app(KonfigurasiService::class);
        $crmConfig->set('member_id_prefix', (string) ($payload['member_id_prefix'] ?? 'UTE'), 'Prefix ID Member');
        $crmConfig->set('app_logo', (string) ($this->brandingForm['app_logo_url'] ?? ''), 'Logo Backoffice / Dashboard');
        $crmConfig->set('app_favicon', (string) ($this->brandingForm['app_favicon_url'] ?? ''), 'Favicon Aplikasi');
        $crmConfig->set('payment_mp_duitku_enabled', (bool) $this->paymentForm['payment_mp_duitku_enabled'], 'Aktivasi Gateway Duitku MP');
        $crmConfig->set('payment_mp_qris_toko_enabled', (bool) $this->paymentForm['payment_mp_qris_toko_enabled'], 'Aktivasi QRIS Dinamis Toko MP');
        $crmConfig->set('hide_out_of_stock', (bool) $this->stockForm['hide_out_of_stock'], 'Sembunyikan produk kosong di katalog toko');

        // Catat Audit Log
        $after = $service->getAll();
        $audit->catat(
            'WebKonsumenSetting',
            'update',
            null,
            'Memperbarui konfigurasi CMS Web Konsumen',
            $before,
            $after
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Konfigurasi web konsumen berhasil disimpan dan cache diperbarui!',
        ]);
    }

    // Banner Actions
    public function openCreateBanner(): void
    {
        $this->bannerForm = [
            'id' => null,
            'judul' => '',
            'badge_label' => '',
            'tipe_media' => 'image',
            'gambar_desktop' => '',
            'gambar_mobile' => '',
            'video_desktop' => '',
            'video_mobile' => '',
            'target_url' => '/shop',
            'posisi' => 'hero_slider',
            'urutan' => WebBanner::count() + 1,
            'is_active' => true,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ];
        $this->uploadBannerDesktop = null;
        $this->uploadBannerMobile = null;
        $this->uploadBannerVideoDesktop = null;
        $this->uploadBannerVideoMobile = null;
        $this->bannerModalOpen = true;
    }

    public function openEditBanner(int $id): void
    {
        $banner = WebBanner::findOrFail($id);
        $this->bannerForm = [
            'id' => $banner->id,
            'judul' => $banner->judul,
            'badge_label' => $banner->badge_label ?? '',
            'tipe_media' => $banner->tipe_media ?? 'image',
            'gambar_desktop' => $banner->gambar_desktop,
            'gambar_mobile' => $banner->gambar_mobile ?? '',
            'video_desktop' => $banner->video_desktop ?? '',
            'video_mobile' => $banner->video_mobile ?? '',
            'target_url' => $banner->target_url ?? '',
            'posisi' => $banner->posisi,
            'urutan' => $banner->urutan,
            'is_active' => (bool) $banner->is_active,
            'tanggal_mulai' => $banner->tanggal_mulai?->format('Y-m-d\TH:i'),
            'tanggal_selesai' => $banner->tanggal_selesai?->format('Y-m-d\TH:i'),
        ];
        $this->uploadBannerDesktop = null;
        $this->uploadBannerMobile = null;
        $this->uploadBannerVideoDesktop = null;
        $this->uploadBannerVideoMobile = null;
        $this->bannerModalOpen = true;
    }

    public function saveBanner(WebKonsumenService $service): void
    {
        $this->validate([
            'bannerForm.judul' => 'required|string|max:150',
            'bannerForm.tipe_media' => 'required|in:image,gif,video',
            'bannerForm.posisi' => 'required|in:hero_slider,hero_side,mid_catalog,popup_modal',
            'bannerForm.urutan' => 'required|integer|min:0',
            'uploadBannerDesktop' => $this->bannerForm['id'] ? 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192' : ($this->bannerForm['gambar_desktop'] ? 'nullable' : 'required|mimes:jpeg,png,jpg,webp,gif|max:8192'),
            'uploadBannerMobile' => 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192',
            'uploadBannerVideoDesktop' => 'nullable|mimes:mp4,webm,ogg|max:15360',
            'uploadBannerVideoMobile' => 'nullable|mimes:mp4,webm,ogg|max:15360',
        ]);

        if ($this->uploadBannerDesktop) {
            $path = $this->uploadBannerDesktop->store('web-konsumen/banners', 'public');
            $this->bannerForm['gambar_desktop'] = '/storage/'.$path;
        }

        if ($this->uploadBannerMobile) {
            $path = $this->uploadBannerMobile->store('web-konsumen/banners', 'public');
            $this->bannerForm['gambar_mobile'] = '/storage/'.$path;
        }

        if ($this->uploadBannerVideoDesktop) {
            $path = $this->uploadBannerVideoDesktop->store('web-konsumen/videos', 'public');
            $this->bannerForm['video_desktop'] = '/storage/'.$path;
        }

        if ($this->uploadBannerVideoMobile) {
            $path = $this->uploadBannerVideoMobile->store('web-konsumen/videos', 'public');
            $this->bannerForm['video_mobile'] = '/storage/'.$path;
        }

        $data = [
            'judul' => $this->bannerForm['judul'],
            'badge_label' => $this->bannerForm['badge_label'] ?: null,
            'tipe_media' => $this->bannerForm['tipe_media'],
            'gambar_desktop' => $this->bannerForm['gambar_desktop'],
            'gambar_mobile' => $this->bannerForm['gambar_mobile'] ?: null,
            'video_desktop' => $this->bannerForm['video_desktop'] ?: null,
            'video_mobile' => $this->bannerForm['video_mobile'] ?: null,
            'target_url' => $this->bannerForm['target_url'] ?: null,
            'posisi' => $this->bannerForm['posisi'],
            'urutan' => (int) $this->bannerForm['urutan'],
            'is_active' => (bool) $this->bannerForm['is_active'],
            'tanggal_mulai' => $this->bannerForm['tanggal_mulai'] ?: null,
            'tanggal_selesai' => $this->bannerForm['tanggal_selesai'] ?: null,
        ];

        if ($this->bannerForm['id']) {
            WebBanner::where('id', $this->bannerForm['id'])->update($data);
        } else {
            WebBanner::create($data);
        }

        $service->clearCache();
        $this->bannerModalOpen = false;

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Banner promosi berhasil disimpan!',
        ]);
    }

    public function toggleBannerStatus(int $id, WebKonsumenService $service): void
    {
        $banner = WebBanner::findOrFail($id);
        $banner->update(['is_active' => ! $banner->is_active]);
        $service->clearCache();

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Status banner berhasil diubah.',
        ]);
    }

    public function deleteBanner(int $id, WebKonsumenService $service): void
    {
        $banner = WebBanner::findOrFail($id);
        $banner->delete();
        $service->clearCache();

        $this->dispatch('alert', [
            'type' => 'warning',
            'message' => 'Banner berhasil dihapus.',
        ]);
    }

    // Knowledge Base / Panduan Actions
    public function openCreateArticle(): void
    {
        $this->articleForm = [
            'id' => null,
            'judul' => '',
            'slug' => '',
            'kategori' => 'panduan_servis',
            'ringkasan' => '',
            'konten_lengkap' => '',
            'tipe_media_cover' => 'image',
            'cover_image' => '',
            'cover_video' => '',
            'youtube_url' => '',
            'produk_terkait_ids' => [],
            'rekomendasi_servis_id' => null,
            'meta_title' => '',
            'meta_description' => '',
            'is_published' => true,
        ];
        $this->uploadArticleCover = null;
        $this->uploadArticleVideo = null;
        $this->partSearchQuery = '';
        $this->servisSearchQuery = '';
        $this->articleModalOpen = true;
    }

    public function openEditArticle(int $id): void
    {
        $article = WebArticle::findOrFail($id);
        $this->articleForm = [
            'id' => $article->id,
            'judul' => $article->judul,
            'slug' => $article->slug,
            'kategori' => $article->kategori,
            'ringkasan' => $article->ringkasan,
            'konten_lengkap' => $article->konten_lengkap,
            'tipe_media_cover' => $article->tipe_media_cover ?? 'image',
            'cover_image' => $article->cover_image ?? '',
            'cover_video' => $article->cover_video ?? '',
            'youtube_url' => $article->youtube_url ?? '',
            'produk_terkait_ids' => $article->produk_terkait_ids ?? [],
            'rekomendasi_servis_id' => $article->rekomendasi_servis_id,
            'meta_title' => $article->meta_title ?? '',
            'meta_description' => $article->meta_description ?? '',
            'is_published' => (bool) $article->is_published,
        ];
        $this->uploadArticleCover = null;
        $this->uploadArticleVideo = null;
        $this->partSearchQuery = '';
        $this->servisSearchQuery = '';
        $this->articleModalOpen = true;
    }

    public function toggleProdukTerkait(int $produkId): void
    {
        $current = (array) ($this->articleForm['produk_terkait_ids'] ?? []);
        if (in_array($produkId, $current, true)) {
            $this->articleForm['produk_terkait_ids'] = array_values(array_filter($current, fn ($id) => (int) $id !== $produkId));
        } else {
            $current[] = $produkId;
            $this->articleForm['produk_terkait_ids'] = array_values(array_unique($current));
        }
    }

    public function saveArticle(): void
    {
        $this->validate([
            'articleForm.judul' => 'required|string|max:200',
            'articleForm.kategori' => 'required|string|max:50',
            'articleForm.ringkasan' => 'required|string|max:300',
            'articleForm.konten_lengkap' => 'required|string',
            'uploadArticleCover' => 'nullable|mimes:jpeg,png,jpg,webp,gif|max:8192',
            'uploadArticleVideo' => 'nullable|mimes:mp4,webm,ogg|max:15360',
        ]);

        $slug = trim((string) $this->articleForm['slug']);
        if ($slug === '') {
            $slug = Str::slug($this->articleForm['judul']);
        } else {
            $slug = Str::slug($slug);
        }

        // Pastikan slug unik
        $querySlug = WebArticle::where('slug', $slug);
        if ($this->articleForm['id']) {
            $querySlug->where('id', '!=', $this->articleForm['id']);
        }
        if ($querySlug->exists()) {
            $slug .= '-'.substr(md5((string) mt_rand()), 0, 4);
        }

        if ($this->uploadArticleCover) {
            $path = $this->uploadArticleCover->store('web-konsumen/articles', 'public');
            $this->articleForm['cover_image'] = '/storage/'.$path;
        }

        if ($this->uploadArticleVideo) {
            $path = $this->uploadArticleVideo->store('web-konsumen/articles', 'public');
            $this->articleForm['cover_video'] = '/storage/'.$path;
        }

        $youtubeId = WebArticle::extractYouTubeId($this->articleForm['youtube_url'] ?: null);

        $data = [
            'judul' => $this->articleForm['judul'],
            'slug' => $slug,
            'kategori' => $this->articleForm['kategori'],
            'ringkasan' => $this->articleForm['ringkasan'],
            'konten_lengkap' => $this->articleForm['konten_lengkap'],
            'tipe_media_cover' => $this->articleForm['tipe_media_cover'],
            'cover_image' => $this->articleForm['cover_image'] ?: null,
            'cover_video' => $this->articleForm['cover_video'] ?: null,
            'youtube_url' => $this->articleForm['youtube_url'] ?: null,
            'youtube_video_id' => $youtubeId,
            'produk_terkait_ids' => ! empty($this->articleForm['produk_terkait_ids']) ? array_values(array_map('intval', (array) $this->articleForm['produk_terkait_ids'])) : null,
            'rekomendasi_servis_id' => $this->articleForm['rekomendasi_servis_id'] ?: null,
            'meta_title' => $this->articleForm['meta_title'] ?: null,
            'meta_description' => $this->articleForm['meta_description'] ?: null,
            'penulis_id' => Auth::id(),
            'is_published' => (bool) $this->articleForm['is_published'],
            'published_at' => $this->articleForm['is_published'] ? now() : null,
        ];

        if ($this->articleForm['id']) {
            WebArticle::where('id', $this->articleForm['id'])->update($data);
        } else {
            WebArticle::create($data);
        }

        $this->articleModalOpen = false;

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Artikel panduan berhasil disimpan!',
        ]);
    }

    public function togglePublishArticle(int $id): void
    {
        $article = WebArticle::findOrFail($id);
        $newState = ! $article->is_published;
        $article->update([
            'is_published' => $newState,
            'published_at' => $newState ? now() : $article->published_at,
        ]);

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => $newState ? 'Artikel berhasil dipublikasikan.' : 'Artikel ditarik dari publikasi.',
        ]);
    }

    public function deleteArticle(int $id): void
    {
        $article = WebArticle::findOrFail($id);
        $article->delete();

        $this->dispatch('alert', [
            'type' => 'warning',
            'message' => 'Artikel panduan berhasil dihapus.',
        ]);
    }

    // Review & Moderasi Actions
    public function approveReview(int $id): void
    {
        $review = WebReview::findOrFail($id);
        $review->update([
            'is_approved' => true,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Ulasan disetujui dan kini tampil di web konsumen.',
        ]);
    }

    public function rejectReview(int $id): void
    {
        $review = WebReview::findOrFail($id);
        $review->update([
            'is_approved' => false,
        ]);

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Ulasan disembunyikan dari publik.',
        ]);
    }

    public function toggleFeaturedReview(int $id): void
    {
        $review = WebReview::findOrFail($id);
        $review->update([
            'is_featured' => ! $review->is_featured,
            'is_approved' => true,
        ]);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => $review->is_featured ? 'Ulasan disematkan sebagai featured testimoni.' : 'Sematkan ulasan dinonaktifkan.',
        ]);
    }

    public function openTanggapanModal(int $id): void
    {
        $review = WebReview::findOrFail($id);
        $this->selectedReviewId = $review->id;
        $this->adminTanggapanText = $review->tanggapan_admin ?? '';
        $this->tanggapanModalOpen = true;
    }

    public function saveTanggapanReview(): void
    {
        if (! $this->selectedReviewId) {
            return;
        }

        $review = WebReview::findOrFail($this->selectedReviewId);
        $review->update([
            'tanggapan_admin' => trim($this->adminTanggapanText) ?: null,
            'approved_by' => Auth::id(),
            'approved_at' => $review->approved_at ?: now(),
        ]);

        $this->tanggapanModalOpen = false;

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Tanggapan resmi toko berhasil disimpan!',
        ]);
    }

    public function deleteReview(int $id): void
    {
        $review = WebReview::findOrFail($id);
        $review->delete();

        $this->dispatch('alert', [
            'type' => 'warning',
            'message' => 'Ulasan berhasil dihapus.',
        ]);
    }

    // FAQ Actions
    public function openCreateFaq(): void
    {
        $this->faqForm = [
            'id' => null,
            'kategori' => 'garansi',
            'pertanyaan' => '',
            'jawaban' => '',
            'urutan' => WebFaq::count() + 1,
            'is_active' => true,
        ];
        $this->faqModalOpen = true;
    }

    public function openEditFaq(int $id): void
    {
        $faq = WebFaq::findOrFail($id);
        $this->faqForm = [
            'id' => $faq->id,
            'kategori' => $faq->kategori,
            'pertanyaan' => $faq->pertanyaan,
            'jawaban' => $faq->jawaban,
            'urutan' => $faq->urutan,
            'is_active' => (bool) $faq->is_active,
        ];
        $this->faqModalOpen = true;
    }

    public function saveFaq(): void
    {
        $this->validate([
            'faqForm.pertanyaan' => 'required|string|max:255',
            'faqForm.jawaban' => 'required|string',
            'faqForm.kategori' => 'required|string|max:50',
            'faqForm.urutan' => 'required|integer|min:0',
        ]);

        $data = [
            'kategori' => $this->faqForm['kategori'],
            'pertanyaan' => $this->faqForm['pertanyaan'],
            'jawaban' => $this->faqForm['jawaban'],
            'urutan' => (int) $this->faqForm['urutan'],
            'is_active' => (bool) $this->faqForm['is_active'],
        ];

        if ($this->faqForm['id']) {
            WebFaq::where('id', $this->faqForm['id'])->update($data);
        } else {
            WebFaq::create($data);
        }

        $this->faqModalOpen = false;

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'FAQ berhasil disimpan!',
        ]);
    }

    public function toggleFaqStatus(int $id): void
    {
        $faq = WebFaq::findOrFail($id);
        $faq->update(['is_active' => ! $faq->is_active]);

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Status FAQ berhasil diperbarui.',
        ]);
    }

    public function deleteFaq(int $id): void
    {
        $faq = WebFaq::findOrFail($id);
        $faq->delete();

        $this->dispatch('alert', [
            'type' => 'warning',
            'message' => 'FAQ berhasil dihapus.',
        ]);
    }

    public function render()
    {
        $banners = WebBanner::orderBy('posisi')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        // Articles Query
        $articlesQuery = WebArticle::with('penulis')->latest();
        if ($this->articleSearch !== '') {
            $articlesQuery->where(function ($q) {
                $q->where('judul', 'like', '%'.$this->articleSearch.'%')
                    ->orWhere('ringkasan', 'like', '%'.$this->articleSearch.'%');
            });
        }
        if ($this->articleKategoriFilter !== '') {
            $articlesQuery->where('kategori', $this->articleKategoriFilter);
        }
        $articles = $articlesQuery->paginate(12, ['*'], 'articlesPage');

        // Reviews Query
        $reviewsQuery = WebReview::with(['pelanggan', 'produk', 'tiketServis'])->latest();
        if ($this->reviewFilter === 'pending') {
            $reviewsQuery->where('is_approved', false);
        } elseif ($this->reviewFilter === 'approved') {
            $reviewsQuery->where('is_approved', true);
        } elseif ($this->reviewFilter === 'featured') {
            $reviewsQuery->where('is_featured', true);
        }
        if ($this->reviewTipe !== 'all') {
            $reviewsQuery->where('tipe_ulasan', $this->reviewTipe);
        }
        $reviews = $reviewsQuery->paginate(15, ['*'], 'reviewsPage');

        // FAQs Query
        $faqs = WebFaq::orderBy('kategori')->orderBy('urutan')->get();

        // Autocomplete Options menggunakan SmartSearchService engine terpusat
        $smartSearch = app(SmartSearchService::class);

        $produkQuery = Produk::where('is_active', true)->select('id', 'nama', 'barcode', 'kode_lama', 'harga_jual_retail', 'foto', 'gambar');
        if (trim($this->partSearchQuery) !== '') {
            $smartSearch->applySmartSearch($produkQuery, $this->partSearchQuery);
        }
        $produkList = $produkQuery->limit(20)->get();

        // Ambil produk terpilih jika belum masuk di list
        $selectedIds = (array) ($this->articleForm['produk_terkait_ids'] ?? []);
        if (! empty($selectedIds)) {
            $selectedProduks = Produk::whereIn('id', $selectedIds)->select('id', 'nama', 'barcode', 'kode_lama', 'harga_jual_retail', 'foto', 'gambar')->get();
            $produkList = $selectedProduks->merge($produkList)->unique('id')->values();
        }

        // Jenis Servis Query
        $servisQuery = JenisServis::where('is_active', true)->select('id', 'nama', 'kategori', 'biaya_jasa');
        if (trim($this->servisSearchQuery) !== '') {
            $sq = trim($this->servisSearchQuery);
            $servisQuery->where(function ($q) use ($sq) {
                $q->where('nama', 'like', "%{$sq}%")
                    ->orWhere('kategori', 'like', "%{$sq}%");
            });
        }
        $jenisServisList = $servisQuery->orderBy('nama')->limit(20)->get();

        // Daftar kategori artikel yang pernah dibuat (dinamis & fleksibel)
        $existingCategories = WebArticle::distinct()->pluck('kategori')->filter()->values()->all();
        $defaultCategories = ['panduan_servis', 'edukasi_part', 'tips_trik', 'diagnosa_alat', 'troubleshooting', 'unboxing_review'];
        $allCategories = array_values(array_unique(array_merge($defaultCategories, $existingCategories)));

        return view('modules.marketplace.livewire.web-konsumen-settings', [
            'banners' => $banners,
            'articles' => $articles,
            'reviews' => $reviews,
            'faqs' => $faqs,
            'produkList' => $produkList,
            'jenisServisList' => $jenisServisList,
            'allCategories' => $allCategories,
        ])->layout('layouts.backoffice', ['title' => 'Pengaturan Web Konsumen']);
    }
}
