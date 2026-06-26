@echo off
chcp 65001 >nul
echo.
echo  ========================================
echo   База сотрудников — запуск
echo  ========================================
echo.
echo  1. Убедитесь, что в приложении Local сайт mnu-newsroom ЗАПУЩЕН (Start)
echo  2. Сейчас откроется браузер...
echo.
timeout /t 2 >nul
start "" "https://mnu-newsroom.local/staff-directory/check.php"
echo.
echo  Если не открылось, попробуйте вручную:
echo    https://mnu-newsroom.local/staff-directory/check.php
echo    http://127.0.0.1:10004/staff-directory/check.php
echo.
pause
