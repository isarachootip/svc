<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);

$db = getDB();
$pageTitle = 'จัดการรุ่นสินค้า (Model)';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'save') {
        $id       = (int)($_POST['id']         ?? 0);
        $brandId  = (int)($_POST['brand_id']   ?? 0);
        $catId    = (int)($_POST['category_id']?? 0);
        $code     = sanitize($_POST['model_code'] ?? '');
        $name     = sanitize($_POST['model_name'] ?? '');
        $warranty = (int)($_POST['warranty_months'] ?? 12);
        $desc     = sanitize($_POST['description'] ?? '');

        if (!$brandId || !$catId || !$code || !$name) {
            flash('error','กรุณากรอกข้อมูลให้ครบ');
        } else {
            if ($id) {
                $db->prepare("UPDATE product_models SET brand_id=?,category_id=?,model_code=?,model_name=?,warranty_months=?,description=? WHERE id=?")
                   ->execute([$brandId,$catId,$code,$name,$warranty,$desc,$id]);
                flash('success','อัปเดต Model สำเร็จ');
            } else {
                try {
                    $db->prepare("INSERT INTO product_models (brand_id,category_id,model_code,model_name,warranty_months,description) VALUES (?,?,?,?,?,?)")
                       ->execute([$brandId,$catId,$code,$name,$warranty,$desc]);
                    flash('success','เพิ่ม Model สำเร็จ');
                } catch (PDOException $e) { flash('error','Model Code ซ้ำในแบรนด์นี้'); }
            }
        }
    } elseif ($action === 'toggle') {
        $db->prepare("UPDATE product_models SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success','อัปเดตสถานะสำเร็จ');
    }
    header('Location: '.$_SERVER['PHP_SELF'].'?'.($_GET['brand_id']??''?'brand_id='.$_GET['brand_id']:'')); exit;
}

$editId  = (int)($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $s = $db->prepare("SELECT * FROM product_models WHERE id=?");
    $s->execute([$editId]); $editRow = $s->fetch();
}

$filterBrand = (int)($_GET['brand_id'] ?? 0);
$filterCat   = (int)($_GET['category_id'] ?? 0);

$brands     = getBrands();
$categories = getCategories();

$where = ['1=1'];
$params = [];
if ($filterBrand) { $where[] = 'pm.brand_id=?'; $params[] = $filterBrand; }
if ($filterCat)   { $where[] = 'pm.category_id=?'; $params[] = $filterCat; }
$w = implode(' AND ', $where);

$models = $db->prepare("SELECT pm.*, pb.brand_name, pc.category_name,
    (SELECT COUNT(*) FROM product_skus ps WHERE ps.model_id=pm.id) as sku_count
    FROM product_models pm
    JOIN product_brands pb ON pm.brand_id=pb.id
    JOIN product_categories pc ON pm.category_id=pc.id
    WHERE $w ORDER BY pb.brand_name, pm.model_name");
$models->execute($params);
$models = $models->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php renderFlash(); ?>

<div class="flex items-center justify-between mb-5">
    <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-microchip text-tw-brand"></i> รุ่นสินค้า (Model)
    </h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
<div class="lg:col-span-1">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4"><?= $editRow ? 'แก้ไข Model' : 'เพิ่ม Model ใหม่' ?></h3>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editRow['id'] ?? 0 ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">แบรนด์ <span class="text-red-500">*</span></label>
                <select name="brand_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <option value="">-- เลือกแบรนด์ --</option>
                    <?php foreach ($brands as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= ($editRow['brand_id']??$filterBrand)==$b['id']?'selected':'' ?>><?= e($b['brand_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ประเภท <span class="text-red-500">*</span></label>
                <select name="category_id" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <option value="">-- เลือกประเภท --</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($editRow['category_id']??$filterCat)==$c['id']?'selected':'' ?>><?= e($c['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Model Code <span class="text-red-500">*</span></label>
                <input type="text" name="model_code" required value="<?= e($editRow['model_code'] ?? '') ?>"
                    placeholder="เช่น UA55TU7000K"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อรุ่น <span class="text-red-500">*</span></label>
                <input type="text" name="model_name" required value="<?= e($editRow['model_name'] ?? '') ?>"
                    placeholder="ชื่อรุ่นเต็ม"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ระยะประกัน (เดือน)</label>
                <input type="number" name="warranty_months" min="0" max="120"
                    value="<?= $editRow['warranty_months'] ?? 12 ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div class="flex gap-2 pt-1">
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
    <!-- Filter -->
    <form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-4 flex gap-3">
        <select name="brand_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            <option value="">ทุกแบรนด์</option>
            <?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>" <?= $filterBrand==$b['id']?'selected':'' ?>><?= e($b['brand_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            <option value="">ทุกประเภท</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $filterCat==$c['id']?'selected':'' ?>><?= e($c['category_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-search"></i></button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">แบรนด์</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ประเภท</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Model Code</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">ชื่อรุ่น</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">ประกัน</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">SKU</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($models)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">ไม่พบข้อมูล</td></tr>
                    <?php else: foreach ($models as $m): ?>
                    <tr class="hover:bg-gray-50 <?= $m['status']==='inactive'?'opacity-50':'' ?>">
                        <td class="px-4 py-3 font-medium text-xs"><?= e($m['brand_name']) ?></td>
                        <td class="px-4 py-3 text-xs text-gray-500"><?= e($m['category_name']) ?></td>
                        <td class="px-4 py-3 font-mono text-xs"><?= e($m['model_code']) ?></td>
                        <td class="px-4 py-3 text-xs"><?= e($m['model_name']) ?></td>
                        <td class="px-4 py-3 text-center text-xs"><?= $m['warranty_months'] ?> เดือน</td>
                        <td class="px-4 py-3 text-center"><span class="bg-gray-100 text-tw-brand-hover text-xs px-2 py-0.5 rounded-full"><?= $m['sku_count'] ?></span></td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <a href="?edit=<?= $m['id'] ?>" class="p-1.5 text-yellow-600 hover:bg-yellow-100 rounded-lg"><i class="fas fa-edit text-xs"></i></a>
                                <a href="<?= APP_URL ?>/modules/admin/skus.php?model_id=<?= $m['id'] ?>" class="p-1.5 text-tw-brand hover:bg-gray-100 rounded-lg" title="จัดการ SKU"><i class="fas fa-barcode text-xs"></i></a>
                                <form method="POST" class="inline" onsubmit="return confirm('ยืนยัน?')">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                    <button type="submit" class="p-1.5 <?= $m['status']==='active'?'text-red-500 hover:bg-red-100':'text-green-600 hover:bg-green-100' ?> rounded-lg">
                                        <i class="fas <?= $m['status']==='active'?'fa-ban':'fa-check' ?> text-xs"></i>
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

