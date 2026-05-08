<?php
/**
 * File: modules/reports/index.php
 * Purpose: รายงานสรุปภาพรวม + chart
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin','manager']);

$page_title  = 'รายงาน';
$active_menu = 'reports';

// Filter — โครงการ (default = ทั้งหมด)
$project_id = input_int('project_id', 0);

$projects_for_filter = Database::fetchAll("SELECT id, name, code FROM projects ORDER BY id DESC");

// ----- Stats -----
$where = "";
$params = [];
if ($project_id > 0) {
    $where = "WHERE c.project_id = ?";
    $params[] = $project_id;
}

// status counts
$status_counts = Database::fetchOne("
    SELECT
      SUM(CASE WHEN ci.status = 'todo'  THEN 1 ELSE 0 END) AS todo,
      SUM(CASE WHEN ci.status = 'doing' THEN 1 ELSE 0 END) AS doing,
      SUM(CASE WHEN ci.status = 'done'  THEN 1 ELSE 0 END) AS done,
      COUNT(*) AS total
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    {$where}
", $params);

$total_items = (int)$status_counts['total'];
$progress_pct = pct((int)$status_counts['done'], $total_items);

// per team
$team_workload = Database::fetchAll("
    SELECT t.id, t.code, t.name, t.color,
           COUNT(DISTINCT ia.item_id) AS total,
           SUM(CASE WHEN ci.status = 'done' THEN 1 ELSE 0 END) AS done,
           SUM(CASE WHEN ci.status = 'doing' THEN 1 ELSE 0 END) AS doing,
           SUM(CASE WHEN ci.status = 'todo' THEN 1 ELSE 0 END) AS todo
    FROM teams t
    LEFT JOIN item_assignments ia ON ia.team_id = t.id
    LEFT JOIN checklist_items ci ON ci.id = ia.item_id
    LEFT JOIN categories c ON c.id = ci.category_id
    " . ($project_id > 0 ? "WHERE c.project_id = ? OR ci.id IS NULL" : "") . "
    GROUP BY t.id, t.code, t.name, t.color
    ORDER BY t.id
", $project_id > 0 ? [$project_id] : []);

// overdue
$overdue = (int) Database::fetchValue("
    SELECT COUNT(*) FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    {$where} " . ($where ? 'AND' : 'WHERE') . "
    ci.deadline < CURDATE() AND ci.status <> 'done'
", $params);

// per priority
$by_priority = Database::fetchAll("
    SELECT ci.priority, COUNT(*) AS cnt
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    {$where}
    GROUP BY ci.priority
", $params);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">รายงาน</h1>
    <p class="text-sm text-muted-c">สรุปภาพรวมความคืบหน้า</p>
  </div>
  <form method="get" class="flex gap-2">
    <select name="project_id" class="input text-sm" style="min-width: 200px;" onchange="this.form.submit()">
      <option value="0">ทุกโครงการ</option>
      <?php foreach ($projects_for_filter as $p): ?>
        <option value="<?= (int)$p['id'] ?>" <?= $project_id===(int)$p['id']?'selected':'' ?>>
          <?= e($p['code']) ?> — <?= e(mb_substr($p['name'], 0, 30)) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <a href="<?= url('modules/reports/export.php?project_id=' . $project_id) ?>"
       class="btn-ghost text-sm flex items-center gap-1">
      <i data-lucide="download" class="w-4 h-4"></i> ส่งออก CSV
    </a>
  </form>
</div>

<!-- Stats overview -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
  <div class="glass-card p-4">
    <div class="text-[10px] text-muted-c">รวมทั้งหมด</div>
    <div class="text-2xl font-bold mt-1"><?= number_format($total_items) ?></div>
    <div class="text-[10px] text-muted-c">รายการ</div>
  </div>
  <div class="glass-card p-4">
    <div class="text-[10px] text-muted-c">ความคืบหน้า</div>
    <div class="text-2xl font-bold text-gradient mt-1"><?= $progress_pct ?>%</div>
    <div class="text-[10px] text-muted-c">เสร็จ <?= (int)$status_counts['done'] ?>/<?= $total_items ?></div>
  </div>
  <div class="glass-card p-4">
    <div class="text-[10px] text-muted-c">กำลังทำ</div>
    <div class="text-2xl font-bold mt-1" style="color: #2563EB;"><?= (int)$status_counts['doing'] ?></div>
    <div class="text-[10px] text-muted-c">รายการ</div>
  </div>
  <div class="glass-card p-4 <?= $overdue > 0 ? 'border-strong-c' : '' ?>">
    <div class="text-[10px] text-muted-c">เลย deadline</div>
    <div class="text-2xl font-bold mt-1" style="color: <?= $overdue > 0 ? 'var(--danger)' : 'var(--text-primary)' ?>;">
      <?= $overdue ?>
    </div>
    <div class="text-[10px] text-muted-c">รายการ</div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
  <!-- Doughnut: status -->
  <div class="glass-card p-5">
    <h3 class="text-sm font-bold mb-3 flex items-center gap-2">
      <i data-lucide="pie-chart" class="w-4 h-4" style="color: var(--primary);"></i>
      สัดส่วนตามสถานะ
    </h3>
    <canvas id="chartStatus" height="220"></canvas>
  </div>

  <!-- Bar: per team -->
  <div class="glass-card p-5">
    <h3 class="text-sm font-bold mb-3 flex items-center gap-2">
      <i data-lucide="bar-chart-3" class="w-4 h-4" style="color: var(--primary);"></i>
      ภาระงานต่อทีม
    </h3>
    <canvas id="chartTeam" height="220"></canvas>
  </div>
</div>

<!-- Team table -->
<div class="glass-card mt-4 overflow-x-auto">
  <table class="w-full text-sm">
    <thead>
      <tr class="border-b border-c text-left text-xs text-muted-c">
        <th class="p-3">ทีม</th>
        <th class="p-3 text-center">รวม</th>
        <th class="p-3 text-center">รอ</th>
        <th class="p-3 text-center">กำลังทำ</th>
        <th class="p-3 text-center">เสร็จ</th>
        <th class="p-3">ความคืบหน้า</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($team_workload as $t):
        $ttot = (int)$t['total']; $tdone = (int)$t['done']; $tpct = pct($tdone, $ttot); ?>
        <tr class="border-b border-c">
          <td class="p-3">
            <span class="text-[10px] font-bold px-2 py-1 rounded"
                  style="background: <?= e($t['color']) ?>22; color: <?= e($t['color']) ?>;">
              <?= e($t['code']) ?>
            </span>
            <span class="text-xs ml-1"><?= e($t['name']) ?></span>
          </td>
          <td class="p-3 text-center"><?= $ttot ?></td>
          <td class="p-3 text-center"><span class="pill-todo text-[10px] px-1.5 py-0.5 rounded-full"><?= (int)$t['todo'] ?></span></td>
          <td class="p-3 text-center"><span class="pill-doing text-[10px] px-1.5 py-0.5 rounded-full"><?= (int)$t['doing'] ?></span></td>
          <td class="p-3 text-center"><span class="pill-done text-[10px] px-1.5 py-0.5 rounded-full"><?= $tdone ?></span></td>
          <td class="p-3" style="min-width: 140px;">
            <div class="flex items-center gap-2">
              <div class="flex-1 h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
                <div class="h-full rounded-full" style="width: <?= $tpct ?>%; background: <?= e($t['color']) ?>;"></div>
              </div>
              <span class="text-[10px] font-bold whitespace-nowrap"><?= $tpct ?>%</span>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function(){
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const fontColor = isDark ? '#FFF5EB' : '#1F1B16';

  // Status doughnut
  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: ['รอดำเนินการ', 'กำลังทำ', 'เสร็จแล้ว'],
      datasets: [{
        data: [<?= (int)$status_counts['todo'] ?>, <?= (int)$status_counts['doing'] ?>, <?= (int)$status_counts['done'] ?>],
        backgroundColor: ['#F59E0B', '#3B82F6', '#10B981'],
        borderWidth: 0,
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom', labels: { color: fontColor, font: { family: 'Prompt' } } }
      }
    }
  });

  // Team bar
  new Chart(document.getElementById('chartTeam'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($team_workload, 'code')) ?>,
      datasets: [
        { label: 'รอ',     data: <?= json_encode(array_map('intval', array_column($team_workload, 'todo'))) ?>,  backgroundColor: '#F59E0B' },
        { label: 'กำลังทำ', data: <?= json_encode(array_map('intval', array_column($team_workload, 'doing'))) ?>, backgroundColor: '#3B82F6' },
        { label: 'เสร็จ',  data: <?= json_encode(array_map('intval', array_column($team_workload, 'done'))) ?>,   backgroundColor: '#10B981' },
      ]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom', labels: { color: fontColor, font: { family: 'Prompt' } } } },
      scales: {
        x: { stacked: true, ticks: { color: fontColor, font: { family: 'Prompt' } } },
        y: { stacked: true, ticks: { color: fontColor, font: { family: 'Prompt' } } }
      }
    }
  });
})();
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
