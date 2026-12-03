@echo off
setlocal
cd /d "%~dp0"
echo ============================================
echo  UTEParts Docker Client - Update Sekali Klik
echo ============================================
echo.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0one-click-update.ps1"
echo.
echo Tekan tombol apa saja untuk menutup...
pause >nul
