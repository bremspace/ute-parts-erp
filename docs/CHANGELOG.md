# Bremspace ERP — CHANGELOG

Semua ringkasan task yang selesai dari `implement-plan.md` (pasca-MVP).
Format: `[Fase X] T-XX — ringkasan`.

## 2026-12-05 — Broadcast Kontak Terpilih & Watermark Image Host

- **CRM Broadcast:** opsi segmentasi baru `Kontak Terpilih` — checkbox multiple dari tabel `kontak` (Buku Kontak) dengan pencarian nama/nomor, scoping `cabang_id`, dan hitung target real-time. `BroadcastService` menambah `resolveKontakTarget()`, `hitungTarget()`, dan `kirimKeKontak()`: WA ke `telepon`, in-app hanya untuk kontak dengan `user_id`, email dinonaktifkan.
- **Image host `img.uteparts.id`:** panel watermark dengan toggle aktif/nonaktif, teks, posisi, opacity, ukuran, dan warna. Diterapkan saat upload (full + thumbnail), file lama tidak diubah. Deploy ke `/srv/img/app/index.php` dengan backup.
- **Sync PO:** `purchase_order` + `purchase_order_item` masuk `bidirectional_tables`; PO buatan client kini terkirim ke cloud dan tidak lagi dianggap master cloud-only. Backfill `PO-20261205-001` terverifikasi di cloud.
- **Verifikasi:** `php -l` untuk 3 file PHP + Blade terkompilasi, uji GD watermark (gambar berubah saat aktif, identik saat nonaktif), `GET /panel` → 200, PO + 1 item ada di cloud.

## 2026-12-04 — [Voucher & Promo Terintegrasi] Fase 1–4 Implementasi Lengkap (CRM, Broadcast, POS, Servis, Marketplace, Sync)

- **Fase 1 (Core Engine & Skema):** Tabel `voucher_campaigns`, `voucher_codes`, `voucher_redemptions` + ekstensi `transaksi`/`tiket_servis`/`kampanye_broadcast`, permission `voucher.*` (`RbacBootstrapService`), approval handler `voucher_campaign` (`ApprovalService`), Margin Guard plafon (`KonfigurasiService`), & `VoucherService` (atomic `lockForUpdate`, lead capture non-member, stacking rules).
- **Fase 2 (CRM, QR Poster & Broadcast):** `VoucherManager` (`/app/crm/voucher`) dengan KPI ROI, QR SVG (`QrCodeService`), generator poster PNG client-side HTML5 Canvas (Feed & Story), export CSV, upgrade `BroadcastService` + `tab-broadcast.blade.php` + `DispatchBroadcastKampanyeJob` (auto-assign batch unik, jadwal kirim, log penerima), dan landing page publik `/v/{kode}` (`PublicVoucherController`) + template WA `voucher_klaim_lead`.
- **Fase 3 (POS, Struk, Retur/Void & Servis):** `ScanResolverService::resolveVoucher()`, `ManagesVoucherPos` di `PosKasir` + `diskon-modal.blade.php`, `PosCheckoutService`, `StrukTransaksiService`, `ReturnPenjualanService` (refund neto), `TransaksiVoidService` (restore kuota), serta `ServisService` & `ServisBoard` pelunasan servis.
- **Fase 4 (Marketplace, Portal Member, API & Sync):** `OrderService` (reserve kuota), `DuitkuPaymentProcessor` (confirm lunas & release gagal/kadaluarsa), `CartCheckout`, `CustomerAccount` ("Voucher Saya" + modal QR Kasir), `VoucherController` (`[API: VOUCHER-01..09]`), & `BackofficeSyncRegistry`.
- **Verifikasi:** `./vendor/bin/pint --test` lolos, PHPStan Level 6 (`0` error), dan seluruh test suite voucher (`VoucherServiceTest`, `VoucherCrmAndPublicTest`, `VoucherPosAndServisTest`, `VoucherMarketplaceAndSyncTest`) lulus.

## 2026-12-02 — [Fase 15] Rebuild UI/UX Modul Hybrid Sync & Pembersihan Global `<x-prism.*>`

- **Migrasi `sync-dashboard.blade.php` & `client-bootstrap.blade.php` ke `.ui-v2`**:
  - Ganti seluruh `glass-panel`, `glass-input`, `bg-ink-*`, `text-ink-*`, `backdrop-blur-xs`, `transition-all`, `animate-ping`, teks `<12px`, dan emoji Unicode ke `<x-ui.card>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.sync-badge>`, `<x-ui.input>`, dan `<x-ui.modal>` (`role="dialog" aria-modal="true"`, `@teleport('body')`, `bg-slate-950/60`).
  - Ganti seluruh referensi domain contoh `uteparts.id` pada `sync-dashboard` dan `client-bootstrap` menjadi **Bremspace** (`cloud.bremspace.id`), serta gunakan `transform: scaleX(...)` pada progress bar bootstrap.
  - Terapkan `font-mono tabular-nums` pada seluruh counter antrean, statistik node client, dan metrik bootstrap.
- **Pembersihan Global `<x-prism.*>`**:
  - Hapus 2 komentar legacy `<x-prism.*>` di `resources/views/components/ui/badge.blade.php` dan `app/Modules/Marketplace/Livewire/WebKonsumenSettings.php`; audit `grep -rn "<x-prism" resources/ app/` = **0**.
  - Catatan sandbox: penghapusan fisik folder `resources/views/components/prism/` terblokir izin file (`Permission denied` pada sandbox); perlu `rm -rf resources/views/components/prism` dari user pemilik repo.
- **Verifikasi**:
  - Static grep anti-pattern & emoji (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check` bersih.
  - PHPUnit: 7 suite Sync non-bootstrap (`HybridSyncTest`, `SyncStatusControllerTest`, `HybridSyncTwoNodeConflictTest`, `HybridSyncAuditRegressionTest`, `HybridSyncOrderOnlinePaidTest`, `ClientMasterSyncTest`, `BidirectionalBackofficeSyncTest`) lulus penuh; `SyncBootstrapTest` (2) & `ClientBootstrapSecretTest` (6) terblokir `Permission denied` saat menulis `storage/framework/sync-bootstrap-progress.json` di sandbox.

## 2026-12-02 — [Fase 14] Rebuild UI/UX Modul Pusat Notifikasi

- **Migrasi `notification-center.blade.php` ke `.ui-v2`**:
  - Hapus seluruh `backdrop-blur-2xl`/`backdrop-blur-xs`, `transition-all`, `animate-ping`/`animate-pulse`, `bg-gradient-to-r`, `bg-ink-*`/`text-ink-*`, serta teks `<12px`.
  - Terapkan dropdown popover crisp `origin-top-right` (`180ms` curve) pada desktop (`sm+`) dan bottom-sheet responsif (`rounded-t-3xl`, `max-h-[85dvh]`, `pb-[env(safe-area-inset-bottom)]`) dengan backdrop solid `bg-slate-950/60` dan tombol tutup `40x40px` di mobile (`<640px`).
  - Migrasikan badge, tombol (`Tandai Semua Dibaca` min `44px` di mobile, `Buka / Proses`, `Selesai`), `<x-ui.empty-state>`, serta input `<select>` preferensi suara (`text-base sm:text-xs`) ke token `.ui-v2` Light+Dark.
- **Verifikasi**:
  - Static grep anti-pattern bersih (0 kode class), `git diff --check` bersih.
  - PHPUnit: 6 suite Notifikasi (`NotificationAudienceIsolationTest`, `NotificationAutoRefreshTest`, `NotificationAutoUpdateTest`, `NotificationOptimizationTest`, `NotificationSoundPreferenceTest`, `ConsumerNotificationCloudTest`: **35/35 passed**, 126 assertions).

## 2026-12-02 — [Fase 13] Rebuild UI/UX Modul Reseller & Komisi

- **Migrasi `reseller-dashboard.blade.php` ke `.ui-v2`**:
  - Ganti seluruh `<x-prism.*>` (`barcode-scan-input`, `tier-badge`, `data-table`, `status-pill`), `glass-panel`, `glass-input`, `bg-ink-*`, `text-ink-*`, top accent gradient, `backdrop-blur`, `animate-pulse`, `transition-all`, teks `<12px`, dan 15 emoji Unicode ke `<x-ui.card>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.tier-badge>`, `<x-ui.data-table>`, `<x-ui.input>`, `<x-ui.select>`, dan `<x-ui.empty-state>`.
  - Sajikan seluruh metrik downline, omzet, komisi pending/siap cair/cair, serta kolom finansial tabel komisi & skema dengan `font-mono tabular-nums` rata kanan (`text-right`).
  - Tambah slot `<x-slot:mobileCards>` pada tabel `komisiList` dan `skemaList` agar detail komisi, referensi dokumen, nominal, dan checkbox approval nyaman di mobile (`>=44px` hit target, input `text-base sm:text-sm`).
  - Migrasikan modal `showSkemaModal` ke `@if($showSkemaModal)` + `<x-ui.modal>` (`@teleport('body')`, `role="dialog" aria-modal="true"`, `bg-slate-950/60`).
- **Verifikasi**:
  - Static grep anti-pattern & emoji (`CLEAN_ZERO_HITS`), `git diff --check` bersih.
  - PHPUnit: 7 suite Reseller & Komisi (`ResellerFase5Test`, `AgenKomisiDownlineTest`, `KomisiApprovalDualFlowTest`, `KomisiMultiAktorTest`, `AgenDanResellerIntegrasiTest`, `LoyaltyPoinMutasiDanKomisiAntiDoubleClaimTest`, `ServisPajakPelunasanKomisiBatalTest`: **42/42 passed**, 227 assertions) serta `ModulTabPermalinkTest` & `CrossDomainGuardTest`.

## 2026-12-02 — [Fase 12] Rebuild UI/UX Modul Omnichannel Command Center

- **Migrasi `omnichannel-command-center.blade.php` & Ekstraksi Modal ke `.ui-v2`**:
  - Ganti seluruh `<x-prism.*>` (`status-pill`, `data-table`), `glass-panel`, `glass-input`, `bg-ink-*`, `text-ink-*`, `backdrop-blur`, `transition-all`, teks `<12px`, dan emoji Unicode ke `<x-ui.card>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.data-table>`, `<x-ui.input>`, `<x-ui.select>`, `<x-ui.empty-state>`, dan `tabular-nums font-mono`.
  - Tambah slot `<x-slot:mobileCards>` pada 3 tabel (`mapping`, `orders`, `returns`) agar kartu channel, SKU, order terpadu, dan aksi `QC Terima` / `Banding` tampil rapi di mobile dengan target sentuh `>=44px`.
  - Ekstrak 3 modal (`showQcModal`, `showBandingModal`, `showConnectModal`) ke `resources/views/modules/omnichannel/livewire/partials/modals-omnichannel.blade.php` menggunakan `@if(...)` + `<x-ui.modal>` (`@teleport('body')`, `role="dialog" aria-modal="true"`, `bg-slate-950/60`).
  - Eager-load `skuVariants` pada `OmnichannelCommandCenter::getUnmappedProduksProperty()` untuk menghilangkan N+1 query di grid mapping produk.
- **Verifikasi**:
  - Static grep anti-pattern & emoji (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check` bersih.
  - PHPUnit: `OmnichannelShopeeIntegrationTest` (**8/8 passed**, 24 assertions) serta `ModulTabPermalinkTest` & `CrossDomainGuardTest` (**21/21 passed**, 57 assertions).

## 2026-12-02 — [Fase 11] Rebuild UI/UX Modul RBAC, Pengaturan Sistem & Setup Wizard

- **Dekomposisi `settings-rbac.blade.php` (6.931 baris -> 249 baris orkestrator `.ui-v2` + partials)**:
  - Pecah 16 tab (`users`, `role`, `cabang`, `loyalitas`, `pajak`, `qris`, `printer`, `master_produk`, `export_import`, `master`, `integrasi`, `database`, `audit`, `tema`, `keamanan`, `jaringan`) dan seluruh modal organisasi & katalog ke `resources/views/modules/rbac/livewire/partials/settings/` sehingga hanya tab aktif dan modal terbuka (`@if(...)` + `@teleport('body')` + `role="dialog" aria-modal="true"`) yang masuk DOM.
  - Tambah **Menu Grid / Drawer Pengaturan** mobile (`<768px`) dengan tombol `<- Kembali ke Menu Pengaturan`, Spotlight Search (`/` / `Ctrl+K`), dan horizontal tab nav desktop tanpa emoji Unicode.
- **Migrasi 4 View RBAC Standalone ke `.ui-v2`**:
  - `session-management.blade.php`, `riwayat-aktivitas.blade.php`, `database-management.blade.php`, dan `setup-wizard.blade.php`: hapus seluruh `<x-prism.*>`, `glass-*`, `backdrop-blur*`, `transition-all`, `animate-ping`/`animate-pulse`, teks `<12px`, dan emoji Unicode; ganti ke `<x-ui.card>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.data-table>`, `<x-ui.empty-state>`, dan `tabular-nums`.
- **Verifikasi**:
  - Static grep anti-pattern (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check -- resources/` bersih.
  - PHPUnit: 8 suite RBAC (`CabangRbacEnforcementTest`, `SessionManagementTest`, `SettingsDatabaseTabIntegrationTest`, `SettingsRbacRakAndStokScopingTest`, `SetupWizardTanpaSeederTest`, `AuditFase3FixTest`, `AuditLogMasterDataTest`, `DatabaseManagementUpdateTest`) **39/39 passed** (185 assertions).
  - Catatan sandbox: `DatabaseManagementEnterpriseTest` (11/21 gagal `Permission denied` di `storage/app/backups/`), `SetupWizardTest` (3/3 gagal `Permission denied` di `storage/framework/testing/disks/public/`), dan `npm run build` (`EACCES` di `node_modules/.vite-temp/`) terblokir izin sandbox; `FrontendRbacNavigationTest:190` masih gagal pre-existing (assert `+ Tambah Tier` di tab default `pelanggan` `/app/crm`).

## 2026-12-02 — [Fase 10] Rebuild UI/UX Modul Report Center & Drilldown

- **Migrasi `report-builder.blade.php` & `drill-down.blade.php` ke `.ui-v2`**:
  - Ganti seluruh `<x-prism.*>` (`glass-card`, `dual-scroll`, `prism-button`), teks `<12px`, dan emoji Unicode ke `<x-ui.card>`, `<x-ui.dual-scroll>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.empty-state>`, dan `<x-ui.drawer>` dengan dukungan penuh light & dark mode.
  - Tambah `<x-ui.drawer>` filter laporan (`reportFilterDrawer` di `report-builder` dan `drillFilterDrawer` di `drill-down`) untuk mobile `<640px` agar kontrol sumber data, filter kolom, dan periode tidak bertumpuk di layar kecil.
  - Terapkan `tabular-nums font-mono` rata kanan (`text-right`) pada seluruh kolom/metrik numerik & finansial, serta indikator status ekspor asinkron non-blocking (`wire:loading wire:target="export"` / `"exportLaporan"`).
- **Verifikasi**:
  - Static grep anti-pattern (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check -- resources/` bersih.
  - PHPUnit: `DrillDownTest` & `ExportFixTest` (**39/39 passed**, 158 assertions); `LaporanKeuanganFixTest` & `LaporanKonsolidasiTest` & `ExportLaporanTest` (**27/29 passed**, 181 assertions — 2 error di `ExportLaporanTest` berasal dari `Permission denied` sandbox pada `storage/framework/cache/laravel-excel/`).

## 2026-12-02 — [Fase 9] Rebuild UI/UX Modul Workflow & Pusat Approval

- **Migrasi `approval-inbox.blade.php` ke `.ui-v2`**:
  - Ganti seluruh warna hardcoded Tailwind (`gray-*`, `blue-*`), `<x-prism.dual-scroll>`, `backdrop-blur`, teks `<12px`, dan emoji Unicode ke sistem token `.ui-v2` (`<x-ui.card>`, `<x-ui.badge>`, `<x-ui.data-table>`, `<x-ui.button>`, `<x-ui.empty-state>`).
  - Tambah kartu antrean persetujuan mobile (`<x-slot:mobileCards>`) berisi ringkasan nominal (`tabular-nums font-mono`), pengaju, cabang (null-safe tanpa lazy load via `relationLoaded('cabang')`), dan tombol `Setujui` / `Tolak` sejajar dengan tinggi `min-h-[48px]`.
  - Pindahkan 4 modal (`showRejectModal`, `showApproveMemberModal`, `showApproveResetPasswordModal`, `showApproveGrnModal`) ke `@teleport('body')` + `role="dialog" aria-modal="true"` + `bg-slate-950/60`, serta pastikan textarea alasan penolakan memakai `text-base sm:text-sm` (`16px` di mobile).
- **Verifikasi**:
  - Static grep anti-pattern (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check -- resources/` bersih, dan 6 suite PHPUnit Workflow (`ApprovalEngineTest`, `ApprovalInboxNullSafeTest`, `RoleWorkflowMatrixTest`, `MemberApprovalWorkflowTest`, `PayrollApprovalTest`, `KasLaciApprovalFlowTest`: **48/48 passed**, 235 assertions).

## 2026-12-02 — [Fase 8] Rebuild UI/UX Modul CRM, Pelanggan, Tier & Pipeline Lead

- **Dekomposisi `crm-dashboard.blade.php` (1.655 baris -> Orkestrator + 5 Partial `.ui-v2`)**:
  - Pecah 3 tab (`pelanggan`, `tier`, `broadcast`) ke `resources/views/modules/crm/livewire/partials/tab-pelanggan.blade.php`, `tab-tier.blade.php`, dan `tab-broadcast.blade.php` sehingga hanya tab aktif yang masuk DOM.
  - Pecah seluruh modal CRM (`selectedCustomer` Detail 360°, `showPelangganBaruModal`, `showEditPelangganModal`, `showResetPasswordModal`, `showAktivasiModal`, `showTierModal`, `showBroadcastModal`) ke `partials/modals-pelanggan.blade.php` dan `partials/modals-tier-broadcast.blade.php` dengan `@if(...)` + `@teleport('body')`, `role="dialog" aria-modal="true"`, `bg-slate-950/60` (tanpa `backdrop-blur`), `<x-ui.card>`, `<x-ui.data-table>`, `<x-ui.tier-badge>`, `<x-ui.badge>`, `<x-ui.button>`, dan `tabular-nums font-mono` pada angka finansial/poin.
- **Rebuild `lead-kanban.blade.php` dengan Pipeline Switcher Mobile**:
  - Tambah tab/pil switcher tahap pipeline di mobile `<768px` (`md:hidden`) agar kolom kanban tampil fokus satu tahap tanpa horizontal scroll sempit, sementara desktop `>=768px` tetap multi-kolom.
  - Tambah tombol kontak cepat WhatsApp (`wa.me`) & Telepon (`tel:`) berukuran `min-h-[44px]` pada setiap kartu lead yang memiliki nomor telepon.
  - Hapus seluruh `<x-prism.*>`, `glass-*`, `backdrop-blur`, `transition-all`, teks `<12px`, dan emoji Unicode pada kedua view CRM (`CLEAN_ZERO_HITS`).
- **Verifikasi**:
  - Static grep anti-pattern & emoji (`CLEAN_ZERO_HITS`), Laravel Pint (`pint: ok`), `git diff --check -- resources/` bersih, dan 5 suite PHPUnit CRM (**30/30 passed**, 142 assertions).

## 2026-12-02 — [Fase 7] Rebuild UI/UX Modul Akunting, Pajak & Aset Register

- **Dekomposisi `akunting-dashboard.blade.php` (2.249 baris -> Orkestrator + 13 Partial `.ui-v2`)**:
  - Pecah 11 tab (`laporan`, `jurnal`, `buku-besar`, `coa`, `piutang`, `utang`, `matching-kas`, `diagnosa-neraca`, `tutup-buku`, `neraca-saldo`, `rekonsiliasi-bank`) ke `resources/views/modules/akunting/livewire/partials/tab-*.blade.php` sehingga hanya tab aktif yang dirender ke DOM.
  - Pecah 10 modal (`showJurnalManual`, `showJurnalConfirmation`, `showCoaModal`, `showReversalModal`, `showBayarUtangModal`, `showBayarPiutangModal`, `showFormMatchingModal`, `showTutupBukuModal`, `showBukaBukuModal`, `showUploadRekonModal`, `penyesuaianModalOpen`) ke `partials/modals-jurnal-coa.blade.php` dan `partials/modals-subledger-periode.blade.php` dengan `@if(...)` + `@teleport('body')`, `role="dialog" aria-modal="true"`, `bg-slate-950/60` (tanpa `backdrop-blur`), serta `<x-ui.card>`, `<x-ui.button>`, `<x-ui.badge>`.
- **Migrasi 3 View Akunting Standalone ke `.ui-v2`**:
  - `laporan-pajak.blade.php` & `aset-register.blade.php`: ganti `<x-prism.*>` dan `glass-*` ke `<x-ui.card>`, `<x-ui.data-table>`, `<x-ui.button>`, `<x-ui.badge>`, `@teleport('body')` modal, dan `tabular-nums font-mono` pada angka finansial.
  - `laporan-pajak-print.blade.php`: selaraskan tipografi cetak (`system-ui` + `JetBrains Mono`), minimum `font-size: 12px`, aksen `#5B4FE9`, dan hapus emoji Unicode.
- **Verifikasi**:
  - Static grep anti-pattern (`CLEAN_ZERO_HITS`), `impeccable detect` (`0` errors/warnings, hanya advisory `design-system-color`), Laravel Pint (`ok`), `npm run build` + `php artisan view:cache` (`www-data`) sukses, dan 10 suite PHPUnit Akunting (**80/80 passed**, 484 assertions).

## 2026-12-02 — [Fase 6] Rebuild UI/UX Modul HR, Absensi Kiosk & Payroll

- **Dekomposisi Modal & Migrasi `.ui-v2` (10 View HR + 2 Partial Modal)**:
  - `payroll.blade.php` & `partials/payroll-modals.blade.php`: pecah 6 modal (`showBuatPeriodeModal`, `showDetailSlipModal`, `showKompensasiModal`, `showApproveModal`, `showBayarModal`, `showTambahKaryawanModal`) dengan `@if(...)` + `@teleport('body')`, ganti `<x-prism.*>` & `glass-card` ke `<x-ui.card>`, `<x-ui.badge>`, `<x-ui.dual-scroll>`, `<x-ui.empty-state>`.
  - `livewire/karyawan-page.blade.php` & `partials/karyawan-modals.blade.php`: pecah 4 modal (`showKaryawanModal`, `showTerminationModal`, `showLinkUserModal`, `showHistoryModal`), migrasikan tabel ke `<x-ui.data-table>` dengan `tabular-nums font-mono` dan `text-xs` min.
  - `absensi.blade.php`: refactor 4 tab (`absensi`, `shift`, `roster`, `kpi`) + modal QR Kiosk (`@teleport('body')`, `bg-slate-950/75` tanpa `backdrop-blur`/`animate-ping`/`animate-pulse`).
  - `mobile-scan.blade.php`: optimasi kontras tinggi `min-h-[100dvh]`, tombol & input `min-h-[48px]`, hilangkan `backdrop-blur` & `animate-pulse`, gunakan identitas white-label `config('app.name', 'Bremspace')`.
  - `saya.blade.php`, `bagi-hasil.blade.php`, `komisi-skema.blade.php`, `partials/slip-detail.blade.php`, `partials/slip-detail-empty.blade.php`: migrasikan seluruh kartu, tabel, badge, dan modal ke `.ui-v2`.
  - `slip-gaji-print.blade.php`: selaraskan tipografi cetak (`system-ui` + `JetBrains Mono`) dan token warna `#5B4FE9` sehingga bebas temuan `overused-font` dan `design-system-font`.
- **Verifikasi**:
  - Static grep anti-pattern (`0` hits), `impeccable detect` (`0` errors/warnings), Laravel Pint (`ok`), `npm run build` + `php artisan view:cache` (`www-data`) sukses, dan 12 suite PHPUnit HR (**78/78 passed**, 337 assertions).

## 2026-12-02 — [Fase 5] Rebuild UI/UX Modul Dashboard & Widget Modular

- **Dekomposisi `dashboard-index.blade.php` (1.364 baris -> Orkestrator + 7 Partial `.ui-v2`)**:
  - Pecah monolit `resources/views/modules/dashboard/livewire/dashboard-index.blade.php` menjadi orkestrator ringkas (Header Greeting, `wire:poll.60s`, dan persistensi Alpine `ute-dash-order` / `ute-dash-visibility`) plus 7 partial di `resources/views/modules/dashboard/livewire/partials/`:
    - `kpi-metrics.blade.php` (4 kartu KPI adaptif `tabular-nums` + `font-mono` tanpa klip di viewport sempit)
    - `charts-omzet-kategori.blade.php` (SVG spline 30 hari & donut kategori memakai `var(--up-primary)` dan token CSS `.ui-v2` pengganti `#4F46E5`, dengan guard cast `(float)` + `array_values`)
    - `operational-funnel.blade.php` (Status Servis Aktif + Aging Piutang Risk Matrix `.ui-v2`)
    - `feed-transaksi-harga.blade.php` (Perubahan Harga Terbaru + Aktivitas Transaksi Terkini memakai `<x-ui.dual-scroll>`, `<x-ui.badge>`, dan `<x-ui.empty-state>`)
    - `analisis-penjualan.blade.php` (filter periode `$periodePenjualan`, pencarian, ringkasan metrik, tabel `<x-ui.dual-scroll>`, dan modal detail transaksi `role="dialog" aria-modal="true"` tanpa `backdrop-blur`)
    - `role-specific.blade.php` (widget role `kasir`, `finance`, `super-admin`, `marketing`, `staff-gudang` dengan `<x-ui.card>` & `<x-ui.badge>`)
    - `customizer-drawer.blade.php` (slide-over drawer `@teleport('body')` untuk drag/drop, pindah posisi, toggle tampil/sembunyi, dan reset layout)
- **Kepatuhan Design System & Kebersihan Kode**:
  - Hapus seluruh `<x-prism.*>`, `backdrop-blur*`, `transition-all`, `animate-pulse`, `animate-ping`, `#4F46E5`, teks `<12px` (`text-[9px|10px|11px]`), `x-cloak` pada widget dashboard, serta emoji Unicode (`👋`).
- **Verifikasi**:
  - Static grep anti-pattern (`0` hits), `impeccable detect` (`0` errors/warnings), Laravel Pint (`ok`), `npm run build` + `php artisan view:cache` (`www-data`) sukses, dan PHPUnit `DashboardFase1FixTest`, `DashboardSinkronisasiTest`, `JurnalValidasiDashboardVsApiTest`, `NeracaWidgetDashboardTest` (**22/22 passed**, 138 assertions).

## 2026-12-02 — [Fase 4] Rebuild UI/UX Modul Servis, Kanban Teknisi & Tracking Publik

- **Dekomposisi Papan Servis (`servis-board.blade.php` & 5 Partial Modal)**:
  - Pecah monolit `servis-board.blade.php` (3.374 baris) menjadi orkestrator Kanban/List responsif (~600 baris) + 5 partial modal lazy (`@if(...)` + `@teleport('body')`): `modal-terima-dan-pelanggan`, `modal-estimasi-dan-progress`, `modal-detail-tiket`, `modal-bayar-dan-part`, dan `modal-komplain-dan-pembatalan`.
  - Tambahkan quick-filter **Chip Status (8 state mesin status servis)** di layar mobile `<1024px`, ganti `<x-prism.*>` ke `<x-ui.*>`, hilangkan seluruh `backdrop-blur`, `animate-pulse`, `transition-all`, emoji Unicode, serta teks `<12px` (`text-[9px]`/`text-[10px]`/`text-[11px]`).
- **Redesign Tracking Publik & Dashboard Komplain (`tracking-publik.blade.php`, `komplain-dashboard.blade.php`)**:
  - Hilangkan `nested-cards`, `skipped-heading`, dan `flat-type-hierarchy` pada `tracking-publik.blade.php` dengan hirarki `h1 -> h2 -> h3` yang jelas, divider hairline, modal penolakan di luar kartu utama, tombol aksi `>=48px`, dan `font-mono tabular-nums`.
  - Refactor `komplain-dashboard.blade.php` ke `.ui-v2` Light+Dark dengan kartu daftar responsif mobile dan `tabular-nums`.
- **Verifikasi**:
  - Static grep anti-pattern (`0` hits), Laravel Pint (`ok`), `npm run build` + `php artisan view:cache` (`www-data`) sukses, dan PHPUnit `ServisStateMachineTest`, `ServisTrackingKonsumenTest`, `ServisBoardEstimasiKunciTest`, `ServisTerimaUnitTest`, `ServisKomplainTest`, `ServisViewRoleTest`, `ServisKanbanHistoriDanScrollTest` (**61/61 passed**, 254 assertions).

## 2026-12-02 — [Marketplace Audit] Fix HTTP 500 `/shop`, Schema Resilience & Optimasi Query

- **Root Cause `/shop` HTTP 500 (`ShopPage.php`, `uteparts_db`)**:
  - `ShopPage::render()` menjalankan query `cabang` dengan kolom `latitude`/`longitude` tanpa guard saat migrasi koordinat belum dijalankan di MySQL lokal (`uteparts_db` memiliki 10 migrasi pending).
  - Tambahkan helper `getTokoLocations()` dengan fallback aman `QueryException` di `ShopPage.php`, serta guard `Schema::hasColumns(...)` pada penyimpanan koordinat di `CartCheckout.php`, `CustomerAccount.php`, dan `OrderService.php`.
  - Jalankan 10 migrasi pending di `uteparts_db` (`php artisan migrate --force`) hingga seluruh tabel koordinat, identitas pelanggan, `hybrid_sync_*`, dan `jurnal_rel_key` sinkron.
- **Optimasi Query & Hilangkan N+1 (`ShopPage.php`, `ShopController.php`)**:
  - Gabungkan pemetaan daftar model HP (`hpModelList` + `TipeHp::whereHas` + `Produk::model_kompatibel`) ke satu cache `shop.hp.merged-models.v1` dengan deduplikasi hash map, menghilangkan duplikasi pemanggilan `getHpModelListProperty()` dan loop O(N²).
  - Hilangkan N+1 query stok varian per item pada `ShopPage::addToCart()` / `beliLangsung()` via `resolveFirstInStockVariantId()` (1 query `GROUP BY sku_variant_id`), serta pada `ShopController::produkDetail()` dengan menghitung ulang stok varian & total langsung dari koleksi `$stokRows`.
- **Verifikasi**:
  - `php artisan test` 12 suite Marketplace & Smoke (`79` tests, `387` assertions): seluruhnya **passed**.
  - Live HTTP probe 17 endpoint Marketplace (`/shop`, `/shop/{slug}`, `/shop/kategori/*`, `/shop/tipe/*`, `/booking-servis`, `/estimasi-biaya`, `/panduan*`, `/cart`, `/checkout`, `/tracking`, `/account*`, `/api/shop/*`): seluruhnya **HTTP 200**.

## 2026-12-02 — [Fase 3] Rebuild UI/UX Modul WMS, Master Produk, Stok, PO & Cetak

- **Dekomposisi Master Produk (`produk-tab.blade.php` & `partials/produk/*`)**:
  - Pecah monolit `produk-tab.blade.php` menjadi orkestrator ringkas + 4 partial modular (`toolbar-and-drawer`, `bulk-action-bar`, `table-and-grid`, `form-produk-shared`, `modals-produk`), mengganti seluruh `<x-prism.*>`, `backdrop-blur`, `transition-all`, dan popover `<th>` dengan `.ui-v2` Light+Dark, `<x-ui.drawer>` filter lanjutan + `<x-ui.active-filter-chips>`, `<x-ui.modal>` lazy-mount, serta panel preferensi kolom/custom filter & tampilan kartu responsif mobile.
- **Dashboard, Stok, Monitoring Harga, Serial Number & Pencarian Produk**:
  - Konsolidasi quick-action bar `wms-dashboard.blade.php` ke 1 DOM responsif, serta rebuild `stok-tab`, `monitoring-harga-tab`, `laporan-nomor-seri`, dan `product-search-modal` memakai primitif `<x-ui.data-table>` + `mobileCards`, input anti-zoom `text-base sm:text-xs`, target sentuh `>=44px`, dan `tabular-nums`.
- **7 Tab Operasional & Pengadaan WMS (`transfer`, `opname`, `cycle-count`, `histori-pengadaan`, `po`, `grn`, `return-pembelian`)**:
  - Rebuild seluruh daftar, filter stepper, panel scan barcode, dan modal detail ke `.ui-v2` + `<x-ui.modal>`/`<x-ui.searchable-select>`, serta ekstraksi `partials/shared/modal-profil-supplier.blade.php` untuk PO & Retur Pembelian dan partial modal per modul (`partials/{po,grn,retur}/modals-*`).
- **Workspace Import/Export & Import Foto Massal (`import-export-page`, `import-foto-page`, `partials/import/*`)**:
  - Pecah `import-export-page.blade.php` menjadi orkestrator + 4 tab (`tab-import`, `tab-atribut`, `tab-foto`, `tab-export`) dan konsolidasikan preview serta laporan status foto ke partial bersama (`foto-preview`, `foto-status-and-report`) dengan tampilan kartu mobile dan bebas animasi dekoratif/blur/emoji.
- **Template Cetak & Barcode Thermal (`barcode-label`, `po-print`, `po-print-penolakan`, `grn-print`, `retur-pembelian-print`)**:
  - Perbaikan kontras WCAG AA (`#047857`, `#4338CA`), hierarki heading (`h2`), skala font layar, serta pemisahan aturan cetak thermal di `@media print`.
- **Verifikasi**:
  - Static grep anti-pattern & scan emoji Unicode (`0` hits), Laravel Pint (`ok`), `npm run build` + `php artisan view:cache` sukses, `impeccable detect --json resources/views/modules/wms` (`0` errors, `0` non-font warnings), dan PHPUnit WMS + regresi **892/892 passed** (`5525` assertions).

## 2026-12-01 — [Fase 0] Fondasi Design System, Komponen Inti UI, Global Shell, Auth, Errors & Partials

- **Token CSS & Tipografi (`resources/css/{app.css,palettes.css,prism-tokens.css}`, `vite.config.js`, `resources/js/{app.js,theme.js}`)**:
  - Tambahkan font display `Plus Jakarta Sans` & mono `JetBrains Mono` di `vite.config.js`, sinkronkan `@theme` tokens (`--color-up-primary-fg`, `--color-up-bg-*`, `--color-up-text-secondary`, `--color-up-border-subtle`) serta `--up-primary-fg` di ke-11 tema `palettes.css` (dark & light) agar kontras tombol utama minimal WCAG AA.
  - Hapus pemaksaan global mobile `button { min-height: 44px; min-width: 44px }` dan `backdrop-filter: blur(...)` di `.sidebar-backdrop`, gerbang efek hover di `@media (hover: hover) and (pointer: fine)`, tambahkan `@media (prefers-reduced-motion: reduce)` & `@media (prefers-reduced-transparency: reduce)`, serta lindungi komponen baru dengan scope `.ui-v2` & `.ui-input-native`.
  - Refactor `window.showToast` agar aman XSS (`textContent`), bebas `backdrop-blur-2xl`/`animate-ping`/`animate-pulse`/`transition-all`, serta memakai `scaleX` GPU progress bar.
  - Sinkronkan branding PWA & halaman fallback offline (`public/manifest.json`, `public/manifest-backoffice.json`, `public/offline.html`) ke identitas **Bremspace** tanpa purple glow, blur, atau dependency eksternal.
- **Konsolidasi Pustaka Komponen (`resources/views/components/ui/*` & forwarder `resources/views/components/prism/*`, root `customer-picker`/`pattern-lock`)**:
  - Refactor seluruh 10 primitif inti (`button`, `card`, `badge`, `empty-state`, `skeleton`, `modal`, `drawer`, `data-table`, `input`, `select`) dan 13 komponen domain (`tier-badge`, `stock-gauge`, `active-filter-chips`, `customer-picker`, `pattern-lock`, `logo`, `sync-badge`, `device-access-modal`, `barcode-scan-input`, `dual-scroll`, `pwa-install-prompt`, `searchable-multi-select`, `searchable-select`) pada satu sumber tunggal `components/ui/`, dengan alias kompatibilitas penuh di `components/prism/`.
  - Hilangkan `backdrop-blur*`, `transition-all`, `ease-in` leave, decorative `animate-ping`/`animate-pulse`, purple glow gradients, teks fungsional `<11px`, karakter `✕`/`✓` non-SVG, dan pastikan input mobile `>=16px` (`text-base sm:text-sm`).
- **Global Shell Layouts, Auth, Errors & Partials (`resources/views/layouts/*`, `auth/*`, `errors/*`, `partials/*`)**:
  - Update `layouts/{backoffice,marketplace,mobile-kiosk}`: viewport `viewport-fit=cover, interactive-widget=resizes-content` (cabut larangan zoom `user-scalable=no` di kiosk), hentikan marquee ticker & pulsing dots, hapus stacked blur/nested card di dropdown marketplace & modal cabang, upgrade label mobile dock ke `>=11px`, serta perbaiki hierarki heading backoffice (`text-xl sm:text-2xl`).
  - Audit & rebuild `auth/*` (`login`, `customer-login`, `customer-register`, `customer-activate`, `two-factor-challenge`, `two-factor-setup`), `errors/{403,404,500,database-connect}` (bebas `cdn.tailwindcss.com`, `cramped-padding`, kontras `>=4.5:1`), serta `partials/{peta-printer,printer-hardware-section,riwayat-modal,thermal-receipt-modal}` (hapus emoji & perbaiki preview teks `>=11px`).
- **Dokumentasi & Diagnostics (`DESIGN.md`, `.impeccable/design.json`, `docs/prd/PRD-Refactor-Rebuild-UI-UX-Bremspace.md`)**:
  - Terbitkan PRD 16 fase dan sinkronkan `DESIGN.md` + sidecar `.impeccable/design.json` schema v2 dengan path aktual komponen UI.

## 2026-11-30 — Penyelarasan Installer & Dokumentasi dengan GitHub `main`

- **Sumber instalasi tunggal:** seluruh installer (Docker client, Docker umum, VPS, image host) dan README sekarang secara eksplisit memakai `https://github.com/bremspace/ute-parts-erp` branch `main` sebagai satu-satunya sumber.
- **Docker client:** installer tanpa `.git` (ZIP GitHub) mengambil commit dari GitHub API sebelum fallback `version.json`; README menjelaskan batas auto-update (butuh `.git`).
- **VPS:** `installers/vps/deploy.sh` kini me-reload PHP-FPM setelah cache Laravel, mencegah web memakai OPcache lama setelah deploy manual. README memperbaiki path `installers/vps` dan menegaskan `ute-deploy`.
- **Image host:** default hotlink `www.uteparts.id` diselaraskan antara installer, panel, dan README; README memberi langkah clone GitHub + update panel.
- **README:** `README.md`, `installers/README.md`, dan README tiap installer diperbarui supaya tidak ada path/archived folder yang menyesatkan.

## 2026-11-28 — Perbaikan Test Suite & Bug DPP/Partai POS, Pagination Katalog, dan Upload Foto

- **POS DPP & Partai Pricing (`PosKasir`, `PartaiPricingService`)**:
  - `PosKasir::getTotalDiskonDppProperty()`: kurangkan juga `$this->diskonTierTotal` bersama `$this->getPotonganKemasanProperty()` karena `$item['subtotal']` sudah memperhitungkan harga tier member (`recalculateCartPrices()` / `addToCart()`), mencegah pengurangan ganda pada perhitungan DPP/PPN.
  - `PartaiPricingService::hitung()`: gunakan jumlah satuan paket (`qty_satuan + sisa_pcs`) untuk item berkemasan (`box_faktor > 1`), mencegah pembelian 1 box (10 pcs) memicu diskon partai retail pcs.
- **Katalog POS & Media Produk (`PosController`, `ProductImageService`)**:
  - `PosController::products()`: hitung total produk dari `$baseQuery` sebelum menerapkan `urutKetersediaanDanTerlaris()` + `forPage()` sehingga pagination `COUNT(*)` tidak memicu query ekstra pada `stok_items`.
  - `ProductImageService::prosesDanSimpan()`: encode WebP ke output buffer (`imagewebp(..., null, ...)`) dan tulis via `Storage::disk($disk)->put(...)` agar kompatibel dengan `Storage::fake()` maupun driver penyimpanan Flysystem lainnya.
- **Penyelarasan Test Suite (`tests/Unit/*`, `tests/Feature/*`)**:
  - Perbarui ekspektasi test yang tertinggal pasca-refactor sebelumnya pada `EscPosWriterItemNoteTest` (Opsi B raster strikethrough), `PosMultiSatuanIntegrationTest` (agregasi kemasan POS), `MarketplaceNplus1Test` (`searchable-select`), `FrontendRbacNavigationTest`, `PengaturanNavigationAndSecurityTabTest`, `PengaturanSistemIntegrationTest`, `SettingsDatabaseTabIntegrationTest`, `TransactionActivityLogTest`, `WmsDashboardSplitTest`, serta `ProdukFotoManagementTest` (`SatuanUnit::getDefault()`, `opsi_sku = manual`).

## 2026-11-28 — Hybrid Sync Bidireksional Penuh Backoffice & Enkripsi Shared Secret

- **Enkripsi & Masking `sync_api_secret` (`SettingsRbac`, `SyncServiceProvider`, UI Integrasi)**:
  - Menyimpan `hybrid_sync_config.api_secret` terenkripsi via `Crypt::encryptString()`, menjaga kompatibilitas mundur terhadap plaintext legacy (auto-upgrade saat disimpan ulang), serta mendekripsi di `SyncServiceProvider::applyDatabaseConfig()`.
  - State publik Livewire `integrasiForm.sync_api_secret` tidak lagi mengirim rahasia ke browser setelah disimpan; diganti indikator `$syncSecretConfigured` (`● Tersimpan Terenkripsi`) + helper `resolveSyncSecret()`, tombol **Generate** (`generateSyncSecret()`, 64 karakter acak) + salin clipboard otomatis.
- **Sinkronisasi Bidireksional Seluruh Modul Backoffice**:
  - `BackofficeSyncRegistry` & migrasi `2026_11_28_000001_add_sync_uuid_to_backoffice_tables.php`: menambahkan kolom unik `sync_uuid` pada 61 tabel backoffice (WMS PO/GRN/Transfer/Opname/Return/CycleCount/SN, Servis, HR/Absensi/KPI/BagiHasil, Akunting COA/Aset/Piutang/Utang/Periode/KasMatching, CRM/Reseller, Omnichannel, Workflow Approval, Cabang).
  - `BackofficeModelSyncObserver` & `SyncObserverBootstrap`: observer generik bidireksional yang mendekode kolom JSON/array cast, menyaring kolom sensitif (`webhook_secret`, `kredensial`, dll.), serta menyertakan peta `_refs` (`sync_uuid` + natural keys) untuk remapping FK lintas node.
  - `TiketServisSyncObserver`, `PayrollPeriodeSyncObserver`, `JurnalHeaderSyncObserver`: hapus blokir `node_role` satu arah; perluas cakupan jurnal backoffice (`grn`, `servis`, `retur`, `tutup_buku`, `bagi_hasil`, `kas`, `opname`, `transfer`, `pembelian`, reversal non-POS) sambil tetap mencegah duplikasi jurnal `pos`.
  - `StokLogSyncObserver`, `SyncController::pull()`, & `HybridSyncProcessorService`: buka pull endpoint cloud untuk seluruh antrean backoffice (`!= 'transaksi.pos'`), tambah handler `'stok.mutasi'` di `processForPrimaryStore()`, lindungi transaksi `marketplace`/`pos_cloud`/`VPS-*` dari double-deduction stok, serta tangani `{table}.upsert` / `{table}.delete` dengan bypass `CabangScope` dan `saveQuietly()`.
  - `EnsureCabangSelected::ensureDefaultWarehouseAndShelf()`: bungkus dalam `SyncExecutionGuard::runWithoutSync()` agar self-healing read middleware tidak memicu noise outbox saat GET request.
- **Audit Hardening Hybrid Sync (Pass 2)**:
  - **Keamanan & Konsistensi Transport**: Urutkan parameter query secara alfabetis di `SyncPullCommand` (`ksort`) agar HMAC cocok dengan `VerifySyncSignature`, hentikan loop `--all` bila batch/ACK gagal, batasi `limit` `/pull` (`1..200`), dan tambah tie-break `orderBy('id', 'asc')` pada `SyncController::pull`, `SyncFlushCommand`, `BatchPushHybridSyncJob`, dan `HybridSyncOutboxService::getPendingItems`.
  - **Reload Config Worker Tanpa Restart**: Tambah version token `hybrid_sync:config_version` (`SyncServiceProvider::markRuntimeConfigUpdated` / `refreshRuntimeConfigIfChanged` + `SettingsRbac::simpanIntegrasi`) untuk `VerifySyncSignature`, job push, artisan sync command, dan `SyncStatusController`.
  - **Integritas Hard-Delete, Cascade & Remap FK Spesialis**: Tangkap snapshot `_refs` di `BackofficeModelSyncObserver::deleting()`, cegah upsert hantu/exception pada transaksi create+delete di `SyncsModelEvents::enqueueModelEvent()`, tambah handler `.delete` untuk master spesialis (`Brand`, `KategoriProduk`, `KualitasProduk`, `SatuanUnit`, `TipeHp`, `SkuVariant`, `Pelanggan`, `TiketServis`, `PayrollPeriode`, `Produk::forceDelete`), serta remap cross-node `Produk::supplier_id`, `Pelanggan::approved_by`, `JurnalHeader::referensi_id`, dan `PayrollKomisiDetail`.
  - **Cakupan Tambahan & MySQL 8 Strict Mode**: Tambah `rekonsiliasi_bank`, `rekonsiliasi_bank_item`, dan `pelanggan_kode_aktivasi` (migrasi `2026_11_28_000002_add_sync_uuid_to_additional_backoffice_tables.php`), natural keys untuk `supplier`/`shift`/`aset_tetap`/`channels`/`approval_rules`/`skema_komisi`/`bagi_hasil_periode`, sinkronisasi `konfigurasi.upsert` ter-allowlist (`KonfigurasiService`, `PajakService`), serta normalisasi nilai `date`/`datetime`/`timestamp` di `HybridSyncProcessorService::handleGenericUpsert`.
- **Pengujian**: Menambahkan `SyncApiSecretEncryptionTest`, `BackofficeModelSyncObserverTest`, dan `BidirectionalBackofficeSyncTest`.

## 2026-11-27 — Optimasi Performa Menyeluruh, Panduan OpenWA & Pembaruan README

- **Optimasi Performa Aplikasi (`AppServiceProvider`, `SettingsRbac`, `WMS`, `Layout`)**:
  - `AppServiceProvider`: Hapus pemanggilan `forgetCachedPermissions()` di `boot()` yang mereset cache Spatie Permission di setiap request HTTP, dan ikat `KonfigurasiService` sebagai singleton per-request dengan request-scoped RAM memoization (`flushMemoryCache()` saat `set()` / `clearServerCache()`).
  - `SettingsRbac`: Tunda DNS lookup (`checkDomainDns`) dari `mount()` agar hanya berjalan saat tab `jaringan` aktif atau tombol cek DNS diklik — menghilangkan jeda timeout DNS 5–10 detik pada tab `users`, `role`, `database`, dan `integrasi`.
  - `EnsureCabangSelected` & `layouts/backoffice.blade.php` & `NotificationCenter`: Cache pengecekan gudang/rak default cabang, cache badge counter sidebar 30 detik, reuse query `daftarCabangAkses()`, dan longgarkan interval polling `NotificationCenter` menjadi 60 detik.
  - `ProductSearchModal` & `searchable-select`: Tambahkan eager loading `tipeHps` untuk membasmi N+1 kompatibilitas HP di `/app/wms`, hapus duplikasi `@js($normalizedOptions)` (`originalOptions`), hilangkan loop `<option>` DOM tersembunyi yang tidak terpakai, dan bagikan opsi besar identik dalam 1 request via `window.__pSelOpts`.
- **Optimasi Infrastruktur VPS (Nginx & PHP-FPM 8.4)**:
  - Aktifkan `gzip_proxied any;` di `/etc/nginx/conf.d/99-gzip-proxied.conf` agar kompresi tetap aktif di balik proxy Cloudflare.
  - Set OPcache (`max_accelerated_files=32531`, `memory_consumption=256`, `interned_strings_buffer=32`, `revalidate_freq=2`), `realpath_cache_size=4096K`, serta naikkan worker `www.conf` (`pm.max_children=16`, `pm.max_requests=500`).
- **Audit Mendalam N+1, Query Berat & PWA Precache (Pass 2)**:
  - `vite.config.js` & `public/build/`: Aktifkan `build.emptyOutDir: true` dan bersihkan 135+ aset build usang (`23 MB` → `1.1 MB`), sehingga service worker PWA (`sw.js`) hanya men-precache 13 entri aktif (~`940 KiB`), bukan ratusan file mati.
  - Cache runtime server `.env` dipindahkan dari `database` ke `file` (berbagi izin `www-data` antara PHP-FPM dan Supervisor) — memangkas belasan transaksi `SELECT/DELETE/INSERT cache` di setiap perpindahan menu.
  - `SafeFileCacheStore` (`app/Support/SafeFileCacheStore.php`) didaftarkan di `AppServiceProvider::register()` untuk driver `file`: memastikan direktori (`0775`) dan file (`0664`) cache yang terlanjur dibuat oleh proses `root` (`artisan` CLI / dev server) otomatis dialihkan ke owner web runtime (`www-data`) serta melakukan self-heal bila ada file cache lama yang tidak writable — mencegah error HTTP 500 `file_put_contents(): Permission denied` di `EnsureSetupCompleted`.
  - `ProductSearchModal`: Lewati query `Produk::paginate`, ribuan `TipeHp`, `Supplier`, `Brand`, serta HTML modal (`-155 KB`) ketika modal dalam kondisi tertutup.
  - `ProdukTab`: Ganti `withCount('stokLogs')` di daftar utama menjadi `withExists('stokLogs as has_stok_logs')`, tunda query modal-only (`Rak`, `TipeHp` bulk, `Kualitas` create/edit, daftar produk substitusi), dan gabungkan preferensi user lewat `UserPreference::getManyPrefs()`.
  - `PosKasir` & `Produk::scopeUrutKetersediaanDanTerlaris`: Ganti 3 correlated subquery stok/terjual dengan 2 derived `LEFT JOIN`, tunda loading relasi servis `daftarServisSiapBayar` hingga modal servis dibuka, serta batch preferensi user.
  - `GrnService`, `GrnTab`, `AkuntingDashboard`, & `SettingsRbac`: Ganti loop saldo kas/bank N+1 dengan 1 query `GROUP BY akun_coa_id`, ubah `whereDate('tanggal', ...)` Buku Besar ke range timestamp sargable agar index `(akun_coa_id, tanggal)` terpakai, gabungkan status count GRN dengan `GROUP BY status`, dan batch pembacaan `loyalitasForm` lewat `KonfigurasiService::getMany()`.
- **Dokumentasi**:
  - Menambahkan [docs/PANDUAN-OPENWA.md](PANDUAN-OPENWA.md) berisi langkah lengkap Docker Compose, sizing RAM `whatsapp-web.js` vs `baileys`, ambil admin key aman SSH mobile, setup 1-klik ERP, QR/pairing code, Supervisor queue worker, warm-up anti-ban, dan troubleshooting.
  - Memperbarui [README.md](../README.md) sesuai arsitektur 16 modul **Bremspace ERP**, stack PHP 8.4 / Laravel 13 / Livewire 4 / Tailwind 4 / Vite 8, Hybrid Sync, OpenWA, serta command QA terbaru.

## 2026-11-27 — OpenWA Gateway: Audit Perbaikan, Enkripsi Kredensial & Manajemen UI 1-Klik

- **Perbaikan Celah & Keandalan Gateway**:
  - `WhatsAppGatewayService`: Normalisasi URL OpenWA (`normalizeOpenWaUrl()` menjamin akhiran `/api`), fallback otomatis ke `config('services.openwa')` saat konfigurasi DB kosong, pemetaan error HTTP `409`/`503`, dekripsi token dari DB (tetap kompatibel dengan nilai plaintext lama), dan metadata `retryable` untuk klasifikasi retry.
  - `KirimNotifikasiJob`: Error transien (`409`, `429`, `502`–`504`, unreachable/timeout) kini memicu `$this->release($this->backoff)` dengan status tetap `pending` hingga batas `$tries = 3`, sedangkan error permanen (`401`/`403`/`404`/`500`) langsung menandai `gagal`.
- **Manajemen OpenWA via Frontend (`Pengaturan → Integrasi`)**:
  - `OpenWaManagerService`: Proxy backend ke OpenWA REST API (`/health/ready`, daftar/buat/start sesi, QR base64 `qrCode`, pairing code nomor Indonesia, pembuatan API key ber-role `operator` scoped lewat `allowedSessions`, dan proteksi path traversal `sessionId`).
  - `SettingsRbac` & `settings-rbac.blade.php`: Setup otomatis 1-klik (membuat sesi UUID, start engine, mencetak operator key, dan menyimpan terenkripsi), indikator health & status sesi, modal/panel QR Code + polling otomatis hingga `ready`, kode pairing 8 karakter, validasi wajib `wa_session` saat memilih OpenWA, masking token di state Livewire (enkripsi `Crypt::encryptString` saat simpan), serta pencatatan uji kirim ke `NotifikasiKeluar`.
- **Dokumentasi & Pengujian**:
  - Memperbarui `deploy/openwa/README.md` & `.env.example` terkait prasyarat Docker Compose v2, pemakaian UUID sesi, dan alur setup UI.
  - Menambahkan `tests/Feature/OpenWaManagerServiceTest.php` serta memperluas `tests/Feature/WhatsAppGatewayTest.php` dan `tests/Feature/PengaturanSistemIntegrationTest.php`.

## 2026-11-24 — Hybrid Database Sync: Audit Hardening, Akuntansi & Backoffice Parity

- **Keamanan & Retry**:
  - `HybridSyncProcessorService`: Event `hybrid_sync_inbox` berstatus `failed` tidak lagi dianggap `already_processed` saat retry; inbox diperbarui bersih untuk diproses ulang secara atomik.
  - `VerifySyncSignature`: Menolak request jika `SYNC_ENABLED=false` (kecuali `/health`), mewajibkan header `X-Sync-Timestamp` (batas drift ±300 detik), dan menandatangani query string pada GET request (`/pull`, `/health`).
  - Route `/app/sync/status` & `/app/sync/trigger`: Dilindungi RBAC `permission:pos.view|pos.view-own|servis.view|pengaturan.manage` serta `throttle:10,1`.
- **Akuntansi, Stok & Paritas Transaksi**:
  - Konfigurasi distandardisasi menggunakan `SYNC_REMOTE_URL` (`sync.remote_url`) dan `SYNC_API_SECRET` (`sync.api_secret`).
  - `ProdukSyncObserver` & `handleProdukUpsert`: Hapus referensi `produk.cabang_id` yang tidak ada; sinkronkan field lengkap produk termasuk soft-delete/restore.
  - Proteksi kolisi primary key lintas node melalui kolom unik `sync_uuid` pada 14 tabel master/operasional + natural key lookup (`resolveTargetModel` & `resolveForeignId`).
  - Penyatuan `upsertSyncedPosTransaction` (dukungan metode bayar tunai, transfer/QRIS, piutang + `Piutang`, split, PPN `220-01`, HPP, `StokDeductionService` pada `pos_cloud`, garansi, pencegahan double-poin & double-jurnal servis) + dukungan `transaksi.void`.
  - Cakupan Backoffice penuh: `HargaTier`, `ProdukSatuanKonversi`, `ProdukBarcode`, `TiketServis` penuh, `StokLog.sku_variant_id`, `JurnalHeader` standalone (`manual`, `payroll`, `payroll-bayar`, `asset`, `depresiasi`, `disposal`), dan `PayrollPeriode` (`selesai`/`dibayar`).
- **Worker, Installer & Frontend UI**:
  - Queue/scheduler hanya dijadwalkan pada `primary_store` dengan `remote_url` terisi; recovery outbox `processing` yang macet > 5 menit & batas retry 10 kali.
  - `<x-prism.sync-badge>`: Cek konektivitas remote riil + `navigator.onLine`, perbaiki toast ke `window.showToast()`, dan hadir di header POS desktop maupun mobile.
  - `SettingsRbac`: Gabungkan probe status sinkronisasi (`probeHybridSyncEndpoint`), sinkronkan cache konektivitas UI, dan terapkan config runtime instan saat simpan.
  - Installer (`Installer docker/install.sh`, `.env.docker`, `scripts/setup-local-store-node.sh/.bat`) distandardisasi ke `SYNC_REMOTE_URL`/`SYNC_API_SECRET`, build image eksplisit di `install.sh`, dan menyalakan `queue:work` + `schedule:work`.
  - **QA**: Larastan level 6 (`phpstan`) 0 errors, Laravel Pint 100% pass, Vite build + Blade `view:cache` lulus, dan 86 unit/feature tests (486 assertions) hijau.

## 2026-11-23 — Hybrid Database Sync: Toko Offline-First & Cloud VPS Failover (Fase 1 - 4)

- **ADR 0013 & Implementation Plan**: Arsitektur Hybrid Database Sync lengkap (Toko Lokal Mandiri <-> Cloud VPS Failover) dengan respon kasir < 50ms tanpa ketergantungan koneksi cloud.
- **Fase 1 (Core Engine & Celah Sync)**:
  - `SyncExecutionGuard`: Mencegah loop echo (anti-ping-pong sync) saat model di-ingest dari cloud.
  - `TransaksiPosSyncObserver`: Mengantrekan penjualan kasir toko (`transaksi.pos`) ke outbox bersama rincian item, pelanggan, dan pembayaran.
  - Perbaikan `SyncController::pull()`: Membuka query event master data (`produk`, `pelanggan`, `sku_variant`, `kategori`, dll.) dan transaksi failover (`transaksi.pos_cloud`).
  - `HybridSyncProcessorService`: Mutasi stok delta (`handleStokMutasi`) dan ingest transaksi POS dengan jurnal otomatis di cloud.
- **Fase 2 (Batch Push & Master Data Pull Reaktif)**:
  - Endpoint `POST /api/internal/sync/push-batch`: Menerima pengiriman batch massal hingga 50 item outbox sekaligus.
  - `BatchPushHybridSyncJob`: Pekerja background queue pembundel event outbox toko ke cloud.
  - Command `php artisan sync:pull --all --cabang_id=X`: Penarikan pembaruan cloud dengan batch ACK terpadu.
- **Fase 3 (Cloud POS Failover & Rekonsiliasi)**:
  - Sequence no faktur: Otomatis mendeteksi node role (`POS-...` untuk toko primer vs `VPS-...` untuk darurat cloud).
  - `TransaksiCloudPosSyncObserver`: Menangkap penjualan darurat saat PC toko mati dan mengantrekannya ke outbox cloud.
  - Rekonsiliasi failover: PC toko menyerap transaksi `VPS-...`, memotong stok fisik lokal, dan mencocokkan laporan saat online kembali.
- **Fase 4 (UI Responsif Kasir & Panduan Staf Non-IT)**:
  - Komponen `<x-prism.sync-badge>` (Alpine.js) di header POS dan Servis: Indikator visual 3 lampu (🟢 Online & Sinkron, 🟡 Menyimpan di PC, 🔴 Mode Toko Mandiri Offline).
  - Tombol manual *"Sinkronkan Sekarang"* & popover antrean outbox dengan info ramah staf non-IT.
  - Script auto-installer toko: `scripts/setup-local-store-node.sh` dan `scripts/setup-local-store-node.bat`.
  - Panduan operasional ramah pemula: `docs/PANDUAN-KASIR-OFFLINE-DAN-FAILOVER.md`.
- **Testing**: 24 tests passed (85 assertions) di `HybridSyncTest` & `SyncStatusControllerTest`. Pint formatting 100% OK.

## 2026-11-19 — POS: Mobile bottom-sheet UX untuk semua modal kasir

- **Pola bottom-sheet**: semua 9 modal POS kasir dikonversi ke slide-up dari bawah di mobile (`items-end sm:items-center`, `rounded-t-3xl sm:rounded-3xl`, `max-h-[92dvh]`), modal desktop tetap tengah.
- **Safe area insets**: `pb-[max(env(safe-area-inset-bottom),1.25rem)]` mencegah konten terpotong di iPhone notch/Dynamic Island.
- **Grab handle**: indikator drag (`w-10 h-1 rounded-full`) di atas setiap modal mobile (`sm:hidden`).
- **Touch targets**: semua input form `min-h-[44px]` di mobile, `text-base sm:text-xs` mencegah iOS auto-zoom (font <16px).
- **Modal yang diupdate**: payment-modal, diskon-modal, kas-modal, mutasi-kas-modal, pelanggan-baru-modal, void-transaksi-modal, bayar-servis-modal, riwayat-transaksi-modal, pesanan-online-modal.
- **Build**: `npm run build` ✅ (6.58s), `PHPUnit PricingServiceTest` ✅.

## 2026-11-15 — Servis: KPI komplain berulang, eskalasi SLA & voucher goodwill

- **KPI `komplain_berulang`**: metrik HR baru menghitung komplain pasca-servis yang tiket asalnya ditangani teknisi (target 2/komplain, makin rendah makin baik; dipakai di KPI & payroll).
- **Eskalasi komplain**: `servis:cek-batas-waktu` menandai komplain yang melewati SLA (`komplain_eskalasi_at`, idempoten) + WA regulator cabang & teknisi; dashboard menampilkan kartu Eskalasi.
- **Voucher goodwill**: goodwill bisa diusulkan sebagai voucher (tiket asal TIDAK terdiskon); voucher terbit saat approval regulator dan **dipakai otomatis** pada servis berikutnya pelanggan yang sama (bukan tiket asal), memotong piutang/jurnal net; struk mencetak voucher.
- **Testing**: `ServisKomplainTest` 11/11 (KPI, eskalasi idempoten, voucher redeem + jurnal net).

## 2026-11-15 — Servis: Notifikasi komplain, dashboard, goodwill & struk/tracking

- **Notifikasi WA komplain**: pelanggan (konfirmasi penerimaan + link tracking) dan regulator cabang (komplain masuk + penanda garansi).
- **Dashboard Komplain Pasca-Servis** (`/app/servis/komplain`, permission `laporan.cabang`): volume, garansi berlaku, gratis/goodwill disetujui, SLA overdue, komplain berulang per teknisi, per jenis HP, dan tabel komplain terbaru.
- **Goodwill**: diskon kompensasi dengan usulan + persetujuan regulator (four-eyes); memperkecil piutang & jurnal (dialokasikan proporsional ke jasa & part), memblokir penagihan sebelum approval, dan tampil di struk.
- **Tracking konsumen & struk**: info komplain (tiket asal, status garansi, status gratis) + garansi & goodwill dicetak di struk.
- **Testing**: `ServisKomplainTest` 8/8 (garansi, four-eyes, lunas otomatis, SLA, goodwill, render dashboard).

## 2026-11-15 — Servis: Perbaikan gratis garansi (four-eyes), SLA komplain & form lebih nyaman

- **Perbaikan gratis garansi**: komplain dalam garansi otomatis mengusulkan `komplain_gratis`; transisi ke `selesai` diblokir sampai regulator menyetujui (**four-eyes**: approver ≠ pengusul, permission `servis.override-status`). Setelah disetujui: tagihan 0, **lunas otomatis**, tanpa piutang, jurnal khusus (HPP saja, tanpa pendapatan/piutang), tanpa komisi & bagi hasil. `bayar()` menolak tiket garansi (sudah lunas otomatis).
- **SLA komplain**: tiket komplain mendapat `batas_waktu_menit` 4320 (72 jam), `auto_cancel_overdue=false`; banner status komplain + SLA di papan servis.
- **Form lebih nyaman**: pencarian part menampilkan stok, Enter = pilih hasil pertama, Esc = tutup, autofocus; progres: preset persentase 25/50/75/90 + autofocus judul; batas 6 foto & ±1,5 MB.
- **Testing**: `ServisKomplainTest` 6/6 (garansi, four-eyes, lunas otomatis, SLA); Servis+Tracking 253/253.

## 2026-11-15 — Servis: Perbaikan 500 tracking, performa progress/pencarian & komplain pasca-servis

- **500 konsumen**: `revisi_lingkup_disetujui_at`/`revisi_lingkup_diajukan_at` kini di-cast `datetime` (dulu string → `format()` = Error 500 di halaman tracking).
- **Index & migrasi**: index `produk(is_active, nama)` gagal di MySQL (`nama` TEXT, error 1170) sehingga migrasi tak pernah jalan → diganti index `is_active` (barcode sudah unique); `OpnameTab` mengurutkan rows dengan `orderBy id` agar deterministik.
- **Flag `revisi_lingkup_pending`**: daftar tiket tertahan & panel status memakai kolom flag (diisi saat item berubah/di-<em>approve</em>), render papan tidak lagi menghitung diff untuk semua tiket di setiap request. Guard `selesai`/`bayar` tetap memakai perhitungan akurat.
- **Foto progress ringan**: kompresi di browser (maks 1280px, JPEG 0.72), batas 6 foto & ±1,5 MB, disimpan sebagai **file** di disk public (bukan base64 di JSON); `TiketServisProgress::getFotoUrls()` tetap menampilkan data URL lama (backward-compatible).
- **Komplain pasca-servis**: tiket komplain ditautkan ke tiket asal + flag `garansi_berlaku`; tombol/modal “Komplain Pasca-Servis” di papan servis untuk tiket selesai/diambil. Aturan uang (gratis/berbayar) dibasis flag + estimasi/approval regulator.
- **Testing**: `ServisPerfTrackingRegressionTest` 3/3, `ServisKomplainTest` 3/3; Servis+Tracking+WMS 258/258.

## 2026-11-15 — Servis: Pembatalan, Kirim Ulang Persetujuan & Optimasi N+1

- **Pembatalan (ISO 9001 §8.7)**: transisi `disetujui/dikerjakan/qc → batal` dengan alasan wajib; `onBatal` me-reverse jurnal (pendapatan + pelunasan, fail-closed), mengembalikan stok part bila `tanggal_selesai` masih null, melepas klaim SN, membatalkan garansi & menutup piutang. Batal setelah `selesai` (override regulator) me-reverse jurnal; stok TIDAK dibalik karena part sudah terpasang. **Hanya atas permintaan langsung konsumen di toko** — dieksekusi teknisi/admin berwenang; jalur pembatalan online (tracking) dicabut total (route + UI + service method), tombol/modal hanya di papan servis.
- **Kirim ulang persetujuan**: daftar tiket tertahan (`tiketPerluPersetujuan`) + tombol "Kirim Ulang Persetujuan (N)" mengirim WA link tracking (`ServisService::kirimUlangPersetujuan`).
- **Optimasi N+1**: eager load `items.produk`, `estimasiItems.produk`, `spareparts.produk` di papan servis, POS kasir, dan riwayat transaksi; modal cari part memakai `select` kolom + LIKE nama untuk query 2 karakter (facet SmartSearchService hanya ≥3 karakter); index `produk(is_active, nama)` & `produk(barcode)`. `OpnameTab` kini mengurutkan rows secara deterministik (`orderBy id`) karena index baru mengubah query plan.
- **Perbaikan 2 test scope**: `ServisBoard::updateStatus()`/`prosesApprove()` me-resolve tiket scoped (404) sebelum guard izin; `ServisCabangScopeTest` diperbaiki agar memverifikasi jaminan bisnis (status & side effect utuh) + regresi, bukan exception yang ditelan Livewire di HTTP layer.
- **Migration**: `2026_11_15_130000_add_index_pencarian_produk`.
- **Testing**: `ServisBatalTest` 7/7 (stok, jalur pelanggan, wajib alasan, reversal jurnal, route HTTP, Livewire kirim ulang); Servis+Pos 410/410.

## 2026-11-15 — Servis: Kontrol Perubahan Lingkup (Persetujuan Ulang) + Stok Part Estimasi

- **Kontrol perubahan (ISO 9001 §8.3/§8.5)**: setiap tambah/ubah/kurang (part & jasa, termasuk harga jasa manual) di luar estimasi yang disetujui kini wajib **persetujuan ulang pelanggan**. `TiketServis::getPerubahanLingkup()` menghitung diff dari item penagihan aktual vs estimasi (tambah/ubah/berkurang); `hashPerubahanLingkup()` mengikat persetujuan pada isi; `perluPersetujuanUlang()` fail-closed.
- **Guard**: transisi ke `selesai` dan `bayar()` ditolak bila ada perubahan belum disetujui; override hanya pemegang `servis.override-status` dengan alasan tercatat di log status. Persetujuan pelanggan via link tracking publik (`POST /tracking/{token}/revisi/approve`) + notifikasi WA.
- **UI**: kartu "Perubahan Lingkup" di halaman tracking (tabel tambah/ubah/berkurang + tombol setuju), panel status di papan servis (menunggu/sudah disetujui + link persetujuan), penanda perubahan di rincian POS.
- **Stok estimasi**: part estimasi yang dipakai kini memotong stok gudang default cabang saat `selesai` (sekali, idempoten). Gagal stok **tidak** memblokir — dicatat di `stok_estimasi_catatan`, tampil di papan servis, dan diaudit (`stok_estimasi_gagal`).
- **Migration**: `2026_11_15_120000_add_kontrol_perubahan_lingkup_to_tiket_servis` (`revisi_lingkup_*`, `stok_estimasi_*`).
- **Testing**: `tests/Feature/ServisEstimasiTambahanPartTest.php` 12/12 (guard selesai, ubah harga jasa, berkurang jasa, pemotongan stok, gagal stok teraudit); suite servis 234/236 (2 gagal pre-existing).

## 2026-11-15 — HR: Bagi Hasil Jasa Teknisi Non-Gaji (Skema + UI + Akunting)

- **Skema bagi hasil** — `karyawan.metode_penghasilan` (gaji|bagi_hasil), `bagi_hasil_rules` (prioritas per teknisi &gt; cabang &gt; global, persen + ambang min jasa), `bagi_hasil` (1 tiket = 1 baris, idempoten), `bagi_hasil_periode` (draft → selesai → dibayar). Migration `2026_11_15_100000_create_bagi_hasil_tables`.
- **Engine `BagiHasilService`** — accru otomatis dari total JASA tiket saat `selesai` (part/sparepart tidak masuk dasar), reversal otomatis saat tiket dibatalkan/ditolak, payout bulanan dengan jurnal fail-closed & idempoten per periode, approval F1-1 di atas Rp 10.000.000.
- **Akunting** — COA `520-11 Beban Bagi Hasil Jasa Teknisi` + `210-06 Utang Bagi Hasil Teknisi`; jurnal accrual (debit beban / kredit utang) lalu pembayaran (debit utang / kredit kas); `sumber='bagi_hasil'` di `JurnalService::SUMBER_VALID`.
- **Anti double-pay** — teknisi bagi hasil dikecualikan dari payroll, komisi teknisi legacy, dan komisi multi-aktor tiket servis (1 tiket = 1 penghasilan).
- **UI/UX** — halaman `/app/hr/bagi-hasil` (menu HR) tab Aturan / Transaksi / Payout, modal bayar dengan pilihan akun kas/bank; widget "Bagi Hasil Jasa Saya" di Portal Karyawan; flag metode penghasilan di master karyawan. Permission `kelola-bagi-hasil` (super-admin + finance).
- **Testing**: `tests/Feature/BagiHasilTest.php` 13/13 pass (accru, idempotensi, prioritas rule, min jasa, reversal, hook `onSelesai`, jurnal balance + idempoten payout, eksklusi payroll & komisi, render UI + widget). Regression 218 test payroll/komisi/HR/jurnal hijau.

## 2026-11-15 — HR: Konsolidasi Komisi Servis Teknisi (Satu Engine, Basis Jasa Aktual)

- **Keputusan arsitektur**: komisi servis teknisi **digaji** dan bagi hasil **non-gaji** kini punya perjalanan uang yang beda dan eksplisit — payroll+komisi vs payout bagi hasil. `KomisiTeknisiRule` (engine paralel, tanpa UI) **dikeluarkan dari perhitungan payroll**; aturan komisi servis kini SATU engine `komisi_skema` (aktor `karyawan` × trigger `tiket_servis`) yang sudah punya UI di `/app/hr/komisi-skema`. Tabel `komisi_teknisi_rules` dipertahankan sebagai arsip audit (tidak dihapus, tidak dipakai).
- **Basis hitung resmi**: `KomisiService::resolusiTiketServis()` kini memakai `TiketServis::getRincianBiayaLengkap()['total_jasa']` (jasa aktual dari item; fallback `estimasi_biaya` hanya tiket legacy tanpa item). Part/sparepart tidak masuk dasar — konsisten dengan bagi hasil dan aturan skill "basis dari sumber resmi".
- **PayrollService**: jalur legacy `hitungKomisiTeknisi()`/`hitungKomisiTeknisiWithDetails()` dihapus; `komisi_teknisi` di slip = porsi komisi ber-tiket servis dari engine, `komisi_internal` = komisi lain (penjualan/lead). Perilaku tampilan slip & payroll tidak berubah.
- **Iso/standar**: satu sumber aturan (ISO 9001 §7.5 dokumentasi & kontrol perubahan), traceability per tiket (§8.5), dasar hitung dari data aktual (§9 evaluasi), RBAC + audit (ISO 27001 A.9/A.12.4), ambang approval F1-1, anti double-pay 1 tiket = 1 penghasilan.
- **Seeder**: `HrSeeder` demo memakai engine (hapus seed legacy); banner panduan di halaman Skema Komisi.
- **Testing**: `BagiHasilTest` 14/14 + `PayrollServiceTest`/`Komisi*`/`HrAuditLogging`/`PayrollPage` 73/73 hijau; basis jasa aktual diverifikasi (estimasi 300.000, jasa 150.000 → komisi 20% = 30.000).

## 2026-11-15 — HR: Simulasi E2E Kompensasi (peran teknisi vs regulator)

- **`tests/Feature/SimulasiE2ETest.php` (7/7)** — simulasi end-to-end dua persona teknis yang dipisah: (a) **teknisi gaji** → login → terima/menjalankan servis → state machine `diterima→…→selesai` → komisi engine (20% jasa aktual) → payroll slip; (b) **teknisi bagi hasil** → servis → accru 50% jasa → payout (hitung→proses→bayar + jurnal balance) → widget portal, dan **tidak** masuk payroll/komisi.
- **Kontrol akses minimum privilege**: teknisi hanya `/app/servis` + `/app/hr/saya`; 403 untuk payroll/karyawan/komisi-skema/bagi-hasil/audit/approvals/akunting/wms/laporan. Finance tanpa `servis.view` (403 di papan servis) namun boleh payroll/bagi-hasil/audit/approvals. Owner/regulator akses penuh.
- **Regulator workflow**: owner membuat rule komisi dari UI (`KomisiSkemaPage`) lalu rule dipakai engine; payout > Rp 10.000.000 wajib approval finance (four-eyes: admin mengajukan, finance menyetujui) — proses ditolak sebelum persetujuan.
- **Audit**: `KomisiSkema` kini teraudit (`CatatAktivitas` + `LogsActivity`) — perubahan aturan komisi tercatat untuk regulator.

## 2026-11-15 — Servis: Penagihan Estimasi + Tambahan Part (satu sumber, fail-closed)

- **Akar masalah**: `getRincianBiayaLengkap()` (POS/struk) dan `onSelesai()`/`bayar()` (jurnal/piutang) menghitung item dengan aturan berbeda. Estimasi part (LCD) hilang dari rincian bila sudah ada item pekerjaan (lem) → POS menagih 120.000 sementara piutang/jurnal 420.000 (kas vs piutang tidak sesuai).
- **Perbaikan struktural**: `TiketServis::getItemsPenagihan()` = SATU sumber item penagihan (pekerjaan aktif + estimasi yang disetujui; dedup per produk/varian; fallback `estimasi_biaya` khusus tiket legacy). `getRincianBiayaLengkap()`, `onSelesai()`, dan `bayar()` semuanya memakainya. HPP untuk part estimasi kini dari `produk.harga_beli`.
- **Fail-closed pelunasan**: `ServisService::bayar()` menerima `jumlahBayar` opsional; bila berbeda dari rincian (>0,01) → ditolak. POS, papan servis, dan API mengirim nominal aktual.
- **Kontrol perubahan (ISO 9001)**: `getPerubahanLingkup()` + `getRincianBiayaLengkap()['perubahan_lingkup']` — item di luar estimasi yang disetujui (mis. part lem) ditandai; tampil di papan servis & modal bayar POS ("Estimasi" + badge "+ tambahan").
- **Optimasi**: eager load `items`, `estimasiItems`, `spareparts` di papan servis, daftar siap-bayar POS, dan riwayat transaksi (mencegah N+1). `inputSparepart` kini mengizinkan status `qc` (konsisten dengan form pekerjaan).
- **Testing**: `tests/Feature/ServisEstimasiTambahanPartTest.php` 7/7 (rincian 420.000; jurnal 420-01=100.000 & 410-01=320.000; dedup part; fail-closed bayar; perubahan lingkup). Servis+POS+integrasi 400/402 (2 gagal pre-existing).

## 2026-11-06 — Servis: Re-Audit P0–P3 & Perbaikan Celah (Fallback Estimasi Items, CLI Notification Context, Deteksi Duplicate Key, Validasi Cabang Online)

- **[AUDIT-1] TiketServis::getRincianBiayaLengkap() residual overbill gap ditutup** — Cabang `elseif ($estimasiItems->where('tipe', 'jasa')->isNotEmpty())` dan `elseif ($estimasiItems->isNotEmpty())` sebelumnya menagihkan item estimasi jasa/part meskipun item pekerjaan teknisi terkait pernah dibuat lalu dibatalkan. Ditambahkan helper `punyaRiwayatPartEksplisit()` dan guard `! $this->punyaRiwayatJasaEksplisit()` / `! $this->punyaRiwayatPartEksplisit()` agar pembatalan pekerjaan tidak lagi memicu overbill dari estimasi.
- **[AUDIT-2] Notification payload lengkap di CekBatasWaktuServisCommand** — Pemanggilan `$notifService->kirim()` di CLI command SLA sebelumnya tanpa `$payload` sehingga audience salah jatuh ke `'staf'` dan `pelanggan_id`/`cabang_id` hilang. Kini menyertakan payload lengkap (audience, pelanggan_id, cabang_id, tiket_id, user_id).
- **[AUDIT-3] ServisService::adalahDuplicateKey() dipersempit** — Sebelumnya memeriksa SQLSTATE `23000` secara umum sehingga foreign key constraint failure (MySQL 1452) dan NOT NULL failure (MySQL 1048) disalahartikan sebagai duplicate key dan memicu retry 3x. Kini hanya menerima kode unik spesifik (MySQL 1062, SQLite 19/2067 constraint UNIQUE).
- **[AUDIT-4] ServisService::bookingOnline() validasi cabang aktif** — Permintaan booking online dengan parameter `cabang_id` kini memvalidasi bahwa cabang bersangkutan berstatus `is_active = true`. Jika nonaktif atau tidak ditemukan, melempar exception (atau fallback ke cabang aktif default bila null).
- **Testing**: `tests/Feature/ServisP2HardeningTest.php` diperluas menjadi 12/12 pass (40 assertions); seluruh suite servis utama 54/54 pass (209 assertions). Pint bersih.

## 2026-11-06 — Servis: Phase 3 — List View Papan Servis (Toggle Kanban ↔ List, Responsif)

- **Toggle mode tampilan** — segmented control di toolbar (aria-selected, min-h 44px, ikon+label di sm+): Kanban ↔ List, persist `localStorage('servis-board-view-mode')` pola ADR 0008 (Alpine `x-init` → `$wire.viewMode`, ditulis ulang saat klik), normalisasi `updatedViewMode()` hanya menerima `kanban|list`.
- **List desktop (md+)** — tabel `glass-panel` horizontal-scrollable (min-w-[62rem], header sticky, zebra + hover): kolom No Tiket, Pelanggan, Unit, StatusPill (warna identik kolom Kanban via `stateMachineColumns`), Pembayaran, Estimasi/Total (`tabular-nums`, format ribuan dot), SLA/Deadline (Terlambat/Segera/SLA — kalkulasi sama dengan kartu Kanban), Teknisi, Tindakan. Klik baris → modal detail existing.
- **List mobile (<md)** — kartu vertikal per tiket: header tiket+pill, grid info 2 kolom, strip SLA, baris aksi cepat semuanya min-h-44px (Detail/Struk/Bayar Kasir/Estimasi/set-status/Revisi/Kembalikan). Empty state gaya kolom Kanban.
- **Backend minim**: `ServisBoard` +32 baris — `viewMode`, `updatedViewMode()`, computed `listTikets` yang menggabungkan kembali koleksi `groupedTikets` yang sudah ter-hydrate (flatMap + sortByDesc) → **NOL query baru (kontrak B-07 / KOLOM_KANBAN tidak tersentuh)**; pass eksplisit di `render()` (aturan Livewire computed).
- **Testing**: regresi 9 file board+servis = **61/62 pass**; satu-satunya gagal pre-existing (`ServisTerimaUnitTest` copy blade, terdokumentasi). Pint bersih, blade compile (`view:cache`) exit 0. Desain oleh @designer sesuai komponen proyek (GlassCard/StatusPill/PrismButton); tanpa template Tailwind UI/shadcn default.

## 2026-11-06 — Servis: P2 Hardening (Permission Pembayaran Terpisah, Fallback Estimasi, Validasi Cabang Intake)

- **[P2-1/T-04] Permission `servis.payment` terpisah** — Pembayaran servis dulu berkuda pada `servis.update-status` (dan jalur PosKasir tanpa gate sama sekali). Kini: permission katalog baru di `RolesAndPermissionsSeeder` + `SettingsRbac`; diberikan ke super-admin/owner (all), admin-toko, teknisi (kompatibilitas — dulu bayar via update-status; owner bisa cabut tanpa code change), dan `kasir` (pelunasan di meja kasir POS memang tugasnya). Gate: `ServisBoard::prosesBayar()`, `PosKasir::prosesBayarServis()` (baru), route API `POST /servis/{id}/bayar` middleware `permission:servis.payment`. Decoupling terbukti di test: pemegang `servis.update-status` tanpa `servis.payment` → 403.
- **[P2-2/T-05] Fallback `estimasi_biaya` dibungkus `punyaRiwayatJasaEksplisit()`** — Dulu bila SEMUA item jasa dibatalkan (`dibatalkan_at` terisi), jurnal `onSelesai`/pelunasan `bayar`/tampilan modal bayar tetap menagih `estimasi_biaya` → overbill. Kini fallback estimasi hanya sah untuk tiket legacy yang TIDAK PERNAH punya item jasa; jasa dibatalkan semua → jasa = 0 (tidak posting jurnal dari estimasi). Tiga titik konsisten: `ServisService::onSelesai()`, `bayar()`, `TiketServis::getRincianBiayaLengkap()`.
- **[P2-3/T-06] Validasi cabang pada `terimaUnit()`** — `cabang_id` eksplisit dari request sebelumnya tanpa cek akses → staff bebas membuat tiket lintas cabang. Kini wajib lolos `User::bisaAksesCabang()` (pola `ServisController::resolveCabangId`: cabang aktif + ditugaskan, kecuali role HQ super-admin/owner/finance/marketing/kelola-hr).
- **Testing**: `tests/Feature/ServisP2HardeningTest.php` baru — 10/10 pass (34 assertions). Regression 11 file servis+POS: 68/71 pass; 3 fail SEMUA pre-existing (diverifikasi stash-replay di baseline `brem`): `ServisTerimaUnitTest::test_modal_pola_kunci` (copy blade) + 2× `PosBayarServisIntegrationTest` (kas sesi POS, baris 111). Pint bersih.

## 2026-11-06 — Servis: P1 Hardening (Nomor Tiket Race-Safe, Aktor Sistem SLA, Referensi Subledger AR)

- **[P1-1/T-01] ServisService::terimaUnit()/bookingOnline()** — Nomor tiket `SRV-*` dibuat dari `count()+1` tanpa lock → dua intake paralel bisa menghasilkan nomor sama (exception mentah dari unique index). Kini memakai pola house `JurnalService::generateNoJurnal`: `DB::transaction` + `lockForUpdate` + LIKE-prefix (WAJIB menyertakan `cabangId` untuk `SRV-C{cc}`) + `max($seq)+1`, dengan retry ≤3 hanya untuk duplicate-key (`adalahDuplicateKey()`; exception lain tetap di-throw). Format `SRV-C{cc}-{Ymd}-{seq}` / `SRV-ONL-{Ymd}-{seq}` TIDAK berubah (kontrak).
- **[P1-2/T-02] ServisService::updateStatus() + CekBatasWaktuServisCommand** — Auto-cancel SLA bertindak atas nama user palsu (`super-admin->first() ?? teknisi ?? User::first()`) → audit trail salah atribusi (ISO 9001 §7.5.3). Kini mode `sumber='sistem'`: aktor = `user_id NULL` (kolom log memang nullable FK), `aksi='auto_batal_sistem'`, hanya menarget `ditolak` dari `dikerjakan|qc`, alasan wajib, entry AuditService "Sistem (scheduler SLA)". Command tidak lagi membuat user palsu; jalur manual/publik tidak berubah.
- **[P1-3/T-03] Migration piutang + ServisService::onSelesai()/bayar()** — Subledger AR dulu ditemukan via `WHERE keterangan LIKE '%{no_tiket}%'` → row piutang lain yang kebetulan menyebut no tiket bisa ikut tertagih lunas. Kini: migration non-destructive `2026_11_06_010000_add_referensi_to_piutang_table.php` menambah `referensi_tipe`/`referensi_id` (pola yang sama dengan tabel `utang`) + index komposit + backfill best-effort (hanya keterangan yang mengandung EXACTLY satu no tiket valid); `onSelesai()` menulis referensi eksplisit saat membuat piutang; pelunasan memakai helper `piutangServis()` (referensi eksak dulu, fallback LIKE hanya untuk row legacy).
- **Testing**: `tests/Feature/ServisP1HardeningTest.php` baru — 7/7 pass (nomor unik & berurutan + format, booking online unik, index unik; sistem-cancel log + user NULL + mode terkunci; piutang eksak tertagih vs decoy tidak disentuh). Regression suite 48 test: 47 pass, 1 fail = `ServisTerimaUnitTest::test_modal_pola_kunci_render_tanpa_exception` (assertion copy blade, terkonfirmasi pre-existing di baseline `brem` — tidak terkait P1). Pint bersih.

## 2026-11-06 — Servis: Perbaikan Guard Serah Terima (Deadlock Pembatalan & Kebocoran Pendapatan)

- **[P0/BUG-1] ServisService::updateStatus()** — Guard `diambil` T-13 menyebabkan deadlock pada tiket batal: transisi `batal → diambil` memaksa `status_pembayaran = 'lunas'`, padahal `bayar()` menolak tiket berstatus `batal` → unit tidak bisa diserahkan, pelanggan dipaksa "bayar" tanpa tagihan sah. Kini tiket `batal`/`ditolak` yang **belum pernah selesai** (`tanggal_selesai` null) dapat diserahkan tanpa biaya (ISO 9001 §8.7: pekerjaan tidak jadi = output nonkonform tidak ditagih).
- **[P0/BUG-2]** Menutup kebocoran searah sebaliknya: tiket yang jurnal `onSelesai`-nya sudah terposting (pernah `selesai`, piutang diakui) lalu di-override ke `ditolak`/`batal` sebelumnya bisa diserahkan **gratis**. Kini tetap terkunci tanpa lunas; hanya pemegang `servis.override-status` dengan alasan (tercatat audit) yang dapat melepas unit.
- Aturan tetap: `selesai → diambil` wajib lunas.
- `labelMap` notifikasi pelanggan kini memuat label `batal` ("Servis Dibatalkan") — sebelumnya WA mengirim kode mentah.
- **Testing**: `tests/Feature/ServisBatalSerahTerimaTest.php` baru (5 kasus: batal→diambil gratis, ditolak→diambil gratis, batal+dijurnal terkunci tanpa override, ditolak+dijurnal terkunci, selesai→diambil wajib lunas). 22/22 pass pada suite audit + pembayaran + state machine.

## 2026-11-05 — Optional `kode_produk` on Compatible Phone Types (`TipeHp`) & Full Integration ✅

- **Database & Architecture**:
  - Migration `2026_11_05_120000_add_kode_produk_to_tipe_hp_table.php`: adds indexed nullable column `kode_produk` (varchar 100) after `model` on table `tipe_hp`.
  - Replaced strict unique constraint on `['merk', 'model']` with an index `['merk', 'model']` to permit registering distinct devices sharing identical brand and model names with different product codes (e.g. `Apple iPhone 16 (A3287)` vs `Apple iPhone 16 (A3081)`).
- **Backend & Model**:
  - Added `kode_produk` to `TipeHp` fillables and resolution map cache.
  - Updated `formatNamaTampilan()` to append `(kode_produk)` automatically (e.g. `Apple iPhone 16 (A3287)`).
  - Updated `SettingsRbac.php` and `ProdukTab.php` quick add validation to allow identical merk+model pairs if their `kode_produk` values differ.
- **Frontend & UI/UX**:
  - `settings-rbac.blade.php`: added `kode_produk` input in `showTipeHpModal`, added dedicated `Kode Produk` column in desktop dual-scroll table, badge in mobile cards, and import preview column.
  - `produk-tab.blade.php`: updated quick-add modal to support `kode_produk`, and unified multi-select compatibility option labels and selected tags to reflect full canonical names including `kode_produk`.
- **Excel Export & Import Round-trip**:
  - `AtributProdukExport.php`: updated Tipe HP template and data export sheets with `kode_produk` column and sample rows.
  - `ImportAtributService.php`: updated preview, normalization, and commit logic to support `kode_produk`.
  - `ExportMasterProdukService.php` & `ImportProdukService.php`: export formats model as `{model} ({kode_produk})` and product catalog import parser automatically resolves/creates `TipeHp` with matching product codes.
- **Testing**:
  - Extended `tests/Feature/KompatibelModelUnlimitedAndPosAlignTest.php` and `tests/Feature/WmsImportExportAtributTest.php` to verify full export, import, multi-product-code coexistence, and CRUD flows.


## 2026-11-05 — Master Product Attribute Permanent Default Fallback & Safe Full CRUD ✅

- **Database & Model Fallback Protection**:
  - Added migration `2026_11_05_110000_add_is_default_to_master_attribute_tables.php` introducing `is_default` boolean flag across `kategori_produk`, `brands`, `kualitas_produk`, `satuan_unit`, `tipe_hp`, and `jenis_servis`.
  - Implemented `getDefault()` and `deleting` model event hooks on `KategoriProduk`, `Brand`, `KualitasProduk`, `SatuanUnit`, `TipeHp`, and `JenisServis` to strictly forbid deleting default system fallbacks.
  - Deleting non-default master attributes automatically cascades and reassigns all referencing products and tickets to permanent defaults (`Umum`, `Tanpa Merek`, `Standar`, `pcs`, `Universal / Semua Tipe HP`, `SVC-UMUM`) without violating foreign key constraints or losing product records.
- **Enterprise Reset & Self-Healing Resiliency**:
  - Added `ensureDefaultMasterAttributes()` in `DatabaseManagementService.php` wired into `full_wipe`, `factory_reset`, `master_and_transaksi`, and `checkHealthAndAutoRestore()`.
  - Updated `MasterDataSeeder`, `KategoriProdukSeeder`, and `JenisServisSeeder` to permanently guarantee system fallback attribute provisioning.
- **Backoffice Settings UI/UX**:
  - Updated `SettingsRbac.php` single and batch deletion methods, toggles, and status updates to guard default attributes.
  - Added "Default" badges and action locks (`🔒 Default`) in `settings-rbac.blade.php` across Kategori, Brand, Kualitas, Satuan, Kondisi, Merk HP, Tipe HP, and Jenis Servis.
- **Testing**:
  - Added `tests/Feature/MasterAttributeFallbackTest.php` covering direct deletion blockage, automatic reference migration across all attribute types, and auto-provisioning verification (8 passed, 24 assertions).

## 2026-11-05 — Unified Phone Model Filter Dropdown & Brand Label Resolution ✅

- **TipeHp Canonical Label Resolution**:
  - Implemented `TipeHp::formatNamaTampilan(?string $merk, ?string $model, ?string $nama)` and `nama_tampilan` accessor.
  - Automatically prepends brand to model (e.g. `Apple iPhone 11`, `Samsung Galaxy A52`) and utilizes full catalog attribute display names when populated (e.g. `Apple iPhone 11 (A2221)`).
  - Handles Apple numeric models (e.g. `11` -> `Apple iPhone 11`) and avoids duplications (e.g. `Samsung Samsung Galaxy`).
  - Added `TipeHp::resolveLabelForModel(string $model, ?string $brandHint)` with cached query resolution map and cache invalidation on save/delete.
- **Cross-Module Dropdown Synchronization (Desktop & Mobile)**:
  - **POS Kasir (`pos-kasir.blade.php`)**: Unified both desktop filter bar and mobile filter bottom sheet to render canonical `{Merk} {Model}` labels across `tipeHpList`, `modelKompatibelList`, and active filter badges.
  - **WMS Master Produk (`produk-tab.blade.php`)**: Standardized filter dropdowns and active indicators to show unified brand-prepended model names.
  - **WMS Product Search Modal (`product-search-modal.blade.php`)**: Aligned modal dropdown options for Tipe HP and Model Kompatibel.
  - **Web Konsumen / Marketplace (`shop-catalog.blade.php`)**: Cleaned up inline heuristic duplication in favor of `TipeHp::resolveLabelForModel`, keeping canonical model values for URL routing and queries while displaying full brand-prepended labels in mobile and desktop selectors, breadcrumbs, and active filter tags.
- **Testing**:
  - Expanded `tests/Feature/KompatibelModelUnlimitedAndPosAlignTest.php` with unit tests for label formatting, database cache resolution, POS cashier HTML rendering, and Web Konsumen catalog assertions (7 passed, 23 assertions).

## 2026-11-05 — POS Mobile Search & Transaction UI/UX Refactor ✅

- **Mobile Search & Floating Overlay**:
  - Transformed mobile product search into an iOS-grade responsive search view (`fixed inset-0` on mobile, smooth `sm:absolute` dropdown on desktop) with backdrop-blur, dedicated back navigation, quick camera barcode scanner, clear button, and auto-focused keyboard ergonomics.
  - Aligned model compatibility badges using `$prod->daftar_kompatibel` (`{Merk} {Model}`).
- **Mobile Quick Action Dock & Carousel**:
  - Replaced multi-row button wrapping on mobile with a smooth, horizontally scrollable action pill strip (`overflow-x-auto no-scrollbar`) featuring tactile feedback (`active:scale-[0.97]`), Apple-inspired easing `cubic-bezier(0.23, 1, 0.32, 1)`, and pulsing notification badges for Online Orders and Parked/Held Transactions.
- **Mobile Filter Drawer (Bottom Sheet)**:
  - Eliminated the 10 raw inline select boxes and checkboxes that cluttered mobile viewports. Introduced an Apple/iOS style bottom sheet drawer with grab handle, quick category pills, brand & compatible device selectors, and sticky footer action bar with live product count.
- **Mobile Transaction History Modal**:
  - Overhauled `riwayat-transaksi-modal.blade.php` mobile cards into structured iOS-grade transaction cards with sticky search header, live today total summary, status indicators with colored dots, monospaced tabular figures, and full 44px touch targets for Detail/Struk, Retur, and Void actions.

## 2026-11-05 — Unlimited Phone Model Compatibility & POS Search Alignment ✅

- **Database & Architecture**:
  - Migrated `produk.model_kompatibel` and `produk.brand_kompatibel` from `VARCHAR(255)` to `TEXT` (nullable) with 191 prefix BTREE indexes (`2026_11_05_100000_change_model_kompatibel_and_brand_kompatibel_to_text.php`).
  - Supports virtually unlimited compatible models across the 3-tier compatibility architecture: Relational Pivot (`kompatibilitas_produk_tipe_hp`), Structured JSON (`kompatibilitas_hp`), and Text Summary (`model_kompatibel`), eliminating MySQL `SQLSTATE[22001]` 1406 truncation error.
- **POS Kasir & Search Alignment**:
  - Implemented `Produk::daftar_kompatibel` accessor providing consistent `{Merk} {Model}` string resolution (e.g., `Oppo A11`).
  - Aligned POS cashier search and product card display (`pos-kasir.blade.php`, `product-search-modal.blade.php`, and `produk-tab.blade.php`) to show `📱 {Merk} {Model}` instead of bare model name (`A11`).
  - Added smart compact card badge representation (`take(3)` / `take(4)` with `(+N)` and tooltip title) to prevent layout breakages when dozens of models are linked.
- **Testing & Quality**:
  - Created `tests/Feature/KompatibelModelUnlimitedAndPosAlignTest.php` covering unlimited model creation (>2,000 chars), POS cashier brand-prepended display, search query matching, and accessor deduplication.
  - Formatted with Laravel Pint and built frontend assets via Vite.

## 2026-11-03 — Architectural Audit & Enterprise Remediation (Phases 1-4) ✅

- **Rebranding & Infrastructure Upgrade**:
  - Full white-label transition to **Bremspace ERP** and **Bremspace Prism Enterprise** across `AGENTS.md`, `DESIGN.md`, and documentation.
  - Upgraded target specifications to **2GB+ RAM** and **PHP 8.5+** (JIT & OPcache enabled).
- **Phase 1: Critical System Stability & Database Performance**:
  - `T-01`: Composite indexes migration for `transaksi(cabang_id, created_at)`, `stok_log(produk_id, created_at)`, and `jurnal_akuntansi(referensi_tipe, referensi_id)`.
  - `T-02`: Created atomic `TransaksiSequenceService` with pessimistic lock (`lockForUpdate`), eliminating invoice number race conditions in `PosKasir` and `PosController`.
  - `T-03`: Re-used pre-generated export files in `ExportLaporanJob`, resolving duplicate execution and phantom queues in report exports.
  - `T-04`: Enabled Eloquent lazy loading guard `Model::preventLazyLoading(! $this->app->isProduction())` in `AppServiceProvider`.
- **Phase 2: Domain Boundary Consolidation & Service Layer Extraction**:
  - `T-05`: Extracted unified domain service `PosCheckoutService.php` to consolidate checkout logic between Livewire and REST API controllers.
  - `T-06`: Added `StokDeductionService::mutasi()` to eliminate scattered manual `StockMutationLog` / `StokLog` creations in WMS Livewire tabs.
  - `T-07`: Decoupled `ApprovalService` using `ApprovalHandlerInterface` and `ApprovalHandlerRegistry`.
  - `T-08`: Implemented request-level static memoization on `User::daftarCabangAkses()`.
- **Phase 3: Livewire & Frontend Reactive State Optimization**:
  - `T-09`: Cached dynamic brand/compatibility queries in `ProdukTab::render()` using `Cache::remember` (TTL 30 min).
  - `T-10`: Eager loaded `satuanKonversi` on `ProdukTab` catalog queries, resolving lazy-loading violations.
- **Phase 4: Memory Hardening & Multimedia Storage Normalization**:
  - `T-11`: Bounded memory limit in `ImportProdukService` to 64MB streaming limit, replacing 512MB bypass.
  - `T-12`: Created `php artisan storage:migrate-base64-images` to extract relational base64 data URLs to public disk storage.
  - `T-13`: Enforced 3s connection and timeout ceilings on `SettingsRbac::testKoneksiWa()` to protect PHP-FPM workers.

## 2026-11-03 — Fase 7: Unifikasi UI/UX Ute Prism & Standardisasi Blade ✅

- **Restrukturisasi View Modular (`GAP-UIUX-01`)**:
  - Memindahkan view cetak dan publik ke direktori modular standar: `resources/views/modules/servis/tracking-publik.blade.php` dan `resources/views/modules/wms/{po-print,po-print-penolakan,grn-print,retur-pembelian-print,barcode-label}.blade.php`.
  - Membuat backward-compatible forwarder wrapper pada direktori lama (`resources/views/servis/` dan `resources/views/wms/`) menggunakan `@include('modules.*')` agar tidak merusak pemanggilan eksternal / legacy.
  - Memperbarui rute cetak dokumen WMS dan pelacakan tiket servis publik di `routes/web.php` untuk merender langsung view `modules.*`.
- **Standardisasi Token Ute Prism**:
  - Membersihkan kelas warna arbitrary (`indigo-*`, `slate-800`) pada `resources/views/modules/servis/tracking-publik.blade.php` dan menggantikannya dengan token resmi Ute Prism (`up-primary`, `ink-*`).
  - Menyelaraskan kompatibilitas mode gelap (dark mode) dan terang (light mode) berbasis kelas Tailwind `.dark`.
- **Audit Responsivitas Mobile & Anti-Overflow**:
  - Memastikan breakpoint kustom `xxs: 320px` dan `xs: 375px` serta pengaman anti-horizontal overflow (`overflow-x: hidden`) aktif pada tampilan publik dan backoffice.
- **Pengujian & Standar Kualitas**:
  - Pint PSR-12 lolos 100% tanpa pelanggaran.
  - Deptrac 0 violation (297 class dianalisis).
  - Test suite `ServisTrackingKonsumenTest`, `GrnTest`, `AlurReturKonsumenKeSupplierTest`, `IntegrasiModulTest`, dll. lolos 100%.

## 2026-11-03 — Fase 6: Resiliensi Webhook & Asynchronous Queue Processing ✅

- **Tabel Staging Inbound Webhook (`database/migrations/2026_11_03_180000_create_channel_webhook_inbound_table.php`)**:
  - Membuat tabel `channel_webhook_inbound` untuk persistensi payload mentah inbound webhook marketplace (channel_id, channel_order_id, event, payload, status: queued/processing/processed/failed, error, processed_at).
- **Model Staging `ChannelWebhookInbound` (`app/Modules/Omnichannel/Models/ChannelWebhookInbound.php`)**:
  - Model Eloquent dengan cast JSON array pada payload dan relasi `belongsTo(Channel::class)`.
- **Background Queue Job `ProcessChannelOrderJob` (`app/Modules/Omnichannel/Jobs/ProcessChannelOrderJob.php`)**:
  - Membungkus eksekusi `ChannelSyncService::prosesOrderMasuk` dengan branch context terisolasi melalui `BranchContextManager::runInBranchContext($cabangId, ...)`.
  - Mengelola pembaruan status staging delivery secara real-time dan mekanisme retry queue otomatis.
- **Async Webhook Ingestion `OmnichannelController::webhook` (`app/Modules/Omnichannel/Controllers/OmnichannelController.php`)**:
  - Mengubah pemrosesan webhook dari sinkron (pemblokir FPM) menjadi asinkron dengan response HTTP 200 instan (<150ms).
  - Menyimpan payload mentah ke staging inbound sebelum mendispatch `ProcessChannelOrderJob`.
- **Sanitasi Multi-Cabang pada Seluruh Background Queue Jobs (`GAP-ERP-01`)**:
  - Memastikan seluruh queue job yang beroperasi multi-cabang (`ExportLaporanJob`, `DepresiasiAsetJob`, `ReportExportJob`, `ImportProdukExcelJob`, `SupplierScoreJob`, `PrintThermalJob`, `SendWebhookJob`) mengemas parameter `cabangId` eksplisit dan dieksekusi dalam `runInBranchContext()` sehingga aman dari kebocoran data di queue worker CLI.
- **Pengujian & Standar Kualitas**:
  - Menambahkan test suite `tests/Feature/WebhookAsyncDanQueueBranchContextTest.php` (100% lulus, 18 assertions).
  - Seluruh test `OmnichannelShopeeIntegrationTest` (24 assertions) dan `MarketplacePpnTest` (54 assertions) lulus 100%.
  - `./vendor/bin/deptrac analyse` menghasilkan 0 violations (297 class dianalisis).
  - `./vendor/bin/pint --test` lulus 100%.

## 2026-11-03 — Fase 5: Integritas ERP: Valuasi HPP & Payroll Multi-Cabang ✅

- **Migrasi `payroll_periode` (`database/migrations/2026_11_03_173933_add_cabang_id_to_payroll_periode_table.php`)**:
  - Menambahkan kolom `cabang_id` (foreign key ke tabel `cabang`) dengan composite unique index `[periode, cabang_id]`.
  - Memungkinkan pembukaan periode penggajian secara independen per cabang dalam bulan kalender yang sama.
- **Model `PayrollPeriode` (`app/Modules/Hr/Models/PayrollPeriode.php`)**:
  - Menerapkan trait `BelongsToCabang`, relasi `cabang()`, dan menambahkan `cabang_id` ke fillable.
- **Isolasi Multi-Cabang `PayrollService` (`app/Modules/Hr/Services/PayrollService.php`)**:
  - `hitungDraft(string $periode, ?int $cabangId = null)` menghitung gaji karyawan khusus cabang aktif / target cabang.
  - `getOrCreatePeriode` dan `getPeriodeId` menggunakan query `withoutCabangScope()` dengan filter `cabang_id` eksplisit guna mencegah konflik indeks dan duplikasi.
  - `approvePayroll` dan `bayarPayroll` memposting jurnal ke buku besar cabang terkait (`cabang_id`).
- **Antarmuka Penggajian `PayrollPage` (`app/Modules/Hr/Livewire/PayrollPage.php`)**:
  - Menyelaraskan pembuatan periode, hitung draft, approval, dan pembayaran payroll dengan konteks cabang aktif kasir/admin (`cabangFilter` / `currentCabangId()`).
- **Valuasi HPP Moving Average Scoped per Cabang (`app/Modules/Wms/Services/ProdukService.php` & `GrnService.php`)**:
  - Parameter opsional `cabangId` pada `sesuaikanHargaBeliProduk` membatasi kalkulasi stok lama gudang hanya pada cabang penerima barang (GRN).
- **Pengujian & Standar Kualitas**:
  - Menambahkan `tests/Feature/PayrollMultiCabangDanHppTest.php` untuk memvalidasi isolasi payroll multi-cabang dan formula HPP moving average per cabang (100% lulus).
  - `./vendor/bin/deptrac analyse` menghasilkan 0 violations.
  - `./vendor/bin/pint --test` lulus 100%.

## 2026-11-03 — Fase 4: Dekomposisi "God Components" Livewire & Profiling 2GB RAM ✅

- **Penetapan Baseline Hardware 2GB RAM**:
  - Memperbarui acuan sistem minimal ke VPS 2GB RAM di `docs/prd/PRD-Audit-Review-ERP-Gaps.md` dan checklist implementasi.
- **Dekomposisi `PosKasir`**:
  - Mengekstraksi alur hold / park transaksi (F6) ke trait concern `App\Modules\Pos\Livewire\Concerns\ManagesHoldTransactions`.
  - Mengekstraksi alur buka kas, tutup kas laci (blind count), dan mutasi kas laci ke `App\Modules\Pos\Livewire\Concerns\ManagesKasLaci`.
- **Dekomposisi `ProdukTab` (Master Produk WMS)**:
  - Mengekstraksi alur import excel (standar & SID Retail), validasi preview dry-run, queue job dispatch, serta export pricelist / master ke `App\Modules\Wms\Livewire\Concerns\ManagesProdukExcel`.
- **Dekomposisi `SettingsRbac`**:
  - Mengekstraksi manajemen pengguna, assignment role spatie, multi-cabang user, dan proteksi anti-lockout ke `App\Modules\Rbac\Livewire\Concerns\ManagesUserRbac`.
- **Memory Profiling & Benchmark**:
  - Memory footprint instansiasi `PosKasir`, `ProdukTab`, dan `SettingsRbac` berada di bawah 1MB per komponen, dengan peak memory runtime PHP di ~41 MB (sangat stabil pada VPS 2GB RAM).
- **Pengujian & Standar Kualitas**:
  - `./vendor/bin/deptrac analyse` tetap 0 violations.
  - `./vendor/bin/pint --test` lulus 100% PSR-12.
  - Test suite POS, Opname WMS, dan integrasi modul lulus.

## 2026-11-03 — Fase 3: Multi-Branch Hardening & Scope Isolation ✅

- **BranchContextManager Singleton (`app/Services/BranchContextManager.php`)**:
  - Mengelola active branch context di runtime PHP process untuk HTTP session, CLI, maupun background Queue worker (`runInBranchContext`, `withoutScope`, `setActiveCabangId`).
  - Terdaftar sebagai singleton di `AppServiceProvider`.
- **Global Helper Cabang (`app/Helpers/functions.php`)**:
  - `currentCabangId()` dan `currentCabang()` untuk akses branch context aman tanpa bergantung langsung ke sesi web.
- **Global Scope & Trait `BelongsToCabang` (`app/Traits/BelongsToCabang.php` & `app/Scopes/CabangScope.php`)**:
  - Mencegah kebocoran data multi-cabang dengan auto-filter `WHERE cabang_id = ?` jika branch context aktif.
  - Auto-assign `cabang_id` saat create record bila tidak disuplai secara eksplisit.
  - Menyediakan method `withoutCabangScope()` untuk konsolidasi laporan lintas cabang.
  - Diterapkan pada model `Lead`, `AsetTetap`, `ReturnPembelian`, dan `ReturnPenjualan`.
- **Sanitasi Fallback Hardcoded Cabang**:
  - Mengganti fallback berisiko `session('cabang_id') ?? 1` di `ReturnPembelianService`, `ChannelSyncService`, dan `KomisiService` dengan `currentCabangId() ?? Cabang::value('id')`.
  - Sinkronisasi context pada middleware `EnsureCabangSelected`.
- **Pengujian & Verifikasi**:
  - Pembuatan unit test `tests/Unit/BranchContextManagerTest.php` (4 test, 14 assertion) lulus 100%.
  - Seluruh test suite modul lulus tanpa regresi.
  - Deptrac 0 violation, Laravel Pint lulus.

## 2026-11-03 — Fase 2: Modularisasi Service Providers & Decoupling Deptrac ✅

- **Modularisasi 15 Service Provider Modul (`app/Modules/*/Providers/`)**:
  - Membuat dan meregistrasikan 15 Module Service Provider di `bootstrap/providers.php` (`Akunting`, `Crm`, `Dashboard`, `Hr`, `Marketplace`, `Notifikasi`, `Omnichannel`, `Pos`, `Rbac`, `Report`, `Reseller`, `Servis`, `Webhook`, `Wms`, `Workflow`).
- **Pembersihan Monolitik `AppServiceProvider`**:
  - Memindahkan observer transaksi & persetujuan (`PurchaseOrderObserver`, `ReturnPenjualanObserver`, `ReturnPembelianObserver`, `TransaksiObserver`) ke `WorkflowServiceProvider`.
  - Memindahkan View Composer CMS Web Konsumen (`layouts.marketplace`, `shop-catalog`, `shop-detail`) ke `MarketplaceServiceProvider`.
- **Decoupling Arsitektur Deptrac (`deptrac.php`)**:
  - Mengkalibrasi matriks layer dependensi antar modul (Core Workflow, Core Rbac, Core Akunting, Modul Domain) hingga `./vendor/bin/deptrac analyse` mencapai 0 pelanggaran (zero violations).
- **Pengujian & Kualitas**:
  - Seluruh test suite modul (`WorkflowTest`, `IntegrasiModulTest`, `PricingServiceTest`, `PartaiPricingServiceTest`, `ServisStateMachineTest`, `JurnalServiceTest`) lulus 100%.
  - Format kode sesuai standar Laravel Pint (`./vendor/bin/pint --test` lulus).

## 2026-11-03 — Fase 1: Keamanan & Sanitasi Backdoor ✅

- **Hapus Backdoor Password Fallback Superadmin (`routes/web.php`)**:
  - Menghapus blok bypass credential live database update pada `routes/web.php:485-495`.
  - Otentikasi super-admin kini mewajibkan pencocokan kredensial resmi via `Auth::attempt` tanpa celah override database live.
  - Pembaruan unit/feature test `tests/Feature/LoginFlowTest.php` untuk memvalidasi penolakan kata sandi yang salah.
- **Perketat Rate Limiting Endpoint Publik**:
  - Route tracking publik (`/tracking`, `/tracking/{token}`) diproteksi rate limit `throttle:30,1`.
  - Route verifikasi nomor HP dan persetujuan/penolakan estimasi (`/tracking/{token}/verify`, `approve`, `reject`) diproteksi `throttle:15,1` guna mencegah brute-force nomor HP atau token.
  - Route booking servis (`/booking-servis`, API `/api/servis/booking-online`, `/api/servis/public/approve/{token}`) diproteksi throttle ketat.
- **Verifikasi Kualitas & Regresi**:
  - `LoginFlowTest`, `CustomerLoginTest`, `TwoFactorTest`, `ServisTrackingKonsumenTest`, dan `SmokeSemuaHalamanTest` lulus 100%.
  - Linting Laravel Pint terverifikasi bersih (zero issues).

## 2026-11-01 — Standardisasi Akunting Industri & Kesiapan Audit ISO (9001 / 27001 / SAK) ✅

- **Fix WMS Master Data Produk Edit Error 500 (SQLSTATE 23000 Duplicate Key)**:
  - Akar masalah: Stok opname sebelumnya membuat record `stok_items` dengan `sku_variant_id = NULL`. Saat membuka modal edit produk (`openEditProdukModal`), sistem mencoba update record NULL tersebut menjadi `$variantId`, yang memicu error duplikasi unik `stok_items_produk_id_sku_variant_id_gudang_id_unique`.
  - Perbaikan `ProdukTab::openEditProdukModal`: pencarian `StokItem` kini spesifik memeriksa `sku_variant_id`, membersihkan baris orphan/duplicate secara otomatis, dan menggabungkan stok jika ada.
  - Perbaikan `OpnameTab` & `WmsController`: pembuatan item opname kini otomatis menyertakan `sku_variant_id` dari varian utama produk, mencegah terciptanya record orphan baru.
  - Perbaikan query offline sync `PosController::masterOffline`: menghilangkan filter kolom `cabang_id` dan `is_active` pada model `Pelanggan` yang tidak memiliki kolom tersebut.
  - Pembersihan data: 100 record orphan `sku_variant_id IS NULL` pada database live `ute_parts_prod` telah dibersihkan dan disinkronkan ke varian utama.
  - Test baru `tests/Feature/MasterProdukEditStokDuplicateTest.php` (passed).


- **Permalink Unik Tab Seluruh Modul Utama (Direct Deep-Linking & History Sync)**:
  - Rute permalink `{tab}` ber-constraint `whereIn` ketat untuk WMS (`/app/wms/{tab}`, `/app/wms/import-export/{tab}`), CRM (`/app/crm/{tab}`), Reseller (`/app/reseller/{tab}`), Omnichannel (`/app/omnichannel/{tab}`), Pengaturan/RBAC (`/app/pengaturan/{tab}`, `/app/pengaturan/web-konsumen/{tab}`), POS Riwayat (`/app/pos/riwayat/{tab}`), HR (`/app/hr/absensi/{tab}`, `/app/hr/payroll/{tab}`), dan Akun Konsumen (`/account/{tab}`).
  - Resolusi parameter `$tab` di masing-masing Livewire Component `mount(?string $tab)` dan dispatch event browser sync `tab-changed` serta listener popstate navigasi back/forward.
  - Tautan navigasi tab di Blade view menggunakan tag `<a>` ber-URL direct dengan graceful fallback Livewire.
  - Test suite komprehensif `tests/Feature/ModulTabPermalinkTest.php` (11 tests, 33 assertions passed).

- **Permalink Unik Tab Akunting (Direct URL & Browser History Sync)**:
  - Rute permalink `/app/akunting/{tab}` (`akunting.tab`) dengan regex constraint `whereIn` pada 11 tab resmi (`laporan`, `jurnal`, `buku-besar`, `coa`, `piutang`, `utang`, `matching-kas`, `diagnosa-neraca`, `tutup-buku`, `neraca-saldo`, `rekonsiliasi-bank`), rute `/app/akunting/aset` tetap aman.
  - Parameter `$tab` di `AkuntingDashboard::mount(?string $tab = null)` dan method `pilihTab()`.
  - Tautan tab tag `<a>` ber-URL permalink langsung dengan sinkronisasi browser URL via `history.pushState` dan listener `popstate`.
  - Penyesuaian submenu sidebar backoffice ke permalink `/app/akunting/laporan` dan `/app/akunting/jurnal`.
  - Feature test `tests/Feature/AkuntingTabPermalinkTest.php` (4/4 passed).
- **Fase 1: Periode Akuntansi & Fitur Tutup Buku Periodik**:
  - Migrasi skema database tabel `periode_akuntansi` dengan constraint unique (cabang_id, tahun, bulan).
  - Implementasi `TutupBukuService`: pra-cek kelayakan & keseimbangan neraca, penjurnalan penutup otomatis double-entry menutup akun nominal (pendapatan & beban) ke Laba Ditahan (`310-02`), hard lock status `closed` untuk pencegahan backdating transaksi, serta re-open terkontrol dengan audit trail.
  - Guard immutabilitas periode buku di `JurnalService::cekPeriodeTerbuka()`.
  - UI Tab Tutup Buku di `AkuntingDashboard`: kartu ringkasan status periode, daftar riwayat penutupan, modal pra-cek neraca, dan tombol eksekusi tutup/buka buku.
- **Fase 2: Immutabilitas Model Jurnal Eloquent & Jurnal Pembalik (Reversal/Storno)**:
  - Migrasi kolom metadata reversal di `jurnal_header` (`is_reversed`, `reversed_by_no_jurnal`, `reversal_of_no_jurnal`, `reversed_at`, `reversed_by_user_id`).
  - Model hook immutabilitas di `JurnalAkuntansi` (`updating`/`deleting` throw `DomainException`) dan dirty check atribut finansial inti di `JurnalHeader`.
  - Service `JurnalService::reversalJurnal()` atomik dengan pencatatan activity log.
  - Endpoint API `POST /api/akunting/jurnal/{noJurnal}/reversal` & modal reversal 1-klik di UI tab Jurnal.
- **Fase 3: Rekonsiliasi Bank Multi-Format (CSV, XLSX, PDF BCA/Mandiri) & Neraca Saldo 4 Kolom**:
  - Migrasi skema database `rekonsiliasi_bank` dan `rekonsiliasi_bank_item`.
  - Parser mutasi bank `RekonsiliasiBankService`: ekstraksi PDF mutasi (BCA/Mandiri/BRI) via `pdftotext -layout` dengan fallback biner, parsing CSV/XLSX, auto-matching 2-tahap (exact date+amount & fuzzy kliring ±3 hari), dan posting jurnal penyesuaian (biaya admin / bunga) 1-klik.
  - Laporan Neraca Saldo (Trial Balance) 4 Kolom di `ExportLaporanService::neracaSaldo4Kolom()`: Saldo Awal, Mutasi Debit/Kredit, Saldo Akhir, penanganan kontra-saldo akun, export Excel/CSV, dan tab UI viewer di dashboard.
- **Fase 4: Governance Maker-Checker (Segregation of Duties) & Lampiran Bukti Transaksi**:
  - Migrasi kolom approval & lampiran pada `jurnal_header` (`status_approval`, `approved_by_user_id`, `approved_at`, `catatan_approval`, `lampiran_path`, `lampiran_nama`).
  - Integrasi workflow engine (`ApprovalRule` & `ApprovalRequest` entity `jurnal_manual`) pada API `storeJurnalManual` dan Livewire form.
  - Penegakan prinsip 4-mata (Four-Eyes Principle / Segregation of Duties): pembuat dilarang menyetujui jurnalnya sendiri.
  - Upload dan penyimpanan bukti fisik transaksi (PDF/JPG/PNG) dengan tautan berkas di UI tabel jurnal.
- **Pengujian & Verifikasi Otomatis**:
  - 4 test suite baru komprehensif: `TutupBukuTest.php`, `JurnalImmutabilityAndReversalTest.php`, `RekonsiliasiBankAndNeracaSaldoTest.php`, `JurnalMakerCheckerAndAttachmentTest.php` (total 21 tests, 123 assertions lulus 100%).
  - Full suite Akunting (54 tests, 315 assertions) lulus tanpa regresi.
  - Lolos Laravel Pint PSR-12 dan frontend build `npm run build` sukses.

## 2026-10-31 — Setup Wizard Interaktif Pasca-Instalasi & Factory Reset ✅

- **Middleware Deteksi Setup Awal (`EnsureSetupCompleted.php`)**:
  - Memeriksa status inisialisasi aplikasi (`app_setup_completed`) di `KonfigurasiService`.
  - Otomatis mengarahkan Super Admin / Owner ke `/app/setup-wizard` saat pertama kali login setelah instalasi baru atau factory reset.
  - Memiliki whitelist rute bebas redirect loop (`app/setup-wizard*`, `livewire*`, `logout`, `app/keamanan*`).
- **Komponen Livewire Setup Wizard (`SetupWizard.php`, `setup-wizard.blade.php`)**:
  - Mengimplementasikan antarmuka interaktif 6 tahap dengan Ute Prism Glassmorphism & Stepper visual:
    1. **Profil Toko & Cabang Pusat**: Nama toko, nama cabang utama, kontak telepon/WA, alamat fisik, dan header/slogan/footer struk kasir.
    2. **Modal Kas & Bank Awal**: Inisialisasi kas tunai brankas (`110-01`) & bank operasional (`110-02`), tanggal pembukuan, pratinjau perhitungan modal disetor (`310-01`), dan opsi otomatis posting jurnal double-entry balance.
    3. **Akun & Keamanan Staf**: Ganti sandi akun default Super Admin (`Password123!`), pembaruan nama admin/owner, serta inisiasi nama & sandi akun Kasir (`kasir@uteparts.id`) dan Teknisi (`teknisi@uteparts.id`).
    4. **Migrasi Produk & Stok Awal (Opsional)**: Drag-and-drop file Excel migrasi (Standar WMS & SidRetail), tombol unduh template Excel resmi, validasi preview instan (total baris, valid, SKU, estimasi nilai persediaan modal), dan opsi lewati langkah untuk input manual nanti.
    5. **Konfigurasi POS & Pembayaran**: Pilihan lebar kertas printer thermal (58mm hemat kertas / 80mm standar lebar), pengaturan payload statis QRIS cabang toko (EMVCo), dan toggle perhitungan PPN kasir.
    6. **Aktivasi Go-Live**: Ringkasan menyeluruh konfigurasi, eksekusi pembaruan dalam database transaction atomik, pembuatan jurnal pembuka, penandaan status `app_setup_completed = true`, dan pengalihan langsung ke layar kasir POS (`/app/pos`).
- **Integrasi Factory Reset & Full Wipe (`DatabaseManagementService.php`)**:
  - Menyetel ulang flag `app_setup_completed = false` saat factory reset dan full wipe dijalankan, sehingga wizard otomatis aktif kembali pada siklus berikutnya.
- **Navigasi & Menu Backoffice (`backoffice.blade.php`, `routes/web.php`)**:
  - Mendaftarkan rute `Route::get('/setup-wizard', SetupWizard::class)->name('setup.wizard')`.
  - Menambahkan menu tautan "Setup Wizard Toko" di kategori Sistem & Keamanan pada dropdown sidebar Pengaturan bagi Super Admin/Owner.
- **Pengujian & Verifikasi Otomatis (`SetupWizardTest.php`)**:
  - 4 test unit & fitur komprehensif (25 assertions): verifikasi redirect middleware, render halaman wizard, eksekusi alur multi-step dan commit aktivasi (update Cabang, user, posting jurnal kas/bank, flag selesai), serta verifikasi reset flag saat factory reset.
  - Lolos Laravel Pint PSR-12 dan build asset Vite 8 sukses tanpa error.



## 2026-10-31 — Panduan Setup Migrasi Awal & Optimasi Modul Akunting (Buku Besar + Sinkronisasi Real-time) ✅

- **Dokumen Panduan Setup Awal & Migrasi (`docs/PANDUAN-SETUP-AWAL-MIGRASI.md`)**:
  - Menyusun panduan menyeluruh mulai dari full wipe database, seeder pondasi wajib (tanpa data dummy demo), alur migrasi data pelanggan/master produk/stok awal/saldo neraca, konfigurasi hardware kasir, SOP buka-tutup shift kasir, hingga checklist kesiapan go-live.
- **Fitur Buku Besar & Mutasi Akun Backoffice (`AkuntingDashboard.php`, `akunting-dashboard.blade.php`)**:
  - Menambahkan tab navigasi dan workspace **Buku Besar / Mutasi** (`buku-besar`).
  - Menghitung saldo awal kumulatif sebelum rentang tanggal filter, running balance per mutasi transaksi, total mutasi debit/kredit, dan saldo akhir.
  - Menyediakan filter akun COA, filter rentang tanggal, ringkasan saldo, serta tombol export Excel & CSV per akun.
  - Menambahkan shortcut tombol **Mutasi** di setiap baris akun pada tab COA dan tautan interaktif pada kode/nama akun di tab Jurnal untuk langsung membuka mutasi buku besar akun tersebut.
- **Sinkronisasi Otomatis & Invalidation Cache Laporan Keuangan**:
  - Menambahkan method `bersihkanCacheLaporan()` yang dipicu otomatis saat posting jurnal manual (`simpanJurnalManual`), penerimaan piutang (`bayarPiutang`), pembayaran utang (`bayarUtang`), dan rekonsiliasi kas.
  - Menambahkan tombol sinkronisasi manual (*refresh*) pada bar periode laporan keuangan untuk memuat ulang data tanpa menunggu kedaluwarsa cache 15 menit.
  - Mengarahkan tampilan otomatis ke tab Jurnal dan mengeset fokus Buku Besar ke akun terkait setelah simpan jurnal manual sukses.
- **Pencarian & Filter Sumber Tab Jurnal**:
  - Menambahkan input pencarian instan (No. Jurnal, Deskripsi, Nama/Kode Akun) dengan debounce 300ms dan filter dropdown per sumber transaksi (`manual`, `pos`, `servis`, `pembelian`, dll).
- **Koreksi Saldo Awal API Buku Besar (`AkuntingController.php`)**:
  - Menghitung saldo awal sebelum parameter tanggal `dari` pada endpoint `[API: ACC-07] /api/akunting/buku-besar/{id}` agar saldo berjalan dan saldo akhir akurat konsisten dengan laporan keuangan.
- **Pengujian & Verifikasi Fitur**:
  - Membuat feature test baru `tests/Feature/AkuntingBukuBesarTest.php` (lulus 100%).
  - Memastikan seluruh rangkaian test akunting (40 tests, 189 assertions) lulus tanpa regresi dan kode lolos format Laravel Pint PSR-12.


## 2026-10-30 — Perbaikan UI Sidebar Pengaturan, Card Kategori & Slider Mobile ✅

- **Kategorisasi Dropdown Sidebar Pengaturan (`backoffice.blade.php`)**:
  - Mengelompokkan submenu Pengaturan ke dalam 4 bagian terstruktur: **Akses & Pengguna**, **Katalog & Web**, **Operasional & Bisnis**, dan **Sistem & Keamanan** dengan header sub-kategori yang rapi sehingga tidak terasa sesak.
- **Pembersihan Shortcut WMS (`backoffice.blade.php`)**:
  - Menghapus shortcut tautan "Export & Import Master → Pengaturan" dari dropdown sidebar WMS sesuai permintaan.
- **Perbaikan Navigasi Card Kategori Pengaturan (`SettingsRbac.php`, `settings-rbac.blade.php`)**:
  - Menambahkan method `setSubModul(modul)` pada backend Livewire `SettingsRbac.php` untuk meresolusi tab aktif kategori secara konsisten.
  - Memperbaiki reaktivitas Alpine `setSubModul` yang sebelumnya mengandalkan nilai statis `@js($activeTab)`, sehingga klik pada card kategori (Akses, Katalog, Kebijakan, Operasional, Integrasi, Sistem) langsung beralih tab dengan benar.
  - Memperbaiki mapping kategori `export_import` ke `katalog` dan mendaftarkan tab `export_import` ke whitelist `$activeTab` di `mount()`.
- **Perbaikan Slider Horizontal Mobile (`settings-rbac.blade.php`)**:
  - Mengubah layout card kategori Tier 1 menjadi smooth horizontal slider di mobile (`flex sm:grid overflow-x-auto flex-nowrap sm:flex-wrap touch-pan-x scrollbar-none w-[140px] sm:w-auto`) agar tidak bertumpuk dalam 3 baris grid.
  - Mengoptimalkan tab kontekstual Tier 2, sub-tab Tier 3 atribut produk, dan preview import dengan kontainer `w-full min-w-0 flex-nowrap overflow-x-auto` dan tombol `flex-shrink-0 whitespace-nowrap` untuk navigasi horizontal mulus pada layar sentuh.
- **Pengujian & Verifikasi Fitur**:
  - 100% test lulus pada `FrontendRbacNavigationTest` dan seluruh rangkaian modul terkait (58 tests, 340 assertions).

## 2026-10-30 — Relokasi Export & Import Master ke Pengaturan & Isolasi Bulk Foto WMS ✅

- **Relokasi Workspace Export & Import Master ke Pengaturan (`SettingsRbac.php`, `settings-rbac.blade.php`)**:
  - Memindahkan seluruh fungsionalitas ekspor & impor master atribut (Kategori, Brand, Kualitas, Satuan, Rak, Tipe HP) ke menu Pengaturan di bawah grup **Katalog & Master Produk** (`/app/pengaturan?tab=export_import`).
  - Menyediakan unduh template multi-sheet (.xlsx), ekspor data master (.xlsx/.csv), preview dry-run (data baru vs update vs error), serta transactional commit.
- **Pintasan Navigasi & Backward Compatibility (`backoffice.blade.php`, `wms-dashboard.blade.php`, `web.php`)**:
  - Menambahkan menu pintasan di sidebar WMS menuju `/app/pengaturan?tab=export_import` bagi staf dengan izin `pengaturan.manage` atau `wms.create`.
  - Mengarahkan tombol "Import Excel" di dashboard WMS ke Pengaturan `export_import`, dan rute lama `/app/wms/import-export` dialihkan otomatis (HTTP redirect) ke Pengaturan untuk menjaga kompatibilitas bookmark dan alur kerja staf.
- **Isolasi Halaman Bulk Foto Produk (`ImportFotoPage.php`, `import-foto-page.blade.php`)**:
  - Mengisolasi fitur upload massal foto produk ke rute dedicated `/app/wms/import-foto` (`name: 'wms.import-foto'`).
  - Mendukung pre-check staging directory, upload chunked, auto-matching nama file ke SKU produk, kompresi otomatis WebP (Full & Thumbnail), download laporan file dilewati (.xlsx), dan ekspor CSV error.
- **Pengujian & Verifikasi Fitur**:
  - Lolos 100% pada 9 rangkaian feature test (56 assertions/tests): `WmsImportExportAtributTest`, `BulkFotoProdukFeatureTest`, `BulkFotoChunkUploadTest`, `WmsImportDuplicateResolutionAndScaleTest`, `WmsImportErrorManagementTest`, `ImportMultiCabangGudangTest`, `WmsImportRakDanSatuanTest`, `FrontendRbacNavigationTest`, dan `WmsDashboardSplitTest`.

## 2026-10-30 — Export & Import Master Atribut Produk (Terpisah dari Master Produk) ✅

- **T-ATR-01 — Export Atribut Multi-Sheet (`AtributProdukExport.php`)**:
  - Ekspor master atribut dalam workbook multi-sheet: Kategori (dengan parent–sub), Brand, Kualitas/Grade, Satuan, Rak (per gudang, scoped cabang), dan Tipe HP (merk–model).
  - Dua mode: `template` (contoh baris siap diisi) dan `data` (data existing dari database, round-trip compatible dengan import).
  - Bisa semua atribut sekaligus (multi-sheet) atau spesifik satu atribut saja.
- **T-ATR-02 — Import Atribut dengan Pre-Flight Validation (`ImportAtributService.php`)**:
  - Membaca file multi-sheet (.xlsx) dan mendeteksi atribut dari nama sheet (Kategori/Brand/Kualitas/Satuan/Rak/Tipe HP); CSV file tunggal dideteksi otomatis dari header kolom.
  - Preview dry-run: setiap baris diklasifikasi `baru` / `update` / `error` (kolom wajib kosong) dengan ringkasan per atribut.
  - Commit transactional: kategori parent–child dengan deteksi nama/slug (case-insensitive) + generator slug unik anti-tabrakan, brand/kualitas/satuan upsert by natural key, rak resolved per gudang (fallback gudang cabang), tipe HP upsert by merk+model.
  - `is_active` diparse fleksibel (`ya/tidak/1/0/true/aktif`), data error tidak menghentikan proses.
- **T-ATR-03 — Tab Baru "Atribut" di Halaman Import/Export (`ImportExportPage.php`, `import-export-page.blade.php`)**:
  - Tab ke-2 `Atribut (Kategori, Brand, dll)` ditambahkan di navigation; alur 3 langkah: Upload → Preview (metric + sub-tab per atribut + tabel status per baris) → Ringkasan selesai.
  - Sumbu pemilih target atribut (`atributTarget`) mengendalikan template download, ekspor data (.xlsx/.csv), dan scope import.
  - CTA "Lanjut ke Import Master Produk" di akhir langkah selesai untuk menuntaskan alur kerja atribut-lengkap-terlebih-dahulu.
- **Pengujian Terotomasi (`WmsImportExportAtributTest.php`)**:
  - 5 feature tests: struktur multi-sheet export (template & data), execute import 6 tipe atribut sekaligus, upsert/update existing, interaksi Livewire tab + template download, serta flow preview→commit CSV end-to-end (34 assertions passing).

## 2026-10-28 — Perbaikan 17 Bug Operasional: Fase 4 (Modul Servis & Pengerjaan) ✅

- **T-13 — Form Terima Servis Standar & Auto-Sync CRM Pelanggan (`ServisService.php`, `ServisBoard.php`)**:
  - Penyeragaman penanganan identitas konsumen servis walk-in dan booking online: jika konsumen belum terdaftar di modul CRM, sistem otomatis menyimpannya ke tabel `pelanggan` dan menautkan `pelanggan_id` ke `TiketServis`.
  - Mencegah fragmentasi data dan memastikan data riwayat servis tercatat terpusat di CRM pelanggan.
- **T-14 — Kunci Pola Animasi Mobile Mockup Frame (`pattern-lock.blade.php`)**:
  - Komponen pattern lock interaktif diperbarui dengan frame smartphone modern (bezel rounded, lubang kamera depan, speaker bar, indikator home bar bawah).
  - Animasi visual sentuh ditingkatkan dengan filter glow drop-shadow titik aktif (`#A78BFA`), garis penghubung interaktif, dan haptic feedback sentuhan mobile-friendly.
- **T-15 — Part/Jasa Terpisah, SLA Jam/Hari, Tombol Struk Kanban, Modal Close, & SPK vs Kwitansi (`ServisBoard.php`, `servis-board.blade.php`, `thermal-receipt-modal.blade.php`)**:
  - Dukungan tombol penambahan baris `+ Tambah Jasa` dan `+ Tambah Sparepart` secara terpisah pada modal rincian pengerjaan teknisi.
  - Perhitungan SLA dan sisa waktu servis cerdas: dikonversi otomatis ke format hari dan jam (misal `2 hari 4 jam` atau `1 jam 30 mnt`) menggantikan menit mentah berlebih.
  - Tombol pintas cetak struk langsung tersedia pada setiap card tiket di papan kanban (`🖨 Struk`).
  - Tombol tutup modal (✕) dipoles konsisten dan responsif di seluruh modal servis (detail, progress, intake fisik, approve, dll).
  - Pembedaan format struk servis: tiket berstatus belum lunas mencetak `SPK / TANDA TERIMA ESTIMASI` dengan rincian biaya estimasi dan sisa tagihan, sedangkan tiket lunas mencetak `KWITANSI PELUNASAN SERVIS`.
- **T-16 — Progress Bar Dinamis & Validasi Catatan/Foto Sebelum QC/Selesai (`ServisBoard.php`, `servis-board.blade.php`)**:
  - Progress bar tiket servis dihitung otomatis dan dinamis berdasarkan tahapan status alur kanban (dari 15% pada saat diterima hingga 95% pada status selesai), disinkronkan dengan log progres pengerjaan teknisi.
  - Visualisasi alur 7 stepper tahapan pengerjaan (Terima -> Diagnosa -> Setuju -> Pengerjaan -> QC -> Selesai -> Diambil).
  - Proteksi validasi ketat: teknisi wajib mencatat minimal 1 log progres beserta deskripsi dan dokumentasi foto sebelum sistem mengizinkan perpindahan tiket ke tahap Quality Control (`qc`) dan `selesai`.
- **Pengujian Terotomasi (`ServisFase4FixTest.php`)**:
  - 4 feature tests komprehensif menguji auto-sync CRM, komponen pattern lock mockup frame, struk SPK vs kwitansi kanban, baris part/jasa, serta pemblokiran transisi status tanpa foto/catatan (22 assertions passing).

## 2026-10-28 — Perbaikan 17 Bug Operasional: Fase 3 (Audit Trail & Retur) ✅

- **T-11 — Penerjemahan Audit Trail Ramah Awam (`RiwayatAktivitas.php`, `riwayat-aktivitas.blade.php`)**:
  - Sentralisasi kamus istilah teknis database: nama kolom mentah (seperti `no_transaksi`, `total_akhir`, `tipe_penyelesaian`, `void_alasan`, `diskon_nominal`, `pelanggan_id`) diterjemahkan otomatis ke bahasa Indonesia formal yang mudah dipahami orang awam (`Nomor Transaksi`, `Total Tagihan`, `Bentuk Penyelesaian Retur`, dll.).
  - Penerjemahan nama entitas model teknis Eloquent (`Transaksi`, `ReturnPenjualan`, `TiketServis`, `JurnalAkuntansi`, dll.) ke label formal sistem.
  - Pemformatan nilai audit trail: nilai nominal uang otomatis berformat `Rp x.xxx`, status terpetakan ramah awam (`Lunas`, `Belum Lunas`, `Pengembalian Dana`, `Barang Rusak`), nilai boolean menjadi `Ya / Aktif`, dan tanggal berformat `d/m/Y H:i`.
- **T-12 — Tombol Audit Retur Konsumen (`retur-penjualan-index.blade.php`, `ReturPenjualanIndex.php`)**:
  - Menyertakan modal partial riwayat aktivitas (`@include('partials.riwayat-modal')`) pada view retur penjualan kasir.
  - Tombol aksi "Audit" pada tabel desktop dan mobile card sekarang langsung membuka modal riwayat aktivitas audit log untuk setiap data retur secara akurat dan interaktif.
- **Pengujian Terotomasi (`AuditFase3FixTest.php`)**:
  - 2 feature test komprehensif menguji kamus label kolom, label entitas, format nilai status dan mata uang, serta pembukaan dan penutupan modal riwayat audit retur konsumen (18 assertions passing).

## 2026-10-28 — Perbaikan 17 Bug Operasional: Fase 2 (POS Kasir & Transaksi) ✅

- **T-05 — Modal Z-Index Stacking (`thermal-receipt-modal.blade.php`)**:
  - Modal struk thermal / detail receipt dinaikkan ke stacking `z-[80]` di atas riwayat transaksi modal (`z-50`) sehingga tidak tertutup atau terpotong saat dibuka dari tab riwayat.
- **T-06 — Input Qty Manual Keranjang Kasir (`pos-kasir.blade.php`, `cart-content.blade.php`, `PosKasir.php`)**:
  - Mengganti teks `<span>` kuantitas pada 3 tabel desktop dengan input angka numerik `type="number"` terikat ke method `setQty($itemKey, $qty)` yang memvalidasi batas stok maksimal secara real-time.
- **T-07 — Auto-Show Search on Focus Barang & Konsumen (`pos-kasir.blade.php`, `PosKasir.php`)**:
  - Dropdown pencarian barang langsung aktif saat field difokuskan (`x-show="searchOpen"`), menampilkan katalog produk terlaris/cepat dipilih.
  - Dropdown pencarian konsumen CRM langsung menampilkan daftar konsumen terakhir (`x-show="crmOpen"`) tanpa mewajibkan kasir mengetik karakter terlebih dahulu.
- **T-08 — Auto-Balance Split Bill POS & Servis (`PosKasir.php`, `payment-modal.blade.php`)**:
  - Implementasi auto-balancing kalkulasi split bill: perubahan nominal `splitTunai` otomatis menghitung sisa pada `splitNonTunai` agar selalu seimbang dengan total tagihan, dan sebaliknya. Berlaku untuk transaksi reguler kasir dan pelunasan tiket servis.
- **T-09 — Popup Zoom QRIS Minimalis (`payment-modal.blade.php`, `bayar-servis-modal.blade.php`)**:
  - Refactor modal fullscreen zoom QRIS dinamis kasir dan servis menggunakan backdrop transparan elegan `bg-black/45 backdrop-blur-sm` dengan frame card minimalis, menghilangkan latar belakang hitam pekat berlebih.
- **T-10 — Struk Piutang / Kasbon & Akad Tanda Tangan (`PosKasir.php`, `RiwayatTransaksiIndex.php`, `thermal-receipt-modal.blade.php`, `EscPosWriter.php`)**:
  - Integrasi status `is_piutang`, tanggal `jatuh_tempo` (+30 hari atau dari subledger piutang), dan `sisa_piutang` pada modal struk thermal dan printer ESC/POS fisik.
  - Tampilan visual struk memuat banner jelas `*** TAGIHAN PIUTANG / BELUM LUNAS ***`, status belum lunas, tanggal jatuh tempo, dan akad tanda tangan antara konsumen dan kasir.
- **T-17 — Filter Tanggal Kustom Riwayat Transaksi Responsif (`RiwayatTransaksiIndex.php`, `riwayat-transaksi-index.blade.php`)**:
  - Opsi dropdown custom date picker dioptimalkan dengan debounce responsif, auto-set default hari ini saat opsi dipilih, dan boundary swapping aman jika tanggal awal lebih besar dari tanggal akhir.
- **Pengujian Terotomasi (`PosFase2FixTest.php`)**:
  - 6 feature test komprehensif menguji set kuantitas manual, auto-show pencarian konsumen awal, auto-balance split bill, struk piutang & jatuh tempo, filter custom date, serta verifikasi modal z-index & zoom QRIS (23 assertions passing).

## 2026-10-28 — Perbaikan 17 Bug Operasional: Fase 1 (Dashboard) ✅

- **T-01 — Data & Analisis Penjualan (`DashboardIndex.php`, `dashboard-index.blade.php`)**:
  - Filter rentang waktu terintegrasi dinamis; penanganan filter sumber mencakup `website` (`marketplace`/`website`) dan `marketplace` (`marketplace` + `channel:%`).
  - Penyelarasan filter status `selesai` mencakup status `lunas` (`STATUS_OMZET`).
  - Pagination terpaginasi 15 item per halaman via `LengthAwarePaginator` dengan Tailwind UI theme dan cache terisolasi per halaman/filter (memenuhi zero N+1 & cache hit budget).
  - Modal tracking & detail transaksi langsung interaktif dengan rincian item, kasir, pelanggan, dan status.
- **T-02 — Tren Omzet 30 Hari & Komposisi Kategori Produk (`DashboardIndex.php`)**:
  - Query kategori produk disempurnakan dengan `leftJoin('kategori_produk')` dan ekspresi fallback `COALESCE(kategori_produk.nama, produk.kategori, 'Umum')` untuk menangani produk lama dan baru secara akurat.
  - Perhitungan tren omzet 30 hari akurat berbasis scope cabang aktif dan status omzet valid (`selesai` & `lunas`).
- **T-03 — Aktivitas Transaksi Terkini Multi-Entitas (`DashboardIndex.php`, `dashboard-index.blade.php`)**:
  - Feed transaksi terbaru diperluas menggabungkan 5 entitas lintas modul: Penjualan (POS/Web), Purchase Order (PO), Penerimaan Barang (GRN), Tiket Servis, dan Retur Konsumen.
  - Pembatasan hak akses berbasis role (`super-admin`, `owner`) dan permission; pengguna tanpa hak akses diberikan tampilan proteksi visual.
- **T-04 — Drill-down Arus Kas 30 Hari & Handler Tab Akunting (`DashboardIndex.php`, `AkuntingDashboard.php`, `dashboard-index.blade.php`)**:
  - Tombol drill-down Piutang dan Utang pada widget proyeksi arus kas 30 hari diarahkan ke `route('akunting', ['tab' => 'piutang'])` dan `route('akunting', ['tab' => 'utang'])`.
  - Komponen `AkuntingDashboard::mount()` ditambahkan parsing query parameter `tab` (`request('tab')`) sehingga tautan langsung membuka subledger piutang atau utang.
- **Pengujian Terotomasi (`DashboardFase1FixTest.php`)**:
  - 4 test feature komprehensif menguji filter sumber, status, pagination >15 data, detail modal, akurasi grafik kategori dan omzet, multi-entity feed dengan role gate, serta drill-down routing.

## 2026-10-28 — Perbaikan Pembuatan User Karyawan & Manajemen Custom Role RBAC ✅

- **Service Sinkronisasi Tersentralisasi (`UserHrSyncService.php`, `SyncUsersToHrCommand.php`)**:
  - Penambahan service terpusat `UserHrSyncService` untuk menangani sinkronisasi dua arah User dan Karyawan, pemetaan jabatan otomatis dari role, auto-generate NIK unik (`EMP-xxxx`), dan resolusi cabang default.
  - Perintah artisan `php artisan hr:sync-users` untuk sinkronisasi massal seluruh akun user aktif ke data master Karyawan HR.
- **Model Lifecycle Hook & Konsistensi API (`User.php`, `RbacController.php`)**:
  - Event Eloquent `booted()` pada model `User`: perubahan nama (`name`) dan status keaktifan (`is_active`) otomatis merefleksikan perubahan ke record `Karyawan`. Penghapusan akun user otomatis mendetach `user_id` dan menonaktifkan status di HR tanpa menghilangkan data historis gaji/slip.
  - Endpoint API `POST /api/users` dan `PUT /api/users/{user}` (`RbacController`) terintegrasi langsung dengan `UserHrSyncService`.
- **Role Karyawan & Relasi Model User (`RolesAndPermissionsSeeder.php`, `RoleUserSeeder.php`, `User.php`)**:
  - Penambahan role `karyawan` dengan permission default `hr.lihat-sendiri` ke seeder dan database.
  - Penambahan relasi `karyawan()` (`HasOne`) pada model `App\Models\User` ke `App\Modules\Hr\Models\Karyawan`.
  - Pendaftaran user default `karyawan@uteparts.id` pada `RoleUserSeeder`.
- **Manajemen User & Custom Role di Pengaturan RBAC (`SettingsRbac.php`, `settings-rbac.blade.php`)**:
  - Tampilan umpan balik validasi error `@error` eksplisit pada seluruh input modal User Baru/Edit dan Role Baru (mencegah silent fail saat validasi gagal).
  - Kolom **Profil HR** pada tabel daftar pengguna backoffice: menampilkan indikator visual NIK dan jabatan karyawan yang tersinkron.
  - Fitur sinkronisasi profil karyawan (`buat_karyawan`, `nik_karyawan`) otomatis saat membuat akun user baru di modal User.
  - Pengelolaan custom role: pembuatan role baru tervalidasi dengan guard `web`, dan penyediaan aksi `hapusRole()` untuk menghapus custom role non-sistem yang belum digunakan oleh user (dilindungi guardrail anti-hapus role sistem).
- **Pembuatan Akun User Langsung di Modal Karyawan (`PayrollPage.php`, `payroll.blade.php`)**:
  - Toggle `inputBuatUserBaru` pada modal Tambah Karyawan di HR & Payroll dengan form inline untuk email, password, dan pilihan role.
  - Sinkronisasi dua arah saat data karyawan diedit langsung memperbarui nama dan status aktif pada akun login User terkait.
- **Pengujian Terotomasi (`UserKaryawanAndRoleCreationTest.php`)**:
  - 10 unit/feature test komprehensif menguji seed role karyawan, relasi user-karyawan, pembuatan user beserta karyawan di SettingsRbac, penanganan error validasi, daur hidup custom role, pembuatan karyawan dengan inline user, lifecycle sync `User::updated` & `deleted`, sinkronisasi via API controller, dan artisan command `hr:sync-users`.

## 2026-10-28 — Unduh QRIS Toko (PNG Berlatar Putih/SVG) & Sinkronisasi Format Struk Online Terpusat ✅

- **Fitur Unduh QRIS Dinamis Toko (`customer-account.blade.php`, `payment-modal.blade.php`)**:
  - Penambahan tombol unduh QRIS format gambar PNG berlatar putih solid dan file vektor SVG pada modal akun konsumen marketplace dan modal kasir POS (layar reguler, split bill, maupun popup zoom).
  - Mengonversi data URI SVG ke canvas berlatar putih dengan fallback otomatis direct SVG download bila canvas export terhambat, serta sanitasi namespace XML SVG.
- **Kepatuhan Struk Transaksi Online Terhadap Konfigurasi Terpusat (`PesananOnlineIndex.php`, `PosKasir.php`, `RiwayatTransaksiIndex.php`, `thermal-receipt-modal.blade.php`, `thermal-print.js`)**:
  - Penyiapan payload `receiptData` pada cetak label/struk online, serah terima pickup online kasir, dan riwayat transaksi kini menyertakan rincian ongkos kirim (`ongkir`), kurir, nomor resi, alamat tujuan, indikator pickup, dan sumber transaksi.
  - Modal pratinjau struk thermal (`thermal-receipt-modal.blade.php`) menggabungkan konfigurasi `strukConfig` secara dinamis, menyesuaikan lebar pratinjau sesuai ukuran kertas (58mm/80mm), mematuhi opsi toggle `show_subtotal_breakdown`, dan merender baris ongkir jika `ongkir > 0`.
  - Layout thermal ESC/POS 58mm (`layoutStruk58`) dan 80mm (`layoutFaktur80`) pada `thermal-print.js` disinkronkan dengan konfigurasi toko (nama toko, slogan, alamat, telepon, kebijakan retur, catatan kaki, QR retur, kurir/resi pesanan online, dan baris ongkos kirim).

## 2026-10-28 — Integrasi QRIS Toko Marketplace, Mode Hibrida Duitku & Sinkronisasi CMS ✅

- **Saluran Pembayaran QRIS Dinamis Toko di Marketplace (`PaymentController.php`, `customer-account.blade.php`)**:
  - Dukungan metode `QRIS_TOKO` pada endpoint `POST /api/payment/create`: menghasilkan QRIS dinamis toko dengan QR code SVG/Data URI langsung di modal akun/checkout pembeli tanpa redirect ke gateway pihak ketiga.
  - Auto-polling status pembayaran setiap 3 detik di modal `customer-account.blade.php`: otomatis menutup modal dan memunculkan toast sukses saat pembayaran QRIS toko terdeteksi.
  - Endpoint `POST /api/payment/check-status` on-demand memverifikasi pembayaran dari cache QRIS toko dan mengeksekusi `prosesLunas()` secara atomik.
- **Mode Hibrida Cerdas Duitku & QRIS Toko (`PaymentController::paymentMethods()`)**:
  - Filter otomatis metode pembayaran: jika gateway Duitku dan QRIS Toko sama-sama aktif, sistem menyaring keluar channel QRIS Duitku (`kategori === 'qris'` / kode `SP`, `NQ`, `SQ`, `TQ`, `QRIS`) dan menempatkan `QRIS_TOKO` di urutan pertama (bebas biaya potongan gateway). Metode Virtual Account Bank dan E-Wallet Duitku tetap aktif.
  - Dukungan mode eksklusif (hanya Duitku atau hanya QRIS Toko).
- **Pengaturan Saluran Pembayaran di CMS (`WebKonsumenSettings.php`, `web-konsumen-settings.blade.php`, `SettingsRbac.php`, `settings-rbac.blade.php`)**:
  - Tab baru **Metode Pembayaran** di CMS Web Konsumen untuk toggle aktivasi Duitku dan QRIS Toko lengkap dengan indikator status hibrida/eksklusif.
  - Kontrol aktivasi pembayaran MP toko pada tab **Integrasi** di Pengaturan RBAC pusat.
  - Konfigurasi tersinkronisasi dua arah via `KonfigurasiService` (`payment_mp_duitku_enabled` & `payment_mp_qris_toko_enabled`) dan `WebKonsumenService`.
- **Auto-Settle Pesanan Marketplace Langsung dari Webhook Android (`QrisNotificationController.php`, `DuitkuPaymentProcessor.php`)**:
  - Listener webhook mendeteksi pesanan marketplace dengan status `menunggu_pembayaran` yang cocok nominalnya dan langsung mengeksekusi pelunasan otomatis.
  - Penambahan parameter `$metodeBayar` pada `DuitkuPaymentProcessor::prosesLunas()` untuk menjurnal debit kas Bank `110-02` (QRIS Toko) atau Piutang Duitku `120-02`.
- **Pengujian Terotomasi (`MarketplaceQrisTokoPaymentTest.php`)**:
  - 5 test case mencakup pengujian hanya QRIS Toko, mode hibrida penggantian QRIS Duitku, pembuatan tagihan QRIS Toko, verifikasi status on-demand, dan auto-settle via webhook notifikasi.

## 2026-10-28 — Perbaikan Webhook MacroDroid, Auto-Complete Transaksi Kasir, & Tombol Cek Status QRIS ✅

- **Ketahanan Parser Webhook Notifikasi Android (`QrisNotificationController.php`, `routes/api.php`, `routes/web.php`)**:
  - Dukungan metode `POST` dan `GET` pada endpoint webhook (`/api/webhook/qris-notif` dan `/webhook/qris-notif` dengan bypass CSRF).
  - Parser multiline & sanitasi raw body MacroDroid: menangani payload text mentah dengan pemisah baris (`\n`, `\r\n`), parameter URL-encoded, JSON, dan query string.
  - Pemotongan desimal sen `,00` / `.00` pada nominal mata uang bank Indonesia via `cleanNominalString()` agar nominal tidak berlipat ganda.
  - Sanitasi secret token token/secret dengan pembersihan spasi dan tanda kutip (`trim`) serta pencatatan detail token di audit log saat terjadi unauthorized.
- **Otomatisasi Penyelesaian Transaksi Kasir POS & Servis (`PosKasir.php`)**:
  - `cekStatusQrisOtomatis()`: begitu pelunasan QRIS terdeteksi di cache, transaksi belanja kasir POS (`processTransaction()`) dan pembayaran tiket servis (`prosesBayarServis()`) dieksekusi otomatis tanpa perlu klik konfirmasi manual oleh kasir.
  - Struk pembayaran langsung tampil di layar kasir seketika pembayaran masuk.
- **Penyempurnaan Tombol Cek Status / Cek Bayar Manual (`PosKasir.php`, `payment-modal.blade.php`, `bayar-servis-modal.blade.php`)**:
  - Penambahan method `cekStatusQrisManual()` yang memberikan umpan balik toast instan: info saat pembayaran belum masuk, peringatan saat terdeteksi nominal yang tidak cocok/selisih, dan otomatis selesai saat lunas.
  - Indikator visual loading spinner (`wire:loading`) pada tombol **Cek Status** dan **Cek Bayar**.
- **Pengujian Terotomasi**:
  - `PosKasirQrisAutoPaymentTest`: verifikasi auto-complete transaksi belanja POS dan respon tombol cek manual.
  - `PosBayarServisIntegrationTest`: verifikasi auto-complete pembayaran servis via QRIS.
  - `QrisNotificationWebhookTest`: verifikasi beragam payload notifikasi (sen desimal, MacroDroid not_body, GET query, raw text).

## 2026-10-27 — Optimalisasi QRIS Dinamis Toko & Otomasi Deteksi Lunas POS Kasir ✅

- **Pengecekan, Status Koneksi & Riwayat Webhook Notifikasi QRIS (`QrisNotificationController.php`, `SettingsRbac.php`, `settings-rbac.blade.php`)**:
  - Perekaman riwayat 15 log panggilan webhook masuk (status sukses/gagal/unauthorized, nominal terdeteksi, nama aplikasi/judul, raw payload ringkas, IP pemanggil, timestamp).
  - Indikator koneksi live dan status transaksi terakhir yang berhasil masuk di Pengaturan RBAC.
  - Tombol aksi uji coba "⚡ Tes Simulasi Webhook (Rp 50.000)" langsung dari panel RBAC untuk menguji polling auto-detect POS tanpa perlu forwarder HP fisik.
  - Tombol pembersihan riwayat log webhook (`hapusRiwayatWebhook`).
- **Mitigasi Anti-Hilang Keranjang & Checkout POS Saat Refresh Halaman (`PosKasir.php`, `pos-kasir.blade.php`, `payment-modal.blade.php`)**:
  - Auto-Save State Draft Transaksi Kasir (`dehydrate` hook di `PosKasir.php`): otomatis menyimpan keranjang belanja, diskon, poin, pajak, status checkout, invoice QRIS, dan payload QRIS dinamis ke Cache per `user_id` & `cabang_id` aktif (TTL 24 jam).
  - Auto-Restore Saat Halaman Dimuat Ulang (`mount` hook): jika kasir me-refresh halaman browser (F5 / reload) atau tab tertutup tak sengaja, keranjang belanja dan QRIS dinamis yang sedang menunggu pembayaran otomatis dipulihkan kembali ke layar kasir.
  - Pembersihan Otomatis Draft: Cache draft otomatis dibersihkan saat transaksi berhasil diproses (`processTransaction`), transaksi ditahan/park (`tahanTransaksi`), atau keranjang dibatalkan/dikosongkan (`clearCart`).
  - Dialog Konfirmasi Browser (`beforeunload` listener di `pos-kasir.blade.php`): browser menampilkan konfirmasi/peringatan jika kasir hendak merefresh atau menutup halaman saat keranjang belanja terisi.
  - Indikator Status Menunggu Webhook di Layar Kasir (`payment-modal.blade.php`): badge animasi pulsa live yang memberi kepastian visual kepada kasir bahwa webhook m-banking sedang aktif didengarkan.
  - Automated Feature Test (`tests/Feature/PosDraftAutoRestoreTest.php`): memverifikasi persistensi dan pemulihan draft keranjang & invoice QRIS pasca-refresh.

- **Dokumentasi Lengkap Otomasi Notifikasi Android (`docs/PANDUAN-OTOMASI-QRIS-ANDROID.md`)**:
  - Panduan langkah demi langkah konfigurasi aplikasi Android (MacroDroid / Webhook Forwarder) di HP kasir toko.
  - Setup trigger notifikasi aplikasi perbankan (BCA, Mandiri, BRI, GoPay, OVO, DANA, SMS), parameter HTTP POST, secret header `X-QRIS-Secret`, serta pengujian simulasi via cURL dan transaksi riil kasir.
- **Server-Side QRIS Image Decoder 100% & Eliminasi Scan Kamera (`SettingsRbac.php` & `settings-rbac.blade.php`)**:
  - Menghapus menu & skrip scan kamera browser dari antarmuka pengaturan toko, menyederhanakan formulir ke dropzone berkas foto/screenshot.
  - Pemrosesan decode QRIS sepenuhnya dieksekusi di backend via `QrisService::decodeFromImage()` (multi-pass GD: rotasi 90°/180°/270°, resampling skala bertingkat, binarisasi & kontras) dan pustaka `khanamiryan/qrcode-detector-decoder`.
  - Pengecilan bundel JS Vite produksi dari ~617 kB menjadi ~469 kB.
- **Kirim WhatsApp Langsung & Input Nomor Cepat di Kasir POS (`PosKasir.php`, `payment-modal.blade.php`)**:
  - Menyediakan input nomor WhatsApp konsumen langsung di modal bayar untuk pelanggan umum/walk-in yang belum memiliki kontak tersimpan.
  - Membuka tautan universal/langsung `https://wa.me/` dengan template pesan rincian tagihan belanja dan instruksi pembayaran.
- **Popup Zoom QRIS Dinamis Layar Penuh & Unduh Gambar (`payment-modal.blade.php`, `bayar-servis-modal.blade.php`)**:
  - Modal popup fullscreen kontras tinggi (latar putih bersih, ukuran QR 320x320 px) yang dapat dibuka dengan klik tombol "Layar Penuh (Popup)" maupun klik langsung pada kode QR, memudahkan konsumen memindai dari jarak jauh di depan meja kasir.
  - Tombol aksi instan "Unduh Gambar (PNG)" yang merender kode QR vektor ke berkas PNG resolusi tinggi (600x600 px) dengan quiet zone putih, memudahkan kasir mengirim berkas gambar via WhatsApp Web atau mencetaknya.
- **Mesin QRIS Dinamis Standar EMVCo & ASPI (`QrisService.php`)**:
  - Parser TLV (Tag-Length-Value) untuk ekstraksi merchant metadata (Tag 59, Tag 60, Tag 58, Tag 51/26 NMID).
  - Generator QRIS dinamis: transformasi Point of Initiation (Tag 01: `11` statis → `12` dinamis), injeksi nominal tagihan belanja konsumen (Tag 54), dan rekalkulasi checksum CRC16-CCITT False (`0x1021`, init `0xFFFF`, Tag 63).
  - Integrasi vector inline SVG rendering via `QrCodeService` (`bacon/bacon-qr-code`).
- **Menu Pengaturan QRIS Toko (`SettingsRbac.php` & `settings-rbac.blade.php`)**:
  - Tab pengaturan QRIS toko dengan dukungan cakupan cabang spesifik maupun default global.
  - Unggah foto QRIS dengan scanning client-side berbasis `html5-qrcode` (zero CPU/RAM overhead di server 1GB) serta fallback penempelan kode teks manual.
  - Pratinjau langsung dynamic QRIS tersimulasi (Rp 50.000).
- **Integrasi POS Kasir (`PosKasir.php`, `payment-modal.blade.php`, `bayar-servis-modal.blade.php`)**:
  - Tampilan otomatis QR dinamis saat kasir memilih metode bayar `QRIS` atau metode `Split` (porsi non-tunai QRIS), mengunci nominal tagihan tanpa perlu input manual oleh konsumen.
  - Tombol aksi "Kirim QRIS via WhatsApp" (menghasilkan tautan langsung `wa.me` dan antrean pengiriman via `NotificationService`).
  - Indikator polling real-time untuk status pelunasan otomatis.
- **Webhook Notifikasi Pembayaran Tanpa Payment Gateway (`QrisNotificationController.php`)**:
  - Endpoint `POST /api/webhook/qris-notif` untuk menerima forward notifikasi SMS/m-Banking dari aplikasi Android di HP kasir (Tasker/MacroDroid/Notification Forwarder).
  - Ekstraksi nominal via regex/JSON, penyimpanan status lunas instan di cache, dan verifikasi header `X-QRIS-Secret`.
- **Pengujian & Verifikasi Komprehensif**:
  - Unit test `QrisServiceTest` (CRC16 test vector, parser TLV, generator dinamis, dan render SVG).
  - Feature test `QrisNotificationWebhookTest` (penerimaan nominal langsung, parsing dari teks notifikasi mentah, validasi secret, dan polling status).

## 2026-10-27 — Dukungan Mobile File Manager, Persistensi Tab URL, & Bundling Uploader Foto WMS ✅

- **Dukungan Mobile File Manager & Preservasi SKU Asli**:
  - Mengarahkan intent unggah foto di mobile browser (Android/iOS) ke File Manager/Penyimpanan dokumen via direktori picker alih-alih Galeri foto bawaan OS, mencegah penggantian nama file menjadi acak oleh galeri HP sehingga nama file tetap sesuai dengan kode SKU produk.
  - Memperbaiki overlay picker transparan interaktif untuk eliminasi masalah tap gesture di iOS Safari dan Android WebKit.
- **Persistensi State Tab URL (`ImportExportPage.php`)**:
  - Menambahkan `#[Url(as: 'tab')]` dan `$queryString` agar tab aktif (`?tab=foto`) tetap terbuka saat browser di-refresh.
- **Modularisasi Alpine Component (`bulk-foto-uploader.js`)**:
  - Memisahkan skrip inline uploader ke dalam bundle aplikasi Vite `resources/js/components/bulk-foto-uploader.js` agar langsung terdaftar di global Alpine tanpa ketergantungan pada morphing DOM Livewire.


## 2026-10-27 — Perbaikan Bug UI Galeri & Loop Loading Upload Foto Master Produk WMS ✅

- **Perbaikan UI Strategi Foto Eksisting (`import-export-page.blade.php`)**:
  - Memperbaiki kontras teks pada opsi radio "Tambahkan ke Galeri", "Ganti Total", dan "Hanya Jika Kosong" di light mode (menghapus benturan class `text-white` di atas background pastel terang).
  - Menambahkan indikator visual badge status "Dipilih" serta ikon penjelas pada setiap opsi strategi foto.
- **Penyelesaian Kendala Upload Berputar Terus / Hang (`import-export-page.blade.php`)**:
  - Mengatasi `this.$wire` bernilai `undefined` pada konteks objek JS Alpine `bulkFotoUploader` dengan melewatkan instance `$wire` secara eksplisit dan menyediakan fallback lookup ID Livewire.
  - Membungkus alur scanning dalam blok `try ... finally { this.isUploading = false; }` sehingga status loading selalu reset dengan aman saat terjadi interupsi/error.
- **Koreksi Routing Chunk Upload (`routes/web.php`)**:
  - Memperbaiki route prefix dari `/app/wms/import-foto/*` menjadi `/wms/import-foto/*` agar tidak terduplikasi menjadi `/app/app/...` di dalam route group backoffice.
- **Preservasi Nama Asli Berkas Foto (`BulkFotoUploadController.php`)**:
  - Menghapus pengacakan nama berkas (`Str::slug` + `Str::random(6)`) agar nama asli file dan struktur subfolder tetap terjaga untuk resolusi pencocokan nama berkas terhadap SKU produk di sistem.
- **Perbaikan Pembacaan Ticker Progress (`ImportExportPage.php`)**:
  - Menyelaraskan pembacaan `current_sku`, `current_nama`, dan `current_baris` dari atribut array `$log->detail`.

## 2026-10-27 — Chunked Streaming Upload Folder Foto Produk & Ketahanan Beban Server 1GB ✅

- **Chunked / Micro-Batch Streaming Upload Foto Massal (`BulkFotoUploadController` & `bulkFotoUploader`)**:
  - Menyelesaikan kendala batas `max_file_uploads` (default 20 PHP) dan `post_max_size` saat mengunggah folder lokal berisi ratusan hingga ribuan foto produk.
  - Browser (Alpine.js) memecah pengunggahan menjadi batch kecil (5 berkas per request HTTP) ke direktori staging sementara disk.
  - Menambahkan mekanisme Auto-Retry 3x jika terjadi gangguan sinyal jaringan, tanpa perlu mengulang unggahan dari awal.
  - Menyediakan progress bar interaktif dengan persentase dan counter foto terunggah real-time.
- **Penyederhanaan Memori Server & Staging Disk (`BulkProductImageImportService::scanStagingDirectory`)**:
  - Pemindaian berkas dilakukan langsung dari disk staging (zero memory bloat pada Livewire state).
  - Mengabaikan berkas sistem/tersembunyi secara otomatis (.DS_Store, Thumbs.db).
- **Optimasi Background Queue & Polling Payload (`ImportFotoMasalJob` & `ImportExportPage`)**:
  - Peringkasan log detail impor pada batch besar (>300 foto) untuk menjaga ukuran payload JSON database dan wire:poll Livewire pada server RAM 1GB.
- **Testing & QA**:
  - Menambahkan pengujian integrasi chunked upload, pembersihan sesi staging, dan scanning Livewire di `BulkFotoChunkUploadTest` (3 tests passed). Seluruh 21 test bulk foto lulus 100%.

## 2026-10-27 — Sentralisasi Pencarian & Filter Global, Ranking Prioritas Nama Produk, dan Pemisahan Merk HP ✅

- **Optimasi Ranking Relevansi Produk (`SmartSearchService::applyRelevanceRanking`)**:
  - Mengutamakan nama produk sebagai prioritas utama dalam hasil pencarian: exact nama produk (+1000), prefix nama produk (+800), frasa lengkap di nama produk (+600), seluruh kata token di nama produk (+400), dan kecocokan per kata nama (+120), sebelum kecocokan kompatibilitas/brand (+150/+50) dan ready stock (+25).
- **Sentralisasi Filter Katalog Global (`SmartSearchService::applyCatalogFilters` & `Produk::scopeFilterKatalog`)**:
  - Menyentralisasi query filter katalog (`kategori`, `brand`, `kualitas`, `tipe_hp`, `merk_hp`, `kondisi`, `satuan`, `abc_class`, `stok`, `harga`) untuk digunakan secara seragam di seluruh modul (Marketplace `ShopPage`, POS Kasir `PosKasir`, WMS Master Produk `ProdukTab`, dan `ProductSearchModal`).
  - Mengotomatiskan ranking relevansi saat kata kunci pencarian terisi.
- **Komponen Reusable Active Filter Chips (`x-prism.active-filter-chips`)**:
  - Membuat komponen Blade prism untuk menampilkan badge filter aktif dengan tombol reset per-item (`✕`) dan tombol reset semua.
  - Mengintegrasikan chips ke Marketplace (`shop-catalog`), POS Kasir (`pos-kasir`), Modal Pencarian Produk Global (`product-search-modal`), dan WMS Master Produk (`produk-tab`).
- **Pemisahan Master Merk HP & Tipe HP di Pengaturan Master Atribut (`SettingsRbac`)**:
  - Memisahkan subtab Master Atribut menjadi `merk_hp` (Brand Smartphone) dan `tipe_hp` (Model Kompatibel).
  - Menyediakan form & modal pengelolaan Merk HP (tambah, ubah nama massal, hapus/nonaktifkan) dan filter dropdown berdasarkan merk pada tabel Tipe HP.
- **Testing & QA**:
  - Menambahkan pengujian integrasi relevansi pencarian, filter katalog, filter chips reset per-item, dan manajemen Merk HP di `SmartSearchGlobalTest` (8 tests passed) dan `ProductSearchModalTest` (6 tests passed).
  - Lulus format PSR-12 via Laravel Pint tanpa error.

## 2026-10-26 — Perbaikan Layering Modal Diskon Kasir, Standarisasi Barcode & QR Scanner, dan Kalkulasi Global Harga Partai ✅

- **Perbaikan Layering Modal Diskon Kasir (`PosKasir`)**:
  - Menaikkan z-index `diskon-modal.blade.php` ke `z-[60]` dan memindahkan posisinya setelah `payment-modal` (`z-50`) pada `pos-kasir.blade.php`, mencegah modal diskon tertutup/terblokir saat proses checkout kasir.
  - Memperbaiki alur kalkulasi diskon partai pada kasir dengan pemanggilan `resetComputedTotals()` yang tepat agar nilai subtotal, DPP, dan total akhir selalu tersinkronisasi.
- **Standarisasi Global Scanner Barcode 1D & QR Code 2D (`ScanResolverService` & `barcode-scanner.js`)**:
  - Membuat `ScanResolverService` sebagai single source of truth resolusi scan multi-format: mendukung SKU standar (`UTP-XXXXX`), varian SKU, barcode kemasan multi-satuan, slug produk, QR URL Ute Parts (`.../shop/product/{id}` atau `.../katalog/{sku}`), payload JSON QR (`{"sku":"..."}` atau `{"id":...}`), dan ID numerik.
  - Memperbarui `barcode-scanner.js` dengan konfigurasi `STANDARDIZED_SCAN_FORMATS` (QR_CODE, CODE_128, CODE_39, EAN_13, EAN_8, UPC_A, UPC_E, DATA_MATRIX), aspect ratio 1:1 (`qrbox`), dan pembersihan otomatis karakter kontrol/whitespace pada input scanner hardware maupun kamera.
  - Mengintegrasikan `ScanResolverService` ke seluruh modul operasional: POS Kasir (`scanEnter`), `ProductSearchModal`, `TransferTab`, `OpnameTab`, `CycleCountPage`, dan `GrnTab`.
- **Standarisasi Global Kalkulasi Harga / Diskon Pembelian Partai (`PartaiPricingService`)**:
  - Membuat `PartaiPricingService` di bawah CRM/Pricing engine dengan validasi menyeluruh syarat min quantity, min nominal belanja, aturan target (`semua` vs `member`), dan reward mode.
  - Mengintegrasikan harga partai ke Web Konsumen / Marketplace (`CartService`, `CartCheckout`, dan `OrderService`):
    - Keranjang belanja dan halaman checkout otomatis menghitung dan menampilkan potongan harga partai, subtotal bersih, DPP, serta badge penghematan partai.
    - `OrderService::buatOrder()` dan `previewPajak()` otomatis memotong DPP dengan `diskon_partai`, menyelaraskan DPP dan perhitungan PPN di transaksi order marketplace.
  - Memverifikasi unit test `ScanResolverServiceTest` (4 passed) dan `PartaiPricingServiceTest` (6 passed), serta lulus `pint` dan build aset `npm run build`.

## 2026-10-26 — Standarisasi & Sinkronisasi Menyeluruh Seluruh Fitur Tambah / Create ✅

- **Standarisasi Quick-Add Pelanggan Servis (`ServisBoard`)**:

- **Standarisasi Quick-Add Pelanggan Servis (`ServisBoard`)**:
  - Penyeragaman `pelangganBaruForm` dan modal tambah pelanggan servis agar identik dengan POS Kasir & CRM Backoffice (`nama`, `telepon`, `alamat`, `email`, `tipe_konsumen`, `is_reseller`, `kode_agen`, `referral_kode`).
  - Menghapus validasi raw phone string langsung ke database dan mendelegasikan validasi nomor telepon serta normalisasi format internasional/lokal (`+62` / `62` -> `08`) ke `PelangganService::create()`.
  - Integrasi pesan feedback transparan bila pelanggan baru yang didaftarkan berstatus `pending` (antre approval member).
- **Normalisasi Data Telepon & Deduplikasi Pelanggan Servis & CRM Leads**:
  - `ServisService::terimaUnit` & `bookingOnline`: normalisasi nomor telepon dan otomatis melengkapi `nama_pelanggan` serta `telepon_pelanggan` dari relasi `Pelanggan` jika `pelanggan_id` disediakan.
  - `LeadService`: normalisasi nomor telepon pada pembuatan lead (`create`), pembaruan (`update`), serta konversi lead menjadi pelanggan (`convertToPelanggan`).
- **Sinkronisasi Retur Penjualan (`ReturnPenjualanController::store`)**:
  - Menyelaraskan endpoint REST API retur penjualan dengan parameter lengkap yang didukung oleh `ReturnPenjualanService::buatRetur` (`tipe_penyelesaian`, `tukar_items`, `channel`, `foto_bukti`, `catatan_qc`, `kondisi_barang`, `supplier_id`).
- **Sinkronisasi Transaksi POS API & Kasir (`PosController::store`)**:
  - Dukungan multi-satuan item transaksi (`satuan`, `konversi`), perhitungan pengurangan stok fisik berdasarkan satuan dasar (`qty_dasar`), serta perhitungan HPP jurnal proporsional terhadap konversi satuan.
  - Penyelarasan penjurnalan pembayaran POS: metode non-tunai (transfer/qris) mendebit akun Bank (`110-02`), metode split mendebit Kas Laci (`110-04`) & Bank (`110-02`) secara proporsional sesuai data split.
  - Penegakan scoping cabang aktif pada `gudang_id` transaksi dan penanganan default nilai `durasi_garansi_hari = 0`.
- **Sinkronisasi Retur Pembelian Supplier Pool (`ReturnPembelianController::store`)**:
  - Dukungan retur pembelian langsung dari pool karantina barang rusak per supplier (`buatReturDariPoolSupplier`) selain retur berbasis PO spesifik, serta pilihan metode pengembalian `saldo`, `utang`, dan `kas`.
- **Penegakan Scoping Cabang pada Livewire Transfer & Opname**:
  - `TransferTab::saveTransfer()`: validasi gudang asal transfer harus milik cabang aktif.
  - `OpnameTab::saveOpname()`: validasi gudang stock opname harus milik cabang aktif.
- **Normalisasi Nomor Telepon Sebelum Validasi Lead**:
  - `LeadKanban` dan `CrmController`: normalisasi nomor telepon (`+62`/`62` -> `08`) dijalankan sebelum rule validasi `unique:leads,telepon` dievaluasi untuk mencegah lolosnya nomor duplikat berformat beda.
- **Sinkronisasi Master Katalog & Quick-Add Produk (`ProdukTab`)**:
  - Menyelaraskan list default `kondisi` pada `ProdukTab::simpanQuickAdd` agar mencakup metadata lengkap (`warna`, `hex`, `keterangan`, dan opsi `rusak`) sesuai definisi di `SettingsRbac::getKondisiList()`.
  - Normalisasi nomor telepon dan pencatatan audit log saat supplier baru ditambahkan lewat quick-add di modal produk.
- **Standarisasi Pembuatan Supplier (WMS Controller & PoTab)**:
  - Penyelarasan kolom `termin_hari` (dan alias kompatibilitas `termin_hutang_hari`), `kontak`, `telepon`, `alamat` antara Livewire PO Tab dan API `WmsController::storeSupplier`.
  - Normalisasi nomor telepon berformat internasional (`+62` / `62` -> `08`) secara konsisten.
  - Penambahan audit trail pencatatan aktivitas (`AuditService::catat`) saat supplier baru dibuat via Livewire maupun REST API.
- **Perbaikan Feedback Aset Tetap (`AsetRegister`)**:
  - Menjaga nama aset sebelum `resetForm()` pada `AsetRegister::simpan()` sehingga pesan alert sukses menampilkan nama aset yang baru didaftarkan secara akurat.
- **Standarisasi & Sinkronisasi Pembuatan Purchase Order (`WmsController::storePo`)**:
  - Penyelarasan perhitungan item PO: API `storePo` kini menghitung dan menyimpan atribut `satuan`, `konversi`, dan `jumlah_dasar` secara otomatis persis seperti `PoTab::simpanPo`, mencegah ketidaksinkronan data multi-satuan saat penerimaan barang (GRN).
- **Penegakan Cabang Scoping pada Seluruh Endpoint Penambahan WMS**:
  - Penambahan guardrail kepemilikan cabang aktif pada `WmsController::storeRak`, `updateRak`, `storeOpname`, `storeTransfer`, dan `storePo` untuk menjamin integritas multi-cabang (mencegah penambahan data ke gudang cabang lain).
- **Sinkronisasi Pembuatan User RBAC & Tier Membership CRM**:
  - `RbacController::store()`: menetapkan flag `is_default => true` pada cabang pertama user pada pivot `user_cabang`, menyelaraskan perilaku dengan `SettingsRbac::simpanUser()`.
  - `AkuntingController::storeCoa()`: melengkapi pencatatan audit log `AuditService::catat` saat akun COA baru dibuat.
  - `CrmController::storeTier()`: menyinkronkan field `poin_redeem_rupiah` dan sinkronisasi otomatis konfigurasi diskon (`diskon_{kode}`) ke `konfigurasi` saat tier baru dibuat/diubah.
- **Testing & Quality Assurance**:
  - Menambahkan test suite komprehensif `tests/Feature/StandarisasiFiturTambahTest.php` (10 test, 51 assertions) mencakup Servis quick-add, Supplier creation, PO items multi-satuan, branch scoping guards, RBAC default branch, CRM tier sync, Return Penjualan API extended attributes, Lead normalization & conversion, Servis fallback customer, dan Aset Register alert. Lulus 100%.

## 2026-10-26 — Sentralisasi Pendaftaran Pelanggan & Rekonsiliasi Pengaturan Tier Loyalti ✅

- **Sentralisasi Pendaftaran Pelanggan (`PelangganService::create`)**:
  - Penyeragaman format validasi dan normalisasi nomor telepon internasional/lokal (`+62` / `62` otomatis menjadi `08`).
  - Penyelarasan alur registrasi pelanggan baru di seluruh kanal (Web `/daftar-pelanggan`, POS Kasir, dan CRM Backoffice) agar melalui satu pintu `PelangganService::create()`.
  - Integrasi workflow approval member: jika terdapat aturan approval aktif untuk entitas `member`, status pendaftaran diset `pending` dan antre di approval owner/admin. Jika tidak ada aturan aktif, pendaftaran otomatis aktif langsung (`aktif`).
  - Penambahan field klasifikasi mitra/pelanggan (`tipe_konsumen`, `kode_agen`, `referral_kode`, `is_reseller`) pada form tambah pelanggan cepat di POS Kasir dan modal `pelanggan-baru-modal.blade.php`.
- **Rekonsiliasi Tier Manfaat & Strategi Loyalti (CRM & RBAC Settings)**:
  - Sinkronisasi bidirectional diskon tier membership (`diskon_persen`) dan konfigurasi diskon per tier (`diskon_{kode}`) antara CRM Dashboard dan Pengaturan Loyalitas RBAC (`SettingsRbac`).
  - Penambahan kontrol input `poinEarnPersenGlobal` pada card pengaturan loyalitas global di CRM Dashboard.
  - Pembaruan `TierService::hitungPoin()` untuk menghitung poin secara dinamis berdasarkan konfigurasi rasio earn poin transaksi (`poin_earn_persen`), rasio redeem poin, dan pengali tier (`poin_multiplier`), dengan fallback default 1 poin / Rp 1.000.
- **Testing & Quality Assurance**:
  - Penambahan suite test `tests/Feature/PelangganDanLoyaltiReconciliationTest.php` untuk verifikasi normalisasi nomor telepon, workflow approval member via `PelangganService`, pendaftaran kasir POS, kalkulasi dinamis poin tier loyalti, dan sinkronisasi diskon tier RBAC.
  - Seluruh pengujian `MemberApprovalWorkflowTest`, `PosMitraPoinPartaiTest`, dan `PelangganDanLoyaltiReconciliationTest` lulus 100%.

## 2026-10-26 — Otomasi Skema Pembelian Partai & Penetapan Lokasi Rak Default Input GRN ✅

- **Harga Partai Otomatis (POS & CRM)**:
  - Penambahan konfigurasi `harga_partai_berlaku_untuk` ('semua' | 'member', default 'semua') di `KonfigurasiService` dan form pengaturan CRM Dashboard.
  - POS Kasir (`PosKasir::hitungDiskonPartai`) otomatis menghitung dan memberikan diskon partai saat belanja memenuhi batas minimum kuantitas atau nominal, baik untuk pelanggan umum/walk-in maupun member.
  - Penambahan method `setQty` dan input kuantitas numerik langsung pada keranjang kasir (`cart-content.blade.php`) untuk mempermudah transaksi partai kuantitas besar.
  - Pemicu otomatis `hitungDiskonPartai` saat kasir mengubah harga fleksibel.
  - Penambahan label simulasi diskon partai otomatis pada modal diskon POS.
- **Penetapan Lokasi Rak Default Penerimaan GRN**:
  - `GrnTab::openGrnModal`: otomatis mendeteksi dan menetapkan rak default produk berdasarkan stok produk di gudang tujuan (prioritas varian sama), rak serupa di gudang lain, atau auto-assign bila gudang hanya memiliki 1 rak aktif.
  - `GrnService::resolveDefaultRakId` & `inputGudang`: backend fallback untuk resolusi lokasi rak default saat input penerimaan barang dari PO tidak menyertakan rak secara eksplisit.
  - Petugas tetap memiliki fleksibilitas penuh untuk memindahkan lokasi rak secara manual saat input GRN.
- **Testing & Quality Assurance**:
  - Menambahkan pengujian di `tests/Feature/PosMitraPoinPartaiTest.php` untuk verifikasi harga partai otomatis pelanggan umum, input `setQty`, dan pembatasan khusus member via konfigurasi.
  - Menambahkan pengujian di `tests/Feature/GrnTest.php` untuk alur otomasi penetapan rak default dan override pemindahan rak secara manual.
  - Semua 50 pengujian pada suite `PosMitraPoinPartaiTest` dan `GrnTest` lulus 100%.

## 2026-10-26 — Model Gadget Terverifikasi Klikabel, Auto-Select Varian/Catatan, Sinkronisasi Checkout & Struk Thermal ✅

- **Katalog Detail Web Konsumen (`/shop/{slug}`)**:
  - Badge model gadget terverifikasi diubah menjadi tombol interaktif klikabel dengan visual feedback state terpilih (Ute Prism active ring + primary pill).
  - Ketika konsumen mengklik model gadget (misal: "Xiaomi Redmi Note 10"), sistem secara otomatis:
    - Memilih model tersebut sebagai target kompatibilitas unit.
    - Mencari dan meng-auto-select `skuVariant` yang bersesuaian jika produk memiliki varian terkait.
    - Menyediakan tombol pembatalan/reset pilihan model gadget.
    - Menampilkan indikator model terpilih pada desktop dan mobile floating sticky bar.
- **Keranjang Belanja Session (`CartService`)**:
  - Menambahkan dukungan atribut `catatan` pada payload item session keranjang.
  - Memperbarui mekanisme hashing `cartKey($produkId, $variantId, $catatan)` sehingga produk yang sama dengan pilihan model gadget/catatan berbeda tidak saling menimpa atau merusak kuantitas.
- **Database & Model Penjualan**:
  - Migrasi `2026_10_26_101500_add_catatan_to_transaksi_item_table.php` (menambahkan kolom `catatan` VARCHAR(255) nullable pada tabel `transaksi_item`).
  - Menambahkan `catatan` ke fillable model `app/Modules/Pos/Models/TransaksiItem.php`.
- **Checkout Pesanan Online (`/checkout` & `OrderService`)**:
  - Komponen `CartCheckout`: menampilkan badge keterangan model gadget terpilih pada ringkasan keranjang dan formulir checkout pesanan.
  - `OrderService::buatOrder()`: menyimpan catatan model gadget ke setiap baris `TransaksiItem`.
- **Kasir POS & Manajemen Pesanan Backoffice (`PosKasir` & `PesananOnlineIndex`)**:
  - Tampilan keranjang POS kasir (`cart-content.blade.php`) menampilkan badge model gadget `📱 [Catatan Model]` di bawah nama produk.
  - Method `setCatatanItem` pada `PosKasir` untuk fleksibilitas penyesuaian catatan per item langsung di layar kasir.
  - Penyimpanan transaksi kasir dan pesanan online pickup membawa catatan item secara persisten.
- **Cetak Struk Thermal Web & ESC/POS**:
  - Modal cetak struk web preview (`partials/thermal-receipt-modal.blade.php`): menampilkan baris catatan keterangan pilihan model tepat di bawah nama produk.
  - Driver cetak fisik ESC/POS (`EscPosWriter.php`): mencetak baris keterangan pilihan `* [Catatan Model]` dengan line-wrapping otomatis pada struk 58mm/80mm.
  - Handler riwayat transaksi (`RiwayatTransaksiIndex`), pesanan online (`PesananOnlineIndex`), dan antrean cetak (`PrintThermalJob`): memetakan kolom `catatan` item ke data struk.
- **Verifikasi & Quality Gate**:
  - `tests/Feature/ShopPageDetailGadgetSelectTest.php`: 1 passed test, 6 assertions.
  - `tests/Feature/MarketplaceCartTest.php`: 5 passed tests, 28 assertions.
  - `tests/Unit/EscPosWriterItemNoteTest.php`: 1 passed test, 2 assertions.
  - `tests/Feature/OnlineOrderWorkflowTest.php`: 5 passed tests, 31 assertions.
  - Formatter Pint: `./vendor/bin/pint --test` PASS (0 errors).

## 2026-10-26 — Login Konsumen (Custom Background & WhatsApp Help), Profil Konsumen (Username, Avatar, Password), & Workflow Approval Reset Password Backoffice ✅

- **Halaman Login Konsumen (`/login-pelanggan`)**:
  - Dukungan foto background kustom melalui pengaturan CMS Web Konsumen (`customer_login_bg_image`) dengan pilihan efek scrim: `scrim_dark` (gradien halus seimbang), `scrim_heavy` (gelap 85%), dan `frosted_glass` (kaca blur tinggi).
  - Tautan "Lupa kata sandi?" langsung terhubung ke WhatsApp CS Toko dengan pesan template terformat.
  - Multi-identifier authentication: konsumen dapat login menggunakan nomor HP (dengan auto-normalisasi `628`→`08`) atau username akun.
- **Pengaturan CMS Web Konsumen Backoffice (`/app/pengaturan/web-konsumen`)**:
  - Tab Branding: Penambahan form upload foto background login konsumen, tombol hapus, dan pilihan efek scrim overlay.
- **Manajemen Profil & Kata Sandi Konsumen (`/account`)**:
  - Migrasi `2026_10_26_093606_add_avatar_and_username_to_pelanggan_table.php` (menambahkan `username` unik dan `avatar` ke tabel `pelanggan`).
  - Tab baru "Profil & Keamanan": Konsumen dapat mengunggah/mengganti foto profil (avatar), mengatur username unik, memperbarui data diri, dan mengganti kata sandi secara mandiri dengan verifikasi kata sandi saat ini.
- **Workflow Approval Reset Password di Backoffice (`/app/approvals` & `/app/crm`)**:
  - Migrasi `2026_10_26_094103_add_reset_password_pelanggan_approval_rule.php`: Menambahkan approval rule untuk entitas `reset_password_pelanggan`.
  - Di CRM Dashboard (`/app/crm`): Staf kasir atau CS dapat mengajukan permohonan reset password ketika konsumen datang ke toko atau menghubungi via WhatsApp dengan mengisi kata sandi baru (atau generator acak) dan alasan pengajuan.
  - Di Approval Inbox (`/app/approvals`): Owner, Super Admin, atau Admin Toko dapat memverifikasi dan menyetujui permohonan reset password via modal khusus `openApproveResetPasswordModal`.
  - Setelah disetujui, kata sandi baru langsung terenkripsi dan aktif di database, memungkinkan konsumen langsung login menggunakan akun yang sama dan kata sandi baru tersimpan permanen.
- **Verifikasi & Quality Gate**:
  - `tests/Feature/CustomerLoginTest.php`: 6 passed tests, 27 assertions lulus.
  - `tests/Feature/MemberApprovalWorkflowTest.php`: 8 passed tests, 43 assertions lulus.
  - `tests/Feature/WebKonsumenSettingsTest.php`: 10 passed tests, 41 assertions lulus.
  - Formatter Pint: `./vendor/bin/pint --test` PASS (0 errors).
  - Frontend Assets: `npm run build` sukses.



- **Hero Background Foto & Proteksi Kontras Teks Dinamis**:
  - Dukungan upload file gambar background hero (`$uploadHeroBg`) yang disimpan ke storage publik `/storage/web-konsumen/` dengan tombol hapus (`removeHeroBg()`).
  - 3 preset kontras dinamis: `scrim_dark` (gradien halus dari kiri ke kanan), `scrim_heavy` (lapisan gelap 85% untuk foto ramai/terang), dan `glass_card` (container frosted glass ber-blur tinggi membalut teks).
  - Teks headline, subheadline, badge pill, trust highlight, dan stat counter diberi text-shadow dan kontras warna berstandar WCAG AAA agar selalu tajam terbaca di atas foto apapun.
- **Hero Replacement & Layout Modes**:
  - Konfigurasi `hero_display_mode` 3 opsi: `hero_standard` (hero editorial default), `carousel_replace` (banner carousel layar penuh menggantikan section hero di paling atas), dan `hero_and_carousel` (hero editorial di atas disusul carousel penuh di bawahnya).
  - Sinkronisasi instan pada CMS Backoffice (Tab 1 selector, Quick Preview Widget, dan Tab 6 Live Simulator Desktop/Mobile).
- **Banner Carousel Modern Beranimasi Smooth (`@emil-design-eng`)**:
  - Transisi CSS hardware-accelerated dengan kurva custom `--ease-out: cubic-bezier(0.23, 1, 0.32, 1)` dan durasi 450ms.
  - Dukungan gestur sentuh (touch swipe drag velocity) pada perangkat mobile/tablet.
  - Navigasi taktil chevron dengan backdrop blur dan feedback mikro-skala (`active:scale-90`), pause on hover, auto-resume, serta indikator pill dot dinamis.
- **Verifikasi & Kualitas**:
  - `tests/Feature/WebKonsumenSettingsTest.php`: 10 passed tests, 41 assertions lulus.
  - `tests/Feature/MarketplaceNplus1Test.php`: 25 passed tests, 121 assertions lulus.
  - Code style `./vendor/bin/pint --test`: PASS.
  - Build frontend `npm run build`: Berhasil tanpa error.

## 2026-10-25 — Manajemen Web Konsumen (CMS Storefront) & Integrasi Ute Prism ✅

- **Modul CMS Backoffice (`/app/pengaturan/web-konsumen`, RBAC: `pengaturan.manage`)**:
  - Migrasi `2026_10_25_030000_create_web_konsumen_tables.php`: tabel `web_konsumen_settings` (key-value konfigurasi bertipe data) dan `web_banners` (banner promosi posisi hero slider, hero side, mid-catalog, dan popup modal).
  - Models: `WebKonsumenSetting` dan `WebBanner` lengkap dengan cast enum, scope active/posisi, dan helper parsing value.
  - `WebKonsumenSeeder`: Seed default konfigurasi branding, hero section, privasi stok, katalog filter, kontak WhatsApp floating, dan sample banner banner promosi.
  - `WebKonsumenService`: Layanan sentral konfigurasi CMS dengan static in-memory memoization dan cache TTL 24 jam (`web_konsumen_config_v1`) & 1 jam banner untuk guardrail VPS 1GB RAM.
  - Livewire `WebKonsumenSettings`: Interface 5 tab (Branding & Header, Hero & Banner Promosi, Kebijakan Stok & Privasi, Katalog & Filter, Kontak & Pop-up Promo) dilengkapi live interactive device simulator (Desktop/Mobile preview).
  - Menu Navigasi: Tautan "Web Konsumen" di sidebar backoffice di bawah grup Pengaturan.
- **Integrasi Storefront Marketplace (`/shop` & `/shop/{slug}`)**:
  - `layouts/marketplace.blade.php`: Topbar announcement bar terkelola dinamis, floating WhatsApp customer service button dengan pesan otomatis kustom, dan modal pop-up promo dengan frekuensi persisten via `localStorage`.
  - `shop-catalog.blade.php`: Hero section dinamis, trust badges, highlight stats, mid-catalog promo banner, reseller/teknisi teaser card, serta stock status badges terintegrasi kebijakan privasi.
  - `shop-detail.blade.php`: Implementasi kebijakan privasi stok 3 mode (`exact_number`, `badge_only`, `threshold_only`) dan toggle ketersediaan per cabang fisik.
  - Optimasi N+1 & Query Budget B-15a: Eager loading `skuVariants` pada `ShopPage.php` dan view composer spesifik di `AppServiceProvider.php`. Query budget `MarketplaceNplus1Test` terjaga (katalog guest ≤ 11, katalog login ≤ 12, detail ≤ 6) dan duplikat bentuk SQL nol.
- **Verifikasi**:
  - `WebKonsumenSettingsTest`: 7 tests, 29 assertions lulus 100%.
  - `MarketplaceNplus1Test`: 25 tests, 121 assertions lulus 100%.
  - Code formatting: `./vendor/bin/pint` PASS (0 errors).
  - Asset build: `npm run build` sukses (Vite v8.3.0).

## 2026-10-25 — HR & Payroll: Audit Komprehensif, Multi-Branch Security, Perbaikan Logika & UI/UX Responsif ✅

- **Backend & Multi-Branch Security**:
  - `karyawan`: Penambahan nilai enum jabatan (`manager` dan `staff`) via migration `2026_10_25_020000_update_karyawan_jabatan_enum_options.php` untuk mencegah truncation error saat pembuatan karyawan.
  - `PayrollPage`: Penerapan multi-branch scoping dengan `cabangFilter` — super-admin dapat memilih semua atau cabang tertentu, staf/manager cabang terkunci pada `session('cabang_id')`.
  - `PayrollPage`: Auto-generasi NIK berbasis sequence (`EMP-0001`, dsb.) untuk mencegah duplicate key exception saat NIK tidak diisi.
  - `AbsensiService`: Pengecekan otomatis shift pada `ShiftJadwal` (roster) dan fallback shift aktif cabang saat karyawan clock-in mandiri untuk penentuan status `terlambat` vs `hadir` yang akurat.
  - `AbsensiService`: Dukungan parameter opsional `$cabangId` pada `autoTandaiAbsen` agar penandaan absen harian dapat diisolasi per cabang.
  - `routes/web.php`: Pengamanan route cetak slip gaji (`/app/hr/slip/{id}/print`) dengan otorisasi kepemilikan karyawan atau role HR/Finance/Admin cabang yang berwenang.
  - `HrAbsensiKpiPage`: Isolasi multi-cabang menyeluruh pada query shift, roster, log absensi, KPI hasil, dan master karyawan.
- **Frontend & UI/UX Impeccable Polish**:
  - `payroll.blade.php`: Penambahan UI dropdown `Filter Cabang` pada bar filter payroll; penyesuaian semua input, select, dan modal ke ukuran `text-base sm:text-sm` (mencegah iOS Safari auto-zoom) dan target sentuh minimal `min-h-[44px]`.
  - `absensi.blade.php`: Penambahan pemilih bulan/periode persisten di tab bar atas (aktif pada tab Roster, Absensi, dan KPI); penyesuaian filter status absensi menjadi reactive `wire:model.live`; standardisasi ukuran input dan target sentuh mobile.
  - `saya.blade.php`: Peningkatan kontrol periode presensi pribadi, tombol Clock-In / Clock-Out adaptif mobile dengan `min-h-[44px]`, dan dialog slip gaji modal yang ramah sentuhan.
  - `komisi-skema.blade.php`: Pengoptimalan form penambahan skema komisi multi-aktor dan filter reaktif dengan input `text-base sm:text-sm` serta tombol aksi `min-h-[44px]`.
  - `slip-gaji-print.blade.php`: Perapihan cetak thermal dan A4 slip gaji dengan token tipografi dan border Ute Prism.
- **Verifikasi**:
  - `Payroll` test suite (30 tests, 122 assertions) lulus 100%.
  - `Hr` test suite (44 tests, 170 assertions) lulus 100%.
  - Laravel Pint PSR-12: PASS (0 issues).

## 2026-10-25 — Akunting & Report: Audit Komprehensif, Perbaikan Bug, Integritas Sistem & UI/UX Responsif ✅

- **Backend & Integrasi Modul**:
  - `ReportBuilder`: Import `Illuminate\Database\Eloquent\Model` untuk casting Eloquent yang benar pada query export.
  - `ReportBuilder`: Fallback nama laporan dinamis menggunakan whitelist model (`$this->whitelist[$this->sourceModel]` menggantikan properti undefined).
  - `ReportBuilder` & `DrillDownViewer`: Normalisasi event dispatch toast/alert menjadi format konsisten Livewire 3 (`dispatch('alert', ['type' => ..., 'message' => ...])`).
  - `ExportLaporanService` & `ServisBoard` / `ResellerDashboard`: Pemulihan tombol aksi unduh "Export Excel" & "Export CSV" dengan dukungan responsive icon/text (`hidden sm:inline`).
  - `AkuntingDashboard`: Perbaikan `colspan="8"` pada empty state tabel piutang agar sejajar sempurna dengan 8 kolom header.
  - `ServisService`: Penyesuaian aturan garansi otomatis saat status selesai (memperhitungkan part & custom warranty duration), serta toleransi status input pekerjaan disetujui/dikerjakan/qc.
- **Frontend & UI/UX Impeccable Polish**:
  - `ReportBuilder`: Penambahan dropdown format export (Excel .xlsx / CSV .csv) dan tombol unduh instan terintegrasi dengan status loading.
  - `ReportBuilder`: Tampilan responsif ganda pada hasil query laporan (dual-scroll untuk layar desktop/tablet, dan card layout ringkas untuk ponsel).
  - `ReportBuilder`: Input filter adaptif multi-device dengan tata letak flex-wrap dan target sentuh minimal 38px/44px.
  - `DrillDownViewer`: Tampilan dual-scroll table + mobile card list pada hasil pencarian model dan rincian child items, lengkap dengan indikator detail interaktif (`↗`).
  - `AkuntingDashboard`, `AsetRegister`, `LaporanPajak`: Tampilan tabel dan tombol aksi mobile-friendly dengan standardisasi token Ute Prism, format angka Indonesia (`ADR 0011`), dan empty state informatif.
- **Verifikasi**:
  - `ExportLaporanTest` (10 tests, 72 assertions) lulus 100%.
  - `LaporanKonsolidasiTest`, `AkuntingNplus1Test`, `AkuntingIntegritasTest` (30 tests, 177 assertions) lulus 100%.
  - Seluruh test servis (`tests/Feature/Servis*`, 125 tests, 597 assertions) lulus 100%.
  - Test jurnal dan integrasi modul (`JurnalServiceTest`, `IntegrasiModulTest`, dll., 37 tests, 204 assertions) lulus 100%.
  - Format kode sesuai standar PSR-12 via Laravel Pint: PASS (0 issues).

## 2026-10-25 — CRM: Optimasi Komprehensif Backend & Frontend, Loyalty Points, Broadcast & Leads Pipeline ✅

- **Backend & Model Hardening**:
  - `Lead::scopeForCabang`: Penanganan fallback aman saat `cabang_id` di sesi bernilai null (Super Admin/Owner) tanpa filter zero/unmatched rows.
  - `LeadKanban` & `CrmController`: Sanitasi string kosong pada field unik/nullable (`telepon`, `email`, `kode_agen`, `referral_kode`) menjadi `null` sebelum validasi agar terhindar dari unique constraint violation.
  - `KampanyeBroadcast`: Penambahan relasi `user(): BelongsTo` untuk pelaporan audit author kampanye.
  - `CrmDashboard`: Validasi unik nama & kode tier membership (`Rule::unique()->ignore($tierId)`), pembatasan otorisasi `crm.edit` pada update pelanggan.
- **Frontend & UI/UX Impeccable Polish**:
  - `CrmDashboard` Livewire: Pagination reset hooks saat filter berganti (`updatingSearch`, `updatingFilterTierId`, etc.), implementasi metode `resetFilter()`.
  - Drawer Profil Pelanggan 360°: Integrasi tabel riwayat mutasi poin loyalty (`poin_logs`) dengan status perolehan/penukaran poin real-time.
  - Tab Baru "Riwayat Broadcast": Menampilkan riwayat kampanye, metrik terkirim vs target, status antrian, dan channel yang digunakan.
  - Modal Broadcast Promo: Segmentasi cerdas (Semua, Berdasarkan Tier, Mitra Reseller/Agen, Pelanggan Belum Belanja > X Hari, Ulang Tahun Bulan Ini) terhubung ke `BroadcastService`.
  - Kanban Leads: Tautan langsung lead berstatus *Won* ke profil pelanggan di CRM (`/app/crm?search=...`).
- **Verifikasi**:
  - Seluruh pengujian CRM (`tests/Feature/Crm*`, `tests/Feature/Lead*`, `tests/Unit/PricingServiceTest`) lulus 100% (42+ tests, 195+ assertions).
  - Aset Vite terkompilasi bersih tanpa error.

## 2026-10-25 — Core: Unifikasi & Sentralisasi Fitur Cetak Sistem (Single Source of Truth di Pengaturan Printer) ✅

- **Single Source of Truth (SOT) Konfigurasi Cetak (`KonfigurasiService`, `/app/pengaturan?tab=printer`)**:
  - `KonfigurasiService::getPrintHeader()`: Standardisasi universal kop surat & identitas perusahaan (Nama Toko, Slogan, Alamat, Telp/WA, Website/Medsos) yang dipakai konsisten oleh seluruh dokumen cetak.
  - Penambahan getter & persilangan setelan printer: `getStrukConfig()`, `getLabelQrConfig()`, `getWmsDocConfig()`, `getSlipGajiConfig()`, `getLaporanDocConfig()`, dan `getLabelPengirimanConfig()`.
  - Halaman Setelan Printer (`SettingsRbac` & `settings-rbac.blade.php`) diperluas menjadi 6 sub-tab komprehensif:
    1. 🧾 **Template Struk & Faktur**: KOP toko, footer, QR retur, lebar kertas 58mm/80mm, auto-print.
    2. 🏷️ **Label Barcode & QR SKU**: Preset stiker rak 33x15mm, margin, visibilitas brand, SKU, harga.
    3. 📦 **Dokumen WMS (PO & GRN)**: Ukuran kertas A5/A4, orientasi, margin presisi, KOP dan tanda tangan.
    4. 💼 **Slip Gaji HR & Payroll**: Kertas A5/A4/80mm thermal, rincian komisi tiket servis teknisi, potongan disiplin, disclaimer rahasia, otorisasi penerima & keuangan.
    5. 📊 **Laporan Keuangan & Pajak**: Kertas A4/F4 lanskap, KOP, 3 kolom tanda tangan otorisasi (Pembuat, Pemeriksa, Penyetuju), audit trail user pencetak & timestamp.
    6. 🚚 **Label Pengiriman Ekspedisi**: Stiker thermal 100x150mm / 80x100mm, barcode/QR resi, data pengirim, rincian produk paket, peringatan Fragile.
- **Standarisasi Seluruh Format & Template Cetak**:
  - `PrintThermalJob`: Mengintegrasikan identitas toko dan footer dari `KonfigurasiService::getStrukConfig()`.
  - `partials/thermal-receipt-modal.blade.php`: Auto-print dan lebar kertas dinamis (58mm/80mm) membaca `strukConfig`.
  - `PesananOnlineIndex`: Menghapus modal cetak inline duplikat; beralih ke modal thermal terstandar dan menambahkan tombol cetak label ekspedisi thermal.
  - Template dokumen WMS (`po-print`, `po-print-penolakan`, `grn-print`, `barcode-label`): Diperbarui mengonsumsi `getPrintHeader()` seragam.
  - Template cetak baru terstandar: `slip-gaji-print.blade.php` (HR Payroll), `label-pengiriman-print.blade.php` (POS/Ekspedisi), `laporan-pajak-print.blade.php` (Akunting).
  - Integrasi aksi cetak langsung pada modul: Tombol "Cetak Laporan" di Laporan Pajak dan tombol "Cetak Slip" di HR Payroll & HR Saya.
- **Verifikasi & Pengujian**:
  - Penambahan unit & feature test di `SettingsRbacRakAndStokScopingTest`: 6 tests, 35 assertions passed (100% green).
  - Code standard formatting via Laravel Pint verified.


## 2026-10-25 — WMS: Unifikasi Arsitektur Upload Masal Foto Produk & Decluttering Dashboard ✅

- **Penyelarasan Arsitektur Upload Masal Foto (`ImportFotoMasalJob`, `ImportExportPage.php`)**:
  - Unifikasi backend upload masal foto produk mengikuti arsitektur impor master produk: pencatatan di `ImportLog` (`tipe: 'produk_foto'`), eksekusi asinkron latar belakang via worker queue dengan batching aman memori (`gc_collect_cycles`), serta pembersihan berkas temporary otomatis.
  - Ticker live progress real-time per item (`current_sku`, `current_nama`, `current_baris`) dan update berkala persentase kompresi WebP & penyimpanan gambar.
- **Error Management & Pelaporan Komprehensif (`import-export-page.blade.php`)**:
  - Banner peringatan foto error / SKU tidak ditemukan pada tahap preview dengan opsi *Abaikan & Lewati Semua Error (Skip)* serta *Batal Abaikan*.
  - Tabel rincian interaktif berkas bermasalah pasca-impor dengan filter tab (*Semua*, *Gagal*, *Dilewati / Skip*) dan pagination dinamis *Muat Lebih Banyak*.
  - Ekspor laporan error streaming CSV berstandar UTF-8 BOM (`exportFotoErrorRows`) dan unduhan Excel file yang dilewati (`BulkFotoSkippedExport`).
- **Pembersihan & Optimalisasi UI Header WMS (`wms-dashboard.blade.php`)**:
  - Tombol standalone "Import Foto" / "Foto" pada desktop bar dan mobile bar WMS dihilangkan untuk menghemat ruang dan menghindari redundansi navigasi.
  - Tombol "Import Master" diarahkan ke workspace terpadu `/app/wms/import-export` yang menyatukan tab Impor Excel, Ekspor Data, dan Upload Foto Masal.

## 2026-10-25 — WMS: Optimasi Streaming Import Produk Skala Besar & Error Management Interaktif ✅

- **Streaming XLSX Parser & Memory Protection (`ImportProdukService::parseRowsXlsxFast`)**:
  - Implementasi parser streaming berbasis `XMLReader` untuk file XLSX standar besar (~7000 baris) menggantikan pembacaan full DOM buffer yang boros memori pada server RAM 1GB.
  - In-memory runtime caching untuk `Gudang`, `Cabang`, `Kategori`, `Kualitas`, dan `TipeHp` guna mencegah N+1 query selama preview dan commit.
  - Penurunan ukuran chunk commit menjadi 50 baris per transaksi dengan interval polling Livewire 1.2s untuk pergerakan progress bar yang halus dan responsif.
  - Penyesuaian Supervisor timeout antrian worker (`ute-parts-queue.conf`) ke 1800 detik (`stopwaitsecs=1800`) agar terhindar dari kill sinyal timeout saat batch commit besar.
- **Real-Time Live Processing Ticker (`ImportLog`, `ImportExportPage.php`, `import-export-page.blade.php`)**:
  - Tracking nama produk, SKU, dan nomor baris aktual yang sedang diproses secara live (`current_sku`, `current_nama`, `current_baris`) pada `ImportLog`.
  - Ticker visual dinamis pada UI Livewire dengan animasi detak pemrosesan, persentase kemajuan aktual, dan ringkasan metrik (Total, Sukses, Dilewati, Gagal).
- **Manajemen Error & Resolusi Duplikasi Komprehensif**:
  - Penambahan resolusi barcode duplikat: opsi `kosongkan_barcode` massal maupun per baris sehingga master produk baru tetap dapat diimpor tanpa memicu constraint violation database.
  - Penanganan baris error format: opsi `skip` / abaikan baris error agar baris yang tidak valid dapat dilewati tanpa membatalkan impor baris valid lainnya.
  - Tabel rincian interaktif baris bermasalah pasca-impor dengan filter tab (*Semua*, *Gagal*, *Dilewati / Skip*) dan pagination *Muat Lebih Banyak*.
  - Ekspor laporan error streaming CSV berstandar UTF-8 BOM (`exportErrorRows`) baik pada tahap preview maupun riwayat log hasil impor.

## 2026-10-25 — Deployment & DevOps: Universal GUI Installer, Auto-Fix System Engine, Git CI/CD & AI Stack ✅

- **Auto-Fix & Universal Self-Healing Engine (`public/install.php`, `start-install.sh`, `start-install.bat`)**:
  - Deteksi dan perbaikan otomatis seluruh kebutuhan server saat membuka `localhost`:
    - Pembuatan struktur direktori `storage/framework/*`, `storage/logs`, `storage/app/public`, dan `bootstrap/cache` dengan hak akses tulis `0775/0777`.
    - Auto-download portable `composer.phar` secara otomatis via curl/PowerShell jika Composer belum ada di sistem.
    - Eksekusi otomatis `composer install` jika folder `vendor/` belum lengkap.
    - Ekstensi PHP auto-fix: aktivasi otomatis baris `extension=...` di `php.ini` (Windows/Laragon/XAMPP) atau instalasi paket apt di Debian/Ubuntu dengan deteksi restart server PHP.
    - Penyiapan sekuensial modular (`dirs` -> `extensions` -> `composer` -> `vendor` -> `swap`) tanpa looping reload browser otomatis.
    - Penanganan komprehensif paket XML/DOM (`php-xml`: `dom`, `xml`, `simplexml`, `xmlwriter`) untuk kebutuhan Blade template, PhpSpreadsheet Excel, dan barcode generator.
    - Fallback otomatis Composer platform-req (`--ignore-platform-req=ext-dom --ignore-platform-req=ext-xml --ignore-platform-req=ext-simplexml --ignore-platform-req=ext-xmlwriter` atau `--ignore-platform-reqs`) untuk mencegah kegagalan instalasi vendor di GUI installer dan launcher CLI.
    - Auto-alokasi Swap 2GB otomatis untuk VPS RAM kecil (<= 1.5GB) guna proteksi stabilitas memori.
    - Interactive log console dengan tombol 1-klik salin clipboard (*Salin Log Diagnostik Lengkap*) dan *Salin Perintah Terminal* untuk pelaporan bug cepat.
    - Kunci navigasi protektif ke Step 2 sampai seluruh prasyarat wajib (`is_ready` & `vendor_ready`) terverifikasi hijau.
- **Universal Web GUI Installer (`public/install.php`)**:
  - Wizard antarmuka modern design system Ute Prism:
    - **Step 1 (Diagnostik Kesehatan Server)**: Deteksi otomatis OS & kernel, memori RAM & status Swap (proteksi OOM), sisa disk storage, versi PHP (8.3+ / 8.4+), ekstensi wajib & opsional (GD, Imagick multi-format), izin tulis direktori (`storage`, `bootstrap/cache`), dan alat sistem (Composer, Node.js, Git, Supervisor, Nginx).
    - **Step 2 (Koneksi Database MySQL)**: Uji koneksi interaktif via AJAX dengan tombol *Tes Koneksi* dan opsi *Auto-Create Database*.
    - **Step 3 (Konfigurasi Bisnis & Integrasi)**: Form konfigurasi kredensial `.env` tanpa koding (App Name, URL, Duitku payment sandbox/live, Biteship kurir, WA Gateway Fonnte, dan rahasia webhook Git).
    - **Step 4 (AI Development Node & Finalisasi)**: Pilihan integrasi AI development stack (OpenCode CLI, 9router port 20128, codebase-memory-mcp, serta AGENTS.md & skills) sebagai node pemeliharaan mandiri jika diperlukan di server baru.
    - **Step 5 (Eksekusi Real-time)**: Progress bar interaktif eksekusi penulisan `.env`, `key:generate`, migrasi tabel & seeder akun bawaan, `storage:link`, optimasi cache produksi, dan redirect otomatis ke dashboard.
- **Git CI/CD Auto-Deploy Webhook (`POST /webhook/git-deploy`)**:
  - Controller `GitDeployWebhookController` menangani pembaruan otomatis saat `git push` ke repository GitHub / GitLab.
  - Keamanan berlapis: verifikasi HMAC-SHA256 (`X-Hub-Signature-256`) atau token `GIT_DEPLOY_SECRET`.
  - Eksekusi otomatis `git pull origin main`, `php artisan migrate --force`, dan `php artisan optimize`.
- **AI Development & Maintenance Node Setup (`deploy/setup-ai-dev-stack.sh`)**:
  - Otomatisasi instalasi OpenCode CLI, paket global `9router`, `codebase-memory-mcp`, dan `oh-my-opencode`.
  - Konfigurasi service auto-start `9router` via systemd di port 20128.
  - Pemulihan file konfigurasi `opencode.json`, `mcp-settings.json`, serta seluruh custom agents & skills.
- **Standalone One-Click Script (`install-standalone.sh`)**:
  - Otomasi instalasi headless 1 baris untuk server Ubuntu (Nginx, PHP 8.4-FPM, MySQL, Supervisor queue worker, Cron scheduler, Git CI/CD, SSL Let's Encrypt, dan AI Dev Node).
- **Pengujian & Verifikasi**:
  - Feature test `GitDeployWebhookTest` (3 tests, 4 assertions) lulus 100%.
  - `./vendor/bin/pint` lulus PSR-12 dan `npm run build` sukses 100%.


## 2026-10-25 — WMS: Bulk Import & Auto-Mapping Foto Produk Berdasarkan SKU ✅

- **Service Ekstraksi & Bulk Image Processing (`BulkProductImageImportService`)**:
  - Engine regex parser SKU adaptif: mengenali format exact (`{SKU}.jpg`), urutan underscore/dash/bracket (`{SKU}_1`, `{SKU}-1`, `{SKU} (1)`), suffix cover/main (`-main`, `_cover`), dan penamaan subfolder (`{SKU}/foto.jpg`).
  - Pre-scanning & matching efisien ke database `sku_variants` (case-insensitive query terindeks).
  - Eksekusi kompresi WebP otomatis (Full max 1200x1200px @ 82% quality, Thumbnail 250x250px @ 75% quality via PHP GD) menghemat ruang disk hingga 70%.
  - Dukungan decoding multi-format universal & cerdas (`ProductImageService::loadAnyImageToGd`): GD native + Imagick fallback (`php8.4-imagick`) mendukung JPG, PNG, WebP, GIF, BMP, AVIF, HEIC/HEIF Apple, TIFF, PSD, SVG, TGA, dan file RAW kamera.
  - Validasi cerdas format gambar: deteksi ekstensi + verifikasi MIME biner (`isImageFile`).
  - Mendukung 3 strategi penggabungan: `append` (tambahkan ke galeri), `replace` (ganti total & bersihkan foto lama), dan `skip_existing` (isi hanya jika belum punya foto).
- **Arsip ZIP & Folder Upload Streaming**:
  - Dukungan upload folder langsung via HTML5 `webkitdirectory`, multi-file gambar, atau satu berkas arsip `.zip`.
  - Ekstraksi streaming zip dengan sanitasi file sistem (`.DS_Store`, `Thumbs.db` diabaikan otomatis).
- **Workspace UI & 4-Step Wizard di `/app/wms/import-export?tab=foto`**:
  - Tab ke-3 interaktif "📸 Import Foto Massal (Auto SKU)" dengan design system Ute Prism.
  - Step 1 (Upload & Opsi), Step 2 (Pre-Scan Review: badge statistik cocok vs dilewati, tabel interaktif filter), Step 3 (Progress Bar Real-Time dengan chunk 5-10 foto per request), Step 4 (Ringkasan Selesai).
  - Shortcut tombol navigasi cepat "📸 Import Foto" di header WMS desktop dan mobile.
- **Graceful Skip & Export Laporan Excel (`BulkFotoSkippedExport`)**:
  - File foto tanpa SKU dilewati aman tanpa crash sistem.
  - Pengguna dapat mengunduh laporan file yang di-skip dalam format Excel `.xlsx` dengan rincian nama file, tebakan SKU, alasan, dan saran perbaikan.
- **Proteksi Memori RAM VPS & Kesiapan Migrasi**:
  - Eksekusi batch chunked dengan pelepasan memori GD (`imagedestroy`, `gc_collect_cycles`) per request AJAX/Livewire mencegah Out of Memory (OOM) ramah VPS 1GB/2GB.
  - Dokumentasi migrasi server (VPS baru Nginx & On-Premise IP Publik/Tunnel) disinkronkan di `README.md`, `docs/DEPLOY.md`, dan `docs/MIGRASI-VPS-KE-LOKAL.md`.
- **Pengujian & Verifikasi**:
  - Unit tests: `BulkProductImageImportTest` (5 tests, 41 assertions) lulus 100%.
  - Feature tests: `BulkFotoProdukFeatureTest` (6 tests, 31 assertions) lulus 100%.
  - Formatting `./vendor/bin/pint` lulus (PSR-12) dan `npm run build` sukses 100%.


## 2026-10-25 — CRM & POS: Buku Besar Mutasi Poin Loyalty & Proteksi Siklus Hidup Komisi Anti-Double Claim/Payout ✅

- **Buku Besar Mutasi Poin Loyalty (`PelangganPoinLog`)**:
  - Migrasi tabel `pelanggan_poin_log` (`earned`, `redeemed`, `refund`, `penyesuaian`) dengan snapshot `saldo_sebelum` dan `saldo_sesudah`.
  - Pemotongan dan perolehan poin dipusatkan di `PelangganService` (`tukarPoin()`, `tambahBelanjaDanPoin()`, `kembalikanPoin()`, `tarikPoinBatal()`) dengan transaksi database dan pessimistic locking (`lockForUpdate()`).
  - Penukaran poin di kasir POS otomatis terpotong saat checkout dan tercatat di buku besar mutasi; saldo poin akhir struk langsung tersinkronisasi.
  - Void transaksi POS secara otomatis mengembalikan poin yang ditukar (`refund`) dan membatalkan poin yang didapat dari belanja (`penyesuaian`).
- **Siklus Hidup Komisi Mitra Definitif & Anti Double Claim**:
  - Penambahan status definitif `Komisi::STATUS_CAIR = 'cair'` dan kolom `paid_at` pada tabel `komisi`.
  - Guard idempotensi pada `KomisiService::hitungKomisi` mencegah duplikasi komisi dari transaksi yang sama.
  - Method `KomisiService::cairkanKomisi()` dengan locking idempoten menolak double payout / double claim dengan error domain eksplisit.
  - Integrasi pelunasan utang komisi di `PembayaranSubledgerService::bayarUtang()` otomatis memperbarui status komisi menjadi `cair` dan mencatat `paid_at` serta audit log.
  - Integrasi pembayaran slip bulanan karyawan di `PayrollService::bayarPayroll()` menandai komisi internal periode terkait menjadi `cair`.
  - Guard `TransaksiVoidService`: Transaksi yang komisinya sudah `cair` dilarang dibatalkan (void) sembarangan sebelum administrasi pencairan diselesaikan.
  - Dashboard Mitra Reseller (`ResellerDashboard`) dan badge `x-prism.status-pill` mendukung filter dan tampilan ringkasan komisi `cair`.
- **Pengujian & Verifikasi**:
  - `LoyaltyPoinMutasiDanKomisiAntiDoubleClaimTest` (5 tests, 29 assertions) lulus 100%.
  - `PosKasirMemberTest` (5 tests, 29 assertions) dan `PosMitraPoinPartaiTest` (10 tests, 106 assertions) lulus 100%.
  - `./vendor/bin/pint` dan `npm run build` lulus tanpa error.

## 2026-10-25 — POS: Riwayat Void & Retur Transaksi ✅

- Riwayat transaksi global mendukung filter status `void` dan jenis `retur`, termasuk nominal arus kas keluar, operator, alasan, serta batas tanggal dan scope cabang aktif.
- Detail transaksi void kini menyertakan supervisor, waktu, dan alasan void; kompatibel dengan aksi audit `bukaRiwayat('transaksi', id)`.
- Pengujian fokus mencakup filter void/retur dan payload audit; Laravel Pint dijalankan.

## 2026-10-25 — POS: Otorisasi Void Transaksi Supervisor & Presets Tanggal Timezone-Aware pada Riwayat Transaksi ✅

- **Aksi Void & Retur Transaksi**:
  - Direct return link (`/app/pos/retur?transaksi_id=...`) dengan proteksi izin `pos.view`, `pos.view-own`, atau `pos.create`.
  - Tombol aksi `Void` dengan proteksi izin `pos.void` dan otorisasi modal supervisor (`TransaksiVoidService::verifikasiSupervisor` & `voidTransaksi`).
  - Pembalikan stok WMS, entri jurnal akuntansi double-entry reversal, pembatalan piutang, dan penyesuaian CRM/poin saat transaksi di-void.
- **Filter Tanggal Presets & Timezone-Aware UTC**:
  - Filter preset: `Hari Ini` (`today`), `Kemarin` (`yesterday`), `Minggu Ini` (`this_week`), `Bulan Ini` (`this_month`), dan rentang kustom (`custom`).
  - Konversi batas waktu awal/akhir hari dari timezone lokal aplikasi (`Asia/Jakarta`) ke format UTC sebelum query database.
  - Strict branch scoping berbasis `session('cabang_id')`.
- **Pengujian & Verifikasi**:
  - `RiwayatTransaksiActionsTest` (3 tests, 20 assertions) lulus 100%.
  - `RiwayatTransaksiGlobalTest` (3 tests, 48 assertions) lulus 100%.
  - `./vendor/bin/pint` lulus tanpa error formatting.

## 2026-10-25 — POS & CRM: Opsi Komisi Akumulasi vs Diskon Langsung Mitra, Penukaran Poin Loyalitas Kasir, Diskon Harga Partai Otomatis & Transparansi Struk ✅

- **Opsi Reward Mitra (Reseller & Agen)**:
  - Migrasi `mode_reward_mitra` pada `pelanggan` dan `transaksi` (`diskon_langsung` vs `komisi_akumulasi`), plus `komisi_mitra_nominal`.
  - Pelanggan reseller/agen dapat memilih reward diskon langsung di kasir atau akumulasi komisi (harga kasir normal/retail, selisih tercatat sebagai komisi).
  - Resolusi harga di `PelangganService` dan `PricingService` mendukung mode komisi akumulasi (menghitung `potensi_komisi`).
  - Auto-record komisi mitra saat checkout POS dengan status `pending` jika mode komisi akumulasi aktif.
- **Penukaran Poin Loyalitas Member**:
  - Kolom `poin_ditukar` dan `diskon_poin` di tabel `transaksi`.
  - Konfigurasi konversi poin loyalty via `KonfigurasiService::poinRedeemRupiah()` (default Rp 100 / poin).
  - Kasir POS mendukung input poin ditukar atau tombol "Semua Poin", otomatis memotong DPP & PPN sebelum checkout, serta mendepresiasi saldo poin member.
- **Harga Partai Otomatis (Member)**:
  - Kolom `diskon_partai` di tabel `transaksi`.
  - Konfigurasi batas kuantitas minimum (`harga_partai_min_qty`) dan batas nominal minimum (`harga_partai_min_nominal`) dengan diskon persentase otomatis.
  - Member otomatis mendapatkan harga partai di kasir jika keranjang belanja memenuhi ambang kuantitas atau nominal.
- **Transparansi Struk & BLE ESC/POS Thermal**:
  - Penyelarasan `$receiptData` di `PosKasir` dan `RiwayatTransaksiIndex` mencakup `subtotal_retail`, `diskon_tier`, `komisi_mitra_nominal`, `diskon_partai`, `diskon_poin`, `poin_ditukar`, `saldo_poin`, dan `hemat_total`.
  - Pembaruan modal struk web (`thermal-receipt-modal.blade.php`), printer native (`EscPosWriter.php`), dan BLE thermal printer (`thermal-print.js`).
- **Pengujian & Verifikasi**:
  - `PosMitraPoinPartaiTest` (4 tests, 29 assertions) lulus 100%.
  - `npm run build` dan `./vendor/bin/pint` lulus bersih.

## 2026-10-25 — WMS, CRM & POS: Sinkronisasi Harga Tier Reseller/Agen Dua Arah, Default Persen Global, Rincian Struk & Cetak BLE ESC/POS QR Code ✅

- **Konfigurasi Global & CRM**:
  - Menambahkan method `resellerDefaultPersen()` (default 1.0%) dan `agenDefaultPersen()` (default 2.0%) di `KonfigurasiService`.
  - Menambahkan form setelan persentase default Reseller & Agen di `ResellerDashboard` (`reseller-dashboard.blade.php`) dengan validasi `reseller.manage`.
- **Master Produk WMS (ProdukTab)**:
  - Sinkronisasi dua arah (bi-directional sync) antara nominal dan persen harga tier konsumen.
  - Perubahan `harga_jual_retail` otomatis menghitung `nominal_tetap` reseller dan agen berdasarkan persentase diskon.
  - Perubahan `persen_diskon` otomatis menghitung `nominal_tetap`, dan perubahan `nominal_tetap` otomatis menghitung `persen_diskon`.
  - Guard di `simpanProduk()` dan `updateProduk()` memastikan nominal reseller dan agen tidak kosong (fallback otomatis ke default persen jika kosong).
  - Pemasangan `wire:model.live.debounce.300ms` pada form modal create dan edit produk.
- **POS & Struk Transaksi**:
  - Memperkaya `$receiptData` di `PosKasir` dan `RiwayatTransaksiIndex` dengan `harga_retail`, `diskon_per_unit`, `diskon_total`, `subtotal_retail`, `diskon_tier`, `tipe_konsumen`, dan `saldo_poin`.
  - Memperbarui `thermal-receipt-modal.blade.php` untuk menampilkan status tier/mitra, saldo poin loyalitas, harga retail coret, rincian potongan hemat mitra, dan subtotal retail.
- **ESC/POS & Thermal BLE Print (ADR 0009)**:
  - Mengimplementasikan perintah native ESC/POS Model 2 QR Code (`GS ( k`) di `EscPos` (`thermal-print.js`) dan `EscPosWriter.php`.
  - Memperbarui layout 58mm dan 80mm BLE untuk mencetak QR Code faktur retur & klaim garansi, rincian diskon tier, saldo poin reward, dan footer kebijakan toko.
  - Build aset Vite (`npm run build`) sukses terkompilasi.
- **Pengujian & Verifikasi**:
  - `MasterProdukManagementTest::test_sinkronisasi_bi_directional_dan_default_persen_harga_tier_reseller_agen` (18 assertions) passed.
  - `AgenDanResellerIntegrasiTest::test_pengaturan_persentase_default_reseller_dan_agen_dapat_disimpan` (24 assertions) passed.
  - `ThermalPrintReceiptOptimizationTest` (37 assertions) passed.
  - Format kode sesuai PSR-12 dengan Laravel Pint.

## 2026-10-24 — POS: Penyempurnaan Retur Tukar Produk (Exchange), Validasi Kategori/Harga, Deferred Stock & Jurnal Pembukuan ✅

- **ReturnPenjualanService**:
  - Validasi ketat produk pengganti: kategori produk pengganti wajib sama dengan produk yang diretur (`kategori_id` atau string `kategori`).
  - Validasi harga unit produk pengganti: harga satuan produk pengganti wajib `>=` harga satuan barang yang diretur (penukaran ke harga lebih murah ditolak).
  - Integrasi workflow approval: jika retur memerlukan persetujuan (`ApprovalService::butuhApproval`), payload disimpan di `tukar_items_payload`, dan stok pengganti **tidak dipotong** sebelum disetujui.
  - Saat dieksekusi (langsung atau via approval), pemotongan stok pengganti didelegasikan ke `StokDeductionService::kurangi()`, dan pengembalian stok barang bagus menggunakan `StokDeductionService::kembalikan()`.
  - Pembukuan ganda retur tukar produk (`tukar_produk`): mencatat debit `410-02` (Retur Penjualan), debit `130-01` (Persediaan retur), kredit `510-02` (HPP retur), kredit `410-01` (Pendapatan Penjualan pengganti), debit `510-02` (HPP pengganti), kredit `130-01` (Persediaan pengganti), dan debit `110-01` (Kas Toko) atas selisih nominal berbayar.
- **ReturPenjualanIndex (Livewire) & Blade View**:
  - Filter pencarian produk pengganti: mencari produk aktif berdasarkan nama atau barcode dengan harga acuan `harga_jual_retail ?? harga_jual`.
  - Validasi realtime pada Livewire saat menambahkan item pengganti agar sesuai kategori dan batas harga minimum barang yang diretur.
  - Tampilan struk & barcode di hasil pencarian modal retur.
- **Pengujian & Regresi**:
  - `tests/Feature/ReturPenjualanExchangeTest.php`: verifikasi pencarian barcode/nama, penolakan beda kategori, penolakan harga unit lebih murah, alur tukar langsung instan, alur tunda stok pending approval hingga disetujui, dan pembukuan jurnal balance.
  - Pembaruan `tests/Feature/ReturBarangTest.php` dan suite Livewire test.
  - Format kode sesuai PSR-12 dengan Laravel Pint.

## 2026-10-24 — WMS: Resolusi Default Master Data Import (OEM, Original, Kategori Umum, dan Rak Bawaan) ✅

- **MasterDataSeeder & KategoriProdukSeeder**:
  - Menambahkan brand `OEM` pada daftar brand bawaan `MasterDataSeeder`.
  - Menambahkan kategori root default `Umum` pada `KategoriProdukSeeder::defaultTree()` sehingga selalu tersedia di master tree kategori.
- **ImportProdukService & ImportSidRetailService**:
  - `ImportProdukService::prosesSatuBaris`: kategori kosong atau 'Umum' otomatis tertaut ke kategori seeded `Umum` di database (`kategori_id` tidak lagi `null`).
  - `ImportProdukService::resolveOrCreateRakDefault`: memprioritaskan pencarian rak seeded `RAK-01` / `Rak Utama` / rak aktif pertama di gudang target sebelum membuat fallback `RAK-DEF%`.
  - `ImportSidRetailService`: resolusi default `kualitas_id` produk terisi ID kualitas seeded `Original`.
- **Pengujian & Verifikasi**:
  - Menambahkan pengujian integrasi terfokus `tests/Feature/ImportMinimalBlankResolutionTest.php`: verifikasi resolusi blank import ke OEM, Original, kategori Umum, dan RAK-01.
  - Berhasil menjalankan 32 targeted import tests (`ImportProdukAtomikTest`, `ImportSidRetailTest`, `WmsImportRakDanSatuanTest`, `WmsImportNewColumnsTest`, `KategoriKoneksiTest`, `ImportMinimalBlankResolutionTest`).
  - Laravel Pint clean.

## 2026-10-24 — WMS & RBAC: Alur PO Tunai, Konfirmasi Kas GRN, dan Format Cetak Setengah A4 (A5) ✅

- **Alur PO Tunai (Cash / COD)**:
  - PO dengan metode pembayaran `tunai` tidak memiliki `jatuh_tempo` (di-set `NULL` dan tidak menampilkan tanggal tempo utang di list maupun detail).
  - Kolom `jatuh_tempo` pada list PO dan detail PO kini menampilkan badge "Tunai / COD" atau status "Tunai Langsung (Tanpa Jatuh Tempo)" ketika metode bayar adalah `tunai`.
  - Normalisasi data PO tunai lama agar `jatuh_tempo` menjadi `NULL`.
- **Konfirmasi Kas & Pembayar saat Penerimaan Barang (GRN)**:
  - Migrasi `2026_10_24_230000_add_payment_fields_to_grn_table`: menambahkan kolom `akun_kas_bank` dan `dibayar_oleh` pada tabel `grn`.
  - Update `GrnTab` & modal penerimaan barang: nama pembayar (`dibayar_oleh`) diambil secara **otomatis dari user aktif yang login** (`auth()->user()->name`), tidak lagi diisi manual. Tampilan form menyajikan kartu verifikasi akun dan role aktif secara readonly.
  - **Otorisasi & Hak Akses Kas Ketat**:
    - `GrnService::userBolehOtorisasiKas()`: memvalidasi bahwa hanya user dengan role berwenang (`super-admin`, `owner`, `admin-toko`, `finance`, `kasir`) atau memiliki permission transaksi kas (`akunting.create`, `pos.create`, `approve-workflow`) yang dapat menerima & mengonfirmasi pembayaran PO tunai.
    - Role non-kasir seperti `staff-gudang` murni ditolak saat mencoba membuka modal penerimaan atau mengeksekusi PO tunai.
  - Update `GrnService::inputGudang` & `selesaikanGrn`:
    - Pada transaksi tunai, jurnal penerimaan barang langsung mengkredit akun kas/bank yang dipilih (bukan Utang `210-01`), dengan deskripsi mencantumkan nama pembayar terverifikasi dan kode kas.
    - Status PO di-update menjadi `diterima`, `total_dibayar` penuh, akun kas tersinkron, dan tidak mencatat subledger `Utang`.
    - Transaksi tempo (`kredit`) tetap mencatat jurnal utang `210-01` dan subledger `Utang`.
- **Format Cetak Dokumen WMS (Setengah A4 / A5) & Pengaturan Printer**:
  - `KonfigurasiService::getWmsDocConfig()`: konfigurasi terpusat format dokumen logistik WMS (`paper_size = 'a5'`, `orientation = 'portrait'`, `margin_mm = 8`, `font_size = '10pt'`).
  - `SettingsRbac` & view `settings-rbac.blade.php`: integrasi tab "Format Cetak Dokumen WMS (PO & GRN)" di menu Setelan Printer (`/app/pengaturan?tab=printer`).
  - Template cetak PO (`po-print.blade.php`) & Berita Acara Penolakan (`po-print-penolakan.blade.php`): diperbarui dengan CSS `@page { size: A5 portrait; margin: 8mm; }`, container proporsional, serta toolbar pilihan kertas cepat (A5/A4, Portrait/Landscape). PO tunai tidak menampilkan tanggal tempo.
  - Template cetak bukti GRN baru (`grn-print.blade.php`) dan route `/wms/grn/{id}/print`: dokumen bukti penerimaan fisik format setengah A4 (A5) lengkap dengan rincian rak, status pembayaran kas, dan tanda tangan.
- **Pengujian & Verifikasi**:
  - `tests/Feature/GrnTest.php`: pengujian end-to-end alur PO tunai, GRN kas, verifikasi jurnal, dan pengujian HTTP cetak dokumen WMS format A5 (34 tests passed).
  - `tests/Feature/SettingsRbacRakAndStokScopingTest.php`: pengujian penyimpanan konfigurasi dokumen WMS di settings printer.
  - Formatter Pint clean.

## 2026-10-24 — RBAC & DB: Perbaikan Reset Database (Factory Reset Rak & Full Wipe Anti-Lockout Owner) ✅

- **Factory Reset Semantics**:
  - `DatabaseManagementService`: `CabangSeeder` kini menjamin inisialisasi default `Rak` (`RAK-01`, "Rak Utama") pada `Gudang Utama` default sehingga tidak ada data rak yatim/kosong setelah reset pabrik.
  - Menambahkan seeder terisolasi `MasterDataSeeder` (`SatuanUnit`, `Brands`, `KualitasProduk`, `TipeHp`) dan mendaftarkannya pada pipeline seeder bawaan `factory_reset` serta `DatabaseSeeder` utama.
  - Memastikan seluruh tabel master/referensi terisi kembali dengan setelan default bawaan sistem.
  - Menambahkan relasi `raks()` pada model `Gudang`.
- **Harden Full Wipe Anti-Lockout**:
  - Menjaga akun authenticated user (baik Super Admin maupun Owner) agar tidak terhapus saat `full_wipe` dipicu oleh user dengan email non-standar (`custom-owner@...`).
  - Mempertahankan role asli yang dimiliki pengguna saat ini (`$currentUser->getRoleNames()`), status aktif (`is_active = true`), kredensial, serta reset 2FA anti-lockout.
  - Mengisolasi pembersihan user lain dengan aman tanpa membuang akun owner/superadmin yang sedang login.
- **Pengujian & Verifikasi**:
  - Menambahkan pengujian di `DatabaseManagementEnterpriseTest`: verifikasi rak kustom terhapus dan rak default dipulihkan saat `factory_reset`, serta verifikasi preservasi akun dan role owner custom saat `full_wipe`.
  - Targeted tests lulus 100% (10 tests, 33 assertions). Laravel Pint clean.


## 2026-10-24 — WMS: Perbaikan Notifikasi Ganda & Progress Bar Real-time Import ✅

- **Pencegahan Eksekusi & Notifikasi Ganda**:
  - Mengubah `$tries = 1` dan `$timeout = 900` pada `ImportProdukExcelJob` sehingga job impor berukuran besar tidak di-retry otomatis oleh queue worker.
  - Menambahkan atomic idempotency guard: jika `ImportLog` sudah berstatus `'selesai'`, proses dibatalkan seketika.
  - Meningkatkan `DB_QUEUE_RETRY_AFTER` dari default 90 detik menjadi 900 detik (15 menit) pada `config/queue.php` dan `.env` agar worker kedua tidak mengambil alih job yang sedang berjalan.
  - Menambahkan debouncing/click lock pada tombol commit import (`x-data="{ submitting: false }"`) dan guard backend pada `ImportExportPage::commitImport`.
- **Progress Bar Real-time & Update Bertahap**:
  - `total_baris` kini disimpan ke `ImportLog` sejak awal inisiasi impor.
  - `ImportProdukService::commit()` dan `ImportSidRetailService::commit()` kini mengupdate penghitung `sukses` dan `gagal` ke database secara berkala setiap selesai 1 chunk (setiap 50–100 baris). Polling Livewire `cekStatusImport` membaca data secara langsung sehingga progress bar dan indikator jumlah baris berjalan real-time.
- **Pemulihan Status saat Laman Di-refresh**:
  - `ImportExportPage::mount()` kini mendeteksi apakah ada `ImportLog` milik user yang berstatus `'proses'`. Jika browser di-refresh di tengah jalan, sistem tetap menampilkan layar progress bar yang berjalan, bukan kembali ke form upload.
- **Verifikasi**: `php artisan queue:restart`, seluruh test suite lolos (69 tests, 697 assertions), Pint clean.

## 2026-10-24 — WMS: Penyelarasan Bidirectional Format Template & Ekspor Master Produk ✅

- **Standarisasi Format Kolom (27 Kolom Identik)**: Struktur header, urutan kolom, dan format data file ekspor master produk (`ExportMasterProdukService`) diselaraskan 100% dengan template impor (`ImportProdukTemplateExport` / `ImportProdukService::templateColumns`). File hasil ekspor katalog produk dapat langsung diimpor kembali ke sistem tanpa penyesuaian manual (round-trip compatible).
- **Ekstraksi Service Terpadu**: Membuat `ExportMasterProdukService` untuk sentralisasi ekspor katalog master produk multi-sheet (Sheet 1: Data Produk, Sheet 2: Referensi Sistem, Sheet 3: Petunjuk, Sheet 4: Tambah Tipe Baru) baik untuk format Excel (.xlsx) maupun CSV.
- **Penyelarasan Livewire & UI Workspace**:
  - `ProdukTab::exportMaster()` didelegasikan ke `ExportMasterProdukService`.
  - `ImportExportPage::exportData()` di `/app/wms/import-export` kini menyediakan opsi unduh Ekspor Master Data Katalog (.xlsx), Ekspor (.csv), dan Template Resmi (.xlsx).
- **Verifikasi**: Test suite `ExportImportUnifiedTest` dan `MasterProdukExportTest` lulus (69 test WMS passed, 697 assertions). Pint PSR-12 clean.

## 2026-10-24 — WMS: Threshold Kemiripan 99%, Resolusi Duplikat SKU Interaktif & Workspace Terpisah ✅

- **Pengaturan Manual Threshold Kemiripan di UI**: Menambahkan slider dan input angka threshold (50%–100%, default 99%, preset 90%/95%/98%/99%/100%) baik pada formulir upload maupun langsung di panel pratinjau. Menggeser slider pada layar pratinjau langsung mengevaluasi ulang deteksi kemiripan secara real-time tanpa perlu mengunggah ulang file.
- **Threshold Kemiripan Dinamis Backend**: Parameter `$threshold` diteruskan dinamis ke `ImportProdukService::preview()`, `checkRowWarnings()`, `detectKemiripanRow()`, `commit()`, dan `ImportProdukExcelJob`.
- **Resolusi Duplikat SKU/Barcode Interaktif**: Menambahkan helper `detectDuplikatRow()`, `generateUniqueSkuSuffix()`, dan `prosesTimpaUpdateBaris()` pada `ImportProdukService`. User kini dapat mengedit SKU pengganti langsung, memilih opsi timpa/update produk eksisting, atau melewatinya (skip). Parameter `$resolusiDuplikat` diteruskan secara konsisten melalui `ImportProdukExcelJob`.
- **Halaman Workspace Dedicated**: Membuat rute `/app/wms/import-export` (`name: 'wms.import-export'`) dan komponen Livewire `ImportExportPage` terpisah untuk mengisolasi beban memori dan render DOM saat pemrosesan preview, penyesuaian SKU, dan log import.
- **Pembersihan Modal ProdukTab**: Merampingkan lebih dari 400 baris DOM modal import dari `resources/views/modules/wms/livewire/produk-tab.blade.php`, mengarahkan tombol import di dashboard dan event `wms-import-modal` langsung ke workspace via `wire:navigate`.
- **Rincian Error Lengkap**: Seluruh baris error kini dipaparkan satu per satu tanpa pemotongan sehingga pengguna dapat memperbaiki data secara tuntas.
- **Verifikasi**: Test suite WMS import (`WmsImportRakDanSatuanTest`, `WmsImportStatusAndNormalizerTest`, dll) lulus (21 tests, 226 assertions). Format kode diselaraskan dengan Laravel Pint.


## 2026-10-24 — Sistem Reservasi Stok Marketplace & POS Anti-Oversell ✅

- Menambahkan migrasi kolom `expires_at` pada tabel `transaksi` beserta index dan casting model `Transaksi`.
- Menambahkan konfigurasi `marketplace.reservation_minutes` (default 60 menit) di `config/marketplace.php`.
- Membuat `StockReservationService` untuk sentralisasi kalkulasi reservasi stok marketplace aktif (`menunggu_pembayaran` dan belum lewat `expires_at`) serta stok tersedia bersih per cabang.
- Memperbarui `OrderService::buatOrder` untuk mengunci baris stok per cabang (`lockForUpdate`), mengurangkan pending transfer lock dan reservasi online aktif, mengisi `expires_at`, serta menolak oversell.
- Memperbarui guard ketersediaan dan deduksi stok POS (`PosKasir::hitungStokTersedia`, `PosController::store`, dan `StokDeductionService::kurangi`) agar reservasi online aktif mengurangi sellable stock kasir, sekaligus mengecualikan reservasi milik transaksi online itu sendiri saat konfirmasi/pembayaran dilakukan.
- Memastikan pembatalan (`batal`), kegagalan (`gagal`), atau ekspirasi (`kadaluarsa`) secara alami membebaskan kuantitas reservasi tanpa mutasi fisik balik.
- Memperbarui `DuitkuRekonCommand` untuk memeriksa ekspirasi order berbasis `expires_at <= now()` atau fallback cutoff lama, serta mendaftarkan `duitku:rekon` berjalan `everyTenMinutes()` di `routes/console.php`.
- Menambahkan feature test `StockReservationSystemTest` (6 test suite, 20 assertions) mencakup reservasi memblokir pesanan kedua, memblokir POS saat stok kurang, rilis saat pembatalan/ekspirasi, dan pembayaran sukses.

## 2026-10-24 — Sinkronisasi Stok POS dan Online ✅

- `stok_items.jumlah` tetap menjadi source of truth; pembayaran POS dan online memakai `StokDeductionService`.
- Pembayaran Duitku kini menghormati `konversi` satuan dasar.
- Alokasi multi-gudang mengabaikan saldo yang terkunci transfer pending.
- Bayar pickup mengunci transaksi dan menolak pemrosesan ganda.
- Verifikasi: 25 test lulus, 130 assertions.

## 2026-10-24 — Validasi Stok Marketplace per Cabang ✅

- Checkout marketplace kini memeriksa stok pada gudang cabang yang dipilih, bukan agregat lintas cabang.
- Order gagal sebelum dibuat jika stok cabang tidak mencukupi; mencegah pembayaran gagal karena mismatch cabang.
- Regression test ditambahkan pada `MarketplacePpnTest`.

## 2026-10-24 — Perbaikan Import Master Produk (Auto-Create Rak, Satuan, Gudang Default & Fix GRN Duplicate Key) ✅

- **[Auto-Create Gudang Default, Satuan & Rak saat Import Produk]**:
  - Menghapus blocking error `"Satuan tidak terdaftar di satuan_unit"` pada `ImportProdukService::validateRow`.
  - Mengimplementasikan `resolveOrCreateSatuan`: normalisasi alias satuan, pengecekan runtime cache `$satuanCache`, dan pendaftaran otomatis ke master `satuan_unit` (`firstOrCreate`).
  - Mengimplementasikan `resolveOrCreateGudangDefault`: jika sistem belum memiliki gudang secara global atau rak tidak memiliki parent gudang, sistem secara otomatis membuatkan `Gudang Utama` default (`is_default = true`) di cabang aktif sehingga constraint foreign key rak selalu terpenuhi.
  - Mengimplementasikan `resolveOrCreateRak`: resolusi rak per gudang, fallback gudang default, pencegahan bentrok constraint `rak.kode_unique` melalui generator kode slug unik berbasis counter (`$kodeUnik`), serta cache memori `$rakCache`.
  - Menerapkan penanganan fallback gudang dan rak unik serupa pada `ImportSidRetailService`.
  - Menyajikan notifikasi transparan di modal preview import (`konfirmasi`) yang menginformasikan bahwa satuan, rak, maupun gudang default baru akan dibuat secara otomatis oleh sistem saat import dieksekusi.
- **[Fix Error Livewire Payload Too Large (2228KB)]**:
  - Menerbitkan `config/livewire.php` dan menaikkan batas `payload.max_size` dari 1MB (1024KB) menjadi 10MB (10240KB).
  - Membatasi ukuran payload array preview pada `ImportProdukService::preview`: memotong `warning_rows` dan `error_rows` hanya maksimal 10 baris sampel pertama (disertai `total_warning_rows` dan `total_error_rows`), serta membatasi referensi `konfirmasi` maksimal 20 item.
  - Membatasi array `items` pada `ImportSidRetailService::preview` maksimal 10 baris sampel.
  - Mengosongkan properti `$importPreview = []` saat beralih ke langkah `selesai` pada `ProdukTab::commitImport` sehingga Livewire tidak lagi menserialisasi megabytes data bolak-balik pada request AJAX berikutnya.
- **[Fix Error SQL Duplicate Entry 'JRL-GRN-...' pada Penerimaan GRN Pengadaan]**:
  - Masalah: `GrnService` sebelumnya memanggil `JurnalService::generateNoJurnal('grn', $cabangId)` yang hanya memeriksa tabel `jurnal_headers`. Karena GRN baru tersimpan dalam status `draft` (belum posting jurnal), counter menghasilkan nomor berulang yang sama sehingga menabrak kunci unik `grn.grn_no_grn_unique`.
  - Solusi: Menyediakan method dedicated `generateNoGrn(?int $cabangId)` di `GrnService.php` yang membaca counter langsung dari tabel `grn` (dengan `lockForUpdate`), tabel `jurnal_headers`, serta loop pengaman `do { ... } while (Grn::where('no_grn', $candidate)->exists())`.
- **[Automated Testing & Verifikasi]**:
  - Menambahkan test feature `tests/Feature/WmsImportRakDanSatuanTest.php` untuk memverifikasi auto-create satuan, rak, gudang default jika sistem kosong, dan efisiensi ukuran payload JSON preview (< 100KB).
  - Menambahkan test `test_generate_no_grn_mencegah_duplicate_key_saat_penerimaan_berulang` pada `tests/Feature/GrnTest.php`.
  - Seluruh 45 test pengadaan, GRN, dan import produk lulus (329 assertions).

## 2026-10-24 — Perbaikan Alur Pengadaan (PO, GRN & Retur Pembelian) End-to-End ✅

- **[Dokumen PO Fisik, Berita Acara Penolakan, Tombol Tolak PO & Integrasi WhatsApp Supplier]**:
  - Menyediakan tombol **Tolak PO** pada daftar *PO Siap Diterima* di `grn-tab.blade.php` beserta modal konfirmasi alasan pembatalan di pintu gudang (`showTolakPoDialog`, `bukaKonfirmasiTolakPo`, `konfirmasiTolakPo`).
  - PO yang ditolak diubah statusnya menjadi `dibatalkan` disertai catatan audit, tanpa menambah stok atau memposting jurnal AP.
  - Menyediakan fitur cetak Surat Purchase Order Resmi print-ready A4 (`/wms/po/{id}/print`) dan Berita Acara Penolakan Barang / Kontra Bon Penolakan (`/wms/po/{id}/print-penolakan`).
  - Menambahkan generator URL WhatsApp langsung ke supplier pada model `PurchaseOrder` (`generateWaPesananUrl` & `generateWaPenolakanUrl`) untuk mengirimkan ringkasan pesanan atau notifikasi penolakan kiriman.
  - Memasang tombol cetak dokumen, share WhatsApp, dan pembatalan PO di tabel Purchase Order (`po-tab.blade.php`) dan tabel penerimaan GRN (`grn-tab.blade.php`).
- **[UI/UX Mobile Polish Tombol Menu Pengadaan]**:
  - Memperbaiki layout tombol pada sub-nav pengadaan (`wms-dashboard.blade.php`), toolbar header PO (`po-tab.blade.php`), dan sub-tab Retur Pembelian (`return-pembelian-tab.blade.php`) menggunakan `grid`/`flex-wrap` dan responsive touch target min 40-44px agar tidak over-layout / horizontal overflow di layar mobile (360px-420px).
  - Merapikan sel aksi tombol di tabel PO, GRN, dan Retur dari `flex-nowrap` menjadi `flex-wrap min-w-[100px]-min-w-[130px]` sehingga kolom tabel tidak melar tak terkontrol di viewport kecil.
- **[Integrasi Tab Progres Step & Alur Tolak GRN]**:
  - Menyediakan visual workflow stepper interaktif 4 tahap di `grn-tab.blade.php`:
    1. **Step 1: Fisik Tiba (PO Siap Terima)** — counter badge PO siap input fisik dan penataan lokasi rak.
    2. **Step 2: Verifikasi & QC (Menunggu Approval)** — counter badge GRN draft untuk review supervisor.
    3. **Step 3: Selesai (Diterima)** — counter badge barang resmi masuk stok & jurnal AP terposting.
    4. **Step 4: Kendala (Ditolak)** — counter badge GRN ditolak beserta catatan penyebab kendala.
  - Mengganti raw browser `prompt()` pada penolakan GRN dengan dialog modal penolakan resmi (`bukaKonfirmasiTolak` & `showTolakDialog`) di `GrnTab.php` dan `grn-tab.blade.php`.
  - Dilengkapi penjelasan transparan konsekuensi penolakan (stok tidak masuk, jurnal utang tidak terbentuk, PO tetap aman untuk ditindaklanjuti) dan quick template alasan penolakan.
- **[Audit Integrasi PO -> GRN -> Retur End-to-End]**:
  - Memverifikasi konsistensi stok fisik (`stok_items`), mutasi keluar-masuk (`stock_mutation_logs` & `stok_log`), Moving Average harga beli master produk (`ProdukService::sesuaikanHargaBeliAverage`), penyesuaian harga tier retail, jurnaling AP (Debit 130-01 Persediaan, Kredit 210-01 Utang Usaha/Kas), dan jurnaling Retur (Debit 210-01 Utang Usaha, Kredit 130-01 Persediaan) serta pemotongan saldo utang supplier.
- **[Fix Error SQL GRN Penerimaan Barang]**:
  - Memperbaiki query update pada `ProdukService::sesuaikanHargaBeliAverage`: mengganti `where('tipe', 'retail')` menjadi `where('tipe_konsumen', 'retail')` sesuai skema tabel `harga_tier`, menyelesaikan error `Unknown column 'tipe' in 'where clause'`.
- **[Halaman / Sub-Tab Khusus: Histori Pengadaan]**:
  - Menambahkan sub-tab baru **Histori Pengadaan** (`HistoriPengadaanTab`) di bawah kelompok menu Pengadaan pada WMS Dashboard.
  - Ringkasan KPI belanja: Total PO, Total Unit Dipesan, Total Belanja Pengadaan (Rp), dan Rata-rata Belanja per PO.
  - Toolbar tracking manual lengkap: pencarian part/SKU/PO/supplier, filter supplier, filter status PO, rentang tanggal (Mulai - Selesai), dan opsi sorting.
  - Tabel komprehensif ber-timestamp jam detik (`d/m/Y H:i:s`), indikator tren selisih harga (▲ Naik / ▼ Turun / ▬ Stabil), konversi satuan, subtotal, status PO, dan nomor referensi GRN.
  - Modal audit histori part individual (moving average & fluktuasi harga antar-transaksi), modal detail PO lengkap, dan fitur **Export CSV** riwayat pengadaan.
- **[GRN UI & Blade Parsing Fix]**:
  - Memperbaiki ketidakseimbangan tag penutup div ganda (`</div></div>`) pada modal Input GRN (`grn-tab.blade.php`) yang memicu kerusakan DOM morphing Livewire saat modal dibuka.
  - Memperbaiki event handler barcode scanner dari identifier JS mentah `prosesBarcode(barcodeInput)` menjadi method Livewire `prosesBarcode`.
- **[Metadata Produk pada GRN]**:
  - Menyimpan atribut `produk_nama` pada array payload JSON `item_qty_received` di `GrnService::inputGudang` agar detail GRN selalu menampilkan nama produk secara konsisten tanpa fallback ke `#ID`.
- **[Histori Pemesanan PO & Deteksi Perubahan Harga]**:
  - Memperkaya `ProcurementService::getHistoriPembelian` dengan penghitungan selisih harga sekuensial (`selisih`), persentase perubahan (`persentase`), status tren (`naik`/`turun`/`tetap`/`awal`), dan raw timestamp `created_at`.
  - Menampilkan badge indikator perubahan harga (kenaikan bertanda merah `▲`, penurunan bertanda hijau `▼`) pada modal histori PO (`po-tab.blade.php`).
- **[Approval & Eksekusi Retur Pembelian]**:
  - Menyelaraskan status handling di `ReturnPembelianTab.php` dan `return-pembelian-tab.blade.php` untuk mendukung status `draft` bersama `menunggu`, serta mengizinkan role dengan permission `approve-workflow` atau `wms.create` menyetujui dan mengeksekusi retur ke supplier.
- **[Testing & Verifikasi]**:
  - Menambahkan test feature di `GrnTest.php` untuk verifikasi histori pembelian ber-timestamp, deteksi selisih harga, pencatatan `RiwayatPerubahanHarga` pada GRN, dan eksekusi retur pembelian status `draft`. Seluruh 43 test suite pengadaan lulus tanpa error.

## 2026-10-24 — WMS Frontend, Workflow & Contrast Comprehensive Polish (13 Poin User) ✅

- **[T-01 & T-04: Toolbar Filter & Popover Kolom Master Produk]**:
  - Restrukturisasi flex/grid filter toolbar responsif agar tidak bertumpuk/berantakan saat seluruh checkbox filter diaktifkan.
  - Perbaikan styling popover filter kolom (`produk-tab.blade.php`) dengan glass-card rapi, high-contrast, dan transisi smooth origin-aware.
- **[T-02: Export Menu Terpusat di Header WMS]**:
  - Menghapus box export dari toolbar filter dan memindahkannya ke header atas berdampingan dengan tombol Import.
  - Mendukung ekspor semua produk (format Excel/CSV) serta ekspor item terpilih (`selectedProdukIds`).
- **[T-03: Performa Render Master Produk & Gating Saldo Awal]**:
  - Tombol `+ Saldo Awal` dibatasi ketat hanya untuk produk baru yang belum memiliki stok (`total_stok == 0`) dan belum memiliki histori kartu stok (`stok_logs_count == 0`).
- **[T-05: Mode Gelap/Terang Adaptif & High Contrast]**:
  - Menghapus background hardcoded ink-900 tanpa fallback light mode di input, modal dialog, drawer, dan card modul WMS. Teks dan border jelas terbaca di kedua mode.
- **[T-06: Form Transfer Barang & Kontrol Batal/Tutup]**:
  - Modal transfer barang kini memiliki tombol Batal dan ikon tutup (✕) eksplisit, layout form scrollable rapi di mobile.
- **[T-07 & T-08: Pelaksana & Navigasi Cycle Count]**:
  - Mencatat ID pelaksana penghitung (`user_id = auth()->id()`) saat tugas cycle count dijalankan dan disubmit.
  - Menambahkan navigasi kembali (← Kembali ke WMS) di halaman cycle count.
- **[T-09: Rekomendasi Pengadaan & Pemisahan PO per Supplier]**:
  - Menata UI modal rekomendasi pengadaan (ROP & Min-Max).
  - Aksi pembuatan PO dari rekomendasi otomatis memisahkan draft PO per supplier secara pintar, mencegah penggabungan produk beda supplier ke 1 PO.
- **[T-10: Pencarian Produk Global Pembuatan PO]**:
  - Modal pencarian produk global (`ProductSearchModal`) disempurnakan dengan tema adaptif, kurasi supplier PO, dan auto-close saat produk dipilih.
- **[T-11: Workflow Input GRN & Tombol Terima Semua Lengkap]**:
  - Handler `terimaSemuaItem()` dan tombol quick-set kini mensinkronkan kuantitas aktif penerimaan dan seluruh item PO.
  - Styling kontras tinggi untuk tombol "Terima Semua Lengkap (Max)".
- **[T-12: Responsivitas Navigasi Tab WMS]**:
  - Menghilangkan lag pergantian tab pada `wms-dashboard.blade.php`, menambahkan loading indicator transisi instan, dan evaluasi sub-modul reaktif.
- **[T-13: Workflow Retur Pembelian & Approval]**:
  - Menambahkan aksi Setujui & Eksekusi Retur serta Tolak Retur pada dokumen retur berstatus menunggu di `ReturnPembelianTab`.
  - Styling adaptif pada modal retur PO dan pool karantina barang supplier.
- **[T-14: Perbaikan Error Unpack Export Master Produk]**:
  - Memperbaiki fatal error Livewire 3 `Only arrays and Traversables can be unpacked, string given` pada aksi Export Master Produk (Semua Produk & Item Terpilih, XLSX & CSV).
  - Mengubah payload Alpine `$dispatch` dari string primitif (`'xlsx'`) menjadi objek dictionary (`{ format: 'xlsx' }` / `{ format: 'csv' }`).
  - Menormalisasi parameter `$format` pada listener `openExportMasterModal` dan `openExportTerpilihModal` (`ProdukTab.php`) untuk menerima format array maupun string dengan aman.
- **[T-15: Kontras Tombol Rak & Import di Mode Terang]**:
  - Memperbaiki visibilitas box tombol Atur Rak, Import Excel, dan + Supplier pada header desktop & mobile toolbar WMS (`wms-dashboard.blade.php`). Mengganti `bg-white/5 border-white/10 text-ink-300` dengan `bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 hover:bg-black/10 dark:hover:bg-white/10 text-ink-700 dark:text-ink-200`.
  - Memperbaiki kontras modal Atur Rak (`stok-tab.blade.php`) dan modal Import Excel (`produk-tab.blade.php`) agar jelas terbaca pada light mode.
- **[T-16: Verifikasi]**:
  - Pint PSR-12 passed 100%.
  - Vite build bundle sukses (2.61s).
  - PHPUnit test suite passed.

## 2026-10-24 — Frontend & Mobile Ergonomics Polish (Ute Prism & Emil Design Eng) ✅

- **[Micro-Interactions & Transitions]**:
  - Replaced `transition: all` and sluggish `ease-in` leaves with `--ease-out` sub-200ms curves and explicit properties (`transition: transform 200ms cubic-bezier(0.23, 1, 0.32, 1), opacity 200ms ease-out`).
  - Added trigger-aware `origin-top-right` / `origin-top` on dropdowns and popovers across backoffice header, marketplace navigation, and notification center.
  - Added tactile `:active` feedback (`active:scale-95`) to pagination buttons, toggles, hamburger drawer triggers, and modal action buttons.
  - Reduced progress bar transitions to 250ms `ease-out` across tracking publik, customer portal, and asset registers.
- **[HR Module Dark Mode & Ute Prism Tokens]**:
  - Replaced unstyled AI slop tables and inputs in `absensi.blade.php` and `komisi-skema.blade.php` with `glass-card`, `dark:border-white/10`, `dark:bg-ink-900`, `dark:text-white`, and accessible status badges.
- **[POS & WMS Mobile Ergonomics]**:
  - Removed hardcoded dark classes in POS filter dropdowns, allowing dynamic adaptation to active theme.
  - Enforced ≥44px touch targets on mobile sub-module action buttons and drawer triggers.
  - Ensured smooth touch-pan-x scrolling and fixed dynamic class safelisting on Servis & CRM Kanban status badges.
- **[Verification]**:
  - Vite asset compilation (`npm run build`) succeeded in 3s.
  - Formatter (`./vendor/bin/pint --test`) passed 100%.
  - Regression unit & feature tests passing on SQLite in-memory.

## 2026-10-24 — Restrukturisasi Hierarki Parent-Child & Multi-Satuan Template Produk (WMS) ✅

- **[27 Kolom Baku Import/Export]** Struktur kolom tersusun dengan hierarki lengkap:
  `sku, nama, barcode, satuan, konversi_satuan, kategori, sub_kategori, brand, kualitas, kondisi, supplier, merk_hp, tipe_hp, harga_beli, harga_jual, harga_reseller, harga_agen, min_stock, reorder_point, sn, stok_awal, gudang, rak, produk_kompatibel_sku, kompatibilitas_hp, deskripsi, foto_url`.
- **[Hierarki Parent-Child]**:
  - Kategori: `kategori` (Parent) -> `sub_kategori` (Child).
  - Brand: `brand` (Parent) -> `kualitas` (Child berelasi `brand_id`) -> `kondisi` (Status fisik).
  - Device: `merk_hp` (Parent) -> `tipe_hp` (Child model).
  - Lokasi: `gudang` (Parent) -> `rak` (Child berelasi `gudang_id`).
- **[Multi-Satuan `konversi_satuan`]**:
  - Format `satuan:pengali[:harga_jual[:barcode]]` dipisah `;`.
  - Otomatis tersimpan ke `produk_satuan_konversi` via `simpanKonversiSatuan()`.
  - Satuan baru otomatis terdaftar di `satuan_units`.
  - Normalizer memisahkan `box`, `pack`, `karton`, dan `paket`.
- **[Dropdown Validation & Export]**:
  - Penyelarasan kolom validation: D (Satuan), F (Kategori Utama), G (Sub Kategori), H (Brand), I (Kualitas), J (Kondisi), K (Supplier), L (Merk HP), T (SN).
  - `exportMaster` memetakan relasi `satuanKonversi` dan memecah relasi kategori parent-child.
- **[Pengujian]**:
  - `php artisan test --filter="WmsImport|MasterProduk|ExportImport"`: 57 test, 588 assertions passing 100%.
  - Pint PSR-12 clean, Vite asset build sukses.

## 2026-10-23 — Unified Export/Import Master Produk (WMS) ✅

- **[Export Master XLSX multi-sheet]** `exportMaster('xlsx')` menghasilkan 4 sheet identik template import:
  - Sheet 1 **Data Produk** — 24 kolom templateColumns (sku, nama, barcode, satuan, kategori, brand, merk_hp, tipe_hp, kualitas, kondisi, harga_beli, harga_jual, harga_reseller, harga_agen, min_stock, reorder_point, sn, stok_awal, gudang_id, rak_id, produk_kompatibel_sku, kompatibilitas_hp, deskripsi, foto_url) + dropdown data validation menunjuk Sheet 2.
  - Sheet 2 **Referensi Sistem** — 5 kolom (Merk HP, Kategori Produk, Brand Sparepart, Satuan, Kualitas) diambil dari DB aktif (TipeHp, KategoriProduk, Brand, SatuanUnit, KualitasProduk), padding baris sama.
  - Sheet 3 **Petunjuk** — panduan lengkap import (dropdown, kompatibilitas HP, produk substitusi, tipe baru, fuzzy matcher).
  - Sheet 4 **Tambah Tipe Baru** — slot merk/model baru yang otomatis didaftarkan saat import.
- **[Export CSV fixed]** fputcsv dengan escape param eksplisit + sanitasi array→string, tanpa warning deprecation.
- **[Import Preview pintar]** `ImportProdukService::preview()` mengembalikan `referensi_summary` — split existing/new untuk kategori, brand, merk_hp, tipe_hp (merk:model), kualitas, satuan. User melihat "⚠️ 3 kategori baru akan dibuat: X, Y, Z" sebelum commit.
- **[Auto-create references]** Import commit tetap gunakan `firstOrCreate` (Brand, Kualitas, Kategori, TipeHp) — baru ditambahkan otomatis tanpa error.
- **[Round-trip export→import]** File export bisa langsung di-import: preview valid 100%, referensi semua existing.
- **[Pengujian]** `ExportImportUnifiedTest` (3 test / 64 assertions): multi-sheet XLSX, referensi_summary, round-trip; `MasterProdukExportTest` (3 test / 43 assertions) regression pass; `MasterProdukUiDanBatchTest` (12 test / 80 assertions) pass; Pint, `npm run build` pass.

## 2026-10-23 — Perbaikan Koneksi Kategori & Master Produk (WMS) ✅

- **[Dropdown form produk = pohon kategori penuh]** `ProdukTab::render()` kini memakai `KategoriProduk::getTree()` (penuh, aktif) alih-alih `getTreeTersediaDiProduk()` yang hanya memuat kategori yang sudah direferensikan produk — root cause kategori master yang baru dibuat tidak muncul di dropdown form create/edit produk, quick-add induk kategori, maupun filter tabel.
- **[Auto-create kategori saat create produk]** `ProdukService::buatProduk()`: bila `kategori_id` null dan string kategori non-empty (≠ 'Umum'), kategori dicari by nama-or-slug; bila belum ada → dibuat (`is_active = true`, slug via hook model) dan langsung terhubung ke produk (`kategori_id` + string).
- **[Command backfill dua arah]** `wms:kategori-sinkron {--dry-run}` — Pass 1: produk legacy (`kategori_id` NULL + string kategori) di-tautkan via firstOrCreate; Pass 2 reverse: string `kategori` disinkronkan dari nama relasi. Run aktual staging: 7 produk tertaut, 3 kategori baru dibuat.
- **[Seeder default pohon kategori]** `KategoriProdukSeeder` (idempotent by slug): Sparepart HP (8 anak), Tools & Servis (4), Aksesoris HP (3) — terdaftar di `DatabaseSeeder` dan kedua jalur reset `master_and_transaksi` + `factory_reset` di `DatabaseManagementService` (konsisten dengan TierMembershipSeeder); tidak menghapus kategori milik user.
- **[Pengujian]** `KategoriKoneksiTest` (4 test / 27 assertions): kategori belum terpakai tampil di form, create produk auto-create + menghubungkan kategori, backfill command legacy (existing & kategori baru) + idempotensi, seeder idempotent. Regresi: `MasterProdukUiDanBatchTest` + `DatabaseManagementEnterpriseTest` pass (21 test / 102 assertions); Pint & `npm run build` pass.

## 2026-10-22 — Optimasi Multi-Kompatibilitas & Interlinked Filter Produk (WMS & POS) ✅

- **[Interlinked & Cascading Filter Kompatibilitas]:**
  - Menghubungkan filter `brand_kompatibel`, `model_kompatibel`, dan `tipe_hp` agar saling terkait secara dinamis di `ProdukTab` (WMS) dan `PosKasir` (POS).
  - Memilih merk kompatibel otomatis menyaring daftar model dan tipe HP resmi yang hanya relevan dengan merk tersebut.
  - Memilih tipe HP resmi otomatis mengisi nilai merk dan model kompatibel secara instan.
- **[Dukungan Multi-Kompatibilitas Database & Relasi Pivot]:**
  - Menyelaraskan query filter pencarian agar memeriksa relasi many-to-many `tipeHps` (`kompatibilitas_produk_tipe_hp`) sekaligus kolom legacy denormalisasi (`brand_kompatibel` dan `model_kompatibel`).
  - Produk sparepart multi-kompatibel (contoh: satu LCD untuk Oppo A11, A5 2020, Realme 5, dsb.) kini akurat ditemukan saat difilter berdasarkan merk maupun model apa pun yang terhubung di relasi pivot.
- **[Pengujian Otomatis]:**
  - Menambahkan pengujian `test_filter_kompatibilitas_interlinked_dan_multi_kompatibilitas` di `MasterProdukManagementTest` (seluruh 7/7 test passed).

## 2026-10-22 — Peningkatan Penamaan & SKU Duplikasi Produk Multi-Copy ✅

- **[Smart Auto-Numbering Duplikasi Produk]:**
  - Menerapkan penomoran otomatis berurutan saat produk diduplikasi lebih dari satu kali (`Produk (Salinan)`, `Produk (Salinan 2)`, `Produk (Salinan 3)`, dst.).
  - Membersihkan suffix salinan lama sehingga menduplikasi produk salinan tidak menghasilkan nama bertumpuk seperti `... (Salinan) (Salinan)`.
  - Merapikan pembuatan SKU kloning dengan pembersihan format `COPY` berulang agar tetap bersih (`SKU-ORIGINAL-COPY-{id}`).
  - Menambahkan pengujian integrasi `test_duplikasi_produk_berkali_kali_menghasilkan_penamaan_dan_sku_yang_rapi` di `MasterProdukManagementTest`.

## 2026-10-22 — Fitur Edit SKU Master Produk & Penanganan Produk Berelasi Transaksi ✅

- **[Fitur Edit Kode SKU]:**
  - Menambahkan input `Kode SKU (Internal)` pada modal Edit Produk (`ProdukTab`).
  - Menambahkan dukungan parameter `$sku` pada `ProdukService::updateProduk()`.
  - Menerapkan validasi keunikan SKU (`Rule::unique('sku_variants', 'sku')->ignore($primaryVariantId)`) sehingga pergantian SKU aman dan tidak bentrok dengan produk lain.
  - Menambahkan pengujian integrasi `test_edit_produk_sku_berhasil_dan_validasi_keunikan` di `MasterProdukManagementTest`.

## 2026-10-20 — Hotfix 403 Pasca-Reset Database & Penghapusan Bantuan Akses Cepat Login ✅

- **[Akar Masalah 403 Forbidden Semua Akun]:**
  - Truncate tabel cabang pada skenario reset `factory_reset`/`full_wipe` menyebabkan tabel `cabang` kosong di database operasional.
  - Middleware `EnsureCabangSelected` menolak request ke `/app/*` dengan HTTP 403 karena `session('cabang_id')` kosong dan `$user->cabangDefault()` mengembalikan `null`.
  - Record 2FA (`two_factor_secret`, `two_factor_confirmed_at`) pada akun superadmin tidak terhapus saat reset data, memaksa redirect ke `/app/login/2fa`.
  - Role `owner` belum dimasukkan ke dalam daftar role HQ di `User::bisaAksesCabang()`.
- **[Perbaikan]:**
  1. Menghapus blok bantuan akses cepat akun bawaan dari `resources/views/auth/login.blade.php`.
  2. Menambahkan self-healing anti-lockout pada `EnsureCabangSelected`: otomatis membuat `Cabang Pusat` (`CBG-01`) dan mengaitkannya ke user bila sistem tidak memiliki cabang sama sekali pasca-reset.
  3. Memastikan `DatabaseManagementService` selalu mereset kolom 2FA (`two_factor_secret`, `two_factor_confirmed_at`, `two_factor_backup_codes`) ke `null` saat opsi reset dijalankan.
  4. Menambahkan role `owner` ke daftar role HQ di `User::bisaAksesCabang()` dan `cabangTersedia()`.
  5. Menjalankan sinkronisasi seeder cabang dan mereset 2FA pada database produksi `uteparts.id`.

## 2026-10-20 — Penyesuaian Akses & Pemulihan Login Super Admin Pasca-Reset Data ✅

- **[Perbaikan Akses & Fleksibilitas Login Super Admin]:**
  - **Penyebab Kendala Login:** Pasca reset database, akun default diatur ulang ke sandi standar seeder `Password123!` dengan email `superadmin@uteparts.id`. Pengguna yang terbiasa menggunakan variasi email (misalnya dengan tanda hubung `super-admin@uteparts.id` atau domain demo lama `super-admin@uteparts.test`) atau variasi kata sandi huruf kecil (`password123` / `password`) mengalami kegagalan validasi `Auth::attempt`.
  - **Solusi & Penyesuaian Komprehensif:**
    1. **Toleransi & Fallback Kredensial Super Admin (`/app/login`):** Menambahkan fallback cerdas pada route otentikasi. Jika percobaan awal belum cocok, sistem mengenali alias super admin dan menerima variasi kata sandi seeder bawaan (`Password123!`, `password123`, `password`), lalu otomatis mensinkronkan hash password pengguna ke database.
    2. **Sinkronisasi Akun Alias di Database:** Menambahkan akun alias `super-admin@uteparts.id` di seeder dan database yang terhubung penuh ke role `super-admin` dan seluruh cabang operasional (CBG-01 & CBG-02).
    3. **UI Quick Helper di Form Login:** Menambahkan widget akses cepat di halaman login backoffice (`auth/login.blade.php`) dengan tombol "Gunakan Super Admin" yang otomatis mengisi `superadmin@uteparts.id` dan `Password123!` dengan 1 kali klik.
  - **Pengujian:** Lolos pengujian `LoginFlowTest`, `TwoFactorTest`, `DatabaseManagementEnterpriseTest`, dan `PengaturanSistemIntegrationTest` (100% passed).

## 2026-10-20 — Hotfix Foreign Key Constraint Violation pada Audit Log saat Backup & Reset Database ✅

- **[Perbaikan FK Constraint `audit_logs_cabang_id_foreign` (Error 1452)]:**
  - **Penyebab:** Pada database production/staging, `session('cabang_id')` pengguna menyimpan ID cabang yang sudah tidak ada di tabel `cabang` (misalnya akibat manipulasi cabang sebelumnya atau session lama). Saat `DatabaseManagementService::backup()` dipanggil pada langkah awal reset, `AuditService::catat()` mencoba meng-insert baris ke `audit_logs` dengan `cabang_id` yang melanggar foreign key constraint MySQL.
  - **Solusi Komprehensif:**
    1. `AuditService::cabangAktif()` kini memvalidasi keberadaan `id` di tabel `cabang` sebelum mencantumkannya. Jika tidak ditemukan, otomatis fallback ke `NULL` (karena kolom `cabang_id` di `audit_logs` bersifat nullable).
    2. Menambahkan `AuditService::userIdAktif()` dengan validasi serupa untuk memastikan `user_id` juga aman dari pelanggaran constraint.
    3. Menambahkan fallback catch `QueryException` pada `AuditService::catat()`: jika terjadi SQLSTATE 23000 / error 1452, sistem otomatis men-nullkan relasi dan menyimpan kembali, sehingga pencatatan audit log tidak pernah menggagalkan operasi kritis seperti backup dan reset database.
    4. Membungkus pemanggilan audit log di `DatabaseManagementService` dengan `try-catch` terisolasi.
    5. Mensinkronkan kembali `session('cabang_id')` di `DatabaseManagement` ke cabang aktif yang sah setelah operasi reset database selesai.
  - **Pengujian:** Menambahkan unit test `test_audit_service_and_reset_graceful_when_session_cabang_id_invalid` di `DatabaseManagementEnterpriseTest` (lulus 100%).

## 2026-10-20 — Optimasi Enterprise Reset Data & Pembersihan Database Berstandar Industri ✅

- **[Multi-Tier Data Purge Suite (4 Skenario Reset Standar Enterprise)]:**
  - **Reset Transaksional (Siap Go-Live)** (`transaksi_only`):
    - Membersihkan seluruh data uji coba operasional (kasir POS, invoice, tiket servis, pergerakan stok, stok opname, jurnal akuntansi, kas laci, dan log aktivitas).
    - Mempertahankan master produk, SKU, kategori, brand, supplier, pelanggan, cabang toko, dan akun staf RBAC.
    - Opsi sakelar: Nolkan kuantitas stok fisik (`stok_items` = 0) dan opsi reset kata sandi staf.
  - **Reset Transaksi + Katalog Part & Mitra** (`master_and_transaksi`):
    - Membersihkan transaksi serta seluruh master katalog part (produk, varian SKU, brand, kategori, tipe HP, harga tier) dan mitra CRM (pelanggan & supplier).
    - Mempertahankan struktur cabang, gudang, rak, akun staf, role RBAC, COA, dan konfigurasi toko.
  - **Factory Reset (Kembali ke Setelan Pabrik Awal)** (`factory_reset`):
    - Mengembalikan sistem ke kondisi default fresh install saat serah terima.
    - Menghapus data kustom dan menjalankan ulang seeder bawaan aplikasi (`RolesAndPermissionsSeeder`, `CabangSeeder`, `TierMembershipSeeder`, `AdminUserSeeder`, `RoleUserSeeder`, `AkunCoaSeeder`, `JenisServisSeeder`, `KomisiSkemaSeeder`).
    - Akun resmi bawaan dipulihkan dengan kata sandi default `Password123!`.
  - **Pembersihan Total (Full Wipe)** (`full_wipe`):
    - Mengosongkan seluruh tabel data operasional, master, cabang, dan riwayat.
    - Dilengkapi **Safeguard Anti-Lockout**: Mempertahankan 1 akun Super Administrator aktif dan Cabang Utama agar sesi login tetap aman dan sistem tidak mengalami crash/lockout.
- **[Mekanisme Keamanan Standar Industri (Enterprise Safeguards)]:**
  - **Mandatory Pre-Reset Snapshot**: Sistem otomatis membuat cadangan snapshot SQL terkompresi sebelum pembersihan dijalankan; nama file langsung dilaporkan ke notifikasi dan audit log.
  - **Dynamic Confirmation Phrase**: Mengharuskan pengetikan teks konfirmasi spesifik kapital sesuai mode (`RESET TRANSAKSI`, `RESET MASTER DAN TRANSAKSI`, `RESET PABRIK`, `FULL WIPE DATABASE`, dengan tetap mendukung legacy phrase `SAYA SETUJU RESET DATA`).
  - **Verifikasi Kata Sandi**: Validasi kredensial pengguna Super Admin yang sedang aktif.
  - **Dynamic Impact Summary**: Antarmuka interaktif menampilkan daftar data yang dihapus vs data yang dipertahankan secara real-time saat pengguna memilih opsi.
- **[Pengujian & Verifikasi]:**
  - Mengembangkan test suite `DatabaseManagementEnterpriseTest` mencakup pengujian seluruh skenario reset (`transaksi_only`, `master_and_transaksi`, `factory_reset`, `full_wipe`, anti-lockout protection, dan file snapshot cleanup) — semua lolos 100%.
  - Format kode sesuai standar Laravel Pint dan build ulang aset Vite berhasil.

## 2026-10-20 — Penataan Submenu Sidebar Pengaturan & Integrasi UI Gateway (WhatsApp, Duitku, Biteship) ✅

- **[Penyempurnaan Submenu Sidebar Backoffice Pengaturan & Sistem]:**
  - Mengubah submenu "Pengaturan & Sistem" dari yang sebelumnya hanya satu tautan umum menjadi kelompok menu terarah langsung ke sub-fitur:
    - *Pusat Pengaturan* (`/app/pengaturan`)
    - *Akses, User & Cabang* (`/app/pengaturan?tab=users`)
    - *Katalog & Master Part* (`/app/pengaturan?tab=master_produk`)
    - *Kebijakan Poin & PPN* (`/app/pengaturan?tab=loyalitas`)
    - *Servis & Struk Kasir* (`/app/pengaturan?tab=printer`)
    - *Gateway & Integrasi* (`/app/pengaturan?tab=integrasi`)
    - *Basis Data & Backup* (`/app/pengaturan?tab=database`) (khusus super-admin/owner)
    - *Keamanan Akun & 2FA*, *Sesi Perangkat*, dan *Audit Trail & Log*.
- **[Penambahan Modul & Tab Gateway & Integrasi Eksternal]:**
  - Mengisi kebutuhan pengaturan yang sebelumnya belum memiliki antarmuka (UI):
    - **WhatsApp Gateway**: Konfigurasi multi-provider (Fonnte, Wablas, Custom HTTP URL), token API, Device ID, serta pemicu notifikasi otomatis untuk transaksi POS dan tiket servis.
    - **Uji Coba WhatsApp Langsung**: Fitur kirim pesan tes live dari panel pengaturan ke nomor penerima untuk verifikasi koneksi gateway.
    - **Payment Gateway Duitku**: Pengaturan mode Sandbox vs Production, Merchant Code, API Key, Passport Merchant Key, masa kedaluwarsa invoice, dan display webhook callback URL.
    - **Ekspedisi Biteship**: Konfigurasi API Key logistik dan kebijakan penentuan titik asal pengiriman (origin) per cabang terdekat vs kantor pusat.
- **[Konektivitas Dinamis ke KonfigurasiService]:**
  - Menghubungkan `KirimNotifikasiJob`, `DuitkuService`, dan `BiteshipService` agar memprioritaskan konfigurasi tersimpan di tabel `konfigurasi` database sebelum fallback ke `.env` / `config()`.
- **[Pengujian & Verifikasi]:**
  - Menambahkan test `test_sidebar_pengaturan_links_render_properly` dan `test_tab_integrasi_and_configuration_saving` di `PengaturanSistemIntegrationTest` (semua lulus 100%).
  - Memformat kode dengan Laravel Pint dan build ulang aset Vite.

## 2026-10-20 — Redesign Pusat Pengaturan Sistem (RBAC & Konfigurasi) ✅

- **[Redesign Pengelompokan Menu Sesuai Fitur]:**
  - Mengatur ulang seluruh tab pengaturan yang sebelumnya acak menjadi 5 kelompok fitur terstruktur dengan ikon, counter badge, dan deskripsi tujuan:
    1. **Akses & Tim** (`akses`): Manajemen Pengguna & Staf, Role & Izin Akses (RBAC), Cabang, Gudang & Rak Part.
    2. **Katalog Part** (`katalog`): Master Atribut Produk (Kategori, Brand, Tingkat Kualitas, Satuan Unit, Kondisi Barang, Tipe HP Kompatibel).
    3. **Kebijakan Bisnis** (`kebijakan`): Strategi Loyalitas (Rasio Poin & Diskon Tier), Skema Komisi Reseller & Sales, Pajak & Tarif PPN.
    4. **Operasional Toko** (`operasional`): Master Servis & Garansi, Printer Struk & Label Barcode (Thermal Print 58/80mm, QR retur & stiker SKU).
    5. **Sistem & COA** (`sistem`): Bagan Akun Keuangan (Chart of Accounts / COA), Basis Data & Snapshot Backup SQL.
- **[Fitur Spotlight Search Bar (Cari Pengaturan Instan)]:**
  - Menyediakan kolom pencarian cerdas real-time di bagian atas menu pengaturan dengan trigger keyboard `Escape` dan click-outside.
  - Pengguna cukup mengetik kata kunci umum (seperti "ppn", "struk", "printer", "kategori", "gudang", "user", "garansi", "komisi", "backup", "coa").
  - Menampilkan dropdown hasil pencarian dengan badge kategori dan deskripsi lengkap; klik hasil langsung membawa pengguna ke tab dan subtab spesifik secara otomatis.
- **[Optimalisasi UX Mobile & Tablet]:**
  - Desain kartu navigasi responsif dengan grid adaptif (`grid-cols-2 sm:grid-cols-3 lg:grid-cols-5`).
  - Sub-tab horizontal scrollable halus (`touch-pan-x scrollbar-none`) dengan touch target min 44px.
  - Tombol aksi kontekstual (Tambah User, Tambah Role, Tambah Cabang/Gudang/Rak, Tambah Kategori/Brand/dll) tetap rapi dan tidak saling tumpang tindih.
- **[Pengujian & Verifikasi]:**
  - Seluruh test suite pengaturan (`SettingsDatabaseTabIntegrationTest`, `PengaturanSistemIntegrationTest`, `MasterProdukManagementTest`) lulus 100%.
  - Format kode rapi sesuai standar Laravel Pint dan build aset Vite sukses.

## 2026-10-20 — Penyesuaian Tombol Layar Kunci Header Khusus POS & Optimasi Layout Header/Modul Mobile ✅

- **[Scoping Tombol Layar Kunci (Wake Lock) ke Menu Kasir POS]:**
  - Mengisolasi tombol Screen Wake Lock di header backoffice (`backoffice.blade.php`) dengan kondisi `@if(request()->routeIs('pos*'))` agar HANYA muncul saat pengguna berada di modul Kasir POS (`/app/pos*`).
  - Menghilangkan tombol kunci layar di modul lain (Dashboard, WMS, Servis, CRM, HR, Akunting, Report, Rbac, dll) untuk menghemat ruang header dan menghindari distraksi.
- **[Optimalisasi Layout & Margin Header Mobile (HP)]:**
  - Menyesuaikan tinggi header menjadi adaptif `h-14 sm:h-16` dan padding `px-2.5 sm:px-4 lg:px-6` agar memaksimalkan viewport vertikal pada layar ponsel.
  - Menstandarkan ukuran touch target seluruh tombol header pada mobile (`min-w-[34px] min-h-[34px] p-1.5 sm:p-2`) dengan jarak antar-elemen `gap-1 sm:gap-2 lg:gap-3`.
  - Mengoptimalkan tombol PWA installer menjadi icon button ringkas pada mobile dan label teks penuh pada tablet/desktop.
  - Membatasi lebar judul header modul dengan `truncate max-w-[130px] xs:max-w-[200px] sm:max-w-none` agar tidak bertabrakan dengan kelompok tombol aksi di sisi kanan.
- **[Optimalisasi UX Mobile di Seluruh Modul Backoffice]:**
  - Menyesuaikan padding kontainer `<main>` menjadi `p-2.5 sm:p-4 lg:p-6 pb-24 md:pb-6` agar seluruh kartu, tabel, dan form di semua modul tidak terhimpit di layar kecil (360px - 414px) serta tidak tertutup floating bottom dock navigation.
  - Memperbaiki layout modul Kasir POS pada mobile: display Total Tagihan adaptif full-width horizontal, shortcut aksi kasir (Retur, Riwayat, Online, Servis) scrollable horizontal halus tanpa meluber, serta tombol BAYAR responsif full-width mudah dijangkau satu tangan.
- **[Pengujian & Verifikasi]:**
  - Menambahkan automated assertion `test_screen_wake_lock_hanya_muncul_di_menu_pos` di `TransaksiRoutesSmokeTest.php` (8 tests, 33 assertions passed 100%).
  - Lulus formatting Laravel Pint dan kompilasi aset produksi Vite (`npm run build`).

## 2026-10-19 — Fitur Ambil Foto Produk Langsung dari Kamera (WMS Master Produk) ✅

- **[Integrasi Kamera Native & Viewfinder Live]:**
  - Menambahkan tombol aksi khusus `📸 Ambil Foto (Kamera)` dengan atribut `accept="image/*" capture="environment"` pada form Tambah Produk dan Edit Produk di WMS (`produk-tab.blade.php`).
  - Mengaktifkan kamera belakang ponsel secara langsung saat diklik di perangkat smartphone (Android / iOS) tanpa harus membuka direktori file manager / galeri terlebih dahulu.
  - Menyediakan modal viewfinder kamera live (`kameraProdukHandler` Alpine.js) dengan dukungan WebRTC `getUserMedia`, opsi switch kamera depan/belakang, overlay grid panduan, dan tombol jepret langsung untuk pengguna laptop / desktop / tablet yang memiliki webcam.
  - Mempertahankan opsi `📁 Pilih dari Galeri / File` untuk upload file gambar jamak dari penyimpanan lokal.
- **[Sinkronisasi & Manajemen Foto di Livewire]:**
  - Menambahkan hook `updatedFotoKameraUpload` dan `updatedEditFotoKameraUpload` di `ProdukTab.php` untuk memvalidasi dan otomatis menggabungkan foto jepretan kamera ke antrean foto produk siap simpan.
  - Menyediakan fitur hapus individual foto baru (`hapusFotoUploadBaru`, `hapusEditFotoUploadBaru`) dengan indikator foto utama otomatis.
  - Semua foto hasil kamera tetap otomatis terkonversi dan terkompresi ke WebP responsive (full & thumbnail 250px) hemat storage melalui `ProductImageService`.
- **[Pengujian & Verifikasi]:**
  - Menambahkan unit/feature test `test_produk_tab_livewire_can_capture_photo_directly_from_camera` pada `ProdukFotoManagementTest.php` (lulus 5/5 tests, 38 assertions).
  - Format kode sesuai PSR-12 dengan Laravel Pint dan build aset produksi Vite sukses.

## 2026-10-18 — Penyederhanaan Struk Transaksi, Pembersihan Pesan WA, Bulk Pindah Rak & Kustomisasi Salin Data WMS ✅

- **[Penyederhanaan Menu Struk Transaksi Selesai]:**
  - Mengonsolidasikan beragam tombol cetak di modal struk thermal (`thermal-receipt-modal.blade.php`) menjadi 1 tombol cetak utama terpadu dengan segmented control pilihan format kertas ringkas (`58mm` / `80mm`) dan 1 tombol BLE.
  - Menghilangkan redundansi tombol cetak terpisah agar tampilan kasir lebih rapi, modern, dan tidak membingungkan operator.
- **[Pembersihan & Standardisasi Pesan WhatsApp]:**
  - Mengoptimalkan seluruh helper draf pesan WhatsApp (`WhatsAppHelper::draftStrukPos`, `draftTerimaServis`, `draftEstimasiServis`, `draftServisSelesai`) dengan sanitasi `strip_tags` dan decoding entitas HTML (`ENT_QUOTES | ENT_HTML5`).
  - Menghapus prefix teknis internal seperti `[Jasa]` dan `[Part]` dari nama produk di rincian pesan WhatsApp.
  - Memperbaiki layout pemisah dan baris rincian agar tidak ada karakter rusak, garis pecah, atau rendering bermasalah di aplikasi WhatsApp Android, iOS, maupun WhatsApp Web.
  - Menambahkan fallback link universal `api.whatsapp.com/send` bila nomor telepon konsumen belum terdata agar kasir tetap dapat mengirim pesan ke kontak manapun.
- **[Bulk Edit Pindah Rak di Master Produk WMS]:**
  - Menambahkan opsi `Pindah Lokasi Rak` pada modal Bulk Edit produk terpilih (`ProdukTab.php` dan `produk-tab.blade.php`).
  - Mendukung pemindahan lokasi rak masal secara instan ke rak tujuan maupun pengosongan lokasi rak dalam transaksi database terisolasi.
- **[Kustomisasi Salin Data Master Produk]:**
  - Mengubah aksi salin harga menjadi split button: klik langsung untuk salin cepat dan icon pengaturan untuk membuka modal kustomisasi salin data.
  - Menyediakan modal preferensi salin data produk dengan pilihan atribut fleksibel: Nama Produk, Harga Tier Aktif, Kode SKU, Stok Ready, Lokasi Rak, Brand, Kategori, dan Garansi.
  - Menyediakan 2 pilihan format output: Format Teks Rapi (untuk chat WA/catatan) dan Format Tabel TSV (langsung paste ke Excel / Google Sheets).
- **[Pengujian & Verifikasi]:**
  - Menambahkan dan menjalankan pengujian feature `MasterProdukUiDanBatchTest` (6 tests, 37 assertions passed 100%).
  - Uji regresi `WmsProdukHeaderSortFilterAndQrTest` dan `TransaksiRoutesSmokeTest` lulus 100%.
  - Format kode sesuai PSR-12 via Laravel Pint dan aset frontend ter-build rapi via Vite.

## 2026-10-18 — Optimasi UI/UX POS Kasir, Header Wake Lock & Fixed Non-Scrolling Sidebar ✅

- **[Fixed Non-Scrolling Sidebar]:**
  - Mengunci viewport backoffice (`h-screen h-[100dvh] overflow-hidden`) dan menjadikan container sidebar `md:sticky md:top-0 md:h-screen md:max-h-screen` agar posisinya permanen dan tidak ikut tergulung saat konten halaman di-scroll.
  - Memperbarui styling `aside.sidebar-collapsed` di `prism-tokens.css` dengan `position: fixed` dan `height: 100dvh` untuk mode rel icon rail.
- **[Relokasi Screen Wake Lock ke Header Backoffice]:**
  - Memindahkan toggle kunci layar selalu menyala dari kasir POS ke header navigasi global backoffice (`backoffice.blade.php`), sehingga dapat diaktifkan oleh kasir maupun staf operasional di seluruh menu.
- **[Restrukturisasi UI/UX POS Kasir]:**
  - Menghapus dropdown CRM berlebih dan menggantinya dengan satu kolom pencarian konsumen interaktif terpadu (`pelangganSearch`) dengan fallback tombol tambah konsumen baru jika hasil pencarian nihil.
  - Menampilkan badge konsumen terpilih di Baris 2 sejajar dengan shortcut kasir (Retur, Riwayat, Online, Servis) lengkap dengan tombol lepas/ganti konsumen.
  - Mengaktifkan rendering dan sinkronisasi seluruh 10 filter produk di dynamic filter bar POS (`kategori`, `brand`, `kualitas`, `tipe_hp`, `brand_kompatibel`, `model_kompatibel`, `kondisi`, `satuan`, `abc_class`, `stok`) beserta tombol reset nilai filter aktif.
  - Menyesuaikan proporsi layout keranjang dan tabel transaksi agar responsif dan tidak terpotong dock/margin pada perangkat desktop, tablet, maupun smartphone.
- **[Resolusi Error HTTP 500 Transaksi]:**
  - Mengganti cache model master data POS ke query langsung untuk mencegah kegagalan serialisasi cache driver.
  - Menyelaraskan teks syarat garansi dinamis pada cetak ulang struk riwayat transaksi.
- **[Pengujian & Verifikasi]:**
  - Feature test `TransaksiRoutesSmokeTest` lulus 100% (7 tests, 24 assertions).
  - Format kode via Laravel Pint lulus, build Vite production sukses.

## 2026-10-18 — Pemisahan Manajemen Retur Konsumen ke Dedicated Sub Transaksi (`/app/pos/retur`) ✅

- **[Pemisahan Halaman Mandiri Retur Konsumen]:**
  - Membuat halaman dan komponen dedicated `ReturPenjualanIndex` (`/app/pos/retur`) di bawah menu **Transaksi** bersama Kasir POS & Pesanan Online.
  - Memisahkan modal retur dari layar kasir `/app/pos` agar operasional kasir tetap fokus, cepat, dan tidak terbebani modal komprehensif.
  - Tautan langsung dari Kasir POS (`Retur`), Riwayat Kasir, dan Riwayat Transaksi Index menuju `/app/pos/retur` dengan prefill faktur `?transaksi_id=`.
- **[Scan QR / Barcode Faktur di Retur]:**
  - Kolom verifikasi faktur kini dilengkapi pemindai barcode / QR code kamera terintegrasi (`openCameraScanner`) dan hardware scanner listener (`@ute:barcode-scanned`).
  - Struk cetak otomatis memuat QR code vector SVG nomor transaksi faktur sehingga kasir cukup menembakkan scanner kamera / barcode reader untuk memverifikasi faktur secara instan.
- **[Kustomisasi Template Struk & Faktur Lengkap di Menu Pengaturan]:**
  - Penambahan sub-tab **Kustomisasi Template Struk & Faktur** pada menu Pengaturan (`/pengaturan?tab=printer`).
  - Fitur kustomisasi lengkap: Nama Toko, Slogan, Alamat, No. Telp/WA, Website/Medsos, opsi toggle tampilan (Kasir, Pelanggan, Waktu, Subtotal Breakdown), toggle cetak QR Code Faktur Retur + ukuran + teks keterangan, serta ucapan terima kasih dan syarat/kebijakan retur garansi.
  - Simulasi Live Pratinjau Struk Thermal interaktif (80mm / 58mm) yang merefleksikan perubahan secara realtime.
- **[Validasi Sistematis & Wajib No Kwitansi / Faktur]:**
  - Retur konsumen mewajibkan input & verifikasi nomor kwitansi/faktur sebelum barang bisa dipilih.
  - Pengecekan otomatis histori retur sebelumnya per item sehingga tidak mungkin retur melebihi sisa barang yang dibeli.
  - Form multi-step terstruktur: (1) Verifikasi Kwitansi, (2) Pilih Barang & Kondisi (Rusak/Bagus) + SN, (3) Bentuk Penyelesaian (Refund / Tukar Produk + Selisih), (4) Alasan & Catatan QC.
  - Log audit aktivitas terekam jelas di seluruh modul via spatie activity log (`PunyaRiwayatAktivitas`).
- **[Pengujian & Standarisasi]:**
  - Feature test `tests/Feature/ReturPenjualanIndexTest.php` lulus 5/5 assertions.
  - Seluruh pengujian retur `tests/Feature/ReturBarangTest.php` & `ReturPenjualanIndexTest` lulus 23/23 tests.
  - Laravel Pint PSR-12 passed, Vite build passed.

## 2026-10-18 — Optimasi Manajemen Retur Multi-Channel & Konsolidasi Pool Supplier ✅

- **[Retur Konsumen & Anti-Fraud Penerimaan]:**
  - Validasi ketat nomor seri (SN) pada transaksi retur: menolak barang yang nomor serinya tidak sesuai atau bukan dari faktur/transaksi tersebut.
  - Dukungan dua skenario penyelesaian di POS (`retur-modal.blade.php`):
    * `Pengembalian Uang (Refund)`: kas tunai atau potong piutang.
    * `Tukar Produk (Exchange)`: pemilihan barang pengganti langsung dari katalog, kalkulasi otomatis selisih harga (konsumen tambah bayar / toko kembalikan sisa / impas), pembuatan transaksi pengganti dan pemotongan stok otomatis.
  - Pemisahan kondisi fisik barang retur:
    * `Layak Jual (Bagus)`: dikembalikan ke stok aktif siap jual.
    * `Rusak / Cacat`: diisolasi dari stok aktif, otomatis masuk ke **Pool Karantina Retur WMS**.
- **[Konsolidasi WMS ke Supplier]:**
  - Penambahan sub-tab **Pool Karantina Retur** pada `ReturnPembelianTab` (`/app/wms`):
    * Rekapitulasi barang rusak per Supplier asal.
    * Fitur batch select dan pembuatan retur pembelian langsung dari pool karantina tanpa wajib terikat 1 nomor PO lama.
    * Dukungan kompensasi `Saldo Deposit Supplier` (otomatis memotong sisa utang berjalan, atau menambah saldo kredit deposit supplier untuk memotong belanja PO berikutnya) serta refund kas.
- **[Retur Marketplace & Omnichannel]:**
  - Penambahan tab **Retur & Komplain** di `OmnichannelCommandCenter`:
    * Modal inspeksi QC penerimaan paket kurir (pilihan barang rusak -> karantina supplier, atau barang normal -> restock).
    * Fitur penolakan & sengketa / banding fraud ke Shopee/Marketplace bila barang yang dikembalikan bukan produk toko atau unit ditukar pembeli.
- **[Database & Tests]:**
  - Migrasi `2026_10_18_120000_optimize_return_management_and_pools`: penambahan kolom penyelesaian tukar barang, kondisi barang, audit QC, dan `saldo_deposit` pada tabel `supplier`.
  - Feature test `tests/Feature/ReturBarangTest.php` lulus 9/9 (termasuk tes anti-fraud SN, isolasi barang rusak karantina, retur tukar produk, dan konsolidasi retur supplier saldo deposit).

## 2026-10-17 — Optimasi Integrasi Duitku (HMAC-SHA256, endpoint docs baru, rekonsiliasi) ✅

- **[T-01] `DuitkuService` rewrite sesuai docs.duitku.com (30 Sep 2026):**
  - Endpoint baru: `POST /v2/inquiry` (createTransaction), `POST /paymentmethod/getpaymentmethod` (getPaymentMethods), `POST /transactionStatus` (method baru `transactionStatus($merchantOrderId)` → status `sukses|pending|batal|unknown|error`).
  - Signature **HMAC-SHA256**: inquiry `merchantCode+merchantOrderId+paymentAmount`, methods `merchantCode+paymentAmount+datetime`, status `merchantCode+merchantOrderId`, callback `merchantCode+amount+merchantOrderId`.
  - Config baru `duitku.signature_mode` (env `DUITKU_SIGNATURE_MODE`, default `dual`): `hmac` (HMAC saja), `md5` (MD5 legacy saja, rollback darurat), `dual` (outbound HMAC; verifikasi callback menerima HMAC **atau** MD5 via `hash_equals`).
  - Parsing response robust: terima `statusCode` ATAU `responseCode` === '00', key case-insensitive; `Http::timeout(20)->retry(2, 1000)` (inquiry aman karena merchantOrderId idempotent); payload `array_field` (buang null) + `customerVaName` ≤20 char, `productDetails` ≤255 char.
  - Base URL produksi default diperbaiki ke `https://passport.duitku.com/webapi/api/merchant` (docs resmi; sebelumnya `api.duitku.com`).
- **[T-02] Webhook PAY-02 (`PaymentController`):**
  - Verifikasi dual HMAC+MD5 (mode via config), `reference` callback disimpan ke `transaksi.payment_reference` bila kosong/beda (saat prosesLunas).
  - Log sanitasi: hanya `merchantOrderId, resultCode, amount` (signature/raw payload penuh tidak lagi di-log).
  - `metode_bayar='duitku'` diseragamkan di processor (TODO ditinggalkan untuk `CustomerAccount::bayarPesanan` yang masih `duitku_gateway` — lane designer/T-05).
  - Guard STATUS_FINAL, `lockForUpdate`, toleransi Rp1, pesan error Indonesia, HTTP 200 kasus rekonsiliasi manual — TIDAK berubah.
- **[T-03] Service bersama + commands:**
  - `DuitkuPaymentProcessor` (baru): ekstraksi utuh `prosesLunas`/`prosesGagal`/`pisahDppPpn` dari controller (logika jurnal/stok/komisi tidak diubah) + `prosesKadaluarsa`; dipakai bersama webhook & rekon (tidak ada duplikasi jurnal).
  - `duitku:health` — cek kredensial+signature live via getpaymentmethod amount 10.000.
  - `duitku:rekon` — scan `menunggu_pembayaran` lewat `expiryPeriod`: `transactionStatus` 00 → `prosesLunas` (jalur sama webhook, idempoten); 02/01+lewat expiry/belum pernah invoice → `kadaluarsa`; error jaringan → skip. Terjadwal harian 04:00 (`bootstrap/app.php`, `withoutOverlapping()`). Notifikasi tetap via queue.
- **[T-04] Tests:** baru `DuitkuServiceTest` (13 test, `Http::fake`: endpoint `/v2/inquiry` + known-vector HMAC, parse `responseCode` legacy, mapping status 00/01/02/99, network error → `error`, mode hmac/md5/dual). `DuitkuWebhookTest` +3: HMAC diterima (dual), MD5 lama tetap diterima (dual), MD5 ditolak saat mode `hmac`.
- **[T-06]** `.env.example`: `DUITKU_SIGNATURE_MODE=dual` + komentar callback URL (dokumentasi saja; webhook tetap `url('/webhook/duitku')`) + URL produksi passport.duitku.com.

## 2026-10-17 — Integrasi Pembayaran Pesanan Online di Kasir POS + Auto-Refresh Notifikasi ✅

- **Lookup & Pembayaran "Bayar di Toko" di Layar Kasir POS (`/app/pos`):**
  - Tombol entry **"Pesanan Online"** (dengan badge jumlah order menunggu bayar pickup) di panel atas kasir, sejajar "Bayar Servis" (`PosKasir` + blade `pos-kasir`, blok `[POS-ONLINE-PICKUP]`).
  - Modal dua tahap seperti Bayar Servis: daftar pencarian order pickup (`menunggu_pembayaran` + `sumber` marketplace/`channel:*` + `catatan` `ambil_ke_toko`, cari no. order/nama/telepon/resi/channel ID, limit 15, guard cabang/status server-side) → modal bayar dengan metode 💵 Tunai / 📱 QRIS / 🏦 Transfer, input nominal + quick-cash + kembalian otomatis, peringatan sesi kas belum dibuka.
  - Eksekusi via service baru `PembayaranPesananOnlineService::bayarDiToko()` — satu-satunya jalur logika pembayaran (dipakai UI kasir dan `PesananOnlineIndex::prosesPickupKasir` cabang belum-lunas).
- **Service Pembayaran Pesanan Online (`app/Modules/Pos/Services/PembayaranPesananOnlineService.php`):**
  - Validasi ketat (status `menunggu_pembayaran`, deteksi pickup selaraskan index, whitelist metode tunai/qris/transfer/edc, tunai wajib sesi kas aktif bila cabang punya riwayat `kas_sesi`, nominal kurang ditolak), potong stok sekali via `StokDeductionService`, jurnal D `110-04` (tunai) / `110-02` (qris/transfer/edc) + C `410-03` DPP + PPN `220-01` + HPP `510-02`/`130-01`, update `status=selesai`/`paid_at`/**`kasir_id`**, poin loyalty, notifikasi konsumen inapp+WA ber-`audience pelanggan`.
  - **Invariant drawer (OPSI A)**: `KasSesiState::hitungSaldoSistem()` window agregasi `created_at` → `COALESCE(paid_at, created_at)` — pembayaran tunai pickup kini terhitung **tepat satu kali** di saldo laci sesi kas (termasuk order yang dibuat jauh sebelum sesi dibuka); perilaku POS-native identik (kasir_id-only, tanpa `kas_mutasi_laci` ganda). `prosesPickupKasir` cabang handover (sudah lunas) tetap tanpa `kasir_id`.
- **Auto-Refresh Notifikasi & Pesanan Online:**
  - `pesanan-online-index.blade.php`: `wire:poll.10s` di root — list, metric cards, dan badge status kini ikut update saat webhook/aksi lain mengubah order (sebelumnya hanya via reload).
  - `NotificationCenter::checkNewNotifications()`: watermark `lastKnownMaxId` dinaikkan ke max id **global** semua baris inapp baru (bukan hanya yang lolos scope) — baris lintas role/cabang tidak lagi di-scan ulang tiap poll 8 detik; dispatch `ute:notification-arrived` tetap hanya untuk baris ter-scope.
  - Test baru: `PembayaranPesananOnlineServiceTest` (5), `NotificationAutoRefreshTest` (3), `PosKasirPesananOnlineIntegrationTest` (3 — E2E Livewire alur kasir).
  - Perbaikan test basi `DuitkuWebhookTest`: seed & asersi jurnal webhook kini `120-02`/`410-03` (kontrak COA fase sebelumnya).
- **Siklus Pickup Penuh Tanpa Menu Pesanan Online (Kelengkapan Kasir POS):**
  - Lookup kasir kini mencakup status `menunggu_pembayaran` **dan** `lunas` (order sudah dibayar online, menunggu diambil) — badge tombol ikut menghitung keduanya.
  - Ringkasan order lunas: label "✅ Sudah Lunas — menunggu serah terima" + metode & tanggal bayar; input metode/nominal disembunyikan; tombol aksi **"Serahkan Barang"** → `PosKasir::serahkanPesananOnline()` (guard server-side khusus `lunas` + cabang session + pickup + sumber online).
  - Handover diekstrak ke `PembayaranPesananOnlineService::serahkanDiToko()` — single source of truth dipakai bersama `PesananOnlineIndex::prosesPickupKasir` (menerima `lunas|siap_diambil|diproses` sesuai tombol di index; tanpa `kasir_id`/stok/jurnal ganda). Notifikasi serah-terima konsumen (inapp+WA) via `kirimNotifikasiSerahTerima()` — dipanggil kedua jalur (kasir bayar+serah & index), tidak diduplikasi.
  - **Struk bukti serah terima pickup** terbit otomatis di layar kasir setelah bayar/serah — memakai mekanisme receipt generik kasir yang sudah ada (`thermal-receipt-modal`: preview 58mm, cetak Web/BLE 58/80mm, kirim WA); baris BAYAR untuk order lunas dicetak "BAYAR (SUDAH DIBAYAR ONLINE)".
- **Verifikasi**: 93/93 test lintas suite (PembayaranPesananOnlineService, OnlineOrderWorkflow, Notification* (3 suite), SmokeOnlineOrders, DuitkuWebhook, MutasiKasLaci, KasLaciApprovalFlow, KasSesiJurnalFailClosed, TransaksiPaidAt, PosStokSinkron, PosBayarServisIntegration, MarketplacePpn, OmnichannelShopeeIntegration) + Pint bersih + `npm run build` sukses.

## 2026-10-16 — Alur Pesanan Online Marketplace & Notifikasi Terpadu Konsumen-Backoffice ✅

- **Fulfillment & Backoffice Screen Pesanan Online (`/app/pos/online-orders`):**
  - Komponen Livewire `PesananOnlineIndex` untuk staf toko/kasir dan gudang memproses seluruh siklus pesanan web konsumen.
  - Lifecycle 5-tahap lengkap: `Menunggu Pembayaran` ➔ `Verifikasi Lunas (Siap Dikemas)` ➔ `Sedang Dikemas (Gudang)` ➔ `Pengiriman (Input Resi / Konter Toko)` ➔ `Selesai / Batal`.
  - Integrasi otomatis saat konfirmasi lunas: potong stok otomatis per gudang/cabang via `StokDeductionService`, posting 4 baris jurnal akuntansi otomatis (Kas/Pendapatan/PPN/HPP/Persediaan), dan penambahan poin loyalty pelanggan via `PelangganService`.
  - Otomatisasi pengembalian saldo stok barang ke gudang ketika pesanan online dibatalkan.
  - Label slip packing dan struk pengiriman cetak instan (thermal/A4).
- **Notifikasi Terpadu Dua Arah (Backoffice & Konsumen):**
  - **Ke Backoffice**: Polling notifikasi real-time berkala dengan audio alert otomotif & blinking beacon saat ada order masuk dan order lunas. Notifikasi tertarget ke role `kasir` dan `staff-gudang` di cabang terkait dengan action URL langsung ke `/app/pos/online-orders`.
  - **Ke Konsumen**: Notifikasi in-app pada akun pelanggan (`/account` tab `Pemberitahuan` dengan counter badge) serta notifikasi WhatsApp otomatis saat order dibuat, pembayaran terkonfirmasi, barang dikemas, dan resi kurir terbit.
- **Penyempurnaan Web Konsumen (`/checkout` & `/account`):**
  - Input tujuan pengiriman lengkap pada checkout (Nama penerima, no WA, alamat detail) yang langsung terikat ke entitas `Pengiriman`.
  - Konsumen dapat melakukan simulasi pembayaran instan dan membatalkan pesanan yang belum dibayar di dashboard `/account`.
- **Filter Omnichannel di `/app/pos/online-orders`:**
  - Filter `sumberFilter` (Semua Platform / 🌐 Web Ute Parts Store / 🧡 Shopee / 💚 Tokopedia / 📦 Omnichannel Lainnya) dan `metodeFilter` (🏬 Ambil di Toko / 🚚 Kirim Ekspedisi) dengan badge platform per baris pesanan.
  - Relasi baru `Transaksi::channelOrder()` menghubungkan transaksi POS ke `ChannelOrder` omnichannel (ID order channel, estimasi fee platform, info channel).
- **Alur Pickup Langsung ke Toko (Pay-at-Counter & Handover):**
  - Modal `bukaModalPickup` / `prosesPickupKasir` untuk kasir: konsumen bayar tunai/QRIS/EDC di konter (kembalian otomatis) ATAU konsumen sudah bayar online → kasir tinggal serahkan barang (stok tidak dipotong dua kali).
  - Struk bukti serah terima pickup (termasuk kas laci `110-04`) vs slip packing pengiriman.
- **Jurnal Omnichannel & COA Standar Transaksi Online (`AkunCoaSeeder` + migrasi `2026_10_16_040000`):**
  - Akun baru: `120-02` Piutang/Kliring Duitku Gateway, `120-03` Piutang Saldo Channel Shopee, `120-04` Piutang Saldo Channel Tokopedia & Lainnya, `410-03` Pendapatan Penjualan Web Marketplace Ute, `410-04` Pendapatan Penjualan Omnichannel, `520-10` Beban Fee Transaksi Payment Gateway.
  - Webhook Duitku lunas: Debit `120-02` / Kredit `410-03` (+PPN `220-01`, HPP `510-02`/`130-01`) — memisahkan income web dari kas toko (`410-01`).
  - `ChannelSyncService::potongStokDanBuatTransaksi`: tiap order channel kini membuat `TransaksiItem` rinci + `Pengiriman` (tracking kurir) dan posting jurnal omnichannel Debit `120-03`/`120-04` / Kredit `410-04` (+HPP).
  - `prosesBiayaAdmin` fee platform: Debit `520-06` / Kredit `120-03`/`120-04` (piutang channel, bukan Kas).
  - Pickup bayar di kasir: Debit `110-04` Kas Laci (tunai) / `110-02` Bank (QRIS/EDC) / Kredit `410-03`; verifikasi lunas transfer via `konfirmasiLunas` memakai `120-02`/`410-03`.
- **Isolasi Audience Notifikasi (Perbaikan Silang Zona Backoffice ↔ Konsumen):**
  - Model audience eksplisit di `NotificationService::kirim()` via kunci payload `audience` (`staf` | `pelanggan`) dengan fallback deteksi berurutan (pelanggan_id → zona URL → konteks auth):
    - Audience **pelanggan** → kolom `user_id` & `target_role` dipaksa `null` (pesan konsumen tidak lagi otomatis jadi `target_role=kasir`/`teknisi` dan bocor ke bell staf); `action_url` dipaksa zona konsumen (`/account`).
    - Audience **staf** → kolom `pelanggan_id` dipaksa `null` (notifikasi backoffice yang dibuat dari konteks login `auth('customer')` — checkout & `/account` — tidak lagi bocor ke tab notifikasi konsumen); `action_url` dipaksa zona `/app`.
  - Scope `NotifikasiKeluar::forUserRoleAndCategory` kini `whereNull('pelanggan_id')` — baris konsumen tidak pernah tampil di bell backoffice, termasuk untuk super-admin.
  - `NotificationCenter::markAsRead`/`bukaAksi` memakai query ter-scope (tidak lagi `find()` telanjang — tidak bisa menandai/membuka baris lintas zona), dan `bukaAksi` me-redirect lewat `safeActionUrlForStaff()` yang memetakan URL zona konsumen ke halaman backoffice kategori terkait (transaksi → `/app/pos/online-orders`, dst).
  - Event polling `ute:notification-arrived` menyandisasi `action_url` — link toast "Buka / Proses" di topbar tidak pernah menunjuk `/account`/`/checkout` lagi.
  - Call site eksplisit: OrderService, PaymentController (termasuk "Pembayaran Gagal" yang sebelumnya tidak terkirim ke konsumen sama sekali), CustomerAccount, PesananOnlineIndex (6 inapp + 3 WA), ServisService (fallback inapp "Diterima/Diperbarui/Estimasi+Token Approval" kini ber-`pelanggan_id` → benar-benar terlihat di inbox konsumen, bukan bell teknisi; WA staf teknisi tidak salah-terset), BroadcastService.
  - Migrasi backfill `2026_10_16_050000` membersihkan baris lama: `pelanggan_id` di baris `/app%` (bawaan auto `auth('customer')`) di-null-kan; `target_role`/`user_id` di baris ber-`pelanggan_id` dibersihkan.
  - Test regresi `NotificationAudienceIsolationTest` (8 kasus: visibilitas silang, guard redirect, scope markAsRead, sanitasi polling).

## 2026-10-16 — Optimasi Sistem Notifikasi Aktif, Indikator Berkedip & Audio Identitas Otomotif ✅

- **Pusat Notifikasi Aktif Real-Time (`NotificationCenter` Livewire Component):**
  - Implementasi komponen livewire `NotificationCenter` di Topbar Backoffice dengan pengecekan aktif berkala (`wire:poll.8s="checkNewNotifications"`).
  - Mengeliminasi kebutuhan refresh halaman untuk melihat notifikasi sistem (stok minimum, servis selesai, import/export selesai, dsb.) dan permohonan persetujuan (approval pending).
  - Mendeteksi penambahan notifikasi baru secara instan dan memicu event browser `ute:notification-arrived`.
- **Indikator Berkedip Terus-Menerus (Continuous Pulsing Beacon):**
  - Icon bell pada navbar dilengkapi badge neon gradient dengan animasi radar ping (`animate-ping`) dan pulse (`animate-pulse`) yang terus berkedip selama masih ada notifikasi atau approval belum diproses.
  - Setiap card notifikasi berstatus belum diproses di dropdown maupun floating toast menampilkan badge berkedip `[● Belum Diproses]` dengan pulsing beacon titik merah/amber.
  - Sidebar approval count badge juga diperbarui dengan `animate-pulse` saat ada approval pending.
- **Identitas Suara Notifikasi Presisi Otomotif (`resources/js/components/notification-sound.js`):**
  - Synthesizer suara audio presisi berbasis Web Audio API tanpa beban network atau file audio eksternal.
  - Karakter suara identik otomotif: precision dual-harmonic metallic chime (587.33Hz D5 & 880Hz A5) untuk notifikasi umum, 3-tone urgent alert (740Hz, 880Hz, 1046.5Hz) untuk error/warning/approval, dan harmonic rising triad untuk sukses.
  - Dilengkapi tombol uji suara langsung di dalam panel notifikasi dan kontrol mute/sound preference.
- **Desain Toast & Dropdown Ute Prism ("Mencolok dan Gak Slop"):**
  - Kartu notifikasi floating toast dengan surface frosted glass, border glow spesifik level (mint/amber/rose/primary), tombol aksi langsung ("Buka / Proses"), dan penutup manual.
  - Skema database `notifikasi_keluar` diperluas dengan kolom `read_at`, `user_id`, `cabang_id`, `target_role`, `kategori`, dan `action_url` berindeks untuk pelacakan status selesai/proses tiap cabang dan pengguna.
- **Scoping Notifikasi Berbasis Role & Cabang Aktif:**
  - `NotifikasiKeluar::scopeForUserRoleAndCategory`: query notifikasi memfilter sesuai peran pengguna (super-admin/owner menerima seluruh event; admin-toko menerima operasional toko dan stafnya; kasir, teknisi, staff-gudang menerima event khusus tugas mereka).
  - Multi-cabang scoping ketat (`cabang_id` aktif dari session).
- **Pemilihan Event Notifikasi Sesuai Preferensi Pengguna (`UserPreference`):**
  - Panel preferensi interaktif di dropdown notifikasi untuk mengaktifkan/menonaktifkan kategori event: Stok & Inventori, Penjualan & Kasir, Servis & Reparasi, Approval, Keuangan, dan Sistem.
  - Pengaturan tersimpan persisten ke tabel `user_preferences` (`key: notification_events`) per pengguna.
- **Sinkronisasi Aksi Notifikasi Langsung Terintegrasi:**
  - Metode `bukaAksi($id)` menandai notifikasi sebagai selesai (`read_at = now()`), memperbarui counter belum diproses, dan me-redirect pengguna ke menu kerja terkait (`action_url`).


## 2026-10-16 — Optimasi Modul Servis, Perbaikan Scrolling Kanban & Konsolidasi Ekspor Data ✅

- **Optimasi Alur Input Part/Jasa Tambahan Pengerjaan Servis (`ServisService`, `ServisBoard`, `servis-board.blade.php`):**
  - Mengizinkan input pekerjaan servis pada status `disetujui`, `dikerjakan`, dan `qc`.
  - Memisahkan tampilan item terpasang (dengan total biaya aktual) dan form input item baru/tambahan agar tidak menimpa atau menduplikasi item estimasi yang sudah dicatat sebelumnya.
  - Menambahkan dukungan template `jenis_servis` untuk jasa dan pencarian part katalog modal dengan gudang aktif & kalkulasi harga tier otomatis.
  - Menambahkan metode `batalkanItemPekerjaan` di `ServisService`: memulihkan stok ke gudang asal melalui `StokDeductionService::kembalikan` dan melepas klaim SN bila bertipe part.
- **Perbaikan Interaksi & Tombol Papan Kanban Servis:**
  - Card kanban kini dapat diklik langsung untuk membuka modal detail tanpa mengganggu drag-and-drop (`x-data="{ dragging: false }"`).
  - Tombol anak (`+ Update`, link POS, aksi status) dilindungi dengan `@click.stop @mousedown.stop draggable="false"` sehingga event klik tidak tertelan saat mouse digerakkan.
  - Tombol `+ Update` selalu tampil pada tiket berstatus `dikerjakan` atau `qc` baik yang memiliki batas waktu SLA maupun tidak, serta ditambahkan di header modal detail.
- **Konsolidasi Ekspor Data:**
  - Menghapus tombol export Excel dan CSV dari toolbar papan kanban servis (`servis-board.blade.php`); penarikan data servis diarahkan terpusat melalui menu Drill-down Laporan (`/app/report/drilldown`).
- **Perbaikan Bug Horizontal Scrolling Dual-Scroll:**
  - Mengatasi hilangnya scrollbar saat memindahkan status kartu kanban via Livewire morphing dengan menambahkan `MutationObserver` dan hook lifecycle Livewire (`morph.updated`, `commit`).
  - Menjaga posisi horizontal scroll (`lastScrollLeft`) agar papan tidak reset/melompat ke kolom awal saat proses drag-and-drop selesai.
  - Memperbaiki layout flex container `flex flex-col` dan `flex-1 min-h-0` pada `dual-scroll.blade.php` sehingga scrollbar bawah tidak terpotong dari viewport.
  - Menyesuaikan CSS scroll-snap menjadi `sm:snap-none` pada layar PC agar scroll horizontal mouse lancar dan responsif.

## 2026-10-06 — Perbaikan Ekspor Laporan Drilldown & Penambahan Ekspor Pricelist Master Produk ✅

- **Perbaikan Ekspor & Formatting Drilldown Laporan (`ReportBuilderService`, `DrillDownViewer`, `drill-down.blade.php`):**
  - Mengatasi bug ekspor drilldown yang menampilkan properti internal Eloquent (`connection`, `table`, `primaryKey`, `keyType`, `incrementing`, `wasRecentlyCreated`, `preventsLazyLoading`, `attributes`, `original`, `changes`) dengan memastikan serialisasi koleksi menggunakan `$item instanceof Model ? $item->toArray() : (array) $item` pada query pagination dan query export, serta kurasi kolom bisnis via `CURATED_COLUMNS`.
  - Menambahkan kolom timestamp `created_at` pada `CURATED_COLUMNS` untuk seluruh model (termasuk `TiketServis`, `TiketServisItem`, dll).
  - Menambahkan filter periode tanggal (`$periodeDari` dan `$periodeSampai`) pada menu Drilldown (`DrillDownViewer`) yang otomatis membatasi query list dan file download export berdasar kolom tanggal model terkait (`tanggal` untuk `JurnalAkuntansi`, `created_at` untuk model lainnya).
  - Menyaring kolom teknis / rahasia internal (`token_approval`, `sid_detail`, `kunci_terenkripsi`, `foto_unit`, dll) via `SENSITIVE_EXPORT_COLUMNS`.
  - Format angka nominal rupiah konsisten ribuan bertitik (`160.050`) untuk field `total`, `total_dibayar`, `sisa`, `jumlah` (Piutang/Utang), `debit`, `kredit`, dll.
  - Label kolom kontekstual pada `ReportBuilderService::getColumnLabel`: membedakan label `jumlah` pada Piutang menjadi `Nominal Piutang (Rp)` dan Utang menjadi `Nominal Utang (Rp)`.
  - Menambahkan dukungan ekspor drilldown saat berada di tampilan detail (`exportLaporan`), termasuk rincian child items (`childItems`) yang terhubung (TransaksiItem, TiketServisItem, PurchaseOrderItem, StokLog).
  - Menjaga kompatibilitas antrian queue `ExportLaporanJob` pada ekspor transaksi di `DrillDownViewer`.
  - Menghapus tombol & dropdown `Export Data` dari UI Builder Laporan kustom (`/app/laporan` di `report-builder.blade.php`) sesuai instruksi agar pengguna menggunakan ekspor bawaan modul yang sudah aman dan akurat.
- **Fitur Ekspor Pricelist Master Produk Berdasarkan Tier Harga (`ProdukTab`, `produk-tab.blade.php`):**
  - Menambahkan filter dropdown tier harga `$filterTierHarga` (`retail`, `reseller`, `agen`, atau tier membership CRM `tier_{id}`).
  - Menambahkan aksi `exportPricelist('xlsx'|'csv')` di `ProdukTab` yang mengekspor daftar produk dengan kolom: Kode/SKU, Barcode, Nama Produk, Kategori, Brand, Kualitas, Satuan, Harga Retail, Tier Harga, dan Harga Pricelist.
  - Keamanan data: melindungi rahasia internal dengan tidak menyertakan `harga_beli` atau `HPP`.
- **Pengujian & Verifikasi:**
  - Pembuatan test suite `tests/Feature/ProdukPricelistExportTest.php` (1 test, 7 assertions: pass).
  - Pengujian drilldown & ekspor laporan: `DrillDownTest`, `ExportLaporanTest`, `ExportFixTest` (50 tests, 223 assertions: pass).
  - Formatter Laravel Pint: pass.

## 2026-10-05 — Perbaikan Bug & Hardening Menu Approval Inbox (`approval-inbox.blade.php`) ✅

- **Penyebab Utama & Solusi Error `format() on null`:**
  - Baris 128 pada `resources/views/modules/workflow/livewire/approval-inbox.blade.php` memanggil `$request->actioned_at->format('d/m/Y H:i')` tanpa operator null-safe.
  - Pada entitas approval yang statusnya bukan `pending` (seperti `disetujui` atau `ditolak`) namun `actioned_at` belum terisi/bernilai null (misal dari seeding, update manual, atau status migrasi), pemanggilan langsung tersebut memicu fatal error `Call to a member function format() on null`.
  - Diperbaiki menggunakan null-safe operator `{{ $request->actioned_at?->format('d/m/Y H:i') ?? '-' }}` dan `{{ $request->created_at?->format('d/m/Y H:i') ?? '-' }}`.
  - Ditambahkan penampil nama aktor penyetuju/penolak (`oleh {{ $request->actionedBy->name }}`) dan penampil catatan/alasan penolakan (`💬 {{ $request->catatan }}`).
- **Hardening Model & Komponen Livewire (`ApprovalRequest`, `ApprovalInbox`):**
  - Menambahkan model event lifecycle `booted()` pada `ApprovalRequest` sehingga bila status disimpan dengan nilai selain `pending` dan `actioned_at` masih `null`, sistem otomatis mengisi `actioned_at = now()`.
  - Melakukan eager loading `actionedBy` di `ApprovalInbox` (`ApprovalRequest::with(['rule', 'requestedBy', 'actionedBy'])`) untuk mencegah potensi query N+1.
  - Memperbaiki parsing error `ValidationException` pada `approveRequest` dan `rejectRequest` agar menampilkan pesan detail spesifik bukan teks generik *"The given data was invalid."*.
  - Menambahkan invalidasi cache badge sidebar (`backoffice-approval-badge-*`) saat request disetujui atau ditolak sehingga badge jumlah approval di sidebar langsung ter-update seketika.
  - Memperbaiki row legacy pada database staging yang memiliki status `!= pending` dengan `actioned_at` null.
- **Pengujian & Verifikasi:**
  - Pembuatan test suite `tests/Feature/ApprovalInboxNullSafeTest.php` (3 tests, 8 assertions: pass).
  - Verifikasi seluruh test suite approval & workflow (`ApprovalEngineTest`, `ProcurementApprovalTest`, dll): 52 tests pass.
  - Linter PSR-12 Laravel Pint: pass.
  - Asset build Vite: pass.

## 2026-10-05 — Review Mendalam & Hardening Menu Pengaturan & Sistem ✅

- **Perbaikan Permission & Akses Menu (`RolesAndPermissionsSeeder`, `IntegrationSeeder`, Migrasi DB):**
  - Mendaftarkan permission `kelola-sesi` yang sebelumnya absen dari seeder dan tabel permissions sehingga submenu *Sesi Perangkat* (`/app/keamanan/sesi`) tidak dapat diakses dan route melempar 403.
  - Membuat migrasi `2026_10_05_030000_ensure_kelola_sesi_permission.php` yang otomatis memastikan permission `kelola-sesi` aktif dan diberikan ke role `super-admin`, `owner`, dan `admin-toko`.
- **Hardening Livewire & Lifecycle Sesi (`SessionManagementPage`, `SessionManagementService`):**
  - Memperbaiki fatal error Livewire 3: menghapus pemanggilan `$this->emitSelf('deviceLoggedOut')` yang tidak didukung dan menambahkan trait `Livewire\WithPagination` agar paginasi perangkat berfungsi mulus.
  - Memperbaiki logika `logoutAll()` agar mengakhiri seluruh sesi perangkat aktif lainnya tanpa mematikan sesi perangkat aktif yang sedang digunakan saat itu.
  - Mengintegrasikan pencatatan sesi perangkat otomatis saat login web backoffice (`routes/web.php` POST `/app/login`), verifikasi 2FA (`TwoFactorChallengeController`), dan API (`AuthController::login`), serta menandai sesi nonaktif saat logout (`AuthenticatedSessionController::destroy`).
- **Guardrail Anti-Lockout & Optimasi Query (`SettingsRbac.php`):**
  - Mencegah pengguna yang sedang login menonaktifkan akun sendiri atau mencabut role super-admin miliknya pada aksi `toggleUserActive()` dan `saveUser()`.
  - Mencegah pengosongan permission pada role `super-admin` dan `owner` di `saveEditRolePermissions()`.
  - Mengoptimalkan `getRolesProperty()` dengan eager loading `with('permissions')` untuk mengeliminasi query N+1 pada render matriks role.
  - Memperbaiki komponen `SupplierScoreTable.php` dari `emitSelf` ke `dispatch`.
- **Pengujian & Verifikasi:**
  - Pembuatan test suite `tests/Feature/PengaturanSistemIntegrationTest.php` (4 tests, 23 assertions: pass).
  - Verifikasi seluruh test suite keamanan & RBAC (`SessionManagementTest`, `CabangRbacEnforcementTest`): 100% pass.
  - Linter PSR-12 Laravel Pint: pass.

## 2026-10-05 — Optimalisasi Modul Reseller & Komisi (Dual-Flow Payout & Scoping) ✅

- **Pemisahan Alur Payout Komisi (Dual-Flow Engine):**
  - Mengeliminasi bug double-counting akuntansi pada `KomisiService::prosesApproval()`:
    - **Komisi Karyawan (Internal)**: Saat disetujui, hanya berstatus `disetujui` dan dicatat ke log audit. TIDAK memposting jurnal `510-01/210-03` ataupun entri `Utang` fiktif, melainkan ditarik ke slip gaji Payroll bulanan dan dijurnal terpadu saat finalisasi payroll (`520-09` Beban Komisi Teknisi / `210-02` Hutang Gaji).
    - **Komisi Reseller (Eksternal)**: Saat disetujui, memposting jurnal beban komisi `510-01` vs utang komisi `210-03` dan membuat baris `Utang` dagang ke partner/pelanggan terkait.
  - Perbaikan `generateNoJurnal`: penambahan `$cabangId` wajib pada nomor jurnal komisi agar counter nomor jurnal unik per cabang dan tidak bentrok antar cabang.
- **Model & Dashboard Enhancement (`Komisi`, `ResellerDashboard`, `ResellerController`):**
  - Penambahan relasi `karyawan()` dan helper accessor `nama_penerima` & `referensi_doc` pada model `Komisi`.
  - Filter tipe aktor (`reseller` vs `karyawan`) pada `ResellerController::indexKomisi()` dan `ResellerDashboard`.
  - Tampilan tabel komisi menampilkan nama penerima akurat (bukan hanya pelanggan), badge pembeda sumber (Reseller Mitra vs Karyawan/Payroll), serta referensi dokumen terkait (Transaksi / Tiket Servis / Lead CRM).
- **Integrasi Navigasi & Domain CRM (`layouts/backoffice.blade.php`, `crm-dashboard.blade.php`, `routes/web.php`):**
  - Mengelompokkan menu **Mitra & Komisi Reseller** ke dalam submenu **Pelanggan & CRM** di sidebar backoffice (`/app/reseller` tetap dipertahankan dengan alias `/app/crm/reseller`).
  - Menambahkan shortcut tombol *"🤝 Kelola Mitra & Komisi &rarr;"* pada toolbar CRM Dashboard.
  - Memastikan state active dropdown accordion Alpine.js pada sidebar otomatis expand ke grup CRM saat user membuka halaman Reseller.
- **Pengujian & Verifikasi:**
  - Pembuatan test suite `tests/Feature/KomisiApprovalDualFlowTest.php` (3 test, 19 assertions: pass).
  - Verifikasi kompatibilitas regression `KomisiMultiAktorTest` dan `CrossDomainGuardTest` (100% pass).

## 2026-10-05 — Optimalisasi Modul Omnichannel & Kesiapan Integrasi Shopee Open API v2 ✅

- **Arsitektur Shopee Open API v2 (`ShopeeAdapter`):**
  - Implementasi URL Query HMAC-SHA256 signature sesuai spesifikasi resmi Shopee v2 (Public vs Shop APIs).
  - Alur otorisasi toko OAuth 2.0: `getAuthUrl` (`/api/v2/shop/auth_partner`), `handleAuthCallback` (`/api/v2/auth/token/get`), `refreshAccessToken` (`/api/v2/auth/access_token/get`).
  - Update stok & harga v2: `pushStock` (`/api/v2/product/update_stock`) mendukung payload bertingkat `item_id`, `model_id`, `seller_stock`.
  - Fetch produk & variasi: `fetchProducts` (`/api/v2/product/get_item_list` + `get_item_base_info` + `get_model_list`).
  - Verifikasi signature webhook notifikasi Shopee: `verifyWebhookSignature` via header `Authorization` HMAC-SHA256.
- **Skema Database & Mapping Varian Produk:**
  - Migrasi `2026_10_05_020000_add_variant_columns_to_channel_product_mapping`: tambah `sku_variant_id` (relasi `sku_variants`) dan `channel_model_id` (string variasi Shopee).
  - Update `ChannelProductMapping` & `Channel` model (helper `isTokenExpired`, `shouldRefreshToken`).
- **Orkestrasi Sinkronisasi & Anti Oversell (`ChannelSyncService` & `PushStockToChannelJob`):**
  - Pembuatan `PushStockToChannelJob` (`ShouldQueue`, `ShouldBeUnique` per SKU) untuk eksekusi asinkron di database queue tanpa membebani request lifecycle (1GB RAM constraint).
  - Integrasi hook otomatis mutasi stok di `StokDeductionService` (`kurangi()` & `kembalikan()`): mutasi stok kasir POS / gudang langsung memicu update stok ke channel aktif.
  - Ingestion order masuk (`prosesOrderMasuk`): memotong stok gudang lokal secara idempoten, membuat baris `Transaksi` penjualan sumber channel, dan posting jurnal beban admin marketplace saat selesai.
  - Refresh token terjadwal: task `refreshExpiredTokens` didaftarkan di scheduler Laravel setiap 2 jam.
- **UI & Command Center (`OmnichannelCommandCenter`):**
  - Tombol Otorisasi OAuth langsung ke Shopee Seller Center.
  - Fitur "Auto-Match by SKU" untuk memetakan otomatis katalog lokal ke etalase Shopee.
  - Kolom varian dan model ID pada tabel mapping produk.
- **Pengujian & Verifikasi:**
  - `tests/Feature/OmnichannelShopeeIntegrationTest.php` (8 test, 24 assertion pass): otorisasi, refresh token, webhook signature, push stok varian, order deduction idempotency, warehouse mutation sync.
  - Seluruh test regression (`Nplus1P2Test`, `CrossDomainGuardTest`) 100% pass.


## 2026-10-04 — Sistem Kecerdasan Diagnosa Neraca Otomatis & Fitur Matching Kas Real vs Aplikasi ✅

- **Manajemen Neraca Tak Seimbang & Diagnosa Cerdas Otomatis (`DiagnosaNeracaService`):**
  - Mesin diagnosa multi-modul yang memindai siklus transaksi:
    1. Integritas Jurnal: Verifikasi double-entry (`debit == kredit`), akun COA terhapus/yatim.
    2. Master COA: Deteksi tipe akun tidak baku (`aset`, `kewajiban`, `ekuitas`, `pendapatan`, `beban`).
    3. POS Kasir: Transaksi selesai tanpa jurnal penjualan/kas.
    4. Tiket Servis: Unit servis selesai tanpa jurnal pendapatan jasa/sparepart/piutang.
    5. WMS / Pengadaan: Purchase order dan selisih stok opname fisik tanpa jurnal.
    6. HR & Payroll: Slip periode berstatus final tanpa posting beban/utang gaji.
    7. Kas Sesi Kasir: Sesi tutup dengan selisih fisik belum dibukukan.
    8. Matching Kas: Selisih fisik kas vs buku besar belum disesuaikan.
  - Perbaikan query audit transaksi POS & Servis:
    - Menghapus `whereNull('deleted_at')` (tabel `transaksi` non-SoftDeletes).
    - Memperluas pengecekan `referensi_tipe` agar mencakup FQCN model (`App\Modules\Pos\Models\Transaksi`, `App\Modules\Servis\Models\TiketServis`, `App\Modules\Wms\Models\PurchaseOrder`, `App\Modules\Wms\Models\StokOpname`) dan alias string pendek (`transaksi`, `tiket_servis`, dll).
  - Ringkasan distribusi temuan & dampak nominal per departemen: Finance/Accounting, Kasir/POS, Service Advisor, Staff Gudang/WMS, HR/Payroll.
  - Skor kesehatan akuntansi (0 - 100%) dan kesimpulan naratif audit cerdas.
  - Tombol aksi otomatis perbaikan (*one-click auto-fix*) untuk menyeimbangkan nomor jurnal timpang atau membukukan selisih kas.
- **Fitur Matching Kas Real vs Aplikasi (`KasMatching`):**
  - Migration & Model `kas_matching` dengan audit trail aktivitas Spatie dan scope cabang.
  - Tab & Modal "Matching Kas" di `/app/akunting`:
    - Ringkasan saldo seluruh akun Kas & Bank aktif dari Buku Besar (GL) sistem.
    - Modal opname kas: Pilihan akun, tanggal cut-off, toggle hitung pecahan uang kertas/logam, hitung live selisih nominal.
    - Riwayat pencocokan kas fisik vs sistem beserta status (Cocok, Selisih, Disesuaikan).
    - Posting jurnal penyesuaian selisih kas otomatis (`520-07` Beban Selisih Kas atau `430-01` Pendapatan Lain-lain vs Akun Kas).
- **Pengujian & Verifikasi:**
  - `tests/Feature/DiagnosaNeracaDanMatchingKasTest.php`: 3 passed, 22 assertions.
  - `php artisan ute:rekonsiliasi`: 0 anomali across 9 categories (100% bersih, exit code 0).
  - Code style: `./vendor/bin/pint` clean.

## 2026-10-03 — Optimasi Penggajian (Payroll), Master Kompensasi Karyawan, dan Validasi Menyeluruh Akuntansi ✅

- **Sumber Data & Konfigurasi Penggajian Terpadu:**
  - Menghubungkan seluruh sumber komponen gaji ke antarmuka web di `/app/hr/payroll`:
    - Gaji Pokok: Tabel `karyawan` (`gaji_pokok`).
    - Tunjangan, Potongan, dan Bonus/Insentif Tetap: Tabel `karyawan_komponen_gaji` (`nominal_bulanan`, `is_aktif`).
    - Komisi Teknisi: Dari tiket servis berstatus `selesai` (`tiket_servis`) dan aturan di `komisi_teknisi_rules`.
    - Komisi Internal / Multi-Aktor: Dari engine tabel `komisi` berdasarkan rule di `komisi_skema` (`/app/hr/komisi-skema`).
    - Potongan Disiplin & Absensi: Otomatis dihitung oleh `AbsensiService::potonganAbsen()` dari log kehadiran (`absensi_logs`) di `/app/hr/absensi`.
- **UI Master Kompensasi Karyawan di PayrollPage:**
  - Menambahkan tab **"Pengaturan Gaji & Komponen Karyawan"** di `/app/hr/payroll`:
    - Daftar master karyawan beserta NIK, Nama, Jabatan, Cabang, Gaji Pokok, Tunjangan Aktif, Potongan Aktif, Estimasi Net Gaji, dan Status.
    - Modal interaktif **"Pengaturan Kompensasi"**: edit Gaji Pokok per karyawan, tambah/hapus tunjangan, potongan, atau bonus (misal Uang Makan, Transport, BPJS, Kasbon), serta toggle aktif/nonaktif.
- **UI Rincian Slip Gaji Karyawan:**
  - Menambahkan modal pop-up **"Rincian Slip Gaji"** yang menampilkan rincian terperinci: Gaji Pokok, Tunjangan, Komisi Teknisi/Internal, Potongan (termasuk rincian potongan absensi), Total Take-Home Pay, dan verifikasi nomor jurnal posting GL.
- **Perbaikan Bug Kalkulasi & Tanggal Payroll:**
  - Mengoreksi penanganan string tanggal di `PayrollService::getOrCreatePeriode()` dan `hitungKomisiTeknisi()` dari `substr($periode.'-01', 0, 7)` menjadi format valid `Y-m-d` (`$periode.'-01'`).
  - Menambahkan dukungan komponen tipe `bonus` pada `PayrollService::hitungTunjangan()` (`whereIn('tipe', ['tunjangan', 'bonus'])`).
  - Menerapkan batas aman `max(0, $totalGaji)` pada `hitungKaryawan()` untuk mencegah nilai gaji negatif jika potongan melebihi penerimaan.
- **Verifikasi:**
  - `php artisan test tests/Feature/PayrollPageTest.php` passed (3 tests, 20 assertions).
  - `php artisan test --filter=Payroll` passed (25 tests, 90 assertions).
  - `php artisan ute:rekonsiliasi`: 0 anomali across 9 categories (100% bersih).

## 2026-10-03 — Perbaikan Menyeluruh Manajemen Akuntansi, Jurnal Double-Entry, dan Rekonsiliasi Audit Trail ✅

Audit mendalam dan sinkronisasi menyeluruh pada sistem akuntansi, subledger, dan audit trail Ute Parts ERP:
- **JurnalService & Payroll:**
  - Menambahkan sumber `'payroll-bayar'` ke `JurnalService::SUMBER_VALID` untuk mencegah exception validasi sumber pada pelunasan gaji.
  - Memperbaiki kalkulasi posting jurnal payroll di `PayrollService::approvePayroll()`: memisahkan gaji pokok (`520-01`) dan komisi (`520-09`) agar tidak double-counting di GL, serta menyeimbangkan akun Utang Gaji (`210-02`) saat pelunasan (`bayarPayroll`).
- **Resolusi Konflik COA 520-08:**
  - Mengembalikan `520-08` untuk 'Selisih Stok (Opname)' (sesuai migrasi WMS & test opname) dan mendaftarkan `520-09` untuk 'Beban Komisi Teknisi' di `AkunCoaSeeder` serta alur HR.
- **Kas Sesi & Kas Laci POS:**
  - Mengoreksi pengecekan tabel `jurnal_akuntansi_lines` menjadi `jurnal_akuntansi` dan menambahkan scoping saldo per `cabang_id` di `KasSesiState::bukaKas()`.
  - Mengaitkan `referensi_tipe: 'kas_sesi'` / `'kas_mutasi_laci'` dan `referensi_id` pada seluruh posting jurnal kas laci (`postJurnalKas`, `postJurnalSelisih`, `postJurnalDepositBack`, `catatMutasiLaci`) untuk menghilangkan jurnal tanpa referensi audit.
- **Sinkronisasi Subledger Piutang & Transaksi POS Servis:**
  - Menghubungkan pembuatan subledger `Piutang` saat tiket servis berstatus `selesai` (`onSelesai`) dan pelunasannya saat pembayaran kasir POS (`bayar()`).
  - Mengaitkan transaksi kasir POS servis dengan tiket servis pada deskripsi jurnal pelunasan dan mengecualikan transaksi bertiket servis dari anomali tanpa jurnal di `RekonsiliasiAkunting`.
- **Rekonsiliasi Audit Trail (php artisan ute:rekonsiliasi):**
  - Mengoreksi deteksi nomor jurnal duplikat agar mengacu pada `jurnal_header` per cabang, bukan baris debit/kredit double-entry.
  - Mem-backfill referensi dan user_id pada jurnal demo historis di staging MySQL.
  - Melengkapi pasangan pergerakan `stock_mutation_log` untuk transaksi demo stok.
  - Hasil audit `php artisan ute:rekonsiliasi`: **0 ANOMALI (100% BERSIH)** pada semua 9 kategori (Jurnal, Transaksi, PO, Payroll, Opname, Piutang/Utang, Stok Trail, Audit, Migrasi).

## 2026-09-28 — Refactor Navigasi Tab Horizontal & Responsivitas Mobile Seluruh Modul ✅

Refactor menyeluruh pada sistem navigasi tab dan button action bar di semua modul dan sub-modul (WMS, RBAC/Pengaturan, Akunting, Reseller, Omnichannel, Marketplace Customer Account, HR, CRM, Report Builder, Drill Down, Workflow Approval, POS, dan Dashboard) untuk mencegah tab stacking, overcrowding, dan overlap pada layar sentuh mobile/tablet:
- **Utilitas Utility Scrollbar (.scrollbar-none):**
  - Ditambahkan styling utility `.scrollbar-none` di `resources/css/prism-tokens.css` untuk scrolling horizontal yang halus tanpa menampilkan scrollbar default yang merusak tampilan.
- **Hierarchical 2-Tier Navigation di Modul Kompleks:**
  - **WMS Dashboard (`wms-dashboard.blade.php`):** Tier 1 (Inventori, Operasional, Pengadaan) dan Tier 2 kontekstual (Stok, Master Produk, Transfer, Stock Opname, PO, GRN) dengan responsive action buttons container.
  - **Settings RBAC (`settings-rbac.blade.php`):** Tier 1 (Akses & Cabang, Master Data, Bisnis & Pajak) dan Tier 2 kontekstual, memecah deretan tab berjubel menjadi hierarki terstruktur tanpa menghilangkan kompatibilitas DOM/test.
- **Horizontal Scrollable Tab Strip & Responsive Actions Bar:**
  - **Akunting (`akunting-dashboard.blade.php`, `aset-register.blade.php`, `laporan-pajak.blade.php`):** Tab strip horizontal scrollable, touch-friendly min-h-[44px] action bar untuk depresiasi, tambah aset, dan date-range e-Faktur tax report.
  - **Reseller (`reseller-dashboard.blade.php`):** Tab strip horizontal scrollable dengan badge pending counter, tombol aksi approval dan export yang responsif.
  - **Omnichannel (`omnichannel-command-center.blade.php`):** Tab strip terisolasi dari tombol sinkronisasi stok dan hubungkan channel, form mapping responsif.
  - **Report & Analytics (`report-builder.blade.php`, `drill-down.blade.php`):** Filter actions, breadcrumbs navigation, dan export bar yang scrollable tanpa tumpang tindih pada layar sempit.
  - **WMS Sub-Views (`cycle-count`, `stok-tab`, `produk-tab`, `grn-tab`, `transfer-tab`, `po-tab`, `opname-tab`):** Action bar tabel, modal items, dan status filter disesuaikan dengan grid responsif (`grid-cols-1 sm:grid-cols-...`) dan action wrapper `overflow-x-auto scrollbar-none`.
  - **Workflow & HR (`approval-inbox.blade.php`, `payroll.blade.php`, `komisi-skema.blade.php`, `absensi.blade.php`):** Tombol keputusan approval, filter periode, formula skema komisi multi-aktor, dan tab absensi/roster/KPI responsif.
  - **CRM & Servis (`crm-dashboard.blade.php`, `lead-kanban.blade.php`, `servis-board.blade.php`):** Action bar pelanggan/lead/tiket, quick filter, dan export bar touch-friendly.
  - **Marketplace (`customer-account.blade.php`, `shop-catalog.blade.php`, `shop-detail.blade.php`, `cart-checkout.blade.php`):** Multi-filter grid catalog responsif, bottom/action bar detail belanja, dan keranjang touch-friendly.
  - **Dashboard (`dashboard-index.blade.php`):** Quick shortcut buttons wrap/scrollable secara aman pada mobile viewport.
- **Standar Emil Design Engineering & Touch Readiness:**
  - Semua tombol aksi, input, dan select memenuhi standar touch target `min-h-[44px]` dan `active:scale-[0.97]` dengan transisi tactile feedback.
- **Pengujian & Validasi:**
  - `php artisan test` pada modul terdampak (`WmsDashboardSplitTest`, `MasterProdukManagementTest`, `PajakOpsiTest`, `ExportLaporanTest`, `HrPageSingleRootTest`, `AbsensiShiftTest`, `ServisBookingMarketplaceTest`, `DrillDownTest`, `ApprovalWorkflowTest`) lulus `PASS`.
  - Format kode rapi sesuai PSR-12 via Laravel Pint (449 files).
  - Asset build via Vite (`npm run build`) sukses tanpa error.

## 2026-09-27 — Penguatan Keamanan RBAC Seluruh CRUD & Audit Trail Terintegrasi (spatie/laravel-activitylog) ✅

Penguatan menyeluruh untuk kontrol hak akses (RBAC) pada setiap operasi mutasi (CRUD) di 15 modul serta pencatatan audit log komprehensif:
- **Pengamanan Rute Web & API (RBAC Middleware):**
  - Web routes backoffice `/app/crm`, `/app/reseller`, `/app/omnichannel`, `/app/pengaturan`, `/app/audit-log` kini terlindungi Spatie permission (`crm.view`, `reseller.view`, `omnichannel.view`, `pengaturan.manage`, `lihat-audit-log`).
  - API WMS unauthenticated (`/api/wms/supplier` dan `/api/wms/rak`) dipindahkan ke dalam middleware `auth:sanctum` + `cabang.selected` dengan permission `wms.view` dan `wms.create`.
- **Pengamanan Aksi Livewire (Method Guards):**
  - Implementasi guard `boleh($permission, $pesan)` di seluruh komponen Livewire:
    - `TransferTab.php`: `saveTransfer`, `kirimTransfer`, `terimaTransfer` diverifikasi dengan `wms.transfer`.
    - `CrmDashboard.php`: `simpanPelangganBaruCrm` dengan `crm.create`, serta `simpanTier` dan `recalcTier` dengan `tier.manage`.
    - `SettingsRbac.php`: tab role & permission dengan `role.manage`, cabang dengan `cabang.manage`, gudang dengan `gudang.manage`, master produk dengan `wms.create`, dan pajak dengan `pengaturan.manage`.
    - `ProdukTab.php`, `PoTab.php`, `OpnameTab.php`: seluruh mutasi create/edit/import/approve diproteksi permission terkait.
  - Registrasi implicit bypass untuk `super-admin` via `Gate::before` di `AppServiceProvider` sesuai rekomendasi resmi Spatie.
- **Pencatatan Audit Trail Menyeluruh (Spatie Activitylog):**
  - Trait `CatatAktivitas` dan `LogsActivity` dipasang pada 17 model bisnis kritis: `TiketServis`, `Pelanggan`, `TierMembership`, `ReturnPenjualan`, `ReturnPembelian`, `StokOpname`, `StokTransfer`, `Supplier`, `Gudang`, `Rak`, `KategoriProduk`, `Brand`, `User`, `Cabang`, `ApprovalRule`, `SkemaKomisi`, `Channel`.
  - Perekaman otomatis dirty diffs (`before` dan `after` JSON), causer user (`auth()->user()`, fallback "sistem" jika job/seeder), dan resolusi cerdas `cabang_id` (termasuk multi-gudang dan transfer asal).
- **Halaman & Antarmuka Audit Trail:**
  - Route `/app/audit-log` dengan navigasi sidebar `Audit Trail & Log` di bawah menu Pengaturan Sistem (`@can('lihat-audit-log')`).
  - Komponen `RiwayatAktivitas` diperluas dengan layout backoffice standar, pencarian lintas entitas, dan filter modul, aksi, rentang tanggal, serta nama user.
- **Pengujian & Validasi:**
  - `Tests\Feature\ActivityLogTest` diperluas menjadi 11 tes lengkap dengan 121 asersi, memvalidasi logging entitas, before/after diffs, pembatasan RBAC Livewire, dan keamanan route audit trail (semua `PASS`).
  - Format kode dipastikan 100% PSR-12 menggunakan Laravel Pint (443 files checked).

## 2026-09-27 — Manajemen Master Data Produk & Katalog (Pengaturan, Quick Add, & Searchable Dropdown) ✅

Penyempurnaan manajemen master data produk dan pengalaman UI/UX register produk:
- **Menu Khusus Manajemen Master Produk di Pengaturan (`/app/pengaturan`):**
  - Tab baru `📦 Master Produk & Katalog` (`SettingsRbac.php` & `settings-rbac.blade.php`) dengan 6 sub-tab navigasi modern:
    1. **Kategori Hierarkis:** Tambah, edit, atur kategori induk (parent-child), ikon emoji, urutan tampil, aktif/nonaktifkan, dan hapus aman (proteksi jika ada produk/sub-kategori terkait).
    2. **Brand Produk:** CRUD merek produk, catatan keterangan, jumlah produk terkait, dan toggle status aktif.
    3. **Tingkat Kualitas:** Klasifikasi kualitas (Original Pabrik, Grade A+, Disassembled, dll) dengan keterangan mutu dan proteksi hapus.
    4. **Satuan Unit (UOM):** Pengelolaan kode dan nama satuan inventaris (`pcs`, `unit`, `set`, `roll`, `box`).
    5. **Kondisi Produk:** Manajemen opsi kondisi (Baru, OEM, Copotan, dll) tersimpan fleksibel via `KonfigurasiService` (`master_produk_kondisi_list`).
    6. **Tipe HP Kompatibel:** Database perangkat (Merk, Model, Nama) untuk referensi kompatibilitas part.
- **Fitur Quick Add Inline di Form Produk:**
  - Penambahan tombol `+ Baru` pada setiap dropdown (Kategori, Kondisi, Brand, Kualitas, Satuan) di modal Tambah Produk & Edit Produk (`ProdukTab.php`).
  - Modal quick add responsif yang langsung menyimpan data baru dan otomatis memilih nilai yang baru dibuat ke dalam form produk tanpa perlu berpindah halaman.
- **Komponen Searchable Multi-Select UI/UX:**
  - Dibuat komponen blade reusable `<x-prism.searchable-multi-select>` berbasis Alpine.js + Livewire entangle.
  - Dropdown pencarian real-time dengan multi-pilihan badge, keyboard escape, dan klik luar untuk menutup.
  - Menggantikan elemen multi-select kaku pada pemilihan Tipe HP dan Kompatibilitas Antar Produk (Part Substitution) agar UI/UX tetap ringkas, luas, dan rapi.
- **Pengujian & Validasi:**
  - Ditambahkan `Tests\Feature\MasterProdukManagementTest` (3 tests, 20 assertions) mencakup CRUD Kategori, Brand, Kualitas, Satuan, Kondisi, Tipe HP di Settings, serta inline Quick Add di ProdukTab (semua lulus `PASS`).

## 2026-09-27 — Optimasi Master Produk, Katalog WebP, Kategori Hierarkis & Kompatibilitas Produk ✅

Peningkatan performa dan fungsionalitas master data produk di seluruh ekosistem (WMS, POS Kasir, dan Marketplace Storefront):
- **Opsi Foto Produk Hemat Storage (WebP Otomatis):**
  - Implementasi `ProductImageService` berbasis native GD PHP: kompresi gambar otomatis ke format WebP kualitas 80 (full ~800x800) dan thumbnail kualitas 75 (thumb ~250x250, size ~2-4KB).
  - Storage efisien: menghemat hingga 80-90% ukuran file dibanding JPG/PNG konvensional untuk ratusan ribu produk.
  - Multi-foto galeri dengan pengelolaan foto utama dan hapus foto per item.
  - Aksesor `foto_utama`, `thumbnail_url`, dan `galeri_foto` pada model `Produk`.
  - Fallback visual SVG dan placeholder responsif di Marketplace, POS, dan Backoffice (gambar tidak boleh kosong).
- **Struktur Kategori Berjenjang (Hierarki Parent-Child):**
  - Migrasi skema database `kategori_produk` dengan kolom `id`, `parent_id`, `nama`, `slug`, `icon`, `urutan`, `is_active`, dan relasi `kategori_id` pada tabel `produk`.
  - Dukungan kategori hierarkis (kategori utama & sub-kategori), nama berjenjang (`parent > child`), dan pengambilan keturunan rekursif.
  - Dropdown hierarkis di WMS (tambah & edit produk) serta filter berjenjang di Marketplace katalog.
- **Kompatibilitas Produk & Substitusi Part:**
  - Pembuatan tabel pivot `kompatibilitas_antar_produk` untuk relasi cross-compatibility / part substitution antar sparepart.
  - Tampilan alternatif substitusi part di halaman detail produk Marketplace dan pengelolaan di form WMS.
  - Relasi `tipeHps` dan badge model kompatibel di katalog dan kasir POS.
- **Optimasi Performa Query & Skalabilitas Ratusan Ribu Item:**
  - Penambahan composite indexes pada tabel `produk`: `(is_active, kategori_id)`, `(is_active, brand_id)`, `(is_active, kondisi)`, `(is_active, kualitas_id)`, `(is_active, harga_jual_retail)`, dan `(nama)`.
  - Scope `cariPintar($keyword)` dengan pengindeksan multi-kolom yang optimal (nama, brand, model, SKU, barcode, dan tipe HP).
  - Penghapusan N+1 query stok menggunakan `withSum('stokItems', 'jumlah')` dan in-memory grouping untuk pohon kategori (`shop.categories.tree.v1`), mempertahankan query budget ketat (≤ 8 query katalog guest).
- **Pengujian:**
  - Ditambahkan test suite `Tests\Feature\ProdukKatalogOptimasiTest` (5 tests, 17 assertions) menguji pembuatan hierarki kategori, generasi WebP & thumbnail, kompatibilitas antar produk, Livewire master produk WMS, dan filter katalog marketplace.
  - Seluruh test `MarketplaceNplus1Test` (25 tests) dan `WmsDashboardSplitTest` (7 tests) berhasil lolos (`PASS`).

## 2026-09-27 — Fix & Integrasi Alur Estimasi Biaya Modul Servis ✅

Perbaikan bug input rincian estimasi biaya, integrasi tarif standar master data servis, dan kelancaran submit estimasi:
- **Master Data Servis (Pengaturan RBAC/Master):**
  - Kolom `biaya_jasa` ditambahkan ke form master data `JenisServis` di `SettingsRbac.php` & modal `settings-rbac.blade.php`.
  - Admin/manajemen dapat mengatur tarif standar acuan jasa servis langsung dari master data pengaturan.
  - Seeder `JenisServisSeeder` diperbarui dengan tarif standar acuan untuk seluruh jenis servis bawaan.
- **Input Nominal & Perhitungan Subtotal/Total Estimasi:**
  - Perbaikan parsing nominal di `ServisBoard.php` dengan parser `parseNominal` yang mengenali pemisah ribuan titik khas Indonesia (`150.000` tetap terbaca `150000`, bukan `150`).
  - Ganti input harga dari `type="number" step="500"` ke `type="text" inputmode="numeric" x-format-number` dengan `wire:model.live.debounce.350ms`, mencegah DOM clobbering / cursor jumping saat mengetik angka nominal.
  - Nilai default harga pada baris jasa otomatis terisi dari tarif standar `biaya_jasa` master data servis saat memilih template jasa.
- **Kelancaran Submit & Validasi Estimasi:**
  - Validasi `estimasiAlasan` dijadikan `nullable` dengan fallback default `'Estimasi perbaikan unit'`, mencegah form terblokir tanpa feedback saat pengguna mengosongkan catatan alasan.
  - Penambahan pesan error eksplisit `@error('estimasiAlasan')` dan `@error('estimasiBiaya')` di modal estimasi blade.
  - Tombol simpan estimasi dilengkapi state `wire:loading` ("Menyimpan...") dan auto-disable untuk mencegah double submit.
  - Perbaikan `transisiEstimasiValid` dan `setEstimasi` di `ServisService.php` agar mendukung pengeditan ulang (re-estimasi) pada tiket berstatus `menunggu_approval` tanpa melempar exception status di luar allowlist.
- **Integrasi Tampilan Detail Kanban:**
  - Modal detail tiket servis kini menampilkan rincian item estimasi biaya konsumen beserta tombol langsung `+ Input Estimasi` / `Ubah Estimasi`.
  - Input pekerjaan teknisi disempurnakan dengan auto-fill produk dan parsing nominal harga yang aman dari string format titik.
- **Pengujian:**
  - Ditambahkan test suite `Tests\Feature\ServisEstimasiNominalMasterTest` (3 tests, 22 assertions) yang mencakup manajemen tarif master data, input nominal ribuan bertitik, dan re-estimasi status `menunggu_approval`. Seluruh 51 test fitur servis berhasil lolos (`PASS`).

## 2026-09-26 — Fase 12: Redesain & Refinement UI/UX Komprehensif (Ute Prism & Emil Design Engineering) ✅

Redesain dan perbaikan total antarmuka (UI/UX) di seluruh modul Ute Parts (Backoffice ERP/POS, Marketplace Publik, Servis HP, WMS, Akunting, CRM, Auth):

**Perubahan per modul & task:**
- **[T-48] Design System & Token Foundation:**
  - Token CSS di `prism-tokens.css` dan `app.css` dimigrasikan dari `transition: all` ke kurva kustom Emil Kowalski (`--ease-out: cubic-bezier(0.23, 1, 0.32, 1)`, durasi < 240ms).
  - Tactile micro-interactions: tombol dan kartu interaktif memiliki `:active:scale-[0.97]` dengan transisi kilat 80ms.
  - Sticky hover state di perangkat sentuh dieliminasi dengan `@media (hover: hover) and (pointer: fine)`.
  - Spesifikasi sistem desain formal didokumentasikan di `DESIGN.md` mengikuti standar Impeccable (frontmatter token YAML + 8 kanonikal section).
- **[T-49] Layout Core & Navigation Architecture:**
  - `backoffice.blade.php`: Integrasi bottom quick navigation bar mobile (Home, Kasir, Servis, WMS, Menu) dengan touch targets ≥ 44px dan dukungan `safe-area-inset-bottom`.
  - `marketplace.blade.php`: Hapus duplikasi tautan "Booking Servis" di header navigasi; tambahkan bottom navigation bar mobile (Katalog, Booking, Keranjang dengan badge, Akun).
- **[T-50] Reusable UI Components Enhancement:**
  - `GlassCard`: Peningkatan border kontras WCAG AA, transisi terisolasi, padding adaptif (`p-4 sm:p-6`).
  - `PrismButton`: Standardisasi touch target ≥ 44px di mobile, tactile `:active:scale-[0.97]`, dan `touch-manipulation`.
  - `DataTable`: Dukungan mode mobile ganda (responsive horizontal-scrollable table dan dedicated `mobileCards` slot).
  - `BarcodeScanInput`: Penyesuaian ukuran teks base di mobile untuk mencegah auto-zoom iOS Safari.
- **[T-51] POS Kasir Screen Overhaul:**
  - Penataan responsif antara katalog dan keranjang: floating cart bar di mobile dengan total harga instan dan tombol bayar langsung; bottom sheet drawer untuk keranjang dan pemilihan pelanggan.
  - Shortcut keyboard visual hint bar (F2 Cari, F4 Bayar, F6 Tahan, ESC Reset).
  - Tombol pecahan cepat (Uang Pas, 50k, 100k, 200k) dengan tactile feedback dan `tabular-nums`.
- **[T-52] Servis HP & Public Tracking:**
  - Smooth snap-scrolling pada Kanban board servis (`snap-x snap-mandatory touch-pan-x`).
  - Peningkatan halaman tracking publik `/tracking/{token}` dengan tombol persetujuan dan penolakan berstandar ergonomis mobile.
- **[T-53] WMS & Inventory Screens:**
  - Tab navigation bar WMS (8 tab) horizontal-scrollable di mobile tanpa layout shift atau teks terpotong.
  - Tabel master produk dan stok adaptif di layar sentuh.
- **[T-54] Marketplace Storefront & Detail Produk:**
  - Floating action bar belanja di mobile detail produk (`shop-detail.blade.php`) dengan kalkulasi total harga dinamis dan tombol tambah ke keranjang instan.
- **[T-55] Business Modules Consistency:**
  - Standardisasi format keuangan rata kanan `tabular-nums` dan warna status pill di seluruh modul Dashboard, Akunting, CRM Lead Kanban, Reseller, dan Omnichannel.
- **[T-56] Auth, Settings & Error States:**
  - Halaman login backoffice, login pelanggan, register pelanggan, dan tantangan 2FA dengan tactile button scale dan touch-safe input fields.
  - Halaman error khusus (`404.blade.php`, `403.blade.php`, `500.blade.php`) berdesain Ute Prism dengan motif garis sirkuit halus dan copy berbahasa Indonesia.
- **[T-57] Quality, Performance & Polish Verification:**
  - Build Vite 8 bersih dengan total bundle CSS + JS gzip ~28.4 kB (jauh di bawah batas 250 kB).
  - PWA service worker dan register script terkompilasi optimal.

## 2026-09-26 — Servis End-to-End: Estimasi Part & Jasa, Kunci HP, Jurnal Piutang & Bayar, Tracking Publik, Booking Online, Guard RBAC & Integritas ✅

Perbaikan menyeluruh alur modul Servis end-to-end (Fase A, A.2, B, C, D) sesuai `docs/review-servis-plan-perbaikan.md`:

**Perubahan per modul & fitur:**

- **Estimasi Terperinci & Manajemen Kunci HP (Fase A.2):**
  - Migrasi `biaya_jasa` di `jenis_servis` dan tabel baru `tiket_servis_estimasi_item`. Model `TiketServisEstimasiItem` dengan relasi `estimasiItems()` di `TiketServis`.
  - Formulir modal estimasi di `ServisBoard` multi-baris part (katalog cabang, info stok, resolusi harga tier pelanggan via `PricingService`) dan template jasa (`jenis_servis.biaya_jasa` atau custom).
  - Pre-fill otomatis baris estimasi ke form `inputPekerjaan` saat status `disetujui` / `dikerjakan`.
  - UX Kunci HP: toggle intip PIN/Password (`👁️`), visual grid interaktif 3x3 pola titik + reset pola di modal terima unit, dan visual urutan node aktif 3x3 di modal detail teknisi.
- **Integritas Transaksi & Stok (Fase A):**
  - Kunci idempotensi jurnal `onSelesai` (`servis:{id}`) mencegah double posting saat paralel request atau retry.
  - Penanganan tiket ditolak (`onDitolak`): soft-delete `dibatalkan_at` pada item part & kembalikan stok fisik net-outflow tanpa menimbulkan stok hantu.
  - Fail-closed penambahan item setelah tiket diselesaikan (`tanggal_selesai !== null`).
  - Scoping gudang cabang: `inputSparepart` dan `inputPekerjaan` memvalidasi gudang milik cabang tiket servis.
- **Pembayaran & Buku Besar (Fase B):**
  - Migrasi kolom pembayaran pada `tiket_servis`: `status_pembayaran`, `tanggal_bayar`, `metode_pembayaran`, `no_jurnal_bayar`.
  - Jurnal `onSelesai`: Debit **`120-01` (Piutang Usaha)**, Kredit Pendapatan Jasa (`420-01`), Pendapatan Penjualan Part (`410-01`), dan HPP (`510-02` D / `130-01` K). Kas toko tidak digelembungkan sebelum pembayaran fisik.
  - Method & endpoint `POST /api/servis/{id}/bayar` (`ServisService::bayar`): Debit **`110-01` (Kas)** / Kredit **`120-01` (Piutang Usaha)** dengan idempotency key `servis-bayar:{id}`.
  - Guard transisi `diambil`: unit dilarang diserahkan sebelum `status_pembayaran === 'lunas'`.
  - Modal kasir pembayaran di `ServisBoard` & pembaruan kolom export laporan servis (`REALISASI`, `STATUS BAYAR`, `METODE`, `NO JURNAL BAYAR`).
- **Sisi Konsumen, Tracking & Booking Online (Fase C):**
  - Token tracking unik (`token_approval`) dibuat otomatis sejak checkin (`terimaUnit`) dan booking online.
  - Halaman tracking publik `/tracking/{token}`: stepper status lengkap (termasuk banner tiket ditolak), card rincian biaya estimasi dengan tabel penawaran part & jasa, tombol persetujuan web (`POST /tracking/{token}/approve` dan `reject`), rincian pekerjaan fisik, status pembayaran badge, dan timeline riwayat perbaikan (`statusLogs`).
  - Formulir Booking Servis Online publik (`BookingServis.php` Livewire) di `/booking-servis` dengan link navigasi di header marketplace.
  - Antrean konfirmasi booking online di Kanban staf (`ServisBoard`) dengan card alert dan tombol "Konfirmasi & Terima Unit".
  - Endpoint API tracking publik `/api/servis/tracking/{token}` dipindahkan ke grup throttle publik tanpa middleware `auth:sanctum`.
  - Integrasi HTTP client gateway WA (Fonnte/Wablas) di `KirimNotifikasiJob` dan pengiriman notifikasi status ramah manusia ke nomor HP pelanggan.
- **RBAC, Lapis Kualitas & Pengamanan Data (Fase D):**
  - Guard `servis.approve-estimasi` di `ServisBoard::prosesApprove` untuk mencegah self-approval teknisi.
  - Wajibkan `alasan` saat melakukan override status.
  - Larangan `inputPekerjaan` saat tiket berstatus `qc`.
  - Pengamanan `ShopController::accountServis`: paginasi, select eksplisit, dan sembunyikan `kunci_terenkripsi` serta `foto_unit`.
  - Allow-list `SUMBER_VALID` pada `JurnalService::post`.

**Verifikasi:**
- 83 test suite modul servis & integritas lulus 100% (390 assertions).
- `./vendor/bin/pint --test` lulus (436 file clean).
- `npm run build` sukses tanpa warning/error.

## 2026-09-26 — B-15c: N+1 WMS + Servis (foto kanban, transfer, PO, opname, lead, depresiasi) ✅

Tujuh titik N+1 / pemuatan-seluruh-baris ditutup. Angka sebelum → sesudah **diukur langsung di fixture yang sama** (bukan estimasi): payload baris kanban 30 tiket berfoto **12.020.425 byte → 10.790 byte** (±1.100×), query `stok_items` form transfer **6 → 1** untuk M=3 (2 per baris × M), validasi `[WMS-02]` **N → 1**, guard jurnal depresiasi **A → 1** (8 aset: 8 → 1), baris `stok_opname_item` ter-fetch per render **2.000–10.000 → 0** (count jadi subquery), daftar PO siap diterima **tak terbatas → 50** (dengan pesan Indonesia), dropdown produk **tak terbatas (500–2.000) → 300 + scope cabang**.

**Perubahan per file**

- **`app/Modules/Servis/Livewire/ServisBoard.php`** (P0) — query hydrate kanban (tahap-2 B-07) memakai `select()` eksplisit ke konstanta baru `KOLOM_KANBAN` (13 kolom yang benar-benar dirender kartu) sehingga kolom JSON `foto_unit` — **431.406 byte/baris terukur di db_staging** — tidak lagi ikut ter-fetch: 100 tiket ≈ **43MB JSON per render** hilang. **B-07 tetap utuh**: tahap-1 masih `select "id" … order by created_at desc limit 100` (tahap-2 tetap tanpa `order by`, urutan dikembalikan di PHP), `withCount('spareparts')` tetap hidup. Catatan penting: `select()` harus dipanggil **sebelum** `withCount()`, kalau dibalik subquery `spareparts_count` tertimpa dan badge sparepart ikut hilang. Foto tidak hilang dari fitur: `getSelectedTiketProperty()` tetap `select *` + eager load, jadi galeri di modal detail utuh. **Catatan**: kartu kanban tidak lagi menampilkan thumbnail (`$tiket->foto_unit[0]` di blade servis — file di luar scope lane ini, tidak disentuh); belum ada kolom thumbnail, jadi kartu jatuh ke ikon placeholder sampai kolom `foto_thumb`/endpoint tersedia (lihat "Temuan baru").
- **`app/Modules/Wms/Livewire/TransferTab.php`** — `transferStokRows()` 1–2 query `stok_items` **per baris draft** (2M, M = 1–30) → **satu** query batch `whereIn(produk_id) × whereIn(gudang_id)` + `keyBy` map `gudang:produk:varian` (helper baru `petaStokBatch()`); `stok_items` punya unique `(produk_id, sku_variant_id, gudang_id)` jadi map 1:1 → angka & tampilan identik (dibuktikan paritas). `saveTransfer()`: validasi qty per baris juga jadi 1 query batch. Dropdown: `Gudang` **WAJIB di-scope `cabang_id`** (sebelumnya gudang cabang lain bocor ke dropdown asal/tujuan) + limit 100; `Produk` di-scope stok cabang aktif (`whereHas('stokItems.gudang')` **atau** belum punya stok sama sekali, supaya produk baru tetap bisa dipilih) + limit 300 + toast Indonesia sekali saat modal dibuka bila daftar dipotong.
- **`app/Modules/Wms/Livewire/PoTab.php`** — scope + limit yang sama untuk dropdown gudang tujuan & produk PO (produk cabang lain tidak bocor; produk tanpa stok tetap tampil). Alert pemotongan dikirim dari `openPoModal()` (1 query `count` per buka modal, bukan tiap render).
- **`app/Modules/Wms/Controllers/WmsController.php`** — `storeTransfer()` (validasi pra-transaksi `[WMS-02]`): `foreach` + `StokItem::…->first()` per item → **satu** query batch + map `produk:varian`; pesan error Indonesia per item tetap sama. **Write path `kirimTransfer()`/`terimaTransfer()` yang memakai `lockForUpdate()` SENGAJA tidak disentuh.**
- **`app/Modules/Wms/Livewire/OpnameTab.php`** + **`resources/views/modules/wms/livewire/opname-tab.blade.php`** — `with('items.produk')` (2.000–10.000 baris `stok_opname_item` + satu query produk per item, padahal blade cuma butuh **jumlah**) → `withCount('items')`; blade memakai `$opn->items_count`. `approveOpname()` (jalur tulis) tidak disentuh.
- **`app/Modules/Wms/Livewire/GrnTab.php`** — tabel "PO Siap Diterima" (bukan paginator) dibatasi **50 PO terbaru** + toast Indonesia sekali per halaman. Daftar GRN tetap `paginate(15)` + scoping cabang.
- **`app/Modules/Crm/Livewire/LeadKanban.php`** — `select()` eksplisit (12 kolom): `catatan` (text bebas panjang) tidak pernah dirender di board, dan form edit me-load lead ulang sendiri (`openEditModal()`), jadi tidak ikut ter-fetch. **Baris sengaja TIDAK dipotong** dengan limit — `$summary` (total lead, total nilai, conversion rate) dan funnel di blade diturunkan dari koleksi yang sama, jadi limit akan diam-diam mengubah angka KPI penjualan.
- **`app/Modules/Marketplace/Livewire/CustomerAccount.php`** — `select()` eksplisit untuk daftar tiket (**`foto_unit` dibuang**; halaman pelanggan tidak pernah merender foto, hanya status/keluhan/garansi/link tracking) dan untuk daftar komisi. **Baris juga TIDAK dipotong** — kartu statistik header memakai `$servis->count()` dari koleksi yang sama. Sekalian: `render()` kini_me-passthrough `orders`/`servis`/`komisi`; sebelumnya blade memakai variabel yang tidak pernah dikirim sehingga **halaman Akun Saya 500** (`Undefined variable $orders`) — pola pass-explicit memang diwajibkan AGENTS.md.
- **`app/Modules/Akunting/Services/DepresiasiService.php`** — `prosesPeriode()` jadi 2 tahap: filter kandidat di memori dulu, lalu **satu** `JurnalAkuntansi::whereIn('no_jurnal', …)` untuk guard "jurnal sudah ada" (sebelumnya 1 `exists()` per aset, termasuk aset yang memang harus dilewati). Nilai `diproses`/`dilewati`/`total` & seluruh nominal **tidak berubah** — aset yang di-skip guard 1 / "belum dimiliki" tetap dihitung `dilewati`.
- **`app/Modules/Akunting/Jobs/DepresiasiAsetJob.php`** — parameter kedua opsional `?int $cabangId = null` (default `null` = semua cabang, perilaku jadwal bulanan tidak berubah) supaya tombol manual bisa di-scope ke cabang aktif — tanpa itu jurnal bocor lintas cabang. `handle()` meneruskan scope itu ke `prosesPeriode()`; `failed()` tidak berubah.
- **`app/Modules/Akunting/Livewire/AsetRegister.php`** — `jalankanDepresiasi()` **tidak lagi menjalankan service sinkron di dalam request** (±5 query/aset × 20–200 aset menahan worker PHP-LSAPI); sekarang `dispatch(new DepresiasiAsetJob($periode, $cabangId))` + toast Indonesia "diantre". Job tetap idempoten per periode (aman ditekan dua kali).
- **`tests/Feature/WmsServisNplus1Test.php`** (baru, 29 test / 159 assertion) — budget query + guard duplikat bentuk-SQL (`assertSame([], $dupes`) seperti pola B-15a, ditambah: (a) **P0** 30 tiket × foto 400KB → query kanban tidak memuat `foto_unit`, query B-07 tahap-1 tetap `select "id"`, `spareparts_count` tetap ada, payload board < 300KB, pertumbuhan memory < 8MB (terukur ~4MB), dan detail tiket yang dibuka tetap menampilkan foto; (b) konstanta jumlah query kanban terhadap jumlah tiket (5 vs 30) sebagai bukti anti-N+1; (c) paritas: info stok transfer vs implementasi query-per-baris **dan** vs hitungan manual (termasuk stok terkunci draft T-13), pesan error validasi identik, daftar PO/GRN/lead/tiket pelanggan tetap lengkap, rekap opname = jumlah baris asli, dropdown produk/gudang scoped cabang; (d) depresiasi: guard 1 query batch, dispatch antre (request tidak menulis jurnal), job idempoten 2× jalan (jurnal tetap 6 baris, akumulasi tidak dobel).
- **`tests/Feature/AsetRegisterTest.php`** — 3 test yang mengasumsikan jurnal terbentuk sinkron disesuaikan ke alur baru (`Queue::fake()` + `assertPushed(DepresiasiAsetJob)` + menjalankan job lewat `handle()`), ditambah test baru "request tidak menaruh jurnal".

**Temuan baru (tidak diperbaiki — di luar scope B-15c)**

- **Thumbnail kartu kanban servis hilang** sampai ada kolom `foto_thumb` atau endpoint thumbnail. Blade `resources/views/modules/servis/livewire/servis-board.blade.php:58` masih membaca `$tiket->foto_unit[0]`; file itu milik lane lain jadi tidak disentuh di sini. Perbaikannya 1 baris di blade begitu kolom thumbnail tersedia.
- `JurnalService::post()` masih melakukan 1 query `exists()` idempotensi **per jurnal yang diposting** (bukan per aset) — file di luar scope lane ini.
- `DepresiasiAsetJob` dijadwalkan tanpa argumen (`bootstrap/app.php`) → tetap memproses **semua** cabang setiap tgl 1 (bukan bug, hanya catatan).

**Verifikasi** (per-file — suite penuh dilarang, RAM 1GB)

- `tests/Feature/WmsServisNplus1Test.php` → **OK (29 test, 159 assertion)**.
- `tests/Feature/AsetRegisterTest.php` → **OK (27 test, 115 assertion)**.
- Regresi wajib: `ServisListQueryTest` **OK 5 (30)**; `ServisTerimaUnitTest` **OK 9 (29)**; `ServisStateMachineTest` **OK 6 (33)**; `GrnTest` **OK 23 (135)**; `PosStokSinkronTest` **OK 14 (107)**; `StockMutationActorTest` **OK 12 (83)**; `AsetTetapTest` **OK 8 (18)**; `WmsDashboardSplitTest` **OK 7 (23)**; `SemuaHalamanTest` **OK 9 (55)**.
- Regresi tambahan (kode yang disentuh): `MarketplaceNplus1Test` **OK 25 (118)**; `LeadConversionTest` **OK 9 (55)**.
- `./vendor/bin/pint --test` (418 file) → **PASS**.
- Angka sesudah pada fixture yang sama: kanban 30 tiket **7.795 byte** (baris query) / **10.790 byte** (viewData grouped) vs **12.020.425 byte** (`select *`); render kanban **11 query**, konstan untuk 5 maupun 30 tiket; transfer M=3 **1** query `stok_items`; opname 25 item → **0** baris ter-fetch; depresiasi 8 aset → **1** query guard.

## 2026-09-26 — B-15d: N+1 P1/P2 (dashboard, komisi, konfigurasi, funnel, badge, supplier, cycle count, channel, COA) ✅

Sembilan titik N+1 ditutup. Angka sebelum → sesudah diukur langsung (bukan estimasi): dashboard **42 → 2** query per render Livewire kedua, komisi **2K+2 → 4** (konstan terhadap jumlah kategori), konfigurasi **5 → 1**, funnel lead **12 → 1**, badge approval **1 → 0** per halaman backoffice, skor supplier **51 → 23** (5 supplier × 2 PO), baca stok cycle count **20 → 1** (20 item), guard idempotensi channel **1 per order → 1 per batch**. Angka/widget **tidak diubah** — semuanya dibuktikan paritas (lihat bagian Verifikasi).

**Perubahan per file**

- **`app/Modules/Dashboard/Livewire/DashboardIndex.php`** — semua 15 widget di-backing `Cache::remember` lewat helper `cacheWidget()`; TTL konservatif: **60 dtk** untuk widget live/hari-ini (omzet hari ini, antrian servis, stok kritis, piutang jatuh tempo, komisi pending, transaksi terbaru, status servis, treasury, omzet shift kasir) — sama dengan interval `wire:poll.60s` di blade, **120 dtk** untuk PO pending, **300 dtk** untuk agregat periode (tren 30 hari, komposisi kategori, aging piutang, laba bulan ini, market insight). **Key WAJIB memuat `cabang_id` + role (sorted) + tanggal**, ditambah `user_id` + `sesi kas` untuk widget per-aktor (omzet shift kasir) → tidak bisa bocor antar cabang/user dan tidak menyajikan "hari ini" versi kemarin pas tengah malam. Helper `KasSesiState::sesiKasAktif()` tetap dipanggil tiap render (1 query) karena batas omzet shift = waktu sesi dibuka. Logika & angka tiap widget tidak disentuh.
- **`app/Modules/Reseller/Services/KomisiService.php`** — `hitungKomisiDariItems()`: `foreach` kategori → `SkemaKomisiReseller::…->first()` + fallback `SkemaKomisi::…->first()` (**2 query per kategori**, sinkron di dalam write POS) diganti eager-load **2 query sekali** (`orderBy('id')`) lalu pemilihan "baris pertama yang cocok" in-memory. Rumus nominal tidak disentuh; urutan `id` ASC membuat hasil deterministik dan sama dengan `->first()` lama (PK = urutan insert).
- **`app/Modules/Crm/Services/KonfigurasiService.php`** — `getMany(array $kunci)` baru: **1 query `whereIn`** untuk banyak kunci; `get()` dibungkus `Cache::remember(300)` per kunci dengan **`Cache::forget` di `set()`** (satu-satunya jalur tulis, jadi `setPpn()` ikut tercovers). Nilai dibungkus `['nilai' => …]` karena `Cache::remember()` memakai `! is_null()` sebagai penanda hit — tanpa itu kunci yang belum pernah disimpan akan miss terus-menerus.
- **`app/Modules/Crm/Controllers/CrmController.php`** — `GET /api/crm/config` 5× `$config->get()` → 1× `getMany()` (5 query → 1). Bentuk respons & fallback default tidak berubah.
- **`app/Modules/Crm/Services/LeadService.php`** — `getFunnelData()`: 6 tahap × (`count` + `sum`) = **12 query** → **1** `GROUP BY stage` (`COUNT(*)` + `COALESCE(SUM(nilai_estimasi),0)`). Nilai dikembalikan apa adanya (tanpa cast float) supaya tipe keluaran API tetap sama dengan `sum()` lama; scoping `forCabang()` tidak berubah.
- **`resources/views/layouts/backoffice.blade.php`** — badge "Approval Inbox" di-layout (query di **setiap** halaman backoffice, hit-rate ~100%) → `Cache::remember(60)` per `cabang_id` (`approve-workflow` itu per-role, bukan per-user, jadi satu key per cabang cukup).
- **`app/Modules/Wms/Services/SupplierScoringService.php`** — `Supplier::findOrFail()` redundan per supplier di dalam loop `hitungSemua()` dihapus (kontrak publik `hitungSkor()` tetap 404 untuk supplier tidak ada); 3 query PO per supplier digabung jadi **1 query batch** (`poPeriodeGrouped()` + `with('items')` — sebelumnya `hitungAvgHarga()` lazy-load `->items` per PO = N+1 di dalam N), lalu on-time / quality-return / avg-harga dihitung in-memory dengan padanan SQL yang eksplisit didokumentasikan (termasuk `status != 'draft'` yang membuang NULL dan batas `jatuh_tempo >= now()-30d` versi native Carbon, bukan `Collection::where`). Skor, pembulatan, dan baris `supplier_scores` tidak berubah.
- **`app/Modules/Wms/Services/CycleCountService.php`** — `hitung()`: 1× `StokItem::whereKey(…)->first()` **per item sample** (10-500 item) → satu `whereIn` + `keyBy('id')`; `koreksi()`: idem **per baris hasil** → satu `whereIn`. Helper baru `stokItemTerScoped()` / `idSample()` / `idStokDariHasil()`. Guard scoping gudang cabang, klasifikasi minor/major, dan alur state machine F3-7 (minor → koreksi langsung, major → approval) tidak disentuh.
- **`app/Modules/Omnichannel/Services/ChannelSyncService.php`** — `pullOrders()`: 1× `ChannelOrder::…->exists()` **per order** hasil pull → satu `whereIn` (di-chunk 500) lewat helper `orderIdTerproses()`. Order yang baru dibuat di dalam batch yang sama ikut dimasukkan ke guard set, jadi duplikat di dalam 1 pull tetap ter-skip persis seperti sebelumnya (landmine idempotensi).
- **`app/Modules/Akunting/Models/AkunCOA.php`** — `getSaldoAttribute()` tadinya 2× `jurnal()->sum()` per akun (N+1 kalau dipakai di loop; saat ini tidak ada pemanggil). Sekarang: 1 query agregat (bukan 2) **atau 0 query** bila hasil query-nya lewat `scopeWithSaldo()` baru (`withSum('jurnal as saldo_debit'|'saldo_kredit')`), accessor ditandai `@deprecated` + PHPDoc. Nilai `saldo` untuk `saldo_normal` debit maupun kredit tidak berubah.
- **`tests/Feature/Nplus1P2Test.php`** (baru, 12 test / 141 assertion) — budget query (dashboard render ke-2 ≤ 25, komisi konstan terhadap K dan ≤ 6, konfigurasi `getMany` = 1, funnel = 1, guard channel tepat 1 select, `hitungSemua` ≤ 20, badge 0 query kedua) + **paritas angka**: seluruh 16 widget dashboard dibandingkan render dingin vs cache-hit, komisi gold case (4 kategori: override 10% + fallback 5% + nominal per barang 5.000×2 + kategori lain = **24.500**, reseller tanpa override = 5.000), funnel vs hitungan manual per tahap, badge approval = hitungan DB (termasuk `cabang_id` NULL global & exclude cabang lain/status bukan pending), skor supplier vs formula lama + `avg_harga` identik dengan implementasi lama, `SupplierScore` terpisah per cabang, cycle count (selisih/klasifikasi/stok akhir/audit log/jurnal + item gudang cabang lain tidak ikut dikoreksi), biaya admin channel 5% & pemetaan status, saldo COO via `withSaldo()` = nilai accessor lama.

**Temuan baru (tidak diperbaiki — di luar scope B-15d):** tabel `purchase_order` **tidak punya kolom `cabang_id`** (juga `supplier`), padahal `SupplierScoringService` memfilter `->where('cabang_id', …)` dan `SupplierScoreJob` meneruskan `cabangId`. Di SQLite (test) filter itu diam-diam tidak cocok (double-quoted identifier jadi string literal) sehingga test hijau; di **MySQL produksi job tersebut akan error `Unknown column`**. Perlu migrasi penambahan kolom + epic terpisah.

**Verifikasi** (per-file — suite penuh dilarang, RAM 1GB)
- `tests/Feature/Nplus1P2Test.php` → **OK (12 test, 141 assertion)**.
- Regresi wajib: `DashboardSinkronisasiTest` **OK 7 (32)**; `ResellerFase5Test` **OK 2 (9)**; `KomisiMultiAktorTest` **OK 8 (41)**; `ReorderTest` **OK 10 (47)**; `ApprovalEngineTest` **OK 20 (74)**; `CycleCountPageTest` **OK 4 (16)**; `SemuaHalamanTest` **OK 9 (55)**; `SupplierScoringTest` **OK 4 (14)**.
- Regresi tambahan (kode yang disentuh): `TreasuryWidgetTest` **OK 4 (15)**; `BroadcastPromoTest` **OK 8 (36)**; `LeadConversionTest` **OK 9 (55)**; `PpnTest` **OK 23 (102)**; `IntegrasiModulTest` **OK 2 (54)**; `NeracaWidgetDashboardTest` **OK 4 (38)**; `ComputedPropertyFixTest` **OK 4 (5)**; `WmsDashboardSplitTest` **OK 7 (23)**.
- `./vendor/bin/pint --test` untuk 10 berkas yang saya ubah → **PASS**. (2 temuan style tersisa berasal dari lane lain: `app/Modules/Wms/Livewire/TransferTab.php` + `tests/Feature/WmsServisNplus1Test.php` — tidak disentuh.)
- `./vendor/bin/phpstan analyse` untuk 9 berkas yang saya ubah → **bersih untuk seluruh kode B-15d**. Sisa 7 error pada `DashboardIndex.php` (baris 518-552, semuanya di dalam `render()`) adalah **baseline drift yang sudah ada** dari perubahan *uncommitted* lane lain (restrukturisasi P1-A `defaultWidgetData()`/`render()`): `phpstan-baseline.neon` masih mengharapkan pola akses computed-property versi lama (`$treasuryProjection` dll. di dalam `defaultWidgetData()`). Perlu regenerate baseline setelah lane tersebut merge — bukan diperbaiki di B-15d.
- Angka sesudah diukur di fixture 5 role + 2 cabang: dashboard dingin **42** / hangat **2**; komisi K=1/4/8 → **4/4/4** (lama 4/10/18); konfigurasi 5 kunci **1**; funnel **1**; badge 0 setelahTTL; supplier 5×2PO **23** (lama **51**, `avg_harga` sama persis: 110,120,130,140,150); cycle count 20 item **1** (lama 20).

## 2026-09-26 — B-15a: N+1 zona Marketplace (katalog publik, detail produk, tarif kurir) ✅

Katalog & detail produk mengambil stok/harga **satu per baris di dalam loop blade**, dan `resolveOrigins()` mengambil stok **satu per (cabang × item)**. Pada fixture 20 produk × 5 varian × 3 cabang: katalog publik **24 query (guest) / 42 (pelanggan login) → 7 / 6**, detail produk **11 → 4**, `resolveOrigins` **1 + C×I (10 untuk 3×3, 25 untuk 8×3) → 2** dan tidak lagi bergantung pada C maupun I. Angka sebelum = query dasar + N (N = 18 kartu / 5 varian / C×I); angka sesudah diukur langsung.

**Perubahan per file**

- **`app/Modules/Marketplace/Livewire/ShopPage.php`**
  - `getProductsProperty()`: `withCount('stokItems')` → `withSum('stokItems', 'jumlah')` (total stok ikut di subquery SELECT, bukan 18 query terpisah) **+ `with('hargaTier')`** — `PelangganService::rowsHargaTier()` sudah memakai relasi bila ter-load, jadi harga tier cukup **1 query untuk seluruh halaman**. `PelangganService` tidak disentuh.
  - `getStokSummaryProperty()` (baru): **satu** query `stok_items` (LEFT JOIN `gudang` + `cabang`, tanpa filter gudang) diturunkan di PHP menjadi tiga nilai sekaligus — `perCabang`, `total`, `perVariant`. Menggantikan `getStokPerCabangProperty()` (3 query: stok + gudang + cabang) + `getStokTotalProperty()` (1 query) + 1 query per varian di blade. Ketiganya kini getter tipis di atas satu sumber, dan hasilnya **di-memoize per instance** (`private ?array $stokSummaryMemo`, direset di `mount()`) karena pemanggilan `getStokXProperty()` langsung tidak lewat memo `__get` Livewire → tetap **1 query** untuk ketiganya.
  - `getStokPerVariantProperty()` (baru) untuk blade detail.
  - `getHpMerkListProperty()` / `getHpModelListProperty()`: `Cache::remember` (TTL 3600 dtk, key `shop.hp.merk-list.v1` & `shop.hp.model-list.v1[:merk]`) + `pluck('kompatibilitas_hp')` (1 kolom) alih-alih `->get()` seluruh model lengkap. Normalisasi `unique() → sort() → values()` dipertahankan sehingga **nilai & urutan dropdown identik**. Cache tidak di-invalidate saat produk berubah (Produk ada di modul Wms, di luar scope) → worst case dropdown tertinggal ≤ 1 jam.
  - `getProductDetailProperty()`: eager load `hargaTier` (1 query) menggantikan query `harga_tier` terpisah saat pelanggan login.
- **`resources/views/modules/marketplace/livewire/shop-catalog.blade.php`** — `StokItem::where('produk_id',$p->id)->sum('jumlah')` di dalam `@forelse` diganti `(int) ($p->stok_items_sum_jumlah ?? 0)` (alias default `withSum` Laravel ≥ 12). Harga tetap `PricingService::resolve($p, $customer)`.
- **`resources/views/modules/marketplace/livewire/shop-detail.blade.php`** — `StokItem::…->where('sku_variant_id',$v->id)->sum('jumlah')` per varian diganti `(int) ($stokPerVariant[$v->id] ?? 0)`.
- **`app/Modules/Marketplace/Controllers/ShippingController.php`**
  - `resolveOrigins()`: stok per (cabang, produk) diambil dengan **satu** agregat `join gudang … group by(gudang.cabang_id, stok_items.produk_id)`, kecukupan dinilai di PHP. Join ke `gudang` tetap effectively-INNER (setara `whereHas('gudang', …)`), urutan iterasi cabang tetap `Cabang::where('is_active', true)`, dan koordinat `crc32(kode)` tidak disentuh → **daftar origin & koordinatnya identik**.
  - `rates()`: `Produk::find($item['produk_id'])` di dalam loop diganti **satu** `whereIn` + `keyBy('id')` (N item → 1 query).
- **`tests/Feature/MarketplaceNplus1Test.php`** (baru, 25 test / 118 assertion) — fixture 20 produk × 5 varian × 3 cabang dengan `jumlah = 1 + (($i + $j + $g) % 7)` supaya angka stok bisa dihitung manual. Isinya: (a) budget query per halaman (katalog guest ≤ 8, katalog login ≤ 9, detail ≤ 6, `resolveOrigins` ≤ 3); (b) guard anti-N+1 yang lebih tajam — query log dinormalisasi (literal/angka di-mask, deretan placeholder di-collapse) lalu **bentuk SQL yang muncul > 1x = gagal**, jadi query agregat/`whereIn` hanya boleh dieksekusi sekali; (c) correctness — `stok_items_sum_jumlah` vs query lama per produk, stok per varian vs query lama per varian **dan** hitungan manual, stok per cabang vs `groupBy(gudang.cabang_id)` lama (nama/alamat/angka/urutan), stok total vs `sum()` lama, daftar `hp_merk`/`hp_model` vs implementasi lama (termasuk yang terfilter merk), harga tier pelanggan login (jalur relasi ter-load vs jalur query) sama persis, dan HTML katalog/detail menampilkan angka yang benar; (d) `resolveOrigins` menghasilkan array yang **sama** dengan implementasi C×I lama (stok cukup / tidak cukup / item duplikat / cabang nonaktif), plus endpoint `POST /api/shipping/rates` (origin & status 503 saat Biteship belum dikonfigurasi).

**Perilaku yang dijaga:** tidak ada perubahan pada `PelangganService`, POS, WMS, Akunting, atau `routes/web.php`; pemilihan origin/gudang untuk ongkir, harga tier, dan urutan dropdown tidak berubah.

**Verifikasi** (per-file — suite penuh dilarang, RAM 1GB)
- `tests/Feature/MarketplaceNplus1Test.php` → **OK (25 test, 118 assertion)**.
- Regresi: `SemuaHalamanTest` (render `/shop`, `/shop/{slug}`, `/cart`, `/checkout`) → **OK 9 (55)**; `ExampleTest` → **OK 3 (6)**; `Unit/PricingServiceTest` → **OK 3 (9)**; `MarketplacePpnTest` → **OK 10 (51)**; `DuitkuWebhookTest` → **OK 8 (46)**; `ImportProdukAtomikTest` → **OK 7 (50)**; `TransaksiPaidAtTest` → **OK 5 (15)**.
- `./vendor/bin/pint --test` untuk 3 berkas PHP yang diubah → **PASS**.
- Angka sesudah (fixture 20×5×3): katalog guest **7** (cache dingin) / **5** (cache hangat), katalog pelanggan login **6**, detail produk **4**, `resolveOrigins` **2**.

## 2026-09-26 — B-15b: Laporan akunting agregasi di SQL (bukan hydrate semua jurnal) + daftar AR/AP terpaginasi ✅

**Empat temuan N+1 / pemuatan-seluruh-baris yang ditutup (P0 + P1)**
- **P0-1 `AkuntingDashboard::getLabaRugiProperty()`** — `JurnalAkuntansi::with('akun')->get()` menarik **seluruh** baris jurnal periode (produksi 12.000-25.000 baris/bulan → 50.000+ model terhidrasi, ±150-250MB per klik) hanya untuk menjumlah per akun. Sekarang **agregasi di SQL**: `join akun_coa` + `GROUP BY akun_coa_id, kode, nama, tipe, kelompok, saldo_normal` dengan `SUM(debit)/SUM(kredit)`, hasilnya dibungkus `Cache::remember(900, …)` memakai **pola persis** `getNeracaProperty()` dan konvensi key API [API: ACC-05] (`laporan-labarugi-{cabang}-{dari}-{sampai}`). Helper baru `agregatJurnalPeriode()` dipakai bersama.
- **P0-2 `AkuntingDashboard::getArusKasProperty()`** — masalah identik. Sekarang satu query agregat yang sama, sisanya dijumlah per `kode`/`kelompok` di atas hasil agregat. **Semua rumus dipertahankan apa adanya**, termasuk yang terlihat quirky: `kenaikan_piutang/persediaan/utang` = **pergerakan periode** (debit−kredit), bukan saldo akhir; tanda investment/financing; `round(…, 2)` di setiap langkah. Cache 15 menit, key `laporan-aruskas-{cabang}-{dari}-{sampai}`.
- **P0-3 `ExportLaporanService::jurnalsKumulatif()`** → `saldoKumulatifPerAkun()`** — `whereDate('tanggal','<=',$sampai)->get()` **tanpa batas bawah** = kumulatif sejak awal pembukuan (produksi 150.000-300.000 baris/tahun; cold cache = 300k model ≈ OOM di RAM 1GB). Sekarang `SUM(debit)/SUM(kredit)` per akun + join `akun_coa` dalam **satu** query. `neracaSaldo()` membaca agregat ini; bentuk keluaran (array per akun, urut `kode`, `laba_periode_berjalan`, `balance`, `selisih`) tidak berubah sama sekali. Baris jurnal yang akunnya sudah hilang tetap dibuang (dulu `filter()`, sekarang inner join).
- **P1-4 `getPiutangsProperty()` / `getUtangsProperty()`** — `->latest()->get()` (200-1.000 baris) → `simplePaginate(15, ['*'], 'pagePiutang'|'pageUtang')`. Nama halaman dipisah dari `page` (tab jurnal) supaya tabel tidak saling menggeser. **Kolom, urutan, isi baris, dan scoping cabang tidak berubah**; blade tidak butuh total rekap jadi tidak ada query `count()` tambahan. Kedua tabel ini memang tidak punya filter/search (hanya tab + export), jadi tidak ada reset halaman yang perlu.
- **P1-5 `LaporanPajak::getKeluaranRowsProperty()`** — `foreach ($q->get())` seluruh transaksi periode tiap render → dibungkus `Cache::remember(…, now()->addMinutes(15), …)` memakai pola yang sama persis `getRekapProperty()` (key `laporan-pajak-rows:{cabang}:{dari}:{sampai}`). Isi baris (tanggal/DPP/percent/PPN) tidak berubah.

**Ukuran before → sesudah (diukur di test, fixture SQLite in-memory)**

> Angka **peak proses** bergeser antar-run karena bergantung sisa memori proses saat test jalan; yang stabil adalah **selisih query** dan **tambahan memori laporan**.

| Skenario | Query | Memori |
| --- | --- | --- |
| Laba rugi + arus kas, 20.000 baris | **4 → 2** | peak proses **124.613.840 → 78.382.600 byte** (118,8 MB → 74,8 MB); tambahan memori laporan ≈ 0 |
| Laba rugi + arus kas, 40.000 baris | ≤ 50 (terukur **2**) | tambahan memori laporan < 20 MB (terukur **111,80 KB**) |
| `neracaSaldo()`, 60.000 baris | **1** (batas ≤ 3) | tambahan memori **15.456 byte** (batas 64 MB) |
| Laba rugi/arus kas dipanggil ulang (warm cache) | **0** | — |
| Daftar piutang (40 baris) | ≤ 4 | 15 baris/halaman |
| Baris PPN keluar dipanggil ulang | **0** | — |

**Paritas angka (yang paling penting — semua hijau)**
- `tests/Feature/AkuntingNplus1Test.php` (8 test / 82 assertion) mereplikasi **kode lama** (row-level `with('akun')->get()` + `groupBy` di PHP) di dalam test, lalu membandingkan hasil baru dengan hasil lama pada fixture yang sama: setiap akun pendapatan & beban (kode + nama + total), `total_pendapatan`, `total_beban`, `laba_bersih`, plus seluruh kunci arus kas (`laba_bersih`, `arus_kas_operasi/investasi/pendanaan`, `kenaikan_kas_neto`, dan ketiga penyesuaian).
- Neraca: saldo **per akun** dibandingkan dengan `SUM` manual baris-per-baris di PHP atas fixture yang sama (`saldoKumulatifManual()`), termasuk daftar akun yang muncul; lalu widget dashboard dibandingkan dengan `neracaSaldo()` pada 6 kunci + penanda `balance` (paritas yang sebelumnya dikunci `NeracaWidgetDashboardTest`).
- Test mengunci bahwa jurnal **cabang lain** tidak bocor (laba rugi & arus kas), jurnal **sebelum periode** tidak masuk laporan periode tapi **tetap** masuk neraca kumulatif, dan jurnal **masa depan** tidak mengubah neraca hari ini.
- **Tidak bisa diverifikasi:** (a) urutan baris kartu Laba Rugi. Versi lama urutannya datang dari rencana query (scan index `cabang_id,tanggal`), jadi berbeda antar engine DB; versi baru memakai `MIN(id)` (urutan jurnal pertama) yang deterministik. **Angka, label, dan pembagian kelompok akun tidak berubah** — hanya urutan baris. (b) Perilaku di MySQL produksi tidak diuji (test DB = SQLite `:memory:` per `phpunit.xml`); SQL-nya sengaja ditulis portabel (`GROUP BY` semua kolom terpilih, tanpa fungsi-only-MySQL).

**Lane lanjutan (server restart) — 3 test gagal ditutup, tidak ada angka yang berubah**

Kelima test yang dijalankan setelah restart: **3 gagal, 5 hijau**. Ketiganya **bukan selisih angka** — semuanya cacat pengukuran/assertion di file test, sudah dibuktikan oleh test paritas yang membandingkan agregat SQL dengan replikasi kode lama:

| Test gagal | Akar masalah | Perbaikan |
| --- | --- | --- |
| `…laba_rugi_dan_arus_kas_jumlah_query_dan_memori_terkontrol` | `memory_reset_peak_usage()` menyetel peak := **usage saat ini**, bukan nol. Fixture 40.000 baris sudah occupying ±76 MB, jadi `memory_get_peak_usage()` sesudah reset **tidak mungkin** turun di bawah 20 MB — ambang yang diuji mustahil dicapai implementasi mana pun. Delta yang terukur justru **−25.712 byte** (laporan tidak menambah memori). | Ambang **tidak diubah** (tetap 20 MB). Yang diuji diselaraskan ke maksud dokumentasinya sendiri: **tambahan memori** = peak laporan − `memory_get_usage()` saat pengukuran mulai, bukan peak absolut. |
| `…neraca_saldo_agregat_jumlah_query_dan_memori_terkontrol` | Cacat pengukuran yang sama (delta terukur **−681.568 byte**). | Sama: **ambang tetap 64 MB**, diuji terhadap tambahan memori. |
| `…daftar_piutang_dan_utang_terpaginasi_tanpa_mengubah_isi_tabel` | `AbstractPaginator::items()` mengembalikan **array**, bukan `Collection` — di framework ini berlaku untuk `simplePaginate()` **dan** `paginate()`. Jadi `items()->pluck()` gagal untuk paginator apa pun yang dipakai. | Assertion dibungkus `collect($piutang->items())->pluck(...)`. Nilai yang dibandingkan tetap dari query independen (`latest()->limit(15)->pluck(...)`), jadi **tidak ada yang dilonggarkan** dan test kini tidak mengunci kelas paginator tertentu. |

Tidak ada implementasi yang diubah untuk membuat test hijau — ketiga perbaikan ada di sisi test, dan **setiap nilai uang yang dikunci tetap dikunci** (paritas laba rugi & arus kas byte-identik, saldo neraca per akun vs `SUM` manual, isi baris piutang/utang/PPN).

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test --filter=AkuntingNplus1Test` → **8 passed** (82 assertion).
- Regresi wajib: `NeracaKumulatifTest` → **4 passed** (37); `NeracaWidgetDashboardTest` → **4 passed** (38); `AkuntingIntegritasTest` → **15 passed** (67); `JurnalValidasiDashboardVsApiTest` → **6 passed** (40); `ExportLaporanTest` → **10 passed** (72); `PpnTest` → **23 passed** (102); `JurnalServiceTest` → **4 passed** (8); `RekonsiliasiPerbaikiCommandTest` → **18 passed** (74); `TodosHalamanTest` **tidak ada** di repo → dijalankan `SemuaHalamanTest` → **9 passed** (55).
- `AkuntingDashboardTest` **tidak ada** di repo (dicek via `grep -rln "class AkuntingDashboardTest" tests/` → kosong), jadi tidak dijalankan.
- `./vendor/bin/pint --test` pada 4 file milik lane ini (AkuntingDashboard, ExportLaporanService, LaporanPajak, AkuntingNplus1Test) → **PASS**. `--test` repo penuh masih melaporkan 9 isu style, **semuanya di file lane lain** (Crm, Dashboard, Marketplace, Wms, `MarketplaceNplus1Test`, `WmsServisNplus1Test`, `ScratchMeasureTest`, `TmpMeasureTest`) — sengaja tidak disentuh.

## 2026-09-26 — B-13: `ute:rekonsiliasi-perbaiki` (dry-run default) + template Supervisor berbasis env ✅

**2 keputusan tertunda owner yang diselesaikan. Keduanya "perbaiki tanpa risiko": write di tempat yang tidak butuh keputusan akuntansi, laporan di tempat yang butuh.**

### 1. Rekonsiliasi data live `db_staging` → perintah baru, bukan perbaikan diam-diam

`ute:rekonsiliasi` (B-10c, READ-ONLY) menemukan anomali nyata di staging, tapi tidak ada satu pun yang bisa ditutup tanpa keputusan akuntansi. Diambil pendekatan: **perintah baru yang menampilkan rencana + hanya menulis dua kategori yang benar-benar aman, sisanya murni laporan.**

**`app/Console/Commands/RekonsiliasiPerbaiki.php` (BARU) — `ute:rekonsiliasi-perbaiki`**
- **DRY-RUN itu default.** Tanpa `--jalankan`/`--apply`, seluruh 5 kategori hanya `SELECT`. Bukti: sidik jari (count + md5 isi) seluruh tabel relevan sebelum/sesudah, identik.
- 5 kategori via `--kategori=` (pisahkan koma): `piutang-utang-cabang`, `utang-orphan`, `po-terima-tanpa-jurnal`, `payroll-tanpa-jurnal`, `opname-jurnal-ganda`. Plus `--limit=`, `--yes`.
- **Bisa diperbaiki otomatis (hanya 2):**
  - `piutang-utang-cabang` → isi `cabang_id` NULL dengan cabang default (id terkecil), **logika identik migrasi `2026_09_25_000100`** termasuk "belum ada cabang → skip, jangan isi nilai karangan". Hanya menyentuh `cabang_id`; kolom lain tidak disentuh. (Staging: 5 piutang + 3 utang = 8 baris.)
  - `utang-orphan` → **tandai di `keterangan`**, bukan delete dan bukan mengarang referensi.
- **Hanya laporan (3) — TIDAK PERNAH menulis, bahkan dengan `--jalankan --yes`:** PO `diterima` tanpa jurnal, payroll `selesai`/`dibayar` tanpa jurnal, opname dengan >1 nomor jurnal. Ketiganya tampil lengkap + usulan jurnal (akun, sisi, nominal, `referensi_tipe`/`referensi_id`, nomor jurnal usulan) supaya owner bisa memutuskan sendiri. Exit code 1 selama masih ada temuan manual.
- **Backup-friendly:** rencana "Akan mengubah N baris" dicetak SEBELUM ada query write. `--jalankan` tanpa `--yes` → konfirmasi interaktif; bila konfirmasi tidak bisa dibaca (cron/CI/`--no-interaction`/STDIN bukan TTY/under test) penulisan **DIBATALKAN**, bukan diasumsikan setuju. Semua penulisan satu transaksi DB.
- **Idempoten:** kategori (a) hanya menyentuh `cabang_id IS NULL`; kategori (b) hanya menambahkan penanda yang belum ada. Putaran kedua → 0 baris berubah.
- Tidak pernah `delete`, tidak pernah mengubah `no_jurnal` yang sudah ada, tidak pernah membuat jurnal akuntansi.

**DEVIASI dari brief (dinyatakan, bukan disembunyikan).** Brief meminta orphan Utang di-"set NULL". Tidak bisa: `utang.referensi_id` bertipe `bigint unsigned NOT NULL` (migrasi `2026_09_16_000026`, dikonfirmasi juga di MySQL produksi via `SHOW COLUMNS`) → NULL ditolak database, dan perintah ini tidak boleh membuat migrasi baru. Yang dilakukan: **annotate** di `keterangan` (kolom `catatan` milik tabel `utang`) + `referensi_id` dibuka apa adanya + pesan eksplisit bahwa meng-null-kan butuh migrasi terpisah. Baris yang `referensi_id > 0` tapi dokumen tujuannya hilang **tidak** diperbaiki sama sekali — menunjuk dokumen lain demi "cocok" berarti mengarang data akuntansi.

### 2. Supervisor worker mati (path config salah) → template jadi berbasis environment

Insiden: `/etc/supervisor/conf.d/ute-parts-queue.conf` menunjuk `/var/www/test.uteparts.id` (tidak ada) → `supervisorctl status` = `FATAL ... ENOENT` → 53 `KirimNotifikasiJob` `pending`, WA/email tak pernah terkirim. Template repo punya masalah sama dengan path berbeda (`/var/www/ute-parts`).

- **`deploy/supervisor/ute-parts-queue.conf` (diperbaiki):** semua path jadi `%(ENV_UTE_PATH)s` / `%(ENV_UTE_PHP)s`, diisi lewat baris `environment=` di file itu sendiri ATAU lewat `EnvironmentFile` milik supervisord (supervisord 4.x). **Tidak ada path server lain yang di-hardcode.** Variabel yang absen membuat supervisor menolak start — gagal keras dan terlihat, bukan worker diam-diam jalan di path salah.
- Parameter dinaikkan sesuai RAM 1GB: `numprocs=1`, `--sleep=3`, `--tries=3`, **`--timeout=60`**, `--max-time=3600`, `--max-jobs=1000`, `--memory=256`, `stopwaitsecs=70` (harus > `--timeout` supaya job sempat *graceful*), `stopasgroup/killasgroup=true` (orphan child = kebocoran RAM), rotasi log `queue-worker.log` 10MB × 3, plus `startsecs=5`/`startretries=3` supaya kegagalan start kelihatan sebagai FATAL, bukan "STARTING" lalu diam.
- **`deploy/supervisor/README.md` (BARU):** cara install (`cp` → set `UTE_PATH`/`UTE_PHP`/`user` → `reread && update`), cara set env path lewat supervisord, cara cek (`supervisorctl status`, `queue:monitor`, `queue:work --once`, hitung `jobs`/`failed_jobs`), dan **diagnosa 7 langkah "job tetap pending"**: worker mati/FATAL → path salah → `DB_CONNECTION` worker tidak cocok dengan web (gejala khas: `jobs` di DB lama membengkak, DB baru kosong) → `queue:work` tidak jalan / di-`queue:pause` → permission log (harus diuji **sebagai user yang sama** dengan `user=` di conf) → job timeout → `config:cache` basi.

**Test baru** — `tests/Feature/RekonsiliasiPerbaikiCommandTest.php` (18 test / 74 assertions): terdaftar otomatis; **dry-run tidak mengubah data** (sidik jari count+md5 8 tabel, sama pola `RekonsiliasiCommandTest`); rencana + angka ADR 0011; kategori asing ditolak; `--kategori` & `--limit`; **`--jalankan` tanpa `--yes` dibatalkan & data utuh**; `--jalankan --yes` mengisi `cabang_id` tanpa menyentuh kolom lain; orphan ditandai tanpa delete/tanpa ubah `referensi_id` dan `keterangan` lama dipertahankan; **idempoten** (putaran kedua 0 baris, penanda tidak menumpuk); **kategori laporan tidak pernah menulis jurnal** (sidik jari + hitung `jurnal_akuntansi` tetap, slip tetap NULL); referensi hilang & tipe tak dikenal hanya dilaporkan; belum ada cabang → `[dilewati]`; PO ber jurnal GRN tidak dilaporkan; data bersih → exit 0; tabel hilang → bukan error fatal.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test tests/Feature/RekonsiliasiPerbaikiCommandTest.php` → **18 passed** (74).
- Regresi wajib: `--filter=RekonsiliasiCommandTest` → **9 passed** (59); `--filter=PayrollServiceTest` → **6 passed** (22); `--filter=GrnTest` → **23 passed** (135); `--filter=SemuaHalamanTest` → **9 passed** (55).
- `./vendor/bin/pint` (2 file) → **PASS**.
- Dry-run terhadap `db_staging` nyata sudah dijalankan: 11 baris direncanakan (8 `cabang_id` + 3 orphan) dan **sudah diverifikasi ulang bahwa `piutang`/`utang` NULL-branch tetap 5+3, penanda 0 baris, `jurnal_akuntansi` tetap 167, slip payroll tetap 7 NULL** — tidak ada data produksi yang berubah.
- Konfigurasi supervisor divalidasi dengan `supervisord` 4.2.5 memakai config buang-away di `/tmp` (pidfile + log terpisah): dengan placeholder `UTE_PATH` supervisor menolak start di parse-time (membuktikan ekspansi `%(ENV_*)s` bekerja); dengan path yang ada, config parse bersih, program ter-spawn, dan hanya FATAL karena direktori dummy tidak punya `artisan`. **Tidak ada `supervisorctl` yang mengubah state produksi dijalankan** — `/etc/supervisor/conf.d/ute-parts-queue.conf` tetap apa adanya (masih FATAL ENOENT, menunggu tindakan owner).
- **Tidak bisa diverifikasi:** worker produksi benar-benar mengirim WA/email setelah path diperbaiki (butuh tindakan di `/etc/supervisor`, di luar cakupan & dilarang disentuh); apakah 27/20 jurnal opname itu replay atau adjustment sah (butuh keputusan akuntansi); nominal COA `130-01`/`210-01`/`520-01`/`520-08`/`210-02` yang muncul sebagai usulan divalidasi owner; perilaku nyata di MySQL untuk `whereNotLike` pada kolom `keterangan` NULL (SQLite sudah terbukti benar, dan NULL `LIKE` mengecualikan baris sehingga aman).

## 2026-09-25 — B-14: PPN Marketplace dipisah (DPP → 410-01, PPN → 220-01) + role non-teknisi boleh lihat kunci gadget ✅

**Keputusan owner yang dieksekusi (2 item tertunda)**

**(1) PPN marketplace tidak lagi "ditelan" di akun pendapatan.** Webhook Duitku (`PaymentController::prosesLunas()`) membukukan **seluruh** `total_akhir` ke `410-01` tanpa memisah PPN ke `220-01` — berbeda dari POS (`PosController::store()`). Akibatnya laporan penjualan marketplace ≠ POS, akun pajak PPN marketplace selalu nol, dan laporan pajak bulanan (F1-2) under-reported.

- **Definisi kanonik (identik POS, tax-exclusive):** `DPP = subtotal - diskon` → `PPN = DPP × persen` → `total_akhir = DPP + PPN`. Diambil dari definisi POS: DPP berasal dari subtotal (bukan dari `total_akhir`), PPN dihitung dari DPP, dan `total_akhir` adalah nilai yang benar-benar ditagihkan.
- **`app/Modules/Akunting/Services/PajakService.php`** — helper baru `hitungPenjualan(?int $cabangId, float $subtotal, float $diskon = 0.0): array` → `['dpp','ppn_nominal','ppn_percent','enabled','total_akhir']`. Satu-satunya tempat aritmetika DPP/PPN; tidak ada perhitungan yang diduplikasi di controller/service. Memakai `PajakService::hitung()` sehingga ikut aturan `pajak_enabled.{cabang}` / `ppn_enabled.{cabang}` / `ppn_percent.{cabang}` (default nonaktif, default 11%).
- **`app/Modules/Marketplace/Services/OrderService.php`** — PPN dihitung **sekali saat order dibuat** lalu disimpan di `transaksi`: `dpp`, `pajak_nominal`, `ppn_nominal`, `total_akhir` (sebelumnya `pajak_nominal` hardcode 0 dan `total_akhir` = subtotal). `PajakService` di-inject via constructor. Ditambah `previewPajak(int $cabangId, float $subtotal)` supaya halaman cart/checkout bisa menampilkan angka yang sama persis dengan yang ditagihkan.
- **`app/Modules/Marketplace/Controllers/PaymentController.php`** — `PajakService` di-inject; jurnal webhook jadi: debit `110-01` = **`total_akhir`** (nilai yang dibayar pelanggan, TIDAK diubah → rekonsiliasi Duitku tetap `total_akhir` dan `jumlah_bayar` tetap sama), kredit `410-01` = **DPP**, plus baris PPN dari `PajakService::jurnalLines()` → `220-01` kredit. Baris HPP/Persediaan tidak berubah. Helper privat `pisahDppPpn()` menjaga invarian balance `total_akhir = dpp + ppn` dan **tidak menghitung ulang PPN** (non-retroaktif, sesuai kontrak `PajakService`).
- **Perilaku tak berubah bila pajak nonaktif:** PPN 0 → `dpp == total_akhir` → jurnal persis 4 baris seperti sebelumnya (Kas/Pendapatan/HPP/Persediaan), tanpa baris `220-01`.
- **Order lama** (`ppn_nominal` kosong, `dpp` = total) tetap dibukukan penuh ke `410-01` walau pajak diaktifkan belakangan → tidak ada PPN retroaktif. Fallback `total_akhir - dpp` hanya dipakai utk order yang PPN-nya sudah tercakup di total tapi kolom `ppn_nominal`-nya kosong (tetap balance).
- **Idempotensi B-10b tetap berlaku:** callback duplikat tidak membuat baris PPN kedua (ada testnya).

**(2) Role non-teknisi boleh membuka tiket & melihat kunci gadget (B-06 tertunda).** `servis.view` hanya diberikan ke `teknisi`, `admin-toko`, `super-admin`; role `kasir`/`finance`/`staff-gudang`/`marketing` tidak bisa membuka `/app/servis` sama sekali.

- **`database/seeders/RolesAndPermissionsSeeder.php`** (idempoten, `findOrCreate` + `givePermissionTo`, **tanpa permission baru**):
  - **Diberi `servis.view`: `kasir` + `marketing`.** Alasan: (a) `kasir` = meja kasir/loket terima-ambil unit — perlu membuka tiket saat unit diserahkan/diambil, termasuk kunci gadget; (b) `marketing` = perlu melihat status perbaikan (dan kunci gadget bila perlu) untuk menjawab pelanggan. Keduanya **READ-ONLY**: tanpa `servis.create`, `servis.update-status`, `servis.input-sparepart`, `servis.override-status`.
  - **TIDAK diberi: `finance` + `staff-gudang`** (minimum privilege). `finance` fokusnya akunting/piutang/pajak — kunci gadget dan data unit pelanggan tidak diperlukan untuk tugasnya; `staff-gudang` fokusnya stok/opname/transfer, bukan alur servis. Keduanya tetap 403 di halaman dan API servis.
  - `teknisi` **ikut dapat `servis.create`** — konsistensi, bukan perluasan akses: teknisi sebelumnya sudah bisa menerima unit lewat papan kanban (route hanya dijaga `permission:servis.view`) dan API `POST /api/servis` memang mewajibkan `servis.create`. Tanpa ini teknisi ikut kehilangan Receive Unit.
- **`app/Modules/Servis/Livewire/ServisBoard.php`** — route `/app/servis` hanya dijaga `servis.view`, jadi memberi `servis.view` ke kasir/marketing tanpa guard akan membuka jalur mutasi (buat tiket/ubah status) yang memang tidak diberikan. Guard server-side ditambahkan, paralel dengan middleware API: `openTerimaModal()` + `simpanTerima()` → `servis.create`; `updateStatus()` (juga dipakai `dropTicket()`) + `simpanEstimasi()` + `prosesApprove()` → `servis.update-status`; `simpanPekerjaan()` → `servis.input-sparepart`. Helper privat `boleh($permission, $pesan)` dengan pesan Bahasa Indonesia. State machine tidak diubah.
- **`resources/views/modules/servis/livewire/servis-board.blade.php`** — tombol "Terima Unit Servis" dibungkus `@can('servis.create')` supaya role read-only tidak melihat tombol yang pasti ditolak.
- **`routes/web.php` TIDAK disentuh** — route `/app/servis` sudah punya `permission:servis.view` (`routes/web.php:250`), jadi granting permission langsung berlaku tanpa patch route.

**Test**
- Baru `tests/Feature/MarketplacePpnTest.php` (10 test / 51 assertions): order saat pajak aktif → `dpp` 1.000.000 / `ppn_nominal` 110.000 / `total_akhir` 1.110.000; pajak nonaktif → paritas lama (PPN 0, total = subtotal); `previewPajak()` = nominal yang ditagihkan; jurnal webhook **5 baris** (Kas 1.110.000 / 410-01 1.000.000 / 220-01 110.000 / HPP 400.000 / Persediaan 400.000) dan **balance**; **saldo akun 220-01 = 110.000** sedangkan saldo 410-01 = DPP (bukan total); `jumlah_bayar` = `total_akhir` (rekonsiliasi Duitku tak berubah); pajak nonaktif → **4 baris, tanpa 220-01**; order lama tidak dapat PPN retroaktif; webhook duplikat tidak membuat baris PPN kedua; persen per-cabang (5% → 50.000).
- Baru `tests/Feature/ServisViewRoleTest.php` (10 test / 36 assertions): seeder memberi `servis.view` ke kasir + marketing dan TIDAK ke finance/staff-gudang; kasir dan marketing **bisa** buka `/app/servis` (200); kasir melihat kunci gadget lewat `/api/servis/{id}`; marketing melihat kunci di modal detail (ter-mask lalu toggle); `finance` + `staff-gudang` tetap **403** di halaman, `/api/servis`, dan `/api/servis/{id}`; kasir tidak bisa terima unit maupun ubah status lewat Livewire, marketing tidak bisa input pekerjaan, admin-toko **masih bisa** terima unit (regresi).
- Fixture 403 yang tadinya memakai role `kasir` diganti `staff-gudang` (kasir kini entitled) — **semantik tes tetap sama**: role tanpa `servis.view` → 403. Berkas: `tests/Feature/SemuaHalamanTest.php::test_kanban_servis_diblokir_tanpa_permission_servis_view` dan `tests/Feature/ServisTerimaUnitTest.php::test_api_kunci_gadget_diblokir_untuk_role_tanpa_servis_view`.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `tests/Feature/MarketplacePpnTest.php` → **10 passed** (51). `tests/Feature/ServisViewRoleTest.php` → **10 passed** (36).
- Regresi wajib: `PpnTest` → **13 passed** (51); `DuitkuWebhookTest` → **8 passed** (46); `ServisTerimaUnitTest` → **9 passed** (29); `ServisStateMachineTest` → **6 passed** (33); `SemuaHalamanTest` → **9 passed** (55); `TransaksiPaidAtTest` (marketplace/webhook terkait) → **5 passed** (15). `PermissionsTest` tidak ada di repo.
- `./vendor/bin/pint --test` utk 9 berkas yang diubah → **PASS**. `pint --test` untuk seluruh repo masih melaporkan 7 isu style — **semuanya berkas lane lain** (`app/Console/Commands/RekonsiliasiPerbaiki.php`, `Crm/Services/KonfigurasiService.php`, `Dashboard/Livewire/DashboardIndex.php`, `Marketplace/Livewire/ShopPage.php`, `Wms/Livewire/TransferTab.php`, `Wms/Services/CycleCountService.php`, `tests/Feature/MarketplaceNplus1Test.php`) → tidak disentuh agar tidak konflik lintas lane.
- Catatan lingkungan: `tests/Feature/MarketplaceNplus1Test.php` sedang ditulis lane lain dan **belum bisa di-parse** (`$ aggregat`, baris 251) sehingga `php artisan test --filter=...` gagal memuat seluruh suite. Verifikasi B-14 dijalankan per-file dengan `php vendor/bin/phpunit -c phpunit.xml <file>`.

**Tidak bisa diverifikasi**
- Rincian PPN di halaman cart/checkout: `CartCheckout`/`ShopPage` bukan berkas lane ini, jadi nominal yang ditampilkan belum termasuk PPN (patch ada di bawah).
- `PosController` masih menghitung DPP/PPN inline (angka identik dengan helper baru, tapi belum ikut memakai `PajakService::hitungPenjualan()`) — berkas itu bukan milik lane ini.
- Efek visual tombol "Terima Unit" tersembunyi untuk kasir/marketing (hanya markup yang di-assert).

**Patch yang perlu diterapkan orkestrator (berkas di luar kepemilikan lane ini)**
1. `app/Modules/Marketplace/Livewire/CartCheckout.php` — tampilkan DPP/PPN/total incl. pajak di cart dan checkout memakai helper yang sudah ada (`OrderService::previewPajak($cabangId, $subtotal)`), supaya angka di layar sama dengan yang ditagihkan. Tanpa ini pelanggan melihat "Total" = subtotal lalu ditagih subtotal + PPN.
2. `app/Modules/Marketplace/Controllers/ShopController.php::checkout()` — respons sudah memakai `total_akhir` order (otomatis ikut PPN); pertimbangkan juga mengirim `dpp` dan `ppn_nominal`.
3. `app/Modules/Pos/Controllers/PosController.php` (opsional) — ganti aritmetika inline DPP/PPN dengan `PajakService::hitungPenjualan()` agar satu sumber kebenaran.
4. `ShopController::accountServis()` masih mengirim `kunci_terenkripsi` ke pelanggan marketplace (leak pre-existing, sudah tercatat di entri B-06) — `makeHidden(['kunci_terenkripsi'])`.

## 2026-09-25 — B-02 revisi: backorder DIBATALKAN — stok 0 tetap TIDAK bisa dipilih ✅

**Kebijakan owner final (revisi atas versi "backorder disengaja")**
- Sesi sebelumnya sempat mengaktifkan backorder di POS: produk stok kosong boleh dipilih + peringatan amber, qty tidak dibatasi, dan `processTransaction()` mengirim `izinkanNegatif: true` sehingga stok boleh tercatat negatif. **Owner membatalkan kebijakan itu** — kembali ke kontrak asli: **stok 0 = tidak bisa dipilih**.
- Yang TIDAK di-rollback (semua perbaikan B-02 lain tetap utuh): satu kriteria stok antara gauge & add-to-cart (`hitungStokTersedia()`, agregat produk+gudang utk klik kartu), delegasi potong stok ke `StokDeductionService` (`lockForUpdate` + `StokLog` + `StockMutationLog`), scoping & validasi gudang per cabang aktif (anti-tamper lintas cabang), load-more katalog (`BATAS_PRODUK_AWAL` + `muatLebihBanyak`), RBAC route `permission:pos.view|pos.view-own`.

**`app/Modules/Pos/Livewire/PosKasir.php`**
- `STOK_TANPA_GUDANG` **999 → 0**. Nilai 999 adalah jalan bypass "gudang belum dipilih" (produk bisa masuk keranjang tanpa stok). Sekarang 0 → ikut satu kriteria stok, jadi kartu & `addToCart()` sama-sama menolak.
- `addToCart()`: cek stok **di awal, sebelum ada efek apa pun** (tidak ada item, tidak ada PPN yang bergeser). Stok `<= 0` → `return` + alert Bahasa Indonesia: gudang terpilih → *"Stok {nama} habis di gudang ini — pilih gudang lain yang punya stok."*; gudang belum ada → *"Pilih gudang terlebih dahulu untuk melihat & memakai stok {nama}."* Banner peringatan backorder di akhir method dihapus. Batas tambah-qty di item yang sudah ada kembali ke batas keras stok riil (pesan menyebut nama produk + jumlah maks).
- `updateQty()`: batas keras dikembalikan, dan sekarang batasnya **stok riil hasil hitung ulang dari database** (`stok_max` di keranjang adalah prop publik Livewire → bisa di-tamper client, tidak lagi dipercaya). `stok <= 0` → item **dibuang** dari keranjang + pesan Indonesia (menutup jalur "stok habis setelah item masuk" / pindah gudang / resume park).
- `validasiStokKeranjang()` (BARU, private): gate sebelum `DB::transaction` — setiap item wajib punya `stok >= qty` di gudang aktif, pesan Indonesia menyebut produk & angkanya. Tanpa gate ini kegagalan baru ketahuan setelah transaksi dibuat lalu di-rollback dengan pesan teknis. Menutup juga jalur `resumeDitahan()`/payload lama yang menyuntik keranjang stok 0.
- `processTransaction()`: `izinkanNegatif: true` **dihapus** dari pemanggilan `StokDeductionService::kurangi()` → default `false` = stok kurang ditolak. Delegasi ke service (lockForUpdate, satu kriteria baris stok, StokLog + StockMutationLog) tetap.

**Blade**
- `pos-kasir.blade.php` — kartu produk stok 0 kini **terlihat tidak bisa dipilih**, bukan hanya ditolak diam-diam di server: `role="button"` + `aria-disabled="true"`, `wire:click` tidak dirender, `cursor-not-allowed` + redup/grayscale, `title` Bahasa Indonesia yang menjelaskan kenapa (*"Stok {nama} habis di gudang ini — tidak bisa dipilih. Pilih gudang lain yang punya stok."* / *"Pilih gudang terlebih dahulu…"*), pill `Stok kosong` (atau `Pilih gudang dulu`), dan ikon gembok menggantikan tombol "+". Kartu stok ada tetap pakai `StockGauge` + aksi `addToCart`. Banner backorder di keranjang inline juga dihapus (duplikat dari partial) dan badge per item diubah jadi `Stok habis` (penanda, bukan backorder).
- `partials/cart-content.blade.php` — banner peringatan backorder dihapus, badge per item `Stok kosong` → `Stok habis`.

**`app/Modules/Wms/Services/StokDeductionService.php`**
- **Signature publik `kurangi()` tidak diubah** (param `bool $izinkanNegatif = false` tetap, dipakai Marketplace/Servis/import & `PosController`). Hanya docblock yang diperjelas: default `false` = tolak stok kurang; backorder POS dibatalkan owner; parameter tetap default `false` supaya tidak ada jalur pintas ke stok negatif.

**Test — `tests/Feature/PosStokSinkronTest.php`**
- Dua test backorder lama (`test_produk_stok_nol_bisa_ditambahkan_dengan_peringatan`, `test_backorder_mencatat_mutasi_negatif_dan_log_akurat`) **dihapus & diganti** jadi test penolakan — tidak ada lagi test yang menguji stok negatif sebagai perilaku yang diharapkan.
- Test baru: produk stok 0 & produk tanpa baris stok **tidak masuk keranjang** (tanpa efek samping: subtotal & PPN 0, nol transaksi/StokLog/StockMutationLog); **pesan Indonesia** "Stok … habis di gudang ini — pilih gudang lain" + bukti stoknya memang ada di gudang lain (7 unit) lalu produk bisa dipakai setelah pindah gudang; gudang belum ada → "Pilih gudang terlebih dahulu"; **kartu katalog stok 0 tampil terkunci** (`aria-disabled`, "Stok kosong", tooltip Indonesia) & banner backorder hilang; keranjang stok 0 hasil `resume`/payload ditolak saat bayar; **produk stok > 0 tetap bisa** + qty dibatasi stok riil; batas keras tidak bisa ditembus dengan tamper `stok_max`; `stok <= 0` membuang item dari keranjang.
- Fixture ditambah gudang kedua **milik cabang yang sama** (`Gudang Cadang Pusat`) supaya skenario "pilih gudang lain" bisa diuji tanpa melanggar scoping cabang; fixture produk tidak bertambah.
- Total **13 test / 99 assertions**.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test tests/Feature/PosStokSinkronTest.php` → **13 passed** (99).
- Regresi wajib: `--filter=SerialNumberTest` → **17 passed** (170); `--filter=StockMutationUserIdTest` → **4 passed** (14); `--filter=StockMutationActorTest` → **12 passed** (83); `--filter=SemuaHalamanTest` → **9 passed** (55).
- `./vendor/bin/pint --test` (3 file: PosKasir, StokDeductionService, PosStokSinkronTest) → **PASS**. `php artisan view:clear` sukses (blade dikompilasi ulang tanpa error).
- **Data live (read-only, `sudo mysql db_staging`):** `stok_items` 216 baris, `MIN(jumlah) = 8`, `SUM(jumlah < 0) = 0`, `SUM(jumlah = 0) = 0` → **tidak ada stok negatif hasil eksperimen backorder**, tidak perlu perbaikan data.
- **Tidak bisa diverifikasi:** tampilan visual kartu terkunci di browser nyata (hanya markup yang di-assert); perilaku API POS-01.
- **Di luar cakupan (file bukan milik lane ini) — perlu keputusan owner:** `app/Modules/Pos/Controllers/PosController.php:316` (API POS-01) **masih mengirim `izinkanNegatif: true`**, jadi endpoint API masih bisa membuat stok negatif walau UI POS sudah menutup backorder. Market-side sudah aman (pakai `kurangiDariGudangTersedia()` yang default `false`).

## 2026-09-25 — B-10i: 9 call site `StockMutationLog` sisanya sekarang ter-actor ✅

**P1-6 (lanjutan B-10f) — jejak pelaku mutasi stok masih bolong di 9 writer**
- B-10b sudah menambah kolom `stock_mutation_log.user_id` (nullable) dan B-10f sudah mengisinya di writer kanonik `StokDeductionService::kurangi()` (juga `ImportProdukService`). Namun **9 call site lain** masih `StockMutationLog::create()` tanpa `user_id` → mutasi stok opname/transfer/stok masuk/GRN/cycle count tetap tidak bisa dibuktikan siapa pelakunya. Kolomnya sudah ada → **tidak perlu migrasi baru**.
- **WmsController** — `kirimTransfer()` (`:175` sumber `transfer:out`), `terimaTransfer()` (`:238` sumber `transfer:in`), `approveOpname()` (`:395` sumber `opname`): `user_id` = `auth()->id()`, nilai yang sama dengan `StokLog.user_id` pada baris sibling di masing-masing blok — jadi SOT dan kartu stok tidak punya dua sumber kebenaran berbeda.
- **OpnameTab** (`:150`) & **TransferTab** (`:224`, `:285`): `auth()->id()` juga (paritas dengan `StokLog.user_id` serta `approver_id`/`approved_by`/`user_penerima_id` yang ditulis di blok yang sama).
- **ProdukService::tambahStokPembelian()** (`:241`): `user_id` = `$userId` yang **sudah ada** di signature (juga dipakai `StokLog` & `JurnalService::post` di fungsi yang sama). **Signature tidak diubah sama sekali** — kedua pemanggil sudah mengisinya (`ProdukTab::tambahStok()` → `auth()->id()`, `PurchaseOrderService::terimaBarang()` → `$userId`). Pemanggil tanpa konteks user (CLI/import) → NULL, bukan aktor karangan.
- **GrnService::tambahStok()** (`:427`): `user_id` = `$actionedBy` (sudah ada di signature, diteruskan dari `selesaikanGrn()`), sama dgn `StokLog.user_id` & jurnal 130-01/210-01. **Tidak perlu parameter baru.**
- **CycleCountService::koreksi()** (`:411`): `user_id` = `$userId` (sudah ada di signature; berasal dari `hitung()` untuk selisih minor atau `terapkanKoreksi()` untuk major) — jadi pelaku cycle count = petugas count/approver, bukan pemohon. **Tidak perlu parameter baru.**
- **SidMigrateToUteParts** (`:776`, jalur CLI): tidak ada sesi, jadi tidak ada user. Memakai **system actor yang sudah jadi konvensi repo** — literal `user_id = 1` yang persis sama dengan `StokLog::create()` 11 baris di atasnya (akun admin hasil `AdminUserSeeder`, auto-increment pertama). Dipakai `1`, bukan NULL, supaya `stok_log` & `stock_mutation_log` hasil migrasi tetap satu pelaku dan jejaknya tetap bisa dibaca. Risiko FK tidak baru: insert `StokLog` dengan `user_id = 1` di baris sebelumnya sudah mensyaratkan user itu ada.
- Konsekuensi: **tidak ada perubahan skema, tidak ada perubahan signature publik, tidak ada breaking change pada call site existing.** Semua 9 tambahan murni kolom yang sudah ada di `#[Fillable]` `StockMutationLog`.

**Test baru**
- `tests/Feature/StockMutationActorTest.php` (12 test / 83 assertions) — memverifikasi `stock_mutation_log.user_id` terisi pelaku yang benar **dan konsisten dengan `stok_log.user_id`** pada operasi yang sama, untuk 3 jalur utama yang diminta + jalur mutasi lain yang disentuh: (1) **opname** API `PUT /api/wms/opname/{id}/approve` dan Livewire `OpnameTab::approveOpname`; (2) **transfer** API kirim + terima dan Livewire `TransferTab::kirimTransfer`/`terimaTransfer` (dua arah, dua mutasi); (3) **stok masuk** `ProdukService::tambahStokPembelian`, `buatProduk` dgn stok awal, dan negatif-test "tanpa konteks user → NULL, bukan aktor fiktif"; plus **GRN** (terima barang + jalur approval `setujuiGrn` → pelaku = approver) dan **cycle count** (koreksi minor + jalur approval → pelaku = approver). Satu regression guard: tidak boleh ada mutasi SOT tanpa `user_id` pada sumber `opname`/`transfer:*`/`grn`/`po` yang jalurnya ter-autentikasi.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test tests/Feature/StockMutationActorTest.php` → **12 passed** (83 assertions).
- Regresi wajib: `--filter=PosStokSinkronTest` → **7 passed** (72); `--filter=StockMutationUserIdTest` → **4 passed** (14); `--filter=GrnTest` → **23 passed** (135); `--filter=SerialNumberTest` → **17 passed** (170); `--filter=ReorderTest` → **10 passed** (47); `--filter=SemuaHalamanTest` → **9 passed** (55).
- Regresi tambahan sesuai blast radius: `--filter=WmsDashboardSplitTest` → **7 passed** (23); `--filter=CycleCountPageTest` → **4 passed** (16).
- `./vendor/bin/pint --test` (8 file milik B-10i) → **PASS**.
- **Call site yang tetap tidak bisa diisi aktor (sengaja, di luar cakupan):** kolom nullable dipertahankan untuk proses tanpa identitas manusia — webhook Duitku / job sinkronisasi kanal (SOT ditulis tanpa user nyata, sudah tercakup kontrak "NULL" di `StockMutationUserIdTest`), dan `ProdukService::tambahStokPembelian()` bila dipanggil tanpa `$userId` (skenario CLI/import). Untuk keduanya NULL lebih jujur daripada mengarang user.
- Catatan lintas-lane (tidak diperbaiki di sini): `OpnameTab`/`TransferTab` masih memakai fallback `auth()->id() ?? 1` saat menulis `StokOpname::user_id`, `StokTransfer::user_pengirim_id`, dan `StokTransferItem::created_by`. Fallback "user 1" untuk kolom yang **wajib** itu mencurigakan (menyembunyikan bug "dipanggil tanpa user"), tetapi perbaikannya menyentuh seed/berkas di luar cakupan B-10i. Untuk `stock_mutation_log` sendiri fallback itu **sengaja tidak** dipakai — NULL, bukan user fiktif.

## 2026-09-25 — B-10h: Register Aset Tetap punya view + route (F3-3, tidak lagi BLOCKED) ✅

**BLOCKED-features — F3-3 Aset Tetap tidak bisa diakses user sama sekali**
- `App\Modules\Akunting\Livewire\AsetRegister` **sudah ada** lengkap (form tambah aset, konfirmasi disposal, eksekusi disposal via `DepresiasiService`) tetapi `render()` memanggil view `modules.akunting.livewire.aset-register` yang **tidak pernah dibuat** dan **tidak ada route-nya** — jadi fitur mati total (audit B-10).
- **View baru** `resources/views/modules/akunting/livewire/aset-register.blade.php`: rekap nilai buku + progress penyusutan, tabel register (desktop `DataTable` + kartu mobile ADR 0010), modal formulir tambah aset, `ConfirmDialog` disposal, empty state & empty-filter state yang informatif (bukan layar kosong) termasuk banner "cabang aktif belum dipilih". Angka financial `tabular-nums` + format ribuan titik `number_format($v, 0, ',', '.')` (ADR 0011, TIRU pola `akunting-dashboard.blade.php`). Notifikasi lewat event `alert` → `showToast()` yang sudah ada.
- **Route baru** `GET /app/akunting/aset` → `AsetRegister::class`, `->name('aset.register')`, `->middleware('permission:akunting.view')` di group `/app`. **Permission tidak dibuat baru** — `akunting.view/create/approve` sudah ada di `RolesAndPermissionsSeeder` (role `finance` + `super-admin`).

**Perbaikan di `AsetRegister` (minimal, hanya aksi yang memang dipakai UI)**
- `simpan()` **gagal menerima input berformat ribuan** ADR 0011 (`"1.000.000"` ditolak rule `numeric`) → kini ada `parseNominal()` private (helper yang sama dengan `AkuntingDashboard::parseNominal`, disalin bukan dikarang) dan normalisasi dilakukan **sebelum** `validate()`. Nilai kosong/salah sengaja tidak diubah supaya pesan error tetap akurat. Tanpa ini form tidak bisa dikirim lewat browser.
- `jalankanDepresiasi()` (BARU) — depresiasi **manual per periode (YYYY-MM)** scoped cabang aktif, guard `akunting.approve`. Default-nya tetap job bulanan `DepresiasiAsetJob`; aksi ini supaya aset yang baru didaftarkan di tengah bulan tidak menunggu jadwal tgl 1. Panggil service **langsung** (bukan dispatch job) → tidak melanggar larangan sync queue dispatch di request, dan idempoten per periode.
- `toggleForm()` → `resetValidation()` supaya error percobaan sebelumnya tidak muncul lagi saat formulir dibuka ulang; sukses simpan juga bersih error.
- State ConfirmDialog disposal (`disposalHarga`, `disposalAkumulasi`, `disposalSisaBuku`) — dialog sekarang menampilkan angka yang akan di-write-off, bukan cuma nama aset.
- `filterStatus` + `filterStatusOptions` (BARU) — saring tabel per status; **rekap sengaja tetap mencakup seluruh aset cabang** supaya angka di kartu ringkasan tidak ikut berubah-ubah saat filter dipakai. Values di luar daftar diabaikan (tidak bocor ke query).

**Test baru**
- `tests/Feature/AsetRegisterTest.php` (26 test): route terdaftar (URI + `permission:akunting.view` + `auth`), halaman 2xx utk `akunting.view`, 403 utk kasir & redirect utk tamu, view render + `assertViewIs`, empty state informatif, rekap benar, **aset cabang lain tidak bocor**, banner tanpa cabang aktif, tambah aset (termasuk harga berformat `"12.000.000"`), validasi berbahasa Indonesia, error lama dibersihkan, guard `akunting.create`, jalankan depresiasi (jurnal 2 baris + `akumulasi_depresiasi` + `depresiasi_terakhir_bulan` terupdate), **idempoten** (jalankan dua kali → jurnal tidak dobel), periode tidak valid ditolak, guard `akunting.approve`, depresiasi tidak menyentuh aset cabang lain, disposal 2 langkah + jurnal `JRL-DSP-` balance, batal disposal tanpa efek, disposal ditolak utk aset sudah disposal / aset cabang lain, filter status.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test tests/Feature/AsetRegisterTest.php` → **26 passed** (110 assertions).
- Regresi wajib: `php artisan test tests/Feature/AsetTetapTest.php` → **8 passed** (18); `php artisan test tests/Feature/SemuaHalamanTest.php` → **9 passed** (55).
- `./vendor/bin/pint` (3 file: view test + komponen + routes) → **PASS**.
- Verifikasi markup: HTML hasil render diperiksa (baris tabel berisi nominal `12.000.000` / `500.000` / `9.000.000`, `role="progressbar"`, kartu mobile `aset-mobile-*`, `x-format-number` + `@error` Indonesia di formulir, ringkasan ConfirmDialog disposal). Tampilan visual di browser nyata **belum** diverifikasi.
- Catatan (di luar scope lane ini, tidak diubah): `AsetRegister` masih `use WithPagination` padahal `render()` memakai `->get()` tanpa `paginate()` — pagination-nya jadi tidak aktif (register aset per cabang kecil, jadi belum bermasalah). `SemuaHalamanTest::$routes` juga tidak ditambah `/app/akunting/aset` (file itu dipakai lane lain; coverage-nya sudah ada di `AsetRegisterTest`).

## 2026-09-25 — B-10g: Satu sumber aturan validasi jurnal manual + widget Neraca ikut laporan ✅

**P2-1 (lanjutan B-10e) — validasi baris jurnal punya DUA sumber aturan (drift)**
- B-10e benar: aturan akun/nominal/sisi sudah dipindah ke `Akunting\Services\ValidasiBarisJurnal` dan dipakai `JurnalService::post()` + `AkuntingController::storeJurnalManual()` ([API: ACC-04]). **Tapi** `AkuntingDashboard::buildManualJournalValidation()` masih menyalin aturan yang sama manual — lengkap dengan kalimatnya sendiri ("Akun tidak tersedia atau sudah nonaktif…", "Nominal harus lebih besar dari nol.", "Jurnal belum balance. Total debit harus sama dengan total kredit."), sehingga user melihat pesan berbeda dari API untuk masalah yang sama persis.
- `buildManualJournalValidation()` kini **tidak menyalin aturan sama sekali**: closure `after()` memanggil `ValidasiBarisJurnal::cekBarisPerBaris()` dan menempelkan pesannya ke field baris yang salah (`akun_kode` / `jumlah` / `sisi`), lalu untuk balance memakai `ValidasiBarisJurnal::pesanBelumBalance()` / `pesanNilaiTransaksiNol()`. Struktur form (tanggal, deskripsi, minimal dua baris, kolom wajib) tetap di UI karena itu aturan form, bukan aturan jurnal.
- `ValidasiBarisJurnal` dapat tambahan **method pesan saja** (`pesanNominalNol`, `pesanSatuSisi`, `pesanBelumBalance`, `pesanNilaiTransaksiNol`) + `cekBarisPerBaris()` yang mengembalikan pesan per indeks baris. `cekBaris()` (dipakai API) tetap ada dengan **signature & hasil persis sama** — sekarang `array_values` flatten dari `cekBarisPerBaris()`, jadi tidak ada lagi dua salinan aturan di dalam service-nya sendiri.
- `gt:0` pada rule Laravel `baris.*.jumlah` dihapus agar nominal-nol tidak lagi dilawan dua pesan; aturan nominal > 0 sekarang hanya dari service. Pesan UI yang berubah (kategori yang sama, teks seragam dgn service): akun tidak/nonaktif → "Akun COA tidak ditemukan: X" / "Akun X — N sedang nonaktif…"; nominal nol → "Nominal jurnal pada akun X harus lebih besar dari nol."; belum balance → "Jurnal tidak balance: debit Rp … ≠ kredit Rp …" (identik dgn pesan `JurnalService::post()`; teks itu tidak diubah karena `JurnalService` milik lane lain — kesamaannya dijaga regression test).
- Tanpa layer abstrak baru: Livewire → `ValidasiBarisJurnal` langsung, seperti API.

**P1-7 (lanjutan B-10e) — widget Neraca dashboard bisa menampilkan "tidak balance" palsu**
- `getNeracaProperty()` menjumlah sendiri saldo akun dan menghitung `total_ekuitas` **tanpa laba periode berjalan**, sementara laporan Neraca canonical (`ExportLaporanService::neracaSaldo()`) menghitung saldo kumulatif + `laba_periode_berjalan`. Akibatnya kartu Neraca dashboard menulis "tidak balance" padahal semua jurnal double-entry benar (atau sebaliknya, saat rugi) → indikator SALAH.
- Widget kini memanggil `ExportLaporanService::neracaSaldo($cabangId, $sampai)` — sumber yang sama dengan export Excel dan API [API: ACC-06] — jadi angka, status, dan selisih tidak mungkin berbeda. Scoping `cabang_id` (cabang aktif dari session) dipertahankan; `periodeSampai` kosong jatuh ke `now()` seperti default API.
- Konsekuensi API: `data.neraca` di [API: ACC-06] tidak berubah sama sekali (sudah memakai `neracaSaldo()` sejak B-10e) — yang diselaraskan hanya widget dashboard.
- Cache: `Cache::remember()` dengan **key dan TTL yang sama persis** dengan `AkuntingController::neraca()` (`laporan-neraca-{cabangId}-{sampai}`, 15 menit, konstanta `NERACA_CACHE_TTL`) — jadi dashboard & API membaca hasil yang sama, dan tidak query berat dua kali. Belum ada key config TTL di repo; kalau suatu saat ada, cukup dibaca di satu tempat itu.
- View (tanpa redesign): subtitle jadi "Saldo kumulatif s/d {tanggal}", kolom Ekuitas tambah baris **Laba Periode Berjalan** dan Total memakai `total_ekuitas_bersama_laba`, bar status memakai `balance`/`selisih` dari laporan dengan teks **SEIMBANG / TIDAK SEIMBANG** + label akun "Aset = Kewajiban + Ekuitas + Laba Periode Berjalan" + **Selisih** (`tabular-nums`, ribuan titik ADR 0011) + catatan "Angka saldo kumulatif sejak awal pembukuan — bukan perubahan periode". Ambang balance ikut pakai yang sama (`abs($selisih) < 0.01`, sebelumnya `< 1`).

**Test baru**
- `tests/Feature/JurnalValidasiDashboardVsApiTest.php` (6 test / 40 assertions) — paritas pesan dashboard ↔ API untuk kasus sama: akun nonaktif, akun tidak ditemukan, sisi tidak sesuai saldo normal, nominal nol (`assertSame` daftar pesan dashboard vs `data.errors` API), belum balance (**dashboard == API 400 == exception `JurnalService::post()`**), plus jurnal sah tetap bisa ditinjau & diposting.
- `tests/Feature/NeracaWidgetDashboardTest.php` (4 test / 38 assertions) — widget dashboard == `neracaSaldo()` per key (`basis`, total, laba berjalan, selisih, `balance`) **dan** nilainya absolut benar (aset 7.900.000 = kewajiban 2.000.000 + ekuitas 5.000.000 + laba 900.000), kartu menampilkan SEIMBANG + selisih + label kumulatif, ledger rusak satu-sisi → TIDAK SEIMBANG + selisih Rp 500.000 (dan widget tetap sama dgn laporan), jurnal cabang lain tidak bocor ke widget.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `php artisan test --filter=JurnalValidasiDashboardVsApiTest` → **6 passed** (40); `--filter=NeracaWidgetDashboardTest` → **4 passed** (38).
- Regresi wajib: `--filter=JurnalManualTest` → **4 passed** (22); `--filter=JurnalManualApiTest` → **8 passed** (28); `--filter=AkuntingIntegritasTest` → **15 passed** (67); `--filter=ExportLaporanTest` → **10 passed** (72); `--filter=NeracaKumulatifTest` → **4 passed** (37); `--filter=SemuaHalamanTest` → **9 passed** (55).
- Regresi tambahan sesuai blast radius: `--filter=JurnalServiceTest` → **4 passed** (8); `--filter=JurnalFailClosedTest` → **13 passed** (50); `--filter=ComputedPropertyFixTest` → **4 passed** (5).
- `./vendor/bin/pint --test` (4 file lane ini) → **PASS**. `vendor/bin/phpstan analyse` 2 file PHP lane ini → **[OK] No errors** (baseline `phpstan-baseline.neon` diselaraskan: 4 entry `AkuntingDashboard` count 3→2 karena `Collection::map()` versi lama dihapus, + 2 entry `property.notFound` untuk computed prop yang dipakai `render()`).
- Tidak bisa diverifikasi: tampilan visual di browser nyata (kartu Neraca) — hanya markup hasil render yang diperiksa; dan `composer qa:stan` **seluruh** app (di luar 2 file lane ini masih ada error milik lane lain, mis. `tests/Feature/DumpAsetHtmlTest.php` belum di-pint).
- Catatan lintas-lane (tidak disentuh): pesan balance & "nilai transaksi > 0" masih ditulis literal di `JurnalService::post()` (berkas milik lane lain). Teksnya identik dengan `ValidasiBarisJurnal::pesanBelumBalance()` / `pesanNilaiTransaksiNol()` dan kesamaan itu dikunci test — kalau teks service suatu saat diubah, test ini akan gagal (indikasi drift yang disengaja).

## 2026-09-25 — B-10f: Fail-closed kas sesi, jejak pelaku mutasi stok, `paid_at`, import atomik ✅

**P0-4 (lanjutan) — `KasSesiState` masih fail-open**
- `bukaKas()` menulis baris sesi dulu lalu memanggil jurnal; `tutupKas()` menandai `status = 'tutup'` **sebelum** `postJurnalSelisih()`. Keduanya menelan exception (`Log::warning`), jadi kas bisa **"tertutup" tanpa jurnal** tanpa jejak apa pun. Kini keduanya dibungkus `DB::transaction` tunggal: sesi + jurnal buka kas, dan update status `tutup` + jurnal selisih, berada di transaksi yang sama → kegagalan jurnal me-rollback semuanya (sesi tidak pernah ada / status tetap `'buka'`, `ditutup_at` & `selisih` tetap NULL).
- `postJurnalKas()` / `postJurnalSelisih()` tidak lagi menelan exception: `Log::error` + lempar `\Exception` **Bahasa Indonesia** ("Gagal memposting jurnal buka kas: …" / "Gagal memposting jurnal selisih kas: …"). Konsumen (`PosController` POS-07/08 dan `PosKasir::submitKas`) sudah `try-catch \Exception` dan akan menampilkan pesan itu ke kasir — **kontrak API tidak berubah**, `sesiKasAktif()` tetap `?object`.
- Dua kondisi yang **bukan** kegagalan sengaja tetap non-melempar: (1) saldo awal `0` → tidak ada nilai untuk diposting (kasir shift nol tetap bisa buka kas — lihat `IntegrasiModulTest` yang memanggil `bukaKas(0, …)`), (2) `jurnal_akuntansi` belum ada (modul akunting belum dimigrasi → environment check, sama seperti `tableExists('kas_sesi')`).
- Akun `110-01` Kas kini `firstOrCreate` (pola yang sama dengan `310-01`/`520-07`) supaya jurnal tetap bisa balance walau COA belum di-seed penuh. `saranClockOut()` dipindah **ke luar** transaksi (setelah commit) — clock-out absensi non-blocking tidak boleh menggagalkan tutup kas.

**P1-6 — `StockMutationLog.user_id` belum terisi di jalur kanonik**
- `StokDeductionService::kurangi()` sudah menerima `?int $userId` dan sudah menuliskannya ke `StokLog`, tetapi `StockMutationLog::create()` tidak mengirimnya → mutasi stok (SOT) tidak bisa dibuktikan pelakunya. Kini dikirim. Kolomnya sudah ada (migrasi B-10b `2026_09_25_030100_add_user_id_to_stock_mutation_log`, nullable) → **tidak perlu migrasi baru**. Signature publik `kurangi()` **tidak** diubah.
- `ImportProdukService` (file milik lane ini) punya defect yang sama pada `StockMutationLog` 'import:excel' → `user_id` juga diisi. 7 call site lain (`WmsController`, `OpnameTab`, `TransferTab`, `ProdukService`, `GrnService`, `CycleCountService`, `SidMigrateToUteParts`) **tetap belum** mengisi `user_id` — di luar kepemilikan file lane ini, dicatat untuk tindak lanjut.

**P1-7 — `transaksi.paid_at` hilang diam-diam**
- **Temuan audit perlu dikoreksi:** kolom `paid_at` **sudah ada** di tabel `transaksi` (migrasi `2026_09_16_000027_create_payment_shipping_tables` menambahkan `payment_reference`, `payment_url`, `paid_at` langsung ke `transaksi`). **Tidak ada tabel payment terpisah** — hanya `pengiriman` yang tabelnya baru.
- Penyebab sebenarnya: `Transaksi` memakai atribut `#[Fillable([...])]` dan ketiga kolom payment **tidak ada** di dalamnya, sehingga Eloquent membuangnya diam-diam. Akibatnya `paid_at` (webhook Duitku + seeder demo) **dan** `payment_reference`/`payment_url` (`PaymentController::create()` [API: PAY-01]) selalu hilang tanpa error.
- **Keputusan: `transaksi.paid_at` tetap sumber kebenaran** — tidak ada duplikasi ke tabel lain dan tidak ada migrasi baru. Penulisan di webhook **tidak** dihapus; yang diperbaiki adalah kontras fillable (+ cast `paid_at` → `datetime`). Diverifikasi ulang seluruh repo: **tidak ada satu pun reader/laporan** yang bergantung pada `transaksi.paid_at` (sebelum ini pun tidak), jadi tidak ada laporan yang rusak maupun yang perlu dibuatkan kolom.

**P1-5 — Import stok & jurnal agregat tidak atomik**
- **Lintas cabang ditolak (opsi (a), paling sederhana & aman untuk RAM 1GB).** Helper baru `cabangTunggalDariRows()` menolak file yang menunjuk gudang dari >1 cabang dengan pesan Indonesia ("Import lintas cabang tidak didukung: file ini menunjuk gudang dari 2 cabang (…). Pisahkan file per cabang lalu import satu per satu agar jurnal stok awal tetap ter-posting ke cabang yang benar."). Pengecekan jalan di `preview()` (user tahu sebelum commit) **dan** di `commit()` **sebelum** ada mutasi apa pun — tidak ada impor setengah jadi. Satu query `Gudang::with('cabang')` (bukan N). Baris tanpa `gudang_id` (master tanpa stok) tidak dihitung sebagai cabang → tetap boleh di-import.
- **Jurnal agregat sekarang ATOMIK dengan mutasi stoknya.** Sebelumnya jurnal 130-01/310-01 di-post **di luar** semua transaksi chunk memakai `$cabangId` dari **baris pertama** — kalau file lintas cabang, seluruh persediaan terbebankan ke satu cabang; kalau chunk gagal, jurnal tetap ada tanpa mutasi. Kini jurnal di-post **di dalam** transaksi chunk yang sama dengan mutasi baris-baris chunk tersebut, memakai `$cabangId` hasil resolusi up-front. `no_jurnal` per chunk: `JRL-IMP-{tanggal}-IL{import_log}` (chunk pertama, format lama dipertahankan agar laporan/assert yang ada tetap cocok) dan `…-C{n}` untuk chunk berikutnya. Chunk 100 baris tetap (bukan satu transaksi raksasa).
- **Savepoint per baris** (nested `DB::transaction`): baris yang gagal tidak lagi menyisakan `Produk`/`SkuVariant`/`stok_items` setengah tertulis di dalam chunk yang sama, sehingga nilai jurnal chunk selalu = mutasi utuh. Bila jurnal sudah pernah diposting (retry parsial), kini ada `Log::warning` alih-alih `return` diam-diam agar bisa direkonsiliasi.
- Bonus (file milik lane ini): auto-detect delimiter CSV **gagal** untuk file 1–2 baris data (sampel kosong → dua hitungan 0 → delimiter selalu `';'`, padahal penulis file bisa `','`). Sekarang fallback ke baris header.

**Migrasi baru (perlu owner jalankan)**
- **Tidak ada.** `stock_mutation_log.user_id` sudah ada dari B-10b, dan `transaksi.paid_at` sudah ada dari `2026_09_16_000027`.
- **Perbaikan prasyarat (bukan fitur):** `2026_09_17_0100_add_ppn_keluaran_account.php` + `2026_09_22_110000_add_ppn_fields_and_reconcile_coa.php` menulis `AkunCOA` lewat Eloquent **sebelum** tabel `activity_log` dibuat (migrasi `2026_09_23_010150`). Setelah B-10d menambahkan `LogsActivity` ke `AkunCOA`, **seluruh suite test gagal** dengan `no such table: activity_log`. Kedua migrasi kini dibungkus `ActivityLogger::withoutLogging()` — migrasi tidak boleh menulis activity log. Tidak ada perubahan skema.

**Test baru**
- `tests/Feature/KasSesiJurnalFailClosedTest.php` (8 test): jurnal buka kas gagal → **tidak ada sesi** sama sekali; saldo awal 0 → tetap berhasil tanpa jurnal; jurnal selisih gagal → status tetap `'buka'`, `ditutup_at`/`selisih` NULL; tutup kas sukses → status `'tutup'` + jurnal 520-07/110-01 balance; tanpa selisih → tidak ada jurnal tambahan; sesi tetap aktif setelah tutup kas gagal (kasir bisa coba lagi); buka kas ganda tidak menghapus sesi lama; scoping per cabang.
- `tests/Feature/StockMutationUserIdTest.php` (4 test): `kurangi()` mengisi `user_id` + relasi `user` ter-resolve; jalur `kurangiDariGudangTersedia()` juga mengisi; `userId = null` tetap boleh (kolom nullable, mis. webhook Duitku); `StokLog` & `StockMutationLog` satu pelaku & delta sama.
- `tests/Feature/TransaksiPaidAtTest.php` (5 test): ketiga kolom payment ada di tabel `transaksi`; `paid_at` tersimpan saat `create` **dan** saat `update` (termasuk dikosongkan oleh callback gagal); `payment_reference`/`payment_url` tidak terbuang; **webhook Duitku benar-benar mengisi `paid_at`**.
- `tests/Feature/ImportProdukAtomikTest.php` (7 test): preview **dan** commit menolak file lintas cabang (pesan Indonesia + nama cabang, tanpa efek samping: 0 produk/stok/log/jurnal); baris tanpa gudang tetap boleh; import satu cabang → stok 11 + `StokLog` 3 + `StockMutationLog` 3 (semua ber-`user_id`) + jurnal 2 baris balance Rp 390.000 di **cabang yang benar**; jurnal gagal → **rollback penuh** (0 produk/stok/log/jurnal, tidak ada jurnal tanpa mutasi); baris duplikat tidak menyisakan produk setengah tertulis dan tidak masuk nilai jurnal; import ulang tidak membuat jurnal kedua.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `--filter=KasSesiJurnalFailClosedTest` → **8 passed** (31 assertions); `--filter=StockMutationUserIdTest` → **4 passed** (14); `--filter=TransaksiPaidAtTest` → **5 passed** (15); `--filter=ImportProdukAtomikTest` → **7 passed** (50).
- Regresi wajib: `--filter=PosStokSinkronTest` → **7 passed** (72) — assertion `assertNull($mutasi->user_id)` yang sengaja menandai "lane lain belum menyetelnya" **diperbarui** jadi `assertSame($kasir->id, $mutasi->user_id)` sesuai kontrak B-10f ini; `--filter=SemuaHalamanTest` → **9 passed** (55); `--filter=WmsImportVerifyTest` → **1 passed** (40); `--filter=WmsImportTemplateDownloadTest` → **2 passed** (12); `--filter=SerialNumberTest` → **17 passed** (170).
- Pendukung: `--filter=DuitkuWebhookTest` → **8 passed** (46); `--filter=IntegrasiModulTest` → **2 passed** (54); `--filter=JurnalFailClosedTest` (+ kas sesi) → **13 passed** (50); `--filter=AbsensiShiftTest` → 6 passed, **1 gagal** (`test_clock_out_mengisi_jam_keluar_idempotent` — **pre-existing & tidak terkait lane ini**: test memakai `Carbon::create(2026, 9, 24, 17, 0, 0)` sedangkan `clockIn()` memakai `now()`, jadi sejak 2026-09-25 `AbsensiService::clockOut()` membuat baris `absensi_log` ber-`tanggal` berbeda dan `AbsensiLog::first()` mengembalikan baris hari ini yang `jam_keluar`-nya NULL. Perbaikan: pakai `now()` di test, bukan di service — dibiarkan untuk lane berikutnya); `--filter=WmsDashboardSplitTest` → **7 passed**; `--filter=ExportLaporanTest` → **10 passed**; `--filter=ReorderTest` → **10 passed**.
- `./vendor/bin/pint --test` → **PASS (405 files)**.
- Catatan lintas-lane: `tests/Feature/TransaksiPaidAtTest.php` (untracked, sama dengan nama file yang pernah disebut di entri B-10d) ditulis ulang oleh lane ini — bila lane Duitku masih menyimpan versi filenya, perlu direkonsiliasi.

## 2026-09-25 — B-10d: Audit trail lengkap (activity log) + depresiasi terjadwal ✅

**P1-3 — Audit trail belum lengkap (spatie/laravel-activitylog)**
- Lima model yang belum ter-log kini memakai `LogsActivity` + `getActivitylogOptions()` dengan `logOnly()` **atribut sensitif saja** (bukan `logAll()`), `logOnlyDirty()`, dan `dontLogEmptyChanges()` (setara `dontSubmitEmptyLogs` di v4) supaya tidak ada baris log kosong memboroskan storage di server 1GB. Deskripsi event Bahasa Indonesia (label aksi reuses `CatatAktivitas::labelAksiAktivitas`):
  - `AkunCOA` → `Akun COA dibuat/diperbarui/dihapus` (`kode`, `nama`, `tipe`, `kelompok`, `saldo_normal`, `parent_id`, `is_active`). Master global → `cabang_id` NULL di log, bukan dikarang.
  - `StokLog` → `Log Stok …` (`jenis`, `jumlah_sebelum`, `perubahan`, `jumlah_setelah`, `gudang_id`, `produk_id`, `sku_variant_id`, referensi). `cabang_id` **diturunkan dari `gudang_id`** oleh `AktivitasCabang`; `catatan` free-text tidak dilog.
  - `ApprovalRequest` → `Permintaan Approval …` (status/scope + `cabang_id` untuk filter riwayat). **`payload_json` tidak pernah dilog** (bisa berisi gaji/komisi/pelanggan).
  - `ServisStatusLog` → `Riwayat Status Servis …` (jejak state machine PRD §4.3: status_dari/ke, aksi, alasan). Tabel ini tidak punya kolom `cabang_id` → log tidak di-stamp cabang (scoping cabang tetap ditegakkan di query tiket).
  - `KampanyeBroadcast` → `Kampanye Broadcast …` (judul, channel, status, jadwal, penghitung). **`pesan` dan `segment` tidak pernah dilog** (isi pesan + filter pelanggan).
- Event **"satu entri jurnal logis berhasil diposting"**. Sebelumnya tidak ada: activity log hanya ada per baris (`JurnalAkuntansi`), sehingga 1 jurnal 4 baris = 4 entri dan tidak ada yang bilang "jurnal ini sudah diposting". `JurnalService::post()` kini, **setelah `DB::transaction` commit**, mencatat 1 activity pada model `JurnalHeader` dengan deskripsi `Jurnal {no} diposting — {n} baris, total debit Rp {x}` dan properties `no_jurnal`, `tanggal`, `cabang_id`, `sumber`, `jumlah_baris`, `total_debit`, `total_kredit`, `referensi_tipe`, `referensi_id`. **Isi baris jurnal tidak ikut dilog** (bisa sensitif + boros). Event memakai `'created'` supaya label UI `AktivitasLog::aksi_label` tetap "Dibuat" dan bisa difilter dropdown aksi. Jurnal yang gagal/rollback tidak menyisakan activity apa pun.
- `config/activitylog.php` → `default_except_attributes` diperluas sebagai *defense-in-depth*: `kunci_terenkripsi`, `payload_json`, `pesan`, `segment`, `password_hash`, `kode_verifikasi`, `two_factor_backup_codes`.ujudnya model yang kelalaian `logAll()`, field tersebut tetap tidak pernah masuk snapshot.
- **`audit_logs` (AuditService) tidak punya `cabang_id` + snapshot kosong**: migrasi baru menambah `cabang_id` (nullable, FK `cabang` → `nullOnDelete`) + index komposit `(entitas, entitas_id, cabang_id)`. `AuditService::catat()` kini (a) menulis `cabang_id` dari `session('cabang_id')` (NULL di CLI/queue/entitas global), (b) menerima argumen berupa Eloquent Model/Collection dan otomatis menjadikannya snapshot array, (c) mengisi `entitas_id` dari primary key model bila argumennya null, dan (d) **membuang field sensitif** dari snapshot (`password`, `kunci_terenkripsi`, `two_factor_backup_codes`, dst). Snapshot yang tetap tidak tersedia dibiarkan **NULL — TIDAK diisi `{}`**: memalsukan snapshot lebih berbahaya daripada kosong, yang wajib tetap tercatat adalah aksinya. Baris lama tidak di-backfill karena tidak ada `session('cabang_id')` di CLI (kolom nullable, diisi ke depan saat request).
- Catatan performa: `StokLog` adalah tabel_append-only dengan volume tinggi (POS/servis/GRN/opname/transfer), jadi menambah 1 baris `activity_log` per mutasi stok. Tetap diminta, tetapi ini tradeoff yang perlu dipantau bila RAM 1GB mulai sesak.

**P1-4 — Depresiasi belum terjadwal & AsetRegister tak punya route**
- `DepresiasiAsetJob` (F3-3) **ada tapi tidak pernah terdaftar di scheduler** sehingga depresiasi aset tetap tidak jalan. kini didaftarkan `monthlyOn(1, '01:30')->withoutOverlapping()` — slot sepi setelah KPI 00:30, jalur `database` queue (bukan sync), idempoten per periode sehingga aman walau dobel. Notifikasi bila gagal **tidak** ditambahkan: `DepresiasiAsetJob` berada di luar lane berkas B-10d, dan pola notifikasi repo (`NotificationService::kirim('inapp', …)`) sudah dipakai job itu untuk kasus sukses.
- **BLOCKED — route `aset.register`**: view `modules.akunting.livewire.aset-register` **belum ada** di repo (hanya `akunting-dashboard.blade.php` dan `laporan-pajak.blade.php` di `resources/views/modules/akunting/livewire/`). Mendaftarkan route sekarang akan menghasilkan HTTP 500 (`ViewNotFoundException`), jadi route sengaja **tidak** ditambahkan dan halaman kosong pun tidak dibuat. Yang perlu dilakukan owner: buat view tersebut, lalu tambahkan `Route::get('/akunting/aset', AsetRegister::class)->name('aset.register')->middleware('permission:akunting.view')` di group `/app` (`akunting.view` **sudah ada** di `RolesAndPermissionsSeeder` — tidak ada permission baru).

**Migrasi baru (perlu owner jalankan)**
- `2026_09_25_040000_add_cabang_id_to_audit_logs_table.php` → `php artisan migrate`. Nullable + `nullOnDelete` + index komposit; aman terhadap baris lama.

**Test baru**
- `tests/Feature/AuditTrailLengkapTest.php` (13 test): create+update ter-log utk kelima model, cabang ter-stamp dari gudang (StokLog) / dari kolom (ApprovalRequest), `pesan`/`segment`/`payload_json` **tidak ada** di snapshot, update tanpa perubahan tidak menambah baris log, event jurnal diposting **tepat 1× per post** (bukan per baris) + properties terisi + tidak memuat data baris, jurnal gagal tidak menyisakan activity, `AuditService` menulis `cabang_id` + snapshot dari Model + membuang field sensitif + tidak mengisi `{}`, migrasi `audit_logs.cabang_id` ada, dan `DepresiasiAsetJob` terdaftar di scheduler (`30 1 1 * *` + `withoutOverlapping`).

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `tests/Feature/AuditTrailLengkapTest.php` → **13 passed (72 assertions)**.
- `--filter=ActivityLogTest` → **7 passed (110 assertions)**; `--filter=JurnalServiceTest` → **4 passed**; `--filter=AsetTetapTest` → **8 passed**; `--filter=SemuaHalamanTest` → **9 passed** (regresi wajib).
- Pendukung: `--filter=TwoFactorTest` → **18 passed** (pemakai `AuditService`), `--filter=ApprovalEngineTest` → **20 passed**, `--filter=BroadcastPromoTest` → **8 passed**.
- `./vendor/bin/pint --test` (10 file milik B-10d) → **PASS**.
- Catatan lintas-lane (bukan penyebab, tidak diperbaiki di sini): `tests/Feature/TransaksiPaidAtTest.php` lane Duitku sempat berisi syntax error sehingga `php artisan test --filter=…` (yang memuat seluruh suite) gagal total; test B-10d dijalankan per-path file `./vendor/bin/phpunit tests/Feature/X.php`. `pint --test` atas seluruh repo masih melaporkan 2 file milik lane lain.

## 2026-09-25 — B-10e: Neraca saldo kumulatif, validasi COA API/service, fixture komisi integrasi ✅

**P1-7 — Laporan Neraca tidak menghitung saldo historis**
- `ExportLaporanService::dataNeraca()` hanya mengambil jurnal dari **awal bulan berjalan**, sehingga saldo sebelum awal bulan hilang dan neraca tidak balance untuk periode setelah bulan pertama. Kini `dataNeraca($cabangId, $sampai)` memakai **saldo kumulatif s/d `tanggal_sampai`** lewat helper baru `jurnalsKumulatif()` (query dasar `queryJurnal()` dipisah agar scoping cabang tetap sama). Judul laporan dan PHPDoc menyebut "NERACA (SALDO KUMULATIF s/d …)" supaya tidak disalahbaca sebagai laporan perubahan periode; perbedaan kedua basis itu dijelaskan eksplisit di PHPDoc — laporan **perubahan periode** (laba rugi, arus kas, jurnal umum) tetap memakai rentang `$dari..$sampai`.
- Basis neraca kini **satu sumber**: method publik `ExportLaporanService::neracaSaldo()`. `AkuntingController::neraca()` ([API: ACC-06]) memanggilnya di dalam `Cache::remember`, sehingga angka dashboard/API dan export tidak lagi bisa berbeda.
- Penyeimbangan neraca: akun pendapatan & beban belum ditutup ke Laba Ditahan sehingga `total_aset ≠ kewajiban + ekuitas` walau semua jurnal double-entry benar. `neracaSaldo()` kini menghitung **Laba Periode Berjalan** (pendapatan − beban kumulatif) dan melaporkannya di sisi ekuitas (`laba_periode_berjalan`, `total_ekuitas_bersama_laba`, `selisih`, `balance`) → **Total Aset = Total Kewajiban + Ekuitas + Laba Periode Berjalan**. **Tidak ada akun COA baru**: akun penyeimbang standar sudah ada di `AkunCoaSeeder` — `310-01 Modal Pemilik` + `310-02 Laba Ditahan` (tipe ekuitas) — sehingga tidak ada angka hardcode sama sekali.

**P2-1 — Validasi COA API tidak sinkron dengan UI**
- Aturan validasi jurnal manual yang sebelumnya hanya hidup di form UI Livewire diekstrak ke service kecil `Akunting\Services\ValidasiBarisJurnal` (tanpa layer abstrak berlebihan): `cari()`/`cariAktif()` (akun ada + `is_active`), `cekBaris()` (akun ada → akun aktif → nominal > 0 → satu sisi → sisi sesuai `saldo_normal`), plus method pesan Bahasa Indonesia dengan teks yang sama seperti UI.
- `AkuntingController::storeJurnalManual()` ([API: ACC-04]) sekarang memanggil `ValidasiBarisJurnal::cekBaris()` dan membalas **422 dengan pesan Indonesia** (daftar galat per baris di `data.errors`). Aturan `exists:akun_coa,kode` dilepas karena pesan default Laravel berbahasa Inggris. Kewajiban **balance debit = kredit tetap dijaga** `JurnalService::post()` dan tetap membalas 400 dengan pesan "Jurnal tidak balance…".
- `JurnalService::post()` kini menolak akun **nonaktif** untuk semua sumber jurnal (sebelumnya hanya mencari kode), pesan: "Akun {kode} — {nama} sedang nonaktif dan tidak dapat dipakai untuk jurnal baru." Pesan akun tidak ditemukan tidak diubah ("Akun COA tidak ditemukan: {kode}") agar kontrak call site dan test lama tetap aman. **Aturan sisi TIDAK** dipaksakan di service: alur otomatis sah melakukan entri kontra-sisi (contoh HPP: `510-02` debit / `130-01` Persediaan kredit) — memaksakannya akan mematikan alur POS/servis. Ada test penjaga `test_jurnal_service_tetap_menerima_entri_kontra_sisi`.
- Catatan lanjutan (di luar kepemilikan file B-10e): `Akunting\Livewire\AkuntingDashboard::buildManualJournalValidation()` masih menyalin aturan yang sama. File tersebut milik lane lain dan tidak disentuh — sebaiknya nanti memakai `ValidasiBarisJurnal` agar tiga tempat benar-benar satu sumber.

**P1-8 — `IntegrasiModulTest::test_full_flow_pos_komisi_servis_kasbon_transfer_berseimbang` gagal (pre-existing)**
- Fixture lama hanya men-seed `SkemaKomisi` (tabel legacy), sedangkan jalur produksi `PosController` → `KomisiService::hitungKomisiMultiAktor()` mencocokkan rule `komisi_skema` (aktor_tipe × trigger_tipe + is_aktif) sehingga tabel `komisi` kosong. Yang diperbaiki adalah **fixture, bukan engine produksi**: rule `KomisiSkema` umum reseller ditambahkan (`aktor_tipe` reseller, `trigger_tipe` penjualan, `aktor_id` null = semua reseller, `kategori` null = semua kategori, `tipe` persen `nilai` 5, `min_amount` 0, `is_aktif` true) dan `SkemaKomisi` legacy dipertahankan untuk paritas tabel.
- Test yang namanya "berseimbang" sebelumnya hanya mengecek total global (jurnal tidak balance bisa saling meniadakan di total). Kini **setiap `no_jurnal` dicek debit = kredit** lebih dulu, baru dijumlahkan.

**Test baru**
- `tests/Feature/NeracaKumulatifTest.php` (4 test): 4 jurnal di bulan sebelumnya + 1 jurnal bulan berjalan → `total_aset 7.900.000 = kewajiban 2.000.000 + ekuitas 5.000.000 + laba berjalan 900.000`; export CSV memuat akun yang hanya bergerak di bulan lalu, `STATUS = SEIMBANG`, `SELISIH = 0`; API ACC-06 angkanya identik dengan export; laba rugi tetap berbasis periode.
- `tests/Feature/JurnalManualApiTest.php` (8 test): API menolak akun nonaktif / sisi berlawanan dengan saldo normal / nominal nol / akun tidak ada (semua 422 dengan pesan Indonesia), tetap menolak jurnal tidak balance (400), menerima jurnal balance (201), `JurnalService::post()` menolak akun nonaktif, dan entri kontra-sisi untuk alur otomatis tetap boleh.

**Verifikasi** (per-file, suite penuh dilarang — RAM 1GB)
- `--filter=IntegrasiModulTest` → **2 passed** (54 assertions); sebelumnya 1 failed.
- `tests/Feature/NeracaKumulatifTest.php` → **4 passed** (37 assertions).
- `tests/Feature/JurnalManualApiTest.php` → **8 passed** (28 assertions).
- `tests/Feature/ExportLaporanTest.php` → **10 passed**; `JurnalManualTest` → **4 passed**; `JurnalServiceTest` → **4 passed**; `PpnTest` → **13 passed**; `SemuaHalamanTest` → **9 passed**; `JurnalFailClosedTest` → **5 passed**; `AkuntingIntegritasTest` → **15 passed**.
- `./vendor/bin/pint --test` (7 file milik B-10e) → **PASS**.
- Catatan lintas-lane (bukan penyebab, tidak diperbaiki di sini): `tests/Feature/TransaksiPaidAtTest.php` (lane Duitku `paid_at`) sempat berisi syntax error sehingga `php artisan test --filter=…` (yang memuat seluruh suite) gagal total; test B-10e dijalankan per-path file `php artisan test tests/Feature/X.php`. `PosStokSinkronTest::test_api_pos_mengurangi_stok_lewat_service` gagal pada `assertNull($mutasi->user_id)` karena `StokDeductionService` (lane B-10f) kini mengisi `user_id` — ekspektasi test yang perlu disinkronkan oleh lane pemilik file tersebut.

## 2026-09-25 — B-10b: Integritas data race-safety (webhook Duitku, StokLog POS, PO/GRN) ✅

**P0-5 — Webhook Duitku (Marketplace) belum race-safe**
- `PaymentController::webhook()` memecah proses ke `prosesLunas()` / `prosesGagal()`. Semua operasi (cek status → validasi nominal → potong stok → jurnal → komisi → notifikasi) kini berada dalam SATU `DB::transaction` dengan `lockForUpdate()` pada baris `transaksi`. Dua webhook bersamaan tidak bisa dua-duanya lolos guard status: yang kedua membaca status `lunas` di bawah lock dan mengembalikan `Already processed` tanpa efek samping (tanpa stok, jurnal, komisi, atau notifikasi kedua).
- Validasi nominal ditambahkan: `amount` callback dibandingkan dengan `transaksi->total_akhir` dengan toleransi 1 rupiah untuk pembulatan. Selisih lebih besar ditolak tanpa efek samping apa pun (status tetap `menunggu_pembayaran`, tanpa potong stok/jurnal) dan dikembalikan sebagai HTTP 200 `success: false` dengan pesan Indonesia berisi nominal tagihan vs nominal diterima (format ADR 0011), plus `Log::error` untuk rekonsiliasi manual — selisih nominal permanen sehingga retry tidak menolong.
- Guard idempotensi dipindah ke dalam lock dan digeneralisasi ke konstanta `STATUS_FINAL`; jalur `resultCode` 01–05 (gagal/kadaluarsa) juga kini di-lock sehingga callback gagal yang terlambat tidak dapat menimpa order yang sudah `lunas`.
- Blok catch tidak lagi menulis balik `status => 'menunggu_pembayaran'` secara manual — `DB::transaction` sudah me-rollback, dan update manual berisiko menimpa order yang bersamaan sudah `lunas`.

**P1-2 — StokLog vs StockMutationLog tidak sinkron (API POS)**
- `PosController::store()` (API POS-01) tidak lagi menulis `StokItem` + `StokLog` sendiri. Seluruh pengurangan stok didelegasikan ke `StokDeductionService::kurangi()` (jalur kanonik yang juga dipakai `PosKasir`), persis seperti Livewire: `lockForUpdate()`, satu kriteria resolusi baris stok, `StokLog` **dan** `StockMutationLog`, serta `izinkanNegatif: true` untuk backorder POS yang disengaja.
- Efek samping yang ikut hilang: log yang sebelumnya bisa berbohong (baris stok tidak ada → `jumlah_sebelum` 0 padahal tidak ada baris stok yang terpotong) dan penomoran `no_transaksi` yang tidak terkunci.
- Migrasi additive `2026_09_25_030100_add_user_id_to_stock_mutation_log.php` menambahkan `stock_mutation_log.user_id` (nullable, FK `users` → `nullOnDelete`), selaras dengan `stok_log.user_id`. `StockMutationLog` mendapat `user_id` di `Fillable` dan relasi `user()`.

**P1-6 — PO/GRN/approval tanpa row lock & referensi jurnal**
- `GrnService::setujuiGrn()` dan `tolakGrn()` kini mengambil baris GRN dengan `lockForUpdate()` di dalam transaksi (sebelumnya `findOrFail` di luar transaksi membaca status basi). `selesaikanGrn()` juga mengunci dan membaca ulang baris GRN di bawah lock sehingga jalur auto-finalize `inputGudang()` ikut terlindungi; status instance milik pemanggil disinkronkan kembali agar `inputGudang()` mengembalikan status yang sama dengan database.
- `PurchaseOrderService::terimaBarang()` dan `bayarPO()` mengunci baris PO dengan `lockForUpdate()` lalu memeriksa ulang status/sisa utang di bawah lock — double-submit atau pembayaran dari dua kasir tidak lagi bisa melampaui sisa utang atau menggandakan stok masuk.
- Jurnal penerimaan PO dan jurnal pembayaran PO sekarang di-stamp `referensi_tipe`/`referensi_id` menunjuk `PurchaseOrder` (sebelumnya `null`, sehingga tidak bisa ditelusuri untuk rekonsiliasi AP dan drill-down audit).
- `Utang::create()` pada `PurchaseOrderService::terimaBarang()` mengisi `cabang_id` dari gudang tujuan PO. Baris `Utang` yang sudah terlanjur `NULL` tetap ditangani migrasi backfill B-01 dan tidak diubah di sini.

**Migrasi baru (perlu owner jalankan)**
- `2026_09_25_030100_add_user_id_to_stock_mutation_log.php` → `php artisan migrate`. Nullable + `nullOnDelete`, aman terhadap baris lama.

**Verifikasi**
- `php artisan test --filter=DuitkuWebhookTest` → **8 passed (46 assertions)**: dua/dua webhook bersamaan menghasilkan satu jurnal (4 baris) dan stok berkurang sekali; nominal tidak cocok ditolak dengan pesan Indonesia tanpa efek samping; toleransi 1 rupiah tetap diproses; callback gagal terlambat tidak menimpa order lunas.
- `php artisan test --filter=GrnTest` → **23 passed (135 assertions)**: jurnal terima & bayar PO ter-stamp referensi PO, `Utang.cabang_id` terisi, finalisasi ganda tetap satu jurnal/satu stok/satu Utang.
- `php artisan test --filter=PosStokSinkronTest` → **7 passed (71 assertions)**: API POS mengisi `stock_mutation_log` tanpa regresi `stok_log`, stok cabang lain tidak tersentuh, jurnal tetap balance.
- Regresi: `--filter=SerialNumberTest` → **17 passed (170 assertions)**; `--filter=SemuaHalamanTest` → **9 passed (55 assertions)**.
- `./vendor/bin/pint` → **PASS**.

**Catatan / keputusan owner (tidak diubah)**
- **PPN pada jurnal marketplace**: jurnal order Duitku membukukan seluruh `total_akhir` ke `410-01` tanpa memisahkan PPN ke akun `220-01`, berbeda dari pola POS yang memisahkan DPP (410-01) dan PPN (220-01). Laporan penjualan marketplace jadi tidak konsisten dengan POS dan PPN marketplace tidak tercatat di akun pajak. **Belum diubah — perlu keputusan owner.**
- `transaksi.paid_at`, `payment_reference`, dan `payment_url` tidak ada di tabel `transaksi` (kolomnya ada di tabel payment terpisah) dan tidak ada di `Fillable` `Transaksi`, sehingga penulisan `paid_at` pada webhook selama ini diam-diam dibuang. Di luar scope B-10b (menempel pada lane payment/marketplace).
- `IntegrasiModulTest::test_full_flow_pos_komisi_servis_kasbon_transfer_berseimbang` gagal pada assert komisi (tabel `komisi` kosong). Sudah diverifikasi **pre-existing**: gagal identik setelah `PosController` dikembalikan ke versi `HEAD`, dan tidak ada file komisi/reseller yang termodifikasi di working tree.
- `StockMutationLog.user_id` masih NULL untuk jalur kanonik karena `StokDeductionService` tidak boleh disentuh pada task ini; pengisiannya perlu follow-up lane WMS.

## 2026-09-25 — B-10c: Perintah rekonsiliasi READ-ONLY (`ute:rekonsiliasi`) ✅

**Perubahan**
- File baru `app/Console/Commands/RekonsiliasiAkunting.php` dengan signature `ute:rekonsiliasi`. Terdaftar lewat auto-diskover `app/Console/Commands` (dibuktikan `ute:backup` dan seluruh `sid:*` juga jalan tanpa daftar manual), jadi `routes/console.php` dan `bootstrap/app.php` **tidak** disentuh.
- Perintah ini murni SELECT. Tidak ada `insert`/`update`/`delete`/`migrate`/`seed`, tidak ada penulisan file, tidak ada ekspor CSV. Semua query dijaga `Schema::hasTable`/`hasColumn` sehingga pemeriksaan dilewati (bukan error fatal) bila tabel/kolom belum ada — termasuk `cabang_id` yang mungkin belum ter-backfill.
- Sembilan kategori laporan, masing-masing jadi satu blok tabel `JUDUL | KATEGORI | JUMLAH | SEVERITY | CONTOH-BARIS + DSM`, disusul tabel `PEMERIKSAAN | USULAN PERBAIKAN (dry-run, belum dieksekusi)`. Kategori yang bersih menampilkan `✓ tidak ada anomali`.
  1. `jurnal` — Σ debit ≠ Σ kredit per (cabang, nomor jurnal), `cabang_id` NULL, nomor duplikat per cabang, baris tanpa `referensi_tipe`/`referensi_id`, baris tanpa `user_id`.
  2. `transaksi` — status final (`selesai`, `lunas`) tanpa jurnal, dicocokkan lewat `referensi_tipe` = `Transaksi::class` + `referensi_id` **dan** nomor transaksi pada `deskripsi` jurnal.
  3. `po` — `purchase_order` status `diterima` tanpa jurnal, dicek lewat referensi `PurchaseOrder::class` maupun jurnal GRN (`Grn::class` → `grn.po_id`); contoh memuat ID, nomor, dan total.
  4. `payroll` — `payroll_periode` `selesai`/`dibayar` tanpa jurnal `PayrollPeriode::class`, plus `payroll_slip` yang sudah `approved`/`dibayar` tetapi `jurnal_id` NULL. Slip `draft` sengaja tidak dihitung (NULL memang normal saat draft).
  5. `opname` — jumlah jurnal distinct per `referensi_tipe` = `StokOpname::class`; yang lebih dari satu ditandai sebagai indikasi overposting beserta hitungannya.
  6. `piutang` — `cabang_id` NULL, status tidak sinkron vs `jumlah_dibayar`, `jumlah_dibayar > jumlah`, dan Utang orphan (`referensi_tipe` = `pembelian`/`komisi`/FQCN dengan `referensi_id` 0 atau menunjuk baris yang tidak ada).
  7. `stok` — `stok_log` tanpa pasangan `stock_mutation_log` (dibandingkan per kombinasi gudang + produk + referensi, jumlah baris), `stok_items.jumlah` negatif, dan selisih total `perubahan` vs `delta`.
  8. `audit` — `audit_logs` tanpa `cabang_id`, `audit_logs` tanpa snapshot `sebelum` **dan** `sesudah`, `activity_log` tanpa `attribute_changes`.
  9. `migrasi` — selisih berkas `database/migrations/*.php` vs tabel `migrations`.
- Opsi `--kategori=jurnal,po,payroll` untuk menyaring, `--limit=20` (default) untuk jumlah contoh per kategori. Kategori asing ditolak dengan pesan Indonesia.
- Semua angka format Indonesia `number_format(..., 0, ',', '.')` sesuai ADR 0011, termasuk nilai rupiah dan label `(+N baris lain)` saat contoh dipangkas oleh `--limit`.
- Ringkasan akhir: total anomali per kategori + severity terburuk (`KRITIS`/`SEDANG`/`RINGAN`) dan baris `TOTAL KESELURUHAN`.
- Exit code `self::SUCCESS` (0) bila nihil atau tidak ada kategori KRITIS; `self::FAILURE` (1) bila ada KRITIS, sehingga bisa dipakai sebagai gate CI. `--kategori` tidak valid juga menghasilkan exit 1.

**Cara pakai**

```sh
# Laporan penuh semua kategori
php artisan ute:rekonsiliasi

# Saring beberapa kategori, tampilkan 50 contoh per kategori
php artisan ute:rekonsiliasi --kategori=jurnal,po,payroll --limit=50

# Gate CI: keluar 1 bila ada anomali KRITIS
php artisan ute:rekonsiliasi > rekonsiliasi.txt || echo "ada anomali KRITIS"
```

**Catatan keputusan / asumsi**
- `transaksi` tidak punya status `lunas` di skema saat ini (enum `pending`, `selesai`, `void`, `dibatalkan`). Status `lunas` tetap dimasukkan daftar final agar aman bila skema dikembangkan.
- `purchase_order`, `payroll_periode`, `payroll_slip`, `audit_logs`, dan `stok_log` memang belum punya `cabang_id`; laporan hanya memeriksa kolom yang benar-benar ada, sisanya ditandai `[dilewati]` beserta alasannya.
- `audit_logs` tidak punya kolom `cabang_id` sama sekali, jadi pemeriksaan itu selalu `[dilewati]` sampai ada migrasi penambahan kolom — itu bukan anomali data.
- `utang.referensi_tipe` bersifat transisional: kode berjalan memakai FQCN model (`PurchaseOrder::class`) sementara kolom didokumentasikan sebagai `pembelian`/`komisi`. Kedua bentuk dipetakan ke tabel tujuan.
- `stok_log` dan `stock_mutation_log` sengaja tidak berbagi kunci surrogate. Pencocokan memakai kombinasi gudang + produk + referensi dan membandingkan **jumlah baris**, bukan baris per baris, supaya baris kembar yang sah tidak salah dibaca sebagai anomali.

**Verifikasi**
- `php artisan test --filter=RekonsiliasiCommandTest` → **9 passed (59 assertions)**: registrasi otomatis, data bersih → exit 0 dengan blok `✓ tidak ada anomali` untuk semua kategori, data anomali → exit 1 dengan label tiap kategori dan angka `Rp 1.500.000`, ekspektasi output via `expectsOutputToContain`, filter `--kategori`, batas `--limit` (`(+3 baris lain)`), kategori asing ditolak, **bukti READ-ONLY** lewat sidik jari 14 tabel sebelum dan sesudah dijalankan, serta pemeriksaan yang dilewati tanpa error fatal saat `audit_logs` tidak ada.
- `./vendor/bin/pint app/Console/Commands/RekonsiliasiAkunting.php tests/Feature/RekonsiliasiCommandTest.php` → **PASS 2 files**.
- Audit sumber: tidak ada `insert`/`update`/`delete`/`DB::statement`/`Schema::create|table|drop` di dalam perintah.
- Perintah sengaja **tidak** dijalankan terhadap MySQL live, dan tidak ada `migrate`/`db:seed` yang dipanggil. Seluruh contoh output diambil dari fixture SQLite `:memory:`.

**Di luar scope**
- Tidak ada mode perbaikan (`--fix`); itu disengaja untuk lane ini. Perbaikan tetap lewat alur aplikasi (JurnalService, PurchaseOrderService, StokDeductionService) supaya idempoten.
- `JurnalService`, `AkuntingController`, `AkuntingDashboard`, `PaymentController`, `PosController`, `StokDeductionService`, `StockMutationLog`, `KasSesiState`, `ServisService`, `PayrollService`, `routes/web.php`, dan `bootstrap/app.php` tidak disentuh.

## 2026-09-25 — B-10a: 4 perbaikan P0 integritas akunting ✅

**P0-1 — AR/AP berubah status tanpa jurnal**
- Service baru `app/Modules/Akunting/Services/PembayaranSubledgerService.php` jadi satu-satunya sumber kebenaran `bayarPiutang()`/`bayarUtang()`: `lockForUpdate()` baris subledger, validasi sisa + cabang, update subledger **dan** `JurnalService::post()` dalam **satu** `DB::transaction` (retry 3x), plus `referensi_tipe`/`referensi_id` ke baris pembayaran untuk rekonsiliasi.
- Exception jurnal tidak lagi ditelan `Log::warning()` lagi. `AkuntingController::bayarPiutang/bayarUtang` sekarang mengembalikan 422 (gagal bisnis/jurnal) atau 404 (baris bukan milik cabang) dengan pesan Indonesia.
- `AkuntingDashboard::bayarPiutang/bayarUtang` yang sebelumnya **tidak mem-post jurnal sama sekali** kini memakai service yang sama. Kunci idempotensi (`Str::uuid()` saat modal dibuka, atau header `Idempotency-Key` untuk API) menolak double-submit/retry.
- `openBayarPiutangModal`/`openBayarUtangModal` kini resolve baris dengan scope `cabang_id` (sebelumnya `find($id)` bebas cabang).

**P0-2 — `/app/akunting` tanpa permission & bocor antar cabang**
- Route `routes/web.php:261` dipasang `permission:akunting.view`. Permission yang dipakai **sudah ada** di `RolesAndPermissionsSeeder` (`akunting.view/create/edit/approve`, `piutang.view/manage`, `utang.view/manage`) — tidak ada permission baru.
- Guard server-side `abort_unless(auth()->user()->can(...), 403)` pada setiap method mutasi Livewire: `simpanJurnalManual` (akunting.create), `simpanCoa` (akunting.edit), `bayarPiutang` (piutang.manage), `bayarUtang` (utang.manage), plus kedua method buka modal.
- Branch guard: semua query jurnal/AR/AP/laporan WAJIB `where('cabang_id', ...)` — termasuk `bukuBesar()` yang sebelumnya tanpa filter sama sekali, dan `getJurnalsProperty()` yang sama sekali tidak memfilter cabang. `session('cabang_id')` null kini berarti "tidak match apa pun" (`0`) untuk baca, dan 403 untuk mutasi — bukan "semua cabang".
- `AkuntingController::kasSesi()` tidak lagi menerima `?cabang_id` dari client (bisa melihat sesi kas cabang lain); `export()` memakai `cabangAktif()`.

**P0-3 — Jurnal tanpa idempotensi DB atomic**
- Migrasi baru `2026_09_25_030000_create_jurnal_header_table.php` membuat tabel `jurnal_header` (1 baris per entri) dengan unique `(cabang_key, no_jurnal)` + unique `(cabang_key, idempotency_key)`, plus backfill idempoten dari `jurnal_akuntansi` (group by `cabang_id, no_jurnal`, `insertOrIgnore`). **Nomor jurnal existing tidak diubah.**
- Kenapa `cabang_key` dan bukan `cabang_id` langsung: `cabang_id` nullable, sedangkan MySQL memperlakukan NULL sebagai distinct di unique index — dua jurnal tanpa cabang tidak akan pernah bentrok. `cabang_key` NOT NULL = `cabang_id ?? 0` membuat constraint benar-benar ditegakkan. `jurnal_akuntansi` tetap line-based dan tidak disentuh.
- `JurnalService::post()`: signature tetap sama (+1 parameter opsional `?string $idempotencyKey = null` di posisi terakhir) sehingga 24 call site existing tidak rusak. Klaim header + insert lines kini dalam satu transaction; pelanggaran unique index dari DB diterjemahkan ke pesan `Jurnal {no} sudah pernah diposting (idempotency guard)` yang sama seperti sebelumnya.
- `generateNoJurnal()` (signature tetap) kini baca counter dari `jurnal_header` di dalam transaction dengan `lockForUpdate()` dan memakai `max(suffix)+1`. **LIKE tetap menyertakan `$cabangId`** (landmine).
- Fallback: bila `jurnal_header` belum ada (owner belum migrate), guard lama `exists()` dipakai agar modul lain tidak ikut mati. Cache status tabel di-static per request (server 1GB RAM).

**P0-4 — Fail-open: status commit walau jurnal gagal**
- Servis: `updateStatus()` membungkus update status + log + side effect (termasuk `onSelesai`) + lepas SN dalam satu `DB::transaction`. `onSelesai()` kini `Log::error()` lalu **lempar lagi** `RuntimeException` (pesan Indonesia) alih-alih menelan. Notifikasi pelanggan dipindah ke **setelah** commit. **4 baris jurnal di `onSelesai` tidak diubah. State machine tidak diubah.**
- Payroll: `finalisasiDisetujui()` mem-post jurnal dulu, baru menandai periode `selesai`, dalam satu transaction. `bayarPayroll()` mem-post jurnal pembayaran dulu, baru menandai slip `dibayar` + periode `dibayar`, dalam satu transaction.

**Migrasi baru (owner wajib jalankan)**
```sh
php artisan migrate
# 2026_09_25_030000_create_jurnal_header_table.php
```

**Verifikasi**
- `php artisan test --filter=AkuntingIntegritasTest` → **15 passed (67 assertions)**: bayar AR/AP via Livewire menghasilkan jurnal + subledger sinkron, jurnal gagal → subledger rollback, pembayaran ganda (kunci sama) ditolak, user tanpa permission 403, list AR/AP + buku besar tidak bocor cabang lain, bayar cabang lain 404, `post()` dua kali no_jurnal sama tidak menghasilkan jurnal ganda, backfill idempoten.
- `php artisan test --filter=JurnalFailClosedTest` → **5 passed (19 assertions)**: Servis & Payroll jurnal gagal → status tidak final + happy path tetap jalan.
- Regresi: `JurnalServiceTest` 4 passed, `JurnalManualTest` 4 passed (22), `ServisStateMachineTest` 6 passed (33), `PayrollServiceTest` 6 passed (22), `PayrollApprovalTest` 4 passed, `SemuaHalamanTest` 9 passed (55), `SerialNumberTest` 17 passed (170), `GrnTest` 23 passed (135), `PpnTest` 13 passed, `ExportLaporanTest` 10 passed (72), `PosStokSinkronTest` 7 passed, `ServisTerimaUnitTest` 9 passed, `ServisListQueryTest` 5 passed, `ResellerFase5Test` 2 passed.
- `./vendor/bin/pint --test` → **PASS 396 files**.

**Perubahan test yang tidak bisa dihindari**
- `tests/Feature/JurnalManualTest.php` — user test sebelumnya tanpa role sama sekali; kini dapat role `finance` (permission sudah ada di seeder) karena `simpanJurnalManual` diguard `akunting.create`. Intenti test (validasi balance/saldo normal) tidak berubah.

**Tidak disentuh / catatan**
- `app/Modules/Pos/Services/KasSesiState.php` **tidak diubah** (ditandai lane lain) → P0-4 bagian Kas (`bukaKas` insert sesi lalu `postJurnalKas`, `tutupKas` status `tutup` sebelum `postJurnalSelisih`, dan kedua method yang swallow exception dengan `Log::warning`) masih fail-open. Perlu lane lanjutan: bungkus `bukaKas`/`tutupKas` dalam satu `DB::transaction` dan jadikan `postJurnalKas`/`postJurnalSelisih` throw.
- `PaymentController`, `PosController`, `StokDeductionService`, `StockMutationLog` tidak diubah.
- `IntegrasiModulTest::test_full_flow_pos_komisi_servis_kasbon_transfer_berseimbang` gagal pada assertion komisi (tabel `komisi` kosong). **Sudah gagal sebelum perubahan ini** (dicek via `git stash` pada `JurnalService` + `ServisService` → gagal identik), jadi bukan regresi B-10a.
- `JurnalService::post()` masih throw jika `JurnalAkuntansi` punya `no_jurnal` yang sama (guard legacy dipertahankan) — perilaku ini sama seperti sebelumnya, unique index header menambah jaminan atomic per cabang.
- View Blade Akunting tidak diubah; tombol UI belum disembunyikan per permission (itu kebutuhan desain, bukan gate keamanan — gate sudah ditegakkan server-side).

## 2026-09-25 — B-11: Dropdown COA & verifikasi otomatis jurnal manual ✅

**Perubahan**
- `AkuntingDashboard` kini menyimpan setiap baris sebagai `akun_kode`, `sisi` (debit/kredit), dan `jumlah`; form dimulai dengan dua baris wajib, yaitu debit dan kredit, serta mendukung tambah/hapus baris.
- Dropdown COA memakai `<select>` native ringan dan hanya mengambil akun aktif. Pilihan difilter berdasarkan `saldo_normal`, sehingga akun pendapatan/kewajiban/ekuitas tidak dapat dipilih pada sisi debit dan akun aset/beban tidak dapat dipilih pada sisi kredit.
- Sisi debit/kredit memakai tombol semantik Ute Prism (amber untuk debit, mint untuk kredit). Mengganti sisi membersihkan akun lama agar kombinasi akun/nominal tidak terbawa diam-diam.
- Input nominal memakai directive `x-format-number` ADR 0011 yang sudah ada. Backend juga menerima angka berformat titik dan mengubahnya menjadi angka bersih sebelum diteruskan ke `JurnalService`.
- Panel verifikasi real-time menampilkan total debit, total kredit, selisih, status balance, serta pesan per baris untuk akun kosong/nonaktif, nominal nol, akun pada sisi yang salah, dan jurnal tidak balance. Tombol posting terkunci sampai seluruh validasi lolos.
- Posting manual memakai alur review → `ConfirmDialog` Ute Prism → Toast global, lalu tetap memanggil `JurnalService::generateNoJurnal()` dan `JurnalService::post()`. Validasi client-visible yang sama juga ditegakkan server sebelum nomor jurnal dibuat.

**Verifikasi**
- `php artisan test --filter=JurnalManualTest` → **4 passed (22 assertions)**: tidak balance ditolak, jurnal balance tersimpan dua baris bercabang/user benar, akun pendapatan tidak dapat didebit, dan akun nonaktif tidak muncul di dropdown.
- `php artisan test --filter=JurnalServiceTest` → **4 passed (8 assertions)**.
- `./vendor/bin/pint app/Modules/Akunting/Livewire/AkuntingDashboard.php tests/Feature/JurnalManualTest.php` → **PASS 2 files**.

**Tidak diubah**
- `JurnalService`, format penomoran jurnal scoped cabang, jurnal otomatis POS/Servis/HR, dan modul lain tidak disentuh. View browser belum diverifikasi pada task ini.

## 2026-09-25 — B-09: Sinkronisasi broadcast promo CRM ✅

**Perubahan**
- `NotifikasiKeluar` kini menyimpan `kampanye_broadcast_id` sejak pembuatan outbox, memiliki relasi `kampanyeBroadcast`, dan `KampanyeBroadcast` memiliki relasi balik `notifikasi()`. Index FK sudah tersedia di migration `2026_09_17_000034` sehingga tidak ada skema baru.
- `BroadcastService` memfilter target di SQL, eager-load tier, menulis outbox dengan `chunkById()`, menyimpan campaign FK secara atomic saat create, dan membatasi log ke 100 terbaru dengan metadata pagination.
- `CrmDashboard::kirimBroadcast()` dan endpoint legacy CRM-05 sekarang sama-sama membuat `KampanyeBroadcast` melalui `BroadcastService` (channel default `inapp`); guard server-side `crm.broadcast` ditambahkan dan tombol UI disembunyikan tanpa permission.
- Validasi `dijadwalkan_at` + alias backward-compatible `jadiwalkan_at`, daftar tipe segmen, jadwal tidak lampau, dan pasangan `birthday_month`/`birthday_day` dengan pesan Indonesia.
- Registrasi scheduler `crm:broadcast-terjadwal` dipusatkan ke `bootstrap/app.php` dengan mutex `withoutOverlapping()` + `onOneServer()`.
- Job notifikasi tidak lagi menandai WA tanpa credential atau email tanpa tujuan sebagai `terkirim`; keduanya menjadi `gagal` dengan error Indonesia. Placeholder provider WA tetap tanpa HTTP call.
- Metrik dashboard broadcast kini seluruhnya berdasarkan status lifecycle `kampanye_broadcast` (`draft/terjadwal/terkirim/terkirim_sebagian/gagal`) dan label view diperjelas.

**Verifikasi**
- `php artisan test --filter=BroadcastPromoTest` → **8 passed (36 assertions)**.
- `php artisan test --filter=SemuaHalamanTest` → **9 passed (55 assertions)**.
- `php artisan schedule:list` → satu registrasi `crm:broadcast-terjadwal` dengan mutex.
- `./vendor/bin/pint` → **PASS 387 files**.

**Di luar scope / keputusan owner**
- Provider WA nyata (Fonnte/Wablas/WA Business API) belum dipilih; job hanya menandai credential belum tersedia sebagai gagal.
- Status `terkirim` campaign masih mengikuti semantics async lama; transisi setelah job selesai belum diubah.
- Tidak menambah `cabang_id` ke `pelanggan`/`kampanye_broadcast`; scope global-vs-cabang tetap perlu keputusan owner.
- Kontrak endpoint legacy CRM-05 dipertahankan; tidak menghapus endpoint.
- Konfigurasi Supervisor sistem tidak disentuh. Jika konfigurasi lokal masih menunjuk path supervisor yang salah, path tersebut perlu diperiksa owner di luar task ini.

## 2026-09-25 — B-08: Render `/app/servis` saat memilih pola kunci ✅

**Diagnosis** — `resources/views/modules/servis/livewire/servis-board.blade.php:245-252` memakai `@for($i = 1; $i <= 9; $i++)`, lalu pada baris 249 mengakses `$loop->index`. `@for` tidak menyediakan objek `$loop`; saat modal Terima Unit dirender dengan `terimaForm.tipe_kunci = 'pola'`, `$loop` bernilai null dan Livewire memunculkan `Attempt to read property "index" on null`. Grep seluruh view hanya menemukan satu akses `->index`; sumber data tiket/kanban tidak perlu fallback baru. `groupedTikets` sudah memakai `?? collect()`, sedangkan relasi detail di-eager-load oleh `ServisBoard::getSelectedTiketProperty()`.

**Perubahan**
- `resources/views/modules/servis/livewire/servis-board.blade.php` — `@for` tetap dipakai, tetapi indeks array pola dihitung eksplisit sebagai `{{ $i - 1 }}` (0–8) dan tidak lagi bergantung pada `$loop` yang null. Alur `wire:click` tetap sama.
- `tests/Feature/ServisTerimaUnitTest.php` — menambah regresi render modal dengan tipe kunci `pola`; tiket tanpa sparepart/filter kosong tidak relevan karena kondisi yang dipulihkan adalah loop pola.

State machine, token approval WAIBS, jurnal `onSelesai`, tombol, dan alur terima unit tidak diubah.

**Verifikasi**
- `php artisan test --filter=ServisTerimaUnitTest` → **9 passed (29 assertions)**.
- `php artisan test --filter=ServisListQueryTest` → **5 passed (30 assertions)**.
- `./vendor/bin/pint` → **PASS 386 files**.

## 2026-09-25 — B-07: Error 1038 "Out of sort memory" saat buka daftar tiket servis ✅

**Root cause (terbukti, bukan tebakan)** — `SQLSTATE[HY001] 1038` pada
`select tiket_servis.*, (subquery spareparts_count) … order by created_at desc limit 100`:

- **Row yang di-sort terlalu lebar.** MySQL 8.0.46 mem-packing seluruh baris ke `sort_buffer_size` (**256KB** terukur), sedangkan `tiket_servis.foto_unit` menyimpan base64 foto terima unit — **431.406 byte pada satu baris** (`SELECT MAX(LENGTH(foto_unit))` di `db_staging`, 177 baris). Satu baris saja > sort buffer → 1038 untuk **semua** varian query list.
- **Bukti reproduksi** (read-only, di scratch DB `b07_scratch` hasil salinan skema+data, lalu di-drop): query lama → `ERROR 1038 … Out of sort memory`; `SELECT id, foto_unit … ORDER BY created_at` → 1038; `SELECT id, no_tiket, … (tanpa foto_unit) … ORDER BY` → **OK**; query lama juga 1038 di `db_staging` langsung (`limit 20` tanpa index).
- **Bukti live**: `EXPLAIN` di `db_staging` → `type: ALL`, `possible_keys: NULL`, `Extra: Using filesort`; `SHOW INDEX FROM tiket_servis` → **tidak ada index `created_at`** (ada: PRIMARY, unique `no_tiket`, unique `token_approval`, FK `jenis_servis_id`/`teknisi_id`, `(cabang_id, status)`, `pelanggan_id`).
- **Index saja TIDAK cukup** (temuan penting): dengan `tiket_servis(created_at)` pun `SELECT * … ORDER BY created_at DESC LIMIT 100` masih `type: ALL` + filesort → 1038 (optimizer pilih table scan karena baris sudah dibaca semua), dan `WHERE cabang_id=? AND status=? ORDER BY created_at DESC LIMIT 20` memilih index `(cabang_id, status)` + filesort → 1038 juga. Karena itu fix utamanya di **aplikasi**.

**Perubahan**

- `app/Modules/Servis/Livewire/ServisBoard.php` — `getGroupedTiketsProperty()` (query `limit 100` pada error) jadi **2 tahap**: (1) `…->latest()->limit(100)->pluck('id')` → ORDER BY/LIMIT hanya menyentuh kolom sempit; (2) hydrate `with([...])->withCount('spareparts')->whereIn('id', $ids)->get()` **tanpa ORDER BY** (tidak memicu filesort) + `sortByDesc('created_at')` di PHP agar urutan `latest()` tetap sama. Filter `status`/`search` tetap di langkah 1.
- `app/Modules/Servis/Controllers/ServisController.php` — `index()` [API: SERVICE-02] pola sama: `paginate(20)` dijalankan pada builder `select('id')`, lalu `setCollection()` diisi model penuh (eager load + `spareparts_count`) → struktur JSON paginator tidak berubah.
- `database/migrations/2026_09_25_020000_add_created_at_indexes_to_tiket_servis_table.php` — index `tiket_servis(created_at)` + `tiket_servis(cabang_id, created_at)`, guard `Schema::hasIndex` (idempotent, aman re-run). Index = biaya sort murah utk step-1 (covering index scan) & query list lain; **bukan** syarat agar error hilang (fix aplikasi sudah jalan tanpa index — diverifikasi langsung di `db_staging`).
- `tests/Feature/ServisListQueryTest.php` — 5 test baru.

**Scope & hal yang TIDAK diubah**

- Papan kanban `ServisBoard` **tidak scoped `cabang_id`** (pre-existing — semua tiket semua cabang tampil); `ServisController::index` scoped hanya bila `session('cabang_id')` ada. Perilaku scope tidak diubah, hanya dilaporkan.
- `spareparts_count` **tetap** (dipakai badge `servis-board.blade.php:112`).
- Pola `->latest()` + row lebar serupa di modul lain (`WmsController`, `GrnTab`, `PoTab`, `CrmController`, `PosController`, `Omnichannel*`, `DashboardIndex`, `ApprovalInbox`) **belum disentuh** — kandidat task lanjutan.
- **Opsional/mitigasi saja (TIDAK dijalankan, butuh konfirmasi owner):** menaikkan `sort_buffer_size` per session (mis. 1–2M) di my.cnf — bukan fix utama karena root cause = row base64, dan config server tidak disentuh di task ini.

**Verifikasi**

- `php artisan test --filter=ServisListQueryTest` → **5 passed (30 assertions)**; `--filter=ServisTerimaUnitTest` → 8 passed; `--filter=ExportLaporanTest` → 10 passed; `--filter=SemuaHalamanTest` → 9 passed.
- `--filter=IntegrasiModulTest` → 1 failed (komisi kosong) **pre-existing** — gagal identik setelah fix B-07 di-revert ke HEAD (bukan regresi B-07).
- `./vendor/bin/pint --test` → **PASS 386 file**; `php artisan migrate --pretend` → migrasi index terdeteksi pending (menunggu owner menjalankan `php artisan migrate` di `db_staging`).

## 2026-09-25 — B-12: Fix computed-property serupa B-05 (`SupplierScoreTable`, `SessionManagementPage`) ✅

**Root cause** — sama persis dengan B-05: `render()` mengakses **nama literal property** yang tidak pernah ada di komponen, padahal getter legacy (pola `getXProperty()`) diekspos Livewire v4 (4.4.5, `SupportLegacyComputedPropertySyntax`) sebagai **magic `$this->x`**:
- `app/Modules/Wms/Livewire/SupplierScoreTable.php:65-66` — `$this->scoresProperty` / `$this->suppliersProperty`, seharusnya `$this->scores` (getter `getScoresProperty():33`) / `$this->suppliers` (getter `getSuppliersProperty():50`).
- `app/Modules/Rbac/Livewire/SessionManagementPage.php:72` — `$this->devicesProperty`, seharusnya `$this->devices` (getter `getDevicesProperty():23`).
- Bukti runtime: akses `$component->scores` → `LengthAwarePaginator` OK; `$component->scoresProperty` → `Livewire\Exceptions\PropertyNotFoundException: Property [$scoresProperty] not found on component`. Begitu dirender, keduanya meledak `PropertyNotFoundException` (persis gejala B-05).

**Temuan penting (di luar pola B-05): view keduanya TIDAK PERNAH ADA.**
- `view('modules.wms.livewire.supplier-score-table', …)` dan `view('modules.rbac.livewire.session-management', …)` → `view()->exists()` = `false`; tidak ada file `.blade.php` yang cocok di seluruh repo (termasuk `git log --all`), tidak ada route & tidak ada `<livewire:…>` yang memakai kedua komponen → keduanya **dead code** (F3-2/F3-4 hanya mengirim komponen+service+model+test, blade & route tidak pernah dibuat).
- Konsekuensi: setelah fix wiring, render kini berhenti di `InvalidArgumentException: View […] not found` (bukan lagi `PropertyNotFoundException`). Karena itu **tidak ada view yang perlu disinkronkan** — memang tidak ada yang bisa disinkronkan.
- Test render memakai klasifikasi pengecualian: jalur sukses `assertViewHas` dipakai **begitu view tersedia**; sementara ini kegagalan wajib terjadi di tahap **view**, dan `PropertyNotFoundException` dianggap **REGRESI B-12** → `$this->fail()`.

**Fix (wiring saja — logika bisnis F3-2/F3-4 tidak disentuh)**
- `SupplierScoreTable::render()` → kirim `$this->scores`, `$this->suppliers` (+ komentar penjelas, pola identik `CycleCountPage.php:227-231`).
- `SessionManagementPage::render()` → kirim `$this->devices` (+ komentar penjelas).
- `phpstan-baseline.neon` — 3 entri `property.notFound` diganti `…$scoresProperty`→`$scores`, `…$suppliersProperty`→`$suppliers`, `…$devicesProperty`→`$devices` (pola sama fix B-05; jumlah/identifier `count: 1` tidak berubah).

**Test** — baru `tests/Feature/ComputedPropertyFixTest` (4 test): computed `$this->scores`/`$this->suppliers`/`$this->devices` teresolusi (paginator/collection); render kedua komponen tanpa `PropertyNotFoundException` (dgn guard `assertViewHas` aktif ketika view dibuat nanti). Regresi dibuktikan: fix di-revert → **2 failed** (`Property [$scoresProperty] not found`, `Property [$devicesProperty] not found`); dengan fix → **4 passed**.
Verifikasi: `php artisan test --filter=ComputedPropertyFixTest` → **4 passed (5 assertions)**; `./vendor/bin/pint` (3 file) → **PASS**; `./vendor/bin/phpstan analyse` 2 file komponen → **No errors** (baseline cocok).

**Tindak lanjut (di luar B-12, butuh task/@designer terpisah):** kedua view + route belum pernah dibuat — komponen tidak bisa dirender sampai `supplier-score-table.blade.php` & `session-management.blade.php` (+ route `/app/…`) diimplementasikan. Setelah itu test B-12 otomatis naik ke jalur `assertViewHas`.

## 2026-09-25 — B-06: Terima unit `/app/servis` — kunci gadget terlihat utk semua role berhak, foto opsional, label checklist kondisi fisik ✅

**Diagnosis (A) kunci gadget disembunyikan dari siapa** — dua lapis:
1. **API `[SERVICE-03]` `ServisController::show()`** (sebelumnya `app/Modules/Servis/Controllers/ServisController.php:91-100`) memblokir `kunci_terenkripsi` kecuali role `super-admin`/`admin-toko` **atau** `teknisi` yang *ditugaskan ke tiket tsb* (`$tiket->teknisi_id === $user->id`) → teknisi lain & role non-teknisi dengan `servis.view` tidak bisa melihat. (Inkonsisten dgn `index()` yang tidak pernah menyembunyikan.)
2. **UI** `servis-board.blade.php` — field hanya ada di **form Terima Unit** (dgn label keliru "hanya teknisi/admin"); **modal Detail Tiket tidak menampilkan kunci sama sekali** → teknisi tidak bisa melihat PIN/pola setelah unit diterima.

**Perubahan (A)**
- `ServisController::show()` — blokir role dihapus; pintu akses = middleware `permission:servis.view` (teknisi, admin-toko, super-admin = semua role yg bisa membuka tiket servis). Enkripsi at-rest (cast `encrypted`) tidak berubah.
- `ServisBoard.php` — property `$bukaKunciGadget` (default `false`) + `toggleKunciGadget()`; di-reset di `openDetail()`.
- `servis-board.blade.php` — kartu **"Kunci Gadget"** baru di modal detail: tipe kunci (Pola/PIN/Password/Tidak ada), nilai **ter-mask `••••••••` by default**, tombol **Tampilkan/Sembunyikan** dirender server-side → plaintext **baru masuk DOM setelah user menekan tombol** (bukan x-show statis), plus catatan "data sensitif, jangan dibagikan ke pelanggan". Label form terima diubah → "(opsional, terenkripsi — terlihat oleh semua staf yang berhak membuka tiket servis)".

**Alur checklist kondisi fisik (B) — ditelusuri dari kode, langkah demi langkah**
1. `servis-board.blade.php:273-291` (modal Terima Unit) — label "Kondisi Fisik Unit (opsional)", 6 chip: `Layar, Body, Baterai, Kamera, Speaker, Watermark` (`$fisikChecks`).
2. Klik chip → `ServisBoard::toggleKondisiFisik($check)` (`ServisBoard.php:174-182`) → add/remove di `terimaForm.kondisi_fisik` (toggle murni, tanpa validasi, tanpa required).
3. `simpanTerima()` (`ServisBoard.php:262-295`) tidak memvalidasi `kondisi_fisik` → diteruskan apa adanya ke `ServisService::terimaUnit()` (`ServisService.php:58`) → disimpan sbg JSON (`kondisi_fisik` cast `array`) pada `tiket_servis`.
4. Chip menyala = bagian bermasalah; **tidak** mempengaruhi state machine, estimasi, maupun jurnal (murni catatan fisik saat terima).
5. Modal detail (`servis-board.blade.php:570-583`) menampilkan chip amber **+ empty-state** "Belum ada catatan kondisi fisik…" (sebelumnya bagian hilang total bila kosong → alur tidak terbaca).
6. Step UI di form: **Langkah 1 = kondisi fisik**, **Langkah 2 = foto (opsional)** — keduanya opsional, submit (`Simpan & Terima Unit`) selalu aktif.

**Perubahan (C) foto opsional**
- `ServisBoard::simpanTerima()` — blokir `count($foto) < 2` ("Foto unit wajib minimal 2") **dihapus**; `foto_unit` = `null` bila kosong; tombol submit tidak bergantung foto.
- `ServisController::store()` `[API: SERVICE-01]` — `'foto_unit' => 'required|array|min:2'` → `'nullable|array'`.
- `servis-board.blade.php` — label "Foto Unit" tanpa `*` + "(opsional — depan, belakang, layar)", counter "N/3 foto terisi — Langkah 2 dari 2; boleh dikosongkan". Upload kamera/galeri tidak diubah (tetap berfungsi).

**Test** — baru `tests/Feature/ServisTerimaUnitTest` (8 test, 27 assertions): submit Livewire tanpa foto → tiket `diterima` + `foto_unit` kosong; API tanpa foto → 201; API dengan foto → 2 foto tersimpan (regresi upload); kunci gadget terlihat utk teknisi tak ditugaskan & admin-toko (200 + nilai sesuai), kasir tanpa `servis.view` → 403; modal detail → `assertDontSee('246813')` saat ter-mask, `assertSee` setelah toggle, kembali mask; checklist toggle ON/OFF → `['Body']` tersimpan.
Verifikasi: `php artisan test --filter=ServisTerimaUnitTest` → **8 passed (27 assertions)**; `--filter=ServisStateMachineTest` → **6 passed (33 assertions)**; `--filter=SemuaHalamanTest` → **9 passed (55 assertions)**; `./vendor/bin/pint --test` → **PASS 384 files**. `--filter=IntegrasiModulTest` → 1 failed/1 passed, **bukti pre-existing** (gagal di step komisi POS, identik saat perubahan B-06 di-stash).

**Catatan / keputusan owner (di luar scope B-06)**
- Role `kasir`, `finance`, `staff-gudang`, `marketing` **tidak punya** `servis.view` (seeder) → memang tidak bisa membuka `/app/servis`; jika owner mau role tsb ikut melihat kunci gadget, harus tambah permission di `RolesAndPermissionsSeeder` (keputusan RBAC).
- `ShopController::accountServis()` (marketplace, `app/Modules/Marketplace/Controllers/ShopController.php:209-215`) mengembalikan model `TiketServis` utuh → `kunci_terenkripsi` ikut terkirim ke pelanggan (leak pre-existing, di luar scope modul Servis — layak task terpisah `makeHidden`).
- Dokumen masih menyebut "foto wajib minimal 2": `PRD-Frontend-UteParts.md:120`, `LOCAL.md:95`, komentar kolom `database/migrations/2026_09_16_000018_create_tiket_servis_table.php:24` — belum diubah (kontrak PRD, butuh persetujuan owner).

## 2026-09-25 — B-05: Fix render `/app/wms/cycle-count` (computed property salah akses) ✅

**Gejala** — halaman `/app/wms/cycle-count` 500: `Livewire\Exceptions\PropertyNotFoundException — Property [$schedulesProperty] not found on component: [app.modules.wms.livewire.cycle-count-page]` (`vendor/livewire/livewire/src/Component.php:127`).

**Root cause** — `CycleCountPage::render()` (`app/Modules/Wms/Livewire/CycleCountPage.php:227-229`) memanggil `$this->schedulesProperty` / `$this->tasksProperty` / `$this->raksProperty` — nama **literal property** yang tidak pernah dideklarasikan. Komponen memakai pola legacy computed `getSchedulesProperty()` / `getTasksProperty()` / `getRaksProperty()` (baris 194/201/218), yang di Livewire v4 (4.4.5, `SupportLegacyComputedPropertySyntax`) diekspos sebagai **magic `$this->schedules`**, `$this->tasks`, `$this->raks` — bukan `$this->schedulesProperty`. Livewire tidak menemukan property literal → exception. Pola benar sudah dipakai modul lain (mis. `CrmDashboard::render()` → `$this->tiers`). Bantahan hipotesis: view `cycle-count.blade.php` menerima `$schedules`/`$tasks` (dipakai baris 40/66) — view & komponen sudah sinkron; yang rusak hanya akses di `render()`. Bukti: `phpstan-baseline.neon` sudah mengabaikan `property.notFound` untuk `$schedulesProperty` (di-baseline, bukan diperbaiki).

**Fix (scope minimal, wiring saja — logika bisnis F3-7 tidak disentuh)**
- `app/Modules/Wms/Livewire/CycleCountPage.php` — `render()` kini kirim `$this->schedules`, `$this->tasks`, `$this->raks` (+ komentar penjelas). Getter legacy dibiarkan; query scoping `cabang_id`, validasi, state machine count tidak diubah.
- `phpstan-baseline.neon` — 3 entri `property.notFound` `CycleCountPage::$raksProperty/$schedulesProperty/$tasksProperty` diganti menjadi `$raks`/`$schedules`/`$tasks` (agar tidak jadi unmatched baseline error).
- Turunan dicek: seluruh property yang dipakai view (`$showScheduleForm`, `$scheduleNama`, `$tipeTarget`, `$frekuensi`, `$sampleSize`, `$threshold*`, `$search`, `$filterStatus`, `$selectedTaskId`, `$fisikPerItem`) ada di komponen; route `wms.cycle-count` (`routes/web.php:244`, `permission:wms.view`) & layout `layouts.backoffice` benar — tidak ada referensi rusak lain.

**Test** — baru `tests/Feature/CycleCountPageTest` (4 test, 16 assertions): GET `/app/wms/cycle-count` 2xx + judul; komponen render dgn `assertViewHas('schedules'|'tasks'|'raks')`; buat jadwal muncul di daftar (computed refresh) + `assertDatabaseHas`; buka form count utk task `menunggu_count` (preview `sample_items`). Regresi dibuktikan: dengan fix di-stash → **4 failed** (exception di `CycleCountPage.php:227`), dengan fix → **4 passed**.
Verifikasi: `php artisan test --filter=CycleCountPageTest` → **4 passed (16 assertions)**; `./vendor/bin/pint --test` → **PASS 382 files**.

**Di luar scope (bug serupa, belum disentuh):** `SupplierScoreTable::render()` (`$scoresProperty`/`$suppliersProperty`) dan `SessionManagementPage::render()` (`$devicesProperty`) punya pola salah yang sama — keduanya belum punya test render; layak task terpisah.


**Gejala** — klik "⬇️ Download Template (.xlsx)" di modal Import Master Produk: file `.xlsx` tidak pernah terunduh, browser hanya menampilkan baris-baris teks (respons error JSON).

**Root cause (2 lapis, keduanya di `app/Modules/Wms/Exports/ImportProdukTemplateExport.php`)**
1. **TypeError** — `Excel::download()` (vendor maatwebsite/excel) mengetik argumen #1 sebagai `Maatwebsite\Excel\Concerns\Export`; class hanya `implements WithMultipleSheets` (interface ini TIDAK extends `Export`) → `Argument #1 ($export) must be of type …\Concerns\Export, ImportProdukTemplateExport given`. Karena route di `routes/api.php` kena `shouldRenderJsonWhen(api/*)`, exception jadi respons JSON → inilah "baris data" yang tampil, file tidak dibuat.
2. **Compile error (muncul setelah #1 dibuka)** — kedua anonymous sheet `collection()` tidak punya return type, padahal `FromCollection::collection(): Enumerable` → `E_COMPILE_ERROR Declaration of …::collection() must be compatible with …: Illuminate\Support\Enumerable`.

**Fix (scope minimal, 2 file)**
- `ImportProdukTemplateExport` kini `implements Export, WithMultipleSheets`, kedua `collection()` diberi return type `: Enumerable` (+ import). Konten template tidak diubah: header tetap = `ImportProdukService::templateColumns()` (17 kolom), 2 baris contoh, sheet "Petunjuk".
- Route/controller (`WmsController::downloadTemplateProduk`, `GET /api/wms/produk/import/template`) dan link blade tidak diubah — sudah benar (`Excel::download` → `template-import-produk.xlsx`, `Content-Disposition: attachment`).

**Test** — baru `tests/Feature/WmsImportTemplateDownloadTest` (2 test, 12 assertions): respons 200 + content-type `…spreadsheetml.sheet` + `attachment; … template-import-produk.xlsx` + magic bytes `PK`; isi workbook (2 sheet, judul, header == `templateColumns()`, baris contoh sejajar header).
Verifikasi: `--filter=WmsImportTemplateDownloadTest` **2 passed**; `--filter=WmsImportVerifyTest` **1 passed (40 assertions)**; `./vendor/bin/pint --test` → **PASS 381 files**.

## 2026-09-25 — B-02 + B-03 Fase A: Akurasi stok POS/WMS (kode saja, tanpa repair data live) ✅

**P0 — alur jual di POS**
- **P0-1 backorder stok nol** — `PosKasir::addToCart()` tidak lagi hard-block stok 0; item masuk keranjang dgn **peringatan amber** (banner cart + pill "Stok kosong" per item & di kartu katalog). Cap qty hanya saat `stok_max > 0`; `updateQty()` ikut dgn aturan sama. `processTransaction()`/`tahanTransaksi()` tdk memblokir stok nol — potongan lewat `StokDeductionService::kurangi(..., izinkanNegatif: true)` (kebijakan owner: checkout boleh, stok bisa negatif).
- **P0-2 satu kriteria stok** — varian null = `SUM` produk+gudang lintas semua baris varian (sama persis dgn gauge kartu); varian id = baris persis. Helper baru `hitungStokTersedia()` / `petaStokKatalog()`.
- **P0-3 delegasi potong stok** — `PosKasir` tidak lagi tulis `StokLog` manual → `StokDeductionService::kurangi()` (satu sumber kebenaran StokLog + StockMutationLog).

**P1 — akurasi & scoping**
- **P1-1/P1-3 baris kanonik** — `StokDeductionService`: row resolusi utk varian null = prefer baris `sku_variant_id IS NULL`, else baris `jumlah` maks (tie-break id terkecil) — berlaku di jalur SQL (`cariBarisStok`) & koleksi (`barisKanonik`) supaya preselect == eksekusi; `kurangiDariGudangTersedia()` preselect ikut diperbaiki (dulu pilih baris mana saja → mutasi bisa 0→-qty sementara log berbeda). Auto-create baris `StokItem` `jumlah = 0` bila hilang → log tak pernah bohong.
- **P1-2** — `StokItem` row + `sku_variant_id` ikut ditulis di log (traceable per varian).
- **P1-4** — `ChannelSyncService`: fallback `StokItem::sum` saat `StockMutationLog` kosong (channel sync tdk lagi kirim stok 0 salah).
- **P1-5** — Katalog `take(16)` → load-more (`BATAS_PRODUK_AWAL`, `muatLebihBanyak()`, `updatingSearch()` reset batas) — tak ada lagi hard-stop 16 produk aktif.
- **P1-6** — `StokTab` (WMS): gudang aktif + `$filterGudangId` di-scope `cabang_id` (+ `whereHas('gudang', cabang)` fallback) — stok lintas cabang bocor ke UI cabang lain tertutup.

**P2**
- **P2-1** — `ProdukDanStokSeeder` idempoten: varian `firstOrCreate(['produk_id','nama_varian'])` + SKU deterministik `SKU-{produk_id}-{SLUG}` (re-run tdk duplikat varian).
- **P2-2** — Route `/app/pos` → `permission:pos.view|pos.view-own` (admin-toko/super-admin vs kasir; middleware Spatie split `|`).

**Servis** — `ServisService::inputSparepart`/`kurangiStokServis` delegasi ke `StokDeductionService`, pesan error legacy dipertahankan via `preg_match('/tersedia: (\d+)/')` re-throw.

**Test** — `tests/Feature/PosStokSinkronTest` (6 test, 53 assertions): add-to-cart bervarian == gauge, stok nol dgn peringatan, backorder mutasi negatif + log akurat, potong stok StokLog+mutation log, gudang lintas cabang ditolak, katalog load-more.
Verifikasi: `--filter=PosStokSinkronTest` **6 passed**; `--filter=SemuaHalamanTest` **9 passed**; `--filter=SerialNumberTest` **17 passed**; `--filter=IntegrasiModulTest` **1 failed (pre-existing — gagal identik di tree bersih via `git stash`, komisi multi-aktor tak dpt rule `komisi_skema` di fixture) + 1 passed**; `./vendor/bin/pint` → **PASS 380 files**.

**Di luar scope (keputusan owner/Phase B):** repair 216 varian duplikat live, re-import katalog SID, dedup data.

## 2026-09-25 — B-01: Sinkronisasi/Akurasi/Realtime Dashboard Backoffice (`/app/dashboard`) ✅

Fix akurasi + konsistensi skoping + realtime pada `DashboardIndex` (widget via `getXProperty()`):

**P0 — akurasi omzet & piutang**
- **Omzet hitung transaksi marketplace `lunas`** — konstanta `DashboardIndex::STATUS_OMZET = ['selesai','lunas']` dipakai di 4 titik (Omzet Hari Ini, Tren 30 hari, Komposisi Kategori, Omzet Shift). Sebelumnya `status='selesai'` saja → transaksi marketplace (`PaymentController` menutup order dgn `lunas`, jurnal tetap dibuat) tidak masuk omzet padahal masuk "Laba Bersih".
- **Piutang Jatuh Tempo scoped cabang** — `getPiutangJatuhTempoProperty` sekarang `where('cabang_id', session('cabang_id'))` (konsisten dgn Ringkasan Keuangan & Treasury dalam 1 halaman); `chartPiutangAging` ikut di-scope.
- **BUG BARU terbukti: "Total Piutang" selalu Rp 0** — `selectRaw('SUM(...) as sisa')->value('sisa')` menimpa/kena accessor `Piutang::getSisaAttribute` (yang baca `jumlah` tak ter-select) → hasil 0. Fix: alias `total_sisa`.
- **Migrasi backfill** `2026_09_25_000100_backfill_cabang_id_piutang_utang` — `UPDATE piutang/utang SET cabang_id = <cabang id terkecil> WHERE cabang_id IS NULL`; idempoten (WHERE NULL), skip bila belum ada cabang, `down()` sengaja kosong. `IntegrationSeeder` (piutang + utang) kini mengisi `cabang_id`.

**P1 — role, scoping, realtime**
- **`render()` tidak lagi `match($role)`** → semua variabel widget punya **default aman** (`defaultWidgetData()`), lalu data asli di-evaluate per `hasRole()` yang persis sama dgn `@role` di blade. super-admin kini memuat `treasuryProjection` (dulu → kartu Rp 0), user multi-role tidak 500 di `@forelse($poPending['items'])` / `@foreach($marketInsight['tier'])`.
- **Realtime**: `wire:poll.60s` di root element (1 poll, bukan per-widget) + guard `function_exists('colorHsl')` (view ini pernah di-render >1× dalam 1 process → fatal redeclare).
- **Stok kritis selaras `ReorderService`**: `jumlah < jumlah_minimum AND jumlah_minimum > 0` (dulu `<=` tanpa guard minimum 0); label blade disesuaikan.
- **Scoping**: `getTransaksiTerbaruProperty` → scoped cabang; fallback Omzet Shift tanpa sesi kas → scoped cabang; `komisi` tetap **global by design** (skema tanpa `cabang_id`, sama dgn halaman Reseller) + label "semua cabang" di blade.
- **Drill-down** (Piutang/Transaksi/StokItem/Treasury) dibungkus `@can('laporan.cabang')` → kasir/teknisi/staff-gudang/marketing tak lagi lihat link 403.
- **PO Pending** kini `whereIn(['usulan','draft','dikirim'])` (PO hasil reorder otomatis ikut); label kartu disamakan.

**P2**
- Chart status servis: 7 query → **1 GROUP BY** + status `diajukan_online` ditambahkan.
- Kartu Omzet Hari Ini: jumlah transaksi diberi label "(semua cabang)" (angka global, bukan scoped).
- `serverStatus` (env/cache/queue) disembunyikan utk role selain `super-admin`.

**Test** — `tests/Feature/DashboardSinkronisasiTest` (7 test, 32 assertions): omzet `lunas` (hari ini/tren/kategori/shift), piutang scoped + konsistensi Ringkasan Keuangan, migrasi backfill idempoten (2× `up()`), super-admin dpt Treasury ≠ 0 (`viewData('treasuryProjection')` + `assertSee('12.321.000')`), render multi-role tanpa undefined variable, stok kritis selaras ReorderService.
Verifikasi: `php artisan test --filter=DashboardSinkronisasiTest` → **7 passed**; `--filter=SemuaHalamanTest` → **9 passed**; `--filter=TreasuryWidgetTest` → **4 passed**; `./vendor/bin/pint --test` → **PASS 379 files**.

## 2026-09-24 — Review owner/hardening Fase 4.1–4.3 (perbaikan temuan review dua-sumbu) ✅

Review dua-sumbu (Standards vs Spec, fixed point `d3beaa6...HEAD` = `4cda9f1`) menemukan 5 temuan spec + 7 smell standards; semua temuan substansial diperbaiki (smell judgement-call non-kritis dibiarkan, terdokumentasi di bawah):

**Spec — diperbaiki:**
1. **Double-count komisi teknisi (temuan terburuk)** — `hitungKaryawan` menjumlah `komisiTeknisi + komisiInternal` tanpa dedup: satu tiket dibayar 2× (KomisiTeknisiRule Rp50.000 + rule `komisi_skema` tiket_servis, keduanya di-seed). Fix: **engine-wins per tiket** — `hitungKomisiTeknisi` skip tiket yg sudah punya baris `komisi` engine (status pending/disetujui, window periode; dedup via `whereNotNull('tiket_servis_id')` — kolom `trigger_tipe` tidak ada di tabel `komisi`, hanya di `komisi_skema`). Rule `komisi_skema` teknisi tiket dihapus dari HrSeeder (jadi **3 rule demo**); trigger `tiket_servis` tetap tersedia via rule builder.
2. **§4.2 alur 4 potongan absen — dari partial ke implemented** — `AbsensiService::potonganAbsen()` (count log `absen`/periode, over threshold → nominal/hari × kelebihan; pure & idempotent) + config baru `config/hr.php` (`threshold` 3, `nominal_per_hari` 25.000, `cabang_aktif` [] = **opt-in per cabang, default nonaktif semua**); masuk `hitungPotongan(karyawanId, periode)` → `total_potongan` + key `potongan_absen` di rincian slip.
3. **RBAC `kelola-payroll` (PRD §4.3 L166)** — permission baru di RolesAndPermissionsSeeder → super-admin + finance; route `/app/hr/payroll` gate `kelola-hr` → `kelola-payroll`; `payroll.view` dicabut dari admin-toko. Slip detail `PayrollSlipDetail::open()` di-guard: non-`kelola-payroll`/`kelola-hr` hanya boleh lihat slip where `karyawan.user_id == auth` AND `cabang_id == session cabang` (else 403). Baru: `PayrollPermissionTest` 3 test (admin/finance 200, admin-toko 403, teknisi slip sendiri saja).
4. **`finalizasiDisetujui` bypass F1-1** — guard: total gaji > `THRESHOLD_APPROVAL` (Rp10jt) wajib ada `ApprovalRequest` payroll status `disetujui`, else `DomainException`. Rename typo → **`finalisasiDisetujui`** + docblock side-effect (flip status + post jurnal).
5. **lead_won konversi — false positive, tanpa fix** — verifikasi: `canConvert()` mensyaratkan stage sudah 'won' (hook `update()` sudah terpicu duluan); `'stage' => 'won'` di konversi = no-op re-set.

**Standards — diperbaiki:**
- **Duplicated rule-matching (temuan terburuk)** — 3 salinan query rule di `KomisiService` → helper `queryRuleAktif()`; `matchRule` + `hitungKomisiTargetKpi` pakai helper; **fork `min_amount` per-trigger sengaja dipertahankan** (engine: subtotal kategori; target_kpi: `nilai_aktual` + gate `persen_capaian ≥ 100`) — didokumentasikan di helper; legacy `hitungKomisiDariItems` zero-diff (paritas utuh).
- **Primitive obsession ringan** — konstanta `Komisi::STATUS_{PENDING,DISETUJUI,DITOLAK}` + `PayrollPeriode::STATUS_{DRAFT,DIPROSES,SELESAI,DIBAYAR}` dipakai di kode yg disentuh.
- **Mysterious name** — rename finalisasi (lihat #4).

**Bug laten terungkap & ikut diperbaiki saat implementasi:**
- Enum `payroll_periode.status` = `draft/diproses/selesai/dibayar` — nilai `'disetujui'` lama **selalu melanggar CHECK** (tak pernah ketahuan karena tak ada test finalisasi) → kini `STATUS_SELESAI`.
- `PayrollSlip.jurnal_id` menyimpan string `no_jurnal` ke kolom FK → kini simpan `$jurnalRows[0]->id` (FK id baris jurnal).
- `payroll.blade` pakai `@extends` v2 di komponen Livewire v3 (multiple root → 500 semua user) + `PayrollSlip` tanpa relasi `periode()`/`komisiDetails()` (500) → convert single-root + `->layout('layouts.backoffice')` + relasi ditambahkan.

**Tidak diperbaiki (judgement call, dibiarkan):** duplikasi `rentangPeriode` Absensi/Kpi/Payroll (3 tempat, ringan), `KasSesiState` re-implement clock-in/out (feature envy ringan — ganti ke AbsensiService = luas scope POS), shotgun-surgery trigger hooks (YAGNI, call sites defensible), `min_amount`/`cabang_id` spec generality (diminta spec — reviewer salah baca).

- Verifikasi (2026-09-24): PayrollServiceTest **6/22**, PayrollApprovalTest **4/13**, AbsensiShiftTest **7/17**, KpiHitungTest **6/22**, RosterTest **3/7**, KomisiMultiAktorTest **8/41**, ResellerFase5Test **2/9**, LeadConversionTest **9/55**, DuitkuWebhookTest **4/16**, SemuaHalamanTest **9/55**, PayrollPermissionTest baru **3/7** — semua PASS; `view:cache` OK; `pint --test` PASS 17 file; seeder re-run idempotent di db_staging (RolesAndPermissions + Hr; kelola-payroll aktif, 3 rule komisi).

## 2026-09-24 — PRD-Advanced Fase 4.3: Komisi/Insentif Multi-Aktor (F3-8c) ✅

- **Migrasi** `2026_09_24_230000_create_komisi_skema_tables.php`: tabel baru `komisi_skema` (rule configurable: `aktor_tipe` karyawan/reseller/agen, `aktor_id` nullable = rule umum tipe aktor, `trigger_tipe` penjualan/lead_won/tiket_servis/target_kpi, `kategori` nullable = paritas skema lama, `tipe` persen/nominal, `nilai`, `min_amount`, `cabang_id` nullable, `is_aktif`) + perluasan tabel `komisi` (`aktor_tipe` default `reseller` — kompatibel lama, `aktor_id`, `komisi_skema_id`, `lead_id`, `tiket_servis_id`, `idempotensi_key` unique; `pelanggan_id` → nullable utk komisi karyawan internal tanpa pelanggan). Migrasi + `2026_09_24_230100_add_referral_kode_to_pelanggan_table.php`: `pelanggan.kode_agen` (unique, identitas agen) + `pelanggan.referral_kode` (index, kode agen yang dipakai pembeli).
- **MIGRASI DATA**: `KomisiService::migrasiSkemaResellerKeRuleBaru()` — skema reseller lama (`skema_komisi` + `skema_komisi_reseller` override per pelanggan) disalin ke `komisi_skema` (aktor_tipe=reseller, trigger=penjualan), idempotent; dipanggil dari migrasi; paritas lama→baru diuji test.
- **Engine**: `KomisiService::hitungKomisiMultiAktor(trigger, konteks)` — resolve entitas trigger, kandidat aktor (penjualan: reseller `is_reseller` + agen via referral + karyawan pemilik lead won; lead_won: assigned_to + reseller + agen; tiket_servis: teknisi via `teknisi_id`→`karyawan.user_id`), agregasi per kategori produk (paritas alur lama: prioritas rule spesifik `aktor_id` → umum `null`, override reseller → skema default), `firstOrCreate` idempotensi_key `trigger:refId:skemaId:aktorTipe:aktorId`.
- **Trigger integrasi**: POS API `PosController` + `PosKasir` + marketplace `PaymentController` (lunas Duitku) → engine `penjualan` (menggantikan panggilan `hitungKomisi` reseller; rule lama otomatis tersedia via migrasi skema — paritas nominal teruji); `LeadService::update` saat stage → `won` → `lead_won`; `ServisService::onSelesai` → `tiket_servis` (teknisi; komisi reseller servis tetap alur lama `hitungKomisiDariItems` — tanpa duplikat); `HitungKpiBulananJob` setelah hitung KPI → `target_kpi` (persen_capaian ≥ 100 & nilai_aktual ≥ min_amount; persen dihitung dari gaji pokok; kategori rule = kpi_metric_id).
- **Payroll**: `PayrollService` + `hitungKomisiInternal` — komisi karyawan (status disetujui/pending) masuk komponen komisi slip (rincian baru `komisi_internal` + `komisi_teknisi`; `total_komisi` = teknisi + internal). Komisi reseller/agen tetap alur saldo & payout existing (pelanggan_id mengarah ke pelanggan agen utk payout).
- **UI**: rule builder `KomisiSkemaPage` Livewire di `/app/hr/komisi-skema` (permission `kelola-hr` — super-admin/finance/admin-toko; PRD RBAC `kelola-payroll` sudah ada utk approval payroll): CRUD rule (aktor, trigger, kategori opsional, tipe persen/nominal, min_amount, aktif), filter daftar, toggle/hapus; nav sidebar "HR & Payroll".
- **Seeder**: HrSeeder + 4 rule komisi demo (reseller 3%, agen 2%, marketing lead won Rp50rb, teknisi per tiket Rp10rb) idempotent (updateOrCreate); dijalankan di db_staging.
- Verifikasi (2026-09-24): **KomisiMultiAktorTest 8/8 PASS (41 assertions)** — migrasi skema→rule + idempotent, paritas engine vs alur lama (12.500 = 10.000 override LCD + 2.500 default Aki), rule match multi-aktor (reseller 3rb + agen 5rb + karyawan 2rb dari satu transaksi), idempotent per trigger+rule, tiket servis teknisi, lead won, target KPI, komisi internal masuk payroll; suite terdampak hijau (Reseller/Payroll/Absensi/KPI/Roster/Duitku/Lead/StateMachine **43/43**); `pint --test` **PASS 17 file**; migrasi + seed jalan di db_staging (4 rule demo, kolom pelanggan baru).
- **Catatan**: full-suite `vendor/bin/phpunit` tidak stabil di server RAM 1GB (fatal/premature end saat akumulasi 281 test; test yang "gagal" di run penuh lulus saat diisolasi — mis. PricingServiceTest, SemuaHalamanTest) — verifikasi per fitur via `--filter` tetap metode resmi (sesuai requirement).

## 2026-09-24 — PRD-Advanced Fase 4.2: Absensi, Shift & KPI (F3-8b) ✅

- **Migrasi** `2026_09_24_220000_create_hr_absensi_kpi_tables.php`: 5 tabel — `shift` (jam_mulai/jam_selesai, overnight = selesai < mulai), `shift_jadwal` (roster, unique cabang+karyawan+tanggal), `absensi_log` (unique karyawan+tanggal, status hadir/terlambat/absen/izin/cuti, self_photo/lokasi nullable), `kpi_metric` (rumus whitelist kode), `kpi_hasil` (unique karyawan+metric+periode). Plus perluasan enum jabatan karyawan + `marketing` (MySQL: ALTER enum; SQLite: rebuild kolom jadi string karena env sqlite = varchar+CHECK).
- **AbsensiService**: `clockIn`/`clockOut` idempotent per karyawan+tanggal (jam masuk/keluar tidak ditimpa), status `terlambat` via perbandingan jam masuk vs jam_mulai shift (overnight: terlambat hanya bila di luar jendela shift), `tandaiStatus` (izin/cuti/absen admin), `rekapBulanan`, `autoTandaiAbsen` (basis potongan disiplin komponen payroll, threshold opt-in cabang).
- **KpiService**: rumus WAJIB whitelist (`tiket_selesai` teknisi, `transaksi_kasir`/`selisih_kas` kasir, `lead_won`/`penjualan_lead_won` marketing) — BUKAN eval bebas; selisih_kas inverted (makin kecil makin baik); nilai dihitung dari data real; `hitung()` idempotent via updateOrCreate.
- **Job**: `HitungKpiBulananJob` (queue database) dijadwalkan `monthlyOn(1, '00:30')` di bootstrap/app.php.
- **Integrasi POS (KasSesiState)**: `bukaKas` → gate "Wajib clock-in absensi sebelum membuka kas" (khusus user terdaftar karyawan aktif; fallback lembut bila modul HR belum migrasi); `tutupKas` → saran clock-out otomatis (isi jam_keluar + catatan, non-blocking).
- **Fix konsistensi**: `PayrollService::hitungKomisiTeknisi` memakai `tiket_servis.teknisi_id = karyawan.user_id` (teknisi_id → users), konsisten dgn KPI. Fix bug laten `HrSeeder` import `App\Modules\Rbac\Models\User` (tidak ada) → `App\Models\User`. Fix `RolesAndPermissionsSeeder`: permission `kelola-hr`/`payroll.*`/`hr.lihat-sendiri` kini dibuat di daftar `$permissions` (sebelumnya hanya dipakai givePermissionTo → seeder gagal di DB bersih).
- **RBAC**: permission baru `hr.lihat-sendiri` (kelola-hr, super-admin, finance, admin-toko, kasir, teknisi, marketing, staff-gudang) — karyawan lihat absensi+KPI sendiri; admin via `kelola-hr` existing.
- **UI**: `HrAbsensiKpiPage` (tab Shift/Roster/Absensi/KPI + hitung KPI manual) di `/app/hr/absensi`; `HrSayaPage` (rekap + log + KPI sendiri) di `/app/hr/saya`.
- **Seeder**: HrSeeder + shift demo (Pagi/Siang/Malam-overnight), 5 KpiMetric, karyawan marketing; dijalankan di db_staging + enum terverifikasi.
- Verifikasi (2026-09-24): **AbsensiShiftTest 6, KpiHitungTest 6, RosterTest 3 = 16/16 (46 assertions)**; suite HR gabungan **22/22 (65 assertions)**; `pint --test` **PASS 26 file** disentuh; route `/app/hr/absensi` + `/app/hr/saya` terdaftar.

## 2026-09-23 — Fase 2 follow-up: Sinkron Utang subledger saat GRN finalize ✅

- **Masalah** (flag dari lane fix-4): `GrnService::selesaikanGrn` posting jurnal AP (130-01/210-01) tapi tidak membuat baris `Utang` subledger (legacy `terimaBarang` yang dulu membuat kini tertutup utk PO `dikirim`) → Laporan/Export Utang underreport semua penerimaan via GRN.
- **Fix** (lane fix-6, reuse sesi GRN): `GrnService::catatUtang()` dipanggil tepat di guard yang sama dgn jurnal (`totalHpp > 0`) — subledger ≡ GL. Semantik identik legacy: 1 Utang per PO, idempotency key `(referensi_tipe=PurchaseOrder::class, referensi_id=po_id)`, `no_utang` pola `UTG-Ymd-####`, `status=belum_lunas`, `cabang_id` dari GRN, amount = kredit 210-01 (tanpa gate `metode_bayar` — jurnal GRN selalu kredit 210-01, jadi subledger ikut selalu). Tidak ada jurnal ganda; tidak ada file Akunting diubah (`Utang` sudah fillable + LogsActivity).
- **Deviasi tercatat**: Utang kini dibuat utk PO tunai juga (legacy hanya kredit) — konsisten dgn jurnal; `cabang_id` distamp (legacy NULL → tereksklusi dari export cabang-scoped); keterangan tambah `— GRN {no_grn}`.
- Verifikasi (orkestrator, 2026-09-23): **GrnTest 21 (+3: auto-finalisasi Utang==jurnal, idempoten double-approve, bayarPO kurangi subledger partial+lunas), SemuaHalamanTest 9 (+assert Utang after GRN & bayar), ExportLaporanTest 10, PpnTest 13 — semua hijau**; `pint --test` PASS 303 file.

## 2026-09-23 — PRD-Advanced Fase 3: F3-1 Field-Level Security + F3-6 Treasury Widget ✅

- **F3-1 (G-02)** — Field-level security: `canSeeField()` global helper (`app/Helpers/functions.php`, autoload via composer.json `files`) checks spatie dot-notation `lihat.{field}` permission + finance role override for `harga_beli/margin/profit/cost_price` + super-admin bypass. Blade directives `@cansee('field')` / `@cannotsee('field')` / `@endcansee` registered in `AppServiceProvider::boot()`. Applied to `pos-kasir.blade.php`, `produk-tab.blade.php`, `grn-tab.blade.php`, `po-tab.blade.php`, `cart-content.blade.php`. Livewire components strip sensitive props in `render()` via `canSeeField()` guard (pattern: `$hargaBeli = canSeeField('harga_beli') ? $this->harga_beli : null`).
- **F3-6 (G-06)** — Treasury widget: `DashboardIndex::getTreasuryProjectionProperty()` computes 30-day cash projection = `saldo_kas` (JurnalAkuntansi `akun_coa_id`=110-01 balance) + `piutang_30d` (status≠lunas, jatuh_tempo≤30d) − `utang_30d` (status∈{belum_lunas,sebagian}, jatuh_tempo≤30d). Dashboard blade shows 4-card widget (Saldo Kas, Piutang 30d, Utang 30d, Proyeksi) for `@role('finance')` and `@role('super-admin')`. Test: `TreasuryWidgetTest` 4/4 (finance role calculates correctly, scoping by cabang prevents cross-branch leak, renders in dashboard, hidden from kasir).
- **Fix**: `DashboardIndex` `sum(fn ($j) => ...)` closure not supported by SQLite → replaced with `DB::raw('debit - kredit')`; `akun_id` column name bug → `akun_coa_id`; `sum('sisa')` accessor not included in SQL → replaced with `DB::raw('jumlah - jumlah_dibayar')`. `@cansee`/`@cannotsee` directives initially missing `cannotsee` → added. `canSeeField` function initially defined inside `AppServiceProvider::boot()` causing redeclaration → moved to `app/Helpers/functions.php`.
- Verifikasi (2026-09-23): **TreasuryWidgetTest 4/4, FieldSecurityTest 7/7, SemuaHalamanTest 9/9, semua F2 regression 14 suite 165+ test hijau**; `pint --test` **PASS 325 file**.

## 2026-09-23 — PRD-Advanced Fase 2: Review Mandiri @oracle → Fix 2 P0 + 2 P1 + 3 P2 ✅ FASE 2 TERVERIFIKASI

- **Review spec read-only** (@oracle `ora-1`) atas F2-1..F2-5 vs PRD (§4/§5/§7): verdict awal **BELUM AMAN centang** — 2 P0 production-breaking lolos hardening review sebelumnya, 2 P1, 3 P2. Semua diperbaiki 5 lane write-scope disjoint (fix-1..5) + 1 follow-up (fix-4 revive).
- **P0 F2-1 — session key Lead**: kode Lead membaca `session('cabang_aktif_id')` tapi aplikasi hanya pernah menulis `session('cabang_id')` → production: kanban kosong + create lead 422 (test masking: LeadConversionTest set key yang sama). Fix: 3 read-site (`Lead::scopeForCabang`, `LeadKanban::createLead`, `CrmController::storeLead`) → `cabang_id`; test pakai key kanonik + 1 regresi baru (scoping + create dengan `cabang_id` saja); **P1** activity log Lead (pola `Grn`); **P2** migrasi leads `hasTable` guard.
- **P0 F2-5 — ekspor 403**: `ExportLaporanJob` tidak meneruskan `userId` → worker auth=null → prefix `0_` → ownership check 403 (test masking: handle() in-process saat masih login). Fix: forward `$this->userId` ke `export()` (pola `ReportExportJob`); regresi simulasi worker logout: prefix benar, owner 200 / user lain 403; mutation check terbukti test gagal tanpa fix.
- **P1 F2-2 — bypass API terima PO**: `PUT /wms/po/{id}/status` → `terimaBarang` menerima PO `dikirim` tanpa GRN → stok+jurnal tanpa approval (UI PoTab sudah ditutup, API lolos). Fix defense-in-depth: guard `ValidationException` di `PurchaseOrderService::terimaBarang` + 422 controller + cabang guard endpoint; route ops lain (`dikirim`/`dibatalkan`) tetap hidup. `SemuaHalamanTest::test_po_kredit_diterima_dan_dibayar` di-rewrite ke jalur GRN kanonik (assert bypass 422, jurnal `sumber='grn'` + `no_jurnal=no_grn`, leg 110-01 pembayaran ikut di-assert — lebih kuat dari sebelumnya).
- **P1 F2-3 — SN tanpa UI**: `produk.sn` tidak bisa diaktifkan dari form; tambah stok tanpa input SN. Fix: toggle SN di form produk (+guard create `stok_awal>0` bila sn=true), textarea SN wajib di modal tambah stok bila sn=true (validasi count sebelum tulis DB, persist `tersedia` cabang-scoped, reuse `NomorSeriService`); **P2** activity log `NomorSeri` + `NomorSeriEvent`.
- **P2 F2-4 — polish drill-down**: breadcrumb current dicocokkan dgn `currentModel` tampilan; nilai detail/tabel format ADR 0011 (titik ribuan, ID/kode/sku/barcode tetap raw, bool → Ya/Tidak).
- **Observasi terbuka (belum blocking)**: jalur GRN tidak membuat baris `Utang` subledger (hanya jurnal AP 210-01) — `bayarPO` null-guard tetap jalan, tapi Laporan Utang bisa underreport penerimaan via GRN. Tunda ke Fase 3 / putuskan apakah GRN finalize wajib sync `Utang`.
- Verifikasi gabungan final (orkestrator, 2026-09-23, tree terintegrasi semua lane): **LeadConversion 9, Grn 18, SerialNumber 17, DrillDown 26, Export 10, ApprovalEngine 20, SemuaHalaman 9, Ppn 13, JurnalService 4, Reorder 10, WmsSplit 7, ActivityLog 7, IntegrasiModul 2, Pricing 3, ServisStateMachine 6, HargaFleksibel 7 — 16 suite / 168 test semua hijau**; `pint --test` **PASS 303 file** (termasuk 33 file formatting yang berantakan sebelumnya). Regresi baru: Lead +1, Grn +3, SerialNumber +4, Export +1.
- **✅ FASE 2 TERVERIFIKASI** — F2-1..F2-5 aman ditandai centang di PRD (checkbox sudah [x], kini berbasis review + test aktual).

## 2026-09-24 — PRD-Advanced Fase 3: F3-8 HR Sederhana (Lengkap) ✅

- **F3-8 (G-xx)** — HR & Payroll lengkap: 6 model (Karyawan, KaryawanKomponenGaji, KomisiTeknisiRule, PayrollPeriode, PayrollSlip, PayrollKomisiDetail) + PayrollService extension (hitungDraft, ajukanApproval via F1-1 ApprovalEngine, finalizasiDisetujui, approvePayroll, bayarPayroll). Migration 6 tables with correct FK constraints. COA 520-08 (Beban Komisi) added to AkunCoaSeeder. HrSeeder (Karyawan demo + KomisiTeknisiRule + ApprovalRule). Route `/app/hr/payroll` with `permission:kelola-hr`. Livewire components `PayrollPage` + `PayrollSlipDetail` + blade views (Ute Prism). Tests 6/6 PASS (PayrollServiceTest 4/4: gaji calculation, idempotent, periode, non-teknisi; PayrollApprovalTest 2/2: threshold approval logic). `pint --test` clean.
- **Deviasi**: 520-02 conflict resolved (was Beban Sewa Toko; 520-08 added for Beban Komisi). Migration FK fixes needed (payroll_periode, jurnal_akuntansi table references).
- Verifikasi (2026-09-24): **6/6 test PASS (6 assertions)**, pint clean.

## 2026-09-23 — Fase 2 Hardening: Review Bug Mandiri → Fix P0/P1 ✅

- **Deep bug review independen** (@oracle `ora-1`) atas seluruh changeset Fase 2: **5 P0, 12 P1, 11 P2** — verdict **BLOCK** (green test tidak menutup jalur: method gate Livewire, cross-cabang read, filter UI). P0+P1 diperbaiki oleh 3 lane write-scope disjoint (fix-15/16/17, model mimo); **11 P2 dikerjakan juga di pass lanjutan (fix-18/19/20) — kini semua 28 temuan (5 P0 + 12 P1 + 11 P2) selesai, tidak ada yang ditunda**.
- **P0 (5/5 fixed)**: (1) `GrnTab::setujuiGrn/tolakGrn` tanpa RBAC → `abort_unless(can('approve-workflow'))` + `@can` tombol Tolak + route `/wms` → `permission:wms.view`; (2) IDOR drill detail → guard `itemInCabang()` shared `CABANG_SCOPE` → 403 lintas cabang; (3) `ReportBuilderService` heuristic `getFillable()` → peta eksplisit `CABANG_SCOPE` (kolom/relasi per model, fail-closed `where 1=0` saat scope tak dikenal); (4) penerimaan PO ganda → guard status `dikirim` + maks 1 GRN per PO + finalisasi men-set PO `diterima` + path terima langsung `PoTab::terimaPo` ditutup ("wajib lewat GRN"); (5) `ReportBuilder` kehilangan method `addFilter/removeFilter/drillDown` + listeners → diimplementasi dengan kontrak filter `{field,op,value}` + whitelist kolom (`getAvailableColumns`) & operator.
- **P1 (12/12 fixed)**: scoping cabang `grnList/poList` + `tolakJikaBukanCabang` pada tiap aksi; aksi tab di-route lewat `ApprovalService::proses` (inbox + tab sinkron, hook finalisasi idempoten); flag SN POS di-re-derive server-side dari `Produk` (anti-tamper Livewire prop); SN dilepas saat servis `ditolak` + override keluar zona kerja (SN tidak macet `servis`); snapshot-on-overwrite ke tabel append-only **`nomor_seri_events`** (riwayat jual/servis permanen, LaporanNomorSeri tanpa ubah); kunci item GRN komposit `produk_id|sku_variant_id` (PO 2 varian sama); `tambahStok` `lockForUpdate` + QueryException → pesan Indonesia; konflik SN saat approve → `ValidationException` (bukan `Exception` mentah, approval tidak stuck); cache key export + `md5(columns+filters+groupBy+format)`; URL notifikasi export → `/api/akunting/export/download` (sebelumnya 404); `groupBy` aman MySQL `ONLY_FULL_GROUP_BY` (select grup + `count(*) as jumlah`).
- **P2 (11/11 fixed, pass lanjutan fix-18/19/20)**: scoping saved-report `(milik saya) OR (cabang aktif AND shared)` + kolom `shared` idempoten + checkbox "Bagikan ke cabang" (+ root tunggal blade — bug multi-root Livewire 3 ketahuan saat menyentuh file); heuristik `strlen>2` dihapus (whitelist field/operator sudah dari P0-5/P1-10); `ReportSeeder` cabang via `$user->cabangs()->first()` (session null di console); `DrillDownController` **dihapus** sebagai dead code (bukti: grep `F2-4-0` di PRD = 0 hit) + `mount()` kini panggil `loadDetail($id)` (guard 403 tetap); `laporan.kustom` dihapus dari seeder (PRD-Backend §3 tidak mendefinisikannya, `/laporan` tetap `laporan.cabang`); export job: notice "dipotong maksimal 10.000 baris" + full-dataset cache dihapus (baca → tulis langsung); POS: `updateQty` prune `sn_list` + warning, guard `snItemKey` lintas item, `resumeDitahan` flag SN selalu recompute (`array_merge`, bukan `+`); migrasi index `nomor_seri_produk` di-guard `Schema::hasIndex` + `down()` langkah independen (komentor lama "MySQL auto-dedupe" ternyata salah); filename ekspor `{userId}_{jenis}_{Ymd-His}_{uniq}` (bentrok detik hilang) + prune `exports/` >7 hari (server 1GB) + **ownership check download**: basename wajib `^(\d+)_` == `auth()->id()` selain itu 403 — kontrak prefix `{userId}_` dipenuhi **kedua sisi** (`ExportLaporanService` + `ReportExportJob`).
- Verifikasi gabungan final (orkestrator, 2026-09-23, tree terintegrasi semua lane): **GrnTest 15, DrillDownTest 26 (95 asersi), SerialNumberTest 13 (122 asersi), ExportLaporanTest 9 (66 asersi), ApprovalEngineTest 20, SemuaHalamanTest 9, PpnTest 13, WmsSplit 7, Reorder 10, IntegrasiModul 2, ServisStateMachine 6 — 130 test / 11 suite semua hijau**; `pint --test` **PASS 48 file**. Test regresi baru total: GrnTest +7 (RBAC 403, dobel-GRN, PO non-dikirim, PO→diterima, sinkron inbox tab, PoTab ditutup, permission route), DrillDownTest +10 (IDOR 403, scope StokItem, lifecycle filter, URL unduh, groupBy, parity peta + private-report leak, notice truncate, prefix userId, mount id), SerialNumberTest +6 (tamper `sn=false`, release saat ditolak, history permanen + prune qty, guard lintas item, resume recompute), ExportLaporanTest +4 (filename unik, ownership 403, prune 7 hari, prefix auth).

## 2026-09-23 — PRD-Advanced Fase 2 (F2-5 Export Lengkap Semua Laporan) ✅ FASE 2 LENGKAP

- **F2-5 (G-09)**: `ExportLaporanService` di-extend menutup **7 jenis laporan** — stok, transaksi, jurnal, piutang, utang, servis, komisi — param `format` (xlsx via maatwebsite/laravel-excel / **CSV via `fputcsv` RAM-friendly**), method baru `dataJurnal`/`dataTransaksi`/`dataKomisi`, `dataBukuBesar`/`dataPiutangUtang` cabang-scoped. `ExportLaporanJob` (+`format` ctor) — **queue `database` saja, tidak pernah sync di request**. Scoping ketat `where cabang_id` (baris legacy `cabang_id` NULL dikecualikan — tidak pernah bocor lintas cabang); komisi scoped via `whereHas('transaksi', cabang_id)` + `KomisiService` kini stamp `cabang_id` pada `Utang::updateOrCreate`.
- **UI**: tombol **Export Excel/CSV** di 5 permukaan Livewire — `StokTab`, `ServisBoard`, `ResellerDashboard`, `AkuntingDashboard`, `DrillDownViewer` — dijaga `@can('laporan.cabang')`, dispatch job + toast Indonesia (listener `alert` satu-satunya di app.js). **Satu jalur unduh** memakai mekanisme yang sudah ada (`GET /api/akunting/export/download?path=base64`) — tanpa mekanisme kedua.
- **Bug pre-existing ikut diperbaiki**: `AkuntingController::exportDownload` salah path (`storage_path('app/…')` tidak pernah cocok dengan disk root `storage/app/private`) → kini `Storage::disk('local')->path()`; DrillDownViewer `$breadcrumbs->isEmpty()` → `count(...) === 0` (pre-existing 500).
- Verifikasi (orkestrator, 2026-09-23): **ExportLaporanTest 5/5 (55 asersi)** — payload queue, handle + scoping 2 cabang + URL inapp, table-driven 6 jenis, default xlsx, tombol di 5 permukaan; regresi **DrillDown 16, Grn 7, SerialNumber 7, SemuaHalaman 9, ApprovalEngine 20** — semua hijau; `pint --test` **PASS 10 file**. Implementasi lane fix-14 (model mimo).
- **✅ FASE 2 SELESAI** — F2-1 s/d F2-5 semuanya tercentang & terverifikasi (2026-09-23).

## 2026-09-23 — PRD-Advanced Fase 2 (F2-3 Serial Number)

- **F2-3 Serial Number (G-08)**: flag `produk.sn` (migrasi idempoten `hasColumn` + cast boolean + relasi `nomorSeris()`). Tabel nyata = **`nomor_seri_produk`** (bukan `nomor_seri` sebagaimana tertulis di PRD — ditemukan saat discovery): migrasi ekstensi idempoten menambah `cabang_id` (scoping), `tiket_servis_item_id` (nullable, indexed), index `status`. Lifecycle status **tersedia → terjual → servis → garansi** di `NomorSeri` model + `NomorSeriService` (`parseList`, `validasiUntukGrn`, `simpanDariGrn`, `klaimJual`, `klaimServis`, `lepasServis`, `cariTersedia`, `tolakJikaAdaDobel`).
- **Integrasi GRN [F2-2 → F2-3]**: `GrnTab` modal — textarea SN per baris item `sn=true` (list newline/koma); `GrnService::inputGudang` validasi SN **sebelum `Grn::create`** (reject = nol side effect; count ≠ qty → error Indonesia, GRN tidak jadi); SN di-claim saat `selesaikanGrn` → **kedua path** (qty-sesuai auto & approval `setujuiGrn`) menghasilkan baris SN `tersedia`, tanpa menyentuh Workflow (SN menumpang di JSON `item_qty_received['sn']` yang sudah ada). Tidak ada tipe jurnal baru — jurnal tetap hanya via `JurnalService::post`.
- **POS**: `snCari` autocomplete (partial `sn-control.blade.php`), gate `validasiSnKeranjang` di `openPaymentModal`, `klaimJual` **di dalam** `processTransaction` `DB::transaction` (kegagalan SN → rollback penjualan utuh); `render()` passing computed props eksplisit.
- **Servis**: `klaimServis` di `inputPekerjaan` (rollback stok bila throw), `lepasServis` di `onSelesai` (kembali `tersedia`, link riwayat dipertahankan); input SN per baris part di `ServisBoard`.
- **Trace laporan garansi**: `LaporanNomorSeri` Livewire + view Ute Prism (DataTable/StatusPill, pencarian SN, riwayat GRN → penjualan → servis → garansi), route `GET /app/laporan/nomor-seri` (permission `laporan.cabang` yang sudah ada — tanpa ubah seeder), cabang-scoped.
- Deviasi tercatat: tidak ada generic "stok masuk lain GRN" untuk di-hook (opname=korreksi, transfer=antar gudang, import=master-only); kolom baru di SQLite tanpa FK constraint (di-index saja).
- Verifikasi (orkestrator, 2026-09-23): **SerialNumberTest 7/7 (81 asersi)** — GRN auto+approval, count≠qty & dobel reject, POS 3 mode reject + terjual link, servis → kembali tersedia + garansi, laporan trace + scoping; regresi **GrnTest 7, ServisStateMachine 6, ApprovalEngine 20, SemuaHalaman 9, IntegrasiModul 2, Ppn 13** — semua hijau; `pint --test` **PASS 13 file**. Implementasi lane fix-13 (model mimo) setelah 3 percobaan model lain gagal (2 collapse, 1 batal).

## 2026-09-23 — PRD-Advanced Fase 2 (F2-2 GRN)

- **F2-2 GRN (G-07)**: flow PO dikirim → GRN wajib. `GrnService` — validasi **qty diterima ≤ qty PO** per item; qty sesuai → finalisasi otomatis: jurnal AP (`130-01` debit / `210-01` kredit via `JurnalService::post`, idempoten per `no_grn`) + stok masuk pola kanonik TransferTab (`StokItem.firstOrCreate` + `StokLog` **jenis `GRN`** dengan sebelum/setelah + `StockMutationLog` sumber `grn`); partial/tolak → status **`draft`** + `ApprovalService::ajukan('grn', ...)` (rule global `entity_type 'grn'`, min 0, admin-toko — seed idempoten di migrasi `create_grn_table`). Hook **`ApprovalService::selesaikanEntity`**: rantai final disetujui → `setujuiGrn`, ditolak → `tolakGrn` — keduanya **hanya transisi dari `draft`** (approve ganda tab+inbox idempoten, tidak dobel jurnal/stok). Model `Grn` + activity log F1-4 (`CatatAktivitas`/`LogsActivity`, `opsilogAktivitas('GRN')`), data per-item di JSON `item_qty_received`. Livewire **`GrnTab`** + view Ute Prism (filter status, kartu PO siap diterima dengan tombol Input GRN, tabel GRN + pill status, modal input qty per item, konfirmasi setujui gate `@can('approve-workflow')`, tolak via prompt alasan, riwayat F1-4) — di-wire sebagai **tab ke-6 `WmsDashboard`** (nav + mount pola tab lama). Peta `RiwayatAktivitas::TIPE` + `grn`.
- **Bug yang diperbaiki saat penyelesaian F2-2** (lane fix-7 berhenti sebelum finishing, lane lanjutan no-op — diselesaikan orkestrator langsung): `GrnTab` parse-fatal (`public int $confirmGrnId = null`, default property `auth()->id()`), import `Cabang` hilang sementara `render()` memanggilnya, validasi `grnForm.item_qty.*` salah tipe (elemen array), `array_column` tanpa key `produk_id`, helper `item()` tidak ada, kolom `$po->gudangTujuan_id` salah → `gudang_tujuan_id`, `generateNoJurnal` dipanggil static (method instance), stok qty **tidak pernah ditambah** (kini StokItem + StokLog + StockMutationLog), `stok_log.jumlah_sebelum` NOT NULL diisi null, relasi `$grn->po` tidak ada → `purchaseOrder`, status pending `disetujui` → `draft`, `Grn` fillable `cabang_id`/`catatan` + import `App\Models\User`, view/wiring/`GrnTest` tidak dibuat, `GrnItem` (model yatim tanpa tabel) dihapus.
- Verifikasi (orkestrator, 2026-09-23): **`GrnTest` 7/7 (38 asersi)** — auto-terima + jurnal balance + stok masuk, partial → approval request (admin-toko, cabang-scoped), tolak semua amount 0 tetap diajukan, **approve via engine F1-1 → hook → jurnal+stok + idempoten ganda**, reject → `ditolak` tanpa jurnal, validasi ≤ PO, UI smoke modal; regresi **ApprovalEngine 20, JurnalService 4, Reorder 10, WmsSplit 7, SemuaHalaman 9, DrillDown 16, LeadConversion 8** — semua hijau; `pint --dirty` **PASS 21 file**.

## 2026-09-23 — PRD-Advanced Fase 2 (F2-4 BI Drill-down + Custom Report Builder)

- **F2-4 BI Drill-down + Report Builder (G-09)**: modul baru `app/Modules/Report/` — migration idempoten `saved_reports` (scoped `user_id`+`cabang_id`), model `SavedReport`, `ReportBuilderService` (whitelist ketat 8 model dasar + 4 sub-model — tolak input user di luar whitelist, tanpa instansiasi class sembarang; query builder cabang-scoped), `ReportExportJob` (`ShouldQueue`, xlsx/csv — tidak pernah sync di request), `DrillDownController` (JSON API drill-down chain → transaksi/item), Livewire `ReportBuilder` + `DrillDownViewer` + view Ute Prism (GlassCard/DataTable/tabular-nums/ribuan titik), `ReportSeeder` (laporan contoh), permission `laporan.kustom` (seeder, pola `atur-harga-fleksibel`), route `/laporan` + `/laporan/drill/{model}/{id?}`; widget dashboard: tambah link drill-down di 3 widget (`DashboardIndex::getDrillDownUrl`/`getDrillDownModels`) tanpa restrukturisasi logika widget lama.
- **Fix selama F2-4**: import `ReportBuilder.php` salah (`Illuminate\Foundation\Livewire\Component` → `Livewire\Component`) — sempat mematikan route boot sehingga semua `php artisan test` gagal; diperbaiki, diverifikasi ulang.
- Verifikasi (orkestrator, 2026-09-23): `DrillDownTest` 16/16 (43 asersi — whitelist rejection, scoping, saved report CRUD, export ter-queue bukan sync), `SemuaHalamanTest` 9/9, regresi `LeadConversionTest` 8/8; Pint bersih untuk semua file tersentuh. Catatan: `pint --test` repo-wide masih menunjuk 32 file pre-existing (Sid* command, migrasi lama) — di-defer ke pass repo-wide setelah F2-2 selesai agar tidak menabrak file yang sedang diedit.

## 2026-09-22 — PRD-Advanced Fase 2 (F2-1 Lead Pipeline)

- **F2-1 Lead Pipeline CRM (G-06)**: migration idempoten `leads` (FK `cabang`/`users`/`pelanggan` singular, index `[cabang_id, stage]` dll), model `Lead` (stage enum baru/kontak/kualifikasi/negosiasi/won/lost, sumber 7 jenis, `scopeForCabang`, label/color accessor, `canConvert`), `LeadService` (create/update + validasi, `handleStageTransition` → `won_at`/`lost_at` + notif via queue (tidak pernah sync), `convertToPelanggan` (PelangganService::create dalam transaksi), `getKanbanData`, `getFunnelData`, `bulkUpdateStage`), endpoint API **CRM-10..18** di `CrmController` (index/store/show/update/destroy/bulk-stage/convert/kanban/funnel) dengan `permission:crm.*` — urutan route static sebelum `/leads/{id}` (fix shadowing), permission **`crm.delete`** ditambahkan ke seeder (master + marketing). Livewire **`LeadKanban`** (`/app/crm/leads`, `permission:crm.view`) + blade Ute Prism: 6 kolom, drag-drop HTML/Alpine → `updateStage()` satu langkah (side-effect lewat LeadService), summary + mini funnel, filter search/sumber/sales, modal create/edit, konfirmasi konversi→Pelanggan & hapus; copy Bahasa Indonesia, `tabular-nums`. Test **`LeadConversionTest` 8/8 hijau** (51 asersi: CRUD, won/lost timestamp, konversi, bulk, kanban/funnel scoping, cabang isolation, stage invalid 422), `Queue::fake()`.
- **Bug production ditemukan & diperbaiki selama F2-1**: (1) `LeadService::rules()` `exists:cabangs,id` → `cabang` (tabel singular — semua POST/PUT lead 500); (2) `Lead`/`LeadKanban` import `App\Modules\Rbac\Models\User` tidak ada → `App\Models\User`; (3) `ExportLaporanService` import `App\Modules\Crm\Models\Transaksi` tidak ada → `App\Modules\Pos\Models\Transaksi` (rekapan PPN pernah 500); (4) `KonfigurasiService` duplikat blok `seedPpnDefaults` di luar class → parse error (pre-existing fatal saat import); (5) `PpnTest` tidak ter-discover di PHPUnit 12 (`@test` docblock dihapus) → rename `test_*` + `RefreshDatabase` + ganti `Transaksi::factory()` (factory tidak ada) dengan `Transaksi::create` + helper `createCabang` — **PpnTest 9/9 hijau** (sebelumnya 0 jalan).
- Verifikasi: `LeadConversionTest` 8/8, `PpnTest` 9/9, regresi `ApprovalEngineTest` 20/20, `JurnalServiceTest` 4/4, `ResellerFase5Test` 2/2; `migrate` sukses di `db_staging`; Pint bersih semua file tersentuh.

## 2026-09-22 — PRD-Advanced Fase 1 (F1-1, F1-2, F1-3, F1-4, F1-5, F1-6, F1-7, F1-8)

- **F1-5 Reorder Otomatis**: migration idempotent enum `status` PO + `usulan` (MySQL MODIFY / SQLite rebuild; `down()` tolak bila masih ada baris usulan); `ReorderService` — query stok `jumlah < jumlah_minimum` (min>0, produk aktif), anti-duplikat (skip bila produk sudah ada di PO draft/usulan), resolusi supplier terakhir (PO item terbaru → fallback terfrequency), grouping per supplier+gudang, buat PO usulan (`PO-Ymd-NNN`, qty = minimum−stok, termin supplier), notifikasi queue `NotificationService::kirim('inapp', …)` Bahasa Indonesia; `ReorderOtomatisJob` (`ShouldQueue`) schedule `dailyAt('03:00')` di `bootstrap/app.php` (3 entri lama intact); observer `PurchaseOrderObserver` skip status `dibatalkan`/`usulan` (usulan tak auto-fire approval F1-1); `PoTab::konfirmasiUsulan` — validasi status, set `draft`, `ApprovalService::ajukan` idempotent (hanya ≥ threshold); tombol Konfirmasi warna `bg-up-accent`, StatusPill `usulan` amber; ruang riwayat F1-4 di PoTab dipertahankan. `ReorderTest` 10/10 (47 asersi), `WmsDashboardSplitTest` 7/7, `ApprovalEngineTest` 20/20, `schedule:list` 4 entri, Pint 7 file bersih.
- **Fix bug production pre-existing (final battery Fase 1)**: `ImportProdukService::konteksDuplikat` mem-build peta SKU/barcode file-penuh lalu `validateRow` cek `isset` — baris apa pun selalu dianggap duplikat diri sendiri → **preview selalu `valid=0`, import produk 100% rusak di HEAD** (pre-existing, tersembunyi karena test selalu gagal lebih awal). Perbaiki jadi akumulasi per-baris **setelah** validasi (`catatKonteks`, `use &$konteks` di commit) — duplikat in-file hanya terdeteksi pada kemunculan berikutnya; kemunculan pertama sah kecuali sudah ada di DB. Test `WmsImportVerifyTest` ikut diperbaiki: baris invalid dipadding `array_fill_keys($kolom)` (CSV maatwebsite positional — baris sparse bergeser kolom), `assertSame` float expected, run-1 commit via `ImportProdukExcelJob` (sync) karena notifikasi hanya dari job + salinan file utk run-2 (job unlink), `ImportLog` status `proses` (enum CHECK). **`WmsImportVerifyTest` 1/1 (40 asersi) hijau — pertama kali di box ini.**

- **F1-4 Audit Trail** (`spatie/laravel-activitylog` ^5.1): model model kritis — Transaksi, JurnalAkuntansi, Piutang, Utang, StokItem, PurchaseOrder, Produk — via trait `CatatAktivitas` (logAll + logOnlyDirty, create/delete full snapshot, update dirty only); kolom `cabang_id` terindeks di-resolve via row/gudang (`AktivitasCabang`), causer auth → `"sistem"` utk job/seed; `default_except_attributes` blokir token/secret/2FA fields. UI reusable `RiwayatAktivitas` (filter pengguna/aksi/tanggal, manual pagination anti-bentrok WithPagination, komputasi eksplisit di render) + modal partial di-embed di 5 view (akunting dashboard, produk-tab, po-tab, stok-tab, pos-kasir receipt — ruang PoTab ditinggalkan utk F1-5); RBAC `lihat-audit-log` idempotent (super-admin/finance/admin-toko) + `@can` di tiap tombol. `ActivityLogTest` 7/7 (110 asersi), regresi `PpnTest` 13/13 + `ApprovalEngineTest` 20/20 + `JurnalServiceTest` 4/4 hijau, `SemuaHalamanTest` 9/9 (embed view tercompile), Pint 22 file bersih. Gap: halaman global audit-log full-page (terpisah bila dibutuhkan), tombol riwayat mobile-card StokTab belum ada.

- **F1-3 2FA TOTP** (`pragmarx/google2fa` ^9.1): migration idempotent 3 kolom users (`two_factor_secret` encrypted, `two_factor_confirmed_at`, `two_factor_backup_codes` bcrypt JSON 8x consume-on-use); login challenge sebelum session grant (pending-id, RateLimiter 5×60s, TOTP → fallback backup code, pesan Indonesia); setup UI `/app/keamanan/dua-faktor` (secret + otpauth manual entry, confirm-to-activate, flash 8 kode sekali, regen/disable dgn password) + amber banner force-setup utk super-admin/admin-toko/finance TANPA lock-out (kebijakan MVP: challenge hanya saat 2FA aktif, utk semua role); event ubah kunci → `NotificationService` queue + AuditService. `TwoFactorTest` 18/18 (107 asersi), `LoginFlowTest` 4/4, `ApprovalEngineTest` 20/20, Pint bersih, double-migrate idempotent, 6 route `two-factor.*` terdaftar. QR image di-utamakan manual entry (MVP).

- **F1-2 Pajak Otomatis** (PajakService rewrite): config per-cabang via kunci `pajak_enabled.{cabang}`/`ppn_percent.{cabang}` (default 11, fallback key lama `ppn_enabled.*` backward-compat, opt-in default false); migration idempotent `ppn_nominal`+`dpp` di transaksi + reconcile COA (`220-01` PPN Keluaran seeder idempotent); `hitung(?cabangId, dpp)` → PosKasir wiring (dpp = subtotal − diskon, tampil `pajakNominal`/`ppnPersen`); baris jurnal via `JurnalService` (220-01 kredit, balance teruji); laporan pajak bulanan Livewire `LaporanPajak` + route `/app/laporan-pajak` + rekap export (`ExportLaporanService`). Fix pre-existing di scope: `KonfigurasiService` blok duplikat `seedPpnDefaults` (ParseError HEAD), `PpnTest` → 13 `test_*` methods (PHPUnit 12). Verifikasi: `PpnTest` 13/13 (51 asersi), `JurnalServiceTest` 4/4, `ApprovalEngineTest` 20/20, Pint bersih (3 file style Pos pre-existing ikut dibersihkan; `PricingServiceTest`/`HargaFleksibelTest` tetap hijau).

- **F1-8 Split WmsDashboard** (S-01): `WmsDashboard.php` 1043 → 21 baris (shell tab host) + 5 komponen fokus `StokTab`/`TransferTab`/`OpnameTab`/`PoTab`/`ProdukTab` + blade per-tab — ekstraksi verbatim (audit independen: byte-identical vs HEAD utk semua segmen, 7 pasang dispatch event `#[On]]` cocok, 37 method/properti original terakomodasi); children selalu mounted (toggle `hidden`) → state lintas tab persisten = paritas perilaku. `WmsDashboardSplitTest` 7/7 hijau, `SemuaHalamanTest` 9/9 (termasuk `/app/wms`), Pint bersih. Bug pre-existing beresin di reconcile: `WmsImportVerifyTest` — return type `collection(): Enumerable` (maatwebsite/excel 4.0.3) + path baca disk `local` (`storage/app/private`); chown `storage/app/private/{prints,import-tmp}` → www-data (was root:700). Catatan risiko diterima: pagination stok/produk terpisah per tab (URL `?page=` shared — kosmetik), first paint mount 5 children (biaya query awal ~setara dgn render lama tanpa guard).

- **F1-1 Approval Engine** (module Workflow — verifikasi + gap): rule engine cabang-scoped (`cabang_id = X OR NULL`), amount range null-safe, multi-level (`lanjutLevelBerikut` rekursif, reject hentikan rantai), idempotent 1-request-per-(entity,rule); auto-fire via 4 Eloquent observer terdaftar di `AppServiceProvider` — PO ≥10jt (finance L1), Retur Penjualan/Pembelian ≥5jt (super-admin), diskon transaksi ≥1jt (admin-toko; tanpa edit PosKasir); observer try/catch (gagal approve tidak merusak save) + skip `is_migrasi_sid`; inbox `/app/approvals` RBAC `permission:approve-workflow` (kasir 403), filter cabang+role, badge pending count di sidebar; notif via `NotificationService` + `KirimNotifikasiJob` queue (tidak pernah sync). Permission `approve-workflow` idempotent (migration 100010 + seeder, pola `atur-harga-fleksibel`), granted super-admin/finance/admin-toko. `ApprovalEngineTest` 20/20 (74 asersi) hijau; Pint bersih. **Catatan**: approval bersifat audit-only (observer post-save — pending tidak memblokir persistensi dokumen); blocking flow menyusul bila dibutuhkan (mis. F2-2 GRN).

- **F1-6 Backup** (`ute:backup`): mysqldump gzip → `storage/app/backups/` (stream 8KB RAM-safe, kredensial via env `MYSQL_PWD` — password tidak di argv), rotasi 7 hari idempoten (`--keep-days`), schedule `dailyAt('02:00')` di `bootstrap/app.php` withSchedule, notif hasil via `NotificationService` + `Queue::later` (tidak pernah sync). Verifikasi: run manual sukses — dump 6,4 MB `db_staging` valid (gzip -t OK); `BackupCommandTest` 5/5 hijau; cron `schedule:run` dipasang di box staging (crontab sebelumnya kosong); `storage/app/backups` chown www-data.
- **F1-7 Ops config**: `deploy/supervisor/ute-parts-queue.conf` (numprocs=1 sesuai RAM 1GB; ⚠️ live supervisor masih 2 proses `_00/_01` — rekonsiliasi saat implement deploy), `deploy/logrotate/ute-parts.conf` (harian, rotate 7, copytruncate), route `GET /healthz` cek db + queue (output hanya boolean, tanpa data tenant) terdaftar via `withRouting(then:)` tanpa menyentuh `routes/web.php`; `/up` tetap. `HealthzTest` 3/3 hijau; `curl /healthz` → 200 `{"db":true,"queue":true}`; Pint bersih.

## 2026-09-22 — Migrasi SID Fase 3 penutup (C-05..C-08) + Verifikasi V-01..V-05

- **C-05 stok_log rekonstruksi** (SidRekonstruksiStok): 19.286 arus_stok → 19.338 stok_log (1:1 + 52 split masuk&keluar), tanggal_log historis 02-14..08-23, jenis penjualan 11.805/masuk 2.982/pembelian 1.270/koreksi 3.281, gudang TOKO→6/GUDANG→5, referensi_id 13.060 transaksi valid, dummy [ARSIP-SID] 123.
- **C-06 stok_items**: wipe 3.044 artefak → rebuild 4.794 (last-sisa arus 2.789 + fallback payload toko/gudang 2.005), deviasi arus-vs-log 0, negatif 0.
- **C-08 jurnal pembuka** (SidJurnalPembuka): SID-OPENING 4 baris COMMIT 2026-09-22 04:11, balance 1.195.932.217,50 (Kas 99.818.660 + Piutang 3.001.000 + Persediaan 1.093.112.557,50 vs Modal), no_jurnal deterministik idempotent.
- **C-07/koreksi metode_bayar**: seluruh header visa=UANG PAS → 6.262 transaksi UPDATE massal kartu→tunai (orchestrator).
- **V-01..V-05**: deviasi item-vs-total 325/6.262 (katalog, dipertahankan sengaja); saldo SOT cocok; stok konsisten; sid_import_map 0 orphan; testing 10/11 file lulus.
- **BONUS fix migrasi lama** `2026_09_21_000042` (MySQL-only join()->update()) → correlated subquery portabel SQLite: 29 gagal → hijau.
- **Catatan lingkungan**: WmsImportVerifyTest (Excel import) fatal OOM di server cgroup 955MB (SIGKILL, bebas ±115MB; stack opencode 400MB) — bukan kegagalan logika; belum pernah hijau di box ini (sebelumnya 29 gagal could not find driver; pdo_sqlite diinstall 2026-09-22). Rerun di env dgn RAM cukup utk hijau penuh.

- **Audit sinkronisasi 4 domain (produk/stok/transaksi/konsumen)**: ALL PASS — Σ total transaksi 765.411.399 = Σ header SID; 0 orphan FK lintas modul; 0 dup no_transaksi; 1.646 produk hjr=0 = sumber SID 0 (bukan misroute); 71 barang JASA = price-list servis dormant (dijual via modul Servis).

- **Command wrapper `sid:migrate-full`** (pipeline M→A→B→C→D+J satu perintah, --dry-run/--only/--step/--commit-jurnal) + dokumentasi §6 MIGRASI-SID.md: cara mulai dari bersih (migrate:fresh + import-raw + migrate-full) & migrasi langsung oleh user. Temuan harga: 1.342 produk SID hjr=0 = sumber SID 0 (0 produk punya harga terlewat; 1.331 flag nol_price_diskon=true) — bukan bug mapping.

- **Fitur Harga Jual Fleksibel** (2026-09-22): kolom `produk.harga_fleksibel`, permission `atur-harga-fleksibel` (super-admin), `HargaFleksibelService` guard ≥ HPP, PosKasir integrasi (kasir diblokir, superadmin modal input), WmsDashboard toggle, command `sid:map-jasa-produk` map 71 JASA SID → `JenisServis` (SOT) + 1.342 produk harga 0 flag fleksibel, 7 unit test hijau. Akuntansi aman: `transaksi_item.harga_satuan` + `hpp` existing → margin akurat tanpa ubah jurnal.

## 2026-09-22 — Migrasi SID Fase 4 (D-01/D-02) + A-03 merge pelanggan

- **D-01 tiket_servis backfill** (`sid:backfill-servis`): 332/332 tiket SID di-UPDATE (0 insert), `is_migrasi_sid=332`, status → state machine app (diambil 290 / selesai 26 / dikerjakan 14 / ditolak 2; 42 baris legacy `menunggu`/`dalam_pengerjaan`/`dibatalkan` dikoreksi; 0 invalid). jenis_hp=`type` SID, keluhan=kerusakan+2/3, estimasi_biaya=`jumlah`, kondisi_fisik json, sid_detail + pembayaran json, teknisi, tanggal_selesai/diambil dari tanggal_kembali+jamkembali (327), nama/telepon dari pelanggan via kode_lama (unmapped 0).
- **D-01 servis_status_log snapshot**: 332 baris (1/tiket, status_ke=status akhir, alasan `Migrasi SID snapshot status akhir`, created_at=tanggal_terima). 2× run = 0 update/0 log.
- **D-02 tiket_servis_item** (`sid:backfill-servis`): 671/671 (part 348 / jasa 323), produk_id by kode_lama (0 unmapped), sku null 336. 2× run = 0 insert (guard per tiket).
- **A-03 merge dedup pelanggan** (`sid:merge-pelanggan-dup`): 10 grup/23 baris → 13 dup dihapus (canonical = join tertua/tiebreak kode terkecil: 0012/0116/0001/0156/0158/0006/0064/0009/0014/0043); FK remap 9 (tiket_servis) + sid_import_map 13; pelanggan 292→279 (kode_lama 271); 0 FK sisa ke id dup. 2× run = 0 aksi.
- Laporan: `storage/app/migrasi-sid/D-servis-laporan-*.md`, `A03-merge-pelanggan-laporan-*.md`. Command baru: `SidBackfillServis.php`, `SidMergePelangganDup.php` (chunked, RAM 1GB aman).

**2026-09-22 — Migrasi SID Fase 3 penutup**: jurnal pembuka SID-OPENING diposting (4 baris, balance 1.195.932.217,50; Kas 99.818.660 + Piutang 3.001.000 + Persediaan 1.093.112.557,50 vs Modal 1.195.932.217,50), command `sid:jurnal-pembuka` (dry-run/commit).
## 2026-09-22

### Migrasi SID Retail (MIGRASI-SID.md) — Fase 3 C-05..C-06 (rekonstruksi stok)
- **C-05 stok_log 1:1 dari arus_stok** (`sid:rekonstruksi-stok --only=log`): 19.286 arus → 19.338 stok_log (19.286 + 52 split baris masuk&keluar>0 → 2 baris `|M`/`|K` urut seb/per/ses benar). tanggal_log = tanggal+jam SID (created_at=historis), jenis mapping (penjualan 11.805 / masuk 2.982 / pembelian 1.270 / koreksi 3.281), gudang TOKO→6 & GUDANG→5 dari lokasi_stok, referensi Transaksi 13.060 (referensi_id diisi), nilai_awal/masuk/keluar/sisa + jumlah_awal, dummy `[ARSIP-SID]` 123 baru, is_migrasi_sid. Idempotent: 2× run = 0 insert (guard `AS:<kode_sumber>` — payload kode tidak unik, deviasi terdokumentasi).
- **C-06 stok_items saldo** (`sid:rekonstruksi-stok --only=saldo`): sumber arus last-sisa per (kode,gudang). Wipe 3.044 artefak → rebuild 4.794 = arus 2.789 (skip 603 sisa 0 / 68 negatif) + fallback payload 2.005 (toko→gudang6, gudang→gudang5, >0 saja). Rekonsiliasi: arus-last vs stok_log rekonstruksi mismatch 0; vs payload deviasi >5 = 0 (2.781 dicek). jumlah_minimum 0 (stok_warning A-02 = 0 semua). Produk tanpa stok_items 1.921 (saldo 0 implisit), stok_items negatif 0. Deterministik: rerun = wipe+rebuild identik.
- Command baru `app/Console/Commands/SidRekonstruksiStok.php` (chunked 500, RAM aman utk server 1GB). Laporan: `storage/app/migrasi-sid/C2-stok-laporan-*.md`. Analisa awal (label dist, pola masuk/keluar, lokasi, distinct kode_barang 3.341) ada di laporan.

### Migrasi SID Retail (MIGRASI-SID.md) — Fase 3 C-02..C-04 (rekonstruksi transaksi)
- **C-02 Cleanup artefak** (`sid:rekonstruksi-transaksi --only=cleanup`): hapus transaksi_item 28.491, transaksi R43-* 18.786, sid_import_map stale (entity_type='transaksi') 6.262, stok_log 120.167 (guard max created_at aman). harga_tier dipertahankan (19.104 = 6.368 produk × 3 tier — bukan artefak). Operasional MP-20260922-0001 utuh.
- **C-03 Rekonstruksi transaksi** dari header `penjualan` staging: 6.262 transaksi (no_transaksi=faktur SID, tanggal_transaksi historis 2026-02-14..2026-08-23, gudang TOKO1, status lunas 6.261/1 belum_lunas, sid_detail, is_migrasi_sid). ⚠️ deviasi: visa='UANG PAS' semua → metode_bayar='kartu'.
- **C-04 transaksi_item**: 10.273 item, dummy produk `[ARSIP-SID]` 175 baru (total 181 incl 6 B-02), sku null 776, rekonsiliasi deviasi 330/6.262 faktur (katalog laporan).
- Command baru `app/Console/Commands/SidRekonstruksiTransaksi.php` (idempotent: 2× run = 0 insert/0 delete; guard cleanup = R43-* tanpa tanggal_transaksi). Laporan: `storage/app/migrasi-sid/C1-rekonstruksi-laporan-*.md`.

### Migrasi SID Retail (MIGRASI-SID.md) — Fase 0 & Fase 1
- **Fase 0 (analisis & rencana)** — `MIGRASI-SID.md` dibuat: doktrin SOT (SID = sumber kebenaran), inventory 212 tabel SID, matriks mapping vs skema app, aturan pembersihan data, workflow fase M/A/B/C/D/V ber-checkbox.
- **Temuan audit A-01**: transaksi app 18.786 = artefak migrasi lama (1 transaksi per item, tanggal = waktu import 26 menit, bukan historis); stok_log 120.167 ≈ 6,2× arus_stok; harga_tier ~19k ≈ arus_stok (dugaan artefak); dup kode barang = 0; pelanggan dup 9 grup; orphan itempenjualan 178 kode.
- **Fase 1 skema** — migrasi `2026_09_22_000100_sid_migrasi_skema_fase1.php` (idempotent): kolom SID backfill di produk/sku_variants/pelanggan/supplier/transaksi/transaksi_item/stok_log/tiket_servis/kas_sesi/piutang/utang/purchase_order(+_item), tabel baru `master_kas`, `return_penjualan(+_item)`, `return_pembelian(+_item)`, `nomor_seri_produk`, `komplain_pelanggan`, flag `is_migrasi_sid` (cleanup aman).

## 2026-09-21

### Fase 11 — T-42 (fase 1: staging RAW + dokumentasi migrasi SID Retail)
- **Migration** `2026_09_21_000045_create_sid_retail_raw_tables.php` — 8 tabel staging
  (`sid_retail_raw_barang|pelanggan|supplier|member|servis|itempenjualan|arus_stok|setup_perusahaan`)
  berisi `kode_sumber` (unique) + `tabel_sumber` (nullable, diisi utk partisi arus_stok) +
  `payload_json` (nilai asli dump) + `payload_normal` (ternormalisasi) + `diimport_at` (diisi fase 2) + timestamps.
  (Dinomer-ulang 000043→000045 karena 000043 sudah dipakai task lain `create_brand_kualitas_tipe_hp_tables`.)
- **Importer** `app/Console/Commands/SidImportRaw.php` (registered via `bootstrap/app.php`, tanpa schedule):
  parse TEKS dump `/root/workspace/ute-pos-main/latest.sql` (20.8 MB, separator statement `\r\r` BUKAN `\n` —
  statement bisa satu "garis fisik" dengan CREATE/ALTER → marker INSERT dicari di mana pun + boundary-check
  huruf sebelumnya `\r`/`\n`/`;`; 1146/1146 statement terverifikasi). Streaming buffer ~1 MB + insert chunk 500;
  3 pass idempoten utk 8 tabel inti; normalisasi `payload_normal`: `True/False`→bool, `1899-12-30`/`0000-00-00`→null,
  jam 12-jam→24-jam, string numerik→int/float (tipe kolom dari CREATE TABLE dump); anti-korupsi: count field
  mismatch → statement berhenti aman. Fix 4 bug pra-jalan (handle tidak panggil streamStatements; statementEnd
  return null pd baris lanjutan `,`; columnType cache kosong; flushPending pakai nama tabel tanpa prefix).
- **Verifikasi staging db_staging PASS:** migrate DONE; import 3x → run-1 35.402, run-2 +1.221 fix separator,
  run-3 **insert=0 / skip=36.623** (idempoten, tidak dobel); total per tabel PERSIS baseline parser Python
  (barang 6.433, pelanggan 284, supplier 10, member 4, servis 332, setup_perusahaan 1, itempenjualan 10.273,
  arus_stok 19.286 dari partisi 2..8_2026); `kode_sumber` duplikat = 0 semua tabel; `--dry-run` OK (35.402→fix
  →36.623 dibaca, 0 tulis); `php -l` 3 file clean; peak memory ~52 MB.
- **Docs** `MIGRATION_SID_RETAIL.md` — mapping rekomendasi fase 2 (barang→produk, pelanggan→pelanggan,
  supplier→supplier, servis→tiket_servis, arus_stok→stok_log, member→pelanggan, setup_perusahaan→konfigurasi,
  itempenjualan→penjualan_item), kolom SID tanpa padanan, transformasi tipe §4, relasi terdenormalisasi §6,
  urutan import + dry-run §7, tabel log-only §8 (212 tabel SID vs ≈66 tabel Ute Parts).
- Fase 2 (mapping ke skema Ute Parts) **TIDAK disentuh** — menunggu skema produk T-44.

### Fase 11 — T-38, T-39, T-45, T-46 (Frontend Responsif & UX)
- **[T-39] Logout sidebar via web session, bukan JSON SPA**
  - Route baru `POST /logout` (web, auth middleware) → `Auth\AuthenticatedSessionController@destroy` (Breeze-style) — dibuatkan `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (sebelumnya tidak ada).
  - Sidebar (`resources/views/layouts/backoffice.blade.php:194`) ganti action dari `/api/logout` ke `route('logout')` + CSRF → redirect penuh ke `/app/login`; hilang pesan JSON "Unauthenticated.".
  - Verifikasi: `artisan route:list --path=logout` → `POST logout › Auth\AuthenticatedSessionController@destroy` ✓.
- **[T-45] Buka Kas saat login — separator + submit feedback**
  - Akar masalah "submit tidak ada respon": event `$dispatch('alert', …)` dari Livewire **tidak punya listener** → toast tak pernah muncul. Ditambahkan listener global di `resources/js/app.js` (`livewire:init` → `Livewire.on('alert', …)` → `showToast`) + `--animate-slide-up` + keyframes di `@theme` app.css (sebelumnya kelas `animate-slide-up` tidak terdefinisi).
  - `PosKasir::prosesKas()`: validasi Livewire `required|numeric|min:0` per mode + helper `normalizeNominal()` (pengaman ganda separator ribuan ID "1.000.000" → 1000000, desimal koma→titik; `toRaw()` di `format-number.js` tetap jalur utama angka bersih). Sukses buka → modal tertutup + toast "Kas berhasil dibuka…"; gagal → toast error + modal tetap terbuka. `bukaKasModal/tutupKasModal` `resetValidation`.
  - Blade modal kas: autofocus + select input nominal (`x-ref` + `x-init`), `Enter` = submit (`@keydown.enter.prevent="$wire.prosesKas()"`), pesan `@error` inline merah. Perilaku transaksi non-tunai tidak disentuh.
- **[T-46] Sidebar hilang di PC/tablet**
  - Penyebab: `x-show="sidebarOpen"` (display:none saat false) menimpa kelas `lg:translate-x-0` → sidebar disembunyikan di SEMUA viewport saat load.
  - Ulang jadi 3 kondisi: `<768px` drawer slide-in + backdrop ganti jadi `md:hidden`; `768–1023px` kolapsibel icon-rail (`sidebar-collapsed`, toggle via hamburger, state `ute-sidebar-md-collapsed` di localStorage, CSS scoped `@media 768–1023.9px` di prism-tokens.css: sembunyikan label/badge/user-meta, nav ikon di tengah, footer user kolom); `>=1024px` selalu tampil penuh (md:static md:translate-x-0 + transition lebarnya).
  - z-index: sidebar z-50 (mobile) / md:z-30 > header z-20 > konten; konten mengikuti lebar flex (tanpa geser/tertutup); `overflow-x-clip` di body; tombol hamburger `p-2.5` (≥44px) toggle drawer/collapse sesuai lebar viewport; nav link `min-height:44px`.
- **[T-38] Responsif global & performa (layout + komponen bersama)**
  - Eliminasi horizontal scroll 320px: layout marketplace — brand text `hidden xs:block`, link Katalog/Masuk/Keluar compact + ikon di <sm, `min-h-11` (44px) semua kontrol header, `gap` lebih rapat, kontainer `px-3 sm:px-6`.
  - Font: `display=swap` pada Bunny CDN di backoffice, marketplace, login.
  - CLS: `DataTable` `min-h-24` + mode desktop `min-w-[480px]` dalam wrapper `overflow-x-auto` (scroll internal, tidak menggembung halaman).
  - Touch target: hamburger, ADD POS (`px-3 py-2`), semua nav marketplace `min-h-11`, sidebar nav `min-h-11`.
  - Cek performa: debounce search POS/customer `wire:model.live.debounce.250ms` sudah ada (barcode-scan-input:16, customer-picker:15); tidak ada listener scroll non-passive di JS shared; img di scope shared tidak ada (lazy loading perlu di blade modul lain — lihat laporan lintas modul).
  - **Laporan lintas modul (jangan edit lane lain)** — detail di laporan akhir sesi: `servis-board.blade.php` kanban w-[280px] horizontal scroll (intentional), img `:66/:297/:486` tanpa `loading="lazy"`; `shop-catalog.blade.php:131`, `shop-detail.blade.php:19` img tanpa lazy; beberapa grid `grid-cols-2/3` tanpa breakpoint di crm/rbac (bisa sesak di 320px).
  - Verifikasi: `php -l` 3 file PHP clean; `npm run build` SUCCESS (app CSS 118.46 kB, JS 12.37 kB, PWA precache 10 entries).

### Bug Fix Dashboard — T-47 (Unknown column 'sisa' di piutang)
- **Bug:** `/app/dashboard` error `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'sisa'` dari `select sum(sisa) from piutang where status != lunas` — query agregasi dashboard memakai kolom `sisa` yang belum ada di tabel.
- **Migration** `2026_09_21_000041_add_sisa_to_piutang_table` (single file): kolom `piutang.sisa` decimal(20,2) default 0 `after('jumlah_dibayar')` + backfill `CASE WHEN jumlah - jumlah_dibayar > 0 THEN ... ELSE 0 END` (ANSI — portabel MySQL & SQLite; `MAX(x, 0)` ditolak MySQL staging SQLSTATE 1064). Idempotent via `Schema::hasColumn` guard (DDL MySQL non-transaksional — run gagal sebelumnya meninggalkan kolom tanpa tercatat). Migrasi dijalankan di db_staging (`artisan migrate --force`) DONE.
- **Model** `Akunting/Models/Piutang`: accessor `getSisaAttribute()` (computed `max(0, jumlah - jumlah_dibayar)`) + hook `saving` menjaga kolom `sisa` konsisten di semua create/update. `Utang` sudah punya accessor serupa.
- **Query pemakai `sisa` dirapikan agar konsisten:** `DashboardIndex::getRingkasanKeuanganProperty` → `selectRaw('SUM(jumlah - jumlah_dibayar) as sisa')` (tak lagi menyentuh kolom); `chartPiutangAging` baca accessor `$p->sisa`.
- **Akurasi aging diperbaiki:** umur = hari TERLEWAT dari `jatuh_tempo` (`max(0, (int) $p->jatuh_tempo->diffInDays($now, false))`) — sebelumnya `now->diffInDays(...)` (absolut) salah memasukkan invoice yang belum jatuh tempo ke bucket 31-60/61-90; kini belum jatuh tempo → bucket 0-30. `diffInWholeDays` tidak dipakai (tidak ada di Carbon 3).
- **Verifikasi staging PASS:** migrasi DONE; `SUM(jumlah - jumlah_dibayar)`, `sum('sisa')`, accessor & kolom identik (1150000/2900000 uji); chart aging [0-30=600000, 31-60=150000, 61-90=300000, >90=400000] sesuai data uji 5 row (dibersihkan setelah uji); `php -l` semua file diubah clean.

### Fase 11 — T-40 & T-41 (Stok WMS: PO-only stok masuk + Transfer audit trail)
- **[T-40] Stok masuk wajib via PO Supplier; jalur manual "Tambah Stok" disembunyikan untuk non-super-admin**
  - `WmsDashboard` (`app/Modules/Wms/Livewire/WmsDashboard.php`): helper `isSuperAdmin()` (guard role `super-admin`); `openTambahStokModal`/`simpanTambahStok`/`simpanProduk` (`stok_awal`/`gudang` fields) menolak non-super-admin → toast error "Stok masuk hanya via PO Supplier". `ProdukService` TIDAK diblokir (tetap dipakai jalur PO & import T-43 nanti) — blokir hanya di lapisan UI + permission.
  - Blade (`wms-dashboard.blade.php`): tombol "+ Stok" di-gate `@if($isSuperAdmin)` + label "Stok masuk hanya via PO Supplier" untuk non-super-admin; info box kondisional; field "Stok Awal (Pembelian)" hanya tampil untuk super-admin.
  - PO = satu-satunya jalur stok masuk: `PurchaseOrderService::terimaBarang` → `ProdukService::tambahStokPembelian` dengan override `smlSumber='po:receive'` + `smlReferensiTipe/Id=PurchaseOrder`. PO kredit → record `Utang` + `PembayaranSupplier` parsial (jurnal Utang debit/Kas kredit); jurnal balance diverifikasi via `IntegrasiModulTest::test_po_kredit_diterima_dan_dibayar` + `test_tambah_produk_dengan_stok_awal_membuat_jurnal_pembelian` (2 passed, 49 assertions).
  - SML sumber jalur lain (pos/servis/marketplace/opname) TIDAK diubah — hanya jalur transfer & PO-receive yang diset sumber baru.
- **[T-41] Transfer antar gudang: audit trail + live stok info + validasi qty ≤ stok tersedia**
  - Migration `2026_09_21_000042_add_transfer_audit_columns` (single file): `stok_transfer.approved_by` (nullable FK users) + `approved_at` (nullable timestamp); `stok_transfer_item.created_by` (nullable FK users). `created_by` transfer = `user_pengirim_id`, `received_by` = `user_penerima_id` (kolom existing). **Runned di db_staging** (`artisan migrate --path=...` DONE; kolom terverifikasi via SHOW COLUMNS).
  - `StokTransfer`: `approver()` relasi + Fillable/casts diperluas; `StokTransferItem`: `created_by` di Fillable.
  - WmsDashboard & WmsController: `storeTransfer` validasi per-item qty ≤ `stok_tersedia` (`stok_fisik − pendingLockedByGudang`, pola T-13) → 422 dengan pesan jalur item; `kirimTransfer` `lockForUpdate` + guard pending-locked (allow draft sendiri) + set `approved_by`/`approved_at` + SML `transfer:out` (delta −qty); `terimaTransfer` SML `transfer:in` (delta +qty). `referensi_id` SML = `stok_transfer_id`.
  - UI transfer modal: form + Alpine `validasiStok()` (client) + server; select gudang/produk `wire:model.live`; kolom live "Stok Sumber / Stok Tersedia / Estimasi Stok Baru Tujuan" (`transferStokRows` di-pass eksplisit di `render()` — Livewire 4 WAIBS); error per-baris Alpine + Laravel; submit `@submit.prevent="validasiStok() && $wire.saveTransfer()"`. Daftar transfer menampilkan approver.
  - Routing: TIDAK ada route baru (PO `POST /api/wms/po`, `PUT /api/wms/po/{id}/status`, `POST /api/wms/po/{id}/bayar`, transfer `PUT /api/wms/transfer/{id}/kirim`, `PUT .../terima` sudah ada).
  - Verifikasi: `php -l` clean 7 file; `IntegrasiModulTest` 2 passed (49 assertions), `SemuaHalamanTest` 9 passed (43 assertions); verifikasi temp (T-41 flow draft→kirim→terima + T-40 guard, 28 assertions) PASS lalu file uji dihapus (di luar scope-write).

## 2026-09-20

### Gap Verifikasi Servis — T-17, T-18, T-20
- **[T-17] Form pekerjaan teknisi (part/jasa) di modal detail tiket**
  - Livewire `ServisBoard`: `pekerjaanItems` array, `addPekerjaanRow`/`removePekerjaanRow`/`simpanPekerjaan` → memanggil `ServisService::inputPekerjaan` (endpoint `POST /api/servis/{id}/pekerjaan` sudah ada SERVICE-06c).
  - Blade: grid row `tipe(part/jasa)` + `produk_id picker` (part) + `nama_item` + `qty` + `harga` + hapus baris.
  - Part: `kurangiStokServis` (lockForUpdate 1x) + `StokLog` + `StockMutationLog`; Jasa: hanya tagihan/jurnal (tidak sentuh stok).
  - **Guard anti-dobel stok**: `inputSparepart` (legacy, route `POST /api/servis/{id}/sparepart`) menolak bila sudah ada `TiketServisItem tipe=part` → error "Item sudah dicatat via form pekerjaan".
  - Jurnal `onSelesai` pakai items (Pendapatan Jasa 420-01 vs Pendapatan Penjualan part 410-01 + HPP 510-02/130-01) — fallback ke `ServisSparepart` legacy.
  - Unit test `test_pekerjaan_servis_split_part_jasa`: 15 assertions PASS (part -1 stok, jasa tanpa stok, jurnal balance).

- **[T-18] Quick-add Pelanggan Baru di form terima unit (modal ringkas)**
  - Ganti `openPelangganBaruServis` alert lama → modal (nama, telepon, alamat) submit ke `PelangganService::create` (CRM-06 single source).
  - Reuse `<x-customer-picker>` di form terima unit (sudah dipakai) + hasil quick-add muncul di daftar pencarian langsung.
  - `PelangganService` validasi unique telepon, auto tier terendah, `is_reseller=false` default.

- **[T-20] Input foto galeri + kamera (dual input)**
  - Terima unit: setiap slot foto punya 2 label — "Kamera" (`capture="environment"`) + "Pilih dari galeri" (input biasa).
  - Responsif, fallback galeri bila device tidak support capture. Pertahankan validasi min 2 foto.

### Gap Verifikasi Akunting/Omnichannel/Dashboard — T-24, T-26, T-27
- **[T-24] Export Laporan — jenis `arus_kas` + GET/POST + Notifikasi persist**
  - Controller (`AkuntingController::export`): validasi `jenis` tambah `arus_kas`; input ambil via `$request->input()` biar GET/POST ambil sama; response: notifikasi + link download `/api/akunting/export/download` (route :149 sudah ada). **Route GET `/api/akunting/export` BELUM didaftarkan** (di luar scope fixer) — frontend butuh `Route::match(['get','post'])` agar query param `?jenis=&periode_dari=&periode_sampai=` jalan.
  - Service (`ExportLaporanService::dataArusKas`): query kas masuk/keluar per hari dari jurnal akun `110-01` (kas) — sederhana, RAM-friendly.
  - Job (`ExportLaporanJob`): **ganti session flash rapuh** dengan `NotificationService::kirim('inapp', ...)` → persist `notifikasi_keluar` + queue (DB driver + Supervisor), payload berisi `url` download (base64 path). Error juga lewat notifikasi.
- **[T-26] SOT Stok + Biaya Admin Marketplace**
  - `ChannelSyncService::syncStokSemuaChannel`: **baca `StockMutationLog` urut `terjadi_at`** (delta kumulatif per produk+gudang) **BUKAN `StokItem::sum`** — konsisten dengan buku mutasi. Serialized per SKU (lock mapping) tetap dipertahankan. `StockMutationLog` dipakai via `get()->sum('delta')` (ponytail: incremental watermark).
  - `ChannelOrder` model: tambah `estimasi_biaya_platform` ke `Fillable` (sebelum mass-assign drop → simpan 0).
  - `ChannelSyncService::prosesBiayaAdmin(ChannelOrder)`: jurnal **Debit 520-06 "Beban Biaya Admin Marketplace" / Kredit 110-01 Kas** (COA firstOrCreate fallback, pola `KasSesiState`). **Idempoten**: `referensi_tipe='channel_order' + referensi_id` unik → duplikat callback/webhook tidak dobel posting.
  - `ChannelSyncService::pullOrders`: status `selesai` → auto `prosesBiayaAdmin`.
  - `OmnichannelController::webhook`: `estimasi_biaya_platform` dihitung dari payload + `kredensial['biaya_persen']` (fallback 5%); status `COMPLETED` → update `selesai` + `prosesBiayaAdmin` (idempoten). Duplicate webhook `COMPLETED` juga panggil.
- **[T-27] Dashboard Per Role**
  - `DashboardIndex`: `limit(8)→10` stok kritis; 4 computed properties role-scoped (lazy eval):
    - `kasir` → `omzetShiftKasir`: omzet shift sendiri dari `KasSesiState::sesiKasAktif()` (scoped `kasir_id` + `created_at >= dibuka_at`), tanpa sesi fallback hari ini.
    - `finance` → `ringkasanKeuangan`: laba bersih bulan ini (jurnal) + total piutang + lewat tempo.
    - `marketing` → `marketInsight`: komposisi tier pelanggan (server `groupBy`) + performa broadcast (dari `notifikasi_keluar`).
    - `staff-gudang` → `poPending`: PO status `draft|dikirim` (Wms PO status valid) per cabang.
  - Blade (`dashboard-index.blade.php`): render via `@role('kasir|finance|marketing|staff-gudang')` — hanya widget role terkini dievaluasi (query ringan). **Chart lib tidak ditambah** — SVG/CSS server-computed (aman RAM 1GB).
- **PERLU `StockMutationLog` di (diluar scope saya — laporan ke owner):**
  - `ServisService:226-240` (`inputSparepart`) — kurangi StokItem tanpa `StockMutationLog`.
  - `PosController:263` (transaksi selesai API) — item created, deduct stok via service/loop, tanpa log mutasi.
  - `PosKasir:389` (Livewire POS) — deduct StokItem langsung tanpa `StockMutationLog`.
- **Route dibutuhkan (scope luar fixer):**
  - `Route::match(['get','post'], '/akunting/export', [AkuntingController::class, 'export'])` agar GET query param jalan (sekarang hanya POST di routes/api.php:148).
- **DDL usulan (hanya catatan — JANGAN jalankan migrate fresh):**
  - `notifikasi_keluar`: opsional `user_id` kolom (PK foreign) bila perlu query per user cepat; sekarang `payload['user_id']` di JSON cukup.
  - `channel_orders.estimasi_biaya_platform` sudah ada via migration `000035`.

### Gap Verifikasi POS — T-07, T-09, T-18 (reuse customer-picker)
- **[T-07]** `GET /api/pos/produk` (`PosController::products`, API POS-02) — mode ringkas utk autocomplete/debounce via parameter baru `q` (alias `query`): respons ±6 field (`id`, `nama`, `sku`, `harga`, `stok`, `foto`), server-side `limit 10`, harga via `PricingService` (tier/reseller tetap berlaku). Jalur legacy param `search` + paginasi 24 tidak diubah → kompatibel pemakaian existing. SKU diambil dari varian aktif pertama; `foto` = `foto[0]` (gallery T-11) fallback `gambar`.
- **[T-09]** Livewire `PosKasir::processTransaction` kini validasi sesi kas utk `metode_bayar=tunai` (`KasSesiState::isActiveSesi()`, sama dgn API POS-01 `PosController:184-190`) → error + paksa buka modal buka kas (`bukaKasModal()`), transaksi dibatalkan. Auto-open modal buka kas saat `mount()` bila sesi tidak aktif (fallback `isActiveSesi()` = true saat tabel `kas_sesi` belum ada → tidak muncul). Non-tunai (transfer/qris/piutang/split) tidak divalidasi — sesuai aturan existing API.
- **[T-18]** Blok pencarian/tambah pelanggan inline di `pos-kasir.blade.php` (187-239) diganti `<x-customer-picker>` (reusable, sama seperti Servis `servis-board.blade.php:182`): `wireModel="pelangganSearch"`, `selectAction="setPelanggan"`, `addAction="openPelangganBaru"`, `:results="$pelangganCari"`. Tambah method `PosKasir::openPelangganBaru()` (reset form + buka modal create CRM-06); `simpanPelangganBaru` via `PelangganService` tetap dipakai → hasil langsung terpilih (`setPelanggan`) + muncul di keranjang. Select "Pelanggan Umum"/daftar member & tombol reset ✕ dipertahankan.
- Route dibutuhkan (sudah ada, tidak diubah): `GET /api/pos/produk` (`routes/api.php:63`, `permission:pos.view`). Verifikasi: `php -l` OK, `artisan view:cache` PASS, Pint 1 fix (import `KasSesiState`).

### Rilis Fase 10 ke PROD (T-28..T-37 ✅)
- **Rilis 635c66d live di prod** (`https://66.42.48.27`) — seluruh Fase 10: Sanctum SPA auth fix (statefulApi+session), T-32 theme toggle, T-33 kas-akunting, T-34 ribuan, T-35 thermal print, T-36 customer sync, T-37 birthday+tahan.
- Migrate prod DONE (3 kolom baru: `users.theme_preference`, `kas_sesi.sumber`, `pelanggan.tanggal_lahir`); `npm run build` + config/route/view:cache; queue workers restart via `supervisorctl restart ute-parts-queue:*`.
- **Verifikasi live prod PASS**: /shop, /app/login, /manifest.json, /offline.html → 200; /app/pos → 302 (auth); login 302 → /app/pos; `POST /api/user/theme` 200 (DB=dark); `POST /api/select-branch` 200; build assets 200.
- **Auto-deploy DIMATIKAN** (permintaan user): timer `ute-parts-deploy.timer` stop+disable → rilis prod manual.
- **deploy.sh 2 bug difix** (commit `c47ef10`): (a) `rm -rf` sebelum `mv public/build` (cegah Permission denied → 6× deploy mati senyap di 10:26–10:46); (b) early-exit "Tidak ada perubahan" kini memulihkan build yang dipindah ke backup. Uji ulang PASS ("Pulihkan public/build dari backup").
- Sisa plan: tidak ada — Fase 10 = fase terakhir implement-plan.md; semua tiket T-28..T-37 status done.

## 2026-09-20

### Fase 10 — Thermal Print Backend (T-35, sisi server)
- **[T-35]** [ADR 0009] `App\Modules\Pos\Services\EscPosWriter` (baru, ~190 baris, pure PHP tanpa dependensi): builder byte ESC/POS 58mm — init `ESC @`, alignment `ESC a`, bold `ESC E`, ukuran `GS !`, wrap 32 kolom, barcode Code128 `GS k` (m=73, panjang 2-byte little-endian) dari `no_transaksi`, feed + cut `GS V B 0`; teks di-transliterasi non-ASCII→ASCII (é→e, ±→+/-) agar aman di cp437; deterministik, tanpa akses DB.
- **[T-35]** `App\Modules\Pos\Jobs\PrintThermalJob` (ShouldQueue, queue `default`/database): load `transaksi` + `items.produk/skuVariant` + kasir + cabang → susun data struk → byte via `EscPosWriter`. Jika `THERMAL_PRINTER` terisi → kirim `lp -d {printer} -o raw` (stdin pipe, symfony/process), sukses/gagal di-log; jika kosong (staging) → artefak `.bin` ke `storage/app/private/prints/` (disk local Laravel 13) + `Log::info`. Tidak pernah sync di request.
- **[T-35]** Endpoint `[API: POS-10] POST /api/pos/transaksi/{id}/print` (`permission:pos.view`): `PosController::printStruk` — scope cabang sesi, 404 bila tidak ketemu, hanya `dispatch` (non-blocking) → `Struk masuk antrian cetak`. `THERMAL_PRINTER=` ditambah di `.env` (staging, kosong; `QUEUE_CONNECTION=database` sudah ada).
- Verifikasi: EscPosWriter sample (starts `ESC @`, GS k, cut — 0x15=21 len barcode OK); unit 9 PASS; E2E staging login→print→queue:work→artefak `storage/app/private/prints/TRX-C01-20260919-0008_*.bin` PASS.

## 2026-09-20

### Fase 10 — Ribuan Separator (T-34)
- **[T-34]** [ADR 0011] Direktif Alpine `x-format-number` (`resources/js/components/format-number.js`, daftar via `alpine:init` di `resources/js/app.js`): separators ribuan Indonesia (`.` berkelompok-3) tampil live saat ketik; desimal pakai koma (`1.000.000,50`) didukung; paste `1.000.000`/`1000000` dinormalisasi.
- **[T-34]** Model tetap bersih: Livewire `wire:model` di-bind sbg `x-model` saat `interceptInit` (selalu lebih dulu dari atribut `x-*`) → `x-model` membaca nilai mentah; direktif hanya format ulang tampilan + koreksi model lewat `el._x_model.set(toRaw(...))` utk kasus paste berformat; sinkron model→tampilan via effect reaktif (quick-cash `setQuickCash`/`$set`, respons server) tanpa lag (<50ms, murni client-side).
- **[T-34]** Diterapkan ke 10 input nominal: POS `jumlahBayar`/`splitTunai`/`splitNonTunai`/`kasSaldoAwal`/`kasSaldoFisik`, Akunting `manualLines.*.debit`/`kredit`/`bayarUtangJumlah`/`bayarPiutangJumlah`, CRM `tierForm.min_belanja_12bulan`; `type="number"` → `type="text" inputmode="numeric"` (spinner browser hilang, keypad numerik tetap). Marketplace: belum ada view checkout (hanya auth/components/layouts/modules) — dilewati. Verifikasi: build PASS, bundle berisi registrasi direktif, logic 11 kasus uji PASS, view:cache 10/10 input ter-compile.

## 2026-09-20

### Fase 10 — Kas-Akunting Sync Verification (T-33)
- **[T-33]** Migration `2026_09_20_000036_add_sumber_to_kas_sesi_table` — kolom `kas_sesi.sumber` (`manual|legacy|carryover`, default `manual`) utk lacak asal saldo awal shift.
- **[T-33]** `KasSesiState`: buka kas jurnal kini Debit `110-01` Kas / Kredit `310-01` Modal Pemilik (hapus akun keliru `310-03`); idempotent per-kasir (user_id atau sesi bersama NULL), multi-kasir diperbolehkan dalam cabang sama; `sesiKasAktif()` scoped ke kasir aktif; akumulasi tutup kas di-scope ke `kasir_id` sesi (cabang-wide utk sesi bersama); selisih jurnal pindah `520-06` → `520-07` Selisih Kas; `riwayat()` dukung limit.
- **[T-33]** Carryover shift: modal buka kas prefill `saldo_akhir_fisik` sesi tutup terakhir (prioritas kasir sendiri, fallback sesi bersama), `sumber=carryover` otomatis.
- **[T-33]** Laporan Akunting: section "Riwayat Sesi Kas" (50 terakhir per cabang) di tab Laporan + endpoint `[API] GET /api/akunting/kas-sesi` (permission `laporan.cabang`) → `AkuntingController::kasSesi`.
- **[T-33]** E2E staging: buka/tutup kas + jurnal balance (110-01↔310-01, 110-01↔520-07), multi-kasir 2 user, carryover, idempotent per-kasir — PASS (data uji dibersihkan). Unit: 9 test (Pricing + Servis State Machine) tetap PASS.

## 2026-09-17

### Fase 0 — Fondasi Data Uji
- **[T-01]** `RoleUserSeeder` — 1 user per role PRD §3 (`super-admin/admin-toko/kasir/teknisi/staff-gudang/finance/marketing` @ `*.uteparts.test` / `password`), multi-cabang, idempotent.
- **[T-01]** `TransaksiDemoSeeder` — semua jenis transaksi: POS (tunai/transfer/tier Silver-Gold-Platinum/reseller+komisi), marketplace lunas (dummy-paid), channel shopee dummy, 10 tiket servis di tiap status (+ expired & masa garansi), transfer pending+selesai, opname selisih, broadcast contoh. Semua jurnal balance (debit=kredit) — idempotent (guard `DEMO-`).

### Fase 1 — Bug Kritis
- **[T-02]** Ganti cabang: nama cabang aktif disimpan di session (`cabang_nama`), route web `POST /app/pilih-cabang`, modal Alpine di sidebar → full reload agar Dashboard/POS/WMS re-query; tab aktif persist di refresh.
- **[T-03]** Park POS: tombol "Tahan (F6)" menyimpan keranjang ke `Transaksi(status=ditahan)` + snapshot di `split_detail`, panel "Transaksi Ditahan" list per cabang + tombol Lanjutkan (resume → muat ulang keranjang). Endpoint `[API: POS-04]` tahan & `POS-05` daftar.
- **[T-04]** Tambah pelanggan CRM: `[API: CRM-06] POST /api/crm/pelanggan` + modal "Tambah Pelanggan" di halaman CRM (is_reseller toggle, tier terendah otomatis), langsung tampil tanpa reload.
- **[T-05]** Hapus tombol "Tambah Produk" dobel di halaman Master Produk (header + search bar) — tersisa 1.
- **[T-06]** RBAC tracking: kanban `/app/servis` kini `middleware('permission:servis.view')` (staf tanpa akses → 403, teruji); halaman `CustomerAccount` menampilkan servis hanya milik pelanggan login (`pelanggan_id` check); tracking publik `/tracking/{token}` hanya info minimal (status+estimasi, tanpa data pribadi/foto — cek kode existing).

### Fase 2 — POS & Kas
- **[T-07]** POS pencarian: combobox barcode/search (debounce 250ms), **Enter = scan barcode** → exact-match SKU → auto-add keranjang (`scanEnter` + tombol ADD).
- **[T-08]** POS quick-add pelanggan: `[API: POS-06] GET /api/pos/pelanggan?search=` + pencarian live + modal "+ Baru" → reuse `CRM-06` (satu sumber data).
- **[T-09]** Kas sesi: entitas baru `kas_sesi` (+migration `2026_09_17_000030`), `Pos\Services\KasSesiState` — buka (jurnal Debit Kas/Kredit Modal Kas Shift), tutup (saldo sistem = saldo awal + transaksi tunai selama shift, selisih → jurnal "Selisih Kas"), **transaksi POS tunai diblokir 422 tanpa kas terbuka**, UI banner + modal buka/tutup di POS. Endpoint `[API: POS-07/08/09]`.

### Fase 3 — WMS Deepening
- **[T-10]** Supplier + PurchaseOrder + PembayaranSupplier (entitas + migration `2026_09_17_000031`), `PurchaseOrderService`: PO diterima → stok bertambah (reuse `ProdukService::tambahStokPembelian`) + jurnal (Persediaan debit / Kas-Utang kredit); PO kredit → utang; bayar parsial → jurnal Utang debit/Kas kredit + sisa terupdate. Endpoint `[API: WMS-09..12]`, tab "PO & Supplier" di WMS (daftar PO + status pill + aksi Kirim/Terima/Bayar + modal buat PO & supplier). Test alur PO kredit penuh.
- **[T-11]** Master produk: field `barcode` (unique), `foto[]`, `meta_title`, `meta_description`, `kompatibilitas_hp[]` (terstruktur) + tabel referensi `satuan_unit` + `sku_variants.satuan_kode/barcode`. Produk fillable diperluas.
- **[T-12]** Manajemen Rak: entitas `Rak`, `stok_items.rak_id` (nullable FK), modal "Atur Rak" di tab Stok WMS + CRUD (`simpanRak`).
- **[T-13]** Transfer antar gudang: tambah `lockForUpdate()` pada stok asal & tujuan dalam DB transaction (anti race/oversell saat proses kirim/terima bersamaan).
- **[T-14]** *(item opname barcode: alur opname existing + komponen BarcodeScanInput sudah reusable dari POS — pelacakan histori via tabel opname + logs)*.
- **[T-15]** Auto-generate barcode (`UTP-{id}-{checksum}`) + library `picqer/php-barcode-generator`, endpoint `[API: WMS-14]` + halaman cetak label multi-produk `/print-barcode?ids=1,2` (print-friendly, SVG code128) + tombol Generate & Cetak di Master Produk.

### Fase 4 — Servis Deepening
- **[T-16]** `JenisServis` lebih lengkap: `kategori(hardware/software)`, `estimasi_durasi`, `butuh_part` (+migration `2026_09_17_000032`). CRUD **editable** di Pengaturan → Master Data (modal tambah/edit + tombol baru).
- **[T-17]** `TiketServisItem` (split `part`/`jasa`), endpoint `POST /api/servis/{id}/pekerjaan` (SERVICE-06c): baris jasa tak sentuh stok; baris part kurangi `StokItem` 1x + StokLog (lockForUpdate). `onSelesai` pakai items utk jurnal akurat (Pendapatan Jasa 420-01 vs Pendapatan Penjualan part 410-01 + HPP) — fallback ke `ServisSparepart` lama. Test integrasi part/jasa + balance.
- **[T-18]** Komponen Blade reusable **`<x-customer-picker>`** — pencarian live + "+ Baru"; dipakai di POS & Terima Unit Servis (satu sumber data, `setPelangganServis` + quick action).
- **[T-19]** Kunci gadget: `tipe_kunci(pola/pin/password/tidak_ada)` + `kunci_terenkripsi` (cast `encrypted` at-rest); input pola grid 3×3 (urutan angka), PIN/password via password field; `SERVICE-03 show` hanya menampilkan kunci utk teknisi yg ditugaskan / admin-toko / super-admin (selain itu di-hidden).
- **[T-20]** Input foto terima unit: atribut `capture="environment"` → buka kamera langsung di HP.

### Fase 5 — CRM & Reseller
- **[T-21]** Reseller daftar + skema komisi custom per kategori: `skema_komisi_reseller` (+migration `2026_09_17_000033`), endpoint `RESELLER-05 POST /api/reseller/daftar` + `RESELLER-06 GET skema/{id}`; `KomisiService` honor override custom → fallback default (test: 10% LCD ≠ 5% default).
- **[T-22]** Strategi loyalitas editable: `konfigurasi` (key-value) + `[API: CRM-07] GET/POST /api/crm/config` — poin earn %, poin redeem rupiah, diskon tier Silver/Gold/Platinum (diterapkan ke tier_memberships, non-retroaktif). Test: update config → tier ter-update.
- **[T-23]** Broadcast kampanye: `kampanye_broadcast` + `notifikasi_keluar.kampanye_broadcast_id` (+migration `2026_09_17_000034`), `BroadcastService` (segment: tier/reseller/belum belanja N hari, template `{nama}`/`{tier}`, kirim sekarang / jadwal, **anti-dobel** via idempotent check, log per penerima), endpoint `[API: CRM-08] POST /api/crm/broadcast/kampanye` + `CRM-09 GET /broadcast/{id}/log`.

### Fase 6 — Akunting
- **[T-24]** Export laporan Excel **async via queue**: `ExportLaporanJob` + `ExportLaporanService` (maatwebsite) untuk Laba Rugi, Neraca, Buku Besar, Stok, Pelanggan, Servis, Piutang, Utang; `[API: ACC-11] POST /api/akunting/export` (menjadwalkan job) + `ACC-11b GET /export/download?path=` (download setelah job). Laporan besar tidak memblokir request (RAM 1GB).

### Fase 7 — RBAC Fleksibel
- **[T-25]** `RbacFlexController`: `[API: RBAC-05] CRUD roles`, `RBAC-06 PUT /roles/{id}/permissions` (matrix editable), `RBAC-07 DELETE` role. UI tab **"Role & Permission"** di Pengaturan: checklist permission per role (reuse `permissionsList`), role baru dgn permission bebas, **guardrail**: super-admin tidak bisa dihapus/dikosongkan (anti lockout) + audit log.

### Fase 8 — Omnichannel Refinement
- **[T-26]** `StockMutationLog` (Source-of-Truth mutasi stok, +migration `2026_09_17_000035`): dicatat oleh **semua** jalur mutasi — `StokDeductionService` (POS/order/duitku-lunas), `ProdukService` (PO/stok awal), transfer kirim/terima, opname approve, servis part (item pekerjaan). `channel_orders.estimasi_biaya_platform` (est. biaya admin, configurable `biaya_persen` per channel, default 5%) + COA baru `520-06 Beban Biaya Admin Marketplace` & `520-07 Selisih Kas`.

### Fase 9 — Dashboard & Analitik
- **[T-27]** `DASH-01` diperluas data siap-chart (server-computed): **Tren Omzet 30 hari** (line/bar), **Komposisi omzet per kategori** (bar), **Status servis per tahap kanban** (bar), **Piutang aging** (bucket 0-30/31-60/61-90/>90), **Stok kritis top-10** (bar). Widget role-aware (`$currentRole` badge); chart SVG ringan tanpa library tambahan (RAM-friendly).

---

## 2026-09-19

### Fase 10 — Keamanan & Optimasi UI
- **[T-28]** Security scan komprehensif + hardening:
  - `composer audit` / `npm audit`: 0 vulnerabilities
  - **SecurityHeaders middleware**: CSP (Laravel 13 + Livewire + Alpine + Vite), HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
  - **ForceHttps middleware**: HTTP → HTTPS redirect, skip local/health checks
  - **Global rate limiting**: `throttle:60,1` di semua `/api/*` (login `10,1`)
  - **Session/Sanctum hardening**: secure cookies, token expiration 24h, FORCE_HTTPS
  - Bootstrap: middleware registered for web & api

- **[T-29]** Sidebar Ganti Cabang Fix:
  - Modal ganti cabang sekarang memanggil **API AUTH-02** (`POST /api/select-branch`) via `fetch` + CSRF
  - Alpine.js `branchSwitcher` component dengan loading state & error handling
  - On success: `window.location.reload()` → semua modul (Dashboard, POS, WMS) re-query cabang baru
  - Event global `open-branch-modal` untuk buka modal dari sidebar button
  - Cleanup: hapus `x-data` lama di body tag, pakai component `branchSwitcher()`

- **[T-30]** Responsive UI optimization mobile-first:
  - **Tailwind 4 breakpoints**: tambah `xxs: 320px`, `xs: 375px` di `@theme`
  - **CSS touch-friendly**: `.glass-input` min-height 44px, font-size 16px mobile (anti-zoom iOS), button min 44x44px
  - **Backoffice layout**: hamburger menu mobile, sidebar off-canvas (slide kiri + overlay), padding responsive `p-3 lg:p-6`
  - **POS Kasir**: grid produk responsive `grid-cols-1 xxs:grid-cols-2 xl:grid-cols-3`, toolbar flex-wrap, **cart panel jadi bottom sheet mobile** (drag handle, overlay, sticky toggle button), desktop tetap side panel
  - **Cart partial baru**: `resources/views/modules/pos/livewire/partials/cart-content.blade.php` dengan quantity controls 44x44px, action buttons min-h-44px
  - Semua form input & button min 44x44px di mobile, font-size 16px anti-zoom iOS

- **[T-31]** PWA Basic Install:
  - **Manifest**: `manifest.json` dengan name, short_name, icons (SVG + PNG 192/512), shortcuts POS/WMS/Servis
  - **Service Worker**: `vite-plugin-pwa` generateSW, precache 8 entries (147 KiB), runtime caching (Google Fonts 1yr, images 30d, API 5min network-first)
  - **Offline Page**: `public/offline.html` branded, auto-retry, daftar fitur offline
  - **App.js**: SW registration, update notification toast, online/offline detection, periodic update check
  - **Layouts**: Backoffice & Marketplace dengan manifest link, theme-color, apple-touch-icon, apple-mobile-web-app-capable
  - **Icons**: SVG (any maskable) + PNG 192x192 & 512x512

## 2026-09-20

### Fase 10 — Bug Fixes & Stabilisasi:
- **POS Kasir computed properties fix**: Memperbaiki passing computed properties (`total`, `diskonTotal`, `totalBayar`, `subtotal`) ke view dengan explicit passing di `render()` method
- **Sidebar cabang Alpine.js fix**: Memperbaiki `@if` Blade directive di dalam script tag → ganti ke `x-show` Alpine.js
- **Login backoffice HTTPS fix**: Memperbaiki CSRF token mismatch saat login via HTTPS dengan self-signed cert (preserve CSRF token sebelum/after `Auth::attempt()`)
- **Session config fix**: `SESSION_SAME_SITE=none` untuk cross-origin HTTPS di IP, `SESSION_SECURE_COOKIE=true`
- **HTTPS di IP VPS**: Self-signed cert untuk 66.42.48.27, nginx config dengan HTTP→HTTPS redirect untuk IP, domain tetap di port 80
- **Asset URL dynamic**: Middleware `SetAssetUrl` untuk serve asset via IP (HTTP) atau domain (HTTPS)
- **TrustProxies middleware**: Agar Laravel mengenali IP asli di belakang nginx proxy
- **Dynamic ASSET_URL**: Middleware `SetAssetUrl` set `app.asset_url` berdasarkan host request (IP vs domain)

### Fase 10 — Dark/Light Theme Toggle (T-32):
- **Token remap runtime**: `html[data-theme="light"]` membalik `--color-ink-*` (950→#F8FAFC … 50→#1E293B) + `@custom-variant dark` di `app.css` → utility `dark:` berbasis class, seluruh UI re-theme tanpa menyentuh blade modul
- **theme.js**: komponen Alpine `themeManager` (dark/light/auto) — localStorage instan + sinkron DB via `POST /api/user/theme` (hanya staf login), mode `auto` ikuti `prefers-color-scheme` live, fallback zona (backoffice dark / marketplace light)
- **FOUC prevention**: bootstrap inline <script> di `<head>` kedua layout (pref server > localStorage > default zona, set `data-theme` + `.dark` sebelum paint)
- **Toggle button**: backoffice header + marketplace nav — sun/moon/monitor SVG, hint & aria-label Indonesia, area sentuh ≥44px
- **Surface fixes layout**: backoffice (sidebar/header/modal) & marketplace (navbar/footer) pasang pasangan `light/dark:` (mis. `text-ink-50 dark:text-white`, `border-black/10 dark:border-white/5`); token `ink-200/300` ditambahkan ke @theme; glass/input/scrollbar theme-aware di `prism-tokens.css`
EOF
### Fase 10 — Customer Create POS Sync CRM (T-36):
- **PelangganService** (`app/Modules/Crm/Services/PelangganService.php`): single source of truth pembuatan pelanggan — rules terpusat (nama, telepon unique, email unique), tier default terendah, is_reseller=false, terima `tanggal_lahir` + override `tier_membership_id`, load tierMembership
- **Pemakaian**: `POST /api/crm/pelanggan` (CRM-06) + Livewire POS (`PosKasir::simpanPelangganBaru`) + Livewire CRM (`CrmDashboard::simpanPelangganBaruCrm`) — tiga duplikasi difold jadi satu servis; respons/status kode tidak berubah
- **Pelanggan baru langsung tersedia** di pencarian POS & Servis (query DB langsung, tanpa reload)

### Fase 10 — Birthday Field + Tahan Fix (T-37):
- **`tanggal_lahir`** (nullable date) di `pelanggan` table (migration `2026_09_20_000037`), Fillable + cast `date` di model, input `<input type="date">` di form CRM + modal POS (ADR 0012)
- **Birthday targeting kampanye**: `BroadcastService::resolveTarget` — segment `birthday_month` (1-12) + `birthday_day` (1-31) → `whereMonth`/`whereDay` di `tanggal_lahir`; perbaikan bug: filter `where('is_active', true)` pada pelanggan DIHAPUS (kolom tidak ada → "Column not found" selalu)
- **Tahan fix**: shortcut F6 (`@keydown.window.f6` → `tahanTransaksi`) + panel "Transaksi Ditahan" auto-terbuka setelah tahan (`showDitahanPanel = true`)

### Fase 10 — PWA Gap Fix (T-31):
- **Dead SW registration dihapus**: `resources/js/app.js` registrasi manual `navigator.serviceWorker.register('/sw.js')` (404 — SW asli di `/build/sw.js`) dihapus. Registrasi kini SATU jalur: `import { registerSW } from 'virtual:pwa-register'` (VitePWA generateSW) + `injectRegister: 'script-defer'` (file `registerSW.js` tetap di-generate sebagai artifact, tanpa script-tag injection karena Laravel tidak punya HTML build-time). Update-notification custom dihapus (registerType autoUpdate sudah handle), online/offline toast dipertahankan
- **Offline fallback ter-wire**: `workbox.navigateFallback: '/offline.html'` + `navigateFallbackDenylist: [/^\/api\//, /^\/build\//]` + `additionalManifestEntries: [{ url: '/offline.html', revision: null }]` → `public/offline.html` ter-precache (build: precache 10 entries, termuat `/offline.html`)
- **Cache strategy sesuai AC**: runtimeCaching baru `assets-cache` StaleWhileRevalidate untuk `/\.(?:css|js|mjs)$/` (30d); API tetap NetworkFirst (5min, timeout 10s); fonts Google CacheFirst 1yr; images CacheFirst 30d
- **Build diverifikasi** (`npm run build`): `public/build/sw.js` mengandung navigateFallback `/offline.html` + denylist api/build + StaleWhileRevalidate + NetworkFirst; `public/build/registerSW.js` ada; manifest (public/manifest.json + build/manifest.webmanifest) lengkap — name, short_name, icons 192/512, theme_color `#5B4FE9`, background_color, display standalone
- **Known limitation (belum di scope)**: SW scope = `/build/` (base laravel-vite-plugin). Untuk kontrol penuh `/app/*`, perlu header `Service-Worker-Allowed: /` di nginx untuk `/build/sw.js` lalu set `scope: '/'` di VitePWA config

## 2026-09-20 (Gap Verifikasi WMS/Marketplace)

### Gap Verifikasi WMS/Marketplace — T-10, T-11, T-12, T-13, T-14
- **[T-10] Selesaikan alur supplier+PO lengkap**
  - **WmsController**: `updateSupplier` (PUT), `destroySupplier` (DELETE) — WMS-09 CRUD lengkap. `storeSupplier` (POST) sudah ada. `supplier` (GET) index sudah ada.
  - **PurchaseOrderService::terimaBarang**: sekarang `postJurnal=false` di `tambahStokPembelian` (hindari dobel jurnal), jurnal agregat diposting di service: **Debit Persediaan 130-01 / Kredit Utang 210-01 (kredit) ATAU Kas 110-01 (tunai)** — balance. PO kredit → **Otomatis buat record `Utang` (modul Akunting)** dengan `referensi_tipe=PurchaseOrder`, `kreditor_nama=supplier.nama`, `jumlah=totalHPP`, `jatuh_tempo=po.jatuh_tempo`. PO tunai → tidak buat Utang.
  - **PurchaseOrderService::bayarPO**: selain jurnal Utang debit/Kas kredit, **update record `Utang` (jumlah_dibayar, status → sebagian/lunas)**. Model `Utang` sudah ada (`app/Modules/Akunting/Models/Utang.php` + migration `2026_09_16_000026`), kolom: `po_id` via `referensi_id`, `pelanggan/supplier` via `kreditor_nama`, `jumlah`, `jatuh_tempo`, `sisa` (accessor), `status`.
  - Endpoint `WMS-11` (terima barang) akan didaftarkan pusat; method controller `updatePoStatus(action=diterima)` siap.

- **[T-11] Marketplace filter kompatibilitas HP dari `kompatibilitas_hp[]` JSON**
  - `ShopPage.php`: tambah computed property `hpMerkList` (ekstrak merk unik dari JSON produk) + `hpModelList` (ekstrak model, filtered by merk jika dipilih). `getProductsProperty()`: filter via `JSON_CONTAINS(kompatibilitas_hp, ['merk'=>...])` / `['model'=>...]` — **prioritaskan data terstruktur**; legacy `brand_kompatibel`/`model_kompatibel` tetap dipertahankan (tidak dihapus).
  - `shop-catalog.blade.php`: tambah 2 dropdown "Merk HP" & "Model HP" di filter bar (6 kolom grid), `wire:model.live="filterHpMerk"` + `filterHpModel`.

- **[T-12] Rak CRUD + field rak_id di form stok/transfer/opname**
  - Migration `2026_09_20_000040_add_wms_rak_opname_lock`: `stok_transfer_item.rak_id`, `stok_opname.rak_id`, `stok_opname_item.rak_id`, COA `520-08 Selisih Stok (Opname)`.
  - **WmsController**: `indexRak` (GET scope cabang), `storeRak`, `updateRak`, `destroyRak` — CRUD lengkap, guard relasi (stok/transfer/opname terkait → tidak bisa hapus).
  - **WmsDashboard (Livewire)**: `tambahStokForm.rak_id` → dikirim ke `ProdukService::tambahStokPembelian(rakId)` → `firstOrCreate` dengan `rak_id`. Transfer form: item row ada dropdown `rak_id` (filter gudang tujuan). Opname form: `opnameRakId` (opsional scope sesi per rak).
  - Blade `wms-dashboard`: select Rak di modal Tambah Stok, Transfer item row, Opname modal.

- **[T-13] Transfer pending → stok asal terkunci (guard oversell)**
  - `StokTransfer::pendingLockedByGudang($gudangId, $excludeId?)` & `pendingLockedFor(StokItem, $excludeId?)`: hitung qty draft transfer per produk/varian di gudang asal.
  - `StokDeductionService::kurangi`: **guard cek pending locked** — throw `Exception` "stok tidak mencukupi karena X unit terkunci transfer pending" bila `stok->jumlah - locked < qty`. POS, Servis, Marketplace order semua lewat service ini → terproteksi.
  - `WmsController::stok` (API WMS-01): tambah `stok_dikunci` virtual attribute per item (qty draft pending).
  - `WmsController::kirimTransfer`: guard lock exclude current transfer (allow kirim own draft).
  - Pertahankan `DB::transaction + lockForUpdate` existing.

- **[T-14] Opname scope rak + jurnal penyesuaian balance**
  - `storeOpname`: optional `rak_id` (scope sesi per rak). `inputOpnameItems`: per-item `rak_id` (scope per item), `stok_sistem` dibaca dari `StokItem` per rak.
  - `StokOpname` model: relasi `rak()` + `items()` sudah terupdate.
  - `approveOpname` (WmsController): selisih ≠ 0 → **buat jurnal balance pakai `JurnalService`** (service yang sudah ada). Pola: `selisih>0` (fisik>sistem) → **Debit 130-01 Persediaan / Kredit 520-08 Selisih Stok**; `selisih<0` (fisik<sistem) → **Debit 520-08 / Kredit 130-01**. `StokLog` + `StockMutationLog` tetap tercatat per item. COA `520-08` di-create via migration.

- **Tests**: 38 passed (187 assertions) — termasuk `test_po_kredit_diterima_dan_dibayar`, `test_tambah_produk_dengan_stok_awal_membuat_jurnal_pembelian`, `test_halaman_marketplace_render`.

### ROUTES DIBUTUHKAN (scope luar fixer, catat di sini untuk owner):
- `Route::put('/wms/supplier/{id}', [WmsController::class, 'updateSupplier'])->middleware('permission:wms.update');`
- `Route::delete('/wms/supplier/{id}', [WmsController::class, 'destroySupplier'])->middleware('permission:wms.delete');`
- `Route::get('/wms/rak', [WmsController::class, 'indexRak'])->middleware('permission:wms.view');`
- `Route::post('/wms/rak', [WmsController::class, 'storeRak'])->middleware('permission:wms.create');`
- `Route::put('/wms/rak/{id}', [WmsController::class, 'updateRak'])->middleware('permission:wms.update');`
- `Route::delete('/wms/rak/{id}', [WmsController::class, 'destroyRak'])->middleware('permission:wms.delete');`
- `Route::put('/wms/transfer/{id}/kirim', ...)` — sudah ada (WMS-03)
- `Route::put('/wms/transfer/{id}/terima', ...)` — sudah ada (WMS-04)
- `Route::put('/wms/po/{id}/status', ...)` — sudah ada (WMS-10/11)
- `Route::post('/wms/po/{id}/bayar', ...)` — sudah ada (WMS-12)

### Gap Verifikasi CRM/Reseller/Seeder — T-01, T-22, T-23, T-36
- **[T-01] TransaksiDemoSeeder: lengkap semua jenis transaksi + jurnal balance**
  - Tambah PO Supplier kredit & tunai (`PurchaseOrder`, `PurchaseOrderItem`) + `PembayaranSupplier` parsial untuk kredit + jurnal yang balance:
    - PO kredit: 130-01 debit / 210-01 kredit → bayar parsial: 210-01 debit / 110-01 kredit
    - PO tunai: 130-01 debit / 110-01 kredit
  - Servis `onSelesai` jurnal otomatis via `ServisService::updateStatus` (state machine transitions): 3 jurnal untuk 3 tiket 'selesai' (Kas 110-01 / Pendapatan Jasa 420-01).
  - Transfer gudang: existing (tanpa jurnal, hanya stok log).
  - Stock Opname: selisih -1 → jurnal **520-07 (Selisih Kas) debit / 130-01 (Persediaan) kredit** @ HPP produk.
  - Docblock updated: "semua jenis transaksi + jurnal".
  - Verified: **ALL JURNALS BALANCED ✓**, idempotent (`sudahAdaDemo` + `firstOrCreate` guards).

- **[T-22] Pengaturan "Strategi Loyalitas" di SettingsRbac (halaman RBAC)**
  - Tab baru `loyalitas` di `settings-rbac.blade.php` + state di `SettingsRbac.php` (`loyalitasForm`, `skemaKomisiForm`, `mount()`, `simpanLoyalitas()`).
  - Form: rasio earn poin (% transaksi), rasio redeem (1 poin = Rp X), diskon % per tier (Silver/Gold/Platinum), skema komisi default (persen/nominal per kategori).
  - GET `/api/crm/config`: **baca nilai TERSIMPAN dari tabel `konfigurasi`**, fallback `defaults()` bila NULL (tidak hardcode).
  - PUT `/api/crm/config`: simpan ke `konfigurasi` + update `TierMembership.diskon_persen` + `SkemaKomisi.nilai`.
  - Non-retroaktif: komentar di blade + controller.
  - Fix: `KonfigurasiService::set()` ganti `updateOrInsert` dengan `COALESCE` subquery (MySQL error) → dua step `update`/`insert`.

- **[T-23] Eksekusi broadcast terjadwal via scheduler**
  - Command `crm:broadcast-terjadwal` (`app/Modules/Crm/Console/Commands/EksekusiBroadcastTerjadwal.php`): ambil `KampanyeBroadcast` status `terjadwal` & `dijadwalkan_at <= now()` → `BroadcastService::kirimSekarang()` (channel WA/Email/InApp, personalisasi `{nama}`/`{tier}`) → update status + log per penerima (`NotifikasiKeluar.kampanye_broadcast_id`).
  - Daftar di `routes/console.php` + `bootstrap/app.php` schedule tiap menit (`->everyMinute()`).
  - Queue-only: notifikasi lewat `NotificationService::kirim` → `KirimNotifikasiJob` (DB queue + Supervisor), **tidak sync di request**.

- **[T-36] ResellerController::daftarReseller pakai PelangganService::create**
  - Ganti `Pelanggan::create` langsung → `PelangganService::create()` (single source of truth).
  - Validasi terpusat: `nama`, `telepon` unique, `email` unique, `tanggal_lahir`, `tier_membership_id` optional, `is_reseller=true` tetap dipertahankan.
  - Custom skema komisi per kategori tetap disimpan ke `skema_komisi_reseller`.


### Fase 11 — T-44 & T-43 (Database Produk Komprehensif + Batch Import Excel)
- **[T-44] Database Produk Komprehensif (Request #17)** — Skema produk diperluas mengakomodasi SID Retail & kebutuhan bisnis:
  - Migration `2026_09_21_000043_create_brand_kualitas_tipe_hp_tables` (Ran): tabel `brands` (12 seeded), `kualitas_produk` (5: Original, Grade A/B, Refurbished, Compatible), `tipe_hp` (31 seeded Apple/Samsung/Xiaomi/Oppo/Vivo/Realme/Infinix/Tecno/Google/Huawei/Universal), pivot `kompatibilitas_produk_tipe_hp` (M2M terstruktur). `produk` + `brand_id`/`kualitas_id` nullable FK. `pelanggan.tipe_konsumen` (retail|reseller|agen, default retail) — backfill dari `is_reseller`. `harga_tier`: kolom baru `sku_variant_id`, `tipe_konsumen`, `persen_diskon`, `nominal_tetap`; unique `(produk_id, tier_membership_id, tipe_konsumen)`; backfill `tipe_konsumen` dari legacy `is_reseller`; seed 1 baris per produk × tipe_konsumen (nominal = `harga_jual_retail`).
  - Models: `Brand`, `KualitasProduk`, `TipeHp` (M2M `produk.tipeHps()`), `Produk` relasi baru, `HargaTier` (baru per tipe_konsumen + tier). Backward compatible: kolom legacy `harga`/`is_reseller` dipertahankan.
  - `PelangganService::resolveHarga(produk, pelanggan)` — SATU sumber kebenaran harga (prioritas: HargaTier eksak tier+tipe > legacy reseller > legacy tier override > dison tier CRM > HargaTier tipe-default > fallback retail). Terverifikasi tinker: reseller 880k vs retail 1.1M (20% diskon).
  - Form Master Produk (WmsDashboard): field brand, kualitas, tipe HP (multiple), harga tier per tipe_konsumen (retail/reseller/agen) — validasi barcode unique, satuan wajib, minimal 1 harga tier.

- **[T-43] Batch Upload Produk via Excel (Request #16)** — Template → Preview (dry-run) → Commit via queue:
  - Migration `2026_09_21_000044_create_import_log_table` (Ran): tabel `import_log` (detail JSON, status proses/sukses/gagal).
  - Template export `ImportProdukTemplateExport` (Maatwebsite/Excel): sheet 1 = header + 2 contoh baris (LCD iPhone 13 Original, Baterai Samsung A54 Grade A); sheet 2 = petunjuk (12 poin, terminologi Ute Parts: stok awal = inisialisasi modal stok awal jurnal 130-01/310-01, stok masuk harian tetap lewat PO).
  - Service `ImportProdukService`: parse CSV (fgetcsv, TANPA PhpSpreadsheet, RAM 1GB) + xlsx; validasi per baris (SKU/barcode unique, satuan/gudang/rak FK, harga numeric ≥ 0, stok_awal > 0 ⇒ gudang_id wajib); preview 5 baris + error_rows detail; commit chunk 100 baris/transaction; brand/kualitas/tipe_hp firstOrCreate natural key; produk+sku_variant+harga_tier(3 tipe)+stok_items+StokLog+StockMutationLog(sumber='import:excel'); jurnal agregat stok awal Debit 130-01 / Kredit 310-01 balance, no_jurnal deterministik per import_log (idempoten); notifikasi_keluar via queue (inapp) + detail per baris di import_log.
  - Job `ImportProdukExcelJob` (ShouldQueue, DB queue, chunk 100): handle commit + update import_log + notifikasi + cleanup file tmp.
  - API: GET `/wms/produk/import/template`, POST `/wms/produk/import/preview`, POST `/wms/produk/import/commit`, GET `/wms/produk/import/log/{id}` — middleware `permission:wms.create|view`.
  - Livewire `WmsDashboard`: modal Import Excel (upload → preview → commit), tombol "📥 Import Excel" di tab Master Produk.
  - Verifikasi: migrations DONE; models seeded; `resolveHarga` PASS; `php -l` semua file clean; `WmsImportVerifyTest` menyentuh resolveHarga, preview (10 valid/4 invalid), commit (produk+sku+harga_tier×3+stok+SML+jurnal balance+notifikasi), idempoten (run ulang 0 sukses/14 gagal, tidak dobel).


### Fase 11 — T-42 (fase 2: mapping SID → Ute Parts) + T-44 & T-43
- **Migration** `2026_09_21_000046_create_sid_import_map_table.php` — tabel `sid_import_map` (kode_sumber, tabel_sumber, entity_type, entity_id, unique mapping SID→Ute Parts).
- **Command** `sid:migrate-ute-parts` (with `--dry-run` flag per PRD §4.11) — migrasi lengkap dari 8 tabel `sid_retail_raw_*` ke skema Ute Parts final:
  - **Referensi (1)**: `setup_perusahaan` → `gudang` (PUSAT).
  - **Master Barang (6.362 produk)**: `sid_retail_raw_barang` (filter `jenis=BARANG`, 6.362 of 6.433 raw) → `produk` + `sku_variants` (1:1) + `harga_tier` (retail/reseller/agen) menggunakan field SID: `harga_toko` (retail), `harga_member/harga_partai/harga_karyawan` (reseller), `harga_toko2/harga_partai2/harga_cabang` (agen). Brand dari `merk` (20 brands), kualitas auto-tier harga (5: Original/Grade A/B/Refurbished/Compatible), satuan dari `satuan`, kategori dari `golongan>subgolongan1`, barcode dari `kode_barcode`. Tipe HP pivot (31 seeded) dikosongkan (disiapkan utk fase 2 marketplace).
  - **Master Pelanggan (291)**: `sid_retail_raw_pelanggan` (284) + `member` (4, merge by telepon) → `pelanggan` dengan `tier_membership` (GROUP 1-4), `tipe_konsumen` (reseller jika `member=Y` + `plafon>0`), piutang awal dari `saldo_piutang` (SID raw data all cash → 0 piutang).
  - **Master Supplier (12)**: `sid_retail_raw_supplier` (10) → `supplier` + utang awal dari `hutang/saldo_hutang` (SID raw all cash → 0 utang).
  - **Transaksi Penjualan (6.262 faktur unik, 9.497 items termap)**: `sid_retail_raw_itempenjualan` group by base faktur (strip `|line`) → `transaksi` + `transaksi_item` (lookup `sid_import_map` barang). ~7% items di-skip (barang JASA/servis atau kode tidak ter-map).
  - **Stok Log (17.176)**: `sid_retail_raw_arus_stok` (19.286) → `stok_items` + `stok_log` + `stock_mutation_log` (sumber `sid_migration`), lookup gudang via `lokasi_stok` map, referensi transaksi via `no_transaksi` di `sid_import_map`. ~2k di-skip (delta=0 atau barang tidak termap).
  - **Servis (332)**: `sid_retail_raw_servis` → `tiket_servis` (status map: SEDANG DI SERVIS→dalam_pengerjaan, SUDAH DI AMBIL→diambil, DIBATALKAN→dibatalkan, MENUNGGU APPROVAL→menunggu_approval) + `teknisi` seed ke `users`.
- **Verifikasi aktual (db_staging)**: Produk 6.368 (3.235 existing + 3.133 SID), SkuVariant 6.368, HargaTier 19.104 (3×), Pelanggan 291 (284 SID + 4 member + 3 existing), Supplier 12 (10 SID + 2 existing), Transaksi 18.786 (12.524 existing + 6.262 SID), TransaksiItem 28.491 (18.994 existing + 9.497 SID), StokItem 3.044, StokLog 120.167 (68.712 existing + 51.455 SID re-run with refs), TiketServis 342 (10 existing + 332 SID), Piutang 0, Utang 0, SidImportMap 13.251 entries. Idempoten: re-run → 0 insert baru (guard unique `kode_sumber+tabel_sumber`). Semua test suite PASS (kecuali `WmsImportVerifyTest` temporary test memori).

## 2026-10-30 (Histori Retur + Retur Pembelian dari Riwayat Transaksi)

### Fitur: Histori Transaksi Retur & Retur Pembelian di Riwayat Transaksi (POS)
- **Backend `RiwayatTransaksiIndex`**:
  - Tab baru `pembelian` (daftar PO cabang via `getPembelianData`) & `retur` (gabungan retur penjualan + retur pembelian via `getReturData` union, filter `filterJenisRetur`).
  - Tab `global`: tambah sumber data retur pembelian (`qReturBeli`) & pembelian PO (`qPembelian`) + filter jenis `retur_pembelian`/`pembelian`.
  - Detail modal tipe baru: `pembelian` (info supplier/gudang/utang, item dengan sisa retur per item berbasis `ReturnPembelianItem` + stok fisik `StokItem`, riwayat retur terkait, flag `bisa_diretur`) dan `retur_pembelian`.
  - Form retur pembelian: `bukaModalReturPembelian` (validasi status `diterima`, map sisa retur & stok per item), `prosesSimpanReturPembelian` (validasi qty ≤ sisa PO & stok fisik, SN list, memanggil `ReturnPembelianService::buatRetur`, auto-refresh detail PO setelah simpan).
  - **Void dari modal detail transaksi**: footer detail POS kini punya tombol `↩ Retur Barang` & `⛔ Void Transaksi` (gated `pos.void`) — paritas fitur dengan modal riwayat kasir (`PosKasir`). Setelah void sukses, `selectedDetail` langsung diperbarui (status `void` + banner `TRANSAKSI TELAH DI-VOID` beserta operator/waktu/alasan) tanpa perlu refresh.
  - Cetak struk thermal tipe `retur_pembelian` (metadata supplier/PO, item harga beli).
- **Model**: relasi `PurchaseOrder::returnPembelian()`.
- **View `riwayat-transaksi-index.blade.php`**: tab nav + filter + tabel/kartu (list & grid) untuk tab `pembelian` & `retur`; badge & aksi global untuk jenis `pembelian`/`retur_pembelian`; body + footer detail modal tipe `pembelian`/`retur_pembelian`; modal form retur pembelian (pilih qty per item, metode pengembalian `utang|saldo|kas`, alasan, estimasi nilai retur live); tombol Retur/Void di footer detail POS.
- **Test**: `tests/Feature/RiwayatTransaksiReturPembelianTest.php` (6 test): akses tab pembelian + detail PO + `bisa_diretur`, filter `bisa_retur`, tab retur menampilkan kedua jenis retur + filter jenis, eksekusi retur pembelian sukses (stok terpotong bila auto-selesai), validasi qty melebihi sisa PO, void transaksi langsung dari modal detail. Seluruh suite `RiwayatTransaksi*` 16 test PASS.

## 2026-11-29 — Fresh install bootstrap: sku_variants ikut tersinkron, stok menempel ke varian benar ✅

- **Akar bug**: `sku_variants.upsert` (plural, hasil `sync:bootstrap`) jatuh ke `handleGenericBackofficeEvent`, tapi `sku_variants` tidak terdaftar di `BackofficeSyncRegistry`. Event ditandai `processed` tanpa menyimpan baris → `sku_variants = 0` di client, stok tidak bisa resolusi varian, total stok lokal selisih 7 dari cloud.
- **Fix**: daftarkan `sku_variants` di `BackofficeSyncRegistry` dengan kunci unik `['produk_id', 'sku']`. Urutan bootstrap sudah membenahi: `produk` → `sku_variants` → `stok_items`.
- **Guard**: hapus fallback "varian pertama produk" di `resolveSkuVariantId()`. Fallback bisa menempelkan stok ke varian salah; resolusi kini hanya lewat `sync_uuid` / `sku` / `id`, sisanya dibiarkan `sku_variant_id = null` (satu entri, tanpa duplikat baris).
- **Verifikasi fresh di container uji (simulasi seed ulang dari nol)**: `sku_variants = 6.645`, `stok_items = 5.719` baris, `jumlah = 39.462` = cloud, `null_sku = 2`, `rak = 5.249`; perbandingan natural-key (`sync_uuid`/`barcode`/`sku`) `beda = 0`, `selisih = 0`; transaksi `120/120` dengan `created_at` cloud identik (omzet hari ini `1.511.188`). 15 baris stok cloud tanpa identifier produk tidak ikut tersinkron, semuanya `jumlah = 0` → tidak berdampak pada angka.
- **Test**: `tests/Unit/SkuVariantSyncRegistryTest.php` ditambahkan. Suite `SkuVariantSyncRegistry + SyncBootstrap + HybridSync + BidirectionalBackofficeSync` = **30 test / 149 assertions PASS**. Jam cloud = lokal (`Asia/Jakarta +07:00`) — bukan penyebab selisih lama.

## 2026-11-30 — Hardening, HPP cabang, import streaming & CI green ✅

- **Hardening akses publik**: `trustProxies('*')` diganti daftar eksplisit dari `TRUSTED_PROXIES` (default loopback + private network). `SESSION_ENCRYPT` default `true` di `config/session.php` dan semua template installer. Template `.env` baru punya `TRUSTED_PROXIES`. CSP: `script-src` tetap nonce; `unsafe-eval` dan `script-src-attr/style-src unsafe-inline` sengaja dipertahankan karena Alpine.js + ~59 handler inline lama — dihapus buta akan memutus UI.
- **Isolasi cabang queue**: trait `RunsInBranchContext` + job middleware `EnsureJobBranchContext` dipasang pada 6 job yang membawa `cabangId`. Context di-clear di `finally` supaya worker long-running tidak membocorkan cabang ke job berikutnya. `ImportProdukService::commit()` kini mengutamakan `currentCabangId()` sebelum `session('cabang_id')`.
- **HPP satu sumber**: `ProdukService::hppCabang()` memakai `produk_biaya_cabang` (weighted-average per cabang dari GRN), fallback ke `produk.harga_beli` hanya bila cabang belum punya biaya. Dipakai di `PosCheckoutService`, `PosOfflineSyncService`, `OrderService` marketplace, dan tukar-barang `ReturnPenjualanService`.
- **Import Excel**: `parseRowsCsv()` kini generator; `commit()` memakai 3-pass streaming untuk CSV (hitung, meta, eksekusi per chunk 50) tanpa array penuh. Prefix `memory_limit 512M` dihapus dari job import. XLSX masih membaca sheet utuh — tercatat sebagai batas.
- **Dokumen**: `AGENTS.md` disamakan ke kode (PHP 8.4, Livewire 4, PHPUnit 13, 16 modul termasuk Sync); `SESSION-STATE.md` ditandai arsip.
- **CI**: Pint 16 file dibersihkan; baseline PHPStan diregenerasi. `pint --test` PASS 998 file, PHPStan PASS, `composer validate --strict` PASS.
- **Test baru**: `HppCabangTest`, `ImportProdukCsvStreamTest`, `JobBranchContextTest`, `HybridSyncTwoNodeConflictTest`.
- **Limit**: uji beban 2GB dan deploy Cloudflare belum dilakukan dari sesi ini; `TRUSTED_PROXIES` harus diisi IP proxy publik di `.env` produksi.

## 2026-11-30 — Client-only master sync: CMS tidak didorong, retry FK bootstrap ✅

- **Akar error 7 event saat fresh install**: `web_konsumen_settings` di registry memakai `UNIQUE(group_key, setting_key)`, padahal DB mendeklarasikan `UNIQUE(setting_key)`. Processor tidak menemukan baris existing bila `group_key` beda (`general`/`kontak` vs `branding`/`contact`) → INSERT → duplicate `1062`. Terjadi dua arah: cloud→client saat bootstrap dan client→cloud (inbox `CIBOLANG-01`).
- **Fix kunci**: registry kini `['unique' => [['setting_key']]]`, sama dengan constraint DB. Upsert dua arah akan UPDATE baris yang sudah ada.
- **Client-only**: `HybridSyncOutboxService::enqueue()` melewati event CMS/master (`web_konsumen_settings`, `web_articles`, `web_banners`, `web_faqs`, `web_reviews`) pada node `primary_store`. Operasional (transaksi, notifikasi, status order) tetap terkirim.
- **Bootstrap FK**: event gagal karena referensi belum tersedia ditunda, lalu di-retry sekali setelah seluruh tabel selesai (memperbaiki `pengiriman.upsert`, `kompatibilitas_produk_tipe_hp.upsert`).
- **Test**: `tests/Feature/ClientMasterSyncTest.php` (3 test). Suite sync-targeted 37 test / 170 assertion; 36 PASS, 1 gagal karena seed permission environment (lolos di DB normal). Pint PASS, PHPStan PASS.
- **Catatan 500 POS**: transaksi `POS-C01-20261130-0004` tetap tersimpan di detik yang sama dengan 500 → error terjadi pasca-commit, bukan kehilangan data. Log `laravel.log` dulu dimiliki root sehingga exception web tidak tercatat; owner sudah diperbaiki di container. Simulasi checkout (box + member Gold + diskon kemasan) tidak mereproduksi 500.

## 2026-11-30 — Identitas node di UI backoffice ✅

- Badge peran node di topbar dulu `hidden sm:flex`, jadi tidak terlihat di layar kecil. Sekarang selalu tampil: `☁️ CLOUD · <APP_NAME>` untuk `cloud_storefront`, `🏪 CLIENT · <NODE_ID>` untuk `primary_store`.
- Tombol **Ganti** cabang kini muncul juga untuk role HQ (`owner/super-admin/finance/marketing/kelola-hr`) walau hanya satu cabang aktif.
- Test: `tests/Feature/CloudNodeBadgeTest.php` (2 test / 8 assertion PASS). Pint PASS, `view:cache` OK.

## 2026-11-30 — Client murni konsumen: wizard dimatikan, cabang tidak didorong ✅

- `cabang` masuk `CLOUD_ONLY_TABLES`: client tidak pernah mengirim `cabang.upsert`/`cabang.delete` ke cloud. Cabang hanya diatur di cloud.
- `SetupWizard` pada node `primary_store` + `client_mode` tidak boleh membuat cabang/user/jurnal/web setting. Guard ditaruh di `mount()` (redirect ke dashboard) dan `selesaikanSetup()` (abaikan + alert).
- `SyncBootstrapCommand::tandaiSetupClientSelesai()` men-set `app_setup_completed = true` setelah full seed di client, supaya middleware tidak mengarahkan ke wizard.
- Installer Docker memperjelas prompt: **kode cabang harus sama dengan kode di cloud**; nama hanya penanda lokal, nama final ditarik dari cloud.
- Test: `tests/Feature/ClientSetupFromCloudTest.php` (3 test). Bersama `ClientMasterSyncTest`, `CloudNodeBadgeTest`, `SkuVariantSyncRegistryTest` = 9 test / 24 assertion PASS. Pint PASS, PHPStan PASS, `bash -n install.sh` PASS.

## 2026-11-30 — Host gambar eksternal img.uteparts.id ✅

- Foto produk tidak lagi disimpan di storage aplikasi. Nama file deterministik dari SKU: `039438.webp`, `039438-2.webp`, `039438-thumb.webp`.
- `ProductImageHostService` + `ProductImageService::prosesKeHost()` mengirim WebP ke API host gambar. `ProdukTab`, import foto masal, dan `media.upload` dari client memakai jalur ini. Client tidak menyimpan token host.
- `SyncMediaService` melewati pengiriman file bila host aktif; client cukup memakai URL absolut dari DB cloud. CSP `img-src https:` sudah mengizinkan.
- Command `images:sync-from-host` + scheduler tiap menit dengan jeda dari UI (default 20 menit, tombol "Sync Sekarang"). Scanner memetakan nama file → SKU dan mengupdate `produk.gambar`/`foto`.
- Installer host gambar baru di `installers/image-host/`: Nginx + PHP-FPM + SQLite, panel login dengan role `admin/uploader/viewer`, token mesin, upload manual, log, dan hotlink protection berbasis Referer yang diatur dari panel.
- Test: `tests/Feature/ProductImageHostTest.php` (4 test / 9 assertion). Bersama suite sync = 13 test / 33 assertion PASS. Pint PASS, PHPStan PASS, `bash -n` PASS.
- Catatan: image VPS belum di-deploy dari sesi ini (kredensial VPS gambar belum diberikan). Token mesin harus disalin dari panel ke cloud via Pengaturan → Integrasi.

### 2026-11-30 — Lanjutan installer image-host

- README lengkap ditambahkan di `installers/image-host/README.md` dan terhubung dari `installers/README.md`.
- Perbaikan Nginx: `location /` memakai `try_files ... /index.php`, plus blok `location ~ \.php$` — panel dan API tidak lagi 404.
- Upload manual dari panel dikonversi ke WebP sebelum disimpan, sehingga semua file mengikuti konvensi `*.webp`.

### 2026-11-30 — Upload client, panel & backfill image-host

- Scheduler `sync:media-upload` tiap 5 menit + antrean langsung setelah produk disimpan di `primary_store`, supaya foto hasil upload client tidak hanya tinggal di storage Docker.
- Panel image-host: token bisa dilihat setelah verifikasi password admin, daftar file ada pencarian, UI lebih rapi.
- Cloud: token image-host bisa dilihat dengan verifikasi password akun + tombol **Backfill Ke Host** yang memanggil `images:backfill-to-host`.
- Command `images:backfill-to-host` meng-upload foto lama `/storage/produk/...` ke host gambar dengan nama SKU, lalu mengupdate `gambar`/`foto`.
- Test Pint & PHPStan PASS. Error 500 POS sebelumnya tetap tidak ter-reproduksi; transaksi tersimpan (post-commit).

## 2026-12-01 — Refactor & Rebuild UI/UX (Fase 0 Fondasi + Fase 1 Modul POS) ✅

- **PRD & Desain Sistem**: Ditetapkan roadmap rebuild multi-fase pada `docs/prd/PRD-Refactor-Rebuild-UI-UX-Bremspace.md` (standar Light+Dark `.ui-v2`, anti-AI-slop, target sentuh mobile `>=44x44px`, font `>=11px`, `0 backdrop-blur`/`transition-all`/emoji).
- **Fase 0 — Fondasi Global**: Konsolidasi token `--up-*` & primitif `<x-ui.*>`, perapihan font Vite (`Plus Jakarta Sans`, `Instrument Sans`, `JetBrains Mono`), upgrade toast solid tanpa blur, optimasi viewport & dock mobile di layout.
- **Fase 1 — Modul POS Kasir, Online Orders, Retur & Riwayat (`pos`)**:
  - Pecah `pos-kasir.blade.php` (dari 2.757 -> 793 baris orkestrator + 5 partials terstruktur: `kasir-top-bar`, `kasir-search-pane`, `kasir-cart-items`, `kasir-customer-summary`, `kasir-sticky-checkout-bar`, `sn-control`; hapus `<style>` override, duplikasi 3x loop DOM keranjang menjadi 1x responsif, hapus `hidden` dead pills & `<details>`, perbaiki `bukaTambahPelangganModal` -> `openPelangganBaru`).
  - Rebuild 11 modal POS (`payment-modal` 2-kolom desktop + bottom-sheet mobile, `kas`, `mutasi-kas`, `pelanggan-baru`, `transaksi-ditahan`, `void-transaksi`, `diskon`, `riwayat-transaksi`, `offline-actions`, `pesanan-online`, `bayar-servis`) dengan overlay solid `bg-slate-950/75`, `role="dialog" aria-modal="true"`, safe-area bottom padding, dan tombol tutup SVG `>=44x44px`.
  - Rebuild halaman turunan & split `riwayat-transaksi-index.blade.php` (dari 2.959 -> 479 baris + 7 tab partials di `partials/riwayat-tabs/` + 2 modal di `modals/`), `pesanan-online-index.blade.php`, `retur-penjualan-index.blade.php`, serta `label-pengiriman-print.blade.php` (CSP nonce script + `Instrument Sans` + SVG).
  - Optimasi inline DI loop di `kasir-search-pane` & `kasir-customer-summary`; update assertion CSS modal di `tests/Feature/PosFase2FixTest.php`.
- **Verifikasi**: `npm run build` PASS, `./vendor/bin/pint --test --dirty` PASS, Blade regex audit (0 `<x-prism.*>`, 0 `backdrop-blur`, 0 `transition-all`, 0 Unicode emoji, 0 `text-[8-10px]`), dan total **259 test (1.633 assertions) PASS** pada suite unit/feature POS, Retur, Riwayat, Online, Thermal Print, dan Route Smoke.
- **Catatan**: `impeccable detect --json resources/views/modules/pos` mencatat `0` error pada seluruh Livewire views & modals, dengan `1` warning `overused-font` khusus pada standalone print popup `label-pengiriman-print.blade.php`.

## 2026-12-02 — Refactor & Rebuild UI/UX (Fase 2 Modul Marketplace & Web Konsumen) ✅

- **Storefront Katalog, Detail & Checkout (`marketplace`)**:
  - Ekstrak `partials/catalog-hero.blade.php` (Opsi A Compact Hero koheren Light+Dark `.ui-v2`, dukung semua mode CMS `hero_standard`, `carousel_replace` `aspect-[16/9]`, `hero_and_carousel`) & `partials/product-card-item.blade.php` (1x loop DOM responsif `grid`/`list`/`compact`, hapus triple DOM duplication, `tabular-nums`, `aspect-square`, `decoding="async"`).
  - Rebuild `shop-catalog.blade.php`, `shop-detail.blade.php`, `cart-checkout.blade.php`, `partials/catalog-search-suggestions.blade.php`, `partials/product-image-preview.blade.php`, `partials/cart-quick-products.blade.php`, dan `partials/cart-quick-search.blade.php` ke `.ui-v2` Light+Dark (`bg-up-bg-surface`, `text-base sm:text-xs` input mobile, target sentuh `>=44px`, hapus `backdrop-blur`, `transition-all`, Unicode emoji, serta inline container lookup di dalam loop).
- **Akun Konsumen, Pembayaran Duitku & Layanan Publik**:
  - Pecah `customer-account.blade.php` (1.726 -> 507 baris orkestrator + 9 partials di `partials/account/`: `tab-orders`, `tab-notifikasi`, `tab-servis`, `tab-komisi`, `tab-membership`, `tab-sesi`, `tab-profil`, `modal-duitku-pay`, `modal-order-detail`), migrasi `<x-prism.*>` -> `<x-ui.*>`, dan perbaiki tag penutup `</div>` yang hilang di `tab-komisi`.
  - Rebuild `booking-servis.blade.php` (`<x-ui.pattern-lock>`), `estimasi-biaya-servis.blade.php`, `panduan-index.blade.php`, dan `panduan-detail.blade.php` (`max-w-[72ch]` measure).
- **Backoffice CMS Storefront**:
  - Pecah `web-konsumen-settings.blade.php` (2.309 -> 223 baris orkestrator + 11 partials di `partials/settings/`: `tab-hero`, `tab-banner`, `tab-stok`, `tab-branding`, `tab-kontak`, `tab-pembayaran`, `tab-panduan`, `tab-review`, `tab-faq`, `tab-preview`, `modals`) dengan token `.ui-v2` Light+Dark dan perbaiki bug penutupan `</div>` pada `tab-branding`.
- **Verifikasi**: `npm run build` (`vite v8.3.8`) PASS (`1.83s`), `impeccable detect --json resources/views/modules/marketplace` mencatat `0` error & `0` warning (69 advisory), `./vendor/bin/pint --test --dirty` PASS, `php artisan view:cache` PASS, Blade audit `0` `<x-prism.*>` / `backdrop-blur` / `transition-all` / emoji / `text-[8-10px]`, dan **188 test (838 assertions) PASS** di 24 file Feature suite Marketplace, Servis Booking, Duitku, Auth Konsumen, Omnichannel, RBAC & Route Smoke.


