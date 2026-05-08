<?php
/**
 * File: includes/csrf.php
 * Purpose: CSRF protection — token ผูกกับ session ใช้ได้ครั้งเดียว / รอบเดียว
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 * Updated: 2026-05-08
 */

/**
 * สร้าง / คืนค่า CSRF token ของ session
 *
 * Token จะรีเฟรชทุกครั้งที่ user login ใหม่
 * และยืนยันด้วย hash_equals() เพื่อกัน timing attack
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render เป็น hidden input สำหรับใส่ในฟอร์ม
 *
 * ใช้: <?= csrf_field() ?>
 */
function csrf_field(): string
{
    $token = csrf_token();
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($token, ENT_QUOTES) . '">';
}

/**
 * meta tag สำหรับให้ JS ดึงไปใช้ใน AJAX (X-CSRF-Token header)
 */
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

/**
 * ยืนยัน token จาก request
 *
 * ดึงจาก:
 *  - $_POST['_csrf']
 *  - HTTP_X_CSRF_TOKEN (สำหรับ AJAX)
 *
 * @return bool
 */
function csrf_verify(): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    if ($sessionToken === '') return false;

    $requestToken = $_POST['_csrf']
        ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!is_string($requestToken) || $requestToken === '') return false;

    return hash_equals($sessionToken, $requestToken);
}

/**
 * บังคับให้ token ถูกต้อง — ถ้าไม่ผ่านจะหยุดทำงานทันที
 *
 * ใช้ในต้นไฟล์ของ POST handler:
 *   if (is_post()) { csrf_require(); ... }
 */
function csrf_require(): void
{
    if (!csrf_verify()) {
        if (is_ajax()) {
            json_response(['ok' => false, 'error' => 'CSRF token invalid'], 419);
        }
        http_response_code(419);
        die('คำขอนี้หมดอายุหรือไม่ปลอดภัย กรุณาลองใหม่อีกครั้ง');
    }
}

/**
 * รีเฟรช token (เรียกหลัง login เพื่อกัน session fixation)
 */
function csrf_regenerate(): void
{
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}
