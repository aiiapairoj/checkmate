<?php
/**
 * File: modules/items/create.php
 * Purpose: เพิ่มรายการ checklist
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin', 'manager']);

$project_id = input_int('project_id', 0);
$project = $project_id > 0
    ? Database::fetchOne("SELECT * FROM projects WHERE id = ?", [$project_id])
    : null;

if (!$project) {
    flash_set('error', 'กรุณาเลือกโครงการ');
    redirect('modules/projects/index.php');
}

$page_title  = 'เพิ่มรายการ — ' . $project['name'];
$active_menu = 'projects';
$errors = [];

$categories = Database::fetchAll(
    "SELECT * FROM categories WHERE project_id = ? ORDER BY sort_order, id",
    [$project_id]
);
if (empty($categories)) {
    flash_set('error', 'กรุณาสร้างหมวดหมู่ก่อนเพิ่มรายการ');
    redirect('modules/projects/edit.php?id=' . $project_id);
}

$teams = Database::fetchAll("SELECT * FROM teams WHERE status = 1 ORDER BY id");

$form = [
    'category_id'      => $categories[0]['id'],
    'item_no'          => '',
    'detail'           => '',
    'quantity_label'   => '',
    'quantity_target'  => '',
    'unit'             => '',
    'deadline'         => $project['deadline'],
    'remark'           => '',
    'priority'         => 'normal',
    'warning_flag'     => 0,
    'warning_text'     => '',
    'team_ids'         => [],
];

if (is_post()) {
    csrf_require();
    $form['category_id']     = input_int('category_id');
    $form['item_no']         = input('item_no');
    $form['detail']          = input('detail');
    $form['quantity_label']  = input('quantity_label');
    $form['quantity_target'] = input('quantity_target');
    $form['unit']            = input('unit');
    $form['deadline']        = input('deadline') ?: null;
    $form['remark']          = input('remark');
    $form['priority']        = input('priority', 'normal');
    $form['warning_flag']    = input_int('warning_flag', 0);
    $form['warning_text']    = input('warning_text');
    $form['team_ids']        = $_POST['team_ids'] ?? [];

    if (mb_strlen($form['detail']) < 3) $errors[] = 'รายละเอียดสั้นเกินไป';

    // ตรวจ category อยู่ในโครงการนี้
    $catCheck = Database::fetchValue(
        "SELECT COUNT(*) FROM categories WHERE id = ? AND project_id = ?",
        [$form['category_id'], $project_id]
    );
    if ((int)$catCheck === 0) $errors[] = 'หมวดที่เลือกไม่ถูกต้อง';

    if (empty($errors)) {
        try {
            $maxOrder = (int) Database::fetchValue(
                "SELECT COALESCE(MAX(sort_order),0) FROM checklist_items WHERE category_id = ?",
                [$form['category_id']]
            );
            $newId = Database::insert("
                INSERT INTO checklist_items
                (category_id, item_no, detail, quantity_label, quantity_target, unit,
                 deadline, remark, priority, warning_flag, warning_text, status, sort_order)
                VALUES (?,?,?,?,?,?,?,?,?,?,?, 'todo', ?)
            ", [
                $form['category_id'], $form['item_no'] ?: null, $form['detail'],
                $form['quantity_label'] ?: null,
                $form['quantity_target'] !== '' ? (int)$form['quantity_target'] : null,
                $form['unit'] ?: null,
                $form['deadline'], $form['remark'] ?: null,
                $form['priority'],
                $form['warning_flag'] ? 1 : 0,
                $form['warning_text'] ?: null,
                $maxOrder + 1,
            ]);

            // assign teams
            $teamIds = array_filter(array_map('intval', $form['team_ids']));
            foreach ($teamIds as $tid) {
                Database::execute(
                    "INSERT IGNORE INTO item_assignments (item_id, team_id, assigned_by) VALUES (?,?,?)",
                    [$newId, $tid, current_user_id()]
                );
            }

            audit_log('create_item', 'items', $newId, null, $form);
            flash_set('success', 'เพิ่มรายการเรียบร้อย');

            // ถ้ากด save & add another
            if (input('save_and_add') === '1') {
                redirect('modules/items/create.php?project_id=' . $project_id);
            }
            redirect('modules/projects/view.php?id=' . $project_id . '#item-' . $newId);
        } catch (Throwable $e) {
            error_log('[create_item] ' . $e->getMessage());
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึก';
        }
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/items/index.php?project_id=' . $project_id) ?>"
     class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">เพิ่มรายการ checklist</h1>
    <p class="text-sm text-muted-c"><?= e($project['name']) ?></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4">
    <i data-lucide="alert-circle" class="w-4 h-4"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<form method="post" class="glass-card p-5 max-w-4xl">
  <?= csrf_field() ?>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
    <div>
      <label class="field-label">หมวดหมู่ *</label>
      <select name="category_id" class="input" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $form['category_id']==$c['id']?'selected':'' ?>>
            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="field-label">เลขลำดับ</label>
      <input type="text" name="item_no" class="input font-mono" maxlength="20"
             value="<?= e($form['item_no']) ?>" placeholder="1.1, 2.5">
    </div>
    <div>
      <label class="field-label">ความสำคัญ</label>
      <select name="priority" class="input">
        <option value="low"    <?= $form['priority']==='low'?'selected':'' ?>>ทั่วไป</option>
        <option value="normal" <?= $form['priority']==='normal'?'selected':'' ?>>ปกติ</option>
        <option value="high"   <?= $form['priority']==='high'?'selected':'' ?>>สำคัญ</option>
        <option value="urgent" <?= $form['priority']==='urgent'?'selected':'' ?>>🔥 ด่วนมาก</option>
      </select>
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">รายละเอียดงาน *</label>
    <textarea name="detail" class="input" rows="2" required
              placeholder="เช่น ทำความสะอาดพื้นที่โรงอาหาร..."><?= e($form['detail']) ?></textarea>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
    <div>
      <label class="field-label">ป้ายจำนวน (แสดงผล)</label>
      <input type="text" name="quantity_label" class="input"
             value="<?= e($form['quantity_label']) ?>" placeholder="เช่น 20 ชุด, ตามความเหมาะสม">
    </div>
    <div>
      <label class="field-label">เป้าหมายตัวเลข</label>
      <input type="number" name="quantity_target" class="input" min="0"
             value="<?= e($form['quantity_target']) ?>" placeholder="40">
    </div>
    <div>
      <label class="field-label">หน่วย</label>
      <input type="text" name="unit" class="input" maxlength="20"
             value="<?= e($form['unit']) ?>" placeholder="ตัว, ชุด, เครื่อง">
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">Deadline</label>
    <input type="date" name="deadline" class="input" value="<?= e($form['deadline']) ?>">
  </div>

  <div class="mb-3">
    <label class="field-label">ผู้รับผิดชอบ (เลือกได้หลายทีม)</label>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
      <?php foreach ($teams as $t):
        $checked = in_array((string)$t['id'], (array)$form['team_ids'], true); ?>
        <label class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer transition"
               style="border-color: <?= $checked ? $t['color'] . '99' : 'var(--border)' ?>;
                      background: <?= $checked ? $t['color'] . '15' : 'var(--surface)' ?>;">
          <input type="checkbox" name="team_ids[]" value="<?= (int)$t['id'] ?>"
                 <?= $checked?'checked':'' ?>
                 onchange="this.parentElement.style.borderColor = this.checked ? '<?= e($t['color']) ?>99' : 'var(--border)';
                          this.parentElement.style.background = this.checked ? '<?= e($t['color']) ?>15' : 'var(--surface)';">
          <i data-lucide="<?= e($t['icon']) ?>" class="w-3.5 h-3.5" style="color: <?= e($t['color']) ?>;"></i>
          <span class="text-xs font-semibold"><?= e($t['code']) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">หมายเหตุ</label>
    <textarea name="remark" class="input" rows="2"
              placeholder="ข้อมูลเพิ่มเติม..."><?= e($form['remark']) ?></textarea>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4 p-3 rounded-lg" style="background: var(--surface);">
    <label class="flex items-center gap-2 cursor-pointer">
      <input type="checkbox" name="warning_flag" value="1" <?= $form['warning_flag']?'checked':'' ?>>
      <span class="text-sm">เปิด warning highlight</span>
    </label>
    <input type="text" name="warning_text" class="input sm:col-span-2"
           value="<?= e($form['warning_text']) ?>" placeholder="เช่น ห้ามซื้อ, ใช้ของเดิม">
  </div>

  <div class="flex gap-2 pt-3 border-t border-c">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i> บันทึก
    </button>
    <button type="submit" name="save_and_add" value="1" class="btn-ghost flex items-center gap-2">
      <i data-lucide="plus" class="w-4 h-4"></i> บันทึก + เพิ่มอีก
    </button>
    <a href="<?= url('modules/items/index.php?project_id=' . $project_id) ?>" class="btn-ghost ml-auto">ยกเลิก</a>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
