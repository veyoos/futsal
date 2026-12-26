<?php
require '../includes/init.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'gen_knockout' && csrf_valid()) {
    if (generate_knockout()) flash_set('نمودار حذفی ساخته شد.', 'success');
    else flash_set('هنوز امکان ساخت نمودار نیست (مرحله گروهی کامل نیست یا قبلاً ساخته شده است).', 'error');
    redirect('admin/index.php');
}

$counts = [
    'teams' => $pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn(),
    'players_pending' => $pdo->query("SELECT COUNT(*) FROM players WHERE status='pending'")->fetchColumn(),
    'players_approved' => $pdo->query("SELECT COUNT(*) FROM players WHERE status='approved'")->fetchColumn(),
    'matches_played' => $pdo->query("SELECT COUNT(*) FROM matches WHERE status='played'")->fetchColumn(),
    'matches_scheduled' => $pdo->query("SELECT COUNT(*) FROM matches WHERE status='scheduled'")->fetchColumn(),
    'groups' => $pdo->query("SELECT COUNT(*) FROM groups_tbl")->fetchColumn(),
];

page_head('پنل مدیر', 'admin/index.php');
?>
<h2 class="section-title"><?= icon('admin',26) ?> پنل مدیریت — سال <?= e(get_setting('year')) ?></h2>

<div class="grid grid-4" style="margin-bottom:18px">
    <div class="stat-box neo"><div class="num"><?= fa_num($counts['teams']) ?></div><div class="lbl">تیم ثبت‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($counts['players_pending']) ?></div><div class="lbl">بازیکن در انتظار تأیید</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($counts['players_approved']) ?></div><div class="lbl">بازیکن تأییدشده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($counts['matches_played']) ?></div><div class="lbl">مسابقه انجام‌شده</div></div>
</div>

<div class="panel-grid">
    <a class="panel-link card neo" href="<?= a('admin/players.php') ?>"><?= icon('player') ?> مدیریت بازیکنان و تأیید<span class="badge orange"><?= fa_num($counts['players_pending']) ?> در انتظار</span></a>
    <a class="panel-link card neo" href="<?= a('admin/teams.php') ?>"><?= icon('team') ?> تیم‌ها و کارت اطلاعاتی</a>
    <a class="panel-link card neo" href="<?= a('admin/groups.php') ?>"><?= icon('group') ?> چینش جداول (گروه‌ها)</a>
    <a class="panel-link card neo" href="<?= a('admin/transfers.php') ?>"><?= icon('refresh') ?> نقل‌وانتقالات و آزادسازی بازیکن</a>
    <a class="panel-link card neo" href="<?= a('operator/index.php') ?>"><?= icon('whistle') ?> اپراتور مسابقات</a>
    <a class="panel-link card neo" href="<?= a('admin/settings.php') ?>"><?= icon('settings') ?> تنظیمات، واحدها و لوگوها</a>
    <a class="panel-link card neo" href="<?= a('admin/password.php') ?>"><?= icon('key') ?> تغییر رمز عبور مدیر</a>
    <a class="panel-link card neo" href="<?= a('admin/users.php') ?>"><?= icon('users') ?> کاربران و اپراتورها (حذف / رمز جدید)</a>
    <a class="panel-link card neo" href="<?= a('public/bracket.php') ?>"><?= icon('trophy') ?> نمودار حذفی</a>
    <a class="panel-link card neo" href="<?= a('public/standings.php') ?>"><?= icon('ranking') ?> جداول مسابقات</a>
</div>

<div class="card glass" style="margin-top:16px">
    <h3>مرحله حذفی</h3>
    <p class="muted">پس از ثبت نتایج همه مسابقات گروهی، نمودار یک‌چهارم، نیمه‌نهایی، رده‌بندی و فینال به‌صورت خودکار ساخته می‌شود. در صورت نیاز می‌توانید همین حالا تلاش کنید:</p>
    <form method="post" class="inline-form">
        <?= csrf_input() ?><input type="hidden" name="action" value="gen_knockout">
        <button class="btn btn-primary" type="submit"><?= icon('trophy',18) ?> ساخت نمودار حذفی</button>
    </form>
    <span class="badge <?= group_stage_complete() ? 'green' : 'gray' ?>" style="margin-right:8px">
        مرحله گروهی: <?= group_stage_complete() ? 'کامل شده' : 'در حال برگزاری' ?>
    </span>
</div>
<?php page_foot(); ?>
