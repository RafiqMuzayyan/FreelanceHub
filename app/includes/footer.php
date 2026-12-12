<?php

declare(strict_types=1);

$assetBase = $assetBase ?? app_url('assets');
?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="stack-sm">
          <a href="<?= e(app_url('index.php')) ?>" class="brand">
            <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
            <span>FreelanceHub</span>
          </a>
          <p class="body-sm text-muted">Marketplace jasa freelance dengan alur Agreement terkunci, pembayaran DP &amp; pelunasan terverifikasi, serta penyelesaian pekerjaan yang transparan.</p>
        </div>
        <div>
          <h4>Jelajahi</h4>
          <ul class="footer-links">
            <li><a href="<?= e(app_url('index.php')) ?>">Beranda</a></li>
            <li><a href="<?= e(app_url('pages/explore-services.php')) ?>">Jelajahi Jasa</a></li>
            <li><a href="<?= e(app_url('pages/search-freelancers.php')) ?>">Cari Freelancer</a></li>
            <li><a href="<?= e(app_url('pages/faq.php')) ?>">Panduan &amp; FAQ</a></li>
          </ul>
        </div>
        <div>
          <h4>Informasi &amp; Kebijakan</h4>
          <ul class="footer-links">
            <li><a href="<?= e(app_url('pages/about.php')) ?>">Tentang FreelanceHub</a></li>
            <li><a href="<?= e(app_url('pages/terms.php')) ?>">Syarat &amp; Ketentuan</a></li>
            <li><a href="<?= e(app_url('pages/privacy.php')) ?>">Kebijakan Privasi</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> FreelanceHub. Dibuat oleh tim Kumar.</span>
        <span>Bahasa Indonesia &bull; IDR (Rp)</span>
      </div>
    </div>
  </footer>

  <div id="ui-preview-toast" class="toast-container is-hidden" role="status" aria-live="polite">
    <div class="toast">
      <span id="ui-preview-toast-msg">Notifikasi</span>
      <button type="button" class="btn btn-sm btn-ghost" style="color:#FFFFFF;min-height:30px;" data-close-toast aria-label="Tutup notifikasi">Tutup</button>
    </div>
  </div>
  <script src="<?= e($assetBase) ?>/js/ui.js"></script>
</body>
</html>