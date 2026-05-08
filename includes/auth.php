<?php
/**
 * File: includes/auth.php
 * Purpose: Login / Logout / Session helpers + Rate limit
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 * Updated: 2026-05-08
 */

// ==========================================================
// SESSION HELPERS
// ==========================================================

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * ดึงข้อมูล user ปัจจุบัน (cache ใน session เพื่อลด query)
 */
function current_user(): ?array
{
    if (!is_logged_in()) return null;

    if (empty($_SESSION['_user_cache'])) {
        $u = Database::fetchOne(
            "SELECT u.*, t.code AS team_code, t.name AS team_name, t.color AS team_color
             FROM users u
             LEFT JOIN teams t ON t.id = u.team_id
             WHERE u.id = ? AND u.status = 1
             LIMIT 1",
            [$_SESSION['user_id']]
        );
        if (!$u) {
            session_destroy();
            return null;
        }
        unset($u['password']);
        $_SESSION['_user_cache'] = $u;
    }
    return $_SESSION['_user_cache'];
}

/**
 * บังคับให้ login ก่อนใช้หน้า (เรียกต้นไฟล์ทุกหน้า protected)
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? '/');
        redirect("login.php?next={$next}");
    }
}

// ==========================================================
// LOGIN
// ==========================================================

/**
 * พยายาม login
 *
 * @return array ['ok' => bool, 'error' => ?string, 'user' => ?array]
 */
function attempt_login(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'];
    }

    // ดึง user
    $user = Database::fetchOne(
        "SELECT id, username, password, full_name, role, team_id, status,
                failed_login_count, locked_until
         FROM users
         WHERE username = ? OR email = ?
         LIMIT 1",
        [$username, $username]
    );

    if (!$user) {
        return ['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }

    // ตรวจสอบว่าถูก lock หรือยัง
    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $unlock = thaiDate($user['locked_until'], 'datetime');
        return ['ok' => false, 'error' => "บัญชีถูกล็อกชั่วคราว กรุณาลองใหม่หลัง {$unlock}"];
    }

    // ตรวจสอบว่า user active
    if ((int)$user['status'] !== 1) {
        return ['ok' => false, 'error' => 'บัญชีนี้ถูกระงับการใช้งาน'];
    }

    // verify password
    if (!password_verify($password, $user['password'])) {
        increment_failed_login((int)$user['id'], (int)$user['failed_login_count']);
        return ['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }

    // ผ่าน — รีเซ็ต counter + อัปเดต last_login
    Database::execute(
        "UPDATE users
         SET failed_login_count = 0, locked_until = NULL, last_login_at = NOW()
         WHERE id = ?",
        [$user['id']]
    );

    // re-hash ถ้าจำเป็น (กรณีอัปเกรด algorithm)
    if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        Database::execute("UPDATE users SET password = ? WHERE id = ?", [$newHash, $user['id']]);
    }

    // session fixation prevention
    session_regenerate_id(true);
    csrf_regenerate();

    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['full_name']  = $user['full_name'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['team_id']    = $user['team_id'] ? (int)$user['team_id'] : null;
    $_SESSION['login_at']   = time();
    unset($_SESSION['_user_cache']);

    audit_log('login', 'auth', $user['id']);

    return ['ok' => true, 'user' => $user];
}

/**
 * เพิ่ม counter เมื่อ login ผิด — ถ้าครบ LOGIN_MAX_ATTEMPTS จะ lock
 */
function increment_failed_login(int $userId, int $currentCount): void
{
    $newCount = $currentCount + 1;

    if ($newCount >= LOGIN_MAX_ATTEMPTS) {
        $lockUntil = date('Y-m-d H:i:s', time() + (LOGIN_LOCKOUT_MINUTES * 60));
        Database::execute(
            "UPDATE users SET failed_login_count = ?, locked_until = ? WHERE id = ?",
            [$newCount, $lockUntil, $userId]
        );
        audit_log('login_locked', 'auth', $userId, null, ['attempts' => $newCount]);
    } else {
        Database::execute(
            "UPDATE users SET failed_login_count = ? WHERE id = ?",
            [$newCount, $userId]
        );
    }
}

// ==========================================================
// LOGOUT
// ==========================================================

function logout(): void
{
    if (is_logged_in()) {
        audit_log('logout', 'auth', $_SESSION['user_id'] ?? null);
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 3600,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ==========================================================
// PASSWORD POLICY
// ==========================================================

function validate_password(string $pwd): array
{
    $errors = [];
    if (strlen($pwd) < PWD_MIN_LENGTH) {
        $errors[] = 'รหัสผ่านต้องยาวอย่างน้อย ' . PWD_MIN_LENGTH . ' ตัวอักษร';
    }
    if (PWD_REQUIRE_MIXED) {
        if (!preg_match('/[a-z]/', $pwd)) $errors[] = 'ต้องมีอักษรภาษาอังกฤษตัวพิมพ์เล็ก';
        if (!preg_match('/[A-Z]/', $pwd)) $errors[] = 'ต้องมีอักษรภาษาอังกฤษตัวพิมพ์ใหญ่';
        if (!preg_match('/[0-9]/', $pwd)) $errors[] = 'ต้องมีตัวเลข';
    }
    return $errors;
}
