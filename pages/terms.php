<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Syarat & Ketentuan — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section">
      <div class="container stack-lg" style="max-width:860px;">
        <div class="stack-sm">
          <h1 class="h1">Syarat &amp; Ketentuan</h1>
          <p class="body-sm text-muted">Ketentuan penggunaan layanan marketplace FreelanceHub bagi Client dan Freelancer.</p>
        </div>

        <div class="card stack-md">
          <div>
            <h2 class="h4 mb-2">1. Akun Pengguna</h2>
            <p class="body-sm text-muted">Pengguna wajib memberikan informasi yang benar saat registrasi dan menjaga kerahasiaan kata sandi. Sesi login akan otomatis berakhir setelah 30 menit tidak aktif demi keamanan akun. Akun yang melanggar ketentuan dapat ditangguhkan (<em>suspended</em>) oleh Admin.</p>
          </div>

          <div>
            <h2 class="h4 mb-2">2. Layanan &amp; Portofolio</h2>
            <p class="body-sm text-muted">Freelancer bertanggung jawab atas keakuratan deskripsi, harga mulai, estimasi pengerjaan, dan keaslian karya portofolio yang diunggah. Layanan yang tidak aktif atau melanggar ketentuan dapat dinonaktifkan.</p>
          </div>

          <div>
            <h2 class="h4 mb-2">3. Agreement, Pembayaran, &amp; Revisi</h2>
            <p class="body-sm text-muted">Seluruh kesepakatan proyek wajib tercatat pada Agreement Form. Pembayaran DP (maksimal 50%) dan pelunasan diverifikasi oleh Admin. Pembatalan sebelum DP diverifikasi dapat dilakukan langsung, sedangkan pembatalan setelah DP diverifikasi akan ditinjau oleh Admin.</p>
          </div>

          <div>
            <h2 class="h4 mb-2">4. Sengketa &amp; Penyelesaian</h2>
            <p class="body-sm text-muted">Jika terjadi perselisihan, pihak terkait dapat mengajukan sengketa yang akan ditinjau oleh Admin berdasarkan Agreement, riwayat chat, bukti pembayaran, dan hasil pekerjaan.</p>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
