@echo off
echo Starting Sari Sari Store IMS...

REM Check if PHP exists
if not exist "php\php.exe" (
    echo PHP not found in php/ folder. Please download PHP and extract to php/ folder.
    pause
    exit /b 1
)

REM Start MySQL (assuming it's installed as service or running)
echo Starting MySQL...
REM If MySQL is not running, uncomment the line below
REM start "" "mysql\bin\mysqld.exe" --console

REM Wait a bit for MySQL to start
timeout /t 2 /nobreak > nul

REM Start PHP server
echo Starting PHP server on localhost:8000...
cd tanginamers2
start "" "..\php\php.exe" -c "..\php\php.ini" -S localhost:8000

echo System started. Open http://localhost:8000 in your browser.
pause