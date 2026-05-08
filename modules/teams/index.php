<?php
/**
 * File: modules/teams/index.php
 * Purpose: จัดการทีม/หน่วยงาน — list + create/edit/delete inline
 * RBAC: admin
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin']);

$page_title  = 'ทีม / หน่วยงาน';
$active_menu = 'teams';

// POST handler
if (is_post()) {
    csrf_require();
    $action = input('action');
    $id = input_int('id', 0);

    if ($action === 'create' || $action === 'update') {
        $code  = strtoupper(input('code'));
        $name  = input('name');
        $color = input('color', '#FF6B35');
        $icon  = input('icon', 'users');
        $desc  = input('description');
        $stat  = input_int('status', 1);

        if ($action === 'create') {
            $exists = Database::fetchValue("SELECT COUNT(*) FROM teams WHERE code = ?", [$code]);
            if ($exists) {
                flash_set('error', "รหัส {$code} มีอยู่แล้ว");
            } else {
                Database::insert(
                    "INSERT INTO teams (code, name, color, icon, description, status) VALUES (?,?,?,?,?,?)",
                    [$code, $name, $color, $icon, $desc ?: null, $stat]
                );
                audit_log('create_team', 'teams', null, null, compact('code','name'));
                flash_set('success', 'เพิ่มทีมเรียบร้อย');
            }
        } else {
            Database::execute(
                "UPDATE teams SET code=?, name=?, color=?, icon=?, description=?, status=? WHERE id=?",
                [$code, $name, $color, $icon, $desc ?: null, $stat, $id]
            );
            audit_log('update_team', 'teams', $id, null, compact('code','name'));
            flash_set('success', 'บันทึกการแก้ไขเรียบร้อย');
        }
    } elseif ($action === 'delete') {
        $userCount = (int) Database::fetchValue("SELECT COUNT(*) FROM users WHERE team_id = ?", [$id]);
        $assignCount = (int) Database::fetchValue("SELECT COUNT(*) FROM item_assignments WHERE team_id = ?", [$id]);
        if ($userCount > 0 || $assignCount > 0) {
            flash_set('error', "ไม่สามารถลบ — มีผู้ใช้ {$userCount} คน และ assignment {$assignCount} รายการ");
        } else {
            Database::execute("DELETE FROM teams WHERE id = ?", [$id]);
            audit_log('delete_team', 'teams', $id);
            flash_set('success', 'ลบทีมเรียบร้อย');
        }
    }
    redirect('modules/teams/index.php');
}

$teams = Database::fetchAll("
    SELECT t.*,
           (SELECT COUNT(*) FROM users u WHERE u.team_id = t.id)         AS member_count,
           (SELECT COUNT(*) FROM item_assignments ia WHERE ia.team_id = t.id) AS task_count
    FROM teams t ORDER BY t.id
");

include INCLUDES_PATH . '/header.php';
?>

<div class="mb-4 flex items-center justify-between gap-2 flex-wrap">
  <div>
    <h1 class="text-xl lg:text-2xl font-bold">ทีม / หน่วยงาน</h1>
    <p class="text-sm text-muted-c"><?= count($teams) ?> ทีม</p>
  </div>
  <button onclick="openTeamModal()" class="btn-primary text-sm flex items-center gap-1">
    <i data-lucide="plus" class="w-4 h-4"></i> เพิ่มทีม
  </button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
  <?php foreach ($teams as $t): ?>
    <div class="glass-card p-4 hover:border-strong-c">
      <div class="flex items-start gap-3 mb-3">
        <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background: <?= e($t['color']) ?>22; border: 2px solid <?= e($t['color']) ?>55;">
          <i data-lucide="<?= e($t['icon']) ?>" class="w-6 h-6" style="color: <?= e($t['color']) ?>;"></i>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 mb-0.5">
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                  style="background: <?= e($t['color']) ?>22; color: <?= e($t['color']) ?>;">
              <?= e($t['code']) ?>
            </span>
            <?php if (!$t['status']): ?><span class="text-[10px] text-muted-c">ปิดใช้งาน</span><?php endif; ?>
          </div>
          <div class="text-sm font-bold leading-tight"><?= e($t['name']) ?></div>
        </div>
        <button class="text-muted-c hover:text-primary"
                onclick='openTeamModal(<?= json_encode($t, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>
          <i data-lucide="edit-2" class="w-4 h-4"></i>
        </button>
      </div>
      <?php if (!empty($t['description'])): ?>
        <p class="text-[12px] text-muted-c line-clamp-2 mb-3"><?= e($t['description']) ?></p>
      <?php endif; ?>
      <div class="flex items-center gap-3 text-[11px] text-muted-c pt-3 border-t border-c">
        <span class="flex items-center gap-1"><i data-lucide="users" class="w-3 h-3"></i> <?= (int)$t['member_count'] ?> คน</span>
        <span class="flex items-center gap-1"><i data-lucide="check-square" class="w-3 h-3"></i> <?= (int)$t['task_count'] ?> งาน</span>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Modal -->
<div id="teamModal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/40" onclick="closeTeamModal()"></div>
  <div class="absolute inset-x-0 bottom-0 lg:inset-0 lg:flex lg:items-center lg:justify-center p-4">
    <div class="glass-strong rounded-2xl p-5 max-w-md mx-auto w-full" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));">
      <div class="flex items-center justify-between mb-4">
        <h3 id="teamModalTitle" class="text-base font-bold">เพิ่มทีม</h3>
        <button onclick="closeTeamModal()" class="text-muted-c"><i data-lucide="x" class="w-4 h-4"></i></button>
      </div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="modalAction" value="create">
        <input type="hidden" name="id" id="modalId" value="">

        <div class="grid grid-cols-2 gap-2 mb-3">
          <div>
            <label class="field-label">รหัส *</label>
            <input type="text" name="code" id="f_code" class="input font-mono" required maxlength="20">
          </div>
          <div>
            <label class="field-label">สถานะ</label>
            <select name="status" id="f_status" class="input">
              <option value="1">ใช้งาน</option><option value="0">ปิด</option>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label class="field-label">ชื่อทีม *</label>
          <input type="text" name="name" id="f_name" class="input" required>
        </div>

        <div class="grid grid-cols-2 gap-2 mb-3">
          <div>
            <label class="field-label">สี</label>
            <input type="color" name="color" id="f_color" class="input h-10" value="#FF6B35">
          </div>
          <div>
            <label class="field-label">Icon</label>
            <select name="icon" id="f_icon" class="input">
              <?php foreach (['users','briefcase','monitor','megaphone','warehouse','wrench','shield','dollar-sign','utensils','truck'] as $ic): ?>
                <option value="<?= $ic ?>"><?= $ic ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="mb-4">
          <label class="field-label">คำอธิบาย</label>
          <textarea name="description" id="f_desc" class="input" rows="2"></textarea>
        </div>

        <div class="flex gap-2">
          <button type="submit" class="btn-primary flex-1">บันทึก</button>
          <button type="submit" name="action" value="delete" id="deleteBtn"
                  class="btn-ghost hidden" style="color: var(--danger); border-color: rgba(239,68,68,.4);"
                  data-confirm="ลบทีมนี้ถาวร?"><i data-lucide="trash-2" class="w-4 h-4 inline-block"></i> ลบ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openTeamModal(team) {
  const m = document.getElementById('teamModal');
  document.getElementById('modalAction').value = team ? 'update' : 'create';
  document.getElementById('teamModalTitle').textContent = team ? 'แก้ไขทีม' : 'เพิ่มทีม';
  document.getElementById('modalId').value = team?.id || '';
  document.getElementById('f_code').value = team?.code || '';
  document.getElementById('f_name').value = team?.name || '';
  document.getElementById('f_color').value = team?.color || '#FF6B35';
  document.getElementById('f_icon').value = team?.icon || 'users';
  document.getElementById('f_desc').value = team?.description || '';
  document.getElementById('f_status').value = team?.status ?? 1;
  document.getElementById('deleteBtn').classList.toggle('hidden', !team);
  m.classList.remove('hidden');
  CheckMate.refreshIcons();
}
function closeTeamModal() { document.getElementById('teamModal').classList.add('hidden'); }
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
