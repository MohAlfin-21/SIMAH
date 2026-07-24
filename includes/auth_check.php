<?php
// ============================================================
// FILE    : includes/auth_check.php
// PURPOSE : Guard/middleware untuk halaman yang memerlukan login.
//
// Cara pakai: require_once di BARIS PERTAMA setiap halaman protected.
// Jika user belum login, redirect ke login page.
// Ini memastikan tidak ada halaman yang bisa diakses tanpa autentikasi.
// ============================================================

require_once __DIR__ . '/../config/session.php';

if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
    // Simpan URL yang dituju agar setelah login bisa redirect kembali
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/dashboard.php';

    header('Location: ' . BASE_URL . '/auth/login.php');
    exit; // PENTING: exit setelah redirect agar PHP tidak lanjut eksekusi
}
