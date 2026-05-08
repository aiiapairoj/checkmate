<?php
/**
 * File: modules/users/audit.php
 * Purpose: ดู audit log
 * RBAC: admin
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$page_title  = 'บันทึกการใช้งาน';
$active_menu = 'audit';

$page = max(1, input_int('page', 1));
$module = input('module', '');
$user_q = input('user_q', '');

$where = []; $params = [];
if ($module !== '') { $where[] = 'a.module = ?'; $params[] = $module; }
if ($user_q !== '') { $where[] = '(u.username LIKE ? OR u.full_name LIKE ?)';
                       array_push($params, "%{$user_q}%", "%{$user_q}%"); }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) Database::fetchValue(
    "SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id {$whereSql}", $params
);
$pg = paginate($total, 30, $page);

$logs = Database::fetchAll("
    SELECT a.*, u.username, u.full_name
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.user_id
    {$whereSql}
    ORDER BY a.id DESC
    LIMIT {$pg['per_page']} OFFSET {$pg['offset']}
", $params);

$modules = ['' => 'ทุก module', 'auth'=>'auth', 'projects'=>'projects', 'items'=>'items',
            'users'=>'users', 'teams'=>'teams', 'settings'=>'settings', 'categories'=>'categories'];

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4">
  <h1 class="text-xl lg:text-2xl font-bold">บันทึกการใช้งาน (Audit Log)</h1>
  <p class="text-sm text-muted-c">รวม <?= number_format($total) ?> รายการ</p>
</div>

<form method="get" class="glass-card p-3 mb-4 flex flex-col sm:flex-row gap-2">
  <input type="text" name="user_q" value="<?= e($user_q) ?>" placeholder="ค้นหา user..." class="input text-sm flex-1">
  <select name="module" class="input text-sm" style="min-width: 160px;">
    <?php foreach ($modules as $k=>$lb): ?>
      <option value="<?= $k ?>" <?= $module===$k?'selected':'' ?>><?= e($lb) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn-primary text-sm">ค้นหา</button>
</form>

<div class="glass-card overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="border-b border-c text-left text-xs text-muted-c">
        <th class="p-3">เวลา</th>
        <th class="p-3">ผู้ใช้</th>
        <th class="p-3">Action</th>
        <th class="p-3 hidden md:table-cell">Module</th>
        <th class="p-3 hidden lg:table-cell">Target</th>
        <th class="p-3 hidden md:table-cell">IP</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
        <tr class="border-b border-c hover:bg-surface">
          <td class="p-3 text-[11px]"><?= e(thaiDate($log['created_at'], 'datetime')) ?></td>
          <td class="p-3 text-xs">
            <?= e($log['full_name'] ?? '-') ?>
            <span class="text-muted-c">(@<?= e($log['username'] ?? 'system') ?>)</span>
          </td>
          <td class="p-3 text-xs"><span class="font-mono"><?= e($log['action']) ?></span></td>
          <td class="p-3 hidden md:table-cell text-xs"><?= e($log['module'] ?? '-') ?></td>
          <td class="p-3 hidden lg:table-cell text-xs">#<?= (int)$log['target_id'] ?: '-' ?></td>
          <td class="p-3 hidden md:table-cell text-[11px] font-mono"><?= e($log['ip']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?>
        <tr><td colspan="6" class="text-center py-10 text-muted-c">ไม่พบรายการ</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($pg['total_pages'] > 1): ?>
  <div class="flex items-center justify-center gap-2 mt-4">
    <?php $base = $_SERVER['PHP_SELF'] . '?' . http_build_query(['module'=>$module,'user_q'=>$user_q]); ?>
    <?php if ($pg['has_prev']): ?>
      <a href="<?= e($base . '&page=' . ($pg['current']-1)) ?>" class="btn-ghost text-sm">← ก่อนหน้า</a>
    <?php endif; ?>
    <span class="text-sm text-muted-c">หน้า <?= $pg['current'] ?> / <?= $pg['total_pages'] ?></span>
    <?php if ($pg['has_next']): ?>
      <a href="<?= e($base . '&page=' . ($pg['current']+1)) ?>" class="btn-ghost text-sm">ถัดไป →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php include INCLUDES_PATH . '/footer.php'; ?>
