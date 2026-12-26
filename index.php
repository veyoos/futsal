<?php
require 'includes/init.php';
$groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY sort_order, id")->fetchAll();
$teamCount = $pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
$playerCount = $pdo->query("SELECT COUNT(*) FROM players WHERE status='approved'")->fetchColumn();
$played = $pdo->query("SELECT COUNT(*) FROM matches WHERE status='played'")->fetchColumn();

$upcoming = $pdo->prepare("SELECT * FROM matches WHERE status='scheduled' ORDER BY match_date ASC, match_time ASC LIMIT 5");
$upcoming->execute(); $upcoming = $upcoming->fetchAll();

$recent = $pdo->prepare("SELECT * FROM matches WHERE status='played' ORDER BY match_date DESC, match_time DESC LIMIT 5");
$recent->execute(); $recent = $recent->fetchAll();

$top = top_scorers(5);

page_head('', 'index.php');
?>
<div class="card glass center" style="padding:30px">
    <img src="<?= a('Logo.png') ?>" alt="لوگو" style="width:84px;height:84px;object-fit:contain;background:#fff;padding:6px;border-radius:18px;margin-bottom:10px">
    <h1 style="margin:.2em 0"><?= e(SITE_NAME) ?></h1>
    <p class="muted" style="margin:0"><?= e(ORG_NAME) ?> · دوره <?= e(get_setting('year')) ?></p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:16px">
        <a class="btn btn-primary" href="<?= a('register.php') ?>"><?= icon('user',18) ?> ثبت‌نام</a>
        <a class="btn" href="<?= a('login.php') ?>"><?= icon('login',18) ?> ورود کاربران</a>
    </div>
</div>

<div class="grid grid-4" style="margin:18px 0">
    <div class="stat-box neo"><div class="num"><?= fa_num($teamCount) ?></div><div class="lbl">تیم‌های ثبت‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($playerCount) ?></div><div class="lbl">بازیکن تایید‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($played) ?></div><div class="lbl">مسابقه انجام‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num(count($groups)) ?></div><div class="lbl">گروه‌های مسابقات</div></div>
</div>

<?php if (empty($groups)): ?>
    <div class="card neo"><p class="center muted">هنوز گروه‌بندی مسابقات توسط مدیر تعیین نشده است. پس از ثبت تیم‌ها و چینش جداول، اطلاعات اینجا نمایش داده می‌شود.</p></div>
<?php else: ?>
    <?php foreach ($groups as $g): render_standings_table($g['id']); endforeach; ?>
    <?php render_promotion_guide(); ?>
<?php endif; ?>

<div class="row" style="margin-top:10px">
    <div class="col">
        <h3 class="section-title"><?= icon('calendar',22) ?> برنامه پیش‌رو</h3>
        <?php if (empty($upcoming)): ?><div class="card neo muted">مسابقه برنامه‌ریزی‌شده‌ای وجود ندارد.</div>
        <?php else: foreach ($upcoming as $m) render_match_card($m); endif; ?>
        <a class="btn btn-sm" href="<?= a('public/schedule.php') ?>">مشاهده کل برنامه</a>
    </div>
    <div class="col">
        <h3 class="section-title"><?= icon('ball',22) ?> آخرین نتایج</h3>
        <?php if (empty($recent)): ?><div class="card neo muted">هنوز نتیجه‌ای ثبت نشده است.</div>
        <?php else: foreach ($recent as $m) render_match_card($m); endif; ?>
    </div>
</div>

<div class="row" style="margin-top:10px">
    <div class="col">
        <h3 class="section-title"><?= icon('star',22) ?> آقایان گل</h3>
        <div class="card neo">
            <?php if (empty($top)): ?><p class="muted">هنوز گلی ثبت نشده است.</p>
            <?php else: ?>
            <div class="table-wrap"><table class="tbl">
                <thead><tr><th>#</th><th style="text-align:right">بازیکن</th><th>تیم</th><th>گل</th></tr></thead>
                <tbody>
                <?php foreach ($top as $i => $s): ?>
                    <tr>
                        <td><?= fa_num($i+1) ?></td>
                        <td style="text-align:right"><?= e($s['first_name'].' '.$s['last_name']) ?></td>
                        <td><?= $s['team_name'] ? team_name_link(['id' => $s['team_id'], 'name' => $s['team_name']]) : '—' ?></td>
                        <td><b><?= fa_num($s['goals']) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
            <a class="btn btn-sm" href="<?= a('public/scorers.php') ?>" style="margin-top:10px">جدول کامل آقایان گل</a>
        </div>
    </div>
    <div class="col">
        <h3 class="section-title"><?= icon('trophy',22) ?> نمودار حذفی</h3>
        <div class="card neo center">
            <p class="muted">پس از پایان مرحله گروهی، نمودار یک‌چهارم، نیمه‌نهایی، رده‌بندی و فینال به‌طور خودکار ساخته می‌شود.</p>
            <a class="btn btn-sm btn-primary" href="<?= a('public/bracket.php') ?>">مشاهده نمودار</a>
        </div>
    </div>
</div>

<?php page_foot(); ?>
