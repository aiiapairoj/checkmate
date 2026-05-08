<?php
/**
 * File: modules/users/change_password.php
 * Purpose: เปลี่ยนรหัสผ่านของตัวเอง
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$user = current_user();
$page_title  = 'เปลี่ยนรหัสผ่าน';
$active_menu = '';
$errors = [];

if (is_post()) {
    csrf_require();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $row = Database::fetchOne("SELECT password FROM users WHERE id = ?", [$user['id']]);
    if (!$row || !password_verify($current, $row['password'])) {
        $errors[] = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    }
    if ($new !== $confirm) $errors[] = 'รหัสผ่านยืนยันไม่ตรงกัน';
    $errors = array_merge($errors, validate_password($new));
    if ($current === $new) $errors[] = 'รหัสผ่านใหม่ต้องไม่เหมือนรหัสเดิม';

    if (empty($errors)) {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        Database::execute("UPDATE users SET password = ? WHERE id = ?", [$hash, $user['id']]);
        audit_log('change_password', 'users', $user['id']);
        flash_set('success', 'เปลี่ยนรหัสผ่านเรียบร้อย');
        redirect('modules/users/profile.php');
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center gap-3">
  <a href="<?= url('modules/users/profile.php') ?>" class="w-9 h-9 rounded-xl glass-card flex items-center justify-center">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
  </a>
  <h1 class="text-xl lg:text-2xl font-bold">เปลี่ยนรหัสผ่าน</h1>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4"><i data-lucide="alert-circle" class="w-4 h-4"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<form method="post" class="glass-card p-5 max-w-md">
  <?= csrf_field() ?>

  <div class="mb-3">
    <label class="field-label">รหัสผ่านปัจจุบัน *</label>
    <input type="password" name="current_password" class="input" required>
  </div>
  <div class="mb-3">
    <label class="field-label">รหัสผ่านใหม่ *</label>
    <input type="password" name="new_password" class="input" required minlength="<?= PWD_MIN_LENGTH ?>">
    <div class="text-[11px] text-muted-c mt-1">อย่างน้อย <?= PWD_MIN_LENGTH ?> ตัวอักษร</div>
  </div>
  <div class="mb-4">
    <label class="field-label">ยืนยันรหัสผ่านใหม่ *</label>
    <input type="password" name="confirm_password" class="input" required minlength="<?= PWD_MIN_LENGTH ?>">
  </div>

  <div class="flex gap-2">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="key" class="w-4 h-4"></i> เปลี่ยนรหัสผ่าน
    </button>
    <a href="<?= url('modules/users/profile.php') ?>" class="btn-ghost">ยกเลิก</a>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
