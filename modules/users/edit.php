<?php
/**
 * File: modules/users/edit.php
 * RBAC: admin
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$id = input_int('id', 0);
$user_row = $id > 0 ? Database::fetchOne("SELECT * FROM users WHERE id = ?", [$id]) : null;
if (!$user_row) {
    flash_set('error', 'ไม่พบผู้ใช้');
    redirect('modules/users/index.php');
}

$page_title  = 'แก้ไข: ' . $user_row['full_name'];
$active_menu = 'users';
$errors = [];

$teams = Database::fetchAll("SELECT * FROM teams WHERE status = 1 ORDER BY id");

if (is_post()) {
    csrf_require();
    $action = input('action', 'update');

    if ($action === 'delete') {
        if ((int)$user_row['id'] === current_user_id()) {
            flash_set('error', 'ไม่สามารถลบบัญชีของตัวเองได้');
            redirect('modules/users/edit.php?id=' . $id);
        }
        Database::execute("DELETE FROM users WHERE id = ?", [$id]);
        audit_log('delete_user', 'users', $id, $user_row);
        flash_set('success', 'ลบผู้ใช้เรียบร้อย');
        redirect('modules/users/index.php');
    }

    if ($action === 'reset_password') {
        $new = $_POST['new_password'] ?? '';
        $errors = validate_password($new);
        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            Database::execute("UPDATE users SET password = ?, failed_login_count = 0, locked_until = NULL WHERE id = ?",
                [$hash, $id]);
            audit_log('reset_password', 'users', $id);
            flash_set('success', 'รีเซ็ตรหัสผ่านเรียบร้อย');
            redirect('modules/users/edit.php?id=' . $id);
        }
    } else {
        // update
        $full_name = input('full_name');
        $email     = input('email');
        $phone     = input('phone');
        $role      = input('role');
        $team_id   = input('team_id');
        $status    = input_int('status', 1);
        $line_uid  = input('line_user_id');

        if (mb_strlen($full_name) < 2) $errors[] = 'ชื่อ-สกุลสั้นเกินไป';
        if (!in_array($role, ['admin','manager','user'], true)) $errors[] = 'บทบาทไม่ถูกต้อง';

        if (empty($errors)) {
            Database::execute(
                "UPDATE users SET full_name=?, email=?, phone=?, role=?, team_id=?, status=?, line_user_id=? WHERE id=?",
                [$full_name, $email ?: null, $phone ?: null, $role,
                 $team_id ? (int)$team_id : null, $status, $line_uid ?: null, $id]
            );
            audit_log('update_user', 'users', $id, $user_row,
                      compact('full_name','email','role','team_id','status'));
            flash_set('success', 'บันทึกการแก้ไขเรียบร้อย');
            redirect('modules/users/edit.php?id=' . $id);
        }
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/users/index.php') ?>" class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">แก้ไขผู้ใช้</h1>
    <p class="text-sm text-muted-c">@<?= e($user_row['username']) ?></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4">
    <i data-lucide="alert-circle" class="w-4 h-4"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

  <!-- Edit form (2 cols) -->
  <form method="post" class="glass-card p-5 lg:col-span-2">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
      <div>
        <label class="field-label">ชื่อผู้ใช้</label>
        <input type="text" class="input bg-surface" value="<?= e($user_row['username']) ?>" disabled>
      </div>
      <div>
        <label class="field-label">ชื่อ-สกุล *</label>
        <input type="text" name="full_name" class="input" required value="<?= e($user_row['full_name']) ?>">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
      <div><label class="field-label">อีเมล</label>
        <input type="email" name="email" class="input" value="<?= e($user_row['email']) ?>"></div>
      <div><label class="field-label">โทรศัพท์</label>
        <input type="tel" name="phone" class="input" value="<?= e($user_row['phone']) ?>"></div>
    </div>

    <div class="mb-3">
      <label class="field-label">LINE User ID</label>
      <input type="text" name="line_user_id" class="input font-mono" value="<?= e($user_row['line_user_id']) ?>"
             placeholder="Uxxxxxxxxxxxxxxxxxxxxxxxxxxx">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div>
        <label class="field-label">บทบาท</label>
        <select name="role" class="input">
          <?php foreach (['user'=>'ผู้ใช้ทั่วไป','manager'=>'ผู้จัดการ','admin'=>'ผู้ดูแลระบบ'] as $k=>$lb): ?>
            <option value="<?= $k ?>" <?= $user_row['role']===$k?'selected':'' ?>><?= e($lb) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label">ทีม</label>
        <select name="team_id" class="input">
          <option value="">- ไม่สังกัด -</option>
          <?php foreach ($teams as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= $user_row['team_id']==$t['id']?'selected':'' ?>>
              <?= e($t['code']) ?> — <?= e($t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label">สถานะ</label>
        <select name="status" class="input">
          <option value="1" <?= $user_row['status']?'selected':'' ?>>ใช้งาน</option>
          <option value="0" <?= !$user_row['status']?'selected':'' ?>>ปิด</option>
        </select>
      </div>
    </div>

    <div class="flex gap-2 pt-3 border-t border-c">
      <button type="submit" class="btn-primary flex items-center gap-2">
        <i data-lucide="save" class="w-4 h-4"></i> บันทึก
      </button>
      <?php if ((int)$user_row['id'] !== current_user_id()): ?>
        <button type="submit" name="action" value="delete"
                class="btn-ghost ml-auto" style="color: var(--danger); border-color: rgba(239,68,68,.4);"
                data-confirm="ลบผู้ใช้ <?= e($user_row['username']) ?> ถาวร?">
          <i data-lucide="trash-2" class="w-4 h-4 inline-block"></i> ลบ
        </button>
      <?php endif; ?>
    </div>
  </form>

  <!-- Reset password card -->
  <div class="glass-card p-5">
    <h3 class="text-sm font-bold mb-3 flex items-center gap-2">
      <i data-lucide="key-round" class="w-4 h-4" style="color: var(--primary);"></i>
      รีเซ็ตรหัสผ่าน
    </h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reset_password">
      <div class="mb-3">
        <label class="field-label">รหัสผ่านใหม่</label>
        <input type="password" name="new_password" class="input" required minlength="<?= PWD_MIN_LENGTH ?>">
      </div>
      <button type="submit" class="btn-primary w-full text-sm"
              data-confirm="ยืนยันรีเซ็ตรหัสผ่าน?">รีเซ็ต</button>
    </form>

    <hr class="my-4 border-c">

    <div class="text-xs text-muted-c space-y-2">
      <div class="flex justify-between">
        <span>เข้าใช้งานล่าสุด</span>
        <span class="font-medium"><?= e($user_row['last_login_at'] ? thaiDate($user_row['last_login_at'], 'datetime') : 'ยังไม่เคย') ?></span>
      </div>
      <div class="flex justify-between">
        <span>Login ผิดล่าสุด</span>
        <span class="font-medium"><?= (int)$user_row['failed_login_count'] ?> ครั้ง</span>
      </div>
      <div class="flex justify-between">
        <span>วันที่สร้าง</span>
        <span class="font-medium"><?= e(thaiDate($user_row['created_at'], 'date_short')) ?></span>
      </div>
    </div>
  </div>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
