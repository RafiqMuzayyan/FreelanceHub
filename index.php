<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once BASE_PATH . '/app/functions/marketplace.php';

$categories = get_public_categories_with_counts();
$featuredServices = search_public_services(['sort' => 'newest'], 6);
$topFreelancers = search_public_freelancers(['sort' => 'rating_desc'], 3);

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$pageTitle = APP_NAME . ' — Marketplace Jasa Freelance Terpercaya';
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
          <h1 class="search-hero__title">Temukan Jasa Freelance Profesional dengan Alur Kerja Aman</h1>
          <p class="search-hero__subtitle">Cari layanan desain, pengembangan web, penulisan, hingga video. Dilengkapi Agreement terkunci dan pembayaran DP &amp; pelunasan terverifikasi.</p>

          <form action="<?= e(app_url('pages/explore-services.php')) ?>" method="GET" class="search-bar">
            <div class="search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <input type="search" name="q" class="input" placeholder="Cari jasa, misalnya: desain logo, landing page, artikel SEO...">
            </div>
            <select name="category_id" class="select" aria-label="Pilih kategori">
              <option value="">Semua Kategori</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Cari Jasa</button>
          </form>

          <?php if (!empty($categories)): ?>
            <div class="popular-tags">
              <span class="caption text-muted">Kategori:</span>
              <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                <a href="<?= e(app_url('pages/explore-services.php?category_id=' . (int) $cat['id'])) ?>" class="skill-tag"><?= e($cat['name']) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="between mb-6">
          <div>
            <h2 class="h2">Kategori Layanan</h2>
            <p class="body-sm text-muted">Pilih kategori sesuai kebutuhan proyek Anda.</p>
          </div>
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua Jasa</a>
        </div>

        <?php if (empty($categories)): ?>
          <div class="card empty-state">
            <p class="body-sm text-muted">Belum ada kategori aktif yang tersedia saat ini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-3">
            <?php foreach ($categories as $cat): ?>
              <a href="<?= e(app_url('pages/explore-services.php?category_id=' . (int) $cat['id'])) ?>" class="category-card">
                <span class="category-card__icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                </span>
                <div>
                  <strong class="body-sm"><?= e($cat['name']) ?></strong>
                  <p class="caption text-muted"><?= (int) $cat['active_service_count'] ?> layanan aktif</p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="section" style="padding-top:0;">
      <div class="container">
        <div class="between mb-6">
          <div>
            <h2 class="h2">Layanan Terbaru</h2>
            <p class="body-sm text-muted">Jasa aktif yang siap dipesan dari Freelancer FreelanceHub.</p>
          </div>
          <a href="<?= e(app_url('pages/explore-services.php')) ?>" class="btn btn-outline btn-sm">Jelajahi Semua</a>
        </div>

        <?php if (empty($featuredServices)): ?>
          <div class="card empty-state">
            <h3 class="h4">Belum Ada Layanan Aktif</h3>
            <p class="body-sm text-muted mt-1">Layanan yang dipublikasikan oleh Freelancer akan tampil otomatis di sini.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-3">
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
                    <span class="badge badge-accent"><?= e($service['category_name']) ?></span>
                    <span class="caption text-muted">Est. <?= (int) $service['estimated_days'] ?> hari</span>
                  </div>
                  <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="service-card__title">
                    <?= e($service['title']) ?>
                  </a>
                  <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $service['freelancer_id'])) ?>" class="service-card__freelancer">
                    <span class="avatar avatar-sm"><img src="<?= e($avatarUrl) ?>" alt="<?= e($service['freelancer_name']) ?>"></span>
                    <span><?= e($service['freelancer_name']) ?></span>
                    <?php if ($service['avg_rating'] !== null): ?>
                      <span>&bull; &#9733; <?= e(number_format((float) $service['avg_rating'], 1)) ?> (<?= (int) $service['review_count'] ?>)</span>
                    <?php endif; ?>
                  </a>
                  <div class="service-card__footer">
                    <div>
                      <span class="caption text-muted">Mulai dari</span>
                      <div class="price-text"><?= e(format_rupiah($service['starting_price'])) ?></div>
                    </div>
                    <a href="<?= e(app_url('pages/service-detail.php?service_id=' . (int) $service['id'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <?php if (!empty($topFreelancers)): ?>
      <section class="section" style="padding-top:0;">
        <div class="container">
          <div class="between mb-6">
            <div>
              <h2 class="h2">Freelancer Pilihan</h2>
              <p class="body-sm text-muted">Kenali profil, keahlian, dan portofolio Freelancer kami.</p>
            </div>
            <a href="<?= e(app_url('pages/search-freelancers.php')) ?>" class="btn btn-outline btn-sm">Cari Freelancer</a>
          </div>

          <div class="grid grid-3">
            <?php foreach ($topFreelancers as $fl): ?>
              <?php $flAvatar = get_avatar_url($fl['avatar_path'] ?? null, (int) $fl['id']); ?>
              <article class="freelancer-card">
                <div class="freelancer-card__head">
                  <span class="avatar avatar-lg"><img src="<?= e($flAvatar) ?>" alt="<?= e($fl['full_name']) ?>"></span>
                  <div>
                    <h3 class="h4"><?= e($fl['full_name']) ?></h3>
                    <p class="caption text-muted"><?= e($fl['headline'] ?: 'Freelancer') ?></p>
                  </div>
                </div>
                <p class="body-sm text-muted">
                  <?= e(mb_strimwidth((string) ($fl['bio'] ?? ''), 0, 120, '...')) ?>
                </p>
                <div class="between caption text-muted">
                  <span>
                    <?php if ($fl['avg_rating'] !== null): ?>
                      &#9733; <?= e(number_format((float) $fl['avg_rating'], 1)) ?> (<?= (int) $fl['review_count'] ?>)
                    <?php else: ?>
                      Belum ada ulasan
                    <?php endif; ?>
                  </span>
                  <span><?= (int) $fl['completed_orders'] ?> proyek selesai</span>
                </div>
                <a href="<?= e(app_url('pages/freelancer-profile.php?id=' . (int) $fl['id'])) ?>" class="btn btn-outline btn-sm btn-block">Lihat Profil</a>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <section id="cara-kerja" class="section steps-band">
      <div class="container">
        <div class="mb-6">
          <h2 class="h2">Cara Kerja FreelanceHub</h2>
          <p class="body-sm text-muted">Alur kerja terstruktur untuk melindungi Client maupun Freelancer.</p>
        </div>

        <div class="grid grid-3">
          <div class="step-card">
            <span class="step-num">1</span>
            <h3 class="h4">Pilih Jasa &amp; Diskusi</h3>
            <p class="body-sm text-muted">Jelajahi layanan dan profil Freelancer tanpa perlu login. Masuk akun untuk mengirim Order Request dan berdiskusi melalui chat.</p>
          </div>
          <div class="step-card">
            <span class="step-num">2</span>
            <h3 class="h4">Agreement &amp; Pembayaran Aman</h3>
            <p class="body-sm text-muted">Freelancer mengirim Agreement Form dengan rincian ruang lingkup, estimasi, dan DP (maks. 50%). Pengerjaan dimulai setelah DP diverifikasi Admin.</p>
          </div>
          <div class="step-card">
            <span class="step-num">3</span>
            <h3 class="h4">Preview, Pelunasan &amp; Rating</h3>
            <p class="body-sm text-muted">Tinjau preview hasil kerja, lunasi sisa pembayaran untuk membuka link final, minta revisi minor jika perlu, lalu selesaikan order dan beri rating.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="card between" style="gap:20px;flex-wrap:wrap;">
          <div>
            <h2 class="h3">Siap Memulai Proyek atau Menawarkan Jasa?</h2>
            <p class="body-sm text-muted mt-1">Satu akun reguler dapat digunakan sebagai Client sekaligus Freelancer kapan saja.</p>
          </div>
          <div class="cluster-sm">
            <?php if (is_logged_in()): ?>
              <a href="<?= e(app_url('client/dashboard.php')) ?>" class="btn btn-primary">Buka Dashboard</a>
              <a href="<?= e(app_url('freelance/profile-management.php')) ?>" class="btn btn-outline">Mode Freelancer</a>
            <?php else: ?>
              <a href="<?= e(app_url('auth/register.php')) ?>" class="btn btn-primary">Daftar Sekarang</a>
              <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-outline">Masuk</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
