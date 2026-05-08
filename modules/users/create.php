<?php
/**
 * File: modules/users/create.php
 * RBAC: admin
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$page_title  = 'เพิ่มผู้ใช้';
$active_menu = 'users';
$errors = [];

$form = ['username'=>'','full_name'=>'','email'=>'','phone'=>'','role'=>'user','team_id'=>'','status'=>1];

$teams = Database::fetchAll("SELECT * FROM teams WHERE status = 1 ORDER BY id");

if (is_post()) {
    csrf_require();
    $form['username']  = strtolower(input('username'));
    $form['full_name'] = input('full_name');
    $form['email']     = input('email');
    $form['phone']     = input('phone');
    $form['role']      = input('role', 'user');
    $form['team_id']   = input('team_id');
    $form['status']    = input_int('status', 1);
    $password          = $_POST['password'] ?? '';
    $confirm           = $_POST['password_confirm'] ?? '';

    if (!preg_match('/^[a-z0-9_.-]{3,50}$/i', $form['username']))  $errors[] = 'username ต้องเป็น a-z 0-9 _ . - และยาว 3-50 ตัว';
    if (mb_strlen($form['full_name']) < 2)  $errors[] = 'ชื่อ-สกุล สั้นเกินไป';
    if (!in_array($form['role'], ['admin','manager','user'], true)) $errors[] = 'บทบาทไม่ถูกต้อง';
    if ($password !== $confirm)             $errors[] = 'รหัสผ่านยืนยันไม่ตรงกัน';
    $errors = array_merge($errors, validate_password($password));

    $exists = Database::fetchValue("SELECT COUNT(*) FROM users WHERE username = ?", [$form['username']]);
    if ($exists) $errors[] = 'username นี้มีอยู่แล้ว';
    if (!empty($form['email'])) {
        $emailExists = Database::fetchValue("SELECT COUNT(*) FROM users WHERE email = ?", [$form['email']]);
        if ($emailExists) $errors[] = 'อีเมลนี้มีผู้ใช้แล้ว';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $newId = Database::insert(
            "INSERT INTO users (username, password, full_name, email, phone, role, team_id, status)
             VALUES (?,?,?,?,?,?,?,?)",
            [
                $form['username'], $hash, $form['full_name'],
                $form['email'] ?: null, $form['phone'] ?: null,
                $form['role'], $form['team_id'] ? (int)$form['team_id'] : null,
                $form['status'],
            ]
        );
        audit_log('create_user', 'users', $newId, null, $form);
        flash_set('success', 'เพิ่มผู้ใช้เรียบร้อย');
        redirect('modules/users/index.php');
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/users/index.php') ?>" class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <h1 class="text-xl lg:text-2xl font-bold">เพิ่มผู้ใช้</h1>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4">
    <i data-lucide="alert-circle" class="w-4 h-4"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<form method="post" class="glass-card p-5 max-w-2xl">
  <?= csrf_field() ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
    <div>
      <label class="field-label">ชื่อผู้ใช้ *</label>
      <input type="text" name="username" class="input" required value="<?= e($form['username']) ?>"
             pattern="[a-zA-Z0-9_.-]{3,50}" placeholder="username">
    </div>
    <div>
      <label class="field-label">ชื่อ-สกุล *</label>
      <input type="text" name="full_name" class="input" required value="<?= e($form['full_name']) ?>">
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
    <div>
      <label class="field-label">อีเมล</label>
      <input type="email" name="email" class="input" value="<?= e($form['email']) ?>">
    </div>
    <div>
      <label class="field-label">โทรศัพท์</label>
      <input type="tel" name="phone" class="input" value="<?= e($form['phone']) ?>">
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
    <div>
      <label class="field-label">บทบาท *</label>
      <select name="role" class="input">
        <option value="user"    <?= $form['role']==='user'?'selected':'' ?>>ผู้ใช้ทั่วไป</option>
        <option value="manager" <?= $form['role']==='manager'?'selected':'' ?>>ผู้จัดการ</option>
        <option value="admin"   <?= $form['role']==='admin'?'selected':'' ?>>ผู้ดูแลระบบ</option>
      </select>
    </div>
    <div>
      <label class="field-label">ทีม</label>
      <select name="team_id" class="input">
        <option value="">- ไม่สังกัด -</option>
        <?php foreach ($teams as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $form['team_id']==$t['id']?'selected':'' ?>>
            <?= e($t['code']) ?> — <?= e($t['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="field-label">สถานะ</label>
      <select name="status" class="input">
        <option value="1" <?= $form['status']?'selected':'' ?>>ใช้งาน</option>
        <option value="0" <?= !$form['status']?'selected':'' ?>>ปิด</option>
      </select>
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4 p-3 rounded-lg" style="background: var(--surface);">
    <div>
      <label class="field-label">รหัสผ่าน *</label>
      <input type="password" name="password" class="input" required minlength="<?= PWD_MIN_LENGTH ?>">
    </div>
    <div>
      <label class="field-label">ยืนยันรหัสผ่าน *</label>
      <input type="password" name="password_confirm" class="input" required minlength="<?= PWD_MIN_LENGTH ?>">
    </div>
    <div class="sm:col-span-2 text-[11px] text-muted-c">รหัสผ่านอย่างน้อย <?= PWD_MIN_LENGTH ?> ตัวอักษร</div>
  </div>

  <div class="flex gap-2 pt-3 border-t border-c">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="user-plus" class="w-4 h-4"></i> สร้างผู้ใช้
    </button>
    <a href="<?= url('modules/users/index.php') ?>" class="btn-ghost">ยกเลิก</a>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
