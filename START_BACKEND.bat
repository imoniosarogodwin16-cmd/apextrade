@echo off
echo ========================================
echo Starting ApexTrade Plain PHP Backend
echo ========================================
echo.
echo Server will run at: http://localhost:8081
echo API URL: http://localhost:8081/api/v1
echo.
echo DO NOT close this window!
echo Press Ctrl+C to stop the server
echo.
cd /d "%~dp0apextrade-plain-php-backend\public"
php -S localhost:8081
pause
