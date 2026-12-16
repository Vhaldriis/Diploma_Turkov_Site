@echo off
chcp 65001 >nul
setlocal EnableDelayedExpansion

REM Корень проекта — папка, где лежит этот скрипт
cd /d "%~dp0"

REM Найти php.exe (в PATH или в типичном месте установки через winget)
where php >nul 2>&1
if errorlevel 1 (
    set "PHP=C:\Users\Vhaldriis\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
    if not exist "%PHP%" (
        echo php.exe не найден в PATH. Установите PHP или укажите путь в start-php.bat
        pause
        exit /b 1
    )
) else (
    set "PHP=php"
)

set "PORT=8080"
set "LOGDIR=%~dp0logs"
if not exist "%LOGDIR%" mkdir "%LOGDIR%"

echo ========================================
echo  Запуск PHP-стека сайта (дипломный проект)
echo ========================================
echo PHP: %PHP%
echo Сервер: http://localhost:%PORT%/
echo Логи: %LOGDIR%
echo.

REM Порт уже занят? (fsockopen удался = порт свободен = exit 1)
%PHP% -r "exit(@fsockopen('127.0.0.1', %PORT%, \$e, \$s, 2) ? 0 : 1);" >nul 2>&1
if errorlevel 1 (
    echo [1/1] Запуск PHP-сервера на :%PORT% …
    start /b "" %PHP% -S localhost:%PORT% -t php/public -c php/php.ini > "%LOGDIR%\php-server.log" 2>&1
    timeout /t 2 >nul
    echo    Готово (логи: %LOGDIR%\php-server.log)
) else (
    echo [ВНИМАНИЕ] Порт %PORT% уже занят — сервер не запущен.
)

echo.
echo Сайт запущен. Откройте http://localhost:%PORT%/ в браузере.
echo Админка: http://localhost:%PORT%/admin/ (логин admin — пароль выводится в консоль при первом запуске)
echo.
echo Для остановки закройте это окно или выполните:
echo   taskkill /F /IM php.exe
echo.
pause
