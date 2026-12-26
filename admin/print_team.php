<?php
require '../includes/init.php';
require_role('admin');
$id = (int)($_GET['id'] ?? 0);
$t = find_row('teams', $id);
if (!$t) { flash_set('تیم یافت نشد.', 'error'); redirect('admin/teams.php'); }
$org = !empty($t['org_unit_id']) ? find_row('org_units', $t['org_unit_id']) : null;
$logo = !empty($t['logo_id']) ? find_row('logos', $t['logo_id']) : null;
$u = user_by_username($t['username'] ?? '');
page_head('کارت اطلاعات تیم', 'admin/teams.php');
?>
<div class="print-actions no-print">
    <a class="btn" href="<?= a('admin/teams.php') ?>">← بازگشت</a>
    <button class="btn btn-primary" onclick="window.print()"><?= icon('print',18) ?> چاپ کارت تیم</button>
</div>
<div class="print-area">
    <div class="print-card" style="width:100%;max-width:440px">
        <div class="pc-head">
            <img src="<?= $logo ? a(TEAM_LOGOS . $logo['filename']) : a('Logo.png') ?>" alt="لوگوی تیم" style="object-fit:contain;background:#fff">
            <div>
                <div style="font-weight:800;font-size:1.15rem"><?= e($t['name']) ?></div>
                <div class="muted"><?= e(SITE_NAME) ?> — سال <?= e(get_setting('year')) ?></div>
                <div class="muted"><?= e(ORG_NAME) ?></div>
            </div>
        </div>
        <dl class="kv">
            <dt>نام تیم</dt><dd><?= e($t['name']) ?></dd>
            <dt>واحد سازمانی</dt><dd><?= e($org['name'] ?? '—') ?></dd>
            <dt>نام سرمربی</dt><dd><?= e($t['coach_name'] ?? '—') ?></dd>
            <dt>نام سرپرست</dt><dd><?= e($t['manager_name'] ?? '—') ?></dd>
            <dt>نام‌کاربری</dt><dd dir="ltr"><?= e($t['username'] ?? '—') ?></dd>
            <dt>رمز عبور</dt><dd dir="ltr" style="color:#d32f2f"><?= e($u['plain_pass'] ?? '—') ?></dd>
        </dl>
    </div>
</div>
<?php page_foot(); ?>
