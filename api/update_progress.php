<?php
/**
 * File: api/update_progress.php
 * Purpose: AJAX update quantity_current ของ item (เช่น ทำได้ 26/40 ตัว)
 * Method:  POST
 * Body:    id, quantity_current
 */
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if (!is_post()) {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}
csrf_require();

$item_id = input_int('id', 0);
$qty     = input_int('quantity_current', 0);

if ($item_id <= 0 || $qty < 0) {
    json_response(['ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง'], 400);
}

try {
    $item = Database::fetchOne("
        SELECT ci.*, c.project_id
        FROM checklist_items ci
        JOIN categories c ON c.id = ci.category_id
        WHERE ci.id = ?
    ", [$item_id]);

    if (!$item) json_response(['ok' => false, 'error' => 'ไม่พบรายการ'], 404);
    if (!can('update_progress', $item)) {
        json_response(['ok' => false, 'error' => 'ไม่มีสิทธิ์'], 403);
    }

    $target = (int)$item['quantity_target'];
    if ($target > 0 && $qty > $target) $qty = $target;

    // Auto status: ถ้า qty == target → done, qty > 0 → doing, qty == 0 → todo
    $newStatus = $item['status'];
    if ($target > 0) {
        if ($qty >= $target)      $newStatus = 'done';
        elseif ($qty > 0)         $newStatus = 'doing';
        else                      $newStatus = 'todo';
    }

    Database::execute("
        UPDATE checklist_items
        SET quantity_current = ?,
            status = ?,
            completed_at = CASE WHEN ? = 'done' THEN NOW() ELSE NULL END,
            completed_by = CASE WHEN ? = 'done' THEN ? ELSE NULL END
        WHERE id = ?
    ", [$qty, $newStatus, $newStatus, $newStatus, $_SESSION['user_id'], $item_id]);

    Database::execute("
        INSERT INTO item_logs (item_id, user_id, action, old_value, new_value)
        VALUES (?, ?, 'progress_update', ?, ?)
    ", [
        $item_id, $_SESSION['user_id'],
        json_encode(['quantity_current' => (int)$item['quantity_current']]),
        json_encode(['quantity_current' => $qty, 'status' => $newStatus]),
    ]);

    audit_log('update_progress', 'items', $item_id,
              ['qty' => (int)$item['quantity_current']],
              ['qty' => $qty, 'status' => $newStatus]);

    json_response([
        'ok' => true,
        'item_id' => $item_id,
        'quantity_current' => $qty,
        'quantity_target'  => $target,
        'status' => $newStatus,
    ]);
} catch (Throwable $e) {
    error_log('[update_progress] ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'เกิดข้อผิดพลาดในระบบ'], 500);
}
