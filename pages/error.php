<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/../app/bootstrap.php';
}

$defaults = [
    401 => [
        'eyebrow' => 'Autentikasi Diperlukan',
        'display_label' => 'unauthorized',
        'title' => 'Silakan Masuk Terlebih Dahulu',
        'message' => 'Halaman atau sumber daya ini hanya dapat diakses setelah Anda masuk ke akun FreelanceHub.',
        'tone' => 'warning',
    ],
    403 => [
        'eyebrow' => 'Akses Ditolak',
        'display_label' => 'forbidden',
        'title' => 'Ups! Anda Tidak Memiliki Izin',
        'message' => 'Anda tidak diperbolehkan mengakses halaman atau data ini.',
        'tone' => 'danger',
    ],
    404 => [
        'eyebrow' => 'Halaman Tidak Ditemukan',
        'display_label' => 'not found',
        'title' => 'Halaman yang Dicari Tidak Ada',
        'message' => 'Tautan yang Anda buka mungkin sudah dipindahkan, dihapus, atau alamat URL-nya kurang tepat.',
        'tone' => 'primary',
    ],
    500 => [
        'eyebrow' => 'Gangguan Sistem',
        'display_label' => 'server error',
        'title' => 'Terjadi Kesalahan pada Server',
        'message' => 'Sistem sedang mengalami kendala sementara. Silakan muat ulang halaman atau coba kembali beberapa saat lagi.',
        'tone' => 'danger',
    ],
];

$errorCode = isset($errorCode)
    ? (int) $errorCode
    : (int) ($_GET['code'] ?? $_SERVER['REDIRECT_STATUS'] ?? 404);

if (!isset($defaults[$errorCode])) {
    $errorCode = 404;
}

if (!headers_sent()) {
    http_response_code($errorCode);
}

$meta = $defaults[$errorCode];
$finalTitle = (isset($errorTitle) && trim((string) $errorTitle) !== '')
    ? trim((string) $errorTitle)
    : $meta['title'];
$finalMessage = (isset($errorMessage) && trim((string) $errorMessage) !== '')
    ? trim((string) $errorMessage)
    : $meta['message'];
$tone = $meta['tone'];

$appName = defined('APP_NAME') ? APP_NAME : 'FreelanceHub';
$errorDebugDetail = isset($errorDebugDetail) ? trim((string) $errorDebugDetail) : '';
$showDebugDetail = $errorCode >= 500 && defined('APP_DEBUG') && APP_DEBUG === true && $errorDebugDetail !== '';

$acceptHeader = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
$xRequestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
$isJsonRequest = str_contains($acceptHeader, 'application/json') || $xRequestedWith === 'xmlhttprequest';

if ($isJsonRequest) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode([
        'error' => true,
        'code' => $errorCode,
        'title' => $finalTitle,
        'message' => $finalMessage,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$assetBase = app_url('assets');
$brandIconUrl = app_url('assets/images/icon.png');
$homeUrl = app_url('index.php');
$isLoggedIn = is_logged_in();
$accountType = $isLoggedIn ? (string) ($_SESSION['user']['account_type'] ?? 'user') : '';

$codeClass = in_array($errorCode, [401, 403, 404, 500], true)
    ? 'fh-code-' . $errorCode
    : 'fh-code-404';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $errorCode ?> — <?= e($finalTitle) ?> | <?= e($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/tokens.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/reset.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/base.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/typography.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/components.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/error-page.css">
</head>
<body>
  <main id="main-content" class="fh-error-shell fh-tone-<?= e($tone) ?>">
    <header class="fh-error-topbar">
      <a href="<?= e($homeUrl) ?>" class="fh-error-brand">
        <img src="<?= e($brandIconUrl) ?>" alt="<?= e($appName) ?>" class="fh-brand-img">
        <span><?= e($appName) ?></span>
      </a>
    </header>

    <div class="fh-error-stage-wrap">
      <section class="fh-error-grid" aria-labelledby="fh-err-title">
        <div class="fh-error-copy">
          <div class="fh-display-stack" aria-hidden="true">
            <span class="fh-display-code"><?= $errorCode ?></span>
            <span class="fh-display-word"><?= e($meta['display_label']) ?></span>
          </div>

          <h1 id="fh-err-title" class="fh-error-title"><?= e($finalTitle) ?></h1>
          <p class="fh-error-desc"><?= e($finalMessage) ?></p>

          <div class="fh-error-actions">
            <?php if ($errorCode === 401 || !$isLoggedIn): ?>
              <a href="<?= e(app_url('auth/login.php')) ?>" class="btn btn-primary">Masuk ke Akun</a>
              <a href="<?= e($homeUrl) ?>" class="btn btn-outline">Kembali ke Beranda</a>
            <?php elseif ($accountType === 'admin'): ?>
              <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn btn-primary">Dashboard Admin</a>
              <button type="button" class="btn btn-outline" data-fh-back="<?= e($homeUrl) ?>">Halaman Sebelumnya</button>
            <?php else: ?>
              <a href="<?= e($homeUrl) ?>" class="btn btn-primary">Kembali ke Beranda</a>
              <a href="<?= e(app_url('client/my-orders.php')) ?>" class="btn btn-outline">Pesanan Saya</a>
              <button type="button" class="btn btn-ghost" data-fh-back="<?= e($homeUrl) ?>">Kembali</button>
            <?php endif; ?>
          </div>

          <?php if ($showDebugDetail): ?>
            <details class="fh-debug-box">
              <summary>Detail Teknis (Mode Debug)</summary>
              <code><?= e($errorDebugDetail) ?></code>
            </details>
          <?php endif; ?>
        </div>

        <div class="fh-error-visual">
          <div
            class="fh-scene fh-scene--<?= e($tone) ?> <?= e($codeClass) ?>"
            id="fh-error-stage"
            role="button"
            tabindex="0"
            aria-label="Putar ulang animasi ilustrasi"
            title="Klik untuk memutar ulang animasi"
          >
            <svg class="fh-scene-svg" viewBox="0 0 460 340" aria-hidden="true">
              <path d="M52 252 C42 204, 62 150, 108 142 C148 135, 174 162, 206 130 C248 88, 286 44, 336 60 C376 74, 378 136, 404 176 C424 206, 434 236, 424 252 Z" fill="#EFE9E3" />
              <path d="M98 252 C112 206, 152 178, 198 184 C242 190, 272 132, 322 134 C366 136, 398 192, 404 252 Z" fill="#E6DDD4" />

              <g class="fh-cloud-a">
                <path d="M36 146 H134 C134 134, 124 126, 114 128 C108 112, 86 106, 72 118 C62 118, 52 126, 52 136 C42 136, 36 140, 36 146 Z" fill="#FFFFFF" stroke="#E6DDD4" stroke-width="1.5" />
              </g>
              <g class="fh-cloud-b">
                <path d="M294 148 H426 C426 132, 412 122, 398 124 C390 100, 356 92, 338 112 C322 110, 308 122, 308 136 C298 136, 294 140, 294 148 Z" fill="#FFFFFF" stroke="#E6DDD4" stroke-width="1.5" />
              </g>

              <ellipse cx="234" cy="264" rx="160" ry="11" fill="#E6DDD4" />
              <ellipse cx="240" cy="288" rx="92" ry="13" fill="#EFE9E3" />
              <ellipse cx="116" cy="282" rx="34" ry="8" fill="#E6DDD4" />
              <ellipse cx="366" cy="282" rx="28" ry="7" fill="#E6DDD4" />

              <g>
                <line x1="272" y1="164" x2="295" y2="92" stroke="#292724" stroke-width="3.5" stroke-linecap="round" />
                <path class="fh-flag-pennant" d="M295 92 C314 96, 330 92, 344 102 C336 114, 344 122, 338 132 C322 128, 304 132, 286 122 Z" fill="var(--fh-accent)" />
              </g>

              <text
                x="236"
                y="254"
                text-anchor="middle"
                font-family="Manrope, sans-serif"
                font-size="132"
                font-weight="800"
                letter-spacing="-4"
                fill="var(--fh-shadow)"
              ><?= $errorCode ?></text>
              <text
                x="230"
                y="248"
                text-anchor="middle"
                font-family="Manrope, sans-serif"
                font-size="132"
                font-weight="800"
                letter-spacing="-4"
                fill="#FFFFFF"
                stroke="#E6DDD4"
                stroke-width="2"
              ><?= $errorCode ?></text>
            </svg>

            <div class="fh-mascot-pos">
              <div class="fh-mascot-anim is-entering" id="fh-mascot-anim">
                <span class="fh-mascot-ring" aria-hidden="true"></span>
                <div class="fh-mascot-frame">
                  <img
                    src="<?= e($brandIconUrl) ?>"
                    alt="Ikon <?= e($appName) ?>"
                    class="fh-mascot-img"
                    id="fh-mascot-img"
                    loading="eager"
                  >
                  <span class="fh-mascot-fallback" aria-hidden="true">FH</span>
                </div>

                <span class="fh-mascot-badge" aria-hidden="true">
                  <?php if ($errorCode === 404): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="11" cy="11" r="7" />
                      <line x1="20" y1="20" x2="16" y2="16" />
                    </svg>
                  <?php elseif ($errorCode === 401): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="7.5" cy="15.5" r="4.2" />
                      <path d="m20 3-9.2 9.2" />
                      <path d="m15 8 3 3" />
                    </svg>
                  <?php elseif ($errorCode >= 500): ?>
                    <svg class="fh-badge-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="3" />
                      <path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6 1.6" />
                    </svg>
                  <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="4" y="11" width="16" height="10" rx="2.5" />
                      <path d="M8 11V7.5a4 4 0 0 1 8 0V11" />
                    </svg>
                  <?php endif; ?>
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>

  <script src="<?= e($assetBase) ?>/js/error-page.js" defer></script>
</body>
</html>
<?php
exit;