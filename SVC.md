# SVC Repair System — ระบบรับสินค้าเข้าซ่อม

**Version**: 2.0.0  
**Stack**: PHP (Pure) + MySQL + Tailwind CSS  
**Theme**: Technology — Navy Blue / Amber Yellow  

---

## 1. ภาพรวมระบบ

ระบบบริหารจัดการงานซ่อมสินค้าไฟฟ้า (Repair Service Management System)  
รองรับกระบวนการตั้งแต่รับงานซ่อม → ส่งเข้าศูนย์ → ซ่อม → QC → ส่งคืนลูกค้า

---

## 2. เทคโนโลยี

| Layer     | Technology              |
|-----------|-------------------------|
| Backend   | PHP 8.2 (Pure, no framework) |
| Database  | MySQL 8 + PDO           |
| Frontend  | Tailwind CSS CDN + Font Awesome 6 |
| Font      | Google Fonts — Sarabun  |
| Auth      | PHP Session             |

---

## 3. โครงสร้างฐานข้อมูล

### 3.1 `branches` — สาขา/ศูนย์บริการ
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| branch_code | VARCHAR(20) UNIQUE | รหัสสาขา เช่น HQ, BKK01 |
| branch_name | VARCHAR(100) | ชื่อสาขา |
| address | TEXT | ที่อยู่ |
| phone | VARCHAR(20) | เบอร์โทร |
| status | ENUM(active,inactive) | |

### 3.2 `users` — ผู้ใช้งาน
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| username | VARCHAR(50) UNIQUE | |
| password | VARCHAR(255) | bcrypt hash |
| full_name | VARCHAR(100) | |
| role | ENUM(CS,CS02,GR,GR02,DC,ADMIN) | |
| branch_id | INT FK | สาขาที่สังกัด |
| email | VARCHAR(100) | |
| status | ENUM(active,inactive) | |
| last_login | DATETIME | |

### 3.3 `product_brands` — แบรนด์สินค้า
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| brand_code | VARCHAR(20) UNIQUE | SAMSUNG, LG, DAIKIN... |
| brand_name | VARCHAR(100) | |
| status | ENUM(active,inactive) | |

### 3.4 `product_categories` — ประเภทสินค้า
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| category_code | VARCHAR(20) UNIQUE | TV, AC, REF, WASH... |
| category_name | VARCHAR(100) | โทรทัศน์, เครื่องปรับอากาศ... |

### 3.5 `product_models` — รุ่นสินค้า
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| brand_id | INT FK | |
| category_id | INT FK | |
| model_code | VARCHAR(50) | เช่น UA55TU7000K |
| model_name | VARCHAR(150) | ชื่อรุ่นเต็ม |
| warranty_months | INT | ระยะประกัน (เดือน) |

### 3.6 `product_skus` — SKU/Barcode
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| model_id | INT FK | |
| sku_code | VARCHAR(50) UNIQUE | เช่น UA55TU7000K-BK |
| barcode | VARCHAR(50) UNIQUE | EAN/UPC barcode |
| color | VARCHAR(50) | สี |
| size_spec | VARCHAR(50) | ขนาด/สเปค เช่น 55", 128GB |

### 3.7 `customers` — ลูกค้า
| Field | Type | Description |
|-------|------|-------------|
| id | INT PK | |
| customer_code | VARCHAR(30) UNIQUE | รหัสลูกค้า |
| first_name / last_name | VARCHAR(60) | ชื่อ-นามสกุล |
| phone | VARCHAR(20) | เบอร์หลัก |
| phone2 | VARCHAR(20) | เบอร์สำรอง |
| email | VARCHAR(100) | |
| source | ENUM | ไทวัสดุ, HomePro, Online, Walk-in, Other |
| member_card | VARCHAR(30) | บัตรสมาชิก เช่น TW-1234567 |

### 3.8 `repair_jobs` — ใบรับงานซ่อม (ตารางหลัก)
| Field | Type | Description |
|-------|------|-------------|
| job_no | VARCHAR(30) UNIQUE | SVC-YYYYMMDD-XXXX |
| customer_* | | ข้อมูลลูกค้า |
| source | ENUM | แหล่งที่มา (ไทวัสดุ etc.) |
| purchase_store | VARCHAR(100) | สาขาที่ซื้อ |
| purchase_date | DATE | วันที่ซื้อ |
| brand_name, category_name, model_name | VARCHAR | ชื่อสินค้า (denormalized) |
| sku_code, barcode, serial_no | VARCHAR | ข้อมูล SKU/S/N |
| **warranty_type** | ENUM(in_warranty, out_warranty, extended) | **ประเภทประกัน** |
| warranty_exp_date | DATE | วันหมดประกัน |
| warranty_card_no | VARCHAR(50) | เลขบัตรประกัน |
| symptom | TEXT | อาการเสีย |
| accessories | TEXT | อุปกรณ์ที่รับมา |
| item_condition | TEXT | สภาพสินค้า |
| **status** | ENUM | สถานะงาน |
| estimate_cost, actual_cost, parts_cost, labor_cost, discount, total_cost | DECIMAL | ราคา |
| payment_status | ENUM(unpaid,paid,waived) | สถานะชำระ |
| received_date, promised_date, sent_date, repair_start_date, repair_end_date, return_date | DateTime | วันที่สำคัญ |
| cs_id, technician_id, gr_id | INT FK | เจ้าหน้าที่ |

### 3.9 `repair_parts` — อะไหล่ที่ใช้ซ่อม
| Field | Type |
|-------|------|
| job_id | INT FK |
| part_name, part_code | VARCHAR |
| quantity, unit_price, total_price | DECIMAL |

### 3.10 `repair_logs` — Timeline ประวัติงานซ่อม
| Field | Type |
|-------|------|
| job_id | INT FK |
| old_status → new_status | VARCHAR |
| note | TEXT |
| created_by | INT FK users |

### 3.11 `activity_logs` — บันทึกกิจกรรม
---

## 4. สถานะงานซ่อม (Workflow)

```
draft → received → sent_to_center → in_repair → repaired → qc_pass → ready_return → returned
                                  → waiting_parts ↗
                                  → cannot_repair
                    ↓ qc_fail → in_repair (ซ่อมใหม่)
```

| Status | ความหมาย | ผู้รับผิดชอบ |
|--------|----------|-------------|
| draft | ร่าง (CS กำลังกรอก) | CS |
| received | รับงานแล้ว รอส่งเข้าศูนย์ | CS |
| sent_to_center | รับเข้าศูนย์ซ่อมแล้ว | GR |
| in_repair | กำลังซ่อม | GR/ช่าง |
| waiting_parts | รอชิ้นส่วน | GR/ช่าง |
| repaired | ซ่อมเสร็จแล้ว | GR/ช่าง |
| qc_pass | ผ่านการตรวจสอบ QC | GR |
| qc_fail | ไม่ผ่าน QC (ส่งกลับซ่อม) | GR |
| ready_return | พร้อมส่งคืนลูกค้า | DC |
| returned | ส่งคืนลูกค้าแล้ว | DC |
| cannot_repair | ซ่อมไม่ได้ | GR |
| cancelled | ยกเลิก | CS |

---

## 5. ประเภทประกัน

| Type | ความหมาย | ค่าใช้จ่าย |
|------|----------|-----------|
| in_warranty | **ในประกัน** | ฟรี (waived) |
| out_warranty | **นอกประกัน** | ลูกค้าชำระ |
| extended | **ประกันเพิ่มเติม** | ตามเงื่อนไข |

---

## 6. แหล่งที่มาของลูกค้า

| Source | หมายเหตุ |
|--------|---------|
| **ไทวัสดุ** | สินค้าที่ซื้อจากไทวัสดุ — แสดงช่อง "สาขาที่ซื้อ" และ "บัตรสมาชิก" |
| HomePro | ซื้อจาก HomePro |
| Online | ซื้อออนไลน์ |
| Walk-in | ลูกค้าเดินเข้า |
| Other | อื่นๆ |

---

## 7. Role & Permissions

| Role | CS | GR | DC | Admin |
|------|----|----|----|----|
| CS | ✅ | — | — | — |
| CS02 | ✅ | — | — | — |
| GR | — | ✅ | — | — |
| GR02 | — | ✅ | — | — |
| DC | — | — | ✅ | — |
| ADMIN | ✅ | ✅ | ✅ | ✅ |

---

## 8. Modules & Functions

### 8.1 CS Module (Customer Service) — รับงานซ่อม
- **index.php** — รายการงานซ่อม, filter: search/status/warranty/source
- **create.php** — รับงานซ่อมใหม่ พร้อม:
  - ค้นหาลูกค้าจากเบอร์โทร (AJAX)
  - เลือกแบรนด์ / ประเภท / รุ่น แบบ cascade
  - สแกน Barcode / ค้นหา SKU (AJAX)
  - ระบุประกัน: ในประกัน / นอกประกัน / ประกันเพิ่มเติม
  - แหล่งที่มา (ไทวัสดุ → แสดงช่องสาขาที่ซื้อ)
  - auto-fill วันหมดประกันจากวันซื้อ + ระยะประกันของรุ่น
- **view.php** — ดูรายละเอียดใบรับงาน + timeline + พิมพ์ใบรับงาน
- **edit.php** — แก้ไข (เฉพาะ draft/received)

### 8.2 GR Module — รับสินค้าเข้าศูนย์ซ่อม
- **index.php** — รายการ พร้อม tab filter ตามสถานะ
- **view.php** — จัดการสถานะ + บันทึกผลซ่อม + QC:
  - รับสินค้าเข้าศูนย์ (received → sent_to_center)
  - เริ่มซ่อม พร้อมเลือกช่าง (→ in_repair)
  - รอชิ้นส่วน (→ waiting_parts)
  - บันทึกผลซ่อม + อะไหล่ + ค่าใช้จ่าย (→ repaired)
  - QC: ผ่าน / ไม่ผ่าน (→ qc_pass / qc_fail)
  - พร้อมส่งคืน (→ ready_return)
  - ซ่อมไม่ได้ (→ cannot_repair)

### 8.3 DC Module — ส่งคืนสินค้า
- **index.php** — รายการพร้อมส่งคืน / ส่งแล้ว / ซ่อมไม่ได้
- **view.php** — สรุปงานซ่อม + อะไหล่ + ค่าบริการ + ยืนยันส่งคืน + สถานะชำระ

### 8.4 Admin Module — Master Data
- **brands.php** — CRUD แบรนด์สินค้า
- **categories.php** — CRUD ประเภทสินค้า
- **models.php** — CRUD รุ่นสินค้า (Model) + ระยะประกัน
- **skus.php** — CRUD SKU + Barcode + สี + สเปค
- **users.php** — CRUD ผู้ใช้งาน + เปลี่ยน role/password

### 8.5 Dashboard
- KPI: รับงานวันนี้, กำลังซ่อม, พร้อมส่งคืน, เกินกำหนด
- สรุปรายได้เดือนนี้
- แยกตามประกัน (ในประกัน / นอกประกัน)
- สถิติสินค้าจากไทวัสดุ
- รายการงานเกินกำหนด
- รายการล่าสุด

---

## 9. API Endpoints

| URL | Method | Description |
|-----|--------|-------------|
| /api/customers.php?phone=XXX | GET | ค้นหาลูกค้าจากเบอร์ |
| /api/products.php?barcode=XXX | GET | ค้นหาสินค้าจาก barcode/SKU |
| /api/products.php?model_id=X | GET | ดึง SKU ของ model |
| /api/products.php?brand_id=X&category_id=Y | GET | ดึง model list |

---

## 10. Job Number Format

```
SVC-YYYYMMDD-XXXX
เช่น: SVC-20260331-0001
```

---

## 11. โครงสร้างไฟล์

```
project4/
├── index.php              # Login page
├── logout.php
├── dashboard.php
├── install.php            # Web installer
├── setup_db.php           # CLI DB setup
├── includes/
│   ├── config.php         # DB, constants, ROLE/STATUS definitions
│   ├── auth.php           # login(), logout(), requireLogin(), hasPermission()
│   ├── functions.php      # helper functions, badge renderers, pagination
│   ├── header.php         # HTML head + top navbar
│   ├── sidebar.php        # Sidebar navigation (role-based)
│   └── footer.php         # JS + closing tags
├── modules/
│   ├── cs/
│   │   ├── index.php      # รายการงานซ่อม
│   │   ├── create.php     # รับงานซ่อมใหม่
│   │   ├── view.php       # ดูรายละเอียด
│   │   └── edit.php       # แก้ไข
│   ├── gr/
│   │   ├── index.php      # รายการรับเข้าศูนย์
│   │   └── view.php       # ดำเนินการซ่อม + QC
│   ├── dc/
│   │   ├── index.php      # รายการส่งคืน
│   │   └── view.php       # ยืนยันส่งคืน
│   └── admin/
│       ├── brands.php     # จัดการแบรนด์
│       ├── categories.php # จัดการประเภท
│       ├── models.php     # จัดการรุ่น (Model)
│       ├── skus.php       # จัดการ SKU/Barcode
│       └── users.php      # จัดการผู้ใช้งาน
├── api/
│   ├── customers.php      # AJAX customer lookup
│   └── products.php       # AJAX product/SKU/model lookup
├── assets/
│   ├── css/custom.css
│   └── js/app.js
└── sql/
    └── schema.sql
```

---

## 12. บัญชีทดสอบ (password: 1234)

| Username | Role | หน้าที่ |
|----------|------|---------|
| test_cs | CS | รับงานซ่อม สร้างใบรับงาน |
| test_cs02 | CS02 | CS Senior |
| test_gr | GR | รับสินค้าเข้าศูนย์ ตรวจสอบ QC |
| test_gr02 | GR02 | GR Senior |
| test_dc | DC | ส่งคืนสินค้าให้ลูกค้า |
| test_am | ADMIN | ทุกฟังก์ชัน + Admin |

---

## 13. การติดตั้ง

1. วางโฟลเดอร์ใน `c:\xampp\htdocs\project4\`
2. เปิด XAMPP → Start Apache + MySQL
3. รัน: `php setup_db.php` (หรือเปิด `http://localhost/project4/install.php`)
4. เปิด: `http://localhost/project4/`
5. Login ด้วย `test_am` / `1234`
