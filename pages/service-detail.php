<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/services.php';

// Ambil dan validasi ID layanan dari URL (?service_id=...)
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

if ($serviceId === false || $serviceId === null || $serviceId < 1) {
    http_response_code(404);
    exit;
}

// Ambil data layanan dari database
$service = find_active_service_by_id($serviceId);

if ($service === null) {
    http_response_code(404);
    exit;
}
$coverSrc = !empty($service['cover_image_path'])
    ? $service['cover_image_path']
    : '../assets/images/services/logo-design.svg';

$avatarSrc = !empty($service['avatar_path'])
    ? $service['avatar_path']
    : '../assets/images/avatars/nadia.svg';
$pageTitle = $service['title'] . ' — FreelanceHub';
$activeNav = 'services';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/navbar.php';
?>

  <main id="main-content">
    <section class="section-sm">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="landing.html">Beranda</a><span>/</span>
          <a href="explore-services.html">Jelajahi Jasa</a><span>/</span>
          <span><?= e($service['title']) ?></span>
        </nav>

        <div class="split-main">
          <div class="stack-lg">
            <div class="carousel" data-carousel>
              <div class="carousel-track">
                <div class="carousel-slide is-active" data-carousel-slide>
                  <img src="<?= e($coverSrc) ?>" alt="<?= e($service['title']) ?>">
                </div>
                <div class="carousel-slide" data-carousel-slide>
                  <img src="../../assets/images/portfolio/portfolio-1.svg" alt="Preview Portofolio Brand Kopi Senja">
                </div>
                <div class="carousel-slide" data-carousel-slide>
                  <img src="../../assets/images/services/social-kit.svg" alt="Preview Aplikasi Brand Kit">
                </div>
              </div>
              <div class="carousel-controls">
                <button type="button" class="btn btn-outline btn-sm" data-carousel-dir="prev">Sebelumnya</button>
                <span class="caption" data-carousel-counter>1 / 3</span>
                <button type="button" class="btn btn-outline btn-sm" data-carousel-dir="next">Berikutnya</button>
              </div>
            </div>

            <div class="card stack-md">
              <div class="between">
                <span class="badge badge-primary"><?= e($service['category_name']) ?></span>
                <button type="button" class="btn btn-outline btn-sm" data-preview-toast="Tombol Simpan/Favorit hanya tampilan statis (tanpa penyimpanan).">Simpan Jasa</button>
              </div>
              <h1 class="h2"><?= e($service['title']) ?></h1>
              <div class="cluster body-sm text-muted">
                <span><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                <span><strong class="text-primary">4.9</strong> (124 ulasan)</span>
                <span>&bull;</span>
                <span><strong>138</strong> proyek selesai</span>
                <span>&bull;</span>
                <span>Estimasi awal: <strong><?= (int) $service['estimated_days'] ?> hari kerja</strong></span>
              </div>
              <hr class="divider" style="margin:4px 0;">
              <div>
                <h2 class="h4 mb-2">Deskripsi Layanan</h2>
                <p class="body-sm text-muted"><?= nl2br(e($service['description'])) ?></p>
              </div>
              <div>
                <h2 class="h4 mb-2">Deliverables &amp; Paket Contoh</h2>
                <ul class="stack-xs body-sm">
                  <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> 2 opsi konsep logo awal saat tahap preview</li>
                  <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> File final vektor (SVG/AI/PDF) dan raster resolusi tinggi (PNG transparan)</li>
                  <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Panduan ringkas warna dan tipografi brand</li>
                  <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Maksimal 2 kali revisi minor sesuai ruang lingkup Agreement</li>
                </ul>
              </div>
            </div>

            <div class="card stack-md">
              <div class="between">
                <h2 class="h4">Portofolio Terkait</h2>
                <a href="freelancer-profile.html" class="btn btn-ghost btn-sm">Lihat Semua Portofolio</a>
              </div>
              <div class="grid grid-2">
                <div class="portfolio-card">
                  <div class="portfolio-card__media"><img src="../../assets/images/portfolio/portfolio-1.svg" alt="Kopi Senja Rebrand"></div>
                  <div class="portfolio-card__body"><strong class="body-sm">Kopi Senja Rebrand</strong><p class="caption">Logo utama, kemasan gelas, dan palet warna hangat.</p></div>
                </div>
                <div class="portfolio-card">
                  <div class="portfolio-card__media"><img src="../assets/images/portfolio/portfolio-3.svg" alt="Editorial Lookbook"></div>
                  <div class="portfolio-card__body"><strong class="body-sm">Atelier Bumi Identity</strong><p class="caption">Wordmark minimalis dan monogram untuk studio kriya.</p></div>
                </div>
              </div>
            </div>
          </div>

          <aside class="sticky-panel stack-md">
            <div class="card stack-md">
              <div class="between">
                <span class="caption">Harga Mulai</span>
                <span class="h2 price-text">Rp<?= number_format((float) $service['starting_price'], 0, ',', '.') ?></span>
              </div>
              <p class="caption">Contoh paket standar pada pesanan: Total <strong>Rp500.000</strong> (DP Rp200.000 + Pelunasan Rp300.000 setelah preview).</p>
              <div class="kv-list">
                <div class="kv-row"><span class="kv-label">Estimasi Pengerjaan</span><span class="kv-value"><?= (int) $service['estimated_days'] ?> hari </span></div>
                <div class="kv-row"><span class="kv-label">Kuota Revisi Minor</span><span class="kv-value">Maks. 2 kali</span></div>
                <div class="kv-row"><span class="kv-label">Skema Pembayaran</span><span class="kv-value">DP &amp; Pelunasan</span></div>
              </div>
              <a href="../client/order-request.php?service_id=<?= (int) $service['id'] ?>" class="btn btn-primary btn-lg btn-block">Pesan Jasa</a>
              <a href="login.html" class="btn btn-outline btn-block">Masuk Terlebih Dahulu (Visitor)</a>
              <p class="caption">Tombol Pesan Jasa mengarah ke mockup Order Request Form atau Login tanpa validasi sesi sungguhan.</p>
            </div>

            <div class="card stack-sm">
              <div class="freelancer-card__head">
                <span class="avatar avatar-lg"><img src="<?= e($avatarSrc) ?>" alt="<?= e($service['freelancer_name']) ?>"></span>
                <div>
                  <a href="freelancer-profile.html" class="h5"><?= e($service['freelancer_name']) ?></a>
                  <p class="caption"><?= e($service['headline'] ?? 'Freelancer') ?> &bull; <?= e($service['location'] ?? 'Indonesia') ?></p>
                </div>
              </div>
              <p class="body-sm text-muted"><?= e($service['bio'] ?? 'Belum ada bio.') ?></p>
              <a href="freelancer-profile.html" class="btn btn-secondary btn-sm btn-block">Kunjungi Profil Freelancer</a>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </main>

<?php require_once BASE_PATH . '/app/includes/footer.php'; ?>