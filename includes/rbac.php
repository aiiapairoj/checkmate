<?php
/**
 * File: includes/rbac.php
 * Purpose: Role-Based Access Control helpers
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 * Updated: 2026-05-08
 *
 * Roles:
 *   - admin    → ทำได้ทุกอย่าง รวมถึงจัดการ user/teams/settings
 *   - manager  → จัดการโครงการ + items + reports + แต่ไม่จัดการ user
 *   - user     → เช็ครายการในทีมตัวเอง + เพิ่ม comment เท่านั้น
 */

/**
 * คืน role ปัจจุบัน
 */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/**
 * เช็ค role ของ user ปัจจุบันว่าตรงกับที่ระบุหรือไม่
 *
 * has_role('admin')                  // role เดียว
 * has_role(['admin', 'manager'])     // หลาย role
 */
function has_role(string|array $roles): bool
{
    $current = current_role();
    if ($current === null) return false;
    if (is_string($roles)) $roles = [$roles];
    return in_array($current, $roles, true);
}

/**
 * บังคับ role — ถ้าไม่ผ่าน redirect ไป dashboard + flash error
 *
 * ใช้ต้นไฟล์:
 *   require_role(['admin', 'manager']);
 */
function require_role(string|array $roles): void
{
    require_login();

    if (!has_role($roles)) {
        if (is_ajax()) {
            json_response(['ok' => false, 'error' => 'ไม่มีสิทธิ์เข้าถึง'], 403);
        }
        flash_set('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
        redirect('dashboard.php');
    }
}

/**
 * Capability-based check (ละเอียดกว่า role)
 *
 * can('manage_users')        → admin only
 * can('create_project')      → admin, manager
 * can('toggle_item', $item)  → admin, manager, หรือ user ในทีมที่ assigned
 */
function can(string $action, $resource = null): bool
{
    if (!is_logged_in()) return false;
    $role = current_role();
    $userTeam = $_SESSION['team_id'] ?? null;

    // map: action → roles ที่อนุญาต
    $rules = [
        // user mgmt — admin only
        'manage_users'      => ['admin'],
        'view_audit_log'    => ['admin'],
        'manage_settings'   => ['admin'],
        'manage_teams'      => ['admin'],

        // project mgmt
        'manage_projects'   => ['admin', 'manager'],
        'create_project'    => ['admin', 'manager'],
        'edit_project'      => ['admin', 'manager'],
        'delete_project'    => ['admin'],

        // category mgmt
        'manage_categories' => ['admin', 'manager'],

        // item mgmt
        'create_item'       => ['admin', 'manager'],
        'edit_item'         => ['admin', 'manager'],
        'delete_item'       => ['admin', 'manager'],

        // ทุกคนดูได้
        'view_project'      => ['admin', 'manager', 'user'],
        'view_dashboard'    => ['admin', 'manager', 'user'],
        'view_reports'      => ['admin', 'manager', 'user'],
    ];

    if (isset($rules[$action])) {
        if (!in_array($role, $rules[$action], true)) return false;
    }

    // เช็คเฉพาะ — toggle_item / comment_item: user ทำได้เฉพาะ item ของทีมตัวเอง
    if (in_array($action, ['toggle_item', 'comment_item', 'update_progress'], true)) {
        if (in_array($role, ['admin', 'manager'], true)) return true;

        if (!$resource || !isset($resource['id'])) return false;

        // ดูว่า item นี้ assign ให้ทีมของ user หรือเปล่า
        if ($userTeam) {
            $count = Database::fetchValue(
                "SELECT COUNT(*) FROM item_assignments
                 WHERE item_id = ? AND team_id = ?",
                [$resource['id'], $userTeam]
            );
            return (int)$count > 0;
        }
        return false;
    }

    return isset($rules[$action]);
}

/**
 * แสดง element เฉพาะถ้ามี permission
 *
 *   <?php if (can('create_project')): ?> ... <?php endif; ?>
 */
function role_label(?string $role = null): string
{
    $role = $role ?? current_role();
    return match ($role) {
        'admin'   => 'ผู้ดูแลระบบ',
        'manager' => 'ผู้จัดการ',
        'user'    => 'ผู้ใช้ทั่วไป',
        default   => $role ?? '-',
    };
}

/**
 * คืน badge HTML สำหรับแสดง role
 */
function role_badge(?string $role = null): string
{
    $role = $role ?? current_role();
    $color = match ($role) {
        'admin'   => 'background: linear-gradient(135deg, #FF6B35, #F7931E); color: white;',
        'manager' => 'background: rgba(124, 58, 237, .15); color: #7C3AED; border: 1px solid rgba(124,58,237,.3);',
        'user'    => 'background: rgba(59, 130, 246, .15); color: #2563EB; border: 1px solid rgba(59,130,246,.3);',
        default   => 'background: #f5f5f5; color: #666;',
    };
    return '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="' . $color . '">' . e(role_label($role)) . '</span>';
}
