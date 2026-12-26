<?php
require '../includes/init.php';

$stmt = $pdo->query("SELECT t.*, l.filename AS logo_file, g.name AS group_name, g.sort_order AS gsort, ou.name AS org_name,
    (SELECT COUNT(*) FROM transfers tr WHERE tr.team_id = t.id AND tr.status = 'accepted') AS player_count
    FROM teams t
    LEFT JOIN logos l ON l.id = t.logo_id
    LEFT JOIN groups_tbl g ON g.id = t.group_id
    LEFT JOIN org_units ou ON ou.id = t.org_unit_id
    ORDER BY g.sort_order ASC, g.id ASC, t.name ASC");
$teams = $stmt->fetchAll();

// گروه‌بندی نمایش بر اساس گروه مسابقات
$byGroup = [];
foreach ($teams as $t) {
    $key = $t['group_name'] !== null && $t['group_name'] !== '' ? 'گروه ' . $t['group_name'] : 'بدون گروه';
    $byGroup[$key][] = $t;
}

page_head('تیم‌های حاضر در جام', 'public/teams.php');
?>
<h2 class="section-title"><?= icon('team',26) ?> تیم‌های حاضر در جام — سال <?= e(get_setting('year')) ?></h2>
<p class="muted">روی نام یا لوگوی هر تیم کلیک کنید تا اطلاعات کامل تیم و بازیکنان آن نمایش داده شود.</p>

<?php if (empty($teams)): ?>
    <div class="card neo muted">هنوز تیمی در مسابقات ثبت نشده است.</div>
<?php else: ?>
    <?php foreach ($byGroup as $groupLabel => $groupTeams): ?>
        <h3 class="section-title" style="font-size:1.1rem"><?= icon('group',20) ?> <?= e($groupLabel) ?>
            <span class="badge gray"><?= fa_num(count($groupTeams)) ?> تیم</span></h3>
        <div class="grid grid-3">
            <?php foreach ($groupTeams as $t): ?>
                <div class="card neo team-card">
                    <a href="#" class="team-name-link" data-team-id="<?= (int)$t['id'] ?>" title="مشاهده اطلاعات کامل تیم">
                        <img src="<?= team_logo_url($t) ?>" alt="لوگوی <?= e($t['name']) ?>">
                    </a>
                    <div class="tc-name"><?= team_name_link($t) ?></div>
                    <div class="tc-meta">
                        <?= e($t['org_name'] ?? '—') ?><br>
                        سرمربی: <?= e($t['coach_name'] ?: '—') ?> · سرپرست: <?= e($t['manager_name'] ?: '—') ?>
                    </div>
                    <div style="margin-top:8px">
                        <span class="badge green"><?= fa_num($t['player_count']) ?> بازیکن قطعی</span>
                        <?php if ($t['group_name']): ?><span class="badge blue">گروه <?= e($t['group_name']) ?></span><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php page_foot(); ?>
