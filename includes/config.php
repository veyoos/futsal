<?php
/**
 * تنظیمات اصلی سایت جام کارگری فوتسال گهرزمین
 * ------------------------------------------------------------------
 * دیتابیس را از فایل database.sql (از طریق phpMyAdmin) وارد کنید،
 * سپس مقادیر زیر را با اطلاعات هاست خود تنظیم نمایید.
 *
 * APP_BASE: اگر سایت را در پوشه ریشه (root) هاست گذاشتید همان «/» بماند.
 *           اگر در زیرپوشه‌ای مثل /futsal/ قرار دادید، مقدار را به «/futsal/» تغییر دهید.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'gz_futsal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'جام کارگری فوتسال گهرزمین');
define('ORG_NAME', 'شرکت معدنی و صنعتی گهرزمین');
define('APP_BASE', '/');

define('UPLOAD_PLAYERS', 'uploads/players/');
define('UPLOAD_INSURANCE', 'uploads/insurance/');
define('TEAM_LOGOS', 'assets/team-logos/');
define('ICONS_DIR', 'assets/icons/');

// شروع نشست (session) — باید پیش از هر خروجی اجرا شود
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
