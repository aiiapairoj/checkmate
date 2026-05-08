<?php
/**
 * File: dashboard.php
 * Purpose: หน้าแดชบอร์ดหลัก — สถิติรวม + โครงการล่าสุด + งานของฉันที่ใกล้ deadline
 * RBAC: ทุก role
 */
require_once __DIR__ . '/config/config.php';
require_login();

$user = current_user();
$page_title  = 'แดชบอร์ด';
$active_menu = 'dashboard';

// --------------------------------------
// ดึงสถิติ
// --------------------------------------
$pdo = Database::getInstance();

// 1) สถิติรวมทั้งระบบ
$stats = Database::fetchOne("
    SELECT
        (SELECT COUNT(*) FROM projects WHERE status IN ('active','draft'))                AS total_projects,
        (SELECT COUNT(*) FROM checklist_items)                                            AS total_items,
        (SELECT COUNT(*) FROM checklist_items WHERE status = 'done')                      AS done_items,
        (SELECT COUNT(*) FROM checklist_items WHERE status = 'doing')                     AS doing_items,
        (SELECT COUNT(*) FROM checklist_items WHERE status = 'todo')                      AS todo_items,
        (SELECT COUNT(*) FROM checklist_items
            WHERE deadline IS NOT NULL AND deadline < CURDATE() AND status <> 'done')     AS overdue_items
") ?? ['total_projects'=>0,'total_items'=>0,'done_items'=>0,'doing_items'=>0,'todo_items'=>0,'overdue_items'=>0];

$total_items   = (int)$stats['total_items'];
$done_items    = (int)$stats['done_items'];
$progress_pct  = pct($done_items, $total_items);

// 2) โครงการที่กำลัง active (top 5)
$projects = Database::fetchAll("
    SELECT p.*, vs.total_items, vs.done_count, vs.doing_count, vs.todo_count, vs.progress_percent
    FROM projects p
    LEFT JOIN v_project_stats vs ON vs.project_id = p.id
    WHERE p.status IN ('active','draft')
    ORDER BY p.deadline ASC
    LIMIT 5
");

// 3) งานของฉัน (assigned to my team) ที่ deadline ใกล้
$my_team_id = $user['team_id'] ?? null;
$my_tasks = [];
if ($my_team_id || in_array($user['role'], ['admin','manager'])) {
    $sql = "
        SELECT ci.*, c.name AS category_name, p.name AS project_name, p.id AS project_id,
               GROUP_CONCAT(t.code SEPARATOR ',') AS team_codes,
               GROUP_CONCAT(t.name SEPARATOR ',') AS team_names,
               GROUP_CONCAT(t.color SEPARATOR ',') AS team_colors
        FROM checklist_items ci
        JOIN categories c ON c.id = ci.category_id
        JOIN projects p   ON p.id = c.project_id
        LEFT JOIN item_assignments ia ON ia.item_id = ci.id
        LEFT JOIN teams t ON t.id = ia.team_id
        WHERE ci.status <> 'done'
    ";
    $params = [];
    if ($user['role'] === 'user' && $my_team_id) {
        $sql .= " AND ci.id IN (SELECT item_id FROM item_assignments WHERE team_id = ?)";
        $params[] = $my_team_id;
    }
    $sql .= " GROUP BY ci.id ORDER BY ci.deadline ASC LIMIT 8";
    $my_tasks = Database::fetchAll($sql, $params);
}

// 4) ภาระงานต่อทีม (สำหรับ admin/manager)
$team_workload = [];
if (has_role(['admin','manager'])) {
    $team_workload = Database::fetchAll("SELECT * FROM v_team_workload ORDER BY total_items DESC");
}

include INCLUDES_PATH . '/header.php';
?>

<!-- ============ HERO ============ -->
<div class="mb-5">
  <div class="flex items-end justify-between mb-2">
    <div>
      <h1 class="text-xl lg:text-2xl font-bold">สวัสดี <?= e($user['full_name']) ?> 🧡</h1>
      <p class="text-sm text-muted-c">
        วันนี้ <?= e(thaiDate(time(), 'full')) ?>
        <?php if ($my_team_id): ?>
          • ทีม <span class="font-medium" style="color: var(--primary);"><?= e($user['team_name']) ?></span>
        <?php endif; ?>
      </p>
    </div>
    <?php if (can('create_project')): ?>
      <a href="<?= url('modules/projects/create.php') ?>"
         class="hidden sm:inline-flex btn-primary items-center gap-2 text-sm">
        <i data-lucide="plus" class="w-4 h-4"></i> สร้างโครงการ
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- ============ STATS CARDS ============ -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">

  <div class="glass-card p-4">
    <div class="flex items-center justify-between mb-2">
      <div class="w-9 h-9 rounded-xl flex items-center justify-center"
           style="background: rgba(124,58,237,.15);">
        <i data-lucide="folder-kanban" class="w-4 h-4" style="color: #7C3AED;"></i>
      </div>
      <span class="text-[10px] text-muted-c">โครงการ</span>
    </div>
    <div class="text-2xl font-bold leading-tight"><?= number_format($stats['total_projects']) ?></div>
    <div class="text-[11px] text-muted-c mt-0.5">โครงการทั้งหมด</div>
  </div>

  <div class="glass-card p-4">
    <div class="flex items-center justify-between mb-2">
      <div class="w-9 h-9 rounded-xl flex items-center justify-center"
           style="background: rgba(16,185,129,.15);">
        <i data-lucide="check-circle-2" class="w-4 h-4" style="color: #10B981;"></i>
      </div>
      <span class="text-[10px] font-bold pill-done px-2 py-0.5 rounded-full">เสร็จ</span>
    </div>
    <div class="text-2xl font-bold leading-tight"><?= number_format($done_items) ?></div>
    <div class="text-[11px] text-muted-c mt-0.5">/ <?= number_format($total_items) ?> รายการ (<?= $progress_pct ?>%)</div>
  </div>

  <div class="glass-card p-4">
    <div class="flex items-center justify-between mb-2">
      <div class="w-9 h-9 rounded-xl flex items-center justify-center"
           style="background: rgba(59,130,246,.15);">
        <i data-lucide="loader-circle" class="w-4 h-4" style="color: #3B82F6;"></i>
      </div>
      <span class="text-[10px] font-bold pill-doing px-2 py-0.5 rounded-full">กำลังทำ</span>
    </div>
    <div class="text-2xl font-bold leading-tight"><?= number_format($stats['doing_items']) ?></div>
    <div class="text-[11px] text-muted-c mt-0.5">รายการในมือ</div>
  </div>

  <div class="glass-card p-4 <?= $stats['overdue_items'] > 0 ? 'border-strong-c' : '' ?>"
       style="<?= $stats['overdue_items'] > 0 ? 'border-color: rgba(239,68,68,.45);' : '' ?>">
    <div class="flex items-center justify-between mb-2">
      <div class="w-9 h-9 rounded-xl flex items-center justify-center"
           style="background: rgba(239,68,68,.15);">
        <i data-lucide="alert-triangle" class="w-4 h-4" style="color: #EF4444;"></i>
      </div>
      <span class="text-[10px] font-bold pill-warn px-2 py-0.5 rounded-full">เกินเวลา</span>
    </div>
    <div class="text-2xl font-bold leading-tight" style="<?= $stats['overdue_items'] > 0 ? 'color: var(--danger);' : '' ?>">
      <?= number_format($stats['overdue_items']) ?>
    </div>
    <div class="text-[11px] text-muted-c mt-0.5">เลย deadline แล้ว</div>
  </div>
</div>

<!-- ============ TWO COL: PROJECTS + MY TASKS ============ -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

  <!-- Projects (2 cols on desktop) -->
  <div class="lg:col-span-2">
    <div class="glass-card p-4">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-bold flex items-center gap-2">
          <i data-lucide="folder-kanban" class="w-4 h-4" style="color: var(--primary);"></i>
          โครงการที่กำลังดำเนินการ
        </h3>
        <a href="<?= url('modules/projects/index.php') ?>"
           class="text-xs font-medium" style="color: var(--primary);">ทั้งหมด →</a>
      </div>

      <?php if (empty($projects)): ?>
        <div class="text-center py-10 text-muted-c text-sm">
          <i data-lucide="folder-open" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
          <p>ยังไม่มีโครงการ</p>
          <?php if (can('create_project')): ?>
            <a href="<?= url('modules/projects/create.php') ?>"
               class="inline-flex btn-primary items-center gap-2 text-sm mt-3">
              <i data-lucide="plus" class="w-4 h-4"></i> สร้างโครงการแรก
            </a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="space-y-2.5">
          <?php foreach ($projects as $p):
              $pct = (int)($p['progress_percent'] ?? 0);
              $status = statusLabel($p['status']); ?>
            <a href="<?= url('modules/projects/view.php?id=' . (int)$p['id']) ?>"
               class="block glass-card p-3.5 hover:border-strong-c">
              <div class="flex items-start justify-between gap-3 mb-2">
                <div class="min-w-0 flex-1">
                  <div class="flex items-center gap-2 mb-1">
                    <span class="text-[10px] text-muted-c font-mono"><?= e($p['code']) ?></span>
                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
                  </div>
                  <div class="text-sm font-semibold leading-tight truncate"><?= e($p['name']) ?></div>
                  <div class="flex items-center gap-3 mt-1.5 text-[11px] text-muted-c">
                    <span class="flex items-center gap-1">
                      <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                      <?= e(thaiDate($p['deadline'], 'date_short')) ?>
                    </span>
                    <span class="<?= e(deadlineClass($p['deadline'])) ?> px-1.5 py-0.5 rounded">
                      <?= e(thaiTimeRemaining($p['deadline'])) ?>
                    </span>
                  </div>
                </div>
                <div class="text-right flex-shrink-0">
                  <div class="text-lg font-extrabold text-gradient leading-none"><?= $pct ?>%</div>
                  <div class="text-[10px] text-muted-c mt-0.5"><?= (int)$p['done_count'] ?>/<?= (int)$p['total_items'] ?></div>
                </div>
              </div>
              <div class="h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
                <div class="h-full rounded-full" style="width: <?= $pct ?>%; background: var(--gradient-primary);"></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($team_workload)): ?>
      <!-- Team workload (admin/manager only) -->
      <div class="glass-card p-4 mt-4">
        <h3 class="text-base font-bold mb-3 flex items-center gap-2">
          <i data-lucide="users" class="w-4 h-4" style="color: var(--primary);"></i>
          ภาระงานต่อทีม
        </h3>
        <div class="space-y-2">
          <?php foreach ($team_workload as $t):
              $tot = (int)$t['total_items'];
              $tpct = pct((int)$t['done_count'], $tot); ?>
            <div class="flex items-center gap-3">
              <span class="text-[10px] font-bold px-2 py-1 rounded-full team-badge"
                    style="background: <?= e($t['color']) ?>22; color: <?= e($t['color']) ?>; border-color: <?= e($t['color']) ?>55;">
                <?= e($t['team_code']) ?>
              </span>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between text-[11px] mb-0.5">
                  <span class="font-medium truncate"><?= e($t['team_name']) ?></span>
                  <span class="text-muted-c"><?= (int)$t['done_count'] ?>/<?= $tot ?> (<?= $tpct ?>%)</span>
                </div>
                <div class="h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
                  <div class="h-full rounded-full" style="width: <?= $tpct ?>%; background: <?= e($t['color']) ?>;"></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- My tasks -->
  <div class="lg:col-span-1">
    <div class="glass-card p-4">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-bold flex items-center gap-2">
          <i data-lucide="zap" class="w-4 h-4" style="color: var(--primary);"></i>
          งานใกล้ deadline
        </h3>
        <a href="<?= url('modules/items/my_tasks.php') ?>"
           class="text-xs font-medium" style="color: var(--primary);">ทั้งหมด →</a>
      </div>

      <?php if (empty($my_tasks)): ?>
        <div class="text-center py-8 text-muted-c text-sm">
          <i data-lucide="party-popper" class="w-10 h-10 mx-auto mb-2 opacity-50" style="color: var(--success);"></i>
          <p class="text-sm">ไม่มีงานค้างนะ! 🎉</p>
        </div>
      <?php else: ?>
        <div class="space-y-2">
          <?php foreach ($my_tasks as $task):
              $codes = $task['team_codes'] ? explode(',', $task['team_codes']) : [];
              $colors = $task['team_colors'] ? explode(',', $task['team_colors']) : [];
              $st = statusLabel($task['status']); ?>
            <a href="<?= url('modules/projects/view.php?id=' . (int)$task['project_id'] . '#item-' . (int)$task['id']) ?>"
               class="block p-2.5 rounded-lg hover:bg-surface border border-transparent hover:border-c transition">
              <div class="flex items-start gap-2">
                <div class="check-circle sm flex-shrink-0 mt-0.5 <?= $task['status'] === 'done' ? 'checked' : '' ?>">
                  <i data-lucide="check" class="ico w-3 h-3"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-[13px] font-medium leading-snug line-clamp-2"><?= e($task['detail']) ?></div>
                  <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                    <?php foreach ($codes as $i => $c):
                        $clr = $colors[$i] ?? '#FF6B35'; ?>
                      <span class="text-[9px] font-bold px-1.5 py-0.5 rounded"
                            style="background: <?= e($clr) ?>22; color: <?= e($clr) ?>;">
                        <?= e($c) ?>
                      </span>
                    <?php endforeach; ?>
                    <span class="text-[10px] text-muted-c">•</span>
                    <span class="text-[10px] <?= e(deadlineClass($task['deadline'])) ?> px-1.5 py-0.5 rounded font-semibold">
                      <?= e(thaiTimeRemaining($task['deadline'])) ?>
                    </span>
                  </div>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Mobile FAB (only show for create_project role) -->
<?php if (can('create_project')): ?>
  <a href="<?= url('modules/projects/create.php') ?>"
     class="fab lg:hidden" aria-label="สร้างโครงการ">
    <i data-lucide="plus" class="w-6 h-6"></i>
  </a>
<?php endif; ?>

<?php include INCLUDES_PATH . '/footer.php'; ?>
