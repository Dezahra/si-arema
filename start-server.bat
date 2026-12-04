@echo off
title Server Arsip BPS Kota Malang
color 0A

echo ============================================================
echo   MENJALANKAN SERVER SISTEM PENGARSIPAN BOKS BPS KOTA MALANG
echo ============================================================
echo.
echo Alamat Sistem: http://127.0.0.1:8000
echo Panel Admin  : http://127.0.0.1:8000/admin
echo.
echo [INFO] Jangan menutup jendela ini selama menggunakan aplikasi.
echo.

start "" "http://127.0.0.1:8000/admin"

php artisan serve --host=0.0.0.0 --port=8000

pause
