<?php

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\InternalBackupController;
use App\Http\Controllers\InternalMemberNotificationController;
use App\Http\Controllers\InternalOtpController;
use App\Http\Controllers\InternalWaController;
use App\Http\Controllers\PublicWilayahController;
use App\Modules\Akunting\Controllers\AkuntingController;
use App\Modules\Crm\Controllers\CrmController;
use App\Modules\Crm\Controllers\VoucherController;
use App\Modules\Marketplace\Controllers\ImportController;
use App\Modules\Marketplace\Controllers\PaymentController;
use App\Modules\Marketplace\Controllers\ShippingController;
use App\Modules\Marketplace\Controllers\ShopController;
use App\Modules\Omnichannel\Controllers\OmnichannelController;
use App\Modules\Pos\Controllers\PosController;
use App\Modules\Pos\Controllers\QrisNotificationController;
use App\Modules\Pos\Controllers\ReturnPenjualanController;
use App\Modules\Rbac\Controllers\AuthController;
use App\Modules\Rbac\Controllers\RbacController;
use App\Modules\Rbac\Controllers\RbacFlexController;
use App\Modules\Reseller\Controllers\ResellerController;
use App\Modules\Servis\Controllers\ServisController;
use App\Modules\Sync\Http\Controllers\SyncController;
use App\Modules\Wms\Controllers\ProcurementController;
use App\Modules\Wms\Controllers\ReturnPembelianController;
use App\Modules\Wms\Controllers\WmsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// [CI/CD & Ops Probe] Zero-Downtime Health Check Endpoint (Security token protected)
Route::get('/health', HealthCheckController::class);

// ===== Global API rate limiting (T-28) =====
// Apply throttle:60,1 to all API routes unless overridden by specific route
Route::middleware(['throttle:60,1'])->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    // [API: AUTH-01] Login — rate limited (PRD §6) - stricter limit
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // [API: SERVICE-06b] Approve/reject estimasi publik (token, tanpa login)
    // [API: SERVICE-07] Booking servis online publik (marketplace)
    // [API: SERVICE-08] Tracking servis publik (token, tanpa login) (T-22)
    Route::post('/servis/public/approve/{token}', [ServisController::class, 'publicApprove'])->middleware('throttle:15,1');
    Route::post('/servis/booking-online', [ServisController::class, 'bookingOnline'])->middleware('throttle:15,1');
    Route::get('/servis/tracking/{token}', [ServisController::class, 'trackingPublik'])->middleware('throttle:30,1');

    // [API: QRIS-01] Webhook Notifikasi Pembayaran QRIS dari Android forwarder & polling status
    Route::match(['get', 'post'], '/webhook/qris-notif', [QrisNotificationController::class, 'handle']);
    Route::get('/qris/check-status', [QrisNotificationController::class, 'checkStatus']);

    // Authenticated routes
    Route::middleware(['auth:sanctum', 'cabang.selected'])->group(function () {
        // [API: AUTH-02] Select branch
        Route::post('/select-branch', [AuthController::class, 'selectBranch']);
        // [API: AUTH-03] Theme preference (T-32)
        Route::post('/user/theme', [AuthController::class, 'updateTheme']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // [API: RBAC-02] My permissions
        Route::get('/me/permissions', [RbacController::class, 'permissions']);

        // [API: RBAC-01] User management
        Route::get('/users', [RbacController::class, 'index'])->middleware('permission:user.view');
        Route::post('/users', [RbacController::class, 'store'])->middleware('permission:user.create');
        Route::put('/users/{user}', [RbacController::class, 'update'])->middleware('permission:user.edit');

        // [API: RBAC-05..07][T-25] Role custom + permission matrix editable
        Route::prefix('rbac')->group(function () {
            Route::get('/roles', [RbacFlexController::class, 'indexRoles'])->middleware('permission:user.view');
            Route::post('/roles', [RbacFlexController::class, 'storeRole'])->middleware('permission:user.create');
            Route::put('/roles/{id}/permissions', [RbacFlexController::class, 'updateRolePermissions'])->middleware('permission:user.edit');
            Route::delete('/roles/{id}', [RbacFlexController::class, 'destroyRole'])->middleware('permission:user.delete');
        });

        // [API: POS-01, POS-02, PRICING-01] Modul POS
        Route::prefix('pos')->group(function () {
            Route::get('/master-offline', [PosController::class, 'masterOffline'])->middleware('permission:pos.view|pos.view-own');
            Route::post('/sync-offline', [PosController::class, 'syncOffline'])->middleware('permission:pos.create|pos.view-own');
            Route::get('/produk', [PosController::class, 'products'])->middleware('permission:pos.view');
            Route::get('/pelanggan', [PosController::class, 'pelanggan'])->middleware('permission:pos.view'); // [T-08] POS-06
            Route::get('/transaksi', [PosController::class, 'index'])->middleware('permission:pos.view'); // [T-03] POS-05
            Route::post('/transaksi', [PosController::class, 'store'])->middleware('permission:pos.create');
            Route::post('/transaksi/{id}/tahan', [PosController::class, 'tahan'])->middleware('permission:pos.create'); // [T-03] POS-04
            Route::post('/transaksi/{id}/resume', [PosController::class, 'resume'])->middleware('permission:pos.create'); // [T-03]
            // [T-09] Kas sesi
            Route::post('/kas/buka', [PosController::class, 'bukaKas'])->middleware('permission:pos.create'); // POS-07
            Route::post('/kas/tutup', [PosController::class, 'tutupKas'])->middleware('permission:pos.create'); // POS-08
            Route::get('/kas/riwayat', [PosController::class, 'riwayatKas'])->middleware('permission:pos.view'); // POS-09
            Route::post('/transaksi/{id}/print', [PosController::class, 'printStruk'])->middleware('permission:pos.view'); // [T-35] POS-10
            Route::post('/print-raw', [PosController::class, 'printRaw'])->middleware('permission:pos.view'); // [T-36] Print raw ESC/POS via CUPS
            Route::get('/printers', [PosController::class, 'listPrinters'])->middleware('permission:pos.view');
            Route::post('/printer/default', [PosController::class, 'setDefaultPrinter'])->middleware('permission:pos.view');

            // Retur Penjualan
            Route::get('/retur', [ReturnPenjualanController::class, 'index'])->middleware('permission:pos.view');
            Route::get('/retur/{id}', [ReturnPenjualanController::class, 'show'])->middleware('permission:pos.view');
            Route::post('/retur', [ReturnPenjualanController::class, 'store'])->middleware('permission:pos.create');
            Route::post('/sync-retur', [ReturnPenjualanController::class, 'syncOffline'])->middleware('permission:pos.create|pos.view-own');
        });
        Route::get('/pricing/{produk_id}', [PosController::class, 'resolvePrice'])->middleware('permission:pos.view');

        // [API: WMS-01..08] Modul WMS
        Route::prefix('wms')->group(function () {
            Route::get('/stok', [WmsController::class, 'stok'])->middleware('permission:wms.view');
            Route::post('/transfer', [WmsController::class, 'storeTransfer'])->middleware('permission:wms.transfer');
            Route::put('/transfer/{id}/kirim', [WmsController::class, 'kirimTransfer'])->middleware('permission:wms.transfer');
            Route::put('/transfer/{id}/terima', [WmsController::class, 'terimaTransfer'])->middleware('permission:wms.transfer');
            Route::post('/opname', [WmsController::class, 'storeOpname'])->middleware('permission:wms.opname');
            Route::post('/opname/{id}/items', [WmsController::class, 'inputOpnameItems'])->middleware('permission:wms.opname');
            Route::put('/opname/{id}/approve', [WmsController::class, 'approveOpname'])->middleware('permission:wms.approve-opname');
            Route::get('/kartu-stok/{produk_id}', [WmsController::class, 'kartuStok'])->middleware('permission:wms.view');

            // [T-10] WMS-09..12: Supplier & PO
            Route::get('/supplier', [WmsController::class, 'supplier'])->middleware('permission:wms.view');
            Route::post('/supplier', [WmsController::class, 'storeSupplier'])->middleware('permission:wms.create');
            Route::put('/supplier/{id}', [WmsController::class, 'updateSupplier'])->name('wms.supplier.update')->middleware('permission:wms.create');
            Route::delete('/supplier/{id}', [WmsController::class, 'destroySupplier'])->name('wms.supplier.destroy')->middleware('permission:wms.create');
            Route::get('/po', [WmsController::class, 'indexPo'])->middleware('permission:wms.view');
            Route::get('/po/{id}', [WmsController::class, 'showPo'])->middleware('permission:wms.view');
            Route::post('/po', [WmsController::class, 'storePo'])->middleware('permission:wms.create');
            Route::put('/po/{id}/status', [WmsController::class, 'updatePoStatus'])->middleware('permission:wms.create');
            Route::post('/po/{id}/bayar', [WmsController::class, 'bayarPo'])->middleware('role_or_permission:super-admin|utang.manage|akunting.create');

            // [API: WMS-GRN] Goods Received Note (Penerimaan Barang PO)
            Route::get('/grn', [WmsController::class, 'indexGrn'])->middleware('permission:wms.view');
            Route::get('/grn/{id}', [WmsController::class, 'showGrn'])->middleware('permission:wms.view');
            Route::post('/grn', [WmsController::class, 'storeGrn'])->middleware('permission:wms.receive-po|wms.create');
            Route::post('/grn/{id}/setujui', [WmsController::class, 'approveGrn'])->middleware('permission:approve-workflow');
            Route::post('/grn/{id}/tolak', [WmsController::class, 'rejectGrn'])->middleware('permission:approve-workflow');

            // [WMS-13] Rak CRUD
            Route::get('/rak', [WmsController::class, 'indexRak'])->name('wms.rak.index')->middleware('permission:wms.view');
            Route::post('/rak', [WmsController::class, 'storeRak'])->name('wms.rak.store')->middleware('permission:wms.create');
            Route::put('/rak/{id}', [WmsController::class, 'updateRak'])->name('wms.rak.update')->middleware('permission:wms.create');
            Route::delete('/rak/{id}', [WmsController::class, 'destroyRak'])->name('wms.rak.destroy')->middleware('permission:wms.create');

            // [T-15] WMS-14: generate barcode
            Route::post('/produk/{id}/generate-barcode', [WmsController::class, 'generateBarcode'])->middleware('permission:wms.create');
            Route::delete('/produk/{id}', [WmsController::class, 'destroyProduk'])->name('wms.produk.destroy')->middleware('permission:wms.delete');

            // [T-44] Master data pendukung produk
            Route::get('/brand', [WmsController::class, 'indexBrand'])->middleware('permission:wms.view');
            Route::get('/kualitas', [WmsController::class, 'indexKualitas'])->middleware('permission:wms.view');
            Route::get('/tipe-hp', [WmsController::class, 'indexTipeHp'])->middleware('permission:wms.view');

            // [T-43] Import master produk Excel (template → preview → commit via queue)
            Route::get('/produk/import/template', [WmsController::class, 'downloadTemplateProduk'])->middleware('permission:wms.create');
            Route::post('/produk/import/preview', [WmsController::class, 'previewImportProduk'])->middleware('permission:wms.create');
            Route::post('/produk/import/commit', [WmsController::class, 'commitImportProduk'])->middleware('permission:wms.create');
            Route::get('/produk/import/log/{id}', [WmsController::class, 'importLog'])->middleware('permission:wms.view');

            // [API: WMS-PROCUREMENT-01/02] Rekomendasi Pengadaan Stok (ABC, ROP, Min-Max, Modified JIT)
            Route::get('/procurement/recommendations', [ProcurementController::class, 'recommendations'])->middleware('permission:wms.view');
            Route::get('/procurement/summary', [ProcurementController::class, 'summary'])->middleware('permission:wms.view');

            // Retur Pembelian (ke Supplier)
            Route::get('/retur-pembelian', [ReturnPembelianController::class, 'index'])->middleware('permission:wms.view');
            Route::get('/retur-pembelian/{id}', [ReturnPembelianController::class, 'show'])->middleware('permission:wms.view');
            Route::post('/retur-pembelian', [ReturnPembelianController::class, 'store'])->middleware('permission:wms.create');
        });

        // [API: SERVICE-01..06] Modul Servis HP
        Route::prefix('servis')->group(function () {
            Route::get('/active-offline', [ServisController::class, 'activeOffline'])->middleware('permission:servis.view|pos.view');
            Route::post('/sync-pickup', [ServisController::class, 'syncPickupOffline'])->middleware('permission:servis.payment|pos.create');
            Route::get('/', [ServisController::class, 'index'])->middleware('permission:servis.view');
            Route::post('/', [ServisController::class, 'store'])->middleware('permission:servis.create');
            Route::get('/{id}', [ServisController::class, 'show'])->middleware('permission:servis.view');
            Route::put('/{id}/status', [ServisController::class, 'updateStatus'])->middleware('permission:servis.update-status');
            Route::post('/{id}/bayar', [ServisController::class, 'bayar'])->middleware('permission:servis.payment'); // [T-12][P2-1/T-04] pelunasan ada permission sendiri
            Route::post('/{id}/estimasi', [ServisController::class, 'setEstimasi'])->middleware('permission:servis.update-status');
            Route::post('/{id}/sparepart', [ServisController::class, 'inputSparepart'])->middleware('permission:servis.input-sparepart');
            Route::post('/{id}/pekerjaan', [ServisController::class, 'inputPekerjaan'])->middleware('permission:servis.input-sparepart'); // [T-17]
        });

        // [API: CRM-01..05] Modul CRM & Tier
        Route::prefix('crm')->group(function () {
            Route::get('/pelanggan', [CrmController::class, 'index'])->middleware('permission:crm.view');
            Route::post('/pelanggan', [CrmController::class, 'store'])->middleware('permission:crm.create'); // [T-04] CRM-06
            Route::get('/pelanggan/{id}', [CrmController::class, 'show'])->middleware('permission:crm.view');
            Route::put('/pelanggan/{id}', [CrmController::class, 'update'])->middleware('permission:crm.edit');
            Route::delete('/pelanggan/{id}', [CrmController::class, 'destroy'])->middleware('permission:crm.delete');
            Route::get('/tiers', [CrmController::class, 'indexTiers'])->middleware('permission:crm.view');
            Route::post('/tiers', [CrmController::class, 'storeTier'])->middleware('permission:tier.manage');
            Route::put('/tiers/{id}', [CrmController::class, 'updateTier'])->middleware('permission:tier.manage');
            Route::delete('/tiers/{id}', [CrmController::class, 'destroyTier'])->middleware('permission:tier.manage');
            Route::post('/recalc-tier', [CrmController::class, 'recalcTiers'])->middleware('permission:tier.manage');
            Route::match(['get', 'post'], '/config', [CrmController::class, 'config'])->middleware('permission:tier.manage'); // [T-22] CRM-07
            Route::post('/broadcast/kampanye', [CrmController::class, 'broadcastKampanye'])->middleware('permission:crm.broadcast'); // [T-23] CRM-08
            Route::get('/broadcast/{id}/log', [CrmController::class, 'broadcastLog'])->middleware('permission:crm.broadcast'); // [T-23] CRM-09
            Route::post('/broadcast', [CrmController::class, 'broadcast'])->middleware('permission:crm.broadcast');

            // [API: CRM-10..18][F2-1] Lead Pipeline
            Route::get('/leads', [CrmController::class, 'indexLeads'])->middleware('permission:crm.view');
            Route::post('/leads', [CrmController::class, 'storeLead'])->middleware('permission:crm.create');
            Route::get('/leads/kanban', [CrmController::class, 'kanbanLeads'])->middleware('permission:crm.view');
            Route::get('/leads/funnel', [CrmController::class, 'funnelLeads'])->middleware('permission:crm.view');
            Route::post('/leads/bulk-stage', [CrmController::class, 'bulkUpdateLeadStage'])->middleware('permission:crm.edit');
            Route::get('/leads/{id}', [CrmController::class, 'showLead'])->middleware('permission:crm.view');
            Route::put('/leads/{id}', [CrmController::class, 'updateLead'])->middleware('permission:crm.edit');
            Route::delete('/leads/{id}', [CrmController::class, 'destroyLead'])->middleware('permission:crm.delete');
            Route::post('/leads/{id}/convert', [CrmController::class, 'convertLead'])->middleware('permission:crm.edit');

            // [API: VOUCHER-01..07] Voucher & Promo
            Route::get('/vouchers', [VoucherController::class, 'index'])->middleware('permission:voucher.view');
            Route::post('/vouchers', [VoucherController::class, 'store'])->middleware('permission:voucher.create');
            Route::get('/vouchers/{id}', [VoucherController::class, 'show'])->middleware('permission:voucher.view');
            Route::put('/vouchers/{id}', [VoucherController::class, 'update'])->middleware('permission:voucher.edit');
            Route::delete('/vouchers/{id}', [VoucherController::class, 'destroy'])->middleware('permission:voucher.delete');
            Route::post('/vouchers/{id}/generate-codes', [VoucherController::class, 'generateCodes'])->middleware('permission:voucher.edit');
            Route::get('/vouchers/{id}/export', [VoucherController::class, 'export'])->middleware('permission:voucher.view');
        });

        // [API: VOUCHER-08] Validasi kode voucher lintas kanal
        Route::post('/vouchers/validate', [VoucherController::class, 'validateCode'])->middleware('throttle:30,1');

        // [API: RESELLER-01..06][T-21] Modul Reseller & Komisi
        Route::prefix('reseller')->group(function () {
            Route::get('/', [ResellerController::class, 'index'])->middleware('permission:reseller.view');
            Route::post('/daftar', [ResellerController::class, 'daftarReseller'])->middleware('permission:reseller.manage');
            Route::get('/komisi', [ResellerController::class, 'indexKomisi'])->middleware('permission:komisi.view');
            Route::post('/komisi/approve', [ResellerController::class, 'approveKomisi'])->middleware('permission:komisi.approve');
            Route::get('/skema-komisi', [ResellerController::class, 'indexSkemaKomisi'])->middleware('permission:reseller.view');
            Route::post('/skema-komisi', [ResellerController::class, 'storeSkemaKomisi'])->middleware('permission:reseller.manage');
            Route::get('/skema/{id}', [ResellerController::class, 'skemaReseller'])->middleware('permission:reseller.view');
        });

        // [API: ACC-01..10] Modul Akunting
        Route::prefix('akunting')->group(function () {
            Route::get('/coa', [AkuntingController::class, 'indexCoa'])->middleware('permission:akunting.view');
            Route::post('/coa', [AkuntingController::class, 'storeCoa'])->middleware('permission:akunting.create');
            Route::put('/coa/{id}', [AkuntingController::class, 'updateCoa'])->middleware('permission:akunting.edit');
            Route::get('/jurnal', [AkuntingController::class, 'indexJurnal'])->middleware('permission:akunting.view');
            Route::post('/jurnal-manual', [AkuntingController::class, 'storeJurnalManual'])->middleware('permission:akunting.create');
            Route::post('/jurnal/{noJurnal}/reversal', [AkuntingController::class, 'reversalJurnal'])->middleware('permission:akunting.approve');
            Route::get('/laporan/laba-rugi', [AkuntingController::class, 'labaRugi'])->middleware('permission:laporan.cabang');
            Route::get('/laporan/neraca', [AkuntingController::class, 'neraca'])->middleware('permission:laporan.cabang');
            Route::get('/laporan/neraca-saldo', [AkuntingController::class, 'neracaSaldo'])->middleware('permission:laporan.cabang');
            Route::get('/laporan/arus-kas', [AkuntingController::class, 'arusKas'])->middleware('permission:laporan.cabang');
            Route::get('/kas-sesi', [AkuntingController::class, 'kasSesi'])->middleware('permission:laporan.cabang'); // [T-33] riwayat sesi kas
            Route::post('/rekonsiliasi-bank/upload', [AkuntingController::class, 'uploadRekonsiliasiBank'])->middleware('permission:akunting.create');
            Route::post('/rekonsiliasi-bank/item/{id}/penyesuaian', [AkuntingController::class, 'penyesuaianRekonsiliasiItem'])->middleware('permission:akunting.create');
            Route::post('/export', [AkuntingController::class, 'export'])->middleware('permission:laporan.cabang'); // [T-24] ACC-11
            Route::get('/export/download', [AkuntingController::class, 'exportDownload'])->middleware('permission:laporan.cabang'); // ACC-11b
            Route::get('/buku-besar/{akunId}', [AkuntingController::class, 'bukuBesar'])->middleware('permission:akunting.view');
            Route::get('/piutang', [AkuntingController::class, 'indexPiutang'])->middleware('permission:piutang.view');
            Route::post('/piutang/{id}/bayar', [AkuntingController::class, 'bayarPiutang'])->middleware('permission:piutang.manage');
            Route::get('/utang', [AkuntingController::class, 'indexUtang'])->middleware('permission:utang.view');
            Route::post('/utang/{id}/bayar', [AkuntingController::class, 'bayarUtang'])->middleware('permission:utang.manage');
        });
    });

    // ===== Marketplace publik (tanpa auth) =====
    // [API: SHOP-01, SHOP-02] Katalog & detail publik
    Route::prefix('shop')->group(function () {
        Route::get('/produk', [ShopController::class, 'produk'])->middleware('throttle:60,1');
        Route::get('/produk/{slug}', [ShopController::class, 'produkDetail'])->middleware('throttle:60,1');
        Route::get('/kategori', [ShopController::class, 'kategoriFilter'])->middleware('throttle:60,1');
    });

    // ===== Marketplace + Akun pelanggan (wajib auth:customer) =====
    Route::middleware('auth:customer')->group(function () {
        // Checkout marketplace (tanpa payment dulu)
        Route::post('/shop/checkout', [ShopController::class, 'checkout']);

        // [API: ACCOUNT-01, ACCOUNT-02] Dashboard pelanggan
        Route::get('/account/orders', [ShopController::class, 'accountOrders']);
        Route::get('/account/servis', [ShopController::class, 'accountServis']);
        Route::get('/account/vouchers', [VoucherController::class, 'accountVouchers']);

        // [API: PAY-01] Buat transaksi Duitku
        Route::post('/payment/create', [PaymentController::class, 'create']);
    });

    // Payment methods & check status publik (bisa diakses tanpa auth token)
    Route::get('/payment/methods', [PaymentController::class, 'paymentMethods']);
    Route::post('/payment/check-status', [PaymentController::class, 'checkStatus']);

    // ===== [API: PAY-02] Webhook Duitku — lihat routes/web.php (path tanpa prefix /api) =====
    // ===== [API: OMNI-05] Webhook channel — lihat routes/web.php =====

    // ===== [API: SHIP-01] Biteship ongkir + buat pengiriman =====
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/shipping/rates', [ShippingController::class, 'rates'])->middleware('permission:pos.view');
        Route::post('/shipping/create', [ShippingController::class, 'createShipment'])->middleware('permission:pos.view');
    });

    // ===== [API: IMPORT] Migrasi data Excel (PRD §4.11) =====
    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('import')->group(function () {
            Route::post('/produk/preview', [ImportController::class, 'previewProduk'])->middleware('permission:wms.create');
            Route::post('/produk/commit', [ImportController::class, 'commitProduk'])->middleware('permission:wms.create');
        });
    });

    // ===== [API: OMNI-01..06] Omnikanal (wajib role super-admin/admin-toko) =====
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/omnichannel/channels', [OmnichannelController::class, 'indexChannels'])->middleware('permission:omnichannel.view');
        Route::post('/omnichannel/channels', [OmnichannelController::class, 'storeChannel'])->middleware('permission:omnichannel.manage');
        Route::get('/omnichannel/channels/{id}/status', [OmnichannelController::class, 'statusChannel'])->middleware('permission:omnichannel.view');
        Route::get('/omnichannel/channels/{id}/health', [OmnichannelController::class, 'health'])->middleware('permission:omnichannel.view');
        Route::get('/omnichannel/channels/{id}/auth-url', [OmnichannelController::class, 'authRedirect'])->middleware('permission:omnichannel.manage');
        Route::post('/omnichannel/channels/{id}/mapping', [OmnichannelController::class, 'mapping'])->middleware('permission:omnichannel.manage');
        Route::get('/omnichannel/orders', [OmnichannelController::class, 'orders'])->middleware('permission:omnichannel.view');
        Route::post('/omnichannel/sync-stock', [OmnichannelController::class, 'syncStock'])->middleware('permission:omnichannel.manage');

        // [API: SERVICE-08] Tracking servis publik — dipindah ke group publik (T-22)
    });

}); // End global throttle:60,1 group (T-28)

// ===== Asymmetric Hybrid Sync Internal Endpoints (Dedicated Throttle: 300/min & Secure Signature) =====
Route::prefix('internal/sync')->middleware(['throttle:300,1'])->group(function () {
    Route::post('/push', [SyncController::class, 'push'])
        ->middleware('verify.sync');
    Route::post('/push-batch', [SyncController::class, 'pushBatch'])
        ->middleware('verify.sync');
    Route::get('/pull', [SyncController::class, 'pull'])
        ->middleware('verify.sync');
    Route::post('/ack', [SyncController::class, 'ack'])
        ->middleware('verify.sync');
    Route::get('/bootstrap', [SyncController::class, 'bootstrap'])
        ->middleware('verify.sync');
    Route::get('/health', [SyncController::class, 'health'])
        ->middleware('verify.sync');
});

// Dropdown wilayah publik untuk registrasi member (dataset lokal, tanpa API eksternal).
Route::prefix('wilayah')->middleware('throttle:60,1')->group(function () {
    Route::get('/provinsi', [PublicWilayahController::class, 'provinsi']);
    Route::get('/kabupaten', [PublicWilayahController::class, 'kabupaten']);
    Route::get('/kecamatan', [PublicWilayahController::class, 'kecamatan']);
    Route::get('/kode-pos', [PublicWilayahController::class, 'kodePos']);
    Route::get('/terdekat', [PublicWilayahController::class, 'terdekat']);
});

// OTP registrasi konsumen: dikirim & diverifikasi di cloud (gateway WA cloud).
Route::prefix('internal/otp')->middleware(['throttle:30,1', 'verify.sync'])->group(function () {
    Route::post('/send', [InternalOtpController::class, 'send']);
    Route::post('/verify', [InternalOtpController::class, 'verify']);
});

Route::prefix('internal/member')->middleware(['throttle:60,1', 'verify.sync'])->group(function () {
    Route::post('/notifikasi', [InternalMemberNotificationController::class, '__invoke']);
    Route::post('/aktivasi-kode', [InternalMemberNotificationController::class, 'activationCode']);
});

// Kirim WA dari client lewat gateway cloud (akses publik/staf).
Route::prefix('internal/wa')->middleware(['throttle:60,1', 'verify.sync'])->group(function () {
    Route::post('/kirim', InternalWaController::class);
});

// Backup cloud → PC client (HMAC sync, khusus node terpercaya).
Route::prefix('internal/backup')->middleware(['throttle:30,1', 'verify.sync'])->group(function () {
    Route::get('/latest', [InternalBackupController::class, 'latest']);
    Route::get('/download/{filename}', [InternalBackupController::class, 'download'])
        ->where('filename', '[A-Za-z0-9._-]+');
});
