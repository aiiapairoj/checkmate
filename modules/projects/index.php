<?php
/**
 * File: modules/projects/index.php
 * Purpose: รายการโครงการทั้งหมด (พร้อม search + status filter)
 * RBAC: ทุก role
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$page_title  = 'โครงการ';
$active_menu = 'projects';

// Filters
$q      = input('q', '');
$status = input('status', '');
$page   = max(1, input_int('page', 1));

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.code LIKE ? OR p.description LIKE ?)";
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
if (in_array($status, ['active','draft','completed','archived'], true)) {
    $where[] = "p.status = ?";
    $params[] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$total = (int) Database::fetchValue("SELECT COUNT(*) FROM projects p {$whereSql}", $params);
$pg = paginate($total, ITEMS_PER_PAGE, $page);

// Fetch
$projects = Database::fetchAll("
    SELECT p.*, vs.total_items, vs.done_count, vs.progress_percent,
           u.full_name AS creator_name
    FROM projects p
    LEFT JOIN v_project_stats vs ON vs.project_id = p.id
    LEFT JOIN users u ON u.id = p.created_by
    {$whereSql}
    ORDER BY p.deadline ASC, p.id DESC
    LIMIT {$pg['per_page']} OFFSET {$pg['offset']}
", $params);

include INCLUDES_PATH . '/header.php';
?>

<div class="flex items-center justify-between mb-4">
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">โครงการทั้งหมด</h1>
    <p class="text-sm text-muted-c">รวม <?= number_format($total) ?> โครงการ</p>
  </div>
  <?php if (can('create_project')): ?>
    <a href="<?= url('modules/projects/create.php') ?>"
       class="hidden sm:inline-flex btn-primary items-center gap-2 text-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> สร้างโครงการ
    </a>
  <?php endif; ?>
</div>

<!-- Search + filter -->
<form method="get" class="glass-card p-3 mb-4 flex flex-col sm:flex-row gap-2">
  <div class="flex-1 flex items-center gap-2">
    <i data-lucide="search" class="w-4 h-4 ml-2 text-muted-c flex-shrink-0"></i>
    <input type="text" name="q" value="<?= e($q) ?>"
           placeholder="ค้นหาโครงการ..."
           class="flex-1 bg-transparent outline-none text-sm py-1.5 placeholder:text-muted-c">
  </div>
  <div class="flex gap-2">
    <select name="status" class="input py-2 text-sm" style="min-width: 140px;">
      <option value="">ทุกสถานะ</option>
      <option value="active"    <?= $status==='active'?'selected':'' ?>>กำลังใช้งาน</option>
      <option value="draft"     <?= $status==='draft'?'selected':'' ?>>แบบร่าง</option>
      <option value="completed" <?= $status==='completed'?'selected':'' ?>>ปิดโครงการ</option>
      <option value="archived"  <?= $status==='archived'?'selected':'' ?>>จัดเก็บ</option>
    </select>
    <button type="submit" class="btn-primary text-sm">ค้นหา</button>
  </div>
</form>

<?php if (empty($projects)): ?>
  <div class="glass-card p-10 text-center text-muted-c">
    <i data-lucide="folder-open" class="w-12 h-12 mx-auto mb-3 opacity-50"></i>
    <p>ไม่พบโครงการ</p>
  </div>
<?php else: ?>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
    <?php foreach ($projects as $p):
        $pct = (int)($p['progress_percent'] ?? 0);
        $st = statusLabel($p['status']); ?>
      <a href="<?= url('modules/projects/view.php?id=' . (int)$p['id']) ?>"
         class="glass-card p-4 hover:border-strong-c transition block">
        <div class="flex items-center gap-2 mb-2">
          <div class="w-2 h-10 rounded-full" style="background: <?= e($p['cover_color']) ?>;"></div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1.5 mb-0.5">
              <span class="text-[10px] text-muted-c font-mono"><?= e($p['code']) ?></span>
              <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
            </div>
            <div class="text-sm font-bold leading-tight truncate"><?= e($p['name']) ?></div>
          </div>
        </div>

        <?php if (!empty($p['description'])): ?>
          <p class="text-[12px] text-muted-c line-clamp-2 mb-3"><?= e($p['description']) ?></p>
        <?php endif; ?>

        <div class="flex items-center justify-between text-[11px] text-muted-c mb-2">
          <span class="flex items-center gap-1">
            <i data-lucide="calendar-clock" class="w-3 h-3"></i>
            <?= e(thaiDate($p['deadline'], 'date_short')) ?>
          </span>
          <span class="<?= e(deadlineClass($p['deadline'])) ?> px-1.5 py-0.5 rounded font-medium">
            <?= e(thaiTimeRemaining($p['deadline'])) ?>
          </span>
        </div>

        <div class="flex items-center justify-between text-[11px] mb-1">
          <span class="text-muted-c">ความคืบหน้า</span>
          <span class="font-bold text-gradient"><?= $pct ?>% (<?= (int)$p['done_count'] ?>/<?= (int)$p['total_items'] ?>)</span>
        </div>
        <div class="h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
          <div class="h-full rounded-full" style="width: <?= $pct ?>%; background: var(--gradient-primary);"></div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pg['total_pages'] > 1): ?>
    <div class="flex items-center justify-center gap-2 mt-6">
      <?php
      $base = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_filter([
          'q' => $q, 'status' => $status,
      ]));
      $sep = strpos($base, '?') === false ? '?' : '&'; ?>
      <?php if ($pg['has_prev']): ?>
        <a href="<?= e($base . $sep . 'page=' . ($pg['current']-1)) ?>" class="btn-ghost text-sm">← ก่อนหน้า</a>
      <?php endif; ?>
      <span class="text-sm text-muted-c">หน้า <?= $pg['current'] ?> จาก <?= $pg['total_pages'] ?></span>
      <?php if ($pg['has_next']): ?>
        <a href="<?= e($base . $sep . 'page=' . ($pg['current']+1)) ?>" class="btn-ghost text-sm">ถัดไป →</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if (can('create_project')): ?>
  <a href="<?= url('modules/projects/create.php') ?>"
     class="fab sm:hidden" aria-label="สร้างโครงการ">
    <i data-lucide="plus" class="w-6 h-6"></i>
  </a>
<?php endif; ?>

<?php include INCLUDES_PATH . '/footer.php'; ?>
