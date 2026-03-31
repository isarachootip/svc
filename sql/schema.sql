-- ============================================================
-- SVC Repair Service Management System
-- ระบบรับสินค้าเข้าซ่อม
-- Version 2.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS svc_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE svc_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS repair_parts;
DROP TABLE IF EXISTS repair_jobs;
DROP TABLE IF EXISTS product_skus;
DROP TABLE IF EXISTS product_models;
DROP TABLE IF EXISTS product_brands;
DROP TABLE IF EXISTS product_categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS branches;
DROP TABLE IF EXISTS repair_statuses;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- สาขา / ศูนย์บริการ
-- ============================================================
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_code VARCHAR(20) NOT NULL UNIQUE,
    branch_name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ผู้ใช้งาน
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('CS','CS02','GR','GR02','DC','ADMIN') NOT NULL,
    branch_id INT,
    email VARCHAR(100),
    phone VARCHAR(20),
    status ENUM('active','inactive') DEFAULT 'active',
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

-- ============================================================
-- แบรนด์สินค้า (Brand)
-- ============================================================
CREATE TABLE product_brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand_code VARCHAR(20) NOT NULL UNIQUE,
    brand_name VARCHAR(100) NOT NULL,
    logo_url VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ประเภทสินค้า (Category)
-- ============================================================
CREATE TABLE product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_code VARCHAR(20) NOT NULL UNIQUE,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- รุ่นสินค้า (Model)
-- ============================================================
CREATE TABLE product_models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand_id INT NOT NULL,
    category_id INT NOT NULL,
    model_code VARCHAR(50) NOT NULL,
    model_name VARCHAR(150) NOT NULL,
    description TEXT,
    warranty_months INT DEFAULT 12,   -- ระยะเวลาประกัน (เดือน)
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES product_brands(id),
    FOREIGN KEY (category_id) REFERENCES product_categories(id),
    UNIQUE KEY uk_model (brand_id, model_code)
) ENGINE=InnoDB;

-- ============================================================
-- SKU / Barcode สินค้า
-- ============================================================
CREATE TABLE product_skus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    model_id INT NOT NULL,
    sku_code VARCHAR(50) NOT NULL UNIQUE,
    barcode VARCHAR(50) UNIQUE,
    color VARCHAR(50),
    size_spec VARCHAR(50),      -- ขนาด/สเปค เช่น 50", 128GB
    description TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (model_id) REFERENCES product_models(id)
) ENGINE=InnoDB;

-- ============================================================
-- ลูกค้า
-- ============================================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_code VARCHAR(30) UNIQUE,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    phone2 VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    id_card VARCHAR(20),                     -- เลขบัตรประชาชน (optional)
    member_card VARCHAR(30),                 -- รหัสบัตรสมาชิก ไทวัสดุ หรืออื่นๆ
    source ENUM('ไทวัสดุ','HomePro','Online','Walk-in','Other') DEFAULT 'Walk-in',
    note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ใบรับงานซ่อม (Repair Job)  — หัวใจของระบบ
-- ============================================================
CREATE TABLE repair_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_no VARCHAR(30) NOT NULL UNIQUE,      -- เลขที่ใบรับซ่อม เช่น SVC-20260331-0001

    -- ข้อมูลลูกค้า
    customer_id INT,
    customer_name VARCHAR(100) NOT NULL,     -- ชื่อเพื่อใช้แสดง
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(100),
    customer_address TEXT,

    -- แหล่งที่มาของลูกค้า
    source ENUM('ไทวัสดุ','HomePro','Online','Walk-in','Other') DEFAULT 'Walk-in',
    purchase_store VARCHAR(100),             -- ร้านที่ซื้อ (กรณี ไทวัสดุ ระบุสาขา)
    purchase_date DATE,                      -- วันที่ซื้อ

    -- ข้อมูลสินค้า
    brand_id INT,
    category_id INT,
    model_id INT,
    sku_id INT,
    brand_name VARCHAR(100),               -- เก็บไว้ในกรณีเพิ่มเองไม่มีใน master
    category_name VARCHAR(100),
    model_name VARCHAR(150),
    sku_code VARCHAR(50),
    barcode VARCHAR(50),
    serial_no VARCHAR(100),                  -- Serial Number ของเครื่อง

    -- ประกัน
    warranty_type ENUM('in_warranty','out_warranty','extended') NOT NULL DEFAULT 'out_warranty',
    -- in_warranty = ในประกัน, out_warranty = นอกประกัน, extended = ประกันเพิ่ม
    warranty_exp_date DATE,                  -- วันหมดประกัน
    warranty_card_no VARCHAR(50),            -- เลขบัตรประกัน
    warranty_note TEXT,                      -- หมายเหตุประกัน

    -- อาการเสีย / ปัญหา
    symptom TEXT NOT NULL,                   -- อาการที่ลูกค้าแจ้ง
    customer_note TEXT,                      -- หมายเหตุจากลูกค้า
    accessories TEXT,                        -- อุปกรณ์ที่รับมาพร้อมสินค้า เช่น สายชาร์จ, รีโมท
    item_condition TEXT,                     -- สภาพสินค้าตอนรับ

    -- สถานะและ workflow
    status ENUM(
        'draft',          -- ร่าง (CS กำลังกรอก)
        'received',       -- รับงานแล้ว (รอส่งเข้าศูนย์)
        'sent_to_center', -- ส่งเข้าศูนย์ซ่อมแล้ว (GR รับ)
        'in_repair',      -- กำลังซ่อม
        'waiting_parts',  -- รอชิ้นส่วน
        'repaired',       -- ซ่อมเสร็จแล้ว
        'qc_pass',        -- ผ่าน QC
        'qc_fail',        -- ไม่ผ่าน QC (ซ่อมใหม่)
        'ready_return',   -- พร้อมส่งคืนลูกค้า
        'returned',       -- ส่งคืนลูกค้าแล้ว
        'cannot_repair',  -- ซ่อมไม่ได้
        'cancelled'       -- ยกเลิก
    ) DEFAULT 'draft',

    -- ราคา / ค่าซ่อม
    estimate_cost DECIMAL(10,2) DEFAULT 0,   -- ราคาประเมิน
    actual_cost DECIMAL(10,2) DEFAULT 0,     -- ราคาจริง
    parts_cost DECIMAL(10,2) DEFAULT 0,      -- ค่าอะไหล่
    labor_cost DECIMAL(10,2) DEFAULT 0,      -- ค่าแรง
    discount DECIMAL(10,2) DEFAULT 0,        -- ส่วนลด
    total_cost DECIMAL(10,2) DEFAULT 0,      -- ยอดรวม
    payment_status ENUM('unpaid','paid','waived') DEFAULT 'unpaid',
    -- waived = ยกเว้น (กรณีในประกัน)

    -- วันที่สำคัญ
    received_date DATETIME,                  -- วันที่รับงาน
    promised_date DATE,                      -- วันที่นัดรับสินค้าคืน
    sent_date DATETIME,                      -- วันที่ส่งเข้าศูนย์
    repair_start_date DATETIME,              -- วันที่เริ่มซ่อม
    repair_end_date DATETIME,                -- วันที่ซ่อมเสร็จ
    return_date DATETIME,                    -- วันที่ส่งคืนลูกค้า

    -- เจ้าหน้าที่
    cs_id INT,                               -- CS ผู้รับงาน
    technician_id INT,                       -- ช่างซ่อม
    gr_id INT,                               -- GR ผู้รับสินค้าเข้าศูนย์

    -- สาขา
    branch_id INT,

    -- หมายเหตุ
    repair_note TEXT,                        -- บันทึกการซ่อม
    return_note TEXT,                        -- หมายเหตุตอนคืน

    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (brand_id) REFERENCES product_brands(id),
    FOREIGN KEY (category_id) REFERENCES product_categories(id),
    FOREIGN KEY (model_id) REFERENCES product_models(id),
    FOREIGN KEY (sku_id) REFERENCES product_skus(id),
    FOREIGN KEY (cs_id) REFERENCES users(id),
    FOREIGN KEY (technician_id) REFERENCES users(id),
    FOREIGN KEY (gr_id) REFERENCES users(id),
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- อะไหล่ที่ใช้ซ่อม (Parts used)
-- ============================================================
CREATE TABLE repair_parts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    part_name VARCHAR(150) NOT NULL,
    part_code VARCHAR(50),
    quantity DECIMAL(10,2) DEFAULT 1,
    unit_price DECIMAL(10,2) DEFAULT 0,
    total_price DECIMAL(10,2) DEFAULT 0,
    note TEXT,
    created_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES repair_jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- บันทึก / Timeline ของงานซ่อม
-- ============================================================
CREATE TABLE repair_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    old_status VARCHAR(30),
    new_status VARCHAR(30),
    note TEXT,
    created_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES repair_jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- Activity Log
-- ============================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50),
    record_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Branches
INSERT INTO branches (branch_code, branch_name, address, phone) VALUES
('HQ',    'ศูนย์บริการหลัก (สำนักงานใหญ่)', '123 ถนนสุขุมวิท กรุงเทพฯ 10110', '02-000-0001'),
('BKK01', 'ศูนย์บริการ กรุงเทพ 01',           '456 ถนนพระราม 9 กรุงเทพฯ',       '02-000-0002'),
('CNX01', 'ศูนย์บริการ เชียงใหม่',             '789 ถนนนิมมาน เชียงใหม่',         '053-000-001'),
('KKN01', 'ศูนย์บริการ ขอนแก่น',               '321 ถนนมิตรภาพ ขอนแก่น',          '043-000-001');

-- Brands
INSERT INTO product_brands (brand_code, brand_name) VALUES
('SAMSUNG',  'Samsung'),
('LG',       'LG'),
('PANASONIC','Panasonic'),
('DAIKIN',   'Daikin'),
('MITSU',    'Mitsubishi Electric'),
('SHARP',    'Sharp'),
('SONY',     'Sony'),
('TOSHIBA',  'Toshiba'),
('PHILIPS',  'Philips'),
('OTHER',    'อื่นๆ');

-- Categories
INSERT INTO product_categories (category_code, category_name) VALUES
('TV',    'โทรทัศน์'),
('AC',    'เครื่องปรับอากาศ'),
('REF',   'ตู้เย็น'),
('WASH',  'เครื่องซักผ้า'),
('MICRO', 'ไมโครเวฟ'),
('AUDIO', 'เครื่องเสียง'),
('SMALL', 'เครื่องใช้ไฟฟ้าขนาดเล็ก'),
('OTHER', 'อื่นๆ');

-- Models (ตัวอย่าง)
INSERT INTO product_models (brand_id, category_id, model_code, model_name, warranty_months) VALUES
(1, 1, 'UA55TU7000K',  'Samsung Smart TV 55" TU7000',  12),
(1, 1, 'QN65Q80BAKXXT','Samsung QLED 65" Q80B',         24),
(2, 1, 'OLED55C2PSA',  'LG OLED 55" C2',                24),
(1, 2, 'AR18TXHQAWKNST','Samsung WindFree 18000BTU',     12),
(4, 2, 'FTKJ18XV2S',   'Daikin Inverter 18000BTU',       12),
(3, 2, 'CS-PU18VKT',   'Panasonic Inverter 18000BTU',    12),
(1, 3, 'RT62K7110BS',  'Samsung ตู้เย็น 2 ประตู 620L',  12),
(2, 3, 'GN-B602SQCL',  'LG ตู้เย็น 2 ประตู 600L',      12),
(1, 4, 'WW10TP44DSX',  'Samsung เครื่องซักผ้า 10KG',    12),
(2, 4, 'FV1450S5W',    'LG เครื่องซักผ้า 14.5KG',      12);

-- SKUs
INSERT INTO product_skus (model_id, sku_code, barcode, color) VALUES
(1,  'UA55TU7000K-BK',   '8801643699697', 'Black'),
(2,  'QN65Q80BAKXXT-BK', '8801643867652', 'Black'),
(3,  'OLED55C2PSA-BK',   '8806091562449', 'Black'),
(4,  'AR18TXHQ-SET',     '8801643867539', 'White'),
(5,  'FTKJ18XV2S-SET',   '4516548012856', 'White'),
(7,  'RT62K7110BS-SL',   '8801643596095', 'Silver'),
(9,  'WW10TP44DSX-WH',   '8801643825516', 'White'),
(10, 'FV1450S5W-WH',     '8806091582171', 'White');

-- Customers (ตัวอย่าง)
INSERT INTO customers (customer_code, first_name, last_name, phone, source, member_card) VALUES
('C000001', 'สมชาย', 'ใจดี',    '081-111-1111', 'ไทวัสดุ', 'TW-1234567'),
('C000002', 'สมหญิง', 'รักดี',   '082-222-2222', 'Walk-in',  NULL),
('C000003', 'สมศักดิ์', 'มีสุข', '083-333-3333', 'ไทวัสดุ', 'TW-7654321');

-- ============================================================
-- SEED: sample repair jobs (after users are inserted by install.php)
-- ============================================================
