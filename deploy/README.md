# Deploy SVC Repair บน Ubuntu Server

**แนะนำ:** ถ้าติดตั้ง **Docker** บน server แล้ว ใช้คู่มือหลักที่ **[docker/README.md](../docker/README.md)** — `docker compose up -d` แยก stack ต่อโปรเจกต์ได้ง่ายกว่า

ด้านล่างนี้คือวิธีติดตั้งแบบ **Nginx + PHP บน OS โดยตรง** (ไม่ใช้ Docker)

---

**Server:** `10.77.19.135`  
**SSH:** `ssh choisara@10.77.19.135` (ถ้า login ไม่ได้ ลองถาม IT ว่า username Linux คืออะไร)

---

## ก่อนเริ่ม

1. ต่อ **VPN** (ถ้า IP เป็นเครือข่ายภายใน)
2. มีสิทธิ์ **sudo** บน server
3. รู้ **โดเมน** ที่จะชี้มาที่ระบบนี้ (เช่น `https://svc.chg.int`) — ถ้ายังไม่มี ใช้ `http://10.77.19.135` ชั่วคราวได้

---

## ขั้นตอนที่ 1 — อัปโหลดโค้ดจากเครื่อง Windows

ใน PowerShell (แก้ path ให้ตรงเครื่องคุณ):

```powershell
cd C:\xampp\htdocs
scp -r project4 choisara@10.77.19.135:/tmp/project4
```

บน server:

```bash
sudo rm -rf /var/www/project4
sudo mv /tmp/project4 /var/www/project4
sudo chown -R www-data:www-data /var/www/project4
sudo find /var/www/project4 -type d -exec chmod 755 {} \;
sudo find /var/www/project4 -type f -exec chmod 644 {} \;
```

---

## ขั้นตอนที่ 2 — ติดตั้ง Nginx + PHP + PostgreSQL

บน server รัน (หรือใช้สคริปต์ `server-setup.sh` ในโฟลเดอร์นี้):

```bash
sudo apt update
sudo apt install -y nginx postgresql postgresql-contrib \
  php8.2-fpm php8.2-cli php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl
```

ถ้า Ubuntu ใช้ PHP 8.3 ให้เปลี่ยน `8.2` เป็น `8.3` ทุกที่

ตรวจสอบ:

```bash
php -v
php -m | grep -i pgsql
sudo systemctl status nginx php8.2-fpm postgresql
```

---

## ขั้นตอนที่ 3 — สร้างฐานข้อมูล PostgreSQL

PostgreSQL บน Linux มักฟังที่พอร์ต **5432** (ไม่ใช่ 5433 แบบ Windows)

```bash
sudo -u postgres psql -c "CREATE USER svc_app WITH PASSWORD 'เปลี่ยนรหัสที่นี่';"
sudo -u postgres psql -c "CREATE DATABASE svc_db OWNER svc_app ENCODING 'UTF8';"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE svc_db TO svc_app;"
```

โหลด schema (จากโฟลเดอร์โปรเจกต์):

```bash
sudo -u postgres psql -d svc_db -f /var/www/project4/sql/schema_pgsql.sql
```

ให้สิทธิ์บนตาราง (สำหรับ user `svc_app`):

```bash
sudo -u postgres psql -d svc_db -c "GRANT ALL ON ALL TABLES IN SCHEMA public TO svc_app;"
sudo -u postgres psql -d svc_db -c "GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO svc_app;"
sudo -u postgres psql -d svc_db -c "GRANT USAGE ON SCHEMA public TO svc_app;"
sudo -u postgres psql -d svc_db -c "ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO svc_app;"
sudo -u postgres psql -d svc_db -c "ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO svc_app;"
```

สร้าง user login + ข้อมูลตัวอย่าง (รันจากโฟลเดอร์โปรเจกต์):

```bash
cd /var/www/project4
sudo -u www-data php seed_pgsql.php
```

ถ้า `seed_pgsql.php` ยัง hardcode `postgres` — แก้ในไฟล์ให้ใช้ `svc_app` + password หรือรันแบบ one-off ด้วย `postgres` แล้วค่อยใช้แอปผ่าน `svc_app` (ดูขั้นตอนที่ 4)

---

## ขั้นตอนที่ 4 — ตั้งค่า `includes/config.php` บน server

แก้บน server ให้ตรงกับ production:

```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'svc_app');
define('DB_PASS', 'รหัสที่ตั้งไว้');
define('DB_NAME', 'svc_db');
define('DB_PORT', 5432);

define('APP_URL', 'https://svc.chg.int');   // หรือ http://10.77.19.135
```

**สำคัญ:** `APP_URL` ต้องตรงกับ URL ที่ผู้ใช้เปิดใน browser (รวม `http`/`https` และไม่มี slash ท้าย)

---

## ขั้นตอนที่ 5 — Nginx Virtual Host

```bash
sudo cp /var/www/project4/deploy/nginx-svc.example.conf /etc/nginx/sites-available/svc
sudo ln -sf /etc/nginx/sites-available/svc /etc/nginx/sites-enabled/svc
sudo nginx -t && sudo systemctl reload nginx
```

แก้ไฟล์ `/etc/nginx/sites-available/svc`:

- `server_name` ให้ตรงโดเมน
- `root` ชี้ `/var/www/project4` (ถ้าใช้ตามนี้)
- `fastcgi_pass` ให้ตรง socket ของ PHP-FPM (`php8.2-fpm.sock` หรือ `php8.3-fpm.sock`)

---

## ขั้นตอนที่ 6 — ความปลอดภัยเบื้องต้น

- ลบหรือป้องกันการเข้าถึง `seed_pgsql.php`, `debug_sql.php`, `install.php` จากอินเทอร์เน็ต (หรือลบหลัง deploy)
- ใช้ HTTPS (Let's Encrypt หรือใบภายในองค์กร)
- รหัสผ่าน DB อย่า commit ลง Git

---

## หลาย web บนเครื่องเดียว

สร้างไฟล์ใน `/etc/nginx/sites-available/` แยกต่อโปรเจกต์ แล้ว `sites-enabled` symlink แยกกัน — แต่ละไฟล์มี `server_name` และ `root` คนละค่า

---

## เช็คลิสต์หลัง deploy

- [ ] เปิดหน้า login ได้
- [ ] Login `test_am` / `1234` ได้ (แล้วเปลี่ยนรหัสทันที)
- [ ] Dashboard โหลด ไม่ error DB
- [ ] อัปโหลดไฟล์ใหม่แล้ว `scp` + `chown www-data` อีกครั้ง

---

## ไฟล์ในโฟลเดอร์ `deploy/`

| ไฟล์ | ใช้ทำอะไร |
|------|-----------|
| `server-setup.sh` | ติดตั้งแพ็กเกจ (รันบน server) |
| `nginx-svc.example.conf` | ตัวอย่าง Nginx site |
| `grant_svc_app.sql` | สิทธิ์ PostgreSQL ให้ user แอป |
