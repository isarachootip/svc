<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'รายงาน';

$module    = sanitize($_GET['module'] ?? 'cs');
$date_from = sanitize($_GET['date_from'] ?? date('Y-m-01'));
$date_to   = sanitize($_GET['date_to'] ?? date('Y-m-d'));

// CS Report
$csReport = $grReport = $dcReport = [];

if ($module === 'cs') {
    $csReport = $db->prepare("SELECT sr.status, sr.priority, st.type_name, COUNT(*) as cnt, DATE(sr.created_at) as date
        FROM service_requests sr LEFT JOIN service_types st ON sr.service_type_id=st.id
        WHERE DATE(sr.created_at) BETWEEN ? AND ?
        GROUP BY sr.status, sr.priority, st.type_name, DATE(sr.created_at)
        ORDER BY date DESC")->execute([$date_from, $date_to]) ? [] : [];

    $stmt = $db->prepare("SELECT sr.*, st.type_name, u.full_name as creator_name FROM service_requests sr LEFT JOIN service_types st ON sr.service_type_id=st.id LEFT JOIN users u ON sr.created_by=u.id WHERE DATE(sr.created_at) BETWEEN ? AND ? ORDER BY sr.created_at DESC");
    $stmt->execute([$date_from, $date_to]);
    $csReport = $stmt->fetchAll();

    $csSummary = $db->prepare("SELECT status, COUNT(*) as cnt FROM service_requests WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
    $csSummary->execute([$date_from, $date_to]);
    $csSummary = $csSummary->fetchAll(PDO::FETCH_KEY_PAIR);
}

if ($module === 'gr') {
    $stmt = $db->prepare("SELECT gr.*, s.supplier_name, u.full_name as creator_name FROM goods_receipts gr LEFT JOIN suppliers s ON gr.supplier_id=s.id LEFT JOIN users u ON gr.created_by=u.id WHERE DATE(gr.created_at) BETWEEN ? AND ? ORDER BY gr.created_at DESC");
    $stmt->execute([$date_from, $date_to]);
    $grReport = $stmt->fetchAll();

    $grSummary = $db->prepare("SELECT status, COUNT(*) as cnt, SUM(total_amount) as total FROM goods_receipts WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
    $grSummary->execute([$date_from, $date_to]);
    $grSummary = $grSummary->fetchAll();
}

if ($module === 'dc') {
    $stmt = $db->prepare("SELECT d.*, b1.branch_name as origin_name, b2.branch_name as dest_name, v.license_plate FROM distributions d LEFT JOIN branches b1 ON d.origin_branch_id=b1.id LEFT JOIN branches b2 ON d.dest_branch_id=b2.id LEFT JOIN vehicles v ON d.vehicle_id=v.id WHERE DATE(d.created_at) BETWEEN ? AND ? ORDER BY d.created_at DESC");
    $stmt->execute([$date_from, $date_to]);
    $dcReport = $stmt->fetchAll();

    $dcSummary = $db->prepare("SELECT status, COUNT(*) as cnt, SUM(total_weight) as weight FROM distributions WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
    $dcSummary->execute([$date_from, $date_to]);
    $dcSummary = $dcSummary->fetchAll();
}

include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-chart-bar text-tw-brand"></i> รายงาน
    </h2>
    <button onclick="window.print()" class="inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-xl text-sm font-medium transition-all">
        <i class="fas fa-print"></i> พิมพ์รายงาน
    </button>
</div>

<!-- Module Tabs -->
<div class="flex gap-2 mb-5 flex-wrap">
    <?php
    $tabs = ['cs'=>['label'=>'Customer Service','icon'=>'fa-headset','color'=>'blue'],
             'gr'=>['label'=>'Goods Receiving','icon'=>'fa-boxes','color'=>'green'],
             'dc'=>['label'=>'Distribution','icon'=>'fa-truck','color'=>'purple']];
    foreach ($tabs as $k => $t):
        $active = $module === $k;
        $colors = ['blue'=>'bg-tw-brand text-white','green'=>'bg-green-600 text-white','purple'=>'bg-purple-600 text-white'];
        $inactiveColors = ['blue'=>'bg-white text-tw-brand border border-tw-brand/20 hover:bg-gray-100','green'=>'bg-white text-green-600 border border-green-200 hover:bg-green-50','purple'=>'bg-white text-purple-600 border border-purple-200 hover:bg-purple-50'];
        $cls = $active ? $colors[$t['color']] : $inactiveColors[$t['color']];
    ?>
    <a href="?module=<?= $k ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium transition-all <?= $cls ?>">
        <i class="fas <?= $t['icon'] ?>"></i> <?= $t['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Date Filter -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="module" value="<?= e($module) ?>">
        <div>
            <label class="block text-xs text-gray-500 mb-1">วันที่เริ่มต้น</label>
            <input type="date" name="date_from" value="<?= e($date_from) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">วันที่สิ้นสุด</label>
            <input type="date" name="date_to" value="<?= e($date_to) ?>" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
        </div>
        <button type="submit" class="bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-lg text-sm flex items-center gap-1">
            <i class="fas fa-filter"></i> กรอง
        </button>
    </form>
</div>

<?php if ($module === 'cs'): ?>
<!-- CS Report -->
<div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
    <?php
    $statuses = ['open'=>'เปิด','in_progress'=>'กำลังดำเนินการ','pending'=>'รอ','resolved'=>'แก้ไขแล้ว','closed'=>'ปิด'];
    $colors = ['open'=>'blue','in_progress'=>'yellow','pending'=>'orange','resolved'=>'green','closed'=>'gray'];
    foreach ($statuses as $s => $l):
        $cnt = $csSummary[$s] ?? 0;
        $c = $colors[$s];
    ?>
    <div class="bg-<?= $c ?>-50 border border-<?= $c ?>-200 rounded-xl p-3 text-center">
        <div class="text-2xl font-bold text-<?= $c ?>-700"><?= $cnt ?></div>
        <div class="text-xs text-<?= $c ?>-600"><?= $l ?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800">รายการ Ticket (<?= formatDate($date_from) ?> - <?= formatDate($date_to) ?>)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Ticket No.</th>
                    <th class="px-4 py-3 text-left">ลูกค้า</th>
                    <th class="px-4 py-3 text-left">ประเภท</th>
                    <th class="px-4 py-3 text-left">สถานะ</th>
                    <th class="px-4 py-3 text-left">ความสำคัญ</th>
                    <th class="px-4 py-3 text-left">วันที่</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($csReport)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูลในช่วงเวลาที่เลือก</td></tr>
                <?php else: ?>
                <?php foreach ($csReport as $r): ?>
                <tr>
                    <td class="px-4 py-2.5 font-mono text-tw-brand text-xs"><?= e($r['ticket_no']) ?></td>
                    <td class="px-4 py-2.5 text-gray-700"><?= e($r['customer_name']) ?></td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs"><?= e($r['type_name']??'-') ?></td>
                    <td class="px-4 py-2.5"><?= ticketStatusBadge($r['status']) ?></td>
                    <td class="px-4 py-2.5"><?= priorityBadge($r['priority']) ?></td>
                    <td class="px-4 py-2.5 text-gray-400 text-xs"><?= formatDateTime($r['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($module === 'gr'): ?>
<!-- GR Report -->
<?php if (!empty($grSummary)): ?>
<div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
    <?php foreach ($grSummary as $s): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-3 text-center">
        <div class="text-2xl font-bold text-gray-800"><?= $s['cnt'] ?></div>
        <div class="text-xs text-gray-500 mb-1"><?= grStatusBadge($s['status']) ?></div>
        <div class="text-xs text-green-600 font-medium"><?= formatNumber($s['total']) ?> ฿</div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800">รายการรับสินค้า (<?= formatDate($date_from) ?> - <?= formatDate($date_to) ?>)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">GR No.</th>
                    <th class="px-4 py-3 text-left">ซัพพลายเออร์</th>
                    <th class="px-4 py-3 text-left">วันที่รับ</th>
                    <th class="px-4 py-3 text-right">มูลค่า</th>
                    <th class="px-4 py-3 text-left">สถานะ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($grReport)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                <?php else: ?>
                <?php foreach ($grReport as $r): ?>
                <tr>
                    <td class="px-4 py-2.5 font-mono text-green-600 text-xs"><?= e($r['gr_no']) ?></td>
                    <td class="px-4 py-2.5 text-gray-700"><?= e($r['supplier_name']??'-') ?></td>
                    <td class="px-4 py-2.5 text-gray-400 text-xs"><?= formatDate($r['received_date']) ?></td>
                    <td class="px-4 py-2.5 text-right font-medium text-gray-800"><?= formatNumber($r['total_amount']) ?> ฿</td>
                    <td class="px-4 py-2.5"><?= grStatusBadge($r['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($module === 'dc'): ?>
<!-- DC Report -->
<?php if (!empty($dcSummary)): ?>
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-5">
    <?php foreach ($dcSummary as $s): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-3 text-center">
        <div class="text-2xl font-bold text-gray-800"><?= $s['cnt'] ?></div>
        <div class="text-xs mb-1"><?= distStatusBadge($s['status']) ?></div>
        <div class="text-xs text-purple-600 font-medium"><?= formatNumber($s['weight'],0) ?> กก.</div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800">รายการกระจายสินค้า (<?= formatDate($date_from) ?> - <?= formatDate($date_to) ?>)</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">DC No.</th>
                    <th class="px-4 py-3 text-left">เส้นทาง</th>
                    <th class="px-4 py-3 text-left">วันที่</th>
                    <th class="px-4 py-3 text-left">ยานพาหนะ</th>
                    <th class="px-4 py-3 text-right">น้ำหนัก</th>
                    <th class="px-4 py-3 text-left">สถานะ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($dcReport)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                <?php else: ?>
                <?php foreach ($dcReport as $r): ?>
                <tr>
                    <td class="px-4 py-2.5 font-mono text-purple-600 text-xs"><?= e($r['dist_no']) ?></td>
                    <td class="px-4 py-2.5 text-gray-700 text-xs"><?= e($r['origin_name']??'-') ?> → <?= e($r['dest_name']??'-') ?></td>
                    <td class="px-4 py-2.5 text-gray-400 text-xs"><?= formatDate($r['dist_date']) ?></td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs"><?= e($r['license_plate']??'-') ?></td>
                    <td class="px-4 py-2.5 text-right text-gray-600"><?= formatNumber($r['total_weight'],0) ?> กก.</td>
                    <td class="px-4 py-2.5"><?= distStatusBadge($r['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
