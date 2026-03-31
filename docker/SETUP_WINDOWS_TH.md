# คู่มือติดตั้ง SVC Repair ด้วย Docker บน Windows (ละเอียด)

อาการที่พบบ่อย:

- เปิด `localhost:8080` แล้วได้หน้า **Apache Not Found** → พอร์ต 8080 ไปที่ **XAMPP** ไม่ใช่ Docker  
- เปิด `localhost:9080` แล้วขึ้น **Connection refused** → **ยังไม่ได้รัน Docker** หรือ **พอร์ตใน `.env` ไม่ตรงกับที่เปิด**

---

## ขั้นที่ 0 — เช็คก่อนว่าพร้อม

1. ติดตั้ง **Docker Desktop** แล้ว (จาก [docker.com](https://www.docker.com/products/docker-desktop/))  
2. เปิดโปรแกรม **Docker Desktop** รอจนมุมขวาล่าง (tray) ขึ้นว่า **Running** / ไอคอนหยุดหมุน  
3. โฟลเดอร์โปรเจกต์อยู่ที่ เช่น `C:\xampp\htdocs\project4`

---

## ขั้นที่ 1 — สร้างไฟล์ `.env`

1. เปิดโฟลเดอร์ `project4`  
2. ถ้ายังไม่มีไฟล์ชื่อ **`.env`**  
   - คัดลอก **`.env.example`** แล้วเปลี่ยนชื่อเป็น **`.env`**  
   - หรือรันใน PowerShell:

```powershell
cd C:\xampp\htdocs\project4
Copy-Item .env.example .env -Force
```

3. เปิด **`.env`** ด้วย Notepad / VS Code แล้วตั้งค่าอย่างน้อยดังนี้:

```env
POSTGRES_USER=postgres
POSTGRES_PASSWORD=postgres
POSTGRES_DB=svc_db

HTTP_PORT=9080
SVC_APP_URL=http://localhost:9080
```

**สำคัญ:**  
- `HTTP_PORT` = พอร์ตที่ Docker เปิดออกมาที่เครื่องคุณ  
- `SVC_APP_URL` ต้องเป็น `http://localhost` + **พอร์ตเดียวกัน** กับ `HTTP_PORT`  
- ใช้ **9080** เพื่อไม่ชนกับ XAMPP ที่มักใช้ **8080**

บันทึกไฟล์

---

## ขั้นที่ 2 — เปิด PowerShell ในโฟลเดอร์โปรเจกต์

1. กด `Win + X` → เลือก **Terminal** หรือ **PowerShell**  
2. พิมพ์ (แก้ path ถ้าโปรเจกต์ไม่อยู่ที่นี้):

```powershell
cd C:\xampp\htdocs\project4
```

---

## ขั้นที่ 3 — Build และรัน container

รันทีละคำสั่ง:

```powershell
docker compose build
```

รอจนเสร็จ (ครั้งแรกอาจนานหลายนาที)

จากนั้น:

```powershell
docker compose up -d
```

`-d` = รันเบื้องหลัง

---

## ขั้นที่ 4 — ตรวจว่ารันสำเร็จ

```powershell
docker compose ps
```

ควรเห็นประมาณ 3 บรรทัด สถานะ **running** และมีพอร์ต **`0.0.0.0:9080->80/tcp`** (หรือคล้ายกัน):

| SERVICE | STATUS    | PORTS              |
|---------|-----------|--------------------|
| db      | running   | (ภายใน network)    |
| nginx   | running   | 0.0.0.0:9080->80/tcp |
| php     | running   |                    |

ถ้า **Exit** หรือไม่มี **nginx** ให้ดู log:

```powershell
docker compose logs --tail=100
```

หรือเฉพาะ nginx / php / db:

```powershell
docker compose logs nginx
docker compose logs php
docker compose logs db
```

---

## ขั้นที่ 5 — เปิดเว็บ

1. เปิด Chrome / Edge  
2. ไปที่ URL **ตรงกับ `SVC_APP_URL` ใน `.env`**  
   - ถ้าใช้ตัวอย่างด้านบน: **http://localhost:9080**  
3. ควรเห็นหน้า Login **SVC Repair**  
4. ลอง login: **`test_am`** / **`1234`**

---

## ขั้นที่ 6 — ถ้ายัง Connection refused

### 6.1 เช็คว่า Docker รันอยู่

```powershell
docker info
```

ถ้า error เรื่อง pipe / cannot connect → เปิด **Docker Desktop** ใหม่

### 6.2 เช็คว่าใครฟังพอร์ต 9080

```powershell
netstat -ano | findstr :9080
```

ถ้าไม่มีบรรทัด **LISTENING** → container nginx ไม่ได้ map พอร์ต (กลับไปดู `docker compose ps` และ log)

### 6.3 พอร์ต 9080 ถูกโปรแกรมอื่นใช้

แก้ใน `.env` เป็น เช่น `HTTP_PORT=9180` และ `SVC_APP_URL=http://localhost:9180` แล้วรัน:

```powershell
docker compose up -d
```

### 6.4 รีเซ็ต DB ทั้งหมด (ระวัง ข้อมูลหาย)

```powershell
docker compose down -v
docker compose up -d
```

---

## ขั้นที่ 7 — คำสั่งที่ใช้บ่อย

```powershell
cd C:\xampp\htdocs\project4

docker compose ps              # สถานะ
docker compose logs -f         # log แบบตามท้าย
docker compose stop            # หยุด
docker compose start           # เริ่มต่อ (หลัง stop)
docker compose down            # หยุดและลบ container (volume DB ยังอยู่)
docker compose down -v         # หยุด + ลบ volume DB
```

หรือใช้สคริปต์ในโปรเจกต์ (หลังแก้ `.env` แล้ว):

```powershell
.\docker-up.ps1
```

---

## สรุปสั้นๆ

| อยากได้ | ต้องทำ |
|---------|--------|
| ไม่ชน XAMPP | `HTTP_PORT=9080` และเปิด **http://localhost:9080** |
| เว็บขึ้นได้ | `docker compose up -d` และ `docker compose ps` ต้อง **running** |
| Login ได้ | DB init ครั้งแรกจาก compose — user **`test_am`** / **`1234`** |

หากส่งผลลัพธ์ของ `docker compose ps` และ `docker compose logs nginx` (20 บรรทัดท้าย) มาได้ จะช่วยไล่ต่อให้ละเอียดได้ครับ
