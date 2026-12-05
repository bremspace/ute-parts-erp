<?php

namespace App\Modules\Rbac\Livewire;

use App\Models\User;
use App\Modules\Akunting\Models\AkunCOA;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Services\IndonesiaRegionService;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Marketplace\Services\DuitkuService;
use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Notifikasi\Jobs\KirimNotifikasiJob;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\BroadcastMasukBarangService;
use App\Modules\Notifikasi\Services\OpenWaManagerService;
use App\Modules\Notifikasi\Services\WaTemplateService;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use App\Modules\Pos\Models\QrisCabang;
use App\Modules\Pos\Services\EscPosWriter;
use App\Modules\Pos\Services\QrisService;
use App\Modules\Rbac\Livewire\Concerns\ManagesUserRbac;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Rbac\Services\DatabaseManagementService;
use App\Modules\Rbac\Services\NetworkManagementService;
use App\Modules\Reseller\Models\SkemaKomisi;
use App\Modules\Servis\Models\JenisServis;
use App\Modules\Sync\BackofficeSyncRegistry;
use App\Modules\Sync\Jobs\SyncBackfillTablesJob;
use App\Modules\Sync\Providers\SyncServiceProvider;
use App\Modules\Sync\Services\HybridSyncOutboxService;
use App\Modules\Sync\Services\SyncBootstrapService;
use App\Modules\Wms\Exports\AtributProdukExport;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\KualitasProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\SatuanUnit;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Wms\Services\ImportAtributService;
use App\Support\NomorTeleponIndonesia;
use App\Traits\ParsesNominal;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Pengaturan & RBAC (PRD Frontend §5.9, §5.11):
 * Manajemen user + role + cabang, master data (cabang/gudang/jenis servis/COA).
 */
class SettingsRbac extends Component
{
    use ManagesUserRbac;
    use ParsesNominal;
    use WithFileUploads;
    use WithPagination;

    /**
     * [RBAC] Permission gerbang master data katalog produk. Seeder tidak punya
     * permission per-entitas (kategori/brand/kualitas/satuan/kondisi/tipe HP),
     * jadi dipakai yang sudah ada: `pengaturan.manage` (pemilik halaman) atau
     * permission departemen WMS `wms.create` (staff-gudang).
     *
     * @var string[]
     */
    private const PERM_MASTER_PRODUK = ['pengaturan.manage', 'wms.create'];

    /**
     * [RBAC] Master jenis servis: `pengaturan.manage` (pemilik halaman) atau
     * permission departemen servis `servis.manage` (bagian terkait = admin-toko).
     *
     * @var string[]
     */
    private const PERM_JENIS_SERVIS = ['pengaturan.manage', 'servis.manage'];

    public const VALID_TABS = [
        'users', 'role', 'cabang', 'master_produk', 'master-produk', 'export_import', 'export-import',
        'master', 'loyalitas', 'pajak', 'printer', 'integrasi', 'database', 'wilayah', 'qris', 'audit', 'keamanan', 'jaringan', 'tema',
    ];

    #[Url(as: 'tab')]
    public string $activeTab = 'users'; // users, role, cabang, master, loyalitas, pajak, printer, database, qris, jaringan

    // Konfigurasi Akses Jaringan & Domain Online (Cloudflare Tunnel / LAN)
    public array $networkConfig = [
        'mode' => 'lan',
        'domain' => '',
        'method' => 'cloudflare',
        'tunnel_token' => '',
        'custom_lan_url' => '',
    ];

    public array $networkStatus = [];

    public ?string $networkFeedback = null;

    public ?string $networkFeedbackType = null;

    public ?array $dnsCheckResult = null;

    // Konfigurasi QRIS Toko (Upload & Dinamis EMVCo)
    public array $qrisForm = [
        'id' => null,
        'cabang_id' => '', // '' = Global fallback
        'payload_static' => '',
        'merchant_name' => '',
        'merchant_city' => '',
        'postal_code' => '',
        'nmid' => '',
        'is_active' => true,
        'webhook_secret' => '',
    ];

    public $qrisImageFile = null;

    /** Logo opsional yang tampil di halaman pembayaran online konsumen. */
    public mixed $duitkuLogoFile = null;

    public bool $hapusDuitkuLogo = false;

    public ?string $qrisPreviewSvg = null;

    public ?string $qrisScanError = null;

    // [T-22] Strategi Loyalitas (editable tanpa deploy, non-retroaktif)
    public array $loyalitasForm = [
        'poin_earn_persen' => 5,
        'poin_redeem_rupiah' => 100,
        'diskon_silver' => 3,
        'diskon_gold' => 5,
        'diskon_platinum' => 10,
    ];

    public array $skemaKomisiForm = [];

    // Opsi Konfigurasi Pajak (PPN, PPh, PB1 / Tanpa Pajak)
    public array $pajakForm = [
        'target' => 'global',
        'enabled' => false,
        'nama' => 'PPN',
        'percent' => 11.0,
        'mode' => 'exclusive',
    ];

    // Export & Import Atribut (tab export_import)
    public bool $showAtributImportModal = false;

    public $atributFile = null;

    public string $atributTarget = 'all';

    public string $atributStep = 'upload'; // upload, preview, selesai

    public array $atributPreview = [];

    public array $atributImportResult = [];

    public string $atributActivePreviewTab = 'kategori';

    // Konfigurasi Printer Label QR Produk & Struk Kasir
    #[Url(as: 'psub')]
    public string $printerSubTab = 'struk'; // 'struk' | 'label' | 'wms_doc' | 'hr_slip' | 'laporan' | 'pengiriman'

    // Deteksi printer terinstall (untuk dropdown CUPS)
    public array $detectedPrinters = [];

    // Printer yang terdeteksi dari browser (Web Serial / USB / Bluetooth)
    public array $clientPrinters = [];

    public bool $printerDetecting = false;

    /** Preset lengkap template struk: lebar, kepadatan, dan isi yang tampil. */
    public array $strukPresets = [
        'rpp02_58' => [
            'label' => 'RPP02 / 58mm', 'ket' => 'Paling aman untuk printer murah. 32 kolom, huruf normal, info lengkap.',
            'width' => '58mm', 'font' => 'normal',
            'fields' => [
                'design' => 'klasik',
                'show_cabang' => true, 'show_kasir' => true, 'show_pelanggan' => true, 'show_waktu' => true,
                'show_subtotal_breakdown' => false, 'show_qr_retur' => true, 'qr_size' => 3,
                'qr_caption' => 'SCAN UNTUK RETUR & GARANSI',
                'footer_text' => 'Terima kasih atas kunjungan Anda!',
                'kebijakan_retur' => 'Klaim retur/garansi maks. 3 hari dengan membawa struk ber-QR ini.',
                'catatan_kaki' => 'Segel toko wajib utuh & barang tidak cacat.',
            ],
        ],
        'eppos_58' => [
            'label' => 'EPPOS / 58mm', 'ket' => '42 kolom, huruf kecil. Hemat kertas, tetap lengkap.',
            'width' => '58mm', 'font' => 'small',
            'fields' => [
                'design' => 'ringkas',
                'show_cabang' => false, 'show_kasir' => true, 'show_pelanggan' => false, 'show_waktu' => true,
                'show_subtotal_breakdown' => false, 'show_qr_retur' => true, 'qr_size' => 3,
                'qr_caption' => 'SCAN UNTUK RETUR',
                'footer_text' => 'Terima kasih! Simpan struk sebagai bukti garansi.',
                'kebijakan_retur' => 'Garansi 3 hari dengan menunjukkan struk ini.',
                'catatan_kaki' => '',
            ],
        ],
        'standar_80' => [
            'label' => 'Standar / 80mm', 'ket' => '48 kolom, huruf normal. Cocok untuk struk retail umum.',
            'width' => '80mm', 'font' => 'normal',
            'fields' => [
                'design' => 'standar',
                'show_cabang' => true, 'show_kasir' => true, 'show_pelanggan' => true, 'show_waktu' => true,
                'show_subtotal_breakdown' => true, 'show_qr_retur' => true, 'qr_size' => 4,
                'qr_caption' => 'SCAN UNTUK RETUR & CEK GARANSI',
                'footer_text' => 'Terima kasih atas kunjungan Anda!',
                'kebijakan_retur' => 'Maksimal klaim retur/garansi 3 hari sejak pembelian dengan membawa struk ber-QR ini.',
                'catatan_kaki' => 'Segel toko wajib utuh & fisik barang tidak cacat.',
            ],
        ],
        'padat_80' => [
            'label' => 'Padat / 80mm', 'ket' => '64 kolom, huruf kecil. Banyak item tetap muat satu struk.',
            'width' => '80mm', 'font' => 'small',
            'fields' => [
                'design' => 'padat',
                'show_cabang' => false, 'show_kasir' => false, 'show_pelanggan' => false, 'show_waktu' => true,
                'show_subtotal_breakdown' => false, 'show_qr_retur' => true, 'qr_size' => 3,
                'qr_caption' => 'RETUR: SCAN QR',
                'footer_text' => 'Terima kasih!',
                'kebijakan_retur' => 'Retur/garansi 3 hari dengan struk ini.',
                'catatan_kaki' => '',
            ],
        ],
        'premium_80' => [
            'label' => 'Premium / 80mm', 'ket' => 'Tampilan rapi & lengkap: identification, rincian, QR besar, ketentuan.',
            'width' => '80mm', 'font' => 'normal',
            'fields' => [
                'design' => 'premium',
                'show_cabang' => true, 'show_kasir' => true, 'show_pelanggan' => true, 'show_waktu' => true,
                'show_subtotal_breakdown' => true, 'show_qr_retur' => true, 'qr_size' => 5,
                'qr_caption' => 'SCAN UNTUK VERIFIKASI RETUR & GARANSI',
                'footer_text' => 'Terima kasih telah berbelanja di toko kami.',
                'kebijakan_retur' => 'Klaim retur/garansi maksimal 3 hari sejak tanggal pembelian. Tunjukkan struk ber-QR ini ke kasir.',
                'catatan_kaki' => 'Segel garansi wajib utuh, unit tidak cacat fisik, dan kelengkapan bawaan harus dibawa.',
            ],
        ],
        'minimalis_58' => [
            'label' => 'Minimalis / 58mm', 'ket' => 'Hanya inti transaksi. Cepat, pendek, tetap ada QR retur.',
            'width' => '58mm', 'font' => 'small',
            'fields' => [
                'design' => 'minimalis',
                'show_cabang' => false, 'show_kasir' => false, 'show_pelanggan' => false, 'show_waktu' => false,
                'show_subtotal_breakdown' => false, 'show_qr_retur' => true, 'qr_size' => 2,
                'qr_caption' => 'SCAN: RETUR',
                'footer_text' => 'Terima kasih!',
                'kebijakan_retur' => 'Retur 3 hari dengan struk ini.',
                'catatan_kaki' => '',
            ],
        ],
    ];

    public array $printerForm = [
        'label_preset' => '33x15',
        'label_width' => 33.0,
        'label_height' => 15.0,
        'label_margin_top' => 1.0,
        'label_margin_bottom' => 1.0,
        'label_margin_left' => 1.5,
        'label_margin_right' => 1.5,
        'label_show_brand' => true,
        'label_show_price' => true,
        'label_show_sku' => true,
        // Label stiker retur konsumen (QR → detail publik untuk supplier)
        'retur_label_preset' => '33x15',
        'retur_label_width' => 33.0,
        'retur_label_height' => 15.0,
        'retur_label_copies' => 1,
        'retur_label_auto_print' => false,
        'retur_label_public_url' => 'https://uteparts.id',
        'retur_label_show_customer' => false,
        'retur_label_show_photos' => true,
        'retur_label_show_audit' => true,
        'struk_default_width' => '80mm',
        'struk_font_size' => 'small',
        'struk_footer' => 'Terima kasih atas kunjungan Anda',
        // Printer Hardware
        'thermal_printer_name' => '',
        'thermal_bluetooth_mac' => '',
        'thermal_auto_print' => false,
        'thermal_print_mode' => 'direct',
        // [AUDIT] Peta printer — satu default per jenis cetak
        'printer_struk' => '',
        'printer_label_qr' => '',
        'printer_label_pengiriman' => '',
        'printer_wms_doc' => '',
        'printer_slip_gaji' => '',
        'printer_laporan' => '',
    ];

    public array $wmsDocForm = [
        'paper_size' => 'a5',
        'orientation' => 'portrait',
        'margin_mm' => 8,
        'font_size' => '10pt',
        'show_kop' => true,
        'show_ttd' => true,
        // Printer Hardware
        'thermal_printer_name' => '',
        'thermal_bluetooth_mac' => '',
        'thermal_auto_print' => false,
    ];

    public array $hrSlipForm = [
        'paper_size' => 'a5',
        'orientation' => 'portrait',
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

    public array $laporanDocForm = [
        'paper_size' => 'a4',
        'orientation' => 'landscape',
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

    public array $labelPengirimanForm = [
        'paper_size' => '100x150',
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

    public array $strukForm = [
        'preset' => '',
        'design' => 'klasik',
        'nama_toko' => 'BREMSPACE',
        'slogan' => 'Pusat Sparepart & Servis HP',
        'alamat' => 'Jl. Veteran No. 12',
        'telepon' => '6281234567890',
        'website_medsos' => 'www.bremspace.com',
        'show_cabang' => true,
        'show_kasir' => true,
        'show_pelanggan' => true,
        'show_waktu' => true,
        'show_subtotal_breakdown' => true,
        'show_qr_retur' => true,
        'qr_size' => 4,
        'qr_caption' => '',
        'footer_text' => 'Terima kasih atas kunjungan Anda!',
        'kebijakan_retur' => 'Maksimal klaim retur / garansi 3 hari dengan membawa struk ber-QR ini.',
        'catatan_kaki' => 'Segel toko wajib utuh & fisik barang tidak cacat.',
        'default_width' => '80mm',
        'font_size' => 'small',
        'auto_print' => false,
        'thermal_printer_name' => '',     // CUPS printer name
        'thermal_bluetooth_mac' => '',    // Bluetooth MAC for Web Bluetooth
        'thermal_auto_print' => false,    // Auto-print per transaction
        'thermal_print_mode' => 'direct', // direct | browser
    ];

    public array $integrasiForm = [
        // WhatsApp Gateway
        'wa_provider' => 'fonnte', // fonnte, wablas, custom, openwa
        'wa_url' => 'https://api.fonnte.com/send',
        'wa_token' => '',
        'wa_device_id' => '',
        'wa_session' => '',
        'wa_test_number' => '',
        'wa_test_name' => '',
        'wa_auto_notif_transaksi' => true,
        'wa_auto_notif_servis' => true,

        // Duitku Payment Gateway
        'duitku_mode' => 'sandbox',
        'duitku_merchant_code' => '',
        'duitku_api_key' => '',
        'duitku_merchant_key' => '',
        'duitku_expiry_period' => 1440,
        'duitku_logo' => '',

        // Biteship Logistics Gateway
        'biteship_api_key' => '',
        'biteship_origin_type' => 'closest_branch',

        // Metode Pembayaran MP Toko
        'payment_mp_duitku_enabled' => true,
        'payment_mp_qris_toko_enabled' => true,

        // Asymmetric Hybrid Sync
        'sync_enabled' => false,
        'sync_node_role' => 'primary_store',
        'sync_node_id' => 'STORE-01',
        'sync_remote_url' => '',
        'sync_api_secret' => '',
        'sync_pull_interval_seconds' => 30,
        'sync_bidirectional_tables' => [],

        // Host gambar khusus (img.uteparts.id)
        'image_host_enabled' => false,
        'image_host_url' => 'https://img.uteparts.id',
        'image_host_token' => '',
        'image_scan_interval_minutes' => 20,
    ];

    public bool $standalonePrinter = false;

    public bool $standaloneMaster = false;

    public ?string $waTestStatus = null;

    /** @var array<string, mixed> Konfigurasi template WA (master, grup, event). */
    public array $waTemplateForm = [];

    public ?string $waTemplatePreviewEvent = null;

    public string $waTemplatePreview = '';

    /** @var array<string, string> Error validasi per event template. */
    public array $waTemplateErrors = [];

    /** @var array<int, array<string, mixed>> Riwayat WA terbaru untuk panel status. */
    public array $waRecentLogs = [];

    /** Penerima broadcast masuk barang: checklist user + role per event. */
    public array $broadcastPenerimaForm = [
        'barang_baru' => ['roles' => [], 'user_ids' => []],
        'stok_masuk' => ['roles' => [], 'user_ids' => []],
    ];

    public array $broadcastRoleOptions = [];

    public array $broadcastUserOptions = [];

    /** Sub-tab integrasi (?sub=wa/duitku/...), disimpan agar tidak hilang saat Livewire update. */
    public string $integrasiSub = '';

    /** Tab aktif halaman WA: server | template | log. */
    public string $waTab = 'server';

    /** Filter log WA: semua | gagal | antrean | terkirim | dimatikan. */
    public string $waLogFilter = 'semua';

    /** Setup lanjutan (token, QR, sesi baru) disembunyikan agar halaman tidak ribet. */
    public bool $waAdvancedOpen = false;

    public string $waResendMessage = '';

    /** Ringkasan cepat untuk tab bar halaman WA. */
    public array $waRingkasan = ['server' => 0, 'aktif' => 0, 'sehat' => 0, 'gagal' => 0, 'antrean' => 0];

    /** Indikator aman untuk frontend bahwa token WA sudah tersimpan (tanpa mengirim rahasia). */
    public bool $waTokenConfigured = false;

    /** Password akun dipakai sekali untuk membuka API key WA tersimpan. */
    public string $waRevealPassword = '';

    /** API key WA sedang ditampilkan plaintext di form. */
    public bool $waTokenRevealed = false;

    /** Hasil pemeriksaan API key/sesi OpenWA (tanpa kredensial). */
    public string $waKeyCheckMessage = '';

    /** Mode pemilihan target WA: primary | round_robin | failover. */
    public string $waMode = WhatsAppGatewayService::MODE_PRIMARY;

    /** @var array<int, array<string, mixed>> Daftar server gateway (boleh lintas VPS). */
    public array $waServers = [];

    /** @var array<string, array<int, array<string, mixed>>> Sesihasil discovery per server. */
    public array $waDiscoveredSessions = [];

    /** @var array<string, array<string, mixed>> Health server/sesi. */
    public array $waServerStatus = [];

    public ?int $waServerRevealIndex = null;

    public string $waServerRevealPassword = '';

    public string $waGatewayMessage = '';

    /** Indikator aman untuk frontend bahwa Shared Secret Hybrid Sync sudah tersimpan. */
    public bool $syncSecretConfigured = false;

    public bool $imageHostTokenConfigured = false;

    public bool $imageTokenRevealed = false;

    public ?string $imageTokenCheckMessage = null;

    public ?string $imageTokenPlain = null;

    public string $imageTokenVerifyPassword = '';

    /** Password akun saat ini dipakai sekali untuk membuka secret tersimpan. */
    public string $syncRevealPassword = '';

    /** Secret sedang ditampilkan dalam bentuk plaintext di form. */
    public bool $syncSecretRevealed = false;

    /** OpenWA management state */
    public ?string $openwaHealth = null;

    public string $openwaQrData = '';

    public string $openwaPairingCode = '';

    public array $openwaSessionStatus = [];

    /** @var array<int, array<string, mixed>> Daftar sesi OpenWA yang berhasil dimuat. */
    public array $openwaSessions = [];

    public string $openwaSessionName = 'bremspace-erp';

    public string $openwaAdminKey = '';

    public string $openwaPairingPhone = '';

    public ?string $duitkuTestStatus = null;

    public string $duitkuTestMessage = '';

    public ?string $syncTestStatus = null;

    public string $syncStatusMessage = '';

    public array $syncStatusData = [];

    public array $syncStatus = [
        'checked_at' => null,
        'connected' => false,
        'message' => 'Belum diperiksa',
        'local_pending' => 0,
        'local_failed' => 0,
        'local_synced' => 0,
        'last_synced_at' => null,
        'remote' => [],
    ];

    public function mount(?string $tab = null, ?string $sub = null): void
    {
        // Query ?sub hanya terbaca pada request halaman penuh. Simpan ke state
        // agar filter sub-tab tidak hilang saat Livewire melakukan update AJAX.
        $this->integrasiSub = (string) request('sub', '');

        if ($sub !== null && in_array($sub, ['struk', 'label', 'wms_doc', 'hr_slip', 'laporan', 'pengiriman'], true)) {
            $this->activeTab = 'printer';
            $this->printerSubTab = $sub;
            $this->standalonePrinter = true;
            $this->loadQrisConfig();
            // Halaman printer mandiri (/app/printer/{sub}) harus memuat
            // konfigurasi tersimpan — jika tidak, semua dropdown kosong &
            // mode kembali ke 'direct' sehingga struk tidak pernah tercetak.
            $this->loadPrinterConfig();

            return;
        }

        $tabParam = $tab ?: (string) request('tab', '');
        if ($tabParam) {
            if ($tabParam === 'operasional' || $tabParam === 'bisnis') {
                $this->activeTab = 'loyalitas';
            } elseif ($tabParam === 'sistem') {
                $this->activeTab = isSuperAdminOrOwner() ? 'database' : 'audit';
            } elseif ($tabParam === 'keamanan') {
                $this->activeTab = 'keamanan';
            } elseif ($tabParam === 'akses') {
                $this->activeTab = 'users';
            } elseif ($tabParam === 'katalog' || $tabParam === 'master-produk') {
                $this->activeTab = 'master_produk';
            } elseif ($tabParam === 'export-import') {
                $this->activeTab = 'export_import';
            } elseif (in_array($tabParam, ['jaringan', 'network', 'domain'], true)) {
                $this->activeTab = 'jaringan';
            } elseif (in_array($tabParam, self::VALID_TABS, true)) {
                $this->activeTab = $tabParam;
            }
        }

        if (request()->has('sub')) {
            $sub = (string) request('sub');
            if (in_array($sub, ['kategori', 'brand', 'kualitas', 'satuan', 'kondisi', 'tipe_hp', 'merk_hp'], true)) {
                $this->masterProdukSubTab = $sub;
                $this->activeTab = 'master_produk';
                $this->standaloneMaster = true;
            }
        }
        if (request()->has('psub')) {
            $psub = (string) request('psub');
            if (in_array($psub, ['struk', 'label', 'wms_doc', 'hr_slip', 'laporan', 'pengiriman'], true)) {
                $this->printerSubTab = $psub;
            }
        }

        $this->loadQrisConfig();

        $config = app(KonfigurasiService::class);

        // Nilai TERSIMPAN dari tabel konfigurasi (1 query whereIn), fallback default bila kosong
        $loyalitasKeys = array_keys($this->loyalitasForm);
        $savedLoyalitas = $config->getMany($loyalitasKeys);
        $defaultsLoyalitas = $config->defaults();
        foreach ($loyalitasKeys as $kunci) {
            $this->loyalitasForm[$kunci] = (float) ($savedLoyalitas[$kunci] ?? $defaultsLoyalitas[$kunci]);
        }

        // Sinkronkan diskon langsung dari master TierMembership agar identik dengan CRM
        $tiers = TierMembership::all();
        foreach ($tiers as $t) {
            $k = 'diskon_'.strtolower($t->kode);
            if (array_key_exists($k, $this->loyalitasForm)) {
                $this->loyalitasForm[$k] = (float) $t->diskon_persen;
            }
        }

        // Skema komisi default (tabel skema_komisi)
        $this->skemaKomisiForm = SkemaKomisi::orderBy('id')
            ->get(['id', 'nama', 'kategori', 'tipe', 'nilai', 'is_active'])
            ->toArray();

        $this->loadPajakConfig();
        $this->loadPrinterConfig();
        $this->loadIntegrasiConfig();
        $this->loadNetworkConfig();
    }

    public function switchTab(string $tab): void
    {
        $normalized = match ($tab) {
            'operasional', 'bisnis' => 'loyalitas',
            'sistem' => isSuperAdminOrOwner() ? 'database' : 'audit',
            'akses' => 'users',
            'katalog', 'master-produk' => 'master_produk',
            'export-import' => 'export_import',
            'jaringan', 'network', 'domain' => 'jaringan',
            default => $tab,
        };

        if (in_array($normalized, self::VALID_TABS, true)) {
            $this->activeTab = $normalized;
            if ($normalized === 'jaringan' && $this->dnsCheckResult === null) {
                $this->loadNetworkConfig(checkDns: true);
            }
            $this->dispatch('tab-changed', tab: $tab, url: url('/app/pengaturan/'.$tab));
        }
    }

    public function updatedActiveTab(string $value): void
    {
        if ($value === 'jaringan' && $this->dnsCheckResult === null) {
            $this->loadNetworkConfig(checkDns: true);
        }
    }

    public function setSubModul(string $modul): void
    {
        match ($modul) {
            'akses' => $this->activeTab = in_array($this->activeTab, ['users', 'role', 'cabang'], true) ? $this->activeTab : 'users',
            'katalog' => $this->activeTab = in_array($this->activeTab, ['master_produk', 'export_import'], true) ? $this->activeTab : 'master_produk',
            'kebijakan' => $this->activeTab = in_array($this->activeTab, ['loyalitas', 'pajak', 'qris'], true) ? $this->activeTab : 'loyalitas',
            'operasional' => $this->activeTab = in_array($this->activeTab, ['master', 'printer'], true) ? $this->activeTab : 'master',
            'integrasi' => $this->activeTab = 'integrasi',
            'sistem' => $this->activeTab = in_array($this->activeTab, ['database', 'master', 'audit', 'keamanan', 'jaringan', 'tema'], true) ? $this->activeTab : (isSuperAdminOrOwner() ? 'database' : 'tema'),
            default => null,
        };
    }

    public function updatedPajakFormTarget(): void
    {
        $this->loadPajakConfig();
    }

    public function loadPajakConfig(): void
    {
        $pajakService = app(PajakService::class);
        $cabangId = $this->pajakForm['target'] === 'global' ? null : (int) $this->pajakForm['target'];
        $cfg = $pajakService->getConfig($cabangId);

        $this->pajakForm['enabled'] = (bool) $cfg['enabled'];
        $this->pajakForm['nama'] = (string) $cfg['nama'];
        $this->pajakForm['percent'] = (float) $cfg['percent'];
        $this->pajakForm['mode'] = (string) $cfg['mode'];
    }

    /**
     * Bersihkan cache server dari menu Pengaturan.
     */
    public function clearCacheServer(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin membersihkan cache server.')) {
            return;
        }

        try {
            $res = app(DatabaseManagementService::class)->clearServerCache();
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => $res['message'],
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal membersihkan cache: '.$e->getMessage(),
            ]);
        }
    }

    /** Perbarui dataset dropdown wilayah & kode pos tanpa deploy kode. */
    public function updateDataWilayah(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin memperbarui data wilayah.')) {
            return;
        }

        try {
            $res = app(IndonesiaRegionService::class)->refresh();
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => 'Data wilayah diperbarui: '.$res['provinces'].' provinsi, '.$res['districts'].' kecamatan, '
                    .$res['zip_codes'].' kode pos. Unduh '.$res['downloaded'].' file sumber.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal memperbarui data wilayah: '.$e->getMessage(),
            ]);
        }
    }

    public function simpanPajak(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi pajak.')) {
            return;
        }

        $this->validate([
            'pajakForm.enabled' => 'required|boolean',
            'pajakForm.nama' => 'required|string|max:50',
            'pajakForm.percent' => 'required|numeric|min:0|max:100',
            'pajakForm.mode' => 'required|in:exclusive,inclusive',
        ]);

        $cabangId = $this->pajakForm['target'] === 'global' ? null : (int) $this->pajakForm['target'];
        $pajakService = app(PajakService::class);

        $pajakService->saveConfig($cabangId, [
            'enabled' => (bool) $this->pajakForm['enabled'],
            'nama' => $this->pajakForm['nama'],
            'percent' => (float) $this->pajakForm['percent'],
            'mode' => $this->pajakForm['mode'],
        ]);

        $targetText = $cabangId ? "Cabang #{$cabangId}" : 'Global (Semua Cabang)';
        $statusText = $this->pajakForm['enabled']
            ? "Aktif ({$this->pajakForm['nama']} {$this->pajakForm['percent']}%, {$this->pajakForm['mode']})"
            : 'Nonaktif (Tanpa Pajak)';

        app(AuditService::class)->catat('Konfigurasi', 'update', null, "Konfigurasi Pajak {$targetText} diubah: {$statusText}");

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Pengaturan pajak {$targetText} berhasil disimpan ({$statusText})",
        ]);
    }

    public function loadQrisConfig(?int $cabangId = null): void
    {
        $qrisService = app(QrisService::class);
        $qris = $qrisService->getActiveQris($cabangId);
        $secret = app(KonfigurasiService::class)->get('qris_webhook_secret', '');

        if ($qris) {
            $this->qrisForm = [
                'id' => $qris->id,
                'cabang_id' => $qris->cabang_id ? (string) $qris->cabang_id : '',
                'payload_static' => $qris->payload_static,
                'merchant_name' => $qris->merchant_name,
                'merchant_city' => $qris->merchant_city,
                'postal_code' => $qris->postal_code ?? '',
                'nmid' => $qris->nmid ?? '',
                'is_active' => (bool) $qris->is_active,
                'webhook_secret' => (string) $secret,
            ];

            try {
                $dynamic = $qrisService->generateDynamic($qris->payload_static, 50000, 'SAMPLE-PREVIEW');
                $this->qrisPreviewSvg = $qrisService->renderSvg($dynamic, 180);
            } catch (\Throwable $e) {
                $this->qrisPreviewSvg = null;
            }
        } else {
            $this->qrisForm = [
                'id' => null,
                'cabang_id' => $cabangId ? (string) $cabangId : '',
                'payload_static' => '',
                'merchant_name' => '',
                'merchant_city' => 'JAKARTA',
                'postal_code' => '',
                'nmid' => '',
                'is_active' => true,
                'webhook_secret' => (string) $secret,
            ];
            $this->qrisPreviewSvg = null;
        }
    }

    public function updatedQrisFormCabangId($val): void
    {
        $cabangId = ! empty($val) ? (int) $val : null;
        $this->loadQrisConfig($cabangId);
    }

    public function updatedQrisImageFile(): void
    {
        if (! $this->qrisImageFile) {
            return;
        }

        $this->qrisScanError = null;

        try {
            $path = $this->qrisImageFile->getRealPath();
            if ($path && file_exists($path)) {
                $decoded = app(QrisService::class)->decodeFromImage($path);

                if (! empty($decoded)) {
                    $this->qrisForm['payload_static'] = $decoded;
                    $this->parseUploadedPayload($decoded);
                    $this->dispatch('alert', [
                        'type' => 'success',
                        'message' => 'Kode QRIS berhasil dipindai dan diurai otomatis!',
                    ]);

                    return;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to client-side or manual
        }

        if (blank($this->qrisForm['payload_static'])) {
            $this->qrisScanError = 'Gambar QRIS belum terdeteksi otomatis. Pastikan foto tegak & fokus, atau tempel kode QRIS di kolom teks.';
        }
    }

    public function scanImageViaServer(): void
    {
        if (! $this->qrisImageFile) {
            $this->qrisScanError = 'Pilih berkas gambar QRIS terlebih dahulu.';

            return;
        }

        $this->qrisScanError = null;

        try {
            $path = $this->qrisImageFile->getRealPath();
            if ($path && file_exists($path)) {
                $decoded = app(QrisService::class)->decodeFromImage($path);

                if (! empty($decoded)) {
                    $this->qrisForm['payload_static'] = $decoded;
                    $this->parseUploadedPayload($decoded);
                    $this->dispatch('alert', [
                        'type' => 'success',
                        'message' => 'Kode QRIS berhasil dipindai oleh server!',
                    ]);

                    return;
                }
            }
        } catch (\Throwable $e) {
            $this->qrisScanError = 'Terjadi kesalahan saat memproses gambar di server: '.$e->getMessage();

            return;
        }

        $this->qrisScanError = 'Server tidak mendeteksi kode QR dari gambar. Silakan gunakan Scan Kamera atau tempel kode QRIS di kolom teks.';
    }

    public function parseUploadedPayload(?string $payload = null): void
    {
        $payload = $payload ?? $this->qrisForm['payload_static'];
        if (blank($payload)) {
            return;
        }

        $qrisService = app(QrisService::class);
        $meta = $qrisService->extractMetadata($payload);

        if (! $meta['valid']) {
            $this->qrisScanError = $meta['error'] ?? 'Format payload QRIS tidak valid.';
            $this->qrisPreviewSvg = null;

            return;
        }

        $this->qrisScanError = null;
        $this->qrisForm['payload_static'] = trim($payload);
        if (filled($meta['merchant_name'])) {
            $this->qrisForm['merchant_name'] = $meta['merchant_name'];
        }
        if (filled($meta['merchant_city'])) {
            $this->qrisForm['merchant_city'] = $meta['merchant_city'];
        }
        if (filled($meta['postal_code'])) {
            $this->qrisForm['postal_code'] = $meta['postal_code'];
        }
        if (filled($meta['nmid'])) {
            $this->qrisForm['nmid'] = $meta['nmid'];
        }

        try {
            $dynamic = $qrisService->generateDynamic($this->qrisForm['payload_static'], 50000, 'SAMPLE-PREVIEW');
            $this->qrisPreviewSvg = $qrisService->renderSvg($dynamic, 180);
        } catch (\Throwable $e) {
            $this->qrisPreviewSvg = null;
        }
    }

    public function simpanQris(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi QRIS.')) {
            return;
        }

        $this->validate([
            'qrisForm.payload_static' => 'required|string|min:20',
            'qrisForm.merchant_name' => 'required|string|max:100',
            'qrisForm.merchant_city' => 'nullable|string|max:100',
            'qrisForm.postal_code' => 'nullable|string|max:20',
            'qrisForm.nmid' => 'nullable|string|max:50',
            'qrisForm.is_active' => 'required|boolean',
            'qrisImageFile' => 'nullable|image|max:4096',
        ]);

        $qrisService = app(QrisService::class);
        $meta = $qrisService->extractMetadata($this->qrisForm['payload_static']);
        if (! $meta['valid']) {
            $this->addError('qrisForm.payload_static', $meta['error'] ?? 'Format payload QRIS tidak valid.');

            return;
        }

        $cabangId = ! empty($this->qrisForm['cabang_id']) ? (int) $this->qrisForm['cabang_id'] : null;

        $imagePath = null;
        if ($this->qrisImageFile) {
            $imagePath = $this->qrisImageFile->store('qris-toko', 'public');
        }

        $data = [
            'cabang_id' => $cabangId,
            'payload_static' => trim($this->qrisForm['payload_static']),
            'merchant_name' => $this->qrisForm['merchant_name'],
            'merchant_city' => $this->qrisForm['merchant_city'] ?: 'JAKARTA',
            'postal_code' => $this->qrisForm['postal_code'] ?: null,
            'nmid' => $this->qrisForm['nmid'] ?: null,
            'is_active' => (bool) $this->qrisForm['is_active'],
        ];

        if ($imagePath) {
            $data['image_path'] = $imagePath;
        }

        if ($this->qrisForm['id']) {
            $qris = QrisCabang::find($this->qrisForm['id']);
            if ($qris) {
                $qris->update($data);
            }
        } else {
            $existing = QrisCabang::where('cabang_id', $cabangId)->first();
            if ($existing) {
                $existing->update($data);
            } else {
                QrisCabang::create($data);
            }
        }

        if (isset($this->qrisForm['webhook_secret'])) {
            app(KonfigurasiService::class)->set('qris_webhook_secret', $this->qrisForm['webhook_secret']);
        }

        $targetText = $cabangId ? "Cabang #{$cabangId}" : 'Global (Semua Cabang)';
        app(AuditService::class)->catat('Konfigurasi', 'update', null, "Konfigurasi QRIS {$targetText} berhasil disimpan");

        $this->loadQrisConfig($cabangId);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Pengaturan QRIS {$targetText} berhasil disimpan.",
        ]);
    }

    /**
     * Jalankan simulasi penerimaan webhook QRIS untuk menguji deteksi otomatis dan logging.
     */
    public function tesSimulasiWebhook(int $nominal = 50000): void
    {
        $nominal = $nominal > 0 ? $nominal : 50000;
        $title = 'Simulasi Bank Toko (QRIS)';
        $rawText = 'QRIS transfer masuk Rp '.number_format($nominal, 0, ',', '.').' berhasil diterima. Ref: SIM-'.now()->timestamp;

        $entry = [
            'status' => 'sukses',
            'pesan' => 'Simulasi webhook via Panel Pengaturan RBAC',
            'nominal' => $nominal,
            'title' => $title,
            'raw' => $rawText,
            'waktu' => now()->format('Y-m-d H:i:s'),
            'ip' => request()->ip() ?? '127.0.0.1',
        ];

        // Masukkan ke cache payment agar POS kasir juga mendeteksi bila sedang menunggu nominal ini
        $paymentData = [
            'nominal' => $nominal,
            'title' => $title,
            'text' => $rawText,
            'waktu' => now()->toIso8601String(),
        ];
        Cache::put("qris_payment_{$nominal}", $paymentData, 300);
        Cache::put('qris_latest_payment', $paymentData, 300);

        // Catat riwayat log
        $history = Cache::get('qris_webhook_log_history', []);
        if (! is_array($history)) {
            $history = [];
        }
        array_unshift($history, $entry);
        $history = array_slice($history, 0, 15);
        Cache::put('qris_webhook_log_history', $history, 86400 * 7);
        Cache::put('qris_last_webhook_received', $entry, 86400 * 7);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Simulasi webhook berhasil! Data pembayaran Rp '.number_format($nominal, 0, ',', '.').' tercatat.',
        ]);
    }

    /**
     * Hapus riwayat log webhook QRIS dari cache.
     */
    public function hapusRiwayatWebhook(): void
    {
        Cache::forget('qris_webhook_log_history');
        Cache::forget('qris_last_webhook_received');

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Riwayat log webhook QRIS berhasil dibersihkan.',
        ]);
    }

    public function loadPrinterConfig(): void
    {
        $config = app(KonfigurasiService::class);
        $labelCfg = $config->getLabelQrConfig();
        $strukCfg = $config->getStrukConfig();

        // Migrasi nilai lama (px) ke module size printer (2..8).
        $strukCfg['qr_size'] = EscPosWriter::effectiveQrSize($strukCfg['qr_size'] ?? 3);
        $this->strukForm = array_merge($this->strukForm, $strukCfg);
        $this->wmsDocForm = array_merge($this->wmsDocForm, $config->getWmsDocConfig());
        $this->hrSlipForm = array_merge($this->hrSlipForm, $config->getSlipGajiConfig());
        $this->laporanDocForm = array_merge($this->laporanDocForm, $config->getLaporanDocConfig());
        $this->labelPengirimanForm = array_merge($this->labelPengirimanForm, $config->getLabelPengirimanConfig());

        $this->printerForm = [
            'label_preset' => (string) ($labelCfg['preset'] ?? '33x15'),
            'label_width' => (float) ($labelCfg['width'] ?? 33.0),
            'label_height' => (float) ($labelCfg['height'] ?? 15.0),
            'label_margin_top' => (float) ($labelCfg['margin_top'] ?? 1.0),
            'label_margin_bottom' => (float) ($labelCfg['margin_bottom'] ?? 1.0),
            'label_margin_left' => (float) ($labelCfg['margin_left'] ?? 1.5),
            'label_margin_right' => (float) ($labelCfg['margin_right'] ?? 1.5),
            'label_show_brand' => (bool) ($labelCfg['show_brand'] ?? true),
            'label_show_price' => (bool) ($labelCfg['show_price'] ?? true),
            'label_show_sku' => (bool) ($labelCfg['show_sku'] ?? true),
            'retur_label_preset' => (string) ($config->getLabelReturConfig()['preset'] ?? '33x15'),
            'retur_label_width' => (float) ($config->getLabelReturConfig()['width'] ?? 33.0),
            'retur_label_height' => (float) ($config->getLabelReturConfig()['height'] ?? 15.0),
            'retur_label_copies' => (int) ($config->getLabelReturConfig()['copies'] ?? 1),
            'retur_label_auto_print' => (bool) ($config->getLabelReturConfig()['auto_print'] ?? false),
            'retur_label_public_url' => (string) ($config->getLabelReturConfig()['public_base_url'] ?? 'https://uteparts.id'),
            'retur_label_show_customer' => (bool) ($config->getLabelReturConfig()['show_customer'] ?? false),
            'retur_label_show_photos' => (bool) ($config->getLabelReturConfig()['show_photos'] ?? true),
            'retur_label_show_audit' => (bool) ($config->getLabelReturConfig()['show_audit'] ?? true),
            'struk_default_width' => (string) ($strukCfg['default_width'] ?? '80mm'),
            'struk_font_size' => (string) ($strukCfg['font_size'] ?? 'small'),
            'struk_footer' => (string) ($strukCfg['footer_text'] ?? 'Terima kasih atas kunjungan Anda'),
            'thermal_printer_name' => (string) ($strukCfg['thermal_printer_name'] ?? ''),
            'thermal_bluetooth_mac' => (string) ($strukCfg['thermal_bluetooth_mac'] ?? ''),
            'thermal_auto_print' => (bool) ($strukCfg['thermal_auto_print'] ?? false),
            'thermal_print_mode' => (string) ($strukCfg['thermal_print_mode'] ?? 'direct'),
            // Peta printer per jenis cetak (dari config masing-masing)
            'printer_struk' => (string) ($strukCfg['thermal_printer_name'] ?? ''),
            'printer_label_qr' => (string) ($config->getLabelQrConfig()['thermal_printer_name'] ?? ''),
            'printer_label_pengiriman' => (string) ($config->getLabelPengirimanConfig()['thermal_printer_name'] ?? ''),
            'printer_wms_doc' => (string) ($config->getWmsDocConfig()['thermal_printer_name'] ?? ''),
            'printer_slip_gaji' => (string) ($config->getSlipGajiConfig()['thermal_printer_name'] ?? ''),
            'printer_laporan' => (string) ($config->getLaporanDocConfig()['thermal_printer_name'] ?? ''),
        ];
    }

    /**
     * Terima daftar printer yang terdeteksi dari sisi browser (Web Serial/USB/Bluetooth).
     */
    public function setClientPrinters(array $printers): void
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($p) => is_string($p) ? trim($p) : '',
            $printers
        ))));
        $this->clientPrinters = $clean;
        $this->detectedPrinters = array_values(array_unique(array_merge($this->detectedPrinters, $clean)));
        sort($this->detectedPrinters);
    }

    /**
     * Deteksi printer terinstall di sistem (Windows: Get-Printer, Linux: lpstat).
     * Hasil disimpan di $detectedPrinters untuk dropdown.
     */
    public function deteksiPrinter(): void
    {
        $this->printerDetecting = true;
        $printers = [];

        if (stripos(PHP_OS, 'WIN') === 0) {
            $output = [];
            $exitCode = 0;
            exec('powershell -NoProfile -Command "Get-Printer | Select-Object -ExpandProperty Name" 2>&1', $output, $exitCode);
            foreach ($output as $line) {
                $line = trim($line);
                if ($line !== '' && stripos($line, 'error') === false && stripos($line, 'exception') === false) {
                    $printers[] = $line;
                }
            }
            if (empty($printers)) {
                $output2 = [];
                $exitCode2 = 0;
                exec('wmic printer get name 2>&1', $output2, $exitCode2);
                foreach ($output2 as $line) {
                    $line = trim($line);
                    if ($line !== '' && strtolower($line) !== 'name') {
                        $printers[] = $line;
                    }
                }
            }
        } else {
            $output = [];
            $exitCode = 0;
            // Cek dulu apakah CUPS tersedia (Linux/macOS langsung atau di dalam container)
            exec('command -v lpstat >/dev/null 2>&1 && lpstat -p 2>&1 || echo __NO_CUPS__', $output, $exitCode);
            foreach ($output as $line) {
                $line = trim($line);
                if (preg_match('/^printer\s+(\S+)/i', $line, $m)) {
                    $printers[] = $m[1];
                }
            }
            if (empty($printers)) {
                $output2 = [];
                $exitCode2 = 0;
                exec('command -v lpstat >/dev/null 2>&1 && lpstat -a 2>&1 || echo __NO_CUPS__', $output2, $exitCode2);
                foreach ($output2 as $line) {
                    if (preg_match('/^(\S+)\s+accepting/i', trim($line), $m)) {
                        $printers[] = $m[1];
                    }
                }
            }
        }

        $this->detectedPrinters = array_values(array_unique(array_filter(array_merge($printers, $this->clientPrinters))));
        sort($this->detectedPrinters);
        $this->printerDetecting = false;

        if (count($this->detectedPrinters) > 0) {
            $this->dispatch('alert', ['type' => 'success', 'message' => count($this->detectedPrinters).' printer terdeteksi.']);
        } else {
            $inContainer = is_dir('/.dockerenv') || stripos((string) shell_exec('cat /proc/1/cgroup 2>/dev/null'), 'docker') !== false;
            $msg = 'Tidak ada printer terdeteksi dari server. ';
            if ($inContainer) {
                $msg .= 'Aplikasi berjalan di container (Docker), jadi tidak bisa membaca printer Windows. '
                    .'Gunakan tombol "Sambungkan Printer" di sebelahnya untuk memilih printer lewat browser, atau ketik nama printer manual.';
            } else {
                $msg .= 'Pastikan printer terinstall, aktif, dan layanan CUPS (Linux) / Spooler (Windows) berjalan.';
            }
            $this->dispatch('alert', ['type' => 'warning', 'message' => $msg]);
        }
    }

    public function updatedPrinterFormLabelPreset(string $preset): void
    {
        match ($preset) {
            '33x15' => [
                $this->printerForm['label_width'] = 33.0,
                $this->printerForm['label_height'] = 15.0,
                $this->printerForm['label_margin_top'] = 1.0,
                $this->printerForm['label_margin_bottom'] = 1.0,
                $this->printerForm['label_margin_left'] = 1.5,
                $this->printerForm['label_margin_right'] = 1.5,
            ],
            '40x20' => [
                $this->printerForm['label_width'] = 40.0,
                $this->printerForm['label_height'] = 20.0,
                $this->printerForm['label_margin_top'] = 1.5,
                $this->printerForm['label_margin_bottom'] = 1.5,
                $this->printerForm['label_margin_left'] = 2.0,
                $this->printerForm['label_margin_right'] = 2.0,
            ],
            '50x30' => [
                $this->printerForm['label_width'] = 50.0,
                $this->printerForm['label_height'] = 30.0,
                $this->printerForm['label_margin_top'] = 2.0,
                $this->printerForm['label_margin_bottom'] = 2.0,
                $this->printerForm['label_margin_left'] = 2.5,
                $this->printerForm['label_margin_right'] = 2.5,
            ],
            '58x40' => [
                $this->printerForm['label_width'] = 58.0,
                $this->printerForm['label_height'] = 40.0,
                $this->printerForm['label_margin_top'] = 3.0,
                $this->printerForm['label_margin_bottom'] = 3.0,
                $this->printerForm['label_margin_left'] = 3.0,
                $this->printerForm['label_margin_right'] = 3.0,
            ],
            default => null,
        };
    }

    public function terapkanPresetStruk(string $preset): void
    {
        if (! isset($this->strukPresets[$preset])) {
            return;
        }

        $p = $this->strukPresets[$preset];
        foreach ($p['fields'] as $kunci => $nilai) {
            $this->strukForm[$kunci] = $nilai;
        }
        $this->strukForm['default_width'] = $p['width'];
        $this->strukForm['font_size'] = $p['font'];
        $this->strukForm['preset'] = $preset;

        $this->printerForm['struk_default_width'] = $p['width'];
        $this->printerForm['struk_font_size'] = $p['font'];
        $this->printerForm['struk_footer'] = (string) $this->strukForm['footer_text'];

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Preset {$p['label']} diterapkan. Klik Simpan Template Struk untuk menyimpan.",
        ]);
    }

    /** Edit manual apa pun mengubah status preset menjadi Adat. */
    public function updated(string $propertyName, mixed $value): void
    {
        if ((str_starts_with($propertyName, 'strukForm.') || str_starts_with($propertyName, 'printerForm.struk_'))
            && ! empty($this->strukForm['preset'])) {
            $this->strukForm['preset'] = 'adat';
        }
    }

    public function simpanPengaturanPrinter(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi printer.')) {
            return;
        }

        $this->validate([
            'printerForm.label_width' => 'required|numeric|min:15|max:150',
            'printerForm.label_height' => 'required|numeric|min:10|max:150',
            'printerForm.label_margin_top' => 'required|numeric|min:0|max:20',
            'printerForm.label_margin_bottom' => 'required|numeric|min:0|max:20',
            'printerForm.label_margin_left' => 'required|numeric|min:0|max:20',
            'printerForm.label_margin_right' => 'required|numeric|min:0|max:20',
            'printerForm.struk_default_width' => 'required|in:80mm,58mm,a4',
            'printerForm.struk_font_size' => 'required|in:small,normal',
            'printerForm.thermal_print_mode' => 'required|in:direct,browser,agent',
            'printerForm.printer_struk' => 'nullable|string|max:100',
            'printerForm.printer_label_qr' => 'nullable|string|max:100',
            'printerForm.printer_label_pengiriman' => 'nullable|string|max:100',
            'printerForm.printer_wms_doc' => 'nullable|string|max:100',
            'printerForm.printer_slip_gaji' => 'nullable|string|max:100',
            'printerForm.printer_laporan' => 'nullable|string|max:100',
            'printerForm.retur_label_preset' => 'required|in:33x15,40x20,50x30,58x40,custom',
            'printerForm.retur_label_width' => 'required|numeric|min:15|max:150',
            'printerForm.retur_label_height' => 'required|numeric|min:10|max:150',
            'printerForm.retur_label_copies' => 'required|integer|min:1|max:20',
            'printerForm.retur_label_auto_print' => 'boolean',
            'printerForm.retur_label_public_url' => 'required|url|max:255',
            'printerForm.retur_label_show_customer' => 'boolean',
            'printerForm.retur_label_show_photos' => 'boolean',
            'printerForm.retur_label_show_audit' => 'boolean',
        ]);

        $config = app(KonfigurasiService::class);

        $labelData = array_merge($config->getLabelQrConfig(), [
            'preset' => $this->printerForm['label_preset'],
            'width' => (float) $this->printerForm['label_width'],
            'height' => (float) $this->printerForm['label_height'],
            'margin_top' => (float) $this->printerForm['label_margin_top'],
            'margin_bottom' => (float) $this->printerForm['label_margin_bottom'],
            'margin_left' => (float) $this->printerForm['label_margin_left'],
            'margin_right' => (float) $this->printerForm['label_margin_right'],
            'show_brand' => (bool) $this->printerForm['label_show_brand'],
            'show_price' => (bool) $this->printerForm['label_show_price'],
            'show_sku' => (bool) $this->printerForm['label_show_sku'],
            'thermal_printer_name' => trim((string) ($this->printerForm['printer_label_qr'] ?? '')),
        ]);

        $strukData = array_merge($config->getStrukConfig(), [
            'default_width' => $this->printerForm['struk_default_width'],
            'font_size' => $this->printerForm['struk_font_size'],
            'footer_text' => $this->printerForm['struk_footer'],
            'thermal_printer_name' => trim((string) ($this->printerForm['printer_struk'] ?? '')),
            'thermal_bluetooth_mac' => $this->printerForm['thermal_bluetooth_mac'],
            'thermal_auto_print' => $this->printerForm['thermal_auto_print'],
            'thermal_print_mode' => $this->printerForm['thermal_print_mode'],
        ]);

        $config->set('label_qr_config', $labelData, 'Ukuran dan margin cetak label QR produk');

        $returLabelData = array_merge($config->getLabelReturConfig(), [
            'preset' => $this->printerForm['retur_label_preset'],
            'width' => (float) $this->printerForm['retur_label_width'],
            'height' => (float) $this->printerForm['retur_label_height'],
            'margin_top' => (float) ($labelData['margin_top'] ?? 1.0),
            'margin_bottom' => (float) ($labelData['margin_bottom'] ?? 1.0),
            'margin_left' => (float) ($labelData['margin_left'] ?? 1.5),
            'margin_right' => (float) ($labelData['margin_right'] ?? 1.5),
            'copies' => (int) $this->printerForm['retur_label_copies'],
            'auto_print' => (bool) $this->printerForm['retur_label_auto_print'],
            'public_base_url' => rtrim(trim((string) $this->printerForm['retur_label_public_url']), '/'),
            'show_customer' => (bool) $this->printerForm['retur_label_show_customer'],
            'show_photos' => (bool) $this->printerForm['retur_label_show_photos'],
            'show_audit' => (bool) $this->printerForm['retur_label_show_audit'],
        ]);
        $config->set('label_retur_config', $returLabelData, 'Pengaturan label stiker barang retur konsumen');

        $config->set('struk_config', $strukData, 'Pengaturan default struk transaksi kasir POS');

        // [AUDIT] Peta printer per format: struk → A, label → B, dll.
        $peta = [
            'label_pengiriman_config' => 'printer_label_pengiriman',
            'wms_doc_config' => 'printer_wms_doc',
            'slip_gaji_config' => 'printer_slip_gaji',
            'laporan_doc_config' => 'printer_laporan',
        ];
        foreach ($peta as $configKey => $field) {
            $saved = $config->get($configKey);
            $saved = is_array($saved) ? $saved : [];
            $saved['thermal_printer_name'] = trim((string) ($this->printerForm[$field] ?? ''));
            $config->set($configKey, $saved, 'Peta printer '.$configKey);

            $formKey = [
                'label_pengiriman_config' => 'labelPengirimanForm',
                'wms_doc_config' => 'wmsDocForm',
                'slip_gaji_config' => 'hrSlipForm',
                'laporan_doc_config' => 'laporanDocForm',
            ][$configKey];
            $this->{$formKey}['thermal_printer_name'] = $saved['thermal_printer_name'];
        }

        // Sinkronkan field warisan ke form struk
        $this->printerForm['thermal_printer_name'] = $strukData['thermal_printer_name'];

        // Sinkronkan ke strukForm
        $this->strukForm['default_width'] = $this->printerForm['struk_default_width'];
        $this->strukForm['font_size'] = $this->printerForm['struk_font_size'];
        $this->strukForm['footer_text'] = $this->printerForm['struk_footer'];
        $this->strukForm['thermal_printer_name'] = $this->printerForm['thermal_printer_name'];
        $this->strukForm['thermal_bluetooth_mac'] = $this->printerForm['thermal_bluetooth_mac'];
        $this->strukForm['thermal_auto_print'] = $this->printerForm['thermal_auto_print'];
        $this->strukForm['thermal_print_mode'] = $this->printerForm['thermal_print_mode'];

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Pengaturan Printer & Label QR diperbarui (Label: {$labelData['width']}x{$labelData['height']}mm, Struk: {$strukData['default_width']})"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan Printer & Label QR berhasil disimpan.',
        ]);
    }

    public function simpanPengaturanWmsDoc(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi cetak dokumen WMS.')) {
            return;
        }

        $this->validate([
            'wmsDocForm.paper_size' => 'required|in:a5,a4',
            'wmsDocForm.orientation' => 'required|in:portrait,landscape',
            'wmsDocForm.margin_mm' => 'required|numeric|min:2|max:30',
            'wmsDocForm.font_size' => 'required|string',
            'wmsDocForm.show_kop' => 'boolean',
            'wmsDocForm.show_ttd' => 'boolean',
        ]);

        $config = app(KonfigurasiService::class);
        $config->set('wms_doc_config', $this->wmsDocForm, 'Pengaturan format kertas dan margin dokumen WMS (PO & GRN)');

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Format cetak dokumen WMS diperbarui (Kertas: {$this->wmsDocForm['paper_size']}, Margin: {$this->wmsDocForm['margin_mm']}mm)"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan format cetak dokumen WMS berhasil disimpan.',
        ]);
    }

    public function simpanTemplateStruk(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi template struk.')) {
            return;
        }

        $this->validate([
            'strukForm.nama_toko' => 'required|string|max:100',
            'strukForm.slogan' => 'nullable|string|max:150',
            'strukForm.alamat' => 'nullable|string|max:250',
            'strukForm.telepon' => 'nullable|string|max:50',
            'strukForm.website_medsos' => 'nullable|string|max:100',
            'strukForm.qr_caption' => 'nullable|string|max:150',
            'strukForm.footer_text' => 'nullable|string|max:200',
            'strukForm.kebijakan_retur' => 'nullable|string|max:500',
            'strukForm.catatan_kaki' => 'nullable|string|max:300',
            'strukForm.default_width' => 'required|in:80mm,58mm,a4',
            'strukForm.qr_size' => 'required|numeric|min:2|max:8',
            'strukForm.thermal_printer_name' => 'nullable|string|max:100',
            'strukForm.thermal_bluetooth_mac' => 'nullable|string|max:17',
            'strukForm.thermal_auto_print' => 'boolean',
        ]);

        if (! empty($this->strukForm['telepon'])) {
            $this->strukForm['telepon'] = NomorTeleponIndonesia::standar($this->strukForm['telepon']);
        }

        $config = app(KonfigurasiService::class);
        $config->set('struk_config', $this->strukForm, 'Pengaturan kustomisasi template struk transaksi kasir');

        // Sinkronkan ke printerForm
        $this->printerForm['struk_default_width'] = $this->strukForm['default_width'];
        $this->printerForm['struk_footer'] = $this->strukForm['footer_text'];
        $this->printerForm['thermal_printer_name'] = $this->strukForm['thermal_printer_name'];
        $this->printerForm['thermal_bluetooth_mac'] = $this->strukForm['thermal_bluetooth_mac'];
        $this->printerForm['thermal_auto_print'] = $this->strukForm['thermal_auto_print'];

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Template struk & faktur diperbarui (Lebar: {$this->strukForm['default_width']}, QR Retur: ".($this->strukForm['show_qr_retur'] ? 'Aktif' : 'Nonaktif').')'
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Kustomisasi template struk & faktur kasir berhasil disimpan.',
        ]);
    }

    public function simpanPengaturanHrSlip(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi cetak slip gaji HR.')) {
            return;
        }

        $this->validate([
            'hrSlipForm.paper_size' => 'required|in:a5,a4,80mm',
            'hrSlipForm.orientation' => 'required|in:portrait,landscape',
            'hrSlipForm.margin_mm' => 'required|numeric|min:1|max:30',
            'hrSlipForm.font_size' => 'required|string',
            'hrSlipForm.show_kop' => 'boolean',
            'hrSlipForm.show_komisi_detail' => 'boolean',
            'hrSlipForm.show_potongan' => 'boolean',
            'hrSlipForm.show_ttd' => 'boolean',
            'hrSlipForm.catatan_kaki' => 'nullable|string|max:300',
        ]);

        $config = app(KonfigurasiService::class);
        $config->set('slip_gaji_config', $this->hrSlipForm, 'Pengaturan format kertas dan layout slip gaji HR & Payroll');

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Format cetak slip gaji HR diperbarui (Kertas: {$this->hrSlipForm['paper_size']}, Margin: {$this->hrSlipForm['margin_mm']}mm)"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan format cetak slip gaji HR berhasil disimpan.',
        ]);
    }

    public function simpanPengaturanLaporanDoc(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi cetak laporan.')) {
            return;
        }

        $this->validate([
            'laporanDocForm.paper_size' => 'required|in:a4,f4,letter',
            'laporanDocForm.orientation' => 'required|in:landscape,portrait',
            'laporanDocForm.margin_mm' => 'required|numeric|min:2|max:30',
            'laporanDocForm.font_size' => 'required|string',
            'laporanDocForm.show_kop' => 'boolean',
            'laporanDocForm.show_ttd' => 'boolean',
            'laporanDocForm.show_audit_footer' => 'boolean',
            'laporanDocForm.jabatan_pembuat' => 'nullable|string|max:100',
            'laporanDocForm.jabatan_pemeriksa' => 'nullable|string|max:100',
            'laporanDocForm.jabatan_penyetuju' => 'nullable|string|max:100',
        ]);

        $config = app(KonfigurasiService::class);
        $config->set('laporan_doc_config', $this->laporanDocForm, 'Pengaturan format kertas, orientasi, dan tanda tangan laporan keuangan/operasional');

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Format cetak laporan diperbarui (Kertas: {$this->laporanDocForm['paper_size']}, Orientasi: {$this->laporanDocForm['orientation']})"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan format cetak laporan keuangan berhasil disimpan.',
        ]);
    }

    public function simpanPengaturanLabelPengiriman(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi label pengiriman.')) {
            return;
        }

        $this->validate([
            'labelPengirimanForm.paper_size' => 'required|in:100x150,80x100,80mm,a6',
            'labelPengirimanForm.margin_mm' => 'required|numeric|min:0|max:20',
            'labelPengirimanForm.show_sender' => 'boolean',
            'labelPengirimanForm.show_item_list' => 'boolean',
            'labelPengirimanForm.show_qr_resi' => 'boolean',
            'labelPengirimanForm.show_fragile_warning' => 'boolean',
            'labelPengirimanForm.catatan_pengiriman' => 'nullable|string|max:250',
        ]);

        $config = app(KonfigurasiService::class);
        $config->set('label_pengiriman_config', $this->labelPengirimanForm, 'Pengaturan ukuran dan atribut label pengiriman ekspedisi');

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Format label pengiriman ekspedisi diperbarui (Ukuran: {$this->labelPengirimanForm['paper_size']})"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan format label pengiriman ekspedisi berhasil disimpan.',
        ]);
    }

    public function loadIntegrasiConfig(): void
    {
        $config = app(KonfigurasiService::class);
        $savedWa = $config->get('wa_gateway_config');
        if (is_array($savedWa)) {
            $this->integrasiForm['wa_provider'] = $savedWa['provider'] ?? 'fonnte';
            $this->integrasiForm['wa_url'] = $savedWa['url'] ?? 'https://api.fonnte.com/send';
            $this->integrasiForm['wa_device_id'] = $savedWa['device_id'] ?? '';
            $this->integrasiForm['wa_session'] = $savedWa['session'] ?? '';
            $this->integrasiForm['wa_test_name'] = (string) ($savedWa['wa_test_name'] ?? '');
            $this->integrasiForm['wa_test_number'] = (string) ($savedWa['wa_test_number'] ?? '');
            $this->integrasiForm['wa_auto_notif_transaksi'] = (bool) ($savedWa['auto_notif_transaksi'] ?? true);
            $this->integrasiForm['wa_auto_notif_servis'] = (bool) ($savedWa['auto_notif_servis'] ?? true);
            $this->waMode = (string) ($savedWa['mode'] ?? WhatsAppGatewayService::MODE_PRIMARY);
            $this->waServers = is_array($savedWa['servers'] ?? null) ? $savedWa['servers'] : [];

            // Jangan pernah kirim token asli ke state publik Livewire.
            $rawToken = (string) ($savedWa['token'] ?? '');
            if ($rawToken !== '') {
                try {
                    $decrypted = Crypt::decryptString($rawToken);
                    $this->waTokenConfigured = $decrypted !== '';
                } catch (DecryptException) {
                    $this->waTokenConfigured = true;
                }
            } else {
                $this->waTokenConfigured = false;
            }
            $this->integrasiForm['wa_token'] = '';
        } else {
            // Fallback ke config('services.openwa') / config('services.wa')
            $openwa = config('services.openwa', []);
            $envWa = config('services.wa', []);
            if (is_array($openwa) && filled($openwa['api_key'] ?? null)) {
                $this->integrasiForm['wa_provider'] = 'openwa';
                $this->integrasiForm['wa_url'] = (string) ($openwa['url'] ?: 'http://127.0.0.1:2785/api');
                $this->integrasiForm['wa_session'] = (string) ($openwa['session'] ?? '');
                $this->waTokenConfigured = true;
            } elseif (is_array($envWa)) {
                $this->integrasiForm['wa_url'] = $envWa['url'] ?: 'https://api.fonnte.com/send';
                $this->integrasiForm['wa_device_id'] = $envWa['device_id'] ?: '';
                $this->waTokenConfigured = filled($envWa['token'] ?? null);
            }
            $this->integrasiForm['wa_token'] = '';
        }

        // Migrasi config lama (satu server/sesi) jadi satu entri daftar server.
        if ($this->waServers === []
            && ($this->integrasiForm['wa_provider'] ?? '') === WhatsAppGatewayService::PROVIDER_OPENWA
            && filled($this->integrasiForm['wa_url'] ?? null)) {
            $this->waServers = [[
                'id' => 'server-utama',
                'label' => 'OpenWA Utama',
                'url' => (string) $this->integrasiForm['wa_url'],
                'token' => '',
                'token_tersimpan' => $this->waTokenConfigured,
                'enabled' => true,
                'priority' => 1,
                'sessions' => filled($this->integrasiForm['wa_session'] ?? null) ? [[
                    'id' => (string) $this->integrasiForm['wa_session'],
                    'label' => (string) $this->integrasiForm['wa_session'],
                    'enabled' => true,
                    'status' => '',
                ]] : [],
            ]];
        }

        $envOpenWa = config('services.openwa', []);
        if (is_array($envOpenWa) && filled($envOpenWa['api_key'] ?? null)) {
            $this->integrasiForm['wa_session'] = $this->integrasiForm['wa_session'] ?: (string) ($envOpenWa['session'] ?? '');
        }

        $this->refreshWaRingkasan();

        $savedDuitku = $config->get('duitku_gateway_config');
        if (is_array($savedDuitku)) {
            $this->integrasiForm['duitku_mode'] = $savedDuitku['mode'] ?? 'sandbox';
            $this->integrasiForm['duitku_merchant_code'] = $savedDuitku['merchant_code'] ?? '';
            $this->integrasiForm['duitku_api_key'] = $savedDuitku['api_key'] ?? '';
            $this->integrasiForm['duitku_merchant_key'] = $savedDuitku['merchant_key'] ?? '';
            $this->integrasiForm['duitku_expiry_period'] = (int) ($savedDuitku['expiry_period'] ?? 1440);
            $this->integrasiForm['duitku_logo'] = (string) ($savedDuitku['logo'] ?? '');
        } else {
            $this->integrasiForm['duitku_mode'] = config('duitku.sandbox') ? 'sandbox' : 'production';
            $this->integrasiForm['duitku_merchant_code'] = (string) config('duitku.merchant_code', '');
            $this->integrasiForm['duitku_api_key'] = (string) config('duitku.api_key', '');
            $this->integrasiForm['duitku_merchant_key'] = (string) config('duitku.merchant_key', '');
            $this->integrasiForm['duitku_expiry_period'] = (int) config('duitku.expiry_period', 1440);
        }

        $savedBiteship = $config->get('biteship_gateway_config');
        if (is_array($savedBiteship)) {
            $this->integrasiForm['biteship_api_key'] = $savedBiteship['api_key'] ?? '';
            $this->integrasiForm['biteship_origin_type'] = $savedBiteship['origin_type'] ?? 'closest_branch';
        } else {
            $this->integrasiForm['biteship_api_key'] = (string) env('BITESHIP_API_KEY', '');
        }

        // Metode Pembayaran MP Toko (prioritaskan KonfigurasiService, fallback WebKonsumenService)
        $webKonsumen = app(WebKonsumenService::class);
        $crmDuitku = $config->get('payment_mp_duitku_enabled');
        $crmQrisToko = $config->get('payment_mp_qris_toko_enabled');
        $this->integrasiForm['payment_mp_duitku_enabled'] = $crmDuitku !== null
            ? (bool) $crmDuitku
            : (bool) $webKonsumen->get('payment_mp_duitku_enabled', true);
        $this->integrasiForm['payment_mp_qris_toko_enabled'] = $crmQrisToko !== null
            ? (bool) $crmQrisToko
            : (bool) $webKonsumen->get('payment_mp_qris_toko_enabled', true);

        // Asymmetric Hybrid Sync
        $savedSync = $config->get('hybrid_sync_config');
        if (is_array($savedSync)) {
            $this->integrasiForm['sync_enabled'] = (bool) ($savedSync['enabled'] ?? config('sync.enabled', false));
            $this->integrasiForm['sync_node_role'] = (string) ($savedSync['node_role'] ?? config('sync.node_role', 'primary_store'));
            $this->integrasiForm['sync_node_id'] = (string) ($savedSync['node_id'] ?? config('sync.node_id', 'STORE-01'));
            $this->integrasiForm['sync_remote_url'] = (string) ($savedSync['remote_url'] ?? config('sync.remote_url', ''));
            $this->integrasiForm['sync_pull_interval_seconds'] = (int) ($savedSync['pull_interval_seconds'] ?? config('sync.pull_interval_seconds', 30));
            $this->integrasiForm['sync_bidirectional_tables'] = array_values(array_filter(
                array_map('strval', (array) ($savedSync['bidirectional_tables'] ?? config('sync.bidirectional_tables', [])))
            ));
        } else {
            $this->integrasiForm['sync_enabled'] = (bool) config('sync.enabled', false);
            $this->integrasiForm['sync_node_role'] = (string) config('sync.node_role', 'primary_store');
            $this->integrasiForm['sync_node_id'] = (string) config('sync.node_id', 'STORE-01');
            $this->integrasiForm['sync_remote_url'] = (string) config('sync.remote_url', '');
            $this->integrasiForm['sync_pull_interval_seconds'] = (int) config('sync.pull_interval_seconds', 30);
            $this->integrasiForm['sync_bidirectional_tables'] = array_values(array_filter(
                array_map('strval', (array) config('sync.bidirectional_tables', []))
            ));
        }

        // Host gambar khusus
        $savedImage = $config->get('image_host_config');
        $this->integrasiForm['image_host_enabled'] = (bool) ($savedImage['enabled'] ?? config('imagehost.enabled', false));
        $this->integrasiForm['image_host_url'] = (string) ($savedImage['url'] ?? config('imagehost.url', 'https://img.uteparts.id'));
        $this->integrasiForm['image_host_token'] = '';
        $this->integrasiForm['image_scan_interval_minutes'] = (int) ($savedImage['scan_interval_minutes'] ?? 20);
        $this->imageHostTokenConfigured = trim((string) ($savedImage['token'] ?? config('imagehost.token', ''))) !== '';

        // Jangan pernah kirim sync_api_secret asli ke state publik Livewire.
        $this->integrasiForm['sync_api_secret'] = '';
        $this->syncSecretConfigured = $this->resolveSyncSecret() !== '';

        // Template WA (global) + status pengiriman terbaru.
        $waTemplate = app(WaTemplateService::class);
        $this->waTemplateForm = $waTemplate->config();

        // Migrasi sekali dari toggle lama bila template belum pernah disimpan.
        if (! is_array($config->get(WaTemplateService::CONFIG_KEY))) {
            $legacy = is_array($savedWa) ? $savedWa : [];
            $this->waTemplateForm['groups']['transaksi']['enabled'] = (bool) ($legacy['auto_notif_transaksi'] ?? true);
            $this->waTemplateForm['groups']['servis_pelanggan']['enabled'] = (bool) ($legacy['auto_notif_servis'] ?? true);
            $this->waTemplateForm['groups']['servis_internal']['enabled'] = (bool) ($legacy['auto_notif_servis'] ?? true);
        }

        $this->waTemplateErrors = [];
        $this->waTemplatePreviewEvent = $this->waTemplatePreviewEvent ?: array_key_first($waTemplate->events());
        $this->previewWaTemplate($this->waTemplatePreviewEvent);
        $this->refreshWaRecentLogs();

        // Penerima broadcast masuk barang.
        $broadcast = app(BroadcastMasukBarangService::class);
        foreach (array_keys($this->broadcastPenerimaForm) as $eventKey) {
            $this->broadcastPenerimaForm[$eventKey] = $broadcast->penerima($eventKey);
        }
        $this->broadcastRoleOptions = Role::query()->orderBy('name')
            ->get(['name'])
            ->map(fn ($r): array => ['value' => (string) $r->name, 'label' => (string) $r->name])
            ->all();
        $this->broadcastUserOptions = User::query()->where('is_active', true)->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u): array => ['value' => (string) $u->id, 'label' => (string) $u->name])
            ->all();

        $this->refreshSyncStatus();
    }

    /**
     * Cek status operasional Hybrid Sync:
     - kondisi node lokal (outbox pending/failed/synced),
     - koneksi + kondisi node remote via endpoint /health yang ditandatangani.
     */
    public function refreshSyncStatus(): void
    {
        $probe = $this->probeHybridSyncEndpoint(
            enabled: (bool) config('sync.enabled', false),
            role: (string) config('sync.node_role', 'primary_store'),
            nodeId: (string) config('sync.node_id', 'STORE-01'),
            remoteUrl: (string) config('sync.remote_url', ''),
            secret: (string) config('sync.api_secret', '')
        );

        $this->syncStatus = $probe['status'];
    }

    /**
     * Helper tunggal untuk memeriksa status outbox lokal & kesehatan node remote via /health.
     *
     * @return array{connected: bool, status: array<string, mixed>, detail: array<string, mixed>, alert_message: string}
     */
    private function probeHybridSyncEndpoint(
        bool $enabled,
        string $role,
        string $nodeId,
        string $remoteUrl,
        string $secret,
        bool $requireCredentials = false
    ): array {
        $remoteUrl = trim($remoteUrl);
        $secret = trim($secret);

        $status = [
            'checked_at' => now()->format('H:i:s'),
            'connected' => false,
            'message' => 'Sinkronisasi nonaktif',
            'local_pending' => 0,
            'local_failed' => 0,
            'local_synced' => 0,
            'last_synced_at' => null,
            'remote' => [],
        ];

        $outboxError = false;
        try {
            $outbox = app(ConnectionResolverInterface::class)
                ->connection()
                ->table('hybrid_sync_outbox');

            $status['local_pending'] = (int) (clone $outbox)->where('status', 'pending')->count();
            $status['local_failed'] = (int) (clone $outbox)->where('status', 'failed')->count();
            $status['local_synced'] = (int) (clone $outbox)->where('status', 'synced')->count();
            $status['last_synced_at'] = optional((clone $outbox)->whereNotNull('synced_at')->latest('synced_at')->first())->synced_at;
        } catch (\Throwable $e) {
            $status['message'] = 'Tabel outbox belum tersedia';
            $outboxError = true;
        }

        $detail = [
            'local_enabled' => $enabled,
            'local_role' => $role ?: '-',
            'local_node' => $nodeId,
            'remote_url' => $remoteUrl ?: '-',
            'outbox_pending' => $status['local_pending'],
            'outbox_failed' => $status['local_failed'],
            'outbox_synced' => $status['local_synced'],
            'cloud_connected' => false,
            'cloud_node' => '-',
            'cloud_role' => '-',
            'cloud_pending' => null,
            'cloud_message' => '-',
        ];

        if (! $requireCredentials && ! $enabled) {
            return [
                'connected' => false,
                'status' => $status,
                'detail' => $detail,
                'alert_message' => $status['message'],
            ];
        }

        if (! $requireCredentials && $role !== 'primary_store') {
            $status['connected'] = ! $outboxError;
            $status['message'] = 'Node cloud aktif (cek koneksi dilakukan dari toko lokal)';

            return [
                'connected' => true,
                'status' => $status,
                'detail' => $detail,
                'alert_message' => $status['message'],
            ];
        }

        if ($remoteUrl === '' || $secret === '') {
            $msg = 'Remote URL atau Shared Secret belum diisi.';
            $status['message'] = $msg;

            return [
                'connected' => false,
                'status' => $status,
                'detail' => $detail,
                'alert_message' => $msg,
            ];
        }

        try {
            $timestamp = (string) time();
            $signature = hash_hmac('sha256', $timestamp.'.', $secret);

            $response = Http::timeout(10)->withHeaders([
                'X-Sync-Node' => $nodeId,
                'X-Sync-Timestamp' => $timestamp,
                'X-Sync-Signature' => $signature,
                'Accept' => 'application/json',
            ])->get(rtrim($remoteUrl, '/').'/api/internal/sync/health');

            $body = $response->json();
            $remote = is_array($body) && ($body['success'] ?? false) ? ($body['data'] ?? []) : [];
            $status['remote'] = is_array($remote) ? $remote : [];

            if ($response->successful()) {
                $status['connected'] = true;
                $status['message'] = 'Terhubung ke cloud';

                $detail['cloud_connected'] = true;
                $detail['cloud_node'] = (string) ($remote['node_id'] ?? '-');
                $detail['cloud_role'] = (string) ($remote['node_role'] ?? '-');
                $detail['cloud_pending'] = isset($remote['pending_count']) ? (int) $remote['pending_count'] : 0;
                $detail['cloud_message'] = (string) ($body['message'] ?? 'OK');

                Cache::put('hybrid_sync:remote_reachable', true, now()->addSeconds(60));

                return [
                    'connected' => true,
                    'status' => $status,
                    'detail' => $detail,
                    'alert_message' => 'Koneksi ke cloud BERHASIL. Node cloud: '.$detail['cloud_node'].' ('.$detail['cloud_role'].').',
                ];
            }

            $detail['cloud_message'] = 'HTTP '.$response->status().': '.$response->body();
            $status['message'] = 'Gagal terhubung (HTTP '.$response->status().')';
            Cache::put('hybrid_sync:remote_reachable', false, now()->addSeconds(60));

            return [
                'connected' => false,
                'status' => $status,
                'detail' => $detail,
                'alert_message' => 'Cloud menolak koneksi: HTTP '.$response->status().'.',
            ];
        } catch (\Throwable $e) {
            $detail['cloud_message'] = $e->getMessage();
            $status['message'] = 'Gagal terhubung: '.$e->getMessage();
            Cache::put('hybrid_sync:remote_reachable', false, now()->addSeconds(60));

            return [
                'connected' => false,
                'status' => $status,
                'detail' => $detail,
                'alert_message' => 'Gagal terhubung ke cloud: '.$e->getMessage(),
            ];
        }
    }

    public function updatedIntegrasiFormWaProvider(): void
    {
        if ($this->integrasiForm['wa_provider'] === 'fonnte') {
            $this->integrasiForm['wa_url'] = 'https://api.fonnte.com/send';
        } elseif ($this->integrasiForm['wa_provider'] === 'wablas') {
            $this->integrasiForm['wa_url'] = 'https://kudus.wablas.com/api/send-message';
        } elseif ($this->integrasiForm['wa_provider'] === 'openwa') {
            $this->integrasiForm['wa_url'] = (string) (config('services.openwa.url') ?: 'http://127.0.0.1:2785/api');
            if (filled(config('services.openwa.api_key'))) {
                $this->integrasiForm['wa_session'] = $this->integrasiForm['wa_session'] ?: (string) (config('services.openwa.session') ?: '');
            }
        }

        $this->openwaHealth = null;
        $this->openwaQrData = '';
        $this->openwaPairingCode = '';
        $this->openwaSessionStatus = [];
        $this->waTokenConfigured = $this->resolveWaToken() !== '';
    }

    /** Muat log WA terbaru untuk panel log: nama penerima, nomor utuh, status, error. */
    public function refreshWaRecentLogs(): void
    {
        $statusMap = [
            'gagal' => ['gagal'],
            'antrean' => ['pending'],
            'terkirim' => ['terkirim'],
            'dimatikan' => ['terlewat'],
        ];

        $query = NotifikasiKeluar::query()->where('tipe', 'wa');
        if (isset($statusMap[$this->waLogFilter])) {
            $query->whereIn('status', $statusMap[$this->waLogFilter]);
        }

        $logs = $query->latest()->limit(40)->get();

        $pelangganIds = $logs->pluck('pelanggan_id')->filter()->unique()->all();
        $namaPelanggan = $pelangganIds === []
            ? collect()
            : Pelanggan::whereIn('id', $pelangganIds)->pluck('nama', 'id');

        $userIds = $logs->pluck('user_id')->filter()->unique()->all();
        $namaUser = $userIds === []
            ? collect()
            : User::whereIn('id', $userIds)->pluck('name', 'id');

        $this->refreshWaRingkasan();

        $this->waRecentLogs = $logs->map(function (NotifikasiKeluar $log) use ($namaPelanggan, $namaUser): array {
            $event = (string) ($log->payload['wa_template'] ?? '');
            $label = app(WaTemplateService::class)->event($event)['label'] ?? ($log->judul ?: 'WA');

            $nama = (string) ($log->payload['nama_penerima'] ?? $log->payload['wa_vars']['nama'] ?? '');
            if ($nama === '' && $log->pelanggan_id) {
                $nama = (string) ($namaPelanggan[$log->pelanggan_id] ?? '');
            }
            if ($nama === '' && $log->user_id) {
                $nama = (string) ($namaUser[$log->user_id] ?? '');
            }
            if ($nama === '') {
                $nama = match ((string) ($log->payload['audience'] ?? '')) {
                    'staf' => 'Staf internal',
                    'pelanggan' => 'Pelanggan (nama tidak tercatat)',
                    default => 'Penerima umum',
                };
            }

            return [
                'id' => $log->id,
                'label' => $label,
                'nama' => $nama,
                'status' => (string) $log->status,
                'tujuan' => (string) ($log->tujuan ?? '-'),
                'tujuan_mask' => $this->maskNomor((string) ($log->tujuan ?? '')),
                'error' => (string) ($log->error ?? ''),
                'waktu' => optional($log->created_at)->format('d M Y H:i:s'),
                'konten' => (string) ($log->konten ?? ''),
                'bisa_resend' => $log->status !== 'terkirim',
            ];
        })->all();
    }

    public function refreshWaRingkasan(): void
    {
        $sehat = 0;
        foreach ($this->waServerStatus as $status) {
            if ($status['ok'] ?? false) {
                $sehat++;
            }
        }

        $this->waRingkasan = [
            'server' => count($this->waServers),
            'aktif' => collect($this->waServers)->filter(fn ($s) => (bool) ($s['enabled'] ?? false))->count(),
            'sehat' => $sehat,
            'gagal' => NotifikasiKeluar::where('tipe', 'wa')->where('status', 'gagal')->count(),
            'antrean' => NotifikasiKeluar::where('tipe', 'wa')->where('status', 'pending')->count(),
        ];
    }

    public function setWaTab(string $tab): void
    {
        if (! in_array($tab, ['server', 'template', 'log'], true)) {
            return;
        }

        $this->waTab = $tab;
        if ($tab === 'log') {
            $this->refreshWaRecentLogs();
        }
    }

    public function setWaLogFilter(string $filter): void
    {
        if (! in_array($filter, ['semua', 'gagal', 'antrean', 'terkirim', 'dimatikan'], true)) {
            return;
        }

        $this->waLogFilter = $filter;
        $this->refreshWaRecentLogs();
    }

    /** Kirim ulang pesan WA yang gagal / tertahan / sengaja dimatikan. */
    public function resendWaLog(int $id): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengirim ulang WA.')) {
            return;
        }

        $log = NotifikasiKeluar::where('tipe', 'wa')->find($id);
        if (! $log) {
            $this->waResendMessage = 'Log #'.$id.' tidak ditemukan.';

            return;
        }

        if ($log->status === 'terkirim') {
            $this->waResendMessage = 'Log #'.$id.' sudah terkirim, tidak perlu kirim ulang.';

            return;
        }

        $log->update(['status' => 'pending', 'error' => null]);
        KirimNotifikasiJob::dispatch($log->id);

        $this->waResendMessage = 'Pesan #'.$id.' masuk antrean kirim ulang.';
        $this->dispatch('alert', ['type' => 'success', 'message' => $this->waResendMessage]);
        $this->refreshWaRecentLogs();
    }

    public function previewWaTemplate(?string $event = null): void
    {
        $key = (string) ($event ?? $this->waTemplatePreviewEvent ?? '');
        $service = app(WaTemplateService::class);

        if ($service->event($key) === null) {
            $this->waTemplatePreview = '';

            return;
        }

        $this->waTemplatePreviewEvent = $key;
        $template = (string) ($this->waTemplateForm['events'][$key]['template'] ?? $service->templateFor($key));
        $this->waTemplatePreview = $service->preview($key, $template);
    }

    public function simpanBroadcastMasukBarang(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengatur penerima broadcast.')) {
            return;
        }

        $broadcast = app(BroadcastMasukBarangService::class);
        foreach (array_keys($this->broadcastPenerimaForm) as $eventKey) {
            $penerima = is_array($this->broadcastPenerimaForm[$eventKey] ?? null)
                ? $this->broadcastPenerimaForm[$eventKey]
                : [];
            $broadcast->simpanPenerima(
                $eventKey,
                (array) ($penerima['roles'] ?? []),
                (array) ($penerima['user_ids'] ?? [])
            );
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Penerima broadcast masuk barang disimpan.']);
    }

    public function simpanWaTemplate(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah template WhatsApp.')) {
            return;
        }

        $hasil = app(WaTemplateService::class)->save($this->waTemplateForm);
        $this->waTemplateErrors = $hasil['errors'];
        $this->waTemplateForm = $hasil['config'];

        if (! $hasil['ok']) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Template WA belum disimpan. Periksa placeholder/karakter pada event yang ditandai.',
            ]);

            return;
        }

        $this->previewWaTemplate($this->waTemplatePreviewEvent);
        $this->refreshWaRecentLogs();
        app(AuditService::class)->catat('Konfigurasi', 'update', null, 'Template notifikasi WhatsApp diperbarui');
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Template WA berhasil disimpan dan langsung berlaku untuk seluruh toko.',
        ]);
    }

    public function resetWaTemplate(string $event): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah template WhatsApp.')) {
            return;
        }

        $service = app(WaTemplateService::class);
        if ($service->event($event) === null) {
            return;
        }

        // [AUDIT] Reset dari form saat ini, bukan config DB: edit user yang
        // belum disimpan tidak boleh hilang sebelum klik Simpan.
        $cfg = $this->waTemplateForm;
        unset($cfg['events'][$event]['template']);
        if ($event === 'servis_status') {
            unset($cfg['events'][$event]['overrides']);
        }

        $hasil = $service->save($cfg);
        $this->waTemplateForm = $hasil['config'];
        $this->waTemplateErrors = $hasil['errors'];
        $this->previewWaTemplate($event);

        $this->dispatch('alert', [
            'type' => $hasil['ok'] ? 'success' : 'error',
            'message' => $hasil['ok']
                ? 'Template "'.$service->event($event)['label'].'" dikembalikan ke template referensi.'
                : 'Gagal mereset template: '.implode(' ', $hasil['errors']),
        ]);
    }

    public function resetWaStatusOverride(string $status): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah template WhatsApp.')) {
            return;
        }

        $service = app(WaTemplateService::class);
        $cfg = $this->waTemplateForm;
        $cfg['events']['servis_status']['overrides'][$status] = '';

        $hasil = $service->save($cfg);
        $this->waTemplateForm = $hasil['config'];
        $this->waTemplateErrors = $hasil['errors'];
        $this->previewWaTemplate('servis_status');

        $this->dispatch('alert', [
            'type' => $hasil['ok'] ? 'success' : 'error',
            'message' => $hasil['ok']
                ? 'Override status "'.($service->statusServis()[$status] ?? $status).'" dikembalikan ke template referensi.'
                : 'Gagal mereset override status: '.implode(' ', $hasil['errors']),
        ]);
    }

    public function testKirimWaTemplate(string $event): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin menguji template WhatsApp.')) {
            return;
        }

        $token = $this->resolveWaToken();
        if ($token === '') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Token / API Key WhatsApp wajib diisi sebelum melakukan tes.',
            ]);

            return;
        }

        $this->validate([
            'integrasiForm.wa_url' => 'required|url:http,https',
            'integrasiForm.wa_test_number' => 'required|string|min:9|max:20',
        ], [
            'integrasiForm.wa_test_number.required' => 'Nomor WhatsApp tujuan tes wajib diisi.',
        ]);

        $service = app(WaTemplateService::class);
        if ($service->event($event) === null) {
            return;
        }

        $template = (string) ($this->waTemplateForm['events'][$event]['template'] ?? $service->templateFor($event));
        $pesan = $service->preview($event, $template);
        $tujuan = WhatsAppGatewayService::nomorInternasional($this->integrasiForm['wa_test_number'] ?? null);

        if ($tujuan === null) {
            $this->waTestStatus = 'error';
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Nomor WhatsApp tujuan tes tidak valid.',
            ]);

            return;
        }

        $hasil = app(WhatsAppGatewayService::class)->kirimDenganConfig([
            'provider' => $this->integrasiForm['wa_provider'] ?? 'custom',
            'url' => $this->integrasiForm['wa_url'],
            'token' => $token,
            'session' => $this->integrasiForm['wa_session'] ?? '',
            'timeout' => (int) config('services.openwa.timeout', 20),
        ], $tujuan, "🧪 TEST TEMPLATE ({$service->event($event)['label']})\n\n".$pesan);

        NotifikasiKeluar::create([
            'tipe' => 'wa',
            'kategori' => 'sistem',
            'tujuan' => $tujuan,
            'judul' => 'Uji Template: '.$service->event($event)['label'],
            'konten' => $pesan,
            'payload' => [
                'wa_template' => $event,
                'wa_test' => true,
                'wa_render_source' => $service->isCustomized($event) ? 'kustom' : 'referensi',
                'nama_penerima' => trim((string) ($this->integrasiForm['wa_test_name'] ?? '')) ?: (auth()->user()->name ?? 'Admin'),
            ],
            'status' => $hasil['ok'] ? 'terkirim' : 'gagal',
            'error' => $hasil['ok'] ? null : $hasil['error'],
            'user_id' => auth()->id(),
        ]);

        $this->waTestStatus = $hasil['ok'] ? 'success' : 'error';
        $this->refreshWaRecentLogs();
        $this->dispatch('alert', [
            'type' => $hasil['ok'] ? 'success' : 'error',
            'message' => $hasil['ok']
                ? 'Template "'.$service->event($event)['label'].'" berhasil dikirim ke '.$this->maskNomor($tujuan).'.'
                : 'Gagal kirim template WA: '.$hasil['error'],
        ]);
    }

    protected function maskNomor(string $nomor): string
    {
        $digits = preg_replace('/\D/', '', $nomor) ?: '';

        return strlen($digits) > 6
            ? substr($digits, 0, 4).'••••'.substr($digits, -4)
            : ($digits !== '' ? '••••'.$digits : '-');
    }

    public function simpanIntegrasi(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi integrasi gateway.')) {
            return;
        }

        $this->validate([
            'integrasiForm.wa_provider' => 'required|in:fonnte,wablas,custom,openwa',
            'integrasiForm.wa_url' => 'required|url:http,https',
            'integrasiForm.wa_token' => 'nullable|string|max:255',
            'integrasiForm.wa_device_id' => 'nullable|string|max:100',
            'integrasiForm.wa_session' => 'nullable|required_if:integrasiForm.wa_provider,openwa|string|max:100',
            'integrasiForm.duitku_mode' => 'required|in:sandbox,production',
            'integrasiForm.duitku_merchant_code' => 'nullable|string|max:100',
            'integrasiForm.duitku_api_key' => 'nullable|string|max:255',
            'integrasiForm.duitku_merchant_key' => 'nullable|string|max:255',
            'integrasiForm.duitku_expiry_period' => 'required|integer|min:15|max:10080',
            'integrasiForm.duitku_logo' => 'nullable|string|max:255',
            'duitkuLogoFile' => 'nullable|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'integrasiForm.biteship_api_key' => 'nullable|string|max:255',

            // Asymmetric Hybrid Sync — nilai ini jadi sumber runtime (lihat
            // SyncServiceProvider::applyDatabaseConfig), jadi divalidasi di sini.
            'integrasiForm.sync_enabled' => 'required|boolean',
            'integrasiForm.sync_node_role' => 'required|in:primary_store,cloud_storefront',
            'integrasiForm.sync_node_id' => 'required|string|max:64',
            'integrasiForm.sync_remote_url' => 'nullable|url|max:2048',
            'integrasiForm.sync_api_secret' => 'nullable|string|max:512',
            'integrasiForm.sync_pull_interval_seconds' => 'required|integer|min:5|max:3600',
            'integrasiForm.sync_bidirectional_tables' => 'nullable|array',
            'integrasiForm.sync_bidirectional_tables.*' => 'string|max:64',
            'integrasiForm.image_host_enabled' => 'required|boolean',
            'integrasiForm.image_host_url' => 'nullable|url|max:2048',
            'integrasiForm.image_host_token' => 'nullable|string|max:512',
            'integrasiForm.image_scan_interval_minutes' => 'required|integer|min:1|max:1440',
        ]);

        // String kosong pada URL/secret dibiarkan sebagai null agar aturan
        // `nullable` di atas lolos; penyimpanan tetap menulis ''.
        $this->integrasiForm['sync_remote_url'] = trim((string) ($this->integrasiForm['sync_remote_url'] ?? '')) ?: null;
        $this->integrasiForm['sync_api_secret'] = trim((string) ($this->integrasiForm['sync_api_secret'] ?? '')) ?: null;

        $config = app(KonfigurasiService::class);

        // 1. Template WA divalidasi & disimpan lebih dulu agar flag legacy
        //    `auto_notif_*` disinkronkan dari grup template yang efektif.
        $hasilTemplate = app(WaTemplateService::class)->save($this->waTemplateForm);
        $this->waTemplateErrors = $hasilTemplate['errors'];
        $this->waTemplateForm = $hasilTemplate['config'];
        if (! $hasilTemplate['ok']) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Template WA belum valid. Periksa panel Template WA sebelum menyimpan.',
            ]);

            return;
        }
        $this->previewWaTemplate($this->waTemplatePreviewEvent);

        // 1b. WhatsApp Config — toggle lama mengikuti grup template baru.
        $grupTransaksiAktif = (bool) ($this->waTemplateForm['groups']['transaksi']['enabled'] ?? true);
        $grupServisAktif = (bool) ($this->waTemplateForm['groups']['servis_pelanggan']['enabled'] ?? true)
            || (bool) ($this->waTemplateForm['groups']['servis_internal']['enabled'] ?? true);
        $this->integrasiForm['wa_auto_notif_transaksi'] = $grupTransaksiAktif;
        $this->integrasiForm['wa_auto_notif_servis'] = $grupServisAktif;

        $this->persistWaGatewayConfig(
            token: $this->resolveWaToken(),
            autoTransaksi: $grupTransaksiAktif,
            autoServis: $grupServisAktif,
        );

        // 2. Duitku Config
        $logoPath = (string) ($this->integrasiForm['duitku_logo'] ?? '');

        if ($this->duitkuLogoFile) {
            $logoPath = $this->duitkuLogoFile->store('duitku-logo', 'public');
            $this->duitkuLogoFile = null;
        }

        if ($this->hapusDuitkuLogo) {
            $logoPath = '';
            $this->hapusDuitkuLogo = false;
        }

        $this->integrasiForm['duitku_logo'] = $logoPath;

        $config->set('duitku_gateway_config', [
            'mode' => $this->integrasiForm['duitku_mode'],
            'merchant_code' => $this->integrasiForm['duitku_merchant_code'],
            'api_key' => $this->integrasiForm['duitku_api_key'],
            'merchant_key' => $this->integrasiForm['duitku_merchant_key'],
            'expiry_period' => (int) $this->integrasiForm['duitku_expiry_period'],
            'logo' => $logoPath,
        ], 'Konfigurasi Payment Gateway Duitku');

        // 3. Biteship Config
        $config->set('biteship_gateway_config', [
            'api_key' => $this->integrasiForm['biteship_api_key'],
            'origin_type' => $this->integrasiForm['biteship_origin_type'],
        ], 'Konfigurasi Ekspedisi Biteship');

        // 4. Pembayaran MP Toko (sinkron ke KonfigurasiService + WebKonsumenService)
        $duitkuEnabled = (bool) ($this->integrasiForm['payment_mp_duitku_enabled'] ?? true);
        $qrisTokoEnabled = (bool) ($this->integrasiForm['payment_mp_qris_toko_enabled'] ?? true);
        $config->set('payment_mp_duitku_enabled', $duitkuEnabled, 'Aktivasi Gateway Duitku MP');
        $config->set('payment_mp_qris_toko_enabled', $qrisTokoEnabled, 'Aktivasi QRIS Dinamis Toko MP');
        app(WebKonsumenService::class)->saveSettings([
            'payment_mp_duitku_enabled' => $duitkuEnabled,
            'payment_mp_qris_toko_enabled' => $qrisTokoEnabled,
        ], auth()->id());

        // 5. Asymmetric Hybrid Sync
        $syncEnabled = (bool) ($this->integrasiForm['sync_enabled'] ?? false);
        $syncRole = (string) ($this->integrasiForm['sync_node_role'] ?? 'primary_store');
        $syncNodeId = (string) ($this->integrasiForm['sync_node_id'] ?? 'STORE-01');
        $syncRemoteUrl = trim((string) ($this->integrasiForm['sync_remote_url'] ?? ''));
        $syncPullInterval = max(5, (int) ($this->integrasiForm['sync_pull_interval_seconds'] ?? 30));
        $syncBidirectionalTables = array_values(array_unique(array_filter(array_map(
            'strval',
            (array) ($this->integrasiForm['sync_bidirectional_tables'] ?? [])
        ))));

        $rawSyncInput = trim((string) ($this->integrasiForm['sync_api_secret'] ?? ''));
        $existingSync = $config->get('hybrid_sync_config');
        $dbSecretPlain = $this->decryptStoredSyncSecret(is_array($existingSync) ? ($existingSync['api_secret'] ?? '') : '');

        $secretToStore = ($rawSyncInput !== '' && $rawSyncInput !== '••••••••')
            ? $rawSyncInput
            : $dbSecretPlain;

        $config->set('hybrid_sync_config', [
            'enabled' => $syncEnabled,
            'node_role' => $syncRole,
            'node_id' => $syncNodeId,
            'remote_url' => $syncRemoteUrl,
            'api_secret' => $secretToStore !== '' ? Crypt::encryptString($secretToStore) : '',
            'pull_interval_seconds' => $syncPullInterval,
            'bidirectional_tables' => $syncBidirectionalTables,
        ], 'Konfigurasi Asymmetric Hybrid Sync');

        // Tabel yang baru dicentang mungkin sudah punya baris lama yang tidak
        // pernah lewat observer. Backfill otomatis agar tidak ada data yang
        // tertinggal di client saja (kasus retur sebelum tabel diaktifkan).
        $previousTables = is_array($existingSync['bidirectional_tables'] ?? null)
            ? array_map('strval', $existingSync['bidirectional_tables'])
            : [];
        $newlyEnabled = array_values(array_diff($syncBidirectionalTables, $previousTables));
        if ($newlyEnabled !== [] && $syncEnabled && $syncRole === 'primary_store' && $syncRemoteUrl !== '') {
            SyncBackfillTablesJob::dispatch($newlyEnabled);
        }

        // 6. Host gambar khusus (img.uteparts.id)
        $imageEnabled = (bool) ($this->integrasiForm['image_host_enabled'] ?? false);
        $imageUrl = trim((string) ($this->integrasiForm['image_host_url'] ?? ''));
        $imageTokenInput = trim((string) ($this->integrasiForm['image_host_token'] ?? ''));
        $savedImage = is_array($config->get('image_host_config')) ? $config->get('image_host_config') : [];
        $imageToken = ($imageTokenInput !== '' && $imageTokenInput !== '••••••••')
            ? $imageTokenInput
            : (string) ($savedImage['token'] ?? config('imagehost.token', ''));
        $config->set('image_host_config', [
            'enabled' => $imageEnabled,
            'url' => $imageUrl,
            'token' => $imageToken,
            'scan_interval_minutes' => max(1, (int) ($this->integrasiForm['image_scan_interval_minutes'] ?? 20)),
        ], 'Konfigurasi Host Gambar Produk');
        $this->integrasiForm['image_host_token'] = '';
        $this->imageHostTokenConfigured = $imageToken !== '';

        $effectiveSecret = $secretToStore !== '' ? $secretToStore : trim((string) config('sync.api_secret', ''));

        config([
            'sync.enabled' => $syncEnabled,
            'sync.node_role' => in_array($syncRole, ['primary_store', 'cloud_storefront'], true) ? $syncRole : 'primary_store',
            'sync.node_id' => $syncNodeId,
            'sync.pull_interval_seconds' => $syncPullInterval,
            'sync.bidirectional_tables' => $syncBidirectionalTables,
        ]);
        if ($syncRemoteUrl !== '') {
            config(['sync.remote_url' => $syncRemoteUrl]);
        }
        if ($effectiveSecret !== '') {
            config(['sync.api_secret' => $effectiveSecret]);
        }

        SyncServiceProvider::markRuntimeConfigUpdated();

        $this->integrasiForm['sync_api_secret'] = '';
        $this->syncSecretRevealed = false;
        $this->syncSecretConfigured = $effectiveSecret !== '';
        Cache::forget('hybrid_sync:remote_reachable');
        $this->refreshSyncStatus();

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Pengaturan integrasi gateway eksternal diperbarui (WA: {$this->integrasiForm['wa_provider']}, Duitku: {$this->integrasiForm['duitku_mode']})"
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Konfigurasi integrasi gateway (WhatsApp, Duitku, Biteship) berhasil disimpan.',
        ]);
    }

    public function updatedIntegrasiForm(mixed $value, string $key): void
    {
        if (! in_array($key, ['payment_mp_duitku_enabled', 'payment_mp_qris_toko_enabled'], true)) {
            return;
        }

        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah saluran pembayaran marketplace.')) {
            $this->loadIntegrasiConfig();

            return;
        }

        $duitkuEnabled = (bool) ($this->integrasiForm['payment_mp_duitku_enabled'] ?? false);
        $qrisTokoEnabled = (bool) ($this->integrasiForm['payment_mp_qris_toko_enabled'] ?? false);

        $config = app(KonfigurasiService::class);
        $config->set('payment_mp_duitku_enabled', $duitkuEnabled, 'Aktivasi Gateway Duitku MP');
        $config->set('payment_mp_qris_toko_enabled', $qrisTokoEnabled, 'Aktivasi QRIS Dinamis Toko MP');

        app(WebKonsumenService::class)->saveSettings([
            'payment_mp_duitku_enabled' => $duitkuEnabled,
            'payment_mp_qris_toko_enabled' => $qrisTokoEnabled,
        ], auth()->id());

        $label = $key === 'payment_mp_duitku_enabled'
            ? ('Gateway Duitku '.($duitkuEnabled ? 'diaktifkan' : 'dinonaktifkan'))
            : ('QRIS Dinamis Toko '.($qrisTokoEnabled ? 'diaktifkan' : 'dinonaktifkan'));

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => $label.' dan disinkronkan ke Web Konsumen.',
        ]);
    }

    public function testKoneksiDuitku(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin menguji koneksi gateway Duitku.')) {
            return;
        }

        $hasil = app(DuitkuService::class)->testConnection(
            (string) ($this->integrasiForm['duitku_mode'] ?? 'sandbox'),
            (string) ($this->integrasiForm['duitku_merchant_code'] ?? ''),
            (string) ($this->integrasiForm['duitku_api_key'] ?? ''),
            (string) ($this->integrasiForm['duitku_merchant_key'] ?? '')
        );

        $this->duitkuTestStatus = $hasil['ok'] ? 'success' : 'error';
        $this->duitkuTestMessage = $hasil['message'];

        $this->dispatch('alert', [
            'type' => $hasil['ok'] ? 'success' : 'error',
            'message' => $hasil['message'],
        ]);
    }

    public function testKirimWa(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin menguji gateway WhatsApp.')) {
            return;
        }

        $token = $this->resolveWaToken();
        if ($token === '') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Token / API Key WhatsApp wajib diisi sebelum melakukan tes.',
            ]);

            return;
        }

        $this->validate([
            'integrasiForm.wa_url' => 'required|url:http,https',
            'integrasiForm.wa_test_number' => 'required|string|min:9|max:20',
            'integrasiForm.wa_session' => 'nullable|required_if:integrasiForm.wa_provider,openwa|string|max:100',
        ], [
            'integrasiForm.wa_test_number.required' => 'Nomor WhatsApp tujuan tes wajib diisi.',
            'integrasiForm.wa_session.required_if' => 'ID Sesi OpenWA wajib diisi atau jalankan Setup Otomatis.',
        ]);

        $namaUji = trim((string) ($this->integrasiForm['wa_test_name'] ?? ''));
        $sapaan = $namaUji !== '' ? "Halo {$namaUji},\n\n" : '';
        $pesan = '🔔 *Uji Coba WhatsApp Gateway '.config('app.name', 'Bremspace')." ERP*\n\n{$sapaan}Koneksi WhatsApp Gateway berhasil terhubung dengan sistem.\n\n📅 Waktu: ".now()->format('d M Y H:i:s')."\n👤 Diuji oleh: ".auth()->user()->name."\n\n_Pesan ini dikirim otomatis oleh sistem._";

        $hasil = app(WhatsAppGatewayService::class)->kirimDenganConfig([
            'provider' => $this->integrasiForm['wa_provider'],
            'url' => $this->integrasiForm['wa_url'],
            'token' => $token,
            'session' => $this->integrasiForm['wa_session'],
            'timeout' => (int) config('services.openwa.timeout', 20),
        ], $this->integrasiForm['wa_test_number'], $pesan);

        NotifikasiKeluar::create([
            'tipe' => 'wa',
            'kategori' => 'sistem',
            'tujuan' => $hasil['chat_id'] ?: $this->integrasiForm['wa_test_number'],
            'judul' => 'Uji Coba WA Gateway',
            'konten' => $pesan,
            'payload' => [
                'wa_test' => true,
                'provider' => $this->integrasiForm['wa_provider'],
                'nama_penerima' => $namaUji !== '' ? $namaUji : (auth()->user()->name ?? 'Admin'),
            ],
            'status' => $hasil['ok'] ? 'terkirim' : 'gagal',
            'error' => $hasil['ok'] ? null : $hasil['error'],
            'user_id' => auth()->id(),
            'cabang_id' => session('cabang_id'),
        ]);

        if ($hasil['ok']) {
            $this->waTestStatus = 'success';
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => 'Pesan tes WhatsApp berhasil dikirim ke '.$this->maskNomor((string) $this->integrasiForm['wa_test_number']).'!',
            ]);
        } else {
            $this->waTestStatus = 'error';
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal kirim WA: '.$hasil['error'],
            ]);
        }

        $this->refreshWaRecentLogs();
    }

    private function formatOpenWaAuthError(string $key, string $err): string
    {
        if (! str_contains($err, '401') && ! str_contains($err, '403')) {
            return $err;
        }

        $preview = WhatsAppGatewayService::maskKredensial($key).' · '.strlen($key).' karakter';

        return $err.' Key diterima: '.$preview.'. Jalankan: docker exec openwa-api cat /app/data/.api-key; echo ""';
    }

    private function sanitizeApiKey(string $raw): string
    {
        $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00A0}]/u', '', $raw) ?? $raw;
        $clean = trim($clean, " \t\n\r\0\x0B\"'`");
        $clean = preg_replace('/^(?:x-api-key\s*:\s*|bearer\s+)/i', '', $clean) ?? $clean;
        $clean = trim($clean, " \t\n\r\0\x0B\"'`");

        // Tangani copy-paste terminal mobile yang terpotong baris (\n/spasi) atau menempel prompt shell.
        $compact = preg_replace('/\s+/', '', $clean) ?? $clean;
        if (preg_match('/(owa_k\d+_[a-f0-9]{64})/i', $compact, $m) === 1) {
            return strtolower($m[1]);
        }

        return $clean;
    }

    /**
     * Resolve effective WA token: explicit form input overrides stored config for the active provider.
     */
    private function resolveWaToken(): string
    {
        $formToken = $this->sanitizeApiKey((string) ($this->integrasiForm['wa_token'] ?? ''));
        if ($formToken !== '') {
            return $formToken;
        }

        $activeProvider = (string) ($this->integrasiForm['wa_provider'] ?? 'fonnte');
        $saved = app(KonfigurasiService::class)->get('wa_gateway_config');
        if (is_array($saved) && ($saved['provider'] ?? '') === $activeProvider && filled($saved['token'] ?? null)) {
            try {
                return Crypt::decryptString((string) $saved['token']);
            } catch (DecryptException) {
                return (string) $saved['token'];
            }
        }

        if ($activeProvider === WhatsAppGatewayService::PROVIDER_OPENWA) {
            return (string) config('services.openwa.api_key', '');
        }

        return '';
    }

    /**
     * Simpan konfigurasi WA gateway dengan token terenkripsi dan clear input sensitif dari state UI.
     */
    private function persistWaGatewayConfig(string $token, bool $autoTransaksi, bool $autoServis): void
    {
        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        if (($this->integrasiForm['wa_provider'] ?? '') === WhatsAppGatewayService::PROVIDER_OPENWA && $url !== '') {
            $url = WhatsAppGatewayService::normalizeOpenWaUrl($url);
            $this->integrasiForm['wa_url'] = $url;
        }

        app(KonfigurasiService::class)->set('wa_gateway_config', [
            'provider' => $this->integrasiForm['wa_provider'],
            'url' => $url,
            'token' => $token !== '' ? Crypt::encryptString($token) : '',
            'device_id' => $this->integrasiForm['wa_device_id'],
            'session' => $this->integrasiForm['wa_session'],
            'auto_notif_transaksi' => $autoTransaksi,
            'auto_notif_servis' => $autoServis,
            'wa_test_name' => (string) ($this->integrasiForm['wa_test_name'] ?? ''),
            'wa_test_number' => (string) ($this->integrasiForm['wa_test_number'] ?? ''),
            'mode' => $this->waMode,
            'servers' => $this->normalizeWaServersForSave(),
        ], 'Konfigurasi WhatsApp Gateway');

        $this->integrasiForm['wa_token'] = '';
        $this->waTokenConfigured = $token !== '';
        $this->waTokenRevealed = false;
        $this->waRevealPassword = '';
        $this->waServerRevealIndex = null;
        $this->waServerRevealPassword = '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeWaServersForSave(): array
    {
        $oldServers = $this->savedWaServers();
        $servers = [];
        foreach ($this->waServers as $index => $server) {
            if (! is_array($server)) {
                continue;
            }
            $servers[] = $this->normalizeWaServer($server, $index, $oldServers);
        }

        return $servers;
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private function savedWaServers()
    {
        $existing = app(KonfigurasiService::class)->get('wa_gateway_config');

        return is_array($existing) && is_array($existing['servers'] ?? null)
            ? collect($existing['servers'])->keyBy('id')
            : collect();
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $oldServers
     * @return array<string, mixed>
     */
    private function normalizeWaServer(array $server, int $index, $oldServers): array
    {
        $id = trim((string) ($server['id'] ?? '')) ?: ('server-'.($index + 1));
        $token = trim((string) ($server['token'] ?? ''));
        if ($token === '' && ($server['token_tersimpan'] ?? false)) {
            $token = (string) ($oldServers->get($id)['token'] ?? '');
        }
        if ($token !== '') {
            try {
                Crypt::decryptString($token);
            } catch (DecryptException) {
                $token = Crypt::encryptString($token);
            }
        }

        $sessions = [];
        foreach (($server['sessions'] ?? []) as $session) {
            if (! is_array($session)) {
                continue;
            }
            $sessionId = trim((string) ($session['id'] ?? ''));
            if ($sessionId === '') {
                continue;
            }
            $sessions[] = [
                'id' => $sessionId,
                'label' => (string) ($session['label'] ?? $sessionId),
                'enabled' => (bool) ($session['enabled'] ?? false),
                'status' => (string) ($session['status'] ?? ''),
                'phone' => (string) ($session['phone'] ?? ''),
                'priority' => (int) ($session['priority'] ?? 1),
            ];
        }

        return [
            'id' => $id,
            'label' => trim((string) ($server['label'] ?? '')) ?: ('Server '.($index + 1)),
            'url' => WhatsAppGatewayService::normalizeOpenWaUrl((string) ($server['url'] ?? '')),
            'token' => $token,
            'enabled' => (bool) ($server['enabled'] ?? true),
            'priority' => (int) ($server['priority'] ?? 1),
            'sessions' => $sessions,
        ];
    }

    /** Simpan SATU server saja, tanpa perlu menekan Simpan Pengaturan global. */
    public function toggleWaAdvanced(): void
    {
        $this->waAdvancedOpen = ! $this->waAdvancedOpen;
    }

    /** Tulis seluruh daftar server (dipakai toggle aktif & hapus) agar langsung tersimpan. */
    private function persistWaServers(): void
    {
        $config = app(KonfigurasiService::class);
        $saved = $config->get('wa_gateway_config');
        $saved = is_array($saved) ? $saved : [];
        $saved['servers'] = $this->normalizeWaServersForSave();
        $saved['mode'] = $this->waMode;
        $config->set('wa_gateway_config', $saved, 'Konfigurasi WhatsApp Gateway');

        // Token plaintext tidak boleh tertinggal di state publik Livewire.
        foreach ($this->waServers as $i => $server) {
            if ((string) ($server['token'] ?? '') !== '') {
                $this->waServers[$i]['token'] = '';
                $this->waServers[$i]['token_tersimpan'] = true;
            }
        }
    }

    /** Checklist server: klik sekali, status aktif/nonaktif langsung tersimpan. */
    public function toggleWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah server WhatsApp.')
            || ! isset($this->waServers[$index])) {
            return;
        }

        if (trim((string) ($this->waServers[$index]['url'] ?? '')) === '') {
            $this->waGatewayMessage = 'Isi URL server terlebih dahulu sebelum mengaktifkannya.';

            return;
        }

        $this->waServers[$index]['enabled'] = ! (bool) ($this->waServers[$index]['enabled'] ?? false);
        $this->persistWaServers();

        $label = (string) ($this->waServers[$index]['label'] ?? ('Server '.($index + 1)));
        $this->waGatewayMessage = $this->waServers[$index]['enabled']
            ? "Server {$label} AKTIF — sekarang dipakai untuk mengirim WA."
            : "Server {$label} NONAKTIF — tidak dipakai untuk mengirim WA.";
        $this->dispatch('alert', ['type' => 'success', 'message' => $this->waGatewayMessage]);
        $this->refreshWaRingkasan();
    }

    public function simpanWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage') || ! isset($this->waServers[$index]) || ! is_array($this->waServers[$index])) {
            return;
        }

        $server = $this->waServers[$index];
        if (trim((string) ($server['url'] ?? '')) === '') {
            $this->addError('waServerUrl.'.$index, 'URL server wajib diisi.');

            return;
        }
        if (trim((string) ($server['token'] ?? '')) === '' && ! ($server['token_tersimpan'] ?? false)) {
            $this->addError('waServerToken.'.$index, 'API key server wajib diisi.');

            return;
        }

        $config = app(KonfigurasiService::class);
        $saved = $config->get('wa_gateway_config');
        $saved = is_array($saved) ? $saved : [];
        $servers = is_array($saved['servers'] ?? null) ? $saved['servers'] : [];
        $normalized = $this->normalizeWaServer($server, $index, $this->savedWaServers());

        $ditemukan = false;
        foreach ($servers as $key => $item) {
            if (is_array($item) && (string) ($item['id'] ?? '') === $normalized['id']) {
                $servers[$key] = $normalized;
                $ditemukan = true;

                break;
            }
        }
        if (! $ditemukan) {
            $servers[] = $normalized;
        }

        $saved['servers'] = array_values($servers);
        $saved['mode'] = $this->waMode;
        $config->set('wa_gateway_config', $saved, 'Konfigurasi WhatsApp Gateway');

        $this->waServers[$index]['token'] = '';
        $this->waServers[$index]['token_tersimpan'] = true;
        if ($this->waServerRevealIndex === $index) {
            $this->hideWaServerKey();
        }
        $this->resetErrorBag();
        $this->waGatewayMessage = 'Server '.$normalized['label'].' tersimpan. Token terenkripsi dan langsung dipakai pengiriman.';
        $this->refreshWaRingkasan();
    }

    public function tambahWaServer(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }
        $this->waServers[] = [
            'id' => 'server-'.(count($this->waServers) + 1),
            'label' => '',
            'url' => 'http://127.0.0.1:2785/api',
            'token' => '',
            'enabled' => true,
            'priority' => count($this->waServers) + 1,
            'sessions' => [],
        ];
        $this->refreshWaRingkasan();
    }

    public function hapusWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }
        unset($this->waServers[$index]);
        $this->waServers = array_values($this->waServers);
        if ($this->waServerRevealIndex === $index) {
            $this->hideWaServerKey();
        } elseif ($this->waServerRevealIndex !== null && $this->waServerRevealIndex > $index) {
            $this->waServerRevealIndex--;
        }
        $this->persistWaServers();
        $this->waGatewayMessage = 'Server dihapus dari daftar.';
        $this->dispatch('alert', ['type' => 'success', 'message' => $this->waGatewayMessage]);
        $this->refreshWaRingkasan();
    }

    /** Ambil daftar sesi dari server OpenWA tersebut (boleh VPS lain). */
    public function muatSesiWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage') || ! isset($this->waServers[$index])) {
            return;
        }

        $url = (string) ($this->waServers[$index]['url'] ?? '');
        $token = $this->waServerToken($index);
        if ($url === '' || $token === '') {
            $this->waGatewayMessage = 'URL dan API key server wajib diisi sebelum memuat sesi.';

            return;
        }

        $result = app(OpenWaManagerService::class)->listSessions($url, $token);
        if (! $result['ok']) {
            $this->waGatewayMessage = 'Gagal memuat sesi: '.(string) $result['error'];

            return;
        }

        $id = (string) ($this->waServers[$index]['id'] ?? 'server-'.($index + 1));
        $existing = collect($this->waServers[$index]['sessions'] ?? [])->keyBy('id');
        $sessions = [];
        foreach ($result['data'] as $session) {
            $sid = (string) ($session['id'] ?? '');
            if ($sid === '') {
                continue;
            }
            $old = $existing->get($sid) ?? [];
            $sessions[] = [
                'id' => $sid,
                'label' => (string) ($session['name'] ?? $sid),
                'enabled' => (bool) ($old['enabled'] ?? false),
                'status' => (string) ($session['status'] ?? ''),
                'phone' => (string) ($session['phone'] ?? ''),
                'priority' => (int) ($old['priority'] ?? 1),
            ];
        }
        $this->waServers[$index]['sessions'] = $sessions;
        $this->waDiscoveredSessions[$id] = $result['data'];
        $this->waGatewayMessage = count($sessions).' sesi ditemukan di server ini. Centang sesi yang akan dipakai.';
    }

    public function cekWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage') || ! isset($this->waServers[$index])) {
            return;
        }
        $id = (string) ($this->waServers[$index]['id'] ?? 'server-'.($index + 1));
        $result = app(OpenWaManagerService::class)->health((string) ($this->waServers[$index]['url'] ?? ''));
        $this->waServerStatus[$id] = [
            'ok' => $result['ok'],
            'error' => $result['ok'] ? '' : (string) $result['error'],
        ];
        $this->waGatewayMessage = $result['ok']
            ? 'Server '.$id.' sehat.'
            : 'Server '.$id.': '.(string) $result['error'];
        $this->refreshWaRingkasan();
    }

    public function revealWaServerKey(int $index): void
    {
        if (! $this->boleh('pengaturan.manage') || ! isset($this->waServers[$index])) {
            return;
        }
        $password = trim($this->waServerRevealPassword);
        if ($password === '') {
            $this->addError('waServerRevealPassword', 'Password akun wajib diisi.');

            return;
        }
        $user = Auth::user();
        if (! $user || ! Hash::check($password, (string) $user->password)) {
            $this->addError('waServerRevealPassword', 'Password salah.');

            return;
        }
        $token = $this->waServerToken($index);
        if ($token === '') {
            $this->addError('waServerRevealPassword', 'API key server belum tersimpan.');

            return;
        }
        $this->waServers[$index]['token'] = $token;
        $this->waServers[$index]['token_tersimpan'] = true;
        $this->waServerRevealIndex = $index;
        $this->waServerRevealPassword = '';
        $this->resetErrorBag('waServerRevealPassword');
        app(AuditService::class)->catat('Integrasi', 'view', null, 'API key server WhatsApp ditampilkan setelah verifikasi password');
    }

    public function hideWaServerKey(): void
    {
        if ($this->waServerRevealIndex !== null && isset($this->waServers[$this->waServerRevealIndex])) {
            $this->waServers[$this->waServerRevealIndex]['token'] = '';
            $this->waServers[$this->waServerRevealIndex]['token_tersimpan'] = true;
        }
        $this->waServerRevealIndex = null;
        $this->waServerRevealPassword = '';
        $this->resetErrorBag('waServerRevealPassword');
    }

    private function waServerToken(int $index): string
    {
        $raw = trim((string) ($this->waServers[$index]['token'] ?? ''));
        if ($raw !== '') {
            try {
                return Crypt::decryptString($raw);
            } catch (DecryptException) {
                return $raw;
            }
        }
        if ($this->waServers[$index]['token_tersimpan'] ?? false) {
            $id = (string) ($this->waServers[$index]['id'] ?? '');
            $saved = app(KonfigurasiService::class)->get('wa_gateway_config');
            foreach (is_array($saved['servers'] ?? null) ? $saved['servers'] : [] as $server) {
                if (is_array($server) && (string) ($server['id'] ?? '') === $id) {
                    try {
                        return Crypt::decryptString((string) ($server['token'] ?? ''));
                    } catch (DecryptException) {
                        return (string) ($server['token'] ?? '');
                    }
                }
            }
        }

        return '';
    }

    public function ujiWaServer(int $index): void
    {
        if (! $this->boleh('pengaturan.manage') || ! isset($this->waServers[$index])) {
            return;
        }
        $token = $this->waServerToken($index);
        $sessions = $this->waServers[$index]['sessions'] ?? [];
        $session = collect($sessions)->first(fn ($s) => is_array($s) && ($s['enabled'] ?? false));
        $sessionId = (string) ($session['id'] ?? '');
        if ($token === '' || $sessionId === '') {
            $this->waGatewayMessage = 'API key dan minimal satu sesi aktif wajib diisi untuk uji kirim.';

            return;
        }
        $tujuan = WhatsAppGatewayService::nomorInternasional($this->integrasiForm['wa_test_number'] ?? null);
        if ($tujuan === null) {
            $this->waGatewayMessage = 'Nomor WhatsApp tujuan tes tidak valid.';

            return;
        }
        $labelServer = (string) ($this->waServers[$index]['label'] ?? 'server');
        $namaUji = trim((string) ($this->integrasiForm['wa_test_name'] ?? ''));
        $sapaan = $namaUji !== '' ? "Halo {$namaUji},\n\n" : '';
        $pesan = '🔔 *Uji gateway '.config('app.name')." — {$labelServer}*\n\n{$sapaan}Pesan uji dari server {$labelServer} berhasil diproses.\n\n📅 ".now()->format('d M Y H:i:s');

        $hasil = app(WhatsAppGatewayService::class)->kirimDenganConfig([
            'provider' => WhatsAppGatewayService::PROVIDER_OPENWA,
            'url' => (string) $this->waServers[$index]['url'],
            'token' => $token,
            'session' => $sessionId,
        ], $tujuan, $pesan);

        NotifikasiKeluar::create([
            'tipe' => 'wa',
            'kategori' => 'sistem',
            'tujuan' => $tujuan,
            'judul' => 'Uji Server: '.$labelServer,
            'konten' => $pesan,
            'payload' => [
                'wa_test' => true,
                'server_id' => (string) ($this->waServers[$index]['id'] ?? ''),
                'nama_penerima' => $namaUji !== '' ? $namaUji : (auth()->user()->name ?? 'Admin'),
            ],
            'status' => $hasil['ok'] ? 'terkirim' : 'gagal',
            'error' => $hasil['ok'] ? null : $hasil['error'],
            'user_id' => auth()->id(),
        ]);

        $this->waGatewayMessage = $hasil['ok']
            ? 'Uji kirim berhasil ke '.$this->maskNomor($tujuan).' lewat '.$labelServer.'.'
            : 'Uji kirim gagal: '.(string) $hasil['error'];
        $this->dispatch('alert', [
            'type' => $hasil['ok'] ? 'success' : 'error',
            'message' => $this->waGatewayMessage,
        ]);
        $this->refreshWaRecentLogs();
        $this->refreshWaRingkasan();
    }

    // ── OpenWA Management Methods ───────────────────────────────────────

    public function cekHealthOpenWa(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        if (blank($url)) {
            $this->openwaHealth = 'offline';
            $this->dispatch('alert', ['type' => 'error', 'message' => 'URL OpenWA belum diisi.']);

            return;
        }

        $result = app(OpenWaManagerService::class)->health($url);
        $this->openwaHealth = $result['ok'] ? 'online' : 'offline';

        $this->dispatch('alert', [
            'type' => $result['ok'] ? 'success' : 'error',
            'message' => $result['ok'] ? 'OpenWA online dan siap menerima koneksi.' : ('OpenWA: '.$result['error']),
        ]);
    }

    public function muatSesiOpenWa(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $key = $this->sanitizeApiKey($this->openwaAdminKey) ?: $this->resolveWaToken();

        if (blank($url) || blank($key)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Isi URL OpenWA dan Admin/Operator Key terlebih dahulu.']);

            return;
        }

        $list = app(OpenWaManagerService::class)->listSessions($url, $key);
        if (! $list['ok']) {
            $err = (string) $list['error'];
            $this->openwaHealth = (str_contains($err, '401') || str_contains($err, '403')) ? 'online' : 'offline';
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal memuat daftar sesi: '.$this->formatOpenWaAuthError($key, $err)]);

            return;
        }

        $this->openwaHealth = 'online';
        $this->openwaSessions = $list['data'];

        if ($this->openwaSessions !== [] && blank($this->integrasiForm['wa_session'] ?? '')) {
            $firstId = (string) ($this->openwaSessions[0]['id'] ?? '');
            if ($firstId !== '') {
                $this->integrasiForm['wa_session'] = $firstId;
                $this->openwaSessionStatus = $this->openwaSessions[0];
            }
        }

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => count($this->openwaSessions).' sesi OpenWA ditemukan.',
        ]);
    }

    public function pilihSesiOpenWa(string $sessionId): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $this->integrasiForm['wa_session'] = trim($sessionId);
        $this->openwaQrData = '';
        $this->openwaPairingCode = '';
        $this->refreshOpenWaSessionStatus();
    }

    public function startSesiOpenWa(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $sessionId = trim((string) ($this->integrasiForm['wa_session'] ?? ''));
        $key = $this->sanitizeApiKey($this->openwaAdminKey) ?: $this->resolveWaToken();

        if (blank($url) || blank($sessionId) || blank($key)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'URL, ID Sesi OpenWA, dan Token/Key wajib terisi.']);

            return;
        }

        $result = app(OpenWaManagerService::class)->startSession($url, $key, $sessionId);
        if (! $result['ok']) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal memulai sesi: '.$result['error']]);

            return;
        }

        $this->refreshOpenWaSessionStatus();
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Sesi OpenWA sedang dimulai. Tunggu status qr_ready lalu muat QR Code.',
        ]);
    }

    public function setupOpenWaOtomatis(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $adminKey = $this->sanitizeApiKey($this->openwaAdminKey);
        if (blank($url) || blank($adminKey)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'URL OpenWA dan Master Admin Key wajib diisi.']);

            return;
        }

        $manager = app(OpenWaManagerService::class);

        $health = $manager->health($url);
        if (! $health['ok']) {
            $this->openwaHealth = 'offline';
            $this->dispatch('alert', ['type' => 'error', 'message' => $health['error']]);

            return;
        }
        $this->openwaHealth = 'online';

        // 1. Cari sesi yang sudah ada atau buat sesi baru
        $list = $manager->listSessions($url, $adminKey);
        if (! $list['ok']) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal memeriksa sesi OpenWA: '.$this->formatOpenWaAuthError($adminKey, (string) $list['error']),
            ]);

            return;
        }

        $sessions = $list['data'];
        $this->openwaSessions = $sessions;
        $requestedIdOrName = trim((string) ($this->integrasiForm['wa_session'] ?? ''));
        $session = null;
        if ($requestedIdOrName !== '') {
            foreach ($sessions as $item) {
                if (($item['id'] ?? '') === $requestedIdOrName || ($item['name'] ?? '') === $requestedIdOrName) {
                    $session = $item;
                    break;
                }
            }
        }
        $session = $session ?: ($sessions[0] ?? null);

        if (! $session) {
            $name = trim($this->openwaSessionName) ?: ('erp-'.now()->format('ymd'));
            $create = $manager->createSession($url, $adminKey, $name);
            if (! $create['ok'] || ! is_array($create['data'])) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal membuat sesi OpenWA: '.($create['error'] ?? 'respons kosong')]);

                return;
            }
            $session = $create['data'];
            $this->openwaSessions[] = $session;
        }

        $sessionId = (string) ($session['id'] ?? '');
        if ($sessionId === '') {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'OpenWA tidak mengembalikan UUID sesi.']);

            return;
        }

        // 2. Pastikan engine sesi berjalan (hindari restart bila sudah ready)
        if (! OpenWaManagerService::isReadyStatus($session['status'] ?? null)) {
            $manager->startSession($url, $adminKey, $sessionId);
        }

        // 3. Cetak API Key khusus OPERATOR (session-scoped)
        $opKey = $manager->createOperatorKey($url, $adminKey, $sessionId);
        if (! $opKey['ok'] || blank($opKey['data']['apiKey'] ?? null)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal membuat API key operator: '.($opKey['error'] ?? 'kosong')]);

            return;
        }

        $operatorToken = (string) $opKey['data']['apiKey'];

        // 4. Simpan langsung terenkripsi ke database & bersihkan Admin Key dari state
        $this->integrasiForm['wa_provider'] = WhatsAppGatewayService::PROVIDER_OPENWA;
        $this->integrasiForm['wa_session'] = $sessionId;

        $grupTransaksiAktif = (bool) ($this->waTemplateForm['groups']['transaksi']['enabled'] ?? true);
        $grupServisAktif = (bool) ($this->waTemplateForm['groups']['servis_pelanggan']['enabled'] ?? true)
            || (bool) ($this->waTemplateForm['groups']['servis_internal']['enabled'] ?? true);

        $this->persistWaGatewayConfig($operatorToken, $grupTransaksiAktif, $grupServisAktif);
        $this->openwaAdminKey = '';

        app(AuditService::class)->catat(
            'Konfigurasi',
            'update',
            null,
            "Setup otomatis gateway OpenWA berhasil (sesi: {$sessionId})"
        );

        $this->refreshOpenWaSessionStatus();

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => OpenWaManagerService::isReadyStatus($this->openwaSessionStatus['status'] ?? null)
                ? 'OpenWA terhubung dan sesi sudah siap mengirim pesan.'
                : 'Sesi OpenWA dibuat dan API key operator tersimpan aman. Scan QR untuk menautkan WhatsApp.',
        ]);
    }

    public function getQrOpenWa(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $sessionId = trim((string) ($this->integrasiForm['wa_session'] ?? ''));
        $token = $this->resolveWaToken() ?: $this->sanitizeApiKey($this->openwaAdminKey);

        if (blank($url) || blank($sessionId) || blank($token)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'URL OpenWA, ID Sesi (UUID), dan API Key wajib terisi.']);

            return;
        }

        $result = app(OpenWaManagerService::class)->getQr($url, $token, $sessionId);

        if ($result['ok']) {
            $qr = (string) ($result['data']['qr'] ?? '');
            $this->openwaQrData = str_starts_with($qr, 'data:image/') ? $qr : '';
            if ($this->openwaQrData === '') {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Format QR dari OpenWA bukan gambar base64 PNG.']);
            }
        } else {
            $this->openwaQrData = '';
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal mengambil QR: '.$result['error']]);
        }
    }

    public function getPairingCodeOpenWa(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $sessionId = trim((string) ($this->integrasiForm['wa_session'] ?? ''));
        $token = $this->resolveWaToken() ?: $this->sanitizeApiKey($this->openwaAdminKey);
        $phone = trim($this->openwaPairingPhone);

        if (blank($url) || blank($sessionId) || blank($token) || blank($phone)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Lengkapi URL, ID Sesi, API Key, dan nomor HP WhatsApp.']);

            return;
        }

        $result = app(OpenWaManagerService::class)->getPairingCode($url, $token, $sessionId, $phone);

        if ($result['ok']) {
            $this->openwaPairingCode = (string) ($result['data']['code'] ?? '');
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Kode pairing berhasil dibuat. Masukkan ke WhatsApp HP → Perangkat Tertaut.']);
        } else {
            $this->openwaPairingCode = '';
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal mengambil kode pairing: '.$result['error']]);
        }
    }

    public function refreshOpenWaSessionStatus(): void
    {
        if (! $this->boleh('pengaturan.manage')) {
            return;
        }

        $url = (string) ($this->integrasiForm['wa_url'] ?? '');
        $sessionId = trim((string) ($this->integrasiForm['wa_session'] ?? ''));
        $token = $this->resolveWaToken() ?: $this->sanitizeApiKey($this->openwaAdminKey);

        if (blank($url) || blank($sessionId) || blank($token)) {
            return;
        }

        $manager = app(OpenWaManagerService::class);
        $result = $manager->getSessionStatus($url, $token, $sessionId);

        if (! $result['ok'] || ! is_array($result['data'])) {
            $this->openwaSessionStatus = [];
            $this->waKeyCheckMessage = 'Pemeriksaan API key gagal: '.(string) ($result['error'] ?? 'tidak diketahui');
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => $this->waKeyCheckMessage,
            ]);

            return;
        }

        $this->waKeyCheckMessage = '';
        $this->openwaHealth = 'online';
        $this->openwaSessionStatus = $result['data'];
        $status = strtolower((string) ($this->openwaSessionStatus['status'] ?? ''));

        if (OpenWaManagerService::isReadyStatus($status)) {
            $this->openwaQrData = '';
            $this->openwaPairingCode = '';
        } elseif ($status === 'qr_ready' && $this->openwaQrData === '') {
            $qrRes = $manager->getQr($url, $token, $sessionId);
            if ($qrRes['ok']) {
                $qr = (string) ($qrRes['data']['qr'] ?? '');
                if (str_starts_with($qr, 'data:image/')) {
                    $this->openwaQrData = $qr;
                }
            }
        }
    }

    private function decryptStoredSyncSecret(mixed $rawSecret): string
    {
        $raw = trim((string) ($rawSecret ?? ''));
        if ($raw === '') {
            return '';
        }

        try {
            return trim(Crypt::decryptString($raw));
        } catch (DecryptException) {
            return $raw;
        }
    }

    /**
     * Resolve effective Hybrid Sync secret: form input -> DB encrypted config -> .env config.
     */
    private function resolveSyncSecret(): string
    {
        $input = trim((string) ($this->integrasiForm['sync_api_secret'] ?? ''));
        if ($input !== '' && $input !== '••••••••') {
            return $input;
        }

        $saved = app(KonfigurasiService::class)->get('hybrid_sync_config');
        if (is_array($saved) && filled($saved['api_secret'] ?? null)) {
            $decrypted = $this->decryptStoredSyncSecret($saved['api_secret']);
            if ($decrypted !== '') {
                return $decrypted;
            }
        }

        return trim((string) config('sync.api_secret', ''));
    }

    public function generateSyncSecret(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin membuat secret sinkronisasi.')) {
            return;
        }

        $newSecret = Str::random(64);
        $this->integrasiForm['sync_api_secret'] = $newSecret;
        $this->dispatch('sync-secret-generated', secret: $newSecret);
        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Secret baru dibuat (64 karakter). Klik Simpan Pengaturan dan pastikan secret yang sama diisi di node pasangan.',
        ]);
    }

    /**
     * Tampilkan Shared Secret tersimpan setelah password akun aktif diverifikasi.
     */
    public function revealSyncSecret(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin melihat secret sinkronisasi.')) {
            return;
        }

        $password = trim($this->syncRevealPassword);
        if ($password === '') {
            $this->addError('syncRevealPassword', 'Password akun wajib diisi.');

            return;
        }

        $user = Auth::user();
        if (! $user || ! Hash::check($password, (string) $user->password)) {
            $this->addError('syncRevealPassword', 'Password salah.');

            return;
        }

        $secret = $this->resolveSyncSecret();
        if ($secret === '') {
            $this->addError('syncRevealPassword', 'Belum ada secret tersimpan.');

            return;
        }

        $this->integrasiForm['sync_api_secret'] = $secret;
        $this->syncSecretRevealed = true;
        $this->syncRevealPassword = '';
        $this->resetErrorBag('syncRevealPassword');

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Secret ditampilkan. Jangan bagikan ke pihak lain, lalu simpan atau sembunyikan kembali.',
        ]);
    }

    public function hideSyncSecret(): void
    {
        $this->integrasiForm['sync_api_secret'] = '';
        $this->syncSecretRevealed = false;
        $this->syncRevealPassword = '';
        $this->resetErrorBag('syncRevealPassword');
    }

    /**
     * Tampilkan API key WA setelah password akun aktif diverifikasi.
     * Aksi ini diaudit karena menyingkap kredensial gateway.
     */
    public function revealWaToken(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin melihat API key WhatsApp.')) {
            return;
        }

        $password = trim($this->waRevealPassword);
        if ($password === '') {
            $this->addError('waRevealPassword', 'Password akun wajib diisi.');

            return;
        }

        $user = Auth::user();
        if (! $user || ! Hash::check($password, (string) $user->password)) {
            $this->addError('waRevealPassword', 'Password salah.');

            return;
        }

        $token = $this->resolveWaToken();
        if ($token === '') {
            $this->addError('waRevealPassword', 'Belum ada API key WhatsApp tersimpan.');

            return;
        }

        $this->integrasiForm['wa_token'] = $token;
        $this->waTokenRevealed = true;
        $this->waRevealPassword = '';
        $this->resetErrorBag('waRevealPassword');

        app(AuditService::class)->catat('Integrasi', 'view', null, 'API key WhatsApp ditampilkan setelah verifikasi password');

        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'API key ditampilkan. Jangan bagikan, lalu sembunyikan kembali.',
        ]);
    }

    public function hideWaToken(): void
    {
        $this->integrasiForm['wa_token'] = '';
        $this->waTokenRevealed = false;
        $this->waRevealPassword = '';
        $this->resetErrorBag('waRevealPassword');
    }

    public function testSyncConnection(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengecek sinkronisasi.')) {
            return;
        }

        $probe = $this->probeHybridSyncEndpoint(
            enabled: (bool) ($this->integrasiForm['sync_enabled'] ?? false),
            role: (string) ($this->integrasiForm['sync_node_role'] ?? 'primary_store'),
            nodeId: trim((string) ($this->integrasiForm['sync_node_id'] ?? 'STORE-01')),
            remoteUrl: trim((string) ($this->integrasiForm['sync_remote_url'] ?? '')),
            secret: $this->resolveSyncSecret(),
            requireCredentials: true
        );

        $this->syncStatus = $probe['status'];
        $this->syncTestStatus = $probe['connected'] ? 'success' : 'error';
        $this->syncStatusMessage = $probe['alert_message'];
        $this->syncStatusData = $probe['detail'];

        $this->dispatch('alert', [
            'type' => $this->syncTestStatus,
            'message' => $this->syncStatusMessage,
        ]);
    }

    public function syncImageHostNow(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin menyinkronkan host gambar.')) {
            return;
        }

        try {
            Artisan::call('images:sync-from-host', ['--force' => true]);
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => trim(Artisan::output()) ?: 'Sinkronisasi host gambar selesai.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal sinkron host gambar: '.$e->getMessage(),
            ]);
        }
    }

    public function revealImageHostToken(string $password): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin melihat token host gambar.')) {
            return;
        }

        $user = auth()->user();
        $hash = (string) ($user?->getAuthPassword() ?? '');
        if ($hash === '' || ! password_verify($password, $hash)) {
            $this->imageTokenRevealed = false;
            $this->imageTokenCheckMessage = 'Password salah. Token tidak ditampilkan.';

            return;
        }

        $saved = app(KonfigurasiService::class)->get('image_host_config');
        $plain = is_array($saved) ? trim((string) ($saved['token'] ?? '')) : '';
        if ($plain === '') {
            $plain = trim((string) config('imagehost.token', ''));
        }

        $this->imageTokenRevealed = $plain !== '';
        $this->imageTokenPlain = $this->imageTokenRevealed ? $plain : null;
        $this->imageTokenCheckMessage = $plain !== '' ? 'Token ditampilkan sekali. Jangan bagikan.' : 'Belum ada token tersimpan.';
        $this->dispatch('alert', [
            'type' => $plain !== '' ? 'success' : 'warning',
            'message' => $this->imageTokenCheckMessage,
        ]);
    }

    public function backfillImageHost(): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin backfill host gambar.')) {
            return;
        }

        try {
            Artisan::call('images:backfill-to-host');
            $this->dispatch('alert', [
                'type' => 'success',
                'message' => trim(Artisan::output()) ?: 'Backfill selesai.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal backfill: '.$e->getMessage(),
            ]);
        }
    }

    /** [T-22] Simpan strategi loyalitas → tabel konfigurasi + diskon tier + skema komisi default. Non-retroaktif: hanya berlaku utk transaksi baru. */
    public function simpanLoyalitas()
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah konfigurasi loyalitas.')) {
            return;
        }

        $this->loyalitasForm['poin_redeem_rupiah'] = $this->parseNominal($this->loyalitasForm['poin_redeem_rupiah'] ?? 0);

        foreach ($this->skemaKomisiForm as $k => $row) {
            if (($row['tipe'] ?? '') === 'nominal') {
                $this->skemaKomisiForm[$k]['nilai'] = $this->parseNominal($row['nilai'] ?? 0);
            }
        }

        $this->validate([
            'loyalitasForm.poin_earn_persen' => 'required|numeric|min:0|max:100',
            'loyalitasForm.poin_redeem_rupiah' => 'required|numeric|min:0',
            'loyalitasForm.diskon_silver' => 'required|numeric|min:0|max:100',
            'loyalitasForm.diskon_gold' => 'required|numeric|min:0|max:100',
            'loyalitasForm.diskon_platinum' => 'required|numeric|min:0|max:100',
            'skemaKomisiForm.*.tipe' => 'required|in:persen,nominal',
            'skemaKomisiForm.*.nilai' => 'required|numeric|min:0',
        ]);

        $config = app(KonfigurasiService::class);
        foreach ($this->loyalitasForm as $kunci => $nilai) {
            $config->set($kunci, (float) $nilai, 'Strategi loyalitas');
        }

        // Terapkan diskon tier (sama dengan PUT /api/crm/config)
        foreach (['silver', 'gold', 'platinum'] as $kode) {
            TierMembership::where('kode', $kode)
                ->update(['diskon_persen' => (float) $this->loyalitasForm["diskon_{$kode}"]]);
        }

        // Skema komisi default
        foreach ($this->skemaKomisiForm as $row) {
            SkemaKomisi::findOrFail($row['id'])->update([
                'tipe' => $row['tipe'],
                'nilai' => (float) $row['nilai'],
            ]);
        }

        app(AuditService::class)->catat('Konfigurasi', 'update', null, 'Strategi loyalitas diperbarui (poin/diskon/skema komisi) — non-retroaktif');

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Strategi loyalitas tersimpan (berlaku utk transaksi baru)']);
    }

    // User CRUD
    public bool $showUserModal = false;

    public array $userForm = [
        'id' => null, 'name' => '', 'email' => '', 'password' => '', 'phone' => '',
        'role' => 'karyawan', 'cabang_ids' => [], 'cabang_default_id' => null, 'is_active' => true,
        'buat_karyawan' => false, 'nik_karyawan' => '',
    ];

    // Cabang CRUD
    public bool $showCabangModal = false;

    public array $cabangForm = ['id' => null, 'nama' => '', 'kode' => '', 'alamat' => '', 'telepon' => '', 'latitude' => null, 'longitude' => null, 'is_active' => true];

    // Gudang CRUD
    public bool $showGudangModal = false;

    public array $gudangForm = ['id' => null, 'cabang_id' => null, 'nama' => '', 'kode' => '', 'is_active' => true];

    // Rak CRUD
    public bool $showRakModal = false;

    public array $rakForm = ['id' => null, 'gudang_id' => null, 'nama' => '', 'kode' => '', 'zona' => '', 'is_active' => true];

    // Master Produk & Katalog Sub-Tab & Modals
    #[Url(as: 'sub')]
    public string $masterProdukSubTab = 'kategori'; // kategori, brand, kualitas, satuan, kondisi, tipe_hp

    public string $masterAtributSearch = '';

    public string $masterAtributSort = 'nama'; // nama, terpakai, terbaru

    // Batch Selection untuk Master Atribut Produk & Part
    public array $selectedKategoriIds = [];

    public array $selectedBrandIds = [];

    public array $selectedKualitasIds = [];

    public array $selectedSatuanIds = [];

    public array $selectedKondisiKodes = [];

    public array $selectedTipeHpIds = [];

    // Modal Batch Edit Master Atribut
    public bool $showBatchEditModal = false;

    public array $batchEditForm = [
        'ubah_status' => false,
        'status' => true,
        'ubah_parent' => false,
        'parent_id' => null,
        'ubah_brand' => false,
        'brand_id' => null,
        'ubah_merk' => false,
        'merk' => '',
    ];

    public bool $showKategoriModal = false;

    public array $kategoriForm = ['id' => null, 'nama' => '', 'parent_id' => null, 'icon' => null, 'urutan' => 0, 'is_active' => true];

    public bool $showBrandModal = false;

    public array $brandForm = ['id' => null, 'nama' => '', 'keterangan' => '', 'is_active' => true];

    public bool $showKualitasModal = false;

    public array $kualitasForm = ['id' => null, 'brand_id' => null, 'nama' => '', 'keterangan' => '', 'is_active' => true];

    public bool $showSatuanModal = false;

    public array $satuanForm = ['id' => null, 'kode' => '', 'nama' => '', 'is_active' => true];

    public bool $showKondisiModal = false;

    public array $kondisiForm = ['kode' => '', 'nama' => '', 'warna' => 'emerald', 'hex' => '#10b981', 'keterangan' => '', 'is_active' => true, 'is_edit' => false];

    public bool $showTipeHpModal = false;

    public ?string $tipeHpSelectedMerk = '';

    public ?string $tipeHpSelectedModel = '';

    public array $tipeHpForm = ['id' => null, 'merk' => '', 'model' => '', 'kode_produk' => '', 'nama' => '', 'is_active' => true];

    // Master Merk HP
    public bool $showMerkHpModal = false;

    public array $merkHpForm = ['old_merk' => '', 'merk' => ''];

    public string $filterTipeHpMerk = '';

    // [T-16] JenisServis CRUD editable
    public bool $showJenisServisModal = false;

    public array $jenisServisForm = [
        'id' => null, 'nama' => '', 'kode' => '', 'kategori' => 'hardware',
        'estimasi_durasi' => 120, 'durasi_garansi_hari' => 30, 'butuh_part' => true,
        'is_part_original' => false, 'is_active' => true,
    ];

    // [T-25] RBAC fleksibel: role baru + permission matrix per role
    public bool $showRoleModal = false;

    public string $roleBaruNama = '';

    public array $roleBaruPermissions = [];

    public ?int $editRoleId = null;

    public array $editRolePermissions = [];

    public function getPermissionsListProperty()
    {
        return Permission::orderBy('name')->get();
    }

    public static function getPermissionMetadata(): array
    {
        return [
            // Kasir & POS
            'pos.create' => [
                'modul' => 'Kasir & Penjualan (POS)',
                'label' => 'Buka & Buat Transaksi Kasir',
                'deskripsi' => 'Membuka layar kasir dan membuat transaksi penjualan baru.',
            ],
            'pos.view' => [
                'modul' => 'Kasir & Penjualan (POS)',
                'label' => 'Lihat Seluruh Transaksi Kasir',
                'deskripsi' => 'Melihat riwayat transaksi kasir dari seluruh staf di cabang.',
            ],
            'pos.view-own' => [
                'modul' => 'Kasir & Penjualan (POS)',
                'label' => 'Lihat Transaksi Kasir Sendiri',
                'deskripsi' => 'Hanya melihat riwayat penjualan yang diproses akun kasir sendiri.',
            ],
            'pos.void' => [
                'modul' => 'Kasir & Penjualan (POS)',
                'label' => 'Batalkan / Void Transaksi Kasir',
                'deskripsi' => 'Membatalkan transaksi kasir yang telah dibayar.',
            ],

            // Gudang & Inventaris (WMS)
            'wms.view' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Lihat Stok & Master Produk',
                'deskripsi' => 'Melihat katalog produk, posisi stok gudang, dan riwayat mutasi.',
            ],
            'wms.create' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Tambah & Edit Produk',
                'deskripsi' => 'Menambah produk baru, impor Excel, dan edit master barang.',
            ],
            'wms.transfer' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Transfer Antar Gudang',
                'deskripsi' => 'Membuat dan mengirim mutasi barang antar gudang/cabang.',
            ],
            'wms.opname' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Input Stok Opname & Cycle Count',
                'deskripsi' => 'Melakukan penghitungan fisik stok berkala di gudang.',
            ],
            'wms.approve-opname' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Persetujuan Hasil Opname',
                'deskripsi' => 'Menyetujui selisih penyesuaian stok opname.',
            ],
            'wms.receive-po' => [
                'modul' => 'Gudang & Inventaris (WMS)',
                'label' => 'Penerimaan Barang Supplier (PO/GRN)',
                'deskripsi' => 'Memproses penerimaan barang masuk dari purchase order supplier.',
            ],

            // Servis & Reparasi
            'servis.view' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Lihat Papan & Tiket Servis',
                'deskripsi' => 'Melihat kanban antrean servis, status unit, dan riwayat perbaikan.',
            ],
            'servis.create' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Terima Unit & Buat Tiket Servis',
                'deskripsi' => 'Menerima perangkat pelanggan dan menerbitkan tanda terima servis.',
            ],
            'servis.update-status' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Ubah Status Pengerjaan Servis',
                'deskripsi' => 'Mengupdate progres servis (pemeriksaan, pengerjaan teknisi, selesai).',
            ],
            'servis.payment' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Proses Pembayaran Servis',
                'deskripsi' => 'Mencatat pelunasan tagihan servis (kas, split, subledger piutang).',
            ],
            'servis.input-sparepart' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Pasang Sparepart & Jasa Servis',
                'deskripsi' => 'Menambahkan komponen sparepart dan biaya jasa ke tiket servis.',
            ],
            'servis.approve-estimasi' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Persetujuan Estimasi Biaya Servis',
                'deskripsi' => 'Menyetujui estimasi rincian biaya setelah konfirmasi pelanggan.',
            ],
            'servis.override-status' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Override / Batalkan Status Servis',
                'deskripsi' => 'Mengubah paksa atau membatalkan tahapan pengerjaan tiket servis.',
            ],
            'servis.manage' => [
                'modul' => 'Servis & Reparasi',
                'label' => 'Kelola Master Jenis Servis',
                'deskripsi' => 'Mengatur katalog jenis perbaikan, estimasi biaya, dan durasi.',
            ],

            // Pelanggan & CRM
            'crm.view' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Lihat Data Pelanggan',
                'deskripsi' => 'Melihat profil pelanggan, riwayat transaksi belanja, dan kontak.',
            ],
            'crm.create' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Tambah Pelanggan Baru',
                'deskripsi' => 'Mendaftarkan data profil pelanggan baru ke sistem.',
            ],
            'crm.edit' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Ubah Data Pelanggan',
                'deskripsi' => 'Memperbarui nomor kontak, alamat, dan data pelanggan.',
            ],
            'crm.delete' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Hapus Pelanggan',
                'deskripsi' => 'Menghapus akun data pelanggan dari sistem.',
            ],
            'crm.approval-settings' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Atur Approval Registrasi Member',
                'deskripsi' => 'Mengubah pengaturan persetujuan otomatis registrasi member retail.',
            ],
            'crm.broadcast' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Kirim Broadcast Pesan / Promo',
                'deskripsi' => 'Mengirim pesan promosi massal via WhatsApp atau Email.',
            ],
            'tier.manage' => [
                'modul' => 'Pelanggan & CRM',
                'label' => 'Kelola Tier Level Pelanggan',
                'deskripsi' => 'Mengatur level harga tier (Retail, Reseller, Grosir) dan rekalkulasi.',
            ],

            // Kemitraan & Reseller
            'reseller.view' => [
                'modul' => 'Kemitraan & Reseller',
                'label' => 'Lihat Mitra Reseller',
                'deskripsi' => 'Melihat daftar mitra agen/reseller dan performa penjualan.',
            ],
            'reseller.manage' => [
                'modul' => 'Kemitraan & Reseller',
                'label' => 'Kelola Pendaftaran Reseller',
                'deskripsi' => 'Menerima, memverifikasi, dan mengatur komisi mitra reseller.',
            ],
            'komisi.view' => [
                'modul' => 'Kemitraan & Reseller',
                'label' => 'Lihat Laporan Komisi',
                'deskripsi' => 'Melihat rekap perolehan komisi staf, teknisi, dan reseller.',
            ],
            'komisi.approve' => [
                'modul' => 'Kemitraan & Reseller',
                'label' => 'Setujui Pembayaran Komisi',
                'deskripsi' => 'Menyetujui pencairan dan pembayaran komisi.',
            ],

            // Keuangan & Akuntansi
            'akunting.view' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Lihat Jurnal & Buku Besar',
                'deskripsi' => 'Melihat laporan jurnal umum, neraca saldo, dan laba rugi.',
            ],
            'akunting.create' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Buat Jurnal & Kas Masuk/Keluar',
                'deskripsi' => 'Mencatat transaksi keuangan kas, bank, dan biaya operasional.',
            ],
            'akunting.edit' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Koreksi Jurnal Keuangan',
                'deskripsi' => 'Mengubah entri jurnal sebelum proses tutup buku.',
            ],
            'akunting.approve' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Tutup Buku & Setujui Jurnal',
                'deskripsi' => 'Menyetujui penutupan periode akuntansi dan penguncian laporan.',
            ],
            'piutang.view' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Lihat Piutang Pelanggan',
                'deskripsi' => 'Melihat saldo tagihan jatuh tempo pelanggan.',
            ],
            'piutang.manage' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Terima Pembayaran Piutang',
                'deskripsi' => 'Mencatat pelunasan atau cicilan piutang pelanggan.',
            ],
            'utang.view' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Lihat Utang Supplier',
                'deskripsi' => 'Melihat tagihan faktur utang pembelian ke supplier.',
            ],
            'utang.manage' => [
                'modul' => 'Keuangan & Akuntansi',
                'label' => 'Bayar Tagihan Utang Supplier',
                'deskripsi' => 'Mencatat pengeluaran kas/bank untuk pelunasan utang supplier.',
            ],

            // Laporan
            'laporan.cabang' => [
                'modul' => 'Laporan & Analitik',
                'label' => 'Lihat Laporan Operasional Cabang',
                'deskripsi' => 'Mengakses laporan laba rugi, penjualan, dan stok cabang aktif.',
            ],
            'laporan.konsolidasi' => [
                'modul' => 'Laporan & Analitik',
                'label' => 'Lihat Laporan Konsolidasi Seluruh Cabang',
                'deskripsi' => 'Melihat laporan gabungan seluruh cabang secara terpusat.',
            ],

            // Pengguna & Cabang
            'user.view' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Lihat Daftar Pengguna / Staf',
                'deskripsi' => 'Melihat daftar akun staf, role akses, dan cabang penugasan.',
            ],
            'user.create' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Tambah Pengguna / Staf Baru',
                'deskripsi' => 'Membuat akun staf baru dan menentukan peran akses.',
            ],
            'user.edit' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Edit Akun & Role Pengguna',
                'deskripsi' => 'Mengubah password, cabang, dan peran akses staf.',
            ],
            'user.delete' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Nonaktifkan / Hapus Pengguna',
                'deskripsi' => 'Menonaktifkan akses staf yang sudah tidak bertugas.',
            ],
            'cabang.view' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Lihat Struktur Cabang & Gudang',
                'deskripsi' => 'Melihat daftar cabang toko fisik, gudang, dan rak penyimpanan.',
            ],
            'cabang.manage' => [
                'modul' => 'Pengguna & Cabang',
                'label' => 'Kelola Cabang, Gudang, & Rak',
                'deskripsi' => 'Menambah atau mengedit cabang baru, lokasi gudang, dan rak.',
            ],

            // Pengaturan Sistem & Keamanan
            'pengaturan.manage' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Kelola Pengaturan Sistem & Toko',
                'deskripsi' => 'Mengatur profil toko, struk kasir, printer, dan konfigurasi pajak.',
            ],
            'omnichannel.view' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Lihat Integrasi Marketplace',
                'deskripsi' => 'Melihat channel e-commerce yang terhubung (Shopee, Tokopedia, dll).',
            ],
            'omnichannel.manage' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Kelola Integrasi Marketplace',
                'deskripsi' => 'Menghubungkan akun toko marketplace dan sinkronisasi pesanan.',
            ],
            'approve-workflow' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Persetujuan Workflow & Otorisasi',
                'deskripsi' => 'Otorisasi pengajuan dokumen bertingkat (PO besar, payroll, dll).',
            ],
            'lihat-audit-log' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Lihat Log Audit Jejak Aktivitas',
                'deskripsi' => 'Memantau seluruh jejak riwayat aktivitas staf pada data sistem.',
            ],
            'kelola-sesi' => [
                'modul' => 'Sistem & Keamanan',
                'label' => 'Kelola Sesi & Perangkat Login',
                'deskripsi' => 'Melihat dan memutuskan sesi login aktif pada perangkat lain.',
            ],

            // Akses Data Sensitif (Keuangan Barang)
            'lihat.harga_beli' => [
                'modul' => 'Akses Data Sensitif (Keuangan Barang)',
                'label' => 'Lihat Harga Beli Modal (HPP)',
                'deskripsi' => 'Menampilkan nominal modal harga beli pada tabel produk dan transaksi.',
            ],
            'lihat.margin' => [
                'modul' => 'Akses Data Sensitif (Keuangan Barang)',
                'label' => 'Lihat Margin Keuntungan',
                'deskripsi' => 'Menampilkan nilai margin persentase laba di laporan dan kasir.',
            ],

            // SDM, Absensi & Payroll
            'kelola-hr' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Kelola Data Karyawan & Shift Kerja',
                'deskripsi' => 'Mengatur jadwal kerja shift, absensi staf, dan data kepegawaian.',
            ],
            'kelola-payroll' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Kelola Sistem Penggajian (Payroll)',
                'deskripsi' => 'Mengatur komponen gaji pokok, tunjangan, dan skema potongan.',
            ],
            'payroll.view' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Lihat Rekap Gaji Karyawan',
                'deskripsi' => 'Melihat rekap perhitungan dan slip gaji seluruh karyawan.',
            ],
            'payroll.create' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Buat & Hitung Periode Penggajian',
                'deskripsi' => 'Membuat draf slip penggajian bulanan staf.',
            ],
            'payroll.approve' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Setujui Pembayaran Gaji',
                'deskripsi' => 'Menyetujui pencairan dan transfer pembayaran gaji karyawan.',
            ],
            'hr.lihat-sendiri' => [
                'modul' => 'SDM, Absensi & Penggajian (HR)',
                'label' => 'Lihat Absensi & Slip Gaji Sendiri',
                'deskripsi' => 'Staf dapat melihat rekap kehadiran, KPI, dan slip gaji milik sendiri.',
            ],
        ];
    }

    public function getGroupedPermissionsProperty(): array
    {
        $meta = self::getPermissionMetadata();
        $permissions = Permission::orderBy('name')->get();

        $grouped = [];
        foreach ($permissions as $perm) {
            $info = $meta[$perm->name] ?? [
                'modul' => 'Lainnya / Tambahan',
                'label' => ucwords(str_replace(['.', '-', '_'], ' ', $perm->name)),
                'deskripsi' => 'Hak akses sistem untuk '.$perm->name,
            ];

            $modul = $info['modul'];
            if (! isset($grouped[$modul])) {
                $grouped[$modul] = [];
            }

            $grouped[$modul][] = [
                'id' => $perm->id,
                'name' => $perm->name,
                'label' => $info['label'],
                'deskripsi' => $info['deskripsi'],
            ];
        }

        return $grouped;
    }

    // Role: semua role + permission (recompute)
    public function getRolesFullProperty()
    {
        return Role::with('permissions')->orderBy('name')->get();
    }

    public function openRoleModal()
    {
        $this->roleBaruNama = '';
        $this->roleBaruPermissions = [];
        $this->showRoleModal = true;
    }

    private function sinkronRole(Role $role, bool $deleted = false): void
    {
        app(HybridSyncOutboxService::class)->enqueue('role.upsert', $role, [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions' => $deleted ? [] : $role->permissions()->pluck('name')->all(),
            'deleted' => $deleted,
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function saveRoleBaru()
    {
        if (! $this->boleh('user.create', 'Anda tidak memiliki izin membuat role baru.')) {
            return;
        }

        $this->validate([
            'roleBaruNama' => 'required|string|max:100|regex:/^[a-z0-9\-]+$/|unique:roles,name',
        ], [
            'roleBaruNama.required' => 'Nama role wajib diisi.',
            'roleBaruNama.regex' => 'Format nama role harus huruf kecil, angka, atau tanda minus (contoh: koordinator-servis).',
            'roleBaruNama.unique' => 'Nama role sudah terdaftar.',
        ]);

        $role = Role::query()->create(['name' => $this->roleBaruNama, 'guard_name' => 'web']);
        if (! empty($this->roleBaruPermissions)) {
            $role->syncPermissions($this->roleBaruPermissions);
        }

        $this->sinkronRole($role);
        app(AuditService::class)->catat('Role', 'create', $role->id, "Role {$role->name} dibuat");

        $this->showRoleModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => "Role '{$role->name}' berhasil dibuat"]);
    }

    public function hapusRole(int $roleId)
    {
        if (! $this->boleh('user.delete', 'Anda tidak memiliki izin menghapus role.')) {
            return;
        }

        $role = Role::withCount('users')->findOrFail($roleId);

        $systemRoles = [
            'super-admin', 'owner', 'admin-toko', 'kasir', 'teknisi',
            'staff-gudang', 'finance', 'marketing', 'kelola-hr', 'karyawan',
        ];

        if (in_array($role->name, $systemRoles, true)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Role sistem '{$role->name}' tidak dapat dihapus."]);

            return;
        }

        if ($role->users_count > 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Role '{$role->name}' masih digunakan oleh {$role->users_count} user."]);

            return;
        }

        $roleName = $role->name;
        $this->sinkronRole($role, true);
        $role->delete();
        app(AuditService::class)->catat('Role', 'delete', $roleId, "Role {$roleName} dihapus");
        $this->dispatch('alert', ['type' => 'success', 'message' => "Role '{$roleName}' berhasil dihapus."]);
    }

    public function openEditRole(int $roleId)
    {
        $role = Role::with('permissions')->findOrFail($roleId);
        $this->editRoleId = $roleId;
        $this->editRolePermissions = $role->permissions->pluck('name')->toArray();
    }

    public function saveEditRolePermissions()
    {
        if (! $this->boleh('user.edit', 'Anda tidak memiliki izin mengubah hak akses role.')) {
            return;
        }

        $role = Role::findOrFail($this->editRoleId);

        // Guardrail: super-admin dan owner tidak boleh dikosongkan (anti lockout)
        if (in_array($role->name, ['super-admin', 'owner'], true) && empty($this->editRolePermissions)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Role {$role->name} wajib memiliki minimal 1 permission (anti-lockout)"]);

            return;
        }

        $role->syncPermissions($this->editRolePermissions);
        $this->sinkronRole($role);
        app(AuditService::class)->catat('Role', 'update', $role->id, "Permission role {$role->name} diperbarui");

        $this->editRoleId = null;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Permission role diperbarui']);
    }

    public function getRolesProperty()
    {
        return Role::with('permissions')->orderBy('name')->get();
    }

    public function getCabangsProperty()
    {
        return Cabang::withCount('gudang')->withCount('users')->get();
    }

    public function getGudangsProperty()
    {
        return Gudang::with('cabang')->get();
    }

    public function getRaksProperty()
    {
        $cabangId = session('cabang_id');

        return Rak::with('gudang.cabang')
            ->when($cabangId, fn ($q) => $q->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))
            ->orderBy('gudang_id')
            ->orderBy('kode')
            ->get();
    }

    public function getJenisServisProperty()
    {
        return JenisServis::all();
    }

    /** [T-16] open modal edit/tambah jenis servis */
    public function openJenisServisModal(?int $id = null)
    {
        if (! $this->bolehBuka(self::PERM_JENIS_SERVIS)) {
            return;
        }

        if ($id) {
            $j = JenisServis::findOrFail($id);
            $this->jenisServisForm = $j->toArray();
            $this->jenisServisForm['biaya_jasa'] = (float) ($j->biaya_jasa ?? 0);
        } else {
            $this->jenisServisForm = [
                'id' => null, 'nama' => '', 'kode' => '', 'kategori' => 'hardware',
                'estimasi_durasi' => 120, 'durasi_garansi_hari' => 30, 'biaya_jasa' => 0, 'butuh_part' => true,
                'is_part_original' => false, 'is_active' => true,
            ];
        }
        $this->showJenisServisModal = true;
    }

    public function simpanJenisServis()
    {
        if (! $this->bolehKatalog(self::PERM_JENIS_SERVIS, 'Anda tidak memiliki izin mengelola master jenis servis.')) {
            return;
        }

        $this->jenisServisForm['biaya_jasa'] = $this->parseNominal($this->jenisServisForm['biaya_jasa'] ?? 0);

        $this->validate([
            'jenisServisForm.nama' => 'required|string|max:255',
            'jenisServisForm.kode' => 'required|string|max:20|unique:jenis_servis,kode,'.($this->jenisServisForm['id'] ?? 'NULL'),
            'jenisServisForm.biaya_jasa' => 'nullable|numeric|min:0',
        ]);

        $data = $this->jenisServisForm;
        $data['biaya_jasa'] = (float) ($data['biaya_jasa'] ?? 0);

        if ($this->jenisServisForm['id']) {
            JenisServis::findOrFail($this->jenisServisForm['id'])->update($data);
        } else {
            JenisServis::create($data);
        }

        $this->showJenisServisModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Jenis servis disimpan']);
    }

    /**
     * [T-16] Hapus master jenis servis. Ticket & estimasi yang sudah memakai
     * jenis servis ini adalah riwayat layanan — tidak dihapus permanen, hanya
     * dinonaktifkan (pola sama dengan hapusKategori/hapusKualitas).
     */
    public function hapusJenisServis(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_JENIS_SERVIS, 'Anda tidak memiliki izin menghapus jenis servis.')) {
            return;
        }

        $jenis = JenisServis::findOrFail($id);

        if ($jenis->is_default || $jenis->kode === 'SVC-UMUM') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Jenis servis '{$jenis->nama}' adalah jenis servis default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $referensi = DB::table('tiket_servis')->where('jenis_servis_id', $id)->count()
            + DB::table('tiket_servis_estimasi_item')->where('jenis_servis_id', $id)->count();

        $user = auth()->user();
        $isSuper = $user && $user->hasRole(['super-admin', 'owner']);

        if ($referensi > 0 && ! $isSuper) {
            $jenis->update(['is_active' => false]);
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Jenis servis '{$jenis->nama}' masih memiliki {$referensi} tiket/estimasi terkait. Status dinonaktifkan (tidak dihapus permanen).",
            ]);

            return;
        }

        $kode = $jenis->kode;
        $jenis->delete();

        $pesan = "Jenis servis '{$kode}' berhasil dihapus.";
        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    public function getCoaListProperty()
    {
        return AkunCOA::orderBy('kode')->get();
    }

    // ===== USER (Didelegasikan ke ManagesUserRbac) =====

    // ===== CABANG =====
    public function openCabangModal(?int $id = null)
    {
        if ($id) {
            $c = Cabang::findOrFail($id);
            $this->cabangForm = $c->toArray();
        } else {
            $this->cabangForm = ['id' => null, 'nama' => '', 'kode' => '', 'alamat' => '', 'telepon' => '', 'latitude' => null, 'longitude' => null, 'is_active' => true];
        }
        $this->showCabangModal = true;
    }

    public function saveCabang()
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin mengelola cabang.')) {
            return;
        }

        $this->validate([
            'cabangForm.nama' => 'required|string|max:255',
            'cabangForm.kode' => 'required|string|max:20|unique:cabang,kode,'.($this->cabangForm['id'] ?? 'NULL'),
            'cabangForm.latitude' => 'nullable|numeric|min:-90|max:90',
            'cabangForm.longitude' => 'nullable|numeric|min:-180|max:180',
        ]);

        foreach (['latitude', 'longitude'] as $koordinat) {
            $nilai = $this->cabangForm[$koordinat] ?? null;
            $this->cabangForm[$koordinat] = ($nilai === '' || $nilai === null) ? null : (float) $nilai;
        }
        if (($this->cabangForm['latitude'] === null) !== ($this->cabangForm['longitude'] === null)) {
            $this->addError('cabangForm.latitude', 'Latitude dan longitude harus diisi berdua, atau keduanya dikosongkan.');

            return;
        }

        if (! empty($this->cabangForm['telepon'])) {
            $this->cabangForm['telepon'] = NomorTeleponIndonesia::standar($this->cabangForm['telepon']);
        }

        if ($this->cabangForm['id']) {
            Cabang::findOrFail($this->cabangForm['id'])->update($this->cabangForm);
        } else {
            Cabang::create($this->cabangForm);
        }

        $this->showCabangModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Cabang disimpan']);
    }

    /**
     * Hapus cabang. Cabang hampir selalu punya referensi (transaksi, jurnal,
     * tiket servis, user) — semua itu riwayat akuntansi/layanan, jadi kalau
     * masih direferensikan cabang hanya dinonaktifkan, tidak dihapus permanen
     * (pola sama dengan hapusKategori / hapusKualitas).
     */
    public function hapusCabang(int $id): void
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin menghapus cabang.')) {
            return;
        }

        $cabang = Cabang::findOrFail($id);

        $gudang = DB::table('gudang')->where('cabang_id', $id)->count();
        $user = DB::table('user_cabang')->where('cabang_id', $id)->count();
        $transaksi = DB::table('transaksi')->where('cabang_id', $id)->count();
        $piutang = DB::table('piutang')->where('cabang_id', $id)->count();
        $utang = DB::table('utang')->where('cabang_id', $id)->count();
        $jurnal = DB::table('jurnal_akuntansi')->where('cabang_id', $id)->count();
        $tiket = DB::table('tiket_servis')->where('cabang_id', $id)->count();

        $total = $gudang + $user + $transaksi + $piutang + $utang + $jurnal + $tiket;

        if ($total > 0) {
            $cabang->update(['is_active' => false]);
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Cabang '{$cabang->kode}' masih memiliki {$total} data terkait ({$gudang} gudang, {$user} user, {$transaksi} transaksi, {$piutang} piutang, {$utang} utang, {$jurnal} jurnal, {$tiket} tiket servis). Status dinonaktifkan (tidak dihapus permanen).",
            ]);

            return;
        }

        $kode = $cabang->kode;
        $cabang->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => "Cabang '{$kode}' berhasil dihapus"]);
    }

    // ===== GUDANG =====
    public function openGudangModal(?int $id = null): void
    {
        if ($id) {
            $g = Gudang::findOrFail($id);
            $this->gudangForm = [
                'id' => $g->id,
                'cabang_id' => $g->cabang_id,
                'nama' => $g->nama,
                'kode' => $g->kode,
                'is_active' => (bool) $g->is_active,
                'is_default' => (bool) ($g->is_default ?? false),
            ];
        } else {
            $defaultCabangId = session('cabang_id') ?? auth()->user()?->cabang_id ?? Cabang::first()?->id;
            $this->gudangForm = [
                'id' => null,
                'cabang_id' => $defaultCabangId,
                'nama' => '',
                'kode' => '',
                'is_active' => true,
                'is_default' => false,
            ];
        }
        $this->showGudangModal = true;
    }

    public function saveGudang(): void
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin mengelola gudang.')) {
            return;
        }

        $this->validate([
            'gudangForm.cabang_id' => 'required|exists:cabang,id',
            'gudangForm.nama' => 'required|string|max:255',
            'gudangForm.kode' => 'required|string|max:20|unique:gudang,kode,'.($this->gudangForm['id'] ?? 'NULL'),
            'gudangForm.is_active' => 'boolean',
            'gudangForm.is_default' => 'boolean',
        ]);

        $cabangId = (int) $this->gudangForm['cabang_id'];
        $isDefault = (bool) ($this->gudangForm['is_default'] ?? false);

        DB::transaction(function () use ($cabangId, $isDefault) {
            if ($isDefault) {
                // Cabut status default dari gudang lain pada cabang yang sama
                Gudang::where('cabang_id', $cabangId)->update(['is_default' => false]);
            }

            if ($this->gudangForm['id']) {
                $gudang = Gudang::findOrFail($this->gudangForm['id']);
                if ($gudang->is_default && ! ($this->gudangForm['is_active'] ?? true)) {
                    $this->gudangForm['is_active'] = true;
                }
                $gudang->update($this->gudangForm);
            } else {
                if (! Gudang::where('cabang_id', $cabangId)->exists()) {
                    $this->gudangForm['is_default'] = true;
                }
                Gudang::create($this->gudangForm);
            }
        });

        $this->showGudangModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Gudang berhasil disimpan']);
    }

    /**
     * Hapus gudang. Jika gudang memiliki stok atau riwayat data terkait,
     * seluruh stok fisik digabungkan (merger akumulatif) dan referensi operasional
     * dialihkan secara atomik ke gudang default cabang via model deleting hook.
     */
    public function hapusGudang(int $id): void
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin menghapus gudang.')) {
            return;
        }

        $gudang = Gudang::findOrFail($id);

        if ($gudang->is_default) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Gudang '{$gudang->nama}' adalah gudang default cabang dan tidak dapat dihapus.",
            ]);

            return;
        }

        $stokCount = DB::table('stok_items')->where('gudang_id', $id)->count();
        if ($stokCount > 0) {
            $gudang->update(['is_active' => false]);
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Gudang '{$gudang->nama}' masih memiliki {$stokCount} data stok. Status dinonaktifkan (tidak dihapus permanen).",
            ]);

            return;
        }

        $kode = $gudang->kode;
        $nama = $gudang->nama;
        try {
            DB::transaction(function () use ($gudang) {
                $gudang->delete();
            });

            $pesan = "Gudang '{$nama}' ({$kode}) berhasil dihapus.";
            $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal menghapus gudang: '.$e->getMessage()]);
        }
    }

    // ===== RAK =====
    public function openRakModal(?int $id = null): void
    {
        if ($id) {
            $r = Rak::findOrFail($id);
            $this->rakForm = [
                'id' => $r->id,
                'gudang_id' => $r->gudang_id,
                'nama' => $r->nama,
                'kode' => $r->kode,
                'zona' => $r->zona ?? '',
                'is_active' => (bool) ($r->is_active ?? true),
            ];
        } else {
            $cabangId = session('cabang_id');
            $defaultGudangId = $cabangId ? Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id') : null;
            $this->rakForm = [
                'id' => null,
                'gudang_id' => $defaultGudangId,
                'nama' => '',
                'kode' => '',
                'zona' => '',
                'is_active' => true,
            ];
        }
        $this->showRakModal = true;
    }

    public function saveRak(): void
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin mengelola rak.')) {
            return;
        }

        $this->validate([
            'rakForm.gudang_id' => 'required|exists:gudang,id',
            'rakForm.nama' => 'required|string|max:255',
            'rakForm.kode' => 'required|string|max:20|unique:rak,kode,'.($this->rakForm['id'] ?: 'NULL'),
            'rakForm.zona' => 'nullable|string|max:50',
            'rakForm.is_active' => 'boolean',
        ]);

        $gudang = Gudang::find($this->rakForm['gudang_id']);
        $user = auth()->user();
        if ($user && ! $user->hasRole(['super-admin', 'owner'])) {
            $cabangId = session('cabang_id') ?? $user->cabang_id;
            if ($cabangId && $gudang && (int) $gudang->cabang_id !== (int) $cabangId) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda hanya dapat mengelola rak di gudang cabang Anda.']);

                return;
            }
        }

        if ($this->rakForm['id']) {
            Rak::findOrFail($this->rakForm['id'])->update($this->rakForm);
        } else {
            Rak::create($this->rakForm);
        }

        $this->showRakModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Rak berhasil disimpan']);
    }

    public function hapusRak(int $id): void
    {
        if (! $this->boleh('cabang.manage', 'Anda tidak memiliki izin menghapus rak.')) {
            return;
        }

        $rak = Rak::find($id);
        if (! $rak) {
            return;
        }

        $user = auth()->user();
        if ($user && ! $user->hasRole(['super-admin', 'owner'])) {
            $cabangId = session('cabang_id') ?? $user->cabang_id;
            if ($cabangId && $rak->gudang && (int) $rak->gudang->cabang_id !== (int) $cabangId) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda hanya dapat menghapus rak di gudang cabang Anda.']);

                return;
            }
        }

        if (StokItem::where('rak_id', $id)->where('jumlah', '>', 0)->exists()) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Rak '{$rak->nama}' masih berisi stok aktif (jumlah > 0). Pindahkan stok ke rak lain terlebih dahulu.",
            ]);

            return;
        }

        $nama = $rak->nama;
        $rak->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => "Rak '{$nama}' berhasil dihapus"]);
    }

    // ===== MASTER DATA PRODUK & KATALOG =====

    // 1. Kategori
    public function openKategoriModal(?int $id = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($id) {
            $kat = KategoriProduk::findOrFail($id);
            $this->kategoriForm = [
                'id' => $kat->id,
                'nama' => $kat->nama,
                'parent_id' => $kat->parent_id,
                'icon' => $kat->icon,
                'urutan' => $kat->urutan,
                'is_active' => (bool) $kat->is_active,
            ];
        } else {
            $this->kategoriForm = [
                'id' => null,
                'nama' => '',
                'parent_id' => null,
                'icon' => null,
                'urutan' => 0,
                'is_active' => true,
            ];
        }
        $this->showKategoriModal = true;
    }

    public function simpanKategori(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola kategori produk.')) {
            return;
        }

        $this->validate([
            'kategoriForm.nama' => 'required|string|max:255',
            'kategoriForm.parent_id' => 'nullable|exists:kategori_produk,id',
            'kategoriForm.urutan' => 'nullable|integer',
        ]);

        if ($this->kategoriForm['id'] && $this->kategoriForm['parent_id'] == $this->kategoriForm['id']) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kategori tidak bisa menjadi induk untuk dirinya sendiri']);

            return;
        }

        if ($this->kategoriForm['parent_id']) {
            $pId = (int) $this->kategoriForm['parent_id'];
            $parent = KategoriProduk::find($pId);
            if ($parent && $parent->depth >= 2) {
                $this->addError('kategoriForm.parent_id', 'Hirarki kategori maksimal 3 tahap (Kategori Utama → Sub Kategori → Sub-sub Kategori).');
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Hirarki kategori maksimal 3 tahap']);

                return;
            }

            if ($this->kategoriForm['id']) {
                $currentKat = KategoriProduk::find($this->kategoriForm['id']);
                if ($currentKat && in_array($pId, $currentKat->semuaKeturunanIds(), true)) {
                    $this->addError('kategoriForm.parent_id', 'Kategori tidak dapat memilih sub-kategorinya sendiri sebagai induk.');
                    $this->dispatch('alert', ['type' => 'error', 'message' => 'Kategori tidak dapat memilih sub-kategorinya sendiri sebagai induk']);

                    return;
                }
            }
        }

        $nama = trim($this->kategoriForm['nama']);
        $parentId = $this->kategoriForm['parent_id'] ? (int) $this->kategoriForm['parent_id'] : null;
        $id = $this->kategoriForm['id'] ? (int) $this->kategoriForm['id'] : null;

        $duplikat = KategoriProduk::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
            ->where(function ($q) use ($parentId) {
                if ($parentId === null) {
                    $q->whereNull('parent_id');
                } else {
                    $q->where('parent_id', $parentId);
                }
            })
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($duplikat) {
            $this->addError('kategoriForm.nama', "Kategori '{$nama}' sudah ada pada jenjang ini.");
            $this->dispatch('alert', ['type' => 'error', 'message' => "Kategori '{$nama}' sudah ada pada jenjang ini"]);

            return;
        }

        // Auto-assign urutan jika kosong/0: ambil max urutan sibling + 1
        $urutan = (int) ($this->kategoriForm['urutan'] ?? 0);
        if ($urutan <= 0) {
            $maxUrutan = KategoriProduk::where('parent_id', $parentId)
                ->when($id, fn ($q) => $q->where('id', '!=', $id))
                ->max('urutan') ?? 0;
            $urutan = $maxUrutan + 1;
        }

        if ($this->kategoriForm['id']) {
            $kat = KategoriProduk::findOrFail($this->kategoriForm['id']);
            $kat->update([
                'nama' => $this->kategoriForm['nama'],
                'parent_id' => $this->kategoriForm['parent_id'] ?: null,
                'icon' => $this->kategoriForm['icon'] ?: null,
                'urutan' => $urutan,
                'is_active' => (bool) $this->kategoriForm['is_active'],
            ]);
        } else {
            KategoriProduk::create([
                'nama' => $this->kategoriForm['nama'],
                'parent_id' => $this->kategoriForm['parent_id'] ?: null,
                'icon' => $this->kategoriForm['icon'] ?: null,
                'urutan' => $urutan,
                'is_active' => (bool) $this->kategoriForm['is_active'],
            ]);
        }

        $this->showKategoriModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Kategori produk disimpan']);
    }

    /**
     * Reorder kategori berdasarkan array ID berurutan (drag-and-drop / manual).
     * Hanya mengubah urutan dalam satu level parent yang sama.
     */
    public function reorderKategori(array $orderedIds): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola kategori produk.')) {
            return;
        }

        $orderedIds = array_values(array_filter(array_map('intval', $orderedIds)));
        if (empty($orderedIds)) {
            return;
        }

        $kats = KategoriProduk::whereIn('id', $orderedIds)->get()->keyBy('id');

        // Kelompokkan berdasarkan parent_id
        $byParent = [];
        foreach ($orderedIds as $id) {
            if (! isset($kats[$id])) {
                continue;
            }
            $parentId = $kats[$id]->parent_id ?? 0;
            $byParent[$parentId][] = $id;
        }

        foreach ($byParent as $parentId => $ids) {
            $i = 1;
            foreach ($ids as $id) {
                KategoriProduk::where('id', $id)->update(['urutan' => $i++]);
            }
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Urutan kategori diperbarui']);
    }

    public function toggleKategoriStatus(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status kategori produk.')) {
            return;
        }

        $kat = KategoriProduk::findOrFail($id);
        if ($kat->is_default && $kat->is_active) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kategori default Umum harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $kat->update(['is_active' => ! $kat->is_active]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status kategori diubah']);
    }

    public function hapusKategori(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus kategori produk.')) {
            return;
        }

        $kat = KategoriProduk::withCount(['produk', 'children'])->findOrFail($id);

        if ($kat->is_default || $kat->slug === 'umum') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Kategori '{$kat->nama}' adalah kategori default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $pCount = $kat->produk_count;
        $nama = $kat->nama;
        $kat->delete();

        $pesan = "Kategori '{$nama}' berhasil dihapus.";
        if ($pCount > 0) {
            $pesan .= " {$pCount} produk terkait otomatis dialihkan ke kategori default Umum.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // 2. Brand
    public function openBrandModal(?int $id = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($id) {
            $brand = Brand::findOrFail($id);
            $this->brandForm = [
                'id' => $brand->id,
                'nama' => $brand->nama,
                'keterangan' => $brand->keterangan ?? '',
                'is_active' => (bool) $brand->is_active,
            ];
        } else {
            $this->brandForm = ['id' => null, 'nama' => '', 'keterangan' => '', 'is_active' => true];
        }
        $this->showBrandModal = true;
    }

    public function simpanBrand(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola brand produk.')) {
            return;
        }

        $this->validate([
            'brandForm.nama' => 'required|string|max:255',
        ]);

        $nama = trim($this->brandForm['nama']);
        $id = $this->brandForm['id'] ? (int) $this->brandForm['id'] : null;

        $duplikat = Brand::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($duplikat) {
            $this->addError('brandForm.nama', "Brand part '{$nama}' sudah terdaftar.");
            $this->dispatch('alert', ['type' => 'error', 'message' => "Brand part '{$nama}' sudah terdaftar"]);

            return;
        }

        if ($this->brandForm['id']) {
            Brand::findOrFail($this->brandForm['id'])->update([
                'nama' => $this->brandForm['nama'],
                'keterangan' => $this->brandForm['keterangan'] ?: null,
                'is_active' => (bool) $this->brandForm['is_active'],
            ]);
        } else {
            Brand::create([
                'nama' => $this->brandForm['nama'],
                'keterangan' => $this->brandForm['keterangan'] ?: null,
                'is_active' => (bool) $this->brandForm['is_active'],
            ]);
        }

        $this->showBrandModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Brand disimpan']);
    }

    public function toggleBrandStatus(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status brand.')) {
            return;
        }

        $brand = Brand::findOrFail($id);
        if ($brand->is_default && $brand->is_active) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Brand default Tanpa Merek harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $brand->update(['is_active' => ! $brand->is_active]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status brand diubah']);
    }

    public function hapusBrand(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus brand.')) {
            return;
        }

        $brand = Brand::withCount('produk')->findOrFail($id);
        if ($brand->is_default || $brand->nama === 'Tanpa Merek') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Brand '{$brand->nama}' adalah brand default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $pCount = $brand->produk_count;
        $nama = $brand->nama;
        $brand->delete();

        $pesan = "Brand '{$nama}' berhasil dihapus.";
        if ($pCount > 0) {
            $pesan .= " {$pCount} produk terkait otomatis dialihkan ke brand default Tanpa Merek.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // 3. Kualitas
    public function openKualitasModal(?int $id = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($id) {
            $k = KualitasProduk::findOrFail($id);
            $this->kualitasForm = [
                'id' => $k->id,
                'brand_id' => $k->brand_id,
                'nama' => $k->nama,
                'keterangan' => $k->keterangan ?? '',
                'is_active' => (bool) $k->is_active,
            ];
        } else {
            $this->kualitasForm = ['id' => null, 'brand_id' => null, 'nama' => '', 'keterangan' => '', 'is_active' => true];
        }
        $this->showKualitasModal = true;
    }

    public function simpanKualitas(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola tingkat kualitas produk.')) {
            return;
        }

        $this->validate([
            'kualitasForm.nama' => 'required|string|max:255',
            'kualitasForm.brand_id' => 'nullable|exists:brands,id',
        ]);

        $nama = trim($this->kualitasForm['nama']);
        $brandId = ! empty($this->kualitasForm['brand_id']) ? (int) $this->kualitasForm['brand_id'] : null;
        $id = $this->kualitasForm['id'] ? (int) $this->kualitasForm['id'] : null;

        $duplikat = KualitasProduk::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
            ->where(function ($q) use ($brandId) {
                if ($brandId === null) {
                    $q->whereNull('brand_id');
                } else {
                    $q->where('brand_id', $brandId);
                }
            })
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($duplikat) {
            $msg = $brandId
                ? "Tingkat kualitas '{$nama}' untuk brand ini sudah terdaftar."
                : "Tingkat kualitas '{$nama}' (Universal) sudah terdaftar.";
            $this->addError('kualitasForm.nama', $msg);
            $this->dispatch('alert', ['type' => 'error', 'message' => $msg]);

            return;
        }

        $data = [
            'nama' => $this->kualitasForm['nama'],
            'brand_id' => $brandId,
            'keterangan' => $this->kualitasForm['keterangan'] ?: null,
            'is_active' => (bool) $this->kualitasForm['is_active'],
        ];

        if ($this->kualitasForm['id']) {
            KualitasProduk::findOrFail($this->kualitasForm['id'])->update($data);
        } else {
            KualitasProduk::create($data);
        }

        $this->showKualitasModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Tingkat kualitas disimpan']);
    }

    public function toggleKualitasStatus(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status tingkat kualitas.')) {
            return;
        }

        $k = KualitasProduk::findOrFail($id);
        if ($k->is_default && $k->is_active) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kualitas default Standar harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $k->update(['is_active' => ! $k->is_active]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status kualitas diubah']);
    }

    public function hapusKualitas(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus tingkat kualitas.')) {
            return;
        }

        $k = KualitasProduk::withCount('produk')->findOrFail($id);
        if ($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null)) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Kualitas '{$k->nama}' adalah kualitas default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $pCount = $k->produk_count;
        $nama = $k->nama;
        $k->delete();

        $pesan = "Kualitas '{$nama}' berhasil dihapus.";
        if ($pCount > 0) {
            $pesan .= " {$pCount} produk terkait otomatis dialihkan ke kualitas default Standar.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // 4. Satuan
    public function openSatuanModal(?int $id = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($id) {
            $s = SatuanUnit::findOrFail($id);
            $this->satuanForm = [
                'id' => $s->id,
                'kode' => $s->kode,
                'nama' => $s->nama,
                'is_active' => (bool) $s->is_active,
            ];
        } else {
            $this->satuanForm = ['id' => null, 'kode' => '', 'nama' => '', 'is_active' => true];
        }
        $this->showSatuanModal = true;
    }

    public function simpanSatuan(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola satuan unit.')) {
            return;
        }

        $id = $this->satuanForm['id'] ? (int) $this->satuanForm['id'] : null;
        $this->validate([
            'satuanForm.kode' => 'required|string|max:20',
            'satuanForm.nama' => 'required|string|max:100',
        ]);

        $kode = strtolower(trim($this->satuanForm['kode']));
        $nama = trim($this->satuanForm['nama']);

        $duplikatKode = SatuanUnit::whereRaw('LOWER(TRIM(kode)) = ?', [$kode])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();
        if ($duplikatKode) {
            $this->addError('satuanForm.kode', "Kode satuan '{$kode}' sudah digunakan.");
            $this->dispatch('alert', ['type' => 'error', 'message' => "Kode satuan '{$kode}' sudah digunakan"]);

            return;
        }

        $duplikatNama = SatuanUnit::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($nama)])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();
        if ($duplikatNama) {
            $this->addError('satuanForm.nama', "Nama satuan '{$nama}' sudah terdaftar.");
            $this->dispatch('alert', ['type' => 'error', 'message' => "Nama satuan '{$nama}' sudah terdaftar"]);

            return;
        }

        if ($this->satuanForm['id']) {
            SatuanUnit::findOrFail($this->satuanForm['id'])->update([
                'kode' => $kode,
                'nama' => $this->satuanForm['nama'],
                'is_active' => (bool) $this->satuanForm['is_active'],
            ]);
        } else {
            SatuanUnit::create([
                'kode' => $kode,
                'nama' => $this->satuanForm['nama'],
                'is_active' => (bool) $this->satuanForm['is_active'],
            ]);
        }

        $this->showSatuanModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Satuan unit disimpan']);
    }

    public function toggleSatuanStatus(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status satuan unit.')) {
            return;
        }

        $s = SatuanUnit::findOrFail($id);
        if ($s->is_default && $s->is_active) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Satuan default pcs harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $s->update(['is_active' => ! $s->is_active]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status satuan diubah']);
    }

    public function hapusSatuan(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus satuan unit.')) {
            return;
        }

        $s = SatuanUnit::findOrFail($id);
        if ($s->is_default || strtolower($s->kode) === 'pcs') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Satuan '{$s->kode}' adalah satuan default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $terpakai = Produk::where('satuan', $s->kode)->orWhere('satuan_beli', $s->kode)->count();
        $kode = $s->kode;
        $s->delete();

        $pesan = "Satuan '{$kode}' berhasil dihapus.";
        if ($terpakai > 0) {
            $pesan .= " {$terpakai} produk terkait otomatis dialihkan ke satuan default pcs.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // 5. Kondisi (JSON via KonfigurasiService)
    public function openKondisiModal(?string $kode = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($kode) {
            $list = $this->getKondisiList();
            $item = collect($list)->firstWhere('kode', $kode);
            if ($item) {
                $this->kondisiForm = [
                    'kode' => $item['kode'],
                    'nama' => $item['nama'],
                    'warna' => $item['warna'] ?? 'emerald',
                    'hex' => $item['hex'] ?? '#10b981',
                    'keterangan' => $item['keterangan'] ?? '',
                    'is_active' => (bool) ($item['is_active'] ?? true),
                    'is_edit' => true,
                ];
            }
        } else {
            $this->kondisiForm = [
                'kode' => '',
                'nama' => '',
                'warna' => 'emerald',
                'hex' => '#10b981',
                'keterangan' => '',
                'is_active' => true,
                'is_edit' => false,
            ];
        }
        $this->showKondisiModal = true;
    }

    public function simpanKondisi(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola kondisi produk.')) {
            return;
        }

        $this->validate([
            'kondisiForm.nama' => 'required|string|max:100',
        ]);

        $warnaMap = [
            'emerald' => '#10b981',
            'blue' => '#3b82f6',
            'cyan' => '#06b6d4',
            'amber' => '#f59e0b',
            'rose' => '#ef4444',
            'purple' => '#a855f7',
            'slate' => '#64748b',
        ];
        $warna = $this->kondisiForm['warna'] ?? 'emerald';
        $hex = $warnaMap[$warna] ?? ($this->kondisiForm['hex'] ?? '#10b981');
        $keterangan = trim($this->kondisiForm['keterangan'] ?? '');

        $list = $this->getKondisiList();
        $nama = trim($this->kondisiForm['nama']);
        $isEdit = (bool) ($this->kondisiForm['is_edit'] ?? false);
        $kode = $isEdit
            ? $this->kondisiForm['kode']
            : (Str::slug($this->kondisiForm['kode'] ?: $nama, '_') ?: 'k_'.time());

        foreach ($list as $item) {
            if (! $isEdit && strtolower($item['kode']) === strtolower($kode)) {
                $this->addError('kondisiForm.kode', "Kode kondisi '{$kode}' sudah ada.");
                $this->dispatch('alert', ['type' => 'error', 'message' => "Kode kondisi '{$kode}' sudah ada"]);

                return;
            }
            if ((! $isEdit || $item['kode'] !== $kode) && strtolower(trim($item['nama'])) === strtolower($nama)) {
                $this->addError('kondisiForm.nama', "Kondisi dengan nama '{$nama}' sudah ada.");
                $this->dispatch('alert', ['type' => 'error', 'message' => "Kondisi dengan nama '{$nama}' sudah ada"]);

                return;
            }
        }

        $ada = false;
        foreach ($list as &$item) {
            if ($item['kode'] === $kode) {
                $item['nama'] = $nama;
                $item['warna'] = $warna;
                $item['hex'] = $hex;
                $item['keterangan'] = $keterangan;
                $item['is_active'] = (bool) $this->kondisiForm['is_active'];
                $ada = true;
                break;
            }
        }
        if (! $ada) {
            $list[] = [
                'kode' => $kode,
                'nama' => $nama,
                'warna' => $warna,
                'hex' => $hex,
                'keterangan' => $keterangan,
                'is_active' => (bool) $this->kondisiForm['is_active'],
            ];
        }

        app(KonfigurasiService::class)->set('master_produk_kondisi_list', array_values($list));

        // [RBAC] Kondisi produk disimpan sebagai JSON di KonfigurasiService —
        // tidak ada model Eloquent, jadi LogsActivity tidak bisa men-log.
        // Catat manual lewat AuditService (helper yang sudah dipakai komponen ini).
        app(AuditService::class)->catat(
            'KondisiProduk',
            $ada ? 'update' : 'create',
            null,
            "Kondisi produk '{$kode}' ({$nama}) disimpan",
            null,
            ['kode' => $kode, 'nama' => $nama, 'warna' => $warna, 'keterangan' => $keterangan, 'is_active' => (bool) $this->kondisiForm['is_active']]
        );

        $this->showKondisiModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Kondisi produk disimpan']);
    }

    public function toggleKondisiStatus(string $kode): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status kondisi produk.')) {
            return;
        }

        if (strtolower($kode) === 'baru') {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kondisi default Baru harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $list = $this->getKondisiList();
        $statusBaru = null;
        foreach ($list as &$item) {
            if ($item['kode'] === $kode) {
                $item['is_active'] = ! ($item['is_active'] ?? true);
                $statusBaru = (bool) $item['is_active'];
                break;
            }
        }
        app(KonfigurasiService::class)->set('master_produk_kondisi_list', array_values($list));

        if ($statusBaru !== null) {
            app(AuditService::class)->catat(
                'KondisiProduk',
                'update',
                null,
                "Kondisi produk '{$kode}' → ".($statusBaru ? 'aktif' : 'nonaktif')
            );
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status kondisi diubah']);
    }

    public function hapusKondisi(string $kode): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus kondisi produk.')) {
            return;
        }

        if (strtolower($kode) === 'baru') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Kondisi 'Baru' adalah kondisi default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $terpakai = Produk::where('kondisi', $kode)->count();
        if ($terpakai > 0) {
            Produk::where('kondisi', $kode)->update(['kondisi' => 'baru']);
        }

        $list = collect($this->getKondisiList())->reject(fn ($i) => $i['kode'] === $kode)->values()->all();
        app(KonfigurasiService::class)->set('master_produk_kondisi_list', $list);

        app(AuditService::class)->catat('KondisiProduk', 'delete', null, "Kondisi produk '{$kode}' dihapus. {$terpakai} produk dialihkan ke 'baru'.");

        $pesan = "Kondisi '{$kode}' berhasil dihapus.";
        if ($terpakai > 0) {
            $pesan .= " {$terpakai} produk terkait otomatis dialihkan ke kondisi default Baru.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    /**
     * [RBAC] Set status satu kondisi tanpa dispatch alert — dipakai hapusKondisi
     * supaya hanya satu pesan (warning) terkirim, bukan dua.
     */
    private function setKondisiAktif(string $kode, bool $aktif): void
    {
        $list = [];
        $ditemukan = false;
        foreach ($this->getKondisiList() as $item) {
            if ($item['kode'] === $kode) {
                $item['is_active'] = $aktif;
                $ditemukan = true;
            }
            $list[] = $item;
        }

        app(KonfigurasiService::class)->set('master_produk_kondisi_list', $list);

        if ($ditemukan) {
            app(AuditService::class)->catat(
                'KondisiProduk',
                'update',
                null,
                "Kondisi produk '{$kode}' → ".($aktif ? 'aktif' : 'nonaktif')
            );
        }
    }

    private function getKondisiList(): array
    {
        $config = app(KonfigurasiService::class);
        $saved = $config->get('master_produk_kondisi_list');

        $defaultKondisi = [
            ['kode' => 'baru', 'nama' => 'Baru', 'warna' => 'emerald', 'hex' => '#10b981', 'keterangan' => 'Baru (Segel Pabrik / Fresh Stock)', 'is_active' => true, 'is_default' => true],
            ['kode' => 'oem', 'nama' => 'OEM', 'warna' => 'blue', 'hex' => '#3b82f6', 'keterangan' => 'OEM (Original Equipment Manufacturer)', 'is_active' => true, 'is_default' => false],
            ['kode' => 'compatible', 'nama' => 'Compatible', 'warna' => 'cyan', 'hex' => '#06b6d4', 'keterangan' => 'Compatible (Part Pihak Ketiga Berkualitas)', 'is_active' => true, 'is_default' => false],
            ['kode' => 'bekas', 'nama' => 'Bekas / Copotan', 'warna' => 'amber', 'hex' => '#f59e0b', 'keterangan' => 'Bekas / Copotan Unit Mesin Normal', 'is_active' => true, 'is_default' => false],
            ['kode' => 'rusak', 'nama' => 'Rusak / Kanibal', 'warna' => 'rose', 'hex' => '#ef4444', 'keterangan' => 'Rusak / Bahan Kanibal Part Teknisi', 'is_active' => true, 'is_default' => false],
        ];

        $defMap = collect($defaultKondisi)->keyBy('kode');

        $list = (is_array($saved) && ! empty($saved))
            ? array_values(array_map(function ($k) use ($defMap) {
                $kode = $k['kode'] ?? 'baru';
                $def = $defMap->get($kode);

                return [
                    'kode' => $kode,
                    'nama' => $k['nama'] ?? 'Baru',
                    'warna' => $k['warna'] ?? ($def['warna'] ?? 'emerald'),
                    'hex' => $k['hex'] ?? ($def['hex'] ?? '#10b981'),
                    'keterangan' => $k['keterangan'] ?? ($def['keterangan'] ?? 'Kondisi Suku Cadang'),
                    'is_active' => (bool) ($k['is_active'] ?? true),
                    'is_default' => $kode === 'baru' || (bool) ($k['is_default'] ?? false),
                ];
            }, $saved))
            : $defaultKondisi;

        if (! collect($list)->contains('kode', 'baru')) {
            array_unshift($list, $defaultKondisi[0]);
        }

        return $list;
    }

    // 5b. Master Merk HP
    public function openMerkHpModal(?string $merk = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        $this->merkHpForm = [
            'old_merk' => $merk ?: '',
            'merk' => $merk ?: '',
        ];
        $this->showMerkHpModal = true;
    }

    public function simpanMerkHp(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola merk HP.')) {
            return;
        }

        $this->validate([
            'merkHpForm.merk' => 'required|string|max:100',
        ]);

        $newMerk = trim($this->merkHpForm['merk']);
        $oldMerk = trim($this->merkHpForm['old_merk']);

        if ($oldMerk !== '') {
            TipeHp::where('merk', $oldMerk)->update(['merk' => $newMerk]);
            $this->dispatch('alert', ['type' => 'success', 'message' => "Merk HP '{$oldMerk}' berhasil diubah menjadi '{$newMerk}'"]);
        } else {
            $exists = TipeHp::whereRaw('LOWER(TRIM(merk)) = ?', [strtolower($newMerk)])->exists();
            if ($exists) {
                $this->addError('merkHpForm.merk', "Merk HP '{$newMerk}' sudah terdaftar.");

                return;
            }
            TipeHp::create([
                'merk' => $newMerk,
                'model' => 'Semua Tipe',
                'nama' => "{$newMerk} Semua Tipe",
                'is_active' => true,
            ]);
            $this->dispatch('alert', ['type' => 'success', 'message' => "Merk HP '{$newMerk}' berhasil ditambahkan"]);
        }

        $this->showMerkHpModal = false;
    }

    public function hapusMerkHp(string $merk): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus merk HP.')) {
            return;
        }

        if (strtolower(trim($merk)) === 'universal') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Merk HP 'Universal' adalah merk default sistem dan tidak dapat dihapus.",
            ]);

            return;
        }

        $tipes = TipeHp::where('merk', $merk)->get();
        $totalProduk = 0;
        foreach ($tipes as $tipe) {
            $totalProduk += DB::table('kompatibilitas_produk_tipe_hp')->where('tipe_hp_id', $tipe->id)->count();
            $tipe->delete();
        }

        $pesan = "Merk HP '{$merk}' beserta {$tipes->count()} tipe HP berhasil dihapus.";
        if ($totalProduk > 0) {
            $pesan .= ' Seluruh produk terkait otomatis dialihkan ke tipe HP default Universal.';
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // 6. Tipe HP
    public function openTipeHpModal(?int $id = null): void
    {
        if (! $this->bolehBuka(self::PERM_MASTER_PRODUK)) {
            return;
        }

        if ($id) {
            $t = TipeHp::findOrFail($id);
            $this->tipeHpForm = [
                'id' => $t->id,
                'merk' => $t->merk,
                'model' => $t->model,
                'kode_produk' => $t->kode_produk ?? '',
                'nama' => $t->nama ?? '',
                'is_active' => (bool) $t->is_active,
            ];
            $this->tipeHpSelectedMerk = $t->merk;
            $this->tipeHpSelectedModel = $t->model;
        } else {
            $this->tipeHpForm = ['id' => null, 'merk' => '', 'model' => '', 'kode_produk' => '', 'nama' => '', 'is_active' => true];
            $this->tipeHpSelectedMerk = '';
            $this->tipeHpSelectedModel = '';
        }
        $this->showTipeHpModal = true;
    }

    public function updatedTipeHpSelectedMerk($value): void
    {
        if ($value && $value !== '__custom__') {
            $this->tipeHpForm['merk'] = $value;
        } elseif ($value === '__custom__') {
            $this->tipeHpForm['merk'] = '';
        }
        $this->tipeHpSelectedModel = '';
        $this->tipeHpForm['model'] = '';
    }

    public function updatedTipeHpSelectedModel($value): void
    {
        if ($value && $value !== '__custom__') {
            $this->tipeHpForm['model'] = $value;
        } elseif ($value === '__custom__') {
            $this->tipeHpForm['model'] = '';
        }
    }

    public function simpanTipeHp(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengelola tipe HP.')) {
            return;
        }

        if (! empty($this->tipeHpSelectedMerk) && $this->tipeHpSelectedMerk !== '__custom__' && empty($this->tipeHpForm['merk'])) {
            $this->tipeHpForm['merk'] = $this->tipeHpSelectedMerk;
        }
        if (! empty($this->tipeHpSelectedModel) && $this->tipeHpSelectedModel !== '__custom__' && empty($this->tipeHpForm['model'])) {
            $this->tipeHpForm['model'] = $this->tipeHpSelectedModel;
        }

        $this->validate([
            'tipeHpForm.merk' => 'required|string|max:100',
            'tipeHpForm.model' => 'required|string|max:100',
            'tipeHpForm.kode_produk' => 'nullable|string|max:100',
        ]);

        $merk = trim($this->tipeHpForm['merk']);
        $model = trim($this->tipeHpForm['model']);
        $kodeProduk = trim((string) ($this->tipeHpForm['kode_produk'] ?? '')) ?: null;
        $id = $this->tipeHpForm['id'] ? (int) $this->tipeHpForm['id'] : null;

        $duplikatQuery = TipeHp::whereRaw('LOWER(TRIM(merk)) = ? AND LOWER(TRIM(model)) = ?', [strtolower($merk), strtolower($model)])
            ->when($id, fn ($q) => $q->where('id', '!=', $id));

        if ($kodeProduk) {
            $duplikatQuery->whereRaw('LOWER(TRIM(kode_produk)) = ?', [strtolower($kodeProduk)]);
        } else {
            $duplikatQuery->where(fn ($q) => $q->whereNull('kode_produk')->orWhere('kode_produk', ''));
        }

        $duplikat = $duplikatQuery->exists();

        if ($duplikat) {
            $labelDuplikat = $kodeProduk ? "{$merk} {$model} ({$kodeProduk})" : "{$merk} {$model}";
            $this->addError('tipeHpForm.model', "Tipe HP '{$labelDuplikat}' sudah terdaftar.");
            $this->dispatch('alert', ['type' => 'error', 'message' => "Tipe HP '{$labelDuplikat}' sudah terdaftar"]);

            return;
        }

        $nama = trim($this->tipeHpForm['nama']);
        if ($nama === '') {
            $nama = TipeHp::formatNamaTampilan($merk, $model, null, $kodeProduk);
        }

        if ($this->tipeHpForm['id']) {
            TipeHp::findOrFail($this->tipeHpForm['id'])->update([
                'merk' => $this->tipeHpForm['merk'],
                'model' => $this->tipeHpForm['model'],
                'kode_produk' => $kodeProduk,
                'nama' => $nama,
                'is_active' => (bool) $this->tipeHpForm['is_active'],
            ]);
        } else {
            TipeHp::create([
                'merk' => $this->tipeHpForm['merk'],
                'model' => $this->tipeHpForm['model'],
                'kode_produk' => $kodeProduk,
                'nama' => $nama,
                'is_active' => (bool) $this->tipeHpForm['is_active'],
            ]);
        }

        $this->showTipeHpModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Tipe HP berhasil disimpan']);
    }

    public function toggleTipeHpStatus(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status tipe HP.')) {
            return;
        }

        $t = TipeHp::findOrFail($id);
        if ($t->is_default && $t->is_active) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tipe HP default Universal harus tetap aktif sebagai fallback produk.']);

            return;
        }

        $t->update(['is_active' => ! $t->is_active]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Status tipe HP diubah']);
    }

    public function hapusTipeHp(int $id): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus tipe HP.')) {
            return;
        }

        $t = TipeHp::withCount('produk')->findOrFail($id);
        if ($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP')) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Tipe HP default sistem tidak dapat dihapus.',
            ]);

            return;
        }

        $pCount = $t->produk_count;
        $nama = $t->nama_tampilan;
        $t->delete();

        $pesan = "Tipe HP '{$nama}' berhasil dihapus.";
        if ($pCount > 0) {
            $pesan .= " {$pCount} produk terkait otomatis dialihkan ke tipe HP default Universal.";
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    // -------------------------------------------------------------
    // Batch Aksi Master Atribut Produk & Part (T-Batch)
    // -------------------------------------------------------------

    public function toggleSelectAll(string $subTab, array $allKeys): void
    {
        switch ($subTab) {
            case 'kategori':
                $allInt = array_values(array_map('intval', $allKeys));
                $this->selectedKategoriIds = count($this->selectedKategoriIds) === count($allInt) ? [] : $allInt;
                break;
            case 'brand':
                $allInt = array_values(array_map('intval', $allKeys));
                $this->selectedBrandIds = count($this->selectedBrandIds) === count($allInt) ? [] : $allInt;
                break;
            case 'kualitas':
                $allInt = array_values(array_map('intval', $allKeys));
                $this->selectedKualitasIds = count($this->selectedKualitasIds) === count($allInt) ? [] : $allInt;
                break;
            case 'satuan':
                $allInt = array_values(array_map('intval', $allKeys));
                $this->selectedSatuanIds = count($this->selectedSatuanIds) === count($allInt) ? [] : $allInt;
                break;
            case 'kondisi':
                $allStr = array_values(array_map('strval', $allKeys));
                $this->selectedKondisiKodes = count($this->selectedKondisiKodes) === count($allStr) ? [] : $allStr;
                break;
            case 'tipe_hp':
                $allInt = array_values(array_map('intval', $allKeys));
                $this->selectedTipeHpIds = count($this->selectedTipeHpIds) === count($allInt) ? [] : $allInt;
                break;
        }
    }

    public function clearSelection(): void
    {
        $this->selectedKategoriIds = [];
        $this->selectedBrandIds = [];
        $this->selectedKualitasIds = [];
        $this->selectedSatuanIds = [];
        $this->selectedKondisiKodes = [];
        $this->selectedTipeHpIds = [];
    }

    public function batchSetStatus(bool $status): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengubah status atribut.')) {
            return;
        }

        $sub = $this->masterProdukSubTab;
        $count = 0;

        switch ($sub) {
            case 'kategori':
                $q = KategoriProduk::whereIn('id', $this->selectedKategoriIds);
                if (! $status) {
                    $q->where('is_default', false)->where('slug', '!=', 'umum');
                }
                $count = $q->update(['is_active' => $status]);
                $this->selectedKategoriIds = [];
                break;
            case 'brand':
                $q = Brand::whereIn('id', $this->selectedBrandIds);
                if (! $status) {
                    $q->where('is_default', false)->where('nama', '!=', 'Tanpa Merek');
                }
                $count = $q->update(['is_active' => $status]);
                $this->selectedBrandIds = [];
                break;
            case 'kualitas':
                $q = KualitasProduk::whereIn('id', $this->selectedKualitasIds);
                if (! $status) {
                    $q->where('is_default', false)->whereNot(fn ($sq) => $sq->where('nama', 'Standar')->whereNull('brand_id'));
                }
                $count = $q->update(['is_active' => $status]);
                $this->selectedKualitasIds = [];
                break;
            case 'satuan':
                $q = SatuanUnit::whereIn('id', $this->selectedSatuanIds);
                if (! $status) {
                    $q->where('is_default', false)->whereRaw('LOWER(kode) != ?', ['pcs']);
                }
                $count = $q->update(['is_active' => $status]);
                $this->selectedSatuanIds = [];
                break;
            case 'kondisi':
                $list = $this->getKondisiList();
                foreach ($list as &$item) {
                    if (in_array($item['kode'], $this->selectedKondisiKodes, true)) {
                        if (! $status && ($item['kode'] === 'baru' || ! empty($item['is_default']))) {
                            continue;
                        }
                        $item['is_active'] = $status;
                        $count++;
                    }
                }
                app(KonfigurasiService::class)->set('master_produk_kondisi_list', array_values($list));
                $this->selectedKondisiKodes = [];
                break;
            case 'tipe_hp':
                $q = TipeHp::whereIn('id', $this->selectedTipeHpIds);
                if (! $status) {
                    $q->where('is_default', false)->whereNot(fn ($sq) => $sq->where('merk', 'Universal')->where('model', 'Semua Tipe HP'));
                }
                $count = $q->update(['is_active' => $status]);
                $this->selectedTipeHpIds = [];
                break;
        }

        $label = $status ? 'Aktif' : 'Nonaktif';
        $this->dispatch('alert', ['type' => 'success', 'message' => "{$count} item berhasil diset {$label}"]);
    }

    public function batchHapus(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin menghapus master atribut.')) {
            return;
        }

        $sub = $this->masterProdukSubTab;
        $deleted = 0;
        $skippedDefault = 0;

        switch ($sub) {
            case 'kategori':
                $kats = KategoriProduk::whereIn('id', $this->selectedKategoriIds)->get();
                foreach ($kats as $kat) {
                    if ($kat->is_default || $kat->slug === 'umum') {
                        $skippedDefault++;

                        continue;
                    }
                    $kat->delete();
                    $deleted++;
                }
                $this->selectedKategoriIds = [];
                break;

            case 'brand':
                $brands = Brand::whereIn('id', $this->selectedBrandIds)->get();
                foreach ($brands as $brand) {
                    if ($brand->is_default || $brand->nama === 'Tanpa Merek') {
                        $skippedDefault++;

                        continue;
                    }
                    $hasProduk = DB::table('produk')->where('brand_id', $brand->id)->exists();
                    if ($hasProduk) {
                        $brand->update(['is_active' => false]);
                    } else {
                        $brand->delete();
                    }
                    $deleted++;
                }
                $this->selectedBrandIds = [];
                break;

            case 'kualitas':
                $listK = KualitasProduk::whereIn('id', $this->selectedKualitasIds)->get();
                foreach ($listK as $k) {
                    if ($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null)) {
                        $skippedDefault++;

                        continue;
                    }
                    $k->delete();
                    $deleted++;
                }
                $this->selectedKualitasIds = [];
                break;

            case 'satuan':
                $satuans = SatuanUnit::whereIn('id', $this->selectedSatuanIds)->get();
                foreach ($satuans as $s) {
                    if ($s->is_default || strtolower($s->kode) === 'pcs') {
                        $skippedDefault++;

                        continue;
                    }
                    $s->delete();
                    $deleted++;
                }
                $this->selectedSatuanIds = [];
                break;

            case 'kondisi':
                $list = $this->getKondisiList();
                $newList = [];
                foreach ($list as $item) {
                    if (in_array($item['kode'], $this->selectedKondisiKodes, true)) {
                        if ($item['kode'] === 'baru' || ! empty($item['is_default'])) {
                            $newList[] = $item;
                            $skippedDefault++;

                            continue;
                        }
                        Produk::where('kondisi', $item['kode'])->update(['kondisi' => 'baru']);
                        $deleted++;
                    } else {
                        $newList[] = $item;
                    }
                }
                app(KonfigurasiService::class)->set('master_produk_kondisi_list', array_values($newList));
                $this->selectedKondisiKodes = [];
                break;

            case 'tipe_hp':
                $tipes = TipeHp::whereIn('id', $this->selectedTipeHpIds)->get();
                foreach ($tipes as $t) {
                    if ($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP')) {
                        $skippedDefault++;

                        continue;
                    }
                    $t->delete();
                    $deleted++;
                }
                $this->selectedTipeHpIds = [];
                break;
        }

        $pesan = "Batch hapus selesai: {$deleted} item berhasil dihapus dan produk terkait dialihkan ke atribut default.";
        if ($skippedDefault > 0) {
            $pesan .= " ({$skippedDefault} item default sistem dilindungi dan tidak dihapus).";
        }
        $this->dispatch('alert', ['type' => $deleted > 0 ? 'success' : 'warning', 'message' => $pesan]);
    }

    public function openBatchEditModal(): void
    {
        $this->batchEditForm = [
            'ubah_status' => false,
            'status' => true,
            'ubah_parent' => false,
            'parent_id' => null,
            'ubah_brand' => false,
            'brand_id' => null,
            'ubah_merk' => false,
            'merk' => '',
        ];
        $this->showBatchEditModal = true;
    }

    public function simpanBatchEdit(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengedit master atribut.')) {
            return;
        }

        $sub = $this->masterProdukSubTab;
        $updated = 0;

        switch ($sub) {
            case 'kategori':
                $kats = KategoriProduk::whereIn('id', $this->selectedKategoriIds)->get();
                foreach ($kats as $kat) {
                    $updates = [];
                    if (! empty($this->batchEditForm['ubah_status'])) {
                        $updates['is_active'] = (bool) $this->batchEditForm['status'];
                    }
                    if (! empty($this->batchEditForm['ubah_parent'])) {
                        $parentId = $this->batchEditForm['parent_id'] ? (int) $this->batchEditForm['parent_id'] : null;
                        if ($parentId !== (int) $kat->id) {
                            $updates['parent_id'] = $parentId;
                        }
                    }
                    if (! empty($updates)) {
                        $kat->update($updates);
                        $updated++;
                    }
                }
                $this->selectedKategoriIds = [];
                break;

            case 'brand':
                if (! empty($this->batchEditForm['ubah_status'])) {
                    $updated = Brand::whereIn('id', $this->selectedBrandIds)
                        ->update(['is_active' => (bool) $this->batchEditForm['status']]);
                }
                $this->selectedBrandIds = [];
                break;

            case 'kualitas':
                $listK = KualitasProduk::whereIn('id', $this->selectedKualitasIds)->get();
                foreach ($listK as $k) {
                    $updates = [];
                    if (! empty($this->batchEditForm['ubah_status'])) {
                        $updates['is_active'] = (bool) $this->batchEditForm['status'];
                    }
                    if (! empty($this->batchEditForm['ubah_brand'])) {
                        $updates['brand_id'] = $this->batchEditForm['brand_id'] ? (int) $this->batchEditForm['brand_id'] : null;
                    }
                    if (! empty($updates)) {
                        $k->update($updates);
                        $updated++;
                    }
                }
                $this->selectedKualitasIds = [];
                break;

            case 'satuan':
                if (! empty($this->batchEditForm['ubah_status'])) {
                    $updated = SatuanUnit::whereIn('id', $this->selectedSatuanIds)
                        ->update(['is_active' => (bool) $this->batchEditForm['status']]);
                }
                $this->selectedSatuanIds = [];
                break;

            case 'kondisi':
                $list = $this->getKondisiList();
                foreach ($list as &$item) {
                    if (in_array($item['kode'], $this->selectedKondisiKodes, true)) {
                        if (! empty($this->batchEditForm['ubah_status'])) {
                            $item['is_active'] = (bool) $this->batchEditForm['status'];
                            $updated++;
                        }
                    }
                }
                app(KonfigurasiService::class)->set('master_produk_kondisi_list', array_values($list));
                $this->selectedKondisiKodes = [];
                break;

            case 'tipe_hp':
                $tipes = TipeHp::whereIn('id', $this->selectedTipeHpIds)->get();
                foreach ($tipes as $t) {
                    $updates = [];
                    if (! empty($this->batchEditForm['ubah_status'])) {
                        $updates['is_active'] = (bool) $this->batchEditForm['status'];
                    }
                    if (! empty($this->batchEditForm['ubah_merk']) && ! empty(trim($this->batchEditForm['merk']))) {
                        $merkBaru = trim($this->batchEditForm['merk']);
                        $updates['merk'] = $merkBaru;
                        $updates['nama'] = "{$merkBaru} {$t->model}";
                    }
                    if (! empty($updates)) {
                        $t->update($updates);
                        $updated++;
                    }
                }
                $this->selectedTipeHpIds = [];
                break;
        }

        $this->showBatchEditModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => "Batch edit berhasil: {$updated} item diperbarui"]);
    }

    protected function boleh(string $permission, string $pesan = 'Anda tidak memiliki hak akses untuk tindakan ini.'): bool
    {
        if (auth()->user()?->can($permission)) {
            return true;
        }

        $this->dispatch('alert', ['type' => 'error', 'message' => $pesan]);

        return false;
    }

    /**
     * [RBAC] Gerbang master data katalog (kategori, brand, kualitas, satuan,
     * kondisi, tipe HP, jenis servis).
     *
     * Seeder tidak punya permission per-entitas master, jadi memakai fallback
     * yang sudah ada: `pengaturan.manage` (pemilik halaman pengaturan).
     * Super-admin & owner selalu lolos lewat Gate::before di AppServiceProvider
     * sehingga `can()` selalu true untuk mereka.
     *
     * @param  string[]  $permissions
     */
    protected function bolehKatalog(array $permissions, string $pesan): bool
    {
        $user = auth()->user();

        if ($user !== null) {
            foreach ($permissions as $permission) {
                if ($user->can($permission)) {
                    return true;
                }
            }
        }

        $this->dispatch('alert', ['type' => 'error', 'message' => $pesan]);

        return false;
    }

    /**
     * [RBAC] Versi senyap dari bolehKatalog() — untuk aksi pembuka modal
     * (form read-ish). Menolak tanpa mengirim alert agar tidak spam toast.
     *
     * @param  string[]  $permissions
     */
    protected function bolehBuka(array $permissions): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    // ===== Export & Import Master Data (tab export_import) =====

    public function exportData(string $format = 'xlsx')
    {
        $format = in_array(strtolower($format), ['xlsx', 'csv'], true) ? strtolower($format) : 'xlsx';
        $export = new AtributProdukExport(
            mode: 'template',
            cabangId: session('cabang_id')
        );
        $fileName = 'template-atribut-'.now()->format('Ymd-His').'.'.$format;

        return Excel::download($export, $fileName);
    }

    public function exportAtributTarget(string $target, string $format = 'xlsx')
    {
        $target = $target === 'merk_hp' ? 'tipe_hp' : $target;
        $validTargets = ['kategori', 'brand', 'kualitas', 'satuan', 'rak', 'tipe_hp'];
        $spesifikTipe = in_array($target, $validTargets, true) ? $target : null;
        $format = in_array(strtolower($format), ['xlsx', 'csv'], true) ? strtolower($format) : 'xlsx';

        $export = new AtributProdukExport(
            mode: 'data',
            spesifikTipe: $spesifikTipe,
            cabangId: session('cabang_id')
        );
        $fileName = 'data-atribut-'.($spesifikTipe ?: 'all').'-'.now()->format('Ymd-His').'.'.$format;

        return Excel::download($export, $fileName);
    }

    public function downloadTemplateAtributTarget(string $target)
    {
        $target = $target === 'merk_hp' ? 'tipe_hp' : $target;
        $validTargets = ['kategori', 'brand', 'kualitas', 'satuan', 'rak', 'tipe_hp'];
        $spesifikTipe = in_array($target, $validTargets, true) ? $target : null;

        $export = new AtributProdukExport(
            mode: 'template',
            spesifikTipe: $spesifikTipe,
            cabangId: session('cabang_id')
        );
        $fileName = 'template-atribut-'.($spesifikTipe ?: 'all').'.xlsx';

        return Excel::download($export, $fileName);
    }

    public function openImportModalFor(string $target): void
    {
        $this->atributTarget = $target === 'merk_hp' ? 'tipe_hp' : $target;
        $this->atributFile = null;
        $this->atributPreview = [];
        $this->atributImportResult = [];
        $this->atributStep = 'upload';
        $this->showAtributImportModal = true;
    }

    public function closeAtributImportModal(): void
    {
        $this->showAtributImportModal = false;
        $this->cancelImportAtribut();
    }

    public function exportAtribut(string $format = 'xlsx')
    {
        $format = in_array(strtolower($format), ['xlsx', 'csv'], true) ? strtolower($format) : 'xlsx';
        $export = new AtributProdukExport(
            mode: 'data',
            cabangId: session('cabang_id')
        );
        $fileName = 'data-atribut-'.now()->format('Ymd-His').'.'.$format;

        return Excel::download($export, $fileName);
    }

    public function downloadTemplateAtribut()
    {
        $export = new AtributProdukExport(
            mode: 'template',
            cabangId: session('cabang_id')
        );
        $fileName = 'template-atribut.xlsx';

        return Excel::download($export, $fileName);
    }

    public function previewImportAtribut(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengimpor atribut.')) {
            return;
        }

        $this->validate(['atributFile' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        $service = app(ImportAtributService::class);
        $filePath = is_string($this->atributFile) ? $this->atributFile : $this->atributFile->getRealPath();
        $preview = $service->preview($filePath, $this->atributTarget ?? 'all', session('cabang_id'));

        $this->atributPreview = $preview;
        $this->atributStep = 'preview';
    }

    public function commitImportAtribut(): void
    {
        if (! $this->bolehKatalog(self::PERM_MASTER_PRODUK, 'Anda tidak memiliki izin mengimpor atribut.')) {
            return;
        }

        $service = app(ImportAtributService::class);
        $result = $service->execute($this->atributPreview['items'] ?? [], session('cabang_id'));

        $this->atributImportResult = $result;
        $this->atributStep = 'selesai';
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Import Atribut Produk Berhasil']);
    }

    public function cancelImportAtribut(): void
    {
        $this->reset('atributFile', 'atributStep', 'atributPreview', 'atributImportResult');
    }

    public function batalImportAtribut(): void
    {
        $this->cancelImportAtribut();
    }

    public function setAtributActivePreviewTab(string $tab): void
    {
        $this->atributActivePreviewTab = $tab;
    }

    public function loadNetworkConfig(?NetworkManagementService $service = null, ?bool $checkDns = null): void
    {
        $service = $service ?: app(NetworkManagementService::class);
        $this->networkStatus = $service->getStatus();
        $this->networkConfig['mode'] = $this->networkStatus['network_mode'];
        $this->networkConfig['domain'] = $this->networkStatus['is_online'] ? $this->networkStatus['current_domain'] : '';
        $this->networkConfig['tunnel_token'] = $this->networkStatus['tunnel_token'];
        $this->networkConfig['custom_lan_url'] = 'http://'.($this->networkStatus['lan_ip'] ?: 'localhost').':1741';

        $shouldCheckDns = $checkDns ?? ($this->activeTab === 'jaringan');
        if ($shouldCheckDns && ! empty($this->networkConfig['domain'])) {
            $this->dnsCheckResult = $service->checkDomainDns(
                $this->networkConfig['domain'],
                $this->networkConfig['tunnel_token'] ?: null
            );
        }
    }

    public function periksaDns(NetworkManagementService $service): void
    {
        $domain = trim($this->networkConfig['domain'] ?? '');
        if (empty($domain)) {
            $this->dnsCheckResult = [
                'status' => 'empty',
                'is_pointed' => false,
                'status_badge' => 'Domain Belum Diisi',
                'message' => 'Masukkan nama domain / subdomain terlebih dahulu untuk diperiksa.',
                'instructions' => [
                    'type' => 'CNAME',
                    'name' => '@',
                    'target' => '<tunnel-id>.cfargotunnel.com',
                    'ttl' => 'Auto',
                    'proxy_status' => 'Proxied (Awan Oranye Cloudflare)',
                ],
            ];
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => 'Masukkan nama domain terlebih dahulu.',
            ]);

            return;
        }

        $token = ! empty($this->networkConfig['tunnel_token']) ? $this->networkConfig['tunnel_token'] : null;
        $this->dnsCheckResult = $service->checkDomainDns($domain, $token);

        $alertType = $this->dnsCheckResult['is_pointed'] ? 'success' : 'warning';
        $this->dispatch('alert', [
            'type' => $alertType,
            'message' => $this->dnsCheckResult['message'],
        ]);
    }

    public function simpanUpgradeOnline(NetworkManagementService $service): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah pengaturan jaringan server.')) {
            return;
        }

        $this->validate([
            'networkConfig.domain' => 'required|string|min:4|max:255',
            'networkConfig.method' => 'required|in:cloudflare,direct',
            'networkConfig.tunnel_token' => 'nullable|string|max:500',
        ], [
            'networkConfig.domain.required' => 'Nama domain / subdomain wajib diisi.',
            'networkConfig.domain.min' => 'Domain minimal 4 karakter.',
        ]);

        $result = $service->upgradeToOnline(
            domain: $this->networkConfig['domain'],
            method: $this->networkConfig['method'],
            tunnelToken: $this->networkConfig['tunnel_token'] ?: null
        );

        $this->networkFeedbackType = $result['success'] ? 'success' : 'error';
        $this->networkFeedback = $result['message'];

        $this->loadNetworkConfig($service);
        $this->dispatch('alert', [
            'type' => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    public function kembalikanKeLan(NetworkManagementService $service): void
    {
        if (! $this->boleh('pengaturan.manage', 'Anda tidak memiliki izin mengubah pengaturan jaringan server.')) {
            return;
        }

        $result = $service->revertToLan($this->networkConfig['custom_lan_url'] ?: null);

        $this->networkFeedbackType = $result['success'] ? 'success' : 'error';
        $this->networkFeedback = $result['message'];

        $this->loadNetworkConfig($service);
        $this->dispatch('alert', [
            'type' => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    public function refreshNetworkStatus(NetworkManagementService $service): void
    {
        $this->loadNetworkConfig($service);
        $this->dispatch('alert', [
            'type' => 'info',
            'message' => 'Status jaringan server berhasil dimuat ulang.',
        ]);
    }

    /** Centang semua tabel master dua arah (cloud + lokal). */
    public function pilihSemuaTabelSinkron(): void
    {
        $tables = array_values(array_unique(array_merge(
            array_keys(SyncBootstrapService::MODEL_MAP),
            array_keys(BackofficeSyncRegistry::tables())
        )));
        $this->integrasiForm['sync_bidirectional_tables'] = $tables;
    }

    /** Hapus semua centangan: tidak ada tabel yang diubah dari lokal. */
    public function kosongkanTabelSinkron(): void
    {
        $this->integrasiForm['sync_bidirectional_tables'] = [];
    }

    public function render()
    {
        $activeTab = $this->activeTab;
        $isKatalog = in_array($activeTab, ['master_produk', 'master-produk'], true);
        $isUsers = $activeTab === 'users';
        $isRole = $activeTab === 'role';
        $isCabang = $activeTab === 'cabang';
        $isAkses = in_array($activeTab, ['users', 'role', 'cabang'], true);
        $isKeuangan = in_array($activeTab, ['loyalitas', 'pajak', 'qris'], true);

        if ($isKatalog) {
            $kategoriAll = KategoriProduk::with('parent')
                ->withCount('produk', 'children')
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get();
            $kategoriByParent = $kategoriAll->groupBy(fn ($kategori) => $kategori->parent_id ?? 0);

            $kategoriList = collect();
            $flattenRecursive = function ($parentId, $depth = 0) use (&$flattenRecursive, $kategoriByParent, &$kategoriList) {
                $children = $kategoriByParent->get($parentId, collect());
                foreach ($children as $c) {
                    $c->tree_depth = $depth;
                    $kategoriList->push($c);
                    $flattenRecursive($c->id, $depth + 1);
                }
            };
            $flattenRecursive(0, 0);

            $handledIds = $kategoriList->pluck('id')->all();
            $orphans = $kategoriAll->whereNotIn('id', $handledIds);
            foreach ($orphans as $orphan) {
                $orphan->tree_depth = 0;
                $kategoriList->push($orphan);
                $flattenRecursive($orphan->id, 1);
            }

            // Opsi parent: Hanya kategori dengan kedalaman < 2 (maks 3 tahap: Root=0, Sub=1, Sub-sub=2)
            // Serta cegah circular dependency jika sedang mengedit
            $currentEditId = $this->kategoriForm['id'] ? (int) $this->kategoriForm['id'] : null;
            $excludedIds = [];
            if ($currentEditId) {
                $currentKat = $kategoriAll->firstWhere('id', $currentEditId);
                if ($currentKat) {
                    $excludedIds = $currentKat->semuaKeturunanIds();
                }
            }

            $kategoriParentOptions = $kategoriList->filter(function ($kat) use ($excludedIds) {
                $depth = $kat->tree_depth ?? $kat->depth ?? 0;

                return $depth < 2 && ! in_array($kat->id, $excludedIds, true);
            });

            $kategoriTree = KategoriProduk::getTree();
            $brandList = Brand::withCount('produk')->orderBy('nama')->get();
            $kualitasList = KualitasProduk::with('brand')->withCount('produk')->orderByRaw('brand_id IS NULL ASC')->orderBy('nama')->get();
            $satuanList = SatuanUnit::orderBy('kode')->get();
            $kondisiList = $this->getKondisiList();
            $merkHpList = TipeHp::select('merk')
                ->selectRaw('count(id) as total_model')
                ->selectRaw('sum(case when is_active = 1 then 1 else 0 end) as total_aktif')
                ->groupBy('merk')
                ->orderBy('merk')
                ->get();
            $tipeHpList = TipeHp::withCount('produk')
                ->when($this->filterTipeHpMerk, fn ($q) => $q->where('merk', $this->filterTipeHpMerk))
                ->orderBy('merk')
                ->orderBy('model')
                ->get();
            $merekHpOptions = TipeHp::where('is_active', true)->distinct()->orderBy('merk')->pluck('merk')->filter()->values()->all();

            // Pencarian & pengurutan cepat untuk semua sub-tab master atribut.
            if ($this->masterAtributSearch !== '') {
                $term = mb_strtolower(trim($this->masterAtributSearch));
                $cocok = fn ($nilai) => str_contains(mb_strtolower((string) $nilai), $term);

                $kategoriList = $kategoriList->filter(fn ($k) => $cocok($k->nama) || $cocok($k->parent?->nama))->values();
                $brandList = $brandList->filter(fn ($b) => $cocok($b->nama) || $cocok($b->keterangan))->values();
                $kualitasList = $kualitasList->filter(fn ($k) => $cocok($k->nama) || $cocok($k->brand?->nama))->values();
                $satuanList = $satuanList->filter(fn ($s) => $cocok($s->kode) || $cocok($s->nama))->values();
                $kondisiList = array_values(array_filter(
                    $kondisiList,
                    fn ($k) => $cocok(is_array($k) ? ($k['nama'] ?? ($k['kode'] ?? '')) : $k)
                ));
                $merkHpList = $merkHpList->filter(fn ($m) => $cocok($m->merk))->values();
                $tipeHpList = $tipeHpList->filter(fn ($t) => $cocok($t->merk) || $cocok($t->model))->values();
            }

            if ($this->masterAtributSort !== 'nama') {
                $terbaru = $this->masterAtributSort === 'terbaru';
                $urutkan = fn ($collection) => $terbaru
                    ? $collection->sortByDesc('id')->values()
                    : $collection->sortByDesc(fn ($row) => $row->produk_count ?? 0)->values();

                $brandList = $urutkan($brandList);
                $kualitasList = $urutkan($kualitasList);
                $tipeHpList = $urutkan($tipeHpList);
                $satuanList = $terbaru
                    ? $satuanList->sortByDesc('id')->values()
                    : $satuanList->sortByDesc('nama')->values();
                $merkHpList = $merkHpList->sortByDesc('total_model')->values();
            }
            $existingModelsForSelectedMerk = (! empty($this->tipeHpForm['merk']) && $this->tipeHpForm['merk'] !== '__custom__')
                ? TipeHp::where('is_active', true)
                    ->where('merk', $this->tipeHpForm['merk'])
                    ->distinct()
                    ->orderBy('model')
                    ->pluck('model')
                    ->filter()
                    ->values()
                    ->all()
                : [];
        } else {
            $kategoriList = collect();
            $kategoriParentOptions = collect();
            $kategoriTree = collect();
            $brandList = collect();
            $kualitasList = collect();
            $satuanList = collect();
            $kondisiList = [];
            $merkHpList = collect();
            $tipeHpList = collect();
            $merekHpOptions = [];
            $existingModelsForSelectedMerk = [];
        }

        $roles = ($isAkses || $this->showUserModal || $this->showRoleModal) ? $this->roles : collect();
        $rolesFull = ($isRole || $this->showRoleModal) ? $this->rolesFull : collect();
        $permissionsList = ($isRole || $this->showRoleModal) ? $this->permissionsList : collect();
        $groupedPermissions = ($isRole || $this->showRoleModal) ? $this->groupedPermissions : [];
        $cabangs = ($isAkses || $this->showCabangModal || $this->showUserModal || $activeTab === 'printer') ? $this->cabangs : collect();
        $gudangs = ($isCabang || $this->showGudangModal || $this->showRakModal) ? $this->gudangs : collect();
        $raks = ($isCabang || $this->showRakModal) ? $this->raks : collect();
        $users = $isUsers ? $this->users : collect();
        $jenisServis = ($activeTab === 'master' || $this->showJenisServisModal) ? $this->jenisServis : collect();
        $coaList = ($isKeuangan || $activeTab === 'master') ? $this->coaList : [];
        $qrisLogs = ($activeTab === 'qris') ? Cache::get('qris_webhook_log_history', []) : [];
        $qrisLast = ($activeTab === 'qris') ? Cache::get('qris_last_webhook_received') : null;

        $syncMasterTables = [];
        $syncTableOrigins = [];
        $cloudMasterTables = array_keys(SyncBootstrapService::MODEL_MAP);
        $localMasterTables = array_keys(BackofficeSyncRegistry::tables());
        $syncMasterKeys = array_merge($cloudMasterTables, $localMasterTables);
        foreach (array_values(array_unique($syncMasterKeys)) as $table) {
            $syncMasterTables[$table] = Str::headline($table);
            $origin = [];
            if (in_array($table, $cloudMasterTables, true)) {
                $origin[] = 'Cloud';
            }
            if (in_array($table, $localMasterTables, true)) {
                $origin[] = 'Lokal';
            }
            $syncTableOrigins[$table] = implode(' + ', $origin);
        }
        ksort($syncMasterTables);
        ksort($syncTableOrigins);

        return view('modules.rbac.livewire.settings-rbac', [
            'roles' => $roles,
            'rolesFull' => $rolesFull,
            'permissionsList' => $permissionsList,
            'groupedPermissions' => $groupedPermissions,
            'cabangs' => $cabangs,
            'gudangs' => $gudangs,
            'raks' => $raks,
            'users' => $users,
            'jenisServis' => $jenisServis,
            'coaList' => $coaList,
            'kategoriList' => $kategoriList,
            'kategoriParentOptions' => $kategoriParentOptions,
            'kategoriTree' => $kategoriTree,
            'brandList' => $brandList,
            'kualitasList' => $kualitasList,
            'satuanList' => $satuanList,
            'kondisiList' => $kondisiList,
            'merkHpList' => $merkHpList,
            'tipeHpList' => $tipeHpList,
            'merekHpOptions' => $merekHpOptions,
            'existingModelsForSelectedMerk' => $existingModelsForSelectedMerk,
            'qrisWebhookLogs' => $qrisLogs,
            'qrisLastWebhook' => $qrisLast,
            'syncMasterTables' => $syncMasterTables,
            'syncTableOrigins' => $syncTableOrigins,
            'wilayahStatus' => app(IndonesiaRegionService::class)->status(),
        ])->layout('layouts.backoffice', ['header' => 'Pengaturan & RBAC']);
    }
}
