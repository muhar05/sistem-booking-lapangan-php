<?php
declare(strict_types=1);
?>
  </main>

  <footer class="app-footer">
    <div class="footer-inner">
      <span><?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?></span>
      <span>&copy; <?= date('Y') ?></span>
    </div>
  </footer>
</div>

<dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-dialog-title" closedby="any">
  <div class="dialog-body">
    <div class="dialog-icon-wrap" aria-hidden="true">
      <i data-lucide="alert-triangle" class="icon icon-lg"></i>
    </div>
    <div>
      <h2 id="confirm-dialog-title" class="dialog-title">Konfirmasi penghapusan</h2>
      <p id="confirm-dialog-message" class="dialog-message">Data yang dihapus tidak dapat dikembalikan.</p>
    </div>
  </div>
  <form method="dialog" class="dialog-actions">
    <button type="submit" value="cancel" class="btn btn-secondary" autofocus>Batal</button>
    <button type="submit" value="confirm" class="btn btn-danger-solid">Ya, hapus</button>
  </form>
</dialog>

<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js" defer></script>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
