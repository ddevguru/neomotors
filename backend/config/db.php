<?php
/**
 * NEO / MOTORS - Database Connection & REST Utilities
 * PDO MySQL connection with automated database creation and CORS headers.
 */

// Error reporting: show critical errors, hide startup warnings
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '0');

// Populate $_GET in CLI mode if QUERY_STRING is set
if (empty($_GET) && !empty($_SERVER['QUERY_STRING'])) {
    parse_str($_SERVER['QUERY_STRING'], $_GET);
}

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'neomotors_db');

/**
 * Send standard CORS headers
 */
function send_cors_headers() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

/**
 * Return JSON response and terminate
 */
function json_response($data, int $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Parse incoming JSON request payload or fallback to $_POST / CLI stdin
 */
function get_request_data(): array {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET' || $method === 'DELETE') {
        return $_REQUEST;
    }
    $raw = @file_get_contents('php://input');
    if (empty($raw) && php_sapi_name() === 'cli') {
        $read = [STDIN];
        $write = null;
        $except = null;
        if (@stream_select($read, $write, $except, 0, 50000) > 0) {
            $raw = @stream_get_contents(STDIN);
        }
    }
    if (!empty($raw)) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return array_merge($_REQUEST, $json);
        }
    }
    return $_REQUEST;
}

/**
 * Get PDO Database Connection
 * Automatically initializes database and tables if missing.
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsnWithDb = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // If database does not exist, attempt to auto-create and seed
        if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $dsnNoDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
                $rootPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, $options);
                $rootPdo->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', DB_NAME));
                
                $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
                
                // Run schema.sql
                $schemaFile = __DIR__ . '/../schema.sql';
                if (file_exists($schemaFile)) {
                    $sql = file_get_contents($schemaFile);
                    $pdo->exec($sql);
                }
                return $pdo;
            } catch (Exception $initEx) {
                error_log('Database init error: ' . $initEx->getMessage());
                throw $initEx;
            }
        }
        error_log('Database connection error: ' . $e->getMessage());
        throw $e;
    }
}

