<?php
/**
 * File: modules/projects/view.php
 * Purpose: หน้ารายละเอียดโครงการ — แสดง 3 views (Card / Accordion / Kanban)
 *          AJAX toggle item, update progress
 * RBAC: ทุก role
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_login();

$project_id = input_int('id', 0);
$view_mode  = input('view', 'cards');   // cards | accordion | kanban
if (!in_array($view_mode, ['cards','accordion','kanban'], true)) $view_mode = 'cards';

if ($project_id <= 0) {
    flash_set('error', 'ไม่พบโครงการ');
    redirect('modules/projects/index.php');
}

// ดึงโครงการ
$project = Database::fetchOne("
    SELECT p.*, vs.total_items, vs.done_count, vs.doing_count, vs.todo_count, vs.progress_percent
    FROM projects p
    LEFT JOIN v_project_stats vs ON vs.project_id = p.id
    WHERE p.id = ?
", [$project_id]);

if (!$project) {
    flash_set('error', 'ไม่พบโครงการนี้ในระบบ');
    redirect('modules/projects/index.php');
}

$page_title  = $project['name'];
$active_menu = 'projects';

// ดึง categories + items + assigned teams
$categories = Database::fetchAll("
    SELECT * FROM categories WHERE project_id = ? ORDER BY sort_order, id
", [$project_id]);

// ดึง items แต่ละหมวด
$items_by_cat = [];
$all_items = Database::fetchAll("
    SELECT ci.*, c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
           GROUP_CONCAT(DISTINCT t.id ORDER BY t.id SEPARATOR ',')      AS team_ids,
           GROUP_CONCAT(DISTINCT t.code ORDER BY t.id SEPARATOR ',')    AS team_codes,
           GROUP_CONCAT(DISTINCT t.name ORDER BY t.id SEPARATOR '||')   AS team_names,
           GROUP_CONCAT(DISTINCT t.color ORDER BY t.id SEPARATOR ',')   AS team_colors
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    LEFT JOIN item_assignments ia ON ia.item_id = ci.id
    LEFT JOIN teams t ON t.id = ia.team_id
    WHERE c.project_id = ?
    GROUP BY ci.id
    ORDER BY c.sort_order, ci.sort_order, ci.id
", [$project_id]);

foreach ($all_items as $it) {
    $items_by_cat[$it['category_id']][] = $it;
}

// ดึงทีมทั้งหมดที่ปรากฏในโครงการนี้
$teams_in_project = Database::fetchAll("
    SELECT DISTINCT t.*
    FROM teams t
    JOIN item_assignments ia ON ia.team_id = t.id
    JOIN checklist_items ci  ON ci.id = ia.item_id
    JOIN categories c        ON c.id = ci.category_id
    WHERE c.project_id = ? AND t.status = 1
    ORDER BY t.id
", [$project_id]);

// ใช้สำหรับ Kanban — group items by status
$items_by_status = ['todo' => [], 'doing' => [], 'done' => []];
foreach ($all_items as $it) {
    $items_by_status[$it['status']][] = $it;
}

// helpers สำหรับ render
function render_team_badges(array $item, bool $sm = false): string
{
    if (empty($item['team_codes'])) return '';
    $codes  = explode(',', $item['team_codes']);
    $names  = explode('||', $item['team_names'] ?? '');
    $colors = explode(',', $item['team_colors'] ?? '');
    $sz = $sm ? 'text-[9px] px-1.5 py-0.5' : 'text-[10px] px-2 py-0.5';
    $out = '';
    foreach ($codes as $i => $c) {
        $clr = $colors[$i] ?? '#FF6B35';
        $out .= '<span class="font-bold rounded-full ' . $sz . '" style="background: '
              . htmlspecialchars($clr) . '22; color: ' . htmlspecialchars($clr)
              . '; border: 1px solid ' . htmlspecialchars($clr) . '55;">' . htmlspecialchars($c) . '</span> ';
    }
    return $out;
}

function render_item_meta(array $item): string
{
    $out = '';
    if (!empty($item['quantity_label'])) {
        if (!empty($item['quantity_target']) && $item['quantity_target'] > 0) {
            $cur = (int)$item['quantity_current'];
            $tot = (int)$item['quantity_target'];
            $color = ($cur >= $tot) ? 'var(--success)' : 'var(--primary)';
            $out .= '<span class="font-semibold" style="color:' . $color . ';">📦 '
                  . htmlspecialchars($item['quantity_label']) . '</span>';
        } else {
            $out .= '<span class="text-muted-c">📦 ' . htmlspecialchars($item['quantity_label']) . '</span>';
        }
    }
    if (!empty($item['deadline'])) {
        $out .= ' <span class="text-muted-c flex items-center gap-1">';
        $out .= '<i data-lucide="calendar" class="w-3 h-3"></i> ';
        $out .= htmlspecialchars(thaiDate($item['deadline'], 'short'));
        $out .= '</span>';
    }
    return $out;
}

include INCLUDES_PATH . '/header.php';
?>

<!-- ============ PROJECT HEADER ============ -->
<div class="glass-card p-4 mb-4">
  <div class="flex items-start gap-3 mb-3">
    <div class="w-2 h-14 rounded-full flex-shrink-0" style="background: <?= e($project['cover_color']) ?>;"></div>
    <div class="flex-1 min-w-0">
      <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
        <span class="text-[10px] text-muted-c font-mono"><?= e($project['code']) ?></span>
        <?php $st = statusLabel($project['status']); ?>
        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
      </div>
      <h1 class="text-lg lg:text-xl font-bold leading-tight"><?= e($project['name']) ?></h1>
      <?php if (!empty($project['description'])): ?>
        <p class="text-xs text-muted-c mt-1 line-clamp-2"><?= e($project['description']) ?></p>
      <?php endif; ?>
    </div>
    <?php if (can('edit_project')): ?>
      <a href="<?= url('modules/projects/edit.php?id=' . (int)$project['id']) ?>"
         class="w-9 h-9 rounded-xl glass-card flex items-center justify-center flex-shrink-0">
        <i data-lucide="settings" class="w-4 h-4"></i>
      </a>
    <?php endif; ?>
  </div>

  <!-- Project meta -->
  <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-[12px] text-secondary-c mb-3 pt-3 border-t border-c">
    <?php if (!empty($project['location'])): ?>
      <span class="flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> <?= e($project['location']) ?></span>
    <?php endif; ?>
    <span class="flex items-center gap-1">
      <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i>
      Deadline: <?= e(thaiDate($project['deadline'], 'date_short')) ?>
      <span class="<?= e(deadlineClass($project['deadline'])) ?> ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold">
        <?= e(thaiTimeRemaining($project['deadline'])) ?>
      </span>
    </span>
    <?php if (!empty($project['event_date'])): ?>
      <span class="flex items-center gap-1"><i data-lucide="calendar-check" class="w-3.5 h-3.5"></i> วันงาน: <?= e(thaiDate($project['event_date'], 'date_short')) ?></span>
    <?php endif; ?>
  </div>

  <!-- Progress -->
  <?php $pct = (int)($project['progress_percent'] ?? 0); ?>
  <div class="grid grid-cols-4 gap-2 mb-3">
    <div class="text-center p-2 rounded-lg" style="background: var(--surface);">
      <div class="text-base font-bold text-gradient"><?= $pct ?>%</div>
      <div class="text-[10px] text-muted-c">รวม</div>
    </div>
    <div class="text-center p-2 rounded-lg" style="background: rgba(245,158,11,.12);">
      <div class="text-base font-bold" style="color: #D97706;"><?= (int)($project['todo_count'] ?? 0) ?></div>
      <div class="text-[10px] text-muted-c">รอ</div>
    </div>
    <div class="text-center p-2 rounded-lg" style="background: rgba(59,130,246,.12);">
      <div class="text-base font-bold" style="color: #2563EB;"><?= (int)($project['doing_count'] ?? 0) ?></div>
      <div class="text-[10px] text-muted-c">กำลังทำ</div>
    </div>
    <div class="text-center p-2 rounded-lg" style="background: rgba(16,185,129,.12);">
      <div class="text-base font-bold" style="color: #059669;"><?= (int)($project['done_count'] ?? 0) ?></div>
      <div class="text-[10px] text-muted-c">เสร็จ</div>
    </div>
  </div>
  <div class="h-2 rounded-full overflow-hidden" style="background: var(--border);">
    <div class="h-full rounded-full transition-all" style="width: <?= $pct ?>%; background: var(--gradient-primary);"></div>
  </div>
</div>

<!-- ============ VIEW SWITCHER ============ -->
<div class="glass-card p-1 mb-4 flex gap-1">
  <?php
  $views = [
      'cards'     => ['icon' => 'layout-grid', 'label' => 'การ์ด'],
      'accordion' => ['icon' => 'list',        'label' => 'หมวดหมู่'],
      'kanban'    => ['icon' => 'kanban',      'label' => 'สถานะ'],
  ];
  foreach ($views as $key => $v):
      $isActive = $view_mode === $key;
      $url = '?id=' . (int)$project_id . '&view=' . $key; ?>
    <a href="<?= e($url) ?>"
       class="tab-btn flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-semibold flex items-center justify-center gap-1.5 <?= $isActive ? 'active' : '' ?>">
      <i data-lucide="<?= e($v['icon']) ?>" class="w-4 h-4"></i>
      <span><?= e($v['label']) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<!-- ============ FILTER CHIPS (เฉพาะ cards view) ============ -->
<?php if ($view_mode === 'cards'): ?>
<div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 mb-3 -mx-3 px-3 lg:mx-0 lg:px-0">
  <button data-filter="all" class="filter-chip chip active px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap">
    ทั้งหมด <span class="opacity-70 ml-0.5"><?= count($all_items) ?></span>
  </button>
  <button data-filter="todo" class="filter-chip chip px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap">
    <span class="inline-block w-1.5 h-1.5 rounded-full mr-1" style="background:#F59E0B;"></span>
    รอ <span class="opacity-70 ml-0.5"><?= count($items_by_status['todo']) ?></span>
  </button>
  <button data-filter="doing" class="filter-chip chip px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap">
    <span class="inline-block w-1.5 h-1.5 rounded-full mr-1" style="background:#3B82F6;"></span>
    กำลังทำ <span class="opacity-70 ml-0.5"><?= count($items_by_status['doing']) ?></span>
  </button>
  <button data-filter="done" class="filter-chip chip px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap">
    <span class="inline-block w-1.5 h-1.5 rounded-full mr-1" style="background:#10B981;"></span>
    เสร็จ <span class="opacity-70 ml-0.5"><?= count($items_by_status['done']) ?></span>
  </button>
  <?php foreach ($teams_in_project as $t): ?>
    <button data-filter="team-<?= (int)$t['id'] ?>" class="filter-chip chip px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap">
      <i data-lucide="<?= e($t['icon']) ?>" class="w-3 h-3 inline-block mr-0.5"></i>
      <?= e($t['code']) ?>
    </button>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ============ VIEW 1: CARDS ============ -->
<?php if ($view_mode === 'cards'): ?>
<div id="view-cards" class="view-fade">
  <?php foreach ($categories as $cat):
    $cat_items = $items_by_cat[$cat['id']] ?? [];
    if (empty($cat_items)) continue; ?>

    <div class="flex items-center justify-between px-1 mb-2 mt-4 first:mt-0">
      <div class="flex items-center gap-2">
        <i data-lucide="<?= e($cat['icon']) ?>" class="w-4 h-4" style="color: <?= e($cat['color']) ?>;"></i>
        <span class="text-sm font-semibold"><?= e($cat['name']) ?></span>
        <span class="text-xs text-muted-c">(<?= count($cat_items) ?>)</span>
      </div>
    </div>

    <div class="space-y-2.5">
      <?php foreach ($cat_items as $item):
        $is_done = $item['status'] === 'done';
        $teams_csv = $item['team_ids'] ?: '';
        $border_style = !empty($item['warning_flag']) ? 'border-color: rgba(239,68,68,.35);' : ''; ?>

        <div id="item-<?= (int)$item['id'] ?>"
             class="checklist-item glass-card p-3.5 <?= $is_done ? 'item-checked' : '' ?>"
             data-item-id="<?= (int)$item['id'] ?>"
             data-status="<?= e($item['status']) ?>"
             data-teams="<?= e($teams_csv) ?>"
             style="<?= $border_style ?>">
          <div class="flex items-start gap-3">
            <button class="check-circle <?= $is_done ? 'checked' : '' ?>"
                    data-toggle-item="<?= (int)$item['id'] ?>"
                    aria-label="เช็ครายการ">
              <i data-lucide="check" class="ico w-4 h-4"></i>
            </button>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2 mb-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <?php if (!empty($item['item_no'])): ?>
                    <div class="text-[10px] text-muted-c font-medium font-mono"><?= e($item['item_no']) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($item['warning_flag']) && !empty($item['warning_text'])): ?>
                    <span class="pill-warn text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                      <i data-lucide="alert-triangle" class="w-3 h-3"></i> <?= e($item['warning_text']) ?>
                    </span>
                  <?php endif; ?>
                  <?php if ($item['priority'] === 'urgent'): ?>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                          style="background: rgba(220,38,38,.15); color: #DC2626;">🔥 ด่วน</span>
                  <?php endif; ?>
                </div>
                <div class="flex items-center gap-1 flex-wrap justify-end">
                  <?= render_team_badges($item) ?>
                </div>
              </div>
              <div class="item-text text-sm font-medium leading-snug"><?= e($item['detail']) ?></div>
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 mt-2 text-[11px]">
                <?= render_item_meta($item) ?>
                <?php if (!empty($item['deadline'])): ?>
                  <span class="<?= e(deadlineClass($item['deadline'])) ?> px-1.5 py-0.5 rounded font-semibold text-[10px]">
                    <?= e(thaiTimeRemaining($item['deadline'])) ?>
                  </span>
                <?php endif; ?>
              </div>
              <?php if (!empty($item['remark'])): ?>
                <div class="mt-2 text-[11px] text-muted-c flex items-start gap-1.5 p-2 rounded-lg"
                     style="background: var(--surface);">
                  <i data-lucide="message-square" class="w-3 h-3 flex-shrink-0 mt-0.5"></i>
                  <span class="whitespace-pre-line"><?= e($item['remark']) ?></span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ============ VIEW 2: ACCORDION ============ -->
<?php if ($view_mode === 'accordion'): ?>
<div id="view-accordion" class="view-fade">
  <?php foreach ($categories as $idx => $cat):
    $cat_items = $items_by_cat[$cat['id']] ?? [];
    $cat_done  = count(array_filter($cat_items, fn($i) => $i['status'] === 'done'));
    $cat_total = count($cat_items);
    $cat_pct   = pct($cat_done, $cat_total); ?>

    <div class="acc glass-card mb-3 overflow-hidden <?= $idx === 0 ? 'acc-open' : '' ?>">
      <button class="acc-header w-full p-3.5 flex items-center gap-3 text-left">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
             style="background: <?= e($cat['color']) ?>22; border: 1px solid <?= e($cat['color']) ?>55;">
          <i data-lucide="<?= e($cat['icon']) ?>" class="w-5 h-5" style="color: <?= e($cat['color']) ?>;"></i>
        </div>
        <div class="flex-1 min-w-0">
          <div class="text-sm font-bold mb-1"><?= e($cat['name']) ?></div>
          <div class="flex items-center gap-2">
            <div class="flex-1 h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
              <div class="h-full rounded-full" style="width: <?= $cat_pct ?>%; background: var(--gradient-primary);"></div>
            </div>
            <div class="text-[11px] text-muted-c font-semibold whitespace-nowrap"><?= $cat_done ?>/<?= $cat_total ?></div>
          </div>
        </div>
        <i data-lucide="chevron-down" class="w-4 h-4 text-muted-c acc-chev flex-shrink-0"></i>
      </button>

      <div class="acc-content">
        <div class="px-3.5 pb-3.5 pt-1 border-t border-c">
          <?php foreach ($cat_items as $item):
            $is_done = $item['status'] === 'done'; ?>
            <div class="checklist-item flex items-start gap-3 py-2.5 border-b border-c last:border-b-0 <?= $is_done ? 'item-checked' : '' ?>"
                 data-item-id="<?= (int)$item['id'] ?>" data-status="<?= e($item['status']) ?>">
              <button class="check-circle sm <?= $is_done ? 'checked' : '' ?>"
                      data-toggle-item="<?= (int)$item['id'] ?>"
                      aria-label="เช็ครายการ">
                <i data-lucide="check" class="ico w-3 h-3"></i>
              </button>
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
                  <?php if (!empty($item['item_no'])): ?>
                    <span class="text-[10px] text-muted-c font-mono"><?= e($item['item_no']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($item['warning_flag'])): ?>
                    <span class="pill-warn text-[9px] font-bold px-1.5 py-0.5 rounded flex items-center gap-1">
                      <i data-lucide="alert-triangle" class="w-2.5 h-2.5"></i> <?= e($item['warning_text']) ?>
                    </span>
                  <?php endif; ?>
                </div>
                <div class="item-text text-[13px] leading-snug font-medium"><?= e($item['detail']) ?></div>
                <div class="flex items-center gap-2 mt-1 text-[10px]">
                  <?php if (!empty($item['quantity_label'])): ?>
                    <span style="color: var(--primary);">📦 <?= e($item['quantity_label']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($item['deadline'])): ?>
                    <span class="text-muted-c"><?= e(thaiDate($item['deadline'], 'short')) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="flex flex-col items-end gap-0.5 flex-shrink-0">
                <?= render_team_badges($item, true) ?>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (empty($cat_items)): ?>
            <div class="text-center text-muted-c text-sm py-6">ยังไม่มีรายการในหมวดนี้</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ============ VIEW 3: KANBAN ============ -->
<?php if ($view_mode === 'kanban'): ?>
<div id="view-kanban" class="view-fade -mx-3 lg:mx-0">

  <!-- Mobile: scroll-snap horizontal | Desktop: 3-col grid -->
  <div class="kanban-scroll flex gap-3 overflow-x-auto no-scrollbar px-3 pb-2 lg:grid lg:grid-cols-3 lg:overflow-visible lg:px-0">

    <?php
    $kanban_columns = [
        'todo'  => ['label' => 'รอดำเนินการ',    'color' => '#F59E0B', 'pill' => 'pill-todo'],
        'doing' => ['label' => 'กำลังดำเนินการ',  'color' => '#3B82F6', 'pill' => 'pill-doing'],
        'done'  => ['label' => 'เสร็จแล้ว',       'color' => '#10B981', 'pill' => 'pill-done'],
    ];
    foreach ($kanban_columns as $st_key => $col):
      $col_items = $items_by_status[$st_key] ?? []; ?>

      <div class="kanban-col flex-shrink-0 w-[85%] sm:w-[60%] lg:w-auto">
        <div class="glass-card p-3">
          <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full <?= $st_key === 'doing' ? 'animate-pulse' : '' ?>"
                    style="background: <?= e($col['color']) ?>;"></span>
              <div class="text-sm font-bold"><?= e($col['label']) ?></div>
            </div>
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full <?= e($col['pill']) ?>"><?= count($col_items) ?></span>
          </div>

          <div class="space-y-2 max-h-[60vh] lg:max-h-none overflow-y-auto no-scrollbar">
            <?php foreach ($col_items as $item):
              $cat_color = $item['category_color'] ?? '#FF6B35'; ?>
              <div class="checklist-item glass-strong rounded-xl p-3"
                   style="border-left: 3px solid <?= e($col['color']) ?>;"
                   data-item-id="<?= (int)$item['id'] ?>" data-status="<?= e($item['status']) ?>">
                <div class="flex items-center justify-between mb-1.5 gap-1">
                  <div class="flex items-center gap-1 flex-wrap">
                    <?= render_team_badges($item, true) ?>
                  </div>
                  <?php if ($st_key === 'done'): ?>
                    <i data-lucide="check-circle-2" class="w-4 h-4" style="color: <?= e($col['color']) ?>;"></i>
                  <?php elseif (!empty($item['warning_flag'])): ?>
                    <span class="pill-warn text-[9px] font-bold px-1.5 py-0.5 rounded flex items-center gap-1">
                      <i data-lucide="alert-triangle" class="w-2.5 h-2.5"></i> <?= e($item['warning_text']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-[10px] text-muted-c font-mono"><?= e($item['item_no']) ?></span>
                  <?php endif; ?>
                </div>
                <div class="text-[13px] font-medium leading-snug mb-2 <?= $st_key === 'done' ? 'line-through opacity-80' : '' ?>">
                  <?php if ($st_key !== 'done' && !empty($item['item_no'])): ?>
                    <span class="text-muted-c font-mono text-[10px] mr-1"><?= e($item['item_no']) ?></span>
                  <?php endif; ?>
                  <?= e($item['detail']) ?>
                </div>

                <?php if ($st_key === 'doing' && !empty($item['quantity_target']) && (int)$item['quantity_target'] > 0):
                  $cur = (int)$item['quantity_current'];
                  $tot = (int)$item['quantity_target'];
                  $p   = pct($cur, $tot); ?>
                  <div class="mb-1.5">
                    <div class="flex items-center justify-between text-[10px] mb-1">
                      <span class="text-muted-c">ความคืบหน้า</span>
                      <span class="font-semibold" style="color: var(--primary);"><?= $cur ?> / <?= $tot ?> <?= e($item['unit']) ?></span>
                    </div>
                    <div class="h-1.5 rounded-full overflow-hidden" style="background: var(--border);">
                      <div class="h-full rounded-full" style="width: <?= $p ?>%; background: var(--gradient-primary);"></div>
                    </div>
                  </div>
                <?php endif; ?>

                <div class="flex items-center justify-between text-[10px] mt-2">
                  <?php if ($st_key === 'done' && !empty($item['completed_at'])): ?>
                    <span class="text-muted-c">เสร็จเมื่อ <?= e(thaiDate($item['completed_at'], 'short')) ?></span>
                  <?php elseif (!empty($item['deadline'])): ?>
                    <span class="text-muted-c flex items-center gap-1">
                      <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                      <?= e(thaiDate($item['deadline'], 'short')) ?>
                    </span>
                    <?php $cls = deadlineClass($item['deadline']);
                    if ($cls && $st_key !== 'done'): ?>
                      <span class="<?= e($cls) ?> px-1.5 py-0.5 rounded font-semibold">
                        <?= e(thaiTimeRemaining($item['deadline'])) ?>
                      </span>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>

                <?php if ($st_key !== 'done' && can('toggle_item', $item)): ?>
                  <button class="mt-2 w-full text-[11px] py-1.5 rounded-lg font-medium border border-c hover:border-strong-c flex items-center justify-center gap-1"
                          data-toggle-item="<?= (int)$item['id'] ?>">
                    <i data-lucide="check" class="w-3 h-3"></i> ทำเครื่องหมายว่าเสร็จ
                  </button>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>

            <?php if (empty($col_items)): ?>
              <div class="text-center text-muted-c text-xs py-6">ไม่มีรายการ</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Mobile page indicator -->
  <div class="lg:hidden flex items-center justify-center gap-1.5 mt-3">
    <span class="w-6 h-1 rounded-full" style="background: var(--primary);"></span>
    <span class="w-1 h-1 rounded-full" style="background: var(--border-strong);"></span>
    <span class="w-1 h-1 rounded-full" style="background: var(--border-strong);"></span>
  </div>
</div>
<?php endif; ?>

<!-- ============ FAB (add item) ============ -->
<?php if (can('create_item')): ?>
  <a href="<?= url('modules/items/create.php?project_id=' . (int)$project_id) ?>"
     class="fab" aria-label="เพิ่มรายการ">
    <i data-lucide="plus" class="w-6 h-6"></i>
  </a>
<?php endif; ?>

<!-- ============ INLINE JS for this page ============ -->
<script>
(function(){
  // Toggle item via AJAX
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-toggle-item]');
    if (!btn) return;

    const itemId = btn.getAttribute('data-toggle-item');
    const card = btn.closest('.checklist-item');
    if (!card) return;

    // Optimistic UI
    btn.classList.add('loading');
    const wasChecked = card.classList.contains('item-checked');

    try {
      const json = await CheckMate.post('<?= url('api/toggle_item.php') ?>', { id: itemId });
      if (!json.ok) throw new Error(json.error || 'ผิดพลาด');

      // Update UI ตามสถานะใหม่
      if (json.status === 'done') {
        card.classList.add('item-checked');
        const cc = card.querySelector('.check-circle');
        if (cc) cc.classList.add('checked');
        CheckMate.toast('ทำเครื่องหมายว่าเสร็จแล้ว ✓', 'success');
      } else {
        card.classList.remove('item-checked');
        const cc = card.querySelector('.check-circle');
        if (cc) cc.classList.remove('checked');
        CheckMate.toast('ยกเลิกการเช็ค', 'info');
      }
      card.dataset.status = json.status;

      // อัปเดต progress (ถ้าหน้านี้แสดง progress ring)
      if (json.project_progress != null) {
        // reload หน้า kanban เพราะต้องย้าย card ข้ามคอลัมน์
        if ('<?= $view_mode ?>' === 'kanban') {
          setTimeout(() => location.reload(), 600);
        }
      }
    } catch (err) {
      CheckMate.toast(err.message || 'เชื่อมต่อไม่ได้', 'error');
      // revert
      if (!wasChecked) card.classList.remove('item-checked');
    } finally {
      btn.classList.remove('loading');
    }
  });

  // Accordion toggle
  document.querySelectorAll('.acc-header').forEach(h => {
    h.addEventListener('click', () => {
      h.parentElement.classList.toggle('acc-open');
    });
  });

  // Filter chips (Cards view)
  const chips = document.querySelectorAll('.filter-chip');
  chips.forEach(chip => {
    chip.addEventListener('click', () => {
      chips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      const f = chip.dataset.filter;
      document.querySelectorAll('.checklist-item').forEach(it => {
        if (f === 'all') { it.style.display = ''; return; }
        if (f.startsWith('team-')) {
          const teamId = f.split('-')[1];
          const teams = (it.dataset.teams || '').split(',');
          it.style.display = teams.includes(teamId) ? '' : 'none';
        } else {
          it.style.display = it.dataset.status === f ? '' : 'none';
        }
      });
    });
  });

  // Auto-scroll to anchor item if present
  if (location.hash && location.hash.startsWith('#item-')) {
    const target = document.querySelector(location.hash);
    if (target) {
      setTimeout(() => {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        target.style.animation = 'pulse 1s ease 3';
      }, 300);
    }
  }
})();
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
