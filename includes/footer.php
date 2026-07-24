  </div><!-- /.content-inner -->
</main><!-- /.content-area -->

</div><!-- /.wrapper -->

<!-- ===== FOOTER BAR ===== -->
<footer class="app-footer">
  <div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center">
      <span>© <?= date('Y') ?> <strong>SIMAH</strong> — Sistem Pendataan Mahasiswa</span>
      <span class="text-muted small">
        PKL · Ubuntu Server 24.04 · Apache2 · MariaDB · PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?>
      </span>
    </div>
  </div>
</footer>

<!-- Bootstrap 5 JS Bundle (termasuk Popper.js) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmcCf2jCcuEVAFbKxQB6TMXBCBG"
        crossorigin="anonymous"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<!-- Flash message auto-dismiss via JS -->
<script>
  // Sembunyikan alert otomatis setelah 5 detik
  document.querySelectorAll('.alert-auto-dismiss').forEach(function(el) {
    setTimeout(function() {
      var alert = bootstrap.Alert.getOrCreateInstance(el);
      alert.close();
    }, 5000);
  });
</script>

</body>
</html>
