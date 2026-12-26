<?php
require '../includes/init.php';
$stats = all_team_stats();
$attack = $stats; usort($attack, fn($a,$b) => $b['GF'] <=> $a['GF']);
$defense = $stats; usort($defense, fn($a,$b) => ($a['GA'] <=> $b['GA']) ?: ($b['GD'] <=> $a['GD']));
$clean = $stats; usort($clean, fn($a,$b) => $a['YC'] <=> $b['YC']);
$totalGoals = array_sum(array_column($stats, 'GF'));
$played = $pdo->query("SELECT COUNT(*) FROM matches WHERE status='played'")->fetchColumn();
$page_head = 'آمار مسابقات';
page_head($page_head, 'public/stats.php');

function stat_row($rank, $t, $val) {
    ?>
    <tr>
        <td><?= fa_num($rank) ?></td>
        <td style="text-align:right"><span class="team-cell"><img class="team-logo" src="<?= team_logo_url($t) ?>" alt=""><?= team_name_link($t) ?></span></td>
        <td><b><?= fa_num($val) ?></b></td>
    </tr>
    <?php
}
?>
<h2 class="section-title"><?= icon('chart',26) ?> آمار مسابقات</h2>
<div class="grid grid-4" style="margin-bottom:16px">
    <div class="stat-box neo"><div class="num"><?= fa_num($played) ?></div><div class="lbl">بازی انجام‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($totalGoals) ?></div><div class="lbl">گل‌های زده‌شده</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num(count($stats)) ?></div><div class="lbl">تیم‌های حاضر</div></div>
    <div class="stat-box neo"><div class="num"><?= fa_num($played ? round($totalGoals / max($played,1), 1) : 0) ?></div><div class="lbl">میانگین گل در بازی</div></div>
</div>

<?php if (empty($stats) || $played == 0): ?>
    <div class="card neo muted">پس از ثبت نتایج مسابقات، آمار بهترین خط حمله، بهترین خط دفاع و سایر شاخص‌ها در اینجا به‌طور خودکار محاسبه می‌شود.</div>
<?php else: ?>
<div class="row">
    <div class="col">
        <h3 class="section-title"><?= icon('goal',22) ?> بهترین خط حمله</h3>
        <div class="card neo"><div class="table-wrap"><table class="tbl">
            <thead><tr><th>#</th><th style="text-align:right">تیم</th><th>گل زده</th></tr></thead>
            <tbody><?php foreach (array_slice($attack,0,5) as $i=>$t) stat_row($i+1,$t,$t['GF']); ?></tbody>
        </table></div></div>
    </div>
    <div class="col">
        <h3 class="section-title"><?= icon('shield',22) ?> بهترین خط دفاع</h3>
        <div class="card neo"><div class="table-wrap"><table class="tbl">
            <thead><tr><th>#</th><th style="text-align:right">تیم</th><th>گل خورده</th></tr></thead>
            <tbody><?php foreach (array_slice($defense,0,5) as $i=>$t) stat_row($i+1,$t,$t['GA']); ?></tbody>
        </table></div></div>
    </div>
</div>

<h3 class="section-title"><?= icon('card',22) ?> تیم‌های برتر از نظر انضباط</h3>
<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr><th>#</th><th style="text-align:right">تیم</th><th>کارت زرد</th><th>کارت قرمز</th><th>گل زده</th><th>گل خورده</th></tr></thead>
    <tbody>
    <?php foreach ($clean as $i=>$t): ?>
        <tr><td><?= fa_num($i+1) ?></td>
        <td style="text-align:right"><span class="team-cell"><img class="team-logo" src="<?= team_logo_url($t) ?>" alt=""><?= team_name_link($t) ?></span></td>
        <td><?= fa_num($t['YC']) ?></td><td><?= fa_num($t['RC']) ?></td><td><?= fa_num($t['GF']) ?></td><td><?= fa_num($t['GA']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php endif; ?>
<?php page_foot(); ?>
