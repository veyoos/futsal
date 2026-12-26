<?php
/** فرم مشترک ایجاد/ویرایش مسابقه — متغیرها: $m (آرایه یا خالی)، $groups، $teams */
require_once __DIR__ . '/../includes/jalali_input.php';
$stages = ['group'=>'مرحله گروهی','quarterfinal'=>'یک‌چهارم نهایی','semifinal'=>'نیمه‌نهایی','thirdplace'=>'دیدار رده‌بندی','final'=>'فینال'];
?>
<form method="post">
    <?= csrf_input() ?>
    <div class="field">
        <label>مرحله مسابقه</label>
        <select class="select" name="stage" id="stageSel" required>
            <?php foreach ($stages as $k => $label): ?>
                <option value="<?= $k ?>" <?= (($m['stage'] ?? 'group') === $k) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="grid grid-2">
        <div class="field" id="groupField">
            <label>گروه</label>
            <select class="select" name="group_id">
                <option value="">— بدون گروه —</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= $g['id'] ?>" <?= ((int)($m['group_id'] ?? 0) === (int)$g['id']) ? 'selected' : '' ?>>گروه <?= e($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" id="weekField">
            <label>هفته (در مرحله گروهی)</label>
            <select class="select" name="week">
                <option value="">— انتخاب هفته —</option>
                <?php for ($w = 1; $w <= 12; $w++): ?>
                    <option value="<?= $w ?>" <?= ((int)($m['week'] ?? 0) === $w) ? 'selected' : '' ?>><?= e(week_label($w)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div class="field">
        <label>تاریخ مسابقه (شمسی)</label>
        <?php jalali_date_fields($m['match_date'] ?? null); ?>
    </div>
    <div class="grid grid-2">
        <div class="field"><label>ساعت بازی</label><input class="input" type="time" name="match_time" value="<?= e($m['match_time'] ?? '') ?>"></div>
        <div class="field"><label>مکان (سالن / ورزشگاه)</label><input class="input" name="venue" value="<?= e($m['venue'] ?? '') ?>" placeholder="مثال: سالن شهدای گهرزمین"></div>
    </div>
    <div class="grid grid-2">
        <div class="field">
            <label>تیم اول <?= color_dot($m['team1_color'] ?? '#ffffff') ?></label>
            <select class="select" name="team1_id">
                <option value="">— هنوز مشخص نیست (TBD) —</option>
                <?php foreach ($teams as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ((int)($m['team1_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label style="margin-top:8px;font-size:.85rem">رنگ لباس تیم اول <input type="color" name="team1_color" value="<?= e($m['team1_color'] ?? '#ffffff') ?>"></label>
        </div>
        <div class="field">
            <label>تیم دوم <?= color_dot($m['team2_color'] ?? '#1e88e5') ?></label>
            <select class="select" name="team2_id">
                <option value="">— هنوز مشخص نیست (TBD) —</option>
                <?php foreach ($teams as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ((int)($m['team2_id'] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label style="margin-top:8px;font-size:.85rem">رنگ لباس تیم دوم <input type="color" name="team2_color" value="<?= e($m['team2_color'] ?? '#1e88e5') ?>"></label>
        </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit"><?= icon('check',18) ?> <?= empty($m['id']) ? 'ثبت مسابقه' : 'ذخیره تغییرات' ?></button>
</form>
<script>
(function(){
  var sel=document.getElementById('stageSel'), g=document.getElementById('groupField'), w=document.getElementById('weekField');
  function tog(){ var grp = sel.value==='group'; if(g)g.style.display=grp?'':'none'; if(w)w.style.display=grp?'':'none'; }
  if(sel){ sel.addEventListener('change',tog); tog(); }
})();
</script>
