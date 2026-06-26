@echo off
chcp 65001 >nul
title База сотрудников — запуск

set PHP="C:\Users\LEGION 5\AppData\Roaming\Local\lightning-services\php-8.2.27+1\bin\win64\php.exe"
set EXT="C:\Users\LEGION 5\AppData\Roaming\Local\lightning-services\php-8.2.27+1\bin\win64\ext"
set DIR=%~dp0

if not exist %PHP% (
    echo [ОШИБКА] PHP не найден. Установите Local или укажите путь к php.exe в этом файле.
    pause
    exit /b 1
)

echo.
echo  ==========================================
echo    База сотрудников — автономный запуск
echo  ==========================================
echo.
echo  Сервер:  http://localhost:8080
echo  Установка: http://localhost:8080/install.php
echo.
echo  Не закрывайте это окно пока работаете с системой!
echo  Для остановки нажмите Ctrl+C
echo.

cd /d "%DIR%"
start "" "http://localhost:8080/install.php"
%PHP% -c "%DIR%php.ini" -S localhost:8080 -t "%DIR%"
