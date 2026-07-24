<?php
// ============================================================
// FILE    : config/database.php
// PURPOSE : Konfigurasi koneksi ke MariaDB menggunakan MySQLi OOP.
//
// ALASAN PILIH MySQLi (bukan PDO):
//   - Native ke MySQL/MariaDB, overhead lebih rendah.
//   - Mendukung prepared statement untuk mencegah SQL Injection.
//   - Sesuai dengan stack PHP Native tanpa framework.
//
// KEAMANAN:
//   - File ini DILINDUNGI oleh config/.htaccess (Deny from all),
//     sehingga tidak bisa diakses langsung via browser.
//   - Kredensial sebaiknya dipindah ke .env di produksi nyata.
// ============================================================

// ── KREDENSIAL LOKAL (XAMPP) ─────────────────────────────────
// Gunakan ini saat development di localhost/XAMPP
define('DB_HOST',    'localhost');
define('DB_USER',    'root');         // Default XAMPP: root
define('DB_PASS',    '');             // Default XAMPP: kosong
define('DB_NAME',    'db_mahasiswa');
define('DB_CHARSET', 'utf8mb4');

// ── KREDENSIAL PRODUCTION (Ubuntu Server) ────────────────────
// Ganti define di atas dengan ini saat deploy ke server:
// define('DB_USER', 'pkl_user');
// define('DB_PASS', 'PklPass@2025');

/**
 * Membuat dan mengembalikan koneksi MySQLi singleton.
 * Pola singleton dipakai agar koneksi dibuat hanya SEKALI per request,
 * menghindari overhead buka-tutup koneksi berkali-kali.
 *
 * @return mysqli
 */
function getDB(): mysqli
{
    static $conn = null; // Static variable = nilai persisten selama 1 request PHP

    if ($conn === null) {
        // Buat koneksi baru
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        // Cek error koneksi
        if ($conn->connect_errno) {
            // Di produksi: log error, jangan tampilkan detail ke browser
            error_log('[DB ERROR] ' . $conn->connect_error);
            http_response_code(500);
            die('<h3 style="color:red;font-family:sans-serif;">Koneksi database gagal. Hubungi administrator.</h3>');
        }

        // Set charset — PENTING untuk mencegah encoding bug & SQL injection via multibyte
        $conn->set_charset(DB_CHARSET);

        // Set timezone MariaDB sesuai aplikasi
        $conn->query("SET time_zone = '+07:00'");
    }

    return $conn;
}
