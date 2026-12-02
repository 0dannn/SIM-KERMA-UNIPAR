@echo off
title SIM-KERMA UNIPAR - Local Network Server (LAN)
cd /d "%~dp0"

echo ==================================================
echo   SIM-KERMA UNIPAR - Server Lokal (Akses LAN)
echo ==================================================

netstat -ano | findstr ":3306 " >nul
if errorlevel 1 (
    echo [1/2] Menyalakan MySQL XAMPP (port 3306)...
    start "" /B "C:\xampp\mysql\bin\mysqld.exe"
    timeout /t 3 /nobreak >nul
) else (
    echo [1/2] MySQL sudah berjalan di port 3306.
)

echo [2/2] Menyalakan server web di 0.0.0.0:8000 ...
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
    for /f "tokens=1" %%b in ("%%a") do (
        echo       Akses perangkat lain: http://%%b:8000
    )
)
echo       Akses komputer ini : http://127.0.0.1:8000
echo       Tekan Ctrl+C untuk menghentikan server.
echo.
start "" "http://127.0.0.1:8000"
"C:\Users\User\.config\herd\bin\php84\php.exe" -S 0.0.0.0:8000 -t public
