<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Tentang FreelanceHub — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container" style="max-width:920px;">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>Tentang Kami</span>
        </nav>
        <div class="card stack-lg">
          <div>
            <span class="eyebrow">Tentang FreelanceHub</span>
            <h1 class="h1 mt-1">Transparansi Kesepakatan &amp; Pembayaran Bertahap</h1>
            <p class="lead mt-2">FreelanceHub dirancang untuk mempertemukan Client dan Freelancer melalui alur pesanan yang jelas sebelum pekerjaan dimulai.</p>
          </div>
          <div class="grid grid-2">
            <div class="card-muted stack-xs">
              <h2 class="h4">Manfaat bagi Client</h2>
              <p class="body-sm text-muted">Mendapatkan kejelasan ruang lingkup, deliverables, nominal DP, pelunasan, preview sebelum pelunasan, serta jatah maksimal 2 revisi minor sesuai Agreement.</p>
            </div>
            <div class="card-muted stack-xs">
              <h2 class="h4">Manfaat bagi Freelancer</h2>
              <p class="body-sm text-muted">Pekerjaan baru dimulai setelah DP diverifikasi Admin, scope terkunci di Agreement Form sehingga mencegah perubahan sepihak di luar kesepakatan, serta riwayat payout terstruktur.</p>
            </div>
          </div>
          <div class="alert alert-info">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div>
                <strong>Catatan Platform:</strong>
                <p class="body-sm text-muted">FreelanceHub menggunakan alur verifikasi transfer manual/simulasi oleh Admin untuk DP, pelunasan, dan payout Freelancer.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
