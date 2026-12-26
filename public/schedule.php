<?php
require '../includes/init.php';
page_head('برنامه مسابقات', 'public/schedule.php');

$filterStage = $_GET['stage'] ?? 'all';
$allowed = ['all','group','quarterfinal','semifinal','thirdplace','final'];
if (!in_array($filterStage, $allowed, true)) $filterStage = 'all';

if ($filterStage === 'all') {
    $stmt = $pdo->query("SELECT * FROM matches ORDER BY CASE stage WHEN 'group' THEN 0 WHEN 'quarterfinal' THEN 1 WHEN 'semifinal' THEN 2 WHEN 'thirdplace' THEN 3 WHEN 'final' THEN 4 END,
        COALESCE(week,0) ASC, match_date ASC, match_time ASC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE stage = ? ORDER BY COALESCE(week,0) ASC, match_date ASC, match_time ASC");
    $stmt->execute([$filterStage]);
}
$matches = $stmt->fetchAll();

$stageLabel = ['group'=>'مرحله گروهی','quarterfinal'=>'یک‌چهارم نهایی','semifinal'=>'نیمه‌نهایی','thirdplace'=>'رده‌بندی','final'=>'فینال'];
$tabs = ['all'=>'همه','group'=>'گروهی','quarterfinal'=>'یک‌چهارم','semifinal'=>'نیمه‌نهایی','thirdplace'=>'رده‌بندی','final'=>'فینال'];
?>
<h2 class="section-title"><?= icon('calendar',26) ?> برنامه مسابقات</h2>
<div class="auth-tabs" style="max-width:640px">
    <?php foreach ($tabs as $k => $label): ?>
        <a class="<?= $filterStage === $k ? 'active' : '' ?>" href="<?= a('public/schedule.php') ?>?stage=<?= $k ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($matches)): ?>
    <div class="card neo muted">مسابقه‌ای برنامه‌ریزی نشده است. برنامه پس از چینش جداول توسط اپراتور وارد می‌شود.</div>
<?php elseif ($filterStage === 'all' || $filterStage === 'group'): ?>
    <?php
    $currentStage = null; $currentWeek = null;
    foreach ($matches as $m):
        if ($filterStage === 'all' && $m['stage'] !== $currentStage) {
            if ($currentStage !== null) echo '</div>';
            echo '<h3 class="section-title">' . icon('flag',22) . ' ' . e($stageLabel[$m['stage']] ?? $m['stage']) . '</h3><div>';
            $currentStage = $m['stage']; $currentWeek = null;
        }
        if ($m['stage'] === 'group' && $m['week'] != $currentWeek) {
            if ($filterStage === 'all' && $currentWeek !== null) echo '';
            echo '<h4 style="margin:16px 0 8px;color:var(--accent-3)">' . icon('calendar',18) . ' ' . e(week_label($m['week'])) . '</h4>';
            $currentWeek = $m['week'];
        }
        render_match_card($m);
    endforeach;
    if ($currentStage !== null) echo '</div>';
    ?>
<?php else: ?>
    <h3 class="section-title"><?= icon('flag',22) ?> <?= e($stageLabel[$filterStage]) ?></h3>
    <?php foreach ($matches as $m) render_match_card($m); ?>
<?php endif; ?>
<?php page_foot(); ?>
