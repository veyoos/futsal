<?php
require '../includes/init.php';
require_once __DIR__ . '/../includes/jalali_input.php';
require_role(['operator', 'admin']);

$id = (int)($_GET['id'] ?? 0);
$m = find_row('matches', $id);
if (!$m) { flash_set('مسابقه یافت نشد.', 'error'); redirect('operator/index.php'); }

$groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY sort_order, id")->fetchAll();
$teams = $pdo->query("SELECT * FROM teams ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $stage = $_POST['stage'] ?? 'group';
        $allowed = ['group','quarterfinal','semifinal','thirdplace','final'];
        if (!in_array($stage, $allowed, true)) $stage = 'group';
        $date = posted_jalali_to_mysql('j');
        $groupId = $stage === 'group' ? ((int)($_POST['group_id'] ?? 0) ?: null) : null;
        $week = $stage === 'group' ? ((int)($_POST['week'] ?? 0) ?: null) : null;
        $t1 = (int)($_POST['team1_id'] ?? 0) ?: null;
        $t2 = (int)($_POST['team2_id'] ?? 0) ?: null;
        $time = trim($_POST['match_time'] ?? '') ?: null;
        $venue = trim($_POST['venue'] ?? '') ?: null;
        $c1 = preg_match('/^#[0-9a-f]{6}$/i', $_POST['team1_color'] ?? '') ? $_POST['team1_color'] : '#ffffff';
        $c2 = preg_match('/^#[0-9a-f]{6}$/i', $_POST['team2_color'] ?? '') ? $_POST['team2_color'] : '#1e88e5';

        if (!$date) {
            flash_set('تاریخ شمسی نامعتبر است.', 'error');
        } elseif ($t1 && $t1 === $t2) {
            flash_set('تیم اول و دوم نمی‌توانند یک تیم باشند.', 'error');
        } else {
            $stmt = $pdo->prepare("UPDATE matches SET stage=?, group_id=?, week=?, team1_id=?, team2_id=?,
                team1_color=?, team2_color=?, match_date=?, match_time=?, day_of_week=?, venue=? WHERE id=?");
            $stmt->execute([$stage, $groupId, $week, $t1, $t2, $c1, $c2, $date, $time, jalali_weekday($date), $venue, $id]);
            flash_set('تغییرات مسابقه ذخیره شد.', 'success');
            redirect('operator/index.php');
        }
    }
}

page_head('ویرایش مسابقه', 'operator/index.php');
?>
<h2 class="section-title"><?= icon('edit',24) ?> ویرایش مسابقه</h2>
<div class="card glass" style="max-width:680px">
    <?php include 'match_form.php'; ?>
    <div style="margin-top:14px"><a class="btn btn-sm btn-primary" href="<?= a('operator/result.php?id=' . $id) ?>"><?= icon('ball',16) ?> ثبت / ویرایش نتیجه</a></div>
</div>
<p><a href="<?= a('operator/index.php') ?>">← بازگشت به پنل اپراتور</a></p>
<?php page_foot(); ?>
