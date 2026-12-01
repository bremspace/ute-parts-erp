BREMSPACE PRINT AGENT — INSTALL (PC KARYAWAN)

CARA PASANG
1. Copy file BremspacePrintAgentSetup.exe ke PC.
2. Double-click.
3. Selesai. Tidak perlu install Node.js, tidak perlu QZ Tray, tidak perlu key.

Jika Windows menampilkan peringatan SmartScreen:
   klik "More info" -> "Run anyway".

AGEN AKAN OTOMATIS JALAN SAAT LOGIN.
Agen muncul sebagai ikon di POJOK KANAN BAWAH (system tray).
Saat pertama jalan, muncul notifikasi: "Bremspace Print Agent aktif".

CARA MELIHAT STATUS
- Ikon di pojok kanan bawah (system tray): klik dua kali atau klik kanan -> "Buka Status".
- Atau buka Start Menu -> "Bremspace Print Agent".
Akan muncul jendela: status AKTIF, endpoint, dan daftar printer.
Klik kanan ikon -> "Keluar" untuk menghentikan.

CEK AGEN
Buka browser: http://127.0.0.1:19190/health
Harus muncul: {"ok":true,"service":"bremspace-print-agent","version":1}

PAKAI DI ERP
Buka Pengaturan -> Printer.
Dropdown printer akan terisi otomatis.
Pilih printer untuk Struk / Label, lalu klik Simpan Peta Printer.

MENGHAPUS
Jalankan uninstall.ps1 (atau hapus folder %LOCALAPPDATA%\Bremspace\PrintAgent
dan nilai registry HKCU\Software\Microsoft\Windows\CurrentVersion\Run\BremspacePrintAgent).

CATATAN
- Printer Windows harus sudah terinstall di PC.
- Ganti PC = copy setup EXE ini, jalankan, lalu pilih ulang printer di ERP.
