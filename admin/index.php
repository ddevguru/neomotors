<?php
/**
 * NEO / MOTORS - Admin Panel Dashboard
 * Central Command Console for Miniature Automotive Vault.
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Vault Dashboard';
$pdo = get_db();

// 1. Fetch live KPIs
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalBrands = (int)$pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn();
$inventoryValue = (float)$pdo->query('SELECT SUM(price * stock_left) FROM products')->fetchColumn();
$lowStockCount = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock_left <= 3')->fetchColumn();

// 2. Orders & Users KPIs
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue = (float)$pdo->query('SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE status != "cancelled"')->fetchColumn();
$pendingOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "pending"')->fetchColumn();

// 3. Categories with actual product counts
$catSql = '
    SELECT c.*, COUNT(p.id) as live_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.collection_id 
    GROUP BY c.id 
    ORDER BY c.number ASC
';
$categories = $pdo->query($catSql)->fetchAll();

// 4. Recent Orders
$orderSql = '
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(CONCAT(oi.product_name, " (x", oi.quantity, ")") SEPARATOR ", ") as items_summary
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
';
$recentOrders = $pdo->query($orderSql)->fetchAll();

// 5. Low Stock Specimens Radar
$lowStockProducts = $pdo->query('
    SELECT id, name, brand, scale, price, price_formatted, stock_left, image 
    FROM products 
    WHERE stock_left <= 3 
    ORDER BY stock_left ASC, name ASC 
    LIMIT 6
')->fetchAll();

// 6. Recent Catalogue Inclusions
$recentSql = '
    SELECT p.*, c.title as category_title, c.color as category_color 
    FROM products p 
    LEFT JOIN categories c ON p.collection_id = c.id 
    ORDER BY p.created_at DESC 
    LIMIT 6
';
$recentProducts = $pdo->query($recentSql)->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>

<!-- Welcome & Status Banner -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <div class="flex items-center gap-2 mb-1.5">
            <span class="w-2 h-2 rounded-full bg-[#ff99ac] animate-pulse"></span>
            <span class="text-xs font-mono uppercase tracking-widest text-[#ff99ac] font-bold">VAULT ARCHIVE DATABASE &bull; NEOMOTORS</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight font-mono uppercase">
            Curator Command Console
        </h1>
        <p class="text-xs sm:text-sm text-white/50 mt-1 font-mono">
            Real-time telemetry, catalogue management, order fulfillment, and collector archives.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="products.php?action=add" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#a31b44] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider flex items-center gap-2 transition-all shadow-[0_2px_15px_rgba(138,21,56,0.35)]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Add Specimen</span>
        </a>
        <button onclick="openAddCategoryModal()" class="px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white font-mono text-xs uppercase tracking-wider transition-all">
            <span>+ Category</span>
        </button>
        <a href="users.php?action=add" class="px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white font-mono text-xs uppercase tracking-wider transition-all">
            <span>+ User</span>
        </a>
    </div>
</div>

<!-- 6 High-Impact Telemetry KPI Cards -->
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 sm:gap-4 mb-8">
    <!-- Total Specimens -->
    <a href="products.php" class="group p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 hover:border-[#ff99ac]/40 transition-all shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between text-white/50 group-hover:text-[#ff99ac] transition-colors">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Specimens</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold text-white font-mono group-hover:text-[#ff99ac] transition-colors">
                <?= number_format($totalProducts) ?>
            </div>
            <div class="text-[10px] font-mono text-emerald-400 mt-1 flex items-center gap-1">
                <span>Active Vault Items</span>
            </div>
        </div>
    </a>

    <!-- Inventory Valuation -->
    <div class="p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between text-white/50">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Vault Valuation</span>
            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold text-white font-mono">
                ₹<?= number_format($inventoryValue, 0, '.', ',') ?>
            </div>
            <div class="text-[10px] font-mono text-white/40 mt-1">
                Asset Stock Value
            </div>
        </div>
    </div>

    <!-- Total Orders -->
    <a href="orders.php" class="group p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 hover:border-[#ff99ac]/40 transition-all shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between text-white/50 group-hover:text-[#ff99ac] transition-colors">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Total Orders</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold text-white font-mono group-hover:text-[#ff99ac] transition-colors">
                <?= number_format($totalOrders) ?>
            </div>
            <div class="text-[10px] font-mono <?= $pendingOrders > 0 ? 'text-amber-400 font-bold' : 'text-white/40' ?> mt-1">
                <?= $pendingOrders ?> Pending Fulfillment
            </div>
        </div>
    </a>

    <!-- Total Revenue -->
    <a href="orders.php" class="p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between text-white/50">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Order Revenue</span>
            <span class="text-xs font-mono text-emerald-400 font-bold">PAID</span>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-400 font-mono">
                ₹<?= number_format($totalRevenue, 0, '.', ',') ?>
            </div>
            <div class="text-[10px] font-mono text-white/40 mt-1">
                Fulfilled Transactions
            </div>
        </div>
    </a>

    <!-- Collectors / Users -->
    <a href="users.php" class="group p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 hover:border-[#ff99ac]/40 transition-all shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between text-white/50 group-hover:text-[#ff99ac] transition-colors">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Collectors</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold text-white font-mono group-hover:text-[#ff99ac] transition-colors">
                <?= number_format($totalUsers) ?>
            </div>
            <div class="text-[10px] font-mono text-white/40 mt-1">
                Registered Members
            </div>
        </div>
    </a>

    <!-- Low Stock Radar -->
    <a href="products.php?stock_status=low" class="p-4 sm:p-5 rounded-2xl <?= $lowStockCount > 0 ? 'bg-[#210f13] border border-red-500/40 glow-burgundy' : 'bg-[#140f13] border border-white/10' ?> transition-all shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between <?= $lowStockCount > 0 ? 'text-red-400' : 'text-white/50' ?>">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold">Low Stock Radar</span>
            <?php if ($lowStockCount > 0): ?>
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-ping"></span>
            <?php else: ?>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <?php endif; ?>
        </div>
        <div class="mt-3">
            <div class="text-2xl sm:text-3xl font-extrabold <?= $lowStockCount > 0 ? 'text-red-400' : 'text-white' ?> font-mono">
                <?= $lowStockCount ?>
            </div>
            <div class="text-[10px] font-mono <?= $lowStockCount > 0 ? 'text-red-400' : 'text-white/40' ?> mt-1 font-semibold">
                <?= $lowStockCount > 0 ? 'Immediate Restock Needed' : 'Inventory Optimal' ?>
            </div>
        </div>
    </a>
</div>

<!-- Two-Column Operational Layout -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Left (2 Columns): Recent Orders & Recent Catalogue Additions -->
    <div class="lg:col-span-2 space-y-8">

        <!-- Recent Orders Table -->
        <div class="p-6 rounded-3xl bg-[#140f13] border border-white/10 shadow-2xl">
            <div class="flex items-center justify-between mb-5 border-b border-white/10 pb-4">
                <div>
                    <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">DISPATCH QUEUE</span>
                    <h2 class="text-lg font-bold text-white font-mono uppercase">Recent Collector Orders</h2>
                </div>
                <a href="orders.php" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-mono text-white/80 hover:text-white transition-all">
                    View All Orders &rarr;
                </a>
            </div>

            <?php if (empty($recentOrders)): ?>
                <div class="py-12 text-center text-white/40 font-mono text-xs">
                    No orders logged in vault yet. Place test orders from cart or storefront.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left font-mono text-xs">
                        <thead>
                            <tr class="text-white/40 border-b border-white/10 uppercase text-[10px] tracking-wider">
                                <th class="pb-3">Order ID</th>
                                <th class="pb-3">Collector</th>
                                <th class="pb-3">Items Summary</th>
                                <th class="pb-3 text-right">Grand Total</th>
                                <th class="pb-3 text-center">Status</th>
                                <th class="pb-3 text-right">Quick Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-white/80">
                            <?php foreach ($recentOrders as $ord): 
                                $statusColors = [
                                    'pending' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                    'confirmed' => 'bg-blue-500/10 text-blue-400 border-blue-500/30',
                                    'processing' => 'bg-purple-500/10 text-purple-400 border-purple-500/30',
                                    'shipped' => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
                                    'delivered' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                    'cancelled' => 'bg-red-500/10 text-red-400 border-red-500/30',
                                ];
                                $pill = $statusColors[$ord['status']] ?? 'bg-white/10 text-white/80 border-white/20';
                            ?>
                                <tr class="hover:bg-white/[0.02] transition-colors">
                                    <td class="py-3.5 font-bold text-[#ff99ac]">
                                        <a href="orders.php?search=<?= urlencode($ord['id']) ?>" class="hover:underline">
                                            <?= htmlspecialchars($ord['id']) ?>
                                        </a>
                                    </td>
                                    <td class="py-3.5">
                                        <div class="font-sans font-bold text-white text-xs"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                        <div class="text-[10px] text-white/40"><?= htmlspecialchars($ord['customer_email']) ?></div>
                                    </td>
                                    <td class="py-3.5 max-w-[200px] truncate" title="<?= htmlspecialchars($ord['items_summary'] ?: 'No items') ?>">
                                        <span class="text-white/70"><?= htmlspecialchars($ord['items_summary'] ?: ($ord['item_count'] . ' item(s)')) ?></span>
                                    </td>
                                    <td class="py-3.5 text-right font-bold text-white">
                                        ₹<?= number_format($ord['grand_total'], 0, '.', ',') ?>
                                    </td>
                                    <td class="py-3.5 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] uppercase font-bold border <?= $pill ?>">
                                            <?= htmlspecialchars($ord['status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 text-right">
                                        <select onchange="updateDashboardOrderStatus('<?= htmlspecialchars($ord['id']) ?>', this.value)" class="px-2 py-1 rounded-lg bg-white/5 border border-white/10 text-white text-[11px] focus:outline-none focus:border-[#ff99ac]">
                                            <option value="pending" <?= $ord['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="processing" <?= $ord['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                            <option value="shipped" <?= $ord['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                            <option value="delivered" <?= $ord['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                            <option value="cancelled" <?= $ord['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Catalogue Additions -->
        <div class="p-6 rounded-3xl bg-[#140f13] border border-white/10 shadow-2xl">
            <div class="flex items-center justify-between mb-5 border-b border-white/10 pb-4">
                <div>
                    <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">CURATED CATALOGUE</span>
                    <h2 class="text-lg font-bold text-white font-mono uppercase">Recently Inducted Specimens</h2>
                </div>
                <a href="products.php" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-mono text-white/80 hover:text-white transition-all">
                    Full Catalogue &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <?php foreach ($recentProducts as $p): ?>
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-[#ff99ac]/40 transition-all group flex flex-col justify-between">
                        <div class="relative aspect-video rounded-xl overflow-hidden bg-black mb-3">
                            <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded text-[9px] font-mono font-bold uppercase bg-black/70 backdrop-blur-md text-[#ff99ac] border border-[#ff99ac]/30">
                                <?= htmlspecialchars($p['scale']) ?>
                            </span>
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded text-[9px] font-mono font-bold bg-[#8A1538] text-white">
                                <?= htmlspecialchars($p['price_formatted']) ?>
                            </span>
                        </div>
                        <div>
                            <div class="text-[10px] font-mono text-white/40 uppercase tracking-wider mb-0.5">
                                <?= htmlspecialchars($p['brand']) ?> &bull; <?= htmlspecialchars($p['category_title'] ?? 'Archive') ?>
                            </div>
                            <h3 class="font-bold text-white text-xs line-clamp-1 group-hover:text-[#ff99ac] transition-colors">
                                <?= htmlspecialchars($p['name']) ?>
                            </h3>
                            <div class="flex items-center justify-between mt-2.5 pt-2 border-t border-white/10 text-[10px] font-mono">
                                <span class="<?= $p['stock_left'] <= 3 ? 'text-red-400 font-bold' : 'text-white/50' ?>">
                                    <?= $p['stock_left'] ?> in vault
                                </span>
                                <a href="products.php?edit=<?= urlencode($p['id']) ?>" class="text-[#ff99ac] hover:underline font-bold">
                                    Edit Specimen &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <!-- Right (1 Column): Low Stock Radar & Category Pillars -->
    <div class="space-y-8">

        <!-- Low Stock Fast Restock Box -->
        <div class="p-6 rounded-3xl bg-[#140f13] border border-white/10 shadow-2xl">
            <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse"></span>
                    <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wide">Low Stock Radar</h3>
                </div>
                <a href="products.php?stock_status=low" class="text-[10px] font-mono text-red-400 hover:underline">
                    Filter All (<?= $lowStockCount ?>)
                </a>
            </div>

            <?php if (empty($lowStockProducts)): ?>
                <div class="py-8 text-center text-white/40 font-mono text-xs">
                    All specimens have healthy inventory levels (&gt; 3 units).
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($lowStockProducts as $ls): ?>
                        <div class="p-3 rounded-xl bg-white/[0.02] border border-red-500/20 hover:border-red-500/40 flex items-center justify-between gap-3 transition-colors">
                            <img src="<?= htmlspecialchars($ls['image']) ?>" alt="<?= htmlspecialchars($ls['name']) ?>" class="w-12 h-10 object-cover rounded-lg bg-black border border-white/10 flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-bold text-white truncate"><?= htmlspecialchars($ls['name']) ?></h4>
                                <div class="text-[10px] font-mono text-red-400 mt-0.5">
                                    Only <span class="font-bold underline"><?= $ls['stock_left'] ?> units</span> remaining
                                </div>
                            </div>
                            <button onclick="quickAdjustStock('<?= htmlspecialchars($ls['id']) ?>', 5)" class="px-2.5 py-1.5 rounded-lg bg-[#8A1538]/50 hover:bg-[#8A1538] text-white text-[10px] font-mono font-bold uppercase transition-all shadow-md flex-shrink-0">
                                +5 Stock
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pillar Distribution Progress -->
        <div class="p-6 rounded-3xl bg-[#140f13] border border-white/10 shadow-2xl">
            <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wide">Pillar Distribution</h3>
                <a href="categories.php" class="text-[10px] font-mono text-[#ff99ac] hover:underline">
                    Manage (<?= count($categories) ?>)
                </a>
            </div>

            <div class="space-y-4">
                <?php foreach ($categories as $cat): 
                    $percent = $totalProducts > 0 ? round(($cat['live_count'] / $totalProducts) * 100) : 0;
                ?>
                    <div>
                        <div class="flex items-center justify-between text-xs font-mono mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full" style="background-color: <?= htmlspecialchars($cat['color']) ?>"></span>
                                <span class="text-white font-bold"><?= htmlspecialchars($cat['title']) ?></span>
                            </div>
                            <span class="text-white/60"><?= $cat['live_count'] ?> models (<?= $percent ?>%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-white/5 overflow-hidden border border-white/10">
                            <div class="h-full rounded-full transition-all duration-500" style="width: <?= $percent ?>%; background-color: <?= htmlspecialchars($cat['color']) ?>"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- System & Database Telemetry -->
        <div class="p-6 rounded-3xl bg-[#140f13] border border-white/10 font-mono text-xs text-white/60 shadow-2xl">
            <div class="flex items-center justify-between mb-4 border-b border-white/10 pb-3">
                <span class="text-white font-bold uppercase">System Telemetry</span>
                <span class="px-2 py-0.5 rounded text-[9px] bg-emerald-500/20 text-emerald-400 font-bold border border-emerald-500/30">ONLINE</span>
            </div>
            <div class="space-y-2 text-[11px]">
                <div class="flex justify-between">
                    <span>Database Engine:</span>
                    <span class="text-white font-bold">MySQL &bull; neomotors_db</span>
                </div>
                <div class="flex justify-between">
                    <span>PHP Runtime:</span>
                    <span class="text-white font-bold">PHP <?= PHP_VERSION ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Server Port:</span>
                    <span class="text-white font-bold">XAMPP Apache (80) & /8000</span>
                </div>
                <div class="flex justify-between">
                    <span>Storefront:</span>
                    <span class="text-[#ff99ac] font-bold">Next.js 14 App Router</span>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
async function updateDashboardOrderStatus(orderId, newStatus) {
    try {
        const res = await fetch(`../backend/api/orders.php?id=${encodeURIComponent(orderId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: newStatus })
        });
        const result = await res.json();
        if (result.success) {
            showToast(`Order ${orderId} status updated to "${newStatus}"!`);
            setTimeout(() => window.location.reload(), 700);
        } else {
            showToast(result.error || 'Failed to update order', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}

async function quickAdjustStock(productId, delta) {
    try {
        const res = await fetch(`../backend/api/products.php?id=${encodeURIComponent(productId)}&action=stock_delta`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ delta: delta })
        });
        const result = await res.json();
        if (result.success) {
            showToast(`Restocked specimen! New stock: ${result.stock_left}`);
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Stock adjustment failed', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
