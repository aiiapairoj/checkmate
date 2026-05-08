<?php
/**
 * File: includes/functions.php
 * Purpose: helper functions ที่ใช้ทั้งระบบ
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 * Updated: 2026-05-08
 */

// ==========================================================
// 1. SECURITY / OUTPUT ESCAPING
// ==========================================================

/**
 * Escape สำหรับ HTML output (กัน XSS) — alias สั้นของ htmlspecialchars
 */
function e($str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Escape สำหรับ HTML attribute (เหมือน e() แต่อ่านง่ายเวลาใช้ใน attr)
 */
function ea($str): string { return e($str); }

/**
 * sanitize input ทั่วไป — trim + ลบ null byte
 */
function clean(?string $str): string
{
    if ($str === null) return '';
    return trim(str_replace("\0", '', $str));
}

// ==========================================================
// 2. REQUEST HELPERS
// ==========================================================

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function is_ajax(): bool {
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function input(string $key, $default = null)
{
    $val = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($val) ? clean($val) : $val;
}

function input_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_numeric($v) ? (int)$v : $default;
}

function client_ip(): string
{
    return $_SERVER['HTTP_CLIENT_IP']
        ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')
        ?: ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// ==========================================================
// 3. RESPONSE / REDIRECT
// ==========================================================

/**
 * Redirect — รองรับทั้ง absolute และ relative
 */
function redirect(string $url, int $code = 302): void
{
    if (!preg_match('#^https?://#', $url)) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url, true, $code);
    exit;
}

/**
 * JSON response — สำหรับ AJAX endpoint
 */
function json_response($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// ==========================================================
// 4. FLASH MESSAGES
// ==========================================================

/**
 * เก็บ flash message สำหรับแสดงครั้งเดียวในหน้าต่อไป
 * type: success | error | warning | info
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * ดึง flash message ทั้งหมด แล้วล้างทิ้ง
 */
function flash_get(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

// ==========================================================
// 5. THAI DATE HELPERS (Buddhist Era)
// ==========================================================

/**
 * แปลงวันที่เป็นไทย พ.ศ.
 *
 * @param mixed  $date    Y-m-d, timestamp, หรือ DateTime
 * @param string $format  full | short | datetime | date_short | day_only | month_only | full_with_time
 *
 * ตัวอย่าง:
 *   thaiDate('2026-06-29', 'full')      → 29 มิถุนายน 2569
 *   thaiDate('2026-06-29', 'short')     → 29 มิ.ย. 69
 *   thaiDate('2026-06-29', 'datetime')  → 29 มิ.ย. 2569 14:30
 *   thaiDate('2026-06-29', 'date_short')→ 29 มิ.ย. 2569
 */
function thaiDate($date, string $format = 'full'): string
{
    if (empty($date)) return '-';

    $months_full  = ['', 'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                     'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $months_short = ['', 'ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
                     'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

    $ts = is_numeric($date) ? (int)$date : strtotime((string)$date);
    if ($ts === false || $ts === 0) return '-';

    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = (int)date('Y', $ts) + 543;
    $time = date('H:i', $ts);

    return match ($format) {
        'full'           => "{$d} {$months_full[$m]} {$y}",
        'short'          => "{$d} {$months_short[$m]} " . substr((string)$y, -2),
        'date_short'     => "{$d} {$months_short[$m]} {$y}",
        'datetime'       => "{$d} {$months_short[$m]} {$y} {$time}",
        'full_with_time' => "{$d} {$months_full[$m]} {$y} เวลา {$time} น.",
        'day_only'       => (string)$d,
        'month_only'     => $months_full[$m],
        default          => date('Y-m-d', $ts),
    };
}

/**
 * เวลาผ่านไปกี่วัน (เช่น "เหลืออีก 8 วัน", "เลยกำหนด 3 วัน")
 */
function thaiTimeRemaining($targetDate): string
{
    if (empty($targetDate)) return '-';
    $today = strtotime(date('Y-m-d'));
    $target = is_numeric($targetDate) ? (int)$targetDate : strtotime((string)$targetDate);
    if ($target === false) return '-';

    $diffDays = (int)floor(($target - $today) / 86400);

    if ($diffDays === 0)   return 'ครบกำหนดวันนี้';
    if ($diffDays > 0)     return "เหลืออีก {$diffDays} วัน";
    return "เลยกำหนด " . abs($diffDays) . " วัน";
}

/**
 * คืน CSS class ตามความเร่งด่วนของ deadline
 */
function deadlineClass($targetDate): string
{
    if (empty($targetDate)) return '';
    $today = strtotime(date('Y-m-d'));
    $target = is_numeric($targetDate) ? (int)$targetDate : strtotime((string)$targetDate);
    if ($target === false) return '';
    $diffDays = (int)floor(($target - $today) / 86400);

    if ($diffDays < 0)  return 'deadline-overdue';
    if ($diffDays <= 7) return 'deadline-soon';
    return '';
}

// ==========================================================
// 6. URL HELPERS
// ==========================================================

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path = ''): string
{
    return ASSETS_URL . '/' . ltrim($path, '/');
}

function active(string $name): string
{
    $current = $_GET['_active'] ?? basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
    return $current === $name ? 'active' : '';
}

// ==========================================================
// 7. STATS / PROGRESS HELPERS
// ==========================================================

/**
 * คำนวณ % progress
 */
function pct(int $current, int $total): int
{
    if ($total <= 0) return 0;
    return (int)round(($current * 100) / $total);
}

/**
 * แปลง status code → ป้ายไทย + class
 */
function statusLabel(string $status): array
{
    return match ($status) {
        'todo'      => ['label' => 'รอดำเนินการ',   'class' => 'pill-todo',  'color' => '#F59E0B'],
        'doing'     => ['label' => 'กำลังดำเนินการ', 'class' => 'pill-doing', 'color' => '#3B82F6'],
        'done'      => ['label' => 'เสร็จแล้ว',     'class' => 'pill-done',  'color' => '#10B981'],
        'draft'     => ['label' => 'แบบร่าง',       'class' => 'pill-todo',  'color' => '#9CA3AF'],
        'active'    => ['label' => 'กำลังใช้งาน',   'class' => 'pill-doing', 'color' => '#3B82F6'],
        'completed' => ['label' => 'ปิดโครงการ',    'class' => 'pill-done',  'color' => '#10B981'],
        'archived'  => ['label' => 'จัดเก็บ',       'class' => 'pill-todo',  'color' => '#6B7280'],
        default     => ['label' => $status,          'class' => 'pill-todo',  'color' => '#9CA3AF'],
    };
}

function priorityLabel(string $priority): array
{
    return match ($priority) {
        'urgent' => ['label' => 'ด่วนมาก',  'color' => '#DC2626'],
        'high'   => ['label' => 'สำคัญ',    'color' => '#EA580C'],
        'normal' => ['label' => 'ปกติ',     'color' => '#6B7280'],
        'low'    => ['label' => 'ทั่วไป',   'color' => '#9CA3AF'],
        default  => ['label' => $priority,  'color' => '#9CA3AF'],
    };
}

// ==========================================================
// 8. AUDIT LOG
// ==========================================================

function audit_log(string $action, ?string $module = null, $targetId = null,
                   $oldValue = null, $newValue = null): void
{
    try {
        Database::execute(
            "INSERT INTO audit_logs
                (user_id, action, module, target_id, old_value, new_value, ip, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $_SESSION['user_id'] ?? null,
                $action,
                $module,
                $targetId,
                $oldValue !== null ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : null,
                $newValue !== null ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : null,
                client_ip(),
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]
        );
    } catch (Throwable $e) {
        error_log('[CheckMate audit_log] ' . $e->getMessage());
    }
}

// ==========================================================
// 9. PAGINATION
// ==========================================================

function paginate(int $total, int $perPage, int $current = 1): array
{
    $totalPages = max(1, (int)ceil($total / $perPage));
    $current = max(1, min($current, $totalPages));
    $offset = ($current - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $current,
        'total_pages' => $totalPages,
        'offset'      => $offset,
        'has_prev'    => $current > 1,
        'has_next'    => $current < $totalPages,
    ];
}

// ==========================================================
// 10. SETTINGS HELPER
// ==========================================================

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = Database::fetchAll("SELECT setting_key, setting_value FROM settings");
            foreach ($rows as $r) $cache[$r['setting_key']] = $r['setting_value'];
        } catch (Throwable $e) {
            // ตาราง settings อาจยังไม่มี ตอน install
        }
    }
    return $cache[$key] ?? $default;
}
