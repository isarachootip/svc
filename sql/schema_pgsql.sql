-- ============================================================
-- SVC Repair System — PostgreSQL Schema
-- Version 2.0
-- ============================================================

-- Drop tables if exist (in order)
DROP TABLE IF EXISTS activity_logs CASCADE;
DROP TABLE IF EXISTS repair_logs CASCADE;
DROP TABLE IF EXISTS repair_parts CASCADE;
DROP TABLE IF EXISTS repair_jobs CASCADE;
DROP TABLE IF EXISTS product_skus CASCADE;
DROP TABLE IF EXISTS product_models CASCADE;
DROP TABLE IF EXISTS product_brands CASCADE;
DROP TABLE IF EXISTS product_categories CASCADE;
DROP TABLE IF EXISTS customers CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TABLE IF EXISTS branches CASCADE;

-- Drop types if exist
DROP TYPE IF EXISTS user_role CASCADE;
DROP TYPE IF EXISTS job_status CASCADE;
DROP TYPE IF EXISTS warranty_type CASCADE;
DROP TYPE IF EXISTS source_type CASCADE;
DROP TYPE IF EXISTS payment_status CASCADE;
DROP TYPE IF EXISTS record_status CASCADE;

-- ============================================================
-- Custom ENUM Types
-- ============================================================
CREATE TYPE user_role AS ENUM ('CS','CS02','GR','GR02','DC','ADMIN');
CREATE TYPE job_status AS ENUM (
    'draft','received','sent_to_center','in_repair','waiting_parts',
    'repaired','qc_pass','qc_fail','ready_return','returned','cannot_repair','cancelled'
);
CREATE TYPE warranty_type AS ENUM ('in_warranty','out_warranty','extended');
CREATE TYPE source_type AS ENUM ('ไทวัสดุ','HomePro','Online','Walk-in','Other');
CREATE TYPE payment_status AS ENUM ('unpaid','paid','waived');
CREATE TYPE record_status AS ENUM ('active','inactive');

-- ============================================================
-- branches
-- ============================================================
CREATE TABLE branches (
    id          SERIAL PRIMARY KEY,
    branch_code VARCHAR(20) NOT NULL UNIQUE,
    branch_name VARCHAR(100) NOT NULL,
    address     TEXT,
    phone       VARCHAR(20),
    status      record_status DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- users
-- ============================================================
CREATE TABLE users (
    id          SERIAL PRIMARY KEY,
    username    VARCHAR(50) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    role        user_role NOT NULL,
    branch_id   INT REFERENCES branches(id),
    email       VARCHAR(100),
    phone       VARCHAR(20),
    status      record_status DEFAULT 'active',
    last_login  TIMESTAMP,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- product_brands
-- ============================================================
CREATE TABLE product_brands (
    id          SERIAL PRIMARY KEY,
    brand_code  VARCHAR(20) NOT NULL UNIQUE,
    brand_name  VARCHAR(100) NOT NULL,
    logo_url    VARCHAR(255),
    status      record_status DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- product_categories
-- ============================================================
CREATE TABLE product_categories (
    id            SERIAL PRIMARY KEY,
    category_code VARCHAR(20) NOT NULL UNIQUE,
    category_name VARCHAR(100) NOT NULL,
    description   TEXT,
    status        record_status DEFAULT 'active',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- product_models
-- ============================================================
CREATE TABLE product_models (
    id               SERIAL PRIMARY KEY,
    brand_id         INT NOT NULL REFERENCES product_brands(id),
    category_id      INT NOT NULL REFERENCES product_categories(id),
    model_code       VARCHAR(50) NOT NULL,
    model_name       VARCHAR(150) NOT NULL,
    description      TEXT,
    warranty_months  INT DEFAULT 12,
    status           record_status DEFAULT 'active',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (brand_id, model_code)
);

-- ============================================================
-- product_skus
-- ============================================================
CREATE TABLE product_skus (
    id          SERIAL PRIMARY KEY,
    model_id    INT NOT NULL REFERENCES product_models(id),
    sku_code    VARCHAR(50) NOT NULL UNIQUE,
    barcode     VARCHAR(50) UNIQUE,
    color       VARCHAR(50),
    size_spec   VARCHAR(50),
    description TEXT,
    status      record_status DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- customers
-- ============================================================
CREATE TABLE customers (
    id            SERIAL PRIMARY KEY,
    customer_code VARCHAR(30) UNIQUE,
    first_name    VARCHAR(60) NOT NULL,
    last_name     VARCHAR(60) NOT NULL,
    phone         VARCHAR(20) NOT NULL,
    phone2        VARCHAR(20),
    email         VARCHAR(100),
    address       TEXT,
    id_card       VARCHAR(20),
    member_card   VARCHAR(30),
    source        source_type DEFAULT 'Walk-in',
    note          TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- repair_jobs
-- ============================================================
CREATE TABLE repair_jobs (
    id               SERIAL PRIMARY KEY,
    job_no           VARCHAR(30) NOT NULL UNIQUE,

    customer_id      INT REFERENCES customers(id),
    customer_name    VARCHAR(100) NOT NULL,
    customer_phone   VARCHAR(20) NOT NULL,
    customer_email   VARCHAR(100),
    customer_address TEXT,

    source           source_type DEFAULT 'Walk-in',
    purchase_store   VARCHAR(100),
    purchase_date    DATE,

    brand_id         INT REFERENCES product_brands(id),
    category_id      INT REFERENCES product_categories(id),
    model_id         INT REFERENCES product_models(id),
    sku_id           INT REFERENCES product_skus(id),
    brand_name       VARCHAR(100),
    category_name    VARCHAR(100),
    model_name       VARCHAR(150),
    sku_code         VARCHAR(50),
    barcode          VARCHAR(50),
    serial_no        VARCHAR(100),

    warranty_type    warranty_type NOT NULL DEFAULT 'out_warranty',
    warranty_exp_date DATE,
    warranty_card_no VARCHAR(50),
    warranty_note    TEXT,

    symptom          TEXT NOT NULL,
    customer_note    TEXT,
    accessories      TEXT,
    item_condition   TEXT,

    status           job_status DEFAULT 'draft',

    estimate_cost    NUMERIC(10,2) DEFAULT 0,
    actual_cost      NUMERIC(10,2) DEFAULT 0,
    parts_cost       NUMERIC(10,2) DEFAULT 0,
    labor_cost       NUMERIC(10,2) DEFAULT 0,
    discount         NUMERIC(10,2) DEFAULT 0,
    total_cost       NUMERIC(10,2) DEFAULT 0,
    payment_status   payment_status DEFAULT 'unpaid',

    received_date    TIMESTAMP,
    promised_date    DATE,
    sent_date        TIMESTAMP,
    repair_start_date TIMESTAMP,
    repair_end_date  TIMESTAMP,
    return_date      TIMESTAMP,

    cs_id            INT REFERENCES users(id),
    technician_id    INT REFERENCES users(id),
    gr_id            INT REFERENCES users(id),
    branch_id        INT REFERENCES branches(id),

    repair_note      TEXT,
    return_note      TEXT,

    created_by       INT NOT NULL REFERENCES users(id),
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- repair_parts
-- ============================================================
CREATE TABLE repair_parts (
    id          SERIAL PRIMARY KEY,
    job_id      INT NOT NULL REFERENCES repair_jobs(id) ON DELETE CASCADE,
    part_name   VARCHAR(150) NOT NULL,
    part_code   VARCHAR(50),
    quantity    NUMERIC(10,2) DEFAULT 1,
    unit_price  NUMERIC(10,2) DEFAULT 0,
    total_price NUMERIC(10,2) DEFAULT 0,
    note        TEXT,
    created_by  INT REFERENCES users(id),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- repair_logs
-- ============================================================
CREATE TABLE repair_logs (
    id          SERIAL PRIMARY KEY,
    job_id      INT NOT NULL REFERENCES repair_jobs(id) ON DELETE CASCADE,
    old_status  VARCHAR(30),
    new_status  VARCHAR(30),
    note        TEXT,
    created_by  INT REFERENCES users(id),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- activity_logs
-- ============================================================
CREATE TABLE activity_logs (
    id          SERIAL PRIMARY KEY,
    user_id     INT REFERENCES users(id),
    action      VARCHAR(100) NOT NULL,
    module      VARCHAR(50),
    record_id   INT,
    description TEXT,
    ip_address  VARCHAR(45),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Trigger: auto-update updated_at
-- ============================================================
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_branches_updated_at BEFORE UPDATE ON branches FOR EACH ROW EXECUTE FUNCTION update_updated_at();
CREATE TRIGGER trg_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION update_updated_at();
CREATE TRIGGER trg_customers_updated_at BEFORE UPDATE ON customers FOR EACH ROW EXECUTE FUNCTION update_updated_at();
CREATE TRIGGER trg_repair_jobs_updated_at BEFORE UPDATE ON repair_jobs FOR EACH ROW EXECUTE FUNCTION update_updated_at();

-- ============================================================
-- Seed Data
-- ============================================================
INSERT INTO branches (branch_code, branch_name, address, phone) VALUES
('HQ',    'ศูนย์บริการหลัก (สำนักงานใหญ่)', '123 ถนนสุขุมวิท กรุงเทพฯ', '02-000-0001'),
('BKK01', 'ศูนย์บริการ กรุงเทพ 01',          '456 ถนนพระราม 9 กรุงเทพฯ', '02-000-0002'),
('CNX01', 'ศูนย์บริการ เชียงใหม่',            '789 ถนนนิมมาน เชียงใหม่',  '053-000-001');

INSERT INTO product_brands (brand_code, brand_name) VALUES
('SAMSUNG',  'Samsung'),
('LG',       'LG'),
('PANASONIC','Panasonic'),
('DAIKIN',   'Daikin'),
('MITSU',    'Mitsubishi Electric'),
('SHARP',    'Sharp'),
('SONY',     'Sony'),
('TOSHIBA',  'Toshiba'),
('OTHER',    'อื่นๆ');

INSERT INTO product_categories (category_code, category_name) VALUES
('TV',    'โทรทัศน์'),
('AC',    'เครื่องปรับอากาศ'),
('REF',   'ตู้เย็น'),
('WASH',  'เครื่องซักผ้า'),
('MICRO', 'ไมโครเวฟ'),
('AUDIO', 'เครื่องเสียง'),
('SMALL', 'เครื่องใช้ไฟฟ้าขนาดเล็ก'),
('OTHER', 'อื่นๆ');

INSERT INTO product_models (brand_id, category_id, model_code, model_name, warranty_months) VALUES
(1, 1, 'UA55TU7000K',   'Samsung Smart TV 55" TU7000',    12),
(2, 1, 'OLED55C2PSA',   'LG OLED 55" C2',                 24),
(4, 2, 'FTKJ18XV2S',    'Daikin Inverter 18000BTU',        12),
(1, 3, 'RT62K7110BS',   'Samsung ตู้เย็น 2 ประตู 620L',   12),
(2, 3, 'GN-B602SQCL',   'LG ตู้เย็น 2 ประตู 600L',        12),
(1, 4, 'WW10TP44DSX',   'Samsung เครื่องซักผ้า 10KG',     12);

INSERT INTO product_skus (model_id, sku_code, barcode, color) VALUES
(1, 'UA55TU7000K-BK',  '8801643699697', 'Black'),
(2, 'OLED55C2PSA-BK',  '8806091562449', 'Black'),
(3, 'FTKJ18XV2S-SET',  '4516548012856', 'White'),
(4, 'RT62K7110BS-SL',  '8801643596095', 'Silver'),
(5, 'GN-B602SQCL-SL',  '8806091581174', 'Silver'),
(6, 'WW10TP44DSX-WH',  '8801643825516', 'White');
