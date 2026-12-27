<?php
/**
 * کمک‌های تصویری: آپلود عکس و ذخیره عکس دوربین (سلفی)
 * عکس بازیکن عیناً همان‌طور که کاربر ارسال می‌کند در سایت نمایش داده می‌شود.
 */

/**
 * مسیر واقعی فایل روی دیسک بر اساس ریشه برنامه — مستقل از پوشه اسکریپت فعلی.
 * (مسیرهای نسبی مثل uploads/players از پوشه‌های فرعی مثل admin/ یا player/
 *  به‌اشتباه داخل همان زیرپوشه ذخیره می‌شدند.)
 */
function app_fs_path($relPath)
{
    $relPath = (string)$relPath;
    if ($relPath !== '' && ($relPath[0] === '/' || preg_match('/^[A-Za-z]:[\\\\\/]/', $relPath))) {
        return $relPath;
    }
    return __DIR__ . '/../' . ltrim($relPath, '/');
}

/** آپلود یک فایل تصویری؛ ذخیره در ریشه برنامه و بازگرداندن مسیر وب‌نسبی (برای دیتابیس/نمایش) */
function handle_upload($file, $destDir, $prefix = 'img')
{
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) return false;
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) return false;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime];
    $fsDir = app_fs_path($destDir);
    if (!is_dir($fsDir)) mkdir($fsDir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], rtrim($fsDir, '/') . '/' . $name)) return false;
    return rtrim($destDir, '/') . '/' . $name;
}

/** ذخیره تصویر دوربین (data URL) در فایل */
function data_url_to_file($dataUrl, $destDir, $prefix = 'cam')
{
    if (!preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $m)) return false;
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $b64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
    $bin = base64_decode($b64);
    if ($bin === false) return false;
    $fsDir = app_fs_path($destDir);
    if (!is_dir($fsDir)) mkdir($fsDir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    file_put_contents(rtrim($fsDir, '/') . '/' . $name, $bin);
    return rtrim($destDir, '/') . '/' . $name;
}
