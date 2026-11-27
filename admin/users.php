<?php
/**
 * NEO / MOTORS - Collectors & Curator Staff Management
 * Dual tab management for Store Customers (users) and Staff Accounts (admin_users).
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Collector Archives & Staff';
$pdo = get_db();

$tab = $_GET['tab'] ?? 'customers';
$searchQuery = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$vipFilter = $_GET['vip'] ?? '';

// 1. KPI Counts
$totalCustomers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalVIPs = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE vip_tier IN ("Purist VIP", "Patron")')->fetchColumn();
$totalCustomerSpend = (float)$pdo->query('SELECT COALESCE(SUM(total_spent), 0) FROM users')->fetchColumn();
$totalStaff = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

// 2. Fetch Customers
$cWhere = [];
$cParams = [];

if (!empty($statusFilter)) {
    $cWhere[] = 'status = ?';
    $cParams[] = $statusFilter;
}
if (!empty($vipFilter)) {
    $cWhere[] = 'vip_tier = ?';
    $cParams[] = $vipFilter;
}
if (!empty($searchQuery)) {
    $term = "%$searchQuery%";
    $cWhere[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR city LIKE ?)';
    $cParams[] = $term;
    $cParams[] = $term;
    $cParams[] = $term;
    $cParams[] = $term;
}

$cSql = 'SELECT * FROM users';
if (!empty($cWhere)) {
    $cSql .= ' WHERE ' . implode(' AND ', $cWhere);
}
$cSql .= ' ORDER BY created_at DESC';
$cStmt = $pdo->prepare($cSql);
$cStmt->execute($cParams);
$customers = $cStmt->fetchAll();

// 3. Fetch Admin Staff
$staffList = $pdo->query('SELECT id, username, full_name, role, created_at FROM admin_users ORDER BY id ASC')->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="index.php" class="text-xs font-mono text-white/50 hover:text-white">Admin</a>
            <span class="text-white/30 text-xs">/</span>
            <span class="text-xs font-mono text-[#ff99ac] font-bold uppercase">Membership Registry</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-mono uppercase tracking-wide">
            Collectors & Staff Registry
        </h1>
        <p class="text-xs sm:text-sm text-white/50 font-mono mt-1">
            Curate verified 1:64 automotive patrons, allocate VIP status, and manage staff credentials.
        </p>
    </div>

    <div class="flex items-center gap-2.5">
        <?php if ($tab === 'staff'): ?>
            <button onclick="openStaffModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#a31b44] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[0_2px_15px_rgba(138,21,56,0.35)] transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>+ Provision Staff</span>
            </button>
        <?php else: ?>
            <button onclick="openCustomerModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#a31b44] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[0_2px_15px_rgba(138,21,56,0.35)] transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>+ Induct Collector</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Tabs (Customers vs Staff) -->
<div class="flex items-center gap-3 border-b border-white/10 mb-6 font-mono text-xs uppercase tracking-wider">
    <a href="users.php?tab=customers" class="pb-3 px-2 border-b-2 font-bold transition-all flex items-center gap-2 <?= $tab === 'customers' ? 'border-[#ff99ac] text-[#ff99ac]' : 'border-transparent text-white/60 hover:text-white' ?>">
        <span>Vault Collectors (<?= $totalCustomers ?>)</span>
    </a>
    <a href="users.php?tab=staff" class="pb-3 px-2 border-b-2 font-bold transition-all flex items-center gap-2 <?= $tab === 'staff' ? 'border-[#ff99ac] text-[#ff99ac]' : 'border-transparent text-white/60 hover:text-white' ?>">
        <span>Curator Staff (<?= $totalStaff ?>)</span>
    </a>
</div>

<?php if ($tab === 'customers'): ?>

    <!-- 4 KPI Cards for Collectors -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <span class="text-[10px] font-mono uppercase tracking-wider text-white/40 block">Total Collectors</span>
            <div class="text-2xl font-extrabold text-white font-mono mt-1"><?= number_format($totalCustomers) ?></div>
            <span class="text-[10px] text-white/40 font-mono mt-0.5 block">Registered Profiles</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <span class="text-[10px] font-mono uppercase tracking-wider text-amber-400 block font-bold">VIP & Patrons</span>
            <div class="text-2xl font-extrabold text-amber-400 font-mono mt-1"><?= number_format($totalVIPs) ?></div>
            <span class="text-[10px] text-white/40 font-mono mt-0.5 block">High Allocation Tier</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <span class="text-[10px] font-mono uppercase tracking-wider text-emerald-400 block font-bold">Lifetime Value (LTV)</span>
            <div class="text-2xl font-extrabold text-emerald-400 font-mono mt-1">₹<?= number_format($totalCustomerSpend, 0, '.', ',') ?></div>
            <span class="text-[10px] text-white/40 font-mono mt-0.5 block">Collective Purchases</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <span class="text-[10px] font-mono uppercase tracking-wider text-[#ff99ac] block font-bold">Avg Spend / Member</span>
            <div class="text-2xl font-extrabold text-[#ff99ac] font-mono mt-1">
                ₹<?= $totalCustomers > 0 ? number_format($totalCustomerSpend / $totalCustomers, 0, '.', ',') : '0' ?>
            </div>
            <span class="text-[10px] text-white/40 font-mono mt-0.5 block">Per Registered Collector</span>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="p-4 rounded-2xl bg-[#140f13] border border-white/10 mb-6 shadow-xl font-mono text-xs">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="customers">
            <div class="relative flex-1 min-w-[200px]">
                <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search by name, email, phone, city..." class="w-full pl-9 pr-4 py-2 rounded-xl bg-white/5 border border-white/10 text-white text-xs focus:border-[#ff99ac] focus:outline-none">
                <span class="absolute left-3 top-2.5 text-white/30 text-xs">🔍</span>
            </div>

            <!-- VIP Filter -->
            <select name="vip" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs focus:border-[#ff99ac] focus:outline-none">
                <option value="">All Tiers</option>
                <option value="Purist VIP" <?= $vipFilter === 'Purist VIP' ? 'selected' : '' ?>>Purist VIP</option>
                <option value="Patron" <?= $vipFilter === 'Patron' ? 'selected' : '' ?>>Patron</option>
                <option value="Collector" <?= $vipFilter === 'Collector' ? 'selected' : '' ?>>Collector</option>
                <option value="Vault Member" <?= $vipFilter === 'Vault Member' ? 'selected' : '' ?>>Vault Member</option>
            </select>

            <!-- Status Filter -->
            <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs focus:border-[#ff99ac] focus:outline-none">
                <option value="">Status: All</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="banned" <?= $statusFilter === 'banned' ? 'selected' : '' ?>>Banned</option>
            </select>

            <button type="submit" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold uppercase">
                Filter
            </button>
            <?php if (!empty($searchQuery) || !empty($vipFilter) || !empty($statusFilter)): ?>
                <a href="users.php?tab=customers" class="text-[#ff99ac] hover:underline px-2">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="bg-[#140f13] border border-white/10 rounded-2xl overflow-hidden shadow-2xl mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-white/[0.03] border-b border-white/10 text-white/50 uppercase tracking-widest text-[10px]">
                    <tr>
                        <th class="py-3.5 px-4">Collector Profile</th>
                        <th class="py-3.5 px-4">Contact Info</th>
                        <th class="py-3.5 px-4">Location</th>
                        <th class="py-3.5 px-4">VIP Tier</th>
                        <th class="py-3.5 px-4 text-center">Acquisitions</th>
                        <th class="py-3.5 px-4 text-right">Lifetime Spend</th>
                        <th class="py-3.5 px-4 text-center">Account Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 text-white/80">
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="8" class="py-16 text-center text-white/40">
                                No collectors found matching your search criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $c): 
                            $tierColors = [
                                'Purist VIP' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                                'Patron' => 'bg-[#8A1538]/30 text-[#ff99ac] border-[#ff99ac]/30',
                                'Collector' => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
                                'Vault Member' => 'bg-white/10 text-white/80 border-white/20',
                            ];
                            $tierClass = $tierColors[$c['vip_tier']] ?? 'bg-white/10 text-white';

                            $statusClasses = [
                                'active' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                                'inactive' => 'bg-white/5 text-white/50 border-white/10',
                                'banned' => 'bg-red-500/20 text-red-400 border-red-500/30',
                            ];
                            $statusClass = $statusClasses[$c['status']] ?? 'bg-white/10 text-white';
                        ?>
                            <tr class="hover:bg-white/[0.02] transition-colors group">
                                <!-- Profile (Initials + Name) -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#8A1538] to-[#140f13] border border-[#ff99ac]/30 flex items-center justify-center text-white font-bold text-xs uppercase shrink-0">
                                            <?= strtoupper(substr($c['name'], 0, 2)) ?>
                                        </div>
                                        <div>
                                            <span class="font-bold text-white text-xs font-sans block group-hover:text-[#ff99ac] transition-colors">
                                                <?= htmlspecialchars($c['name']) ?>
                                            </span>
                                            <span class="text-[10px] text-white/40 font-mono">
                                                Member since <?= date('M Y', strtotime($c['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Contact -->
                                <td class="py-3.5 px-4">
                                    <div class="text-white/90 text-xs"><?= htmlspecialchars($c['email']) ?></div>
                                    <div class="text-[10px] text-white/40"><?= htmlspecialchars($c['phone'] ?: '-') ?></div>
                                </td>

                                <!-- Location -->
                                <td class="py-3.5 px-4">
                                    <span class="font-bold text-white/80"><?= htmlspecialchars($c['city'] ?: 'Unspecified') ?></span>
                                    <?php if (!empty($c['pincode'])): ?>
                                        <span class="text-[10px] text-white/40 block"><?= htmlspecialchars($c['pincode']) ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- VIP Tier -->
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= $tierClass ?>">
                                        <?= htmlspecialchars($c['vip_tier'] ?: 'Vault Member') ?>
                                    </span>
                                </td>

                                <!-- Acquisitions (Orders count) -->
                                <td class="py-3.5 px-4 text-center">
                                    <a href="orders.php?search=<?= urlencode($c['email']) ?>" class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-white font-bold hover:text-[#ff99ac] transition-colors">
                                        <?= $c['total_orders'] ?> orders &rarr;
                                    </a>
                                </td>

                                <!-- Lifetime Spend -->
                                <td class="py-3.5 px-4 text-right font-bold text-emerald-400">
                                    ₹<?= number_format($c['total_spent'], 0, '.', ',') ?>
                                </td>

                                <!-- Account Status Toggle -->
                                <td class="py-3.5 px-4 text-center">
                                    <button onclick="toggleUserStatus(<?= $c['id'] ?>, '<?= $c['status'] ?>')" class="px-2.5 py-1 rounded-full text-[10px] font-bold border uppercase transition-all <?= $statusClass ?>" title="Click to toggle status">
                                        <?= htmlspecialchars($c['status']) ?>
                                    </button>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button onclick='editCustomer(<?= json_encode($c) ?>)' class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/15 text-white/80 hover:text-white border border-white/10 mr-1 transition-colors">
                                        Edit
                                    </button>
                                    <button onclick="deleteCustomer(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['name'])) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/25 text-red-400 transition-colors">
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

<?php else: ?>

    <!-- Staff Accounts Section -->
    <div class="bg-[#140f13] border border-white/10 rounded-2xl overflow-hidden shadow-2xl mb-8">
        <div class="p-5 border-b border-white/10 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-white font-mono uppercase text-sm">System Staff & Curators</h3>
                <p class="text-xs text-white/50 font-mono mt-0.5">Individuals with access to the NEO / MOTORS administrative vault console.</p>
            </div>
            <button onclick="openStaffModal()" class="px-4 py-2 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-mono text-xs font-bold uppercase transition-all shadow-md">
                + Add Staff Account
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-white/[0.03] border-b border-white/10 text-white/50 uppercase tracking-widest text-[10px]">
                    <tr>
                        <th class="py-3.5 px-4">Staff Member</th>
                        <th class="py-3.5 px-4">Console Username</th>
                        <th class="py-3.5 px-4">Security Role</th>
                        <th class="py-3.5 px-4">Access Granted</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 text-white/80">
                    <?php foreach ($staffList as $st): 
                        $isSuper = ($st['role'] === 'super_admin');
                    ?>
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4 font-bold text-white font-sans text-xs">
                                <?= htmlspecialchars($st['full_name']) ?>
                            </td>
                            <td class="py-3.5 px-4 text-[#ff99ac] font-bold">
                                @<?= htmlspecialchars($st['username']) ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border <?= $isSuper ? 'bg-[#8A1538]/30 text-[#ff99ac] border-[#ff99ac]/30' : 'bg-blue-500/10 text-blue-400 border-blue-500/20' ?>">
                                    <?= htmlspecialchars($st['role']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-white/50">
                                <?= date('M d, Y', strtotime($st['created_at'])) ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button onclick='editStaff(<?= json_encode($st) ?>)' class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/15 text-white/80 hover:text-white border border-white/10 mr-1 transition-colors">
                                    Reset Password / Role
                                </button>
                                <?php if (!$isSuper || count($staffList) > 1): ?>
                                    <button onclick="deleteStaff(<?= $st['id'] ?>, '<?= htmlspecialchars(addslashes($st['username'])) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/25 text-red-400 transition-colors">
                                        Revoke
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<!-- Customer Add / Edit Modal -->
<div id="customerModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">COLLECTOR INDUCTION</span>
                <h3 id="customerModalTitle" class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Add New Collector</h3>
            </div>
            <button onclick="closeCustomerModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <form onsubmit="handleCustomerSubmit(event)" class="space-y-4 font-mono text-xs">
            <input type="hidden" name="id" id="custId" value="">
            <input type="hidden" name="is_edit" id="custIsEdit" value="0">

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Collector Full Name *</label>
                <input type="text" name="name" id="custName" required placeholder="e.g. Vikramaditya Rao" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Email Address *</label>
                    <input type="email" name="email" id="custEmail" required placeholder="collector@domain.com" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Phone Number</label>
                    <input type="text" name="phone" id="custPhone" placeholder="+91 98201 00000" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Shipping / Residential Address</label>
                <textarea name="address" id="custAddress" rows="2" placeholder="Street, Building, Flat No." class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">City</label>
                    <input type="text" name="city" id="custCity" placeholder="Mumbai" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Pincode</label>
                    <input type="text" name="pincode" id="custPincode" placeholder="400001" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">VIP Allocation Tier</label>
                    <select name="vip_tier" id="custTier" class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                        <option value="Vault Member">Vault Member</option>
                        <option value="Collector">Collector</option>
                        <option value="Patron">Patron</option>
                        <option value="Purist VIP">Purist VIP</option>
                    </select>
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Account Status</label>
                    <select name="status" id="custStatus" class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button type="button" onclick="closeCustomerModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70">
                    Cancel
                </button>
                <button type="submit" id="saveCustBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-bold uppercase transition-all shadow-lg">
                    Save Collector Profile
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Staff Add / Edit Modal -->
<div id="staffModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">CURATOR CREDENTIALS</span>
                <h3 id="staffModalTitle" class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Add Staff Account</h3>
            </div>
            <button onclick="closeStaffModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <form onsubmit="handleStaffSubmit(event)" class="space-y-4 font-mono text-xs">
            <input type="hidden" name="id" id="staffId" value="">
            <input type="hidden" name="is_edit" id="staffIsEdit" value="0">

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Full Name *</label>
                <input type="text" name="full_name" id="staffFullName" required placeholder="e.g. Elena Rostova" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Username *</label>
                <input type="text" name="username" id="staffUsername" required placeholder="e.g. elena_curator" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div>
                <label class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Role Privilege</label>
                <select name="role" id="staffRole" class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                    <option value="curator">Curator (Standard)</option>
                    <option value="catalog_manager">Catalog Manager</option>
                    <option value="super_admin">Super Administrator</option>
                </select>
            </div>

            <div>
                <label id="staffPassLabel" class="block uppercase tracking-wider text-white/70 mb-1.5 font-bold">Password *</label>
                <input type="password" name="password" id="staffPassword" required placeholder="Minimum 6 characters" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button type="button" onclick="closeStaffModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70">
                    Cancel
                </button>
                <button type="submit" id="saveStaffBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-bold uppercase transition-all shadow-lg">
                    Provision Credentials
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openCustomerModal() {
    document.getElementById('custId').value = '';
    document.getElementById('custIsEdit').value = '0';
    document.getElementById('customerModalTitle').textContent = 'Add New Collector';
    document.getElementById('saveCustBtn').textContent = 'Save Collector Profile';
    document.getElementById('customerModal').classList.remove('hidden');
}

function closeCustomerModal() {
    document.getElementById('customerModal').classList.add('hidden');
}

function editCustomer(c) {
    document.getElementById('custId').value = c.id;
    document.getElementById('custIsEdit').value = '1';
    document.getElementById('custName').value = c.name;
    document.getElementById('custEmail').value = c.email;
    document.getElementById('custPhone').value = c.phone || '';
    document.getElementById('custAddress').value = c.address || '';
    document.getElementById('custCity').value = c.city || '';
    document.getElementById('custPincode').value = c.pincode || '';
    document.getElementById('custTier').value = c.vip_tier || 'Vault Member';
    document.getElementById('custStatus').value = c.status || 'active';

    document.getElementById('customerModalTitle').textContent = 'Edit Collector: ' + c.name;
    document.getElementById('saveCustBtn').textContent = 'Update Profile';
    document.getElementById('customerModal').classList.remove('hidden');
}

async function handleCustomerSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('saveCustBtn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const form = e.target;
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    const isEdit = payload.is_edit === '1';

    const url = isEdit ? `../backend/api/users.php?id=${encodeURIComponent(payload.id)}` : '../backend/api/users.php';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        if (result.success) {
            showToast(isEdit ? 'Collector details updated!' : 'New collector inducted into vault!');
            closeCustomerModal();
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Failed to save collector', false);
        }
    } catch (err) {
        showToast('Connection error: ' + err.message, false);
    } finally {
        btn.disabled = false;
        btn.textContent = isEdit ? 'Update Profile' : 'Save Collector Profile';
    }
}

async function toggleUserStatus(userId, currentStatus) {
    const nextStatus = currentStatus === 'active' ? 'inactive' : 'active';
    try {
        const res = await fetch(`../backend/api/users.php?id=${encodeURIComponent(userId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: nextStatus })
        });
        const result = await res.json();
        if (result.success) {
            showToast(`User status set to ${nextStatus}!`);
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Status toggle failed', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}

function deleteCustomer(id, name) {
    showConfirm('Decommission Collector', `Are you sure you want to remove "${name}" from the vault membership registry?`, async () => {
        try {
            const res = await fetch(`../backend/api/users.php?id=${encodeURIComponent(id)}`, {
                method: 'DELETE'
            });
            const result = await res.json();
            if (result.success) {
                showToast('Collector profile removed.');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Failed to remove user', false);
            }
        } catch (e) {
            showToast('Connection error: ' + e.message, false);
        }
    });
}

// Staff Functions
function openStaffModal() {
    document.getElementById('staffId').value = '';
    document.getElementById('staffIsEdit').value = '0';
    document.getElementById('staffUsername').disabled = false;
    document.getElementById('staffPassword').required = true;
    document.getElementById('staffPassLabel').textContent = 'Password *';
    document.getElementById('staffModalTitle').textContent = 'Add Staff Account';
    document.getElementById('saveStaffBtn').textContent = 'Provision Credentials';
    document.getElementById('staffModal').classList.remove('hidden');
}

function closeStaffModal() {
    document.getElementById('staffModal').classList.add('hidden');
}

function editStaff(st) {
    document.getElementById('staffId').value = st.id;
    document.getElementById('staffIsEdit').value = '1';
    document.getElementById('staffFullName').value = st.full_name;
    document.getElementById('staffUsername').value = st.username;
    document.getElementById('staffRole').value = st.role;
    document.getElementById('staffPassword').value = '';
    document.getElementById('staffPassword').required = false;
    document.getElementById('staffPassLabel').textContent = 'New Password (Leave blank to keep current)';
    document.getElementById('staffModalTitle').textContent = 'Update Staff: @' + st.username;
    document.getElementById('saveStaffBtn').textContent = 'Update Credentials';
    document.getElementById('staffModal').classList.remove('hidden');
}

async function handleStaffSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('saveStaffBtn');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    const form = e.target;
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    payload.type = 'admin';
    const isEdit = payload.is_edit === '1';

    const url = isEdit ? `../backend/api/users.php?type=admin&id=${encodeURIComponent(payload.id)}` : '../backend/api/users.php?type=admin';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        if (result.success) {
            showToast(isEdit ? 'Staff credentials updated!' : 'Staff account created successfully!');
            closeStaffModal();
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Failed to save staff account', false);
        }
    } catch (err) {
        showToast('Connection error: ' + err.message, false);
    } finally {
        btn.disabled = false;
        btn.textContent = isEdit ? 'Update Credentials' : 'Provision Credentials';
    }
}

function deleteStaff(id, username) {
    showConfirm('Revoke Staff Access', `Are you sure you want to revoke credentials for staff member @${username}?`, async () => {
        try {
            const res = await fetch(`../backend/api/users.php?type=admin&id=${encodeURIComponent(id)}`, {
                method: 'DELETE'
            });
            const result = await res.json();
            if (result.success) {
                showToast(`Staff access for @${username} revoked.`);
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Failed to revoke staff access', false);
            }
        } catch (e) {
            showToast('Connection error: ' + e.message, false);
        }
    });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

