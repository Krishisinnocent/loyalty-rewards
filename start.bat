@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
"%PHP%" -v >nul 2>&1
if errorlevel 1 (
    echo PHP was not found. Install XAMPP in C:\xampp, or edit the PHP path in this file.
    pause
    exit /b 1
)
if not exist ".env" (
    echo Run setup.bat first.
    pause
    exit /b 1
)
netstat -ano | findstr /r /c:":8080 .*LISTENING" >nul
if not errorlevel 1 (
    echo Port 8080 is already in use, perhaps by XAMPP Apache. See "Port 8080" in README.md.
    pause
    exit /b 1
)
echo.
echo  BoxPoints is running at  http://localhost:8080
echo  Keep this window open. Press Ctrl+C to stop.
echo.
"%PHP%" -S localhost:8080 -t public public\router.php
pause
