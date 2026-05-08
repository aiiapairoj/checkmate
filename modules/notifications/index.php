<?php
/**
 * File: modules/notifications/index.php
 * Purpose: รายการ notification + mark as read
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$user = current_user();
$page_title  = 'การแจ้งเตือน';
$active_menu = '';

// Mark all as read
if (is_post() && input('action') === 'mark_all_read') {
    csrf_require();
    Database::execute("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL", [$user['id']]);
    flash_set('success', 'อัปเดตสถานะเรียบร้อย');
    redirect('modules/notifications/index.php');
}

// Mark single as read
if (input_int('mark_read') > 0) {
    Database::execute("UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ?",
        [input_int('mark_read'), $user['id']]);
}

$notifs = Database::fetchAll(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50",
    [$user['id']]
);

$unread = (int) Database::fetchValue(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL",
    [$user['id']]
);

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center justify-between gap-2">
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">การแจ้งเตือน</h1>
    <p class="text-sm text-muted-c">
      <?php if ($unread > 0): ?>
        <span class="font-semibold" style="color: var(--primary);"><?= $unread ?></span> ใหม่ จาก
      <?php endif; ?>
      <?= count($notifs) ?> ข้อความล่าสุด
    </p>
  </div>
  <?php if ($unread > 0): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read">
      <button class="btn-ghost text-sm flex items-center gap-1">
        <i data-lucide="check-check" class="w-4 h-4"></i> อ่านทั้งหมด
      </button>
    </form>
  <?php endif; ?>
</div>

<div class="glass-card divide-y divide-current overflow-hidden" style="border-color: var(--border);">
  <?php if (empty($notifs)): ?>
    <div class="p-10 text-center text-muted-c">
      <i data-lucide="bell-off" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
      <p>ยังไม่มีการแจ้งเตือน</p>
    </div>
  <?php else: ?>
    <?php foreach ($notifs as $n):
      $unread_class = $n['read_at'] ? '' : 'bg-surface';
      $type_color = match($n['type']) {
          'success' => '#10B981', 'warning' => '#F59E0B',
          'danger'  => '#EF4444', default => '#3B82F6',
      };
      $type_icon = match($n['type']) {
          'success' => 'check-circle-2', 'warning' => 'alert-triangle',
          'danger'  => 'alert-circle', default => 'info',
      };
      $href = ($n['link'] ?: '#') . (strpos($n['link'] ?? '', '?') !== false ? '&' : '?') . 'mark_read=' . (int)$n['id']; ?>
      <a href="<?= e($href) ?>"
         class="flex items-start gap-3 p-4 hover:bg-surface transition border-b border-c last:border-b-0 <?= $unread_class ?>">
        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0"
             style="background: <?= $type_color ?>22;">
          <i data-lucide="<?= $type_icon ?>" class="w-4 h-4" style="color: <?= $type_color ?>;"></i>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2 mb-0.5">
            <div class="text-sm font-semibold <?= $n['read_at'] ? '' : 'flex items-center gap-2' ?>">
              <?php if (!$n['read_at']): ?>
                <span class="w-2 h-2 rounded-full" style="background: var(--primary);"></span>
              <?php endif; ?>
              <?= e($n['title']) ?>
            </div>
            <span class="text-[10px] text-muted-c whitespace-nowrap flex-shrink-0">
              <?= e(thaiDate($n['created_at'], 'datetime')) ?>
            </span>
          </div>
          <p class="text-[13px] text-secondary-c"><?= nl2br(e($n['message'])) ?></p>
        </div>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
