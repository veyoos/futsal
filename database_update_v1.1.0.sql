-- ============================================================
--  به‌روزرسانی نسخه ۱.۱.۰ — فقط یک‌بار روی دیتابیس قبلی اجرا کنید
--  (نصب تازه: نیازی نیست؛ database.sql جدید همه ستون‌ها را دارد)
--  از طریق phpMyAdmin ← تب SQL اجرا شود.
-- ============================================================

-- دلیل رد ثبت‌نام بازیکن توسط مدیر
ALTER TABLE `players`
  ADD COLUMN `rejection_reason` VARCHAR(500) DEFAULT NULL AFTER `status`;

-- تنظیمات سرویس هوش مصنوعی تبدیل عکس به لباس تیم ملی
ALTER TABLE `settings`
  ADD COLUMN `ai_provider` VARCHAR(30)  NOT NULL DEFAULT 'openai',
  ADD COLUMN `ai_api_url`  VARCHAR(500) DEFAULT NULL,
  ADD COLUMN `ai_api_key`  VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `ai_model`    VARCHAR(200) DEFAULT NULL;
