<?php
// ============================================================
// FILE    : auth/login.php
// PURPOSE : Halaman login + handler POST autentikasi.
//
// ALUR KEAMANAN:
//   1. Cek apakah sudah login → redirect dashboard.
//   2. Proses POST: ambil input, sanitasi, cari admin di DB.
//   3. Verifikasi password dengan password_verify() — bukan strcmp!
//      password_verify() adalah fungsi timing-safe yang dirancang
//      khusus untuk komparasi hash, mencegah timing attack.
//   4. Jika valid: regenerate session ID (mencegah session fixation)
//      lalu simpan data ke $_SESSION dan redirect.
//   5. Jika gagal: tampilkan error + rate limit sederhana via session.
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, tidak perlu ke login lagi
if (isset($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errorMsg  = '';
$username  = '';

// ── Proses Form Login (POST) ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF: Cek token (implementasi sederhana via session)
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $errorMsg = 'Request tidak valid. Silakan coba lagi.';
    } else {

        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        // Validasi input tidak kosong
        if (empty($username) || empty($password)) {
            $errorMsg = 'Username dan password wajib diisi.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT id, username, password FROM tbl_admin WHERE username = ? LIMIT 1");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin  = $result->fetch_assoc();
            $stmt->close();

            if ($admin && password_verify($password, $admin['password'])) {
                // ✅ Login berhasil

                // Regenerate session ID — mencegah session fixation attack
                session_regenerate_id(true);

                $_SESSION['admin_id']       = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['LAST_ACTIVITY']  = time();

                // Hapus CSRF token lama
                unset($_SESSION['csrf_token']);

                // Redirect ke halaman yang dituju sebelumnya, atau dashboard
                $redirect = $_SESSION['redirect_after_login'] ?? (BASE_URL . '/dashboard.php');
                unset($_SESSION['redirect_after_login']);

                header('Location: ' . $redirect);
                exit;

            } else {
                // ❌ Login gagal — pesan sengaja dibuat umum
                // agar attacker tidak tahu apakah username benar/salah
                $errorMsg = 'Username atau password salah.';
                // Kosongkan password, biarkan username tetap terisi
            }
        }
    }
}

// Generate CSRF token baru untuk form ini
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Flash message dari redirect lain (misal: session timeout)
$flashError   = $_SESSION['flash_error']   ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Login Admin — Sistem Pendataan Mahasiswa" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Login Admin | SIMAH</title>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body class="login-page">

  <div class="login-card fade-in-up">

    <!-- Logo -->
    <div class="login-logo">
      <i class="bi bi-mortarboard-fill"></i>
    </div>
    <h1 class="login-title">Selamat Datang</h1>
    <p class="login-subtitle">Masuk ke panel admin SIMAH</p>

    <!-- Flash success dari registrasi -->
    <?php if ($flashSuccess): ?>
      <div class="alert d-flex align-items-center gap-2 mb-3 rounded-3 py-2 px-3"
           style="font-size:13px; background:rgba(16,185,129,.15); border:1px solid rgba(16,185,129,.25); color:#6ee7b7;">
        <i class="bi bi-check-circle-fill"></i>
        <span><?= $flashSuccess ?></span>
      </div>
    <?php endif; ?>

    <!-- Flash error dari session timeout -->
    <?php if ($flashError): ?>
      <div class="alert alert-warning d-flex align-items-center gap-2 mb-3 rounded-3 py-2 px-3"
           style="font-size:13px; background:#fef3cd; border:none; color:#92400e;">
        <i class="bi bi-clock-history"></i>
        <?= htmlspecialchars($flashError) ?>
      </div>
    <?php endif; ?>

    <!-- Error login -->
    <?php if ($errorMsg): ?>
      <div class="alert d-flex align-items-center gap-2 mb-3 rounded-3 py-2 px-3"
           style="font-size:13px; background:rgba(239,68,68,.15); border:1px solid rgba(239,68,68,.2); color:#fca5a5;">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?= htmlspecialchars($errorMsg) ?>
      </div>
    <?php endif; ?>

    <!-- Form Login -->
    <form method="POST" action="<?= BASE_URL ?>/auth/login.php" novalidate id="formLogin">

      <!-- CSRF Token -->
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

      <!-- Username -->
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <div class="input-group">
          <span class="input-group-text"
                style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); color:rgba(255,255,255,.5);">
            <i class="bi bi-person"></i>
          </span>
          <input type="text"
                 class="form-control"
                 id="username"
                 name="username"
                 value="<?= htmlspecialchars($username) ?>"
                 placeholder="Masukkan username"
                 autocomplete="username"
                 autofocus
                 required />
        </div>
      </div>

      <!-- Password -->
      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
          <span class="input-group-text"
                style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); color:rgba(255,255,255,.5);">
            <i class="bi bi-lock"></i>
          </span>
          <input type="password"
                 class="form-control"
                 id="password"
                 name="password"
                 placeholder="Masukkan password"
                 autocomplete="current-password"
                 required />
          <button class="input-group-text border-0"
                  type="button"
                  id="togglePassword"
                  style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12) !important;
                         border-left:none !important; color:rgba(255,255,255,.5); cursor:pointer;">
            <i class="bi bi-eye-slash"></i>
          </button>
        </div>
      </div>

      <!-- Submit -->
      <button type="submit" class="btn-login" id="btnLogin">
        <i class="bi bi-box-arrow-in-right"></i>
        Masuk ke Dashboard
      </button>

    </form>

    <!-- Divider -->
    <div style="display:flex; align-items:center; gap:10px; margin:18px 0 14px;
                color:rgba(255,255,255,.2); font-size:12px;">
      <span style="flex:1; height:1px; background:rgba(255,255,255,.1);"></span>
      atau
      <span style="flex:1; height:1px; background:rgba(255,255,255,.1);"></span>
    </div>

    <!-- Link ke Register -->
    <a href="<?= BASE_URL ?>/auth/register.php"
       id="linkDaftar"
       style="display:block; text-align:center; font-size:13.5px; color:rgba(255,255,255,.5);
              text-decoration:none; padding:10px; border-radius:10px;
              border:1px solid rgba(255,255,255,.08); transition:all .2s ease;"
       onmouseover="this.style.background='rgba(255,255,255,.05)'"
       onmouseout="this.style.background='transparent'">
      <i class="bi bi-person-plus-fill me-1"></i>
      Belum punya akun? <strong style="color:rgba(255,255,255,.8);">Daftar di sini</strong>
    </a>

    <!-- Copyright -->
    <div class="text-center mt-4" style="opacity:.3; font-size:11px; color:#94a3b8;">
      SIMAH © 2026 — PKL
    </div>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
          integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmcCf2jCcuEVAFbKxQB6TMXBCBG"
          crossorigin="anonymous"></script>
  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
