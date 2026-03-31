-- ตัวอย่างงานซ่อม (อ้างอิง user id = 1 = test_cs ถ้า insert ตามลำดับ 02-users — ถ้า id ไม่ตรงให้แก้)
-- ใช้ subquery เพื่อหา id ของ test_am

INSERT INTO repair_jobs (
    job_no, customer_name, customer_phone, source,
    brand_name, category_name, model_name, serial_no,
    warranty_type, warranty_exp_date, symptom, accessories, item_condition,
    status, received_date, promised_date, branch_id, cs_id, created_by
)
SELECT
    'SVC-DOCKER-0001','คุณสมชาย ใจดี','081-111-1111','ไทวัสดุ'::source_type,
    'Samsung','โทรทัศน์','Samsung Smart TV 55" TU7000','SN-DOCK-001',
    'in_warranty'::warranty_type,'2027-03-01'::date,
    'หน้าจอดับ ไม่มีภาพ','รีโมท, สายไฟ','ปกติ',
    'received'::job_status,'2026-03-31 09:00:00'::timestamp,'2026-04-07'::date,
    1, u.id, u.id
FROM users u WHERE u.username = 'test_am' LIMIT 1
ON CONFLICT (job_no) DO NOTHING;

INSERT INTO repair_jobs (
    job_no, customer_name, customer_phone, source,
    brand_name, category_name, model_name, serial_no,
    warranty_type, warranty_exp_date, symptom, accessories, item_condition,
    status, received_date, promised_date, branch_id, cs_id, created_by
)
SELECT
    'SVC-DOCKER-0002','คุณสมหญิง รักดี','082-222-2222','Walk-in'::source_type,
    'Daikin','เครื่องปรับอากาศ','Daikin Inverter 18000BTU','SN-DOCK-002',
    'out_warranty'::warranty_type,NULL,
    'แอร์ไม่เย็น น้ำหยด','รีโมท','มีรอยเปรอะ',
    'in_repair'::job_status,'2026-03-30 10:30:00'::timestamp,'2026-04-05'::date,
    1, u.id, u.id
FROM users u WHERE u.username = 'test_am' LIMIT 1
ON CONFLICT (job_no) DO NOTHING;
