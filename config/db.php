<?php
/**
 * Antigravity — Secure PDO Database Configuration
 *
 * Update credentials below if your local XAMPP/WAMP/LAMP setup uses
 * a non-default MySQL username or password.
 */

declare(strict_types=1);

define('DB_HOST', getenv('AG_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('AG_DB_NAME') ?: 'antigravity');
define('DB_USER', getenv('AG_DB_USER') ?: 'root');
define('DB_PASS', getenv('AG_DB_PASS') !== false ? getenv('AG_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO connection configured with strict error handling
 * and native prepared statements.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Antigravity DB connection failed: ' . $e->getMessage());

        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => 'Database connection failed. Please verify MySQL is running and database.sql is imported.'
            ]);
            exit;
        }

        http_response_code(500);
        exit('Database connection unavailable. Please import database.sql and check config/db.php.');
    }

    return $pdo;
}
