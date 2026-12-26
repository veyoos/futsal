<?php
/**
 * موتور محاسبات مسابقه: جداول، صعود، حذفی، آمار
 * ====================================================================
 * قوانین صعود (طبق آیین‌نامه):
 *  - گروه ۵ تیمی  → ۳ تیم اول
 *  - گروه ۴ تیمی  → ۲ تیم اول
 *  - بهترین تیم سوم گروه‌های ۴ تیمی → یک سهمیه اضافه
 *  - مرحله حذفی تک‌بازی
 * اولویت تساوی امتیاز: ۱) رویارویی ۲) تفاضل ۳) گل‌زده ۴) کارت زرد کمتر
 *                      ۵) کارت قرمز کمتر ۶) قرعه
 */

/** لیست تیم‌های یک گروه */
function group_teams($group_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT t.*, l.filename AS logo_file FROM teams t
        LEFT JOIN logos l ON l.id = t.logo_id WHERE t.group_id = ? ORDER BY t.id");
    $stmt->execute([$group_id]);
    return $stmt->fetchAll();
}

/** آمار خام یک تیم در تمام بازی‌های انجام‌شده */
function team_raw_stats($team_id)
{
    global $pdo;
    $row = ['P' => 0, 'W' => 0, 'D' => 0, 'L' => 0, 'GF' => 0, 'GA' => 0, 'GD' => 0, 'Pts' => 0, 'YC' => 0, 'RC' => 0];
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE status='played'
        AND (team1_id = ? OR team2_id = ?)");
    $stmt->execute([$team_id, $team_id]);
    foreach ($stmt->fetchAll() as $m) {
        $mine = ($m['team1_id'] == $team_id) ? 1 : 2;
        $myScore = $mine == 1 ? $m['team1_score'] : $m['team2_score'];
        $opScore = $mine == 1 ? $m['team2_score'] : $m['team1_score'];
        $row['P']++;
        $row['GF'] += $myScore;
        $row['GA'] += $opScore;
        if ($myScore > $opScore) { $row['W']++; $row['Pts'] += 3; }
        elseif ($myScore == $opScore) { $row['D']++; $row['Pts'] += 1; }
        else { $row['L']++; }
    }
    // کارت‌ها
    $c = $pdo->prepare("SELECT
        SUM(e.event_type='yellow') yc, SUM(e.event_type='red') rc
        FROM match_events e JOIN matches m ON m.id=e.match_id
        WHERE m.status='played' AND e.team_id = ?");
    $c->execute([$team_id]);
    $cc = $c->fetch();
    $row['YC'] = (int)$cc['yc'];
    $row['RC'] = (int)$cc['rc'];
    $row['GD'] = $row['GF'] - $row['GA'];
    return $row;
}

/** محاسبه جدول یک گروه (مرتب‌شده طبق قوانین) */
function compute_standings($group_id)
{
    global $pdo;
    $teams = group_teams($group_id);
    $stats = [];
    foreach ($teams as &$t) {
        $s = team_raw_stats($t['id'], $group_id);
        $t = array_merge($t, $s);
        $stats[$t['id']] = &$t;
    }
    unset($t);

    // امتیاز رویارویی (فقط بازی‌های درون گروه)
    $hh = [];
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE status='played' AND stage='group' AND group_id = ?");
    $stmt->execute([$group_id]);
    foreach ($stmt->fetchAll() as $m) {
        $a = $m['team1_id']; $b = $m['team2_id'];
        if (!isset($stats[$a]) || !isset($stats[$b])) continue;
        $hh[$a] = $hh[$a] ?? ['Pts' => 0, 'GD' => 0, 'GF' => 0];
        $hh[$b] = $hh[$b] ?? ['Pts' => 0, 'GD' => 0, 'GF' => 0];
        if ($m['team1_score'] > $m['team2_score']) { $hh[$a]['Pts'] += 3; }
        elseif ($m['team1_score'] < $m['team2_score']) { $hh[$b]['Pts'] += 3; }
        else { $hh[$a]['Pts'] += 1; $hh[$b]['Pts'] += 1; }
        $hh[$a]['GF'] += $m['team1_score']; $hh[$a]['GA'] = ($hh[$a]['GA'] ?? 0) + $m['team2_score'];
        $hh[$b]['GF'] += $m['team2_score']; $hh[$b]['GA'] = ($hh[$b]['GA'] ?? 0) + $m['team1_score'];
    }
    foreach ($stats as &$s) {
        $s['hhPts'] = $hh[$s['id']]['Pts'] ?? 0;
        $s['hhGD']  = ($hh[$s['id']]['GF'] ?? 0) - ($hh[$s['id']]['GA'] ?? 0);
        $s['hhGF']  = $hh[$s['id']]['GF'] ?? 0;
    }
    unset($s);

    usort($teams, function ($a, $b) {
        if ($a['Pts'] != $b['Pts']) return $b['Pts'] - $a['Pts'];
        if ($a['hhPts'] != $b['hhPts']) return $b['hhPts'] - $a['hhPts'];
        if ($a['hhGD'] != $b['hhGD']) return $b['hhGD'] - $a['hhGD'];
        if ($a['hhGF'] != $b['hhGF']) return $b['hhGF'] - $a['hhGF'];
        if ($a['GD'] != $b['GD']) return $b['GD'] - $a['GD'];
        if ($a['GF'] != $b['GF']) return $b['GF'] - $a['GF'];
        if ($a['YC'] != $b['YC']) return $a['YC'] - $b['YC'];
        if ($a['RC'] != $b['RC']) return $a['RC'] - $b['RC'];
        return $a['id'] - $b['id'];
    });
    return $teams;
}

/** آیا تمام بازی‌های گروهی انجام شده؟ */
function group_stage_complete()
{
    global $pdo;
    $n = $pdo->query("SELECT COUNT(*) FROM matches WHERE stage='group' AND status='scheduled'")->fetchColumn();
    return $n == 0;
}

/** تعداد سهمیه مستقیم هر گروه بر اساس اندازه */
function direct_slots($size)
{
    if ($size >= 5) return 3;
    if ($size == 4) return 2;
    return 1;
}

/** تعیین تیم‌های صعودکننده (۸ تیم) — ترتیب شده برای سیدبندی */
function get_qualifiers()
{
    global $pdo;
    $groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY sort_order, id")->fetchAll();
    $qual = [];
    $thirdPlaceCandidates = []; // گروه‌های ۴ تیمی → تیم سوم

    foreach ($groups as $g) {
        $st = compute_standings($g['id']);
        $slots = direct_slots((int)$g['size']);
        for ($i = 0; $i < $slots && $i < count($st); $i++) {
            $qual[] = $st[$i];
        }
        if ((int)$g['size'] == 4 && isset($st[2])) {
            $thirdPlaceCandidates[] = $st[2];
        }
    }
    // بهترین تیم سوم
    if (count($thirdPlaceCandidates) > 1) {
        usort($thirdPlaceCandidates, function ($a, $b) {
            if ($a['Pts'] != $b['Pts']) return $b['Pts'] - $a['Pts'];
            if ($a['GD'] != $b['GD']) return $b['GD'] - $a['GD'];
            if ($a['GF'] != $b['GF']) return $b['GF'] - $a['GF'];
            return $a['YC'] - $b['YC'];
        });
    }
    if (!empty($thirdPlaceCandidates)) {
        $qual[] = $thirdPlaceCandidates[0];
    }
    return $qual;
}

/** ساخت خودکار نمودار حذفی پس از پایان گروهی */
function generate_knockout()
{
    global $pdo;
    // اگر قبلاً ساخته شده، خروج
    $exists = $pdo->query("SELECT COUNT(*) FROM matches WHERE stage IN ('quarterfinal','semifinal','final','thirdplace')")->fetchColumn();
    if ($exists > 0) return false;
    if (!group_stage_complete()) return false;

    $q = get_qualifiers();
    if (count($q) < 2) return false;
    // اطمینان از ۸ تیم (اگر کمتر بود، با تیم خالی پر می‌شود)
    $seeds = array_column($q, 'id');
    while (count($seeds) < 8) $seeds[] = null;

    $pdo->beginTransaction();
    try {
        // قرعه استاندارد ۸ تیمی
        $pairs = [[0,7],[3,4],[1,6],[2,5]];
        $qfIds = [];
        foreach ($pairs as $p) {
            $stmt = $pdo->prepare("INSERT INTO matches (stage, team1_id, team2_id, status) VALUES ('quarterfinal',?,?,'scheduled')");
            $stmt->execute([$seeds[$p[0]], $seeds[$p[1]]]);
            $qfIds[] = $pdo->lastInsertId();
        }
        // نیمه‌نهایی
        $stmt = $pdo->prepare("INSERT INTO matches (stage, status) VALUES ('semifinal','scheduled')");
        $stmt->execute([]); $sf1 = $pdo->lastInsertId();
        $stmt->execute([]); $sf2 = $pdo->lastInsertId();
        // فینال و رده‌بندی
        $stmt = $pdo->prepare("INSERT INTO matches (stage, status) VALUES ('final','scheduled')");
        $stmt->execute([]); $fin = $pdo->lastInsertId();
        $stmt = $pdo->prepare("INSERT INTO matches (stage, status) VALUES ('thirdplace','scheduled')");
        $stmt->execute([]); $third = $pdo->lastInsertId();

        // اتصال برنده/بازنده
        $link = function($from, $to, $slot, $loserTo=null, $loserSlot=null) use ($pdo) {
            $sql = "UPDATE matches SET next_match_id=?, next_slot=?";
            $params = [$to, $slot];
            if ($loserTo !== null) { $sql .= ", next_loser_id=?, next_loser_slot=?"; $params[]=$loserTo; $params[]=$loserSlot; }
            $sql .= " WHERE id=?";
            $params[] = $from;
            $pdo->prepare($sql)->execute($params);
        };
        $link($qfIds[0], $sf1, 1);
        $link($qfIds[1], $sf1, 2);
        $link($qfIds[2], $sf2, 1);
        $link($qfIds[3], $sf2, 2);
        $link($sf1, $fin, 1, $third, 2);
        $link($sf2, $fin, 2, $third, 1);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/** پس از ثبت نتیجه یک بازی حذفی، برنده/بازنده را به مرحله بعد منتقل کن */
function advance_knockout($match_id)
{
    global $pdo;
    $m = find_row('matches', $match_id);
    if (!$m || $m['status'] != 'played') return;
    if ($m['team1_score'] > $m['team2_score']) { $win = $m['team1_id']; $lose = $m['team2_id']; }
    elseif ($m['team2_score'] > $m['team1_score']) { $win = $m['team2_id']; $lose = $m['team1_id']; }
    else { return; } // تساوی در حذفی نباید رخ دهد

    if ($m['next_match_id']) {
        $slot = $m['next_slot'] == 2 ? 'team2_id' : 'team1_id';
        $pdo->prepare("UPDATE matches SET $slot = ? WHERE id = ?")
            ->execute([$win, $m['next_match_id']]);
    }
    if ($m['next_loser_id']) {
        $slot = $m['next_loser_slot'] == 2 ? 'team2_id' : 'team1_id';
        $pdo->prepare("UPDATE matches SET $slot = ? WHERE id = ?")
            ->execute([$lose, $m['next_loser_id']]);
    }
}

/** آقایان گل */
function top_scorers($limit = 15)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.id, p.first_name, p.last_name, p.photo_jersey, p.photo, p.team_id,
        t.name AS team_name, t.logo_id, COUNT(e.id) AS goals
        FROM match_events e
        JOIN players p ON p.id = e.player_id
        LEFT JOIN teams t ON t.id = p.team_id
        WHERE e.event_type = 'goal'
        GROUP BY p.id
        ORDER BY goals DESC, p.last_name ASC
        LIMIT ?");
    $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** آمار کلی تیم‌ها (بهترین خط حمله / دفاع) */
function all_team_stats()
{
    global $pdo;
    $teams = $pdo->query("SELECT t.*, l.filename AS logo_file FROM teams t LEFT JOIN logos l ON l.id=t.logo_id ORDER BY t.id")->fetchAll();
    foreach ($teams as &$t) {
        $t = array_merge($t, team_raw_stats($t['id']));
    }
    unset($t);
    return $teams;
}

/** رده‌بندی نهایی (بر اساس حذفی + گروهی) — برای نمایش جام */
function final_ranking()
{
    global $pdo;
    $final = $pdo->query("SELECT * FROM matches WHERE stage='final' AND status='played'")->fetch();
    $third = $pdo->query("SELECT * FROM matches WHERE stage='thirdplace' AND status='played'")->fetch();
    $rank = [];
    if ($final) {
        $rank[1] = ($final['team1_score'] > $final['team2_score']) ? $final['team1_id'] : $final['team2_id'];
        $rank[2] = ($final['team1_score'] > $final['team2_score']) ? $final['team2_id'] : $final['team1_id'];
    }
    if ($third) {
        $rank[3] = ($third['team1_score'] > $third['team2_score']) ? $third['team1_id'] : $third['team2_id'];
        $rank[4] = ($third['team1_score'] > $third['team2_score']) ? $third['team2_id'] : $third['team1_id'];
    }
    return $rank;
}

/** گرفتن نام تیم */
function team_name($id)
{
    $t = find_row('teams', $id);
    return $t ? $t['name'] : '—';
}
function player_name($id)
{
    $p = find_row('players', $id);
    return $p ? ($p['first_name'] . ' ' . $p['last_name']) : '—';
}
