<?php
define('DB_HOST', getenv('HRMS_DB_HOST') ?: '127.0.1.19');
define('DB_NAME', getenv('HRMS_DB_NAME') ?: 'hrms_db');
define('DB_USER', getenv('HRMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('HRMS_DB_PASS') ?: '');

if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (getenv('HRMS_PORTABLE') === '1' && !defined('HRMS_GOOGLE_CLIENT_ID') && is_file(__DIR__ . '/config.portable.php')) {
    require_once __DIR__ . '/config.portable.php';
}

function cfg(string $name, string $default = ''): string {
    if (defined($name)) {
        return (string)constant($name);
    }
    $env = getenv($name);
    return $env !== false && $env !== '' ? $env : $default;
}

define('APP_NAME', 'HRMS');
define('BASE_URL', '');

define('APP_URL', rtrim(cfg('HRMS_APP_URL'), '/'));

define('REGISTRATION_ENABLED', filter_var(cfg('HRMS_REGISTRATION', '1'), FILTER_VALIDATE_BOOLEAN));

define('GOOGLE_CLIENT_ID', cfg('HRMS_GOOGLE_CLIENT_ID'));
define('GOOGLE_CLIENT_SECRET', cfg('HRMS_GOOGLE_CLIENT_SECRET'));

define('MAIL_FROM', cfg('HRMS_MAIL_FROM', 'no-reply@hrms.local'));
define('MAIL_FROM_NAME', cfg('HRMS_MAIL_FROM_NAME', 'HRMS'));
define('SMTP_HOST', cfg('HRMS_SMTP_HOST'));
define('SMTP_PORT', (int)cfg('HRMS_SMTP_PORT', '587'));
define('SMTP_USER', cfg('HRMS_SMTP_USER'));
define('SMTP_PASS', cfg('HRMS_SMTP_PASS'));
define('SMTP_SECURE', cfg('HRMS_SMTP_SECURE', 'tls'));

define('APP_DEBUG', filter_var(getenv('HRMS_DEBUG') ?: '0', FILTER_VALIDATE_BOOLEAN));

if (APP_DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

date_default_timezone_set('Asia/Yerevan');

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');

$hrmsPortable = getenv('HRMS_PORTABLE') === '1';
if ($hrmsPortable) {
    $sqlitePath = getenv('HRMS_SQLITE_PATH') ?: '';
    $sessionDir = $sqlitePath !== ''
        ? dirname($sqlitePath) . DIRECTORY_SEPARATOR . 'sessions'
        : __DIR__ . '/../data/sessions';
    if (!is_dir($sessionDir) && !mkdir($sessionDir, 0775, true) && !is_dir($sessionDir)) {
        http_response_code(503);
        die('Service temporarily unavailable.');
    }
    ini_set('session.save_path', $sessionDir);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$hrmsDbDriver = getenv('HRMS_DB_DRIVER') ?: ($hrmsPortable ? 'sqlite' : 'mysql');

try {
    if ($hrmsDbDriver === 'sqlite') {
        $sqliteFile = getenv('HRMS_SQLITE_PATH') ?: (__DIR__ . '/../data/hrms.sqlite');
        $sqliteDir = dirname($sqliteFile);
        if (!is_dir($sqliteDir) && !mkdir($sqliteDir, 0775, true) && !is_dir($sqliteDir)) {
            throw new PDOException('Cannot create the database directory.');
        }
        $pdo = new PDO(
            'sqlite:' . $sqliteFile,
            null,
            null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        require_once __DIR__ . '/../includes/sqlite_setup.php';
        hrms_sqlite_bootstrap($pdo);
    } else {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
} catch (PDOException $e) {
    if (APP_DEBUG) {
        die('Database connection failed: ' . $e->getMessage());
    }
    error_log('HRMS database connection failed: ' . $e->getMessage());
    http_response_code(503);
    die($hrmsPortable ? 'Не удалось открыть локальную базу HRMS.' : 'Service temporarily unavailable.');
}
