<?php
/**
 * اتصال به پایگاه داده (PDO + MySQL)
 */
require_once __DIR__ . '/config.php';

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
    ]);
} catch (PDOException $e) {
    // در محیط واقعی پیام خطا نباید نمایش داده شود؛ اینجا برای راه‌اندازی آورده شده است
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "DB Error: " . $e->getMessage() . "\n");
    } else {
        http_response_code(503);
        echo '<!doctype html><meta charset="utf-8"><body dir="rtl" style="font-family:sans-serif;padding:40px">';
        echo '<h2>خطا در اتصال به پایگاه داده</h2>';
        echo '<p>لطفاً فایل <code>database.sql</code> را در phpMyAdmin وارد کرده و اطلاعات اتصال را در <code>includes/config.php</code> بررسی کنید.</p>';
        echo '<pre style="direction:ltr;text-align:left">' . htmlspecialchars($e->getMessage()) . '</pre></body>';
        exit;
    }
}
