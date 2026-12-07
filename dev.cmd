@echo off
rem ============================================================
rem  Joorsa — one-click dev setup (Windows)
rem  Double-click this file: it installs every dependency and
rem  starts the dev servers. Nothing else is needed.
rem ============================================================
setlocal enabledelayedexpansion
chcp 65001 >nul
title Joorsa — dev

cd /d "%~dp0"

echo.
echo  ===== جورسا — راه‌اندازی توسعه =====
echo.

rem ---------- 1) prerequisites ----------
where php >nul 2>nul
if errorlevel 1 (
    echo  [خطا] PHP پیدا نشد. PHP 8.3 یا بالاتر را نصب کنید و به PATH اضافه کنید.
    echo         https://windows.php.net/download/
    goto :fail
)

where composer >nul 2>nul
if errorlevel 1 (
    echo  [خطا] Composer پیدا نشد. از https://getcomposer.org نصب کنید.
    goto :fail
)

where node >nul 2>nul
if errorlevel 1 (
    echo  [خطا] Node.js پیدا نشد. نسخه ۲۰ یا بالاتر از https://nodejs.org نصب کنید.
    goto :fail
)

echo  [۱/۸] پیش‌نیازها (PHP / Composer / Node) اوکی.
echo         PHP     : 
php -v | findstr /r "^PHP"
echo         Node    : 
node -v

rem ---------- 2) composer ----------
echo.
echo  [۲/۸] نصب پکیج‌های PHP...
call composer install --no-interaction --prefer-dist --quiet
if errorlevel 1 (
    echo  [خطا] نصب Composer ناموفق بود. خروجی بالا را ببینید.
    goto :fail
)

rem ---------- 3) npm ----------
echo  [۳/۸] نصب پکیج‌های Node (ممکن است چند دقیقه طول بکشد)...
call npm install --no-audit --no-fund
if errorlevel 1 (
    echo  [خطا] نصب npm ناموفق بود.
    goto :fail
)

rem ---------- 4) env + key ----------
echo  [۴/۸] فایل تنظیمات...
if not exist ".env" (
    copy .env.example .env >nul
    echo        .env از نمونه ساخته شد.
)
findstr /r /c:"^APP_KEY=base64" .env >nul 2>nul
if errorlevel 1 (
    call php artisan key:generate --force >nul
    echo        کلید برنامه ساخته شد.
) else (
    echo        کلید برنامه از قبل هست.
)

rem ---------- 5) database services ----------
echo  [۵/۸] دیتابیس و Redis...
powershell -NoProfile -Command "exit (Test-NetConnection -ComputerName 127.0.0.1 -Port 5432 -InformationLevel Quiet -WarningAction SilentlyContinue)" >nul 2>nul
if errorlevel 1 (
    where docker >nul 2>nul
    if errorlevel 1 (
        echo  [هشدار] PostgreSQL روی 5432 در دسترس نیست و Docker هم نصب نیست.
        echo          اگر دیتابیس جای دیگری است، در .env تنظیم کنید و دوباره dev.cmd را بزنید.
        goto :fail
    )
    echo        در حال راه‌اندازی PostgreSQL و Redis با Docker...
    call docker compose -f compose.dev.yml up -d
    if errorlevel 1 (
        echo  [خطا] اجرای Docker ناموفق بود. Docker Desktop را باز کنید و دوباره تلاش کنید.
        goto :fail
    )
    echo        چند ثانیه صبر می‌کنیم تا دیتابیس بالا بیاید...
    timeout /t 8 /nobreak >nul
) else (
    echo        PostgreSQL روی 5432 در دسترس است.
)

rem ---------- 6) migrate ----------
echo  [۶/۸] مایگریشن دیتابیس...
call php artisan migrate --force
if errorlevel 1 (
    echo  [خطا] مایگریشن ناموفق بود. تنظیمات DB_* در .env را چک کنید.
    goto :fail
)

rem ---------- 7) assets ----------
echo  [۷/۸] ساخت asset ها (فونت، برند، آیکون)...
call npm run build
if errorlevel 1 (
    echo  [خطا] بیلد فرانت‌اند ناموفق بود.
    goto :fail
)

rem ---------- 8) start servers ----------
echo  [۸/۸] راه‌اندازی سرورها...
echo.
echo  ============================================================
echo   آماده‌ست!
echo     سایت      :  http://127.0.0.1:8000
echo     راهنمای UI :  http://127.0.0.1:8000/_ui
echo     Vite       :  پنجره «Joorsa — Vite»
echo     Horizon    :  پنجره «Joorsa — Horizon»  (http://127.0.0.1:8000/horizon)
echo   برای توقف، پنجره‌ها را ببندید.
echo  ============================================================
echo.

start "Joorsa — Vite" cmd /k "cd /d %~dp0 && npm run dev"
start "Joorsa — Horizon" cmd /k "cd /d %~dp0 && php artisan horizon"
timeout /t 3 /nobreak >nul
call php artisan serve
goto :end

:fail
echo.
echo  راه‌اندازی متوقف شد. مشکلات بالا را رفع کنید و دوباره dev.cmd را اجرا کنید.
pause
exit /b 1

:end
pause
