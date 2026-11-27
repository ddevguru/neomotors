<?php
/**
 * NEO / MOTORS - Admin Overview Statistics API
 */

require_once __DIR__ . '/../config/db.php';
send_cors_headers();

$pdo = get_db();

try {
    $totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $totalBrands = (int)$pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn();
    $totalInventoryValue = (float)$pdo->query('SELECT SUM(price * stock_left) FROM products')->fetchColumn();
    $lowStockCount = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock_left <= 3')->fetchColumn();

    // User & Order statistics
    $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $totalRevenue = (float)$pdo->query('SELECT SUM(grand_total) FROM orders WHERE status != "cancelled"')->fetchColumn();
    $pendingOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "pending"')->fetchColumn();

    // Recent orders
    $orderStmt = $pdo->query('
        SELECT o.id, o.customer_name, o.grand_total, o.payment_method, o.status, o.created_at,
               COUNT(oi.id) as item_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 6
    ');
    $recentOrders = $orderStmt->fetchAll();

    // Recent products
    $recentStmt = $pdo->query('SELECT id, slug, name, brand, collection_name, price, price_formatted, stock_left, image, created_at FROM products ORDER BY created_at DESC LIMIT 6');
    $recentProducts = $recentStmt->fetchAll();

    // Recent categories
    $catStmt = $pdo->query('SELECT id, number, title, tag, badge, color, specimen_count, image FROM categories ORDER BY number ASC, created_at DESC');
    $categories = $catStmt->fetchAll();

    json_response([
        'success' => true,
        'data' => [
            'total_specimens' => $totalProducts,
            'total_categories' => $totalCategories,
            'total_brands' => $totalBrands,
            'inventory_value' => $totalInventoryValue,
            'inventory_value_formatted' => '₹' . number_format($totalInventoryValue, 0, '.', ','),
            'low_stock_count' => $lowStockCount,
            'total_users' => $totalUsers,
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'total_revenue_formatted' => '₹' . number_format($totalRevenue, 0, '.', ','),
            'pending_orders' => $pendingOrders,
            'recent_orders' => $recentOrders,
            'recent_products' => $recentProducts,
            'categories' => $categories,
        ]
    ]);
} catch (Exception $e) {
    json_response(['success' => false, 'error' => $e->getMessage()], 500);
}
