<?php
/**
 * File: login.php
 * Purpose: หน้า Login — Glassmorphism Orange + mobile-first
 */
require_once __DIR__ . '/config/config.php';

// ถ้า login อยู่แล้ว ส่งไป dashboard
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$next  = $_GET['next'] ?? 'dashboard.php';

// POST handler
if (is_post()) {
    csrf_require();
    $username = input('username');
    $password = $_POST['password'] ?? '';

    $result = attempt_login($username, $password);

    if ($result['ok']) {
        flash_set('success', 'ยินดีต้อนรับ ' . $result['user']['full_name']);
        // กัน open redirect
        if (!preg_match('#^[a-zA-Z0-9/_\-\.]+\.php(\?.*)?$#', $next)) {
            $next = 'dashboard.php';
        }
        redirect($next);
    } else {
        $error = $result['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#FF6B35">
<title>เข้าสู่ระบบ • <?= e(SITE_NAME) ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">

<style>
  .login-bg {
    position: fixed; inset: 0; z-index: -1; overflow: hidden;
  }
  .blob {
    position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.55;
    animation: float 18s ease-in-out infinite;
  }
  .blob-1 { width: 380px; height: 380px; top: -80px; left: -100px;
            background: radial-gradient(circle, #FF6B35, transparent 70%); }
  .blob-2 { width: 320px; height: 320px; bottom: -60px; right: -80px;
            background: radial-gradient(circle, #F7931E, transparent 70%); animation-delay: -6s; }
  .blob-3 { width: 260px; height: 260px; top: 40%; right: 30%;
            background: radial-gradient(circle, #FFD23F, transparent 70%); animation-delay: -12s; }
  @keyframes float {
    0%, 100% { transform: translate(0, 0) scale(1); }
    33%      { transform: translate(40px, -30px) scale(1.1); }
    66%      { transform: translate(-30px, 40px) scale(0.95); }
  }
</style>
</head>
<body>

<!-- Animated background -->
<div class="login-bg">
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>
</div>

<!-- Theme toggle (top-right) -->
<button data-theme-toggle
        class="fixed top-4 right-4 w-10 h-10 rounded-xl glass-card flex items-center justify-center z-10">
  <i data-lucide="moon" class="w-4 h-4 dark-show"></i>
  <i data-lucide="sun"  class="w-4 h-4 light-show hidden"></i>
</button>

<div class="min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-md">

    <!-- Brand -->
    <div class="text-center mb-6">
      <div class="inline-flex w-16 h-16 rounded-2xl items-center justify-center mb-3"
           style="background: var(--gradient-primary); box-shadow: 0 12px 32px rgba(255,107,53,.45);">
        <i data-lucide="list-checks" class="w-8 h-8 text-white"></i>
      </div>
      <h1 class="text-2xl font-extrabold mb-1"><?= e(SITE_NAME) ?></h1>
      <p class="text-sm text-muted-c"><?= e(SITE_TAGLINE) ?></p>
    </div>

    <!-- Login card -->
    <div class="glass-strong rounded-2xl p-6 sm:p-7 border border-c shadow-xl">
      <div class="mb-5">
        <h2 class="text-lg font-bold">เข้าสู่ระบบ</h2>
        <p class="text-xs text-muted-c mt-0.5">กรุณากรอกชื่อผู้ใช้และรหัสผ่านของคุณ</p>
      </div>

      <?php if ($error): ?>
        <div class="flash flash-error mb-4">
          <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off" novalidate>
        <?= csrf_field() ?>

        <div class="mb-4">
          <label class="field-label" for="username">ชื่อผู้ใช้ หรือ อีเมล</label>
          <div class="relative">
            <i data-lucide="user" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-c"></i>
            <input type="text" id="username" name="username" class="input pl-10"
                   placeholder="admin" required autofocus
                   value="<?= e($_POST['username'] ?? '') ?>">
          </div>
        </div>

        <div class="mb-5">
          <label class="field-label flex items-center justify-between" for="password">
            <span>รหัสผ่าน</span>
            <a href="#" class="text-[11px] font-medium" style="color: var(--primary);">ลืมรหัสผ่าน?</a>
          </label>
          <div class="relative">
            <i data-lucide="lock" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted-c"></i>
            <input type="password" id="password" name="password" class="input pl-10 pr-10"
                   placeholder="••••••••" required>
            <button type="button" id="togglePwd"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-c"
                    aria-label="แสดงรหัสผ่าน">
              <i data-lucide="eye" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-primary w-full flex items-center justify-center gap-2">
          <span>เข้าสู่ระบบ</span>
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
      </form>

      <!-- Demo info -->
      <div class="mt-5 pt-4 border-t border-c">
        <div class="text-[11px] text-muted-c text-center">
          <span class="font-semibold">บัญชีทดสอบ:</span>
          <code class="px-1.5 py-0.5 rounded bg-surface">admin</code> /
          <code class="px-1.5 py-0.5 rounded bg-surface">admin1234</code>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="text-center mt-5 text-[11px] text-muted-c">
      © <?= date('Y') ?> BUGpairoj Group • พัฒนาโดย AI Pairoj
    </div>
  </div>
</div>

<script>
  // Toggle password visibility
  document.getElementById('togglePwd')?.addEventListener('click', () => {
    const pwd = document.getElementById('password');
    const icon = document.querySelector('#togglePwd i');
    if (pwd.type === 'password') {
      pwd.type = 'text';
      icon.setAttribute('data-lucide', 'eye-off');
    } else {
      pwd.type = 'password';
      icon.setAttribute('data-lucide', 'eye');
    }
    lucide.createIcons();
  });
</script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
