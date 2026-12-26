<?php
require '../includes/init.php';
page_head('نمودار حذفی', 'public/bracket.php');

$rounds = [
    'quarterfinal' => 'یک‌چهارم نهایی',
    'semifinal'    => 'نیمه‌نهایی',
    'thirdplace'   => 'دیدار رده‌بندی',
    'final'        => 'فینال',
];
$matchesByRound = [];
foreach (array_keys($rounds) as $stage) {
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE stage = ? ORDER BY id ASC");
    $stmt->execute([$stage]);
    $matchesByRound[$stage] = $stmt->fetchAll();
}
$ranking = final_ranking();
$hasAny = array_sum(array_map('count', $matchesByRound)) > 0;

function bracket_match($m) {
    $t1 = $m['team1_id'] ? find_row('teams', $m['team1_id']) : null;
    $t2 = $m['team2_id'] ? find_row('teams', $m['team2_id']) : null;
    $played = $m['status'] === 'played';
    $w1 = $played && (int)$m['team1_score'] > (int)$m['team2_score'];
    $w2 = $played && (int)$m['team2_score'] > (int)$m['team1_score'];
    ?>
    <div class="match neo-sm">
        <div class="mteam <?= $w1 ? 'win' : '' ?>">
            <img class="team-logo" src="<?= $t1 ? team_logo_url($t1) : a('Logo.png') ?>" alt="">
            <span style="flex:1"><?= $t1 ? team_name_link($t1) : 'برنده قبلی' ?></span>
            <b><?= $played ? fa_num($m['team1_score']) : '؟' ?></b>
        </div>
        <div class="mteam <?= $w2 ? 'win' : '' ?>">
            <img class="team-logo" src="<?= $t2 ? team_logo_url($t2) : a('Logo.png') ?>" alt="">
            <span style="flex:1"><?= $t2 ? team_name_link($t2) : 'برنده قبلی' ?></span>
            <b><?= $played ? fa_num($m['team2_score']) : '؟' ?></b>
        </div>
        <div class="muted" style="font-size:.75rem;margin-top:4px">
            <?= $m['match_date'] ? mysql_to_jalali($m['match_date']) : '' ?>
            <?= $m['match_time'] ? ' · ' . substr($m['match_time'],0,5) : '' ?>
            <?= $m['venue'] ? ' · ' . e($m['venue']) : '' ?>
        </div>
    </div>
    <?php
}
?>
<h2 class="section-title"><?= icon('trophy',26) ?> نمودار مرحله حذفی</h2>

<?php if (!$hasAny): ?>
    <div class="card neo muted">نمودار حذفی پس از پایان تمام مسابقات مرحله گروهی، به‌صورت خودکار ساخته می‌شود. تیم‌های صعودکننده طبق قوانین در یک‌چهارم نهایی با هم بازی می‌کنند.</div>
<?php else: ?>
    <?php if (!empty($ranking)): ?>
    <div class="card glass center" style="margin-bottom:16px">
        <h3 style="margin-top:0"><?= icon('trophy',24) ?> قهرمان: <?= e(team_name($ranking[1] ?? 0)) ?></h3>
        <?php if (isset($ranking[2])): ?><p class="muted">نایب‌قهرمان: <?= e(team_name($ranking[2])) ?> · سوم: <?= isset($ranking[3]) ? e(team_name($ranking[3])) : '—' ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="bracket">
        <?php foreach ($rounds as $stage => $label): ?>
            <div class="round">
                <div class="round-title"><?= e($label) ?></div>
                <?php if (empty($matchesByRound[$stage])): ?>
                    <div class="match neo-sm muted">هنوز برنامه‌ریزی نشده</div>
                <?php else: foreach ($matchesByRound[$stage] as $m) bracket_match($m); endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php page_foot(); ?>
