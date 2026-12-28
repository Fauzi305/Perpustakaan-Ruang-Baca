@echo off
setlocal
title Ruang Baca
cd /d "%~dp0"
set "RB_PHP=C:\xampp\php\php.exe"
if not exist "%RB_PHP%" (
  echo PHP XAMPP tidak ditemukan di C:\xampp\php.
  echo Pasang XAMPP PHP 8.2 atau lebih baru, lalu buka file ini lagi.
  pause
  exit /b 1
)
set "RB_INTL="
"%RB_PHP%" -r "exit(extension_loaded('intl') ? 0 : 1);" >nul 2>&1
if errorlevel 1 set "RB_INTL=-d extension=intl"
"%RB_PHP%" %RB_INTL% "tools\launch.php" %*
if errorlevel 1 pause
endlocal
