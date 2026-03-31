<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการ SKU / Barcode';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'save') {
        $id       = (int)($_POST['id']        ?? 0);
        $modelId  = (int)($_POST['model_id']  ?? 0);
        $skuCode  = sanitize($_POST['sku_code'] ?? '');
        $barcode  = sanitize($_POST['barcode']  ?? '');
        $color    = sanitize($_POST['color']    ?? '');
        $size     = sanitize($_POST['size_spec'] ?? '');
        $desc     = sanitize($_POST['description'] ?? '');

        if (!$modelId || !$skuCode) {
            flash('error','กรุณาเลือก Model และกรอก SKU Code');
        } else {
            try {
                if ($id) {
                    $db->prepare("UPDATE product_skus SET model_id=?,sku_code=?,barcode=?,color=?,size_spec=?,description=? WHERE id=?")
                       ->execute([$modelId,$skuCode,$barcode?:null,$color,$size,$desc,$id]);
                    flash('success','อัปเดต SKU สำเร็จ');
                } else {
                    $db->prepare("INSERT INTO product_skus (model_id,sku_code,barcode,color,size_spec,description) VALUES (?,?,?,?,?,?)")
                       ->execute([$modelId,$skuCode,$barcode?:null,$color,$size,$desc]);
                    flash('success','เพิ่ม SKU สำเร็จ');
                }
            } catch (PDOException $e) { flash('error','SKU Code หรือ Barcode ซ้ำ'); }
        }
    } elseif ($action === 'toggle') {
        $db->prepare("UPDATE product_skus SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success','อัปเดตสำเร็จ');
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?'.($_GET['model_id']??''?'model_id='.$_GET['model_id']:'')); exit;
}

$editId   = (int)($_GET['edit']     ?? 0);
$filterId = (int)($_GET['model_id'] ?? 0);
$editRow  = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM product_skus WHERE id=?");
    $s->execute([$editId]); $editRow = $s->fetch();
}

$models = $db->query("SELECT pm.*, pb.brand_name, pc.category_name
    FROM product_models pm
    JOIN product_brands pb ON pm.brand_id=pb.id
    JOIN product_categories pc ON pm.category_id=pc.id
    WHERE pm.status='active' ORDER BY pb.brand_name, pm.model_name")->fetchAll();

$where = ['1=1'];
$params = [];
if ($filterId) { $where[] = 'ps.model_id=?'; $params[] = $filterId; }
$w = implode(' AND ', $where);
$skus = $db->prepare("SELECT ps.*, pm.model_name, pm.model_code, pb.brand_name
    FROM product_skus ps
    JOIN product_models pm ON ps.model_id=pm.id
    JOIN product_brands pb ON pm.brand_id=pb.id
    WHERE $w ORDER BY pb.brand_name, pm.model_name, ps.sku_code");
$skus->execute($params); $skus = $skus->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-barcode text-tw-brand"></i> SKU / Barcode
    </h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
<div class="lg:col-span-1">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4"><?= $editRow ? 'แก้ไข SKU' : 'เพิ่ม SKU ใหม่' ?></h3>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRow['id'] ?? 0 ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Model <span class="text-red-500">*</span></label>
                <select name="model_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <option value="">-- เลือก Model --</option>
                    <?php foreach ($models as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= ($editRow['model_id']??$filterId)==$m['id']?'selected':'' ?>>
                        <?= e($m['brand_name'].' - '.$m['model_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">SKU Code <span class="text-red-500">*</span></label>
                <input type="text" name="sku_code" required value="<?= e($editRow['sku_code'] ?? '') ?>"
                    placeholder="เช่น UA55TU7000K-BK"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Barcode</label>
                <input type="text" name="barcode" value="<?= e($editRow['barcode'] ?? '') ?>"
                    placeholder="เช่น 8801643699697"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">สี</label>
                    <input type="text" name="color" value="<?= e($editRow['color'] ?? '') ?>"
                        placeholder="Black, White..."
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ขนาด/สเปค</label>
                    <input type="text" name="size_spec" value="<?= e($editRow['size_spec'] ?? '') ?>"
                        placeholder="55&quot;, 128GB"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
            </div>
            <div class="flex gap-2 pt-1">
                <button type="submit" class="flex-1 bg-tw-brand hover:bg-tw-brand-hover text-white py-2.5 rounded-xl text-sm font-semibold">
                    <i class="fas fa-save mr-1"></i><?= $editRow ? 'บันทึก' : 'เพิ่ม' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="?" class="flex-1 bg-gray-100 text-gray-700 py-2.5 rounded-xl text-sm font-medium text-center">ยกเลิก</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="lg:col-span-2">
    <form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex gap-3">
        <select name="model_id" class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
            <option value="">ทุก Model</option>
            <?php foreach ($models as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $filterId==$m['id']?'selected':'' ?>><?= e($m['brand_name'].' - '.$m['model_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-search"></i></button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">แบรนด์ / Model</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">SKU Code</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Barcode</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">สี</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">สถานะ</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($skus)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">ไม่พบข้อมูล SKU</td></tr>
                    <?php else: foreach ($skus as $s): ?>
                    <tr class="hover:bg-gray-50 <?= $s['status']==='inactive'?'opacity-50':'' ?>">
                        <td class="px-4 py-3">
                            <div class="font-medium text-xs"><?= e($s['brand_name']) ?></div>
                            <div class="text-xs text-gray-400 font-mono"><?= e($s['model_code']) ?></div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-tw-brand"><?= e($s['sku_code']) ?></td>
                        <td class="px-4 py-3 font-mono text-xs"><?= e($s['barcode'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-xs"><?= e($s['color'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium <?= $s['status']==='active'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-500' ?>">
                                <?= $s['status']==='active'?'ใช้งาน':'ปิด' ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <a href="?edit=<?= $s['id'] ?>" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></a>
                                <form method="POST" class="inline" onsubmit="return confirm('ยืนยัน?')">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                    <button type="submit" class="p-1.5 <?= $s['status']==='active'?'text-red-500 hover:bg-red-100':'text-green-600 hover:bg-green-100' ?> rounded-lg">
                                        <i class="fas <?= $s['status']==='active'?'fa-ban':'fa-check' ?> text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

