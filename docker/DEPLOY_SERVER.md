# ขึ้น SVC Repair บนเซิร์ฟเวอร์ (ตัวอย่าง IP: 10.77.19.135)

## สิ่งที่ต้องมีบนเซิร์ฟเวอร์

- **Docker** + **Docker Compose** (plugin หรือ `docker compose`)
- พอร์ตว่างสำหรับเว็บ (เช่น **80** หรือ **9080**) — ไม่ชนกับบริการอื่น

---

## 1. คัดลอกโปรเจกต์ไปที่เซิร์ฟเวอร์

จากเครื่อง dev (ตัวอย่าง):

```powershell
# บีบอัดแล้ว scp (แก้ user/path ตามจริง)
scp -r C:\xampp\htdocs\project4 user@10.77.19.135:/opt/svc-repair
```

หรือใช้ Git บนเซิร์ฟเวอร์: `git clone ...` แล้ว `cd` เข้าโฟลเดอร์โปรเจกต์

---

## 2. สร้างไฟล์ `.env` บนเซิร์ฟเวอร์

ในโฟลเดอร์โปรเจกต์ (เช่น `/opt/svc-repair`):

```bash
cp .env.example .env
nano .env   # หรือ vi .env
```

**สำคัญ:** ตั้ง `SVC_APP_URL` ให้ตรงกับ URL ที่ผู้ใช้เปิดจริง (มี IP + พอร์ต)

### กรณีเปิดพอร์ต 80 (ไม่มีพอร์ตในที่อยู่)

```env
POSTGRES_USER=postgres
POSTGRES_PASSWORD=เปลี่ยนรหัสผ่านที่แข็งแรง
POSTGRES_DB=svc_db

HTTP_PORT=80
SVC_APP_URL=http://10.77.19.135
```

### กรณีใช้พอร์ต 9080 (แนะนำถ้า 80 ถูกใช้อยู่)

```env
HTTP_PORT=9080
SVC_APP_URL=http://10.77.19.135:9080
```

**ห้ามใช้ `localhost` ใน `SVC_APP_URL` บนเซิร์ฟเวอร์** — ลิงก์ในระบบ (redirect, asset) จะพังฝั่ง client

---

## 3. Build และรัน

```bash
cd /opt/svc-repair   # แก้ path ตามที่วางโปรเจกต์
docker compose build
docker compose up -d
docker compose ps
```

รอให้ `svc_db` healthy แล้วค่อยทดสอบเว็บ

---

## 4. เปิดจากเครื่องอื่นในเน็ตเวิร์ก

- พอร์ต **80:** `http://10.77.19.135`
- พอร์ต **9080:** `http://10.77.19.135:9080`

ถ้าเข้าไม่ได้:

- **Firewall บน Linux (ufw):**  
  `sudo ufw allow 80/tcp` และ/หรือ `sudo ufw allow 9080/tcp` แล้ว `sudo ufw reload`
- **Firewall องค์กร / VM:** เปิด inbound ไปที่ IP `10.77.19.135` และพอร์ตที่ใช้

---

## 5. หลัง deploy (ควรทำ)

- เปลี่ยน `POSTGRES_PASSWORD` ใน `.env` แล้ว **ลบ volume เก่า** ถ้าเคยสร้าง DB ด้วยรหัสเดิม (หรือแก้รหัสใน Postgres เอง)
- ไม่เปิดพอร์ต **5432** ของ Postgres ออกสู่ internet — ค่าเริ่มต้นใน `docker-compose.yml` ไม่ map 5432 ออกอยู่แล้ว (ดี)
- ถ้ามี **HTTPS** ด้านหน้า (reverse proxy) ให้ตั้ง `SVC_APP_URL=https://ชื่อโดเมนของคุณ`

---

## คำสั่งที่ใช้บ่อย

```bash
docker compose logs -f          # ดู log
docker compose down             # หยุด
docker compose up -d --build    # build ใหม่แล้วขึ้นอีกครั้ง
```

---

## บัญชีทดสอบ (ถ้ามี seed `03-sample-jobs.sql`)

ดูใน `index.php` หรือ `docker/postgres/init/02-users.sql` — ตัวอย่างเดิม `test_am` / `1234` (ควรปิดหรือเปลี่ยนรหัสใน production)

---

## เป้าหมาย: ให้เข้า `http://10.77.19.135` ได้จากเครื่องอื่น

หลักการ: **Docker ต้องรันบนเครื่องที่มี IP `10.77.19.135` จริง** และ **พอร์ตที่ map (เช่น 80) ต้องเปิดใน Windows Firewall** และ **ไม่มีโปรแกรมอื่นยึดพอร์ตนั้น**

### A) บนเซิร์ฟเวอร์ `10.77.19.135` (Windows)

1. **ยืนยัน IP** — เปิด PowerShell:
   ```powershell
   ipconfig
   ```
   ดูว่า Ethernet/Wi‑Fi มี **IPv4 Address = 10.77.19.135** (ถ้าไม่ใช่ แอปจะไม่อยู่ที่ URL นี้จนกว่าจะแก้ IP หรือใช้ IP จริงของเครื่อง)

2. **ติดตั้ง Docker** — [Docker Desktop for Windows](https://www.docker.com/products/docker-desktop/) เปิด Docker Desktop จน Ready

3. **วางโปรเจกต์** — เช่น `C:\svc-repair\project4` (หรือ path ที่ใช้)

4. **ไฟล์ env** — ใช้ `env.10.77.19.135` ใน repo หรือสร้าง `.env` แบบเดียวกัน:
   ```env
   HTTP_PORT=80
   SVC_APP_URL=http://10.77.19.135
   ```
   (และ `POSTGRES_*` ตามต้องการ)

5. **รัน stack** (ในโฟลเดอร์โปรเจกต์):
   ```powershell
   docker compose --env-file env.10.77.19.135 up -d --build
   docker compose --env-file env.10.77.19.135 ps
   ```
   ต้องเห็น nginx แบบ **`0.0.0.0:80->80/tcp`**

6. **ทดสอบบนเครื่องเซิร์ฟเวอร์เองก่อน**:
   ```powershell
   Invoke-WebRequest -Uri http://127.0.0.1/ -UseBasicParsing -TimeoutSec 5
   ```
   หรือเปิด Edge ที่ `http://127.0.0.1` — ถ้าไม่ขึ้น ปัญหาอยู่ที่ Docker/nginx ไม่ใช่แค่ firewall ภายนอก

7. **เปิด Windows Firewall (Inbound พอร์ต 80)** — รัน PowerShell **แบบ Administrator**:
   ```powershell
   New-NetFirewallRule -DisplayName "SVC Repair HTTP 80" -Direction Inbound -LocalPort 80 -Protocol TCP -Action Allow
   ```
   ถ้าใช้พอร์ต **9080** แทน:
   ```powershell
   New-NetFirewallRule -DisplayName "SVC Repair HTTP 9080" -Direction Inbound -LocalPort 9080 -Protocol TCP -Action Allow
   ```

8. **จากเครื่องลูกข่าย (PC อื่น)** — PowerShell:
   ```powershell
   Test-NetConnection -ComputerName 10.77.19.135 -Port 80
   ```
   ต้องได้ **`TcpTestSucceeded : True`** แล้วค่อยเปิดเบราว์เซอร์ `http://10.77.19.135`

### B) เมื่อ `Test-NetConnection` พอร์ต 80 ไม่ผ่าน (`TcpTestSucceeded : False`)

ทำตามลำดับบนเซิร์ฟเวอร์:

| ตรวจสอบ | คำสั่ง / การทำ |
|--------|----------------|
| nginx ฟัง 80 จริงไหม | `docker compose ps` ต้องมี `0.0.0.0:80->80` |
| พอร์ต 80 ถูกโปรแกรมอื่นใช้ (IIS, Apache, Skype) | CMD: `netstat -ano` แล้วหา `:80` ดู PID เทียบ Task Manager — ปิดบริการที่ชน หรือใช้พอร์ต 9080 ใน env + URL `:9080` |
| Firewall Windows | มี rule อนุญาต TCP 80 (ขั้นตอน A ข้อ 7) |
| Firewall ระดับองค์กร / VM / Router | ต้องอนุญาต inbound ไป `10.77.19.135:80` จาก VLAN ที่ PC ลูกข่ายอยู่ |
| Docker รันคนละเครื่อง | ถ้า compose รันบน PC dev แต่เปิด `10.77.19.135` = เครื่องอื่น → **ต้องย้ายโปรเจกต์ไปรันบน 10.77.19.135** |

### C) Linux บน `10.77.19.135`

```bash
sudo ufw allow 80/tcp
sudo ufw allow 9080/tcp
sudo ufw reload
docker compose up -d --build
```

ทดสอบจากเครื่องอื่น: `curl -v --connect-timeout 5 http://10.77.19.135/`

### D) สคริปต์บน Windows (ใน repo)

จากโฟลเดอร์โปรเจกต์: `.\docker-up-server-ip.ps1` — ใช้ `env.10.77.19.135` แล้ว `docker compose up` (พอร์ต 80 อาจต้องรัน Docker/สคริปต์ด้วยสิทธิ์ที่เหมาะสมถ้า Windows จำกัดพอร์ตต่ำ)
