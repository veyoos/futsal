<?php
/**
 * ساختار صفحه: هدر (لوگو، سال، منو) و فوتر
 */

/** آیتم‌های منوی اصلی */
function nav_items()
{
    return [
        ['href' => 'index.php',        'icon' => 'home',     'label' => 'خانه'],
        ['href' => 'public/standings.php', 'icon' => 'ranking', 'label' => 'جداول'],
        ['href' => 'public/schedule.php',  'icon' => 'calendar','label' => 'برنامه'],
        ['href' => 'public/scorers.php',  'icon' => 'star',    'label' => 'آقایان گل'],
        ['href' => 'public/stats.php',    'icon' => 'chart',   'label' => 'آمار'],
        ['href' => 'public/bracket.php',  'icon' => 'trophy',  'label' => 'حذفی'],
        ['href' => 'public/teams.php',    'icon' => 'team',    'label' => 'تیم‌های حاضر'],
        ['href' => 'public/rules.php',    'icon' => 'info',    'label' => 'قوانین'],
        ['href' => 'register.php',        'icon' => 'user',    'label' => 'ثبت‌نام'],
    ];
}

/** شروع صفحه */
function page_head($title = '', $active = '')
{
    $year = get_setting('year', '—');
    $site = SITE_NAME;
    $org  = ORG_NAME;
    $nav = nav_items();
    $cu = is_logged_in() ? current_user() : null;
    $role_label = ['admin' => 'مدیر', 'team' => 'تیم', 'player' => 'بازیکن', 'operator' => 'اپراتور'][$_SESSION['role'] ?? ''] ?? '';
    ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($title ? $title . ' | ' . $site : $site) ?></title>
    <link rel="stylesheet" href="<?= a('assets/css/style.css') ?>">
    <link rel="icon" href="<?= a('Logo.png') ?>">
    <script>window.TEAM_INFO_URL = '<?= a('ajax/team_info.php') ?>';</script>
</head>
<body>
    <header class="topbar glass">
        <a class="brand" href="<?= a('index.php') ?>" style="display:flex;align-items:center;gap:12px">
            <img src="<?= a('Logo.png') ?>" alt="لوگو">
            <span class="titles">
                <span class="t1"><?= e($site) ?></span><br>
                <span class="t2"><?= e($org) ?></span>
            </span>
        </a>
        <span class="spacer"></span>
        <?php if ($cu): ?>
            <a class="btn btn-sm" href="<?= a(role_home($cu['role'])) ?>"><?= icon('user', 18) ?> <?= e($role_label) ?></a>
            <a class="btn btn-sm btn-ghost" href="<?= a('logout.php') ?>"><?= icon('logout', 18) ?> خروج</a>
        <?php else: ?>
            <a class="btn btn-sm btn-primary" href="<?= a('login.php') ?>"><?= icon('login', 18) ?> ورود</a>
        <?php endif; ?>
    </header>

    <nav class="mainnav glass">
        <?php foreach ($nav as $n): ?>
            <a href="<?= a($n['href']) ?>" class="<?= $active === $n['href'] ? 'active' : '' ?>">
                <?= icon($n['icon'], 20) ?> <?= e($n['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <main class="wrap">
    <?php flash_show(); ?>
    <?php
}

/** پایان صفحه */
function page_foot()
{
    $nav = nav_items();
    $active = basename($_SERVER['PHP_SELF']);
    // شناسایی فعال بودن در موبایل بر اساس مسیر
    $cur = $_SERVER['PHP_SELF'];
    ?>
    </main>

    <nav class="bottombar">
        <?php
        $wantMobile = ['index.php', 'public/standings.php', 'public/schedule.php', 'public/scorers.php', 'public/stats.php', 'public/teams.php'];
        $mobile = [];
        foreach ($nav as $n) {
            if (in_array($n['href'], $wantMobile, true)) $mobile[] = $n;
        }
        foreach ($mobile as $n):
            $isActive = strpos($cur, $n['href']) !== false;
        ?>
            <a href="<?= a($n['href']) ?>" class="<?= $isActive ? 'active' : '' ?>"><?= icon($n['icon'], 22) ?><span><?= e($n['label']) ?></span></a>
        <?php endforeach; ?>
        <a href="<?= a('register.php') ?>" class="<?= strpos($cur,'register')!==false?'active':'' ?>"><?= icon('user',22) ?><span>ثبت‌نام</span></a>
    </nav>

    <?= function_exists('team_modal_html') ? team_modal_html() : '' ?>
    <script src="<?= a('assets/js/main.js') ?>"></script>
</body>
</html>
<?php
}

/** مسیر خانه هر نقش */
function role_home($role)
{
    return [
        'admin'    => 'admin/index.php',
        'team'     => 'team/index.php',
        'player'   => 'player/index.php',
        'operator' => 'operator/index.php',
    ][$role] ?? 'index.php';
}
