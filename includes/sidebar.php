<?php
// ============================================================
// FILE    : includes/sidebar.php
// PURPOSE : Navigasi sidebar kiri + offcanvas mobile.
// Aktif menu ditentukan oleh variabel $activePage yang diset
// di masing-masing halaman sebelum include sidebar ini.
// ============================================================

// Helper: tentukan apakah menu ini aktif
function isActive(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}

$active = $activePage ?? '';
?>

<!-- ===== DESKTOP SIDEBAR ===== -->
<aside class="sidebar d-none d-lg-flex flex-column" id="desktopSidebar">

  <!-- Menu navigasi utama -->
  <nav class="sidebar-nav flex-grow-1 py-3">
    <ul class="nav flex-column gap-1 px-3">

      <!-- Dashboard -->
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/dashboard.php"
           class="nav-link sidebar-link <?= isActive('dashboard', $active) ?>"
           id="navDashboard">
          <i class="bi bi-speedometer2 nav-icon"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <!-- Divider label -->
      <li class="nav-item mt-2 mb-1">
        <span class="sidebar-label">DATA MASTER</span>
      </li>

      <!-- Data Mahasiswa -->
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/mahasiswa.php"
           class="nav-link sidebar-link <?= isActive('mahasiswa', $active) ?>"
           id="navMahasiswa">
          <i class="bi bi-people-fill nav-icon"></i>
          <span>Data Mahasiswa</span>
        </a>
      </li>

      <!-- Divider label -->
      <li class="nav-item mt-2 mb-1">
        <span class="sidebar-label">ADMINISTRASI</span>
      </li>

      <!-- Manajemen User -->
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/users.php"
           class="nav-link sidebar-link <?= isActive('users', $active) ?>"
           id="navUsers">
          <i class="bi bi-person-gear nav-icon"></i>
          <span>Manajemen User</span>
        </a>
      </li>

      <!-- Divider label -->
      <li class="nav-item mt-2 mb-1">
        <span class="sidebar-label">AKUN</span>
      </li>

      <!-- Logout -->
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/auth/logout.php"
           class="nav-link sidebar-link text-danger-subtle"
           id="navLogout"
           onclick="return confirm('Yakin ingin logout?')">
          <i class="bi bi-box-arrow-right nav-icon"></i>
          <span>Logout</span>
        </a>
      </li>

    </ul>
  </nav>

  <!-- Footer sidebar: info versi -->
  <div class="sidebar-footer px-4 py-3">
    <small class="text-muted">SIMAH v1.0.0</small><br>
    <small class="text-muted">PKL © 2026</small>
  </div>

</aside>

<!-- ===== MOBILE OFFCANVAS SIDEBAR ===== -->
<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1"
     id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
  <div class="offcanvas-header">
    <div class="d-flex align-items-center gap-2">
      <div class="brand-icon">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <h6 class="offcanvas-title brand-text mb-0" id="sidebarOffcanvasLabel">SIMAH</h6>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body p-0">
    <nav class="py-2">
      <ul class="nav flex-column gap-1 px-3">
        <li class="nav-item">
          <a href="<?= BASE_URL ?>/dashboard.php" class="nav-link sidebar-link <?= isActive('dashboard', $active) ?>">
            <i class="bi bi-speedometer2 nav-icon"></i><span>Dashboard</span>
          </a>
        </li>
        <li class="nav-item mt-2 mb-1"><span class="sidebar-label">DATA MASTER</span></li>
        <li class="nav-item">
          <a href="<?= BASE_URL ?>/mahasiswa.php" class="nav-link sidebar-link <?= isActive('mahasiswa', $active) ?>">
            <i class="bi bi-people-fill nav-icon"></i><span>Data Mahasiswa</span>
          </a>
        </li>
        <li class="nav-item mt-2 mb-1"><span class="sidebar-label">ADMINISTRASI</span></li>
        <li class="nav-item">
          <a href="<?= BASE_URL ?>/users.php" class="nav-link sidebar-link <?= isActive('users', $active) ?>">
            <i class="bi bi-person-gear nav-icon"></i><span>Manajemen User</span>
          </a>
        </li>
        <li class="nav-item mt-2 mb-1"><span class="sidebar-label">AKUN</span></li>
        <li class="nav-item">
          <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-link sidebar-link text-danger-subtle"
             onclick="return confirm('Yakin ingin logout?')">
            <i class="bi bi-box-arrow-right nav-icon"></i><span>Logout</span>
          </a>
        </li>
      </ul>
    </nav>
    <!-- User info di mobile -->
    <div class="px-4 py-3 mt-2 border-top border-secondary">
      <div class="d-flex align-items-center gap-2">
        <div class="avatar-circle"><i class="bi bi-person-fill"></i></div>
        <div>
          <div class="small fw-semibold text-white">
            <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?>
          </div>
          <div class="tiny text-muted">Administrator</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ===== CONTENT WRAPPER ===== -->
<main class="content-area">
  <div class="content-inner">
