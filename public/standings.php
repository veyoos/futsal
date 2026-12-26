<?php
require '../includes/init.php';
$groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY sort_order, id")->fetchAll();
page_head('جداول مسابقات', 'public/standings.php');
?>
<h2 class="section-title"><?= icon('ranking',26) ?> جداول مرحله گروهی — سال <?= e(get_setting('year')) ?></h2>
<?php if (empty($groups)): ?>
    <div class="card neo muted">هنوز گروه‌بندی توسط مدیر انجام نشده است.</div>
<?php else: ?>
    <?php foreach ($groups as $g) render_standings_table($g['id']); ?>
    <?php render_promotion_guide(); ?>
<?php endif; ?>
<?php page_foot(); ?>
