<?php

declare(strict_types=1);

$activeAdminMenu = $activeAdminMenu ?? '';
$assetBase = $assetBase ?? app_url('assets');
?>
      </main>
    </div>
  </div>

  <nav class="mobile-bottom-nav" aria-label="Navigasi cepat mobile Admin">
    <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="mobile-bottom-nav__item<?= $activeAdminMenu === 'dashboard' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span>
    </a>
    <a href="<?= e(app_url('admin/payments.php')) ?>" class="mobile-bottom-nav__item<?= $activeAdminMenu === 'payments' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg><span>Pembayaran</span>
    </a>
    <a href="<?= e(app_url('admin/disputes.php')) ?>" class="mobile-bottom-nav__item<?= $activeAdminMenu === 'disputes' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><span>Sengketa</span>
    </a>
    <a href="<?= e(app_url('admin/withdrawals.php')) ?>" class="mobile-bottom-nav__item<?= $activeAdminMenu === 'withdrawals' ? ' is-active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg><span>Payout</span>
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
