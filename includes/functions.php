<?php
/**
 * توابع کمکی عمومی سایت
 */

/** مسیر نسبت به ریشه برنامه (با inlcude در همه صفحات یکسان است) */
function a($path)
{
    global $APP_BASE_OVERRIDE;
    $base = defined('APP_BASE') ? APP_BASE : '/';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** خروجی ایمن متن برای HTML */
function e($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** هدایت به یک مسیر */
function redirect($path)
{
    header('Location: ' . a($path));
    exit;
}

/**
 * آیکون (فایل محلی در پوشه assets/icons)
 * اگر نسخه PNG (مثلاً آیکون‌های Microdot دانلودشده با اسکریپت scripts/)
 * وجود داشته باشد همان استفاده می‌شود؛ در غیر این صورت SVG محلی.
 */
function icon($name, $size = 22, $class = '')
{
    $png = __DIR__ . '/../' . ICONS_DIR . $name . '.png';
    $ext = file_exists($png) ? 'png' : 'svg';
    $src = a(ICONS_DIR . $name . '.' . $ext);
    return '<img src="' . $src . '" width="' . (int)$size . '" height="' . (int)$size .
           '" class="icon ' . e($class) . '" alt="" aria-hidden="true">';
}

/** خواندن یک تنظیم از جدول settings */
function get_setting($key, $default = '')
{
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        try {
            $stmt = $pdo->query("SELECT * FROM settings WHERE id=1");
            $cache = $stmt->fetch() ?: [];
        } catch (Exception $ex) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

/** وضعیت مهلت ثبت‌نام تیم: open | not_started | ended (از تنظیمات مدیر) */
function team_registration_status()
{
    $start = (string)(get_setting('reg_start', '') ?: '');
    $end = (string)(get_setting('reg_end', '') ?: '');
    $now = time();
    if ($start !== '' && $now < strtotime($start)) return 'not_started';
    if ($end !== '' && $now > strtotime($end)) return 'ended';
    return 'open';
}

/** نرمال‌سازی شماره پرسنلی: تبدیل ارقام فارسی/عربی به انگلیسی، حذف فاصله و صفرهای اول */
function normalize_personnel($s)
{
    $s = trim((string)$s);
    if ($s === '') return '';
    $map = [];
    foreach (['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'] as $i => $ch) $map[$ch] = (string)$i;
    foreach (['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'] as $i => $ch) $map[$ch] = (string)$i;
    $s = strtr($s, $map);
    $s = preg_replace('/\s+/', '', $s);
    $s = ltrim($s, '0');
    return $s === '' ? '0' : $s;
}

/** آیا شماره پرسنلی (پس از نرمال‌سازی) تکراری است؟ */
function personnel_exists($normalized, $excludeId = 0)
{
    global $pdo;
    $stmt = $pdo->query("SELECT id, personnel_number FROM players WHERE personnel_number IS NOT NULL AND personnel_number <> ''");
    foreach ($stmt->fetchAll() as $row) {
        if ((int)$row['id'] === (int)$excludeId) continue;
        if (normalize_personnel($row['personnel_number']) === $normalized) return true;
    }
    return false;
}

/** پیام‌های فلش (موقت) */
function flash_set($msg, $type = 'info')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function flash_show()
{
    if (!empty($_SESSION['flash'])) {
        $t = $_SESSION['flash']['type'];
        $m = e($_SESSION['flash']['msg']);
        unset($_SESSION['flash']);
        $color = $t === 'error' ? 'var(--danger)' : ($t === 'success' ? 'var(--ok)' : 'var(--accent)');
        echo '<div class="flash" style="--c:' . $color . '">' . $m . '</div>';
    }
}

/** تولید توکن CSRF */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}
function csrf_input()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_valid()
{
    return isset($_POST['csrf']) && hash_equals((string)($_SESSION['csrf'] ?? ''), (string)$_POST['csrf']);
}

/**
 * تبدیل متن فارسی به اسلاگ انگلیسی (برای ساخت نام‌کاربری)
 * نگاشت حروف فارسی به لاتین + حذف کاراکترهای غیرمجاز
 */
function persian_to_slug($text)
{
    $map = [
        'ا'=>'a','آ'=>'a','ب'=>'b','پ'=>'p','ت'=>'t','ث'=>'s','ج'=>'j','چ'=>'ch','ح'=>'h','خ'=>'kh',
        'د'=>'d','ذ'=>'z','ر'=>'r','ز'=>'z','ژ'=>'zh','س'=>'s','ش'=>'sh','ص'=>'s','ض'=>'z','ط'=>'t',
        'ظ'=>'z','ع'=>'a','غ'=>'gh','ف'=>'f','ق'=>'gh','ک'=>'k','گ'=>'g','ل'=>'l','م'=>'m','ن'=>'n',
        'و'=>'v','ه'=>'h','ی'=>'y','ئ'=>'y','ء'=>'a','ؤ'=>'v','ي'=>'y','ە'=>'e',
    ];
    $out = '';
    $text = (string)$text;
    $len = mb_strlen($text, 'UTF-8');
    for ($i = 0; $i < $len; $i++) {
        $ch = mb_substr($text, $i, 1, 'UTF-8');
        if (isset($map[$ch])) {
            $out .= $map[$ch];
        } elseif (ctype_alpha($ch)) {
            $out .= $ch;
        } elseif (ctype_digit($ch)) {
            $out .= $ch;
        } elseif ($ch === ' ' || $ch === '_' || $ch === '-') {
            $out .= '-';
        }
    }
    $out = preg_replace('/-+/', '-', trim($out, '-'));
    $out = preg_replace('/[^a-zA-Z0-9-]/', '', $out);
    return strtolower($out);
}

/** ساخت نام‌کاربری یکتا با پیشوند GZ */
function generate_username($base, $table = 'users', $column = 'username')
{
    global $pdo;
    $slug = persian_to_slug($base);
    if ($slug === '') {
        $slug = 'user';
    }
    $slug = substr($slug, 0, 24);
    $candidate = 'GZ' . ucfirst($slug);
    $i = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?");
        $stmt->execute([$candidate]);
        if ($stmt->fetchColumn() == 0) {
            return $candidate;
        }
        $candidate = 'GZ' . ucfirst($slug) . $i;
        $i++;
        if ($i > 999) break;
    }
    return 'GZ' . ucfirst($slug) . time();
}

/**
 * نام‌کاربری دوره‌ای مسابقات: پیشوند + سال مسابقات + شماره چهاررقمی یکتا
 * بازیکن: GZP14050001 — تیم: GZT14050001
 * (سال از تنظیمات مدیر خوانده می‌شود؛ اگر خالی باشد سال شمسی جاری استفاده می‌شود)
 */
function generate_tournament_username($prefix)
{
    global $pdo;
    $year = preg_replace('/\D+/', '', (string)get_setting('year', ''));
    if ($year === '') {
        $j = gregorian_to_jalali((int)date('Y'), (int)date('n'), (int)date('j'));
        $year = (string)$j[0];
    }
    $base = $prefix . $year;
    for ($i = 1; $i <= 9999; $i++) {
        $candidate = $base . str_pad((string)$i, 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$candidate]);
        if ($stmt->fetchColumn() == 0) {
            return $candidate;
        }
    }
    return $base . time();
}

/** تولید رمز ۸ رقمی عددی */
function generate_numeric_password($len = 8)
{
    $min = (int)str_repeat('1', $len);
    $max = (int)str_repeat('9', $len);
    if ($min === 0) $min = 10 ** ($len - 1);
    return (string)random_int($min, $max);
}

/** نمایش رنگ به صورت دایره کوچک */
function color_dot($hex)
{
    return '<span class="color-dot" style="background:' . e($hex) . '"></span>';
}

/** پیدا کردن یک رکورد با آیدی */
function find_row($table, $id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
