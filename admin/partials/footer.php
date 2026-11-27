    </main>

    <!-- Global Toast Notification Container -->
    <div id="toastNotification" class="fixed bottom-6 right-6 z-50 transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none">
        <div class="px-5 py-3 rounded-2xl bg-[#1c141a] border border-[#ff99ac]/40 text-white font-mono text-xs flex items-center gap-3 shadow-2xl">
            <span id="toastIcon" class="w-2.5 h-2.5 rounded-full bg-[#ff99ac] animate-pulse"></span>
            <span id="toastMessage">Operation completed successfully</span>
        </div>
    </div>

    <!-- Global Custom Confirmation Modal -->
    <div id="globalConfirmModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
        <div class="bg-[#140f13] border border-red-500/30 rounded-3xl max-w-md w-full p-6 sm:p-7 space-y-5 shadow-2xl">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-red-500/15 border border-red-500/30 flex items-center justify-center text-red-400 font-bold font-mono">
                    !
                </div>
                <div>
                    <h4 id="confirmTitle" class="text-base font-bold text-white font-mono uppercase">Confirm Action</h4>
                    <p class="text-xs text-white/50 font-mono mt-0.5">Automotive Vault Security Protocol</p>
                </div>
            </div>
            <p id="confirmMessage" class="text-sm text-white/80 leading-relaxed font-sans">
                Are you sure you want to proceed with this operation?
            </p>
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/10 font-mono text-xs">
                <button type="button" onclick="closeConfirmModal(false)" class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-white/70">
                    Cancel
                </button>
                <button type="button" id="confirmActionBtn" class="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white font-bold uppercase transition-all shadow-lg">
                    Confirm Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Add Category Modal (Accessible globally) -->
    <div id="globalCategoryModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
        <div class="bg-[#140f13] border border-white/15 rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                <div>
                    <span class="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">VAULT ARCHIVE</span>
                    <h3 class="text-xl font-extrabold text-white font-mono uppercase tracking-wide">Add New Category</h3>
                </div>
                <button onclick="closeAddCategoryModal()" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono">
                    ✕
                </button>
            </div>

            <form id="globalCategoryForm" onsubmit="handleCategorySubmit(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Category Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Hypercar Prototypes" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none focus:ring-1 focus:ring-[#ff99ac]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Category Number</label>
                        <input type="text" name="number" placeholder="e.g. 04" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Tag / Provenance</label>
                        <input type="text" name="tag" placeholder="e.g. TRACK WEAPONS" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Featured Marques</label>
                    <input type="text" name="marques" placeholder="e.g. Bugatti • Pagani • Koenigsegg" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Short Copy / Description</label>
                    <textarea name="copy" rows="2" placeholder="Brief summary of this automotive category" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Accent Color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="color" value="#8A1538" class="w-10 h-10 rounded-lg cursor-pointer bg-transparent border-0">
                            <input type="text" id="colorText" value="#8A1538" readonly class="flex-1 px-3 py-2 rounded-xl bg-white/5 border border-white/10 text-white text-xs font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Badge Text</label>
                        <input type="text" name="badge" placeholder="e.g. 8 ARCHIVE MODELS" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase tracking-wider text-white/70 mb-1.5 font-bold">Cover Image URL</label>
                    <input type="url" name="image" placeholder="https://images.unsplash.com/..." value="https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85" class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none">
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                    <button type="button" onclick="closeAddCategoryModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70 text-xs font-mono uppercase tracking-wider">
                        Cancel
                    </button>
                    <button type="submit" id="saveCategoryBtn" class="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white text-xs font-mono font-bold uppercase tracking-wider transition-all shadow-lg">
                        Create Category
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        function showToast(message, isSuccess = true) {
            const toast = document.getElementById('toastNotification');
            const msgEl = document.getElementById('toastMessage');
            const iconEl = document.getElementById('toastIcon');
            
            if (!toast || !msgEl || !iconEl) return;
            msgEl.textContent = message;
            iconEl.className = 'w-2.5 h-2.5 rounded-full ' + (isSuccess ? 'bg-[#ff99ac] animate-pulse' : 'bg-red-500');
            
            toast.classList.remove('translate-y-24', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
            
            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-24', 'opacity-0');
            }, 3200);
        }

        let confirmCallback = null;
        function showConfirm(title, message, callback) {
            confirmCallback = callback;
            document.getElementById('confirmTitle').textContent = title || 'Confirm Action';
            document.getElementById('confirmMessage').textContent = message || 'Are you sure you want to proceed?';
            const btn = document.getElementById('confirmActionBtn');
            btn.onclick = () => {
                closeConfirmModal(true);
                if (typeof confirmCallback === 'function') confirmCallback();
            };
            document.getElementById('globalConfirmModal').classList.remove('hidden');
        }

        function closeConfirmModal() {
            document.getElementById('globalConfirmModal').classList.add('hidden');
        }

        function openAddCategoryModal() {
            document.getElementById('globalCategoryModal').classList.remove('hidden');
        }

        function closeAddCategoryModal() {
            document.getElementById('globalCategoryModal').classList.add('hidden');
        }

        // Keep color text synced
        const colorInput = document.querySelector('input[name="color"]');
        if (colorInput) {
            colorInput.addEventListener('input', (e) => {
                const ct = document.getElementById('colorText');
                if (ct) ct.value = e.target.value;
            });
        }

        async function handleCategorySubmit(e) {
            e.preventDefault();
            const btn = document.getElementById('saveCategoryBtn');
            btn.disabled = true;
            btn.textContent = 'Saving...';

            const form = e.target;
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            try {
                const res = await fetch('../backend/api/collections.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await res.json();

                if (result.success) {
                    showToast('Category "' + payload.title + '" added to vault!');
                    form.reset();
                    closeAddCategoryModal();
                    setTimeout(() => {
                        window.location.reload();
                    }, 600);
                } else {
                    showToast(result.error || 'Failed to save category', false);
                }
            } catch (err) {
                showToast('Connection error: ' + err.message, false);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Create Category';
            }
        }
    </script>
</body>
</html>
