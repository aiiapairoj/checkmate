<?php
/**
 * File: modules/items/index.php
 * Purpose: รายการ checklist items ของโครงการ — มุมมองตาราง สำหรับ admin/manager
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin', 'manager']);

$project_id = input_int('project_id', 0);
if ($project_id <= 0) {
    flash_set('error', 'ไม่พบโครงการ');
    redirect('modules/projects/index.php');
}

$project = Database::fetchOne("SELECT * FROM projects WHERE id = ?", [$project_id]);
if (!$project) {
    flash_set('error', 'ไม่พบโครงการในระบบ');
    redirect('modules/projects/index.php');
}

$page_title  = 'จัดการรายการ: ' . $project['name'];
$active_menu = 'projects';

// POST: bulk delete
if (is_post() && input('action') === 'bulk_delete') {
    csrf_require();
    $ids = $_POST['ids'] ?? [];
    if (is_array($ids) && !empty($ids)) {
        $ids = array_map('intval', $ids);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $deleted = Database::execute(
            "DELETE ci FROM checklist_items ci
             JOIN categories c ON c.id = ci.category_id
             WHERE c.project_id = ? AND ci.id IN ({$placeholders})",
            array_merge([$project_id], $ids)
        );
        audit_log('bulk_delete_items', 'items', null, ['count' => count($ids)]);
        flash_set('success', "ลบ {$deleted} รายการเรียบร้อย");
    }
    redirect("modules/items/index.php?project_id={$project_id}");
}

$items = Database::fetchAll("
    SELECT ci.*, c.name AS category_name, c.color AS category_color, c.icon AS category_icon,
           GROUP_CONCAT(DISTINCT t.code SEPARATOR ',') AS team_codes,
           GROUP_CONCAT(DISTINCT t.color SEPARATOR ',') AS team_colors
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    LEFT JOIN item_assignments ia ON ia.item_id = ci.id
    LEFT JOIN teams t ON t.id = ia.team_id
    WHERE c.project_id = ?
    GROUP BY ci.id
    ORDER BY c.sort_order, ci.sort_order, ci.id
", [$project_id]);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
  <div class="flex items-center gap-3">
    <a href="<?= url('modules/projects/view.php?id=' . $project_id) ?>"
       class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
      <i data-lucide="arrow-left" class="w-4 h-4"></i>
    </a>
    <div>
      <h1 class="text-lg lg:text-xl font-bold">รายการ checklist</h1>
      <p class="text-xs text-muted-c"><?= e($project['name']) ?> • <?= count($items) ?> รายการ</p>
    </div>
  </div>
  <a href="<?= url('modules/items/create.php?project_id=' . $project_id) ?>"
     class="btn-primary text-sm flex items-center gap-1">
    <i data-lucide="plus" class="w-4 h-4"></i> เพิ่มรายการ
  </a>
</div>

<form method="post" id="bulkForm">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="bulk_delete">

  <!-- bulk action bar -->
  <div id="bulkBar" class="hidden glass-card p-2 mb-3 flex items-center gap-2">
    <span class="text-sm">เลือก <span id="bulkCount">0</span> รายการ</span>
    <button type="submit" class="btn-ghost text-sm ml-auto" style="color: var(--danger);"
            data-confirm="ลบรายการที่เลือกทั้งหมด?">
      <i data-lucide="trash-2" class="w-4 h-4 inline-block"></i> ลบที่เลือก
    </button>
  </div>

  <div class="glass-card overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr class="border-b border-c text-left text-xs text-muted-c">
          <th class="p-3"><input type="checkbox" id="checkAll"></th>
          <th class="p-3">No.</th>
          <th class="p-3">รายการ</th>
          <th class="p-3 hidden md:table-cell">หมวด</th>
          <th class="p-3 hidden lg:table-cell">ทีม</th>
          <th class="p-3 hidden md:table-cell">จำนวน</th>
          <th class="p-3 hidden lg:table-cell">Deadline</th>
          <th class="p-3">สถานะ</th>
          <th class="p-3 text-right">การจัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it):
          $st = statusLabel($it['status']);
          $codes = $it['team_codes'] ? explode(',', $it['team_codes']) : [];
          $colors = $it['team_colors'] ? explode(',', $it['team_colors']) : []; ?>
          <tr class="border-b border-c hover:bg-surface">
            <td class="p-3"><input type="checkbox" name="ids[]" value="<?= (int)$it['id'] ?>" class="row-check"></td>
            <td class="p-3 font-mono text-xs"><?= e($it['item_no']) ?></td>
            <td class="p-3 max-w-md">
              <div class="font-medium truncate"><?= e($it['detail']) ?></div>
              <?php if (!empty($it['warning_flag'])): ?>
                <span class="pill-warn text-[10px] font-bold px-1.5 py-0.5 rounded mt-1 inline-block">
                  <?= e($it['warning_text']) ?>
                </span>
              <?php endif; ?>
            </td>
            <td class="p-3 hidden md:table-cell">
              <span class="text-xs px-2 py-0.5 rounded"
                    style="background: <?= e($it['category_color']) ?>22; color: <?= e($it['category_color']) ?>;">
                <?= e($it['category_name']) ?>
              </span>
            </td>
            <td class="p-3 hidden lg:table-cell">
              <?php foreach ($codes as $i=>$c): $clr = $colors[$i] ?? '#FF6B35'; ?>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded mr-0.5"
                      style="background: <?= e($clr) ?>22; color: <?= e($clr) ?>;">
                  <?= e($c) ?>
                </span>
              <?php endforeach; ?>
            </td>
            <td class="p-3 hidden md:table-cell text-xs"><?= e($it['quantity_label']) ?: '-' ?></td>
            <td class="p-3 hidden lg:table-cell text-xs"><?= e(thaiDate($it['deadline'], 'short')) ?></td>
            <td class="p-3">
              <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
            </td>
            <td class="p-3 text-right">
              <a href="<?= url('modules/items/edit.php?id=' . (int)$it['id']) ?>"
                 class="inline-flex w-8 h-8 rounded-lg items-center justify-center hover:bg-surface">
                <i data-lucide="edit-2" class="w-4 h-4"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($items)): ?>
          <tr><td colspan="9" class="text-center py-10 text-muted-c">ยังไม่มีรายการ — เริ่มเพิ่มได้เลย</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</form>

<script>
(function(){
  const all = document.getElementById('checkAll');
  const rows = document.querySelectorAll('.row-check');
  const bar = document.getElementById('bulkBar');
  const cnt = document.getElementById('bulkCount');
  function update(){
    const checked = document.querySelectorAll('.row-check:checked').length;
    cnt.textContent = checked;
    bar.classList.toggle('hidden', checked === 0);
  }
  all?.addEventListener('change', () => { rows.forEach(r => r.checked = all.checked); update(); });
  rows.forEach(r => r.addEventListener('change', update));
})();
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
