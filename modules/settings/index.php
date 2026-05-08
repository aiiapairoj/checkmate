<?php
/**
 * File: modules/settings/index.php
 * Purpose: ตั้งค่าระบบ
 * RBAC: admin
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$page_title  = 'ตั้งค่าระบบ';
$active_menu = 'settings';

if (is_post()) {
    csrf_require();
    $allowed_keys = [
        'site_name', 'site_tagline', 'company_name',
        'items_per_page', 'reminder_days_before', 'default_view',
        'enable_line_notify', 'line_channel_token', 'line_channel_secret',
        'enable_email', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass',
    ];
    foreach ($allowed_keys as $k) {
        if (isset($_POST[$k])) {
            $val = clean($_POST[$k]);
            Database::execute(
                "INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                [$k, $val]
            );
        }
    }
    audit_log('update_settings', 'settings');
    flash_set('success', 'บันทึกการตั้งค่าเรียบร้อย');
    redirect('modules/settings/index.php');
}

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4">
  <h1 class="text-xl lg:text-2xl font-bold">ตั้งค่าระบบ</h1>
  <p class="text-sm text-muted-c">การตั้งค่าทั่วไปและการแจ้งเตือน</p>
</div>

<form method="post" class="space-y-4 max-w-3xl">
  <?= csrf_field() ?>

  <!-- General -->
  <div class="glass-card p-5">
    <h2 class="text-base font-bold mb-3 flex items-center gap-2">
      <i data-lucide="settings" class="w-4 h-4" style="color: var(--primary);"></i>
      ทั่วไป
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="field-label">ชื่อระบบ</label>
        <input type="text" name="site_name" class="input" value="<?= e(setting('site_name', SITE_NAME)) ?>">
      </div>
      <div>
        <label class="field-label">บริษัท</label>
        <input type="text" name="company_name" class="input" value="<?= e(setting('company_name', 'BUGpairoj Group')) ?>">
      </div>
      <div class="sm:col-span-2">
        <label class="field-label">คำขวัญ</label>
        <input type="text" name="site_tagline" class="input" value="<?= e(setting('site_tagline', SITE_TAGLINE)) ?>">
      </div>
      <div>
        <label class="field-label">รายการต่อหน้า</label>
        <input type="number" name="items_per_page" class="input" min="5" max="100" value="<?= e(setting('items_per_page', 20)) ?>">
      </div>
      <div>
        <label class="field-label">มุมมอง default</label>
        <select name="default_view" class="input">
          <?php $cur = setting('default_view', 'cards');
          foreach (['cards'=>'การ์ด','accordion'=>'หมวดหมู่','kanban'=>'สถานะ'] as $k=>$lb): ?>
            <option value="<?= $k ?>" <?= $cur===$k?'selected':'' ?>><?= e($lb) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <!-- LINE -->
  <div class="glass-card p-5">
    <h2 class="text-base font-bold mb-3 flex items-center gap-2">
      <i data-lucide="message-circle" class="w-4 h-4" style="color: #06C755;"></i>
      LINE Messaging API
    </h2>
    <div class="grid grid-cols-1 gap-3">
      <label class="flex items-center gap-2 cursor-pointer">
        <input type="checkbox" name="enable_line_notify" value="1"
               <?= setting('enable_line_notify') === '1' ? 'checked' : '' ?>>
        <span class="text-sm">เปิดใช้งานการแจ้งเตือน LINE</span>
      </label>
      <div>
        <label class="field-label">Channel Access Token</label>
        <input type="text" name="line_channel_token" class="input font-mono text-xs"
               value="<?= e(setting('line_channel_token')) ?>" placeholder="ดึงได้จาก LINE Developer Console">
      </div>
      <div>
        <label class="field-label">Channel Secret</label>
        <input type="text" name="line_channel_secret" class="input font-mono text-xs"
               value="<?= e(setting('line_channel_secret')) ?>" placeholder="สำหรับ verify webhook">
      </div>
      <div>
        <label class="field-label">เตือนล่วงหน้ากี่วันก่อน deadline</label>
        <input type="number" name="reminder_days_before" class="input" min="1" max="30"
               value="<?= e(setting('reminder_days_before', 3)) ?>">
      </div>
    </div>
  </div>

  <!-- SMTP -->
  <div class="glass-card p-5">
    <h2 class="text-base font-bold mb-3 flex items-center gap-2">
      <i data-lucide="mail" class="w-4 h-4" style="color: var(--primary);"></i>
      SMTP / Email
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <label class="flex items-center gap-2 cursor-pointer sm:col-span-2">
        <input type="checkbox" name="enable_email" value="1"
               <?= setting('enable_email') === '1' ? 'checked' : '' ?>>
        <span class="text-sm">เปิดใช้งาน Email</span>
      </label>
      <div>
        <label class="field-label">SMTP Host</label>
        <input type="text" name="smtp_host" class="input" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com">
      </div>
      <div>
        <label class="field-label">SMTP Port</label>
        <input type="number" name="smtp_port" class="input" value="<?= e(setting('smtp_port', 587)) ?>">
      </div>
      <div>
        <label class="field-label">SMTP User</label>
        <input type="text" name="smtp_user" class="input" value="<?= e(setting('smtp_user')) ?>">
      </div>
      <div>
        <label class="field-label">SMTP Password</label>
        <input type="password" name="smtp_pass" class="input" value="<?= e(setting('smtp_pass')) ?>">
      </div>
    </div>
  </div>

  <div class="flex gap-2 pt-2">
    <button type="submit" class="btn-primary flex items-center gap-2">
      <i data-lucide="save" class="w-4 h-4"></i> บันทึกการตั้งค่า
    </button>
  </div>
</form>

<?php include INCLUDES_PATH . '/footer.php'; ?>
