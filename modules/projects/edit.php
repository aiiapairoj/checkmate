<?php
/**
 * File: modules/projects/edit.php
 * Purpose: แก้ไขโครงการ + จัดการหมวดหมู่ในตัว
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin', 'manager']);

$id = input_int('id', 0);
if ($id <= 0) {
    flash_set('error', 'ไม่พบโครงการ');
    redirect('modules/projects/index.php');
}

$project = Database::fetchOne("SELECT * FROM projects WHERE id = ?", [$id]);
if (!$project) {
    flash_set('error', 'ไม่พบโครงการในระบบ');
    redirect('modules/projects/index.php');
}

$page_title  = 'แก้ไข: ' . $project['name'];
$active_menu = 'projects';
$errors = [];

// ----- จัดการ POST -----
if (is_post()) {
    csrf_require();
    $action = input('action', 'update_project');

    // -- update project --
    if ($action === 'update_project') {
        $code         = strtoupper(input('code'));
        $name         = input('name');
        $description  = input('description');
        $start_date   = input('start_date') ?: null;
        $deadline     = input('deadline');
        $event_date   = input('event_date') ?: null;
        $location     = input('location');
        $cover_color  = input('cover_color', '#FF6B35');
        $default_view = input('default_view', 'cards');
        $status       = input('status', 'active');

        if (mb_strlen($name) < 3)  $errors[] = 'ชื่อโครงการสั้นเกินไป';
        if (empty($deadline))      $errors[] = 'กรุณาระบุ deadline';

        // เช็ครหัสซ้ำ (ยกเว้นตัวเอง)
        $exists = Database::fetchValue("SELECT COUNT(*) FROM projects WHERE code = ? AND id <> ?", [$code, $id]);
        if ((int)$exists > 0) $errors[] = 'รหัสโครงการนี้มีอยู่แล้ว';

        if (empty($errors)) {
            Database::execute(
                "UPDATE projects
                 SET code=?, name=?, description=?, start_date=?, deadline=?, event_date=?,
                     location=?, cover_color=?, default_view=?, status=?
                 WHERE id=?",
                [$code, $name, $description ?: null, $start_date, $deadline, $event_date,
                 $location ?: null, $cover_color, $default_view, $status, $id]
            );
            audit_log('update_project', 'projects', $id, $project,
                      compact('code','name','description','deadline','status'));
            flash_set('success', 'บันทึกการแก้ไขเรียบร้อย');
            redirect('modules/projects/edit.php?id=' . $id);
        }
    }

    // -- add category --
    elseif ($action === 'add_category') {
        $cname = input('cat_name');
        $cicon = input('cat_icon', 'folder');
        $ccolor = input('cat_color', $project['cover_color']);
        if (mb_strlen($cname) >= 2) {
            $maxOrder = (int) Database::fetchValue(
                "SELECT COALESCE(MAX(sort_order),0) FROM categories WHERE project_id = ?", [$id]
            );
            $cid = Database::insert(
                "INSERT INTO categories (project_id, name, icon, color, sort_order) VALUES (?,?,?,?,?)",
                [$id, $cname, $cicon, $ccolor, $maxOrder + 1]
            );
            audit_log('create_category', 'categories', $cid, null, ['name'=>$cname]);
            flash_set('success', "เพิ่มหมวด \"{$cname}\" เรียบร้อย");
            redirect('modules/projects/edit.php?id=' . $id);
        } else {
            $errors[] = 'ชื่อหมวดสั้นเกินไป';
        }
    }

    // -- delete category --
    elseif ($action === 'delete_category') {
        $cid = input_int('cat_id', 0);
        $count = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM checklist_items WHERE category_id = ?", [$cid]
        );
        if ($count > 0) {
            flash_set('error', 'ไม่สามารถลบได้ — มีรายการ checklist อยู่ในหมวดนี้');
        } else {
            Database::execute("DELETE FROM categories WHERE id = ? AND project_id = ?", [$cid, $id]);
            audit_log('delete_category', 'categories', $cid);
            flash_set('success', 'ลบหมวดเรียบร้อย');
        }
        redirect('modules/projects/edit.php?id=' . $id);
    }

    // -- delete project --
    elseif ($action === 'delete_project') {
        if (!can('delete_project')) {
            flash_set('error', 'ไม่มีสิทธิ์ลบโครงการ');
            redirect('modules/projects/edit.php?id=' . $id);
        }
        Database::execute("DELETE FROM projects WHERE id = ?", [$id]);
        audit_log('delete_project', 'projects', $id, $project);
        flash_set('success', 'ลบโครงการเรียบร้อย');
        redirect('modules/projects/index.php');
    }
}

// ดึงหมวดทั้งหมด
$categories = Database::fetchAll(
    "SELECT c.*, COUNT(ci.id) AS item_count
     FROM categories c
     LEFT JOIN checklist_items ci ON ci.category_id = c.id
     WHERE c.project_id = ?
     GROUP BY c.id
     ORDER BY c.sort_order, c.id", [$id]
);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/projects/view.php?id=' . $id) ?>"
     class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">แก้ไขโครงการ</h1>
    <p class="text-sm text-muted-c font-mono"><?= e($project['code']) ?></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4">
    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

  <!-- LEFT: project info form (2 cols) -->
  <form method="post" class="glass-card p-5 lg:col-span-2">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_project">

    <h2 class="text-base font-bold mb-4 flex items-center gap-2">
      <i data-lucide="settings" class="w-4 h-4" style="color: var(--primary);"></i>
      ข้อมูลโครงการ
    </h2>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div>
        <label class="field-label">รหัส *</label>
        <input type="text" name="code" class="input font-mono" required value="<?= e($project['code']) ?>">
      </div>
      <div class="sm:col-span-2">
        <label class="field-label">ชื่อโครงการ *</label>
        <input type="text" name="name" class="input" required value="<?= e($project['name']) ?>">
      </div>
    </div>

    <div class="mb-3">
      <label class="field-label">รายละเอียด</label>
      <textarea name="description" class="input" rows="3"><?= e($project['description']) ?></textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div><label class="field-label">วันเริ่ม</label>
        <input type="date" name="start_date" class="input" value="<?= e($project['start_date']) ?>"></div>
      <div><label class="field-label">Deadline *</label>
        <input type="date" name="deadline" class="input" required value="<?= e($project['deadline']) ?>"></div>
      <div><label class="field-label">วันงานจริง</label>
        <input type="date" name="event_date" class="input" value="<?= e($project['event_date']) ?>"></div>
    </div>

    <div class="mb-3">
      <label class="field-label">สถานที่</label>
      <input type="text" name="location" class="input" value="<?= e($project['location']) ?>">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div>
        <label class="field-label">สี</label>
        <input type="color" name="cover_color" class="input h-11" value="<?= e($project['cover_color']) ?>">
      </div>
      <div>
        <label class="field-label">มุมมอง default</label>
        <select name="default_view" class="input">
          <?php foreach (['cards'=>'การ์ด','accordion'=>'หมวดหมู่','kanban'=>'สถานะ'] as $k=>$lb): ?>
            <option value="<?= $k ?>" <?= $project['default_view']===$k?'selected':'' ?>><?= e($lb) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label">สถานะ</label>
        <select name="status" class="input">
          <?php foreach (['draft'=>'แบบร่าง','active'=>'ใช้งาน','completed'=>'ปิดโครงการ','archived'=>'จัดเก็บ'] as $k=>$lb): ?>
            <option value="<?= $k ?>" <?= $project['status']===$k?'selected':'' ?>><?= e($lb) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="flex gap-2 pt-3 border-t border-c">
      <button type="submit" class="btn-primary flex items-center gap-2">
        <i data-lucide="save" class="w-4 h-4"></i> บันทึก
      </button>
      <?php if (can('delete_project')): ?>
        <button type="submit" name="action" value="delete_project"
                class="btn-ghost ml-auto flex items-center gap-2"
                style="color: var(--danger); border-color: rgba(239,68,68,.4);"
                data-confirm="ลบโครงการนี้และข้อมูลทั้งหมดถาวร? การกระทำนี้ไม่สามารถยกเลิกได้">
          <i data-lucide="trash-2" class="w-4 h-4"></i> ลบโครงการ
        </button>
      <?php endif; ?>
    </div>
  </form>

  <!-- RIGHT: categories management -->
  <div class="glass-card p-5">
    <h2 class="text-base font-bold mb-3 flex items-center gap-2">
      <i data-lucide="folders" class="w-4 h-4" style="color: var(--primary);"></i>
      หมวดหมู่ (<?= count($categories) ?>)
    </h2>

    <!-- Categories list -->
    <div class="space-y-2 mb-4">
      <?php foreach ($categories as $c): ?>
        <div class="flex items-center gap-2 p-2 rounded-lg" style="background: var(--surface);">
          <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
               style="background: <?= e($c['color']) ?>22;">
            <i data-lucide="<?= e($c['icon']) ?>" class="w-4 h-4" style="color: <?= e($c['color']) ?>;"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="text-sm font-medium truncate"><?= e($c['name']) ?></div>
            <div class="text-[10px] text-muted-c"><?= (int)$c['item_count'] ?> รายการ</div>
          </div>
          <?php if ((int)$c['item_count'] === 0): ?>
            <form method="post" class="m-0">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_category">
              <input type="hidden" name="cat_id" value="<?= (int)$c['id'] ?>">
              <button class="text-muted-c hover:text-red-500" data-confirm="ลบหมวด <?= e($c['name']) ?>?">
                <i data-lucide="x" class="w-4 h-4"></i>
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Add category -->
    <form method="post" class="space-y-2 pt-3 border-t border-c">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <div class="text-xs font-semibold mb-1">เพิ่มหมวด</div>
      <input type="text" name="cat_name" class="input" placeholder="ชื่อหมวด เช่น สถานที่" required>
      <div class="grid grid-cols-2 gap-2">
        <select name="cat_icon" class="input text-sm">
          <option value="folder">📁 ทั่วไป</option>
          <option value="map-pin">📍 สถานที่</option>
          <option value="package">📦 อุปกรณ์</option>
          <option value="users">👥 บุคคล</option>
          <option value="dollar-sign">💰 การเงิน</option>
          <option value="utensils">🍽️ อาหาร</option>
          <option value="megaphone">📢 ประชาสัมพันธ์</option>
          <option value="shield">🛡️ ความปลอดภัย</option>
        </select>
        <input type="color" name="cat_color" class="input h-10" value="<?= e($project['cover_color']) ?>">
      </div>
      <button class="btn-primary w-full text-sm flex items-center justify-center gap-1">
        <i data-lucide="plus" class="w-4 h-4"></i> เพิ่มหมวด
      </button>
    </form>
  </div>
</div>

<!-- Items management link -->
<div class="glass-card p-4 mt-4 flex items-center justify-between">
  <div class="flex items-center gap-3">
    <i data-lucide="list-checks" class="w-5 h-5" style="color: var(--primary);"></i>
    <div>
      <div class="text-sm font-semibold">จัดการรายการ checklist</div>
      <div class="text-xs text-muted-c">เพิ่ม / แก้ไข / ลบ รายการในแต่ละหมวด</div>
    </div>
  </div>
  <a href="<?= url('modules/items/index.php?project_id=' . $id) ?>" class="btn-primary text-sm flex items-center gap-1">
    เข้าจัดการ <i data-lucide="arrow-right" class="w-4 h-4"></i>
  </a>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
