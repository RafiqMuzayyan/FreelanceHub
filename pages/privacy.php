<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Privacy Policy — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container" style="max-width:920px;">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>Privacy Policy</span>
        </nav>
        <div class="card prose">
          <div class="alert alert-info mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              <span class="body-sm"><strong>Perlindungan Privasi:</strong> Data sensitif seperti kata sandi terenkripsi dan informasi rekening payout Freelancer dijaga kerahasiaannya dan tidak pernah ditampilkan ke publik.</span>
            </div>
          </div>
          <h1>Privacy Policy</h1>
          <h2>1. Informasi yang Dikumpulkan</h2>
          <p>Kami mengumpulkan data akun dasar (nama lengkap, username, email, nomor telepon opsional, dan foto profil), informasi profil Freelancer (headline, bio, lokasi, pengalaman, ketersediaan, serta data rekening payout privat), layanan, dan portofolio.</p>
          <h2>2. Penggunaan Data Akun, Pesanan, Chat, dan Pembayaran</h2>
          <p>Data profil, pesanan, pesan chat order, bukti transfer, dan ulasan digunakan semata-mata untuk operasional transaksi marketplace, verifikasi pembayaran, pencairan payout, dan penyelesaian Dispute.</p>
          <h2>3. Keamanan Sesi dan File Unggahan</h2>
          <p>Sesi login otomatis berakhir setelah 30 menit tidak aktif. Seluruh file unggahan divalidasi ukuran serta tipe berkasnya di sisi server dan disimpan di direktori penyimpanan terproteksi.</p>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
