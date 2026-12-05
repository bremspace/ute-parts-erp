# Handoff Sesi — UTE Parts ERP

Baca file ini lebih dulu saat sesi baru dibuka.

## Workflow wajib
- Semua perubahan lewat branch + PR ke `main`. Dilarang push langsung ke `main`.
- Cloud deploy: `ute-deploy` via SSH `opencode@139.180.153.22`, app `/var/www/ute-parts-erp`.
- Lokal: rebuild image `ute-parts-client:latest`, lalu `docker compose up -d --force-recreate app` di `installers/docker-client`.
- Setiap sesi: `git fetch origin; git checkout main; git pull origin main`.

## Fitur terakhir (dikerjakan bertahap)
- `Catat Barang`: header–detail, scan kamera HP, koreksi barcode nol depan, export Excel per supplier + kop toko, Export PDF via halaman cetak mandiri `/app/catat-barang/cetak`.
- `Buku Kontak` `/app/kontak`: master grup/kategori mandiri (`kontak_grup`), kelola tambah/edit/hapus/cari/urut, dropdown combobox dengan jumlah kontak, kontak cukup nomor HP (nama opsional → fallback nomor).
- Sync dua arah cloud↔client untuk `kontak` + `kontak_grup`: entry di `BackofficeSyncRegistry`, sync_uuid via migrasi, dan include di `config/sync.php` → `bidirectional_tables`.

## File kunci
- `app/Modules/Crm/Livewire/KontakPage.php`
- `resources/views/modules/crm/livewire/kontak.blade.php`
- `app/Models/KontakGrup.php`
- `database/migrations/2026_12_05_183000_create_kontak_grup_table.php`
- `database/migrations/2026_12_05_184500_add_sync_uuid_to_kontak_tables.php`
- `app/Modules/Sync/BackofficeSyncRegistry.php`, `config/sync.php`
- `app/Modules/Wms/Livewire/CatatBarangPage.php`, `resources/views/modules/wms/catat-barang.blade.php`
- `resources/views/modules/wms/catat-barang-cetak.blade.php`, `routes/web.php`

## Catatan operasional
- Kredensial cloud/image host: `.uteparts-saved-access.md` di workspace root.
- Client: `installers/docker-client/.env.client`, node `STORE-01`, `SYNC_CLIENT_MODE=true`.
- Setiap recreate container, session login bisa terputus (APP_KEY baru). Login ulang via `/app/login`.
- CI belum hijau: PHPStan/Pint lama di file CRM/controller reset, di luar scope fitur di atas.
- Cek log: `docker compose exec -T app sh -c 'grep production.ERROR storage/logs/laravel.log | tail'`.

## Verifikasi cepat
- Sync: di client buat grup → `php artisan sync:flush`, lalu di cloud cek tabel `kontak_grup`.
- PDF: `/app/catat-barang` → Export → centang opsi → Export PDF → halaman cetak putih + dialog print.
