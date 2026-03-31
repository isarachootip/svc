<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('dc')) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$db = getDB();
$pageTitle = 'สร้างใบกระจายสินค้า';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dist_date  = sanitize($_POST['dist_date'] ?? date('Y-m-d'));
    $origin_id  = (int)($_POST['origin_branch_id'] ?? 0);
    $dest_id    = (int)($_POST['dest_branch_id'] ?? 0);
    $vehicle_id = (int)($_POST['vehicle_id'] ?? 0) ?: null;
    $driver_id  = (int)($_POST['driver_id'] ?? 0) ?: null;
    $remark     = sanitize($_POST['remark'] ?? '');
    $items      = $_POST['items'] ?? [];

    if (!$origin_id) $errors[] = 'กรุณาเลือกสาขาต้นทาง';
    if (!$dest_id)   $errors[] = 'กรุณาเลือกสาขาปลายทาง';
    if ($origin_id && $dest_id && $origin_id === $dest_id) $errors[] = 'สาขาต้นทางและปลายทางต้องไม่เหมือนกัน';
    if (empty($items)) $errors[] = 'กรุณาเพิ่มรายการสินค้าอย่างน้อย 1 รายการ';

    if (empty($errors)) {
        $distNo = generateDistNo();
        $totalItems = count($items);
        $totalWeight = array_sum(array_column($items, 'weight'));

        $stmt = $db->prepare("INSERT INTO distributions (dist_no, dist_date, origin_branch_id, dest_branch_id, vehicle_id, driver_id, status, total_items, total_weight, remark, created_by) VALUES (?,?,?,?,?,?,'scheduled',?,?,?,?)");
        $stmt->execute([$distNo, $dist_date, $origin_id, $dest_id, $vehicle_id, $driver_id, $totalItems, $totalWeight, $remark, $_SESSION['user_id']]);
        $distId = $db->lastInsertId();

        foreach ($items as $item) {
            if (empty($item['product_id'])) continue;
            $db->prepare("INSERT INTO dist_items (dist_id, product_id, qty, unit_id, weight, remark) VALUES (?,?,?,?,?,?)")
               ->execute([$distId, $item['product_id'], $item['qty']??0, $item['unit_id']??null, $item['weight']??0, $item['remark']??'']);
        }

        // Update vehicle status
        if ($vehicle_id) {
            $db->prepare("UPDATE vehicles SET status='in_use' WHERE id=?")->execute([$vehicle_id]);
        }

        logActivity('CREATE_DIST', 'dc', $distId, null, $distNo);
        flash('success', "สร้างใบกระจายสินค้า {$distNo} สำเร็จ");
        header('Location: ' . APP_URL . '/modules/dc/view.php?id=' . $distId);
        exit;
    }
}

$branches  = getBranches();
$products  = getProducts();
$units     = getUnits();
$vehicles  = getVehicles('available');
$dcUsers   = getUsers('DC');
include __DIR__ . '/../../includes/header.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-500 mb-4">
    <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-purple-600"><i class="fas fa-home"></i></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/dc/index.php" class="hover:text-purple-600">DC</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-800">สร้างใหม่</span>
</nav>

<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-4">
    <div class="flex items-center gap-2 text-red-700 font-medium mb-2"><i class="fas fa-exclamation-circle"></i> พบข้อผิดพลาด</div>
    <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <!-- Route Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-route text-purple-600"></i> ข้อมูลการขนส่ง
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">วันที่กระจาย <span class="text-red-500">*</span></label>
                        <input type="date" name="dist_date" value="<?= e($_POST['dist_date'] ?? date('Y-m-d')) ?>" required
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">สาขาต้นทาง <span class="text-red-500">*</span></label>
                        <select name="origin_branch_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">-- เลือกสาขาต้นทาง --</option>
                            <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ($_POST['origin_branch_id']??'')==$b['id']?'selected':'' ?>><?= e($b['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">สาขาปลายทาง <span class="text-red-500">*</span></label>
                        <select name="dest_branch_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">-- เลือกสาขาปลายทาง --</option>
                            <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ($_POST['dest_branch_id']??'')==$b['id']?'selected':'' ?>><?= e($b['branch_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ยานพาหนะ</label>
                        <select name="vehicle_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">-- เลือกยานพาหนะ --</option>
                            <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= ($_POST['vehicle_id']??'')==$v['id']?'selected':'' ?>>
                                <?= e($v['license_plate']) ?> (<?= e($v['vehicle_type']) ?>) - <?= formatNumber($v['capacity_weight'],0) ?> กก.
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">คนขับ</label>
                        <select name="driver_id" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">-- เลือกคนขับ --</option>
                            <?php foreach ($dcUsers as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= ($_POST['driver_id']??'')==$u['id']?'selected':'' ?>><?= e($u['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุ</label>
                        <input type="text" name="remark" value="<?= e($_POST['remark']??'') ?>"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-boxes text-purple-600"></i> รายการสินค้า
                    </h3>
                    <button type="button" onclick="addItem()" class="inline-flex items-center gap-1 bg-purple-50 text-purple-700 border border-purple-200 px-3 py-1.5 rounded-lg text-sm hover:bg-purple-100 transition-all">
                        <i class="fas fa-plus text-xs"></i> เพิ่มรายการ
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-3 py-2 text-left">สินค้า</th>
                                <th class="px-3 py-2 text-right w-24">จำนวน</th>
                                <th class="px-3 py-2 text-left w-24">หน่วย</th>
                                <th class="px-3 py-2 text-right w-28">น้ำหนัก (กก.)</th>
                                <th class="px-3 py-2 text-left">หมายเหตุ</th>
                                <th class="px-3 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body">
                            <tr id="no-items-row">
                                <td colspan="6" class="px-3 py-6 text-center text-gray-400 text-sm">
                                    <i class="fas fa-plus-circle text-2xl mb-1 block"></i>คลิก "เพิ่มรายการ" เพื่อเพิ่มสินค้า
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 border-t border-gray-200">
                                <td colspan="3" class="px-3 py-2 text-right text-sm font-semibold text-gray-600">น้ำหนักรวม:</td>
                                <td class="px-3 py-2 text-right font-bold text-purple-700" id="total-weight">0 กก.</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i class="fas fa-info-circle text-purple-600"></i> สรุป
                </h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">จำนวนรายการ</span><span class="font-semibold" id="summary-items">0</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">น้ำหนักรวม</span><span class="font-semibold text-purple-700" id="summary-weight">0 กก.</span></div>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all">
                    <i class="fas fa-save"></i> บันทึกใบกระจายสินค้า
                </button>
                <a href="<?= APP_URL ?>/modules/dc/index.php" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all text-center">
                    <i class="fas fa-times"></i> ยกเลิก
                </a>
            </div>
        </div>
    </div>
</form>

<script>
const PRODUCTS = <?= json_encode(array_column($products, null, 'id')) ?>;
const UNITS = <?= json_encode($units) ?>;
let itemCount = 0;

function addItem() {
    document.getElementById('no-items-row').style.display = 'none';
    const idx = itemCount++;
    const tbody = document.getElementById('items-body');
    const tr = document.createElement('tr');
    tr.className = 'border-t border-gray-100';
    tr.id = 'item-row-' + idx;

    const unitOptions = UNITS.map(u => `<option value="${u.id}">${u.unit_name}</option>`).join('');
    const productOptions = Object.values(PRODUCTS).map(p => `<option value="${p.id}">${p.product_code} - ${p.product_name}</option>`).join('');

    tr.innerHTML = `
        <td class="px-3 py-2">
            <select name="items[${idx}][product_id]" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-purple-500 min-w-40">
                <option value="">-- เลือกสินค้า --</option>${productOptions}
            </select>
        </td>
        <td class="px-3 py-2">
            <input type="number" name="items[${idx}][qty]" value="0" min="0" step="0.01" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs text-right focus:outline-none focus:ring-1 focus:ring-purple-500">
        </td>
        <td class="px-3 py-2">
            <select name="items[${idx}][unit_id]" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-purple-500">
                ${unitOptions}
            </select>
        </td>
        <td class="px-3 py-2">
            <input type="number" name="items[${idx}][weight]" id="weight-${idx}" value="0" min="0" step="0.01" onchange="calcTotal()" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs text-right focus:outline-none focus:ring-1 focus:ring-purple-500">
        </td>
        <td class="px-3 py-2">
            <input type="text" name="items[${idx}][remark]" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-purple-500" placeholder="หมายเหตุ">
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" onclick="removeItem(${idx})" class="text-red-400 hover:text-red-600 p-1">
                <i class="fas fa-trash text-xs"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    calcTotal();
}

function removeItem(idx) {
    document.getElementById('item-row-' + idx).remove();
    calcTotal();
    const tbody = document.getElementById('items-body');
    const rows = tbody.querySelectorAll('tr:not(#no-items-row)');
    if (rows.length === 0) document.getElementById('no-items-row').style.display = '';
}

function calcTotal() {
    let total = 0;
    document.querySelectorAll('[id^="weight-"]').forEach(inp => {
        total += parseFloat(inp.value) || 0;
    });
    const fmt = total.toLocaleString('th-TH', {minimumFractionDigits:0});
    document.getElementById('total-weight').textContent = fmt + ' กก.';
    document.getElementById('summary-weight').textContent = fmt + ' กก.';
    document.getElementById('summary-items').textContent = itemCount;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
