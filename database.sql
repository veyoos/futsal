-- ============================================================
--  پایگاه داده: جام کارگری فوتسال گهرزمین
--  وارد کردن از طریق phpMyAdmin (تیک "پاک‌کردن جداول قبلی" اختیاری)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gz_futsal`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_persian_ci;
USE `gz_futsal`;

SET NAMES utf8mb4;

-- ----- تنظیمات کلی -----
CREATE TABLE `settings` (
  `id`           TINYINT      NOT NULL DEFAULT 1,
  `year`         VARCHAR(10)  NOT NULL DEFAULT '1403',
  `title`        VARCHAR(200) NOT NULL DEFAULT 'جام کارگری فوتسال گهرزمین',
  `org_name`     VARCHAR(200) NOT NULL DEFAULT 'شرکت معدنی و صنعتی گهرزمین',
  -- تنظیمات سرویس هوش مصنوعی تبدیل عکس به لباس تیم ملی (از پنل مدیر قابل تنظیم است)
  `ai_provider`  VARCHAR(30)  NOT NULL DEFAULT 'openai',
  `ai_api_url`   VARCHAR(500) DEFAULT NULL,
  `ai_api_key`   VARCHAR(255) DEFAULT NULL,
  `ai_model`     VARCHAR(200) DEFAULT NULL,
  -- مهلت ثبت‌نام تیم (توسط مدیر تنظیم می‌شود؛ خالی = بدون محدودیت زمانی)
  `reg_start`    DATETIME     DEFAULT NULL,
  `reg_end`      DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- واحدهای سازمانی -----
CREATE TABLE `org_units` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- لوگوهای در دسترس تیم‌ها -----
CREATE TABLE `logos` (
  `id`              INT      NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(150) NOT NULL,
  `filename`        VARCHAR(255) NOT NULL,
  `used_by_team_id` INT      DEFAULT NULL,
  `created_at`      DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- گروه‌ها (جدول‌بندی) -----
CREATE TABLE `groups_tbl` (
  `id`          INT      NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(10) NOT NULL,
  `size`        INT      NOT NULL DEFAULT 4,
  `sort_order`  INT      DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- کاربران (ورود) -----
CREATE TABLE `users` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `role`       ENUM('admin','team','player','operator') NOT NULL,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL DEFAULT '',
  `plain_pass` VARCHAR(50)  DEFAULT NULL,
  `entity_id`  INT          DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- تیم‌ها -----
CREATE TABLE `teams` (
  `id`           INT          NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(150) NOT NULL,
  `org_unit_id`  INT          DEFAULT NULL,
  `coach_name`   VARCHAR(150) DEFAULT NULL,
  `manager_name` VARCHAR(150) DEFAULT NULL,
  `logo_id`      INT          DEFAULT NULL,
  `group_id`     INT          DEFAULT NULL,
  `username`     VARCHAR(50)  DEFAULT NULL,
  `approved`     TINYINT      DEFAULT 0,
  `created_at`   DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_team_org` (`org_unit_id`),
  KEY `fk_team_logo` (`logo_id`),
  KEY `fk_team_group` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- بازیکنان -----
CREATE TABLE `players` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `first_name`      VARCHAR(100) DEFAULT NULL,
  `last_name`       VARCHAR(100) DEFAULT NULL,
  `personnel_number`VARCHAR(50)  DEFAULT NULL,
  `org_unit_id`     INT          DEFAULT NULL,
  `position`        ENUM('player','goalkeeper') DEFAULT 'player',
  `photo`           VARCHAR(255) DEFAULT NULL,
  `photo_jersey`    VARCHAR(255) DEFAULT NULL,
  `insurance_photo` VARCHAR(255) DEFAULT NULL,
  `jersey_number`   INT          DEFAULT NULL,
  `team_id`         INT          DEFAULT NULL,
  `status`          ENUM('pending','approved','rejected') DEFAULT 'pending',
  `username`        VARCHAR(50)  DEFAULT NULL,
  `created_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_player_org` (`org_unit_id`),
  KEY `fk_player_team` (`team_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- نقل و انتقالات (درخواست تیم به بازیکن) -----
CREATE TABLE `transfers` (
  `id`             INT      NOT NULL AUTO_INCREMENT,
  `team_id`        INT      NOT NULL,
  `player_id`      INT      NOT NULL,
  `jersey_number`  INT      DEFAULT NULL,
  `status`         ENUM('pending','accepted','rejected','cancelled') DEFAULT 'pending',
  `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_tr_team` (`team_id`),
  KEY `fk_tr_player` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- مسابقات -----
CREATE TABLE `matches` (
  `id`               INT      NOT NULL AUTO_INCREMENT,
  `stage`            ENUM('group','quarterfinal','semifinal','thirdplace','final') NOT NULL DEFAULT 'group',
  `group_id`         INT      DEFAULT NULL,
  `week`             INT      DEFAULT NULL,
  `team1_id`         INT      DEFAULT NULL,
  `team2_id`         INT      DEFAULT NULL,
  `team1_color`      VARCHAR(30) DEFAULT '#ffffff',
  `team2_color`      VARCHAR(30) DEFAULT '#1e88e5',
  `match_date`       DATE     DEFAULT NULL,
  `match_time`       TIME     DEFAULT NULL,
  `day_of_week`      VARCHAR(20) DEFAULT NULL,
  `venue`            VARCHAR(150) DEFAULT NULL,
  `status`           ENUM('scheduled','played') DEFAULT 'scheduled',
  `team1_score`      INT      DEFAULT 0,
  `team2_score`      INT      DEFAULT 0,
  `forfeit`          TINYINT  DEFAULT 0,
  `forfeit_team`     INT      DEFAULT NULL,
  `next_match_id`    INT      DEFAULT NULL,
  `next_slot`        TINYINT  DEFAULT NULL,
  `next_loser_id`    INT      DEFAULT NULL,
  `next_loser_slot`  TINYINT  DEFAULT NULL,
  `created_at`       DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_m_group` (`group_id`),
  KEY `fk_m_t1` (`team1_id`),
  KEY `fk_m_t2` (`team2_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----- رویدادهای بازی (گل، کارت) -----
CREATE TABLE `match_events` (
  `id`         INT      NOT NULL AUTO_INCREMENT,
  `match_id`   INT      NOT NULL,
  `team_id`    INT      DEFAULT NULL,
  `player_id`  INT      DEFAULT NULL,
  `event_type` ENUM('goal','yellow','red') NOT NULL,
  `minute`     INT      DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_ev_match` (`match_id`),
  KEY `fk_ev_team` (`team_id`),
  KEY `fk_ev_player` (`player_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  داده‌های اولیه
-- ============================================================

INSERT INTO `settings` (`id`,`year`,`title`,`org_name`)
VALUES (1,'1403','جام کارگری فوتسال گهرزمین','شرکت معدنی و صنعتی گهرزمین');

-- کاربر مدیر پیش‌فرض: نام‌کاربری admin / رمز GZadmin1403
-- (رمز در ستون plain_pass ذخیره شده و در پنل قابل مشاهده است)
INSERT INTO `users` (`role`,`username`,`password`,`plain_pass`)
VALUES ('admin','admin','$2y$10$invalidplaceholderhash','GZadmin1403');

-- چند واحد سازمانی نمونه (ادمین می‌تواند حذف/ویرایش کند)
INSERT INTO `org_units` (`name`) VALUES
('واحد معدن'),('واحد فرآوری'),('واحد پشتیبانی'),('واحد مالی'),('واحد بهداشت و ایمنی');

-- لوگوهای پیش‌فرض (فایل‌ها در assets/team-logos قرار دارند)
INSERT INTO `logos` (`name`,`filename`) VALUES
('نشان ۱','logo01.svg'),('نشان ۲','logo02.svg'),('نشان ۳','logo03.svg'),
('نشان ۴','logo04.svg'),('نشان ۵','logo05.svg'),('نشان ۶','logo06.svg'),
('نشان ۷','logo07.svg'),('نشان ۸','logo08.svg');
