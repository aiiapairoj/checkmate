<?php
/**
 * File: modules/users/index.php
 * RBAC: admin only
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$page_title  = 'ผู้ใช้ระบบ';
$active_menu = 'users';

$q = input('q', '');
$where = []; $params = [];
if ($q !== '') {
    $where[] = "(u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$users = Database::fetchAll("
    SELECT u.*, t.name AS team_name, t.color AS team_color, t.code AS team_code
    FROM users u
    LEFT JOIN teams t ON t.id = u.team_id
    {$whereSql}
    ORDER BY u.role, u.id DESC
", $params);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">ผู้ใช้ระบบ</h1>
    <p class="text-sm text-muted-c"><?= count($users) ?> คน</p>
  </div>
  <div class="flex gap-2">
    <form method="get" class="flex gap-1">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหา..."
             class="input text-sm py-2" style="min-width: 180px;">
      <button class="btn-ghost text-sm">ค้นหา</button>
    </form>
    <a href="<?= url('modules/users/create.php') ?>" class="btn-primary text-sm flex items-center gap-1">
      <i data-lucide="user-plus" class="w-4 h-4"></i> เพิ่มผู้ใช้
    </a>
  </div>
</div>

<div class="glass-card overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="border-b border-c text-left text-xs text-muted-c">
        <th class="p-3">ผู้ใช้</th>
        <th class="p-3 hidden md:table-cell">อีเมล</th>
        <th class="p-3">บทบาท</th>
        <th class="p-3 hidden lg:table-cell">ทีม</th>
        <th class="p-3 hidden md:table-cell">สถานะ</th>
        <th class="p-3 hidden lg:table-cell">ใช้งานล่าสุด</th>
        <th class="p-3 text-right"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr class="border-b border-c hover:bg-surface">
          <td class="p-3">
            <div class="flex items-center gap-2">
              <div class="w-9 h-9 rounded-lg flex items-center justify-center text-sm font-bold text-white"
                   style="background: var(--gradient-primary);">
                <?= e(mb_substr($u['full_name'], 0, 1, 'UTF-8')) ?>
              </div>
              <div class="min-w-0">
                <div class="font-medium truncate"><?= e($u['full_name']) ?></div>
                <div class="text-[11px] text-muted-c">@<?= e($u['username']) ?></div>
              </div>
            </div>
          </td>
          <td class="p-3 hidden md:table-cell text-xs"><?= e($u['email'] ?: '-') ?></td>
          <td class="p-3"><?= role_badge($u['role']) ?></td>
          <td class="p-3 hidden lg:table-cell">
            <?php if ($u['team_code']): ?>
              <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                    style="background: <?= e($u['team_color']) ?>22; color: <?= e($u['team_color']) ?>;">
                <?= e($u['team_code']) ?>
              </span>
            <?php else: ?>
              <span class="text-muted-c text-xs">-</span>
            <?php endif; ?>
          </td>
          <td class="p-3 hidden md:table-cell">
            <?php if ($u['status']): ?>
              <span class="text-[10px] px-2 py-0.5 rounded-full pill-done">ใช้งาน</span>
            <?php else: ?>
              <span class="text-[10px] px-2 py-0.5 rounded-full pill-warn">ปิด</span>
            <?php endif; ?>
          </td>
          <td class="p-3 hidden lg:table-cell text-[11px] text-muted-c">
            <?= e($u['last_login_at'] ? thaiDate($u['last_login_at'], 'datetime') : 'ยังไม่เคย') ?>
          </td>
          <td class="p-3 text-right">
            <a href="<?= url('modules/users/edit.php?id=' . (int)$u['id']) ?>"
               class="inline-flex w-8 h-8 rounded-lg items-center justify-center hover:bg-surface">
              <i data-lucide="edit-2" class="w-4 h-4"></i>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
