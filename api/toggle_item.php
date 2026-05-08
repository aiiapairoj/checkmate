<?php
/**
 * File: api/toggle_item.php
 * Purpose: AJAX endpoint — เปลี่ยนสถานะ item (todo/doing → done, done → todo)
 * Method:  POST
 * Headers: X-CSRF-Token
 * Body:    id (int)
 * Returns: JSON {ok, status, project_progress, message}
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if (!is_post()) {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

csrf_require();

$item_id = input_int('id', 0);
if ($item_id <= 0) {
    json_response(['ok' => false, 'error' => 'ID ไม่ถูกต้อง'], 400);
}

$pdo = Database::getInstance();
$user = current_user();

try {
    // ดึง item พร้อม project_id
    $item = Database::fetchOne("
        SELECT ci.*, c.project_id
        FROM checklist_items ci
        JOIN categories c ON c.id = ci.category_id
        WHERE ci.id = ?
    ", [$item_id]);

    if (!$item) {
        json_response(['ok' => false, 'error' => 'ไม่พบรายการนี้'], 404);
    }

    // ตรวจสอบสิทธิ์
    if (!can('toggle_item', $item)) {
        json_response(['ok' => false, 'error' => 'ไม่มีสิทธิ์เปลี่ยนแปลงรายการนี้'], 403);
    }

    // toggle: ถ้า done → todo, ถ้า todo/doing → done
    $oldStatus = $item['status'];
    $newStatus = $oldStatus === 'done' ? 'todo' : 'done';

    if ($newStatus === 'done') {
        Database::execute("
            UPDATE checklist_items
            SET status = 'done',
                completed_at = NOW(),
                completed_by = ?,
                quantity_current = COALESCE(quantity_target, quantity_current)
            WHERE id = ?
        ", [$user['id'], $item_id]);
    } else {
        Database::execute("
            UPDATE checklist_items
            SET status = 'todo',
                completed_at = NULL,
                completed_by = NULL
            WHERE id = ?
        ", [$item_id]);
    }

    // บันทึก item_logs
    Database::execute("
        INSERT INTO item_logs (item_id, user_id, action, old_value, new_value)
        VALUES (?, ?, 'status_change', ?, ?)
    ", [$item_id, $user['id'], $oldStatus, $newStatus]);

    // audit log
    audit_log('toggle_item', 'items', $item_id,
              ['status' => $oldStatus],
              ['status' => $newStatus]);

    // คำนวณ progress ใหม่ของโครงการ
    $stats = Database::fetchOne("
        SELECT total_items, done_count, progress_percent
        FROM v_project_stats
        WHERE project_id = ?
    ", [$item['project_id']]);

    json_response([
        'ok'                => true,
        'status'            => $newStatus,
        'item_id'           => $item_id,
        'message'           => $newStatus === 'done' ? 'ทำเครื่องหมายว่าเสร็จแล้ว' : 'ยกเลิกเครื่องหมายเสร็จ',
        'project_progress'  => $stats ? (int)$stats['progress_percent'] : null,
        'project_done'      => $stats ? (int)$stats['done_count'] : null,
        'project_total'     => $stats ? (int)$stats['total_items'] : null,
    ]);

} catch (Throwable $e) {
    error_log('[toggle_item] ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'เกิดข้อผิดพลาดในระบบ'], 500);
}
