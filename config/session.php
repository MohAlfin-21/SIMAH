<?php
// ============================================================
// FILE    : config/session.php
// PURPOSE : Konfigurasi sesi PHP yang aman sebelum session_start().
//
// KEPUTUSAN TEKNIS:
//   - session.cookie_httponly = 1 : Cookie sesi tidak bisa dibaca
//     oleh JavaScript — mencegah serangan XSS cookie theft.
//   - session.cookie_samesite = Strict : Mencegah CSRF attack
//     dengan membatasi pengiriman cookie lintas-situs.
//   - session.use_strict_mode = 1 : Tolak session ID yang tidak
//     digenerate oleh server (mencegah session fixation attack).
//   - session.gc_maxlifetime = 1800 : Session dihapus server
//     setelah 30 menit tidak aktif (idle timeout).
// ============================================================

// Pastikan session belum dimulai sebelum kita set ini
if (session_status() === PHP_SESSION_NONE) {

    // Konfigurasi keamanan sesi
    ini_set('session.cookie_httponly',  '1');
    ini_set('session.use_strict_mode',  '1');
    ini_set('session.cookie_samesite',  'Strict');
    ini_set('session.gc_maxlifetime',   '1800');   // 30 menit
    ini_set('session.cookie_lifetime',  '0');      // Hapus cookie saat browser ditutup

    // Gunakan hanya cookie (bukan URL parameter) untuk session ID
    // Mencegah session hijacking via URL
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid',    '0');

    session_start();
}

// ============================================================
// SESSION TIMEOUT CHECK
// Jika sudah lebih dari SESSION_LIFETIME detik sejak aktivitas
// terakhir, hapus sesi dan paksa login ulang.
// ============================================================
define('SESSION_LIFETIME', 1800); // 30 menit

// ============================================================
// BASE_URL : Deteksi otomatis subfolder tempat project berjalan.
// Misal: jika project ada di /project/, BASE_URL = '/project'
// Jika di root htdocs, BASE_URL = ''
// Dipakai di seluruh aplikasi untuk path CSS, JS, dan redirect.
// ============================================================
if (!defined('BASE_URL')) {
    // Ambil direktori root project (satu level di atas config/)
    $projectRoot = str_replace('\\', '/', dirname(__DIR__));
    // Ambil document root server
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    // Hitung path relatif dari document root ke project
    $basePath = str_replace($docRoot, '', $projectRoot);
    define('BASE_URL', rtrim($basePath, '/'));
}

if (isset($_SESSION['LAST_ACTIVITY'])) {
    $idle = time() - $_SESSION['LAST_ACTIVITY'];

    if ($idle > SESSION_LIFETIME) {
        // Hancurkan seluruh data sesi
        session_unset();
        session_destroy();

        // Mulai sesi baru untuk menyimpan flash message
        session_start();
        $_SESSION['flash_error'] = 'Sesi Anda telah habis karena tidak aktif. Silakan login kembali.';

        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

// Perbarui timestamp aktivitas terakhir di setiap request
$_SESSION['LAST_ACTIVITY'] = time();
