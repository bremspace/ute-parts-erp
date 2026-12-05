# Host Gambar Produk — `img.uteparts.id`

Installer ini menyiapkan **VPS terpisah** khusus menyimpan foto produk. Aplikasi ERP (cloud maupun client) tidak menyimpan file gambar lagi — mereka hanya menyimpan **URL absolut** di database cloud.

```
Client / Cloud  →  API host gambar  →  /srv/img/produk/<sku>.webp
                         ↑
                  panel + upload manual + SFTP
                         ↑
                  scanner (di cloud, tiap N menit) → DB cloud
```

## 1. Prasyarat

- VPS Ubuntu 24.04 LTS, kosong, akses root
- Domain `img.uteparts.id` sudah diarahkan ke IP VPS (A record)
- Port 80 dan 443 terbuka
- Nama file image default: `039438.webp`, `039438-2.webp`, `039438-thumb.webp`

## 2. Instalasi

Sumber kode wajib dari GitHub `https://github.com/bremspace/ute-parts-erp` branch `main`. Jangan memakai folder hasil copy lama.

```bash
git clone https://github.com/bremspace/ute-parts-erp.git /tmp/ute-installer
cd /tmp/ute-installer/installers/image-host
sudo bash install.sh
```

Installer menyalin `public/index.php` ke `/srv/img/app/index.php`. Kalau panel/API diperbarui di GitHub, jalankan ulang langkah di atas. Update cepat tanpa mengulang wizard:

```bash
cd /tmp/ute-installer
git pull --ff-only origin main
sudo install -m 0644 -o www-data -g www-data \
    installers/image-host/public/index.php /srv/img/app/index.php
sudo nginx -t && sudo systemctl reload nginx
```

Installer akan bertanya:

| Prompt | Isi |
|---|---|
| Domain gambar | `img.uteparts.id` |
| Email Let's Encrypt | email Anda |
| Username admin panel | mis. `admin` |
| Password admin panel | password kuat |
| Pakai Cloudflare Tunnel + DNS-01? | `y` kalau host dipasang lokal dan dipublish lewat Tunnel |
| Cloudflare API Token | hanya untuk mode DNS-01, butuh `Zone:DNS:Edit` + `Zone:Zone:Read` |

### Mode sertifikat

- **VPS publik, DNS biasa** → jawab `N`. Installer memakai HTTP-01 webroot; pastikan DNS `img.uteparts.id` mengarah langsung ke VPS (DNS-only, bukan proxy).
- **Lokal + Cloudflare Tunnel** → jawab `y`. Installer memakai **DNS-01** lewat API token Cloudflare, jadi tidak bergantung pada ACME HTTP yang lewat tunnel.

Untuk Tunnel, record DNS tetap **proxied** (orange cloud) dan CNAME ke `<tunnel-id>.cfargotunnel.com` — itu normal. Mode DNS-01 tidak perlu mengubahnya ke DNS-only.

Pada mode Tunnel, Nginx lokal **sengaja tidak** mengalihkan HTTP ke HTTPS. TLS diakhiri di Cloudflare edge, origin tetap HTTP supaya tidak terjadi loop redirect lewat tunnel. URL publik tetap `https://img.uteparts.id/...`.

Uji lokal:

```bash
curl -I -H "Host: img.uteparts.id" http://127.0.0.1/panel
```

Hasil yang benar: `200` atau `302` ke halaman login. Kalau masih `301 → https://...`, berarti konfigurasi lama masih aktif — jalankan ulang installer setelah `git pull`.

Di akhir installer akan tampil:

```
SELESAI
Panel   : https://img.uteparts.id/panel
Admin   : admin
Token mesin untuk cloud (simpan di Pengaturan → Integrasi):
<hex token>
```

**Simpan token mesin itu.** Token hanya tampil sekali di layar, tetapi bisa dibuat lagi dari panel (menu Token Mesin).

Installer melakukan:
- install Nginx + PHP-FPM + PHP SQLite + PHP GD + Certbot
- buat direktori `/srv/img/produk/` dan `/srv/img/app/`
- buat database SQLite `/srv/img/app/db.sqlite`
- buat admin + token mesin
- aktifkan HTTPS via Let's Encrypt
- pasang aturan hotlink (Referer) Nginx
- beri izin `www-data` untuk reload Nginx via sudoers

## 3. Panel `https://img.uteparts.id/panel`

### Role

| Role | Bisa |
|---|---|
| `admin` | upload, hapus, kelola akun, kelola token, atur domain hotlink, lihat log |
| `uploader` | upload & hapus gambar |
| `viewer` | lihat daftar file & log saja |

### Fitur

- **Upload manual**: isi SKU, index, centang thumbnail jika perlu, pilih file
- File bukan WebP otomatis dikonversi ke WebP oleh panel
- **Daftar file** + hapus
- **Domain hotlink**: daftar domain yang boleh memuat gambar, dipisah koma
- **Watermark**: aktif/nonaktif, teks, posisi, opacity, ukuran, warna — berlaku untuk upload baru (full + thumbnail)
- **Token mesin**: buat token untuk cloud
- **Akun**: tambah user + role
- **Log**: siapa mengupload/menghapus, SKU, nama file, IP, waktu

### Hotlink

Gambar hanya bisa dipakai dari domain yang diizinkan. Default:

```
uteparts.id,www.uteparts.id,localhost,127.0.0.1
```

`localhost` dan `127.0.0.1` wajib ada supaya client Docker lokal tetap bisa menampilkan gambar.

Perubahan domain langsung ditulis ke `/etc/nginx/conf.d/ute-hotlink-map.conf` lalu Nginx di-reload. Jika gambar tiba-tiba 403, cek panel → Domain hotlink.

## 4. Aturan nama file

Nama file ditentukan server, bukan user:

| File | Fungsi |
|---|---|
| `039438.webp` | gambar utama SKU `039438` |
| `039438-2.webp` | gambar ke-2 |
| `039438-3.webp` | gambar ke-3 |
| `039438-thumb.webp` | thumbnail utama |
| `039438-2-thumb.webp` | thumbnail gambar ke-2 |

SKU di-sanitize jadi lowercase dan hanya `[a-z0-9-]`.

## 5. Upload manual via SFTP (bulk)

Bisa langsung menaruh file ke:

```bash
/srv/img/produk/039438.webp
/srv/img/produk/039438-2.webp
```

Pastikan owner `www-data:www-data`. Setelah itu gambar **belum otomatis muncul di aplikasi** — jalankan scanner di cloud (lihat bagian berikut).

## 6. Setting di cloud (`uteparts.id`)

Masuk **Pengaturan & Sistem → Integrasi → Host Gambar Produk**:

| Field | Isi |
|---|---|
| Aktifkan host | ON |
| Base URL | `https://img.uteparts.id` |
| Token Mesin | token dari panel image host |
| Jeda Scanner | `20` menit (bisa diubah) |

Klik **Simpan Pengaturan**, lalu **Sync Sekarang** untuk langsung memindai.

Scheduler di cloud jalan tiap menit, tapi command hanya bekerja kalau jeda sudah terlampaui. Jadi mengubah jeda di UI langsung mengubah perilaku tanpa edit crontab.

## 7. API (untuk cloud)

Semua endpoint butuh header:

```
Authorization: Bearer <token mesin>
```

### Upload

```
POST /api/upload
X-SKU: 039438
X-Index: 2
X-Thumb: 0        (1 untuk thumbnail)
Content-Type: image/webp

<bytes WebP>
```

Response:

```json
{
  "success": true,
  "data": {
    "url": "https://img.uteparts.id/produk/039438-2.webp",
    "thumb": "https://img.uteparts.id/produk/039438-2-thumb.webp",
    "path": "produk/039438-2.webp",
    "thumb_path": "produk/039438-2-thumb.webp"
  }
}
```

### Daftar file

```
GET /api/files
```

Dipakai command `images:sync-from-host` di cloud.

## 8. Alur upload dari client

Client **tidak pernah** menyimpan token image host.

```
client upload → media.upload → cloud → API img.uteparts.id → DB cloud → sync balik ke client
```

Jadi cloud tetap master dan satu-satunya penulis data produk.

## 9. Troubleshooting

| Gejala | Penyebab / Solusi |
|---|---|
| Gambar 403 | Referer tidak ada di daftar hotlink, atau buka langsung tanpa referer (diizinkan) — cek panel → Domain hotlink |
| Certbot 404 lewat Tunnel | Pakai mode DNS-01 (`y` saat prompt) dengan Cloudflare API token |
| SSL gagal | DNS `img.uteparts.id` belum ke IP VPS, atau port 80 tertutup |
| Upload gagal 401 | Token mesin salah / belum diisi di cloud |
| File masuk tapi tidak muncul di aplikasi | Scanner belum jalan — klik Sync Sekarang di cloud |
| Nginx reload gagal | Cek sudoers `/etc/sudoers.d/ute-img-nginx` dan `sudo -n nginx -t` |
| PHP-FPM socket tidak ketemu | Cek `/run/php/php*-fpm.sock`, lalu sesuaikan variabel `PHP_FPM_SOCK` di installer |
| Panel blank | Cek `php -m` harus ada `pdo_sqlite`, `gd`; lihat log `/var/log/nginx/error.log` |

## 10. Backup

File gambar ada di `/srv/img/produk/`, database panel di `/srv/img/app/db.sqlite`.

```bash
tar czf /root/backup-img-$(date +%F).tar.gz /srv/img
```

Simpan backup ini terpisah dari backup database ERP cloud.
