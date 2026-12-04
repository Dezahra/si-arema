@echo off
title Backup Data Pengarsipan BPS Kota Malang
color 1F

echo ============================================================
echo   CADANGKAN DATA SISTEM PENGARSIPAN BOKS BPS KOTA MALANG
echo ============================================================
echo.
echo Sedang membuat cadangan database dan berkas scan PDF...
echo Harap tunggu sebentar...
echo.

php artisan archive:backup

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ============================================================
    echo   Pencadangan Selesai! Membuka folder file backup...
    echo ============================================================
    explorer "%~dp0storage\app\backups"
) else (
    echo.
    echo [ERROR] Terjadi kesalahan saat melakukan pencadangan.
)

echo.
pause
