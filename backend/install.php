<?php
/**
 * NEO / MOTORS - Database Installer & Seed Runner
 * Can be accessed via CLI (php backend/install.php) or in browser (http://localhost:8000/backend/install.php)
 */

require_once __DIR__ . '/config/db.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    send_cors_headers();
}

$response = [
    'success' => false,
    'message' => '',
    'steps'   => []
];

try {
    // 1. Connect to MySQL server without DB first
    $dsnNoDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $rootPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $response['steps'][] = 'Connected to MySQL server at ' . DB_HOST . ':' . DB_PORT;

    // 2. Create database
    $rootPdo->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', DB_NAME));
    $response['steps'][] = 'Database `' . DB_NAME . '` verified / created';

    // 3. Connect to database
    $pdo = get_db();
    $response['steps'][] = 'Connected to database `' . DB_NAME . '`';

    // 4. Run schema.sql and seed 25 products
    $schemaFile = __DIR__ . '/schema.sql';
    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        $pdo->exec($sql);
    }
    
    // Run full 25 products seeder
    $seedFile = __DIR__ . '/seed_25_products.php';
    if (file_exists($seedFile)) {
        include $seedFile;
    }
    $response['steps'][] = 'Schema, categories, brands, and 25 products seeded successfully';

    // 5. Verify counts
    $catCount = $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $brandCount = $pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn();
    $prodCount = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

    $response['success'] = true;
    $response['message'] = 'Database installed and seeded successfully!';
    $response['data'] = [
        'categories_count' => (int)$catCount,
        'brands_count'     => (int)$brandCount,
        'products_count'   => (int)$prodCount,
    ];

    if ($isCli) {
        echo "\n=== NEO / MOTORS DATABASE SETUP ===\n";
        foreach ($response['steps'] as $step) {
            echo " [OK] " . $step . "\n";
        }
        echo "\nStatus: SUCCESS!\n";
        echo " Categories: {$catCount} | Brands: {$brandCount} | Products: {$prodCount}\n";
        echo " Admin Login: username=admin, password=admin123\n\n";
    } else {
        json_response($response, 200);
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    if ($isCli) {
        echo "\n[ERROR] " . $e->getMessage() . "\n\n";
        exit(1);
    } else {
        json_response($response, 500);
    }
}

