# ⚠️ ARSIP — JANGAN DIJALANKAN DI PRODUKSI

Folder ini berisi installer/restore script lama (generasi sebelum Bremspace ERP).
Beberapa di antaranya bersifat **destruktif**:

- `install-ute.sh` — `git reset --hard origin/main` dan `rm -rf` seluruh isi webroot.
- `clean-omo.sh` / `clean-omo-windows.bat` — menghapus konfigurasi agen lama.
- `restore-windows.bat`, `restore-local-environment.sh` — menimpa environment kerja.

Gunakan installer yang masih didukung:

| Kebutuhan | Installer |
|---|---|
| VPS bare Linux | `installers/vps/install.sh` atau `start-install-vps.sh` |
| Docker cloud / server | `installers/docker/install.sh` |
| Docker client toko | `installers/docker-client/install.sh` |
| Windows lokal | `installers/local/windows/install.ps1` |
| Linux lokal | `installers/local/linux/setup-local-store-node.sh` |
| Android Termux | `installers/local/android-termux/install-termux.sh` |
| Print agent Windows | `installers/local/windows/print-agent/README.txt` |

Semua path di bawah folder ini dianggap **legacy** dan tidak diuji terhadap kode saat ini.
