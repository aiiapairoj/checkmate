<?php
/**
 * File: modules/items/my_tasks.php
 * Purpose: รายการงานที่ทีมของ user รับผิดชอบ
 * RBAC: ทุก role
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$user = current_user();
$page_title  = 'งานของฉัน';
$active_menu = 'my-tasks';

// Filter
$filter_status = input('status', 'pending'); // pending | done | all
$where = ["1=1"];
$params = [];

if ($filter_status === 'pending') {
    $where[] = "ci.status <> 'done'";
} elseif ($filter_status === 'done') {
    $where[] = "ci.status = 'done'";
}

// User ทั่วไปเห็นเฉพาะของทีมตัวเอง
if ($user['role'] === 'user' && !empty($user['team_id'])) {
    $where[] = "ci.id IN (SELECT item_id FROM item_assignments WHERE team_id = ?)";
    $params[] = $user['team_id'];
}

$whereSql = implode(' AND ', $where);

$tasks = Database::fetchAll("
    SELECT ci.*,
           c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
           p.id AS project_id, p.name AS project_name, p.code AS project_code,
           GROUP_CONCAT(DISTINCT t.code SEPARATOR ',') AS team_codes,
           GROUP_CONCAT(DISTINCT t.color SEPARATOR ',') AS team_colors
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    JOIN projects p   ON p.id = c.project_id
    LEFT JOIN item_assignments ia ON ia.item_id = ci.id
    LEFT JOIN teams t ON t.id = ia.team_id
    WHERE {$whereSql}
    GROUP BY ci.id
    ORDER BY
      CASE ci.status WHEN 'doing' THEN 1 WHEN 'todo' THEN 2 ELSE 3 END,
      ci.deadline ASC,
      ci.priority DESC
", $params);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4">
  <h1 class="text-xl lg:text-2xl font-bold">งานของฉัน</h1>
  <p class="text-sm text-muted-c">
    <?php if ($user['role'] === 'user' && !empty($user['team_name'])): ?>
      งานที่ทีม <span class="font-semibold" style="color: var(--primary);"><?= e($user['team_name']) ?></span> รับผิดชอบ
    <?php else: ?>
      รายการทั้งหมดในระบบ
    <?php endif; ?>
    • พบ <?= count($tasks) ?> รายการ
  </p>
</div>

<!-- Filter tabs -->
<div class="glass-card p-1 mb-4 flex gap-1">
  <?php foreach (['pending'=>'รอ + กำลังทำ','done'=>'เสร็จแล้ว','all'=>'ทั้งหมด'] as $k=>$lb): ?>
    <a href="?status=<?= $k ?>"
       class="tab-btn flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-semibold text-center <?= $filter_status===$k?'active':'' ?>">
      <?= e($lb) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if (empty($tasks)): ?>
  <div class="glass-card p-10 text-center text-muted-c">
    <i data-lucide="party-popper" class="w-12 h-12 mx-auto mb-3 opacity-50" style="color: var(--success);"></i>
    <p>ไม่มีรายการ 🎉</p>
  </div>
<?php else: ?>
  <div class="space-y-2.5">
    <?php foreach ($tasks as $item):
      $is_done = $item['status'] === 'done';
      $codes = $item['team_codes'] ? explode(',', $item['team_codes']) : [];
      $colors = $item['team_colors'] ? explode(',', $item['team_colors']) : []; ?>
      <div class="checklist-item glass-card p-3.5 <?= $is_done ? 'item-checked' : '' ?>"
           data-item-id="<?= (int)$item['id'] ?>" data-status="<?= e($item['status']) ?>">
        <div class="flex items-start gap-3">
          <button class="check-circle <?= $is_done ? 'checked' : '' ?>"
                  data-toggle-item="<?= (int)$item['id'] ?>"
                  aria-label="เช็ครายการ">
            <i data-lucide="check" class="ico w-4 h-4"></i>
          </button>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1.5 mb-1 flex-wrap">
              <a href="<?= url('modules/projects/view.php?id=' . (int)$item['project_id']) ?>"
                 class="text-[10px] text-muted-c font-medium hover:underline">
                <?= e($item['project_code']) ?> • <?= e($item['category_name']) ?>
              </a>
              <?php if (!empty($item['warning_flag'])): ?>
                <span class="pill-warn text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                  <i data-lucide="alert-triangle" class="w-3 h-3"></i> <?= e($item['warning_text']) ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="item-text text-sm font-medium leading-snug">
              <?php if (!empty($item['item_no'])): ?>
                <span class="text-muted-c font-mono text-[11px] mr-1"><?= e($item['item_no']) ?></span>
              <?php endif; ?>
              <?= e($item['detail']) ?>
            </div>
            <div class="flex items-center gap-x-3 gap-y-1 mt-2 flex-wrap text-[11px]">
              <?php foreach ($codes as $i=>$c):
                $clr = $colors[$i] ?? '#FF6B35'; ?>
                <span class="font-bold rounded-full text-[10px] px-2 py-0.5"
                      style="background: <?= e($clr) ?>22; color: <?= e($clr) ?>; border: 1px solid <?= e($clr) ?>55;">
                  <?= e($c) ?>
                </span>
              <?php endforeach; ?>
              <?php if (!empty($item['quantity_label'])): ?>
                <span class="font-semibold" style="color: var(--primary);">📦 <?= e($item['quantity_label']) ?></span>
              <?php endif; ?>
              <?php if (!empty($item['deadline'])): ?>
                <span class="text-muted-c flex items-center gap-1">
                  <i data-lucide="calendar" class="w-3 h-3"></i>
                  <?= e(thaiDate($item['deadline'], 'short')) ?>
                </span>
                <?php $cls = deadlineClass($item['deadline']); if ($cls && !$is_done): ?>
                  <span class="<?= e($cls) ?> px-1.5 py-0.5 rounded font-semibold text-[10px]">
                    <?= e(thaiTimeRemaining($item['deadline'])) ?>
                  </span>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
// reuse toggle handler from view.php
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-toggle-item]');
  if (!btn) return;
  const itemId = btn.getAttribute('data-toggle-item');
  const card = btn.closest('.checklist-item');
  if (!card) return;
  btn.classList.add('loading');
  try {
    const json = await CheckMate.post('<?= url('api/toggle_item.php') ?>', { id: itemId });
    if (!json.ok) throw new Error(json.error || 'ผิดพลาด');
    if (json.status === 'done') {
      card.classList.add('item-checked');
      btn.classList.add('checked');
      CheckMate.toast('ทำเครื่องหมายว่าเสร็จแล้ว ✓', 'success');
    } else {
      card.classList.remove('item-checked');
      btn.classList.remove('checked');
      CheckMate.toast('ยกเลิกการเช็ค', 'info');
    }
    card.dataset.status = json.status;
  } catch (err) {
    CheckMate.toast(err.message || 'ผิดพลาด', 'error');
  } finally {
    btn.classList.remove('loading');
  }
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
