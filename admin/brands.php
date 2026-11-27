<?php
/**
 * NEO / MOTORS - Brands Management
 */
require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Prestige Brands';
$pdo = get_db();

// Fetch brands with product count
$sql = '
    SELECT b.*, COUNT(p.id) as live_count 
    FROM brands b 
    LEFT JOIN products p ON (b.name = p.brand OR b.slug = p.brand_slug) 
    GROUP BY b.slug 
    ORDER BY b.name ASC
';
$brands = $pdo->query($sql)->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="index.php" class="text-xs font-mono text-white/50 hover:text-white">Admin</a>
            <span class="text-white/30 text-xs">/</span>
            <span class="text-xs font-mono text-[#ff99ac] font-bold uppercase">Brands</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-mono uppercase tracking-wide">
            Prestige Marque Partners
        </h1>
        <p class="text-xs sm:text-sm text-white/50 font-mono mt-1">
            Precision diecast manufacturers, official licensing, and tooling partners.
        </p>
    </div>

    <button onclick="openBrandModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-[#8A1538] to-[#5C1422] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-xl transition-all self-start sm:self-auto">
        <span>+ Add New Brand</span>
    </button>
</div>

<!-- Brands Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($brands as $b): ?>
        <div class="rounded-2xl border border-white/10 bg-[#140f13] p-6 shadow-xl flex flex-col justify-between hover:border-[#ff99ac]/30 transition-all group">
            <div>
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold block">
                            <?= htmlspecialchars($b['origin']) ?> • <?= htmlspecialchars($b['founded']) ?>
                        </span>
                        <h3 class="text-xl font-extrabold text-white font-mono uppercase tracking-tight group-hover:text-[#ff99ac] transition-colors">
                            <?= htmlspecialchars($b['name']) ?>
                        </h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-white/10 text-white shrink-0">
                        <?= $b['live_count'] ?> MODELS
                    </span>
                </div>

                <p class="text-xs font-mono text-white/80 font-semibold mb-2">
                    <?= htmlspecialchars($b['specialty']) ?>
                </p>
                <p class="text-xs text-white/50 line-clamp-3 leading-relaxed mb-4">
                    <?= htmlspecialchars($b['desc_text']) ?>
                </p>
            </div>

            <div class="pt-4 border-t border-white/10 flex items-center justify-between text-xs font-mono">
                <a href="products.php?brand=<?= urlencode($b['name']) ?>" class="text-[#ff99ac] hover:underline font-bold">
                    View Catalog Models →
                </a>
                <button onclick="deleteBrand('<?= htmlspecialchars($b['slug']) ?>', '<?= htmlspecialchars(addslashes($b['name'])) ?>')" class="text-red-400 hover:text-red-300">
                    Delete
                </button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Add Brand Modal -->
<div id="brandModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-5 shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">PARTNER REGISTRATION</span>
                <h3 class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Add New Brand</h3>
            </div>
            <button onclick="closeBrandModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                ✕
            </button>
        </div>

        <form onsubmit="saveBrand(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Brand Name *</label>
                <input type="text" name="name" required placeholder="e.g. INNO64" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Origin</label>
                    <input type="text" name="origin" placeholder="e.g. HONG KONG" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Founded</label>
                    <input type="text" name="founded" placeholder="e.g. EST. 2016" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Specialty</label>
                <input type="text" name="specialty" placeholder="e.g. Touring Cars & Custom JDM Castings" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Description</label>
                <textarea name="desc" rows="2" placeholder="Brief manufacturer summary" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button type="button" onclick="closeBrandModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70 text-xs font-mono uppercase">
                    Cancel
                </button>
                <button type="submit" id="saveBrandBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white text-xs font-mono font-bold uppercase tracking-wider shadow-lg">
                    Register Brand
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openBrandModal() {
        document.getElementById('brandModal').classList.remove('hidden');
    }
    function closeBrandModal() {
        document.getElementById('brandModal').classList.add('hidden');
    }

    async function saveBrand(e) {
        e.preventDefault();
        const btn = document.getElementById('saveBrandBtn');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        const formData = new FormData(e.target);
        const payload = Object.fromEntries(formData.entries());

        try {
            const res = await fetch('../backend/api/brands.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await res.json();
            if (result.success) {
                showToast(`Brand "${payload.name}" registered!`);
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(result.error || 'Failed to save brand', false);
            }
        } catch (err) {
            showToast('Request failed: ' + err.message, false);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Register Brand';
        }
    }

    function deleteBrand(slug, name) {
        showConfirm('Remove Brand Marque', `Are you sure you want to remove "${name}" from the vault archive?`, async () => {
            try {
                const res = await fetch(`../backend/api/brands.php?slug=${encodeURIComponent(slug)}`, {
                    method: 'DELETE'
                });
                const result = await res.json();
                if (result.success) {
                    showToast(`Brand "${name}" deleted.`);
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    showToast(result.error || 'Failed to delete brand', false);
                }
            } catch (err) {
                showToast('Request failed: ' + err.message, false);
            }
        });
    }
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

