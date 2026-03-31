-- รันหลังสร้าง user/database แล้ว (แก้ชื่อ user ถ้าไม่ใช่ svc_app)
-- sudo -u postgres psql -d svc_db -f grant_svc_app.sql

GRANT USAGE ON SCHEMA public TO svc_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO svc_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO svc_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO svc_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO svc_app;
