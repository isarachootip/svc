<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('gr')) { header('Location: ' . APP_URL . '/dashboard.php'); exit; }

$db = getDB();
$pageTitle = 'สร้างใบรับสินค้า';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $po_no       = sanitize($_POST['po_no'] ?? '');
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $recv_date   = sanitize($_POST['received_date'] ?? date('Y-m-d'));
    $remark      = sanitize($_POST['remark'] ?? '');
    $products    = $_POST['products'] ?? [];

    if (!$supplier_id) $errors[] = 'กรุณาเลือกซัพพลายเออร์';
    if (empty($products)) $errors[] = 'กรุณาเพิ่มรายการสินค้าอย่างน้อย 1 รายการ';

    if (empty($errors)) {
        $grNo = generateGRNo();
        $totalItems = count($products);
        $totalQty = $totalAmt = 0;
        foreach ($products as $p) {
            $totalQty += (float)($p['received_qty'] ?? 0);
            $totalAmt += (float)($p['received_qty'] ?? 0) * (float)($p['unit_price'] ?? 0);
        }

        $stmt = $db->prepare("INSERT INTO goods_receipts (gr_no, po_no, supplier_id, branch_id, received_date, status, total_items, total_qty, total_amount, remark, created_by) VALUES (?,?,?,?,?,'received',?,?,?,?,?)");
        $stmt->execute([$grNo, $po_no, $supplier_id, $_SESSION['branch_id'], $recv_date, $totalItems, $totalQty, $totalAmt, $remark, $_SESSION['user_id']]);
        $grId = $db->lastInsertId();

        foreach ($products as $p) {
            if (empty($p['product_id'])) continue;
            $total = (float)($p['received_qty'] ?? 0) * (float)($p['unit_price'] ?? 0);
            $db->prepare("INSERT INTO gr_items (gr_id, product_id, ordered_qty, received_qty, unit_id, unit_price, total_price, item_condition, remark) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$grId, $p['product_id'], $p['ordered_qty']??0, $p['received_qty']??0, $p['unit_id']??null, $p['unit_price']??0, $total, $p['condition']??'good', $p['remark']??'']);
        }

        logActivity('CREATE_GR', 'gr', $grId, null, $grNo);
        flash('success', "สร้างใบรับสินค้า {$grNo} สำเร็จ");
        header('Location: ' . APP_URL . '/modules/gr/view.php?id=' . $grId);
        exit;
    }
}

$suppliers = getSuppliers();
$products  = getProducts();
$units     = getUnits();
$branches  = getBranches();
include __DIR__ . '/../../includes/header.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-500 mb-4">
    <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-green-600"><i class="fas fa-home"></i></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/gr/index.php" class="hover:text-green-600">GR</a>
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

<form method="POST" id="gr-form">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <!-- GR Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-file-alt text-green-600"></i> ข้อมูลใบรับสินค้า
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">เลขที่ PO</label>
                        <input type="text" name="po_no" value="<?= e($_POST['po_no'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
                            placeholder="PO-2026-001">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">วันที่รับสินค้า <span class="text-red-500">*</span></label>
                        <input type="date" name="received_date" value="<?= e($_POST['received_date'] ?? date('Y-m-d')) ?>" required
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ซัพพลายเออร์ <span class="text-red-500">*</span></label>
                        <select name="supplier_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">-- เลือกซัพพลายเออร์ --</option>
                            <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ($_POST['supplier_id']??'')==$s['id']?'selected':'' ?>><?= e($s['supplier_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุ</label>
                        <input type="text" name="remark" value="<?= e($_POST['remark'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-list text-green-600"></i> รายการสินค้า
                    </h3>
                    <button type="button" onclick="addItem()" class="inline-flex items-center gap-1 bg-green-50 text-green-700 border border-green-200 px-3 py-1.5 rounded-lg text-sm hover:bg-green-100 transition-all">
                        <i class="fas fa-plus text-xs"></i> เพิ่มรายการ
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm" id="items-table">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-3 py-2 text-left">สินค้า</th>
                                <th class="px-3 py-2 text-right w-24">จำนวนสั่ง</th>
                                <th class="px-3 py-2 text-right w-24">จำนวนรับ</th>
                                <th class="px-3 py-2 text-left w-24">หน่วย</th>
                                <th class="px-3 py-2 text-right w-28">ราคา/หน่วย</th>
                                <th class="px-3 py-2 text-left w-28">สภาพ</th>
                                <th class="px-3 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body">
                            <tr id="no-items-row">
                                <td colspan="7" class="px-3 py-6 text-center text-gray-400 text-sm">
                                    <i class="fas fa-plus-circle text-2xl mb-1 block"></i>คลิก "เพิ่มรายการ" เพื่อเพิ่มสินค้า
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 border-t border-gray-200">
                                <td colspan="4" class="px-3 py-2 text-right text-sm font-semibold text-gray-600">รวมมูลค่า:</td>
                                <td class="px-3 py-2 text-right font-bold text-green-700" id="total-amount">0.00 ฿</td>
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
                    <i class="fas fa-info-circle text-green-600"></i> สรุป
                </h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">จำนวนรายการ</span>
                        <span class="font-semibold" id="summary-items">0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">มูลค่ารวม</span>
                        <span class="font-semibold text-green-700" id="summary-amount">0.00 ฿</span>
                    </div>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all">
                    <i class="fas fa-save"></i> บันทึกใบรับสินค้า
                </button>
                <a href="<?= APP_URL ?>/modules/gr/index.php" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all text-center">
                    <i class="fas fa-times"></i> ยกเลิก
                </a>
            </div>
        </div>
    </div>
</form>

<!-- Product data for JS -->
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
    const productOptions = Object.values(PRODUCTS).map(p => `<option value="${p.id}" data-unit="${p.unit_id}" data-price="0">${p.product_code} - ${p.product_name}</option>`).join('');

    tr.innerHTML = `
        <td class="px-3 py-2">
            <select name="products[${idx}][product_id]" onchange="onProductChange(${idx})" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-green-500 min-w-40">
                <option value="">-- เลือกสินค้า --</option>${productOptions}
            </select>
        </td>
        <td class="px-3 py-2">
            <input type="number" name="products[${idx}][ordered_qty]" value="0" min="0" step="0.01" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs text-right focus:outline-none focus:ring-1 focus:ring-green-500">
        </td>
        <td class="px-3 py-2">
            <input type="number" name="products[${idx}][received_qty]" id="recv-${idx}" value="0" min="0" step="0.01" onchange="calcTotal()" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs text-right focus:outline-none focus:ring-1 focus:ring-green-500">
        </td>
        <td class="px-3 py-2">
            <select name="products[${idx}][unit_id]" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-green-500">
                ${unitOptions}
            </select>
        </td>
        <td class="px-3 py-2">
            <input type="number" name="products[${idx}][unit_price]" id="price-${idx}" value="0" min="0" step="0.01" onchange="calcTotal()" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs text-right focus:outline-none focus:ring-1 focus:ring-green-500">
        </td>
        <td class="px-3 py-2">
            <select name="products[${idx}][condition]" class="w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-green-500">
                <option value="good">ดี</option>
                <option value="damaged">เสียหาย</option>
                <option value="shortage">ขาด</option>
            </select>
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

function onProductChange(idx) {
    const sel = document.querySelector(`[name="products[${idx}][product_id]"]`);
    const opt = sel.options[sel.selectedIndex];
    const unitId = opt.dataset.unit;
    if (unitId) {
        const unitSel = document.querySelector(`[name="products[${idx}][unit_id]"]`);
        unitSel.value = unitId;
    }
}

function removeItem(idx) {
    document.getElementById('item-row-' + idx).remove();
    calcTotal();
    const tbody = document.getElementById('items-body');
    const rows = tbody.querySelectorAll('tr:not(#no-items-row)');
    if (rows.length === 0) document.getElementById('no-items-row').style.display = '';
}

function calcTotal() {
    let total = 0, items = 0;
    document.querySelectorAll('[id^="recv-"]').forEach(inp => {
        const idx = inp.id.replace('recv-','');
        const qty = parseFloat(inp.value) || 0;
        const price = parseFloat(document.getElementById('price-'+idx)?.value) || 0;
        total += qty * price;
        if (qty > 0) items++;
    });
    const fmt = total.toLocaleString('th-TH', {minimumFractionDigits:2});
    document.getElementById('total-amount').textContent = fmt + ' ฿';
    document.getElementById('summary-amount').textContent = fmt + ' ฿';
    document.getElementById('summary-items').textContent = itemCount;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
