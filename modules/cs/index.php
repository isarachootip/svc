<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('cs')) { header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB();
$pageTitle = 'รายการงานซ่อม';

$search   = sanitize($_GET['search']   ?? '');
$status   = sanitize($_GET['status']   ?? '');
$warranty = sanitize($_GET['warranty'] ?? '');
$source   = sanitize($_GET['source']   ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = "(rj.job_no LIKE ? OR rj.customer_name LIKE ? OR rj.customer_phone LIKE ? OR rj.serial_no LIKE ? OR rj.model_name LIKE ?)";
    $p = "%$search%";
    $params = array_merge($params, [$p,$p,$p,$p,$p]);
}
if ($status)   { $where[] = "rj.status=?";       $params[] = $status; }
if ($warranty) { $where[] = "rj.warranty_type=?"; $params[] = $warranty; }
if ($source)   { $where[] = "rj.source=?";        $params[] = $source; }

// Non-admin sees only their branch
if (!in_array($_SESSION['user_role'], ['ADMIN'])) {
    $where[] = "rj.branch_id=?"; $params[] = $_SESSION['branch_id'];
}

$w = implode(' AND ', $where);
$total = $db->prepare("SELECT COUNT(*) FROM repair_jobs rj WHERE $w");
$total->execute($params); $total = (int)$total->fetchColumn();

$offset = ($page-1) * $perPage;
$stmt   = $db->prepare("SELECT rj.*, u.full_name as cs_name, b.branch_name
    FROM repair_jobs rj
    LEFT JOIN users u ON rj.cs_id=u.id
    LEFT JOIN branches b ON rj.branch_id=b.id
    WHERE $w ORDER BY rj.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fas fa-tools text-tw-brand"></i> รายการงานซ่อม
        </h2>
        <p class="text-sm text-gray-500 mt-0.5">ทั้งหมด <?= number_format($total) ?> รายการ</p>
    </div>
    <a href="<?= APP_URL ?>/modules/cs/create.php"
       class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-all">
        <i class="fas fa-plus"></i> รับงานซ่อมใหม่
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-52">
            <label class="block text-xs text-gray-500 mb-1">ค้นหา</label>
            <div class="relative">
                <input type="text" name="search" value="<?= e($search) ?>"
                    placeholder="Job No., ชื่อ, เบอร์, Serial, รุ่น..."
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 pl-8 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
            </div>
        </div>
        <div class="min-w-36">
            <label class="block text-xs text-gray-500 mb-1">สถานะ</label>
            <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                <option value="">ทุกสถานะ</option>
                <?php foreach (JOB_STATUSES as $k => $v): ?>
                <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="min-w-36">
            <label class="block text-xs text-gray-500 mb-1">ประกัน</label>
            <select name="warranty" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                <option value="">ทุกประเภท</option>
                <?php foreach (WARRANTY_TYPES as $k => $v): ?>
                <option value="<?= $k ?>" <?= $warranty===$k?'selected':'' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="min-w-32">
            <label class="block text-xs text-gray-500 mb-1">แหล่งที่มา</label>
            <select name="source" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                <option value="">ทั้งหมด</option>
                <?php foreach (SOURCES as $s): ?>
                <option value="<?= $s ?>" <?= $source===$s?'selected':'' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1">
                <i class="fas fa-search"></i> ค้นหา
            </button>
            <a href="?" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm flex items-center gap-1">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Job No.</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ลูกค้า</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">สินค้า</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">ประกัน</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">แหล่งที่มา</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden xl:table-cell">วันรับ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($jobs)): ?>
                <tr><td colspan="8" class="px-4 py-16 text-center text-gray-400">
                    <i class="fas fa-tools text-5xl mb-3 block opacity-20"></i>
                    <p>ไม่พบรายการงานซ่อม</p>
                </td></tr>
                <?php else: foreach ($jobs as $j): ?>
                <tr class="hover:bg-gray-100/50 transition-colors cursor-pointer"
                    onclick="window.location='<?= APP_URL ?>/modules/cs/view.php?id=<?= $j['id'] ?>'">
                    <td class="px-4 py-3">
                        <span class="font-mono text-tw-brand font-semibold text-xs"><?= e($j['job_no']) ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= e($j['customer_name']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($j['customer_phone']) ?></div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <div class="font-medium text-gray-700 text-xs"><?= e($j['brand_name'].' '.$j['model_name']) ?></div>
                        <?php if ($j['serial_no']): ?>
                        <div class="text-xs text-gray-400">S/N: <?= e($j['serial_no']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell"><?= warrantyBadge($j['warranty_type']) ?></td>
                    <td class="px-4 py-3 hidden lg:table-cell"><?= sourceBadge($j['source']) ?></td>
                    <td class="px-4 py-3"><?= jobStatusBadge($j['status']) ?></td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-400 text-xs">
                        <?= $j['received_date'] ? formatDateTime($j['received_date']) : formatDate($j['created_at']) ?>
                    </td>
                    <td class="px-4 py-3 text-center" onclick="event.stopPropagation()">
                        <div class="flex items-center justify-center gap-1">
                            <a href="<?= APP_URL ?>/modules/cs/view.php?id=<?= $j['id'] ?>"
                               class="p-1.5 text-tw-brand hover:bg-gray-100 rounded-lg" title="ดูรายละเอียด">
                                <i class="fas fa-eye text-xs"></i>
                            </a>
                            <?php if (in_array($j['status'], ['draft','received'])): ?>
                            <a href="<?= APP_URL ?>/modules/cs/edit.php?id=<?= $j['id'] ?>"
                               class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg" title="แก้ไข">
                                <i class="fas fa-edit text-xs"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total > $perPage): ?>
    <div class="px-4 py-3 border-t border-gray-100">
        <?= pagination($total, $perPage, $page,
            '?'.http_build_query(array_filter(['search'=>$search,'status'=>$status,'warranty'=>$warranty,'source'=>$source]))) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
