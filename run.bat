@echo off
title SponSort Local Server
echo ========================================================
echo   Memulai Server SponSort (B2B Sponsorship Platform)
echo ========================================================
echo.

where npx >nul 2>nul
if %errorlevel% equ 0 (
    echo Menggunakan npx serve di http://localhost:8000 ...
    start "" "http://localhost:8000"
    npx --yes serve -l 8000 .
    exit /b 0
)

where python >nul 2>nul
if %errorlevel% equ 0 (
    echo Menggunakan Python HTTP Server di http://localhost:8000 ...
    start "" "http://localhost:8000"
    python -m http.server 8000
    exit /b 0
)

if exist "C:\xampp\php\php.exe" (
    echo Menggunakan PHP Built-in Server di http://localhost:8000 ...
    start "" "http://localhost:8000"
    "C:\xampp\php\php.exe" -S localhost:8000
    exit /b 0
)

echo [ERROR] Tidak ditemukan Node.js (npx), Python, atau PHP.
pause
exit /b 1
