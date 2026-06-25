# 🏢 Sistem HR — Panduan Instalasi
## VS Code + PHP 8 + MySQL 8

---

## 📁 Struktur Folder

```
hr/                          ← folder root proyek
├── config/
│   └── database.php         ← konfigurasi koneksi MySQL
├── auth/
│   ├── login.php            ← halaman login
│   ├── logout.php           ← proses logout
│   └── cek_login.php        ← proteksi halaman + cek izin
├── modul/                   ← modul-modul (karyawan, absensi, dll)
├── tools/
│   └── generate_password.php ← generator hash password (hapus setelah pakai)
├── dashboard.php            ← dashboard utama
└── hr_database.sql          ← file SQL untuk membuat database
```

---

## 🛠️ Kebutuhan Software

| Software | Versi | Download |
|----------|-------|----------|
| VS Code  | Terbaru | https://code.visualstudio.com |
| PHP      | 8.0+    | https://www.php.net/downloads |
| MySQL    | 8.0+    | https://dev.mysql.com/downloads |
| XAMPP    | Terbaru | https://www.apachefriends.org (opsional, paling mudah) |

---

## ⚡ Langkah Instalasi

### 1. Install XAMPP (cara paling mudah)
- Download dan install XAMPP
- Jalankan Apache dan MySQL dari XAMPP Control Panel
- Folder proyek taruh di: `C:\xampp\htdocs\hr\`

### 2. Buat Database
Buka browser → http://localhost/phpmyadmin
- Klik "New" → Beri nama `db_hr` → Klik "Create"
- Klik tab "Import" → Pilih file `hr_database.sql` → Klik "Go"

Atau lewat terminal MySQL:
```sql
mysql -u root -p
source /path/to/hr_database.sql
```

### 3. Sesuaikan Konfigurasi
Edit file `config/database.php`:
```php
define('DB_USER', 'root');    // username MySQL Anda
define('DB_PASS', '');        // password MySQL Anda (kosong kalau pakai XAMPP default)
```

### 4. Generate Password Akun
Buka browser: http://localhost/hr/tools/generate_password.php
- Salin query UPDATE yang muncul
- Jalankan di phpMyAdmin → tab SQL
- **HAPUS** file `tools/generate_password.php` setelah selesai!

### 5. Akses Aplikasi
Buka: http://localhost/hr/auth/login.php

---

## 🔑 Akun Default

| Username | Password     | Role        |
|----------|-------------|-------------|
| admin    | Admin@2024  | Super Admin |
| budi     | Budi@2024   | HR Manager  |
| siti     | Siti@2024   | Finance     |
| agus     | Agus@2024   | Karyawan    |

> **PENTING:** Ganti semua password setelah pertama kali login!

---

## 🔐 Kenapa Tidak Pakai MD5?

```
❌ MD5 (TIDAK AMAN):
   "password123" → 482c811da5d5b4bc6d497ffa98491e38
   Hash ini SELALU sama → mudah di-crack dengan tabel rainbow

✅ BCRYPT (AMAN):
   "password123" → $2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWi
   Hash ini BERBEDA setiap generate → tidak bisa di-crack
```

**Cara simpan password baru:**
```php
$hash = password_hash('password_baru', PASSWORD_BCRYPT);
// Simpan $hash ke database
```

**Cara cek saat login:**
```php
if (password_verify($input_dari_form, $hash_dari_database)) {
    // Password benar, lanjutkan login
}
```

---

## 🎯 Hak Akses Per Role

| Fitur                  | Super Admin | HR Manager | Finance | Karyawan |
|------------------------|:-----------:|:----------:|:-------:|:--------:|
| Lihat data karyawan    | ✅          | ✅         | ✅      | ❌       |
| Edit data karyawan     | ✅          | ✅         | ❌      | ❌       |
| Lihat & edit gaji      | ✅          | ❌         | ✅      | ❌       |
| Approve cuti           | ✅          | ✅         | ❌      | ❌       |
| Lihat laporan          | ✅          | ✅         | ✅      | ❌       |
| Kelola user & akses    | ✅          | ❌         | ❌      | ❌       |

---

## 🧩 Extension VS Code yang Disarankan

Install lewat Extensions panel (`Ctrl+Shift+X`):

1. **PHP Intelephense** — autocomplete & error PHP
2. **MySQL** (by Jun Han) — kelola database langsung dari VS Code
3. **PHP Debug** — debugging dengan Xdebug
4. **Auto Rename Tag** — untuk file HTML/PHP
5. **Prettier** — format kode otomatis

---

## ❓ Troubleshooting

**Error: koneksi database gagal**
→ Pastikan MySQL sudah berjalan di XAMPP
→ Cek username/password di `config/database.php`

**Error: session_start() already called**
→ Pastikan tidak ada spasi/karakter sebelum `<?php` di awal file

**Halaman terus redirect ke login**
→ Pastikan nama session konsisten: `$_SESSION['user_id']`
→ Cek `session_start()` ada di setiap file
