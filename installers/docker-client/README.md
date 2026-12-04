# UTE PARTS ERP - Docker Installer khusus CLIENT

Installer Docker untuk **node client toko** yang berdiri sendiri (offline-first) dan
menarik data awalnya dari cloud **uteparts.id** melalui sinkronisasi.
Folder ini **tidak mengubah** installer lama di `installers/docker/`.

> **Sumber kode wajib:** `https://github.com/bremspace/ute-parts-erp` branch `main`.
> Clone repo sebelum menjalankan installer. Installer dari ZIP GitHub tetap bisa
> build (commit diambil dari GitHub API), tetapi **auto-update butuh `.git`** —
> untuk ZIP, unduh rilis baru lalu jalankan installer ulang.

> **Aturan utama: tidak ada `php artisan db:seed` - titik.**
> Installernya hanya menjalankan `migrate`, membuat **satu** akun admin lokal
> dari `ADMIN_EMAIL` / `ADMIN_PASSWORD`, lalu menyiapkan cache, queue worker dan
> scheduler. Master data (produk, kategori, cabang, pelanggan, dll.) datang dari
> cloud lewat `php artisan sync:bootstrap`.

---

## 1. Daftar file

| File | Fungsi |
|---|---|
| `install.sh` | Wizard + build + jalankan container (Linux / VPS) |
| `install.bat` | Wrapper Windows, memanggil `install.ps1` |
| `install.ps1` | Wizard + build + jalankan container (Windows / PowerShell) |
| `Dockerfile` | Image Apache + PHP 8.4 + aset Vite + Compose Stack |
| `docker-compose.yml` | Service `app` (port `80:80`) + `mysql:8.0`, 3 named volume |
| `entrypoint.sh` | Migrate -> admin lokal (tanpa seeder) -> cache -> worker & scheduler |
| `bootstrap-client-admin.php` | Pembuat akun admin lokal yang idempoten (dipanggil entrypoint) |
| `.env.client.example` | Template env **di dalam image** (tanpa rahasia) |
| `.gitignore` | Mencegah `.env.client` ikut ter-commit |

File `.env.client` **dibuat oleh wizard** di folder ini (mode `600` di Linux).
File ini dibaca Compose lewat `env_file` dan **sengaja tidak disalin ke image**
(Dockerfile hanya menyalin path aplikasi, bukan folder `installers/`).

---

## 2. Peran: client vs cloud

| | **client** (default) | **cloud** |
|---|---|---|
| `SYNC_NODE_ROLE` | `primary_store` | `cloud_storefront` |
| `SYNC_CLIENT_MODE` | `true` | `false` |
| `SYNC_REMOTE_URL` | `https://uteparts.id` | kosong (pasif receiver) |
| `SYNC_NODE_ID` | `STORE-01` (bisa diganti) | `CLOUD-01` |
| Database | DB lokal sendiri (volume `client_mysql`) | DB cloud yang menjadi sumber kanonik |
| Data awal | Auto `sync:bootstrap --force` sekali saat first boot | Harus diisi dari sumber kanonik/restore (bukan seeder installer ini) |
| Push/pull otomatis | Ya, scheduler `sync:flush` + `sync:pull` (jika remote terisi) | Pasif menerima request sync |

`SYNC_CLIENT_MODE` adalah **penanda installer** (dipakai `entrypoint.sh` untuk
mencetak info peran), bukan bagian dari `config/sync.php`.

Pada node cloud, `SYNC_API_SECRET` **wajib persis sama** dengan yang ada di
setiap client. Tanpa itu, request bootstrap/sync ditolak HTTP 401.

---

## 3. Wizard (yang ditanyakan installer)

1. **Peran** - `client` (default, `1`) atau `cloud` (`2`).
2. **URL cloud** - default `https://uteparts.id` untuk client; boleh kosong untuk cloud.
3. **Node ID** - default `STORE-01` (client) / `CLOUD-01` (cloud).
4. **API secret** - disembunyikan saat diketik; bila kosong akan di-generate
   otomatis (32 byte hex). Salin nilainya ke node lawan bicara.
5. **Email & password admin lokal** - hanya untuk **login awal**, bukan data master.
   Password disembunyikan saat diketik dan di-hash (`Hash::make`) sebelum disimpan.
6. **Cabang opsional** - kode cabang (default `CBG-01`, ketik `-` untuk tanpa cabang)
   dan nama cabang.

Sebelum build, installer menampilkan **ringkasan konfigurasi** (secret & password
disamarkan) dan meminta konfirmasi. Jika `.env.client` sudah ada, installer
menawarkan untuk memakainya kembali atau mengisi ulang (file lama dibackup dulu).

---

## 4. Cara pakai (copy-paste friendly)

### Linux / VPS

```bash
cd installers/docker-client
chmod +x install.sh
bash install.sh
```

### Windows

Double-click **`install.bat`**, atau:

```powershell
cd installers/docker-client
powershell -NoProfile -ExecutionPolicy Bypass -File .\install.ps1
```

Pilih aksi:

- **[1] Fresh install** - container & volume dihapus, database lokal kosong.
- **[2] Update / Start** - image dibangun ulang, data database tetap.

Akses: `http://localhost` atau `http://IP-LAN` (port host `80`).

---

## 5. Apa yang terjadi saat container start

`entrypoint.sh` melakukan, secara berurutan:

1. Menyiapkan `.env` persisten di `storage/.env` (symlink) dan menghasilkan
   `APP_KEY` sekali saja - tidak berubah saat image di-build ulang.
2. Menunggu MySQL siap (maks. ~120 detik).
3. `php artisan migrate --force`.
4. `php /usr/local/bin/bootstrap-client-admin.php` -> **maksimal satu user admin**
   dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`, dibuat hanya bila belum ada.
   Role `super-admin` dan cabang default **hanya dipasang bila sudah tersedia**
   di DB lokal; tidak dibuat oleh installer.
5. `php artisan storage:link`, lalu `config:cache`, `route:cache`, `view:cache`.
   Bila isi `env_file` berubah, cache lama dibuang otomatis (checksum env).
6. Background: `queue:work --queue=default,sync` dan `schedule:work`.

**Tidak ada** `db:seed`, `DatabaseSeeder`, `MasterDataSeeder`, atau seeder lain
di jalur ini.

---

## 6. Bootstrap data dari cloud

Node client harus sudah memiliki `SYNC_ENABLED=true`,
`SYNC_NODE_ROLE=primary_store`, `SYNC_REMOTE_URL=https://uteparts.id`, dan
`SYNC_API_SECRET` yang sama dengan cloud.

Entry point menjalankan bootstrap ini **otomatis sekali** saat first boot,
sebelum admin lokal dibuat, lalu menulis penanda `storage/.synced_from_cloud`.

Kalau perlu ulang manual:

```bash
cd installers/docker-client

# Tarik master + transaksi + snapshot stok dari cloud
docker compose exec app php artisan sync:bootstrap --force

# Opsional: satu tabel saja / ubah ukuran halaman
docker compose exec app php artisan sync:bootstrap --table=produk --limit=200
```

Perintah ini memanggil `GET /api/internal/sync/bootstrap` di cloud dengan header
bertanda tangan HMAC-SHA256 (`X-Sync-Node`, `X-Sync-Timestamp`,
`X-Sync-Signature`). Endpoint tersebut **hanya merespons dari node
`cloud_storefront`**, jadi pastikan cloud memakai `SYNC_NODE_ROLE=cloud_storefront`
dan secret yang identik.

Data yang ikut adalah tabel kanonik yang memiliki `sync_uuid` (kategori, brand,
kualitas, satuan, tipe HP, produk, varian, konversi, barcode, harga tier,
pelanggan, tier membership, cabang, gudang, supplier, akun COA, jenis servis).
Kolom sensitif sengaja dibuang, jadi `APP_KEY` tiap node tidak perlu sama.

Setelah bootstrap, pasang ulang role/cabang ke admin lokal bila belum terpasang:

```bash
docker compose exec -e ADMIN_FORCE=true app php /usr/local/bin/bootstrap-client-admin.php
```

> `ADMIN_FORCE=true` juga menyelaraskan password dengan `ADMIN_PASSWORD`
> di `.env.client`. Gunakan sekali lalu hilangkan jika tidak ingin password
> ditimpa tiap restart.

Scheduler otomatis menjalankan `sync:flush --batch` dan `sync:pull` setiap
menit pada client yang memiliki `SYNC_REMOTE_URL`.

---

## 6a. Auto-update client (host)

Tombol **Cek Update** di dalam container sengaja tidak bisa melakukan update:
image Docker tidak bisa `git pull` dari dalam container. Pembaruan dilakukan
di **host** oleh skrip di bawah ini.

**Windows (Task Scheduler, sekali saja):**
```powershell
powershell -ExecutionPolicy Bypass -File .\installers\docker-client\auto-update.ps1 -Install
```
Skrip akan mengecek `origin/main` tiap 30 menit. Kalau ada commit baru, ia
`git pull --ff-only`, rebuild image dengan `VERSION_COMMIT=<commit>`, lalu
`docker compose up -d --force-recreate app`.

**Linux (cron):**
```bash
chmod +x installers/docker-client/auto-update.sh
./installers/docker-client/auto-update.sh --install
```

Jeda sementara: buat file `installers/docker-client/AUTO_UPDATE_DISABLED`.
Hapus jadwal: `-Uninstall` (Windows) atau `--uninstall` (Linux).
Log: `installers/docker-client/auto-update.log`.

> Catatan: jeda recreate singkat akan memutus kasir yang sedang aktif. Skrip
> hanya bertindak bila commit berubah, jadi tidak recreate tiap 30 menit.
> Auto-update hanya bekerja bila source di-`git clone`. Untuk source dari ZIP,
> commit tetap terbaca dari GitHub API saat build, tetapi tidak ada mekanisme
> `git pull` — install ulang dari ZIP terbaru saat ada rilis.

## 6b. Backfill data lama dari cloud

Kalau order online lama belum masuk, nomor rak kosong, atau stok lokal masih 0,
jalankan sekali di **cloud**:

```bash
sudo -u www-data php artisan sync:online-orders-backfill --force
```

Perintah ini mengirim ulang: order online (baru/lunas), `app_logo` &
`app_favicon`, password pelanggan, tiket servis, dan seluruh snapshot stok beserta rak.
Client menariknya lewat `sync:pull` otomatis (≤1 menit).

### Media & push penuh dari lokal

```bash
# foto produk hasil upload lokal → cloud (dijadwalkan tiap 5 menit)
docker compose exec app php artisan sync:media-upload

# kirim SEMUA data lokal ke cloud lewat outbox (manual, hati-hati)
docker compose exec app php artisan sync:push-all
docker compose exec app php artisan sync:push-all --table=produk --table=stok_items
docker compose exec app php artisan sync:flush --batch
```

`sync:push-all` sengaja tidak dijadwalkan: bisa menimpa master cloud dengan data
lokal yang lebih lama. `sync:media-upload` otomatis tiap 5 menit pada node client.

---

## 7. Cek status sinkronisasi

Buka **`/app/sync`** setelah login sebagai admin lokal (halaman ringkasan
sinkronisasi pada build yang menyediakannya). Versi aplikasi saat ini memakai
endpoint JSON di balik halaman tersebut:

```text
http://localhost/app/sync/status?probe=1
```

Endpoint ini menampilkan `enabled`, `node_role`, `node_id`, jumlah outbox
`pending / processing / failed / synced`, `last_synced_at`, `remote_configured`,
`remote_reachable`, dan `cloud_host`. Tombol trigger di UI memanggil
`POST /app/sync/trigger` (flush + pull).

Cara cepat lewat CLI:

```bash
docker compose logs -f app
# baris "[client-admin] ..." = hasil pembuatan admin lokal
docker compose exec app php artisan sync:pull --all
docker compose exec app php artisan sync:flush --batch
```

---

## 8. Troubleshooting

| Gejala | Penyebab & solusi |
|---|---|
| `Gagal mengambil daftar tabel bootstrap` / 401 | `SYNC_API_SECRET` beda dengan cloud, atau cloud bukan `cloud_storefront`. Samakan secret (case-sensitive) lalu `docker compose up -d --force-recreate app`. |
| `SYNC_REMOTE_URL belum dikonfigurasi` | Isi URL cloud di wizard / `.env.client`, lalu recreate container. |
| Bootstrap lambat / timeout | Jaringan ke `uteparts.id` terblokir atau proxy. Cek `curl -I https://uteparts.id/api/internal/sync/health` dari host dan dari container. |
| Admin tidak bisa masuk / langsung ke Setup Wizard | Itu alur UI aplikasi (`app_setup_completed` belum true), bukan seeder installer. Selesaikan wizard UI dengan kredensial admin lokal, atau setelah data cloud hadir jalankan perintah `ADMIN_FORCE=true` di atas. |
| Admin ada tapi tidak punya cabang/role | Role & cabang belum ada di DB lokal saat admin dibuat. Setelah `sync:bootstrap` (cabang ikut tersinkron), jalankan `bootstrap-client-admin.php` dengan `ADMIN_FORCE=true`. Role `super-admin` dibuat oleh alur inisialisasi aplikasi, bukan installer. |
| `Database not ready` | MySQL belum selesai init. Tunggu atau cek `docker compose logs mysql`; jangan hapus volume `client_mysql` kecuali ingin data kosong. |
| Port 80 bentrok | Hentikan service yang memakai port 80 atau ubah mapping di `docker-compose.yml` (mis. `8080:80`), lalu sesuaikan `APP_URL`. |
| Perubahan `.env.client` tidak efek | `docker compose up -d --force-recreate app` (entrypoint membuang cache via checksum env). |
| Log masih `hybrid_sync_outbox doesn't exist` setelah pull terbaru | Image masih lama. Jalankan `docker compose build --no-cache` lalu `docker compose up -d --force-recreate`. |
| Migrasi gagal `1050 Table 'hybrid_sync_outbox' already exists` | Tabel sudah ada tapi baris migrasi lama hilang. Perbaikan idempoten sudah masuk di `2026_11_17_000001`; pull terbaru lalu rebuild image. |
| Semua URL 500 dengan log `No application encryption key` | `APP_KEY=` dari `env_file` mengosongkan kunci Laravel. Perbaikan terbaru mengekspor `APP_KEY` dari `storage/.env` di entrypoint; pull terbaru lalu rebuild image. |
| Wizard gagal: `There is no role named 'super-admin' for guard 'web'` | Role belum ada karena client Docker sengaja tanpa seeder. Perbaikan terbaru membuat katalog role/permission di wizard; pull terbaru lalu rebuild image. |
| `The MAC is invalid` setelah restore snapshot | Samakan `APP_KEY` di `storage/.env` dengan APP_KEY sumber, lalu `docker compose exec app php artisan optimize:clear && docker compose exec app php artisan optimize`, hapus cookie browser, login ulang. |
| Queue/scheduler tidak jalan | `docker compose exec app tail -f storage/logs/queue-worker.log` dan `storage/logs/scheduler.log`. Pastikan `QUEUE_CONNECTION=database`. |
| Build gagal: `app/Helpers/functions.php` tidak ditemukan | Installer menyalin salinan kanonik helper dari `installers/docker-client/helpers/functions.php`. Pastikan Anda mendownload source versi terbaru lalu build ulang. |

---

## 9. Catatan keamanan

- `.env.client` berisi secret & password: jangan di-commit, jangan dibagikan.
- Simpan backup `.env.client` di lokasi aman; tanpa itu node baru tidak bisa
  diverifikasi cloud.
- Untuk produksi/Internet, gunakan reverse proxy HTTPS di depan port 80 dan set
  `APP_URL=https://...` di `.env.client` bila diperlukan.

---

## 10. Update sekali klik

Double-click **`UPDATE-CLIENT.bat`** di folder ini.

Skrip akan:
1. Cek Docker & Compose, dan menolak update saat bootstrap masih berjalan.
2. Tarik source terbaru (git pull bila ada `.git`, atau download ZIP `main` bila tidak ada).
3. Build ulang image `ute-parts-client:latest`.
4. Recreate container `app` — **volume database tidak dihapus**.
5. Tulis log ke `one-click-update.log`.

`.env.client` tidak pernah ditimpa, jadi node ID/secret/password admin tetap tersimpan.

### Versi aplikasi (GUI)

Double-click **`UPDATE-CLIENT-GUI.bat`** untuk membuka jendela updater:

- **Cek Update** — menampilkan commit yang sedang dipakai container vs commit terbaru GitHub.
- **Update Sekali Klik** — menjalankan `one-click-update.ps1` dengan progres & log langsung di jendela.
- **Buka Log** — membuka `one-click-update.log` di Notepad.

Tombol di dalam UI aplikasi `/app/sync` sengaja tidak melakukan update: container
tidak punya Docker socket/privilese host. GUI ini berjalan di **host** Windows dan
memanggil skrip yang sama dengan `UPDATE-CLIENT.bat`.
