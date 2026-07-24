<?php
// ============================================================
// FILE    : auth/register.php
// PURPOSE : Halaman registrasi akun administrator baru.
//
// CATATAN SINGLE-ROLE:
//   Sistem ini menggunakan single-role. Setiap akun yang
//   dibuat melalui halaman ini otomatis berstatus Administrator
//   dengan akses penuh ke seluruh fitur aplikasi.
//
// ALUR:
//   1. Jika sudah login → redirect ke dashboard.
//   2. Validasi input (username, password, konfirmasi).
//   3. Cek duplikat username di DB.
//   4. Hash password dengan bcrypt lalu INSERT ke tbl_admin.
//   5. Tampilkan halaman sukses + countdown 3 detik → login.
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, tidak perlu daftar
if (isset($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$errorMsg      = '';
$registeredUser = '';  // username yang berhasil didaftarkan
$inputUser     = '';

// ── Generate CSRF Token ──────────────────────────────────────
if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_register'];

// ── Proses POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $csrfToken) {
        $errorMsg = 'Request tidak valid. Silakan muat ulang halaman.';
    } else {

        $inputUser  = trim($_POST['username']         ?? '');
        $inputPass  = trim($_POST['password']         ?? '');
        $inputConf  = trim($_POST['confirm_password'] ?? '');

        // ── Validasi Input ───────────────────────────────────
        if (empty($inputUser) || empty($inputPass) || empty($inputConf)) {
            $errorMsg = 'Semua field wajib diisi.';

        } elseif (strlen($inputUser) < 3 || strlen($inputUser) > 50) {
            $errorMsg = 'Username harus 3–50 karakter.';

        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $inputUser)) {
            $errorMsg = 'Username hanya boleh berisi huruf, angka, dan underscore (_).';

        } elseif (strlen($inputPass) < 6) {
            $errorMsg = 'Password minimal 6 karakter.';

        } elseif ($inputPass !== $inputConf) {
            $errorMsg = 'Konfirmasi password tidak cocok.';

        } else {
            $db = getDB();

            // Cek duplikat username
            $stmtCek = $db->prepare("SELECT id FROM tbl_admin WHERE username = ? LIMIT 1");
            $stmtCek->bind_param('s', $inputUser);
            $stmtCek->execute();
            $stmtCek->store_result();

            if ($stmtCek->num_rows > 0) {
                $errorMsg = 'Username sudah digunakan. Pilih username lain.';
            } else {
                // Hash password + simpan ke DB
                $hash    = password_hash($inputPass, PASSWORD_BCRYPT);
                $stmtIns = $db->prepare("INSERT INTO tbl_admin (username, password) VALUES (?, ?)");
                $stmtIns->bind_param('ss', $inputUser, $hash);

                if ($stmtIns->execute()) {
                    // Berhasil — tampilkan halaman sukses, countdown JS ke login
                    $registeredUser = $inputUser;
                    unset($_SESSION['csrf_register']);
                } else {
                    $errorMsg = 'Gagal menyimpan akun. Silakan coba lagi.';
                }
                $stmtIns->close();
            }
            $stmtCek->close();
        }
    }
}

$loginUrl = BASE_URL . '/auth/login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Daftar Akun Admin — Sistem Pendataan Mahasiswa" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Daftar Akun | SIMAH</title>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />

  <style>
    /* ── Login card sedikit lebih lebar ── */
    .login-card { max-width: 420px; }

    /* ── Password strength bar ── */
    .strength-bar-wrap {
      height: 4px; border-radius: 99px;
      background: rgba(255,255,255,.08);
      overflow: hidden; margin-top: 6px;
    }
    .strength-bar {
      height: 100%; border-radius: 99px;
      transition: width .35s ease, background .35s ease;
      width: 0%;
    }
    .strength-label { font-size: 11px; margin-top: 4px; font-weight: 500; }

    /* ── Divider ── */
    .divider-or {
      display: flex; align-items: center; gap: 10px;
      margin: 18px 0 14px; color: rgba(255,255,255,.2); font-size: 12px;
    }
    .divider-or::before, .divider-or::after {
      content: ''; flex: 1; height: 1px; background: rgba(255,255,255,.1);
    }

    /* ── Success screen ── */
    .success-screen {
      display: flex; flex-direction: column;
      align-items: center; text-align: center; padding: 10px 0 20px;
    }
    .success-icon-wrap {
      width: 80px; height: 80px; border-radius: 50%;
      background: rgba(16,185,129,.15);
      border: 2px solid rgba(16,185,129,.35);
      display: flex; align-items: center; justify-content: center;
      margin-bottom: 20px;
      animation: pulseGreen 2s infinite;
    }
    @keyframes pulseGreen {
      0%, 100% { box-shadow: 0 0 0 0 rgba(16,185,129,.3); }
      50%       { box-shadow: 0 0 0 14px rgba(16,185,129,0); }
    }

    /* ── Countdown ring ── */
    .countdown-ring { position: relative; width: 52px; height: 52px; margin: 16px auto; }
    .countdown-ring svg { transform: rotate(-90deg); }
    .countdown-ring circle.track { fill: none; stroke: rgba(255,255,255,.08); stroke-width: 3; }
    .countdown-ring circle.prog  { fill: none; stroke: #10b981; stroke-width: 3;
                                    stroke-linecap: round; transition: stroke-dashoffset .9s linear; }
    .countdown-number {
      position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
      font-size: 20px; font-weight: 800; color: #6ee7b7;
    }
  </style>
</head>
<body class="login-page">

<div class="login-card fade-in-up">

<?php if ($registeredUser): ?>
  <!-- ══════════════════════════════════════════════════════ -->
  <!-- HALAMAN SUKSES — tampil setelah register berhasil     -->
  <!-- ══════════════════════════════════════════════════════ -->

  <div class="success-screen">

    <!-- Ikon centang -->
    <div class="success-icon-wrap">
      <i class="bi bi-check-lg" style="font-size: 36px; color: #34d399;"></i>
    </div>

    <h2 style="font-size:22px; font-weight:800; color:#f1f5f9; margin-bottom:8px;">
      Akun Berhasil Dibuat!
    </h2>
    <p style="color:#94a3b8; font-size:14px; margin-bottom:4px;">
      Username <strong style="color:#a5b4fc;"><?= htmlspecialchars($registeredUser) ?></strong>
      telah terdaftar sebagai
    </p>
    <span class="badge mb-4"
          style="background:rgba(79,70,229,.2); color:#c7d2fe;
                 border:1px solid rgba(79,70,229,.35);
                 font-size:12px; padding:5px 14px; border-radius:8px;">
      <i class="bi bi-shield-fill-check me-1"></i>Administrator
    </span>

    <!-- Countdown ring -->
    <p style="color:#64748b; font-size:12.5px; margin-bottom:6px;">
      Mengalihkan ke halaman login dalam...
    </p>
    <div class="countdown-ring" id="cdRing">
      <svg width="52" height="52" viewBox="0 0 52 52">
        <circle class="track" cx="26" cy="26" r="22"/>
        <circle class="prog"  cx="26" cy="26" r="22"
                id="cdCircle"
                stroke-dasharray="138.2"
                stroke-dashoffset="0"/>
      </svg>
      <div class="countdown-number" id="cdNum">3</div>
    </div>

    <!-- Tombol langsung login -->
    <a href="<?= htmlspecialchars($loginUrl) ?>"
       class="btn w-100 mt-2"
       id="btnLangsung"
       style="background: linear-gradient(135deg,#10b981,#059669);
              border:none; color:#fff; border-radius:12px;
              padding:12px; font-size:15px; font-weight:700;
              letter-spacing:.3px;
              box-shadow:0 4px 20px rgba(16,185,129,.3);
              transition:all .2s ease;">
      <i class="bi bi-box-arrow-in-right me-2"></i>Login Sekarang
    </a>

  </div>

  <!-- Auto redirect dengan countdown JS -->
  <script>
    (function() {
      const circle   = document.getElementById('cdCircle');
      const numEl    = document.getElementById('cdNum');
      const total    = 138.2; // 2πr untuk r=22
      const duration = 3;     // detik
      let   left     = duration;

      // Set awal penuh
      circle.style.strokeDashoffset = '0';

      const tick = setInterval(function() {
        left--;
        numEl.textContent = left;
        // Kurangi panjang busur seiring countdown
        const offset = total * ((duration - left) / duration);
        circle.style.strokeDashoffset = offset;

        if (left <= 0) {
          clearInterval(tick);
          window.location.href = '<?= addslashes($loginUrl) ?>';
        }
      }, 1000);
    })();
  </script>

<?php else: ?>
  <!-- ══════════════════════════════════════════════════════ -->
  <!-- FORM REGISTRASI                                       -->
  <!-- ══════════════════════════════════════════════════════ -->

  <!-- Logo -->
  <div class="login-logo">
    <i class="bi bi-person-plus-fill"></i>
  </div>
  <h1 class="login-title">Buat Akun Baru</h1>
  <p class="login-subtitle">Daftar sebagai Administrator SIMAH</p>

  <!-- Info single-role -->
  <div class="d-flex align-items-start gap-2 mb-3 p-3 rounded-3"
       style="background:rgba(79,70,229,.12); border:1px solid rgba(79,70,229,.25);
              font-size:12px; color:#a5b4fc; line-height:1.5;">
    <i class="bi bi-shield-fill-check mt-1" style="flex-shrink:0;"></i>
    <span>Akun yang didaftarkan otomatis mendapat akses
      <strong style="color:#c7d2fe;">Administrator</strong> penuh.</span>
  </div>

  <!-- Error -->
  <?php if ($errorMsg): ?>
    <div class="alert d-flex align-items-center gap-2 mb-3 rounded-3 py-2 px-3"
         style="font-size:13px; background:rgba(239,68,68,.15);
                border:1px solid rgba(239,68,68,.2); color:#fca5a5;">
      <i class="bi bi-exclamation-circle-fill"></i>
      <?= htmlspecialchars($errorMsg) ?>
    </div>
  <?php endif; ?>

  <!-- Form -->
  <form method="POST" action="<?= BASE_URL ?>/auth/register.php" novalidate id="formRegister">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />

    <!-- Username -->
    <div class="mb-3">
      <label for="username" class="form-label">Username</label>
      <div class="input-group">
        <span class="input-group-text"
              style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); color:rgba(255,255,255,.5);">
          <i class="bi bi-person"></i>
        </span>
        <input type="text" class="form-control" id="username" name="username"
               value="<?= htmlspecialchars($inputUser) ?>"
               placeholder="Minimal 3 karakter"
               autocomplete="username" maxlength="50" autofocus required />
      </div>
      <div id="usernameFeedback" class="mt-1" style="font-size:11px; display:none;"></div>
    </div>

    <!-- Password -->
    <div class="mb-3">
      <label for="password" class="form-label">Password</label>
      <div class="input-group">
        <span class="input-group-text"
              style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); color:rgba(255,255,255,.5);">
          <i class="bi bi-lock"></i>
        </span>
        <input type="password" class="form-control" id="password" name="password"
               placeholder="Minimal 6 karakter"
               autocomplete="new-password" required />
        <button class="input-group-text border-0" type="button" id="togglePwd"
                style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12) !important;
                       border-left:none !important; color:rgba(255,255,255,.5); cursor:pointer;">
          <i class="bi bi-eye-slash"></i>
        </button>
      </div>
      <div class="strength-bar-wrap"><div class="strength-bar" id="strengthBar"></div></div>
      <div class="strength-label" id="strengthLabel" style="color:rgba(255,255,255,.3);">—</div>
    </div>

    <!-- Konfirmasi Password -->
    <div class="mb-4">
      <label for="confirm_password" class="form-label">Konfirmasi Password</label>
      <div class="input-group">
        <span class="input-group-text"
              style="background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); color:rgba(255,255,255,.5);">
          <i class="bi bi-shield-lock"></i>
        </span>
        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
               placeholder="Ulangi password"
               autocomplete="new-password" required />
      </div>
      <div id="confirmFeedback" class="mt-1" style="font-size:11px; display:none;"></div>
    </div>

    <!-- Submit -->
    <button type="submit" class="btn-login" id="btnRegister">
      <i class="bi bi-person-check-fill"></i>
      Daftar Sekarang
    </button>
  </form>

  <!-- Divider -->
  <div class="divider-or">atau</div>

  <!-- Link ke Login -->
  <a href="<?= BASE_URL ?>/auth/login.php" id="linkKeLogin"
     style="display:block; text-align:center; font-size:13.5px; color:rgba(255,255,255,.5);
            text-decoration:none; padding:10px; border-radius:10px;
            border:1px solid rgba(255,255,255,.08); transition:all .2s ease;"
     onmouseover="this.style.background='rgba(255,255,255,.05)'"
     onmouseout="this.style.background='transparent'">
    <i class="bi bi-box-arrow-in-right me-1"></i>
    Sudah punya akun? <strong style="color:rgba(255,255,255,.8);">Login di sini</strong>
  </a>

  <!-- Copyright -->
  <div class="text-center mt-4" style="opacity:.3; font-size:11px; color:#94a3b8;">
    SIMAH © 2026 — PKL
  </div>

<?php endif; ?>

</div><!-- /.login-card -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmcCf2jCcuEVAFbKxQB6TMXBCBG"
        crossorigin="anonymous"></script>

<?php if (!$registeredUser): ?>
<script>
// ── Toggle password visibility ─────────────────────────────
document.getElementById('togglePwd').addEventListener('click', function () {
  const inp = document.getElementById('password');
  const ico = this.querySelector('i');
  inp.type  = inp.type === 'password' ? 'text' : 'password';
  ico.className = inp.type === 'password' ? 'bi bi-eye-slash' : 'bi bi-eye';
});

// ── Password strength meter ────────────────────────────────
const pwdInput    = document.getElementById('password');
const strengthBar = document.getElementById('strengthBar');
const strengthLbl = document.getElementById('strengthLabel');

function calcStrength(val) {
  let s = 0;
  if (val.length >= 6)            s++;
  if (val.length >= 10)           s++;
  if (/[A-Z]/.test(val))          s++;
  if (/[0-9]/.test(val))          s++;
  if (/[^a-zA-Z0-9]/.test(val))  s++;
  return s;
}

pwdInput.addEventListener('input', function () {
  const map = [
    { pct: 0,   color: 'transparent', label: '—',            lc: 'rgba(255,255,255,.3)' },
    { pct: 20,  color: '#ef4444',     label: 'Sangat Lemah', lc: '#f87171' },
    { pct: 40,  color: '#f59e0b',     label: 'Lemah',        lc: '#fcd34d' },
    { pct: 60,  color: '#eab308',     label: 'Sedang',       lc: '#fde047' },
    { pct: 80,  color: '#22c55e',     label: 'Kuat',         lc: '#86efac' },
    { pct: 100, color: '#10b981',     label: 'Sangat Kuat',  lc: '#6ee7b7' },
  ];
  const m = map[calcStrength(this.value)] || map[0];
  strengthBar.style.width      = m.pct + '%';
  strengthBar.style.background = m.color;
  strengthLbl.textContent      = this.value.length ? m.label : '—';
  strengthLbl.style.color      = m.lc;
  checkConfirm();
});

// ── Konfirmasi password real-time ──────────────────────────
const cfmInput = document.getElementById('confirm_password');
const cfmFb    = document.getElementById('confirmFeedback');

function checkConfirm() {
  if (!cfmInput.value) { cfmFb.style.display = 'none'; return; }
  cfmFb.style.display = 'block';
  const ok = pwdInput.value === cfmInput.value;
  cfmFb.textContent = ok ? '✓ Password cocok' : '✗ Password tidak cocok';
  cfmFb.style.color = ok ? '#34d399' : '#f87171';
}
cfmInput.addEventListener('input', checkConfirm);

// ── Username real-time ─────────────────────────────────────
const userInput = document.getElementById('username');
const userFb    = document.getElementById('usernameFeedback');

userInput.addEventListener('input', function () {
  const v = this.value;
  if (!v) { userFb.style.display = 'none'; return; }
  userFb.style.display = 'block';
  if (v.length < 3) {
    userFb.textContent = '✗ Minimal 3 karakter';
    userFb.style.color = '#f87171';
  } else if (!/^[a-zA-Z0-9_]+$/.test(v)) {
    userFb.textContent = '✗ Hanya huruf, angka, dan underscore';
    userFb.style.color = '#f87171';
  } else {
    userFb.textContent = '✓ Username valid';
    userFb.style.color = '#34d399';
  }
});

// ── Block submit jika tidak valid ──────────────────────────
document.getElementById('formRegister').addEventListener('submit', function (e) {
  if (pwdInput.value !== cfmInput.value) {
    e.preventDefault();
    cfmFb.style.display = 'block';
    cfmFb.textContent   = '✗ Password tidak cocok';
    cfmFb.style.color   = '#f87171';
    cfmInput.focus();
  }
});
</script>
<?php endif; ?>

</body>
</html>
