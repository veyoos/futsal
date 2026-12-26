<?php
/**
 * توابع تبدیل تاریخ میلادی ⇄ شمسی (الگوریتم استاندارد jdf)
 * همه تاریخ‌ها با فرمت شمسی نمایش داده می‌شوند.
 */

/** تبدیل تاریخ میلادی به شمسی
 *  $mod رشته جداکننده (مثلاً '/') یا رشته خالی برای خروجی آرایه
 */
function gregorian_to_jalali($g_y, $g_m, $g_d, $mod = '')
{
    $g_days_in_month = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    $j_days_in_month = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

    $gy = $g_y - 1600;
    $gm = $g_m - 1;
    $gd = $g_d - 1;

    $g_day_no = 365 * $gy + (int)(($gy + 3) / 4) - (int)(($gy + 99) / 100) + (int)(($gy + 399) / 400);
    for ($i = 0; $i < $gm; ++$i) {
        $g_day_no += $g_days_in_month[$i];
    }
    if ($gm > 1 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) {
        $g_day_no++;
    }
    $g_day_no += $gd;

    $j_day_no = $g_day_no - 79;
    $j_np = (int)($j_day_no / 12053);
    $j_day_no %= 12053;
    $jy = 979 + 33 * $j_np + 4 * (int)($j_day_no / 1461);
    $j_day_no %= 1461;
    if ($j_day_no >= 366) {
        $jy += (int)(($j_day_no - 1) / 365);
        $j_day_no = ($j_day_no - 1) % 365;
    }
    for ($i = 0; $i < 11 && $j_day_no >= $j_days_in_month[$i]; ++$i) {
        $j_day_no -= $j_days_in_month[$i];
    }
    $jm = $i + 1;
    $jd = $j_day_no + 1;

    return $mod === '' ? [$jy, $jm, $jd] : ($jy . $mod . $jm . $mod . $jd);
}

/** تبدیل تاریخ شمسی به میلادی (خروجی آرایه [سال، ماه، روز]) */
function jalali_to_gregorian($j_y, $j_m, $j_d)
{
    $g_days_in_month = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    $j_days_in_month = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

    $jy = $j_y - 979;
    $jm = $j_m - 1;
    $jd = $j_d - 1;

    $j_day_no = 365 * $jy + (int)($jy / 33) * 8 + (int)((($jy % 33) + 3) / 4);
    for ($i = 0; $i < $jm; ++$i) {
        $j_day_no += $j_days_in_month[$i];
    }
    $j_day_no += $jd;

    $g_day_no = $j_day_no + 79;
    $gy = 1600 + 400 * (int)($g_day_no / 146097);
    $g_day_no %= 146097;
    $leap = (int)($g_day_no / 36524);
    $g_day_no %= 36524;
    $gy += 4 * (int)($g_day_no / 1461);
    $g_day_no %= 1461;
    if ($g_day_no >= 366) {
        $gy += (int)(($g_day_no - 1) / 365);
        $g_day_no = (($g_day_no - 1) % 365);
    }
    for ($i = 0; $g_day_no >= $g_days_in_month[$i] + (($i == 1 && $gy % 4 == 0 && ($gy % 100 != 0 || $gy % 400 == 0)) ? 1 : 0); ++$i) {
        $g_day_no -= ($g_days_in_month[$i] + (($i == 1 && $gy % 4 == 0 && ($gy % 100 != 0 || $gy % 400 == 0)) ? 1 : 0));
    }
    $gm = $i + 1;
    $gd = $g_day_no + 1;

    return [$gy, $gm, $gd];
}

/** تبدیل تاریخ MySQL (Y-m-d) به رشته شمسی (مثلاً ۱۴۰۳/۰۵/۱۲ یا 1403/05/12) */
function mysql_to_jalali($mysql_date, $sep = '/', $persian_digits = false)
{
    if (empty($mysql_date) || $mysql_date === '0000-00-00') {
        return '—';
    }
    $parts = explode('-', substr($mysql_date, 0, 10));
    if (count($parts) !== 3) {
        return $mysql_date;
    }
    $j = gregorian_to_jalali((int)$parts[0], (int)$parts[1], (int)$parts[2]);
    $out = str_pad($j[0], 4, '0', STR_PAD_LEFT) . $sep .
           str_pad($j[1], 2, '0', STR_PAD_LEFT) . $sep .
           str_pad($j[2], 2, '0', STR_PAD_LEFT);
    return $persian_digits ? fa_num($out) : $out;
}

/** تبدیل تاریخ‌زمان MySQL به رشته شمسی با ساعت: «۱۴۰۳/۰۵/۱۲ ساعت ۰۸:۰۰» */
function mysql_to_jalali_datetime($mysql_dt)
{
    if (empty($mysql_dt) || $mysql_dt === '0000-00-00 00:00:00') {
        return '—';
    }
    $time = substr((string)$mysql_dt, 11, 5);
    return mysql_to_jalali($mysql_dt, '/', true) . ' ساعت ' . fa_num($time);
}

/** تبدیل اجزای تاریخ شمسی ورودی به رشته MySQL (Y-m-d) برای ذخیره‌سازی */
function jalali_to_mysql($jy, $jm, $jd)
{
    $jy = (int)$jy; $jm = (int)$jm; $jd = (int)$jd;
    if ($jy < 1 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
        return null;
    }
    list($gy, $gm, $gd) = jalali_to_gregorian($jy, $jm, $jd);
    return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
}

/** نام ماه‌های شمسی */
function jalali_month_name($m)
{
    $months = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];
    return $months[(int)$m] ?? '';
}

/** نام روز هفته از روی تاریخ MySQL */
function jalali_weekday($mysql_date)
{
    if (empty($mysql_date)) return '';
    $ts = strtotime($mysql_date);
    $days = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه', 'شنبه'];
    // strtotime -> w: 0=Sun..6=Sat ; شنبه=0 در تقویم ایران
    $w = (int)date('w', $ts);
    $idx = ($w + 1) % 7; // یکشنبه(0)..شنبه(6)
    return $days[$idx];
}

/** تبدیل ارقام انگلیسی به فارسی */
function fa_num($str)
{
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    return str_replace($en, $fa, (string)$str);
}

/** تاریخ کامل شمسی به فارسی: «دوشنبه ۱۲ مرداد ۱۴۰۳» */
function jalali_full($mysql_date)
{
    if (empty($mysql_date)) return '—';
    $parts = explode('-', substr($mysql_date, 0, 10));
    $j = gregorian_to_jalali((int)$parts[0], (int)$parts[1], (int)$parts[2]);
    return fa_num(jalali_weekday($mysql_date) . ' ' . $j[2] . ' ' . jalali_month_name($j[1]) . ' ' . $j[0]);
}
