# Label Stiker Barang Retur

## Ringkasan

Setiap barang yang diretur konsumen mendapat **label stiker** dengan QR code. QR mengarah ke halaman detail publik yang bisa dibagikan ke supplier tanpa login.

- Dibuat otomatis saat retur disimpan (`label_token` unik per item).
- Bisa dicetak manual, atau auto-print saat retur disimpan.
- Ukuran default **33 × 15 mm**, bisa 40×20, 50×30, 58×40, atau custom.
- Halaman detail memuat seluruh rincian: identitas barang, kondisi, status karantina, lokasi gudang/rak, supplier, dokumen retur, barang tukar, foto bukti, dan riwayat audit.

## Akses

| Kebutuhan | Lokasi |
|---|---|
| Manual | `/app/pos/retur` → klik no. retur → tombol **🏷️ Cetak Label** / **🔎 Detail Publik / Share** per item |
| Auto-print | `/app/printer/label` → kartu **Label Stiker Barang Retur** → centang "Auto-print label saat retur disimpan" → Simpan |
| Ubah ukuran / base URL | `/app/printer/label` → kartu yang sama |
| Detail publik | `https://uteparts.id/retur-label/{token}` |
| Cetak label | `https://uteparts.id/retur-label/{token}/print` (tambah `?auto=1` untuk langsung print) |

## Pengaturan (`label_retur_config`)

- `width` / `height` / `preset` — ukuran label.
- `copies` — jumlah salinan per cetak (1–20).
- `auto_print` — buka tab cetak otomatis setelah retur disimpan.
- `public_base_url` — domain yang dipakai QR. **Harus** domain cloud (`https://uteparts.id`) agar supplier bisa mengakses; jangan `localhost`.
- `show_customer` — tampilkan telepon pelanggan di detail publik (default mati).
- `show_photos`, `show_audit` — tampilkan foto/audit (default aktif).

## Foto bukti

Foto di-upload ke disk `public` path `retur-bukti/...` di client. Foto **tidak** ikut alur `media.upload` produk, tetapi dikirim dengan event `retur_media.upload` oleh `sync:media-upload` (tiap 5 menit). Cloud menyimpan file di path yang sama, sehingga URL `/storage/retur-bukti/...` di halaman publik tetap berfungsi.

## Keamanan

- Token acak 40 karakter berfungsi sebagai "secret link". Siapa pun yang punya URL bisa melihat detail — perlakukan seperti kredensial.
- Matikan `show_customer` bila detail dibagikan ke pihak yang tidak perlu melihat kontak pelanggan.
- QR tidak memuat data sensitif mentah, hanya URL detail.

## Catatan deploy

- Migrasi `2026_12_06_060000_add_label_token_to_return_penjualan_item` menambah `label_token` + `label_printed_at` dan mengisi token untuk baris lama.
- Baris lama yang sudah ada di client dan cloud bisa mendapat token berbeda. Pastikan item di-`touch` ulang agar event `return_penjualan_item.upsert` membawa token client ke cloud (LWW ketat).
