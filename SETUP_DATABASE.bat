@echo off
echo ========================================
echo ApexTrade Database Setup
echo ========================================
echo.
echo [1/5] Checking for MySQL...
echo.

cd /d "%~dp0apextrade-plain-php-backend"

echo.
echo [2/5] Creating database...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS apextrade;" 2>nul
if errorlevel 1 (
    echo.
    echo ========================================
    echo ERROR: Could not connect to MySQL!
    echo Please make sure XAMPP or MySQL is running!
    echo ========================================
    echo.
    pause
    exit /b
)

echo.
echo [3/5] Importing plain PHP SQL schema...
mysql -u root apextrade < database\schema.sql

echo.
echo [4/5] Sample data included in schema.sql

echo.
echo [5/5] Database setup complete!
echo.
echo ========================================
echo You can now start the servers with START_ALL.bat
echo ========================================
echo.
pause
