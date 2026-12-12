<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Tentang FreelanceHub — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section">
      <div class="container stack-lg" style="max-width:860px;">
        <div class="stack-sm">
          <h1 class="h1">Tentang FreelanceHub</h1>
          <p class="body-sm text-muted">Platform marketplace jasa freelance berbasis web yang dirancang untuk menghadirkan kolaborasi yang jelas, aman, dan transparan antara Client dan Freelancer.</p>
        </div>

        <div class="card stack-md">
          <h2 class="h3">Tujuan Platform</h2>
          <p class="body-sm text-muted">
            FreelanceHub menghubungkan Client yang membutuhkan jasa digital dengan Freelancer profesional melalui alur kerja terstruktur: mulai dari pencarian jasa, diskusi via chat, penyusunan Agreement Form yang terkunci setelah disetujui, verifikasi pembayaran DP dan pelunasan oleh Admin, pengiriman preview serta hasil akhir, hingga ulasan setelah proyek selesai.
          </p>
        </div>

        <div class="grid grid-3">
          <div class="card stack-sm">
            <h3 class="h4">Satu Akun, Dua Peran</h3>
            <p class="body-sm text-muted">Setiap akun reguler otomatis dapat berperan sebagai Client dan dapat mengaktifkan Mode Freelancer kapan saja tanpa perlu membuat akun kedua.</p>
          </div>
          <div class="card stack-sm">
            <h3 class="h4">Agreement Terkunci</h3>
            <p class="body-sm text-muted">Ruang lingkup pekerjaan, estimasi waktu, harga total, dan DP (maksimal 50%) disepakati secara tertulis sebelum pengerjaan dimulai.</p>
          </div>
          <div class="card stack-sm">
            <h3 class="h4">Verifikasi Pembayaran</h3>
            <p class="body-sm text-muted">Bukti transfer DP dan pelunasan diverifikasi oleh Admin agar kedua pihak memiliki kepastian sebelum pengerjaan dan serah terima file final.</p>
          </div>
        </div>

        <div class="cluster-sm">
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-primary">Jelajahi Jasa</a>
          <a href="<?= e(app_url('pages/faq.php')) ?>" class="btn btn-outline">Baca FAQ</a>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
