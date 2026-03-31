<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$db  = getDB();
$id  = (int)($_GET['id'] ?? 0);
$job = null;

if ($id) {
    $stmt = $db->prepare("SELECT rj.*,
        u1.full_name as cs_name, u2.full_name as technician_name, u3.full_name as gr_name,
        b.branch_name
        FROM repair_jobs rj
        LEFT JOIN users u1 ON rj.cs_id=u1.id
        LEFT JOIN users u2 ON rj.technician_id=u2.id
        LEFT JOIN users u3 ON rj.gr_id=u3.id
        LEFT JOIN branches b ON rj.branch_id=b.id
        WHERE rj.id=?");
    $stmt->execute([$id]);
    $job = $stmt->fetch();
}
if (!$job) { flash('error','ไม่พบข้อมูลงานซ่อม'); header('Location: '.APP_URL.'/modules/cs/index.php'); exit; }

$logs  = $db->prepare("SELECT rl.*, u.full_name FROM repair_logs rl LEFT JOIN users u ON rl.created_by=u.id WHERE rl.job_id=? ORDER BY rl.created_at ASC");
$logs->execute([$id]); $logs = $logs->fetchAll();

$parts = $db->prepare("SELECT rp.*, u.full_name FROM repair_parts rp LEFT JOIN users u ON rp.created_by=u.id WHERE rp.job_id=? ORDER BY rp.created_at ASC");
$parts->execute([$id]); $parts = $parts->fetchAll();

// Handle status update (CS actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = sanitize($_POST['action']);
    $note    = sanitize($_POST['note'] ?? '');
    $oldStat = $job['status'];
    $newStat = null;

    if ($action === 'confirm_received' && $job['status'] === 'draft') $newStat = 'received';
    if ($action === 'cancel' && in_array($job['status'], ['draft','received'])) $newStat = 'cancelled';

    if ($newStat) {
        $db->prepare("UPDATE repair_jobs SET status=?, updated_at=NOW() WHERE id=?")->execute([$newStat, $id]);
        $db->prepare("INSERT INTO repair_logs (job_id,old_status,new_status,note,created_by) VALUES (?,?,?,?,?)")
           ->execute([$id, $oldStat, $newStat, $note, $_SESSION['user_id']]);
        logActivity('UPDATE_STATUS','cs',$id,"$oldStat → $newStat");
        flash('success','อัปเดตสถานะสำเร็จ');
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }
}

$pageTitle = 'ใบรับงานซ่อม '.$job['job_no'];
include __DIR__ . '/../../includes/header.php';
?>

<!-- Print styles -->
<style>
@media print {
    aside, header, .no-print { display: none !important; }
    #main-content { padding: 0; }
    .print-full { width: 100%; }
}
</style>

<?php renderFlash(); ?>

<!-- Breadcrumb & actions -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <nav class="flex items-center gap-2 text-sm text-gray-500">
        <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-tw-brand"><i class="fas fa-home"></i></a>
        <i class="fas fa-chevron-right text-xs"></i>
        <a href="<?= APP_URL ?>/modules/cs/index.php" class="hover:text-tw-brand">งานซ่อม</a>
        <i class="fas fa-chevron-right text-xs"></i>
        <span class="text-gray-800 font-mono font-semibold"><?= e($job['job_no']) ?></span>
    </nav>
    <div class="flex gap-2 no-print">
        <button onclick="window.print()"
            class="flex items-center gap-1.5 px-3 py-2 border border-gray-200 rounded-xl text-sm text-gray-600 hover:bg-gray-50">
            <i class="fas fa-print"></i> พิมพ์ใบรับงาน
        </button>
        <?php if (in_array($job['status'], ['draft','received']) && hasPermission('cs')): ?>
        <a href="<?= APP_URL ?>/modules/cs/edit.php?id=<?= $id ?>"
           class="flex items-center gap-1.5 px-3 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-xl text-sm">
            <i class="fas fa-edit"></i> แก้ไข
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Status banner -->
<div class="rounded-2xl p-4 mb-5 flex flex-wrap items-center gap-4
    <?= $job['warranty_type']==='in_warranty' ? 'bg-green-50 border border-green-200' : 'bg-orange-50 border border-orange-200' ?>">
    <div class="flex-1">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-2xl font-bold font-mono text-gray-800"><?= e($job['job_no']) ?></span>
            <?= jobStatusBadge($job['status']) ?>
            <?= warrantyBadge($job['warranty_type']) ?>
            <?= sourceBadge($job['source']) ?>
        </div>
        <div class="text-sm text-gray-500 mt-1">
            รับงาน: <?= formatDateTime($job['received_date'] ?: $job['created_at']) ?>
            <?php if ($job['promised_date']): ?>
            | นัดรับคืน: <?= formatDate($job['promised_date']) ?>
            <?php endif; ?>
            <?php if ($job['cs_name']): ?>
            | CS: <?= e($job['cs_name']) ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
<div class="xl:col-span-2 space-y-5 print-full">

    <!-- Customer Info -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-5 py-3.5 bg-tw-brand rounded-t-2xl flex items-center gap-2">
            <i class="fas fa-user text-white"></i>
            <h3 class="font-semibold text-white">ข้อมูลลูกค้า</h3>
        </div>
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs text-gray-400">ชื่อ-นามสกุล</p>
                <p class="font-semibold text-gray-800 text-base"><?= e($job['customer_name']) ?></p>
            </div>
            <div>
                <p class="text-xs text-gray-400">เบอร์โทร</p>
                <p class="font-semibold"><?= e($job['customer_phone']) ?></p>
            </div>
            <?php if ($job['customer_email']): ?>
            <div>
                <p class="text-xs text-gray-400">อีเมล</p>
                <p><?= e($job['customer_email']) ?></p>
            </div>
            <?php endif; ?>
            <div>
                <p class="text-xs text-gray-400">แหล่งที่มา</p>
                <p><?= sourceBadge($job['source']) ?></p>
            </div>
            <?php if ($job['purchase_store']): ?>
            <div>
                <p class="text-xs text-gray-400">สาขาที่ซื้อ</p>
                <p><?= e($job['purchase_store']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['purchase_date']): ?>
            <div>
                <p class="text-xs text-gray-400">วันที่ซื้อ</p>
                <p><?= formatDate($job['purchase_date']) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Product Info -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-5 py-3.5 bg-tw-brand rounded-t-2xl flex items-center gap-2">
            <i class="fas fa-tv text-white"></i>
            <h3 class="font-semibold text-white">ข้อมูลสินค้า</h3>
        </div>
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs text-gray-400">แบรนด์</p>
                <p class="font-semibold"><?= e($job['brand_name']) ?></p>
            </div>
            <div>
                <p class="text-xs text-gray-400">ประเภท</p>
                <p><?= e($job['category_name']) ?></p>
            </div>
            <div class="sm:col-span-2">
                <p class="text-xs text-gray-400">รุ่น (Model)</p>
                <p class="font-semibold text-base"><?= e($job['model_name']) ?></p>
            </div>
            <?php if ($job['sku_code']): ?>
            <div>
                <p class="text-xs text-gray-400">SKU</p>
                <p class="font-mono"><?= e($job['sku_code']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['barcode']): ?>
            <div>
                <p class="text-xs text-gray-400">Barcode</p>
                <p class="font-mono"><?= e($job['barcode']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['serial_no']): ?>
            <div class="sm:col-span-2">
                <p class="text-xs text-gray-400">Serial Number</p>
                <p class="font-mono font-semibold"><?= e($job['serial_no']) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Warranty -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-5 py-3.5 bg-green-600 rounded-t-2xl flex items-center gap-2">
            <i class="fas fa-shield-alt text-white"></i>
            <h3 class="font-semibold text-white">ประกัน</h3>
        </div>
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs text-gray-400">ประเภทประกัน</p>
                <p><?= warrantyBadge($job['warranty_type']) ?></p>
            </div>
            <?php if ($job['warranty_exp_date']): ?>
            <div>
                <p class="text-xs text-gray-400">วันหมดประกัน</p>
                <p class="font-semibold <?= strtotime($job['warranty_exp_date']) < time() ? 'text-red-600' : 'text-green-600' ?>">
                    <?= formatDate($job['warranty_exp_date']) ?>
                    <?= strtotime($job['warranty_exp_date']) < time() ? '<span class="text-xs text-red-500">(หมดแล้ว)</span>' : '' ?>
                </p>
            </div>
            <?php endif; ?>
            <?php if ($job['warranty_card_no']): ?>
            <div>
                <p class="text-xs text-gray-400">เลขบัตรประกัน</p>
                <p class="font-mono"><?= e($job['warranty_card_no']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['warranty_note']): ?>
            <div class="sm:col-span-2">
                <p class="text-xs text-gray-400">หมายเหตุประกัน</p>
                <p><?= e($job['warranty_note']) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Symptom -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-5 py-3.5 bg-orange-500 rounded-t-2xl flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-white"></i>
            <h3 class="font-semibold text-white">อาการเสีย / สภาพสินค้า</h3>
        </div>
        <div class="p-5 space-y-4 text-sm">
            <div>
                <p class="text-xs text-gray-400 mb-1">อาการที่ลูกค้าแจ้ง</p>
                <p class="text-gray-800 bg-orange-50 rounded-xl px-4 py-3 border border-orange-100"><?= nl2br(e($job['symptom'])) ?></p>
            </div>
            <?php if ($job['accessories']): ?>
            <div>
                <p class="text-xs text-gray-400 mb-1"><i class="fas fa-box mr-1"></i>อุปกรณ์ที่รับมา</p>
                <p><?= e($job['accessories']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['item_condition']): ?>
            <div>
                <p class="text-xs text-gray-400 mb-1"><i class="fas fa-eye mr-1"></i>สภาพสินค้า</p>
                <p><?= e($job['item_condition']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($job['customer_note']): ?>
            <div>
                <p class="text-xs text-gray-400 mb-1">หมายเหตุจากลูกค้า</p>
                <p class="italic text-gray-600"><?= e($job['customer_note']) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Parts used -->
    <?php if (!empty($parts)): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-5 py-3.5 bg-purple-600 rounded-t-2xl flex items-center gap-2">
            <i class="fas fa-cogs text-white"></i>
            <h3 class="font-semibold text-white">อะไหล่ที่ใช้ซ่อม</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-xs text-gray-500">ชื่ออะไหล่</th>
                        <th class="px-4 py-2.5 text-left text-xs text-gray-500">รหัส</th>
                        <th class="px-4 py-2.5 text-right text-xs text-gray-500">จำนวน</th>
                        <th class="px-4 py-2.5 text-right text-xs text-gray-500">ราคา/หน่วย</th>
                        <th class="px-4 py-2.5 text-right text-xs text-gray-500">รวม</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($parts as $p): ?>
                    <tr>
                        <td class="px-4 py-2.5"><?= e($p['part_name']) ?></td>
                        <td class="px-4 py-2.5 font-mono text-xs text-gray-500"><?= e($p['part_code']) ?></td>
                        <td class="px-4 py-2.5 text-right"><?= $p['quantity'] ?></td>
                        <td class="px-4 py-2.5 text-right"><?= formatMoney($p['unit_price']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold"><?= formatMoney($p['total_price']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-4 py-2.5 text-right font-semibold text-gray-700">รวมค่าอะไหล่</td>
                        <td class="px-4 py-2.5 text-right font-bold text-tw-brand">
                            <?= formatMoney(array_sum(array_column($parts,'total_price'))) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div><!-- end left -->

<!-- RIGHT sidebar -->
<div class="space-y-5 no-print">

    <!-- Cost summary -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
            <i class="fas fa-receipt text-tw-brand"></i> ค่าบริการ
        </h3>
        <?php if ($job['warranty_type'] === 'in_warranty'): ?>
        <div class="p-3 bg-green-50 rounded-xl border border-green-100 text-center">
            <i class="fas fa-shield-alt text-green-600 text-2xl mb-1"></i>
            <p class="text-sm font-semibold text-green-700">ในประกัน — ไม่มีค่าใช้จ่าย</p>
        </div>
        <?php else: ?>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-gray-500">ราคาประเมิน</span>
                <span><?= formatMoney($job['estimate_cost']) ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">ค่าอะไหล่</span>
                <span><?= formatMoney($job['parts_cost']) ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">ค่าแรง</span>
                <span><?= formatMoney($job['labor_cost']) ?></span>
            </div>
            <?php if ($job['discount'] > 0): ?>
            <div class="flex justify-between text-red-600">
                <span>ส่วนลด</span>
                <span>-<?= formatMoney($job['discount']) ?></span>
            </div>
            <?php endif; ?>
            <div class="flex justify-between font-bold text-tw-brand-hover border-t pt-2 text-base">
                <span>ยอดรวม</span>
                <span><?= formatMoney($job['total_cost']) ?></span>
            </div>
            <div class="text-center mt-1">
                <?php
                $pstat = ['unpaid'=>['bg-red-100 text-red-700','ยังไม่ชำระ'],
                          'paid'  =>['bg-green-100 text-green-700','ชำระแล้ว'],
                          'waived'=>['bg-gray-100 text-gray-600','ยกเว้น']];
                [$pc,$pl] = $pstat[$job['payment_status']] ?? $pstat['unpaid'];
                echo '<span class="inline-block px-3 py-1 rounded-full text-xs font-semibold '.$pc.'">'.$pl.'</span>';
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick actions -->
    <?php if (hasPermission('cs') && in_array($job['status'], ['draft'])): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-3">การดำเนินการ</h3>
        <form method="POST" class="space-y-2">
            <textarea name="note" placeholder="หมายเหตุ (ถ้ามี)..."
                class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand" rows="2"></textarea>
            <button name="action" value="confirm_received"
                class="w-full bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2">
                <i class="fas fa-check-circle"></i> ยืนยันรับงาน
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Timeline -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-history text-tw-brand"></i> ประวัติงาน
        </h3>
        <?php if (empty($logs)): ?>
        <p class="text-sm text-gray-400 text-center py-4">ยังไม่มีประวัติ</p>
        <?php else: ?>
        <div class="relative">
            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-100"></div>
            <div class="space-y-4">
                <?php foreach ($logs as $log): ?>
                <div class="flex gap-3 relative">
                    <div class="w-8 h-8 rounded-full bg-gray-100 border-2 border-white flex items-center justify-center flex-shrink-0 z-10">
                        <i class="fas fa-circle text-tw-brand text-xs"></i>
                    </div>
                    <div class="flex-1 min-w-0 pb-2">
                        <div class="text-xs text-gray-500"><?= formatDateTime($log['created_at']) ?></div>
                        <?php if ($log['new_status']): ?>
                        <div class="flex items-center gap-1 mt-0.5">
                            <?php if ($log['old_status']): ?>
                                <?= jobStatusBadge($log['old_status']) ?>
                                <i class="fas fa-arrow-right text-xs text-gray-400"></i>
                            <?php endif; ?>
                            <?= jobStatusBadge($log['new_status']) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($log['note']): ?>
                        <p class="text-xs text-gray-600 mt-1"><?= e($log['note']) ?></p>
                        <?php endif; ?>
                        <p class="text-xs text-gray-400"><?= e($log['full_name'] ?? '') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>
</div><!-- end grid -->

<?php include __DIR__ . '/../../includes/footer.php'; ?>
