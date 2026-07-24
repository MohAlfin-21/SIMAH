<?php
// ============================================================
// FILE    : mahasiswa.php
// PURPOSE : Halaman CRUD lengkap Data Mahasiswa.
//
// ARSITEKTUR (Controller + View dalam satu file, PHP Native):
//   - Semua logika bisnis (query, validasi) di bagian atas (Controller)
//   - Render HTML di bagian bawah (View)
//
// ALUR CRUD:
//   GET  /mahasiswa.php              → List mahasiswa (search + pagination)
//   GET  /mahasiswa.php?action=add   → Form tambah mahasiswa
//   POST /mahasiswa.php?action=store → Simpan mahasiswa baru
//   GET  /mahasiswa.php?action=edit&id=X  → Form edit mahasiswa
//   POST /mahasiswa.php?action=update&id=X → Update mahasiswa
//   GET  /mahasiswa.php?action=delete&id=X → Hapus mahasiswa
//
// KEAMANAN:
//   - Semua input user di-sanitasi dengan htmlspecialchars() saat render.
//   - Semua query menggunakan Prepared Statement — tidak ada string concat.
//   - Validasi server-side dijalankan SEBELUM menyentuh database.
//   - CSRF token di setiap form POST.
// ============================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$pageTitle  = 'Data Mahasiswa';
$activePage = 'mahasiswa';

$db = getDB();

// ── Helper: Sanitize output ──────────────────────────────────
function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

// ── Helper: Redirect with flash message ─────────────────────
function redirectWithFlash(string $url, string $type, string $msg): void {
    $_SESSION['flash_' . $type] = $msg;
    header('Location: ' . $url);
    exit;
}

// ── Helper: Validasi input mahasiswa ────────────────────────
function validateMahasiswaInput(array $data): array {
    $errors = [];

    $nama      = trim($data['nama'] ?? '');
    $nim       = trim($data['nim'] ?? '');
    $id_jurusan= (int)($data['id_jurusan'] ?? 0);
    $semester  = (int)($data['semester'] ?? 0);
    $email     = trim($data['email'] ?? '');
    $no_hp     = trim($data['no_hp'] ?? '');

    if (strlen($nama) < 3)          $errors['nama']       = 'Nama minimal 3 karakter.';
    if (strlen($nama) > 100)        $errors['nama']       = 'Nama maksimal 100 karakter.';
    if (!preg_match('/^[0-9]{5,20}$/', $nim))
                                    $errors['nim']        = 'NIM harus 5–20 digit angka.';
    if ($id_jurusan <= 0)           $errors['id_jurusan'] = 'Pilih jurusan yang valid.';
    if ($semester < 1 || $semester > 8)
                                    $errors['semester']   = 'Semester harus antara 1–8.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
                                    $errors['email']      = 'Format email tidak valid.';
    if (strlen($email) > 100)       $errors['email']      = 'Email maksimal 100 karakter.';
    if ($no_hp !== '' && !preg_match('/^[0-9+\-\s]{9,20}$/', $no_hp))
                                    $errors['no_hp']      = 'No. HP tidak valid (9–20 digit angka).';

    return $errors;
}

// ── Ambil daftar jurusan untuk dropdown ─────────────────────
$jurusanList = $db->query("SELECT id, kode_jurusan, nama_jurusan FROM tbl_jurusan ORDER BY nama_jurusan")->fetch_all(MYSQLI_ASSOC);

// ── Baca action dari query string ───────────────────────────
$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── Flash messages ──────────────────────────────────────────
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ============================================================
//  ACTION: STORE (tambah baru)
// ============================================================
if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (($_POST['csrf_token'] ?? '') !== $csrfToken) {
        redirectWithFlash('/mahasiswa.php', 'error', 'Token keamanan tidak valid. Coba lagi.');
    }

    $input  = $_POST;
    $errors = validateMahasiswaInput($input);

    if (empty($errors)) {
        $nama      = trim($input['nama']);
        $nim       = trim($input['nim']);
        $id_jurusan= (int)$input['id_jurusan'];
        $semester  = (int)$input['semester'];
        $email     = trim($input['email']);
        $no_hp     = trim($input['no_hp'] ?? '') ?: null;

        // Cek NIM duplikat
        $chk = $db->prepare("SELECT id FROM tbl_mahasiswa WHERE nim = ?");
        $chk->bind_param('s', $nim);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $errors['nim'] = 'NIM sudah digunakan oleh mahasiswa lain.';
        }
        $chk->close();

        // Cek Email duplikat
        $chk2 = $db->prepare("SELECT id FROM tbl_mahasiswa WHERE email = ?");
        $chk2->bind_param('s', $email);
        $chk2->execute();
        if ($chk2->get_result()->num_rows > 0) {
            $errors['email'] = 'Email sudah digunakan oleh mahasiswa lain.';
        }
        $chk2->close();
    }

    if (empty($errors)) {
        // Insert
        $stmt = $db->prepare("
            INSERT INTO tbl_mahasiswa (nama, nim, id_jurusan, semester, email, no_hp)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('ssiiss', $nama, $nim, $id_jurusan, $semester, $email, $no_hp);

        if ($stmt->execute()) {
            redirectWithFlash('/mahasiswa.php', 'success', "Mahasiswa <strong>{$nama}</strong> berhasil ditambahkan.");
        } else {
            redirectWithFlash('/mahasiswa.php', 'error', 'Gagal menyimpan data. Silakan coba lagi.');
        }
        $stmt->close();
    }

    // Ada errors — tampilkan form add lagi dengan data lama
    $action   = 'add';
    $formData = $input;

} // ── END STORE

// ============================================================
//  ACTION: UPDATE (edit)
// ============================================================
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    if (($_POST['csrf_token'] ?? '') !== $csrfToken) {
        redirectWithFlash('/mahasiswa.php', 'error', 'Token keamanan tidak valid. Coba lagi.');
    }

    $id     = (int)($_POST['id'] ?? 0);
    $input  = $_POST;
    $errors = validateMahasiswaInput($input);

    if ($id <= 0) {
        redirectWithFlash('/mahasiswa.php', 'error', 'ID mahasiswa tidak valid.');
    }

    if (empty($errors)) {
        $nama      = trim($input['nama']);
        $nim       = trim($input['nim']);
        $id_jurusan= (int)$input['id_jurusan'];
        $semester  = (int)$input['semester'];
        $email     = trim($input['email']);
        $no_hp     = trim($input['no_hp'] ?? '') ?: null;

        // Cek NIM duplikat (kecualikan diri sendiri)
        $chk = $db->prepare("SELECT id FROM tbl_mahasiswa WHERE nim = ? AND id != ?");
        $chk->bind_param('si', $nim, $id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) $errors['nim'] = 'NIM sudah digunakan mahasiswa lain.';
        $chk->close();

        // Cek Email duplikat
        $chk2 = $db->prepare("SELECT id FROM tbl_mahasiswa WHERE email = ? AND id != ?");
        $chk2->bind_param('si', $email, $id);
        $chk2->execute();
        if ($chk2->get_result()->num_rows > 0) $errors['email'] = 'Email sudah digunakan mahasiswa lain.';
        $chk2->close();
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE tbl_mahasiswa
            SET nama=?, nim=?, id_jurusan=?, semester=?, email=?, no_hp=?
            WHERE id=?
        ");
        $stmt->bind_param('ssiissi', $nama, $nim, $id_jurusan, $semester, $email, $no_hp, $id);

        if ($stmt->execute()) {
            redirectWithFlash('/mahasiswa.php', 'success', "Data mahasiswa <strong>{$nama}</strong> berhasil diperbarui.");
        } else {
            redirectWithFlash('/mahasiswa.php', 'error', 'Gagal memperbarui data. Silakan coba lagi.');
        }
        $stmt->close();
    }

    // Ada errors — tampilkan form edit lagi
    $action   = 'edit';
    $formData = $input;

} // ── END UPDATE

// ============================================================
//  ACTION: DELETE
// ============================================================
if ($action === 'delete' && $id > 0) {

    // Ambil nama untuk pesan konfirmasi
    $sel = $db->prepare("SELECT nama, nim FROM tbl_mahasiswa WHERE id = ?");
    $sel->bind_param('i', $id);
    $sel->execute();
    $mhsDel = $sel->get_result()->fetch_assoc();
    $sel->close();

    if (!$mhsDel) {
        redirectWithFlash('/mahasiswa.php', 'error', 'Data mahasiswa tidak ditemukan.');
    }

    $del = $db->prepare("DELETE FROM tbl_mahasiswa WHERE id = ?");
    $del->bind_param('i', $id);

    if ($del->execute()) {
        redirectWithFlash('/mahasiswa.php', 'success', "Mahasiswa <strong>{$mhsDel['nama']}</strong> (NIM: {$mhsDel['nim']}) berhasil dihapus.");
    } else {
        redirectWithFlash('/mahasiswa.php', 'error', 'Gagal menghapus data.');
    }
    $del->close();

} // ── END DELETE

// ============================================================
//  ACTION: EDIT — Ambil data mahasiswa yang akan diedit
// ============================================================
$editData = null;
if ($action === 'edit' && $id > 0 && !isset($formData)) {
    $sel = $db->prepare("SELECT * FROM tbl_mahasiswa WHERE id = ?");
    $sel->bind_param('i', $id);
    $sel->execute();
    $editData = $sel->get_result()->fetch_assoc();
    $sel->close();

    if (!$editData) {
        redirectWithFlash('/mahasiswa.php', 'error', 'Data mahasiswa tidak ditemukan.');
    }
    $formData = $editData;
}

// ============================================================
//  ACTION: LIST — Ambil semua mahasiswa (search + pagination)
// ============================================================
$perPage     = 10;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$searchQuery = trim($_GET['search'] ?? '');
$offset      = ($currentPage - 1) * $perPage;

if ($action === 'list') {
    if ($searchQuery !== '') {
        // Search by nama atau NIM
        $like = '%' . $db->real_escape_string($searchQuery) . '%';

        $countStmt = $db->prepare("
            SELECT COUNT(*) AS total FROM tbl_mahasiswa
            WHERE nama LIKE ? OR nim LIKE ?
        ");
        $countStmt->bind_param('ss', $like, $like);
        $countStmt->execute();
        $totalRows = (int)$countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();

        $dataStmt = $db->prepare("
            SELECT m.*, j.nama_jurusan, j.kode_jurusan
            FROM tbl_mahasiswa m
            JOIN tbl_jurusan j ON m.id_jurusan = j.id
            WHERE m.nama LIKE ? OR m.nim LIKE ?
            ORDER BY m.nama ASC
            LIMIT ? OFFSET ?
        ");
        $dataStmt->bind_param('ssii', $like, $like, $perPage, $offset);
    } else {
        $countResult = $db->query("SELECT COUNT(*) AS total FROM tbl_mahasiswa");
        $totalRows   = (int)$countResult->fetch_assoc()['total'];
        $countResult->free();

        $dataStmt = $db->prepare("
            SELECT m.*, j.nama_jurusan, j.kode_jurusan
            FROM tbl_mahasiswa m
            JOIN tbl_jurusan j ON m.id_jurusan = j.id
            ORDER BY m.nama ASC
            LIMIT ? OFFSET ?
        ");
        $dataStmt->bind_param('ii', $perPage, $offset);
    }

    $dataStmt->execute();
    $mahasiswaList = $dataStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $dataStmt->close();

    $totalPages = (int)ceil($totalRows / $perPage);
}

// ── Render ──────────────────────────────────────────────────
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header fade-in-up">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard.php" class="text-muted text-decoration-none">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Data Mahasiswa</li>
    </ol>
  </nav>
  <h1 class="page-title">Data Mahasiswa</h1>
  <p class="page-subtitle">Kelola data mahasiswa: tambah, edit, hapus, dan cari.</p>
</div>

<!-- ===== FLASH MESSAGES ===== -->
<?php if ($flashSuccess): ?>
  <div class="alert alert-custom alert-success-custom alert-dismissible fade show alert-auto-dismiss mb-4 fade-in-up" role="alert">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <span><?= $flashSuccess ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if ($flashError): ?>
  <div class="alert alert-custom alert-danger-custom alert-dismissible fade show alert-auto-dismiss mb-4 fade-in-up" role="alert">
    <i class="bi bi-exclamation-circle-fill fs-5"></i>
    <span><?= $flashError ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php // =====================================================
      //  FORM: TAMBAH / EDIT MAHASISWA
      // ===================================================== ?>
<?php if ($action === 'add' || $action === 'edit'): ?>

  <?php
    $isEdit     = ($action === 'edit');
    $formAction = $isEdit ? "?action=update&id={$id}" : '?action=store';
    $errMap     = $errors ?? [];
    $fd         = $formData ?? [];
  ?>

  <div class="content-card mb-4 fade-in-up">
    <div class="card-header-custom">
      <div class="card-title-custom">
        <i class="bi bi-<?= $isEdit ? 'pencil-square' : 'person-plus-fill' ?> text-primary"></i>
        <?= $isEdit ? 'Edit Data Mahasiswa' : 'Tambah Mahasiswa Baru' ?>
      </div>
      <a href="<?= BASE_URL ?>/mahasiswa.php" class="btn btn-sm btn-outline-secondary" style="font-size:12px; border-radius:6px;">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
      </a>
    </div>
    <div class="card-body-custom">
      <form method="POST" action="<?= e($formAction) ?>" novalidate id="formMahasiswa">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= $id ?>" />
        <?php endif; ?>

        <div class="row g-3">

          <!-- Nama -->
          <div class="col-12 col-md-6">
            <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errMap['nama']) ? 'is-invalid' : '' ?>"
                   id="nama" name="nama"
                   value="<?= e($fd['nama'] ?? '') ?>"
                   placeholder="Contoh: Andi Firmansyah"
                   maxlength="100" required />
            <div class="invalid-feedback"><?= e($errMap['nama'] ?? '') ?></div>
          </div>

          <!-- NIM -->
          <div class="col-12 col-md-6">
            <label for="nim" class="form-label">NIM <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= isset($errMap['nim']) ? 'is-invalid' : '' ?>"
                   id="nim" name="nim"
                   value="<?= e($fd['nim'] ?? '') ?>"
                   placeholder="Contoh: 2021010001"
                   maxlength="20" inputmode="numeric" required />
            <div class="invalid-feedback"><?= e($errMap['nim'] ?? '') ?></div>
          </div>

          <!-- Jurusan -->
          <div class="col-12 col-md-6">
            <label for="id_jurusan" class="form-label">Jurusan <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errMap['id_jurusan']) ? 'is-invalid' : '' ?>"
                    id="id_jurusan" name="id_jurusan" required>
              <option value="">-- Pilih Jurusan --</option>
              <?php foreach ($jurusanList as $j): ?>
                <option value="<?= $j['id'] ?>"
                  <?= ((int)($fd['id_jurusan'] ?? 0) === (int)$j['id']) ? 'selected' : '' ?>>
                  <?= e($j['kode_jurusan']) ?> – <?= e($j['nama_jurusan']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?= e($errMap['id_jurusan'] ?? '') ?></div>
          </div>

          <!-- Semester -->
          <div class="col-12 col-md-6">
            <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
            <select class="form-select <?= isset($errMap['semester']) ? 'is-invalid' : '' ?>"
                    id="semester" name="semester" required>
              <option value="">-- Pilih Semester --</option>
              <?php for ($s = 1; $s <= 8; $s++): ?>
                <option value="<?= $s ?>"
                  <?= ((int)($fd['semester'] ?? 0) === $s) ? 'selected' : '' ?>>
                  Semester <?= $s ?> <?= $s <= 2 ? '(Tahun 1)' : ($s <= 4 ? '(Tahun 2)' : ($s <= 6 ? '(Tahun 3)' : '(Tahun 4)')) ?>
                </option>
              <?php endfor; ?>
            </select>
            <div class="invalid-feedback"><?= e($errMap['semester'] ?? '') ?></div>
          </div>

          <!-- Email -->
          <div class="col-12 col-md-6">
            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control <?= isset($errMap['email']) ? 'is-invalid' : '' ?>"
                   id="email" name="email"
                   value="<?= e($fd['email'] ?? '') ?>"
                   placeholder="nama@domain.com"
                   maxlength="100" required />
            <div class="invalid-feedback"><?= e($errMap['email'] ?? '') ?></div>
          </div>

          <!-- No. HP -->
          <div class="col-12 col-md-6">
            <label for="no_hp" class="form-label">
              No. HP
              <span class="text-muted fw-normal">(Opsional)</span>
            </label>
            <input type="tel" class="form-control <?= isset($errMap['no_hp']) ? 'is-invalid' : '' ?>"
                   id="no_hp" name="no_hp"
                   value="<?= e($fd['no_hp'] ?? '') ?>"
                   placeholder="Contoh: 081234567890"
                   maxlength="20" />
            <div class="invalid-feedback"><?= e($errMap['no_hp'] ?? '') ?></div>
          </div>

          <!-- Submit buttons -->
          <div class="col-12 mt-2 d-flex gap-2">
            <button type="submit" class="btn-primary-custom" id="btnSubmitForm">
              <i class="bi bi-<?= $isEdit ? 'floppy-fill' : 'plus-circle-fill' ?>"></i>
              <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Mahasiswa' ?>
            </button>
            <a href="<?= BASE_URL ?>/mahasiswa.php" class="btn btn-light" style="border-radius: var(--radius-md); font-size:13.5px; padding:8px 18px;">
              <i class="bi bi-x-lg me-1"></i>Batal
            </a>
          </div>

        </div><!-- /.row -->
      </form>
    </div>
  </div>

<?php else: // ═══ ACTION: LIST ═══ ?>

  <!-- ===== TOOLBAR: Search + Tambah ===== -->
  <div class="content-card mb-4 fade-in-up">
    <div class="card-header-custom">
      <div class="card-title-custom">
        <i class="bi bi-table text-primary"></i>
        Daftar Mahasiswa
        <span class="badge rounded-pill ms-1"
              style="background:var(--primary-light); color:var(--primary); font-size:11px; font-weight:700;">
          <?= number_format($totalRows ?? 0) ?> data
        </span>
      </div>
      <a href="?action=add" class="btn-primary-custom" id="btnTambah">
        <i class="bi bi-plus-circle-fill"></i>
        Tambah Mahasiswa
      </a>
    </div>

    <!-- Search Form -->
    <div class="px-4 py-3 border-bottom" style="border-color: var(--border-color) !important;">
      <form method="GET" action="<?= BASE_URL ?>/mahasiswa.php" id="formSearch">
        <input type="hidden" name="page" value="1" id="pageHidden" />
        <div class="row g-2 align-items-center">
          <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="search-box">
              <i class="bi bi-search"></i>
              <input type="text"
                     class="form-control"
                     id="searchInput"
                     name="search"
                     value="<?= e($searchQuery) ?>"
                     placeholder="Cari nama atau NIM..."
                     autocomplete="off" />
            </div>
          </div>
          <?php if ($searchQuery): ?>
            <div class="col-auto">
              <a href="<?= BASE_URL ?>/mahasiswa.php" class="btn btn-sm btn-outline-secondary" style="border-radius:6px; font-size:13px;">
                <i class="bi bi-x-lg me-1"></i>Reset
              </a>
            </div>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- ===== TABEL DATA ===== -->
    <div class="card-body-custom p-0">
      <?php if (empty($mahasiswaList)): ?>
        <div class="empty-state">
          <i class="bi bi-people"></i>
          <p class="fw-semibold mb-1" style="color: var(--text-secondary);">
            <?= $searchQuery ? 'Tidak ada hasil untuk pencarian ini.' : 'Belum ada data mahasiswa.' ?>
          </p>
          <p style="font-size:13px;">
            <?= $searchQuery ? 'Coba kata kunci lain.' : 'Klik tombol "Tambah Mahasiswa" untuk memulai.' ?>
          </p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-custom w-100" id="tabelMahasiswa">
            <thead>
              <tr>
                <th style="width:48px; text-align:center;">#</th>
                <th>Nama Mahasiswa</th>
                <th>NIM</th>
                <th>Jurusan</th>
                <th style="text-align:center;">Semester</th>
                <th>Email</th>
                <th>No. HP</th>
                <th style="text-align:center; width:90px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $rowNum = $offset + 1;
              foreach ($mahasiswaList as $mhs):
              ?>
              <tr>
                <!-- Nomor urut -->
                <td style="text-align:center;">
                  <span class="row-number"><?= $rowNum++ ?></span>
                </td>

                <!-- Nama -->
                <td>
                  <div class="fw-semibold" style="font-size:13.5px;">
                    <?= e($mhs['nama']) ?>
                  </div>
                  <div class="tiny text-muted mt-1">
                    Ditambah <?= date('d M Y', strtotime($mhs['created_at'])) ?>
                  </div>
                </td>

                <!-- NIM -->
                <td>
                  <span class="nim-badge"><?= e($mhs['nim']) ?></span>
                </td>

                <!-- Jurusan -->
                <td>
                  <span class="jurusan-chip">
                    <i class="bi bi-building" style="font-size:10px;"></i>
                    <?= e($mhs['nama_jurusan']) ?>
                  </span>
                </td>

                <!-- Semester -->
                <td style="text-align:center;">
                  <span class="semester-badge">
                    <i class="bi bi-bookmark-fill" style="font-size:9px;"></i>
                    <?= (int)$mhs['semester'] ?>
                  </span>
                </td>

                <!-- Email -->
                <td>
                  <a href="mailto:<?= e($mhs['email']) ?>"
                     class="text-decoration-none"
                     style="font-size:13px; color: var(--primary);">
                    <?= e($mhs['email']) ?>
                  </a>
                </td>

                <!-- No. HP -->
                <td>
                  <span style="font-size:13px; color: var(--text-secondary);">
                    <?= $mhs['no_hp'] ? e($mhs['no_hp']) : '<span class="text-muted">—</span>' ?>
                  </span>
                </td>

                <!-- Aksi -->
                <td style="text-align:center;">
                  <div class="d-flex justify-content-center gap-1">
                    <!-- Edit -->
                    <a href="?action=edit&id=<?= $mhs['id'] ?>"
                       class="btn-action btn-action-edit"
                       data-bs-toggle="tooltip"
                       data-bs-title="Edit"
                       aria-label="Edit <?= e($mhs['nama']) ?>">
                      <i class="bi bi-pencil-fill"></i>
                    </a>

                    <!-- Delete -->
                    <button type="button"
                            class="btn-action btn-action-delete"
                            data-bs-toggle="tooltip"
                            data-bs-title="Hapus"
                            aria-label="Hapus <?= e($mhs['nama']) ?>"
                            onclick="confirmDelete(
                              <?= $mhs['id'] ?>,
                              '<?= addslashes(e($mhs['nama'])) ?>',
                              '<?= e($mhs['nim']) ?>'
                            )">
                      <i class="bi bi-trash3-fill"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- ===== PAGINATION ===== -->
        <?php if ($totalPages > 1): ?>
          <div class="px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2"
               style="border-top:1px solid var(--border-color);">

            <div class="text-muted" style="font-size:12.5px;">
              Menampilkan
              <strong><?= number_format($offset + 1) ?>–<?= number_format(min($offset + $perPage, $totalRows)) ?></strong>
              dari <strong><?= number_format($totalRows) ?></strong> mahasiswa
              <?= $searchQuery ? "untuk <em>\"" . e($searchQuery) . "\"</em>" : '' ?>
            </div>

            <nav aria-label="Navigasi halaman">
              <ul class="pagination pagination-custom mb-0 flex-wrap">

                <!-- Sebelumnya -->
                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                  <a class="page-link" href="?page=<?= $currentPage - 1 ?>&search=<?= urlencode($searchQuery) ?>">
                    <i class="bi bi-chevron-left"></i>
                  </a>
                </li>

                <?php
                // Tampilkan nomor halaman dengan window ±2 dari current
                $start = max(1, $currentPage - 2);
                $end   = min($totalPages, $currentPage + 2);

                if ($start > 1) {
                    echo '<li class="page-item"><a class="page-link" href="?page=1&search=' . urlencode($searchQuery) . '">1</a></li>';
                    if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                }

                for ($p = $start; $p <= $end; $p++): ?>
                  <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($searchQuery) ?>">
                      <?= $p ?>
                    </a>
                  </li>
                <?php endfor;

                if ($end < $totalPages) {
                    if ($end < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                    echo '<li class="page-item"><a class="page-link" href="?page=' . $totalPages . '&search=' . urlencode($searchQuery) . '">' . $totalPages . '</a></li>';
                }
                ?>

                <!-- Berikutnya -->
                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                  <a class="page-link" href="?page=<?= $currentPage + 1 ?>&search=<?= urlencode($searchQuery) ?>">
                    <i class="bi bi-chevron-right"></i>
                  </a>
                </li>

              </ul>
            </nav>
          </div>
        <?php endif; ?>

      <?php endif; ?>
    </div><!-- /.card-body-custom -->
  </div><!-- /.content-card -->

<?php endif; // END LIST ?>

<!-- ===================================================
     MODAL: Konfirmasi Hapus
     Digunakan oleh fungsi confirmDelete() di main.js.
     Lebih profesional & konsisten dibanding alert() browser.
     =================================================== -->
<div class="modal fade" id="modalDeleteConfirm" tabindex="-1" aria-labelledby="modalDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header" style="border-bottom:1px solid var(--border-color);">
        <h5 class="modal-title" id="modalDeleteTitle">
          <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Konfirmasi Hapus
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p style="font-size:14px; color: var(--text-secondary);">
          Yakin ingin menghapus mahasiswa:
        </p>
        <div class="p-3 rounded-3 mb-2" style="background:#fef2f2; border:1px solid #fecaca;">
          <div class="fw-bold text-danger" id="deleteStudentName">—</div>
          <div class="tiny text-muted mt-1">NIM: <span id="deleteStudentNim">—</span></div>
        </div>
        <p class="text-danger mb-0" style="font-size:12.5px;">
          <i class="bi bi-exclamation-circle me-1"></i>
          Tindakan ini <strong>tidak dapat dibatalkan</strong>.
        </p>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--border-color);">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal"
                style="border-radius:6px; font-size:13px;">
          <i class="bi bi-x-lg me-1"></i>Batal
        </button>
        <a href="#" class="btn btn-danger btn-sm" id="btnConfirmDelete"
           style="border-radius:6px; font-size:13px;">
          <i class="bi bi-trash3-fill me-1"></i>Ya, Hapus
        </a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
