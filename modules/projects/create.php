<?php
/**
 * File: modules/projects/create.php
 * Purpose: สร้างโครงการใหม่
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin', 'manager']);

$page_title  = 'สร้างโครงการ';
$active_menu = 'projects';

$errors = [];
$form = [
    'code'         => 'PRJ-' . (date('Y') + 543) . '-' . sprintf('%03d', random_int(1, 999)),
    'name'         => '',
    'description'  => '',
    'start_date'   => date('Y-m-d'),
    'deadline'     => date('Y-m-d', strtotime('+30 days')),
    'event_date'   => '',
    'location'     => '',
    'cover_color'  => '#FF6B35',
    'default_view' => 'cards',
    'status'       => 'active',
];

if (is_post()) {
    csrf_require();

    $form['code']         = strtoupper(input('code'));
    $form['name']         = input('name');
    $form['description']  = input('description');
    $form['start_date']   = input('start_date') ?: null;
    $form['deadline']     = input('deadline');
    $form['event_date']   = input('event_date') ?: null;
    $form['location']     = input('location');
    $form['cover_color']  = input('cover_color', '#FF6B35');
    $form['default_view'] = input('default_view', 'cards');
    $form['status']       = input('status', 'active');

    // validate
    if (mb_strlen($form['code']) < 3)            $errors[] = 'รหัสโครงการต้องยาวอย่างน้อย 3 ตัว';
    if (mb_strlen($form['name']) < 3)            $errors[] = 'ชื่อโครงการต้องยาวอย่างน้อย 3 ตัวอักษร';
    if (empty($form['deadline']))                $errors[] = 'กรุณาระบุ deadline';
    if (!in_array($form['default_view'], ['cards','accordion','kanban'], true)) $errors[] = 'มุมมองไม่ถูกต้อง';
    if (!in_array($form['status'], ['draft','active','completed','archived'], true)) $errors[] = 'สถานะไม่ถูกต้อง';

    // เช็คว่ารหัสซ้ำไหม
    $exists = Database::fetchValue("SELECT COUNT(*) FROM projects WHERE code = ?", [$form['code']]);
    if ((int)$exists > 0) $errors[] = 'รหัสโครงการนี้มีอยู่แล้ว';

    if (empty($errors)) {
        try {
            $newId = Database::insert(
                "INSERT INTO projects
                 (code, name, description, start_date, deadline, event_date, location,
                  cover_color, default_view, status, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $form['code'], $form['name'], $form['description'] ?: null,
                    $form['start_date'], $form['deadline'], $form['event_date'],
                    $form['location'] ?: null, $form['cover_color'], $form['default_view'],
                    $form['status'], current_user_id(),
                ]
            );

            // สร้างหมวด default 1 หมวด
            Database::insert(
                "INSERT INTO categories (project_id, name, icon, color, sort_order) VALUES (?,?,?,?,?)",
                [$newId, 'รายการทั่วไป', 'folder', $form['cover_color'], 1]
            );

            audit_log('create_project', 'projects', $newId, null, $form);
            flash_set('success', "สร้างโครงการ \"{$form['name']}\" เรียบร้อย");
            redirect('modules/projects/view.php?id=' . $newId);
        } catch (Throwable $e) {
            error_log('[create_project] ' . $e->getMessage());
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึก';
        }
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/projects/index.php') ?>"
     class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">สร้างโครงการใหม่</h1>
    <p class="text-sm text-muted-c">กรอกข้อมูลพื้นฐานของโครงการ</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4">
    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<form method="post" class="glass-card p-5 max-w-3xl">
  <?= csrf_field() ?>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div>
      <label class="field-label">รหัสโครงการ *</label>
      <input type="text" name="code" class="input font-mono" required maxlength="20"
             value="<?= e($form['code']) ?>" placeholder="PRJ-2569-001">
    </div>
    <div class="sm:col-span-2">
      <label class="field-label">ชื่อโครงการ *</label>
      <input type="text" name="name" class="input" required maxlength="200"
             value="<?= e($form['name']) ?>" placeholder="งานประจำปี 2569">
    </div>
  </div>

  <div class="mb-4">
    <label class="field-label">รายละเอียด</label>
    <textarea name="description" class="input" rows="3"
              placeholder="คำอธิบายเพิ่มเติม..."><?= e($form['description']) ?></textarea>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div>
      <label class="field-label">วันเริ่ม</label>
      <input type="date" name="start_date" class="input" value="<?= e($form['start_date']) ?>">
    </div>
    <div>
      <label class="field-label">Deadline *</label>
      <input type="date" name="deadline" class="input" required value="<?= e($form['deadline']) ?>">
    </div>
    <div>
      <label class="field-label">วันงานจริง</label>
      <input type="date" name="event_date" class="input" value="<?= e($form['event_date']) ?>">
    </div>
  </div>

  <div class="mb-4">
    <label class="field-label">สถานที่</label>
    <input type="text" name="location" class="input" maxlength="200"
           value="<?= e($form['location']) ?>" placeholder="เช่น ลานโรงอาหาร, ออฟฟิศชั้น 1">
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div>
      <label class="field-label">สีหน้าปก</label>
      <input type="color" name="cover_color" class="input h-11" value="<?= e($form['cover_color']) ?>">
    </div>
    <div>
      <label class="field-label">มุมมอง default</label>
      <select name="default_view" class="input">
        <option value="cards"     <?= $form['default_view']==='cards'?'selected':'' ?>>การ์ด</option>
        <option value="accordion" <?= $form['default_view']==='accordion'?'selected':'' ?>>หมวดหมู่</option>
        <option value="kanban"    <?= $form['default_view']==='kanban'?'selected':'' ?>>สถานะ</option>
      </select>
    </div>
    <div>
      <label class="field-label">สถานะ</label>
      <select name="status" class="input">
        <option value="draft"    <?= $form['status']==='draft'?'selected':'' ?>>แบบร่าง</option>
        <option value="active"   <?= $form['status']==='active'?'selected':'' ?>>กำลังใช้งาน</option>
      </select>
    </div>
  </div>

  <div class="flex gap-2 pt-4 border-t border-c">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i> บันทึก
    </button>
    <a href="<?= url('modules/projects/index.php') ?>" class="btn-ghost">ยกเลิก</a>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
