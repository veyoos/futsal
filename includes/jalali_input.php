<?php
/** فیلدهای انتخاب تاریخ شمسی (سال/ماه/روز) — خروجی: j_y, j_m, j_d */
function jalali_date_fields($mysqlDate = null, $prefix = 'j')
{
    if ($mysqlDate) {
        $p = explode('-', substr($mysqlDate, 0, 10));
        $j = gregorian_to_jalali((int)$p[0], (int)$p[1], (int)$p[2]);
    } else {
        $j = gregorian_to_jalali((int)date('Y'), (int)date('n'), (int)date('j'));
    }
    $cy = (int)$j[0]; $cm = (int)$j[1]; $cd = (int)$j[2];
    $yearNow = $cy;
    echo '<div class="inline">';
    echo '<select class="select" name="' . $prefix . '_y" style="width:110px" required>';
    for ($y = $yearNow - 2; $y <= $yearNow + 3; $y++) {
        $sel = $y === $cy ? 'selected' : '';
        echo '<option value="' . $y . '" ' . $sel . '>' . fa_num($y) . '</option>';
    }
    echo '</select><small>سال</small>';
    echo '<select class="select" name="' . $prefix . '_m" style="width:130px" required>';
    for ($m = 1; $m <= 12; $m++) {
        $sel = $m === $cm ? 'selected' : '';
        echo '<option value="' . $m . '" ' . $sel . '>' . jalali_month_name($m) . '</option>';
    }
    echo '</select><small>ماه</small>';
    echo '<select class="select" name="' . $prefix . '_d" style="width:90px" required>';
    for ($d = 1; $d <= 31; $d++) {
        $sel = $d === $cd ? 'selected' : '';
        echo '<option value="' . $d . '" ' . $sel . '>' . fa_num($d) . '</option>';
    }
    echo '</select><small>روز</small></div>';
}

/** فیلدهای انتخاب تاریخ و ساعت شمسی (سال/ماه/روز/ساعت/دقیقه) — خروجی: {p}_y, {p}_m, {p}_d, {p}_h, {p}_min */
function jalali_datetime_fields($mysqlDateTime = null, $prefix = 'j')
{
    if (!empty($mysqlDateTime)) {
        $j = gregorian_to_jalali((int)substr($mysqlDateTime, 0, 4), (int)substr($mysqlDateTime, 5, 2), (int)substr($mysqlDateTime, 8, 2));
        $hh = (int)substr($mysqlDateTime, 11, 2);
        $mm = (int)substr($mysqlDateTime, 14, 2);
    } else {
        $j = gregorian_to_jalali((int)date('Y'), (int)date('n'), (int)date('j'));
        $hh = (int)date('G');
        $mm = (int)date('i');
    }
    $cy = (int)$j[0]; $cm = (int)$j[1]; $cd = (int)$j[2];
    echo '<div class="inline">';
    echo '<select class="select" name="' . $prefix . '_y" style="width:105px">';
    for ($y = $cy - 2; $y <= $cy + 10; $y++) {
        $sel = $y === $cy ? 'selected' : '';
        echo '<option value="' . $y . '" ' . $sel . '>' . fa_num($y) . '</option>';
    }
    echo '</select><small>سال</small>';
    echo '<select class="select" name="' . $prefix . '_m" style="width:130px">';
    for ($m = 1; $m <= 12; $m++) {
        $sel = $m === $cm ? 'selected' : '';
        echo '<option value="' . $m . '" ' . $sel . '>' . jalali_month_name($m) . '</option>';
    }
    echo '</select><small>ماه</small>';
    echo '<select class="select" name="' . $prefix . '_d" style="width:90px">';
    for ($d = 1; $d <= 31; $d++) {
        $sel = $d === $cd ? 'selected' : '';
        echo '<option value="' . $d . '" ' . $sel . '>' . fa_num($d) . '</option>';
    }
    echo '</select><small>روز</small>';
    echo '<select class="select" name="' . $prefix . '_h" style="width:90px">';
    for ($h = 0; $h <= 23; $h++) {
        $sel = $h === $hh ? 'selected' : '';
        echo '<option value="' . $h . '" ' . $sel . '>' . fa_num(str_pad((string)$h, 2, '0', STR_PAD_LEFT)) . '</option>';
    }
    echo '</select><small>ساعت</small>';
    echo '<select class="select" name="' . $prefix . '_min" style="width:90px">';
    for ($mn = 0; $mn <= 59; $mn++) {
        $sel = $mn === $mm ? 'selected' : '';
        echo '<option value="' . $mn . '" ' . $sel . '>' . fa_num(str_pad((string)$mn, 2, '0', STR_PAD_LEFT)) . '</option>';
    }
    echo '</select><small>دقیقه</small></div>';
}

/**
 * خواندن تاریخ+ساعت شمسی از POST و تبدیل به MySQL («Y-m-d H:i:s»).
 * اگر چک‌باکس {prefix}_enabled تیک نخورده باشد → null (بدون محدودیت)؛
 * اگر تیک خورده ولی تاریخ/ساعت نامعتبر باشد → false؛ وگرنه رشته MySQL.
 */
function posted_jalali_to_mysql_datetime($prefix = 'j')
{
    if (empty($_POST[$prefix . '_enabled'])) return null;
    $jy = (int)($_POST[$prefix . '_y'] ?? 0);
    $jm = (int)($_POST[$prefix . '_m'] ?? 0);
    $jd = (int)($_POST[$prefix . '_d'] ?? 0);
    $jh = (int)($_POST[$prefix . '_h'] ?? -1);
    $jmin = (int)($_POST[$prefix . '_min'] ?? -1);
    if ($jh < 0 || $jh > 23 || $jmin < 0 || $jmin > 59) return false;
    $date = jalali_to_mysql($jy, $jm, $jd);
    if ($date === null) return false;
    // اعتبارسنجی: روز باید در آن ماه شمسی وجود داشته باشد (تبدیل رفت‌وبرگشتی)
    $dp = explode('-', $date);
    $rt = gregorian_to_jalali((int)$dp[0], (int)$dp[1], (int)$dp[2]);
    if ((int)$rt[0] !== $jy || (int)$rt[1] !== $jm || (int)$rt[2] !== $jd) return false;
    return $date . sprintf(' %02d:%02d:00', $jh, $jmin);
}

/** خواندن تاریخ شمسی از POST و تبدیل به MySQL */
function posted_jalali_to_mysql($prefix = 'j')
{
    $jy = (int)($_POST[$prefix . '_y'] ?? 0);
    $jm = (int)($_POST[$prefix . '_m'] ?? 0);
    $jd = (int)($_POST[$prefix . '_d'] ?? 0);
    return jalali_to_mysql($jy, $jm, $jd);
}
