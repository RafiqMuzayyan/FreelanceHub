<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$fromFreelancer = (($_GET['from'] ?? '') === 'freelancer');

$pageTitle = 'FAQ & Panduan Pengguna — ' . APP_NAME;
$activeNav = 'faq';

require BASE_PATH . '/app/includes/header.php';
require BASE_PATH . '/app/includes/navbar.php';
?>
  <main id="main-content">
    <section class="section-sm">
      <div class="container" style="max-width:920px;">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="<?= e(app_url('index.php')) ?>">Beranda</a><span>/</span><span>FAQ &amp; Panduan Pengguna</span>
        </nav>
        <div class="between mb-6">
          <div>
            <span class="eyebrow">Pusat Bantuan</span>
            <h1 class="h2 mt-1">FAQ &amp; Panduan Pengguna FreelanceHub</h1>
            <p class="body-sm text-muted">Pertanyaan umum mengenai alur pesanan, Agreement, pembayaran DP &amp; pelunasan, revisi minor, hingga Dispute.</p>
          </div>
          <?php if (is_logged_in()): ?>
            <?php if ($fromFreelancer): ?>
              <a href="<?= e(app_url('freelance/dashboard.php')) ?>" class="btn btn-outline btn-sm">Ke Freelancer Workspace</a>
            <?php else: ?>
              <a href="<?= e(app_url('client/dashboard.php')) ?>" class="btn btn-outline btn-sm">Ke Client Workspace</a>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <div class="accordion">
          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="true" aria-controls="faq-panel-0">
              <span>1. Apa itu FreelanceHub?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-0" class="accordion-panel">
              <p>FreelanceHub adalah marketplace jasa freelance berbasis web yang memadukan pencarian jasa/freelancer dengan alur Agreement Form terkunci, pembayaran DP &amp; pelunasan terverifikasi Admin, serta mekanisme revisi minor dan Dispute yang adil.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-1">
              <span>2. Apakah perlu login untuk melihat jasa?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-1" class="accordion-panel is-hidden">
              <p>Tidak. Visitor dapat menjelajahi Landing Page, Explore Services, Search Freelancers, Service Detail, Freelancer Profile, FAQ, dan halaman kebijakan tanpa harus login.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-2">
              <span>3. Bagaimana memesan jasa?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-2" class="accordion-panel is-hidden">
              <p>Pilih layanan pada halaman Detail Jasa lalu isi Order Request Form yang berisi judul pekerjaan, deskripsi kebutuhan, target output, dan referensi opsional.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-3">
              <span>4. Bagaimana proses negosiasi?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-3" class="accordion-panel is-hidden">
              <p>Setelah Order Request dikirim, Client dan Freelancer berdiskusi melalui Chat &amp; Negotiation berbasis teks yang terikat pada satu ID pesanan tertentu.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-4">
              <span>5. Apa itu Agreement Form?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-4" class="accordion-panel is-hidden">
              <p>Agreement Form adalah dokumen kesepakatan yang dikirim Freelancer berisi ruang lingkup pekerjaan, deliverables, harga total final, nominal DP, sisa pelunasan, estimasi durasi/tenggat, dan ketentuan tambahan. Setelah disetujui Client, scope dan harga terkunci.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-5">
              <span>6. Kapan DP dibayar?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-5" class="accordion-panel is-hidden">
              <p>DP dibayarkan oleh Client setelah menyetujui Agreement Form, dengan batas pembayaran 1 &times; 24 jam sebelum pesanan berisiko kedaluwarsa/dibatalkan.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-6">
              <span>7. Bagaimana Admin memverifikasi pembayaran?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-6" class="accordion-panel is-hidden">
              <p>Client mengunggah bukti transfer pada layar DP Payment atau Final Payment, kemudian Admin meninjau bukti tersebut pada antrean verifikasi (maksimal 1 &times; 24 jam) untuk menandai Verified atau Rejected.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-7">
              <span>8. Apa yang terjadi jika bukti pembayaran ditolak?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-7" class="accordion-panel is-hidden">
              <p>Admin mencantumkan alasan penolakan. Status menjadi Reupload Required dan Client memiliki batas 1 &times; 24 jam untuk mengunggah ulang bukti yang valid.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-8">
              <span>9. Bagaimana preview dan file final diberikan?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-8" class="accordion-panel is-hidden">
              <p>Freelancer mengunggah Work Preview terlebih dahulu agar Client dapat meninjau progres hasil. File final baru dapat dibuka oleh Client pada layar Final Deliverables setelah pembayaran pelunasan berstatus Verified.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-9">
              <span>10. Berapa kali revisi minor diperbolehkan?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-9" class="accordion-panel is-hidden">
              <p>Client memperoleh maksimal 2 kali revisi minor yang diajukan pada tahap peninjauan Final Deliverables, dan revisi wajib tetap berada dalam ruang lingkup Agreement yang terkunci.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-10">
              <span>11. Bagaimana mengajukan Dispute?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-10" class="accordion-panel is-hidden">
              <p>Jika terjadi ketidaksesuaian terhadap Agreement atau kendala pengerjaan, pihak terkait dapat membuka Dispute dengan memilih order, jenis masalah, deskripsi, dan bukti pendukung agar ditinjau objektif oleh Admin.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-11">
              <span>12. Bagaimana aturan pembatalan dan refund DP?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-11" class="accordion-panel is-hidden">
              <p>Sebelum DP diverifikasi, pembatalan dapat dilakukan dengan alasan. Setelah DP diverifikasi, pembatalan melalui Admin: pembatalan oleh Freelancer menghasilkan refund DP 100%, sedangkan pembatalan oleh Client dinilai dari bukti kerja valid Freelancer (100%, 50%, atau 0%).</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-12">
              <span>13. Bagaimana Freelancer menerima payout?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-12" class="accordion-panel is-hidden">
              <p>Setelah pesanan berstatus Completed, pesanan masuk ke antrean payout Admin. Admin meninjau nominal payout dan menandai status dari Pending menjadi Paid.</p>
            </div>
          </div>

          <div class="accordion-item">
            <button type="button" class="accordion-trigger" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-13">
              <span>14. Apakah pembayaran terhubung ke bank asli?</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div id="faq-panel-13" class="accordion-panel is-hidden">
              <p>Tidak. Pada versi proyek ini, pembayaran menggunakan alur transfer manual/simulasi yang diverifikasi Admin, bukan integrasi payment gateway bank secara langsung.</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
require BASE_PATH . '/app/includes/footer.php';
