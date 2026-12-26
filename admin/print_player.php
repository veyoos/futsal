<?php
require '../includes/init.php';
require_role('admin');
$id = (int)($_GET['id'] ?? 0);
$p = find_row('players', $id);
if (!$p) { flash_set('بازیکن یافت نشد.', 'error'); redirect('admin/players.php'); }
$org = !empty($p['org_unit_id']) ? find_row('org_units', $p['org_unit_id']) : null;
$teamName = !empty($p['team_id']) ? team_name($p['team_id']) : 'بدون تیم';
$u = user_by_username($p['username'] ?? '');
$statusLabel = ['pending' => 'در انتظار تأیید مدیر', 'approved' => 'تأیید شده توسط مدیر', 'rejected' => 'رد شده توسط مدیر'][$p['status']] ?? $p['status'];
page_head('کارت اطلاعات بازیکن', 'admin/players.php');
?>
<div class="print-actions no-print">
    <a class="btn" href="<?= a('admin/players.php') ?>">← بازگشت</a>
    <button class="btn btn-primary" onclick="window.print()"><?= icon('print',18) ?> چاپ کارت بازیکن</button>
</div>
<div class="print-area">
    <div class="print-card" style="width:100%;max-width:440px">
        <div class="pc-head">
            <img src="<?= e(a(!empty($p['photo_jersey']) ? $p['photo_jersey'] : (!empty($p['photo']) ? $p['photo'] : 'Logo.png'))) ?>" alt="عکس بازیکن">
            <div>
                <div style="font-weight:800;font-size:1.15rem"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></div>
                <div class="muted"><?= e(SITE_NAME) ?> — سال <?= e(get_setting('year')) ?></div>
                <div class="muted"><?= e($statusLabel) ?></div>
            </div>
        </div>
        <dl class="kv">
            <dt>نام و نام خانوادگی</dt><dd><?= e($p['first_name'] . ' ' . $p['last_name']) ?></dd>
            <dt>واحد سازمانی</dt><dd><?= e($org['name'] ?? '—') ?></dd>
            <dt>تیم انتخاب‌شده</dt><dd><?= e($teamName) ?></dd>
            <dt>پست تخصصی</dt><dd><?= e($p['position'] === 'goalkeeper' ? 'دروازه‌بان (گلر)' : 'بازیکن') ?></dd>
            <dt>شماره پیراهن</dt><dd><?= $p['jersey_number'] ? fa_num($p['jersey_number']) : '—' ?></dd>
            <dt>شماره پرسنلی</dt><dd><?= e($p['personnel_number'] ?? '—') ?></dd>
            <dt>وضعیت تأیید مدیر</dt><dd><?= e($statusLabel) ?></dd>
            <dt>نام‌کاربری</dt><dd dir="ltr"><?= e($p['username'] ?? '—') ?></dd>
            <dt>رمز عبور</dt><dd dir="ltr" style="color:#d32f2f"><?= e($u['plain_pass'] ?? '—') ?></dd>
        </dl>
    </div>
</div>
<?php page_foot(); ?>
