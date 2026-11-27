<?php
/**
 * NEO / MOTORS - Admin Panel Header Partial
 * Unified luxury automotive dark aesthetic with responsive navigation and quick actions.
 */
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>NEO/MOTORS Admin Vault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        vault: {
                            bg: '#0c090b',
                            card: '#140f13',
                            border: 'rgba(255, 255, 255, 0.08)',
                            burgundy: '#8A1538',
                            pink: '#ff99ac',
                            ink: '#f5f2eb'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #0c090b;
            color: #f5f2eb;
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .glow-pink:hover {
            box-shadow: 0 0 20px rgba(255, 153, 172, 0.35);
        }
        .glow-burgundy {
            box-shadow: 0 4px 20px rgba(138, 21, 56, 0.4);
        }
        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #0c090b;
        }
        ::-webkit-scrollbar-thumb {
            background: #251b22;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #8A1538;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#0c090b] text-[#f5f2eb]">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-40 bg-[#0e0a0d]/95 backdrop-blur-xl border-b border-white/10 px-4 sm:px-8 py-3.5 flex items-center justify-between">
        <div class="flex items-center gap-6">
            <a href="index.php" class="flex items-center gap-2.5 group">
                <span class="w-2.5 h-2.5 rounded-full bg-[#ff99ac] animate-pulse"></span>
                <span class="font-extrabold text-lg sm:text-xl text-white tracking-widest font-mono">
                    NEO<span class="text-[#ff99ac]">/</span>MOTORS
                </span>
                <span class="hidden sm:inline-block px-2.5 py-0.5 rounded-full text-[9px] font-mono tracking-widest bg-[#8A1538]/40 border border-[#ff99ac]/30 text-[#ff99ac] uppercase font-bold">
                    CURATOR CONSOLE
                </span>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="hidden lg:flex items-center gap-1 font-mono text-xs uppercase tracking-wider">
                <a href="index.php" class="px-3 py-1.5 rounded-lg transition-all <?= $currentPage === 'index.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    Dashboard
                </a>
                <a href="products.php" class="px-3 py-1.5 rounded-lg transition-all <?= $currentPage === 'products.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    Catalogue
                </a>
                <a href="categories.php" class="px-3 py-1.5 rounded-lg transition-all <?= $currentPage === 'categories.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    Categories
                </a>
                <a href="brands.php" class="px-3 py-1.5 rounded-lg transition-all <?= $currentPage === 'brands.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    Brands
                </a>
                <a href="orders.php" class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 <?= $currentPage === 'orders.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    <span>Orders</span>
                    <span id="navOrdersBadge" class="w-2 h-2 rounded-full bg-[#ff99ac]"></span>
                </a>
                <a href="users.php" class="px-3 py-1.5 rounded-lg transition-all <?= $currentPage === 'users.php' ? 'bg-[#8A1538]/30 text-[#ff99ac] border border-[#ff99ac]/30 font-bold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
                    Users
                </a>
            </nav>
        </div>

        <div class="flex items-center gap-2.5 sm:gap-3">
            <!-- View Live Website Link -->
            <a href="http://localhost:3000" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white text-xs font-mono tracking-wider transition-all">
                <span>Storefront</span>
                <svg class="w-3.5 h-3.5 text-[#ff99ac]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
            </a>

            <!-- Quick Add Menu Dropdown -->
            <div class="relative group">
                <button class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gradient-to-r from-[#8A1538] to-[#6b0f2a] hover:brightness-110 text-white font-mono text-xs font-bold tracking-wider transition-all shadow-[0_2px_12px_rgba(138,21,56,0.35)]">
                    <span>+ Quick Add</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                <div class="absolute right-0 mt-2 w-48 rounded-2xl bg-[#140f13] border border-white/15 shadow-2xl py-2 hidden group-hover:block transition-all z-50 font-mono text-xs">
                    <a href="products.php?action=add" class="flex items-center gap-2.5 px-4 py-2 hover:bg-white/10 text-white/90 hover:text-[#ff99ac] transition-colors">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#ff99ac]"></span>
                        <span>New Specimen</span>
                    </a>
                    <button onclick="openAddCategoryModal()" class="w-full text-left flex items-center gap-2.5 px-4 py-2 hover:bg-white/10 text-white/90 hover:text-[#ff99ac] transition-colors">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#8A1538]"></span>
                        <span>New Category</span>
                    </button>
                    <a href="brands.php?action=add" class="flex items-center gap-2.5 px-4 py-2 hover:bg-white/10 text-white/90 hover:text-[#ff99ac] transition-colors">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        <span>New Brand</span>
                    </a>
                    <a href="users.php?action=add" class="flex items-center gap-2.5 px-4 py-2 hover:bg-white/10 text-white/90 hover:text-[#ff99ac] transition-colors">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>New User</span>
                    </a>
                    <a href="orders.php?action=add" class="flex items-center gap-2.5 px-4 py-2 hover:bg-white/10 text-white/90 hover:text-[#ff99ac] transition-colors border-t border-white/10 mt-1 pt-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                        <span>Log Manual Order</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Sub Navigation Bar -->
    <div class="lg:hidden overflow-x-auto flex items-center gap-4 bg-[#120e11] border-b border-white/10 px-4 py-2.5 text-xs font-mono uppercase tracking-wider whitespace-nowrap">
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Dashboard</a>
        <a href="products.php" class="<?= $currentPage === 'products.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Catalogue</a>
        <a href="categories.php" class="<?= $currentPage === 'categories.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Categories</a>
        <a href="brands.php" class="<?= $currentPage === 'brands.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Brands</a>
        <a href="orders.php" class="<?= $currentPage === 'orders.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Orders</a>
        <a href="users.php" class="<?= $currentPage === 'users.php' ? 'text-[#ff99ac] font-bold border-b border-[#ff99ac]' : 'text-white/60' ?>">Users</a>
    </div>

    <!-- Main Workspace Container -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 md:px-8 py-6 sm:py-8">
