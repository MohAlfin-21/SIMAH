<?php
// ============================================================
// FILE    : dashboard.php
// PURPOSE : Halaman ringkasan statistik sistem.
//
// Data diambil dengan 3 query COUNT() yang efisien,
// bukan dengan SELECT * lalu count di PHP — itu membuang
// bandwidth dan memori untuk data yang tidak diperlukan.
// ============================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── Ambil statistik dari DB ──────────────────────────────────
$db = getDB();

// Total mahasiswa
$r1    = $db->query("SELECT COUNT(*) AS total FROM tbl_mahasiswa");
$total = (int) $r1->fetch_assoc()['total'];
$r1->free();

// Total jurusan
$r2          = $db->query("SELECT COUNT(*) AS total FROM tbl_jurusan");
$totalJurusan = (int) $r2->fetch_assoc()['total'];
$r2->free();

// Semester aktif (semester yang memiliki mahasiswa terdaftar)
$r3             = $db->query("SELECT COUNT(DISTINCT semester) AS total FROM tbl_mahasiswa");
$totalSemester  = (int) $r3->fetch_assoc()['total'];
$r3->free();

// Mahasiswa terbaru (5 terakhir) untuk tabel preview
$recentResult = $db->query("
    SELECT m.nama, m.nim, j.nama_jurusan, m.semester, m.created_at
    FROM tbl_mahasiswa m
    JOIN tbl_jurusan j ON m.id_jurusan = j.id
    ORDER BY m.created_at DESC
    LIMIT 5
");
$recentList = $recentResult->fetch_all(MYSQLI_ASSOC);
$recentResult->free();

// Distribusi mahasiswa per jurusan (untuk insight)
$distResult = $db->query("
    SELECT j.nama_jurusan, COUNT(m.id) AS jumlah
    FROM tbl_jurusan j
    LEFT JOIN tbl_mahasiswa m ON j.id = m.id_jurusan
    GROUP BY j.id, j.nama_jurusan
    ORDER BY jumlah DESC
");
$distList = $distResult->fetch_all(MYSQLI_ASSOC);
$distResult->free();

// ── Render ──────────────────────────────────────────────────
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header fade-in-up">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item text-muted">Home</li>
      <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
    </ol>
  </nav>
  <h1 class="page-title">Dashboard</h1>
  <p class="page-subtitle">Ringkasan data Sistem Pendataan Mahasiswa</p>
</div>

<!-- ===== STAT CARDS ===== -->
<div class="row g-4 mb-4">

  <!-- Card: Total Mahasiswa -->
  <div class="col-12 col-sm-6 col-xl-4 fade-in-up fade-in-up-1">
    <div class="stat-card" style="--card-accent: #4f46e5;">
      <div class="stat-icon" style="background:#eef2ff; color:#4f46e5;">
        <i class="bi bi-people-fill"></i>
      </div>
      <div>
        <div class="stat-label">Total Mahasiswa</div>
        <div class="stat-value"><?= number_format($total) ?></div>
        <div class="stat-sub">Mahasiswa terdaftar</div>
      </div>
    </div>
  </div>

  <!-- Card: Total Jurusan -->
  <div class="col-12 col-sm-6 col-xl-4 fade-in-up fade-in-up-2">
    <div class="stat-card" style="--card-accent: #10b981;">
      <div class="stat-icon" style="background:#ecfdf5; color:#10b981;">
        <i class="bi bi-diagram-3-fill"></i>
      </div>
      <div>
        <div class="stat-label">Total Jurusan</div>
        <div class="stat-value"><?= number_format($totalJurusan) ?></div>
        <div class="stat-sub">Program studi aktif</div>
      </div>
    </div>
  </div>

  <!-- Card: Semester Aktif -->
  <div class="col-12 col-sm-6 col-xl-4 fade-in-up fade-in-up-3">
    <div class="stat-card" style="--card-accent: #f59e0b;">
      <div class="stat-icon" style="background:#fffbeb; color:#f59e0b;">
        <i class="bi bi-calendar2-check-fill"></i>
      </div>
      <div>
        <div class="stat-label">Semester Aktif</div>
        <div class="stat-value"><?= number_format($totalSemester) ?></div>
        <div class="stat-sub">Dari 8 semester tersedia</div>
      </div>
    </div>
  </div>

</div>

<!-- ===== BOTTOM ROW: Recent + Distribution ===== -->
<div class="row g-4 mb-4">

  <!-- Mahasiswa Terbaru -->
  <div class="col-12 col-xl-7 fade-in-up">
    <div class="content-card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom">
          <i class="bi bi-clock-history text-primary"></i>
          Mahasiswa Terbaru
        </div>
        <a href="<?= BASE_URL ?>/mahasiswa.php" class="btn btn-sm btn-outline-primary" style="font-size:12px; border-radius:6px;">
          Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <div class="card-body-custom p-0">
        <?php if (empty($recentList)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-inbox"></i>
            <p>Belum ada data mahasiswa.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table-custom w-100">
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>NIM</th>
                  <th>Jurusan</th>
                  <th>Smt</th>
                  <th>Terdaftar</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentList as $mhs): ?>
                  <tr>
                    <td>
                      <div class="fw-semibold" style="font-size:13.5px;">
                        <?= htmlspecialchars($mhs['nama']) ?>
                      </div>
                    </td>
                    <td>
                      <span class="nim-badge"><?= htmlspecialchars($mhs['nim']) ?></span>
                    </td>
                    <td>
                      <span class="jurusan-chip">
                        <?= htmlspecialchars($mhs['nama_jurusan']) ?>
                      </span>
                    </td>
                    <td>
                      <span class="semester-badge">
                        <i class="bi bi-bookmark-fill" style="font-size:9px;"></i>
                        <?= (int)$mhs['semester'] ?>
                      </span>
                    </td>
                    <td class="text-muted" style="font-size:12px; white-space:nowrap;">
                      <?= date('d M Y', strtotime($mhs['created_at'])) ?>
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

  <!-- Distribusi per Jurusan -->
  <div class="col-12 col-xl-5 fade-in-up">
    <div class="content-card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom">
          <i class="bi bi-bar-chart-fill text-success"></i>
          Distribusi per Jurusan
        </div>
      </div>
      <div class="card-body-custom">
        <?php
        $maxCount = max(array_column($distList, 'jumlah') ?: [1]);
        $colors   = ['#4f46e5','#10b981','#f59e0b','#06b6d4','#ec4899'];
        foreach ($distList as $i => $item):
            $pct   = $maxCount > 0 ? ($item['jumlah'] / $maxCount) * 100 : 0;
            $color = $colors[$i % count($colors)];
        ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span style="font-size:13px; font-weight:500; color: var(--text-primary);">
                <?= htmlspecialchars($item['nama_jurusan']) ?>
              </span>
              <span class="fw-bold" style="font-size:13px; color:<?= $color ?>;">
                <?= (int)$item['jumlah'] ?> mhs
              </span>
            </div>
            <div class="progress" style="height:7px; border-radius:99px; background:#f1f5f9;">
              <div class="progress-bar" role="progressbar"
                   style="width:<?= $pct ?>%; background:<?= $color ?>; border-radius:99px;
                          transition: width .8s cubic-bezier(.4,0,.2,1);"
                   aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
