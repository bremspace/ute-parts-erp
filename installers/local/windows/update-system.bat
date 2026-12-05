@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Bremspace ERP dan POS System - System Updater
for %%I in ("%~dp0..\..\..") do set "ROOT_DIR=%%~fI"
cd /d "%ROOT_DIR%"

echo ======================================================================
echo    Bremspace ERP dan POS System - Pembaruan Sistem Otomatis (Updater)
echo ======================================================================
echo.

set "PHP_BIN=php"
where php >nul 2>nul
if errorlevel 1 (
    if exist "%ROOT_DIR%\tools\php\php.exe" (
        set "PHP_BIN=%ROOT_DIR%\tools\php\php.exe"
    )
)

echo [INFO] Memeriksa lisensi dan pembaruan sistem...

:: 0. Node client Docker memakai image hasil BUILD lokal, bukan image registry.
::    Jalankan updater client (git pull -> rebuild -> force-recreate).
if exist "%ROOT_DIR%\installers\docker-client\one-click-update.ps1" (
    if exist "%ROOT_DIR%\installers\docker-client\docker-compose.yml" (
        echo [INFO] Terdeteksi node client Docker. Memperbarui dari source terbaru...
        powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT_DIR%\installers\docker-client\one-click-update.ps1"
        if errorlevel 1 (
            echo [ERROR] Update client gagal. Lihat installers\docker-client\one-click-update.log
            pause >nul
            exit /b 1
        )
        echo [OK] Client Docker diperbarui. Database lokal tidak dihapus.
        pause >nul
        exit /b 0
    )
)

:: 1. Jika berjalan dengan Docker (compose.yaml / docker-compose.yml biasa)
if exist "%ROOT_DIR%\compose.yaml" (
    where docker >nul 2>nul
    if not errorlevel 1 (
        echo [INFO] Mengunduh pembaruan kontainer Docker Bremspace...
        docker compose pull
        docker compose up -d
        docker compose exec -T app php artisan migrate --force
        docker compose exec -T app php artisan optimize:clear
        echo [OK] Kontainer Docker berhasil diperbarui ke versi terbaru!
        echo.
        echo ======================================================================
        echo Pembaruan sistem selesai. Tekan tombol apa saja untuk keluar...
        pause >nul
        exit /b 0
    )
)

"%PHP_BIN%" -r ^
"require_once 'scripts/updater/SystemUpdater.php'; ^
use Scripts\Updater\SystemUpdater; ^
$status = SystemUpdater::checkForUpdates(); ^
echo 'Status: ' . $status['message'] . PHP_EOL; ^
if (!$status['has_update']) { ^
    echo '[OK] Sistem sudah menggunakan versi terbaru.' . PHP_EOL; ^
    exit(0); ^
} ^
echo '[INFO] Mengunduh dan menerapkan pembaruan...' . PHP_EOL; ^
$res = SystemUpdater::executeUpdate(); ^
if ($res['success']) { ^
    echo '[OK] Pembaruan berhasil diterapkan!' . PHP_EOL; ^
} else { ^
    echo '[ERROR] Gagal: ' . $res['log'] . PHP_EOL; ^
    exit(1); ^
}"

echo.
echo ======================================================================
echo Pembaruan sistem selesai. Tekan tombol apa saja untuk keluar...
pause >nul
