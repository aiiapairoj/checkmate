<?php
/**
 * File: modules/users/profile.php
 * Purpose: หน้าโปรไฟล์ของตัวเอง (ทุก role แก้ของตัวเองได้)
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$user = current_user();
$page_title  = 'โปรไฟล์ของฉัน';
$active_menu = '';
$errors = [];

if (is_post()) {
    csrf_require();
    $full_name = input('full_name');
    $email     = input('email');
    $phone     = input('phone');
    $line_uid  = input('line_user_id');

    if (mb_strlen($full_name) < 2) $errors[] = 'ชื่อ-สกุลสั้นเกินไป';

    if (empty($errors)) {
        Database::execute(
            "UPDATE users SET full_name=?, email=?, phone=?, line_user_id=? WHERE id=?",
            [$full_name, $email ?: null, $phone ?: null, $line_uid ?: null, $user['id']]
        );
        unset($_SESSION['_user_cache']);
        $_SESSION['full_name'] = $full_name;
        audit_log('update_profile', 'users', $user['id']);
        flash_set('success', 'บันทึกโปรไฟล์เรียบร้อย');
        redirect('modules/users/profile.php');
    }
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4">
  <h1 class="text-xl lg:text-2xl font-bold">โปรไฟล์ของฉัน</h1>
  <p class="text-sm text-muted-c">ข้อมูลส่วนบุคคล</p>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error mb-4"><i data-lucide="alert-circle" class="w-4 h-4"></i>
    <div><?= implode('<br>', array_map('e', $errors)) ?></div>
  </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

  <!-- Profile card -->
  <div class="glass-card p-5 text-center">
    <div class="w-24 h-24 rounded-2xl mx-auto mb-3 flex items-center justify-center text-4xl font-bold text-white"
         style="background: var(--gradient-primary); box-shadow: 0 12px 32px rgba(255,107,53,.4);">
      <?= e(mb_substr($user['full_name'], 0, 1, 'UTF-8')) ?>
    </div>
    <div class="text-base font-bold"><?= e($user['full_name']) ?></div>
    <div class="text-[12px] text-muted-c mb-2">@<?= e($user['username']) ?></div>
    <?= role_badge($user['role']) ?>
    <?php if (!empty($user['team_name'])): ?>
      <div class="mt-3 text-xs">
        <span class="text-muted-c">ทีม:</span>
        <span class="font-semibold" style="color: <?= e($user['team_color']) ?>;">
          <?= e($user['team_name']) ?>
        </span>
      </div>
    <?php endif; ?>

    <a href="<?= url('modules/users/change_password.php') ?>"
       class="btn-ghost w-full mt-4 text-sm flex items-center justify-center gap-2">
      <i data-lucide="key" class="w-4 h-4"></i> เปลี่ยนรหัสผ่าน
    </a>
  </div>

  <!-- Edit form (2 cols) -->
  <form method="post" class="glass-card p-5 lg:col-span-2">
    <?= csrf_field() ?>
    <h2 class="text-base font-bold mb-4">แก้ไขข้อมูล</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
      <div>
        <label class="field-label">ชื่อผู้ใช้</label>
        <input type="text" class="input bg-surface" value="<?= e($user['username']) ?>" disabled>
      </div>
      <div>
        <label class="field-label">ชื่อ-สกุล *</label>
        <input type="text" name="full_name" class="input" required value="<?= e($user['full_name']) ?>">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
      <div><label class="field-label">อีเมล</label>
        <input type="email" name="email" class="input" value="<?= e($user['email']) ?>"></div>
      <div><label class="field-label">โทรศัพท์</label>
        <input type="tel" name="phone" class="input" value="<?= e($user['phone']) ?>"></div>
    </div>

    <div class="mb-4">
      <label class="field-label">
        LINE User ID
        <span class="text-[10px] text-muted-c font-normal">(สำหรับรับการแจ้งเตือน)</span>
      </label>
      <input type="text" name="line_user_id" class="input font-mono" value="<?= e($user['line_user_id']) ?>"
             placeholder="Uxxxxxxxxxxxxxxxxxxxxxxxxxxx">
    </div>

    <div class="pt-3 border-t border-c">
      <button type="submit" class="btn-primary flex items-center gap-2">
        <i data-lucide="save" class="w-4 h-4"></i> บันทึก
      </button>
    </div>
  </form>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
