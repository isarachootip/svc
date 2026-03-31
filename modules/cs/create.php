<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();
if (!hasPermission('cs')) { header('Location: '.APP_URL.'/dashboard.php'); exit; }

$db     = getDB();
$pageTitle = 'รับงานซ่อมใหม่';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Customer
    $cust_name    = sanitize($_POST['customer_name']    ?? '');
    $cust_phone   = sanitize($_POST['customer_phone']   ?? '');
    $cust_email   = sanitize($_POST['customer_email']   ?? '');
    $cust_addr    = sanitize($_POST['customer_address'] ?? '');
    $source       = sanitize($_POST['source']           ?? 'Walk-in');
    $purchase_store = sanitize($_POST['purchase_store'] ?? '');
    $purchase_date  = sanitize($_POST['purchase_date']  ?? '');
    $member_card  = sanitize($_POST['member_card']      ?? '');

    // Product
    $brand_id     = (int)($_POST['brand_id']     ?? 0) ?: null;
    $category_id  = (int)($_POST['category_id']  ?? 0) ?: null;
    $model_id     = (int)($_POST['model_id']     ?? 0) ?: null;
    $sku_id       = (int)($_POST['sku_id']       ?? 0) ?: null;
    $brand_name   = sanitize($_POST['brand_name']  ?? '');
    $cat_name     = sanitize($_POST['category_name'] ?? '');
    $model_name   = sanitize($_POST['model_name']  ?? '');
    $sku_code     = sanitize($_POST['sku_code']    ?? '');
    $barcode      = sanitize($_POST['barcode']     ?? '');
    $serial_no    = sanitize($_POST['serial_no']   ?? '');

    // Warranty
    $warranty_type    = sanitize($_POST['warranty_type']     ?? 'out_warranty');
    $warranty_exp     = sanitize($_POST['warranty_exp_date'] ?? '');
    $warranty_card    = sanitize($_POST['warranty_card_no']  ?? '');
    $warranty_note    = sanitize($_POST['warranty_note']     ?? '');

    // Symptom
    $symptom      = sanitize($_POST['symptom']        ?? '');
    $accessories  = sanitize($_POST['accessories']    ?? '');
    $item_cond    = sanitize($_POST['item_condition'] ?? '');
    $cust_note    = sanitize($_POST['customer_note']  ?? '');
    $promised_date = sanitize($_POST['promised_date'] ?? '');

    // Validate
    if (!$cust_name)  $errors[] = 'กรุณากรอกชื่อลูกค้า';
    if (!$cust_phone) $errors[] = 'กรุณากรอกเบอร์โทร';
    if (!$brand_name && !$brand_id) $errors[] = 'กรุณาเลือกหรือกรอกแบรนด์';
    if (!$model_name && !$model_id) $errors[] = 'กรุณาเลือกหรือกรอกรุ่นสินค้า';
    if (!$symptom)    $errors[] = 'กรุณากรอกอาการเสีย';

    // Auto-fill brand/model names from IDs
    if ($brand_id && !$brand_name) {
        $r = $db->prepare("SELECT brand_name FROM product_brands WHERE id=?");
        $r->execute([$brand_id]); $brand_name = $r->fetchColumn();
    }
    if ($category_id && !$cat_name) {
        $r = $db->prepare("SELECT category_name FROM product_categories WHERE id=?");
        $r->execute([$category_id]); $cat_name = $r->fetchColumn();
    }
    if ($model_id && !$model_name) {
        $r = $db->prepare("SELECT model_name FROM product_models WHERE id=?");
        $r->execute([$model_id]); $model_name = $r->fetchColumn();
    }
    if ($sku_id && !$sku_code) {
        $r = $db->prepare("SELECT sku_code, barcode FROM product_skus WHERE id=?");
        $r->execute([$sku_id]); $sk = $r->fetch();
        if ($sk) { $sku_code = $sk['sku_code']; $barcode = $sk['barcode']; }
    }

    if (empty($errors)) {
        // Save/update customer
        $customer_id = null;
        if ($cust_phone) {
            $existCust = findCustomerByPhone($cust_phone);
            if ($existCust) {
                $customer_id = $existCust['id'];
            } else {
                $parts = explode(' ', $cust_name, 2);
                $fname = $parts[0]; $lname = $parts[1] ?? '';
                $db->prepare("INSERT INTO customers (first_name,last_name,phone,email,address,source,member_card) VALUES (?,?,?,?,?,?,?)")
                   ->execute([$fname,$lname,$cust_phone,$cust_email,$cust_addr,$source,$member_card]);
                $customer_id = $db->lastInsertId();
            }
        }

        $jobNo = generateJobNo();
        $db->prepare("INSERT INTO repair_jobs
            (job_no, customer_id, customer_name, customer_phone, customer_email, customer_address,
             source, purchase_store, purchase_date,
             brand_id, category_id, model_id, sku_id,
             brand_name, category_name, model_name, sku_code, barcode, serial_no,
             warranty_type, warranty_exp_date, warranty_card_no, warranty_note,
             symptom, accessories, item_condition, customer_note,
             status, received_date, promised_date,
             branch_id, cs_id, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?,?)")
        ->execute([
            $jobNo, $customer_id, $cust_name, $cust_phone, $cust_email, $cust_addr,
            $source, $purchase_store, $purchase_date ?: null,
            $brand_id, $category_id, $model_id, $sku_id,
            $brand_name, $cat_name, $model_name, $sku_code, $barcode, $serial_no,
            $warranty_type, $warranty_exp ?: null, $warranty_card, $warranty_note,
            $symptom, $accessories, $item_cond, $cust_note,
            'received', $promised_date ?: null,
            $_SESSION['branch_id'], $_SESSION['user_id'], $_SESSION['user_id']
        ]);
        $newId = $db->lastInsertId();

        // Log
        $db->prepare("INSERT INTO repair_logs (job_id,old_status,new_status,note,created_by) VALUES (?,?,?,?,?)")
           ->execute([$newId, null, 'received', 'รับงานซ่อมใหม่', $_SESSION['user_id']]);
        logActivity('CREATE_JOB', 'cs', $newId, "Job No: $jobNo");

        flash('success', "รับงานซ่อม $jobNo สำเร็จ!");
        header('Location: '.APP_URL.'/modules/cs/view.php?id='.$newId.'&print=1');
        exit;
    }
}

$brands     = getBrands();
$categories = getCategories();
$models     = getModels();
include __DIR__ . '/../../includes/header.php';
?>

<!-- Breadcrumb -->
<nav class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="<?= APP_URL ?>/dashboard.php" class="hover:text-tw-brand"><i class="fas fa-home"></i></a>
    <i class="fas fa-chevron-right text-xs"></i>
    <a href="<?= APP_URL ?>/modules/cs/index.php" class="hover:text-tw-brand">งานซ่อม</a>
    <i class="fas fa-chevron-right text-xs"></i>
    <span class="text-gray-800 font-medium">รับงานซ่อมใหม่</span>
</nav>

<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-5">
    <div class="flex items-center gap-2 text-red-700 font-semibold mb-2">
        <i class="fas fa-exclamation-circle"></i> พบข้อผิดพลาด <?= count($errors) ?> รายการ
    </div>
    <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" id="job-form" class="space-y-5">
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

<!-- LEFT: Main form (2 cols) -->
<div class="xl:col-span-2 space-y-5">

    <!-- 1. Customer Info -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 bg-tw-brand flex items-center gap-2">
            <i class="fas fa-user text-white"></i>
            <h3 class="font-semibold text-white">ข้อมูลลูกค้า</h3>
        </div>
        <div class="p-5">
            <!-- Phone lookup -->
            <div class="mb-4 p-3 bg-gray-100 rounded-xl border border-gray-100">
                <label class="block text-xs font-semibold text-tw-brand-hover mb-1.5">
                    <i class="fas fa-search mr-1"></i>ค้นหาลูกค้าจากเบอร์โทร
                </label>
                <div class="flex gap-2">
                    <input type="tel" id="lookup-phone" placeholder="0xx-xxx-xxxx"
                        class="flex-1 border border-tw-brand/20 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                    <button type="button" onclick="lookupCustomer()"
                        class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-tw-brand-hover flex items-center gap-1">
                        <i class="fas fa-search text-xs"></i> ค้นหา
                    </button>
                </div>
                <div id="lookup-result" class="hidden mt-2 p-2.5 bg-white border border-tw-brand/20 rounded-lg text-sm"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        ชื่อ-นามสกุลลูกค้า <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="customer_name" id="f-cust-name"
                        value="<?= e($_POST['customer_name'] ?? '') ?>" required
                        placeholder="เช่น คุณสมชาย ใจดี"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        เบอร์โทรศัพท์ <span class="text-red-500">*</span>
                    </label>
                    <input type="tel" name="customer_phone" id="f-cust-phone"
                        value="<?= e($_POST['customer_phone'] ?? '') ?>" required
                        placeholder="0xx-xxx-xxxx"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล</label>
                    <input type="email" name="customer_email" id="f-cust-email"
                        value="<?= e($_POST['customer_email'] ?? '') ?>"
                        placeholder="email@example.com"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-store text-orange-500 mr-1"></i>แหล่งที่มา
                    </label>
                    <select name="source" id="f-source" onchange="toggleStore()"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <?php foreach (SOURCES as $s): ?>
                        <option value="<?= $s ?>" <?= (($_POST['source']??'Walk-in')===$s)?'selected':'' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="store-wrap">
                    <label class="block text-sm font-medium text-gray-700 mb-1">สาขาที่ซื้อ</label>
                    <input type="text" name="purchase_store" id="f-store"
                        value="<?= e($_POST['purchase_store'] ?? '') ?>"
                        placeholder="เช่น ไทวัสดุ สาขาลาดกระบัง"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่ซื้อ</label>
                    <input type="date" name="purchase_date" id="f-pdate"
                        value="<?= e($_POST['purchase_date'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">บัตรสมาชิก / หมายเลขใบเสร็จ</label>
                    <input type="text" name="member_card" id="f-member"
                        value="<?= e($_POST['member_card'] ?? '') ?>"
                        placeholder="เช่น TW-1234567"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Product Info -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 bg-tw-brand flex items-center gap-2">
            <i class="fas fa-tv text-white"></i>
            <h3 class="font-semibold text-white">ข้อมูลสินค้า</h3>
        </div>
        <div class="p-5">
            <!-- Barcode search -->
            <div class="mb-4 p-3 bg-gray-100 rounded-xl border border-gray-100">
                <label class="block text-xs font-semibold text-tw-brand-hover mb-1.5">
                    <i class="fas fa-barcode mr-1"></i>สแกน Barcode / ค้นหา SKU
                </label>
                <div class="flex gap-2">
                    <input type="text" id="barcode-search" placeholder="สแกน barcode หรือกรอก SKU..."
                        class="flex-1 border border-tw-brand/20 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
                    <button type="button" onclick="searchBarcode()"
                        class="bg-tw-brand text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-tw-brand-hover flex items-center gap-1">
                        <i class="fas fa-barcode text-xs"></i> ค้นหา
                    </button>
                </div>
                <div id="barcode-result" class="hidden mt-2 p-2.5 bg-white border border-tw-brand/20 rounded-lg text-sm"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Brand -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        แบรนด์ <span class="text-red-500">*</span>
                    </label>
                    <select name="brand_id" id="f-brand" onchange="loadModels()"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือกแบรนด์ --</option>
                        <?php foreach ($brands as $b): ?>
                        <option value="<?= $b['id'] ?>"
                            <?= ($_POST['brand_id']??'')==$b['id']?'selected':'' ?>>
                            <?= e($b['brand_name']) ?>
                        </option>
                        <?php endforeach; ?>
                        <option value="0">อื่นๆ (กรอกเอง)</option>
                    </select>
                    <input type="text" name="brand_name" id="f-brand-text"
                        value="<?= e($_POST['brand_name'] ?? '') ?>"
                        placeholder="กรอกชื่อแบรนด์..."
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm mt-1.5 focus:outline-none focus:ring-2 focus:ring-tw-brand hidden">
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทสินค้า</label>
                    <select name="category_id" id="f-category" onchange="loadModels()"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือกประเภท --</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($_POST['category_id']??'')==$c['id']?'selected':'' ?>>
                            <?= e($c['category_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="category_name" id="f-cat-name" value="<?= e($_POST['category_name'] ?? '') ?>">
                </div>

                <!-- Model -->
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        รุ่นสินค้า (Model) <span class="text-red-500">*</span>
                    </label>
                    <select name="model_id" id="f-model" onchange="loadSkus()"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือกแบรนด์ก่อน หรือกรอกเอง --</option>
                        <?php foreach ($models as $m): ?>
                        <option value="<?= $m['id'] ?>" data-warranty="<?= $m['warranty_months'] ?>"
                            <?= ($_POST['model_id']??'')==$m['id']?'selected':'' ?>>
                            <?= e($m['brand_name'].' - '.$m['model_name']) ?>
                        </option>
                        <?php endforeach; ?>
                        <option value="0">อื่นๆ (กรอกเอง)</option>
                    </select>
                    <input type="text" name="model_name" id="f-model-text"
                        value="<?= e($_POST['model_name'] ?? '') ?>"
                        placeholder="กรอกชื่อรุ่น..."
                        class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm mt-1.5 focus:outline-none focus:ring-2 focus:ring-tw-brand hidden">
                </div>

                <!-- SKU -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">SKU</label>
                    <select name="sku_id" id="f-sku" onchange="fillSkuInfo()"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                        <option value="">-- เลือก SKU (ถ้ามี) --</option>
                    </select>
                    <input type="hidden" name="sku_code" id="f-sku-code" value="<?= e($_POST['sku_code'] ?? '') ?>">
                </div>

                <!-- Barcode -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Barcode</label>
                    <input type="text" name="barcode" id="f-barcode"
                        value="<?= e($_POST['barcode'] ?? '') ?>"
                        placeholder="Barcode สินค้า"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
                </div>

                <!-- Serial No -->
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-fingerprint text-gray-400 mr-1"></i>Serial Number (S/N)
                    </label>
                    <input type="text" name="serial_no"
                        value="<?= e($_POST['serial_no'] ?? '') ?>"
                        placeholder="หมายเลข Serial ของเครื่อง"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand font-mono">
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Warranty -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 bg-green-600 flex items-center gap-2">
            <i class="fas fa-shield-alt text-white"></i>
            <h3 class="font-semibold text-white">ข้อมูลประกัน</h3>
        </div>
        <div class="p-5">
            <!-- Warranty type buttons -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">ประเภทประกัน <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-3 gap-3">
                    <?php
                    $wtypes = [
                        'in_warranty'  => ['ในประกัน',     'fa-shield-alt',  'bg-green-600 text-white border-green-600',   'border-green-200 text-green-700 bg-green-50'],
                        'out_warranty' => ['นอกประกัน',    'fa-shield',      'bg-red-600 text-white border-red-600',        'border-red-200 text-red-700 bg-red-50'],
                        'extended'     => ['ประกันเพิ่มเติม','fa-shield-check','bg-tw-brand text-white border-tw-brand-hover',     'border-amber-200 text-amber-900 bg-amber-50'],
                    ];
                    $selectedW = $_POST['warranty_type'] ?? 'out_warranty';
                    foreach ($wtypes as $wk => [$wl, $wi, $activeClass, $inactiveClass]):
                    ?>
                    <label class="warranty-btn cursor-pointer">
                        <input type="radio" name="warranty_type" value="<?= $wk ?>"
                            <?= $selectedW===$wk?'checked':'' ?>
                            class="hidden" onchange="toggleWarrantyFields()">
                        <div class="w-btn border-2 rounded-xl p-3 text-center transition-all
                            <?= $selectedW===$wk ? $activeClass : $inactiveClass ?>">
                            <i class="fas <?= $wi ?> text-xl mb-1 block"></i>
                            <span class="text-xs font-semibold"><?= $wl ?></span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="warranty-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันหมดประกัน</label>
                    <input type="date" name="warranty_exp_date" id="f-warranty-exp"
                        value="<?= e($_POST['warranty_exp_date'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">เลขบัตรประกัน / เลขที่ใบเสร็จ</label>
                    <input type="text" name="warranty_card_no"
                        value="<?= e($_POST['warranty_card_no'] ?? '') ?>"
                        placeholder="หมายเลขบัตรประกัน"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุประกัน</label>
                    <input type="text" name="warranty_note"
                        value="<?= e($_POST['warranty_note'] ?? '') ?>"
                        placeholder="เช่น ประกันหน้าจอ, ประกันเพิ่มจาก ไทวัสดุ"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Symptom / Condition -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 bg-orange-500 flex items-center gap-2">
            <i class="fas fa-exclamation-triangle text-white"></i>
            <h3 class="font-semibold text-white">อาการเสีย / สภาพสินค้า</h3>
        </div>
        <div class="p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    อาการเสียที่ลูกค้าแจ้ง <span class="text-red-500">*</span>
                </label>
                <textarea name="symptom" rows="3" required
                    placeholder="อธิบายอาการที่ลูกค้าแจ้ง เช่น หน้าจอดับ ไม่มีภาพ, แอร์ไม่เย็น น้ำหยด..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"><?= e($_POST['symptom'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">อุปกรณ์ที่ลูกค้านำมา (Accessories)</label>
                <input type="text" name="accessories"
                    value="<?= e($_POST['accessories'] ?? '') ?>"
                    placeholder="เช่น รีโมท, สายชาร์จ, กล่อง, คู่มือ"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">สภาพสินค้าตอนรับ</label>
                <input type="text" name="item_condition"
                    value="<?= e($_POST['item_condition'] ?? '') ?>"
                    placeholder="เช่น ปกติ ไม่มีรอยขีดข่วน / มีรอยบุบด้านล่าง"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุจากลูกค้า</label>
                <textarea name="customer_note" rows="2"
                    placeholder="หมายเหตุพิเศษจากลูกค้า..."
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand resize-none"><?= e($_POST['customer_note'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

</div><!-- end left -->

<!-- RIGHT: Summary sidebar -->
<div class="space-y-5">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-calendar-check text-tw-brand"></i> การนัดหมาย
        </h3>
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">วันนัดรับสินค้าคืน</label>
                <input type="date" name="promised_date"
                    value="<?= e($_POST['promised_date'] ?? '') ?>"
                    min="<?= date('Y-m-d') ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-tw-brand">
            </div>
        </div>
    </div>

    <!-- Summary card -->
    <div class="bg-gradient-to-br from-tw-brand to-tw-brand-hover rounded-2xl p-5 text-white ring-1 ring-tw-brand/20">
        <h3 class="font-semibold mb-3 flex items-center gap-2">
            <i class="fas fa-clipboard-list"></i> สรุปข้อมูล
        </h3>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between">
                <span class="text-white/70">สาขา</span>
                <span class="font-medium"><?= e($_SESSION['branch_id'] ? getBranches()[0]['branch_name'] ?? 'ไม่ระบุ' : 'ไม่ระบุ') ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-white/70">CS เจ้าหน้าที่</span>
                <span class="font-medium"><?= e($_SESSION['full_name']) ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-white/70">วันที่รับ</span>
                <span class="font-medium"><?= date('d/m/Y H:i') ?></span>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="space-y-2">
        <button type="submit"
            class="w-full bg-tw-brand hover:bg-tw-brand-hover text-white py-3 rounded-xl font-semibold flex items-center justify-center gap-2 transition-all shadow-sm">
            <i class="fas fa-save"></i> บันทึกรับงานซ่อม
        </button>
        <a href="<?= APP_URL ?>/modules/cs/index.php"
            class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-xl font-medium flex items-center justify-center gap-2 transition-all text-center">
            <i class="fas fa-times"></i> ยกเลิก
        </a>
    </div>
</div>

</div><!-- end grid -->
</form>

<!-- Warranty info hint -->
<div class="hidden" id="warranty-out-hint">
    <div class="mt-2 p-2 bg-red-50 rounded-lg border border-red-100 text-xs text-red-600">
        <i class="fas fa-info-circle mr-1"></i>
        นอกประกัน — ลูกค้าต้องชำระค่าซ่อม กรุณาแจ้งราคาประเมินก่อนดำเนินการ
    </div>
</div>

<!-- Data for JS -->
<script>
const BRANDS = <?= json_encode(array_column($brands, null, 'id')) ?>;
const ALL_MODELS = <?= json_encode($models) ?>;
const CATEGORIES = <?= json_encode(array_column($categories, null, 'id')) ?>;

// Lookup customer by phone
async function lookupCustomer() {
    const phone = document.getElementById('lookup-phone').value.trim();
    if (!phone) return;
    const res = document.getElementById('lookup-result');
    res.classList.remove('hidden');
    res.innerHTML = '<i class="fas fa-spinner fa-spin text-tw-brand mr-2"></i>ค้นหา...';
    try {
        const r = await fetch('<?= APP_URL ?>/api/customers.php?phone=' + encodeURIComponent(phone));
        const d = await r.json();
        if (d.found) {
            res.innerHTML = `<div class="flex items-center justify-between">
                <div><strong>${d.name}</strong> | ${d.phone} ${d.source?'| '+d.source:''}</div>
                <button type="button" onclick="fillCustomer(${JSON.stringify(d)})"
                    class="bg-tw-brand text-white px-3 py-1 rounded-lg text-xs">ใช้ข้อมูลนี้</button>
            </div>`;
        } else {
            res.innerHTML = '<span class="text-gray-500"><i class="fas fa-user-plus mr-1"></i>ไม่พบลูกค้า — จะสร้างใหม่อัตโนมัติ</span>';
            document.getElementById('f-cust-phone').value = phone;
        }
    } catch(e) {
        res.innerHTML = '<span class="text-red-500">เกิดข้อผิดพลาด</span>';
    }
}
function fillCustomer(d) {
    document.getElementById('f-cust-name').value  = d.name;
    document.getElementById('f-cust-phone').value = d.phone;
    document.getElementById('f-cust-email').value = d.email || '';
    if (d.source) document.getElementById('f-source').value = d.source;
    if (d.member_card) document.getElementById('f-member').value = d.member_card;
}

// Load models by brand/category
async function loadModels() {
    const brandId = document.getElementById('f-brand').value;
    const catId   = document.getElementById('f-category').value;
    const catSel  = document.getElementById('f-category');
    const catName = catSel.options[catSel.selectedIndex]?.text || '';
    document.getElementById('f-cat-name').value = catName !== '-- เลือกประเภท --' ? catName : '';

    // Show/hide brand text input
    const brandText = document.getElementById('f-brand-text');
    if (brandId == '0') { brandText.classList.remove('hidden'); }
    else { brandText.classList.add('hidden'); brandText.value = ''; }

    const modelSel = document.getElementById('f-model');
    const filtered = ALL_MODELS.filter(m =>
        (!brandId || brandId == '0' || m.brand_id == brandId) &&
        (!catId   || m.category_id == catId)
    );
    modelSel.innerHTML = '<option value="">-- เลือกรุ่น --</option>';
    filtered.forEach(m => {
        const o = document.createElement('option');
        o.value = m.id; o.textContent = m.brand_name+' - '+m.model_name;
        o.dataset.warranty = m.warranty_months;
        modelSel.appendChild(o);
    });
    modelSel.innerHTML += '<option value="0">อื่นๆ (กรอกเอง)</option>';
    loadSkus();
}

// Load SKUs by model
async function loadSkus() {
    const modelId = document.getElementById('f-model').value;
    const modelSel = document.getElementById('f-model');
    const modelText = document.getElementById('f-model-text');
    if (modelId == '0') { modelText.classList.remove('hidden'); }
    else { modelText.classList.add('hidden'); modelText.value = ''; }

    const skuSel = document.getElementById('f-sku');
    skuSel.innerHTML = '<option value="">-- เลือก SKU (ถ้ามี) --</option>';
    if (!modelId || modelId == '0') return;
    try {
        const r = await fetch('<?= APP_URL ?>/api/products.php?model_id=' + modelId);
        const d = await r.json();
        d.forEach(s => {
            const o = document.createElement('option');
            o.value = s.id;
            o.textContent = s.sku_code + (s.barcode?' | '+s.barcode:'') + (s.color?' | '+s.color:'');
            o.dataset.sku = s.sku_code;
            o.dataset.barcode = s.barcode || '';
            skuSel.appendChild(o);
        });
        // Auto-fill warranty exp from model warranty_months
        const selOpt = modelSel.options[modelSel.selectedIndex];
        if (selOpt && selOpt.dataset.warranty) {
            const months = parseInt(selOpt.dataset.warranty);
            const pd = document.getElementById('f-pdate').value;
            if (pd && months) {
                const exp = new Date(pd);
                exp.setMonth(exp.getMonth() + months);
                document.getElementById('f-warranty-exp').value = exp.toISOString().split('T')[0];
            }
        }
    } catch(e) {}
}

function fillSkuInfo() {
    const skuSel = document.getElementById('f-sku');
    const opt = skuSel.options[skuSel.selectedIndex];
    if (opt && opt.dataset.sku) {
        document.getElementById('f-sku-code').value = opt.dataset.sku;
        document.getElementById('f-barcode').value  = opt.dataset.barcode || '';
    }
}

// Search by barcode
async function searchBarcode() {
    const bc = document.getElementById('barcode-search').value.trim();
    if (!bc) return;
    const res = document.getElementById('barcode-result');
    res.classList.remove('hidden');
    res.innerHTML = '<i class="fas fa-spinner fa-spin text-tw-brand mr-2"></i>ค้นหา...';
    try {
        const r = await fetch('<?= APP_URL ?>/api/products.php?barcode=' + encodeURIComponent(bc));
        const d = await r.json();
        if (d && d.length > 0) {
            const s = d[0];
            res.innerHTML = `<div class="flex items-center justify-between">
                <div><strong>${s.brand_name} ${s.model_name}</strong><br>
                <span class="text-gray-500">SKU: ${s.sku_code} | Barcode: ${s.barcode}</span></div>
                <button type="button" onclick="applyProduct(${JSON.stringify(s)})"
                    class="bg-tw-brand text-white px-3 py-1 rounded-lg text-xs ml-2 flex-shrink-0">ใช้</button>
            </div>`;
        } else {
            res.innerHTML = '<span class="text-gray-500">ไม่พบสินค้า</span>';
        }
    } catch(e) { res.innerHTML = '<span class="text-red-500">เกิดข้อผิดพลาด</span>'; }
}

function applyProduct(s) {
    // Set brand
    document.getElementById('f-brand').value    = s.brand_id;
    document.getElementById('f-category').value = s.category_id;
    document.getElementById('f-sku-code').value = s.sku_code;
    document.getElementById('f-barcode').value  = s.barcode;
    loadModels().then(() => {
        document.getElementById('f-model').value = s.model_id;
        loadSkus().then(() => {
            document.getElementById('f-sku').value = s.id;
        });
    });
}

// Warranty type toggle
function toggleWarrantyFields() {
    document.querySelectorAll('.warranty-btn').forEach(lb => {
        const inp = lb.querySelector('input');
        const div = lb.querySelector('.w-btn');
        const wk  = inp.value;
        const classes = {
            in_warranty:  ['bg-green-600','text-white','border-green-600'],
            out_warranty: ['bg-red-600','text-white','border-red-600'],
            extended:     ['bg-tw-brand','text-white','border-tw-brand-hover'],
        };
        const inactiveMap = {
            in_warranty:  ['border-green-200','text-green-700','bg-green-50'],
            out_warranty: ['border-red-200','text-red-700','bg-red-50'],
            extended:     ['border-tw-brand/20','text-tw-brand-hover','bg-gray-100'],
        };
        const allCls = Object.values({...classes,...inactiveMap}).flat();
        div.classList.remove(...allCls);
        if (inp.checked) div.classList.add(...classes[wk]);
        else div.classList.add(...inactiveMap[wk]);
    });
}

// Toggle store field
function toggleStore() {
    const src = document.getElementById('f-source').value;
    const show = ['ไทวัสดุ','HomePro'].includes(src);
    document.getElementById('store-wrap').style.display = show ? '' : 'none';
}
toggleStore();

// Auto-fill warranty exp when purchase date changes
document.getElementById('f-pdate')?.addEventListener('change', function() {
    loadSkus(); // recalc if model selected
});

// Barcode input: scan on enter
document.getElementById('barcode-search')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); searchBarcode(); }
});
document.getElementById('lookup-phone')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); lookupCustomer(); }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
