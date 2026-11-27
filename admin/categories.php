<?php
/**
 * NEO / MOTORS - Categories & Collections Management
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Category Management';
$pdo = get_db();

// Fetch categories with live product count
$sql = '
    SELECT c.*, COUNT(p.id) as live_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.collection_id 
    GROUP BY c.id 
    ORDER BY c.number ASC, c.created_at ASC
';
$categories = $pdo->query($sql)->fetchAll();

// Check if editing a specific category
$editingCategory = null;
if (!empty($_GET['edit'])) {
    $editStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $editStmt->execute([$_GET['edit']]);
    $editingCategory = $editStmt->fetch();
}

require_once __DIR__ . '/partials/header.php';
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="index.php" class="text-xs font-mono text-white/50 hover:text-white">Admin</a>
            <span class="text-white/30 text-xs">/</span>
            <span class="text-xs font-mono text-[#ff99ac] font-bold uppercase">Collections</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-mono uppercase tracking-wide">
            Category Architecture
        </h1>
        <p class="text-xs sm:text-sm text-white/50 font-mono mt-1">
            Create, curate, and configure automotive chapters displayed across the website.
        </p>
    </div>

    <button onclick="openAddCategoryModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#8A1538] to-[#5C1422] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-xl transition-all self-start sm:self-auto">
        <span>+ Add New Category</span>
    </button>
</div>

<!-- Inline Category Form (For Add or Edit) -->
<div class="mb-10 p-6 sm:p-8 rounded-3xl bg-[#140f13] border border-white/10 shadow-2xl relative overflow-hidden">
    <div class="absolute -right-16 -top-16 w-64 h-64 bg-[#8A1538]/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="flex items-center justify-between border-b border-white/10 pb-4 mb-6">
        <div>
            <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">
                <?= $editingCategory ? 'EDITING CHAPTER' : 'CURATOR CREATION ENGINE' ?>
            </span>
            <h2 class="text-lg font-extrabold text-white font-mono uppercase">
                <?= $editingCategory ? 'Update: ' . htmlspecialchars($editingCategory['title']) : 'Add New Vault Category' ?>
            </h2>
        </div>
        <?php if ($editingCategory): ?>
            <a href="categories.php" class="text-xs font-mono text-white/50 hover:text-white underline">
                ✕ Cancel Edit
            </a>
        <?php endif; ?>
    </div>

    <form id="categoryManageForm" onsubmit="saveCategory(event)" class="space-y-5">
        <input type="hidden" name="is_edit" value="<?= $editingCategory ? '1' : '0' ?>">
        <input type="hidden" name="original_id" value="<?= $editingCategory ? htmlspecialchars($editingCategory['id']) : '' ?>">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Title -->
            <div class="md:col-span-2">
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Category Title *
                </label>
                <input type="text" name="title" required value="<?= $editingCategory ? htmlspecialchars($editingCategory['title']) : '' ?>" placeholder="e.g. Hypercar Prototypes" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <!-- Number / Sequence -->
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Sequence Number (e.g. 04)
                </label>
                <input type="text" name="number" value="<?= $editingCategory ? htmlspecialchars($editingCategory['number']) : '' ?>" placeholder="04" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm font-mono focus:border-[#ff99ac] focus:outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Tag -->
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Top Kicker Tag (e.g. LE MANS HOMOLOGATION)
                </label>
                <input type="text" name="tag" value="<?= $editingCategory ? htmlspecialchars($editingCategory['tag']) : '' ?>" placeholder="e.g. LE MANS PROVENANCE" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <!-- Badge -->
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Badge Text (e.g. 10 VAULT EDITIONS)
                </label>
                <input type="text" name="badge" value="<?= $editingCategory ? htmlspecialchars($editingCategory['badge']) : '' ?>" placeholder="e.g. 10 ARCHIVE SPECIMENS" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>
        </div>

        <!-- Featured Marques -->
        <div>
            <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                Key Automotive Marques (Bullet separated)
            </label>
            <input type="text" name="marques" value="<?= $editingCategory ? htmlspecialchars($editingCategory['marques']) : '' ?>" placeholder="Bugatti • Pagani • Koenigsegg • McLaren" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
        </div>

        <!-- Descriptions -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Short Editorial Headline Copy
                </label>
                <textarea name="copy" rows="2" placeholder="One-line summary for cards" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"><?= $editingCategory ? htmlspecialchars($editingCategory['copy']) : '' ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    In-Depth Curatorial Lead
                </label>
                <textarea name="lead" rows="2" placeholder="Full chapter description shown on the collection page" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"><?= $editingCategory ? htmlspecialchars($editingCategory['lead']) : '' ?></textarea>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Cover Image URL -->
            <div class="md:col-span-2">
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Cover / Banner Image URL
                </label>
                <input type="url" name="image" value="<?= $editingCategory ? htmlspecialchars($editingCategory['image']) : 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85' ?>" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <!-- Accent Theme Color -->
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-2 font-bold">
                    Accent Theme Color
                </label>
                <div class="flex items-center gap-3">
                    <input type="color" name="color" value="<?= $editingCategory ? htmlspecialchars($editingCategory['color']) : '#8A1538' ?>" class="w-12 h-11 rounded-xl bg-transparent cursor-pointer border border-white/20 p-1">
                    <input type="text" id="catColorText" value="<?= $editingCategory ? htmlspecialchars($editingCategory['color']) : '#8A1538' ?>" readonly class="flex-1 px-3 py-3 rounded-xl bg-white/5 border border-white/10 text-white text-xs font-mono">
                </div>
            </div>
        </div>

        <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
            <?php if ($editingCategory): ?>
                <a href="categories.php" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70 text-xs font-mono uppercase">
                    Cancel
                </a>
            <?php endif; ?>
            <button type="submit" id="saveCatBtn" class="px-8 py-3 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#5C1422] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-lg transition-all">
                <?= $editingCategory ? 'Save Changes' : 'Publish Category' ?>
            </button>
        </div>
    </form>
</div>

<!-- All Categories Table / Grid -->
<div class="space-y-4">
    <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="text-base font-bold text-white font-mono uppercase tracking-wider">
            All Configured Vault Categories (<?= count($categories) ?>)
        </h3>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($categories as $cat): ?>
            <div class="rounded-2xl border border-white/10 bg-[#140f13] overflow-hidden shadow-xl flex flex-col justify-between group">
                <div class="h-44 relative bg-black/40">
                    <img src="<?= htmlspecialchars($cat['image']) ?>" alt="" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#140f13] via-transparent to-black/30"></div>
                    
                    <div class="absolute top-3 left-3 flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-black/80 text-white border border-white/20">
                            #<?= htmlspecialchars($cat['number']) ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-[#8A1538] text-white">
                            <?= htmlspecialchars($cat['tag']) ?>
                        </span>
                    </div>

                    <div class="absolute top-3 right-3 w-4 h-4 rounded-full border border-white/30" style="background-color: <?= htmlspecialchars($cat['color']) ?>"></div>

                    <div class="absolute bottom-3 left-4 right-4">
                        <h4 class="text-xl font-extrabold text-white font-mono uppercase drop-shadow">
                            <?= htmlspecialchars($cat['title']) ?>
                        </h4>
                        <span class="text-xs font-mono text-[#ff99ac] font-bold">
                            <?= htmlspecialchars($cat['id']) ?>
                        </span>
                    </div>
                </div>

                <div class="p-5 space-y-4 flex-1 flex flex-col justify-between">
                    <div>
                        <p class="text-xs font-mono text-[#ff99ac] font-semibold mb-2">
                            <?= htmlspecialchars($cat['marques']) ?>
                        </p>
                        <p class="text-xs text-white/70 line-clamp-2">
                            <?= htmlspecialchars($cat['lead'] ?: $cat['copy']) ?>
                        </p>
                    </div>

                    <div class="pt-4 border-t border-white/10 flex items-center justify-between">
                        <a href="products.php?collection=<?= urlencode($cat['id']) ?>" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-mono text-white font-semibold">
                            <?= $cat['live_count'] ?> Specimens →
                        </a>
                        <div class="flex items-center gap-2">
                            <a href="categories.php?edit=<?= urlencode($cat['id']) ?>" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-mono text-white font-bold transition-colors">
                                Edit
                            </a>
                            <button onclick="deleteCategory('<?= htmlspecialchars($cat['id']) ?>', '<?= htmlspecialchars(addslashes($cat['title'])) ?>')" class="px-3 py-1.5 rounded-lg bg-red-500/20 hover:bg-red-500/30 text-red-400 text-xs font-mono font-bold transition-colors">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    // Sync color
    const formColor = document.querySelector('#categoryManageForm input[name="color"]');
    if (formColor) {
        formColor.addEventListener('input', (e) => {
            document.getElementById('catColorText').value = e.target.value;
        });
    }

    async function saveCategory(e) {
        e.preventDefault();
        const btn = document.getElementById('saveCatBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        const form = e.target;
        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());

        const isEdit = payload.is_edit === '1';
        const url = isEdit ? `../backend/api/collections.php?id=${encodeURIComponent(payload.original_id)}` : '../backend/api/collections.php';
        const method = isEdit ? 'PUT' : 'POST';

        try {
            const res = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await res.json();

            if (result.success) {
                showToast(isEdit ? 'Category updated!' : 'Category created successfully!');
                setTimeout(() => {
                    window.location.href = 'categories.php';
                }, 600);
            } else {
                showToast(result.error || 'Failed to save category', false);
            }
        } catch (err) {
            showToast('Request failed: ' + err.message, false);
        } finally {
            btn.disabled = false;
            btn.textContent = isEdit ? 'Save Changes' : 'Publish Category';
        }
    }

    function deleteCategory(id, title) {
        showConfirm('Remove Category Pillar', `Are you sure you want to remove "${title}"? Any linked specimens will be decommissioned.`, async () => {
            try {
                const res = await fetch(`../backend/api/collections.php?id=${encodeURIComponent(id)}`, {
                    method: 'DELETE'
                });
                const result = await res.json();
                if (result.success) {
                    showToast(`Category "${title}" removed from vault.`);
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    showToast(result.error || 'Failed to delete category', false);
                }
            } catch (err) {
                showToast('Request failed: ' + err.message, false);
            }
        });
    }
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

