@echo off
echo ========================================
echo Starting ApexTrade Frontend and Backend
echo ========================================
echo.
echo Opening both servers in separate windows...
echo.

REM Start Backend in a new window
start "ApexTrade Backend" cmd /k "cd /d ""%~dp0apextrade-plain-php-backend\public"" && php -S localhost:8081"

REM Wait a second to let backend start
timeout /t 1 /nobreak >nul

REM Start Frontend in a new window
start "ApexTrade Frontend" cmd /k "cd /d ""%~dp0apextrade-php-frontend\public"" && php -S localhost:8080"

echo.
echo ========================================
echo Both servers are starting!
echo ========================================
echo Frontend: http://localhost:8080
echo Backend:  http://localhost:8081/api/v1
echo.
echo You can close this window - the servers will stay open.
echo.
timeout /t 3
