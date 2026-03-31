<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการสินค้า';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $code   = sanitize($_POST['product_code'] ?? '');
    $name   = sanitize($_POST['product_name'] ?? '');
    $cat    = (int)($_POST['category_id'] ?? 0) ?: null;
    $unit   = (int)($_POST['unit_id'] ?? 0) ?: null;
    $desc   = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');

    if ($action === 'create') {
        $db->prepare("INSERT INTO products (product_code, product_name, category_id, unit_id, description, status) VALUES (?,?,?,?,?,?)")
           ->execute([$code, $name, $cat, $unit, $desc, $status]);
        flash('success', 'เพิ่มสินค้าสำเร็จ');
    } elseif ($action === 'edit') {
        $db->prepare("UPDATE products SET product_code=?, product_name=?, category_id=?, unit_id=?, description=?, status=? WHERE id=?")
           ->execute([$code, $name, $cat, $unit, $desc, $status, $id]);
        flash('success', 'แก้ไขสินค้าสำเร็จ');
    }
    header('Location: ' . APP_URL . '/modules/admin/products.php');
    exit;
}

$search = sanitize($_GET['search'] ?? '');
$where = ['1=1']; $params = [];
if ($search) { $where[] = "(p.product_code LIKE ? OR p.product_name LIKE ?)"; $params = ["%$search%","%$search%"]; }
$stmt = $db->prepare("SELECT p.*, c.category_name, u.unit_name FROM products p LEFT JOIN product_categories c ON p.category_id=c.id LEFT JOIN units u ON p.unit_id=u.id WHERE " . implode(' AND ', $where) . " ORDER BY p.product_code");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM product_categories WHERE status='active' ORDER BY category_name")->fetchAll();
$units = getUnits();

include __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-box text-tw-brand"></i> จัดการสินค้า
    </h2>
    <button onclick="document.getElementById('create-modal').classList.remove('hidden')"
        class="inline-flex items-center gap-2 bg-tw-brand hover:bg-tw-brand-hover text-white px-4 py-2 rounded-xl text-sm font-medium">
        <i class="fas fa-plus"></i> เพิ่มสินค้า
    </button>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" class="flex gap-3">
        <div class="flex-1 relative">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="ค้นหารหัส, ชื่อสินค้า..."
                class="w-full border border-gray-200 rounded-lg px-3 py-2 pl-8 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        </div>
        <button type="submit" class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm">ค้นหา</button>
        <a href="?" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm">รีเซ็ต</a>
    </form>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">รหัส</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อสินค้า</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">หมวดหมู่</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">หน่วย</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($products)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-xs text-tw-brand"><?= e($p['product_code']) ?></td>
                    <td class="px-4 py-3 font-medium text-gray-800"><?= e($p['product_name']) ?></td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500 text-xs"><?= e($p['category_name']??'-') ?></td>
                    <td class="px-4 py-3 hidden lg:table-cell text-gray-500 text-xs"><?= e($p['unit_name']??'-') ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $p['status']==='active'?'bg-green-100 text-green-700':'bg-red-100 text-red-700' ?>"><?= $p['status']==='active'?'ใช้งาน':'ระงับ' ?></span></td>
                    <td class="px-4 py-3 text-center">
                        <button onclick="openEdit(<?= htmlspecialchars(json_encode($p)) ?>)" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div id="create-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-plus text-tw-brand mr-2"></i>เพิ่มสินค้า</h3>
            <button onclick="document.getElementById('create-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัสสินค้า</label><input type="text" name="product_code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อสินค้า</label><input type="text" name="product_name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">หมวดหมู่</label>
                    <select name="category_id" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือก --</option>
                        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">หน่วย</label>
                    <select name="unit_id" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือก --</option>
                        <?php foreach ($units as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['unit_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-span-2"><label class="block text-xs font-medium text-gray-700 mb-1">คำอธิบาย</label><textarea name="description" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"></textarea></div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-medium">บันทึก</button>
                <button type="button" onclick="document.getElementById('create-modal').classList.add('hidden')" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
        <div class="flex items-center justify-between p-5 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800"><i class="fas fa-edit text-yellow-600 mr-2"></i>แก้ไขสินค้า</h3>
            <button onclick="document.getElementById('edit-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="p-5 space-y-3">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-medium text-gray-700 mb-1">รหัสสินค้า</label><input type="text" name="product_code" id="edit-code" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">ชื่อสินค้า</label><input type="text" name="product_name" id="edit-name" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand"></div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">หมวดหมู่</label>
                    <select name="category_id" id="edit-cat" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือก --</option>
                        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">หน่วย</label>
                    <select name="unit_id" id="edit-unit" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือก --</option>
                        <?php foreach ($units as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['unit_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block text-xs font-medium text-gray-700 mb-1">สถานะ</label>
                    <select name="status" id="edit-status" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="active">ใช้งาน</option><option value="inactive">ระงับ</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-2.5 rounded-xl text-sm font-medium">บันทึก</button>
                <button type="button" onclick="document.getElementById('edit-modal').classList.add('hidden')" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(p) {
    document.getElementById('edit-id').value = p.id;
    document.getElementById('edit-code').value = p.product_code;
    document.getElementById('edit-name').value = p.product_name;
    document.getElementById('edit-cat').value = p.category_id || '';
    document.getElementById('edit-unit').value = p.unit_id || '';
    document.getElementById('edit-status').value = p.status;
    document.getElementById('edit-modal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
