<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$categories = get_public_categories_with_counts();
$featuredServices = search_public_services(['sort' => 'newest'], 4);
$topFreelancers = search_public_freelancers(['sort' => 'rating_desc'], 4);

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$pageTitle = 'Beranda — Temukan Jasa & Freelancer — ' . APP_NAME;
$activeNav = 'home';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="search-hero">
      <div class="container">
        <?php if (!empty($flashSuccess)): ?>
          <div class="alert alert-success mb-4" role="status">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashError)): ?>
          <div class="alert alert-danger mb-4" role="alert">
            <div class="alert-content">
              <span class="body-sm"><?= e($flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <div class="search-hero__box">
          <div class="between mb-3">
            <span class="eyebrow">Marketplace Jasa Terstruktur</span>
            <span class="badge badge-primary">Agreement &amp; Pembayaran Bertahap</span>
          </div>
          <h1 class="search-hero__title">Temukan jasa dan freelancer terpercaya untuk proyek Anda.</h1>
          <p class="search-hero__subtitle">Mulai dari pencarian, sepakati ruang lingkup di Agreement Form, lalu selesaikan pembayaran DP dan pelunasan secara transparan.</p>

          <form class="search-bar" action="<?= e(app_url('pages/explore-services.php')) ?>" method="GET" id="hero-search-form">
            <div class="search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
              <label for="hero-search" class="sr-only">Cari jasa atau keahlian</label>
              <input id="hero-search" name="q" type="search" class="input" placeholder="Contoh: desain logo, landing page bisnis, artikel SEO, video promosi">
            </div>
            <div class="segmented" role="tablist" aria-label="Tipe pencarian">
              <button type="button" class="segmented-btn is-active" data-tab-group="hero-mode" data-tab-target="hero-cta-jasa" aria-selected="true" onclick="document.getElementById('hero-search-form').action='<?= e(app_url('pages/explore-services.php')) ?>'">Jasa</button>
              <button type="button" class="segmented-btn" data-tab-group="hero-mode" data-tab-target="hero-cta-freelancer" aria-selected="false" onclick="document.getElementById('hero-search-form').action='<?= e(app_url('pages/search-freelancers.php')) ?>'">Freelancer</button>
            </div>
            <div id="hero-cta-jasa" data-tab-panel-group="hero-mode">
              <button type="submit" class="btn btn-primary btn-block">Cari Jasa</button>
            </div>
            <div id="hero-cta-freelancer" data-tab-panel-group="hero-mode" class="is-hidden">
              <button type="submit" class="btn btn-primary btn-block">Cari Freelancer</button>
            </div>
          </form>

          <?php if (!empty($categories)): ?>
            <div class="popular-tags">
              <span class="caption">Populer:</span>
              <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                <a href="<?= e(app_url('pages/explore-services.php?category_id=' . (int) $cat['id'])) ?>" class="chip"><?= e($cat['name']) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="eyebrow">Kategori Layanan</p>
            <h2 class="h2">Kategori Populer</h2>
          </div>
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Semua Kategori</a>
        </div>

        <?php if (empty($categories)): ?>
          <div class="empty-state">
            <p class="body-sm text-muted">Belum ada kategori aktif yang tersedia saat ini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-4">
            <?php foreach (array_slice($categories, 0, 4) as $cat): ?>
              <a href="<?= e(app_url('pages/explore-services.php?category_id=' . (int) $cat['id'])) ?>" class="category-card">
                <span class="category-card__icon">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                </span>
                <div>
                  <strong><?= e($cat['name']) ?></strong>
                  <p class="caption"><?= (int) $cat['active_service_count'] ?> layanan tersedia</p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="section-sm">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="eyebrow">Rekomendasi Katalog</p>
            <h2 class="h2">Jasa Populer &amp; Terbaru</h2>
          </div>
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Jelajahi Semua Jasa</a>
        </div>

        <?php if (empty($featuredServices)): ?>
          <div class="empty-state">
            <h3 class="h4">Belum Ada Layanan Aktif</h3>
            <p class="body-sm text-muted">Layanan yang dipublikasikan oleh Freelancer akan tampil otomatis di sini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-4">
            <?php foreach ($featuredServices as $service): ?>
              <?php
              $coverUrl = get_service_cover_url($service['cover_image_path'] ?? null, (int) $service['id']);
              $avatarUrl = get_avatar_url($service['freelancer_avatar'] ?? null, (int) $service['freelancer_id']);
              ?>
              <article class="service-card">
                <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__cover">
                  <img src="<?= e($coverUrl) ?>" alt="<?= e($service['title']) ?>">
                </a>
                <div class="service-card__body">
                  <div class="between">
                    <span class="badge"><?= e($service['category_name']) ?></span>
                    <span class="caption" style="display:inline-flex; align-items:center; gap:4px;">
                      <?php if ($service['avg_rating'] !== null): ?>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <strong><?= e(number_format((float) $service['avg_rating'], 1)) ?></strong> (<?= (int) $service['review_count'] ?>)
                      <?php else: ?>
                        Baru
                      <?php endif; ?>
                    </span>
                  </div>
                  <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__title">
                    <?= e($service['title']) ?>
                  </a>
                  <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $service['freelancer_id'])) ?>" class="service-card__freelancer">
                    <span class="avatar avatar-sm"><img src="<?= e($avatarUrl) ?>" alt="<?= e($service['freelancer_name']) ?>"></span>
                    <span><?= e($service['freelancer_name']) ?></span>
                  </a>
                  <div class="service-card__footer">
                    <span class="caption">Mulai dari</span>
                    <span class="price-text"><?= e(format_rupiah($service['starting_price'])) ?></span>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="eyebrow">Talenta Pilihan</p>
            <h2 class="h2">Freelancer Unggulan</h2>
          </div>
          <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline btn-sm">Cari Freelancer</a>
        </div>

        <?php if (empty($topFreelancers)): ?>
          <div class="empty-state">
            <h3 class="h4">Belum Ada Freelancer Aktif</h3>
            <p class="body-sm text-muted">Freelancer yang mengaktifkan profil akan tampil otomatis di sini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-4">
            <?php foreach ($topFreelancers as $fl): ?>
              <?php $flAvatar = get_avatar_url($fl['avatar_path'] ?? null, (int) $fl['id']); ?>
              <article class="freelancer-card">
                <div class="freelancer-card__head">
                  <span class="avatar avatar-lg"><img src="<?= e($flAvatar) ?>" alt="<?= e($fl['full_name']) ?>"></span>
                  <div style="min-width:0;">
                    <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="h5"><?= e($fl['full_name']) ?></a>
                    <p class="caption"><?= e($fl['headline'] ?: 'Freelancer') ?></p>
                    <?php if (!empty($fl['location'])): ?>
                      <p class="caption"><?= e($fl['location']) ?></p>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="between body-sm">
                  <span style="display:inline-flex; align-items:center; gap:4px;">
                    <?php if ($fl['avg_rating'] !== null): ?>
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                      <strong><?= e(number_format((float) $fl['avg_rating'], 1)) ?></strong>
                      <span class="text-muted">(<?= (int) $fl['review_count'] ?> ulasan)</span>
                    <?php else: ?>
                      <span class="text-muted">Belum ada ulasan</span>
                    <?php endif; ?>
                  </span>
                  <span class="text-muted"><strong><?= (int) $fl['completed_orders'] ?></strong> proyek selesai</span>
                </div>
                <div class="skill-tags">
                  <span class="skill-tag"><?= (int) $fl['is_available'] === 1 ? 'Tersedia' : 'Sedang Penuh' ?></span>
                  <?php if ((int) $fl['experience_years'] > 0): ?>
                    <span class="skill-tag"><?= (int) $fl['experience_years'] ?> thn pengalaman</span>
                  <?php endif; ?>
                  <span class="skill-tag"><?= (int) $fl['active_services_count'] ?> jasa aktif</span>
                </div>
                <div class="cluster mt-2">
                  <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="btn btn-outline btn-sm" style="flex:1;">Lihat Profil</a>
                  <a href="<?= e(app_url('pages/explore-services.php?q=' . urlencode((string) $fl['full_name']))) ?>" class="btn btn-primary btn-sm" style="flex:1;">Lihat Jasa</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section id="cara-kerja" class="section steps-band">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="eyebrow">Alur Order Terstruktur</p>
            <h2 class="h2">Cara Kerja FreelanceHub</h2>
          </div>
          <a href="<?= e(app_url('pages/faq.php')) ?>" class="btn btn-outline btn-sm">Baca Panduan Lengkap</a>
        </div>
        <div class="grid grid-3">
          <div class="step-card">
            <span class="step-num">1</span>
            <h3 class="h4">Temukan Jasa</h3>
            <p class="body-sm text-muted">Cari layanan atau freelancer sesuai kebutuhan Anda, lalu kirim Order Request dan diskusikan detailnya melalui chat order.</p>
          </div>
          <div class="step-card">
            <span class="step-num">2</span>
            <h3 class="h4">Sepakati Pekerjaan</h3>
            <p class="body-sm text-muted">Freelancer mengirim Agreement Form berisi scope, deliverables, total harga, DP, dan tenggat. Setelah disetujui, bayar DP untuk mulai.</p>
          </div>
          <div class="step-card">
            <span class="step-num">3</span>
            <h3 class="h4">Terima Hasil</h3>
            <p class="body-sm text-muted">Tinjau preview, lakukan pelunasan terverifikasi Admin, akses file final, dan ajukan maksimal 2 revisi minor bila diperlukan.</p>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
