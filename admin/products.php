<?php
/**
 * NEO / MOTORS - Products & Catalogue Management
 * Complete CRUD, instant stock restock, featured toggles, duplicate specimen, and CSV export.
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Specimen Catalogue';
$pdo = get_db();

// Fetch categories and brands for dropdowns
$categories = $pdo->query('SELECT id, title, number FROM categories ORDER BY number ASC')->fetchAll();
$brands = $pdo->query('SELECT slug, name FROM brands ORDER BY name ASC')->fetchAll();

// Filters & Sorting
$selectedCollection = $_GET['collection'] ?? '';
$selectedBrand = $_GET['brand'] ?? '';
$stockStatus = $_GET['stock_status'] ?? '';
$searchQuery = $_GET['search'] ?? '';
$sortBy = $_GET['sort'] ?? 'newest';

$where = [];
$params = [];

if (!empty($selectedCollection)) {
    $where[] = 'p.collection_id = ?';
    $params[] = $selectedCollection;
}
if (!empty($selectedBrand)) {
    $where[] = 'p.brand = ?';
    $params[] = $selectedBrand;
}
if ($stockStatus === 'low') {
    $where[] = 'p.stock_left <= 3 AND p.stock_left > 0';
} elseif ($stockStatus === 'out') {
    $where[] = 'p.stock_left = 0';
} elseif ($stockStatus === 'in_stock') {
    $where[] = 'p.stock_left > 0';
}

if (!empty($searchQuery)) {
    $term = "%$searchQuery%";
    $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.chassis_number LIKE ? OR p.tag LIKE ?)';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$orderClause = match ($sortBy) {
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'stock_asc' => 'p.stock_left ASC',
    'name_asc' => 'p.name ASC',
    default => 'p.created_at DESC, p.id ASC',
};

$sql = "
    SELECT p.*, c.title as cat_title, c.color as cat_color 
    FROM products p 
    LEFT JOIN categories c ON p.collection_id = c.id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= " ORDER BY $orderClause";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Check if editing specific item via URL
$editingProduct = null;
if (!empty($_GET['edit'])) {
    $eStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $eStmt->execute([$_GET['edit']]);
    $editingProduct = $eStmt->fetch();
    if ($editingProduct) {
        $editingProduct['specs'] = json_decode($editingProduct['specs'] ?? '{}', true);
        $editingProduct['gallery'] = json_decode($editingProduct['gallery'] ?? '[]', true);
    }
}

require_once __DIR__ . '/partials/header.php';
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="index.php" class="text-xs font-mono text-white/50 hover:text-white">Admin</a>
            <span class="text-white/30 text-xs">/</span>
            <span class="text-xs font-mono text-[#ff99ac] font-bold uppercase">Catalogue Vault</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-mono uppercase tracking-wide">
            Specimen Allocations
        </h1>
        <p class="text-xs sm:text-sm text-white/50 font-mono mt-1">
            Manage miniature 1:64 automotive models, adjust inventory, specs, and gallery archives.
        </p>
    </div>

    <div class="flex items-center gap-2.5">
        <button onclick="exportToCSV()" class="px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white font-mono text-xs uppercase tracking-wider flex items-center gap-2 transition-all">
            <svg class="w-4 h-4 text-[#ff99ac]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Export CSV</span>
        </button>
        <button onclick="openProductModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#a31b44] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-[0_2px_15px_rgba(138,21,56,0.35)] transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Add Specimen</span>
        </button>
    </div>
</div>

<!-- Filters Bar -->
<div class="p-4 sm:p-5 rounded-2xl bg-[#140f13] border border-white/10 mb-8 shadow-xl">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <!-- Search Input -->
        <div class="sm:col-span-2 relative">
            <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search name, brand, chassis, tag..." class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-xs font-mono focus:border-[#ff99ac] focus:outline-none">
            <span class="absolute left-3 top-3 text-white/30 text-xs">🔍</span>
        </div>

        <!-- Category Dropdown -->
        <div>
            <select name="collection" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs font-mono focus:border-[#ff99ac] focus:outline-none">
                <option value="">All Categories (<?= count($categories) ?>)</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c['id']) ?>" <?= $selectedCollection === $c['id'] ? 'selected' : '' ?>>
                        #<?= $c['number'] ?> <?= htmlspecialchars($c['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Brand Dropdown -->
        <div>
            <select name="brand" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs font-mono focus:border-[#ff99ac] focus:outline-none">
                <option value="">All Brands (<?= count($brands) ?>)</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= htmlspecialchars($b['name']) ?>" <?= $selectedBrand === $b['name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Stock Status Dropdown -->
        <div>
            <select name="stock_status" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs font-mono focus:border-[#ff99ac] focus:outline-none">
                <option value="">Stock: All</option>
                <option value="in_stock" <?= $stockStatus === 'in_stock' ? 'selected' : '' ?>>In Stock (&gt; 0)</option>
                <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Low Stock (&le; 3)</option>
                <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock (0)</option>
            </select>
        </div>

        <!-- Sort By Dropdown -->
        <div>
            <select name="sort" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-xs font-mono focus:border-[#ff99ac] focus:outline-none">
                <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Sort: Newest First</option>
                <option value="price_asc" <?= $sortBy === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sortBy === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="stock_asc" <?= $sortBy === 'stock_asc' ? 'selected' : '' ?>>Stock: Lowest First</option>
                <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Name: A &rarr; Z</option>
            </select>
        </div>
    </form>

    <div class="flex items-center justify-between mt-3 pt-3 border-t border-white/5 text-xs font-mono text-white/50">
        <div>
            Showing <span class="text-white font-bold"><?= count($products) ?></span> specimens in vault catalogue
        </div>
        <?php if (!empty($selectedCollection) || !empty($selectedBrand) || !empty($stockStatus) || !empty($searchQuery)): ?>
            <a href="products.php" class="text-xs font-mono text-[#ff99ac] hover:underline">
                Clear Filters ✕
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Products Table -->
<div class="bg-[#140f13] border border-white/10 rounded-2xl overflow-hidden shadow-2xl mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs font-mono">
            <thead class="bg-white/[0.03] border-b border-white/10 text-white/50 uppercase tracking-widest text-[10px]">
                <tr>
                    <th class="py-3.5 px-4 text-center w-12">Featured</th>
                    <th class="py-3.5 px-4">Specimen Model</th>
                    <th class="py-3.5 px-4">Brand</th>
                    <th class="py-3.5 px-4">Category</th>
                    <th class="py-3.5 px-4">Scale</th>
                    <th class="py-3.5 px-4">Price</th>
                    <th class="py-3.5 px-4">Inventory (Stock)</th>
                    <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-white/80">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="py-16 text-center text-white/40">
                            No diecast specimens found matching your filter criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): 
                        $isLow = $p['stock_left'] <= 3;
                        $isOut = $p['stock_left'] == 0;
                        $isFeatured = (bool)($p['is_featured'] ?? 1);
                    ?>
                        <tr class="hover:bg-white/[0.02] transition-colors group">
                            <!-- Featured Star Toggle -->
                            <td class="py-3.5 px-4 text-center">
                                <button onclick="toggleFeatured('<?= htmlspecialchars($p['id']) ?>', this)" title="Toggle Featured on Storefront" class="p-1 rounded-md hover:bg-white/10 transition-colors">
                                    <span class="text-base <?= $isFeatured ? 'text-amber-400' : 'text-white/20' ?>">&#9733;</span>
                                </button>
                            </td>

                            <!-- Model & Details -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($p['image']) ?>" alt="" class="w-14 h-12 rounded-xl object-cover bg-black/40 border border-white/10 shrink-0 group-hover:scale-105 transition-transform duration-200">
                                    <div class="min-w-0">
                                        <span class="font-bold text-white text-xs block group-hover:text-[#ff99ac] transition-colors truncate max-w-[260px]">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </span>
                                        <div class="text-[10px] text-white/40 font-mono mt-0.5 flex items-center gap-2">
                                            <span><?= htmlspecialchars($p['chassis_number']) ?></span>
                                            <span>&bull;</span>
                                            <span><?= $p['year'] ?></span>
                                            <span>&bull;</span>
                                            <span class="text-[#ff99ac] font-bold"><?= htmlspecialchars($p['tag']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Brand -->
                            <td class="py-3.5 px-4 font-bold text-white/90">
                                <a href="products.php?brand=<?= urlencode($p['brand']) ?>" class="hover:text-[#ff99ac] transition-colors">
                                    <?= htmlspecialchars($p['brand']) ?>
                                </a>
                            </td>

                            <!-- Category -->
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#8A1538]/25 border border-[#ff99ac]/30 text-[#ff99ac]">
                                    <?= htmlspecialchars($p['cat_title'] ?: $p['collection_name']) ?>
                                </span>
                            </td>

                            <!-- Scale & Material -->
                            <td class="py-3.5 px-4 text-white/70">
                                <span class="px-2 py-0.5 rounded bg-white/5 border border-white/10 text-[10px]">
                                    <?= htmlspecialchars($p['scale']) ?>
                                </span>
                            </td>

                            <!-- Price -->
                            <td class="py-3.5 px-4 font-bold text-white">
                                <div><?= htmlspecialchars($p['price_formatted']) ?></div>
                                <?php if (!empty($p['original_price'])): ?>
                                    <div class="text-[10px] text-white/30 line-through"><?= htmlspecialchars($p['original_price']) ?></div>
                                <?php endif; ?>
                            </td>

                            <!-- Stock Controller with Quick +/- Buttons -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <button onclick="inlineAdjustStock('<?= htmlspecialchars($p['id']) ?>', -1, this)" class="w-6 h-6 rounded-md bg-white/5 hover:bg-white/15 text-white/70 hover:text-white flex items-center justify-center font-mono font-bold text-xs transition-colors" title="Decrement Stock">
                                        -
                                    </button>
                                    <span class="stock-badge px-2.5 py-1 rounded-md text-[10px] font-bold min-w-[50px] text-center <?= $isOut ? 'bg-red-500/30 text-red-300 border border-red-500/40' : ($isLow ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30') ?>">
                                        <?= $p['stock_left'] ?> in vault
                                    </span>
                                    <button onclick="inlineAdjustStock('<?= htmlspecialchars($p['id']) ?>', 1, this)" class="w-6 h-6 rounded-md bg-white/5 hover:bg-white/15 text-white/70 hover:text-white flex items-center justify-center font-mono font-bold text-xs transition-colors" title="Increment Stock">
                                        +
                                    </button>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <button onclick='editProduct(<?= json_encode($p) ?>)' class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/15 text-white/80 hover:text-white border border-white/10 mr-1 transition-colors" title="Edit Specimen">
                                    Edit
                                </button>
                                <button onclick="duplicateProduct('<?= htmlspecialchars($p['id']) ?>')" class="px-2.5 py-1.5 rounded-lg bg-[#8A1538]/30 hover:bg-[#8A1538] text-white/90 border border-[#ff99ac]/20 mr-1 transition-colors" title="Duplicate Specimen">
                                    Clone
                                </button>
                                <button onclick="deleteProduct('<?= htmlspecialchars($p['id']) ?>', '<?= htmlspecialchars(addslashes($p['name'])) ?>')" class="px-2.5 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/25 text-red-400 transition-colors" title="Delete Specimen">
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

<!-- Product Add / Edit Modal -->
<div id="productModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">SPECIMEN ALLOCATION</span>
                <h3 id="productModalTitle" class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Add New Specimen</h3>
            </div>
            <button onclick="closeProductModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <form id="productForm" onsubmit="saveProduct(event)" class="space-y-4">
            <input type="hidden" name="is_edit" id="prodIsEdit" value="0">
            <input type="hidden" name="id" id="prodId" value="">

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Specimen Model Name *</label>
                <input type="text" name="name" id="prodName" required placeholder="e.g. Porsche 911 GT3 RS (992)" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Brand *</label>
                    <select name="brand" id="prodBrand" required class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                        <?php foreach ($brands as $b): ?>
                            <option value="<?= htmlspecialchars($b['name']) ?>"><?= htmlspecialchars($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Category / Collection *</label>
                    <select name="collectionId" id="prodCollectionId" required class="w-full px-4 py-2.5 rounded-xl bg-[#1c151a] border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['id']) ?>">#<?= $c['number'] ?> <?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Price (₹) *</label>
                    <input type="number" name="price" id="prodPrice" required placeholder="1899" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Original Price (₹)</label>
                    <input type="text" name="originalPrice" id="prodOrigPrice" placeholder="₹2,499" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Stock Quantity *</label>
                    <input type="number" name="stockLeft" id="prodStock" required value="5" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Scale</label>
                    <input type="text" name="scale" id="prodScale" value="1:64" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Release Year</label>
                    <input type="number" name="year" id="prodYear" value="2024" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Tag / Provenance</label>
                    <input type="text" name="tag" id="prodTag" value="VAULT EXCLUSIVE" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Chassis Number / Serial Code</label>
                <input type="text" name="chassisNumber" id="prodChassis" placeholder="Auto-generated if left blank (e.g. NM-992-GT3)" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Cover Image URL *</label>
                <div class="flex items-center gap-3">
                    <input type="url" name="image" id="prodImage" required placeholder="https://images.unsplash.com/..." class="flex-1 px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none" oninput="updateImagePreview(this.value)">
                    <img id="imagePreview" src="https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85" alt="Preview" class="w-12 h-10 rounded-lg object-cover bg-black border border-white/15 shrink-0">
                </div>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Short Curatorial Description</label>
                <textarea name="description" id="prodDesc" rows="2" placeholder="Summary of technical engineering and provenance" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70 text-xs font-mono uppercase tracking-wider">
                    Cancel
                </button>
                <button type="submit" id="saveProductBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white text-xs font-mono font-bold uppercase tracking-wider transition-all shadow-lg">
                    Save Specimen
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updateImagePreview(url) {
    const preview = document.getElementById('imagePreview');
    if (preview && url) {
        preview.src = url;
    }
}

function openProductModal() {
    document.getElementById('productForm').reset();
    document.getElementById('prodIsEdit').value = '0';
    document.getElementById('prodId').value = '';
    document.getElementById('productModalTitle').textContent = 'Add New Specimen';
    document.getElementById('saveProductBtn').textContent = 'Create Specimen';
    document.getElementById('productModal').classList.remove('hidden');
}

function closeProductModal() {
    document.getElementById('productModal').classList.add('hidden');
}

function editProduct(prod) {
    document.getElementById('productForm').reset();
    document.getElementById('prodIsEdit').value = '1';
    document.getElementById('prodId').value = prod.id;
    document.getElementById('prodName').value = prod.name;
    document.getElementById('prodBrand').value = prod.brand;
    document.getElementById('prodCollectionId').value = prod.collection_id;
    document.getElementById('prodPrice').value = prod.price;
    document.getElementById('prodOrigPrice').value = prod.original_price || '';
    document.getElementById('prodStock').value = prod.stock_left;
    document.getElementById('prodScale').value = prod.scale || '1:64';
    document.getElementById('prodYear').value = prod.year || 2024;
    document.getElementById('prodTag').value = prod.tag || 'FEATURED';
    document.getElementById('prodChassis').value = prod.chassis_number || '';
    document.getElementById('prodImage').value = prod.image;
    document.getElementById('prodDesc').value = prod.description || '';
    updateImagePreview(prod.image);

    document.getElementById('productModalTitle').textContent = 'Edit Specimen: ' + prod.name;
    document.getElementById('saveProductBtn').textContent = 'Update Specimen';
    document.getElementById('productModal').classList.remove('hidden');
}

async function saveProduct(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProductBtn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const form = e.target;
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    const isEdit = payload.is_edit === '1';

    const url = isEdit ? `../backend/api/products.php?id=${encodeURIComponent(payload.id)}` : '../backend/api/products.php';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();

        if (result.success) {
            showToast(isEdit ? 'Specimen updated successfully!' : 'New specimen added to vault!');
            closeProductModal();
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(result.error || 'Failed to save specimen', false);
        }
    } catch (err) {
        showToast('Connection error: ' + err.message, false);
    } finally {
        btn.disabled = false;
        btn.textContent = isEdit ? 'Update Specimen' : 'Create Specimen';
    }
}

async function inlineAdjustStock(productId, delta, btnEl) {
    btnEl.disabled = true;
    try {
        const res = await fetch(`../backend/api/products.php?id=${encodeURIComponent(productId)}&action=stock_delta`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ delta: delta })
        });
        const result = await res.json();
        if (result.success) {
            const row = btnEl.closest('tr');
            const badge = row.querySelector('.stock-badge');
            if (badge) {
                badge.textContent = `${result.stock_left} in vault`;
                if (result.stock_left === 0) {
                    badge.className = 'stock-badge px-2.5 py-1 rounded-md text-[10px] font-bold min-w-[50px] text-center bg-red-500/30 text-red-300 border border-red-500/40';
                } else if (result.stock_left <= 3) {
                    badge.className = 'stock-badge px-2.5 py-1 rounded-md text-[10px] font-bold min-w-[50px] text-center bg-amber-500/20 text-amber-300 border border-amber-500/30';
                } else {
                    badge.className = 'stock-badge px-2.5 py-1 rounded-md text-[10px] font-bold min-w-[50px] text-center bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                }
            }
            showToast(`Stock updated to ${result.stock_left}`);
        } else {
            showToast(result.error || 'Stock adjustment failed', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    } finally {
        btnEl.disabled = false;
    }
}

async function toggleFeatured(productId, btnEl) {
    try {
        const res = await fetch(`../backend/api/products.php?id=${encodeURIComponent(productId)}&action=toggle_featured`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' }
        });
        const result = await res.json();
        if (result.success) {
            const star = btnEl.querySelector('span');
            if (star) {
                star.className = result.is_featured === 1 ? 'text-base text-amber-400' : 'text-base text-white/20';
            }
            showToast(result.is_featured === 1 ? 'Featured on storefront' : 'Removed from featured');
        } else {
            showToast(result.error || 'Toggle failed', false);
        }
    } catch (e) {
        showToast('Connection error: ' + e.message, false);
    }
}

async function duplicateProduct(productId) {
    showConfirm('Duplicate Specimen', 'Create a copy of this specimen with a unique chassis identifier?', async () => {
        try {
            const res = await fetch('../backend/api/products.php?action=duplicate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ source_id: productId })
            });
            const result = await res.json();
            if (result.success) {
                showToast(result.message || 'Specimen cloned successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Duplicate failed', false);
            }
        } catch (e) {
            showToast('Connection error: ' + e.message, false);
        }
    });
}

function deleteProduct(id, name) {
    showConfirm('Decommission Specimen', `Are you sure you want to decommission "${name}" from the vault archive? This action cannot be undone.`, async () => {
        try {
            const res = await fetch(`../backend/api/products.php?id=${encodeURIComponent(id)}`, {
                method: 'DELETE'
            });
            const result = await res.json();
            if (result.success) {
                showToast('Specimen decommissioned from vault!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Failed to delete specimen', false);
            }
        } catch (err) {
            showToast('Connection error: ' + err.message, false);
        }
    });
}

function exportToCSV() {
    const rows = [
        ['ID', 'Name', 'Brand', 'Collection', 'Scale', 'Price', 'Stock', 'Year', 'Chassis', 'Tag']
    ];
    <?php foreach ($products as $p): ?>
    rows.push([
        <?= json_encode($p['id']) ?>,
        <?= json_encode($p['name']) ?>,
        <?= json_encode($p['brand']) ?>,
        <?= json_encode($p['collection_name']) ?>,
        <?= json_encode($p['scale']) ?>,
        <?= json_encode($p['price']) ?>,
        <?= json_encode($p['stock_left']) ?>,
        <?= json_encode($p['year']) ?>,
        <?= json_encode($p['chassis_number']) ?>,
        <?= json_encode($p['tag']) ?>
    ]);
    <?php endforeach; ?>

    let csvContent = 'data:text/csv;charset=utf-8,' + rows.map(e => e.map(cell => '"' + ('' + cell).replace(/"/g, '""') + '"').join(',')).join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', 'neomotors_catalogue_' + new Date().toISOString().slice(0,10) + '.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    showToast('Catalogue CSV exported successfully!');
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
