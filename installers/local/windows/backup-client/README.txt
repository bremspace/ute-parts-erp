BACKUP CLOUD → PC (OTOMATIS)

CARA PALING MUDAH (APLIKASI TRAY)
- Instal: jalankan installers/local/windows/backup-app/dist/UTEDatabaseBackupSetup.exe
- Ikon muncul di system tray. Klik kanan:
  * Cek Sekarang
  * Pengaturan... (interval menit/jam, jalankan saat dibuka, jalankan saat ditutup,
    folder, retensi hari, URL cloud, API secret)
  * Buka Folder Backup
  * Keluar
- Agen jalan otomatis saat login lewat registry Run.

PENGATURAN YANG DIDUKUNG
- Interval: isi angka + pilih Menit atau Jam (mis. 30 Menit atau 6 Jam).
- "Jalankan sekali saat aplikasi dibuka" — cek langsung saat tray start.
- "Jalankan sekali saat aplikasi ditutup" — cek sebelum keluar.

CARA LAMA (Task Scheduler) — sudah dinonaktifkan di PC ini, cukup sebagai cadangan.

Cloud sudah membuat backup tiap 02:00 dan 13:00 di storage/app/backups.
Folder ini berisi penjemput backup tersebut ke PC karyawan.

CARA PASANG
1. Pastikan .env aplikasi (atau storage/.env) berisi:
   SYNC_REMOTE_URL=https://uteparts.id
   SYNC_API_SECRET=<sama dengan cloud>
   SYNC_NODE_ID=<id node client>
2. Jalankan:
   powershell -ExecutionPolicy Bypass -File install-backup-task.ps1
3. Tugas Windows "UTE Database Backup" jalan tiap 03:30 & 14:00.
4. Shortcut Start Menu "Cek UTE Database Backup" — klik untuk cek & buka folder backup.

UJI MANUAL
powershell -ExecutionPolicy Bypass -File auto-backup.ps1

HASIL
- File masuk ke: Documents\UTEDatabaseBackups
- Log: Documents\UTEDatabaseBackups\backup.log
- Backup lebih tua dari 7 hari otomatis dihapus.
- File diverifikasi ukuran + SHA256 sebelum disimpan.

GANTI FOLDER / RETENSI
powershell -ExecutionPolicy Bypass -File install-backup-task.ps1 -TargetDir "D:\Backup" -KeepDays 14 -RemoteUrl "https://uteparts.id"

Catatan:
- Kalau SYNC_REMOTE_URL di .env kosong, skrip memakai -RemoteUrl (default https://uteparts.id).
- SYNC_API_SECRET sebaiknya diisi di .env. Aplikasi tray menyimpannya terenkripsi
  (DPAPI) dan mengirimkannya lewat environment variable, bukan argumen proses.
- Parameter -ApiSecret hanya untuk uji sekali jalan. Jangan dipakai di Task
  Scheduler: argumen tugas tersimpan plain di XML.

CATATAN
- Memakai tanda tangan HMAC SYNC_API_SECRET — tidak perlu password admin.
- Endpoint hanya melayani nama backup valid & HMAC benar.
- Task berjalan saat user sedang login (task level user).
