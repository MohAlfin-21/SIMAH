<?php
// ============================================================
// FILE    : users.php
// PURPOSE : Manajemen akun admin (Create / Read / Delete).
//           Karena sistem bersifat single-role, setiap user
//           yang dibuat otomatis berstatus Administrator.
// ============================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$pageTitle  = 'Manajemen User';
$activePage = 'users';

$db = getDB();

$successMsg = '';
$errorMsg   = '';

// ── CSRF Token ──────────────────────────────────────────────
if (empty($_SESSION['csrf_token_users'])) {
    $_SESSION['csrf_token_users'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token_users'];

// ── Proses POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $csrfToken) {
        $errorMsg = 'Request tidak valid. Silakan muat ulang halaman.';
    } else {

        $action = $_POST['action'] ?? '';

        // ── Tambah User ──────────────────────────────────────
        if ($action === 'create') {
            $newUsername = trim($_POST['new_username'] ?? '');
            $newPassword = trim($_POST['new_password'] ?? '');
            $newConfirm  = trim($_POST['new_confirm']  ?? '');

            if (empty($newUsername) || empty($newPassword) || empty($newConfirm)) {
                $errorMsg = 'Semua field wajib diisi.';
            } elseif (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
                $errorMsg = 'Username harus 3–50 karakter.';
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $newUsername)) {
                $errorMsg = 'Username hanya boleh berisi huruf, angka, dan underscore.';
            } elseif (strlen($newPassword) < 6) {
                $errorMsg = 'Password minimal 6 karakter.';
            } elseif ($newPassword !== $newConfirm) {
                $errorMsg = 'Konfirmasi password tidak cocok.';
            } else {
                // Cek username duplikat
                $stmtCheck = $db->prepare("SELECT id FROM tbl_admin WHERE username = ? LIMIT 1");
                $stmtCheck->bind_param('s', $newUsername);
                $stmtCheck->execute();
                $stmtCheck->store_result();

                if ($stmtCheck->num_rows > 0) {
                    $errorMsg = 'Username sudah digunakan. Pilih username lain.';
                } else {
                    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                    $stmtIns = $db->prepare("INSERT INTO tbl_admin (username, password) VALUES (?, ?)");
                    $stmtIns->bind_param('ss', $newUsername, $hashedPassword);
                    if ($stmtIns->execute()) {
                        $successMsg = "User <strong>" . htmlspecialchars($newUsername) . "</strong> berhasil dibuat.";
                        // Regenerate CSRF
                        $_SESSION['csrf_token_users'] = bin2hex(random_bytes(32));
                        $csrfToken = $_SESSION['csrf_token_users'];
                    } else {
                        $errorMsg = 'Gagal menyimpan user. Coba lagi.';
                    }
                    $stmtIns->close();
                }
                $stmtCheck->close();
            }
        }

        // ── Hapus User ───────────────────────────────────────
        if ($action === 'delete') {
            $deleteId = (int)($_POST['delete_id'] ?? 0);

            // Tidak boleh hapus diri sendiri
            if ($deleteId === (int)$_SESSION['admin_id']) {
                $errorMsg = 'Tidak dapat menghapus akun yang sedang login.';
            } elseif ($deleteId <= 0) {
                $errorMsg = 'ID user tidak valid.';
            } else {
                $stmtDel = $db->prepare("DELETE FROM tbl_admin WHERE id = ? LIMIT 1");
                $stmtDel->bind_param('i', $deleteId);
                if ($stmtDel->execute() && $stmtDel->affected_rows > 0) {
                    $successMsg = 'User berhasil dihapus.';
                } else {
                    $errorMsg = 'Gagal menghapus user atau user tidak ditemukan.';
                }
                $stmtDel->close();
            }
        }
    }
}

// ── Ambil daftar semua user ─────────────────────────────────
$usersResult = $db->query("SELECT id, username, created_at FROM tbl_admin ORDER BY created_at DESC");
$usersList   = $usersResult ? $usersResult->fetch_all(MYSQLI_ASSOC) : [];

// ── Render ──────────────────────────────────────────────────
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header fade-in-up">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item text-muted">Home</li>
      <li class="breadcrumb-item active" aria-current="page">Manajemen User</li>
    </ol>
  </nav>
  <h1 class="page-title">Manajemen User</h1>
  <p class="page-subtitle">Kelola akun administrator sistem SIMAH</p>
</div>

<!-- ===== FLASH MESSAGES ===== -->
<?php if ($successMsg): ?>
  <div class="alert alert-success alert-auto-dismiss alert-dismissible fade show d-flex align-items-center gap-2 mb-4 rounded-3"
       style="font-size:13.5px; background:rgba(16,185,129,.12); border:1px solid rgba(16,185,129,.25); color:#6ee7b7;" role="alert">
    <i class="bi bi-check-circle-fill"></i>
    <span><?= $successMsg ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"
            style="filter:invert(1);opacity:.5;"></button>
  </div>
<?php endif; ?>

<?php if ($errorMsg): ?>
  <div class="alert alert-dismissible fade show d-flex align-items-center gap-2 mb-4 rounded-3"
       style="font-size:13.5px; background:rgba(239,68,68,.12); border:1px solid rgba(239,68,68,.25); color:#fca5a5;" role="alert">
    <i class="bi bi-exclamation-circle-fill"></i>
    <span><?= htmlspecialchars($errorMsg) ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"
            style="filter:invert(1);opacity:.5;"></button>
  </div>
<?php endif; ?>

<!-- ===== TWO-COLUMN LAYOUT ===== -->
<div class="row g-4 fade-in-up">

  <!-- ── Kiri: Form Tambah User ── -->
  <div class="col-12 col-xl-4">
    <div class="content-card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom">
          <i class="bi bi-person-plus-fill text-primary"></i>
          Tambah User Baru
        </div>
      </div>
      <div class="card-body-custom">

        <!-- Info Role -->
        <div class="d-flex align-items-start gap-2 mb-4 p-3 rounded-3"
             style="background:rgba(79,70,229,.1); border:1px solid rgba(79,70,229,.2);">
          <i class="bi bi-info-circle-fill mt-1" style="color:#818cf8; flex-shrink:0;"></i>
          <div style="font-size:12.5px; color:#a5b4fc; line-height:1.5;">
            Sistem menggunakan <strong style="color:#c7d2fe;">single-role</strong>. Setiap user yang dibuat
            otomatis berstatus <strong style="color:#c7d2fe;">Administrator</strong> dengan akses penuh.
          </div>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/users.php" novalidate id="formCreateUser">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="create" />

          <!-- Username -->
          <div class="mb-3">
            <label for="new_username" class="form-label" style="font-size:13px; font-weight:600;">
              Username <span style="color:#ef4444;">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text"
                    style="background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); color:rgba(255,255,255,.4);">
                <i class="bi bi-person"></i>
              </span>
              <input type="text"
                     class="form-control"
                     id="new_username"
                     name="new_username"
                     placeholder="contoh: admin2"
                     autocomplete="off"
                     maxlength="50"
                     required />
            </div>
            <div class="form-text" style="font-size:11px; color:rgba(255,255,255,.3);">
              3–50 karakter, hanya huruf, angka, dan underscore (_).
            </div>
          </div>

          <!-- Password -->
          <div class="mb-3">
            <label for="new_password" class="form-label" style="font-size:13px; font-weight:600;">
              Password <span style="color:#ef4444;">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text"
                    style="background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); color:rgba(255,255,255,.4);">
                <i class="bi bi-lock"></i>
              </span>
              <input type="password"
                     class="form-control"
                     id="new_password"
                     name="new_password"
                     placeholder="Minimal 6 karakter"
                     autocomplete="new-password"
                     minlength="6"
                     required />
              <button class="input-group-text border-0" type="button" id="toggleNewPwd"
                      style="background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1) !important;
                             border-left:none !important; color:rgba(255,255,255,.4); cursor:pointer;">
                <i class="bi bi-eye-slash"></i>
              </button>
            </div>
          </div>

          <!-- Konfirmasi Password -->
          <div class="mb-4">
            <label for="new_confirm" class="form-label" style="font-size:13px; font-weight:600;">
              Konfirmasi Password <span style="color:#ef4444;">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text"
                    style="background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); color:rgba(255,255,255,.4);">
                <i class="bi bi-shield-lock"></i>
              </span>
              <input type="password"
                     class="form-control"
                     id="new_confirm"
                     name="new_confirm"
                     placeholder="Ulangi password"
                     autocomplete="new-password"
                     required />
            </div>
            <div id="confirmFeedback" class="form-text" style="font-size:11px; display:none;"></div>
          </div>

          <!-- Submit -->
          <button type="submit" class="btn w-100" id="btnCreateUser"
                  style="background: linear-gradient(135deg,#4f46e5,#7c3aed); color:#fff;
                         border:none; border-radius:10px; padding:10px 20px;
                         font-weight:600; font-size:14px; letter-spacing:.3px;
                         transition:all .2s ease; box-shadow:0 4px 15px rgba(79,70,229,.3);">
            <i class="bi bi-person-plus-fill me-2"></i>Buat Akun Admin
          </button>
        </form>

      </div>
    </div>
  </div>

  <!-- ── Kanan: Daftar User ── -->
  <div class="col-12 col-xl-8">
    <div class="content-card">
      <div class="card-header-custom">
        <div class="card-title-custom">
          <i class="bi bi-people-fill text-success"></i>
          Daftar Akun Administrator
        </div>
        <span class="badge rounded-pill"
              style="background:rgba(79,70,229,.2); color:#a5b4fc; font-size:11px; padding:5px 10px;">
          <?= count($usersList) ?> akun
        </span>
      </div>
      <div class="card-body-custom p-0">
        <?php if (empty($usersList)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-people"></i>
            <p>Belum ada data user.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table-custom w-100" id="tabelUsers">
              <thead>
                <tr>
                  <th style="width:50px;">#</th>
                  <th>Username</th>
                  <th>Role</th>
                  <th>Dibuat</th>
                  <th style="width:90px; text-align:center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($usersList as $i => $user): ?>
                  <tr>
                    <td class="text-muted" style="font-size:12px;"><?= $i + 1 ?></td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div class="avatar-circle" style="width:30px; height:30px; font-size:12px;">
                          <i class="bi bi-person-fill"></i>
                        </div>
                        <div>
                          <div class="fw-semibold" style="font-size:13.5px;">
                            <?= htmlspecialchars($user['username']) ?>
                          </div>
                          <?php if ((int)$user['id'] === (int)$_SESSION['admin_id']): ?>
                            <span style="font-size:10.5px; color:#818cf8; font-weight:500;">
                              <i class="bi bi-dot"></i>Anda (sedang login)
                            </span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span class="badge"
                            style="background:rgba(79,70,229,.15); color:#a5b4fc;
                                   border:1px solid rgba(79,70,229,.3);
                                   font-size:11.5px; padding:4px 10px; border-radius:6px; font-weight:500;">
                        <i class="bi bi-shield-fill-check me-1" style="font-size:10px;"></i>Administrator
                      </span>
                    </td>
                    <td class="text-muted" style="font-size:12px; white-space:nowrap;">
                      <?= date('d M Y', strtotime($user['created_at'])) ?>
                    </td>
                    <td style="text-align:center;">
                      <?php if ((int)$user['id'] !== (int)$_SESSION['admin_id']): ?>
                        <!-- Tombol Hapus -->
                        <button type="button"
                                class="btn btn-sm btn-hapus-user"
                                style="background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.25);
                                       color:#f87171; border-radius:7px; padding:4px 10px; font-size:12px;
                                       transition:all .2s ease;"
                                data-id="<?= (int)$user['id'] ?>"
                                data-username="<?= htmlspecialchars($user['username']) ?>"
                                title="Hapus user ini">
                          <i class="bi bi-trash3-fill"></i>
                        </button>
                      <?php else: ?>
                        <span class="text-muted" style="font-size:11px;">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div><!-- /.row -->

<!-- ===== MODAL KONFIRMASI HAPUS ===== -->
<div class="modal fade" id="modalHapusUser" tabindex="-1" aria-labelledby="modalHapusUserLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content"
         style="background:#1e2035; border:1px solid rgba(255,255,255,.08); border-radius:16px; box-shadow:0 25px 60px rgba(0,0,0,.5);">
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-3">
          <div style="width:44px; height:44px; border-radius:12px; background:rgba(239,68,68,.15);
                      display:flex; align-items:center; justify-content:center;">
            <i class="bi bi-trash3-fill" style="color:#f87171; font-size:18px;"></i>
          </div>
          <div>
            <h5 class="modal-title mb-0" id="modalHapusUserLabel"
                style="font-size:16px; font-weight:700; color:#f1f5f9;">Hapus User</h5>
            <p class="mb-0" style="font-size:12px; color:#64748b;">Tindakan ini tidak dapat dibatalkan</p>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Tutup"
                style="opacity:.4;"></button>
      </div>
      <div class="modal-body pt-3">
        <p style="font-size:14px; color:#94a3b8;">
          Anda yakin ingin menghapus akun
          <strong id="hapusUsernameText" style="color:#f1f5f9;"></strong>?
          User tidak akan bisa login setelah dihapus.
        </p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-sm" data-bs-dismiss="modal"
                style="background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1);
                       color:#94a3b8; border-radius:8px; padding:7px 16px; font-size:13px;">
          Batal
        </button>
        <form method="POST" action="<?= BASE_URL ?>/users.php" id="formHapusUser">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="delete" />
          <input type="hidden" name="delete_id" id="hapusDeleteId" value="" />
          <button type="submit" class="btn btn-sm"
                  style="background:linear-gradient(135deg,#dc2626,#ef4444); border:none; color:#fff;
                         border-radius:8px; padding:7px 16px; font-size:13px; font-weight:600;
                         box-shadow:0 4px 12px rgba(220,38,38,.3);">
            <i class="bi bi-trash3-fill me-1"></i>Ya, Hapus
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
// ── Toggle visibility password baru ───────────────────────────
document.getElementById('toggleNewPwd')?.addEventListener('click', function() {
  const inp = document.getElementById('new_password');
  const ico = this.querySelector('i');
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.className = 'bi bi-eye';
  } else {
    inp.type = 'password';
    ico.className = 'bi bi-eye-slash';
  }
});

// ── Validasi real-time konfirmasi password ─────────────────
const pwdInput  = document.getElementById('new_password');
const cfmInput  = document.getElementById('new_confirm');
const cfmFb     = document.getElementById('confirmFeedback');

function checkConfirm() {
  if (!cfmInput.value) { cfmFb.style.display = 'none'; return; }
  cfmFb.style.display = 'block';
  if (pwdInput.value === cfmInput.value) {
    cfmFb.textContent = '✓ Password cocok';
    cfmFb.style.color = '#34d399';
  } else {
    cfmFb.textContent = '✗ Password tidak cocok';
    cfmFb.style.color = '#f87171';
  }
}
pwdInput?.addEventListener('input', checkConfirm);
cfmInput?.addEventListener('input', checkConfirm);

// ── Modal hapus ────────────────────────────────────────────
document.querySelectorAll('.btn-hapus-user').forEach(function(btn) {
  btn.addEventListener('click', function() {
    const id       = this.dataset.id;
    const username = this.dataset.username;
    document.getElementById('hapusDeleteId').value    = id;
    document.getElementById('hapusUsernameText').textContent = '"' + username + '"';
    new bootstrap.Modal(document.getElementById('modalHapusUser')).show();
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
