<?php
require '../includes/init.php';
require_role(['operator', 'admin']);

$id = (int)($_GET['id'] ?? $_POST['match_id'] ?? 0);
$m = find_row('matches', $id);
if (!$m) { flash_set('مسابقه یافت نشد.', 'error'); redirect('operator/index.php'); }
if (!$m['team1_id'] || !$m['team2_id']) { flash_set('ابتدا تیم‌های این مسابقه را مشخص کنید.', 'error'); redirect('operator/match_edit.php?id=' . $id); }

$t1 = find_row('teams', $m['team1_id']);
$t2 = find_row('teams', $m['team2_id']);

// بازیکنان قطعی هر تیم برای لیست انتخابی
function team_players($pdo, $teamId) {
    $st = $pdo->prepare("SELECT id, first_name, last_name, jersey_number FROM players WHERE team_id = ? ORDER BY jersey_number ASC, last_name ASC");
    $st->execute([$teamId]);
    return $st->fetchAll();
}
$players1 = team_players($pdo, $m['team1_id']);
$players2 = team_players($pdo, $m['team2_id']);

$existingStmt = $pdo->prepare("SELECT * FROM match_events WHERE match_id = ? ORDER BY minute ASC, id ASC");
$existingStmt->execute([$id]);
$existing = $existingStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $score1 = max(0, (int)($_POST['team1_score'] ?? 0));
        $score2 = max(0, (int)($_POST['team2_score'] ?? 0));
        $forfeitTeam = (int)($_POST['forfeit_team'] ?? 0); // تیم بازنده فنی؛ ۰ = بدون باخت فنی
        $isForfeit = $forfeitTeam !== 0;
        if ($isForfeit) {
            if ($forfeitTeam === (int)$m['team1_id']) { $score1 = 0; $score2 = 3; }
            elseif ($forfeitTeam === (int)$m['team2_id']) { $score1 = 3; $score2 = 0; }
            else $isForfeit = false;
        }

        $evTypes = $_POST['ev_type'] ?? [];
        $evPlayers = $_POST['ev_player'] ?? [];
        $evMins = $_POST['ev_minute'] ?? [];

        // شمارش گل‌ها از رویدادها برای کنترل نتیجه
        $goal1 = 0; $goal2 = 0; $cleanEvents = [];
        $ids1 = array_column($players1, 'id');
        $count = max(count($evTypes), count($evPlayers), count($evMins));
        for ($i = 0; $i < $count; $i++) {
            $type = $evTypes[$i] ?? '';
            $pid = (int)($evPlayers[$i] ?? 0);
            $minute = ($evMins[$i] ?? '') === '' ? null : max(0, min(120, (int)$evMins[$i]));
            if (!in_array($type, ['goal','yellow','red'], true) || !$pid) continue;
            // تیم بازیکن را پیدا کن
            $pTeam = null;
            foreach (array_merge($players1, $players2) as $pp) {
                if ((int)$pp['id'] === $pid) { $pTeam = in_array($pp, $players1, true) ? (int)$m['team1_id'] : (int)$m['team2_id']; break; }
            }
            if (!$pTeam) continue;
            if ($type === 'goal') { if ($pTeam === (int)$m['team1_id']) $goal1++; else $goal2++; }
            $cleanEvents[] = ['team_id' => $pTeam, 'player_id' => $pid, 'type' => $type, 'minute' => $minute];
        }
        // اگر گل رویدادی ثبت شده، نتیجه از روی گل‌ها محاسبه می‌شود (مگر باخت فنی)
        if (!$isForfeit && ($goal1 + $goal2) > 0) { $score1 = $goal1; $score2 = $goal2; }

        if ($m['stage'] !== 'group' && !$isForfeit && $score1 === $score2) {
            flash_set('در مرحله حذفی تساوی مجاز نیست؛ نتیجه باید برنده داشته باشد.', 'error');
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM match_events WHERE match_id = ?")->execute([$id]);
                $ins = $pdo->prepare("INSERT INTO match_events (match_id, team_id, player_id, event_type, minute) VALUES (?,?,?,?,?)");
                foreach ($cleanEvents as $ev) {
                    if ($isForfeit && $ev['type'] === 'goal') continue;
                    $ins->execute([$id, $ev['team_id'], $ev['player_id'], $ev['type'], $ev['minute']]);
                }
                $pdo->prepare("UPDATE matches SET status='played', team1_score=?, team2_score=?, forfeit=?, forfeit_team=? WHERE id=?")
                    ->execute([$score1, $score2, $isForfeit ? 1 : 0, $isForfeit ? $forfeitTeam : null, $id]);
                $pdo->commit();

                if ($m['stage'] !== 'group') advance_knockout($id);
                if (group_stage_complete()) generate_knockout();

                flash_set('نتیجه مسابقه ثبت شد.', 'success');
                redirect('public/schedule.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash_set('خطا در ثبت نتیجه: ' . $e->getMessage(), 'error');
            }
        }
    }
}

function player_options($players, $selected = 0) {
    $out = '<option value="">— انتخاب بازیکن —</option>';
    foreach ($players as $p) {
        $sel = (int)$p['id'] === (int)$selected ? 'selected' : '';
        $label = e($p['first_name'] . ' ' . $p['last_name']) . ($p['jersey_number'] ? ' (' . fa_num($p['jersey_number']) . ')' : '');
        $out .= '<option value="' . $p['id'] . '" ' . $sel . '>' . $label . '</option>';
    }
    return $out;
}
function event_row_html($players1, $players2, $ev = null) {
    $type = $ev['event_type'] ?? 'goal';
    $pid = $ev['player_id'] ?? 0;
    $min = $ev['minute'] ?? '';
    ?>
    <div class="event-row">
        <select class="select" name="ev_player[]">
            <optgroup label="تیم اول">
                <?= player_options($players1, $pid) ?>
            </optgroup>
            <optgroup label="تیم دوم">
                <?= player_options($players2, $pid) ?>
            </optgroup>
        </select>
        <select class="select" name="ev_type">
            <option value="goal" <?= $type==='goal'?'selected':'' ?>>گل</option>
            <option value="yellow" <?= $type==='yellow'?'selected':'' ?>>کارت زرد</option>
            <option value="red" <?= $type==='red'?'selected':'' ?>>کارت قرمز</option>
        </select>
        <input class="input minute" type="number" name="ev_minute[]" min="0" max="120" placeholder="دقیقه" value="<?= e($min) ?>">
    </div>
    <?php
}
?>
<?php page_head('ثبت نتیجه مسابقه', 'operator/index.php'); ?>
<h2 class="section-title"><?= icon('ball',24) ?> ثبت نتیجه مسابقه</h2>
<?php render_match_card($m); ?>

<?php
// هشدار محرومیت: بازیکنانی که در بازی‌های قبلی کارت قرمز یا حداقل ۲ زرد گرفته‌اند
$suspStmt = $pdo->prepare("SELECT p.id, p.first_name, p.last_name, p.jersey_number, t.name AS team_name,
        SUM(e.event_type='yellow') AS yc, SUM(e.event_type='red') AS rc
    FROM match_events e
    JOIN matches mm ON mm.id = e.match_id AND mm.status = 'played' AND mm.id != ?
    JOIN players p ON p.id = e.player_id
    JOIN teams t ON t.id = e.team_id
    WHERE e.team_id IN (?, ?)
    GROUP BY p.id HAVING rc > 0 OR yc >= 2");
$suspStmt->execute([$id, $m['team1_id'], $m['team2_id']]);
$suspendedRisk = $suspStmt->fetchAll();
if (!empty($suspendedRisk)):
?>
<div class="card neo" style="max-width:680px;border:2px solid var(--gold)">
    <h3 style="margin-top:0"><?= icon('card',18) ?> هشدار محرومیت (طبق قوانین)</h3>
    <p class="muted" style="font-size:.88rem">قرمز = یک بازی محرومیت؛ دو زرد در دو بازی مختلف یا سه زرد در کل مسابقات = یک بازی محرومیت. از حضور این بازیکنان در این بازی اطمینان حاصل کنید:</p>
    <?php foreach ($suspendedRisk as $sp): ?>
        <div><?= icon('flag',15) ?> <b><?= e($sp['first_name'] . ' ' . $sp['last_name']) ?></b> (<?= e($sp['team_name']) ?>)
            — زرد: <?= fa_num($sp['yc']) ?> · قرمز: <?= fa_num($sp['rc']) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card glass" style="max-width:680px">
    <form method="post">
        <?= csrf_input() ?>
        <input type="hidden" name="match_id" value="<?= $id ?>">
        <div class="grid grid-2">
            <div class="field">
                <label>گل‌های <?= e($t1['name']) ?> <?= color_dot($m['team1_color']) ?></label>
                <input class="input" type="number" name="team1_score" min="0" value="<?= fa_num($m['team1_score'] ?? 0) ?>">
            </div>
            <div class="field">
                <label>گل‌های <?= e($t2['name']) ?> <?= color_dot($m['team2_color']) ?></label>
                <input class="input" type="number" name="team2_score" min="0" value="<?= fa_num($m['team2_score'] ?? 0) ?>">
            </div>
        </div>
        <p class="muted" style="font-size:.85rem">اگر برای گل‌ها رویداد ثبت کنید، نتیجه نهایی از شمارش گل‌های رویدادها محاسبه می‌شود.</p>

        <div class="field">
            <label>باخت فنی (تأخیر بیش از ۱۰ دقیقه / عدم حضور / بازیکن غیرمجاز)</label>
            <select class="select" name="forfeit_team">
                <option value="0">— بدون باخت فنی —</option>
                <option value="<?= $t1['id'] ?>" <?= ((int)($m['forfeit_team'] ?? 0) === (int)$t1['id']) ? 'selected' : '' ?>>باخت فنی <?= e($t1['name']) ?> (نتیجه ۰-۳)</option>
                <option value="<?= $t2['id'] ?>" <?= ((int)($m['forfeit_team'] ?? 0) === (int)$t2['id']) ? 'selected' : '' ?>>باخت فنی <?= e($t2['name']) ?> (نتیجه ۳-۰)</option>
            </select>
        </div>

        <h3><?= icon('goal',18) ?> جزئیات بازی (گل‌ها، کارت زرد و قرمز با دقیقه)</h3>
        <div id="eventsWrap">
            <?php if (empty($existing)): event_row_html($players1, $players2);
            else: foreach ($existing as $ev) event_row_html($players1, $players2, $ev); endif; ?>
        </div>
        <button type="button" class="btn btn-sm" id="addEvent"><?= icon('add',15) ?> افزودن رویداد دیگر</button>

        <?php if (empty($players1) && empty($players2)): ?>
            <p class="note-box" style="margin-top:10px">برای هر دو تیم بازیکن قطعی ثبت نشده است؛ ابتدا تیم‌ها باید بازیکنان خود را انتخاب و بازیکنان تأیید کنند.</p>
        <?php endif; ?>

        <div style="margin-top:16px">
            <button class="btn btn-primary btn-block" type="submit"><?= icon('check',18) ?> ثبت نهایی نتیجه</button>
        </div>
    </form>
</div>
<p><a href="<?= a('operator/index.php') ?>">← بازگشت به پنل اپراتور</a></p>
<?php page_foot(); ?>
