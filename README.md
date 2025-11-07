# Sistem Informasi Brownies Premium

Sistem informasi website untuk brownies menggunakan PHP Native, CSS, JavaScript, dan MySQL dengan tema warna coklat yang modern dan menarik.

## Fitur

- ✅ Halaman depan untuk menampilkan produk brownies
- ✅ Panel admin untuk mengelola produk (CRUD)
- ✅ Desain modern dengan tema warna coklat
- ✅ Responsive design (mobile-friendly)
- ✅ Animasi dan interaktivitas dengan JavaScript
- ✅ Sistem login untuk admin

## Instalasi

### 1. Database Setup

1. Buka phpMyAdmin atau MySQL client
2. Import file `database/brownies_db.sql` ke database MySQL Anda
3. Atau jalankan SQL file tersebut melalui command line:
   ```sql
   mysql -u root -p < database/brownies_db.sql
   ```

### 2. Konfigurasi Database

Edit file `config/database.php` dan sesuaikan dengan setting database Anda:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'brownies_db');
```

### 3. Akses Website

- **Halaman Depan**: http://localhost/brownies/
- **Admin Panel**: http://localhost/brownies/admin/login.php

### 4. Login Admin

**Default Login:**
- Username: `admin`
- Password: `admin123`

> ⚠️ **Penting**: Setelah login pertama kali, segera ubah password untuk keamanan!

## Struktur File

```
brownies/
├── assets/
│   ├── css/
│   │   └── style.css          # Styling dengan tema coklat
│   └── js/
│       └── main.js            # JavaScript untuk interaktivitas
├── admin/
│   ├── index.php              # Dashboard admin
│   ├── login.php              # Halaman login admin
│   ├── create.php             # Tambah produk
│   ├── edit.php               # Edit produk
│   ├── delete.php             # Hapus produk
│   └── logout.php             # Logout admin
├── config/
│   └── database.php           # Konfigurasi koneksi database
├── database/
│   └── brownies_db.sql        # File SQL untuk database
└── index.php                  # Halaman depan website
```

## Fitur Panel Admin

- ✅ Lihat daftar semua produk
- ✅ Tambah produk baru
- ✅ Edit produk yang sudah ada
- ✅ Hapus produk
- ✅ Kelola stok dan harga
- ✅ Set status aktif/tidak aktif

## Teknologi yang Digunakan

- **Backend**: PHP Native
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Styling**: Custom CSS dengan tema coklat (#8B4513, #654321, #D2691E)

## Catatan

- Pastikan PHP dan MySQL sudah terinstall di server Anda
- Extensi MySQLi harus diaktifkan di PHP
- File upload untuk gambar produk dapat ditambahkan sesuai kebutuhan

## Support

Jika ada pertanyaan atau masalah, silakan hubungi developer.

---

**© 2024 Brownies Premium - Sistem Informasi**

