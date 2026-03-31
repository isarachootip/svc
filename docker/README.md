# Docker — SVC Repair

สแต็ก: **Nginx** + **PHP 8.2-FPM** + **PostgreSQL 17**

## ความต้องการ

- Docker Desktop (Windows) หรือ Docker Engine + Compose (Linux)
- พอร์ตใน `.env` ว่าง (ค่าเริ่มต้น **9080** — เลี่ยงชน **XAMPP Apache ที่มักใช้ 8080**)

## เริ่มใช้งาน

จากโฟลเดอร์โปรเจกต์ (`project4`):

```bash
copy .env.example .env
docker compose build
docker compose up -d
```

เปิดเบราว์เซอร์: **http://localhost:9080** (หรือตาม `HTTP_PORT` ใน `.env`)

- Login: `test_am` / `1234`

## คำสั่งที่ใช้บ่อย

```bash
docker compose logs -f
docker compose down
docker compose down -v   # ลบ volume DB ด้วย (ข้อมูลหาย)
docker compose exec php php -v
docker compose exec db psql -U postgres -d svc_db -c "\dt"
```

## หลาย web บนเครื่องเดียว

1. แต่ละโปรเจกต์ใช้โฟลเดอร์ + `docker-compose.yml` คนละชุด
2. ตั้ง `HTTP_PORT` คนละค่าใน `.env` (เช่น 8080, 8081, 8082)
3. ตั้ง `SVC_APP_URL` ให้ตรงกับ URL จริง (รวมพอร์ต)

## Deploy บน server (เช่น 10.77.19.135)

1. อัปโหลดโค้ดขึ้น server (`git clone` / `scp`)
2. ติดตั้ง Docker + Docker Compose
3. สร้าง `.env`:

```env
POSTGRES_PASSWORD=รหัสแข็งแรง
HTTP_PORT=80
SVC_APP_URL=http://10.77.19.135
```

ถ้าใช้พอร์ต 80 ต้องรัน compose ด้วยสิทธิ์ที่ bind ได้ หรือใช้ reverse proxy (Traefik / Nginx นอก container)

4. `docker compose up -d`

**แนะนำ production:** ใส่ TLS หน้าเว็บ (Nginx นอก Docker หรือ Caddy / Traefik) และตั้ง `SVC_APP_URL` เป็น `https://...`

## รีเซ็ตฐานข้อมูล

```bash
docker compose down -v
docker compose up -d
```

Init script จะรันใหม่เมื่อ volume ว่าง

## หมายเหตุ

- `seed_pgsql.php` ถูกบล็อกจาก Nginx ใน container (ปลอดภัย)
- แก้โค้ดบน host แล้ว refresh ได้ทันที (volume mount)
