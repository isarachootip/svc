<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('gr')) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . APP_URL . '/modules/gr/index.php'); exit; }

$stmt = $db->prepare("SELECT gr.*, s.supplier_name FROM goods_receipts gr LEFT JOIN suppliers s ON gr.supplier_id = s.id WHERE gr.id = ?");
$stmt->execute([$id]);
$gr = $stmt->fetch();
if (!$gr || !in_array($gr['status'], ['draft','received'])) {
    flash('error', 'ไม่สามารถตรวจรับใบนี้ได้');
    header('Location: ' . APP_URL . '/modules/gr/view.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = $_POST['items'] ?? [];
    foreach ($items as $itemId => $data) {
        $db->prepare("UPDATE gr_items SET received_qty=?, item_condition=?, remark=? WHERE id=? AND gr_id=?")
           ->execute([$data['received_qty']??0, $data['condition']??'good', $data['remark']??'', $itemId, $id]);
    }
    // Recalculate totals
    $totals = $db->prepare("SELECT COUNT(*) as cnt, SUM(received_qty) as qty, SUM(total_price) as amt FROM gr_items WHERE gr_id=?");
    $totals->execute([$id]);
    $t = $totals->fetch();
    $db->prepare("UPDATE goods_receipts SET status='inspected', inspector_id=?, total_items=?, total_qty=?, total_amount=? WHERE id=?")
       ->execute([$_SESSION['user_id'], $t['cnt'], $t['qty'], $t['amt'], $id]);
    logActivity('INSPECT_GR', 'gr', $id);
    flash('success', 'บันทึกการตรวจรับสำเร็จ');
    header('Location: ' . APP_URL . '/modules/gr/view.php?id=' . $id);
    exit;
}

$items = $db->prepare("SELECT gi.*, p.product_code, p.product_name, u.unit_name FROM gr_items gi LEFT JOIN products p ON gi.product_id = p.id LEFT JOIN units u ON gi.unit_id = u.id WHERE gi.gr_id = ?");
$items->execute([$id]);
$items = $items->fetchAll();

$pageTitle = 'ตรวจรับสินค้า: ' . $gr['gr_no'];
include __DIR__ . '/../../includes/header.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-500 mb-4">
    <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-green-600"><i class="fas fa-home"></i></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/gr/index.php" class="hover:text-green-600">GR</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/gr/view.php?id=<?= $id ?>" class="hover:text-green-600"><?= e($gr['gr_no']) ?></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-800">ตรวจรับ</span>
</nav>

<div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 mb-5 flex items-center gap-3">
    <i class="fas fa-clipboard-check text-yellow-600 text-xl"></i>
    <div>
        <div class="font-semibold text-yellow-800">โหมดตรวจรับสินค้า</div>
        <div class="text-sm text-yellow-700">กรุณาตรวจสอบและบันทึกจำนวนสินค้าที่รับจริง</div>
    </div>
</div>

<form method="POST">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-5">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-list text-green-600"></i> รายการสินค้า - <?= e($gr['gr_no']) ?>
            </h3>
            <span class="text-sm text-gray-500">ซัพพลายเออร์: <strong><?= e($gr['supplier_name']??'-') ?></strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left">สินค้า</th>
                        <th class="px-4 py-3 text-right">จำนวนสั่ง</th>
                        <th class="px-4 py-3 text-right">จำนวนรับจริง <span class="text-red-500">*</span></th>
                        <th class="px-4 py-3 text-left">หน่วย</th>
                        <th class="px-4 py-3 text-left">สภาพสินค้า</th>
                        <th class="px-4 py-3 text-left">หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($items as $i => $item): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-400 text-xs"><?= $i+1 ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800"><?= e($item['product_name']) ?></div>
                            <div class="text-xs text-gray-400"><?= e($item['product_code']) ?></div>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-600 font-medium"><?= formatNumber($item['ordered_qty'], 0) ?></td>
                        <td class="px-4 py-3">
                            <input type="number" name="items[<?= $item['id'] ?>][received_qty]" value="<?= $item['received_qty'] ?>" min="0" step="0.01" required
                                class="w-24 border border-gray-200 rounded-lg px-2 py-1.5 text-sm text-right focus:outline-none focus:ring-2 focus:ring-green-500 ml-auto block">
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?= e($item['unit_name']??'-') ?></td>
                        <td class="px-4 py-3">
                            <select name="items[<?= $item['id'] ?>][condition]" class="border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-green-500">
                                <option value="good" <?= $item['item_condition']==='good'?'selected':'' ?>>✅ ดี</option>
                                <option value="damaged" <?= $item['item_condition']==='damaged'?'selected':'' ?>>❌ เสียหาย</option>
                                <option value="shortage" <?= $item['item_condition']==='shortage'?'selected':'' ?>>⚠️ ขาด</option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" name="items[<?= $item['id'] ?>][remark]" value="<?= e($item['remark']??'') ?>"
                                class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-green-500"
                                placeholder="หมายเหตุ...">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex gap-3 justify-end">
        <a href="<?= APP_URL ?>/modules/gr/view.php?id=<?= $id ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2.5 rounded-xl font-medium flex items-center gap-2">
            <i class="fas fa-times"></i> ยกเลิก
        </a>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-xl font-medium flex items-center gap-2 transition-all">
            <i class="fas fa-clipboard-check"></i> บันทึกการตรวจรับ
        </button>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
