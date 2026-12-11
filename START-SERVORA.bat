@echo off
setlocal
title Servora website - keep this window open
cd /d "%~dp0"
if not exist artisan goto wrongfolder
if not exist .env goto noenv

set "PHPDIR=C:\php84"
if not exist "%PHPDIR%\php.exe" set "PHPDIR=C:\xampp\php"
set "PHP=%PHPDIR%\php.exe"
if not exist "%PHP%" goto nophp
"%PHP%" -n -r "exit(version_compare(PHP_VERSION,'8.4.0','>=')?0:1);" || goto nophp

rem Local PHP settings for this website only. Nothing outside this folder is changed.
if not exist runtime mkdir runtime
> runtime\php.ini echo extension_dir="%PHPDIR%\ext"
for %%E in (curl fileinfo mbstring openssl pdo_mysql pdo_sqlite zip) do >> runtime\php.ini echo extension=%%E
>> runtime\php.ini echo upload_max_filesize=8M
>> runtime\php.ini echo post_max_size=10M
set "CA="
if exist "C:\xampp\apache\bin\curl-ca-bundle.crt" set "CA=C:\xampp\apache\bin\curl-ca-bundle.crt"
if defined CA >> runtime\php.ini echo curl.cainfo="%CA%"
if defined CA >> runtime\php.ini echo openssl.cafile="%CA%"
set "PHPRC=%~dp0runtime"

echo Preparing the website...
"%PHP%" setup-servora.php || goto failed
"%PHP%" artisan config:clear || goto failed
if not exist "public\storage\" if exist "public\storage" del "public\storage"
if not exist "public\storage\" "%PHP%" artisan storage:link

start "Servora chat server - keep open" cmd /k ""%PHP%" artisan reverb:start"
start "" cmd /c "timeout /t 4 >nul & start http://127.0.0.1:8000"
echo.
echo Website: http://127.0.0.1:8000    Keep this window open.
"%PHP%" artisan serve --host=127.0.0.1 --port=8000 --no-reload
pause
exit /b

:wrongfolder
echo This file must stay in the folder that contains "artisan".
goto stop
:noenv
echo The .env settings file is missing. Copy .env.example and name the copy .env
goto stop
:nophp
echo PHP 8.4 or newer was not found. See README.txt, step 1.
goto stop
:failed
echo.
echo Setup failed. Read the message above, then check README.txt.
:stop
pause
