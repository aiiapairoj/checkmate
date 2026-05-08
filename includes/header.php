<?php
/**
 * File: includes/header.php
 * Purpose: HTML head + topbar (mobile + desktop)
 * Usage: include หลัง require_login() พร้อม set $page_title และ $active_menu
 */

if (!defined('BASE_URL')) { http_response_code(403); exit; }

$page_title  = $page_title  ?? SITE_NAME;
$active_menu = $active_menu ?? 'dashboard';
$user        = current_user();
$flashes     = flash_get();

// นับ notification ที่ยังไม่อ่าน
$unread_count = 0;
if ($user) {
    $unread_count = (int) Database::fetchValue(
        "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
        [$user['id']]
    );
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#FF6B35">
<?= csrf_meta() ?>
<title><?= e($page_title) ?> • <?= e(SITE_NAME) ?></title>

<!-- ============ PWA / Add-to-Home-Screen ============ -->
<link rel="manifest" href="<?= url('manifest.json') ?>">
<link rel="icon" type="image/svg+xml" href="<?= asset('img/icon-512.svg') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.svg') ?>">

<!-- iOS: ซ่อน address bar เมื่อเพิ่มไปที่หน้าจอหลัก (Home Screen) -->
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(SITE_NAME) ?>">

<!-- Font Prompt -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: ['class', '[data-theme="dark"]'],
    theme: { extend: {
      fontFamily: { sans: ['Prompt', 'system-ui', 'sans-serif'] },
      colors: {
        primary: { DEFAULT: '#FF6B35', dark: '#E85A24', light: '#FF8B5E' },
        accent:  { DEFAULT: '#F7931E', warm: '#FFD23F' },
      },
    }}
  }
</script>

<!-- Lucide icons -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

<!-- App CSS -->
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>

<body class="text-primary-c">

<!-- ============ TOP BAR ============ -->
<header class="sticky top-0 z-40 glass-strong border-b border-c">
  <div class="max-w-screen-xl mx-auto px-3 lg:px-6 py-2.5 flex items-center justify-between gap-2">

    <!-- LEFT: hamburger + brand -->
    <div class="flex items-center gap-2 min-w-0">
      <button id="sidebarToggle"
              class="lg:hidden w-9 h-9 rounded-xl glass-card flex items-center justify-center"
              aria-label="เมนู">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>

      <a href="<?= url('dashboard.php') ?>" class="flex items-center gap-2 min-w-0">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background: var(--gradient-primary); box-shadow: 0 4px 14px rgba(255,107,53,.4);">
          <i data-lucide="list-checks" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0">
          <div class="text-[10px] text-muted-c leading-tight"><?= e(SITE_TAGLINE) ?></div>
          <div class="text-sm font-bold leading-tight truncate"><?= e(SITE_NAME) ?></div>
        </div>
      </a>
    </div>

    <!-- RIGHT: theme + bell + avatar -->
    <div class="flex items-center gap-1.5">
      <!-- Notification -->
      <a href="<?= url('modules/notifications/index.php') ?>"
         class="relative w-9 h-9 rounded-xl glass-card flex items-center justify-center"
         aria-label="แจ้งเตือน">
        <i data-lucide="bell" class="w-4 h-4"></i>
        <?php if ($unread_count > 0): ?>
          <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold flex items-center justify-center"
                style="background: var(--gradient-primary); color:white; box-shadow: 0 2px 8px rgba(255,107,53,.5);">
            <?= $unread_count > 99 ? '99+' : $unread_count ?>
          </span>
        <?php endif; ?>
      </a>

      <!-- Theme toggle -->
      <button data-theme-toggle
              class="w-9 h-9 rounded-xl glass-card flex items-center justify-center"
              aria-label="สลับธีม">
        <i data-lucide="moon" class="w-4 h-4 dark-show"></i>
        <i data-lucide="sun"  class="w-4 h-4 light-show hidden"></i>
      </button>

      <!-- Fullscreen toggle -->
      <button data-fullscreen-toggle
              class="w-9 h-9 rounded-xl glass-card flex items-center justify-center"
              aria-label="เต็มจอ" title="เต็มจอ (F11)">
        <i data-lucide="maximize" class="w-4 h-4 fs-enter"></i>
        <i data-lucide="minimize" class="w-4 h-4 fs-exit hidden"></i>
      </button>

      <!-- User menu -->
      <div class="relative">
        <button id="userMenuBtn"
                class="flex items-center gap-1.5 px-1.5 py-1 rounded-xl glass-card"
                aria-label="เมนูผู้ใช้">
          <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold text-white"
               style="background: var(--gradient-primary);">
            <?= e(mb_substr($user['full_name'] ?? '?', 0, 1, 'UTF-8')) ?>
          </div>
          <i data-lucide="chevron-down" class="w-3.5 h-3.5 hidden sm:block"></i>
        </button>

        <div id="userMenu"
             class="absolute right-0 mt-2 w-56 glass-strong rounded-xl border border-c shadow-lg p-2 hidden z-50">
          <div class="px-3 py-2 border-b border-c">
            <div class="text-sm font-semibold truncate"><?= e($user['full_name']) ?></div>
            <div class="text-[11px] text-muted-c truncate">@<?= e($user['username']) ?></div>
            <div class="mt-1.5"><?= role_badge($user['role']) ?></div>
          </div>
          <a href="<?= url('modules/users/profile.php') ?>"
             class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm hover:bg-surface mt-1">
            <i data-lucide="user-circle" class="w-4 h-4"></i> โปรไฟล์ของฉัน
          </a>
          <a href="<?= url('modules/users/change_password.php') ?>"
             class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm hover:bg-surface">
            <i data-lucide="key" class="w-4 h-4"></i> เปลี่ยนรหัสผ่าน
          </a>
          <hr class="my-1 border-c">
          <a href="<?= url('logout.php') ?>"
             class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm hover:bg-surface" style="color: var(--danger);">
            <i data-lucide="log-out" class="w-4 h-4"></i> ออกจากระบบ
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- ============ MAIN LAYOUT ============ -->
<div class="max-w-screen-xl mx-auto lg:flex">

  <?php include INCLUDES_PATH . '/sidebar.php'; ?>

  <main class="flex-1 px-3 lg:px-6 py-4 pb-24 lg:pb-8 min-w-0">

    <!-- Flash messages -->
    <?php foreach ($flashes as $flash): ?>
      <div class="flash flash-<?= e($flash['type']) ?>" data-auto-hide>
        <i data-lucide="<?= match($flash['type']) {
            'success' => 'check-circle-2',
            'error'   => 'alert-circle',
            'warning' => 'alert-triangle',
            default   => 'info',
        } ?>" class="w-4 h-4 flex-shrink-0"></i>
        <span class="flex-1"><?= e($flash['message']) ?></span>
      </div>
    <?php endforeach; ?>
