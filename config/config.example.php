<?php
/**
 * File: config/config.example.php
 * Purpose: Template สำหรับ config/config.php — ก๊อปไฟล์นี้เป็น config.php แล้วใส่ค่าจริง
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 *
 * Setup:
 *   1) copy config/config.example.php  →  config/config.php
 *   2) generate APP_SECRET / CSRF_KEY ใหม่ (ดูคำสั่งด้านล่าง)
 *   3) ตั้ง APP_ENV เป็น 'production' บน server จริง
 *   4) อย่า commit config/config.php (อยู่ใน .gitignore แล้ว)
 *
 * Generate secret keys (PHP CLI):
 *   php -r "echo bin2hex(random_bytes(32));"
 *   หรือ:
 *   openssl rand -hex 32
 */

// ============================================================
// ENVIRONMENT
// ============================================================
define('APP_ENV', 'development');   // development | production
define('APP_DEBUG', APP_ENV === 'development');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// ============================================================
// SITE
// ============================================================
define('SITE_NAME',     'CheckMate');
define('SITE_TAGLINE',  'โปรแกรมเช็คลิสต์งานอีเวนต์');
define('SITE_VERSION',  '1.0.0');
define('SITE_AUTHOR',   'AI Pairoj (BUGpairoj Group)');

// ============================================================
// PATHS / URL
// ============================================================
define('BASE_PATH', dirname(__DIR__));
define('CONFIG_PATH', BASE_PATH . '/config');
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('LOG_PATH', BASE_PATH . '/logs');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

$basePath = '';
if (preg_match('#(.*?/checkmate)(/|$)#', $scriptDir, $m)) {
    $basePath = $m[1];
}
define('BASE_URL', $protocol . '://' . $host . $basePath);
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOAD_URL', BASE_URL . '/uploads');

// ============================================================
// TIMEZONE / LOCALE
// ============================================================
date_default_timezone_set('Asia/Bangkok');
setlocale(LC_TIME, 'th_TH.UTF-8', 'th_TH', 'thai');

// ============================================================
// SESSION HARDENING
// ============================================================
define('SESSION_NAME', 'CHECKMATE_SID');
define('SESSION_LIFETIME', 7200);   // 2 ชั่วโมง

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', $protocol === 'https' ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $protocol === 'https',
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ============================================================
// SECURITY  —  REPLACE WITH RANDOM 32+ BYTE VALUES
// ============================================================
// generate ด้วย: php -r "echo bin2hex(random_bytes(32));"
define('APP_SECRET',  'REPLACE_WITH_RANDOM_64_HEX_CHARS');
define('CSRF_KEY',    'REPLACE_WITH_DIFFERENT_RANDOM_64_HEX_CHARS');

// Password policy
define('PWD_MIN_LENGTH', 8);
define('PWD_REQUIRE_MIXED', false);

// Rate limit สำหรับ login
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// ============================================================
// UPLOAD POLICY
// ============================================================
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);   // 5 MB
define('UPLOAD_ALLOWED_EXT',  ['jpg','jpeg','png','gif','webp','pdf','xlsx','xls','csv','docx']);
define('UPLOAD_ALLOWED_MIME', [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-excel',
    'text/csv',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]);

// ============================================================
// PAGINATION
// ============================================================
define('ITEMS_PER_PAGE', 20);

// ============================================================
// LINE / EMAIL / NOTIFICATION
// ============================================================
define('LINE_API_BASE', 'https://api.line.me/v2');
define('LINE_REMINDER_DAYS_BEFORE', 3);

// ============================================================
// THEME / UI
// ============================================================
define('THEME_DEFAULT', 'light');
define('THEME_DEFAULT_VIEW', 'cards');

// ============================================================
// AUTOLOAD HELPERS
// ============================================================
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/csrf.php';
require_once CONFIG_PATH   . '/database.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/rbac.php';
