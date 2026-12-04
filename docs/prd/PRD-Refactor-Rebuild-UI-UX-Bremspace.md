# PRD: Refactor & Rebuild UI/UX Total — Bremspace ERP

**Versi Dokumen:** 2.0 (Bremspace Prism Unified UI/UX)
**Tanggal:** 1 Desember 2026
**Status:** Siap Eksekusi Bertahap (Per Fase / Per Modul)
**Target Sistem:** Dual-Zone TALL Stack ERP, POS Kasir, Servis Bengkel, WMS, Akunting, HR, CRM & Marketplace Publik
**Branch Kerja Referensi:** `brem` (sesuai aturan git kolaborasi; dilarang menyentuh `main` tanpa instruksi eksplisit)

---

## 1. Ringkasan Eksekutif & Hasil Audit Kuantitatif

Dokumen ini menjadi kontrak rekayasa dan desain untuk melakukan refactor dan rebuild antarmuka (UI/UX) **Bremspace ERP** secara menyeluruh pada seluruh modul yang aktif di `resources/views/`. Tujuan utamanya adalah menghadirkan antarmuka yang konsisten, bersih dari pola generik AI (*anti-AI-slop*), berkarakter presisi (*Bremspace Prism*), nyaman digunakan di semua ukuran layar (`320px` hingga `1536px+`), serta ringan pada `60fps` di perangkat Android kelas bawah, tablet kasir RAM terbatas, maupun workstation desktop.

### 1.1 Mengapa Rebuild UI/UX Ini Diperlukan (Temuan Audit Kode Nyata)

Audit langsung terhadap **146 file Blade (`74.139` baris)** di `resources/views/`, aset CSS/JS di `resources/css/` & `resources/js/`, serta pemindaian statis menggunakan **Impeccable CLI v4.12.1 (engine v0.1.33)** menemukan akar masalah berikut:

1. **Fragmentasi Sistem Komponen & Konflik Tema:** Terdapat **385 opening tag `<x-prism.*>`** vs hanya **69 opening tag `<x-ui.*>`**. Sebagian primitif `<x-ui.*>` (`card`, `modal`, `data-table`, `drawer`) masih mengunci warna `bg-white dark:bg-ink-900` alih-alih token semantik `--up-*`, sehingga 11 palet di `palettes.css` tidak bekerja seragam.
2. **Beban Rendering Berat di Perangkat Low-End:** Ditemukan **241 kemunculan `backdrop-blur*`**, **199 kemunculan `transition-all`**, dan **152 animasi infinite/dekoratif** (`animate-ping`, `animate-pulse`, `animate-bounce`, `animate-marquee`). Kombinasi blur bertumpuk + `transition-all` memaksa *compositor* melakukan repaint mahal saat gulir dan interaksi di Android RAM 2–3 GB.
3. **Monolith Blade & Duplikasi DOM Livewire:** Halaman inti membengkak menjadi file raksasa (`settings-rbac.blade.php` **6.736 baris**, `produk-tab.blade.php` **5.858 baris**, `servis-board.blade.php` **3.374 baris**, `riwayat-transaksi-index.blade.php` **2.959 baris**, `import-export-page.blade.php` **2.924 baris**, `pos-kasir.blade.php` **2.757 baris**). Di `pos-kasir` dan `shop-catalog`, keranjang/katalog dirender hingga **3x salinan DOM terpisah** untuk desktop/list/card, dan masih memanggil `app(PricingService::class)->resolve()` di dalam loop `@forelse`, memperlambat *morphdom diff* Livewire pada setiap klik `+`/`-`.
4. **Aksesibilitas, Sentuhan Mobile & CSS Specificity War:**
   - Ditemukan **171 raw overlay `fixed inset-0`** di luar `<x-ui.modal>`/`<x-ui.drawer>` yang hampir seluruhnya tidak memiliki `role="dialog"`, `aria-modal="true"`, maupun focus-trap.
   - `prism-tokens.css` memaksa aturan global `button { min-height: 44px; min-width: 44px }` di `<767px` dan banyak selektor `!important`, yang memicu `<style>` inline tempelan di `pos-kasir.blade.php` (`.pos-qty-mini` mengecilkan tombol menjadi `28x26px` dan input menjadi `10px`).
   - Input pencarian mobile pada `shop-catalog.blade.php` memakai `text-[15px]`, yang memicu auto-zoom iOS Safari saat diketik.
   - `mobile-kiosk.blade.php` masih mengunci `user-scalable=no` (pelanggaran aksesibilitas zoom) dan mencantumkan teks `UTEParts`.
5. **Hero Storefront & Kebersihan Visual (Anti-AI-Slop):**
   - `shop-catalog.blade.php` menampilkan kotak `#0F172A` (`.dark-surface`) dengan `backdrop-blur`, dot `animate-ping`/`animate-pulse`, dan kartu privilege 3-tier yang memakan ruang vertikal ±500–700px di layar `375px` sebelum pelanggan melihat satu pun suku cadang.
   - Ditemukan **1.289 emoji Unicode** tersebar di kontrol tombol, tab, header, dan label tabel UI, serta sisa branding lama `Ute Parts` / `UTEParts` (manifest PWA, auth, layout kiosk, sync, print).
6. **Temuan Resmi Impeccable CLI (`detect --json` & `foundations`):**
   - `foundations`: **6 dari 11 fondasi aktif**; 4 gagal (`readable-contrast`, `no-generic-ai-patterns`, `no-giant-files`, `reversible-migrations` — 3 di antaranya langsung ditangani PRD UI ini).
   - `detect --json` melaporkan **62 temuan anti-pola statis**: `tight-leading` (17), `nested-cards` (12), `pulsing-dot` (5), `low-contrast` (5), `undersized-ui-text` (5), `tiny-text` (4), `skipped-heading` (3), `overused-font` (2), `flat-type-hierarchy` (2), `dark-glow` (2), `ai-color-palette` (1), `cramped-padding` (1), `side-tab` (1), `all-caps-body` (1), `oversized-h1` (1).

### 1.2 Tabel Inventaris Audit Lintas-Modul

> Catatan: Angka baris berdasarkan `wc -l` / jumlah baris file di `resources/views/`. Hitungan tag komponen menggunakan opening tag `<x-ui.*>` dan `<x-prism.*>`. Modul PHP di `app/Modules/Webhook` tidak memiliki file `.blade.php` (murni dispatcher backend); UI konfigurasinya berada di modul RBAC (`settings-rbac`) dan `omnichannel`.

| Kelompok / Modul | File | Total Baris | `<x-ui.*>` | `<x-prism.*>` | `backdrop-blur` | `transition-all` | `ping/pulse/marquee` | Emoji UI | Raw `fixed inset-0` | Temuan Impeccable |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `layouts/` | 3 | 2.012 | 0 | 5 | 7 | 3 | 6 | 4 | 3 | 5 (`pulsing-dot`, `flat-type`, `nested-cards`) |
| `components/` | 27 | 2.991 | 6 | 2 | 7 | 5 | 7 | 6 | 8 | 1 (`ai-color-palette` di `pattern-lock`) |
| `auth/` | 6 | 718 | 0 | 17 | 4 | 1 | 2 | 0 | 0 | 7 (`nested-cards`, `pulsing-dot`) |
| `errors/` | 4 | 192 | 0 | 3 | 0 | 0 | 0 | 2 | 0 | 4 (`low-contrast`, `cramped-padding`, `overused-font`, `nested-cards`) |
| `partials/` | 3 | 302 | 0 | 0 | 2 | 1 | 2 | 2 | 2 | 1 (`undersized-ui-text`) |
| **F1 — `pos`** | 18 | 11.924 | 11 | 28 | 39 | 50 | 18 | 228 | 28 | 6 (`tight-leading`, `tiny-text`) |
| **F2 — `marketplace`** | 13 | 8.189 | 9 | 31 | 40 | 28 | 29 | 91 | 9 | 0 (masih terhalang triple DOM & dark hero) |
| **F3 — `wms`** | 20 | 19.546 | 12 | 58 | 48 | 9 | 50 | 499 | 38 | 17 (`low-contrast`, `dark-glow`, `undersized-ui-text`, `skipped-heading`, `side-tab`, `all-caps-body`, `oversized-h1`, `tight-leading`) |
| **F4 — `servis`** | 3 | 4.267 | 3 | 5 | 15 | 3 | 5 | 30 | 16 | 6 (`nested-cards`, `flat-type-hierarchy`) |
| **F5 — `dashboard`** | 1 | 1.364 | 4 | 22 | 3 | 29 | 2 | 1 | 2 | 0 |
| **F6 — `hr`** | 10 | 4.026 | 8 | 18 | 15 | 6 | 6 | 5 | 13 | 1 (`overused-font`) |
| **F7 — `akunting`** | 4 | 3.270 | 3 | 81 | 13 | 16 | 1 | 26 | 13 | 1 (`tiny-text`) |
| **F8 — `crm`** | 2 | 2.159 | 3 | 16 | 11 | 2 | 0 | 52 | 11 | 0 |
| **F9 — `workflow`** | 1 | 574 | 1 | 1 | 4 | 0 | 0 | 15 | 4 | 0 |
| **F10 — `report`** | 2 | 733 | 0 | 9 | 0 | 0 | 0 | 3 | 0 | 0 |
| **F11 — `rbac`** | 5 | 9.385 | 2 | 77 | 26 | 23 | 12 | 299 | 18 | 13 (`tight-leading`) |
| **F12 — `omnichannel`** | 1 | 378 | 4 | 6 | 3 | 1 | 0 | 9 | 3 | 0 |
| **F13 — `reseller`** | 1 | 488 | 2 | 6 | 1 | 3 | 1 | 15 | 1 | 0 |
| **F14 — `notifikasi`** | 1 | 383 | 1 | 0 | 2 | 8 | 8 | 0 | 1 | 0 |
| **F15 — `sync`** | 2 | 459 | 0 | 0 | 1 | 1 | 3 | 2 | 1 | 0 |
| `vendor/` & wrapper `1-baris` (`wms/*`, `servis/*`) | 19 | 779 | 0 | 0 | 0 | 10 | 0 | 0 | 0 | 0 |
| **TOTAL** | **146** | **74.139** | **69** | **385** | **241** | **199** | **152** | **1.289** | **171** | **62** |

---

## 2. Arsitektur Desain, Identitas Visual & Standar Anti-AI-Slop

### 2.1 Arsitektur Dual-Zone & Mode Permukaan

Setiap halaman harus tunduk pada perannya (*Mode Surface*), bukan memaksakan estetika seragam yang mengganggu tugas pengguna:

| Zona | Rute Utama | Mode Permukaan | Default Tema | Karakteristik Desain |
| --- | --- | --- | --- | --- |
| **Zona 1: Backoffice Workstation** | `/app/*` (POS, Servis, WMS, Akunting, HR, CRM, RBAC, Sync) | **Operate Mode** | Dark-first (terintegrasi penuh dengan light mode & switcher) | Presisi, kontras tinggi, kepadatan terkendali, dukungan penuh keyboard (`F2/F4/F6/Esc`) dan scanner barcode, nol dekorasi mengganggu. |
| **Zona 2: Storefront Marketplace & Publik** | `/shop*`, `/cart`, `/checkout`, `/account*`, `/tracking*`, `/booking-servis`, `/panduan*`, `/estimasi-biaya` | **Buy + Read Mode** | Light-first crisp editorial (`#F8FAFC`/`#FFFFFF`, dukungan opsional dark toggle) | Katalog lapang, pencocokan tipe HP cepat, kartu produk bersih tanpa lapisan kartu bersarang (*zero nested cards*), CTA checkout jelas di area jempol. |
| **Zona 3: Dokumen Print & Kiosk** | `*-print`, `barcode-label`, `/absen/scan` | **Utility / Read Mode** | Cetak hitam-putih kontras tinggi / Kiosk high-contrast | Hierarki heading urut (`h1 -> h2 -> h3`), bebas `dark-glow`, bebas gradient gagal kontras, `100dvh` & zoom diizinkan sesuai WCAG. |

### 2.2 Sistem Warna & Penjinakan `palettes.css`

1. **Hapus AI Violet Glow & Ink-Clashing:**
   - Ganti aksen indigo/violet generik yang memicu efek *neon box-shadow glow* menjadi identitas **Bremspace Precision**:
     - Brand Primary terkalibrasi (mis. `#4338CA` / `#4F46E5` tanpa ambient purple blob glow di light/dark mode; kontras tombol putih wajib `>= 4.5:1`).
     - Aksen Sekunder Industrial Amber (`#D97706` untuk light, `#F59E0B` untuk dark agar teks putih/gelap lolos WCAG AA), Verified Mint (`#059669`/`#10B981` hanya dengan foreground yang lolos kontras `>= 4.5:1` — mis. `#FFFFFF` di atas `#047857` atau teks `#065F46` di atas `#D1FAE5`), Critical Red (`#DC2626`/`#EF4444`).
2. **Standarisasi Token CSS (`resources/css/prism-tokens.css` + `palettes.css`):**
   - Seluruh warna permukaan, teks, border, dan fokus harus membaca CSS variables terpusat (`--up-bg-page`, `--up-bg-surface`, `--up-bg-elevated`, `--up-bg-subtle`, `--up-border`, `--up-border-strong`, `--up-text-primary`, `--up-text-secondary`, `--up-text-muted`, `--up-primary`, `--up-primary-hover`, `--up-primary-fg`).
   - Larang nilai warna statis `bg-white dark:bg-ink-900` atau `bg-[#0F172A]` pada komponen reusable (`x-ui.*`) maupun modul agar 100% selaras dengan switcher tema/palet.
   - **Audit `palettes.css`:** Hapus selektor global agresif `button { min-height: 44px; min-width: 44px; }` di `<767px` dan hapus blok `!important` fallback light/dark yang menghancurkan utility class Tailwind. Gantikan dengan token semantik dan kelas eksplisit `.touch-target` (`min-h-[44px] min-w-[44px]`) atau hit-area ekspansi transparan pada tombol kompak.

### 2.3 Tipografi, Hierarki & Aturan Keterbacaan

1. **Pairing Font Lengkap (`vite.config.js` + `app.css`):**
   - Saat ini `vite.config.js` dan halaman auth/error hanya memuat `Instrument Sans`. Refactor ke sistem 3-peran resmi:
     - **Heading & Display:** `Plus Jakarta Sans` (weight `600, 700, 800`) — berkarakter tegas, proporsional untuk dashboard ERP & tajuk katalog.
     - **Body & UI Controls:** `Instrument Sans` (weight `400, 500, 600`) — netral dan sangat tajam pada ukuran kecil di tabel ERP.
     - **Monospace & Angka Finansial:** `JetBrains Mono` (atau fallback monospace sistem lokal jika mode offline/installer tanpa internet) dengan `font-variant-numeric: tabular-nums` wajib pada semua harga, saldo, diskon, qty stok, nomor faktur, SKU, dan jam kerja.
2. **Aturan Ukuran & Rasio Tipografi:**
   - **Floor Teks Fungsional:** Minimum `11px` (`text-[11px]` atau `text-xs`/`12px`) untuk semua teks interaktif, label, badge status, metadata kartu, dan sel tabel (kecuali kontrak ukuran label fisik thermal pada cetak stiker kecil yang diverifikasi di printer).
   - **Anti-Zoom Input Mobile:** Seluruh `<input>`, `<select>`, dan `<textarea>` yang dapat difokus di layar `< 768px` WAJIB memiliki `font-size >= 16px` (`text-base md:text-sm`) untuk mencegah Safari iOS dan WebView mobile melakukan zoom paksa.
   - **Hierarki Heading:** Pastikan loncatan ukuran antar level heading `>= 1.25x` (mengatasi temuan `flat-type-hierarchy` di `backoffice` dan `tracking-publik`) dan urutan semantik `h1 -> h2 -> h3` tidak pernah melompat (mengatasi `skipped-heading` di template print WMS).
   - **Line Height (`leading`):** Teks isi/deskripsi minimal `1.45`–`1.6`; teks UI ringkas minimal `1.3` (mengatasi 17 temuan `tight-leading` Impeccable di `pos-kasir`, `settings-rbac`, dan `label-pengiriman-print`).

### 2.4 Aturan Anti-AI-Slop & Ikonografi

- **Nol Emoji di Chrome Aplikasi (1.289 -> 0):** Seluruh ikon tombol, tab, header bagian, status alert, dan navigasi wajib menggunakan ikon vektor SVG yang ringan, seragam ketebalannya (`stroke-width="1.75"` atau `"2"`), serta dilengkapi `aria-hidden="true"`. Emoji hanya boleh muncul jika berasal dari input teks bebas pengguna/produk/pesan WA.
- **Nol Kartu Bersarang Berlebihan (*No Nested Cards*):** Hilangkan kotak border-rounded di dalam kotak border-rounded lain yang penuh shadow (terdeteksi 12x oleh Impeccable pada `auth/*`, `tracking-publik`, `marketplace`, `errors`). Gunakan divider `1px`, perubahan subtle background (`--up-bg-subtle`), dan spasi tipografis sebagai pemisah seksi.
- **Nol Decorative Accent Bar / Dark Glow:** Hilangkan strip gradasi `h-1` di atas kartu dan efek `box-shadow` berpendar ungu/indigo di dark mode.

---

## 3. Anggaran Performa Perangkat Low-End & Kontrak Motion (`60fps` Target)

Semua modul wajib memenuhi standar *fluidity* dari filosofi Emil Kowalski, Apple HIG Web, dan Mobile-Native agar tetap mulus pada ponsel Android ber-GPU lemah dan desktop kasir lawas:

### 3.1 Batasan Rendering Keras

| Aturan | Kondisi Saat Ini | Target Kontrak Baru | Alasan Rekayasa |
| --- | --- | --- | --- |
| **`backdrop-blur*`** | 241 kemunculan | **0** pada kartu, tabel, bar sticky, toast, & backdrop modal | Blur CSS memicu GPU *offscreen readback* per frame scroll; gunakan permukaan solid/semi-opaque (`96%–98%` opacity) + border tajam `1px`. |
| **`transition-all`** | 199 kemunculan | **0** | Memaksa browser mengecek seluruh properti layout. Gunakan `transition-[transform,opacity]`, `transition-colors`, atau utility spesifik. |
| **Animasi Loop Infinite** | 152 kemunculan (`ping`, `pulse`, `bounce`, `marquee`) | **0** dekoratif (hanya transient skeleton saat `wire:loading`) | Menghabiskan baterai dan membebani thread UI secara permanen; status live menggunakan badge statis jelas + timestamp/spinner hanya saat aktif melakukan sinkronisasi. |
| **Transisi Properti Layout** | Ditemukan pada accordion, height/width anim | Dilarang animasi `width/height/top/left/margin` | Hanya `transform` dan `opacity` yang berjalan di *compositor thread*. |
| **Keyboard Workstation** | Animasi transisi pada quick-search / modal POS | `0ms` instant untuk shortcut keyboard (`F2`, `F4`, `F6`, `Enter`, `Esc`) | Operator kasir mengetik/memindai lebih cepat daripada durasi animasi `200ms`. |

### 3.2 Kurva, Durasi & Fisika Gerak Baku

- **Tactile Button Press:** `active:scale-[0.97]` (atau `0.98` untuk kartu interaktif), durasi `120ms–140ms`, kurva `cubic-bezier(0.23, 1, 0.32, 1)` (snappy ease-out).
- **Drawer & Bottom Sheet (`<x-ui.drawer>` / sheet mobile):** Masuk/keluar `200ms–220ms`, kurva `cubic-bezier(0.32, 0.72, 0, 1)` (Emil/iOS sheet deceleration); di mobile `<640px` mendukung swipe-down untuk menutup tanpa *jank*.
- **Modal & Popover (`<x-ui.modal>`, dropdown):** Masuk `180ms` (`opacity-0 scale-[0.96]` -> `opacity-100 scale-100`), keluar `140ms` (`opacity-100 scale-100` -> `opacity-0 scale-[0.98]`). **Dilarang keras memakai `scale(0)` atau `scale-0`**.
- **Origin Aware:** Setiap menu dropdown atau popover wajib menetapkan `transform-origin` ke titik pemicunya (`origin-top-right`, `origin-bottom-right`, dsb.).

### 3.3 Proteksi Sentuhan, Aksesibilitas Gerak & Perangkat Mobile

1. **Sticky Hover Fix:** Bungkus efek `:hover` non-kritis di CSS dengan `@media (hover: hover) and (pointer: fine)` agar tombol di layar sentuh tidak menempel dalam kondisi hover setelah diketuk.
2. **Reduced Motion & Transparency:**
   - `@media (prefers-reduced-motion: reduce)`: seluruh durasi transisi dipangkas menjadi `0.01ms`, transform masuk/keluar dinonaktifkan, dan auto-advance slider/carousel berhenti total.
   - `@media (prefers-reduced-transparency: reduce)`: paksa seluruh lapisan semi-transparan menjadi solid 100%.
3. **Viewport & Area Aman Ponsel:**
   - `<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">` pada seluruh layout (`backoffice`, `marketplace`, `mobile-kiosk`, `auth`). **Dilarang memakai `user-scalable=no`**.
   - Terapkan `min-h-dvh`, `pb-[calc(1rem+env(safe-area-inset-bottom))]` untuk sticky action bar dan floating dock, `touch-action: manipulation` secara global untuk menghapus 300ms click delay, serta `-webkit-tap-highlight-color: transparent` dengan `:focus-visible` ring 2px yang jelas.

---

## 4. Konsolidasi Komponen Terpadu (`<x-ui.*>`)

Seluruh `15` komponen di `resources/views/components/prism/` (385 pemakaian), `10` komponen di `resources/views/components/ui/` (69 pemakaian), dan `2` komponen root (`pattern-lock`, `customer-picker`) dikonsolidasikan ke satu namespace **`<x-ui.*>`** yang konsisten memakai CSS variables `--up-*`:

| Komponen Legacy (`x-prism.*` / root) | Target Terpadu (`resources/views/components/ui/`) | Perubahan Wajib Desain & Teknis |
| --- | --- | --- |
| `<x-prism.prism-button>` + `<x-ui.button>` | **`<x-ui.button>`** | Dukung varian `primary`, `secondary`, `accent`, `ghost`, `danger`, `mint`, `pos-action`; ukuran `xs/sm/md/lg/icon` dengan hit-area mobile minimal `44px`; loading state bawaan tanpa menggeser lebar (*spinner preserves width*). |
| `<x-prism.glass-card>` + `<x-ui.card>` | **`<x-ui.card>`** | Ganti `bg-white dark:bg-ink-900` dengan `bg-[var(--up-bg-surface)] border-[var(--up-border)]`; dukung mode `interactive`, `flat`, `elevated`; nol backdrop-blur; nol border accent stripe AI-slop. |
| `<x-prism.status-pill>` + `<x-ui.badge>` + `<x-prism.tier-badge>` | **`<x-ui.badge>`** & **`<x-ui.tier-badge>`** | Pertahankan API status/tier bisnis, ganti warna hardcode dengan semantic status pair yang dijamin kontras WCAG AA (`>= 4.5:1`) baik di mode terang maupun gelap. |
| `<x-prism.data-table>` + `<x-prism.dual-scroll>` + `<x-ui.data-table>` | **`<x-ui.data-table>`** | Satu komponen tabel responsif: sticky header desktop, sinkronisasi dual horizontal scroll opsional tanpa overhead observer berat, slot `@mobileCard` / responsive utility untuk transformasi baris tabel -> kartu rapi di `<768px`, `tabular-nums` default untuk kolom angka (`align="right"`). |
| `<x-ui.modal>` + 171 raw `fixed inset-0` | **`<x-ui.modal>`** | Wajib `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, `@teleport('body')` agar aman dari overflow parent/transform, tombol close ikon SVG dengan `aria-label="Tutup modal"` (`>=44x44px`), trap focus & `Escape`, di `<640px` otomatis tampil sebagai bottom-sheet nyaman jempol dengan internal scroll. |
| `<x-ui.drawer>` | **`<x-ui.drawer>`** | Gunakan kurva iOS sheet (`200ms`), `aria-label="Tutup panel"`, support slide dari `right`/`bottom`, zero `backdrop-blur-xs`. |
| `<x-ui.input>` & `<x-ui.select>` | **`<x-ui.input>`** & **`<x-ui.select>`** | Minimal `text-base sm:text-sm` (`16px` di mobile untuk anti-zoom), `min-h-[44px]`, error text `aria-describedby`, ikon prefix/suffix SVG. |
| `<x-prism.searchable-select>` & `<x-prism.searchable-multi-select>` | **`<x-ui.searchable-select>`** & **`<x-ui.searchable-multi-select>`** | Hilangkan emoji `🔍` dan animasi lambat; perbaiki dropdown agar pada `<640px` bisa membuka sebagai sheet/drawer berpencarian cepat `>=16px` font dan keyboard arrow navigation penuh. |
| `<x-prism.barcode-scan-input>` | **`<x-ui.barcode-scan>`** | Pertahankan hotkey `F2`, feedback visual instan tanpa `scale` berlebihan, kamera trigger opsional `>=44px` dengan `aria-label`. |
| `<x-prism.stock-gauge>` | **`<x-ui.stock-gauge>`** | Batasi bar progress `transform: scaleX(...)` atau static solid bar tanpa `transition-all` dan kontras aman di light/dark mode. |
| `<x-prism.sync-badge>` | **`<x-ui.sync-badge>`** | Ganti pulsing dot dengan ikon/indikator status jujur (Syncing = ikon putar hanya saat sync aktif; Offline/Pending = badge statis angka antrean yang jelas). |
| `<x-prism.active-filter-chips>` | **`<x-ui.filter-chips>`** | Chip filter aktif yang dapat di-dismiss satu per satu (`min-h-[36px]` dengan hit target `44px` di mobile) + tombol reset bersih. |
| `<x-prism.logo>` | **`<x-ui.logo>`** | Pastikan seluruh fallback teks bertuliskan **Bremspace** (hapus sisa `Ute Parts` / `UTEParts`). |
| `<x-prism.pwa-install-prompt>` & `<x-prism.device-access-modal>` | **`<x-ui.pwa-prompt>`** & **`<x-ui.device-access-modal>`** | Pindah ke `<x-ui.modal>` / `<x-ui.card>` terpadu, bebas emoji dan blur berat. |
| `<x-pattern-lock>` & `<x-customer-picker>` | **`<x-ui.pattern-lock>`** & **`<x-ui.customer-picker>`** | Hapus gradien ungu pada `pattern-lock.blade.php:191` (`ai-color-palette`), pastikan sentuhan canvas/grid `touch-action: none` mulus untuk pola sandi servis HP di tablet/ponsel. |

> **Strategi Transisi Aman:** Selama pengerjaan Fase 0 hingga Fase 14, file wrapper di `components/prism/*.blade.php` tetap dipertahankan sementara sebagai alias/penerus ke `<x-ui.*>` agar modul yang belum disentuh tidak mengalami error rendering. Pembersihan total seluruh file `components/prism/*` dilakukan setelah **Fase 15** tuntas 100%.

---

## 5. Kontrak TALL Stack, Livewire 4 & Guardrail Keamanan Backend

Agar refactor UI/UX sama sekali tidak merusak sistem produksi yang sudah berjalan:

1. **Larangan Modifikasi Kontrak Backend:**
   - Dilarang mengubah rute URI, route names, middleware Spatie RBAC (`permission:*`), scope `cabang_id`, endpoint `[API: ...]`, maupun webhook (`duitku`, `qris-notif`, `channel/{channelId}`).
   - Dilarang mengubah nama public properties, computed properties, maupun method aksi Livewire (`wire:click`, `wire:model`, `wire:submit`) kecuali menambahkan helper tampilan murni yang tervalidasi tanpa menyentuh logika bisnis (`PricingService`, `JurnalService`, `ServisStateMachine`, stok, pajak).
2. **Aturan Ketat Livewire 4 (`tall-stack-debugging` & `SESSION-STATE.md`):**
   - **Single Root Element:** Setiap root file Livewire wajib tepat 1 node HTML terluar (`<div>` atau `<section>` standar, dilarang memakai `style="display: contents;"` sebagai akal-akalan layout yang menyebabkan kesalahan morfologi Livewire).
   - **Lazy Modal Rendering (`@if($showModal)`):** Modal berat yang belum dibuka **tidak boleh** dirender ke DOM sejak awal. Gabungkan `@if($showModal)` dengan `<x-ui.modal>` agar payload HTML awal ramping dan morphdom per klik cepat.
   - **Hindari Query/Service di Blade Loop:** Dilarang memanggil `app(Service::class)` atau `$item->relasi()->first()` di dalam `@foreach` / `@forelse` di view (`pos-kasir`, `shop-catalog`, `omnichannel-command-center`). Data tampilan sudah harus disiapkan di backend/computed, atau tetap gunakan properti yang sudah di-eager-load.
   - **Computed Properties Eksplisit:** Pertahankan seluruh computed properties dikirim eksplisit di `render()` bila Livewire component sudah mengandalkannya (`['prop' => $this->prop]`).
   - **Hapus Triplikasi / Duplikasi DOM:** Di mana sebelumnya satu data daftar/keranjang dirender 2–3 kali dengan `hidden` CSS (`card` + `list` + `table`), satukan menjadi **1 struktur DOM tunggal** yang dikendalikan via CSS responsive (`flex` / `grid` / `@container` / switch state yang hanya merender mode aktif `@if`).
   - **Dekomposisi File Raksasa (*Anti-Monolith*):** Setiap file view > 500–700 baris dipecah menjadi `@include('modules.<nama>.livewire.partials.<subbagian>')` (tab, filter drawer, baris tabel/kartu, masing-masing modal) tanpa mengubah cakupan variabel Blade/Livewire.
   - **Offline Queue & Toast Compatibility:** Pertahankan seluruh Alpine store & event browser (`$store.posOffline`, `showToast`, event print ESC/POS & PDF) tanpa putus.

---

## 6. Workflow Standar Wajib Per Fase (4-Gate Workflow)

Setiap fase (Fase 0 sampai Fase 15) **WAJIB** melewati empat tahap berurutan dan tidak boleh melompati verifikasi:

1. **Gate 1 — Audit Modul & Baseline Snapshot:**
   - Jalankan `.agents/skills/impeccable/scripts/impeccable detect --json <daftar file modul>` + grep pola (`x-prism`, `backdrop-blur`, `transition-all`, `animate-`, emoji, `fixed inset-0`, `<style>`, service calls di Blade).
   - Petakan seluruh `wire:*`, `route()`, modal flags (`$show*`), dan hotkey/event JS di modul tersebut agar kontrak 100% terjaga.
   - Ambil snapshot baseline Playwright pada 3 viewport (`375x812`, `768x1024`, `1440x900`) di mode Light dan Dark (catatan kesiapan lingkungan pada Bagian 8).
2. **Gate 2 — Diagnosis & Rancangan Optimasi:**
   - Tentukan pecahan file partial/modal, tata letak responsif (desktop cockpit vs tablet/mobile thumb flow), perbaikan hierarki visual/kontras/keterbacaan, dan penghapusan beban animasi/DOM berlebih.
3. **Gate 3 — Eksekusi Rebuild & Refactor UI:**
   - Terapkan token `--up-*`, migrasikan semua `<x-prism.*>` & raw modal ke `<x-ui.*>`, hapus emoji & `<style>` liar, pastikan semua input `<768px` memakai `>=16px` dan tap target `>=44x44px`, terapkan kurva animasi standar serta `prefers-reduced-motion`.
   - Jangan sentuh logika PHP kecuali memisahkan data presentasi yang sudah ada tanpa mengubah rule bisnis.
4. **Gate 4 — Verifikasi Lintas Perangkat & Regression Guard:**
   - **Impeccable:** `impeccable detect --json` pada file modul yang diubah = **0 errors, 0 target anti-patterns** (terutama contrast, tight-leading, flat-type-hierarchy, pulsing-dot, nested-cards, dark-glow).
   - **Static & Formatter Check:** `npm run build` sukses tanpa warning CSS/JS; `./vendor/bin/pint --test` hijau (jika ada file PHP disentuh); grep audit (`backdrop-blur`, `transition-all`, `<x-prism.*>`, emoji) pada file fase tersebut = **0**.
   - **Backend Tests:** `composer test` (atau tes fitur terkait modul + full suite pada akhir fase besar) **100% lulus** tanpa ada assertion yang dikendurkan.
   - **Playwright Multi-Viewport & A11y Verification:** Cek nol `horizontalScroll > clientWidth` pada `320px, 375px, 768px, 1024px, 1440px`, cek buka/tutup modal & dropdown di `375px`, cek mode `reducedMotion: 'reduce'`, serta verifikasi visual dark & light mode.

---

## 7. Roadmap Implementasi Per Fase (1 Fase = 1 Modul Utuh)

> Urutan eksekusi disusun mulai dari **Fase 0 (Fondasi & Shell)** lalu langsung memprioritaskan 3 modul yang dikeluhkan pengguna paling tidak nyaman (**Fase 1 POS**, **Fase 2 Marketplace/Shop**, **Fase 3 WMS/Master Produk**), diikuti modul operasional inti hingga modul administratif/pendukung.

---

### Fase 0 — Fondasi Design System, Komponen Inti, Global Shell, Auth, Errors & Print Base

**Ruang Lingkup File:**
- CSS/JS & Build: `vite.config.js`, `resources/css/app.css`, `resources/css/prism-tokens.css`, `resources/css/palettes.css`, `resources/js/app.js`, `resources/js/theme.js`
- Layouts (3 file / 2.012 baris): `resources/views/layouts/{backoffice,marketplace,mobile-kiosk}.blade.php`
- Komponen (27 file / 2.992 baris): `resources/views/components/ui/*` (10 file), `resources/views/components/prism/*` (15 file dijadikan alias transisi), `resources/views/components/{pattern-lock,customer-picker}.blade.php`
- Auth & Keamanan (6 file / 718 baris): `resources/views/auth/{login,customer-login,customer-register,customer-activate,two-factor-challenge,two-factor-setup}.blade.php`
- Errors (4 file / 192 baris): `resources/views/errors/{403,404,500,database-connect}.blade.php`
- Partials Global (3 file / 302 baris): `resources/views/partials/{printer-hardware-section,riwayat-modal,thermal-receipt-modal}.blade.php`
- Dokumentasi Sistem: `DESIGN.md` (selaraskan path `resources/views/...` & tambah seksi Colors/Typography/Components agar `impeccable doctor` bersih)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
1. **`vite.config.js` & `app.css`:** Hanya memuat font `Instrument Sans`; manifest VitePWA masih menamakan aplikasi `Ute Parts`.
2. **`prism-tokens.css` & `palettes.css`:** Aturan global `button { min-height: 44px; min-width: 44px }` pada `<767px` merusak tombol kompak; selektor `!important` bentrok dengan utility Tailwind; default palette masih membawa glow/aksen indigo-violet AI.
3. **`app.js` (`showToast`):** Toast memakai `backdrop-blur-2xl`, `transition-all`, `animate-ping`/`animate-pulse`, serta `role="alert"` berulang.
4. **`layouts/backoffice.blade.php` (1.166 baris):** `flat-type-hierarchy` (`h2/h3` 16px = body 16px), `animate-ping` pulsing dot di header/nav, missing `viewport-fit=cover, interactive-widget=resizes-content`, static `<meta name="theme-color">`, 3 emoji di navigasi/switcher.
5. **`layouts/marketplace.blade.php` (819 baris):** `animate-marquee` topbar tanpa henti, `nested-cards`, 2 `animate-pulse` status dots, popup promo `bg-slate-900` yang menabrak visual light mode storefront, floating WhatsApp button (`transition-all`) berbenturan dengan mobile dock.
6. **`layouts/mobile-kiosk.blade.php` (27 baris):** Memakai `user-scalable=no` (blokir zoom WCAG) dan title `UTEParts`.
7. **`components/ui/*`:** `card`, `modal`, `data-table`, `drawer` hardcode `bg-white dark:bg-ink-900`; `modal`/`drawer` pakai `ease-in` leave + `backdrop-blur-xs` + tombol close `✕` tanpa `aria-label`; `button` ukuran `icon` hanya `w-10 h-10` (40px < 44px di mobile); `pattern-lock.blade.php:191` memicu temuan `ai-color-palette` (purple gradient).
8. **`auth/*` & `errors/*`:** `customer-login.blade.php` mengandung `UTEParts`, blob `blur-[120px]`, `backdrop-blur-xl`, `transition-all`, `animate-ping`, dan `nested-cards` di 5 file auth; `errors/database-connect.blade.php` memuat script eksternal `cdn.tailwindcss.com` (risiko offline & CSP), `.glass-panel` `cramped-padding` + `backdrop-filter: blur(16px)`, gradien `#5B4FE9 -> #E8873B` dengan kontras teks **2.4:1** (gagal WCAG AA), dan menyebut XAMPP/Laragon. `partials/thermal-receipt-modal.blade.php:103` memiliki teks `9px` (`undersized-ui-text`).

**Spesifikasi Perbaikan & Target Verifikasi Fase 0:**
- Muat lengkap `Plus Jakarta Sans`, `Instrument Sans`, dan `JetBrains Mono` di `vite.config.js` & auth/error layout (dengan fallback system-ui & monospace yang rapi saat offline). Ubah manifest VitePWA ke `Bremspace` / `Bremspace ERP`.
- Bangun ulang `prism-tokens.css` & `palettes.css` tanpa `!important` liar dan tanpa `button { min-width/height: 44px }` global; seluruh warna memakai `--up-*`.
- Refactor `showToast` di `app.js` menggunakan panel solid crisp (`bg-[var(--up-bg-elevated)]`), border semantik, ikon SVG, `transition-[transform,opacity] duration-150`, nol `backdrop-blur`/`animate-ping`.
- Perbarui `backoffice`, `marketplace`, dan `mobile-kiosk` layout: `viewport-fit=cover, interactive-widget=resizes-content`, dinamis `theme-color`, hapus marquee & pulsing dots di header, samakan popup promo marketplace ke desain light card yang ringan dengan tombol tutup `44x44px`, dan pastikan `mobile-kiosk` mengizinkan `user-scalable=yes` + brand `Bremspace`.
- Standarisasi semua 10+ primitif `<x-ui.*>` + buat alias kompatibilitas aman sementara pada `<x-prism.*>`. Hilangkan purple gradient di `pattern-lock`.
- Redesign seluruh `auth/*` & `errors/*`: hapus `cdn.tailwindcss.com` pada `database-connect` (compile inline CSS minimal yang clean atau Vite CSS), perbaiki kontras tombol ke `>= 4.5:1`, hapus blob blur 120px & `nested-cards`, naikkan ukuran teks `thermal-receipt-modal` ke minimal `11px`.
- **Gate Kelulusan:** `npm run build` hijau; `impeccable detect --json` pada `layouts/`, `components/ui/`, `auth/`, `errors/`, `partials/` menghasilkan `0` errors & `0` AI-slop/contrast findings; `composer test` hijau.

---

### Fase 1 — Modul POS Kasir, Online Orders, Retur & Riwayat (`pos`) — *[Prioritas Utama Pengguna #1]*

**Ruang Lingkup File (18 file / 11.924 baris):**
- Inti Kasir: `pos-kasir.blade.php` (2.757 baris), `partials/cart-content.blade.php` (405 baris), `partials/sn-control.blade.php` (69 baris)
- 11 Modal Kasir: `modals/{bayar-servis-modal,diskon-modal,kas-modal,mutasi-kas-modal,offline-actions-modal,payment-modal,pelanggan-baru-modal,pesanan-online-modal,riwayat-transaksi-modal,void-transaksi-modal}.blade.php` (1.519+ baris gabungan; `payment-modal` 834 baris)
- Halaman Turunan POS: `riwayat-transaksi-index.blade.php` (2.959 baris), `retur-penjualan-index.blade.php` (1.257 baris), `pesanan-online-index.blade.php` (788 baris)
- Print: `label-pengiriman-print.blade.php` (238 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
1. **`pos-kasir.blade.php`:**
   - Dibungkus `<div style="display: contents;">` di root.
   - Memiliki `<style>` inline (`:107-211`) yang memerangi CSS global dengan mengecilkan `.pos-qty-mini` menjadi `28x26px` dan input qty menjadi `10px` (pemicu salah tekan di tablet/HP & zoom paksa iOS), plus `@keyframes qtyTapFlash` yang melakukan scale `1.35x` berlebihan.
   - **Triplikasi DOM Keranjang:** Keranjang dirender 3 kali di `pos-kasir` (`cartViewMode === 'card'` `:1430`, `'list'` `:1658`, desktop table `:1832`) dan duplikasi tambahan di `partials/cart-content.blade.php` (selector Satuan bahkan terduplikasi 2x di baris `:59` & `:103`), membuat setiap ketukan tambah qty memaksa morphdom menghitung ulang ratusan node tersembunyi.
   - **Kontrol Mobile Rusak / Tersembunyi:** Terdapat 5 pil yang disembunyikan permanen (`class="hidden ..."`) di bar atas mobile (`:890–953`), lalu fitur penting terbenam di `<details><summary>Lainnya</summary>` dengan `<select>` `min-h-[32px]` yang terlalu kecil. Spacer `pb-48` di-hardcode (`:1430, 1658`).
   - **Anti-Pola Kinerja & Impeccable:** Memanggil `app(PricingService::class)->resolve()` di dalam loop `@forelse` hasil pencarian (`:546`) dan `PelangganService`/`KonfigurasiService` inline (`:2105, 2127`). `backdrop-blur-2xl` pada overlay search (`:398`) dan `backdrop-blur-md` di sticky bar bawah (`:2171`). Terdapat 33 emoji di `pos-kasir`, 228 emoji di seluruh modul POS, 50 `transition-all`, 39 `backdrop-blur`, serta 6 temuan Impeccable (`tight-leading` di `:1087`, 3x `tiny-text` & 2x `tight-leading` di `label-pengiriman-print`).
2. **11 Modal POS & 3 Halaman Sekunder:** Seluruh modal di `modals/` menggunakan container fixed custom tanpa `role="dialog"` / `aria-modal="true"`; `payment-modal.blade.php` (834 baris) memadatkan kalkulator cash, metode split/QRIS, DP, kembalian tanpa hierarki fokus cepat di HP; `riwayat-transaksi-index.blade.php` (2.959 baris) menggabungkan 7 tab transaksi dalam satu file raksasa.

**Spesifikasi Rebuild & Optimasi Fase 1:**
1. **Split Arsitektur `pos-kasir.blade.php` (~2.757 -> ~300–450 baris orkestrator):**
   - Pindahkan ke partials terstruktur di `modules/pos/livewire/partials/`:
     - `kasir-top-bar.blade.php` (status shift/kasir, cabang aktif, status offline `<x-ui.sync-badge>`, tombol aksi sekunder dalam 1 menu drawer rapi — hapus dead `hidden` pills & `<details>`).
     - `kasir-search-pane.blade.php` (barcode input `F2` fokus instan `0ms`, hasil pencarian kompak dengan thumbnail, SKU monospace, stok badge, harga tier `tabular-nums`, tanpa blur overlay & tanpa panggilan service baru yang melambatkan loop).
     - `kasir-cart-items.blade.php` (**1 DOM tunggal** menggantikan 3x DOM! Menggunakan struktur flex/grid responsif: tampilan ringkas padat di mobile & tampilan baris terstruktur di desktop; `touch-target` tombol qty `-`/`+` minimal `44x44px` dengan step input `>=16px` di mobile tanpa `<style>` override; `wire:key` unik per baris keranjang + SN sub-baris).
     - `kasir-customer-summary.blade.php` (pilihan pelanggan & ringkasan subtotal/diskon/PPN/poin/grand total dengan `tabular-nums` besar yang sangat terbaca).
     - `kasir-sticky-checkout-bar.blade.php` (mobile dock aman dengan `env(safe-area-inset-bottom)`, nol `pb-48` paksa, tampilkan total belanja + tombol primer Bayar `F4` minimal `48px` tinggi).
2. **Refactor 11 Modal POS ke `<x-ui.modal>`:**
   - Bungkus setiap modal dengan `@if($show...)` + `<x-ui.modal>` sehingga modal tidak membebani DOM awal saat kasir membuka `/app/pos`.
   - Pada **`payment-modal`**: pada viewport desktop `>=768px`, susun 2 kolom (kiri: metode bayar + nominal cepat uang pas; kanan: ringkasan tagihan + tombol konfirmasi cetak); pada mobile `<640px`, jadikan full-height bottom-sheet dengan tombol angka/nominal cepat yang besar (`>=48px` tinggi) dan ringkasan sticky.
3. **Rebuild `riwayat-transaksi-index`, `retur-penjualan-index` & `pesanan-online-index`:**
   - Pecah 7 tab `riwayat-transaksi-index` (`global`, `pos`, `online`, `servis`, `pembelian`, `retur`, `mutasi_kas`) menjadi partials per tab + filter bar `<x-ui.filter-chips>` + `<x-ui.data-table>` berkartu mobile.
4. **Harden `label-pengiriman-print.blade.php`:**
   - Naikkan ukuran font fungsional ke `>=11px` dan line-height `>=1.35x` agar seluruh 5 temuan Impeccable di file ini hilang total sambil tetap muat di ukuran label pengiriman.

**Target Acceptance Criteria Fase 1:**
- `0` tag `<style>` liar, `0` triplikasi DOM cart, `0` emoji di modul POS, `0` `transition-all` / `backdrop-blur`, seluruh tombol aksi/qty memenuhi minimal tap area `44x44px` (verified di `375px` dan tablet `768px`), shortcut `F2`/`F4`/`F6`/`Esc` berfungsi instan di desktop, dan seluruh tes fitur POS (`composer test`) lulus 100%.

---

### Fase 2 — Modul Marketplace & Web Konsumen (`marketplace`) — *[Prioritas Utama Pengguna #2]*

**Ruang Lingkup File (13 file / 8.189 baris):**
- Katalog & Produk: `shop-catalog.blade.php` (1.415 baris), `shop-detail.blade.php` (760 baris)
- Partials Katalog/Cart: `partials/{cart-quick-products,cart-quick-search,catalog-search-suggestions,product-image-preview}.blade.php` (355 baris gabungan)
- Transaksi & Akun Pelanggan: `cart-checkout.blade.php` (697 baris), `customer-account.blade.php` (1.713 baris)
- Layanan Servis & Edukasi: `booking-servis.blade.php` (367 baris), `estimasi-biaya-servis.blade.php` (155 baris), `panduan-index.blade.php` (212 baris), `panduan-detail.blade.php` (206 baris)
- Backoffice CMS Konsumen: `web-konsumen-settings.blade.php` (2.309 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
1. **`shop-catalog.blade.php` & Section Hero (`:208–595`):**
   - Hero menggunakan kotak gelap `#0F172A` `.dark-surface` di tengah halaman light storefront, dibebani 2 `backdrop-blur`, dot `animate-ping`/`animate-pulse`, gambar slider tanpa proteksi aspect-ratio ketat, `ease-in` leave, `group-hover:scale-105` tanpa gating perangkat pointer, serta kartu member 3-tier yang memakan **500–700px** tinggi layar ponsel sehingga daftar sparepart tenggelam jauh di bawah lipatan (*above-the-fold*).
   - Search bar sticky mobile memakai input `text-[15px]` (`:165`, menyebabkan iOS Safari zoom paksa) dan container `backdrop-blur-xl` (`:154`).
   - **Triplikasi DOM Katalog:** Daftar produk dirender 3 kali (`grid` `:983`, `list` `:1137`, `compact` `:1255`) dan memanggil `PricingService::resolve()` + `WebKonsumenService::formatStockDisplay()` di dalam loop `@forelse` di ketiga blok.
   - Tombol quick zoom gambar `w-7 h-7` (`:1006`, `28x28px` < 44px touch target).
2. **`customer-account.blade.php` (1.713 baris) & `cart-checkout.blade.php` (697 baris):**
   - Pencampuran dialog custom QRIS/VA pembayaran, 23 emoji, `transition-all`, serta checkout step yang kurang terstruktur di layar `375px` (rincian ongkir Biteship & pemilihan metode bayar Duitku/QRIS terlalu panjang digulir).
3. **`web-konsumen-settings.blade.php` (2.309 baris):**
   - CMS tab raksasa di backoffice tanpa partial split, masih memiliki tombol dengan `transition-all` dan `25` emoji.

**Evaluasi & Keputusan Redesain Section Hero Storefront (`shop-catalog.blade.php`):**

Untuk menjawab kebutuhan agar Section Hero tampil sempurna di semua perangkat tanpa merusak field CMS `$webConfig` & `$webBanners` yang dikelola admin di `web-konsumen-settings`, PRD ini mengevaluasi 3 pendekatan dan memilih **Opsi A** sebagai arsitektur utama:

| Opsi Hero | Deskripsi Konsep | Performa Mobile `375px` | Keputusan |
| --- | --- | --- | --- |
| **Opsi A: Compact Device & Part Finder Hero** | Hero permukaan terang yang koheren dengan tema storefront (bukan dark island `#0F172A`), tinggi kompak (`~240–300px` di mobile). Berisi **1 headline ringkas**, bar **Pencari Tipe HP & Sparepart (`Merk -> Tipe -> Cari SKU`)** langsung di atas lipatan, pill kategori cepat, dan **1 strip ringkas promo/keuntungan member** (atau slider `16:9` terukur saat mode `carousel_replace` / `banner_slider` aktif). | Produk baris pertama langsung terlihat / setengah guliran jempol dari atas layar. CLS `0`. | **DIPILIH (Default)** |
| **Opsi B: Editorial Split + Full Spec Showcase** | 2 kolom seimbang gambar produk + headline panjang + 4 stat card + 3-tier member card di kanan. | Terlalu tinggi di `375px`; mendorong katalog terlalu jauh ke bawah. | Ditolak untuk mobile |
| **Opsi C: Pure Promotional Carousel Only** | Hanya menampilkan gambar banner berganti-ganti tanpa alat pencocokan part. | Menyulitkan teknisi/pembeli yang langsung ingin cari part tipe HP tertentu saat slider promo tidak relevan. | Hanya aktif saat CMS memilih `carousel_replace` (diperbaiki aspect-ratio & control `44px`) |

**Aturan Kompatibilitas CMS Hero:** Semua key `$webConfig` (`hero_active`, `hero_display_mode`: `hero_standard` | `carousel_replace` | `hero_and_carousel`, `hero_bg_image`, `hero_bg_overlay`, `hero_badge_text`, `hero_headline`, `hero_subheadline`, `hero_features`, `hero_stats`, `hero_right_widget`) tetap didukung penuh:
- Saat `hero_bg_image` kosong: gunakan permukaan terang berkarakter (`bg-[var(--up-bg-surface)]` + garis teknis presisi subtle) yang menyatu alami dengan halaman.
- Saat `hero_bg_image` terisi: gunakan 1 overlay gradasi terarah (*directional scrim*) yang menjaga kontras teks `>= 4.5:1` tanpa `backdrop-blur` berat maupun kotak nested-card.
- Carousel: hentikan auto-slide saat `prefers-reduced-motion: reduce`, hover, atau interaksi touch; tombol navigasi minimal `44x44px`; indikator slide jelas tanpa `animate-ping`.

**Spesifikasi Perbaikan Lainnya di Fase 2:**
1. **Satukan Render Produk `shop-catalog`:** Ubah 3 blok terpisah (`grid`, `list`, `compact`) menjadi **1 loop tunggal** (`partials/product-card-item.blade.php` atau layout-switch wrapper CSS grid/list yang hanya merender mode aktif `@if`) serta hentikan panggilan berulang `PricingService`/`WebKonsumenService` di view dengan memindahkan precompute data tampilan sekali per koleksi paginasi.
2. **Perbaikan Search, Filter & Card Produk Mobile:** Input pencarian `text-base sm:text-sm` (`>=16px` di HP), filter merek/kategori/tipe HP masuk ke `<x-ui.drawer>` bawah/samping di mobile, tombol aksi/wishlist/zoom `44x44px` atau wrapper touch-target, rasio gambar terkunci `aspect-square` + `loading="lazy" decoding="async"`.
3. **Rebuild `shop-detail`, `cart-checkout`, `customer-account`:**
   - `shop-detail`: Galeri foto dapat di-swipe di mobile + bar "Tambah ke Keranjang / Beli" sticky di bawah pada `<768px` aman dari mobile dock; badge stok dan kompatibilitas model HP jelas tanpa emoji.
   - `cart-checkout`: Pecah ringkasan ongkir + kurir Biteship + ringkasan total menjadi sticky summary accordion di `<768px` sehingga tombol "Buat Pesanan & Bayar" selalu mudah dijangkau.
   - `customer-account`: Pecah tab `orders`, `services`, `profile`, `addresses`, `warranty`, `payments` ke partials; modal bayar QRIS/VA menggunakan `<x-ui.modal>` dengan `tabular-nums` dan tombol salin kode VA/QR download `>=44px`.
4. **Rebuild `booking-servis`, `estimasi-biaya-servis`, `panduan-*`, `web-konsumen-settings`:** Standarisasi typography `Read Mode` pada panduan (`max-w-prose`, leading `1.65`, kontras optimal) dan pecah `web-konsumen-settings.blade.php` (2.309 baris) menjadi partials per tab (`hero`, `banner`, `promo`, `kontak`, `kebijakan`, dll.).

**Target Acceptance Criteria Fase 2:**
- Hero di `375x812` menampilkan headline, input pencari part `>=16px`, dan kartu produk awal tanpa scroll berlebih; `0` triple product DOM, `0` backdrop-blur, `0` marquee/pulsing dot, `0` emoji UI, seluruh halaman Marketplace lulus Playwright 375/768/1440 tanpa overflow horizontal, serta `composer test` hijau.

---

### Fase 3 — Modul WMS, Master Produk, Stok, PO & Cetak (`wms`) — *[Prioritas Utama Pengguna #3]*

**Ruang Lingkup File (20 file / 19.546 baris — terbesar di repositori):**
- Dashboard & Master: `wms-dashboard.blade.php` (334 baris), `produk-tab.blade.php` (**5.858 baris**), `product-search-modal.blade.php` (564 baris)
- Operasional Gudang & Pengadaan: `stok-tab.blade.php` (345 baris), `po-tab.blade.php` (1.464 baris), `grn-tab.blade.php` (1.234 baris), `transfer-tab.blade.php` (497 baris), `opname-tab.blade.php` (762 baris), `cycle-count.blade.php` (726 baris), `return-pembelian-tab.blade.php` (1.029 baris), `histori-pengadaan-tab.blade.php` (616 baris), `monitoring-harga-tab.blade.php` (286 baris), `laporan-nomor-seri.blade.php` (69 baris)
- Import Massal: `import-export-page.blade.php` (**2.924 baris**), `import-foto-page.blade.php` (780 baris)
- Print & Barcode Label (5 file): `barcode-label.blade.php` (364 baris), `grn-print.blade.php` (403 baris), `po-print.blade.php` (439 baris), `po-print-penolakan.blade.php` (375 baris), `retur-pembelian-print.blade.php` (477 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
1. **`produk-tab.blade.php` (5.858 baris — paling membebani browser & operator):**
   - Memuat **10 overlay/modal inline** (`$showProdukModal`, `$showImportModal`, `$showEditProdukModal`, `$showQuickAddModal`, `$showBulkEditModal`, `$showSalinDataModal`, `showModalKamera`, `@include('partials.riwayat-modal')`, `$showInitialStokModal`, `$showFindReplaceModal`, lightbox `:5840`) menggunakan `fixed inset-0 ... bg-black/80 backdrop-blur-*` dengan z-index bertumpuk hingga `z-[9999]`, tanpa `<x-ui.modal>` maupun `role="dialog"`.
   - **UX Tabel yang Sesak:** Menanamkan **12+ popover filter inline di dalam header `<th>`** (`:687–1460`), 9+ `searchable-select` filter bersamaan, baris aksi berukuran `<40px`, 150 emoji, serta warna kondisi barang `$kondisiMeta` (`text-emerald-400`, `text-cyan-400` di `/15`) yang nyaris tidak terbaca saat tema terang aktif!
2. **`wms-dashboard.blade.php` (334 baris):**
   - Menduplikasi blok quick action menjadi dua markup berbeda untuk desktop (`hidden lg:flex`) dan mobile (`lg:hidden`), mencampur kelas bertabrakan (`bg-ink-950/95 dark:bg-ink-950/95 bg-white/95`), dan berisi 18 emoji.
3. **`import-export-page.blade.php` (2.924 baris) & Tab Operasional (`po-tab`, `grn-tab`, `return-pembelian-tab`, `opname-tab`, `cycle-count`):**
   - Total **499 emoji**, **48 `backdrop-blur`**, **50 animasi ping/pulse**, **38 raw `fixed inset-0` overlay**, dan `<style>` lokal di 5 file.
4. **17 Temuan Resmi Impeccable di Print & Barcode WMS:**
   - `barcode-label.blade.php`: `low-contrast` `2.6:1` (`#94a3b8` di `#ffffff`), 2x `dark-glow` (`#5b4fe9`), `tight-leading` `1.15x`, 4x `undersized-ui-text` (mode pratinjau web di layar vs kertas stiker thermal).
   - `grn-print.blade.php`: `low-contrast` `3.8:1` (`#ffffff` di `#059669`), `skipped-heading` (`<h1>` langsung `<h4>`).
   - `po-print.blade.php`: `low-contrast` `2.5:1` (`#ffffff` di `#10b981`), `skipped-heading`.
   - `po-print-penolakan.blade.php`: `low-contrast` `2.5:1`, `skipped-heading`, `side-tab` (`border-left: 4px + border-radius: 5px`).
   - `retur-pembelian-print.blade.php`: `all-caps-body` (334 karakter teks isi huruf kapital semua), `oversized-h1` (`224px` h1!).

**Spesifikasi Rebuild & Optimasi Fase 3:**
1. **Dekomposisi Total `produk-tab.blade.php` (`5.858` -> `< 350` baris orkestrator):**
   - Pisahkan ke `modules/wms/livewire/partials/produk/`:
     - `toolbar-filters.blade.php`: Search bar (`F2` fokus) + **1 tombol Filter Lanjutan (`<x-ui.drawer>`)** yang menampung filter Kategori, Brand Part, Merk/Tipe HP, Grade, Kondisi, Status Stok + tampilkan `<x-ui.filter-chips>` di bawah toolbar. **Hapus seluruh popover dropdown yang tertanam di dalam `<th>`!**
     - `bulk-action-bar.blade.php`: Action bar solid (`bg-[var(--up-bg-elevated)]`) di bawah layar mobile & sticky di desktop saat item terpilih.
     - `table-desktop.blade.php` & `cards-mobile.blade.php` (dirender kondisional/kompak tanpa duplikasi bloat; harga/HPP/stok memakai `tabular-nums`, badge kondisi memakai pasangan warna WCAG AA yang kontras di light & dark mode).
     - `modal-tambah.blade.php`, `modal-edit.blade.php`, `modal-import.blade.php`, `modal-quick-add.blade.php`, `modal-bulk-edit.blade.php`, `modal-salin-data.blade.php`, `modal-kamera.blade.php`, `modal-initial-stok.blade.php`, `modal-find-replace.blade.php`, `modal-lightbox.blade.php` — seluruhnya di dalam `@if($show...)` + `<x-ui.modal>` standar!
2. **Standarisasi Tab WMS & `import-export-page.blade.php`:**
   - Pecah `import-export-page` (2.924 baris) ke partials per tab (`import`, `atribut`, `foto`, `export`) + step wizard horizontal kompak yang muat di 375px tanpa wrap berantakan.
   - Refactor `wms-dashboard` agar tab dan quick-action hanya menggunakan **1 markup responsif** dengan `--up-*` tokens.
   - Refactor `po-tab`, `grn-tab`, `transfer-tab`, `opname-tab`, `cycle-count`, `return-pembelian-tab`, `histori-pengadaan-tab`, `monitoring-harga-tab`, `stok-tab`, `laporan-nomor-seri`, dan `product-search-modal` ke `<x-ui.data-table>`, `<x-ui.modal>`, `<x-ui.badge>`, dan `<x-ui.stock-gauge>`. Di mobile (`375px`), form PO/GRN/Opname menyusun baris item menjadi kartu input kuantitas dengan tombol `-`/`+` `>=44px` agar teknisi gudang bisa stock opname langsung dari HP.
3. **Perbaiki Seluruh 17 Temuan Impeccable Print & Label WMS:**
   - Ubah warna status cetak `#10b981`/`#059669` berteks putih menjadi badge cetak kontras tinggi (`bg #047857` / teks `#FFFFFF`, rasio `>= 5.4:1`, atau badge border gelap di kertas putih).
   - Urutkan hierarki cetak menjadi `<h1> -> <h2> -> <h3>`, hapus `text-transform: uppercase` pada paragraf >80 karakter (`retur-pembelian-print`), perbaiki `oversized-h1` (`retur-pembelian-print:278`) menjadi skala cetak wajar (`20px–24px`), ganti `side-tab` menjadi full border / header strip bersih, dan hapus `dark-glow` `#5b4fe9` dari preview layar `barcode-label` (pisahkan CSS `@media screen` preview ukuran terbaca `>=11px` vs `@media print` kontrak ukuran fisik label thermal/barcode!).

**Target Acceptance Criteria Fase 3:**
- `0` popover inside `<th>`, `0` nested-z-index `9999` hack, `0` temuan Impeccable di semua 20 file WMS (`17 -> 0`), `0` emoji UI, light-mode & dark-mode badge kontras `>= 4.5:1`, halaman Master Produk terasa ringkas, cepat diketik, dan nyaman difilter di `375px`, `768px`, dan `1440px`, serta semua tes WMS lulus.

---

### Fase 4 — Modul Servis, Kanban Teknisi & Tracking Publik (`servis`)

**Ruang Lingkup File (3 file / 4.267 baris + wrapper 1 baris `resources/views/servis/tracking-publik.blade.php`):**
- `servis-board.blade.php` (**3.374 baris**), `tracking-publik.blade.php` (767 baris), `komplain-dashboard.blade.php` (126 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `servis-board.blade.php` memiliki **14 modal overlay raw** (`$showTerimaModal`, `$showPelangganBaruModal`, `$showEstimasiModal`, `$showProgressModal`, `$showApproveModal`, detail modal `:1793`, `$showBayarModal`, `$showCariPartModal`, `$showIntakeBookingModal`, `$showBatalItemModal`, `$showBatalReturModal`, `$showGoodwillModal`, `$showKomplainModal`, `$showBatalModal`) seluruhnya tanpa `<x-ui.modal>` / `role="dialog"`, dilengkapi emoji `👁️`/`🔒`, 15 `backdrop-blur`, 30 emoji.
- Kanban 8-status pada layar HP (`375px`–`640px`) sangat sulit digeser horizontal saat sekaligus memindah/membuka tiket; butuh status-tab/chip selector + view daftar responsif yang efisien.
- `tracking-publik.blade.php` terkena **6 temuan Impeccable**: 5x `nested-cards` (kartu bertingkat-tingkat) dan `flat-type-hierarchy` (`h2/h3/h4` semua 16px). Halaman ini dilihat pelanggan publik dari HP via tautan WhatsApp untuk menyetujui estimasi biaya!

**Spesifikasi Rebuild & Optimasi Fase 4:**
- Pecah `servis-board.blade.php` ke orkestrator kanban/list + folder `partials/` untuk 14 modal memakai `@if($show...)` + `<x-ui.modal>` + `@teleport('body')`.
- Di mobile `<768px`, tambahkan switcher cepat **Chip Status (8 state mesin status servis)** atau mode Daftar Kompak sebagai default di layar sempit sehingga teknisi tidak perlu menggulir kanban horizontal panjang di HP; di desktop tetap multi-kolom kanban presisi tanpa horizontal scroll halaman keseluruhan (scroll internal area kanban saja).
- Pastikan integrasi `<x-ui.pattern-lock>` (sudah bebas purple gradient di Fase 0) nyaman disentuh dengan jari (`touch-action: none`) pada modal penerimaan unit & detail tiket.
- Redesign `tracking-publik.blade.php` dengan hirarki `Read + Trust`: hapus seluruh `nested-cards` dengan divider garis tipis & step timeline vertikal bersih, naikkan judul status utama ke `20px–24px` (`>=1.25x` body), tombol Persetujuan / Tolak Estimasi jelas `>=48px` di bagian bawah layar HP, `tabular-nums` untuk rincian part vs jasa, serta nol emoji.

**Target Acceptance Criteria Fase 4:**
- `0` temuan Impeccable (`6 -> 0`), 14 modal terisolasi lazy `<x-ui.modal>`, seluruh state transition & approval token test (`ServisStateMachineTest`, fitur tracking publik) lulus 100%, tidak ada horizontal overflow di `375px`.

---

### Fase 5 — Modul Dashboard Eksekutif & Operasional (`dashboard`)

**Ruang Lingkup File (1 file / 1.364 baris):** `dashboard-index.blade.php`

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- 29 kemunculan `transition-all`, 22 `<x-prism.*>`, 3 `backdrop-blur`, 2 animasi ping/pulse, hardcode `#4F46E5` pada titik grafik SVG (`:372`), mode edit layout widget (`showCustomizer`) memakai overlay fixed custom (`:1268`) dan berisiko CLS saat drag/toggle widget.

**Spesifikasi Rebuild & Optimasi Fase 5:**
- Pecah 6 bagian dashboard (`kpi_metrics`, `charts_omzet_kategori`, `operational_funnel`, `feed_transaksi_harga`, `analisis_penjualan`, `role_specific`, dan `customizer-drawer`) ke `modules/dashboard/livewire/partials/`.
- Migrasikan widget card ke `<x-ui.card>` tanpa shadow glow/stripe; sinkronkan warna grafik SVG ke CSS variable `--up-primary` & `--up-accent`.
- Pastikan KPI cards menggunakan grid adaptif (`grid-cols-2 md:grid-cols-4`), angka `tabular-nums` bebas potong di `320px–375px`, customizer berpindah ke `<x-ui.drawer>` yang bersih, serta `29` `transition-all` + `2` pulsing dots dihapus tuntas.

---

### Fase 6 — Modul HR, Absensi Kiosk & Payroll (`hr`)

**Ruang Lingkup File (10 file / 4.026 baris):**
- `absensi.blade.php` (638), `mobile-scan.blade.php` (210), `payroll.blade.php` (856), `livewire/karyawan-page.blade.php` (954), `bagi-hasil.blade.php` (383), `komisi-skema.blade.php` (189), `saya.blade.php` (351), `partials/slip-detail.blade.php` (57), `partials/slip-detail-empty.blade.php` (8), `slip-gaji-print.blade.php` (380)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `15` `backdrop-blur`, `6` `transition-all`, `6` animasi ping/pulse, `13` raw `fixed inset-0` overlays, `18` `<x-prism.*>`, `5` emoji; `slip-gaji-print.blade.php` terkena temuan Impeccable `overused-font` (`Instrument Sans` tanpa `Plus Jakarta Sans` / pairing).
- `mobile-scan.blade.php` berjalan di atas `mobile-kiosk` (kamera QR/selfie absensi & GPS) — butuh frame viewfinder stabil `100dvh`, indikator status GPS/kamera jujur tanpa animasi ping, serta tombol besar `>=48px` untuk kondisi pencahayaan toko/bengkel.

**Spesifikasi Rebuild & Optimasi Fase 6:**
- Refactor `mobile-scan` untuk kamera absensi low-end: batasi animasi, feedback status lokasi & konfirmasi check-in/out instan dan kontras tinggi.
- Refactor `saya.blade.php` (portal mandiri karyawan di HP): rapikan slip gaji, riwayat hadir, & ringkasan komisi sebagai mobile-first stacked cards dengan angka `tabular-nums`.
- Refactor `absensi`, `karyawan-page`, `payroll`, `bagi-hasil`, `komisi-skema` ke `<x-ui.data-table>` + `<x-ui.modal>`; perbaiki `slip-gaji-print` agar hierarki angka gaji/potongan sangat jernih dan bebas temuan Impeccable.

---

### Fase 7 — Modul Akunting, Buku Besar, Aset & Pajak (`akunting`)

**Ruang Lingkup File (4 file / 3.270 baris):**
- `akunting-dashboard.blade.php` (2.249 baris), `aset-register.blade.php` (591 baris), `laporan-pajak.blade.php` (105 baris), `laporan-pajak-print.blade.php` (325 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `akunting-dashboard.blade.php` menumpuk 11 tab finansial kompleks dalam 1 file (`laporan`, `jurnal`, `buku-besar`, `coa`, `piutang`, `utang`, `matching-kas`, `diagnosa-neraca`, `tutup-buku`, `neraca-saldo`, `rekonsiliasi-bank`).
- Tercatat `81` `<x-prism.*>`, `13` `backdrop-blur`, `16` `transition-all`, `13` raw `fixed inset-0`, `26` emoji, serta temuan Impeccable `tiny-text` (`11px` body text) pada `laporan-pajak-print.blade.php:195`.

**Spesifikasi Rebuild & Optimasi Fase 7:**
- Pecah 11 tab `akunting-dashboard.blade.php` ke partials di `modules/akunting/livewire/partials/`; jaga agar hanya tab aktif yang terender di DOM.
- Pada desktop: pertahankan struktur kolom akuntansi presisi (`Kode COA`, `Nama Akun`, `Debit`, `Kredit`, `Saldo` rata kanan `tabular-nums`, highlight selisih tidak seimbang dengan warna high-contrast); pada `<768px`: ringkas neraca/jurnal menjadi kartu baris yang mudah dibaca auditor/pemilik dari HP (dengan opsi horizontal-scroll terkendali khusus tabel komparasi multi-kolom).
- Naikkan ukuran font `laporan-pajak-print` ke `>=12px` body agar bebas temuan Impeccable `tiny-text`, dan migrasikan seluruh modal (`tutup-buku`, `rekonsiliasi`, `jurnal manual`, `aset-register`) ke `<x-ui.modal>`.

---

### Fase 8 — Modul CRM, Pelanggan, Tier & Pipeline Lead (`crm`)

**Ruang Lingkup File (2 file / 2.159 baris):**
- `crm-dashboard.blade.php` (1.633 baris), `lead-kanban.blade.php` (526 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `crm-dashboard` menggabungkan 3 tab panjang (`pelanggan`, `tier`, `broadcast`) dengan `52` emoji, `11` `backdrop-blur`, `11` raw `fixed inset-0`, dan `16` `<x-prism.*>`.
- `lead-kanban` menggunakan papan horizontal kanban tanpa navigasi cepat antar tahap prospek di layar sempit.

**Spesifikasi Rebuild & Optimasi Fase 8:**
- Pecah `crm-dashboard` menjadi partial per tab (`pelanggan`, `tier`, `broadcast`) + modal `<x-ui.modal>`; gunakan `<x-ui.tier-badge>` standar yang kontras di light & dark mode; hapus seluruh 52 emoji.
- Perbaiki `lead-kanban` agar di mobile `<768px` memakai switcher tahap pipeline (tab/pil kompak) sehingga kartu lead mudah dihubungi via tombol WhatsApp / telepon `>=44px`.

---

### Fase 9 — Modul Workflow & Pusat Approval (`workflow`)

**Ruang Lingkup File (1 file / 574 baris):** `approval-inbox.blade.php`

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- Mengandung hardcode warna Tailwind default (`gray-*`, `blue-*`) yang tidak mengikuti sistem palet `--up-*` maupun kontras dark/light Bremspace, `4` `backdrop-blur`, `4` raw `fixed inset-0` overlays, `15` emoji.

**Spesifikasi Rebuild & Optimasi Fase 9:**
- Pindahkan total ke token `--up-*` dan primitif `<x-ui.card>`, `<x-ui.badge>`, `<x-ui.data-table>`, serta `<x-ui.modal>` (konfirmasi Setujui / Tolak dengan input catatan wajib min `16px` di HP).
- Optimalkan alur manajer menyetujui PO/GRN/Cycle-Count/Payroll dari HP: kartu antrean persetujuan dengan nominal, pengaju, cabang, dan tombol Setujui/Tolak sejajar `48px` tinggi di bawah kartu.

---

### Fase 10 — Modul Report Center & Drilldown (`report`)

**Ruang Lingkup File (2 file / 733 baris):**
- `report-builder.blade.php` (357 baris), `drill-down.blade.php` (376 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- Masih memakai `9` `<x-prism.*>` (`glass-card`, `dual-scroll`, `prism-button`) dan `3` emoji, sementara filter periode/cabang bertumpuk di mobile tanpa drawer ringkas.

**Spesifikasi Rebuild & Optimasi Fase 10:**
- Gunakan `<x-ui.card>`, `<x-ui.data-table>`, `<x-ui.button>`, `<x-ui.drawer>` filter laporan di mobile, `tabular-nums` rata kanan untuk seluruh metrik finansial, dan indikator status job ekspor asinkron yang jelas tanpa memblokir antarmuka.

---

### Fase 11 — Modul RBAC, Pengaturan Sistem, Cabang, QRIS, Printer & Integrasi (`rbac`)

**Ruang Lingkup File (5 file / 9.385 baris — paling kompleks kedua di sistem):**
- `settings-rbac.blade.php` (**6.736 baris**, 14+ tab: `users`, `role`, `cabang`, `loyalitas`, `pajak`, `qris`, `printer`, `master_produk`, `export_import`, `master`, `integrasi` [WhatsApp/Fonnte/Wablas/OpenWA, Duitku, Biteship, Outbound Webhook], `database`, `audit`, `tema`, `keamanan`, `jaringan`)
- `setup-wizard.blade.php` (1.307 baris), `database-management.blade.php` (683 baris), `riwayat-aktivitas.blade.php` (549 baris), `session-management.blade.php` (95 baris)

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `settings-rbac.blade.php` adalah file terbesar di seluruh repo (**6.736 baris**), memiliki array indeks menu ber-emoji (`299` emoji total modul), **13 temuan Impeccable `tight-leading`**, **26 `backdrop-blur`**, **23 `transition-all`**, **12 pulsing dots**, **18 raw `fixed inset-0`**, dan **77 `<x-prism.*>`**.
- Matriks Permission Spatie (tab `role`) dan pengaturan `printer` / `integrasi` / `master_produk` sulit dinavigasi di layar tablet maupun HP.

**Spesifikasi Rebuild & Optimasi Fase 11:**
- **Pecah `settings-rbac.blade.php` (`6.736` -> `< 350` baris shell navigasi + search):** Ekstrak setiap tab menjadi file partial tersendiri di `modules/rbac/livewire/partials/settings/` (`users`, `role`, `cabang`, `loyalitas`, `pajak`, `qris`, `printer`, `master-produk`, `export-import`, `master-operasional`, `integrasi`, `database`, `audit`, `tema`, `keamanan`, `jaringan`).
- Ganti ikon string emoji di objek JS `menuItems` menjadi identifier ikon SVG Blade/komponen yang bersih.
- Pada mobile `<768px`, jadikan navigasi sub-modul/tab Settings menjadi **Menu Grid / Drawer Pengaturan** seperti Settings mobile modern (ketuk kategori -> masuk panel tab dengan tombol Kembali yang jelas, daripada tab pill horizontal berlapis-lapis).
- Perbaiki semua 13 temuan `tight-leading` di `:1329–1443`, refactor `setup-wizard` (hilangkan purple blobs & blur berat agar nyaman untuk onboarding awal di server 2GB), dan standarisasi `database-management`, `riwayat-aktivitas`, serta `session-management` menggunakan `<x-ui.*>`.

---

### Fase 12 — Modul Omnichannel Command Center (`omnichannel`)

**Ruang Lingkup File (1 file / 378 baris):** `omnichannel-command-center.blade.php`

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- Masih memakai `6` `<x-prism.*>`, `3` `backdrop-blur`, `3` raw `fixed inset-0`, `1` `transition-all`, `9` emoji.
- Daftar pesanan & pemetaan SKU omnichannel di desktop memakai tabel yang terpotong di layar kecil dan perlu tampilan kartu pesanan Shopee/channel yang rapi di HP.

**Spesifikasi Rebuild & Optimasi Fase 12:**
- Refactor ke `<x-ui.card>`, `<x-ui.data-table>`, `<x-ui.modal>`, `<x-ui.badge>` untuk status koneksi channel & antrean webhook marketplace. Pastikan setiap order marketplace di mobile menampilkan Badge Channel, Nomor Order, Status Stok/Fulfillment, dan aksi Sync/Process dengan `>=44px` hit target.

---

### Fase 13 — Modul Reseller & Komisi (`reseller`)

**Ruang Lingkup File (1 file / 488 baris):** `reseller-dashboard.blade.php`

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- Mengandung `6` `<x-prism.*>`, `15` emoji, `3` `transition-all`, `1` `backdrop-blur`, `1` animasi loop, serta pola top accent gradient AI-slop pada kartu metrik reseller.

**Spesifikasi Rebuild & Optimasi Fase 13:**
- Refactor menyeluruh ke `<x-ui.*>`, hilangkan semua emoji & top accent glow, sajikan tabel komisi & downline dengan angka `tabular-nums` rata kanan dan tampilan kartu detail komisi di HP.

---

### Fase 14 — Modul Pusat Notifikasi (`notifikasi`)

**Ruang Lingkup File (1 file / 383 baris):** `notification-center.blade.php`

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- Menggunakan `backdrop-blur-2xl` pada panel notifikasi, **8x `transition-all`**, dan **8x `animate-ping`/`animate-pulse`** pada badge & item notifikasi.

**Spesifikasi Rebuild & Optimasi Fase 14:**
- Hapus total `backdrop-blur-2xl`, `transition-all`, dan `animate-ping/pulse`. Jadikan notification bell popover di desktop sebagai dropdown crisp `origin-top-right` (`180ms` Emil curve), dan di mobile (`<640px`) tampil sebagai `<x-ui.drawer>` / bottom sheet yang mudah diketuk dengan tombol "Tandai Semua Dibaca" `>=44px`.

---

### Fase 15 — Modul Hybrid Sync & Final Cleanup Legacy (`sync` + Purge `<x-prism.*>`)

**Ruang Lingkup File (2 file / 459 baris + Cleanup Global):**
- `sync-dashboard.blade.php` (246 baris), `client-bootstrap.blade.php` (213 baris)
- **Pembersihan Akhir Global:** Hapus direktori/alias legacy `resources/views/components/prism/` setelah audit grep membuktikan `0` pemakaian tersisa di seluruh codebase.

**Hasil Audit & Kekurangan Kritis Saat Ini:**
- `sync` memiliki 0 komponen standar (`x-ui=0`, `x-prism=0`), 3 animasi loop (`ping`/`pulse`), copy URL contoh `uteparts.id` pada `client-bootstrap`, dan raw overlay.

**Spesifikasi Rebuild & Optimasi Fase 15:**
- Bangun ulang `sync-dashboard` & `client-bootstrap` memakai `<x-ui.card>`, `<x-ui.badge>`, `<x-ui.sync-badge>`, `<x-ui.button>`, `<x-ui.input>` dengan indikator Outbox/Inbox, konflik sinkronisasi, dan progress bootstrap yang jelas tanpa animasi pulse terus-menerus dan mengganti seluruh referensi brand menjadi **Bremspace**.
- Lakukan pembersihan akhir alias `<x-prism.*>` dan audit penuh lintas 146+ file.

---

## 8. Matriks Verifikasi, Protokol Playwright Snapshot & Definisi Selesai (DoD)

### 8.1 Status Kesiapan Perangkat Uji & Pengaturan Impeccable

- **Impeccable Engine & Hooks:** Telah terpasang **Impeccable v4.12.1 + engine v0.1.33** secara proyek (`.agents/`, `.gemini/`, `.opencode/`, `.codex/hooks.json`, `.gemini/settings.json`) dan `.impeccable/config.json` telah dikonfigurasi memindai ekstensi `.blade.php` menggunakan engine HTML.
- **Kesiapan Browser/Snapshot Saat PRD Disusun:** Pada host kerja saat ini belum terpasang binary Chromium/Playwright (`NO_MS_PLAYWRIGHT`) dan server HTTP lokal belum berjalan di dalam sandbox (`NO_LOCAL_HTTP`). Oleh karena itu, **sebelum memulai eksekusi Gate 1 Fase 0**, lingkungan runner/CI harus menyiapkan server lokal Laravel (`php artisan serve`) + Playwright Chromium agar visual snapshot otomatis dapat berjalan penuh.

### 8.2 Protokol Playwright Multi-Viewport & A11y (Wajib Setiap Akhir Fase)

Skrip verifikasi Playwright wajib mengambil dan memeriksa screenshot + DOM assertion pada skenario berikut:

1. **Matriks Viewport:**
   - **Mobile Sempit:** `320 x 568` (sanity check anti-clipping) & **`375 x 812`** (wajib screenshot + touch audit)
   - **Tablet / Kasir:** **`768 x 1024`** (wajib screenshot + keyboard/touch check)
   - **Desktop Workstation:** **`1440 x 900`** (wajib screenshot Dark & Light mode + `1280 x 800` check)
2. **Matriks Mode & Kondisi:**
   - Light Mode & Dark Mode (minimal di `/shop`, `/app/pos`, `/app/wms`, `/app/dashboard`).
   - Kondisi `reducedMotion: 'reduce'` (memverifikasi `prefers-reduced-motion` mematikan seluruh transisi/auto-slide).
3. **Asserts Otomatis Lulus / Gagal:**
   - `document.documentElement.scrollWidth <= window.innerWidth` (`0` overflow horizontal halaman).
   - Semua kontrol interaktif kasat mata di mobile memiliki `getBoundingClientRect().height >= 44` (atau wrapper touch target `>= 44px`).
   - Semua `<input>`/`<select>`/`<textarea>` di `<768px` memiliki `parseFloat(getComputedStyle(el).fontSize) >= 16`.
   - Tidak ada modal yang ter-klip di luar viewport atau kehilangan fokus saat tombol `Escape` ditekan.

### 8.3 Target Metrik Akhir Global (Setelah Fase 15 Selesai)

| Indikator Audit | Baseline Saat Ini | Target Setelah Fase 15 |
| --- | ---: | ---: |
| Pemakaian `<x-prism.*>` (opening tags) | 385 | **0** (100% `<x-ui.*>`) |
| Kemunculan `backdrop-blur*` | 241 | **0** |
| Kemunculan `transition-all` | 199 | **0** |
| Loop animasi dekoratif (`ping`, `pulse`, `bounce`, `marquee`) | 152 | **0** (kecuali skeleton saat `wire:loading`) |
| Emoji Unicode pada elemen UI / kontrol | 1.289 | **0** |
| Raw `fixed inset-0` tanpa `<x-ui.modal>`/`drawer` | 171 | **0** |
| Temuan `impeccable detect --json` | 62 | **0** |
| File `.blade.php` > 1.000 baris tanpa pecah partials | 18 file raksasa (maks 6.736 baris) | **0** (setiap file orkestrator/partial modular `<= 450` baris) |
| Suite tes backend (`composer test`) & formatter (`pint --test`) | Harus hijau sebelum & sesudah | **100% Hijau (Zero Regresi)** |
| Sisa branding `Ute Parts` / `UTEParts` di UI & manifest | Ada (manifest, auth, kiosk, sync) | **0** (100% **Bremspace**) |
