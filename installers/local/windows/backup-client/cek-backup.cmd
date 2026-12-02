@echo off
title Cek UTE Database Backup
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0auto-backup.ps1"
if errorlevel 1 (
  echo.
  echo Cek backup gagal. Lihat backup.log untuk detail.
  pause
) else (
  explorer "%USERPROFILE%\Documents\UTEDatabaseBackups"
)
