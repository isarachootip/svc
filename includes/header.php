<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$currentUser = getCurrentUser();
$pageTitle   = $pageTitle ?? 'SVC Repair';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            fontFamily: { sans: ['Sarabun','system-ui','sans-serif'] },
            colors: {
                tw: {
                    brand: '#C8161D',
                    'brand-hover': '#A01218',
                    'brand-soft': '#FDE8E9',
                },
            },
        },
    },
}
</script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/custom.css">
<style>
body { font-family: 'Sarabun', system-ui, sans-serif; }
</style>
</head>
<body class="bg-gray-100 text-gray-900">

<!-- Mobile overlay -->
<div id="overlay" class="fixed inset-0 bg-black/40 z-20 hidden lg:hidden" onclick="closeSidebar()"></div>

<div class="flex flex-col min-h-screen">
    <!-- Top strip (ไทวัสดุ style) -->
    <div class="bg-tw-brand text-white text-center text-xs sm:text-sm py-2 px-4 shrink-0 font-medium tracking-wide">
        SVC Repair — ระบบรับสินค้าเข้าซ่อม · ไทวัสดุ
    </div>

    <div class="flex flex-1 min-h-0">
    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main -->
    <div class="flex-1 flex flex-col min-w-0" id="main-content">
        <!-- Top navbar -->
        <header class="bg-white border-b border-gray-200 px-4 h-14 sm:h-16 flex items-center justify-between sticky top-0 z-10">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-gray-100">
                    <i class="fas fa-bars text-gray-600"></i>
                </button>
                <div class="hidden sm:block">
                    <h1 class="text-base font-semibold text-gray-800"><?= e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <!-- User menu -->
                <div class="relative" id="user-menu-wrap">
                    <button onclick="toggleUserMenu()" class="flex items-center gap-2 px-3 py-2 rounded-xl hover:bg-gray-50 transition-colors">
                        <div class="w-8 h-8 rounded-md bg-tw-brand flex items-center justify-center text-white text-sm font-bold">
                            <?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1) ?>
                        </div>
                        <div class="hidden sm:block text-left">
                            <div class="text-sm font-medium text-gray-800 leading-tight"><?= e($currentUser['full_name'] ?? '') ?></div>
                            <div class="text-xs text-gray-400"><?= e(ROLE_NAMES[$currentUser['role']] ?? '') ?></div>
                        </div>
                        <i class="fas fa-chevron-down text-xs text-gray-400 hidden sm:block"></i>
                    </button>
                    <div id="user-menu" class="hidden absolute right-0 top-full mt-1 bg-white rounded-xl shadow-lg border border-gray-100 w-48 py-1 z-50">
                        <div class="px-4 py-2 border-b border-gray-100">
                            <p class="text-xs text-gray-500"><?= e($currentUser['branch_name'] ?? '') ?></p>
                        </div>
                        <a href="<?= APP_URL ?>/logout.php"
                           class="flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50">
                            <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page content -->
        <main class="flex-1 p-4 sm:p-6 overflow-x-hidden">
