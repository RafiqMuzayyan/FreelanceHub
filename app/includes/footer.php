<?php

declare(strict_types=1);

$assetBase = $assetBase ?? app_url('assets');
?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="stack-sm">
          <a href="landing.html" class="brand">
            <span class="brand__mark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
            <span>FreelanceHub</span>
          </a>
          <p class="body-sm text-muted">Marketplace jasa freelance dengan alur Agreement terkunci, pembayaran DP &amp; pelunasan terverifikasi, serta penyelesaian transparan.</p>
          <p class="caption">Catatan: Seluruh tampilan adalah prototype UI statis dengan data dummy (tanpa backend/CRUD).</p>
        </div>
        <div>
          <h4>Jelajahi</h4>
          <ul class="footer-links">
            <li><a href="landing.html">Beranda</a></li>
            <li><a href="explore-services.html">Jelajahi Jasa</a></li>
            <li><a href="search-freelancers.html">Cari Freelancer</a></li>
            <li><a href="service-detail.html">Contoh Detail Jasa</a></li>
            <li><a href="freelancer-profile.html">Contoh Profil Freelancer</a></li>
          </ul>
        </div>
        <div>
          <h4>Informasi &amp; Kebijakan</h4>
          <ul class="footer-links">
            <li><a href="about.html">Tentang FreelanceHub</a></li>
            <li><a href="faq.html">FAQ &amp; Panduan Pengguna</a></li>
            <li><a href="terms.html">Terms &amp; Conditions</a></li>
            <li><a href="privacy.html">Privacy Policy</a></li>
          </ul>
        </div>
        <div>
          <h4>Preview Workspace</h4>
          <ul class="footer-links">
            <li><a href="../client/dashboard.html">Client Workspace (15 halaman)</a></li>
            <li><a href="../freelancer/dashboard.html">Freelancer Workspace (13 halaman)</a></li>
            <li><a href="../admin/dashboard.html">Admin Workspace (8 halaman)</a></li>
            <li><a href="../index.html">Daftar Entry &amp; Peta Halaman</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; 2026 FreelanceHub — Prototype UI Statis (Design Only)</span>
        <span>Bahasa Indonesia &bull; Data Dummy Statis</span>
      </div>
    </div>
  </footer>

  <div id="ui-preview-toast" class="toast-container is-hidden" role="status" aria-live="polite">
    <div class="toast">
      <span id="ui-preview-toast-msg">Contoh tampilan notifikasi: mode preview UI statis.</span>
      <button type="button" class="btn btn-sm btn-ghost" style="color:#FFFFFF;min-height:30px;" data-close-toast aria-label="Tutup notifikasi">Tutup</button>
    </div>
  </div>
  <script src="<?= e($assetBase) ?>/js/ui.js"></script>
</body>
</html>