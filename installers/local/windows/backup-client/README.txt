BACKUP CLOUD → PC (OTOMATIS)

Cloud sudah membuat backup tiap 02:00 dan 13:00 di storage/app/backups.
Folder ini berisi penjemput backup tersebut ke PC karyawan.

CARA PASANG
1. Pastikan .env aplikasi (atau storage/.env) berisi:
   SYNC_REMOTE_URL=https://uteparts.id
   SYNC_API_SECRET=<sama dengan cloud>
   SYNC_NODE_ID=<id node client>
2. Jalankan:
   powershell -ExecutionPolicy Bypass -File install-backup-task.ps1
3. Tugas Windows "Bremspace Cloud Backup" jalan tiap 03:30 & 14:00.
4. Shortcut Start Menu "Cek Backup Bremspace" — klik untuk cek & buka folder backup.

UJI MANUAL
powershell -ExecutionPolicy Bypass -File auto-backup.ps1

HASIL
- File masuk ke: Documents\BremspaceBackups
- Log: Documents\BremspaceBackups\backup.log
- Backup lebih tua dari 7 hari otomatis dihapus.
- File diverifikasi ukuran + SHA256 sebelum disimpan.

GANTI FOLDER / RETENSI
powershell -ExecutionPolicy Bypass -File install-backup-task.ps1 -TargetDir "D:\Backup" -KeepDays 14 -RemoteUrl "https://uteparts.id"

Catatan:
- Kalau SYNC_REMOTE_URL di .env kosong, skrip memakai -RemoteUrl (default https://uteparts.id).
- SYNC_API_SECRET sebaiknya diisi di .env. Parameter -ApiSecret hanya untuk uji
  sekali jalan — jangan disimpan di Task Scheduler karena terlihat di argumen tugas.

CATATAN
- Memakai tanda tangan HMAC SYNC_API_SECRET — tidak perlu password admin.
- Endpoint hanya melayani nama backup valid & HMAC benar.
- Task berjalan saat user sedang login (task level user).
