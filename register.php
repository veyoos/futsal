<?php
require 'includes/init.php';
$regStatus = team_registration_status();
page_head('ثبت‌نام', 'register.php');
?>
<div class="wrap" style="max-width:720px">
    <div class="card glass center" style="padding:24px">
        <h2 style="margin-top:0"><?= icon('user',26) ?> ثبت‌نام در جام کارگری فوتسال</h2>
        <p class="muted">لطفاً نوع ثبت‌نام خود را انتخاب کنید:</p>
    </div>
    <div class="grid grid-2">
        <?php if ($regStatus === 'open'): ?>
        <a class="card neo center" href="<?= a('register_team.php') ?>" style="padding:30px;color:var(--ink)">
            <?= icon('team', 48) ?>
            <h3 style="margin:.4em 0">ثبت‌نام تیم</h3>
            <p class="muted">ثبت نام تیم، سرمربی، سرپرست و انتخاب لوگو</p>
        </a>
        <?php else: ?>
        <div class="card neo center" style="padding:30px;opacity:.7">
            <?= icon('team', 48) ?>
            <h3 style="margin:.4em 0">ثبت‌نام تیم</h3>
            <?php if ($regStatus === 'ended'): ?>
                <span class="badge red">پایان ثبت‌نام</span>
                <p class="muted">زمان ثبت نام تیم به پایان رسیده است.</p>
            <?php else: ?>
                <span class="badge orange">به‌زودی</span>
                <p class="muted">ثبت‌نام تیم هنوز آغاز نشده است.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <a class="card neo center" href="<?= a('register_player.php') ?>" style="padding:30px;color:var(--ink)">
            <?= icon('player', 48) ?>
            <h3 style="margin:.4em 0">ثبت‌نام بازیکن</h3>
            <p class="muted">ثبت‌نام بازیکن، آپلود عکس و بیمه ورزشی</p>
        </a>
    </div>
    <p class="center muted" style="margin-top:10px"><a href="<?= a('login.php') ?>">قبلاً ثبت‌نام کرده‌ام → ورود</a></p>
</div>
<?php page_foot(); ?>
