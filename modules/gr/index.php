<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('gr')) { header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db = getDB();
$pageTitle = 'รับสินค้าเข้าศูนย์ซ่อม';

$search   = sanitize($_GET['search']  ?? '');
$status   = sanitize($_GET['status']  ?? 'received');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;

// GR sees jobs that are in 'received' or 'sent_to_center' or 'in_repair' etc.
$where  = ['1=1'];
$params = [];

if ($search) {
    $where[] = "(rj.job_no LIKE ? OR rj.customer_name LIKE ? OR rj.serial_no LIKE ? OR rj.model_name LIKE ?)";
    $p = "%$search%";
    $params = array_merge($params, [$p,$p,$p,$p]);
}
if ($status) { $where[] = "rj.status=?"; $params[] = $status; }
else {
    $where[] = "rj.status IN ('received','sent_to_center','in_repair','waiting_parts','repaired','qc_pass','qc_fail','ready_return')";
}

$w = implode(' AND ', $where);
$total = $db->prepare("SELECT COUNT(*) FROM repair_jobs rj WHERE $w");
$total->execute($params); $total = (int)$total->fetchColumn();

$offset = ($page-1)*$perPage;
$stmt = $db->prepare("SELECT rj.*, u.full_name as cs_name, b.branch_name
    FROM repair_jobs rj
    LEFT JOIN users u ON rj.cs_id=u.id
    LEFT JOIN branches b ON rj.branch_id=b.id
    WHERE $w ORDER BY rj.received_date ASC, rj.created_at ASC
    LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fas fa-box-open text-tw-brand"></i> รับสินค้าเข้าศูนย์ซ่อม
        </h2>
        <p class="text-sm text-gray-500 mt-0.5">ทั้งหมด <?= number_format($total) ?> รายการ</p>
    </div>
</div>

<!-- Status tabs -->
<div class="flex gap-2 mb-5 overflow-x-auto pb-1">
    <?php
    $tabs = [
        ''              => ['ทั้งหมด (รอดำเนินการ)', 'fa-list'],
        'received'      => ['รอรับเข้าศูนย์', 'fa-inbox'],
        'sent_to_center'=> ['รับเข้าศูนย์แล้ว', 'fa-check'],
        'in_repair'     => ['กำลังซ่อม', 'fa-wrench'],
        'waiting_parts' => ['รอชิ้นส่วน', 'fa-clock'],
        'repaired'      => ['ซ่อมเสร็จ', 'fa-check-double'],
        'qc_fail'       => ['ไม่ผ่าน QC', 'fa-times-circle'],
    ];
    foreach ($tabs as $k => [$l, $i]):
        $act = $status === $k;
    ?>
    <a href="?status=<?= $k ?>"
       class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium whitespace-nowrap flex-shrink-0 transition-colors
              <?= $act ? 'bg-tw-brand text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
        <i class="fas <?= $i ?> text-xs"></i> <?= $l ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex gap-3 items-end">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <div class="flex-1">
            <div class="relative">
                <input type="text" name="search" value="<?= e($search) ?>"
                    placeholder="Job No., ชื่อลูกค้า, Serial, รุ่น..."
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 pl-8 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
            </div>
        </div>
        <button type="submit" class="bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1">
            <i class="fas fa-search"></i> ค้นหา
        </button>
        <a href="?status=<?= e($status) ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-3 py-2 rounded-lg text-sm">
            <i class="fas fa-undo"></i>
        </a>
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
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">สินค้า / S/N</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">ประกัน</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden xl:table-cell">วันรับ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($jobs)): ?>
                <tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">
                    <i class="fas fa-box-open text-5xl mb-3 block opacity-20"></i>
                    <p>ไม่มีรายการในสถานะนี้</p>
                </td></tr>
                <?php else: foreach ($jobs as $j): ?>
                <tr class="hover:bg-gray-100/50 transition-colors cursor-pointer"
                    onclick="window.location='<?= APP_URL ?>/modules/gr/view.php?id=<?= $j['id'] ?>'">
                    <td class="px-4 py-3">
                        <span class="font-mono text-tw-brand font-semibold text-xs"><?= e($j['job_no']) ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= e($j['customer_name']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($j['customer_phone']) ?></div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <div class="text-xs font-medium"><?= e($j['brand_name'].' '.$j['model_name']) ?></div>
                        <?php if ($j['serial_no']): ?>
                        <div class="text-xs text-gray-400 font-mono">S/N: <?= e($j['serial_no']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell"><?= warrantyBadge($j['warranty_type']) ?></td>
                    <td class="px-4 py-3"><?= jobStatusBadge($j['status']) ?></td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-400 text-xs">
                        <?= formatDateTime($j['received_date'] ?: $j['created_at']) ?>
                    </td>
                    <td class="px-4 py-3 text-center" onclick="event.stopPropagation()">
                        <a href="<?= APP_URL ?>/modules/gr/view.php?id=<?= $j['id'] ?>"
                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-tw-brand hover:bg-tw-brand-hover text-white rounded-lg text-xs">
                            <i class="fas fa-arrow-right text-xs"></i> ดำเนินการ
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total > $perPage): ?>
    <div class="px-4 py-3 border-t border-gray-100">
        <?= pagination($total, $perPage, $page, '?'.http_build_query(array_filter(['search'=>$search,'status'=>$status]))) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
