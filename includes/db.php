<?php
// ============================================================
// FILE: includes/db.php
// XAMPP-Compatible PDO Database Connection
// Path: htdocs/smartgrade/includes/db.php
// ============================================================

define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'smartgrade_db');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $msg = 'Database connection failed. ';
            if (str_contains($e->getMessage(), 'Connection refused')) {
                $msg .= 'Make sure MySQL is running in XAMPP Control Panel.';
            } elseif (str_contains($e->getMessage(), 'Unknown database')) {
                $msg .= 'Database "smartgrade_db" not found. Import db_schema.sql in phpMyAdmin first.';
            } elseif (str_contains($e->getMessage(), 'Access denied')) {
                $msg .= 'Wrong username or password in includes/db.php.';
            } else {
                $msg .= $e->getMessage();
            }
            die('<div style="font-family:sans-serif;padding:2rem;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;max-width:600px;margin:2rem auto">
                <h3 style="color:#856404">⚠️ SmartGrade — Database Error</h3>
                <p style="color:#533f03">' . htmlspecialchars($msg) . '</p>
                <hr style="border-color:#ffc107">
                <p style="font-size:.85rem;color:#856404">📖 See <strong>README.md</strong> for setup instructions.</p>
            </div>');
        }
    }
    return $pdo;
}
