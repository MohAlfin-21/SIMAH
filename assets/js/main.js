/**
 * FILE    : assets/js/main.js
 * PROJECT : SIMAH — Sistem Pendataan Mahasiswa
 * PURPOSE : Client-side interactivity & validation
 */

'use strict';

/* ============================================================
   SEARCH INPUT DEBOUNCE
   Menunda eksekusi fungsi pencarian saat user mengetik,
   agar tidak terlalu banyak request/filter saat tiap keystroke.
   Delay 350ms adalah sweet spot antara responsivitas & performa.
   ============================================================ */
function debounce(fn, delay) {
  let timer;
  return function(...args) {
    clearTimeout(timer);
    timer = setTimeout(() => fn.apply(this, args), delay);
  };
}

/* ============================================================
   CLIENT-SIDE FORM VALIDATION
   Dijalankan sebelum form di-submit untuk memberikan feedback
   instan kepada user tanpa perlu bolak-balik ke server.
   Server-side validation TETAP dilakukan di PHP (defense in depth).
   ============================================================ */
function validateMahasiswaForm(form) {
  let isValid = true;

  // Reset semua error state sebelum validasi ulang
  form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
  form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');

  const fields = {
    nama:       { el: form.querySelector('#nama'),       label: 'Nama', minLen: 3, maxLen: 100 },
    nim:        { el: form.querySelector('#nim'),        label: 'NIM',  minLen: 5, maxLen: 20  },
    id_jurusan: { el: form.querySelector('#id_jurusan'), label: 'Jurusan' },
    semester:   { el: form.querySelector('#semester'),   label: 'Semester' },
    email:      { el: form.querySelector('#email'),      label: 'Email', isEmail: true },
    no_hp:      { el: form.querySelector('#no_hp'),      label: 'No. HP', isPhone: true, optional: true },
  };

  const showError = (el, msg) => {
    el.classList.add('is-invalid');
    const feedback = el.nextElementSibling;
    if (feedback && feedback.classList.contains('invalid-feedback')) {
      feedback.textContent = msg;
    }
    isValid = false;
  };

  for (const [key, cfg] of Object.entries(fields)) {
    if (!cfg.el) continue;
    const val = cfg.el.value.trim();

    // Wajib isi (kecuali optional)
    if (!cfg.optional && !val) {
      showError(cfg.el, `${cfg.label} wajib diisi.`);
      continue;
    }

    if (cfg.optional && !val) continue; // Skip validasi lanjutan jika kosong & opsional

    // Panjang minimum
    if (cfg.minLen && val.length < cfg.minLen) {
      showError(cfg.el, `${cfg.label} minimal ${cfg.minLen} karakter.`);
      continue;
    }

    // Panjang maksimum
    if (cfg.maxLen && val.length > cfg.maxLen) {
      showError(cfg.el, `${cfg.label} maksimal ${cfg.maxLen} karakter.`);
      continue;
    }

    // Validasi email (regex sederhana)
    if (cfg.isEmail) {
      const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRe.test(val)) {
        showError(cfg.el, 'Format email tidak valid (contoh: nama@domain.com).');
        continue;
      }
    }

    // Validasi nomor HP (hanya angka, minimal 9 digit)
    if (cfg.isPhone) {
      const phoneRe = /^[0-9+\-\s]{9,20}$/;
      if (!phoneRe.test(val)) {
        showError(cfg.el, 'No. HP hanya boleh berisi angka (9–20 digit).');
        continue;
      }
    }
  }

  return isValid;
}

/* ============================================================
   DELETE CONFIRMATION MODAL
   Memanggil modal konfirmasi Bootstrap sebelum DELETE,
   daripada menggunakan confirm() bawaan browser yang
   tampilannya tidak konsisten antar browser.
   ============================================================ */
function confirmDelete(id, nama, nim) {
  const modal = document.getElementById('modalDeleteConfirm');
  if (!modal) return;

  // Update konten modal dengan data mahasiswa yang akan dihapus
  const modalName = modal.querySelector('#deleteStudentName');
  const modalNim  = modal.querySelector('#deleteStudentNim');
  const deleteBtn = modal.querySelector('#btnConfirmDelete');

  if (modalName) modalName.textContent = nama;
  if (modalNim)  modalNim.textContent  = nim;
  if (deleteBtn) {
    deleteBtn.href = `?action=delete&id=${encodeURIComponent(id)}`;
  }

  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
}

/* ============================================================
   DOCUMENT READY — Inisialisasi semua event listener
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {

  // ── Form Validation ──
  const mahasiswaForm = document.getElementById('formMahasiswa');
  if (mahasiswaForm) {
    mahasiswaForm.addEventListener('submit', function (e) {
      if (!validateMahasiswaForm(this)) {
        e.preventDefault(); // Cegah submit jika ada error
        // Scroll ke field pertama yang error
        const firstError = this.querySelector('.is-invalid');
        if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstError.focus();
        }
      }
    });
  }

  // ── Search Input Debounce ──
  const searchInput = document.getElementById('searchInput');
  if (searchInput) {
    // Simpan nilai awal agar bisa deteksi perubahan
    searchInput.addEventListener('input', debounce(function () {
      // Reset ke halaman 1 saat search berubah
      const pageInput = document.getElementById('pageHidden');
      if (pageInput) pageInput.value = 1;

      // Submit form search secara otomatis
      const searchForm = document.getElementById('formSearch');
      if (searchForm) searchForm.submit();
    }, 350));
  }

  // ── NIM: Hanya angka ──
  const nimInput = document.getElementById('nim');
  if (nimInput) {
    nimInput.addEventListener('input', function () {
      this.value = this.value.replace(/[^0-9]/g, '');
    });
  }

  // ── No HP: Hanya angka dan + ──
  const hpInput = document.getElementById('no_hp');
  if (hpInput) {
    hpInput.addEventListener('input', function () {
      this.value = this.value.replace(/[^0-9+\-\s]/g, '');
    });
  }

  // ── Aktifkan semua tooltips Bootstrap ──
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
  });

  // ── Highlight active nav di sidebar ──
  // (Sudah ditangani server-side via $activePage, ini hanya fallback)

  // ── Password toggle di login ──
  const togglePass = document.getElementById('togglePassword');
  const passInput  = document.getElementById('password');
  if (togglePass && passInput) {
    togglePass.addEventListener('click', function () {
      const isText = passInput.type === 'text';
      passInput.type = isText ? 'password' : 'text';
      this.innerHTML = isText
        ? '<i class="bi bi-eye"></i>'
        : '<i class="bi bi-eye-slash"></i>';
    });
  }

});
