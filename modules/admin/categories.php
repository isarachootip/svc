<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการประเภทสินค้า';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $code = strtoupper(sanitize($_POST['category_code'] ?? ''));
        $name = sanitize($_POST['category_name'] ?? '');
        $desc = sanitize($_POST['description'] ?? '');
        if ($code && $name) {
            if ($id) {
                $db->prepare("UPDATE product_categories SET category_code=?,category_name=?,description=? WHERE id=?")
                   ->execute([$code,$name,$desc,$id]);
                flash('success','อัปเดตสำเร็จ');
            } else {
                try {
                    $db->prepare("INSERT INTO product_categories (category_code,category_name,description) VALUES (?,?,?)")
                       ->execute([$code,$name,$desc]);
                    flash('success','เพิ่มประเภทสำเร็จ');
                } catch (PDOException $e) { flash('error','รหัสซ้ำ'); }
            }
        } else { flash('error','กรุณากรอกข้อมูลให้ครบ'); }
    } elseif ($action === 'toggle') {
        $db->prepare("UPDATE product_categories SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success','อัปเดตสถานะสำเร็จ');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$editId  = (int)($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM product_categories WHERE id=?");
    $s->execute([$editId]); $editRow = $s->fetch();
}

$categories = $db->query("SELECT pc.*, (SELECT COUNT(*) FROM product_models pm WHERE pm.category_id=pc.id) as model_count FROM product_categories pc ORDER BY pc.category_name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-th-large text-tw-brand"></i> ประเภทสินค้า
    </h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
<div class="lg:col-span-1">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4">
            <?= $editRow ? 'แก้ไขประเภท' : 'เพิ่มประเภทใหม่' ?>
        </h3>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRow['id'] ?? 0 ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">รหัสประเภท</label>
                <input type="text" name="category_code" required value="<?= e($editRow['category_code'] ?? '') ?>"
                    placeholder="TV, AC, REF..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand uppercase">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อประเภท</label>
                <input type="text" name="category_name" required value="<?= e($editRow['category_name'] ?? '') ?>"
                    placeholder="โทรทัศน์, เครื่องปรับอากาศ..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">คำอธิบาย</label>
                <input type="text" name="description" value="<?= e($editRow['description'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-semibold">
                    <i class="fas fa-save mr-1"></i><?= $editRow ? 'บันทึก' : 'เพิ่ม' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="?" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-2.5 rounded-xl text-sm font-medium text-center">ยกเลิก</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div class="lg:col-span-2">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">รหัส</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อประเภท</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">รุ่น</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($categories as $c): ?>
                <tr class="hover:bg-gray-50 <?= $c['status']==='inactive'?'opacity-50':'' ?>">
                    <td class="px-4 py-3 font-mono text-xs font-semibold"><?= e($c['category_code']) ?></td>
                    <td class="px-4 py-3 font-medium"><?= e($c['category_name']) ?></td>
                    <td class="px-4 py-3 text-center"><span class="bg-gray-100 text-tw-brand-hover text-xs px-2 py-0.5 rounded-full"><?= $c['model_count'] ?></span></td>
                    <td class="px-4 py-3 text-center">
                        <span class="text-xs px-2 py-0.5 rounded-full font-medium <?= $c['status']==='active'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-500' ?>">
                            <?= $c['status']==='active'?'ใช้งาน':'ปิด' ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-1">
                            <a href="?edit=<?= $c['id'] ?>" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></a>
                            <form method="POST" class="inline" onsubmit="return confirm('ยืนยัน?')">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" class="p-1.5 <?= $c['status']==='active'?'text-red-500 hover:bg-red-100':'text-green-600 hover:bg-green-100' ?> rounded-lg">
                                    <i class="fas <?= $c['status']==='active'?'fa-ban':'fa-check' ?> text-xs"></i>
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>

