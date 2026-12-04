# PRD — Fitur Kode Voucher & Promo Terintegrasi (CRM, POS, Marketplace, Servis, Akunting & Broadcast)

**Versi:** 1.0  
**Tanggal:** 2026-12-04  
**Status:** READY FOR IMPLEMENTATION PLANNING  
**Identitas Produk:** Bremspace ERP (White-label)  
**Target Sistem:** Laravel 13 (PHP 8.4+), TALL Stack (Livewire 4, Alpine.js, Tailwind 4), MySQL 8 / SQLite `:memory:`, VPS Linux 2GB+ RAM (`database` queue driver)  
**Dokumen Terkait:**
- `docs/prd/PRD-Backend-UteParts.md`
- `docs/prd/PRD-Frontend-UteParts.md`
- `DESIGN.md`
- `docs/prd/PRD-Audit-Review-ERP-Gaps.md`

---

## 1. Executive Summary & Tujuan Bisnis

Fitur **Kode Voucher & Promo Terintegrasi** memungkinkan tim **Marketing**, **Manager Cabang (`admin-toko`)**, dan **Owner / Super Admin** membuat, mengelola, mendistribusikan, dan melacak performa voucher diskon (potongan nominal `Rp` maupun persentase `%`) dari modul CRM secara terpusat.

Setiap voucher menghasilkan **Kode Kata** (mudah dibaca/diketik) dan **QR Code** (format URL pintar `/v/{kode}`) yang dapat:
1. **Di-scan atau diinput langsung oleh Kasir di POS** (baik lewat barcode scanner gun, kamera QR, maupun input manual) untuk klaim instan.
2. **Disebarkan ke Member** melalui CRM Broadcast (WhatsApp, Email, In-App) dan tampil pada portal akun member (`/account`).
3. **Disebarkan ke Non-Member melalui Media Sosial** (Instagram, TikTok, WhatsApp Status, Poster Meja Kasir) lengkap dengan halaman landing publik `/v/{kode}` yang berfungsi sebagai mesin **Lead Capture** otomatis ke CRM.
4. **Dipakai lintas kanal** di **POS Kasir**, **Web Marketplace**, dan **Pembayaran Tiket Servis**, sambil tetap menjaga integritas Margin Guard, PPN, Jurnal Akunting, Retur/Void, dan Sinkronisasi Hybrid Cloud–Client.

### Prinsip Marketing & Konversi yang Diterapkan
- **Rule of 100 (Framing Nilai Diskon):** CRM memberi preview saran tampilan copywriting otomatis — potongan persentase (`%`) terasa lebih menarik untuk item/keranjang bernilai di bawah Rp 100.000, sedangkan potongan nominal (`Rp`) terasa lebih besar untuk keranjang bernilai besar.
- **Urgency & Scarcity Terkendali:** Menampilkan sisa kuota dan hitung mundur masa berlaku pada halaman publik `/v/{kode}` dan kartu promo sosmed.
- **Lead Capture Non-Member:** Konsumen sosmed non-member yang mengklaim di kasir atau menyimpan voucher dari landing page wajib mengisi Nama + Nomor WhatsApp, mengubah audiens anonim menjadi prospek/pelanggan terdata di CRM.
- **Zero-Friction Dual-Purpose QR:** Satu QR Code berisi URL `https://<domain>/v/{kode}`. Jika di-scan oleh HP konsumen di sosmed/poster, otomatis membuka halaman promo cantik; jika di-scan oleh kasir di POS, `ScanResolverService` otomatis mengekstrak `{kode}` dan menerapkannya ke keranjang transaksi.

---

## 2. Audit Celah & Penyesuaian Sistem Eksisting (Gap Analysis)

Berdasarkan inspeksi langsung terhadap codebase aktual, ditemukan sejumlah celah kritis yang wajib ditangani oleh implementasi fitur ini:

| ID Celah | Lokasi di Codebase | Kondisi Saat Ini | Solusi Wajib di PRD |
|---|---|---|---|
| **GAP-VCR-01** | `app/Modules/Crm/Livewire/CrmDashboard.php` (`L1020`), `resources/views/modules/crm/livewire/partials/tab-broadcast.blade.php`, `modals-tier-broadcast.blade.php` | `tab-broadcast.blade.php` hanya tabel read-only tanpa log penerima (padahal `BroadcastService::logPengiriman()` sudah ada). Modal broadcast belum punya pemilih voucher, belum ada preview jumlah target vs kuota, belum ada UI jadwal kirim (`dijadwalkan_at` sudah ada di `KampanyeBroadcast`), `CrmDashboard` masih menambahkan prefix hardcoded `"[Broadcast] "` pada pesan WA, dan `kirimSekarang()` dieksekusi sinkron di request Livewire. | Upgrade total `tab-broadcast.blade.php` & modal broadcast: integrasi pemilih voucher, sisip placeholder variabel (`{kode_voucher}`, dll.), validasi target vs kuota, jadwal kirim, modal log penerima, hapus prefix `"[Broadcast] "`, dan dispatch batch via Queue Job. |
| **GAP-VCR-02** | `database/migrations/2026_11_15_200000_create_vouchers_table.php`, `app/Modules/Servis/Models/Voucher.php`, `ServisService.php` | Tabel `vouchers` sudah dipakai khusus **Voucher Goodwill Servis** (auto-potong di servis berikutnya, tersinkron di `BackofficeSyncRegistry`). | Jangan merusak tabel/alur Goodwill yang berjalan. Buat skema kampanye promo baru (`voucher_campaigns`, `voucher_codes`, `voucher_redemptions`) dan satukan pintu scan di `ScanResolverService` agar kasir bisa scan baik kode promo maupun kode goodwill `VCR-*` dari satu input yang sama. |
| **GAP-VCR-03** | `app/Modules/Pos/Services/ReturnPenjualanService.php` (`L166-178`) | `$diskonHeader` menghitung `diskon_nominal + diskon_partai + diskon_poin + diskon_persen`. Jika transaksi memakai voucher dan diretur, refund bisa melebihi uang yang dibayar konsumen. | Tambahkan kolom `diskon_voucher` pada `transaksi` dan wajib masukkan ke `$diskonHeader` di `ReturnPenjualanService` serta `StrukTransaksiService::build()`. |
| **GAP-VCR-04** | `app/Modules/Pos/Services/TransaksiVoidService.php` | Void membalik stok, poin, dan jurnal, namun belum membalik klaim voucher. | Saat transaksi di-void penuh, status `VoucherRedemption` diubah menjadi `dibatalkan` dan kuota `voucher_campaigns.kuota_terpakai` / `voucher_codes.status` otomatis dikembalikan. |
| **GAP-VCR-05** | `app/Modules/Marketplace/Services/OrderService.php` & `DuitkuPaymentProcessor.php` | Order Marketplace berstatus `menunggu_pembayaran` hingga Duitku dibayar atau `expires_at` lewat. Tanpa mekanisme *hold*, 1 voucher berkuota 1 bisa dipakai bersamaan di Marketplace dan POS. | Terapkan status redemption `reserved` saat order dibuat; menjadi `claimed` saat lunas (`DuitkuPaymentProcessor`), dan otomatis `released` saat order batal/kadaluarsa. |
| **GAP-VCR-06** | `app/Modules/Pos/Livewire/PosKasir.php` (`L1370-1423`) & `ScanResolverService.php` | `PosKasir::scanEnter()` langsung memanggil `resolveProduct()` dan menolak input yang bukan produk. | Tambahkan deteksi voucher di `ScanResolverService` sebelum fallback not-found, serta simpan state voucher pada fitur Park/Draft transaksi POS (dengan re-validasi saat di-resume). |
| **GAP-VCR-07** | `app/Modules/Pos/Livewire/PosKasir.php` (4.200+ baris) & `CrmDashboard.php` (1.110+ baris) | Kedua komponen sudah berukuran sangat besar (*God Component*, lihat `PRD-Audit-Review-ERP-Gaps.md`). | Pecah UI manajemen voucher menjadi Livewire component tersendiri (`VoucherManager`) yang dirender pada tab CRM, dan isolasi logika POS ke trait/service khusus (`VoucherService`, `ManagesVoucherPos`). |
| **GAP-VCR-08** | `app/Modules/Pos/Services/PosOfflineSyncService.php` | POS mendukung transaksi offline. Klaim voucher promo saat offline berisiko melampaui kuota global antar cabang. | Klaim voucher promo di POS **wajib online** (validasi real-time ke server). Jika terminal POS sedang offline, tombol/scan voucher promo menampilkan pesan informatif bahwa klaim voucher memerlukan koneksi internet. |
| **GAP-VCR-09** | `app/Modules/Rbac/Services/RbacBootstrapService.php` & `resources/views/layouts/backoffice.blade.php` | `admin-toko` (Manager Cabang) baru punya `crm.view` sehingga belum bisa membuat voucher cabangnya sendiri. Menu sidebar CRM belum punya entri Voucher. | Tambahkan permission granular `voucher.view`, `voucher.create`, `voucher.edit`, `voucher.delete`, `voucher.approve` dan pasang ke `RbacBootstrapService` + menu sidebar `/app/crm/voucher`. |

---

## 3. Kamus Data & Skema Basis Data

### 3.1 Tabel Baru: `voucher_campaigns`
Master kampanye/aturan voucher yang dibuat di CRM.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigint unsigned PK` | ID kampanye |
| `kode_prefix` | `varchar(30) nullable` | Prefix untuk batch unik (mis. `BREM`), atau null jika `single_public` |
| `kode_utama` | `varchar(40) nullable unique` | Kode kata publik (uppercase alfanumerik, mis. `BREMLEBARAN20`) untuk mode `single_public` |
| `nama` | `varchar(150)` | Nama kampanye internal (mis. `Promo Gajian Desember IG`) |
| `deskripsi` | `text nullable` | Syarat & ketentuan singkat yang tampil di struk/landing page |
| `mode_kode` | `enum('single_public','unique_batch')` | `single_public` (1 kode ramai-ramai) atau `unique_batch` (banyak kode unik personal) |
| `tipe_potongan` | `enum('nominal','persen')` | Jenis potongan harga |
| `nilai_potongan` | `decimal(12,2)` | Nilai Rp atau persentase (`1..100`) |
| `max_diskon_nominal` | `decimal(12,2) nullable` | Batas maksimal potongan Rp (sangat disarankan/opsional wajib untuk tipe `persen`) |
| `min_belanja` | `decimal(12,2) default 0` | Minimal subtotal keranjang sebelum voucher berlaku |
| `kuota_total` | `integer unsigned nullable` | Batas total klaim seluruh transaksi (`null` = tidak terbatas untuk single_public; otomatis = jumlah kode untuk `unique_batch`) |
| `kuota_terpakai` | `integer unsigned default 0` | Counter pemakaian sukses + reserved aktif |
| `batas_per_pelanggan` | `integer unsigned default 1` | Maksimal klaim per pelanggan / nomor HP |
| `target_audiens` | `enum('semua','member_only','non_member_only','tier_tertentu')` | Pembatasan status keanggotaan |
| `target_tier_ids` | `json nullable` | Array `tier_membership_id` yang diizinkan jika `tier_tertentu` |
| `izinkan_reseller_agen` | `boolean default false` | Apakah Reseller/Agen boleh memakai voucher ini |
| `bisa_digabung_tier` | `boolean default false` | Stackable dengan harga tier member |
| `bisa_digabung_partai` | `boolean default false` | Stackable dengan diskon harga partai |
| `bisa_digabung_poin` | `boolean default false` | Stackable dengan tukar poin loyalty |
| `kanal_berlaku` | `json` | Array kanal yang diizinkan, mis. `["pos","marketplace","servis"]` |
| `cabang_ids` | `json nullable` | `null` = semua cabang; array `cabang_id` = terbatas cabang tertentu |
| `kategori_ids` | `json nullable` | `null` = semua produk/jasa; array ID kategori yang memenuhi syarat |
| `produk_ids` | `json nullable` | `null` = semua produk; array `produk_id` inklusif |
| `exclude_produk_ids` | `json nullable` | Daftar `produk_id` yang dikecualikan dari perhitungan voucher (mis. barang cuci gudang/margin tipis) |
| `khusus_pelanggan_baru` | `boolean default false` | Hanya berlaku untuk pelanggan yang belum pernah punya transaksi lunas/selesai |
| `sumber_kampanye` | `varchar(50) nullable` | Tag sumber distribusi (`instagram`, `tiktok`, `wa_broadcast`, `email`, `offline_poster`, `influencer`) |
| `mulai_at` | `timestamp` | Waktu mulai berlaku |
| `berakhir_at` | `timestamp` | Waktu kedaluwarsa |
| `hari_berlaku` | `json nullable` | Opsional pembatasan hari (`[1..7]`), mis. Promo Weekend |
| `jam_mulai` | `time nullable` | Opsional pembatasan jam (*Happy Hour*), mis. `13:00:00` |
| `jam_selesai` | `time nullable` | Opsional pembatasan jam selesai, mis. `16:00:00` |
| `status` | `enum('draft','menunggu_approval','aktif','dijeda','ditolak','kadaluarsa')` | Status siklus hidup kampanye |
| `melewati_margin_guard` | `boolean default false` | Penanda otomatis jika melebihi plafon aman `KonfigurasiService` |
| `created_by` | `foreignId (users)` | Pembuat kampanye |
| `cabang_pembuat_id` | `foreignId nullable (cabangs)` | Cabang asal pembuat (untuk scoping `admin-toko`) |
| `approved_by` | `foreignId nullable (users)` | Owner/Super Admin yang menyetujui |
| `approved_at` | `timestamp nullable` | Waktu persetujuan |
| `catatan_approval` | `varchar(255) nullable` | Catatan setuju/tolak |
| `timestamps` | — | `created_at`, `updated_at` |

### 3.2 Tabel Baru: `voucher_codes`
Menyimpan daftar kode unik (mode `unique_batch`) maupun representasi kode tunggal (mode `single_public`) agar pencarian scan 1 query konsisten.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigint unsigned PK` | ID kode |
| `voucher_campaign_id` | `foreignId -> voucher_campaigns` | Relasi induk kampanye |
| `kode` | `varchar(40) unique` | Kode kata/alfanumerik unik (index unik) |
| `assigned_pelanggan_id` | `foreignId nullable -> pelanggan` | Jika dibagikan khusus ke member tertentu (personal) |
| `max_pakai` | `integer unsigned nullable` | `1` untuk kode unik personal; atau `null` mengikuti `kuota_total` kampanye |
| `terpakai_count` | `integer unsigned default 0` | Jumlah pemakaian sukses/reserved pada kode ini |
| `status` | `enum('aktif','terpakai','nonaktif')` | Status kode |
| `diklaim_at` | `timestamp nullable` | Waktu pertama kali dipakai |
| `timestamps` | — | `created_at`, `updated_at` |

### 3.3 Tabel Baru: `voucher_redemptions`
Audit trail & anti-double-claim setiap pemakaian voucher di seluruh kanal.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `bigint unsigned PK` | ID klaim |
| `voucher_campaign_id` | `foreignId -> voucher_campaigns` | Kampanye terkait |
| `voucher_code_id` | `foreignId -> voucher_codes` | Kode spesifik yang diklaim |
| `kode_dipakai` | `varchar(40)` | Snapshot string kode |
| `kanal` | `enum('pos','marketplace','servis')` | Kanal transaksi |
| `transaksi_id` | `foreignId nullable -> transaksi` | Relasi ke transaksi POS / Marketplace |
| `tiket_servis_id` | `foreignId nullable -> tiket_servis` | Relasi ke tiket servis |
| `cabang_id` | `foreignId -> cabangs` | Cabang tempat klaim terjadi |
| `pelanggan_id` | `foreignId nullable -> pelanggan` | Pelanggan/Member (atau Pelanggan baru hasil lead capture) |
| `klaim_nama` | `varchar(120) nullable` | Snapshot nama pengklaim (wajib terisi untuk non-member) |
| `klaim_telepon` | `varchar(30) nullable` | Nomor HP terstandar (`628...`) sebagai kunci anti-double-claim non-member |
| `subtotal_sebelum_voucher` | `decimal(14,2)` | Dasar perhitungan nilai diskon |
| `nilai_diskon` | `decimal(14,2)` | Nilai potongan Rp aktual yang diberikan |
| `status` | `enum('reserved','claimed','released','dibatalkan')` | `reserved` (checkout online menunggu bayar), `claimed` (lunas/selesai), `released` (order online batal/expired), `dibatalkan` (void POS) |
| `kasir_id` | `foreignId nullable -> users` | Staf yang memproses (jika POS/Servis) |
| `reserved_until` | `timestamp nullable` | Batas waktu reservasi untuk Marketplace |
| `claimed_at` | `timestamp nullable` | Waktu konfirmasi lunas |
| `timestamps` | — | `created_at`, `updated_at` |

**Indeks Kinerja Wajib:**
- `voucher_redemptions`: composite index `(voucher_campaign_id, pelanggan_id, status)` dan `(voucher_campaign_id, klaim_telepon, status)` untuk pengecekan cepat batas pemakaian per pelanggan/HP.
- `voucher_redemptions`: index `(transaksi_id)` dan `(tiket_servis_id)` untuk void/expiry lookup.

### 3.4 Ekstensi Tabel Eksisting
1. **`transaksi`**:
   - `voucher_campaign_id` (`nullable`, index)
   - `voucher_code_id` (`nullable`)
   - `voucher_kode` (`varchar(40) nullable`) — snapshot kode untuk cetak ulang struk
   - `diskon_voucher` (`decimal(14,2) default 0`)
2. **`tiket_servis`**:
   - `promo_voucher_code_id` (`nullable`)
   - `promo_voucher_kode` (`varchar(40) nullable`)
   - `diskon_voucher_promo` (`decimal(14,2) default 0`) *(terpisah dari voucher goodwill `Voucher` agar keduanya dapat terlacak bersih)*
3. **`kampanye_broadcast`**:
   - `voucher_campaign_id` (`nullable`, foreignId ke `voucher_campaigns`)

---

## 4. RBAC & Tata Kelola Approval

### 4.1 Permission Baru (`RbacBootstrapService.php`)
Tambahkan 5 permission berikut ke katalog `RbacBootstrapService::permissions()`:
- `voucher.view` — Melihat daftar voucher, analitik, dan QR code.
- `voucher.create` — Membuat kampanye voucher & generate kode.
- `voucher.edit` — Mengubah masa berlaku, kuota, pause/resume voucher.
- `voucher.delete` — Menghapus voucher berstatus `draft` atau menonaktifkan kampanye.
- `voucher.approve` — Menyetujui atau menolak pengajuan voucher yang melebihi batas plafon/Margin Guard.

### 4.2 Matriks Role Default

| Role | Hak Akses Voucher | Pembatasan Scope |
|---|---|---|
| `super-admin`, `owner` | Semua (`view`, `create`, `edit`, `delete`, `approve`) | Seluruh cabang, bebas batas plafon (otomatis `aktif`) |
| `marketing` | `voucher.view`, `voucher.create`, `voucher.edit`, `voucher.delete` | Seluruh cabang; wajib approval Owner jika melewati plafon/Margin Guard |
| `admin-toko` (Manager Cabang) | `voucher.view`, `voucher.create`, `voucher.edit` | **Hanya cabang miliknya** (`cabang_ids` otomatis dikunci ke cabang aktif / cabang yang ditugaskan); tidak bisa membuat voucher lintas cabang; wajib approval Owner jika melewati plafon |
| `kasir`, `teknisi` | Hanya klaim/scan di POS & Servis (tidak bisa buat/ubah voucher di CRM) | Cabang aktif |
| `finance` | `voucher.view` (read-only audit & laporan akunting) | Seluruh cabang |

### 4.3 Mekanisme Guardrail & Workflow Approval
1. **Konfigurasi Plafon Aman (di `KonfigurasiService`):**
   - `voucher_auto_approve_max_persen` (default: `15%`)
   - `voucher_auto_approve_max_nominal` (default: `Rp 100.000`)
   - `voucher_wajib_approval_jika_margin_warning` (default: `true`)
2. **Integrasi `ApprovalService`:**
   - Saat `marketing` atau `admin-toko` membuat/mengaktifkan voucher yang nilainya melebihi plafon di atas **atau** memicu peringatan *Margin Guard* (`KonfigurasiService::getRingkasanPotonganSistem()`), status kampanye otomatis disetel ke `menunggu_approval` dan memanggil `ApprovalService::ajukan('voucher_campaign', $campaign->id, ...)`.
   - Owner menerima notifikasi antrian (In-App + WA) dan dapat menyetujui/menolak melalui **Inbox Workflow** (`/app/workflow`) maupun langsung dari tab Voucher di CRM.
   - Pembuat tidak dapat menyetujui pengajuannya sendiri (*four-eyes principle*, kecuali role `owner`/`super-admin`).

---

## 5. Aturan Bisnis Lengkap

### 5.1 Pembuatan & Generasi Kode + QR
1. **Mode `single_public` (Untuk Sosmed / Poster / Promo Umum):**
   - Pembuat dapat mengetik kode kata custom (mis. `BREMLEBARAN`, `SERVISHEMAT25`) atau klik **"Generate Kata Acak"** (format readable tanpa karakter ambigu `0/O`, `1/I/L`, mis. `BREM-7K9M`).
   - Normalisasi otomatis: `strtoupper(trim($kode))`, hanya izinkan `A-Z`, `0-9`, `-`, `_` (4–30 karakter).
   - Validasi unik lintas `voucher_codes.kode` **dan** `vouchers.kode` (goodwill) agar tidak pernah bentrok saat di-scan.
2. **Mode `unique_batch` (Untuk Member VIP / Influencer / Broadcast Personal):**
   - Pembuat menentukan `kode_prefix` (opsional, mis. `VIP`) dan `jumlah_kode` (maksimal `5.000` kode per batch; untuk batch > `200` kode, generasi berjalan asinkron via Queue Job agar request ringan pada server 2GB RAM).
   - Sistem men-generate N baris di `voucher_codes` dengan `max_pakai = 1`.
   - Tersedia tombol **Export CSV/Excel** daftar kode + URL QR untuk dibagikan ke influencer atau dicetak massal.
3. **Generasi QR Code (`QrCodeService`):**
   - Payload QR **bukan teks mentah semata**, melainkan URL pintar:
     `{APP_URL}/v/{kode}` (contoh: `https://bremspace.com/v/BREMHEMAT20`).
   - Alasan arsitektur:
     - **Di-scan kamera HP konsumen dari Instagram/Poster:** langsung membuka halaman Landing Page `/v/{kode}` yang menampilkan promo, cabang berlaku, S&K, dan CTA klaim.
     - **Di-scan Kasir lewat Scanner Gun / Kamera POS:** `ScanResolverService` mengenali path `/v/{kode}` dan langsung mengekstrak `{kode}` tanpa perlu membuka browser.

### 5.2 Validasi Klaim Voucher (Single Source of Truth: `VoucherService::validateAndCalculate()`)
Seluruh kanal (`POS`, `Marketplace`, `Servis`) **wajib** memanggil satu service terpusat ini sebelum menghitung diskon. Urutan pemeriksaan (fail-fast dengan pesan error Bahasa Indonesia spesifik):

1. **Resolusi Kode:** Cek apakah kode ada di `voucher_codes`. (Jika di POS/Servis dan kode berpola goodwill `VCR-*`, delegasikan ke handler Goodwill Servis `App\Modules\Servis\Models\Voucher`).
2. **Status Kampanye & Kode:** Pastikan kampanye berstatus `aktif` dan kode berstatus `aktif`.
   - Pesan jika `menunggu_approval`/`draft`/`dijeda`: *"Voucher '{kode}' belum aktif atau sedang dijeda."*
3. **Masa Berlaku & Jadwal Jam/Hari:**
   - Cek `now()->between($mulai_at, $berakhir_at)`.
   - Jika `hari_berlaku` diset, cek `now()->dayOfWeekIso`.
   - Jika `jam_mulai` & `jam_selesai` diset, cek rentang waktu saat ini.
   - Pesan: *"Voucher '{kode}' sudah kedaluwarsa atau belum memasuki jadwal berlaku."*
4. **Kanal & Cabang:**
   - Cek apakah kanal saat ini (`pos` | `marketplace` | `servis`) ada di `kanal_berlaku`.
   - Cek apakah `cabang_id` transaksi ada di `cabang_ids` (jika `cabang_ids !== null`).
5. **Kuota Global & Kode:**
   - Cek `kuota_terpakai < kuota_total` (jika `kuota_total !== null`) dan `terpakai_count < max_pakai` (jika `max_pakai !== null`).
   - Pesan: *"Kuota voucher '{kode}' sudah habis."*
6. **Target Audiens & Kepemilikan Kode:**
   - Jika `assigned_pelanggan_id` terisi, wajib cocok dengan `pelanggan_id` transaksi.
   - Jika `target_audiens = 'member_only'`, wajib memilih pelanggan terdaftar berstatus `aktif`/`approved`.
   - Jika `target_audiens = 'non_member_only'`, tolak jika pelanggan sudah terdaftar sebagai member lama.
   - Jika `target_audiens = 'tier_tertentu'`, wajib punya `tier_membership_id` yang cocok.
   - Jika `izinkan_reseller_agen = false`, tolak jika `pelanggan->is_reseller` atau `tipe_konsumen` adalah `reseller`/`agen`.
   - Jika `khusus_pelanggan_baru = true`, cek apakah `pelanggan_id` (atau nomor HP tersebut) belum memiliki `Transaksi` berstatus `selesai`/`lunas` sebelumnya.
7. **Identitas Non-Member & Anti-Double-Claim (`batas_per_pelanggan`):**
   - Jika transaksi di POS berasal dari **non-member** (pelanggan umum walk-in dari sosmed), kasir **wajib** mengisi input **Nama & Nomor HP/WA** pada modal klaim voucher (atau form pelanggan cepat). Nomor HP dinormalisasi lewat `NomorTeleponIndonesia::standar()`.
   - Sistem menghitung jumlah `voucher_redemptions` berstatus `reserved` atau `claimed` untuk `voucher_campaign_id` yang sama berdasarkan `pelanggan_id` (jika member) **atau** `klaim_telepon` (jika non-member). Jika `>= batas_per_pelanggan`, tolak: *"Nomor HP/akun ini sudah mencapai batas maksimal pemakaian voucher '{kode}'."*
   - *Lead Capture Otomatis:* Jika nomor HP non-member belum ada di tabel `pelanggan`, sistem saat checkout sukses otomatis mencatatnya sebagai Pelanggan baru (`status = 'aktif'`, `tipe_konsumen = 'retail'`, sumber catatan `Lead Voucher {kode}`) atau memperbarui data kontak CRM tanpa menghambat transaksi kasir.
8. **Produk / Kategori Eligible & Minimal Belanja:**
   - Hitung `eligibleSubtotal` dari item keranjang yang tidak termasuk `exclude_produk_ids` dan cocok dengan filter `kategori_ids`/`produk_ids` (jika diset).
   - Jika `eligibleSubtotal <= 0`: *"Tidak ada produk/jasa di keranjang yang memenuhi syarat voucher '{kode}'."*
   - Jika `eligibleSubtotal < min_belanja`: *"Minimal belanja untuk voucher '{kode}' adalah Rp {min_belanja} (kurang Rp {selisih})."*
9. **Kalkulasi Potongan & Stacking Policy:**
   - Jika `bisa_digabung_tier = false` dan transaksi mendapat diskon harga tier member, beri tahu kasir/konsumen bahwa sistem memilih skema terbaik atau menolak penggabungan sesuai aturan voucher (konfigurasi di `VoucherService` menggunakan aturan eksplisit: tolak dengan pesan jelas *"Voucher ini tidak dapat digabung dengan harga tier member/reseller"* atau *"tidak dapat digabung dengan tukar poin/diskon partai"* agar tidak membingungkan).
   - Hitung potongan:
     - `nominal`: `min($eligibleSubtotal, $nilai_potongan)`
     - `persen`: `$raw = round($eligibleSubtotal * ($nilai_potongan / 100), 2);` lalu jika `$max_diskon_nominal > 0`, `min($raw, $max_diskon_nominal)`.
   - Pastikan total semua potongan (`diskon_partai + diskon_voucher + diskon_poin + diskon_manual`) tidak pernah melebihi `subtotal` (`total >= 0`).

### 5.3 Urutan Precedence Perhitungan Harga & Pajak
Agar selaras 100% dengan `PajakService::hitungPenjualan()` di POS dan Marketplace:
1. Harga Satuan Item (Retail atau Harga Tier sesuai aturan `bisa_digabung_tier`).
2. `Subtotal` = akumulasi subtotal item.
3. `Diskon Partai` (jika berlaku & diizinkan).
4. `Diskon Voucher` (dihitung dari `eligibleSubtotal`, dengan batas tidak melebihi `subtotal - diskon_partai`).
5. `Tukar Poin Loyalty` (dihitung dari sisa tagihan setelah voucher jika `bisa_digabung_poin = true`).
6. `Diskon Manual Kasir` (override supervisor jika ada).
7. `DPP & PPN` = `PajakService::hitungPenjualan($cabangId, $subtotal, $diskonPartai + $diskonVoucher + $diskonPoin + $diskonManual)`.
8. `Ongkir` (khusus Marketplace pengiriman Biteship — ongkir tidak dipotong oleh voucher produk kecuali tipe gratis ongkir pada fase mendatang).

### 5.4 Concurrency, Atomic Reservation & Idempotency
- Semua klaim wajib berjalan dalam `DB::transaction()` menggunakan `lockForUpdate()` pada baris `voucher_campaigns` dan `voucher_codes`.
- **Alur Marketplace (`OrderService` → `DuitkuPaymentProcessor`):**
  1. Saat order dibuat (`menunggu_pembayaran`), `VoucherService::reserveForOrder()` mengunci row, memvalidasi ulang, increment `kuota_terpakai`, dan membuat `VoucherRedemption` berstatus `reserved` (`reserved_until = expires_at` order).
  2. Saat webhook/rekon Duitku melunasi order (`DuitkuPaymentProcessor::prosesLunas()`), `VoucherService::confirmRedemption()` mengubah status redemption menjadi `claimed` dan mencatat `claimed_at`.
  3. Saat order batal atau kadaluarsa (`expires_at` lewat oleh scheduled job / callback gagal), `VoucherService::releaseRedemption()` mengubah status menjadi `released` dan **decrement** `kuota_terpakai` serta `terpakai_count` secara atomik (idempoten, tidak pernah double-decrement).

### 5.5 Dampak Akunting & Retur / Void
1. **Jurnal Penjualan (POS / Marketplace / Servis):**
   - Voucher diperlakukan sebagai **pengurang nilai penjualan bruto sebelum PPN** (*Sales Discount / Net Revenue*), konsisten dengan `diskon_partai` dan `diskon_poin` di `PosCheckoutService` dan `DuitkuPaymentProcessor`:
     - Kas/Bank/Piutang (Debit) = `total_akhir` (setelah potongan voucher + PPN)
     - Pendapatan Penjualan `410-01` / `410-03` / Jasa `420-01` (Kredit) = `DPP` (neto setelah voucher)
     - PPN Keluaran `220-01` (Kredit) = `PPN atas DPP neto`
     - HPP `510-02` (Debit) & Persediaan `130-01` (Kredit) = tetap penuh sesuai nilai pokok barang keluar.
   - Nilai `diskon_voucher` tetap disimpan di tabel `transaksi` dan `voucher_redemptions` sehingga laporan **Analisis Biaya Promo & ROI** tetap akurat tanpa mengganggu keseimbangan neraca/laba rugi.
2. **Retur Penjualan (`ReturnPenjualanService`):**
   - `ReturnPenjualanService` wajib menambahkan `$transaksiLocked->diskon_voucher` ke dalam variabel `$diskonHeader`.
   - Refund yang dikembalikan ke pelanggan **hanya sebesar nilai neto yang benar-benar dibayar** (proporsional per item). Kuota voucher **tidak dikembalikan** pada retur barang untuk mencegah fraud (*beli pakai voucher → retur tunai harga penuh*).
3. **Void Transaksi (`TransaksiVoidService`):**
   - Jika transaksi di-void penuh, `VoucherService::cancelByTransaksi($transaksi)` mengubah `VoucherRedemption` dari `claimed` → `dibatalkan`, serta mengembalikan `kuota_terpakai` dan `terpakai_count`.

### 5.6 Kebijakan POS Offline & Hybrid Sync
- **Mode POS Offline:** Klaim voucher promo di kasir **memerlukan koneksi aktif** ke server agar kuota global dan batas 1x/HP tidak jebol secara paralel antar cabang. Jika kasir dalam mode offline, pemindaian/input voucher ditolak secara halus dengan pesan: *"Klaim voucher promo memerlukan koneksi internet aktif untuk verifikasi kuota."*
- **Hybrid Sync (`BackofficeSyncRegistry.php`):** Daftarkan `voucher_campaigns`, `voucher_codes`, dan `voucher_redemptions` ke registry sinkronisasi agar dashboard cabang/laporan pusat tetap sinkron.

---

## 6. Spesifikasi Fitur CRM, Broadcast & Sosmed

### 6.1 Modul CRM — Tab Baru: `Voucher & Promo` (`/app/crm/voucher`)
Livewire Component baru: `App\Modules\Crm\Livewire\VoucherManager` (dipanggil dari `CrmDashboard` saat `activeTab === 'voucher'`).
- **Header KPI Cards (4 kartu):**
  1. Voucher Aktif Saat Ini
  2. Total Klaim Bulan Ini
  3. Total Nilai Diskon Diberikan (`Rp`)
  4. Omzet Dihasilkan dari Voucher (`Rp`) & Rasio Biaya Diskon (`Diskon / Omzet %`)
- **Daftar Kampanye Voucher (`x-ui.data-table`):**
  - Filter: Status (`aktif`, `menunggu_approval`, `dijeda`, `kadaluarsa`), Sumber (`instagram`, `tiktok`, `wa_broadcast`, `semua`), Cabang.
  - Kolom: Nama & Kode/Batch, Potongan (`Rp` / `%` + Max Cap), Kuota (`terpakai / total`), Target & Kanal, Periode Berlaku, Status, Aksi (`QR & Poster`, `Detail & ROI`, `Pause/Resume`, `Kirim Broadcast`).
- **Wizard / Modal Buat Voucher (3 Langkah Ringkas atau 1 Form Terstruktur dengan Live Preview):**
  1. **Identitas & Tipe Potongan:** Nama, Mode Kode (`Kode Kata Publik` vs `Batch Kode Unik`), input/auto-generate Kode, Tipe (`Nominal Rp` / `Persen %`), Max Potongan, Min Belanja, Kuota Total, Batas per Pelanggan.
  2. **Target, Kanal & Stacking:** Audiens (`Semua`, `Member Only`, `Non-Member Sosmed`, `Tier Tertentu`), izinkan Reseller/Agen, Kanal (`POS`, `Marketplace`, `Servis`), Cabang, Kategori/Produk + Exclude Produk, Jadwal & Happy Hour, Checkbox Stacking (`Gabung Tier`, `Gabung Partai`, `Gabung Poin`).
  3. **Live Margin Guard & Preview:** Menampilkan simulasi dampak diskon terhadap rata-rata margin sistem (`KonfigurasiService::getRingkasanPotonganSistem()`). Jika melewati plafon aman, tampilkan badge peringatan kuning/merah: *"Memerlukan persetujuan Owner setelah disimpan"*.
- **Modal QR Code, Poster Sosmed & Cetak Tent Card:**
  - Tampilkan preview SVG QR Code tajam (`QrCodeService::generateSvg(url('/v/'.$kode))`) + Kode Kata besar yang bisa 1-klik **Salin Kode** dan **Salin Link Promo**.
  - **Generator Kartu Promo Sosmed (Download PNG):** Render kartu visual beridentitas **Bremspace Prism** (ukuran Story `1080x1920` dan Feed `1080x1080`) menggunakan HTML5 Canvas langsung di browser (tanpa membebani RAM server 2GB!) berisi: Logo Toko, Judul Promo, Potongan besar, Kode Kata, QR Code, Masa Berlaku, dan S&K singkat.
  - **Cetak Tent Card / Flyer (Print PDF / Thermal 80mm):** Layout cetak siap taruh di meja kasir.

### 6.2 Penyempurnaan `tab-broadcast.blade.php` & `BroadcastService`
Berdasarkan audit terhadap [tab-broadcast.blade.php](file:///var/www/ute-parts-erp/resources/views/modules/crm/livewire/partials/tab-broadcast.blade.php), [modals-tier-broadcast.blade.php](file:///var/www/ute-parts-erp/resources/views/modules/crm/livewire/partials/modals-tier-broadcast.blade.php), dan [BroadcastService.php](file:///var/www/ute-parts-erp/app/Modules/Crm/Services/BroadcastService.php):

1. **Perbaikan Modal Buat Broadcast (`modals-tier-broadcast.blade.php`):**
   - Tambahkan dropdown **Sertakan Voucher Promo** (daftar `voucher_campaigns` berstatus `aktif`, opsional).
   - Tambahkan chip **Sisip Variabel Cepat** di atas textarea pesan: `{nama}`, `{tier}`, `{kode_voucher}`, `{nilai_voucher}`, `{expired_voucher}`, `{link_voucher}` (klik chip otomatis menyisipkan placeholder ke isi pesan).
   - Tambahkan **Panel Live Estimasi Target & Cek Kuota**:
     - Menampilkan jumlah penerima real-time hasil `BroadcastService::resolveTarget()->count()`.
     - Jika kampanye voucher mode `single_public` punya sisa kuota `< jumlah_target`, tampilkan peringatan kuning *"Sisa kuota voucher (50) lebih kecil dari target penerima (180) — siapa cepat dia dapat."*
     - Jika kampanye voucher mode `unique_batch` punya kode belum terpakai `< jumlah_target`, blokir pengiriman atau tawarkan tombol *"Generate {selisih} Kode Unik Tambahan"*.
   - Tambahkan opsi waktu kirim: **Kirim Sekarang** atau **Jadwalkan (`dijadwalkan_at`)** (memanfaatkan kolom `dijadwalkan_at` yang sudah ada di tabel `kampanye_broadcast` + Laravel Scheduler per menit).
   - Tambahkan segmentasi tambahan di `BroadcastService::resolveTarget()`: `cabang_id`, `tipe_konsumen` (`retail`, `reseller`, `agen`), dan `belum_pernah_belanja` (member baru yang belum pernah transaksi).
2. **Perbaikan `CrmDashboard::kirimBroadcast()` & `BroadcastService::kirimSekarang()`:**
   - **Hapus prefix hardcoded `"[Broadcast] "`** di `CrmDashboard.php:1020` agar pesan WA/Email ke pelanggan tampil bersih dan profesional.
   - Jika voucher yang dilampirkan bertipe `unique_batch`, `BroadcastService` melakukan **auto-assign** 1 baris `voucher_codes` (`assigned_pelanggan_id = $pelanggan->id`) untuk setiap penerima dan mengganti `{kode_voucher}` + `{link_voucher}` dengan kode personal milik pelanggan tersebut.
   - **Wajib Queue Asinkron:** Pindahkan eksekusi loop chunking `BroadcastService::kirimSekarang()` dari request HTTP Livewire ke Queue Job (`DispatchBroadcastKampanyeJob`) bila target > `25` pelanggan, agar Livewire tidak timeout dan RAM 2GB tetap stabil.
3. **Perbaikan `tab-broadcast.blade.php`:**
   - Tambahkan kolom **Voucher Terlampir** (badge kode voucher atau `-`) dan kolom **Aksi** pada tabel riwayat.
   - Tambahkan modal **Detail & Log Penerima Broadcast** (memanfaatkan `BroadcastService::logPengiriman($id)` yang selama ini belum punya UI di tab broadcast!) beserta tombol **Kirim Ulang yang Gagal**.
   - Tambahkan filter status/channel dan pencarian judul kampanye.
   - Tambahkan tombol pintas di tab `Voucher & Promo`: **"Sebarkan via Broadcast"** yang langsung membuka modal broadcast dengan `voucher_campaign_id` sudah terpilih otomatis dan template pesan siap pakai.
4. **Update `WaTemplateService.php`:**
   - Tambahkan template event baru pada grup `crm`:
     - `voucher_klaim_lead` — Balasan otomatis WA saat non-member menyimpan voucher dari halaman publik `/v/{kode}` (berisi kode kata, nominal potongan, masa berlaku, lokasi cabang).
     - `voucher_birthday_auto` — Pengiriman otomatis voucher ulang tahun harian (berjalan via scheduler jika diaktifkan di CRM).

### 6.3 Halaman Publik Voucher & Lead Capture (`/v/{kode}`)
Route publik ringan (tanpa wajib login, mobile-first, light mode default, tema Bremspace Prism):
- **URL:** `GET /v/{kode}` (`PublicVoucherController@show`)
- **Konten Halaman:**
  - Header brand toko (`KonfigurasiService::getPrintHeader()`).
  - Kartu Voucher visual: Nilai potongan besar, Kode Kata (tombol salin), QR Code (untuk langsung ditunjukkan ke kasir di toko), sisa kuota / status aktif, countdown masa berlaku, daftar cabang yang berpartisipasi, serta S&K singkat.
  - **Jika pengunjung belum login sebagai member:**
    - Form ringkas **"Simpan Voucher ke WhatsApp & Klaim di Toko"**: input `Nama` + `No. WhatsApp` (dengan rate-limit `throttle:10,1` per IP untuk mencegah spam WA!).
    - Saat disubmit: sistem mencatat lead/pelanggan baru di CRM (jika nomor belum ada), mencatat pre-claim/lead source, dan mengirim pesan WA berisi kode & QR link via queue (`voucher_klaim_lead`).
  - **CTA Belanja Online:** Tombol **"Gunakan di Web Marketplace"** → mengarahkan ke `/?voucher={kode}` atau `/checkout?voucher={kode}` yang otomatis menyimpan kode voucher ke session cart.

### 6.4 Portal Akun Member (`/account`)
Pada [CustomerAccount.php](file:///var/www/ute-parts-erp/app/Modules/Marketplace/Livewire/CustomerAccount.php) (tab `membership` atau sub-section **"Voucher Saya"**):
- Menampilkan daftar voucher yang:
  1. Diterbitkan khusus untuk member tersebut (`assigned_pelanggan_id` atau voucher goodwill servis `VCR-*`), dan
  2. Voucher publik aktif yang sesuai tier member.
- Setiap kartu voucher memiliki tombol **"Tunjukkan QR ke Kasir"** (membuka modal QR kontras tinggi agar mudah di-scan scanner toko) dan tombol **"Pakai Belanja Online"**.

---

## 7. Integrasi POS Kasir, Marketplace & Servis

### 7.1 POS Kasir (`PosKasir.php` & `ScanResolverService.php`)
1. **Satu Kotak Scan Pintar (`scanEnter()` / `scanBarcodeDirect()`):**
   - Ketika kasir scan QR/barcode di kotak cari utama POS:
     - Pertama cek apakah input merupakan produk (`ScanResolverService::resolveProduct()`).
     - Jika tidak cocok produk (atau input mengandung prefix URL `/v/`, JSON `{"voucher":...}`, atau pola kode voucher), panggil `ScanResolverService::resolveVoucher($raw)`.
     - Jika valid sebagai voucher promo, langsung jalankan `terapkanVoucher($kode)`.
     - Jika berupa kode Goodwill Servis `VCR-*`, informasikan bahwa voucher goodwill berlaku di pembayaran tiket servis (atau langsung arahkan jika kasir sedang melunasi tiket servis).
2. **Input Manual & Status Voucher di Layar Kasir + `diskon-modal.blade.php`:**
   - Tambahkan field input **"Kode Voucher / Scan QR"** + tombol **"Terapkan"** + tombol **"Scan Kamera"** di ringkasan keranjang POS maupun di dalam `diskon-modal.blade.php`.
   - Saat voucher aktif: tampilkan chip hijau/ungu `Voucher {KODE} (-Rp XX.XXX)` beserta tombol hapus (`x`).
   - Jika voucher ditujukan untuk **Non-Member Sosmed** dan kasir belum memilih pelanggan di POS, munculkan mini-modal **"Data Klaim Pengunjung Sosmed"** (wajib isi `Nama` + `No. HP/WA`) sebelum voucher dapat dikunci ke keranjang.
   - **Draft / Park Transaksi:** Simpan `voucher_kode` pada payload draft POS. Saat draft di-resume, panggil ulang `VoucherService::validateAndCalculate()`; jika saat di-resume voucher sudah expired/habis kuota, lepas voucher dan tampilkan peringatan yang jelas kepada kasir.
3. **Struk Thermal & WhatsApp (`StrukTransaksiService`, `EscPosWriter`, `thermal-print.js`):**
   - `StrukTransaksiService::build()` menambahkan `voucher_kode` dan `diskon_voucher` ke breakdown diskon, `dpp`, dan `hemat_total`.
   - `EscPosWriter` dan `thermal-print.js` menampilkan baris `Voucher ({KODE}): -Rp XX.XXX` pada bagian rincian potongan.

### 7.2 Marketplace Web (`CartCheckout.php` & `OrderService.php`)
- Pada halaman Keranjang & Checkout (`CartCheckout.php`), tambahkan input kode voucher + tombol **"Pakai"** + tombol **"Pilih Voucher Tersedia"** (untuk member login).
- Jika user datang dari link `/v/{kode}` (`session('pending_voucher_code')`), otomatis isi & validasi voucher saat masuk cart/checkout.
- `OrderService::buatOrder()` menerima opsional `?string $voucherKode`, memvalidasi & mengunci (`reserveForOrder`) di dalam `DB::transaction()` sebelum menghitung DPP/PPN `PajakService` dan sebelum tagihan Duitku dibuat.
- Pada scheduled command `marketplace:expire-orders` (atau handler kadaluarsa order yang ada), pastikan order kadaluarsa memanggil `VoucherService::releaseRedemption()`.

### 7.3 Pelunasan Tiket Servis (`ServisBoard.php` & `ServisService.php`)
- Pada panel/modal pembayaran tiket servis, selain *Voucher Goodwill* otomatis yang sudah ada, teknisi/kasir dapat men-scan atau menginput **Kode Voucher Promo** (untuk kampanye yang mengizinkan kanal `servis`).
- Filter kategori/jasa vs sparepart berlaku sesuai aturan kampanye, dan dicatat ke kolom `promo_voucher_code_id` & `diskon_voucher_promo` di `tiket_servis`.

---

## 8. Kontrak API & Route

Semua endpoint JSON mematuhi format standar `{ "success": true, "data": {...}, "message": "" }` dengan pesan error Bahasa Indonesia.

| Kode Kontrak | Method & Endpoint | Middleware / Auth | Fungsi |
|---|---|---|---|
| `VOUCHER-01` | `GET /api/crm/vouchers` | `permission:voucher.view` | List kampanye voucher + metrik ringkas (scoped cabang untuk `admin-toko`) |
| `VOUCHER-02` | `POST /api/crm/vouchers` | `permission:voucher.create` | Buat kampanye voucher + generate kode (tunggal atau batch) + trigger approval jika melewati plafon |
| `VOUCHER-03` | `GET /api/crm/vouchers/{id}` | `permission:voucher.view` | Detail kampanye, daftar kode unik, statistik ROI, & riwayat redemption |
| `VOUCHER-04` | `PUT /api/crm/vouchers/{id}` | `permission:voucher.edit` | Update kuota, tanggal akhir, atau toggle status (`aktif` / `dijeda`) |
| `VOUCHER-05` | `DELETE /api/crm/vouchers/{id}` | `permission:voucher.delete` | Hapus kampanye draft atau nonaktifkan permanen |
| `VOUCHER-06` | `POST /api/crm/vouchers/{id}/generate-codes` | `permission:voucher.edit` | Tambah batch kode unik pada kampanye `unique_batch` |
| `VOUCHER-07` | `GET /api/crm/vouchers/{id}/export` | `permission:voucher.view` | Export daftar kode unik + link QR ke CSV/Excel |
| `VOUCHER-08` | `POST /api/vouchers/validate` | `auth:sanctum` (staff POS/Servis) atau `customer` | Validasi & simulasi potongan voucher terhadap daftar item keranjang, cabang, & pelanggan |
| `VOUCHER-09` | `GET /api/account/vouchers` | `auth:customer` | Daftar voucher personal & publik yang tersedia untuk member login |
| `VOUCHER-10` | `POST /v/{kode}/claim-lead` | Public + `throttle:10,1` | Simpan lead non-member dari landing page sosmed & antrekan WA `voucher_klaim_lead` |

**Web Routes Tambahan:**
- `GET /app/crm/voucher` (ditangani oleh `CrmDashboard` / `VoucherManager`, middleware `permission:crm.view` + `permission:voucher.view`).
- `GET /v/{kode}` (`PublicVoucherController@show`, publik tanpa login).

---

## 9. Spesifikasi UI/UX (Design System "Bremspace Prism")

Mengikuti token di `DESIGN.md` dan `PRD-Frontend-UteParts.md`:
- **Tema:** Dark mode default (`#090D16` / `#0F172A`) pada Backoffice CRM & POS; Light mode default (`#F1F5F9` / `#FFFFFF`) pada Marketplace & Landing Page Publik `/v/{kode}`.
- **Tipografi:** Heading `Plus Jakarta Sans`, Body `Instrument Sans`, seluruh kode voucher & angka nominal menggunakan `JetBrains Mono` dengan kelas `tabular-nums`.
- **Sentuhan Touch-First:** Seluruh tombol aksi utama di POS, modal voucher, dan landing page publik minimal tinggi `44px` (`min-h-[44px]`).
- **Poster & QR Card:** Menggunakan warna utama `#4F46E5` (Indigo Prism), aksen `#D97706` (Amber), dan badge status `#10B981` (Mint) dengan area putih bersih (*quiet zone*) minimal `8px` di sekeliling QR Code agar mudah terbaca semua jenis scanner kamera maupun laser 2D.

---

## 10. Non-Functional Requirements & Performa (Server 2GB RAM)

1. **Zero Server-Side Image Heavy Processing:** Pembuatan gambar poster PNG sosmed dilakukan **client-side** via HTML5 Canvas (`toDataURL('image/png')`) agar tidak membebani CPU/RAM server dengan library GD/Imagick berukuran besar.
2. **Async Queue untuk Batch Besar:** Generate > `200` kode unik dan pengiriman broadcast > `25` penerima wajib menggunakan Laravel `database` queue worker.
3. **Cache Ringan & Invalidation:** Validasi kode di `ScanResolverService` / `VoucherService` selalu membaca DB dengan index unik `voucher_codes.kode` (query O(1) berbiaya sangat rendah) agar akurasi kuota tetap 100% real-time.
4. **Keamanan:**
   - Rate limit pada endpoint public `/v/{kode}/claim-lead` dan endpoint validasi API (`throttle:30,1`) untuk mencegah *brute-force enumeration* menebak kode voucher unik.
   - Audit Log (`Spatie Activitylog` / `AuditService`) mencatat setiap pembuatan, perubahan kuota, approval, dan pembatalan voucher.

---

## 11. Roadmap Implementasi & Acceptance Criteria Checklist

Urutan implementasi bertahap agar setiap fase dapat diuji terisolasi sebelum lanjut ke fase berikutnya:

### Fase 1 — Fondasi Skema, RBAC & Core Engine (`VoucherService`)
- [x] **T-01** — Buat migration `voucher_campaigns`, `voucher_codes`, `voucher_redemptions`, serta ekstensi kolom pada `transaksi`, `tiket_servis`, dan `kampanye_broadcast`.
- [x] **T-02** — Buat Eloquent Models (`VoucherCampaign`, `VoucherCode`, `VoucherRedemption`) dengan relasi, casts, dan `LogsActivity` sesuai pola modul CRM.
- [x] **T-03** — Tambahkan permission `voucher.*` di `RbacBootstrapService` (termasuk scoping `admin-toko` dan `marketing`) dan daftarkan handler `entity_type = 'voucher_campaign'` di `ApprovalService`.
- [x] **T-04** — Bangun `VoucherService` (generate kode tunggal/batch, validasi komprehensif, kalkulasi diskon & cap, Margin Guard check, atomic `reserve/claim/release/cancel`) + Unit Test (`VoucherServiceTest`: nominal, persen+cap, min belanja, stacking, non-member HP limit, concurrent kuota).

### Fase 2 — CRM Management UI, QR Poster & Upgrade Broadcast
- [x] **T-05** — Bangun komponen Livewire `VoucherManager` + tab `/app/crm/voucher` dan tautan sidebar di `layouts/backoffice.blade.php`.
- [x] **T-06** — Bangun modal QR Code (`QrCodeService`), generator poster PNG sosmed (HTML5 Canvas client-side), cetak tent card, dan export CSV kode unik.
- [x] **T-07** — Perbaiki `tab-broadcast.blade.php`, `modals-tier-broadcast.blade.php`, `CrmDashboard::kirimBroadcast()`, dan `BroadcastService` (hapus prefix `"[Broadcast] "`, tambah selector voucher, placeholder `{kode_voucher}` dll., auto-assign kode unik, preview target vs kuota, jadwal `dijadwalkan_at`, queue job untuk batch >25, modal log penerima).
- [x] **T-08** — Tambahkan template `voucher_klaim_lead` di `WaTemplateService` dan bangun landing page publik `GET /v/{kode}` + endpoint lead capture anti-spam.

### Fase 3 — Integrasi POS Kasir, Struk, Retur/Void & Servis
- [x] **T-09** — Integrasikan `ScanResolverService` untuk mengenali URL `/v/{kode}`, JSON, dan kode kata voucher promo; integrasikan `PosKasir` (trait/helper terpisah) + `diskon-modal.blade.php` + modal identitas non-member + re-validasi draft park + blokir klaim promo saat offline.
- [x] **T-10** — Update `PosCheckoutService`, `StrukTransaksiService`, `EscPosWriter`, `thermal-print.js`, `ReturnPenjualanService` (ikutkan `diskon_voucher` ke `$diskonHeader`), dan `TransaksiVoidService` (kembalikan kuota voucher saat void).
- [x] **T-11** — Integrasikan input/scan voucher promo pada pelunasan tiket di `ServisBoard` & `ServisService` tanpa mengganggu alur Voucher Goodwill `VCR-*`.

### Fase 4 — Integrasi Marketplace, Portal Member, Sync & Verifikasi Akhir
- [x] **T-12** — Integrasikan input/auto-apply voucher di `CartCheckout`, `OrderService::buatOrder()` (reserve kuota), `DuitkuPaymentProcessor` (confirm lunas & release kadaluarsa/batal), serta section "Voucher Saya" di `CustomerAccount`.
- [x] **T-13** — Daftarkan entitas voucher ke `BackofficeSyncRegistry` (Cloud–Client sync) dan verifikasi Feature Test end-to-end (`VoucherIntegrationTest`: CRM → Broadcast → Scan POS → Jurnal/PPN → Retur/Void → Marketplace Duitku), lalu jalankan `./vendor/bin/pint` dan `php artisan test`.
