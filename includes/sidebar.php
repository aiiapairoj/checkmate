<?php
/**
 * File: includes/sidebar.php
 * Purpose: เมนูซ้าย (desktop) + drawer (mobile)
 * Variables: $active_menu (set จากหน้าที่ include)
 */

if (!defined('BASE_URL')) { http_response_code(403); exit; }
$active_menu = $active_menu ?? 'dashboard';

$menu = [
    ['key'=>'dashboard',     'label'=>'แดชบอร์ด',          'icon'=>'layout-dashboard', 'url'=>url('dashboard.php'),                       'roles'=>['admin','manager','user']],
    ['key'=>'projects',      'label'=>'โครงการ',           'icon'=>'folder-kanban',    'url'=>url('modules/projects/index.php'),          'roles'=>['admin','manager','user']],
    ['key'=>'my-tasks',      'label'=>'งานของฉัน',          'icon'=>'check-square',     'url'=>url('modules/items/my_tasks.php'),          'roles'=>['admin','manager','user']],
    ['key'=>'reports',       'label'=>'รายงาน',            'icon'=>'bar-chart-3',      'url'=>url('modules/reports/index.php'),           'roles'=>['admin','manager']],
    ['key'=>'teams',         'label'=>'ทีม / หน่วยงาน',     'icon'=>'users',            'url'=>url('modules/teams/index.php'),             'roles'=>['admin']],
    ['key'=>'users',         'label'=>'ผู้ใช้ระบบ',         'icon'=>'user-cog',         'url'=>url('modules/users/index.php'),             'roles'=>['admin']],
    ['key'=>'audit',         'label'=>'บันทึกการใช้งาน',    'icon'=>'shield-check',     'url'=>url('modules/users/audit.php'),             'roles'=>['admin']],
    ['key'=>'settings',      'label'=>'ตั้งค่าระบบ',        'icon'=>'settings-2',       'url'=>url('modules/settings/index.php'),          'roles'=>['admin']],
];
?>

<!-- Desktop sidebar -->
<aside class="hidden lg:block lg:w-64 lg:shrink-0">
  <div class="sidebar sticky top-[57px] h-[calc(100vh-57px)] p-4 overflow-y-auto">
    <nav class="space-y-1">
      <?php foreach ($menu as $m):
        if (!has_role($m['roles'])) continue; ?>
        <a href="<?= e($m['url']) ?>"
           class="sidebar-link <?= $active_menu === $m['key'] ? 'active' : '' ?>">
          <i data-lucide="<?= e($m['icon']) ?>" class="w-4 h-4 flex-shrink-0"></i>
          <span><?= e($m['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="mt-6 pt-4 border-t border-c text-center">
      <div class="text-[10px] text-muted-c">เวอร์ชัน <?= e(SITE_VERSION) ?></div>
      <div class="text-[10px] text-muted-c mt-0.5">© BUGpairoj Group</div>
    </div>
  </div>
</aside>

<!-- ============ MOBILE SIDEBAR DRAWER ============ -->
<!-- เปิดด้วยปุ่ม hamburger (#sidebarToggle ใน header.php) -->
<div id="mobileSidebarOverlay" class="lg:hidden fixed inset-0 z-50 hidden">
  <!-- backdrop -->
  <div class="absolute inset-0 bg-black/50 transition-opacity" data-close-sidebar></div>

  <!-- drawer (slide-in from left) -->
  <aside class="absolute left-0 top-0 bottom-0 w-72 max-w-[85vw] glass-strong border-r border-c
                shadow-2xl overflow-y-auto transition-transform -translate-x-full"
         id="mobileSidebarPanel"
         style="padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom);">

    <!-- Header -->
    <div class="flex items-center justify-between p-4 border-b border-c">
      <div class="flex items-center gap-2 min-w-0">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background: var(--gradient-primary); box-shadow: 0 4px 14px rgba(255,107,53,.4);">
          <i data-lucide="list-checks" class="w-5 h-5 text-white"></i>
        </div>
        <div class="min-w-0">
          <div class="text-sm font-bold leading-tight truncate"><?= e(SITE_NAME) ?></div>
          <div class="text-[10px] text-muted-c truncate"><?= e(SITE_TAGLINE) ?></div>
        </div>
      </div>
      <button class="w-9 h-9 rounded-xl glass-card flex items-center justify-center"
              data-close-sidebar aria-label="ปิด">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <!-- User card -->
    <?php if ($user = current_user()): ?>
      <div class="p-3 m-3 rounded-xl glass-card flex items-center gap-3">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center text-sm font-bold text-white flex-shrink-0"
             style="background: var(--gradient-primary);">
          <?= e(mb_substr($user['full_name'], 0, 1, 'UTF-8')) ?>
        </div>
        <div class="flex-1 min-w-0">
          <div class="text-sm font-semibold truncate"><?= e($user['full_name']) ?></div>
          <div class="text-[10px] text-muted-c truncate">@<?= e($user['username']) ?></div>
        </div>
        <?= role_badge($user['role']) ?>
      </div>
    <?php endif; ?>

    <!-- Menu -->
    <nav class="p-3 space-y-1">
      <?php foreach ($menu as $m):
        if (!has_role($m['roles'])) continue; ?>
        <a href="<?= e($m['url']) ?>"
           class="sidebar-link <?= $active_menu === $m['key'] ? 'active' : '' ?>">
          <i data-lucide="<?= e($m['icon']) ?>" class="w-4 h-4 flex-shrink-0"></i>
          <span><?= e($m['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- Profile / Logout -->
    <div class="p-3 mt-2 pt-3 border-t border-c space-y-1">
      <a href="<?= url('modules/users/profile.php') ?>" class="sidebar-link">
        <i data-lucide="user-circle" class="w-4 h-4"></i> <span>โปรไฟล์ของฉัน</span>
      </a>
      <a href="<?= url('modules/users/change_password.php') ?>" class="sidebar-link">
        <i data-lucide="key" class="w-4 h-4"></i> <span>เปลี่ยนรหัสผ่าน</span>
      </a>
      <a href="<?= url('logout.php') ?>" class="sidebar-link" style="color: var(--danger);">
        <i data-lucide="log-out" class="w-4 h-4"></i> <span>ออกจากระบบ</span>
      </a>
    </div>

    <div class="px-4 py-3 text-center text-[10px] text-muted-c">
      เวอร์ชัน <?= e(SITE_VERSION) ?> • © BUGpairoj Group
    </div>
  </aside>
</div>

<!-- Mobile bottom navigation (5 main items) -->
<nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bottom-nav-blur">
  <div class="grid grid-cols-5 max-w-screen-md mx-auto">
    <?php
    $mobile_menu = [
        ['key'=>'dashboard',  'label'=>'หลัก',     'icon'=>'home',           'url'=>url('dashboard.php')],
        ['key'=>'projects',   'label'=>'โครงการ',  'icon'=>'folder-kanban',  'url'=>url('modules/projects/index.php')],
        ['key'=>'my-tasks',   'label'=>'งานฉัน',   'icon'=>'check-square',   'url'=>url('modules/items/my_tasks.php')],
        ['key'=>'reports',    'label'=>'รายงาน',   'icon'=>'bar-chart-3',    'url'=>url('modules/reports/index.php')],
        ['key'=>'menu',       'label'=>'เพิ่ม',    'icon'=>'menu',           'url'=>'#more',  'is_more'=>true],
    ];
    foreach ($mobile_menu as $m): ?>
      <a href="<?= e($m['url']) ?>"
         class="flex flex-col items-center justify-center py-2.5 gap-0.5 <?= ($active_menu === $m['key']) ? 'text-primary-c' : 'text-muted-c' ?>"
         <?= !empty($m['is_more']) ? 'id="mobileMoreBtn"' : '' ?>>
        <div class="<?= $active_menu === $m['key'] ? 'p-1.5 rounded-lg' : '' ?>"
             <?= $active_menu === $m['key'] ? 'style="background: var(--gradient-primary); box-shadow: 0 4px 12px rgba(255,107,53,.4);"' : '' ?>>
          <i data-lucide="<?= e($m['icon']) ?>" class="w-4 h-4 <?= $active_menu === $m['key'] ? 'text-white' : '' ?>"></i>
        </div>
        <span class="text-[10px] font-medium"><?= e($m['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</nav>

<!-- Mobile "More" sheet -->
<div id="mobileMoreSheet" class="lg:hidden fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/40" data-close-sheet></div>
  <div class="absolute bottom-0 left-0 right-0 glass-strong rounded-t-2xl p-4 max-h-[70vh] overflow-y-auto"
       style="padding-bottom: calc(1rem + env(safe-area-inset-bottom));">
    <div class="w-12 h-1 rounded-full mx-auto mb-3" style="background: var(--border-strong);"></div>
    <div class="text-sm font-bold mb-3">เมนูเพิ่มเติม</div>
    <div class="grid grid-cols-3 gap-3">
      <?php foreach ($menu as $m):
        if (!has_role($m['roles'])) continue;
        if (in_array($m['key'], ['dashboard','projects','my-tasks','reports'], true)) continue; ?>
        <a href="<?= e($m['url']) ?>"
           class="glass-card p-3 flex flex-col items-center gap-1.5 text-center">
          <div class="w-10 h-10 rounded-xl flex items-center justify-center"
               style="background: linear-gradient(135deg, rgba(255,107,53,.12), rgba(247,147,30,.12));">
            <i data-lucide="<?= e($m['icon']) ?>" class="w-5 h-5" style="color: var(--primary);"></i>
          </div>
          <div class="text-[11px] font-medium leading-tight"><?= e($m['label']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
(function(){
  // ============ Mobile sidebar drawer ============
  const overlay = document.getElementById('mobileSidebarOverlay');
  const panel   = document.getElementById('mobileSidebarPanel');
  const hamb    = document.getElementById('sidebarToggle');

  function openSidebar() {
    overlay.classList.remove('hidden');
    // เปิดด้วย transition (slide จากซ้าย)
    requestAnimationFrame(() => {
      panel.classList.remove('-translate-x-full');
    });
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    panel.classList.add('-translate-x-full');
    setTimeout(() => {
      overlay.classList.add('hidden');
      document.body.style.overflow = '';
    }, 300);
  }

  hamb?.addEventListener('click', (e) => {
    e.preventDefault();
    openSidebar();
  });

  document.querySelectorAll('[data-close-sidebar]').forEach(el => {
    el.addEventListener('click', closeSidebar);
  });

  // ปิดด้วย ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !overlay.classList.contains('hidden')) closeSidebar();
  });

  // ============ Mobile "More" sheet (bottom nav) ============
  const sheet = document.getElementById('mobileMoreSheet');
  const moreBtn = document.getElementById('mobileMoreBtn');
  if (moreBtn) {
    moreBtn.addEventListener('click', (e) => {
      e.preventDefault();
      sheet.classList.remove('hidden');
    });
  }
  document.querySelectorAll('[data-close-sheet]').forEach(el => {
    el.addEventListener('click', () => sheet?.classList.add('hidden'));
  });

  // ============ User menu dropdown ============
  const userBtn = document.getElementById('userMenuBtn');
  const userMenu = document.getElementById('userMenu');
  if (userBtn && userMenu) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userMenu.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
      if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
        userMenu.classList.add('hidden');
      }
    });
  }
})();
</script>
