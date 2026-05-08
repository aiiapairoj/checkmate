<?php
/**
 * File: config/database.example.php
 * Purpose: Template สำหรับ config/database.php — ก๊อปไฟล์นี้เป็น database.php แล้วใส่ค่าจริง
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 *
 * Setup:
 *   1) copy config/database.example.php  →  config/database.php
 *   2) แก้ค่า DB_* ให้ตรงกับ environment ของเครื่อง / server
 *   3) อย่า commit config/database.php (อยู่ใน .gitignore แล้ว)
 */

// ============================================================
// DATABASE CREDENTIALS  —  แทนที่ด้วยค่าจริงในไฟล์ database.php
// ============================================================
define('DB_HOST',     'localhost');
define('DB_PORT',     '3306');
define('DB_NAME',     'checkmate');
define('DB_USER',     'CHANGE_ME');         // ห้ามใช้ root ใน production
define('DB_PASS',     'CHANGE_ME_STRONG_PASSWORD');
define('DB_CHARSET',  'utf8mb4');

/**
 * Database — Singleton PDO connection
 *
 * Usage:
 *   $pdo = Database::getInstance();
 *   $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
 *   $stmt->execute([$id]);
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}      // ห้าม new ตรงๆ
    private function __clone() {}          // ห้าม clone

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,    // !! สำคัญสำหรับ prepared statement จริง
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::MYSQL_ATTR_INIT_COMMAND =>
                    "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+07:00'",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (defined('APP_DEBUG') && APP_DEBUG) {
                    die('DB Connection failed: ' . htmlspecialchars($e->getMessage()));
                }
                error_log('[CheckMate DB] ' . $e->getMessage());
                http_response_code(500);
                die('ระบบไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาติดต่อผู้ดูแลระบบ');
            }
        }
        return self::$instance;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchValue(string $sql, array $params = [])
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val === false ? null : $val;
    }

    public static function insert(string $sql, array $params = []): int
    {
        $pdo = self::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$pdo->lastInsertId();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
