# Cortexa Electronics — Quotation & Invoice System

نظام فواتير وعروض أسعار كامل لـ **Cortexa Electronics** مبني بـ **HTML + PHP + MySQL**.
جاهز للرفع مباشرة على استضافة **Hostinger** (أو أي استضافة تدعم PHP 7.4+ و MySQL).

A complete quotation & invoicing system for **Cortexa Electronics**, built with
**HTML + PHP + MySQL**. Drop the folder into Hostinger's `public_html` and you're live.

---

## Features / المميزات

- 🔐 Secure login (bcrypt + server-side sessions)
- 🧾 Quotations, Sales invoices, Purchase invoices — three document types
- 🖋️ Digital signatures (upload PNG/JPG or draw with mouse/touch)
- 📊 Live subtotal, tax, grand total computation
- 🔎 Searchable history with date / type filters
- 📤 Export to PDF (jsPDF) and Excel (xlsx)
- 📥 Import line items from Excel
- 🌍 Bilingual (Arabic / English) UI
- 🖨️ Professional A4 landscape print layout (no data loss)
- 💬 One-click send via WhatsApp / Email
- 💾 ZIP backup export
- 🗄️ All data persisted in MySQL — no `localStorage`

---

## Folder layout / بنية الملفات

```
cortexa-system/
├── index.html            ← main app (modified to use the API)
├── install.php           ← one-click installer (run once, then DELETE)
├── .htaccess             ← security + caching
├── README.md             ← this file
├── api/
│   ├── config.php        ← ⬅ EDIT THIS with your DB credentials
│   ├── bootstrap.php     ← shared PDO + session + JSON helpers
│   ├── auth.php          ← login / logout / check / change_password
│   ├── quotes.php        ← CRUD for invoices
│   ├── contacts.php      ← CRUD for contacts
│   └── .htaccess
├── database/
│   └── schema.sql        ← tables + seed data (used by install.php)
└── assets/
    └── (your logo here)  ← upload 65f-1.png as assets/logo.png
```

---

## 🚀 Installation on Hostinger — التثبيت على هوستنغر

### الخطوة 1 — إنشاء قاعدة بيانات MySQL
1. ادخل إلى **hPanel** الخاص بك في Hostinger
2. اذهب إلى **Databases → MySQL Databases**
3. اضغط **Create New Database**
4. احفظ القيم التالية (سنحتاجها):
   - Database name (e.g. `u123456_cortexa`)
   - Username     (e.g. `u123456_admin`)
   - Password     (your strong password)
   - Host         (usually `localhost`)

### الخطوة 2 — تعديل إعدادات الاتصال
افتح الملف **`api/config.php`** بأي محرر نصوص وعبّي القيم الأربع التالية:

```php
'db_host' => 'localhost',
'db_name' => 'u123456_cortexa',     // ← اسم قاعدة البيانات
'db_user' => 'u123456_admin',       // ← اسم المستخدم
'db_pass' => 'YOUR_STRONG_PASSWORD', // ← كلمة المرور
```

احفظ الملف.

### الخطوة 3 — رفع الملفات
1. ادخل إلى **File Manager** في hPanel
2. افتح مجلد **`public_html`**
3. ارفع محتويات مجلد `cortexa-system/` كاملاً إلى `public_html`
   (أو ارفعه في مجلد فرعي مثل `public_html/cortexa/` إذا كنت تفضل ذلك)

> **ملاحظة:** إذا رفعت في مجلد فرعي، الـ API ستعمل تلقائياً مع نفس المسار.

### الخطوة 4 — رفع اللوغو
ارفع ملف اللوغو (`65f-1.png` أو ما يعادله) إلى:
```
public_html/assets/logo.png
```

> إذا لم يتوفر اللوغو، الـ HTML يعرض نص "CORTEXA ELECTRONICS LLC" تلقائياً.

### الخطوة 5 — تشغيل المُثبّت
افتح المتصفح على:
```
https://yourdomain.com/install.php
```
ستجد زر **Install** — اضغطه. خلال ثوانٍ سيتم:
- ✅ إنشاء الجداول
- ✅ إضافة مستخدم المدير
- ✅ إضافة جهات الاتصال الافتراضية
- ✅ إضافة فواتير تجريبية

### الخطوة 6 — حذف install.php (مهم للأمان!)
بعد نجاح التثبيت، **احذف** الملف `install.php` من السيرفر.

### الخطوة 7 — الدخول
افتح:
```
https://yourdomain.com/index.html
```
سجّل الدخول بـ:
- **Email:** `admin@cortexa-electronics.com`
- **Password:** `Cortexa@2024`

> 🔒 غيّر كلمة المرور فوراً بعد أول دخول!

---

## 🛠️ Troubleshooting — حل المشاكل

| المشكلة | الحل |
|---------|------|
| `Database connection failed` | راجع بيانات `db_host` / `db_name` / `db_user` / `db_pass` في `api/config.php` |
| الصفحة تفتح لكن API يعطي 404 | تأكد أن مجلد `api/` بجانب `index.html` |
| `500 Internal Server Error` | افتح `api/config.php` وضَع `'debug' => true` لرؤية الخطأ الحقيقي |
| اللوغو لا يظهر | ارفع الصورة في `assets/logo.png` |
| مشاكل صلاحيات المجلدات | علّم Hostinger "PHP Single" أو "PHP Multiple" في إعدادات PHP |

### تفعيل وضع التشخيص مؤقتاً
في `api/config.php`:
```php
'debug' => true,
```
يعرض هذا أخطاء PHP في الاستجابة. أعده إلى `false` بعد حل المشكلة.

---

## 🔐 Security Checklist

- [x] Bcrypt password hashing (`password_hash` / `password_verify`)
- [x] HTTP-only + SameSite=Lax session cookies
- [x] Session regeneration on login (anti-fixation)
- [x] PDO prepared statements (no SQL injection)
- [x] `.htaccess` blocks direct access to `config.php` and `database/`
- [x] Authentication required on every API endpoint
- [ ] **You must:** change the default password
- [ ] **You must:** delete `install.php` after install
- [ ] **You should:** enable HTTPS in hPanel (free Let's Encrypt)

---

## 💾 Backups / النسخ الاحتياطية

- اضغط زر **Download Backup Archive (ZIP)** في التطبيق → يحمّل كل الفواتير وجهات الاتصال كملف JSON
- من السيرفر: في hPanel → **Backups** → تنزيل نسخة احتياطية كاملة أسبوعياً

---

## 🧰 Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | Vanilla HTML / CSS / JS (no framework) |
| Charts/Export | jsPDF, xlsx (loaded from CDN) |
| Backend | PHP 7.4+ (no framework, plain PDO) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Auth | Server-side session cookies, bcrypt |
| Hosting | Hostinger shared (or any LAMP stack) |

---

## 📞 Support

- **Email:** mustafa@outternet.com.tr
- **WhatsApp:** +963 964 480 001
- **Web:** https://www.cortexa-electronics.com

---

Built with care for Cortexa Electronics — © 2024
