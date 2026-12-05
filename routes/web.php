<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\CustomerPasswordResetController;
use App\Http\Controllers\GitDeployWebhookController;
use App\Models\User;
use App\Modules\Akunting\Controllers\AkuntingController;
use App\Modules\Akunting\Livewire\AkuntingDashboard;
use App\Modules\Akunting\Livewire\AsetRegister;
use App\Modules\Akunting\Livewire\LaporanPajak;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Crm\Controllers\PublicVoucherController;
use App\Modules\Crm\Livewire\CrmDashboard;
use App\Modules\Crm\Livewire\KontakPage;
use App\Modules\Crm\Livewire\LeadKanban;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Crm\Services\MemberPhotoService;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Dashboard\Livewire\DashboardIndex;
use App\Modules\Hr\Livewire\AbsensiMobileScanPage;
use App\Modules\Hr\Livewire\BagiHasilPage;
use App\Modules\Hr\Livewire\HrAbsensiKpiPage;
use App\Modules\Hr\Livewire\HrSayaPage;
use App\Modules\Hr\Livewire\KaryawanPage;
use App\Modules\Hr\Livewire\KomisiSkemaPage;
use App\Modules\Hr\Livewire\PayrollPage;
use App\Modules\Hr\Models\PayrollSlip;
use App\Modules\Marketplace\Controllers\PaymentController;
use App\Modules\Marketplace\Livewire\BookingServis;
use App\Modules\Marketplace\Livewire\CartCheckout;
use App\Modules\Marketplace\Livewire\CustomerAccount;
use App\Modules\Marketplace\Livewire\EstimasiBiayaServisPage;
use App\Modules\Marketplace\Livewire\KnowledgeBasePage;
use App\Modules\Marketplace\Livewire\ShopPage;
use App\Modules\Marketplace\Livewire\WebKonsumenSettings;
use App\Modules\Marketplace\Models\WebArticle;
use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use App\Modules\Omnichannel\Controllers\OmnichannelController;
use App\Modules\Omnichannel\Livewire\OmnichannelCommandCenter;
use App\Modules\Pos\Controllers\QrisNotificationController;
use App\Modules\Pos\Controllers\ReturLabelController;
use App\Modules\Pos\Livewire\PesananOnlineIndex;
use App\Modules\Pos\Livewire\PosKasir;
use App\Modules\Pos\Livewire\ReturPenjualanIndex;
use App\Modules\Pos\Livewire\RiwayatTransaksiIndex;
use App\Modules\Pos\Livewire\SemuaTransaksi;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\StrukTransaksiService;
use App\Modules\Rbac\Controllers\RbacController;
use App\Modules\Rbac\Livewire\RiwayatAktivitas;
use App\Modules\Rbac\Livewire\SessionManagementPage;
use App\Modules\Rbac\Livewire\SettingsRbac;
use App\Modules\Rbac\Livewire\SetupWizard;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\SessionManagementService;
use App\Modules\Report\Livewire\DrillDownViewer;
use App\Modules\Report\Livewire\ReportBuilder;
use App\Modules\Reseller\Livewire\ResellerDashboard;
use App\Modules\Servis\Livewire\KomplainDashboard;
use App\Modules\Servis\Livewire\ServisBoard;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Servis\Services\ServisService;
use App\Modules\Sync\Http\Controllers\SyncStatusController;
use App\Modules\Sync\Livewire\ClientBootstrap;
use App\Modules\Sync\Livewire\SyncDashboard;
use App\Modules\Wms\Controllers\BulkFotoUploadController;
use App\Modules\Wms\Livewire\CatatBarangPage;
use App\Modules\Wms\Livewire\CycleCountPage;
use App\Modules\Wms\Livewire\ImportExportPage;
use App\Modules\Wms\Livewire\LaporanNomorSeri;
use App\Modules\Wms\Livewire\WmsDashboard;
use App\Modules\Wms\Models\Grn;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\PurchaseOrder;
use App\Modules\Wms\Models\ReturnPembelian;
use App\Modules\Wms\Models\TipeHp;
use App\Modules\Workflow\Livewire\ApprovalInbox;
use App\Support\NomorTeleponIndonesia;
use App\Support\PublicUrl;
use App\Support\SyncInternalClient;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

// ===== Zona Marketplace (public storefront, light mode) =====
Route::get('/', fn () => redirect('/shop'));

// Landing Page Publik Voucher Promo & Lead Capture
Route::get('/v/{kode}', [PublicVoucherController::class, 'show'])->name('voucher.public');
Route::post('/v/{kode}/claim-lead', [PublicVoucherController::class, 'claimLead'])
    ->middleware('throttle:10,1')
    ->name('voucher.claim-lead');
Route::get('/dashboard', fn () => redirect('/app/dashboard'));
Route::get('/shop', ShopPage::class)->middleware('public.cloud')->name('shop');
Route::get('/shop/tipe/{hpModel}', ShopPage::class)->middleware('public.cloud')->name('shop.tipe');
Route::get('/shop/kategori/{kategori}', ShopPage::class)->middleware('public.cloud')->name('shop.kategori');
Route::get('/shop/kategori/{kategori}/{hpModel}', ShopPage::class)->middleware('public.cloud')->name('shop.kategori.model');
Route::get('/shop/{slug}', ShopPage::class)->middleware('public.cloud')->name('shop.detail');
Route::get('/panduan', KnowledgeBasePage::class)->name('panduan.index');
Route::get('/panduan/{slug}', KnowledgeBasePage::class)->name('panduan.detail');
Route::get('/estimasi-biaya', EstimasiBiayaServisPage::class)->name('estimasi.biaya');

Route::get('/sitemap.xml', function () {
    $urls = [];
    $add = function (string $loc) use (&$urls): void {
        if ($loc !== '' && ! in_array($loc, $urls, true)) {
            $urls[] = $loc;
        }
    };

    $add(url('/'));
    $add(route('shop'));
    $add(route('panduan.index'));
    $add(route('estimasi.biaya'));

    foreach (KategoriProduk::query()->where('is_active', true)->whereNotNull('slug')->pluck('slug') as $slug) {
        $add(route('shop.kategori', ['kategori' => $slug]));
    }

    foreach (TipeHp::query()->where('is_active', true)->pluck('model')->unique() as $model) {
        if ($model) {
            $add(route('shop.tipe', ['hpModel' => Illuminate\Support\Str::slug((string) $model)]));
        }
    }

    foreach (Produk::query()->where('is_active', true)->whereNotNull('slug')->pluck('slug') as $slug) {
        $add(route('shop.detail', ['slug' => $slug]));
    }

    foreach (WebArticle::query()->where('is_published', true)->pluck('slug') as $slug) {
        $add(route('panduan.detail', ['slug' => $slug]));
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $loc) {
        $xml .= '  <url><loc>'.htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></url>'."\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

// Tracking servis publik (PRD §4.3: link status via token, dengan verifikasi 5 digit no HP atau login)
Route::match(['GET', 'POST'], '/tracking', function (Request $request) {
    $servisService = app(ServisService::class);
    $query = trim((string) $request->input('q', $request->query('q', '')));
    $noHp = trim((string) $request->input('no_hp', ''));

    if ($query !== '') {
        $tiket = TiketServis::with('pelanggan')
            ->where('token_approval', $query)
            ->orWhere('no_tiket', $query)
            ->first();

        if (! $tiket || empty($tiket->token_approval)) {
            return redirect()->to(url('/tracking'))->with('error', "Tiket atau token '{$query}' tidak ditemukan. Silakan periksa kembali nomor tiket Anda.");
        }

        if ($servisService->isTrackingAuthorized($tiket)) {
            return redirect()->to(url('/tracking/'.$tiket->token_approval));
        }

        if ($noHp !== '') {
            if ($servisService->verifyTrackingPhone($tiket, $noHp)) {
                session()->put('tracking_verified_'.$tiket->token_approval, true);

                return redirect()->to(url('/tracking/'.$tiket->token_approval));
            }

            return redirect()->to(url('/tracking'))
                ->withInput()
                ->with('error', '5 digit terakhir nomor HP tidak cocok dengan data tiket servis.');
        }

        return redirect()->to(url('/tracking/'.$tiket->token_approval));
    }

    return view('modules.servis.tracking-publik', ['tiket' => null, 'perluVerifikasi' => false]);
})->middleware('throttle:30,1')->name('servis.tracking.search');

Route::get('/tracking/{token}', function ($token) {
    $servisService = app(ServisService::class);
    $tiket = TiketServis::with([
        'pelanggan',
        'garansi',
        'cabang',
        'jenisServis',
        'estimasiItems',
        'statusLogs' => fn ($q) => $q->orderBy('created_at', 'asc'),
        'items',
        'progressList' => fn ($q) => $q->where('tampilkan_ke_konsumen', true)->orderBy('created_at', 'desc'),
    ])
        ->where('token_approval', $token)
        ->first();

    if (! $tiket) {
        return redirect()->to(url('/tracking'))->with('error', 'Tiket servis tidak ditemukan.');
    }

    if (! $servisService->isTrackingAuthorized($tiket)) {
        return view('modules.servis.tracking-publik', [
            'tiket' => null,
            'perluVerifikasi' => true,
            'token' => $token,
            'tiketSummary' => [
                'no_tiket' => $tiket->no_tiket,
                'jenis_hp' => $tiket->jenis_hp,
                'seri_hp' => $tiket->seri_hp,
                'cabang' => $tiket->cabang?->nama,
            ],
        ]);
    }

    return view('modules.servis.tracking-publik', [
        'perluVerifikasi' => false,
        'tiket' => [
            'no_tiket' => $tiket->no_tiket,
            'jenis_hp' => $tiket->jenis_hp,
            'seri_hp' => $tiket->seri_hp,
            'status' => $tiket->status,
            'alasan_ditolak' => $tiket->alasan_ditolak,
            'keluhan' => $tiket->keluhan,
            'estimasi_biaya' => $tiket->estimasi_biaya,
            'token_approval' => $tiket->token_approval,
            'status_pembayaran' => $tiket->status_pembayaran,
            'tanggal_terima' => $tiket->tanggal_terima?->format('d/m/Y H:i'),
            'tanggal_selesai' => $tiket->tanggal_selesai?->format('d/m/Y H:i'),
            'tanggal_bayar' => $tiket->tanggal_bayar?->format('d/m/Y H:i'),
            'cabang' => $tiket->cabang ? [
                'nama' => $tiket->cabang->nama,
                'telepon' => $tiket->cabang->telepon ?? null,
                'alamat' => $tiket->cabang->alamat ?? null,
            ] : null,
            'garansi' => $tiket->garansi ? [
                'mulai' => $tiket->garansi->tanggal_mulai?->format('d/m/Y'),
                'berakhir' => $tiket->garansi->tanggal_berakhir?->format('d/m/Y'),
                'aktif' => $tiket->garansi->active,
            ] : null,
            'komplain' => $tiket->sumber === 'komplain' ? [
                'tiket_asal' => $tiket->tiketLama?->no_tiket,
                'garansi_berlaku' => (bool) $tiket->garansi_berlaku,
                'perbaikan_gratis' => (bool) $tiket->komplain_gratis,
                'gratis_disetujui' => $tiket->komplain_gratis_approved_at !== null,
            ] : null,
            'estimasi_items' => $tiket->estimasiItems->map(fn ($item) => [
                'nama_item' => $item->nama_item,
                'tipe' => $item->tipe,
                'qty' => $item->qty,
                'harga' => $item->harga,
                'subtotal' => $item->subtotal,
            ])->toArray(),
            'items' => $tiket->items->map(fn ($item) => [
                'nama_item' => $item->nama_item,
                'tipe' => $item->tipe,
                'qty' => $item->qty,
                'harga' => $item->harga,
                'subtotal' => (float) ($item->harga * $item->qty),
            ])->toArray(),
            'perlu_persetujuan_ulang' => $tiket->perluPersetujuanUlang(),
            'perubahan_lingkup' => $tiket->getPerubahanLingkup(),
            'revisi_lingkup_disetujui_at' => $tiket->revisi_lingkup_disetujui_at?->format('d/m/Y H:i'),
            'timeline' => $tiket->statusLogs->map(fn ($log) => [
                'status_dari' => $log->status_dari,
                'status_ke' => $log->status_ke,
                'aksi' => $log->aksi,
                'catatan' => $log->catatan,
                'created_at' => $log->created_at?->format('d/m/Y H:i'),
            ])->toArray(),
            'progress' => $tiket->progressList->map(fn ($p) => [
                'id' => $p->id,
                'persentase' => $p->persentase,
                'judul' => $p->judul,
                'deskripsi' => $p->deskripsi,
                'foto' => $p->getFotoUrls(),
                'waktu' => $p->created_at?->format('d/m/Y H:i'),
            ])->toArray(),
            'pengerjaan' => [
                'batas_waktu_menit' => $tiket->batas_waktu_menit,
                'pengerjaan_mulai_at' => $tiket->pengerjaan_mulai_at?->format('d/m/Y H:i'),
                'pengerjaan_deadline_at' => $tiket->pengerjaan_deadline_at?->format('d/m/Y H:i'),
                'is_overdue' => $tiket->pengerjaan_deadline_at && now()->greaterThan($tiket->pengerjaan_deadline_at) && in_array($tiket->status, ['dikerjakan', 'qc']),
                'sisa_menit' => $tiket->pengerjaan_deadline_at && now()->lessThan($tiket->pengerjaan_deadline_at) ? (int) now()->diffInMinutes($tiket->pengerjaan_deadline_at) : 0,
            ],
        ],
    ]);
})->middleware('throttle:30,1')->name('servis.tracking');

Route::post('/tracking/{token}/verify', function (Request $request, $token) {
    $servisService = app(ServisService::class);
    $tiket = TiketServis::with('pelanggan')->where('token_approval', $token)->first();

    if (! $tiket) {
        return redirect()->to(url('/tracking'))->with('error', 'Tiket servis tidak ditemukan.');
    }

    $noHp = (string) $request->input('no_hp', '');
    if ($servisService->verifyTrackingPhone($tiket, $noHp)) {
        session()->put('tracking_verified_'.$token, true);

        return redirect()->to(url('/tracking/'.$token))->with('success', 'Verifikasi berhasil.');
    }

    return redirect()->to(url('/tracking/'.$token))->with('error', '5 digit terakhir nomor HP tidak cocok. Silakan coba lagi.');
})->middleware('throttle:15,1')->name('servis.tracking.verify');

Route::post('/tracking/{token}/approve', function (Request $request, $token) {
    $servisService = app(ServisService::class);
    $tiket = TiketServis::with('pelanggan')->where('token_approval', $token)->first();

    if (! $tiket) {
        return redirect()->to(url('/tracking'))->with('error', 'Tiket servis tidak ditemukan.');
    }

    if (! $servisService->isTrackingAuthorized($tiket)) {
        if ($request->has('no_hp') && $servisService->verifyTrackingPhone($tiket, (string) $request->input('no_hp'))) {
            session()->put('tracking_verified_'.$token, true);
        } else {
            return redirect()->to(url('/tracking/'.$token))->with('error', 'Silakan verifikasi nomor HP terlebih dahulu.');
        }
    }

    try {
        $servisService->approveByToken(
            $token,
            'approve',
            $request->input('alasan', 'Disetujui oleh pelanggan via web tracking')
        );

        return redirect()->back()->with('success', 'Terima kasih! Estimasi telah Anda setujui. Teknisi kami akan segera memulai perbaikan.');
    } catch (Exception $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
})->middleware('throttle:15,1')->name('servis.tracking.approve');

Route::post('/tracking/{token}/reject', function (Request $request, $token) {
    $servisService = app(ServisService::class);
    $tiket = TiketServis::with('pelanggan')->where('token_approval', $token)->first();

    if (! $tiket) {
        return redirect()->to(url('/tracking'))->with('error', 'Tiket servis tidak ditemukan.');
    }

    if (! $servisService->isTrackingAuthorized($tiket)) {
        if ($request->has('no_hp') && $servisService->verifyTrackingPhone($tiket, (string) $request->input('no_hp'))) {
            session()->put('tracking_verified_'.$token, true);
        } else {
            return redirect()->to(url('/tracking/'.$token))->with('error', 'Silakan verifikasi nomor HP terlebih dahulu.');
        }
    }

    try {
        $servisService->approveByToken(
            $token,
            'reject',
            $request->input('alasan', 'Ditolak oleh pelanggan via web tracking')
        );

        return redirect()->back()->with('info', 'Estimasi perbaikan telah Anda tolak.');
    } catch (Exception $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
})->middleware('throttle:15,1')->name('servis.tracking.reject');

Route::post('/tracking/{token}/revisi/approve', function (Request $request, $token) {
    $servisService = app(ServisService::class);
    $tiket = TiketServis::with('pelanggan')->where('token_approval', $token)->first();

    if (! $tiket) {
        return redirect()->to(url('/tracking'))->with('error', 'Tiket servis tidak ditemukan.');
    }

    if (! $servisService->isTrackingAuthorized($tiket)) {
        if ($request->has('no_hp') && $servisService->verifyTrackingPhone($tiket, (string) $request->input('no_hp'))) {
            session()->put('tracking_verified_'.$token, true);
        } else {
            return redirect()->to(url('/tracking/'.$token))->with('error', 'Silakan verifikasi nomor HP terlebih dahulu.');
        }
    }

    try {
        $servisService->approvePerubahanLingkupByToken(
            $token,
            $request->input('alasan', 'Disetujui perubahan lingkup oleh pelanggan via web tracking')
        );

        return redirect()->back()->with('success', 'Terima kasih! Perubahan lingkup servis telah Anda setujui.');
    } catch (Exception $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
})->middleware('throttle:15,1')->name('servis.tracking.revisi.approve');

if (class_exists(BookingServis::class)) {
    Route::get('/booking-servis', BookingServis::class)->middleware('throttle:30,1')->name('servis.booking');
} else {
    Route::get('/booking-servis', fn () => 'Booking Servis')->middleware('throttle:30,1')->name('servis.booking');
}

// ===== [API: PAY-02] Webhook Duitku — path tanpa prefix /api (PRD §5) =====
// Duitku menembak POST /webhook/duitku dengan x-www-form-urlencoded — bebaskan dari CSRF.
Route::post('/webhook/duitku', [PaymentController::class, 'webhook'])
    ->middleware(['webhook.cloud', 'throttle:60,1'])
    ->withoutMiddleware([ValidateCsrfToken::class, PreventRequestForgery::class]);

Route::match(['get', 'post'], '/webhook/qris-notif', [QrisNotificationController::class, 'handle'])
    ->middleware(['webhook.cloud', 'throttle:120,1'])
    ->withoutMiddleware([ValidateCsrfToken::class, PreventRequestForgery::class]);

// ===== Endpoint Pembayaran Duitku (Web Session / AJAX) =====
// Didaftarkan di web.php agar berjalan di bawah session web/customer tanpa kendala Sanctum domain mismatch.
Route::get('/api/payment/methods', [PaymentController::class, 'paymentMethods']);
Route::post('/api/payment/create', [PaymentController::class, 'create'])->middleware(['auth:customer', 'pelanggan.sesi']);
Route::post('/api/payment/check-status', [PaymentController::class, 'checkStatus']);

// ===== [API: OMNI-05] Webhook channel marketplace (publik) =====
Route::post('/webhook/channel/{channelId}', [OmnichannelController::class, 'webhook'])
    ->middleware(['webhook.cloud', 'throttle:120,1'])
    ->withoutMiddleware([ValidateCsrfToken::class, PreventRequestForgery::class]);

// ===== Webhook Otomatis Git CI/CD Deploy =====
Route::post('/webhook/git-deploy', [GitDeployWebhookController::class, 'handle'])
    ->middleware('throttle:30,1')
    ->withoutMiddleware([ValidateCsrfToken::class, PreventRequestForgery::class]);

// Kebijakan privasi (publik, dipakai checkbox konsent saat pendaftaran)
Route::get('/kebijakan-privasi', fn () => view('public.kebijakan-privasi'))->name('privacy');

// Auth + akun pelanggan
Route::get('/login-pelanggan', function () {
    $webConfig = app(WebKonsumenService::class)->getAll();

    return view('auth.customer-login', ['webConfig' => $webConfig]);
})->middleware('public.cloud')->name('customer.login');
Route::post('/login-pelanggan', function (Request $request) {
    $loginInput = trim((string) $request->input('telepon', ''));
    $password = (string) $request->input('password', '');

    $credentials = $request->validate([
        'telepon' => 'required|string',
        'password' => 'required|string',
    ]);

    // Lockout per identitas (nomor/username), tidak hanya per IP.
    $lockKey = 'customer-login:'.sha1(mb_strtolower($loginInput));
    if (RateLimiter::tooManyAttempts($lockKey, 5)) {
        return back()->withInput($request->only('telepon'))->withErrors([
            'telepon' => 'Terlalu banyak percobaan masuk. Coba lagi setelah 60 menit.',
        ]);
    }

    // Deteksi apakah input login adalah nomor telepon atau username.
    // Normalisasi memakai SATU sumber kebenaran (PelangganService) agar perilaku
    // identik dengan saat registrasi/POS/Servis menyimpan nomor telepon.
    $pelangganService = app(PelangganService::class);

    $attemptSuccess = false;

    // 1. Coba semua varian format nomor telepon (08… / 8… / 62…) — nomor yang
    //    tersimpan dengan format terlanjur berbeda tetap bisa masuk.
    foreach ($pelangganService->kandidatTelepon($loginInput) as $kandidatTelepon) {
        $attemptSuccess = Auth::guard('customer')->attempt([
            'telepon' => $kandidatTelepon,
            'password' => $password,
        ]);

        if ($attemptSuccess) {
            break;
        }
    }

    // 2. Jika gagal atau format bukan nomor telepon, coba via username
    if (! $attemptSuccess) {
        $attemptSuccess = Auth::guard('customer')->attempt(['username' => $loginInput, 'password' => $password]);
    }

    if ($attemptSuccess) {
        RateLimiter::clear($lockKey);
        $user = Auth::guard('customer')->user();
        // 'approved' = alias status lama dari 'aktif' (sisa data POS lama).
        $status = (string) ($user->status ?? 'aktif');
        $status = $status === 'approved' ? 'aktif' : $status;

        // Hanya akun berstatus "aktif" yang boleh masuk. Nonaktif pun diblokir
        // supaya penonaktifan oleh owner benar-benar menghentikan akses.
        if ($status !== 'aktif') {
            Auth::guard('customer')->logout();

            return back()->withInput($request->only('telepon'))->withErrors([
                'telepon' => 'Akun belum aktif atau kata sandi tidak cocok. Hubungi CS toko bila perlu bantuan.',
            ]);
        }

        // [F3-4] Catat sesi perangkat member (untuk manajemen sesi & penghentian jarak jauh)
        $deviceToken = (string) Str::uuid();
        $userAgent = $request->userAgent() ?? '';
        app(SessionManagementService::class)->registerPelangganDevice(
            $user->id,
            $userAgent ? Str::limit($userAgent, 40) : 'Web Browser',
            $deviceToken,
            $request->ip(),
            $userAgent
        );
        session(['customer_device_token' => $deviceToken]);

        // Setelah login, konsumen langsung diarahkan ke dashboard akunnya.
        return redirect()->route('customer.account');
    }

    RateLimiter::hit($lockKey, 60);

    return back()->withInput($request->only('telepon'))->withErrors([
        'telepon' => 'Nomor HP/Username atau kata sandi tidak cocok. Jika belum punya kata sandi, ambil kode aktivasi di CS toko.',
    ]);
})->middleware(['public.cloud', 'throttle:10,1'])->name('customer.login.post');

// Reset kata sandi mandiri: verifikasi WA dulu, lalu link unik sekali pakai via WA.
Route::get('/lupa-kata-sandi', [CustomerPasswordResetController::class, 'showRequest'])
    ->middleware('public.cloud')->name('customer.password.request');
Route::post('/lupa-kata-sandi', [CustomerPasswordResetController::class, 'sendOtp'])
    ->middleware(['public.cloud', 'throttle:10,1'])->name('customer.password.otp');
Route::post('/lupa-kata-sandi/verifikasi', [CustomerPasswordResetController::class, 'verifyOtp'])
    ->middleware(['public.cloud', 'throttle:10,1'])->name('customer.password.verify');
Route::post('/lupa-kata-sandi/kirim-ulang', [CustomerPasswordResetController::class, 'resendOtp'])
    ->middleware(['public.cloud', 'throttle:10,1'])->name('customer.password.resend');
Route::get('/atur-ulang-kata-sandi/{token?}', [CustomerPasswordResetController::class, 'showResetForm'])
    ->middleware('public.cloud')->name('customer.password.reset');
Route::post('/atur-ulang-kata-sandi', [CustomerPasswordResetController::class, 'resetPassword'])
    ->middleware(['public.cloud', 'throttle:10,1'])->name('customer.password.reset.post');

Route::get('/daftar-pelanggan', function () {
    // Registrasi konsumen selalu terjadi di cloud (gateway WA & link publik).
    if (SyncInternalClient::isClientNode()) {
        return redirect()->away(PublicUrl::to('/daftar-pelanggan'));
    }

    return view('auth.customer-register');
})->name('customer.register');
Route::post('/daftar-pelanggan', function (Request $request) {
    if (SyncInternalClient::isClientNode()) {
        return redirect()->away(PublicUrl::to('/daftar-pelanggan'));
    }

    // Jangan pernah log seluruh input registrasi: ada password & kode OTP di sana.
    $service = app(PelangganService::class);
    $isClient = config('sync.node_role') === 'primary_store' && filled(config('sync.remote_url'));

    // Langkah 2: verifikasi OTP. Nomor dinyatakan aktif HANYA setelah OTP cocok.
    // Akun belum dibuat di sini — user mengisi data lengkapnya setelah verifikasi.
    if ($request->filled('otp')) {
        $pending = session('customer_register_pending');

        if (is_array($pending) && ($pending['verified'] ?? false)) {
            return redirect()->route('customer.register', ['step' => 'data'])->with('info', 'Nomor WhatsApp sudah terverifikasi. Silakan lengkapi data pendaftaran.');
        }

        if (! is_array($pending) || empty($pending['expires_at']) || now()->gt($pending['expires_at'])) {
            session()->forget('customer_register_pending');

            return redirect()->route('customer.register')->withErrors(['otp' => 'Sesi registrasi habis. Silakan daftar ulang.']);
        }

        if (($pending['attempts'] ?? 0) >= 5) {
            session()->forget('customer_register_pending');

            return redirect()->route('customer.register')->withErrors(['otp' => 'Terlalu banyak percobaan OTP. Silakan daftar ulang.']);
        }

        $otpInput = trim((string) $request->input('otp'));

        if ($isClient) {
            $raw = json_encode(['phone' => $pending['telepon'], 'code' => $otpInput, 'purpose' => 'register']);
            $ts = (string) time();
            $sig = hash_hmac('sha256', $ts.'.'.$raw, (string) config('sync.api_secret'));
            $verify = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Sync-Node' => (string) config('sync.node_id'),
                'X-Sync-Timestamp' => $ts,
                'X-Sync-Signature' => $sig,
            ])->withBody($raw, 'application/json')
                ->post(rtrim((string) config('sync.remote_url'), '/').'/api/internal/otp/verify');

            if (! $verify->successful() || ! ($verify->json('success'))) {
                $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
                session(['customer_register_pending' => $pending]);

                return back()->withErrors(['otp' => (string) ($verify->json('message') ?: ('Verifikasi OTP gagal (HTTP '.$verify->status().').'))]);
            }
        } else {
            if (! Hash::check($otpInput, (string) ($pending['otp_hash'] ?? ''))) {
                $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
                session(['customer_register_pending' => $pending]);

                return back()->withErrors(['otp' => 'Kode OTP salah.']);
            }
        }

        // Nomor dinyatakan aktif. Buat akun terjadi di langkah data lengkap,
        // dan nomor tidak bisa diganti tanpa verifikasi ulang.
        $pending['verified'] = true;
        $pending['attempts'] = 0;
        $pending['telepon_terverifikasi_pada'] = now()->toDateTimeString();
        $pending['expires_at'] = now()->addMinutes(30)->toDateTimeString();
        unset($pending['otp_hash']);
        session(['customer_register_pending' => $pending]);

        return redirect()->route('customer.register', ['step' => 'data'])->with('info', 'Nomor WhatsApp terverifikasi. Lengkapi data pendaftaran Anda.');
    }

    // Kirim ulang OTP untuk sesi registrasi yang masih aktif.
    $pending = session('customer_register_pending');
    if ($pending && ! ($pending['verified'] ?? false) && $request->boolean('resend')) {
        if (empty($pending['expires_at']) || now()->gt($pending['expires_at'])) {
            session()->forget('customer_register_pending');

            return redirect()->route('customer.register')->withErrors(['telepon' => 'Sesi registrasi habis. Silakan daftar ulang.']);
        }

        $pending['expires_at'] = now()->addMinutes(5)->toDateTimeString();
        $pending['attempts'] = 0;
        session(['customer_register_pending' => $pending]);

        if ($isClient) {
            $raw = json_encode(['phone' => $pending['telepon'], 'purpose' => 'register']);
            $ts = (string) time();
            $sig = hash_hmac('sha256', $ts.'.'.$raw, (string) config('sync.api_secret'));
            $send = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Sync-Node' => (string) config('sync.node_id'),
                'X-Sync-Timestamp' => $ts,
                'X-Sync-Signature' => $sig,
            ])->withBody($raw, 'application/json')
                ->post(rtrim((string) config('sync.remote_url'), '/').'/api/internal/otp/send');

            if (! $send->successful() || ! ($send->json('success'))) {
                return back()->withErrors(['telepon' => 'Gagal mengirim OTP: '.($send->json('message') ?: ('gateway cloud tidak tersedia (HTTP '.$send->status().')'))]);
            }
        } else {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $pending['otp_hash'] = Hash::make($otp);
            session(['customer_register_pending' => $pending]);

            $send = app(WhatsAppGatewayService::class)->kirim(
                (string) $pending['telepon'],
                'Kode OTP registrasi Anda: '.$otp.'. Berlaku 5 menit.'
            );

            if (! ($send['ok'] ?? false)) {
                return back()->withErrors(['telepon' => 'Gagal mengirim OTP: '.($send['error'] ?? 'gateway WA tidak tersedia')]);
            }
        }

        return back()->with('info', 'Kode OTP baru telah dikirim.');
    }

    // Langkah 3: data lengkap — HANYA boleh setelah OTP terverifikasi.
    if ($request->input('stage') === 'data') {
        if (! is_array($pending) || ! ($pending['verified'] ?? false)
            || empty($pending['expires_at']) || now()->gt($pending['expires_at'])) {
            session()->forget('customer_register_pending');

            return redirect()->route('customer.register')->withErrors(['telepon' => 'Sesi registrasi habis. Verifikasi nomor WhatsApp diperlukan sebelum mengisi data.']);
        }

        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'email' => 'nullable|email',
            'jenis_kelamin' => 'nullable|in:laki-laki,perempuan',
            'jenis_identitas' => 'nullable|in:ktp,sim,paspor',
            'no_identitas' => 'nullable|string|max:32',
            'nama_toko' => 'nullable|string|max:255',
            'provinsi' => 'required|string|max:100',
            'kota' => 'required|string|max:100',
            'kecamatan' => 'required|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'latitude' => 'nullable|numeric|min:-90|max:90',
            'longitude' => 'nullable|numeric|min:-180|max:180',
            'foto_identitas' => 'nullable|image|max:10240',
            'foto_selfie' => 'nullable|image|max:10240',
            'password' => 'required|string|min:8|confirmed',
            'konsent' => 'required|accepted',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'provinsi.required' => 'Provinsi wajib dipilih.',
            'kota.required' => 'Kota / kabupaten wajib dipilih.',
            'kecamatan.required' => 'Kecamatan wajib dipilih.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'konsent.required' => 'Anda harus menyetujui Kebijakan Privasi.',
            'konsent.accepted' => 'Anda harus menyetujui Kebijakan Privasi.',
        ]);

        $data = $request->only([
            'nama', 'nama_toko', 'email', 'password', 'password_confirmation', 'alamat', 'provinsi', 'kota', 'kecamatan',
            'kode_pos', 'latitude', 'longitude', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'jenis_identitas',
            'no_identitas', 'referral_kode',
        ]);
        // Nomor berasal dari sesi terverifikasi — tidak bisa diubah lewat form.
        $data['telepon'] = $pending['telepon'];
        $data['is_registrasi_mandiri'] = true;
        $data['telepon_terverifikasi_pada'] = $pending['telepon_terverifikasi_pada'] ?? now();

        try {
            $validated = Validator::make($data, $service->rules(), $service->messages())->validate();
        } catch (ValidationException $e) {
            return back()->withInput($request->except('password'))->withErrors($e->validator);
        }

        // Validator::validate() hanya mengembalikan key yang ada di rules —
        // flag registrasi mandiri harus ditambahkan setelah validasi.
        $validated['is_registrasi_mandiri'] = true;

        $kandidat = $service->kandidatTelepon($validated['telepon']);
        if ($kandidat !== [] && Pelanggan::whereIn('telepon', $kandidat)->exists()) {
            session()->forget('customer_register_pending');

            return back()->withInput($request->except(['password', 'password_confirmation']))->withErrors([
                'telepon' => 'Nomor HP / WhatsApp sudah terdaftar. Jika belum punya kata sandi, ambil kode aktivasi di CS toko.',
            ]);
        }

        // Foto KTP/selfie disimpan privat di img.uteparts.id setelah lolos cek duplikat.
        try {
            $fotoService = app(MemberPhotoService::class);
            if ($request->hasFile('foto_identitas')) {
                $validated['foto_identitas'] = $fotoService->upload($request->file('foto_identitas'), 'member-ktp');
            }
            if ($request->hasFile('foto_selfie')) {
                $validated['foto_selfie'] = $fotoService->upload($request->file('foto_selfie'), 'member-selfie');
            }
        } catch (Throwable $e) {
            return back()->withInput($request->except(['password', 'password_confirmation']))->withErrors([
                'foto_identitas' => 'Gagal mengunggah foto: '.$e->getMessage(),
            ]);
        }

        try {
            $pelanggan = $service->create($validated);
        } catch (ValidationException $e) {
            session()->forget('customer_register_pending');

            return back()->withErrors($e->validator);
        } catch (Throwable $e) {
            session()->forget('customer_register_pending');

            return back()->withInput($request->except(['password', 'password_confirmation']))->withErrors([
                'telepon' => 'Pendaftaran gagal. Silakan coba lagi.',
            ]);
        }

        session()->forget('customer_register_pending');

        if ($pelanggan->status === 'pending') {
            return redirect()->route('customer.login')->with('info', 'Pendaftaran berhasil. Akun member Anda sedang menunggu persetujuan owner.');
        }

        return redirect()->route('customer.login')->with('info', 'Pendaftaran berhasil! Akun member Anda sudah aktif.');
    }

    // Langkah 1: nomor WhatsApp saja. OTP dikirim SEBELUM data lain diminta.
    // Cek unik dilakukan manual di bawah supaya bisa membedakan akun lama
    // tanpa password (pesan aktivasi) dari akun yang sudah aktif.
    $teleponRule = implode('|', array_filter(
        explode('|', (string) $service->rules()['telepon']),
        static fn (string $rule): bool => ! str_starts_with($rule, 'unique:')
    ));

    try {
        $phoneValidated = Validator::make(
            $request->only(['telepon']),
            ['telepon' => $teleponRule],
            $service->messages()
        )->validate();
    } catch (ValidationException $e) {
        return back()->withInput($request->only('telepon'))->withErrors($e->validator);
    }

    $telepon = $service->normalizePhone($phoneValidated['telepon']);

    // Tolak nomor ber-awal 62 yang panjangnya di luar rentang HP Indonesia.
    // Data lama seperti 6281299505350867 (16 digit) adalah typo, bukan nomor
    // berbeda — jangan biarkan nomor validnya ikut terdaftar sebagai akun baru.
    if (! NomorTeleponIndonesia::validIndonesia($telepon) || strlen($telepon) > 15) {
        return back()->withInput($request->only('telepon'))->withErrors(['telepon' => 'Nomor WhatsApp tidak valid.']);
    }

    $kandidat = $service->kandidatTelepon($telepon);
    $duplikat = $kandidat !== [] ? Pelanggan::whereIn('telepon', $kandidat)->first() : null;
    if ($duplikat) {
        return back()->withInput($request->only('telepon'))->withErrors([
            'telepon' => 'Nomor HP / WhatsApp sudah terdaftar. Jika belum punya kata sandi, ambil kode aktivasi di CS toko.',
        ]);
    }

    if ($isClient) {
        $raw = json_encode(['phone' => $telepon, 'purpose' => 'register']);
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts.'.'.$raw, (string) config('sync.api_secret'));
        $send = Http::timeout(30)->withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Sync-Node' => (string) config('sync.node_id'),
            'X-Sync-Timestamp' => $ts,
            'X-Sync-Signature' => $sig,
        ])->withBody($raw, 'application/json')
            ->post(rtrim((string) config('sync.remote_url'), '/').'/api/internal/otp/send');

        if (! $send->successful() || ! ($send->json('success'))) {
            session()->forget('customer_register_pending');

            return back()->withInput($request->only('telepon'))->withErrors(['telepon' => 'Gagal mengirim OTP: '.($send->json('message') ?: ('gateway cloud tidak tersedia (HTTP '.$send->status().')'))]);
        }

        session(['customer_register_pending' => [
            'telepon' => $telepon,
            'verified' => false,
            'expires_at' => now()->addMinutes(5)->toDateTimeString(),
            'attempts' => 0,
        ]]);
    } else {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        session(['customer_register_pending' => [
            'telepon' => $telepon,
            'verified' => false,
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5)->toDateTimeString(),
            'attempts' => 0,
        ]]);

        $send = app(WhatsAppGatewayService::class)->kirim(
            $telepon,
            'Kode OTP registrasi Anda: '.$otp.'. Berlaku 5 menit.'
        );

        if (! ($send['ok'] ?? false)) {
            session()->forget('customer_register_pending');

            return back()->withInput($request->only('telepon'))->withErrors(['telepon' => 'Gagal mengirim OTP: '.($send['error'] ?? 'gateway WA tidak tersedia')]);
        }
    }

    return redirect()->route('customer.register', ['step' => 'otp'])->with('info', 'Kode OTP telah dikirim ke WhatsApp Anda. Masukkan 6 digit kode untuk verifikasi.');
})->middleware('throttle:10,1')->name('customer.register.post');

Route::post('/logout-pelanggan', function () {
    $deviceToken = (string) session('customer_device_token', '');
    if ($deviceToken !== '' && auth('customer')->check()) {
        app(SessionManagementService::class)->forceLogoutPelangganDevice($deviceToken, auth('customer')->id());
    }

    Auth::guard('customer')->logout();

    return redirect('/shop');
})->middleware('pelanggan.sesi')->name('customer.logout');

// Aktivasi akun member yang belum pernah memiliki kata sandi (mis. akun dibuat
// kasir/teknisi saat walk-in). Kode 6 digit dibangkitkan staff di CRM, disampaikan
// ke member, lalu member menyetel kata sandinya sendiri di sini.
Route::get('/aktivasi-akun', function () {
    if (SyncInternalClient::isClientNode()) {
        return redirect()->away(PublicUrl::to('/aktivasi-akun'));
    }

    return view('auth.customer-activate');
})->name('customer.activation');
Route::post('/aktivasi-akun', function (Request $request) {
    if (SyncInternalClient::isClientNode()) {
        return redirect()->away(PublicUrl::to('/aktivasi-akun'));
    }

    $data = $request->validate([
        'telepon' => 'required|string|max:30',
        'kode' => 'required|string|size:6',
        'password' => 'required|string|min:8|confirmed',
    ], [
        'telepon.required' => 'Nomor HP / username wajib diisi.',
        'kode.required' => 'Kode aktivasi wajib diisi.',
        'kode.size' => 'Kode aktivasi harus 6 digit.',
        'password.required' => 'Kata sandi baru wajib diisi.',
        'password.min' => 'Kata sandi baru minimal 6 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
    ]);

    try {
        app(PelangganService::class)->aktifkanAkun($data['telepon'], $data['kode'], $data['password']);
    } catch (ValidationException $e) {
        return back()->withInput($request->only('telepon', 'kode'))->withErrors($e->validator);
    }

    return redirect()->route('customer.login')->with('info', 'Akun Anda berhasil diaktifkan. Silakan masuk dengan kata sandi baru Anda.');
})->middleware('throttle:10,1')->name('customer.activation.post');

// Keranjang & checkout (wajib login customer) — halaman cart menampilkan form login bila guest
Route::get('/cart', CartCheckout::class)->middleware(['public.cloud', 'pelanggan.sesi'])->name('cart');
Route::get('/checkout', CartCheckout::class)->middleware(['public.cloud', 'pelanggan.sesi'])->name('checkout');

// Dashboard akun pelanggan (ACCOUNT-01..05)
Route::get('/account', CustomerAccount::class)
    ->middleware(['public.cloud', 'auth:customer', 'pelanggan.sesi'])
    ->name('customer.account');

Route::get('/account/{tab}', CustomerAccount::class)
    ->whereIn('tab', ['orders', 'servis', 'notifikasi', 'komisi', 'membership', 'profil', 'sesi'])
    ->middleware(['public.cloud', 'auth:customer', 'pelanggan.sesi'])
    ->name('customer.account.tab');

// [T-15] Cetak label barcode / QR Code produk (multi-produk via ?ids=1,2,3)
Route::get('/print-barcode', function (Request $request) {
    $ids = collect(explode(',', (string) $request->query('ids', '')))
        ->filter(fn ($v) => is_numeric($v))
        ->map(fn ($v) => (int) $v);

    $produks = $ids->isEmpty()
        ? Produk::with(['brand', 'kualitas', 'kategoriRelasi', 'skuVariants', 'hargaTier'])
            ->where('is_active', true)
            ->limit(20)
            ->get()
        : Produk::with(['brand', 'kualitas', 'kategoriRelasi', 'skuVariants', 'hargaTier'])
            ->whereIn('id', $ids)
            ->get();

    $configService = app(KonfigurasiService::class);
    $baseConfig = $configService->getLabelQrConfig();

    // Izinkan custom override via query params bila perlu
    $labelConfig = [
        'preset' => (string) $request->query('preset', $baseConfig['preset'] ?? '33x15'),
        'width' => (float) $request->query('w', $baseConfig['width'] ?? 33.0),
        'height' => (float) $request->query('h', $baseConfig['height'] ?? 15.0),
        'margin_top' => (float) $request->query('m_top', $baseConfig['margin_top'] ?? 1.0),
        'margin_bottom' => (float) $request->query('m_bottom', $baseConfig['margin_bottom'] ?? 1.0),
        'margin_left' => (float) $request->query('m_left', $baseConfig['margin_left'] ?? 1.5),
        'margin_right' => (float) $request->query('m_right', $baseConfig['margin_right'] ?? 1.5),
        'show_brand' => (bool) $request->query('show_brand', $baseConfig['show_brand'] ?? true),
        'show_price' => (bool) $request->query('show_price', $baseConfig['show_price'] ?? true),
        'show_sku' => (bool) $request->query('show_sku', $baseConfig['show_sku'] ?? true),
        'copies' => max(1, min(50, (int) $request->query('copies', 1))),
        'thermal_printer_name' => (string) ($baseConfig['thermal_printer_name'] ?? ''),
    ];

    return view('modules.wms.barcode-label', [
        'produks' => $produks,
        'labelConfig' => $labelConfig,
    ]);
})->middleware('auth')->name('barcode.print');

// [RETUR] Label stiker barang retur — URL publik via token acak, bisa dibagikan ke supplier.
Route::get('/retur-label/{token}', [ReturLabelController::class, 'detail'])
    ->name('retur.label.public');
Route::get('/retur-label/{token}/print', [ReturLabelController::class, 'print'])
    ->name('retur.label.print');

// [HR] Mesin Absensi Mobile Scan (Public/Karyawan HP)
Route::get('/absen/scan', AbsensiMobileScanPage::class)->name('absen.scan');

// ===== Zona Backoffice (internal staff, dark mode) =====
Route::get('/app/login', function () {
    if (Auth::check()) {
        return redirect('/app/dashboard');
    }

    return view('auth.login');
})->name('login');

Route::post('/app/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => 'required|string',
        'password' => 'required',
    ]);

    $rawEmail = trim((string) $credentials['email']);
    $lowerEmail = strtolower($rawEmail);
    $rawPassword = (string) $credentials['password'];

    // Preserve CSRF token before authentication
    $csrfToken = $request->session()->token();

    // 1. Otentikasi kredensial pengguna
    $attemptSuccess = Auth::attempt(['email' => $rawEmail, 'password' => $rawPassword]);

    if (! $attemptSuccess) {
        return back()->withErrors(['email' => 'Email atau password salah']);
    }

    if (! auth()->user()->is_active) {
        Auth::logout();

        return back()->withErrors(['email' => 'Akun tidak aktif']);
    }

    // Restore CSRF token after authentication (session regenerated by Auth::attempt)
    $request->session()->put('_token', $csrfToken);

    // [F1-3] Password valid + 2FA aktif → TOTP challenge SEBELUM session grant penuh.
    // Auth::logout() hanya bersihkan auth storage (session data termasuk _token & pending id tetap).
    if (auth()->user()->hasEnabledTwoFactor()) {
        $pendingId = auth()->id();
        Auth::logout();
        session([
            'two_factor_login_id' => $pendingId,
            '_token' => $csrfToken,
        ]);

        return redirect()->route('two-factor.challenge');
    }

    // [F1-3][G-03] Role wajib 2FA (super-admin|admin-toko|finance) tanpa setup →
    // MVP TANPA lock-out: login dilanjutkan + tandai sesi agar banner setup tampil.
    if (auth()->user()->requiresTwoFactor() && ! auth()->user()->hasEnabledTwoFactor()) {
        session(['two_factor_setup_required' => true]);
    }

    // [T-42] Set active cabang sesi secara otomatis (berdasarkan cabang default/pertama aktif)
    $defaultCabang = auth()->user()->cabangDefault();
    if ($defaultCabang) {
        session([
            'cabang_id' => $defaultCabang->id,
            'cabang_nama' => $defaultCabang->nama,
        ]);
    }

    // [F3-4] Catat sesi perangkat aktif
    $deviceToken = (string) Str::uuid();
    $userAgent = $request->userAgent() ?? '';
    $deviceName = $userAgent ? Str::limit($userAgent, 40) : 'Web Browser';
    app(SessionManagementService::class)->registerDevice(
        auth()->id(),
        $deviceName,
        $deviceToken,
        $request->ip(),
        $userAgent
    );
    session(['device_token' => $deviceToken]);

    // [FIX-INTENDED] Backoffice staff selalu diarahkan ke dashboard staff, jangan lempar ke url customer / non-app (izinkan /absen untuk scan absensi)
    $intended = session()->get('url.intended');
    if ($intended && ! str_contains($intended, '/app/') && ! str_contains($intended, '/absen')) {
        session()->forget('url.intended');
    }

    return redirect()->intended('/app/dashboard');
})->middleware('throttle:10,1')->name('login.post');

// [T-39] Logout backoffice — POST web form (CSRF) menggantikan /api/logout (JSON SPA).
// Redirect penuh ke /app/login; session dihancurkan di AuthenticatedSessionController.
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Alias URL lama: /pengaturan/... -> /app/pengaturan/...
Route::get('/pengaturan/{tab?}', function (?string $tab = null) {
    return redirect('/app/pengaturan'.($tab ? '/'.$tab : ''));
})->where('tab', '.*');

// Inisialisasi client baru: HARUS bisa dibuka sebelum ada user lokal,
// karena semua user berasal dari cloud lewat bootstrap ini.
Route::get('/app/client-bootstrap', ClientBootstrap::class)->name('client.bootstrap');

Route::prefix('app')->middleware(['auth'])->group(function () {
    // [AUDIT] HTML struk untuk QZ / browser — dipakai printer non-thermal
    Route::get('/print/struk-html/{noTransaksi}', function (string $noTransaksi) {
        $trx = Transaksi::where('no_transaksi', $noTransaksi)
            ->firstOrFail();
        $trx->loadMissing(['items.produk', 'cabang', 'pelanggan']);
        $d = app(StrukTransaksiService::class)->build($trx);
        $cfg = app(KonfigurasiService::class)->getStrukConfig();
        $esc = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $money = static fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.');

        $rows = '';
        foreach ($d['items'] as $it) {
            $rows .= '<div style="margin:6px 0"><div style="font-weight:700">'.$esc($it['nama']).'</div>'
                .'<div>'.$it['qty'].' x '.$money($it['harga']).' = '.$money($it['subtotal']).'</div></div>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Struk '.$esc($trx->no_transaksi).'</title>'
            .'<style>@page{size:80mm auto;margin:5mm}body{font-family:Consolas,monospace;font-size:12px;color:#000;width:70mm;margin:0 auto}'
            .'h1{font-size:18px;text-align:center;margin:0 0 4px}.center{text-align:center}.line{border-top:1px dashed #000;margin:6px 0}'
            .'.row{display:flex;justify-content:space-between}.total{font-size:16px;font-weight:800}</style></head><body>'
            .'<h1>'.$esc($cfg['nama_toko'] ?? 'BREMSPACE').'</h1>'
            .'<div class="center">'.$esc($cfg['slogan'] ?? '').'</div>'
            .'<div class="center">'.$esc($cfg['alamat'] ?? '').' '.$esc($cfg['telepon'] ?? '').'</div>'
            .'<div class="line"></div>'
            .'<div class="row"><span>No. TRX</span><span>'.$esc($trx->no_transaksi).'</span></div>'
            .'<div class="row"><span>Tanggal</span><span>'.$esc($trx->created_at?->format('d/m/Y H:i')).'</span></div>'
            .'<div class="row"><span>Pelanggan</span><span>'.$esc($trx->pelanggan?->nama ?? 'Umum').'</span></div>'
            .'<div class="line"></div>'.$rows.'<div class="line"></div>'
            .'<div class="row"><span>Subtotal</span><span>'.$money($d['subtotal']).'</span></div>'
            .'<div class="row total"><span>TOTAL</span><span>'.$money($d['total']).'</span></div>'
            .'<div class="line"></div><div class="center">'.htmlspecialchars((string) ($cfg['footer_text'] ?? 'Terima kasih'), ENT_QUOTES, 'UTF-8').'</div>'
            .'</body></html>';

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    })->name('print.struk.html');
});

Route::prefix('app')->middleware(['auth', 'setup.completed', 'cabang.selected'])->group(function () {
    Route::get('/', fn () => redirect('/app/dashboard'));

    // Setup Wizard pasca-instalasi awal / factory reset
    Route::get('/setup-wizard', SetupWizard::class)->name('setup.wizard');

    // [T-02] Ganti cabang aktif — perbarui session + kembali ke halaman asal (full reload supaya semua modul re-query)
    Route::post('/pilih-cabang', function (Request $request) {
        $request->validate(['cabang_id' => 'required|exists:cabang,id']);

        $cabang = Cabang::findOrFail($request->cabang_id);
        $user = auth()->user();

        if (! $user->bisaAksesCabang($cabang->id)) {
            abort(403, 'Anda tidak memiliki akses ke cabang ini');
        }

        session([
            'cabang_id' => $cabang->id,
            'cabang_nama' => $cabang->nama,
        ]);

        return redirect()->to($request->input('back', url()->previous() ?: '/app/dashboard'));
    })->name('pilih-cabang');

    // Dashboard (DASH-01 widget per role)
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');

    // [Hybrid Sync] Dashboard indikator sinkronisasi (client & cloud)
    Route::get('/sync', SyncDashboard::class)
        ->middleware('permission:pengaturan.manage|pos.view')
        ->name('sync.dashboard');

    // [Hybrid Sync] Status & Manual Trigger Real-Time
    Route::get('/sync/status', [SyncStatusController::class, 'status'])
        ->middleware('permission:pos.view|pos.view-own|servis.view|pengaturan.manage')
        ->name('sync.status');
    Route::post('/sync/trigger', [SyncStatusController::class, 'trigger'])
        ->middleware(['permission:pos.view|pos.view-own|servis.view|pengaturan.manage', 'throttle:10,1'])
        ->name('sync.trigger');

    // POS Kasir Screen — RBAC: permission pos.view (admin-toko/super-admin) ATAU
    // pos.view-own (role kasir) — pola pipe spatie, sama dgn permission:role|role
    Route::get('/pos', PosKasir::class)
        ->name('pos')
        ->middleware('permission:pos.view|pos.view-own');

    // Debug scanner: halaman ringan untuk merekam event keyboard scanner asli.
    Route::get('/pos/scan-debug', fn () => view('modules.pos.scan-debug'))
        ->name('pos.scan-debug')
        ->middleware('permission:pos.view|pos.view-own');

    // Riwayat Transaksi (POS, Mutasi Kas Laci, Servis)
    Route::get('/pos/riwayat', RiwayatTransaksiIndex::class)
        ->name('pos.riwayat')
        ->middleware('permission:pos.view|pos.view-own|servis.view');

    // [READ-ONLY] Gabungan transaksi semua cabang — tidak mengubah session cabang aktif.
    Route::get('/pos/semua-transaksi', SemuaTransaksi::class)
        ->name('pos.semua-transaksi')
        ->middleware('permission:laporan.konsolidasi');

    // [Permalink Tab Riwayat Transaksi]
    Route::get('/pos/riwayat/{tab}', RiwayatTransaksiIndex::class)
        ->name('pos.riwayat.tab')
        ->whereIn('tab', ['global', 'pos', 'online', 'servis', 'pembelian', 'retur', 'mutasi_kas', 'mutasi-kas'])
        ->middleware('permission:pos.view|pos.view-own|servis.view');

    // Pesanan Online (Fulfillment Marketplace Storefront)
    Route::get('/pos/online-orders', PesananOnlineIndex::class)
        ->name('pos.online-orders')
        ->middleware('permission:pos.view|pos.view-own');

    // Manajemen Retur Konsumen (Refund & Tukar Produk)
    Route::get('/pos/retur', ReturPenjualanIndex::class)
        ->name('pos.retur')
        ->middleware('permission:pos.view|pos.view-own');

    // WMS Gudang & Stok Screen — [F2-2] RBAC: permission wms.view (pola servis.view/crm.view)
    Route::get('/wms', WmsDashboard::class)
        ->name('wms')
        ->middleware('permission:wms.view');

    // [Permalink Tab WMS]
    Route::get('/wms/{tab}', WmsDashboard::class)
        ->name('wms.tab')
        ->whereIn('tab', [
            'produk', 'transfer', 'opname', 'po', 'grn', 'retur', 'stok', 'histori_po', 'monitoring_harga',
        ])
        ->middleware('permission:wms.view');
    // Printer & Cetak — halaman tersendiri, tetap di bawah menu Pengaturan
    Route::get('/printer/{sub}', SettingsRbac::class)
        ->name('printer.sub')
        ->whereIn('sub', ['struk', 'label', 'wms_doc', 'hr_slip', 'laporan', 'pengiriman'])
        ->middleware('permission:pengaturan.manage');

    // WMS Chunked Bulk Foto Upload

    // WMS Export & Import Master Produk & Foto
    Route::get('/wms/import-export', ImportExportPage::class)
        ->name('wms.import-export')
        ->middleware('permission:wms.view');

    // [Permalink Tab WMS Import/Export]
    Route::get('/wms/import-export/{tab}', ImportExportPage::class)
        ->name('wms.import-export.tab')
        ->whereIn('tab', ['import', 'export', 'foto', 'atribut'])
        ->middleware('permission:wms.view');

    // Import foto kini satu menu di workspace Export/Import. URL lama dialihkan.
    Route::get('/wms/import-foto', fn () => redirect()->route('wms.import-export.tab', 'foto'))
        ->name('wms.import-foto')
        ->middleware('permission:wms.view');
    Route::post('/wms/import-foto/pre-check', [BulkFotoUploadController::class, 'preCheck'])
        ->name('wms.import-foto.pre-check')
        ->middleware('permission:wms.view');

    Route::post('/wms/import-foto/chunk', [BulkFotoUploadController::class, 'uploadChunk'])
        ->name('wms.import-foto.chunk')
        ->middleware('permission:wms.view');

    Route::post('/wms/import-foto/clear-session', [BulkFotoUploadController::class, 'clearSession'])
        ->name('wms.import-foto.clear-session')
        ->middleware('permission:wms.view');

    // Cetak Dokumen PO Fisik & Dokumen Penolakan PO (Print A4 & WhatsApp)
    Route::get('/wms/po/{id}/print', function ($id) {
        $po = PurchaseOrder::with(['supplier', 'gudangTujuan.cabang', 'items.produk', 'items.skuVariant'])->findOrFail($id);

        return view('modules.wms.po-print', ['po' => $po]);
    })->name('wms.po.print')->middleware('permission:wms.view');

    Route::get('/wms/po/{id}/print-penolakan', function ($id) {
        $po = PurchaseOrder::with(['supplier', 'gudangTujuan.cabang', 'items.produk', 'items.skuVariant'])->findOrFail($id);

        return view('modules.wms.po-print-penolakan', ['po' => $po]);
    })->name('wms.po.print-penolakan')->middleware('permission:wms.view');

    // Cetak Dokumen Bukti Penerimaan Barang (GRN) Setengah A4 (A5)
    Route::get('/wms/grn/{id}/print', function ($id) {
        $grn = Grn::with(['purchaseOrder.supplier', 'purchaseOrder.gudangTujuan.cabang', 'gudang.cabang', 'user'])->findOrFail($id);

        return view('modules.wms.grn-print', ['grn' => $grn]);
    })->name('wms.grn.print')->middleware('permission:wms.view');

    // Cetak Dokumen Surat Pengantar Retur Pembelian / Retur ke Supplier (A5/A4 Standar)
    Route::get('/wms/retur-pembelian/{id}/print', function ($id) {
        $retur = ReturnPembelian::with(['supplier', 'items.produk', 'gudang.cabang', 'user'])->findOrFail($id);

        return view('modules.wms.retur-pembelian-print', ['retur' => $retur]);
    })->name('wms.retur-pembelian.print')->middleware('permission:wms.view');

    // Cetak Label Pengiriman Ekspedisi Pesanan Online (SOT Printer)
    Route::get('/pos/pesanan-online/{id}/print-label', function ($id) {
        $transaksi = Transaksi::with(['items.produk', 'pelanggan', 'cabang', 'pengiriman'])->findOrFail($id);

        return view('modules.pos.label-pengiriman-print', ['transaksi' => $transaksi]);
    })->name('pesanan-online.print-label')->middleware('permission:pos.view');

    // Cetak Dokumen Slip Gaji Karyawan (SOT Printer)
    Route::get('/hr/slip/{id}/print', function ($id) {
        $slip = PayrollSlip::with(['karyawan.cabang', 'komisiDetails.tiketServis', 'periode'])->findOrFail($id);
        $user = auth()->user();
        $isManager = $user && ($user->can('kelola-payroll') || $user->can('kelola-hr'));
        $isOwner = $user && (int) $slip->karyawan?->user_id === (int) $user->id;

        abort_unless($isManager || $isOwner, 403, 'Anda tidak memiliki hak akses untuk mencetak slip gaji ini.');

        if ($isManager && ! $user->hasRole('super-admin')) {
            $cabangId = session('cabang_id');
            if ($cabangId && $slip->karyawan?->cabang_id && (int) $slip->karyawan->cabang_id !== (int) $cabangId) {
                abort(403, 'Slip gaji bukan milik cabang aktif Anda.');
            }
        }

        return view('modules.hr.slip-gaji-print', ['slip' => $slip]);
    })->name('hr.slip.print');

    // Cetak Dokumen Laporan Pajak Bulanan (SOT Printer)
    Route::get('/laporan-pajak/print', function (Request $request) {
        $cabangId = session('cabang_id');
        $periodeDari = $request->query('dari', now()->startOfMonth()->toDateString());
        $periodeSampai = $request->query('sampai', now()->toDateString());

        $svc = app(PajakService::class);
        $pajakConfig = [
            'enabled' => $cabangId ? $svc->enabled($cabangId) : false,
            'percent' => $svc->getPercent($cabangId),
        ];

        $rekap = $svc->rekapPeriode($cabangId, $periodeDari, $periodeSampai);
        $rows = $svc->rincianKeluaran($cabangId, $periodeDari, $periodeSampai);

        return view('modules.akunting.laporan-pajak-print', [
            'periodeDari' => $periodeDari,
            'periodeSampai' => $periodeSampai,
            'pajakConfig' => $pajakConfig,
            'rekap' => $rekap,
            'rows' => $rows,
        ]);
    })->name('laporan.pajak.print')->middleware('permission:laporan.cabang');

    // [F3-7] Cycle Count Otomatis (G-18) — jadwal CRUD + daftar task count
    // RBAC: permission wms.view utk lihat; mutasi (jadwal/count) di-gate wms.opname di komponen
    Route::get('/wms/cycle-count', CycleCountPage::class)
        ->name('wms.cycle-count')
        ->middleware('permission:wms.view');

    Route::get('/catat-barang', CatatBarangPage::class)
        ->name('catat-barang')
        ->middleware('permission:wms.view');

    // Halaman cetak mandiri untuk Export PDF (hindari area modal dark mode)
    Route::get('/catat-barang/cetak', function (Request $request) {
        $header = App\Models\CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->findOrFail($request->query('id'));
        $kolom = array_values(array_filter(
            explode(',', (string) $request->query('kolom', '')),
            fn ($key) => array_key_exists($key, CatatBarangPage::KOLOM)
        ));
        if ($kolom === []) {
            $kolom = array_keys(CatatBarangPage::KOLOM);
        }
        $labels = collect(CatatBarangPage::KOLOM)->only($kolom)->all();
        $semua = $header->details()->with(['supplier', 'rak', 'user'])->latest()->orderByDesc('id')->get()
            ->map(fn ($d) => CatatBarangPage::exportRow($d));
        $pisah = $request->boolean('pisah');
        $grup = $pisah
            ? $semua->groupBy(fn ($r) => $r['supplier'] ?: 'Tanpa supplier')
            : collect(['' => $semua]);
        $cfg = app(WebKonsumenService::class)->getAll();
        $identitas = [
            'nama' => config('app.name', 'UTEParts'),
            'alamat' => (string) ($cfg['store_address'] ?? ''),
            'telepon' => (string) ($cfg['store_phone'] ?? ''),
        ];

        return view('modules.wms.catat-barang-cetak', [
            'header' => $header,
            'grup' => $grup,
            'kolom' => $kolom,
            'labels' => $labels,
            'kop' => $request->boolean('kop'),
            'identitas' => $identitas,
        ]);
    })->name('catat-barang.cetak')->middleware('permission:wms.view');

    Route::get('/kontak', KontakPage::class)
        ->name('kontak')
        ->middleware('permission:crm.view');

    // Servis HP Kanban Screen — [T-06] wajib role dgn permission servis.view (staf)
    Route::get('/servis', ServisBoard::class)->name('servis')->middleware('permission:servis.view');

    // Dashboard Komplain Pasca-Servis — regulator/admin (laporan.cabang)
    Route::get('/servis/komplain', KomplainDashboard::class)
        ->name('servis.komplain')
        ->middleware('permission:laporan.cabang');

    // CRM & Membership Screen — RBAC: permission crm.view
    Route::get('/crm', CrmDashboard::class)->name('crm')->middleware('permission:crm.view');
    Route::get('/crm/{tab}', CrmDashboard::class)
        ->name('crm.tab')
        ->whereIn('tab', ['pelanggan', 'tier', 'broadcast', 'voucher'])
        ->middleware('permission:crm.view');

    // Lead Pipeline Kanban — [F2-1] wajib permission crm.view
    Route::get('/crm/leads', LeadKanban::class)->name('crm.leads')->middleware('permission:crm.view');

    // Reseller & Komisi Screen — RBAC: permission reseller.view
    Route::get('/reseller', ResellerDashboard::class)->name('reseller')->middleware('permission:reseller.view');
    Route::get('/reseller/{tab}', ResellerDashboard::class)
        ->name('reseller.tab')
        ->whereIn('tab', ['reseller', 'komisi', 'skema'])
        ->middleware('permission:reseller.view');
    Route::get('/crm/reseller', fn () => redirect()->route('reseller'))->name('crm.reseller')->middleware('permission:reseller.view');

    // Akunting & Keuangan Screen
    // [B-10a / P0-2] sebelumnya hanya `auth` (grup parent) → Livewire bisa post
    // jurnal manual, buat COA, dan bayar AR/AP tanpa permission. Permission WAJIB
    // pakai yang sudah ada di RolesAndPermissionsSeeder (tidak ada permission baru).
    Route::get('/akunting', AkuntingDashboard::class)
        ->name('akunting')
        ->middleware('permission:akunting.view');

    // [Permalink Tab Akunting (ISO/SAK)]
    Route::get('/akunting/{tab}', AkuntingDashboard::class)
        ->name('akunting.tab')
        ->whereIn('tab', [
            'laporan',
            'jurnal',
            'buku-besar',
            'coa',
            'piutang',
            'utang',
            'matching-kas',
            'diagnosa-neraca',
            'tutup-buku',
            'neraca-saldo',
            'rekonsiliasi-bank',
        ])
        ->middleware('permission:akunting.view');

    // [F3-3] Register Aset Tetap & Depresiasi — halaman terpisah dari dashboard
    // akunting (sebelumnya komponennya ada tapi tanpa view & tanpa route → tidak
    // bisa diakses user sama sekali, audit B-10).
    // RBAC: permission akunting.view. Mutasi di-gate di komponen AsetRegister:
    // akunting.create (tambah aset), akunting.approve (depresiasi + disposal).
    Route::get('/akunting/aset', AsetRegister::class)
        ->name('aset.register')
        ->middleware('permission:akunting.view');

    // [F1-2] Laporan Pajak Bulanan — RBAC: permission laporan.cabang (finance + admin-toko)
    Route::get('/laporan-pajak', LaporanPajak::class)
        ->name('laporan.pajak')
        ->middleware('permission:laporan.cabang');

    // Omnichannel Command Center Screen — RBAC: permission omnichannel.view
    Route::get('/omnichannel', OmnichannelCommandCenter::class)->name('omnichannel')->middleware('permission:omnichannel.view');
    Route::get('/omnichannel/{tab}', OmnichannelCommandCenter::class)
        ->name('omnichannel.tab')
        ->whereIn('tab', ['channels', 'mapping', 'orders', 'returns'])
        ->middleware('permission:omnichannel.view');
    Route::get('/omnichannel/channels/{id}/auth-redirect', [OmnichannelController::class, 'authRedirect'])->name('omnichannel.auth.redirect')->middleware('permission:omnichannel.manage');
    Route::get('/omnichannel/callback/{platform}', [OmnichannelController::class, 'authCallback'])->name('omnichannel.auth.callback');

    // Pengaturan & RBAC Screen — RBAC: permission pengaturan.manage|user.view
    Route::get('/pengaturan', SettingsRbac::class)->name('pengaturan')->middleware('permission:pengaturan.manage|user.view');
    Route::get('/pengaturan/web-konsumen', WebKonsumenSettings::class)->name('pengaturan.web-konsumen')->middleware('permission:pengaturan.manage');
    Route::get('/pengaturan/web-konsumen/{tab}', WebKonsumenSettings::class)
        ->name('pengaturan.web-konsumen.tab')
        ->whereIn('tab', ['hero', 'branding', 'banner', 'stok', 'panduan', 'review', 'faq', 'kontak', 'pembayaran', 'footer', 'preview'])
        ->middleware('permission:pengaturan.manage');

    Route::post('/system/clear-cache', [RbacController::class, 'clearCache'])
        ->name('system.clear-cache')
        ->middleware('permission:pengaturan.manage');

    Route::get('/pengaturan/database/download/{filename}', [RbacController::class, 'downloadDatabaseBackup'])
        ->name('pengaturan.database.download')
        ->middleware('permission:pengaturan.manage|user.view');

    Route::get('/pengaturan/{tab}', SettingsRbac::class)
        ->name('pengaturan.tab')
        ->whereIn('tab', [
            'users', 'role', 'cabang', 'master-produk', 'master_produk', 'export-import', 'export_import',
            'master', 'loyalitas', 'pajak', 'printer', 'integrasi', 'database', 'qris', 'audit', 'keamanan', 'jaringan',
            'akses', 'katalog', 'kebijakan', 'operasional', 'sistem', 'wilayah',
        ])
        ->middleware('permission:pengaturan.manage|user.view');

    // [F1-4] Audit Trail Log Aktivitas Sistem
    Route::get('/audit-log', RiwayatAktivitas::class)->name('audit-log')->middleware('permission:lihat-audit-log');

    // [F2-4] BI Drill-down & Custom Report Builder
    Route::get('/laporan', ReportBuilder::class)->name('laporan')->middleware('permission:laporan.cabang');
    Route::get('/laporan/drill/{model}/{id?}', DrillDownViewer::class)->name('laporan.drill')->middleware('permission:laporan.cabang');
    Route::get('/export/download', [AkuntingController::class, 'exportDownload'])
        ->name('export.download')
        ->middleware('permission:laporan.cabang');

    // [F2-3] Laporan Histori Nomor Seri (trace garansi) — RBAC: permission laporan.cabang (pola laporan existing)
    Route::get('/laporan/nomor-seri', LaporanNomorSeri::class)
        ->name('laporan.nomor-seri')
        ->middleware('permission:laporan.cabang');

    // [F3-8 / Onboarding-Offboarding] Manajemen Karyawan, Rekrut & Terminasi — admin/finance (kelola-hr)
    Route::get('/hr/karyawan', KaryawanPage::class)
        ->name('hr.karyawan')
        ->middleware('permission:kelola-hr');

    // [F3-8] HR & Payroll Screen — [PRD §4.3] RBAC `kelola-payroll` (super-admin + finance saja);
    // teknisi lihat slip sendiri hanya via guard komponen PayrollSlipDetail (user_id + cabang)
    Route::get('/hr/payroll', PayrollPage::class)
        ->name('hr.payroll')
        ->middleware('permission:kelola-payroll');
    Route::get('/hr/payroll/{tab}', PayrollPage::class)
        ->name('hr.payroll.tab')
        ->whereIn('tab', ['payroll', 'karyawan'])
        ->middleware('permission:kelola-payroll');

    // [F3-8b] HR Absensi, Shift & KPI — admin/finance (kelola-hr)
    Route::get('/hr/absensi', HrAbsensiKpiPage::class)
        ->name('hr.absensi')
        ->middleware('permission:kelola-hr');
    Route::get('/hr/absensi/{tab}', HrAbsensiKpiPage::class)
        ->name('hr.absensi.tab')
        ->whereIn('tab', ['kiosk', 'shift', 'roster', 'absensi', 'kpi'])
        ->middleware('permission:kelola-hr');

    // [F3-8b] Absensi & KPI karyawan (lihat milik sendiri)
    Route::get('/hr/saya', HrSayaPage::class)
        ->name('hr.saya')
        ->middleware('permission:hr.lihat-sendiri');

    // [F3-8c] Rule builder komisi multi-aktor — admin/finance (kelola-hr)
    Route::get('/hr/komisi-skema', KomisiSkemaPage::class)
        ->name('hr.komisi-skema')
        ->middleware('permission:kelola-hr');

    // [BH] Bagi hasil jasa teknisi non-gaji — admin/finance (kelola-bagi-hasil)
    Route::get('/hr/bagi-hasil', BagiHasilPage::class)
        ->name('hr.bagi-hasil')
        ->middleware('permission:kelola-bagi-hasil');
    Route::get('/hr/bagi-hasil/{tab}', BagiHasilPage::class)
        ->name('hr.bagi-hasil.tab')
        ->whereIn('tab', ['rule', 'transaksi', 'payout'])
        ->middleware('permission:kelola-bagi-hasil');

    // [F1-1] Workflow Approval Inbox — RBAC: permission approve-workflow (spatie middleware)
    Route::get('/approvals', ApprovalInbox::class)
        ->name('approvals')
        ->middleware('permission:approve-workflow');
});

// ===== [F1-3] 2FA TOTP — login challenge (guest, setelah password valid) =====
Route::get('/app/login/2fa', [TwoFactorChallengeController::class, 'show'])
    ->name('two-factor.challenge');
Route::post('/app/login/2fa', [TwoFactorChallengeController::class, 'verify'])
    ->middleware('throttle:15,1')
    ->name('two-factor.challenge.post');

// ===== [F1-3] 2FA setup UI — wajib login backoffice =====
Route::middleware(['auth', 'setup.completed'])->prefix('app/keamanan')->group(function () {
    Route::get('/dua-faktor', [TwoFactorSetupController::class, 'show'])->name('two-factor.setup');
    Route::post('/dua-faktor/aktifkan', [TwoFactorSetupController::class, 'enable'])->name('two-factor.enable');
    Route::post('/dua-faktor/nonaktifkan', [TwoFactorSetupController::class, 'disable'])->name('two-factor.disable');
    Route::post('/dua-faktor/kode-cadangan', [TwoFactorSetupController::class, 'regenerateBackupCodes'])->name('two-factor.backup-codes');
    Route::get('/sesi', SessionManagementPage::class)->name('keamanan.sesi')->middleware('permission:kelola-sesi');
});

// Fallback web session download for export notifications
Route::middleware(['web', 'auth', 'permission:laporan.cabang'])->group(function () {
    Route::get('/api/akunting/export/download', [AkuntingController::class, 'exportDownload']);
});
