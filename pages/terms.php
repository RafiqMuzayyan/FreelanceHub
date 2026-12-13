<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Terms & Conditions — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container" style="max-width:920px;">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>Terms &amp; Conditions</span>
        </nav>
        <div class="card prose">
          <div class="alert alert-warning mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span class="body-sm"><strong>Catatan Proyek:</strong> Dokumen ini memuat ketentuan penggunaan platform FreelanceHub untuk keperluan operasional proyek dan bukan merupakan nasihat hukum.</span>
            </div>
          </div>
          <h1>Terms &amp; Conditions</h1>
          <h2>1. Akun dan Peran Pengguna</h2>
          <p>Satu akun reguler pada platform dapat bertindak sebagai Client maupun Freelancer tanpa membuat dua akun terpisah. Akun Admin dikelola secara terpisah untuk moderasi dan verifikasi.</p>
          <h2>2. Penggunaan Layanan Marketplace &amp; Pemesanan</h2>
          <p>Pengunjung dapat melihat katalog publik, sementara pemesanan jasa dilakukan melalui Order Request dan diskusi negosiasi berbasis order.</p>
          <h2>3. Agreement Form &amp; Penguncian Scope</h2>
          <p>Agreement Form menetapkan ruang lingkup, deliverables, harga total final, nominal DP, sisa pelunasan, estimasi durasi/tenggat, dan ketentuan lain. Setelah disetujui Client, isi Agreement dikunci dan tidak dapat diubah sepihak.</p>
          <h2>4. Pembayaran DP, Pelunasan, dan Verifikasi</h2>
          <p>Pembayaran DP dan pelunasan dilakukan secara bertahap dengan unggah bukti transfer untuk diverifikasi Admin dalam batas 1 &times; 24 jam.</p>
          <h2>5. Revisi Minor, Pembatalan/Refund, dan Dispute</h2>
          <p>Client berhak atas maksimal 2 revisi minor sesuai scope Agreement setelah file final dapat diakses. Pengajuan pembatalan pasca-DP atau sengketa diselesaikan melalui Dispute dengan tinjauan objektif Admin atas Agreement, chat, bukti kerja, dan bukti pembayaran.</p>
          <h2>6. Payout dan Larangan Penyalahgunaan</h2>
          <p>Payout Freelancer diproses Admin pada pesanan Completed. Pengguna dilarang menyalahgunakan platform, mengunggah konten ilegal, atau melanggar kesepakatan kerja.</p>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
