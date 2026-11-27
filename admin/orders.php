<?php
/**
 * NEO / MOTORS - Orders & Fulfillment Management
 * View, process, update status, add tracking numbers, and view complete order receipts.
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Orders & Dispatch Management';
$pdo = get_db();

// 1. Order Status Counts
$statusCounts = [
    'all' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "pending"')->fetchColumn(),
    'confirmed' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "confirmed"')->fetchColumn(),
    'processing' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "processing"')->fetchColumn(),
    'shipped' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "shipped"')->fetchColumn(),
    'delivered' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "delivered"')->fetchColumn(),
    'cancelled' => (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE status = "cancelled"')->fetchColumn(),
];

$totalRevenue = (float)$pdo->query('SELECT COALESCE(SUM(grand_total), 0) FROM orders WHERE status != "cancelled"')->fetchColumn();

// 2. Filters
$currentStatus = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

$where = [];
$params = [];

if ($currentStatus !== 'all' && in_array($currentStatus, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'])) {
    $where[] = 'o.status = ?';
    $params[] = $currentStatus;
}

if (!empty($searchQuery)) {
    $term = "%$searchQuery%";
    $where[] = '(o.id LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ? OR o.tracking_number LIKE ? OR o.city LIKE ?)';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql = '
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(CONCAT(oi.product_name, " (x", oi.quantity, ")") SEPARATOR " &bull; ") as items_summary
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY o.id ORDER BY o.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Products list for manual order entry
$productsList = $pdo->query('SELECT id, name, price, price_formatted, scale, stock_left, image FROM products WHERE stock_left > 0 ORDER BY name ASC')->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="index.php" class="text-xs font-mono text-white/50 hover:text-white">Admin</a>
            <span class="text-white/30 text-xs">/</span>
            <span class="text-xs font-mono text-[#ff99ac] font-bold uppercase">Dispatch Queue</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-mono uppercase tracking-wide">
            Collector Orders & Shipments
        </h1>
        <p class="text-xs sm:text-sm text-white/50 font-mono mt-1">
            Fulfill miniature acquisitions, update courier waybills, and monitor store revenue.
        </p>
    </div>

    <div class="flex items-center gap-2.5">
        <button onclick="openManualOrderModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#a31b44] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[0_2px_15px_rgba(138,21,56,0.35)] transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Log Manual Order</span>
        </button>
    </div>
</div>

<!-- Order Status Quick Filter Tabs -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-6 font-mono text-xs whitespace-nowrap">
    <?php 
    $tabs = [
        'all' => ['label' => 'All Orders', 'color' => 'text-white'],
        'pending' => ['label' => 'Pending', 'color' => 'text-amber-400'],
        'confirmed' => ['label' => 'Confirmed', 'color' => 'text-blue-400'],
        'processing' => ['label' => 'Processing', 'color' => 'text-purple-400'],
        'shipped' => ['label' => 'Shipped', 'color' => 'text-cyan-400'],
        'delivered' => ['label' => 'Delivered', 'color' => 'text-emerald-400'],
        'cancelled' => ['label' => 'Cancelled', 'color' => 'text-red-400'],
    ];
    foreach ($tabs as $key => $tab): 
        $isActive = ($currentStatus === $key);
        $count = $statusCounts[$key] ?? 0;
    ?>
        <a href="orders.php?status=<?= urlencode($key) ?><?= !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '' ?>" class="px-4 py-2 rounded-xl transition-all border flex items-center gap-2 <?= $isActive ? 'bg-[#8A1538]/30 border-[#ff99ac]/40 text-[#ff99ac] font-bold shadow-lg' : 'bg-[#140f13] border-white/10 text-white/70 hover:text-white hover:border-white/20' ?>">
            <span class="<?= $tab['color'] ?>">&bull;</span>
            <span><?= $tab['label'] ?></span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/10 text-white/80"><?= $count ?></span>
        </a>
    <?php endforeach; ?>
</div>

<!-- Search & Summary Bar -->
<div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 mb-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 shadow-xl font-mono text-xs">
    <form method="GET" class="flex items-center gap-2 flex-1">
        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>">
        <div class="relative flex-1 max-w-md">
            <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search Order ID, name, email, tracking #..." class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-xs focus:border-[#ff99ac] focus:outline-none">
            <span class="absolute left-3 top-3 text-white/30 text-xs">🔍</span>
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold uppercase">
            Search
        </button>
        <?php if (!empty($searchQuery)): ?>
            <a href="orders.php?status=<?= urlencode($currentStatus) ?>" class="text-[#ff99ac] hover:underline px-2">
                Clear
            </a>
        <?php endif; ?>
    </form>

    <div class="flex items-center gap-6 text-white/60">
        <div>Total Orders: <span class="text-white font-bold"><?= count($orders) ?></span></div>
        <div class="border-l border-white/10 pl-4">Revenue: <span class="text-emerald-400 font-bold">₹<?= number_format($totalRevenue, 0, '.', ',') ?></span></div>
    </div>
</div>

<!-- Orders Table -->
<div class="bg-[#140f13] border border-white/10 rounded-2xl overflow-hidden shadow-2xl mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs font-mono">
            <thead class="bg-white/[0.03] border-b border-white/10 text-white/50 uppercase tracking-widest text-[10px]">
                <tr>
                    <th class="py-3.5 px-4">Order ID & Date</th>
                    <th class="py-3.5 px-4">Collector Details</th>
                    <th class="py-3.5 px-4">Specimens Purchased</th>
                    <th class="py-3.5 px-4 text-right">Grand Total</th>
                    <th class="py-3.5 px-4 text-center">Payment</th>
                    <th class="py-3.5 px-4 text-center">Fulfillment Status</th>
                    <th class="py-3.5 px-4">Tracking Courier</th>
                    <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-white/80">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="py-16 text-center text-white/40">
                            No orders found matching your search or status filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): 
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
                        <tr class="hover:bg-white/[0.02] transition-colors group">
                            <!-- Order ID & Date -->
                            <td class="py-3.5 px-4">
                                <button onclick="viewOrderDetails('<?= htmlspecialchars($ord['id']) ?>')" class="font-bold text-[#ff99ac] hover:underline text-left block">
                                    <?= htmlspecialchars($ord['id']) ?>
                                </button>
                                <span class="text-[10px] text-white/40 block mt-0.5">
                                    <?= date('M d, Y &bull; H:i', strtotime($ord['created_at'])) ?>
                                </span>
                            </td>

                            <!-- Collector -->
                            <td class="py-3.5 px-4">
                                <div class="font-sans font-bold text-white text-xs"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                <div class="text-[10px] text-white/40"><?= htmlspecialchars($ord['customer_email']) ?></div>
                                <div class="text-[10px] text-white/40"><?= htmlspecialchars($ord['customer_phone'] ?: '-') ?> &bull; <?= htmlspecialchars($ord['city']) ?></div>
                            </td>

                            <!-- Items Summary -->
                            <td class="py-3.5 px-4 max-w-[220px]">
                                <span class="text-white/80 text-[11px] line-clamp-2" title="<?= htmlspecialchars(strip_tags($ord['items_summary'])) ?>">
                                    <?= $ord['items_summary'] ?: ($ord['item_count'] . ' item(s)') ?>
                                </span>
                            </td>

                            <!-- Grand Total -->
                            <td class="py-3.5 px-4 text-right font-bold text-white text-xs">
                                ₹<?= number_format($ord['grand_total'], 0, '.', ',') ?>
                            </td>

                            <!-- Payment Method -->
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] uppercase font-bold bg-white/5 border border-white/10 text-white/80">
                                    <?= htmlspecialchars($ord['payment_method']) ?>
                                </span>
                            </td>

                            <!-- Fulfillment Status Dropdown -->
                            <td class="py-3.5 px-4 text-center">
                                <select onchange="updateOrderStatus('<?= htmlspecialchars($ord['id']) ?>', this.value)" class="px-2.5 py-1 rounded-lg bg-[#140f13] border <?= $pill ?> text-[10px] uppercase font-bold focus:outline-none">
                                    <option value="pending" <?= $ord['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="confirmed" <?= $ord['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                    <option value="processing" <?= $ord['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                    <option value="shipped" <?= $ord['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                    <option value="delivered" <?= $ord['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="cancelled" <?= $ord['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </td>

                            <!-- Tracking Number -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <input type="text" value="<?= htmlspecialchars($ord['tracking_number'] ?? '') ?>" placeholder="Add tracking #" onchange="updateTracking('<?= htmlspecialchars($ord['id']) ?>', this.value)" class="w-28 px-2 py-1 rounded-lg bg-white/5 border border-white/10 text-white text-[10px] focus:border-[#ff99ac] focus:outline-none">
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <button onclick="viewOrderDetails('<?= htmlspecialchars($ord['id']) ?>')" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/15 text-white/80 hover:text-white border border-white/10 mr-1 transition-colors" title="View Full Receipt">
                                    Invoice
                                </button>
                                <button onclick="deleteOrder('<?= htmlspecialchars($ord['id']) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/25 text-red-400 transition-colors" title="Cancel Order">
                                    ✕
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Order Detail / Invoice Modal -->
<div id="orderDetailModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">ACQUISITION ARCHIVE</span>
                <h3 id="modalOrderId" class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Order Details</h3>
            </div>
            <button onclick="closeOrderDetailModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <div id="modalOrderContent" class="space-y-6 font-mono text-xs">
            <!-- Loaded dynamically via AJAX -->
            <div class="py-12 text-center text-white/40">Loading acquisition dossier...</div>
        </div>
    </div>
</div>

<!-- Log Manual Order Modal -->
<div id="manualOrderModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">MANUAL ACQUISITION</span>
                <h3 class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Log Offline Order</h3>
            </div>
            <button onclick="closeManualOrderModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <form onsubmit="handleManualOrderSubmit(event)" class="space-y-4 font-mono text-xs">
            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Collector Full Name *</label>
                <input type="text" name="customer_name" required placeholder="e.g. Vikramaditya Rao" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Email Address *</label>
                    <input type="email" name="customer_email" required placeholder="collector@domain.com" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Phone Number</label>
                    <input type="text" name="customer_phone" placeholder="+91 98201 00000" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Shipping Address *</label>
                <textarea name="shipping_address" required rows="2" placeholder="Street, Building, Flat No." class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">City *</label>
                    <input type="text" name="city" required placeholder="Mumbai" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Pincode *</label>
                    <input type="text" name="pincode" required placeholder="400001" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div class="pt-2 border-t border-white/10">
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Select Specimen *</label>
                <select id="manualProductSelect" required onchange="calculateManualTotal()" class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                    <option value="">-- Choose 1:64 Specimen --</option>
                    <?php foreach ($productsList as $pl): ?>
                        <option value="<?= htmlspecialchars($pl['id']) ?>" data-name="<?= htmlspecialchars($pl['name']) ?>" data-price="<?= $pl['price'] ?>" data-image="<?= htmlspecialchars($pl['image']) ?>">
                            <?= htmlspecialchars($pl['name']) ?> (₹<?= number_format($pl['price']) ?> &bull; <?= $pl['stock_left'] ?> in stock)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Quantity</label>
                    <input type="number" id="manualQuantity" value="1" min="1" max="10" oninput="calculateManualTotal()" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Payment Mode</label>
                    <select name="payment_method" class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                        <option value="upi">UPI / GPay</option>
                        <option value="card">Credit/Debit Card</option>
                        <option value="cod">Cash on Delivery</option>
                        <option value="bank_transfer">Wire / NEFT</option>
                    </select>
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Grand Total (₹)</label>
                    <input type="text" id="manualGrandTotalDisplay" readonly value="₹0" class="w-full px-4 py-2.5 rounded-xl bg-white/10 border border-white/10 text-emerald-400 font-bold text-sm">
                </div>
            </div>

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Internal Order Notes</label>
                <input type="text" name="notes" placeholder="e.g. Inquired via WhatsApp, acrylic box requested" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button type="button" onclick="closeManualOrderModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70">
                    Cancel
                </button>
                <button type="submit" id="saveOrderBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-bold uppercase transition-all shadow-lg">
                    Confirm Order
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openManualOrderModal() {
    document.getElementById('manualOrderModal').classList.remove('hidden');
}

function closeManualOrderModal() {
    document.getElementById('manualOrderModal').classList.add('hidden');
}

function closeOrderDetailModal() {
    document.getElementById('orderDetailModal').classList.add('hidden');
}

function calculateManualTotal() {
    const sel = document.getElementById('manualProductSelect');
    const opt = sel.options[sel.selectedIndex];
    const qty = parseInt(document.getElementById('manualQuantity').value) || 1;
    const price = parseFloat(opt.getAttribute('data-price')) || 0;
    const total = price * qty;
    document.getElementById('manualGrandTotalDisplay').value = '₹' + total.toLocaleString('en-IN');
}

async function handleManualOrderSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('saveOrderBtn');
    btn.disabled = true;
    btn.textContent = 'Allocating...';

    const form = e.target;
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());

    const sel = document.getElementById('manualProductSelect');
    const opt = sel.options[sel.selectedIndex];
    const qty = parseInt(document.getElementById('manualQuantity').value) || 1;
    const price = parseFloat(opt.getAttribute('data-price')) || 0;

    payload.items = [{
        product_id: opt.value,
        product_name: opt.getAttribute('data-name'),
        unit_price: price,
        quantity: qty,
        image_url: opt.getAttribute('data-image')
    }];
    payload.subtotal = price * qty;
    payload.grand_total = price * qty;

    try {
        const res = await fetch('../backend/api/orders.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        if (result.success) {
            showToast('Order logged successfully into vault!');
            closeManualOrderModal();
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Failed to log order', false);
        }
    } catch (err) {
        showToast('Connection error: ' + err.message, false);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Confirm Order';
    }
}

async function updateOrderStatus(orderId, newStatus) {
    try {
        const res = await fetch(`../backend/api/orders.php?id=${encodeURIComponent(orderId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: newStatus })
        });
        const result = await res.json();
        if (result.success) {
            showToast(`Order ${orderId} marked as ${newStatus}!`);
        } else {
            showToast(result.error || 'Update failed', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}

async function updateTracking(orderId, trackingNumber) {
    try {
        const res = await fetch(`../backend/api/orders.php?id=${encodeURIComponent(orderId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tracking_number: trackingNumber })
        });
        const result = await res.json();
        if (result.success) {
            showToast(`Tracking saved for ${orderId}`);
        } else {
            showToast(result.error || 'Failed to save tracking', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}

async function viewOrderDetails(orderId) {
    document.getElementById('modalOrderId').textContent = 'Order Dossier: ' + orderId;
    document.getElementById('orderDetailModal').classList.remove('hidden');
    const container = document.getElementById('modalOrderContent');
    container.innerHTML = '<div class="py-8 text-center text-white/50">Fetching order invoice...</div>';

    try {
        const res = await fetch(`../backend/api/orders.php?id=${encodeURIComponent(orderId)}`);
        const json = await res.json();
        if (json.success && json.data) {
            const ord = json.data;
            let itemsHtml = '';
            if (ord.items && ord.items.length > 0) {
                ord.items.forEach(it => {
                    itemsHtml += `
                        <div class="flex items-center justify-between p-3 rounded-xl bg-white/[0.03] border border-white/10">
                            <div class="flex items-center gap-3">
                                <img src="${it.image_url || 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85'}" class="w-12 h-10 object-cover rounded-lg bg-black border border-white/10 shrink-0">
                                <div>
                                    <div class="font-bold text-white">${it.product_name}</div>
                                    <div class="text-[10px] text-white/40">Scale: ${it.scale || '1:64'} &bull; Qty: ${it.quantity}</div>
                                </div>
                            </div>
                            <div class="font-bold text-white">₹${parseFloat(it.subtotal || (it.unit_price * it.quantity)).toLocaleString('en-IN')}</div>
                        </div>
                    `;
                });
            } else {
                itemsHtml = '<div class="text-white/40 italic">No item details recorded.</div>';
            }

            container.innerHTML = `
                <!-- Top Summary Pill -->
                <div class="p-4 rounded-2xl bg-[#1c151a] border border-white/10 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-[10px] text-white/40 uppercase">Collector / Recipient</div>
                        <div class="text-sm font-bold text-white font-sans">${ord.customer_name}</div>
                        <div class="text-[10px] text-white/60">${ord.customer_email} &bull; ${ord.customer_phone || ''}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] text-white/40 uppercase">Status</div>
                        <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase bg-[#8A1538]/30 border border-[#ff99ac]/30 text-[#ff99ac]">
                            ${ord.status}
                        </span>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/10">
                    <div class="text-[10px] uppercase font-bold text-[#ff99ac] mb-1">Dispatch Destination</div>
                    <div class="text-white/90 text-xs">${ord.shipping_address}, ${ord.city} - ${ord.pincode}</div>
                    <div class="text-[10px] text-white/40 mt-1">Shipping Mode: ${ord.shipping_method} &bull; Payment: ${ord.payment_method.toUpperCase()}</div>
                    ${ord.tracking_number ? `<div class="text-[10px] text-cyan-400 mt-1 font-bold">Courier Waybill: ${ord.tracking_number}</div>` : ''}
                </div>

                <!-- Items Section -->
                <div>
                    <div class="text-[10px] uppercase font-bold text-white/60 mb-2">Vault Items</div>
                    <div class="space-y-2">
                        ${itemsHtml}
                    </div>
                </div>

                <!-- Financial Breakdown -->
                <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-1.5 text-[11px]">
                    <div class="flex justify-between text-white/60">
                        <span>Items Subtotal:</span>
                        <span>₹${parseFloat(ord.subtotal).toLocaleString('en-IN')}</span>
                    </div>
                    <div class="flex justify-between text-white/60">
                        <span>Allocation Discount:</span>
                        <span class="text-emerald-400">-₹${parseFloat(ord.discount_amount || 0).toLocaleString('en-IN')}</span>
                    </div>
                    <div class="flex justify-between text-white/60">
                        <span>White Glove Courier Fee:</span>
                        <span>₹${parseFloat(ord.shipping_fee || 0).toLocaleString('en-IN')}</span>
                    </div>
                    <div class="flex justify-between text-white font-bold text-sm pt-2 border-t border-white/10">
                        <span>Grand Total Paid:</span>
                        <span class="text-emerald-400 font-mono">₹${parseFloat(ord.grand_total).toLocaleString('en-IN')}</span>
                    </div>
                </div>

                ${ord.notes ? `<div class="text-[10px] text-white/50 italic bg-white/5 p-2.5 rounded-xl border border-white/5">Notes: ${ord.notes}</div>` : ''}

                <div class="flex justify-end gap-3 pt-2">
                    <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold text-xs uppercase">
                        Print Invoice
                    </button>
                    <button onclick="closeOrderDetailModal()" class="px-5 py-2 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-bold text-xs uppercase">
                        Close
                    </button>
                </div>
            `;
        }
    } catch (e) {
        container.innerHTML = '<div class="py-8 text-center text-red-400">Failed to load order dossier: ' + e.message + '</div>';
    }
}

function deleteOrder(orderId) {
    showConfirm('Cancel Order', `Are you sure you want to cancel and remove order ${orderId}?`, async () => {
        try {
            const res = await fetch(`../backend/api/orders.php?id=${encodeURIComponent(orderId)}`, {
                method: 'DELETE'
            });
            const result = await res.json();
            if (result.success) {
                showToast(`Order ${orderId} cancelled.`);
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Failed to cancel order', false);
            }
        } catch (e) {
            showToast('Connection error: ' + e.message, false);
        }
    });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

