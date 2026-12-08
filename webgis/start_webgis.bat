@echo off
chcp 65001 >nul
echo ====================================================================
echo   HE THONG WEBGIS NGAN HANG - PGD - TRU ATM TP. CAN THO (CT617)
echo ====================================================================
cd /d "%~dp0"
set "PHPRC=%~dp0"

echo [1/2] Khoi dong PostgreSQL + PostGIS (Docker Compose)...
docker compose up -d --wait

echo [2/2] Khoi dong Laravel WebGIS Server tai http://127.0.0.1:8000 ...
"C:\xampp\php\php.exe" -c "%~dp0php.ini" -S 127.0.0.1:8000 -t "%~dp0public"
