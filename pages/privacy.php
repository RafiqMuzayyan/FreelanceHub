<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pageTitle = 'Kebijakan Privasi — ' . APP_NAME;
$activeNav = '';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section">
      <div class="container stack-lg" style="max-width:860px;">
        <div class="stack-sm">
          <h1 class="h1">Kebijakan Privasi</h1>
          <p class="body-sm text-muted">Penjelasan mengenai bagaimana FreelanceHub mengumpulkan, menyimpan, dan melindungi data pengguna.</p>
        </div>

        <div class="card stack-md">
          <div>
            <h2 class="h4 mb-2">1. Data yang Dikumpulkan</h2>
            <p class="body-sm text-muted">Kami menyimpan data akun dasar (nama lengkap, username, email, nomor telepon opsional, dan foto profil), data profil Freelancer (headline, bio, lokasi, pengalaman, status ketersediaan), serta data transaksi pesanan yang terjadi di platform.</p>
          </div>

          <div>
            <h2 class="h4 mb-2">2. Perlindungan Informasi Sensitif</h2>
            <p class="body-sm text-muted">Kata sandi disimpan dalam bentuk hash terenkripsi dan tidak pernah disimpan sebagai teks biasa. Informasi rekening payout Freelancer (nama bank, nama pemilik rekening, dan nomor rekening) bersifat privat dan tidak pernah ditampilkan pada halaman publik.</p>
          </div>

          <div>
            <h2 class="h4 mb-2">3. File Unggahan &amp; Keamanan Sesi</h2>
            <p class="body-sm text-muted">File unggahan divalidasi ukuran serta tipe berkasnya di sisi server dan disimpan di direktori penyimpanan terproteksi. Sesi login akan otomatis berakhir setelah 30 menit tidak aktif untuk mencegah penyalahgunaan akun.</p>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
