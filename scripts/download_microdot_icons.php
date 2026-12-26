<?php
/**
 * دانلود آیکون‌های Microdot Graphic (سایت icons8.com) به پوشه assets/icons
 * ==========================================================================
 * این اسکریپت روی «هاست سایت» اجرا می‌شود (محیطی که به اینترنت دسترسی دارد):
 *
 *   php scripts/download_microdot_icons.php
 *
 * یا از مرورگر (فقط مدیر واردشده):  /scripts/download_microdot_icons.php
 *
 * رفتار: صفحات کالکشن‌های نویسنده Microdot Graphic در icons8 خوانده می‌شوند،
 * اسلاگ آیکون‌ها استخراج و نسخه PNG ‏(۱۰۰px) هر آیکون با نگاشت زیر در
 * assets/icons/{name}.png ذخیره می‌شود. تابع icon() در سایت اگر PNG وجود
 * داشته باشد آن را ترجیح می‌دهد؛ آیکون‌هایی که معادل Microdot ندارند با
 * همان SVG محلی قبلی باقی می‌مانند.
 *
 * توجه: Microdots Premium جزو آیکون‌های پریمیوم Icons8 است؛ استفاده تجاری
 * نیازمند لایسنس Icons8 است (https://icons8.com/licenses).
 */

$cli = (PHP_SAPI === 'cli');
if (!$cli) {
    require_once __DIR__ . '/../includes/init.php';
    require_role('admin');
    echo '<pre dir="ltr" style="text-align:left">';
}
$out = function ($msg) use ($cli) {
    echo $msg . "\n";
    if (!$cli) flush();
};

$root = dirname(__DIR__);
$destDir = $root . '/' . 'assets/icons';
if (!is_dir($destDir)) mkdir($destDir, 0755, true);

$authorBase = 'https://icons8.com/icons/authors/PzU2NC6c2Jl9/Microdot-Graphic/external-microdots-premium-microdot-graphic';
$pages = [
    $authorBase,
    $authorBase . '/external-basic-design-microdots-premium-microdot-graphic',
    $authorBase . '/external-sport-fitness-vol3-microdots-premium-microdot-graphic',
    $authorBase . '/external-communication-multimedia-vol1-microdots-premium-microdot-graphic',
    $authorBase . '/external-interior-homedecor-vol2-microdots-premium-microdot-graphic',
];

// نگاشت: نام آیکون سایت ← کلیدواژه‌های جستجو در اسلاگ آیکون‌های Microdot (به ترتیب اولویت)
$map = [
    'home'     => ['house', 'home'],
    'trophy'   => ['champion', 'trophy', 'competition', 'winner', 'medal'],
    'calendar' => ['calendar', 'date', 'schedule'],
    'users'    => ['users', 'team', 'group', 'people'],
    'user'     => ['user', 'profile', 'person', 'avatar'],
    'whistle'  => ['whistle'],
    'settings' => ['gears', 'settings', 'gear', 'software'],
    'shield'   => ['shield', 'security', 'protect'],
    'ball'     => ['football', 'soccer', 'ball'],
    'goal'     => ['goal', 'target', 'aim'],
    'shirt'    => ['shirt', 'tshirt', 'jersey', 'clothing'],
    'star'     => ['star'],
    'check'    => ['check'],
    'close'    => ['delete', 'close', 'cross'],
    'edit'     => ['design', 'edit', 'pencil'],
    'print'    => ['print', 'printer'],
    'logout'   => ['logout', 'exit', 'sign'],
    'login'    => ['login', 'enter', 'key'],
    'add'      => ['add', 'plus'],
    'chart'    => ['chart', 'graph', 'statistics', 'diagram'],
    'fire'     => ['fire', 'flame'],
    'clock'    => ['clock', 'time'],
    'location' => ['location', 'map', 'pin', 'marker'],
    'team'     => ['team', 'group', 'users'],
    'admin'    => ['admin', 'crown', 'shield'],
    'player'   => ['player', 'figure', 'athlete', 'sport'],
    'group'    => ['group', 'team', 'users'],
    'ranking'  => ['ranking', 'medal', 'trophy', 'list'],
    'camera'   => ['camera'],
    'upload'   => ['upload', 'cloud'],
    'search'   => ['search', 'find'],
    'menu'     => ['menu', 'apps', 'list'],
    'bell'     => ['bell', 'notification'],
    'flag'     => ['flag'],
    'card'     => ['card'],
    'key'      => ['key', 'password', 'lock'],
    'refresh'  => ['refresh'],
    'info'     => ['info', 'information'],
];

$ctx = stream_context_create(['http' => [
    'timeout' => 30,
    'header' => "User-Agent: Mozilla/5.0\r\nAccept: text/html,image/*",
    'follow_location' => 1,
]]);

// جمع‌آوری اسلاگ همه آیکون‌های صفحات
$slugs = [];
foreach ($pages as $page) {
    $html = @file_get_contents($page, false, $ctx);
    if ($html === false) { $out("[page failed] $page"); continue; }
    if (preg_match_all('#img\.icons8\.com/external-microdots-premium-microdot-graphic/1200/([a-z0-9\-]+)\.jpg#', $html, $m)) {
        foreach ($m[1] as $s) $slugs[$s] = true;
    }
    $out('[page ok] ' . $page . ' — slugs so far: ' . count($slugs));
}
$slugList = array_keys($slugs);
$out('--- downloading ---');

$downloaded = 0; $skipped = [];
foreach ($map as $name => $keywords) {
    $found = null;
    foreach ($keywords as $kw) {
        foreach ($slugList as $slug) {
            $parts = explode('-', $slug);
            if (in_array($kw, $parts, true) || strpos($slug, $kw) !== false) { $found = $slug; break 2; }
        }
    }
    if (!$found) { $skipped[] = $name; continue; }

    $url = 'https://img.icons8.com/external-microdots-premium-microdot-graphic/100/' . $found . '.png';
    $bin = @file_get_contents($url, false, $ctx);
    if ($bin === false || substr($bin, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        $skipped[] = $name;
        $out("[fail] $name <- $found ($url)");
        continue;
    }
    file_put_contents($destDir . '/' . $name . '.png', $bin);
    $downloaded++;
    $out("[ok] $name.png <- $found");
}

$out("--- done: $downloaded downloaded, " . count($skipped) . ' kept local SVG: ' . implode(', ', $skipped));
if (!$cli) echo '</pre>';
