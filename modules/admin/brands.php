<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการแบรนด์สินค้า';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'save') {
        $id         = (int)($_POST['id'] ?? 0);
        $brand_code = strtoupper(sanitize($_POST['brand_code'] ?? ''));
        $brand_name = sanitize($_POST['brand_name'] ?? '');
        if ($brand_code && $brand_name) {
            if ($id) {
                $db->prepare("UPDATE product_brands SET brand_code=?,brand_name=?,updated_at=NOW() WHERE id=?")
                   ->execute([$brand_code,$brand_name,$id]);
                flash('success','อัปเดตแบรนด์สำเร็จ');
            } else {
                try {
                    $db->prepare("INSERT INTO product_brands (brand_code,brand_name) VALUES (?,?)")
                       ->execute([$brand_code,$brand_name]);
                    flash('success','เพิ่มแบรนด์สำเร็จ');
                } catch (PDOException $e) {
                    flash('error','รหัสแบรนด์ซ้ำ');
                }
            }
        } else { flash('error','กรุณากรอกข้อมูลให้ครบ'); }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("UPDATE product_brands SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([$id]);
        flash('success','อัปเดตสถานะสำเร็จ');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$editId = (int)($_GET['edit'] ?? 0);
$editRow = $editId ? $db->prepare("SELECT * FROM product_brands WHERE id=$editId") : null;
if ($editRow) { $editRow->execute(); $editRow = $editRow->fetch(); }

$brands = $db->query("SELECT pb.*, (SELECT COUNT(*) FROM product_models pm WHERE pm.brand_id=pb.id) as model_count FROM product_brands pb ORDER BY pb.brand_name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-tag text-tw-brand"></i> จัดการแบรนด์สินค้า
    </h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
<!-- Form -->
<div class="lg:col-span-1">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4">
            <?= $editRow ? '<i class="fas fa-edit text-yellow-500 mr-1"></i> แก้ไขแบรนด์' : '<i class="fas fa-plus-circle text-tw-brand mr-1"></i> เพิ่มแบรนด์ใหม่' ?>
        </h3>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRow['id'] ?? 0 ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสแบรนด์ <span class="text-red-500">*</span></label>
                <input type="text" name="brand_code" required
                    value="<?= e($editRow['brand_code'] ?? '') ?>"
                    placeholder="SAMSUNG, LG, DAIKIN..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand uppercase">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อแบรนด์ <span class="text-red-500">*</span></label>
                <input type="text" name="brand_name" required
                    value="<?= e($editRow['brand_name'] ?? '') ?>"
                    placeholder="ชื่อแบรนด์"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-semibold">
                    <i class="fas fa-save mr-1"></i><?= $editRow ? 'บันทึก' : 'เพิ่ม' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="?" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-2.5 rounded-xl text-sm font-medium text-center">
                    <i class="fas fa-times mr-1"></i>ยกเลิก
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="lg:col-span-2">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">รหัส</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อแบรนด์</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">รุ่น</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($brands as $b): ?>
                    <tr class="hover:bg-gray-50 <?= $b['status']==='inactive'?'opacity-50':'' ?>">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-600"><?= e($b['brand_code']) ?></td>
                        <td class="px-4 py-3 font-medium"><?= e($b['brand_name']) ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="bg-gray-100 text-tw-brand-hover text-xs px-2 py-0.5 rounded-full"><?= $b['model_count'] ?> รุ่น</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium
                                <?= $b['status']==='active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                                <?= $b['status']==='active' ? 'ใช้งาน' : 'ปิด' ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <a href="?edit=<?= $b['id'] ?>" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg" title="แก้ไข">
                                    <i class="fas fa-edit text-xs"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('ยืนยัน?')">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                    <button type="submit" class="p-1.5 <?= $b['status']==='active'?'text-red-500 hover:bg-red-100':'text-green-600 hover:bg-green-100' ?> rounded-lg" title="<?= $b['status']==='active'?'ปิดใช้งาน':'เปิดใช้งาน' ?>">
                                        <i class="fas <?= $b['status']==='active'?'fa-ban':'fa-check' ?> text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

