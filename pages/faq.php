<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Panduan & FAQ — ' . APP_NAME;
$activeNav = 'faq';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section">
      <div class="container stack-lg" style="max-width:860px;">
        <div class="stack-sm">
          <h1 class="h1">Panduan &amp; FAQ</h1>
          <p class="body-sm text-muted">Pertanyaan yang sering diajukan mengenai akun, pemesanan jasa, Agreement, pembayaran, revisi, dan rating di FreelanceHub.</p>
        </div>

        <div class="stack-md">
          <div class="card stack-sm">
            <h2 class="h4">1. Apakah saya harus login untuk melihat daftar jasa dan profil Freelancer?</h2>
            <p class="body-sm text-muted">Tidak. Pengunjung publik dapat menjelajahi layanan, mencari Freelancer, serta melihat detail jasa dan portofolio tanpa login. Login diperlukan saat Anda ingin mengirim Order Request, menggunakan chat, atau mengelola akun.</p>
          </div>

          <div class="card stack-sm">
            <h2 class="h4">2. Apakah saya perlu membuat dua akun untuk menjadi Client dan Freelancer?</h2>
            <p class="body-sm text-muted">Tidak perlu. Satu akun reguler otomatis dapat digunakan sebagai Client. Untuk mulai menawarkan jasa sebagai Freelancer, cukup aktifkan Mode Freelancer melalui halaman Manajemen Profil Freelancer.</p>
          </div>

          <div class="card stack-sm">
            <h2 class="h4">3. Bagaimana alur Agreement dan pembayaran DP?</h2>
            <p class="body-sm text-muted">Setelah diskusi di chat, Freelancer mengirim Agreement Form dengan nilai DP lebih dari 0 dan maksimal 50% dari total harga. Client memiliki waktu 3 &times; 24 jam untuk menyetujui atau meminta revisi Agreement. Setelah disetujui, Agreement terkunci permanen dan Client membayar DP dalam 1 &times; 24 jam untuk diverifikasi Admin.</p>
          </div>

          <div class="card stack-sm">
            <h2 class="h4">4. Kapan hasil final dapat diakses?</h2>
            <p class="body-sm text-muted">Freelancer akan mengirim preview pekerjaan terlebih dahulu. Setelah Client melakukan pelunasan sisa pembayaran dan bukti transfer diverifikasi oleh Admin, tautan hasil final akan otomatis terbuka.</p>
          </div>

          <div class="card stack-sm">
            <h2 class="h4">5. Berapa kali Client bisa meminta revisi?</h2>
            <p class="body-sm text-muted">Setelah pelunasan terverifikasi, Client memiliki waktu 2 hari untuk menyetujui hasil pekerjaan atau mengajukan maksimal 2 kali revisi minor sesuai ruang lingkup Agreement.</p>
          </div>

          <div class="card stack-sm">
            <h2 class="h4">6. Bagaimana aturan pemberian rating?</h2>
            <p class="body-sm text-muted">Rating bersifat satu arah: hanya Client yang dapat memberikan rating kepada Freelancer, sebanyak satu kali untuk setiap pesanan yang telah berstatus selesai (<em>completed</em>).</p>
          </div>
        </div>

        <div class="cluster-sm">
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-primary">Jelajahi Jasa</a>
          <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline">Cari Freelancer</a>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
