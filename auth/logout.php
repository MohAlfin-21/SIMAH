<?php
// ============================================================
// FILE    : auth/logout.php
// PURPOSE : Menghancurkan sesi user secara aman.
//
// ALUR YANG BENAR untuk logout PHP:
//   1. session_unset()   — hapus semua variabel dari $_SESSION
//   2. session_destroy() — hapus data sesi dari server (file/memcache)
//   3. Hapus cookie PHPSESSID dari browser dengan set expired
//   4. Redirect ke login
//
// Tanpa langkah 3, cookie lama masih ada di browser.
// Jika pengguna lain memakai browser yang sama, sesi bisa dipakai lagi.
// ============================================================

require_once __DIR__ . '/../config/session.php';

// 1 & 2: Hancurkan sesi server-side
session_unset();
session_destroy();

// 3: Hapus cookie session dari browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',              // nilai kosong
        time() - 42000, // expire di masa lalu → browser langsung hapus
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 4: Redirect ke login
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
