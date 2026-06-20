@echo off
echo ========================================
echo Starting ApexTrade PHP Frontend
echo ========================================
echo.
echo Server will run at: http://localhost:8080
echo.
echo DO NOT close this window!
echo Press Ctrl+C to stop the server
echo.
cd /d "%~dp0apextrade-php-frontend\public"
php -S localhost:8080
pause
