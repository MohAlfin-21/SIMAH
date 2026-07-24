<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Sistem Pendataan Mahasiswa — Aplikasi manajemen data mahasiswa berbasis web." />
  <meta name="robots" content="noindex, nofollow" /><!-- Jangan diindex oleh mesin pencari -->
  <title><?= htmlspecialchars($pageTitle ?? 'Sistem Pendataan Mahasiswa') ?> | SIMAH</title>

  <!-- Bootstrap 5 CSS (CDN) — dipakai karena stabil, cepat, dan tidak perlu build tool -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous" />

  <!-- Bootstrap Icons — icon set resmi Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

  <!-- Google Fonts: Inter — tipografi modern, mudah dibaca di layar -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" />

  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
</head>
<body>

<!-- ===== TOP NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNavbar">
  <div class="container-fluid px-4">

    <!-- Brand / Logo -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/dashboard.php">
      <div class="brand-icon">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <span class="brand-text">SIMAH</span>
    </a>

    <!-- Hamburger untuk mobile -->
    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas"
            aria-label="Buka Menu">
      <i class="bi bi-list fs-4"></i>
    </button>

    <!-- Right side: user info & logout -->
    <div class="d-none d-lg-flex align-items-center ms-auto gap-3">
      <div class="d-flex align-items-center gap-2 text-white-50">
        <div class="avatar-circle">
          <i class="bi bi-person-fill"></i>
        </div>
        <div>
          <div class="small fw-semibold text-white">
            <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
          </div>
          <div class="tiny text-white-50">Administrator</div>
        </div>
      </div>
      <div class="vr opacity-25 mx-1" style="height:32px;"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-sm btn-outline-light btn-logout"
         id="btnLogout" onclick="return confirm('Yakin ingin logout?')">
        <i class="bi bi-box-arrow-right me-1"></i>Logout
      </a>
    </div>

  </div>
</nav>

<!-- ===== WRAPPER ===== -->
<div class="wrapper">
