<?php

declare(strict_types=1);

$activeFreelancerMenu = $activeFreelancerMenu ?? '';
$assetBase = $assetBase ?? app_url('assets');
?>
      </main>
    </div>
  </div>

  <nav class="mobile-bottom-nav" aria-label="Navigasi cepat mobile">
    <a href="dashboard.html" class="mobile-bottom-nav__item<?= $activeFreelancerMenu === 'dashboard' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span>
    </a>
    <a href="my-services.html" class="mobile-bottom-nav__item<?= $activeFreelancerMenu === 'services' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg><span>Jasa</span>
    </a>
    <a href="incoming-orders.php" class="mobile-bottom-nav__item<?= $activeFreelancerMenu === 'orders' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span>Pesanan</span>
    </a>
    <a href="earnings-payout-history.html" class="mobile-bottom-nav__item<?= $activeFreelancerMenu === 'earnings' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Payout</span>
    </a>
  </nav>

  <div id="ui-preview-toast" class="toast-container is-hidden" role="status" aria-live="polite">
    <div class="toast">
      <span id="ui-preview-toast-msg">Notifikasi</span>
      <button type="button" class="btn btn-sm btn-ghost" style="color:#FFFFFF;min-height:30px;" data-close-toast aria-label="Tutup notifikasi">Tutup</button>
    </div>
  </div>
  <script src="<?= e($assetBase) ?>/js/ui.js"></script>
</body>
</html>