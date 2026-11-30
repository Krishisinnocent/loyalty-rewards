@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
echo Make sure MySQL is started in the XAMPP Control Panel.
echo.
"%PHP%" database\setup.php --demo %*
echo.
pause
