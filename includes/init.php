<?php
/**
 * بارگذاری همه وابستگی‌های مشترک
 * صفحات ریشه:   require '../includes/init.php'  → نه، ریشه: require 'includes/init.php'
 * صفحات زیرپوشه: require '../includes/init.php'
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/jalali.php';
require_once __DIR__ . '/jalali_input.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/image.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/components.php';
require_once __DIR__ . '/layout.php';
