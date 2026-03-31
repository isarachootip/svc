<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
function navLink(string $href, string $icon, string $label, bool $active = false): string {
    $cls = $active
        ? 'flex items-center gap-3 px-3 py-2 rounded-md bg-tw-brand-soft text-tw-brand font-semibold text-sm border-l-4 border-tw-brand'
        : 'flex items-center gap-3 px-3 py-2 rounded-md text-gray-700 hover:bg-gray-100 text-sm transition-colors border-l-4 border-transparent';
    return "<a href=\"$href\" class=\"$cls\"><i class=\"fas $icon w-5 text-center text-sm opacity-80\"></i><span>$label</span></a>";
}
$role = $_SESSION['user_role'] ?? '';
?>
<aside id="sidebar"
    class="fixed lg:static inset-y-0 left-0 z-30 w-64 bg-white border-r border-gray-200 flex flex-col shadow-sm lg:shadow-none
           -translate-x-full lg:translate-x-0 transition-transform duration-300">

    <!-- Logo -->
    <div class="px-4 py-4 border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-tw-brand rounded-md flex items-center justify-center shadow-sm flex-shrink-0">
                <i class="fas fa-wrench text-white text-sm"></i>
            </div>
            <div>
                <div class="text-gray-900 font-bold text-base leading-tight">SVC Repair</div>
                <div class="text-tw-brand text-xs font-medium">ไทวัสดุ</div>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-2 py-3 overflow-y-auto space-y-0.5">

        <?= navLink(APP_URL.'/dashboard.php', 'fa-tachometer-alt', 'Dashboard',
            str_contains($currentUri, 'dashboard')) ?>

        <?php if (in_array($role, ['CS','CS02','ADMIN'])): ?>
        <div class="pt-3 pb-1">
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Customer Service</p>
        </div>
        <?= navLink(APP_URL.'/modules/cs/index.php', 'fa-clipboard-list', 'รายการงานซ่อม',
            str_contains($currentUri, '/cs/index')) ?>
        <?= navLink(APP_URL.'/modules/cs/create.php', 'fa-plus-circle', 'รับงานซ่อมใหม่',
            str_contains($currentUri, '/cs/create')) ?>
        <?php endif; ?>

        <?php if (in_array($role, ['GR','GR02','ADMIN'])): ?>
        <div class="pt-3 pb-1">
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">รับสินค้าเข้าศูนย์</p>
        </div>
        <?= navLink(APP_URL.'/modules/gr/index.php', 'fa-box-open', 'รับสินค้าเข้าซ่อม',
            str_contains($currentUri, '/gr/index')) ?>
        <?= navLink(APP_URL.'/modules/gr/inspect.php', 'fa-search', 'ตรวจสอบสินค้า',
            str_contains($currentUri, '/gr/inspect')) ?>
        <?php endif; ?>

        <?php if (in_array($role, ['DC','ADMIN'])): ?>
        <div class="pt-3 pb-1">
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">ส่งคืนลูกค้า</p>
        </div>
        <?= navLink(APP_URL.'/modules/dc/index.php', 'fa-truck', 'รายการส่งคืน',
            str_contains($currentUri, '/dc/index')) ?>
        <?= navLink(APP_URL.'/modules/dc/create.php', 'fa-paper-plane', 'สร้างใบส่งคืน',
            str_contains($currentUri, '/dc/create')) ?>
        <?php endif; ?>

        <?php if ($role === 'ADMIN'): ?>
        <div class="pt-3 pb-1">
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Admin</p>
        </div>
        <?= navLink(APP_URL.'/modules/admin/brands.php', 'fa-tag', 'แบรนด์สินค้า',
            str_contains($currentUri, '/admin/brands')) ?>
        <?= navLink(APP_URL.'/modules/admin/categories.php', 'fa-th-large', 'ประเภทสินค้า',
            str_contains($currentUri, '/admin/categories')) ?>
        <?= navLink(APP_URL.'/modules/admin/models.php', 'fa-microchip', 'รุ่นสินค้า (Model)',
            str_contains($currentUri, '/admin/models')) ?>
        <?= navLink(APP_URL.'/modules/admin/skus.php', 'fa-barcode', 'SKU / Barcode',
            str_contains($currentUri, '/admin/skus')) ?>
        <?= navLink(APP_URL.'/modules/admin/users.php', 'fa-users', 'ผู้ใช้งาน',
            str_contains($currentUri, '/admin/users')) ?>
        <?= navLink(APP_URL.'/modules/admin/reports.php', 'fa-chart-bar', 'รายงาน',
            str_contains($currentUri, '/admin/reports')) ?>
        <?= navLink(APP_URL.'/modules/admin/logs.php', 'fa-history', 'บันทึกกิจกรรม',
            str_contains($currentUri, '/admin/logs')) ?>
        <?php endif; ?>
    </nav>

    <!-- Bottom user -->
    <div class="px-2 py-3 border-t border-gray-200 bg-gray-50">
        <div class="flex items-center gap-3 px-2 py-2">
            <div class="w-8 h-8 rounded-md bg-tw-brand flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                <?= mb_substr($_SESSION['full_name'] ?? 'U', 0, 1) ?>
            </div>
            <div class="min-w-0">
                <div class="text-gray-900 text-sm font-medium truncate"><?= e($_SESSION['full_name'] ?? '') ?></div>
                <div class="text-gray-500 text-xs"><?= e(ROLE_NAMES[$_SESSION['user_role']] ?? '') ?></div>
            </div>
        </div>
        <a href="<?= APP_URL ?>/logout.php"
           class="flex items-center gap-2 px-2 py-2 rounded-md text-gray-600 hover:text-tw-brand hover:bg-tw-brand-soft text-sm transition-colors">
            <i class="fas fa-sign-out-alt w-5 text-center text-xs"></i>
            <span>ออกจากระบบ</span>
        </a>
    </div>
</aside>
