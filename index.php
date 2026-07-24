<?php
// ============================================================
// FILE    : index.php
// PURPOSE : Entry point aplikasi. Redirect user sesuai status login.
//           Menggunakan pola Front Controller ringan:
//           satu titik masuk, lalu routing sederhana.
// ============================================================

require_once __DIR__ . '/config/session.php';

if (isset($_SESSION['admin_id'])) {
    // Sudah login → ke dashboard
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    // Belum login → ke login
    header('Location: ' . BASE_URL . '/auth/login.php');
}

exit;
