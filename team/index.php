<?php
require '../includes/init.php';
require_role('team');
$me = current_user();
$team = $me['team'] ?? null;
if (!$team) { flash_set('تیم مرتبط با حساب شما یافت نشد.', 'error'); redirect('index.php'); }
$teamId = (int)$team['id'];

// --- اقدامات ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $action = $_POST['action'] ?? '';
        if ($action === 'select_player') {
            $playerId = (int)($_POST['player_id'] ?? 0);
            $jersey = (int)($_POST['jersey_number'] ?? 0);
            $pStmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
            $pStmt->execute([$playerId]); $player = $pStmt->fetch();

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transfers WHERE team_id = ? AND status IN ('pending','accepted')");
            $countStmt->execute([$teamId]); $slots = (int)$countStmt->fetchColumn();

            $busyStmt = $pdo->prepare("SELECT COUNT(*) FROM transfers WHERE player_id = ? AND status IN ('pending','accepted')");
            $busyStmt->execute([$playerId]); $busy = (int)$busyStmt->fetchColumn();

            $jStmt = $pdo->prepare("SELECT COUNT(*) FROM transfers WHERE team_id = ? AND jersey_number = ? AND status IN ('pending','accepted')");
            $jStmt->execute([$teamId, $jersey]); $jerseyTaken = (int)$jStmt->fetchColumn();

            if (!$player || $player['status'] !== 'approved') {
                flash_set('این بازیکن تأیید نشده یا یافت نشد.', 'error');
            } elseif (!empty($player['team_id'])) {
                flash_set('این بازیکن قبلاً به تیمی پیوسته است.', 'error');
            } elseif ($busy > 0) {
                flash_set('این بازیکن توسط تیم دیگری انتخاب شده و غیرفعال است.', 'error');
            } elseif ($slots >= 10) {
                flash_set('سقف ۱۰ بازیکن تیم تکمیل شده است.', 'error');
            } elseif ($jersey < 1 || $jersey > 10) {
                flash_set('شماره پیراهن باید بین ۱ تا ۱۰ باشد.', 'error');
            } elseif ($jerseyTaken > 0) {
                flash_set('این شماره پیراهن قبلاً در تیم شما اختصاص داده شده است.', 'error');
            } else {
                $pdo->prepare("INSERT INTO transfers (team_id, player_id, jersey_number, status) VALUES (?,?,?,'pending')")
                    ->execute([$teamId, $playerId, $jersey]);
                flash_set('بازیکن انتخاب شد و در انتظار تأیید خود بازیکن است. کارت او برای تیم‌های دیگر غیرفعال شد.', 'success');
            }
        } elseif ($action === 'cancel_request') {
            $tid = (int)($_POST['transfer_id'] ?? 0);
            $pdo->prepare("UPDATE transfers SET status='cancelled' WHERE id=? AND team_id=? AND status='pending'")
                ->execute([$tid, $teamId]);
            flash_set('درخواست انتخاب بازیکن لغو شد و بازیکن آزاد شد.', 'success');
        }
    }
    redirect('team/index.php');
}

$orgName = '';
if (!empty($team['org_unit_id'])) { $o = find_row('org_units', $team['org_unit_id']); $orgName = $o['name'] ?? ''; }
$groupName = '';
if (!empty($team['group_id'])) { $g = find_row('groups_tbl', $team['group_id']); $groupName = $g['name'] ?? ''; }
$logoRow = !empty($team['logo_id']) ? find_row('logos', $team['logo_id']) : null;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM transfers WHERE team_id=? AND status='accepted'");
$countStmt->execute([$teamId]); $acceptedCount = (int)$countStmt->fetchColumn();
$countStmt->execute([$teamId]);
$pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM transfers WHERE team_id=? AND status='pending'");
$pendingStmt->execute([$teamId]); $pendingCount = (int)$pendingStmt->fetchColumn();

$squadStmt = $pdo->prepare("SELECT p.*, tr.id AS transfer_id, tr.jersey_number AS tr_jersey, tr.status AS tr_status
    FROM transfers tr JOIN players p ON p.id = tr.player_id
    WHERE tr.team_id = ? AND tr.status IN ('accepted','pending') ORDER BY tr.status DESC, tr.jersey_number ASC");
$squadStmt->execute([$teamId]); $squad = $squadStmt->fetchAll();

// شماره‌های پیراهن ۱ تا ۱۰ که قبلاً برای بازیکنان این تیم گرفته شده‌اند (در فرم انتخاب نمایش داده نمی‌شوند)
$usedJerseys = [];
$usedStmt = $pdo->prepare("SELECT jersey_number FROM transfers WHERE team_id = ? AND status IN ('pending','accepted') AND jersey_number IS NOT NULL");
$usedStmt->execute([$teamId]);
$usedJerseys = array_map('intval', $usedStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

$q = trim($_GET['q'] ?? '');
$avStmt = $pdo->prepare("SELECT p.*, ou.name AS org_name FROM players p LEFT JOIN org_units ou ON ou.id = p.org_unit_id
    WHERE p.status = 'approved' AND p.team_id IS NULL
    AND NOT EXISTS (SELECT 1 FROM transfers tr WHERE tr.player_id = p.id AND tr.status IN ('pending','accepted'))
    AND (? = '' OR CONCAT(p.first_name,' ',p.last_name) LIKE ? OR p.personnel_number LIKE ?)
    ORDER BY p.last_name ASC LIMIT 60");
$avStmt->execute([$q, "%$q%", "%$q%"]); $available = $avStmt->fetchAll();

$lockedStmt = $pdo->prepare("SELECT p.*, ou.name AS org_name, t.name AS busy_team FROM players p
    LEFT JOIN org_units ou ON ou.id = p.org_unit_id LEFT JOIN teams t ON t.id = p.team_id
    WHERE p.status = 'approved' AND (p.team_id IS NOT NULL OR EXISTS (SELECT 1 FROM transfers tr WHERE tr.player_id=p.id AND tr.status IN ('pending','accepted')))
    AND p.id NOT IN (SELECT player_id FROM transfers WHERE team_id = ? AND status IN ('pending','accepted'))
    ORDER BY p.last_name ASC LIMIT 60");
$lockedStmt->execute([$teamId]); $locked = $lockedStmt->fetchAll();

page_head('مدیریت تیم', 'team/index.php');
?>
<h2 class="section-title"><?= icon('team',26) ?> مدیریت تیم <?= e($team['name']) ?></h2>

<div class="card glass">
    <div class="row">
        <div class="center" style="min-width:140px">
            <img src="<?= $logoRow ? a(TEAM_LOGOS . $logoRow['filename']) : a('Logo.png') ?>" alt="لوگوی تیم" style="width:110px;height:110px;object-fit:contain;background:#fff;border-radius:18px;padding:8px">
            <div style="font-weight:800;margin-top:6px"><?= e($team['name']) ?></div>
            <?php if ($groupName): ?><span class="badge blue">گروه <?= e($groupName) ?></span><?php endif; ?>
        </div>
        <div class="col">
            <dl class="kv">
                <dt>واحد سازمانی</dt><dd><?= e($orgName ?: '—') ?></dd>
                <dt>سرمربی</dt><dd><?= e($team['coach_name'] ?: '—') ?></dd>
                <dt>سرپرست</dt><dd><?= e($team['manager_name'] ?: '—') ?></dd>
                <dt>گروه مسابقات</dt><dd><?= $groupName ? 'گروه ' . e($groupName) : '<span class="muted">هنوز توسط مدیر تعیین نشده</span>' ?></dd>
                <dt>بازیکنان قطعی</dt><dd><?= fa_num($acceptedCount) ?> از ۱۰ بازیکن</dd>
                <dt>در انتظار تأیید بازیکن</dt><dd><?= fa_num($pendingCount) ?> نفر</dd>
                <dt>نام‌کاربری ورود</dt><dd><code dir="ltr"><?= e($team['username'] ?? '') ?></code></dd>
            </dl>
            <div style="margin-top:8px">
                <?php if ($acceptedCount >= 10 && $team['coach_name'] && $team['manager_name']): ?>
                    <span class="badge green">تیم کامل است؛ آماده چینش جدول توسط مدیر</span>
                <?php else: ?>
                    <span class="badge orange">تیم ناقص است — برای تکمیل: ۱۰ بازیکن + سرمربی + سرپرست</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<h3 class="section-title"><?= icon('users',22) ?> بازیکنان تیم من</h3>
<?php if (empty($squad)): ?>
    <div class="card neo muted">هنوز بازیکنی انتخاب نکرده‌اید. از بخش نقل‌وانتقالات در پایین صفحه انتخاب کنید.</div>
<?php else: ?>
    <div class="cards-grid">
        <?php foreach ($squad as $p):
            $p['jersey_number'] = $p['tr_jersey'];
            $p['team_id'] = $teamId;
        ?>
        <div>
            <?= render_player_card_fc($p, false) ?>
            <div class="center" style="margin-top:6px">
                <?php if ($p['tr_status'] === 'accepted'): ?>
                    <span class="badge green">عضو قطعی</span>
                <?php else: ?>
                    <span class="badge orange">در انتظار تأیید بازیکن</span><br>
                    <form method="post" class="inline-form" style="margin-top:6px">
                        <?= csrf_input() ?><input type="hidden" name="action" value="cancel_request">
                        <input type="hidden" name="transfer_id" value="<?= $p['transfer_id'] ?>">
                        <button class="btn btn-sm btn-ghost" type="submit" data-confirm="این انتخاب لغو شود؟ بازیکن آزاد خواهد شد.">لغو انتخاب</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h3 class="section-title"><?= icon('refresh',22) ?> نقل‌وانتقالات — بازیکنان مجاز قابل انتخاب (تأییدشده توسط مدیر)</h3>
<form method="get" class="toolbar">
    <input class="input" style="max-width:300px" name="q" value="<?= e($q) ?>" placeholder="جستجو: نام یا شماره پرسنلی">
    <button class="btn btn-sm" type="submit"><?= icon('search',16) ?> جستجو</button>
</form>
<?php if (empty($available)): ?>
    <div class="card neo muted">بازیکن آزادِ تأییدشده‌ای برای انتخاب وجود ندارد.</div>
<?php else: ?>
    <div class="cards-grid">
        <?php foreach ($available as $p): $p['jersey_number'] = null; ?>
        <div>
            <?= render_player_card_fc($p, false) ?>
            <div class="center muted" style="font-size:.8rem;margin:4px 0"><?= e($p['org_name'] ?? '') ?> · <?= e($p['position'] === 'goalkeeper' ? 'گلر' : 'بازیکن') ?></div>
            <form method="post" class="center">
                <?= csrf_input() ?><input type="hidden" name="action" value="select_player">
                <input type="hidden" name="player_id" value="<?= $p['id'] ?>">
                <div class="inline" style="justify-content:center">
                    <?php if (count($usedJerseys) >= 10): ?>
                        <span class="badge green">شماره‌های ۱ تا ۱۰ کامل شده‌اند</span>
                    <?php else: ?>
                    <select class="select" name="jersey_number" required style="width:140px" title="شماره پیراهن (۱ تا ۱۰)">
                        <option value="">شماره پیراهن</option>
                        <?php for ($n = 1; $n <= 10; $n++): if (in_array($n, $usedJerseys, true)) continue; ?>
                            <option value="<?= $n ?>"><?= fa_num($n) ?></option>
                        <?php endfor; ?>
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit" data-confirm="این بازیکن انتخاب شود؟ تا زمان تأیید بازیکن، کارت او برای تیم‌های دیگر غیرفعال می‌شود.">انتخاب بازیکن</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($locked)): ?>
<h3 class="section-title"><?= icon('info',22) ?> بازیکنان غیرفعال (انتخاب‌شده توسط تیم‌های دیگر)</h3>
<div class="cards-grid">
    <?php foreach ($locked as $p): ?>
    <div>
        <div style="opacity:.45;filter:grayscale(.85)">
            <?php $p['jersey_number'] = $p['jersey_number'] ?? '?'; render_player_card_fc($p, true); ?>
        </div>
        <div class="center" style="margin-top:6px"><span class="badge gray">غیرفعال<?= $p['busy_team'] ? ' · ' . e($p['busy_team']) : '' ?></span></div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php page_foot(); ?>
