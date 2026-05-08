<?php
/**
 * File: modules/items/edit.php
 * Purpose: แก้ไข + ลบรายการ checklist
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin', 'manager']);

$id = input_int('id', 0);
if ($id <= 0) {
    flash_set('error', 'ไม่พบรายการ');
    redirect('modules/projects/index.php');
}

$item = Database::fetchOne("
    SELECT ci.*, c.project_id
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    WHERE ci.id = ?
", [$id]);

if (!$item) {
    flash_set('error', 'ไม่พบรายการในระบบ');
    redirect('modules/projects/index.php');
}

$project_id = (int)$item['project_id'];
$project    = Database::fetchOne("SELECT * FROM projects WHERE id = ?", [$project_id]);

$page_title  = 'แก้ไขรายการ';
$active_menu = 'projects';
$errors = [];

$categories = Database::fetchAll("SELECT * FROM categories WHERE project_id = ? ORDER BY sort_order", [$project_id]);
$teams      = Database::fetchAll("SELECT * FROM teams WHERE status = 1 ORDER BY id");

$assigned_team_ids = array_column(
    Database::fetchAll("SELECT team_id FROM item_assignments WHERE item_id = ?", [$id]),
    'team_id'
);

if (is_post()) {
    csrf_require();
    $action = input('action', 'update');

    if ($action === 'delete') {
        Database::execute("DELETE FROM checklist_items WHERE id = ?", [$id]);
        audit_log('delete_item', 'items', $id, $item);
        flash_set('success', 'ลบรายการเรียบร้อย');
        redirect('modules/items/index.php?project_id=' . $project_id);
    }

    // update
    $detail          = input('detail');
    $category_id     = input_int('category_id');
    $item_no         = input('item_no');
    $quantity_label  = input('quantity_label');
    $quantity_target = input('quantity_target');
    $quantity_current= input_int('quantity_current', 0);
    $unit            = input('unit');
    $deadline        = input('deadline') ?: null;
    $remark          = input('remark');
    $priority        = input('priority', 'normal');
    $warning_flag    = input_int('warning_flag', 0);
    $warning_text    = input('warning_text');
    $status          = input('status', 'todo');
    $team_ids        = $_POST['team_ids'] ?? [];

    if (mb_strlen($detail) < 3) $errors[] = 'รายละเอียดสั้นเกินไป';
    if (!in_array($status, ['todo','doing','done'], true)) $errors[] = 'สถานะไม่ถูกต้อง';

    if (empty($errors)) {
        $completedAt = $status === 'done' && $item['status'] !== 'done' ? date('Y-m-d H:i:s') : $item['completed_at'];
        $completedBy = $status === 'done' && $item['status'] !== 'done' ? current_user_id() : $item['completed_by'];
        if ($status !== 'done') { $completedAt = null; $completedBy = null; }

        Database::execute("
            UPDATE checklist_items SET
                category_id=?, item_no=?, detail=?, quantity_label=?, quantity_target=?,
                quantity_current=?, unit=?, deadline=?, remark=?, priority=?,
                warning_flag=?, warning_text=?, status=?, completed_at=?, completed_by=?
            WHERE id=?
        ", [
            $category_id, $item_no ?: null, $detail, $quantity_label ?: null,
            $quantity_target !== '' ? (int)$quantity_target : null,
            $quantity_current, $unit ?: null, $deadline, $remark ?: null,
            $priority, $warning_flag ? 1 : 0, $warning_text ?: null,
            $status, $completedAt, $completedBy, $id,
        ]);

        // refresh assignments
        Database::execute("DELETE FROM item_assignments WHERE item_id = ?", [$id]);
        foreach (array_filter(array_map('intval', $team_ids)) as $tid) {
            Database::execute(
                "INSERT IGNORE INTO item_assignments (item_id, team_id, assigned_by) VALUES (?,?,?)",
                [$id, $tid, current_user_id()]
            );
        }

        audit_log('update_item', 'items', $id, $item, compact('detail','status','team_ids'));
        flash_set('success', 'บันทึกการแก้ไขเรียบร้อย');
        redirect('modules/items/edit.php?id=' . $id);
    }
    // ถ้า error reload form
    $item = array_merge($item, compact(
        'detail','category_id','item_no','quantity_label','quantity_target','quantity_current',
        'unit','deadline','remark','priority','warning_flag','warning_text','status'
    ));
    $assigned_team_ids = array_map('intval', (array)$team_ids);
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/items/index.php?project_id=' . $project_id) ?>"
     class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <div class="min-w-0">
    <h1 class="text-xl lg:text-2xl font-bold">แก้ไขรายการ</h1>
    <p class="text-sm text-muted-c truncate"><?= e($project['name']) ?> • <?= e($item['item_no'] ?: '#'.$id) ?></p>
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

  <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-3">
    <div>
      <label class="field-label">หมวดหมู่ *</label>
      <select name="category_id" class="input" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $item['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="field-label">เลขลำดับ</label>
      <input type="text" name="item_no" class="input font-mono" value="<?= e($item['item_no']) ?>">
    </div>
    <div>
      <label class="field-label">ความสำคัญ</label>
      <select name="priority" class="input">
        <?php foreach (['low'=>'ทั่วไป','normal'=>'ปกติ','high'=>'สำคัญ','urgent'=>'🔥 ด่วน'] as $k=>$lb): ?>
          <option value="<?= $k ?>" <?= $item['priority']===$k?'selected':'' ?>><?= e($lb) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="field-label">สถานะ</label>
      <select name="status" class="input">
        <?php foreach (['todo'=>'รอ','doing'=>'กำลังทำ','done'=>'เสร็จแล้ว'] as $k=>$lb): ?>
          <option value="<?= $k ?>" <?= $item['status']===$k?'selected':'' ?>><?= e($lb) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">รายละเอียด *</label>
    <textarea name="detail" class="input" rows="2" required><?= e($item['detail']) ?></textarea>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-3">
    <div>
      <label class="field-label">ป้ายจำนวน</label>
      <input type="text" name="quantity_label" class="input" value="<?= e($item['quantity_label']) ?>">
    </div>
    <div>
      <label class="field-label">เป้าหมาย</label>
      <input type="number" name="quantity_target" class="input" min="0" value="<?= e($item['quantity_target']) ?>">
    </div>
    <div>
      <label class="field-label">ทำได้แล้ว</label>
      <input type="number" name="quantity_current" class="input" min="0" value="<?= e($item['quantity_current']) ?>">
    </div>
    <div>
      <label class="field-label">หน่วย</label>
      <input type="text" name="unit" class="input" value="<?= e($item['unit']) ?>">
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">Deadline</label>
    <input type="date" name="deadline" class="input" value="<?= e($item['deadline']) ?>">
  </div>

  <div class="mb-3">
    <label class="field-label">ผู้รับผิดชอบ</label>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
      <?php foreach ($teams as $t):
        $checked = in_array((int)$t['id'], $assigned_team_ids, true); ?>
        <label class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer"
               style="border-color: <?= $checked ? $t['color'] . '99' : 'var(--border)' ?>;
                      background: <?= $checked ? $t['color'] . '15' : 'var(--surface)' ?>;">
          <input type="checkbox" name="team_ids[]" value="<?= (int)$t['id'] ?>" <?= $checked?'checked':'' ?>>
          <i data-lucide="<?= e($t['icon']) ?>" class="w-3.5 h-3.5" style="color: <?= e($t['color']) ?>;"></i>
          <span class="text-xs font-semibold"><?= e($t['code']) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="mb-3">
    <label class="field-label">หมายเหตุ</label>
    <textarea name="remark" class="input" rows="2"><?= e($item['remark']) ?></textarea>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4 p-3 rounded-lg" style="background: var(--surface);">
    <label class="flex items-center gap-2 cursor-pointer">
      <input type="checkbox" name="warning_flag" value="1" <?= $item['warning_flag']?'checked':'' ?>>
      <span class="text-sm">เปิด warning</span>
    </label>
    <input type="text" name="warning_text" class="input sm:col-span-2"
           value="<?= e($item['warning_text']) ?>" placeholder="ข้อความเตือน เช่น ห้ามซื้อ">
  </div>

  <div class="flex gap-2 pt-3 border-t border-c">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i> บันทึก
    </button>
    <button type="submit" name="action" value="delete"
            class="btn-ghost ml-auto" style="color: var(--danger); border-color: rgba(239,68,68,.4);"
            data-confirm="ลบรายการนี้ถาวร?">
      <i data-lucide="trash-2" class="w-4 h-4 inline-block"></i> ลบ
    </button>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
