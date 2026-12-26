<?php
require '../includes/init.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash_set('درخواست نامعتبر است.', 'error'); }
    else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_group') {
            $name = trim($_POST['name'] ?? '');
            $size = max(2, min(10, (int)($_POST['size'] ?? 4)));
            if ($name === '') flash_set('نام گروه را وارد کنید.', 'error');
            else {
                $pdo->prepare("INSERT INTO groups_tbl (name, size, sort_order) VALUES (?,?,?)")
                    ->execute([$name, $size, (int)$pdo->query("SELECT COUNT(*) FROM groups_tbl")->fetchColumn()]);
                flash_set('گروه ساخته شد.', 'success');
            }
        } elseif ($action === 'delete_group') {
            $gid = (int)($_POST['group_id'] ?? 0);
            $pdo->prepare("UPDATE teams SET group_id=NULL WHERE group_id=?")->execute([$gid]);
            $pdo->prepare("DELETE FROM groups_tbl WHERE id=?")->execute([$gid]);
            flash_set('گروه حذف شد.', 'success');
        } elseif ($action === 'assign') {
            $tid = (int)($_POST['team_id'] ?? 0);
            $gid = (int)($_POST['group_id'] ?? 0);
            $pdo->prepare("UPDATE teams SET group_id=? WHERE id=?")->execute([$gid ?: null, $tid]);
            flash_set('چینش تیم به‌روزرسانی شد.', 'success');
        }
    }
    redirect('admin/groups.php');
}

$groups = $pdo->query("SELECT g.*, (SELECT COUNT(*) FROM teams t WHERE t.group_id=g.id) AS team_count FROM groups_tbl g ORDER BY g.sort_order, g.id")->fetchAll();
$teamsStmt = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM transfers tr WHERE tr.team_id=t.id AND tr.status='accepted') AS player_count
    FROM teams t ORDER BY t.name ASC");
$teams = $teamsStmt->fetchAll();

page_head('چینش جداول', 'admin/groups.php');
?>
<h2 class="section-title"><?= icon('group',26) ?> چینش جداول (گروه‌بندی)</h2>
<p class="muted">پس از تکمیل هر تیم (۱۰ بازیکن قطعی + سرمربی + سرپرست)، این تیم را در گروه موردنظر قرار دهید؛ مثلاً گروه A پنج‌تیمی، گروه B و C چهارتیمی.</p>

<div class="card glass" style="max-width:560px">
    <h3>ساخت گروه جدید</h3>
    <form method="post">
        <?= csrf_input() ?><input type="hidden" name="action" value="add_group">
        <div class="grid grid-2">
            <div class="field"><label>نام گروه</label><input class="input" name="name" required placeholder="A"></div>
            <div class="field"><label>تعداد تیم گروه</label><input class="input" type="number" name="size" min="2" max="10" value="4" required></div>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('add',16) ?> افزودن گروه</button>
    </form>
</div>

<div class="row">
    <?php foreach ($groups as $g): ?>
    <div class="col" style="flex:0 0 300px">
        <div class="card neo">
            <h3>گروه <?= e($g['name']) ?>
                <span class="badge gray"><?= fa_num($g['team_count']) ?> / <?= fa_num($g['size']) ?> تیم</span>
                <?php if ((int)$g['team_count'] === (int)$g['size']): ?><span class="badge green">کامل</span><?php endif; ?>
            </h3>
            <?php
            $mem = $pdo->prepare("SELECT name FROM teams WHERE group_id = ? ORDER BY name");
            $mem->execute([$g['id']]); $members = $mem->fetchAll();
            if (empty($members)) echo '<p class="muted">تیمی در این گروه نیست.</p>';
            else foreach ($members as $mm) echo '<div>' . icon('check',14) . ' ' . e($mm['name']) . '</div>';
            ?>
            <form method="post" style="margin-top:10px" onsubmit="return confirm('این گروه حذف شود؟ تیم‌های آن بدون گروه می‌شوند.')">
                <?= csrf_input() ?><input type="hidden" name="action" value="delete_group"><input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">حذف گروه</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($groups)): ?><p class="muted">هنوز گروهی ساخته نشده است.</p><?php endif; ?>
</div>

<h3 class="section-title"><?= icon('team',22) ?> اختصاص تیم‌ها به گروه‌ها</h3>
<div class="card neo"><div class="table-wrap"><table class="tbl">
    <thead><tr><th style="text-align:right">تیم</th><th>شرایط تکمیل</th><th>گروه فعلی</th><th>تغییر گروه</th></tr></thead>
    <tbody>
    <?php if (empty($teams)): ?><tr><td colspan="4" class="muted">تیمی ثبت نشده است.</td></tr><?php endif; ?>
    <?php foreach ($teams as $t): $complete = (int)$t['player_count'] >= 10 && $t['coach_name'] && $t['manager_name']; ?>
        <tr>
            <td style="text-align:right"><b><?= e($t['name']) ?></b></td>
            <td><?= $complete ? '<span class="badge green">کامل (۱۰ بازیکن + مربی + سرپرست)</span>'
                : '<span class="badge orange">ناقص — ' . fa_num($t['player_count']) . '/۱۰ بازیکن</span>' ?></td>
            <td><?= $t['group_id'] ? 'گروه ' . e((find_row('groups_tbl', $t['group_id'])['name'] ?? '—')) : '—' ?></td>
            <td>
                <form method="post" class="inline-form">
                    <?= csrf_input() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="team_id" value="<?= $t['id'] ?>">
                    <select class="select" name="group_id" style="width:150px;display:inline-block">
                        <option value="">بدون گروه</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= ((int)$t['group_id'] === (int)$g['id']) ? 'selected' : '' ?>>گروه <?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit">ثبت</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php page_foot(); ?>
