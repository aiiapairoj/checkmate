<?php
/**
 * File: modules/reports/export.php
 * Purpose: ส่งออก CSV (UTF-8 BOM สำหรับ Excel ภาษาไทย)
 * RBAC: admin, manager
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_role(['admin','manager']);

$project_id = input_int('project_id', 0);

$where  = $project_id > 0 ? "WHERE c.project_id = ?" : "";
$params = $project_id > 0 ? [$project_id] : [];

$rows = Database::fetchAll("
    SELECT p.code AS project_code, p.name AS project_name,
           c.name AS category_name,
           ci.item_no, ci.detail, ci.quantity_label, ci.quantity_target, ci.quantity_current, ci.unit,
           ci.deadline, ci.priority, ci.warning_text, ci.status, ci.remark,
           GROUP_CONCAT(DISTINCT t.code SEPARATOR ',') AS teams,
           ci.completed_at,
           u.full_name AS completed_by
    FROM checklist_items ci
    JOIN categories c ON c.id = ci.category_id
    JOIN projects p ON p.id = c.project_id
    LEFT JOIN item_assignments ia ON ia.item_id = ci.id
    LEFT JOIN teams t ON t.id = ia.team_id
    LEFT JOIN users u ON u.id = ci.completed_by
    {$where}
    GROUP BY ci.id
    ORDER BY p.id, c.sort_order, ci.sort_order
", $params);

audit_log('export_csv', 'reports', null, ['project_id' => $project_id, 'rows' => count($rows)]);

$filename = 'checkmate-export-' . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');

// UTF-8 BOM (กัน Excel แสดงเพี้ยน)
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, [
    'รหัสโครงการ','ชื่อโครงการ','หมวดหมู่','เลขลำดับ','รายละเอียด',
    'ป้ายจำนวน','เป้าหมาย','ทำได้แล้ว','หน่วย','Deadline','ความสำคัญ',
    'หมายเหตุพิเศษ','สถานะ','ผู้รับผิดชอบ','หมายเหตุ','เสร็จเมื่อ','เสร็จโดย'
]);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['project_code'],
        $r['project_name'],
        $r['category_name'],
        $r['item_no'],
        $r['detail'],
        $r['quantity_label'],
        $r['quantity_target'],
        $r['quantity_current'],
        $r['unit'],
        $r['deadline'] ? thaiDate($r['deadline'], 'date_short') : '',
        match ($r['priority']) {
            'urgent' => 'ด่วนมาก', 'high' => 'สำคัญ',
            'normal' => 'ปกติ', 'low' => 'ทั่วไป', default => $r['priority'],
        },
        $r['warning_text'],
        match ($r['status']) {
            'todo' => 'รอดำเนินการ', 'doing' => 'กำลังทำ', 'done' => 'เสร็จแล้ว',
            default => $r['status'],
        },
        $r['teams'],
        $r['remark'],
        $r['completed_at'] ? thaiDate($r['completed_at'], 'datetime') : '',
        $r['completed_by'],
    ]);
}
fclose($out);
exit;
