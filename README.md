# SIMAH — Sistem Pendataan Mahasiswa

> **Proyek PKL 2026**: Aplikasi web CRUD data mahasiswa berbasis PHP Native, Apache2, MariaDB, dan Bootstrap 5.
> Dideploy di Ubuntu Server 24.04 LTS di atas Proxmox VE 8.

---

## 📋 Daftar Isi

1. [Deskripsi Proyek](#deskripsi-proyek)
2. [Kredensial Default](#kredensial-default)
3. [Struktur Folder](#struktur-folder)
4. [Fitur Aplikasi](#fitur-aplikasi)
5. [Stack Teknologi](#stack-teknologi)
6. [Skema Database & ERD](#skema-database--erd)
7. [Alur Keamanan](#alur-keamanan)
8. [Cara Menjalankan (Deployment)](#cara-menjalankan-deployment)
9. [Alur CRUD](#alur-crud)
10. [Troubleshooting](#troubleshooting)

---

## 📌 Deskripsi Proyek

SIMAH (Sistem Pendataan Mahasiswa) adalah aplikasi web manajemen data mahasiswa yang dibangun sebagai proyek PKL 2026. Tujuan proyek ini adalah membuktikan pemahaman tentang:

- Alur deployment server Linux (Ubuntu Server + Proxmox VE)
- Konfigurasi web server (Apache2 + VirtualHost)
- Pengelolaan database relasional (MariaDB + InnoDB)
- Pengembangan web PHP Native dengan pola arsitektur MVC sederhana
- Penerapan standar keamanan web (OWASP Top 10)

---

## 🔑 Kredensial Default

| Field        | Nilai             |
|--------------|-------------------|
| Login Admin  | `admin`           |
| Password     | `admin`           |
| Database     | `db_mahasiswa`    |
| DB User      | `pkl_user`        |
| DB Password  | `PklPass@2025`    |
| IP Server VM | `192.168.1.100`   |

> ⚠️ **Ganti semua kredensial di atas sebelum digunakan di lingkungan produksi nyata.**

---

## 📁 Struktur Folder

```
project/
├── assets/
│   ├── css/
│   │   └── style.css           # CSS custom: design tokens, sidebar, cards, login, tabel
│   └── js/
│       └── main.js             # Validasi form client-side, debounce search, modal delete
│
├── config/
│   ├── .htaccess               # Deny from all — blokir akses browser ke folder ini
│   ├── database.php            # Koneksi MySQLi singleton (getDB())
│   └── session.php             # Konfigurasi sesi aman + idle timeout 30 menit
│
├── includes/
│   ├── auth_check.php          # Middleware guard: redirect ke login jika belum autentikasi
│   ├── header.php              # HTML <head>, Bootstrap CSS, Google Fonts, Navbar
│   ├── sidebar.php             # Sidebar desktop + Offcanvas mobile, active state
│   └── footer.php              # Bootstrap JS bundle, custom JS, auto-dismiss alert
│
├── auth/
│   ├── login.php               # Halaman login + handler POST: bcrypt, CSRF, session
│   └── logout.php              # Hancurkan sesi secara aman + hapus cookie
│
├── index.php                   # Entry point: redirect ke dashboard atau login
├── dashboard.php               # Statistik: total mahasiswa, jurusan, semester aktif
├── mahasiswa.php               # CRUD lengkap: list, add, edit, delete, search, pagination
├── users.php                   # Manajemen akun admin: create & delete (single-role)
└── README.md                   # Dokumentasi proyek ini
```

---

## ✨ Fitur Aplikasi

### 🔐 Autentikasi
- Login admin via form dengan validasi server-side
- Password di-hash menggunakan **bcrypt** (`password_hash()` + `password_verify()`)
- Proteksi **CSRF** dengan token di setiap form POST
- Pencegahan **session fixation** dengan `session_regenerate_id(true)` setelah login
- **Session idle timeout** otomatis 30 menit (logout paksa jika tidak aktif)
- Cookie sesi dengan flag `HttpOnly` dan `SameSite=Strict`
- Logout aman: menghapus data sesi server + cookie browser

### 📊 Dashboard
- **3 Kartu Statistik**: Total Mahasiswa, Total Jurusan, Jumlah Semester Aktif
- **Tabel Mahasiswa Terbaru**: 5 data terakhir yang ditambahkan
- **Distribusi per Jurusan**: progress bar visual jumlah mahasiswa tiap jurusan

### 👥 Data Mahasiswa (CRUD Lengkap)
| Operasi | Cara Akses |
|---------|-----------|
| **Read** (tampil list) | `GET /mahasiswa.php` |
| **Create** (tambah) | `GET /mahasiswa.php?action=add` → form → `POST ?action=store` |
| **Update** (edit) | `GET /mahasiswa.php?action=edit&id=X` → form → `POST ?action=update&id=X` |
| **Delete** (hapus) | Klik tombol hapus → modal konfirmasi → `GET ?action=delete&id=X` |

**Fitur tambahan di list mahasiswa:**
- **Search** berdasarkan Nama atau NIM (debounce 350ms)
- **Pagination** 10 data per halaman dengan navigasi smart (elipsis)
- **Modal konfirmasi delete** (tidak pakai `alert()` bawaan browser)
- **Flash message** sukses/error dengan auto-dismiss 5 detik
- Tabel responsive (scrollable di mobile)

### 👤 Manajemen User *(Baru — 2026)*
Halaman `users.php` memungkinkan admin mengelola akun administrator sistem:

| Operasi | Keterangan |
|---------|------------|
| **Create** | Buat akun admin baru dengan validasi username & password |
| **Read** | Tampilkan daftar semua akun administrator |
| **Delete** | Hapus akun admin (tidak bisa hapus akun yang sedang login) |

> **Single-Role System**: Semua user yang dibuat otomatis berstatus **Administrator** dengan akses penuh. Tidak ada hierarki role dalam sistem ini.

**Fitur keamanan Manajemen User:**
- Validasi username: 3–50 karakter, hanya `[a-zA-Z0-9_]`
- Password minimal 6 karakter + konfirmasi real-time
- Cek duplikasi username sebelum insert
- **Self-delete protection**: Tidak bisa menghapus akun sendiri
- CSRF token terpisah (`csrf_token_users`) untuk form ini
- Password di-hash bcrypt sebelum disimpan ke DB

### ✅ Validasi
- **Client-side (JavaScript)**: feedback instan sebelum submit form
- **Server-side (PHP)**: validasi ulang di server meski JS dimatikan
- **Database level**: `UNIQUE` constraint NIM & Email, `CHECK` semester 1–8, `FOREIGN KEY`

---

## 🛠️ Stack Teknologi

| Layer       | Teknologi                                | Alasan Dipilih |
|-------------|------------------------------------------|----------------|
| **OS**      | Ubuntu Server 24.04 LTS                  | LTS = dukungan 5 tahun, stabil untuk server |
| **VM Host** | Proxmox VE 8                             | Hypervisor open-source, ideal untuk lab/PKL |
| **Web**     | Apache2 + mod_php + mod_rewrite          | Native PHP support, mudah konfigurasi .htaccess |
| **Backend** | PHP 8.x Native (tanpa framework)         | Memahami dasar PHP murni tanpa abstraksi framework |
| **DB**      | MariaDB 10.x — InnoDB — utf8mb4          | Fork MySQL, InnoDB mendukung FK & transaction ACID |
| **Driver**  | MySQLi OOP + Prepared Statement          | Native MySQL, ringan, aman dari SQL Injection |
| **CSS**     | Bootstrap 5.3 + Custom CSS (design token)| Responsive grid, komponen siap pakai |
| **Icons**   | Bootstrap Icons 1.11                     | Set ikon resmi Bootstrap, SVG ringan |
| **Font**    | Google Fonts — Inter                     | Tipografi modern, legible di layar |
| **JS**      | Vanilla JavaScript (ES6+)                | Tanpa jQuery/framework, ringan & cepat |

---

## 🗄️ Skema Database & ERD

### Diagram ERD

```
┌──────────────────┐        ┌──────────────────────┐        ┌─────────────────┐
│   tbl_admin      │        │   tbl_mahasiswa       │        │   tbl_jurusan   │
├──────────────────┤        ├──────────────────────┤        ├─────────────────┤
│ id (PK, AI)      │        │ id (PK, AI)           │        │ id (PK, AI)     │
│ username (UQ)    │        │ nama                  │  N:1   │ kode_jurusan(UQ)│
│ password (bcrypt)│        │ nim (UQ)              │◄───────│ nama_jurusan(UQ)│
│ created_at       │        │ id_jurusan (FK) ──────┘        │ created_at      │
└──────────────────┘        │ semester (1–8)        │        └─────────────────┘
                            │ email (UQ)            │
                            │ no_hp                 │
                            │ created_at            │
                            │ updated_at (auto)     │
                            └──────────────────────┘
```

**Relasi**: `tbl_mahasiswa.id_jurusan → tbl_jurusan.id`
- **ON DELETE RESTRICT**: Jurusan tidak bisa dihapus jika masih ada mahasiswa terdaftar
- **ON UPDATE CASCADE**: Jika `id` jurusan berubah, FK di tabel mahasiswa ikut terupdate

### Deskripsi Tabel

**`tbl_admin`** — Akun administrator sistem
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | ID unik admin |
| `username` | VARCHAR(50), UNIQUE | Username untuk login |
| `password` | VARCHAR(255) | Hash bcrypt dari password |
| `created_at` | TIMESTAMP | Waktu akun dibuat |

**`tbl_jurusan`** — Master data jurusan (lookup table)
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | ID unik jurusan |
| `kode_jurusan` | VARCHAR(10), UNIQUE | Kode singkat (TI, SI, dll.) |
| `nama_jurusan` | VARCHAR(100), UNIQUE | Nama lengkap jurusan |
| `created_at` | TIMESTAMP | Waktu data dibuat |

**`tbl_mahasiswa`** — Data utama mahasiswa
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | ID unik mahasiswa |
| `nama` | VARCHAR(100) | Nama lengkap |
| `nim` | VARCHAR(20), UNIQUE | Nomor Induk Mahasiswa |
| `id_jurusan` | INT UNSIGNED, FK | Referensi ke `tbl_jurusan.id` |
| `semester` | TINYINT UNSIGNED | Nilai 1–8 (CHECK constraint) |
| `email` | VARCHAR(100), UNIQUE | Alamat email |
| `no_hp` | VARCHAR(20), NULL | Nomor HP (opsional) |
| `created_at` | TIMESTAMP | Waktu data ditambahkan |
| `updated_at` | TIMESTAMP ON UPDATE | Diisi otomatis saat UPDATE |

---

## 🛡️ Alur Keamanan

```
User Input
    │
    ▼
[Client-side JS Validation]  ← Feedback cepat ke user
    │
    ▼
[CSRF Token Check]           ← Tolak request tanpa token valid
    │
    ▼
[PHP Server-side Validation] ← Validasi ulang (JS bisa dibypass)
    │
    ▼
[MySQLi Prepared Statement]  ← Cegah SQL Injection (parameterized query)
    │
    ▼
[Database Constraint]        ← UNIQUE, CHECK, FOREIGN KEY
    │
    ▼
[htmlspecialchars() Output]  ← Cegah XSS saat render ke HTML
```

### Tabel Mitigasi Keamanan

| Ancaman | Teknik | Implementasi |
|---------|--------|--------------|
| SQL Injection | Prepared Statement | `$stmt->bind_param()` di semua query DB |
| XSS | Output Encoding | `htmlspecialchars()` / fungsi `e()` di semua echo |
| CSRF | Synchronizer Token | `$_SESSION['csrf_token']` di tiap form POST |
| Session Fixation | ID Regeneration | `session_regenerate_id(true)` setelah login |
| Session Hijacking | Secure Cookie | `HttpOnly=1`, `SameSite=Strict`, `use_only_cookies=1` |
| Idle Session | Timeout Check | `$_SESSION['LAST_ACTIVITY']` + 1800 detik |
| Credential Leak | .htaccess Deny | `Require all denied` di folder `config/` |
| Plain Password | Bcrypt Hash | `password_hash(PASSWORD_BCRYPT)` + cost factor 12 |
| Info Disclosure | PHP Hardening | `expose_php=Off`, `display_errors=Off` |
| Dir Listing | Apache Option | `Options -Indexes` di VirtualHost |
| Self-delete Admin | Session Check | Bandingkan `delete_id` dengan `$_SESSION['admin_id']` |

---

## 🚀 Cara Menjalankan (Deployment)

### Prasyarat
- VM Ubuntu Server 24.04 LTS (berjalan di Proxmox VE 8)
- Static IP sudah dikonfigurasi via Netplan
- Apache2, MariaDB, PHP 8.x sudah terinstall

### Langkah Singkat

```bash
# 1. Install LAMP Stack
sudo apt update && sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql -y
sudo a2enmod rewrite && sudo systemctl restart apache2

# 2. Setup Database
sudo mysql -u root -p < db_mahasiswa.sql
sudo mysql -u root -p -e "
  CREATE USER 'pkl_user'@'localhost' IDENTIFIED BY 'PklPass@2025';
  GRANT ALL ON db_mahasiswa.* TO 'pkl_user'@'localhost';
  FLUSH PRIVILEGES;
"

# 3. Deploy File
sudo cp -r project/ /var/www/simah
sudo chown -R www-data:www-data /var/www/simah

# 4. Konfigurasi VirtualHost Apache
sudo nano /etc/apache2/sites-available/simah.conf
# (isi sesuai panduan deployment lengkap)
sudo a2ensite simah.conf && sudo a2dissite 000-default.conf
sudo systemctl reload apache2

# 5. Akses di browser
# http://192.168.1.100/
```

> 📄 Lihat panduan deployment lengkap A–Z (beserta penjelasan teknis setiap langkah) di file **`panduan_deployment.md`**.

---

## 🔄 Alur CRUD

### Data Mahasiswa

```
[Browser] ──GET /mahasiswa.php──────────────► [List Mahasiswa]
                                                    │
              ──GET ?action=add─────────────► [Form Tambah]
                                                    │ POST ?action=store
                                                    ▼
                                              [Validasi PHP]
                                                    │ Valid
                                                    ▼
                                              [INSERT DB] → Redirect + Flash ✓

              ──GET ?action=edit&id=X──────► [Form Edit] (pre-filled)
                                                    │ POST ?action=update&id=X
                                                    ▼
                                              [Validasi PHP]
                                                    │ Valid
                                                    ▼
                                              [UPDATE DB] → Redirect + Flash ✓

              ──[Klik Hapus]──────────────► [Modal Konfirmasi Bootstrap]
                                                    │ Konfirmasi
                                                    ▼
                                              GET ?action=delete&id=X
                                                    │
                                              [DELETE DB] → Redirect + Flash ✓
```

### Manajemen User

```
[Browser] ──GET /users.php──────────────────► [Daftar Admin + Form Tambah]
                                                    │
              ──POST action=create──────────► [Validasi PHP]
                                              (username, password, confirm)
                                                    │ Valid + Tidak Duplikat
                                                    ▼
                                              [INSERT tbl_admin] → Flash ✓

              ──[Klik Hapus]──────────────► [Modal Konfirmasi]
                                            (cek: bukan akun sendiri)
                                                    │ Konfirmasi
                                                    ▼
                                              POST action=delete
                                                    │
                                              [DELETE tbl_admin] → Flash ✓
```

---

## 🔍 Troubleshooting

| Masalah | Kemungkinan Penyebab | Solusi |
|---------|---------------------|--------|
| `403 Forbidden` di homepage | Permission file salah | `sudo chown -R www-data:www-data /var/www/simah` |
| `500 Internal Server Error` | Error PHP | `sudo tail -f /var/log/apache2/simah_error.log` |
| `404 Not Found` | VirtualHost belum aktif | `sudo a2ensite simah.conf && sudo systemctl reload apache2` |
| Koneksi DB gagal | Credentials atau user DB salah | Periksa `config/database.php`, cek user di MySQL |
| `.htaccess` tidak berfungsi | `mod_rewrite` belum aktif | `sudo a2enmod rewrite && sudo systemctl restart apache2` |
| Login selalu gagal | Hash password salah di DB | `php -r "echo password_hash('admin', PASSWORD_BCRYPT);"` lalu UPDATE di DB |
| Search tidak auto-submit | JS error | Buka DevTools browser (F12) → tab Console |
| Sidebar tidak muncul di mobile | JS Bootstrap belum load | Cek CDN Bootstrap JS di `includes/footer.php` |
| Gagal tambah user | Username sudah dipakai | Coba username berbeda; sistem cek UNIQUE constraint |
| Tombol hapus user tidak muncul | Akun yang ditampilkan = akun sendiri | Self-delete diblokir by design |

---

## 📝 Changelog

### v1.1.0 — Juli 2026
- ✅ **[NEW]** Halaman `users.php` — Manajemen akun administrator (Create, Read, Delete)
- ✅ **[NEW]** Menu **Manajemen User** di sidebar (desktop & mobile offcanvas)
- ✅ **[NEW]** Proteksi self-delete pada halaman manajemen user
- ✅ **[UPDATE]** Copyright footer & sidebar diperbarui ke **2026**
- ✅ **[UPDATE]** README diperbarui mencakup fitur manajemen user & alur CRUD baru

### v1.0.0 — 2025 (Rilis Awal)
- CRUD Data Mahasiswa lengkap (Create, Read, Update, Delete)
- Dashboard statistik
- Autentikasi admin dengan bcrypt + CSRF + session guard
- Deployment Ubuntu Server 24.04 + Apache2 + MariaDB

---

## 👤 Informasi Proyek

| Field | Detail |
|-------|--------|
| **Jenis** | Proyek PKL (Praktik Kerja Lapangan) |
| **Tujuan** | Bukti kompetensi deployment server & pengembangan web |
| **Stack** | Ubuntu 24.04 + Apache2 + MariaDB + PHP 8 Native + Bootstrap 5 |
| **Arsitektur** | MVC sederhana (tanpa framework) |
| **Tahun** | 2026 |

---

*SIMAH © 2026 — Proyek PKL*
