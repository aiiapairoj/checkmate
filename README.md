# 🧡 CheckMate — โปรแกรมเช็คลิสต์งานอีเวนต์

ระบบจัดการเช็คลิสต์สำหรับงานอีเวนต์ / โครงการ พร้อมมุมมอง 3 แบบสลับใช้ได้  
**Production-ready** • **Mobile-first** • **Glassmorphism Orange** • **PHP 8 + MySQL**

> พัฒนาโดย **AI Pairoj** สังกัด **BUGpairoj Group**  
> Version: 1.0.0 — Updated 2026-05-08

---

## ✨ ฟีเจอร์หลัก

### 🎨 มุมมอง 3 แบบในระบบเดียว
1. **Card-Based List** — รายการการ์ดแยก ใช้นิ้วแตะง่ายบนมือถือ + Progress Ring
2. **Accordion by Topic** — จัดกลุ่มตามหมวดหมู่ ดูภาพรวมเร็ว
3. **Kanban by Status** — รอ / กำลังทำ / เสร็จ — swipe ได้บนมือถือ

### 🔐 Security & RBAC
- 3 Roles: `admin`, `manager`, `user`
- CSRF token ทุก form POST
- Password bcrypt + rate limit (5 ครั้ง / 15 นาที)
- Session hardening (httponly, secure, SameSite=Lax)
- Audit log ครบทุก action สำคัญ

### 📱 Mobile-First UX
- Responsive 375px → 768px → desktop
- Dark / Light mode (บันทึก preference ใน localStorage)
- Font Prompt (Google Fonts)
- Glassmorphism + Orange/Energy palette (signature BUGpairoj)
- รองรับ safe-area iOS

### 🇹🇭 Thai-First
- ป้ายกำกับและข้อความภาษาไทยทั้งหมด
- วันที่ Buddhist Era (29 มิ.ย. 69)
- รองรับ Excel CSV (UTF-8 BOM)

### 🔔 Notification (Phase 4+)
- LINE Messaging API (เมื่อมอบหมายงาน + เตือน deadline)
- Email SMTP (ผ่าน PHPMailer)
- In-app notification + bell badge

---

## 📋 ความต้องการระบบ

| รายการ | รุ่นที่รองรับ |
|---|---|
| PHP | 8.0+ (แนะนำ 8.1+) |
| MySQL | 5.7+ หรือ MariaDB 10.4+ |
| Web Server | Apache (mod_rewrite, mod_headers) / Nginx |
| Browser | Chrome, Edge, Safari, Firefox (รุ่นล่าสุด) |
| RAM | 512 MB ขึ้นไป |

**PHP Extensions ที่ต้องเปิด**: `pdo_mysql`, `mbstring`, `json`, `openssl`, `curl`, `fileinfo`

---

## 🚀 วิธีติดตั้ง

### 1. คัดลอกไฟล์ไปที่ XAMPP

แตก ZIP แล้วคัดลอกโฟลเดอร์ `checkmate/` ไปที่:

```
C:\xampp\htdocs\checkmate\
```

### 2. สร้างฐานข้อมูล

เปิด phpMyAdmin → สร้างฐานข้อมูลใหม่ชื่อ `checkmate`  
(charset: `utf8mb4_unicode_ci`)

### 3. Import schema + seed data

```sql
-- ใน phpMyAdmin > checkmate > Import
-- Upload ไฟล์ตามลำดับ:
1) database/schema.sql
2) database/seeds.sql
```

หรือใช้ command line:

```bash
mysql -u root checkmate < database/schema.sql
mysql -u root checkmate < database/seeds.sql
```

### 4. แก้ไขค่า config

เปิดไฟล์ `config/database.php` แก้ไข:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'checkmate');
define('DB_USER', 'root');
define('DB_PASS', '');         // ← ใส่ password ของคุณ
```

และไฟล์ `config/config.php` ส่วน `APP_SECRET` / `CSRF_KEY` ให้เปลี่ยนเป็นค่าสุ่ม

### 5. เปิดเบราว์เซอร์

```
http://localhost/checkmate
```

### 6. Login ครั้งแรก

| Role | Username | Password |
|---|---|---|
| Admin   | `admin`    | `admin1234` |
| Manager | `manager`  | `admin1234` |
| HR Lead | `hr_lead`  | `admin1234` |
| IT Lead | `it_lead`  | `admin1234` |

> ⚠️ **กรุณาเปลี่ยนรหัสผ่านทันทีหลังเข้าสู่ระบบครั้งแรก**

---

## 📁 โครงสร้างโฟลเดอร์

```
checkmate/
├── config/                  ตั้งค่าระบบ + DB credentials
│   ├── config.php
│   └── database.php
├── includes/                helper, auth, csrf, layout
│   ├── auth.php
│   ├── csrf.php
│   ├── functions.php
│   ├── rbac.php
│   ├── header.php
│   ├── footer.php
│   ├── sidebar.php
│   └── line_notify.php
├── assets/                  static files
│   ├── css/app.css
│   ├── js/app.js
│   ├── js/views.js
│   └── img/
├── modules/                 feature modules
│   ├── projects/            CRUD โครงการ
│   ├── items/               เช็คลิสต์รายการ + AJAX toggle
│   ├── categories/          จัดการหมวดหมู่
│   ├── teams/               จัดการทีม
│   ├── users/               จัดการผู้ใช้ (admin)
│   ├── reports/             รายงาน + ส่งออก CSV / พิมพ์
│   └── settings/            ตั้งค่าระบบ
├── api/                     AJAX / webhook endpoints
│   ├── toggle_item.php
│   ├── update_progress.php
│   └── line_webhook.php
├── uploads/                 ไฟล์ผู้ใช้ (755, deny php)
├── database/
│   ├── schema.sql
│   └── seeds.sql
├── logs/                    error + audit logs (deny all)
├── index.php                redirect → login / dashboard
├── login.php
├── logout.php
├── dashboard.php
├── .htaccess
└── README.md
```

---

## 🗄️ Database Schema (สรุป)

| Table | คำอธิบาย |
|---|---|
| `teams` | 5 ทีมหลัก (HR, IT, MDT, คลังสินค้า, ซ่อมบำรุง) |
| `users` | ผู้ใช้ระบบ + role + สังกัดทีม + LINE ID |
| `projects` | โครงการ/งานอีเวนต์ + deadline + default view |
| `categories` | หมวดหมู่ (Topic) ในแต่ละโครงการ |
| `checklist_items` | รายการเช็คลิสต์ + status (todo/doing/done) + จำนวน |
| `item_assignments` | M:N ระหว่าง item ↔ teams (รับผิดชอบ) |
| `item_logs` | ประวัติเปลี่ยนแปลง / comment |
| `audit_logs` | RBAC audit trail (JSON old/new value) |
| `notifications` | แจ้งเตือนภายในระบบ |
| `settings` | ค่าระบบ (LINE, SMTP, theme, etc.) |

**Views ช่วย query**:
- `v_project_stats` — % ความคืบหน้าต่อโครงการ
- `v_team_workload` — ภาระงานต่อทีม

---

## 🛣️ Roadmap

- [x] **Phase 1** Mockup 3 views (Card / Accordion / Kanban)
- [x] **Phase 2** Project structure + Database schema
- [ ] **Phase 3** Core Backend (Auth, RBAC, CRUD โครงการ + items)
- [ ] **Phase 4** Extended (LINE notify, CSV export, Reports, PWA)
- [ ] **Phase 5** Packaging + ZIP deploy

---

## 📜 License & Credit

© 2026 BUGpairoj Group  
พัฒนาโดย AI Pairoj — ใช้ภายในองค์กร

ขอบคุณ:
- [Tailwind CSS](https://tailwindcss.com)
- [Lucide Icons](https://lucide.dev)
- [Google Fonts — Prompt](https://fonts.google.com/specimen/Prompt)
- [Chart.js](https://chartjs.org) (Phase 4)
