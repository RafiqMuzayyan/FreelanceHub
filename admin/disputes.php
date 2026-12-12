<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once BASE_PATH . '/app/functions/order-helpers.php';
require_once BASE_PATH . '/app/functions/agreements.php';
require_once BASE_PATH . '/app/functions/admin-dispute.php';
require_once BASE_PATH . '/app/guards/role-check.php';
require_role('admin');

$currentAdminId = (int) $_SESSION['user']['id'];
$errors = [];
$oldResolutionNote = '';
$oldAdminMessage = '';
$oldDecisionNote = '';
$oldRefundNote = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = (string) ($_POST['action'] ?? '');
    if (in_array($postAction, ['mark_under_review', 'add_admin_dispute_response', 'resolve_dispute'], true)) {
        require_once BASE_PATH . '/app/actions/admin/resolve-dispute.php';
    } elseif (in_array($postAction, ['approve_cancellation', 'reject_cancellation'], true)) {
        require_once BASE_PATH . '/app/actions/admin/decide-cancellation.php';
    } elseif ($postAction === 'process_refund') {
        require_once BASE_PATH . '/app/actions/admin/process-refund.php';
    }
}

$activeTab = trim((string) ($_GET['tab'] ?? 'disputes'));
if (!in_array($activeTab, ['disputes', 'cancellations', 'refunds'], true)) {
    $activeTab = 'disputes';
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$statusFilter = trim((string) ($_GET['status'] ?? ''));
if ($activeTab === 'disputes') {
    if (!in_array($statusFilter, ['all', 'active', 'open', 'under_review', 'resolved', 'closed'], true)) {
        $statusFilter = 'all';
    }
} elseif ($activeTab === 'cancellations') {
    if (!in_array($statusFilter, ['pending', 'approved', 'rejected', 'all'], true)) {
        $statusFilter = 'pending';
    }
} else {
    if (!in_array($statusFilter, ['all', 'pending', 'processed'], true)) {
        $statusFilter = 'all';
    }
}

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage !== false && $currentPage !== null && $currentPage > 0) ? $currentPage : 1;

$selectedOrderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$selectedOrderId = ($selectedOrderId !== false && $selectedOrderId !== null && $selectedOrderId > 0) ? $selectedOrderId : 0;

$caseOrder = $selectedOrderId > 0 ? find_admin_case_order_detail($selectedOrderId) : null;
$caseDispute = $caseOrder !== null ? find_dispute_by_order((int) $caseOrder['id']) : null;
$caseAgreement = $caseOrder !== null
    ? (find_approved_agreement_by_order((int) $caseOrder['id']) ?? find_latest_agreement_by_order((int) $caseOrder['id']))
    : null;
$casePayments = $caseOrder !== null ? find_payments_by_order((int) $caseOrder['id']) : [];
$caseUpdates = $caseOrder !== null ? find_all_order_updates_for_admin((int) $caseOrder['id']) : [];
$caseChatMessages = $caseOrder !== null ? find_chat_messages_by_order((int) $caseOrder['id']) : [];
$caseDisputeResponses = $caseDispute !== null ? find_dispute_responses((int) $caseDispute['id']) : [];

$caseProofsByPayment = [];
foreach ($casePayments as $cp) {
    $caseProofsByPayment[(int) $cp['id']] = find_payment_proofs_by_payment((int) $cp['id']);
}

$isCaseDisputeActive = $caseDispute !== null && in_array((string) $caseDispute['status'], ['open', 'under_review'], true);
$isCaseCancellationPending = $caseOrder !== null
    && (string) $caseOrder['status'] === 'cancellation_review'
    && (string) $caseOrder['cancellation_status'] === 'pending';

$summaryCounts = get_admin_dispute_summary_counts();

if ($activeTab === 'disputes') {
    $tabItems = find_admin_disputes($statusFilter, $searchQuery);
} elseif ($activeTab === 'cancellations') {
    $tabItems = find_admin_cancellation_reviews($statusFilter, $searchQuery);
} else {
    $tabItems = find_admin_refund_queue($statusFilter, $searchQuery);
}

$perPage = 10;
$totalItems = count($tabItems);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$pagedItems = array_slice($tabItems, $offset, $perPage);

$flashSuccess = get_flash('success');
$flashWarning = get_flash('warning');
$flashError = get_flash('error');

$buildTabUrl = static function (array $overrides = []) use ($activeTab, $statusFilter, $searchQuery, $currentPage, $selectedOrderId): string {
    $params = [
        'tab' => $activeTab,
        'status' => $statusFilter,
        'q' => $searchQuery,
        'page' => $currentPage,
        'order_id' => $selectedOrderId > 0 ? $selectedOrderId : null,
    ];

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    if (($params['q'] ?? '') === '') {
        unset($params['q']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    if (empty($params['order_id'])) {
        unset($params['order_id']);
    }

    $query = http_build_query($params);

    return app_url('admin/disputes.php' . ($query !== '' ? '?' . $query : ''));
};

$pageTitle = 'Sengketa, Pembatalan & Refund — Admin FreelanceHub';
$activeAdminMenu = 'disputes';
$topbarBreadcrumb = 'Admin Panel › Sengketa & Pembatalan';
$topbarTitle = 'Sengketa, Pembatalan & Refund';

require_once BASE_PATH . '/app/includes/header.php';
require_once BASE_PATH . '/app/includes/admin-layout-start.php';
?>
        <div class="between mb-6">
          <div>
            <h1 class="h2">Sengketa, Pembatalan &amp; Refund</h1>
            <p class="body-sm text-muted">Periksa Agreement terkunci, bukti kerja, percakapan, serta bukti transfer secara objektif sebelum memutuskan sengketa atau refund.</p>
          </div>
          <a href="<?= e(app_url('admin/payments.php')) ?>" class="btn btn-outline btn-sm">Ke Verifikasi Pembayaran</a>
        </div>

        <?php if ($flashSuccess): ?>
          <div class="alert alert-success mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashSuccess) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashWarning): ?>
          <div class="alert alert-warning mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashWarning) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="alert alert-danger mb-4" data-alert>
            <div class="alert-content">
              <span class="body-sm"><?= e((string) $flashError) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
          <div class="alert alert-danger mb-4">
            <div class="alert-content">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <ul class="body-sm" style="margin:0; padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                  <li><?= e($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <div class="grid grid-4 mb-6">
          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Sengketa Aktif</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['active_disputes'] ?></strong>
            <span class="caption text-muted">Dana &amp; auto-approval dibekukan</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Sengketa Selesai</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['resolved_disputes'] ?></strong>
            <span class="caption text-muted">Sudah diputuskan Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Peninjauan Pembatalan</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['pending_cancellations'] ?></strong>
            <span class="caption text-muted">Menunggu keputusan Admin</span>
          </div>

          <div class="kpi-card">
            <div class="kpi-card__top">
              <span>Refund Pending</span>
              <span class="kpi-card__icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
              </span>
            </div>
            <strong class="h2"><?= $summaryCounts['pending_refunds'] ?></strong>
            <span class="caption text-muted">Menunggu pencairan dana</span>
          </div>
        </div>

        <?php if ($caseOrder !== null): ?>
          <div class="split-main mb-6">
            <div class="stack-md">
              <?php if ($caseDispute !== null): ?>
                <div class="card stack-md">
                  <div class="between">
                    <div>
                      <span class="caption text-muted">Pemeriksaan Sengketa &bull; Order #<?= e((string) $caseOrder['order_code']) ?></span>
                      <h2 class="h3"><?= e((string) $caseDispute['reason']) ?></h2>
                    </div>
                    <span class="<?= e(get_dispute_status_badge_class((string) $caseDispute['status'])) ?>">
                      <?= e(format_dispute_status_label((string) $caseDispute['status'])) ?>
                    </span>
                  </div>

                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Laporan Pembuka Sengketa (<?= e((string) $caseDispute['opener_name']) ?>)</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) $caseDispute['description'])) ?></p>
                    <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $caseDispute['created_at']))) ?></span>
                  </div>

                  <?php if ($isCaseDisputeActive): ?>
                    <div class="alert alert-warning">
                      <div class="alert-content">
                        <span class="body-sm">Sengketa aktif membekukan dana dan menonaktifkan auto-approval hasil akhir hingga Admin menetapkan keputusan objektif berdasarkan Agreement dan bukti.</span>
                      </div>
                    </div>

                    <div class="cluster">
                      <?php if ((string) $caseDispute['status'] === 'open'): ?>
                        <form method="POST" action="">
                          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                          <input type="hidden" name="action" value="mark_under_review">
                          <input type="hidden" name="dispute_id" value="<?= (int) $caseDispute['id'] ?>">
                          <input type="hidden" name="order_id" value="<?= (int) $caseOrder['id'] ?>">
                          <button type="submit" class="btn btn-outline">Tandai Under Review</button>
                        </form>
                      <?php endif; ?>
                      <button type="button" class="btn btn-primary" data-modal-open="resolve-dispute-modal">Tetapkan Keputusan Sengketa</button>
                    </div>
                  <?php else: ?>
                    <div class="alert alert-success">
                      <div class="alert-content">
                        <div class="stack-xs">
                          <strong class="body-sm">Keputusan Akhir: <?= e(format_dispute_decision_label($caseDispute['decision'] ?? null)) ?></strong>
                          <?php if (!empty($caseDispute['resolution_note'])): ?>
                            <p class="body-sm"><?= nl2br(e((string) $caseDispute['resolution_note'])) ?></p>
                          <?php endif; ?>
                          <?php if (!empty($caseDispute['resolved_at'])): ?>
                            <span class="caption">Diputuskan pada <?= e(date('d M Y, H:i', strtotime((string) $caseDispute['resolved_at']))) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <?php if ((string) ($caseOrder['cancellation_status'] ?? 'none') !== 'none'): ?>
                <div class="card stack-md">
                  <div class="between">
                    <div>
                      <span class="caption text-muted">Peninjauan Pembatalan &bull; <?= e(format_cancellation_type_label($caseOrder['cancellation_type'] ?? null)) ?></span>
                      <h2 class="h4">Permohonan Pembatalan — #<?= e((string) $caseOrder['order_code']) ?></h2>
                    </div>
                    <span class="<?= e(get_cancellation_status_badge_class((string) $caseOrder['cancellation_status'])) ?>">
                      <?= e(format_cancellation_status_label((string) $caseOrder['cancellation_status'])) ?>
                    </span>
                  </div>

                  <div class="card-muted stack-xs">
                    <strong class="body-sm">Alasan Pengajuan (<?= e((string) ($caseOrder['requester_name'] ?: 'Sistem / Pengguna')) ?>)</strong>
                    <p class="body-sm text-muted"><?= nl2br(e((string) ($caseOrder['cancellation_reason'] ?? '-'))) ?></p>
                    <?php if (!empty($caseOrder['cancellation_requested_at'])): ?>
                      <span class="caption text-muted">Diajukan <?= e(date('d M Y, H:i', strtotime((string) $caseOrder['cancellation_requested_at']))) ?></span>
                    <?php endif; ?>
                  </div>

                  <?php if ($isCaseCancellationPending): ?>
                    <div class="cluster">
                      <button type="button" class="btn btn-primary" data-modal-open="approve-cancel-modal">Setujui Pembatalan &amp; Atur Refund</button>
                      <button type="button" class="btn btn-outline" data-modal-open="reject-cancel-modal">Tolak Pembatalan</button>
                    </div>
                  <?php elseif (!empty($caseOrder['cancellation_decision_note'])): ?>
                    <div class="card-muted stack-xs">
                      <strong class="body-sm">Catatan Keputusan Admin<?= !empty($caseOrder['decider_name']) ? ' (' . e((string) $caseOrder['decider_name']) . ')' : '' ?>:</strong>
                      <p class="body-sm text-muted"><?= nl2br(e((string) $caseOrder['cancellation_decision_note'])) ?></p>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <div class="card stack-md">
                <div class="between">
                  <h3 class="h4">Agreement Terkunci &amp; Ketentuan Kerja</h3>
                  <?php if ($caseAgreement !== null): ?>
                    <span class="badge badge-primary">Versi <?= (int) $caseAgreement['version_no'] ?> &bull; <?= e(strtoupper((string) $caseAgreement['status'])) ?></span>
                  <?php endif; ?>
                </div>

                <?php if ($caseAgreement === null): ?>
                  <p class="body-sm text-muted">Belum ada Agreement yang tercatat pada pesanan ini.</p>
                <?php else: ?>
                  <div class="kv-list">
                    <div class="kv-row">
                      <span class="kv-label">Total Harga / DP / Pelunasan</span>
                      <span class="kv-value price-text">
                        <?= e(format_rupiah($caseAgreement['total_amount'])) ?> /
                        <?= e(format_rupiah($caseAgreement['dp_amount'])) ?> /
                        <?= e(format_rupiah($caseAgreement['remaining_amount'])) ?>
                      </span>
                    </div>
                    <div class="kv-row">
                      <span class="kv-label">Estimasi Durasi Kerja</span>
                      <span class="kv-value"><?= (int) $caseAgreement['estimated_duration_days'] ?> hari</span>
                    </div>
                  </div>
                  <div>
                    <strong class="body-sm">Ruang Lingkup Pekerjaan:</strong>
                    <p class="body-sm text-muted mt-1"><?= nl2br(e((string) $caseAgreement['scope_description'])) ?></p>
                  </div>
                  <div>
                    <strong class="body-sm">Deliverables:</strong>
                    <p class="body-sm text-muted mt-1"><?= nl2br(e((string) $caseAgreement['deliverables_description'])) ?></p>
                  </div>
                  <?php if (!empty($caseAgreement['terms'])): ?>
                    <div>
                      <strong class="body-sm">Ketentuan Tambahan:</strong>
                      <p class="body-sm text-muted mt-1"><?= nl2br(e((string) $caseAgreement['terms'])) ?></p>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>

              <div class="card stack-md">
                <div class="between">
                  <h3 class="h4">Bukti Pekerjaan (Progres, Preview &amp; Hasil Final)</h3>
                  <span class="badge"><?= count($caseUpdates) ?> Catatan</span>
                </div>
                <?php if ($caseUpdates === []): ?>
                  <p class="body-sm text-muted">Freelancer belum mengirimkan update progres, preview, maupun hasil final pada pesanan ini.</p>
                <?php else: ?>
                  <div class="stack-xs">
                    <?php foreach ($caseUpdates as $upd): ?>
                      <?php
                        $updPath = (string) ($upd['file_path'] ?? '');
                        $isExternalLink = str_starts_with($updPath, 'http://') || str_starts_with($updPath, 'https://');
                      ?>
                      <div class="card-muted stack-xs">
                        <div class="between">
                          <div class="cluster-sm">
                            <span class="badge badge-primary"><?= e(format_order_update_type_label((string) $upd['update_type'])) ?> v<?= (int) $upd['version_no'] ?></span>
                            <strong class="body-sm"><?= e((string) ($upd['original_file_name'] ?: $upd['uploader_name'])) ?></strong>
                          </div>
                          <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $upd['created_at']))) ?></span>
                        </div>
                        <?php if (!empty($upd['message'])): ?>
                          <p class="body-sm text-muted"><?= nl2br(e((string) $upd['message'])) ?></p>
                        <?php endif; ?>
                        <?php if ($isExternalLink): ?>
                          <div class="file-row">
                            <code class="caption"><?= e($updPath) ?></code>
                            <a href="<?= e($updPath) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">Buka Link Hasil</a>
                          </div>
                        <?php elseif ($updPath !== ''): ?>
                          <p class="caption text-muted">
                            File privat: <strong><?= e((string) ($upd['original_file_name'] ?: basename($updPath))) ?></strong>
                            (<?= e(format_payment_file_size($upd['file_size'] !== null ? (int) $upd['file_size'] : null)) ?>)
                          </p>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="card stack-md">
                <div class="between">
                  <h3 class="h4">Data Pembayaran, Bukti Transfer &amp; Status Refund</h3>
                  <a href="<?= e(app_url('admin/payments.php?order_id=' . (int) $caseOrder['id'])) ?>" class="btn btn-outline btn-sm">Detail di Verifikasi Bayar</a>
                </div>

                <?php if ($casePayments === []): ?>
                  <p class="body-sm text-muted">Belum ada catatan pembayaran pada pesanan ini.</p>
                <?php else: ?>
                  <div class="stack-sm">
                    <?php foreach ($casePayments as $cp): ?>
                      <?php
                        $cpId = (int) $cp['id'];
                        $cpStatus = (string) $cp['status'];
                        $cpRefundStatus = (string) ($cp['refund_status'] ?? 'none');
                        $cpProofs = $caseProofsByPayment[$cpId] ?? [];
                      ?>
                      <div class="card-muted stack-sm">
                        <div class="between">
                          <div class="cluster-sm">
                            <strong class="body-sm"><?= e(format_payment_type_label((string) $cp['payment_type'])) ?> — <?= e(format_rupiah($cp['amount'])) ?></strong>
                            <span class="<?= e(get_payment_status_badge_class($cpStatus)) ?>"><?= e(format_payment_status_label($cpStatus)) ?></span>
                          </div>
                          <?php if ($cpRefundStatus !== 'none'): ?>
                            <span class="<?= e(get_refund_status_badge_class($cpRefundStatus)) ?>">
                              <?= e(format_refund_status_label($cpRefundStatus)) ?>: <?= e(format_rupiah($cp['refund_amount'])) ?>
                            </span>
                          <?php endif; ?>
                        </div>

                        <?php if (!empty($cp['refund_reason'])): ?>
                          <p class="caption text-muted"><strong>Keterangan Refund:</strong> <?= nl2br(e((string) $cp['refund_reason'])) ?></p>
                        <?php endif; ?>

                        <?php if ($cpProofs !== []): ?>
                          <div class="cluster-sm">
                            <?php foreach ($cpProofs as $pr): ?>
                              <a href="<?= e(app_url('pages/download-payment-proof.php?id=' . (int) $pr['id'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                Bukti #<?= (int) $pr['id'] ?> (<?= e((string) $pr['status']) ?>)
                              </a>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>

                        <?php if ($cpRefundStatus === 'pending'): ?>
                          <div>
                            <button type="button" class="btn btn-primary btn-sm" data-modal-open="process-refund-modal-<?= $cpId ?>">
                              Proses Pencairan Refund (<?= e(format_rupiah($cp['refund_amount'])) ?>)
                            </button>
                          </div>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="card stack-md">
                <h3 class="h4">Riwayat Chat Order &amp; Klarifikasi Sengketa</h3>

                <?php if ($caseChatMessages !== []): ?>
                  <div class="stack-xs">
                    <strong class="body-sm">Percakapan Chat Order (<?= count($caseChatMessages) ?> pesan)</strong>
                    <div class="stack-xs" style="max-height:260px; overflow-y:auto; padding-right:4px;">
                      <?php foreach ($caseChatMessages as $msg): ?>
                        <div class="card-muted stack-xs">
                          <strong class="caption">
                            <?= e((string) $msg['sender_name']) ?>
                            (<?= (int) $msg['sender_id'] === (int) $caseOrder['client_id'] ? 'Client' : 'Freelancer' ?>)
                          </strong>
                          <p class="body-sm text-muted"><?= nl2br(e((string) $msg['message_text'])) ?></p>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php else: ?>
                  <p class="caption text-muted">Tidak ada riwayat chat negosiasi pada pesanan ini.</p>
                <?php endif; ?>

                <?php if ($caseDispute !== null): ?>
                  <hr class="divider" style="margin:4px 0;">
                  <div class="stack-xs">
                    <strong class="body-sm">Tanggapan &amp; Klarifikasi Sengketa (<?= count($caseDisputeResponses) ?> entri)</strong>
                    <?php if ($caseDisputeResponses === []): ?>
                      <p class="caption text-muted">Belum ada tanggapan klarifikasi tambahan.</p>
                    <?php else: ?>
                      <?php foreach ($caseDisputeResponses as $resp): ?>
                        <div class="card-muted stack-xs">
                          <div class="between">
                            <strong class="caption"><?= e((string) $resp['sender_name']) ?> (<?= e((string) $resp['sender_role']) ?>)</strong>
                            <span class="caption text-muted"><?= e(date('d M Y, H:i', strtotime((string) $resp['created_at']))) ?></span>
                          </div>
                          <p class="body-sm text-muted"><?= nl2br(e((string) $resp['message_text'])) ?></p>
                        </div>
                      <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($isCaseDisputeActive): ?>
                      <form class="stack-sm mt-2" method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add_admin_dispute_response">
                        <input type="hidden" name="dispute_id" value="<?= (int) $caseDispute['id'] ?>">
                        <input type="hidden" name="order_id" value="<?= (int) $caseOrder['id'] ?>">
                        <div class="form-field">
                          <label for="admin-dispute-note" class="form-label">Kirim Permintaan Klarifikasi / Catatan Admin</label>
                          <textarea
                            id="admin-dispute-note"
                            name="admin_response_text"
                            class="textarea"
                            minlength="5"
                            maxlength="2000"
                            placeholder="Tuliskan pertanyaan atau permintaan bukti tambahan kepada Client & Freelancer..."
                            required
                          ><?= e($oldAdminMessage) ?></textarea>
                        </div>
                        <div>
                          <button type="submit" class="btn btn-outline btn-sm">Kirim Pesan Admin</button>
                        </div>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <aside class="card stack-md">
              <div class="between">
                <h3 class="h5">Ringkasan Kasus</h3>
                <a href="<?= e($buildTabUrl(['order_id' => null])) ?>" class="btn btn-ghost btn-sm">Tutup</a>
              </div>
              <div class="kv-list">
                <div class="kv-row">
                  <span class="kv-label">Order Code</span>
                  <span class="kv-value">#<?= e((string) $caseOrder['order_code']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Layanan</span>
                  <span class="kv-value"><?= e((string) $caseOrder['service_title']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Client</span>
                  <span class="kv-value"><?= e((string) $caseOrder['client_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Freelancer</span>
                  <span class="kv-value"><?= e((string) $caseOrder['freelancer_name']) ?></span>
                </div>
                <div class="kv-row">
                  <span class="kv-label">Status Order</span>
                  <span class="kv-value">
                    <span class="<?= e(get_order_status_badge_class((string) $caseOrder['status'])) ?>">
                      <?= e(format_order_status_label((string) $caseOrder['status'])) ?>
                    </span>
                  </span>
                </div>
                <?php if (!empty($caseOrder['work_started_at'])): ?>
                  <div class="kv-row">
                    <span class="kv-label">Mulai Kerja</span>
                    <span class="kv-value"><?= e(date('d M Y, H:i', strtotime((string) $caseOrder['work_started_at']))) ?></span>
                  </div>
                <?php endif; ?>
                <?php if (!empty($caseOrder['work_deadline_at'])): ?>
                  <div class="kv-row">
                    <span class="kv-label">Deadline Kerja</span>
                    <span class="kv-value"><?= e(date('d M Y, H:i', strtotime((string) $caseOrder['work_deadline_at']))) ?></span>
                  </div>
                <?php endif; ?>
              </div>

              <hr class="divider" style="margin:4px 0;">
              <a href="<?= e(app_url('admin/payments.php?order_id=' . (int) $caseOrder['id'])) ?>" class="btn btn-outline btn-sm btn-block">
                Buka di Verifikasi Pembayaran
              </a>
            </aside>
          </div>
        <?php endif; ?>

        <div class="tabs" role="tablist" aria-label="Kategori penanganan Admin">
          <a
            href="<?= e($buildTabUrl(['tab' => 'disputes', 'status' => 'all', 'page' => 1])) ?>"
            class="tab-btn<?= $activeTab === 'disputes' ? ' is-active' : '' ?>"
            style="display:inline-flex; align-items:center; justify-content:center;"
          >
            Sengketa (<?= $summaryCounts['active_disputes'] ?> Aktif)
          </a>
          <a
            href="<?= e($buildTabUrl(['tab' => 'cancellations', 'status' => 'pending', 'page' => 1])) ?>"
            class="tab-btn<?= $activeTab === 'cancellations' ? ' is-active' : '' ?>"
            style="display:inline-flex; align-items:center; justify-content:center;"
          >
            Peninjauan Pembatalan (<?= $summaryCounts['pending_cancellations'] ?> Pending)
          </a>
          <a
            href="<?= e($buildTabUrl(['tab' => 'refunds', 'status' => 'all', 'page' => 1])) ?>"
            class="tab-btn<?= $activeTab === 'refunds' ? ' is-active' : '' ?>"
            style="display:inline-flex; align-items:center; justify-content:center;"
          >
            Antrean Refund (<?= $summaryCounts['pending_refunds'] ?> Pending)
          </a>
        </div>

        <div class="card card-compact mb-4">
          <form class="form-grid filter-bar-3" method="GET" action="">
            <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
            <?php if ($selectedOrderId > 0): ?>
              <input type="hidden" name="order_id" value="<?= $selectedOrderId ?>">
            <?php endif; ?>

            <div class="form-field">
              <label for="case-search" class="form-label">Cari Order / Layanan / Nama</label>
              <input
                id="case-search"
                name="q"
                type="search"
                class="input"
                placeholder="Cari kode order, judul layanan, atau nama pihak..."
                value="<?= e($searchQuery) ?>"
              >
            </div>

            <div class="form-field">
              <label for="case-status" class="form-label">Filter Status</label>
              <select id="case-status" name="status" class="select">
                <?php if ($activeTab === 'disputes'): ?>
                  <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Sengketa</option>
                  <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif (Open &amp; Under Review)</option>
                  <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                  <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : '' ?>>Under Review</option>
                  <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                  <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed</option>
                <?php elseif ($activeTab === 'cancellations'): ?>
                  <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu Keputusan</option>
                  <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Disetujui</option>
                  <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                  <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Riwayat</option>
                <?php else: ?>
                  <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Refund</option>
                  <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu Pencairan</option>
                  <option value="processed" <?= $statusFilter === 'processed' ? 'selected' : '' ?>>Sudah Diproses</option>
                <?php endif; ?>
              </select>
            </div>

            <div class="cluster-sm">
              <button type="submit" class="btn btn-primary">Filter</button>
              <?php if ($searchQuery !== ''): ?>
                <a href="<?= e($buildTabUrl(['q' => null, 'page' => 1])) ?>" class="btn btn-ghost">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <div class="table-wrap">
          <?php if ($activeTab === 'disputes'): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order &amp; Masalah</th>
                  <th>Client / Freelancer</th>
                  <th>Pembuka</th>
                  <th>Status Sengketa</th>
                  <th>Keputusan</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($pagedItems === []): ?>
                  <tr>
                    <td colspan="6" class="body-sm text-muted" style="text-align:center; padding:28px;">
                      Belum ada data sengketa yang cocok dengan filter saat ini.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($pagedItems as $row): ?>
                    <?php $isSelected = ($selectedOrderId === (int) $row['order_id']); ?>
                    <tr<?= $isSelected ? ' style="background-color: var(--color-primary-tint);"' : '' ?>>
                      <td data-label="Order & Masalah">
                        <strong>#<?= e((string) $row['order_code']) ?></strong>
                        <div class="caption"><?= e((string) $row['reason']) ?></div>
                        <div class="caption text-muted"><?= e((string) $row['service_title']) ?></div>
                      </td>
                      <td data-label="Pihak">
                        <div class="body-sm">Client: <?= e((string) $row['client_name']) ?></div>
                        <div class="caption text-muted">Freelancer: <?= e((string) $row['freelancer_name']) ?></div>
                      </td>
                      <td data-label="Pembuka">
                        <div class="body-sm"><?= e((string) $row['opener_name']) ?></div>
                        <div class="caption text-muted"><?= e(date('d M Y', strtotime((string) $row['created_at']))) ?></div>
                      </td>
                      <td data-label="Status">
                        <span class="<?= e(get_dispute_status_badge_class((string) $row['status'])) ?>">
                          <?= e(format_dispute_status_label((string) $row['status'])) ?>
                        </span>
                      </td>
                      <td data-label="Keputusan">
                        <span class="caption"><?= e(format_dispute_decision_label($row['decision'] ?? null)) ?></span>
                      </td>
                      <td data-label="Aksi">
                        <a
                          href="<?= e($buildTabUrl(['order_id' => (int) $row['order_id']])) ?>"
                          class="btn <?= in_array((string) $row['status'], ['open', 'under_review'], true) ? 'btn-primary' : 'btn-outline' ?> btn-sm"
                        >
                          Periksa Kasus
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>

          <?php elseif ($activeTab === 'cancellations'): ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order &amp; Layanan</th>
                  <th>Pihak &amp; Pemohon</th>
                  <th>Jenis Pengajuan</th>
                  <th>DP Terkait</th>
                  <th>Status Keputusan</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($pagedItems === []): ?>
                  <tr>
                    <td colspan="6" class="body-sm text-muted" style="text-align:center; padding:28px;">
                      Tidak ada permohonan pembatalan yang cocok dengan filter saat ini.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($pagedItems as $row): ?>
                    <?php $isSelected = ($selectedOrderId === (int) $row['order_id']); ?>
                    <tr<?= $isSelected ? ' style="background-color: var(--color-primary-tint);"' : '' ?>>
                      <td data-label="Order & Layanan">
                        <strong>#<?= e((string) $row['order_code']) ?></strong>
                        <div class="caption text-muted"><?= e((string) $row['service_title']) ?></div>
                      </td>
                      <td data-label="Pihak">
                        <div class="body-sm">Client: <?= e((string) $row['client_name']) ?></div>
                        <div class="caption text-muted">Freelancer: <?= e((string) $row['freelancer_name']) ?></div>
                        <?php if (!empty($row['requester_name'])): ?>
                          <div class="caption">Pemohon: <strong><?= e((string) $row['requester_name']) ?></strong></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Jenis">
                        <span class="badge"><?= e(format_cancellation_type_label($row['cancellation_type'] ?? null)) ?></span>
                      </td>
                      <td data-label="DP Terkait">
                        <?php if ($row['dp_amount'] !== null): ?>
                          <strong class="price-text"><?= e(format_rupiah($row['dp_amount'])) ?></strong>
                          <div class="caption text-muted"><?= e(format_payment_status_label((string) $row['dp_payment_status'])) ?></div>
                        <?php else: ?>
                          <span class="caption text-muted">Belum ada DP</span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Status">
                        <span class="<?= e(get_cancellation_status_badge_class((string) $row['cancellation_status'])) ?>">
                          <?= e(format_cancellation_status_label((string) $row['cancellation_status'])) ?>
                        </span>
                      </td>
                      <td data-label="Aksi">
                        <a
                          href="<?= e($buildTabUrl(['order_id' => (int) $row['order_id']])) ?>"
                          class="btn <?= (string) $row['cancellation_status'] === 'pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm"
                        >
                          <?= (string) $row['cancellation_status'] === 'pending' ? 'Tinjau & Putuskan' : 'Lihat Detail' ?>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>

          <?php else: ?>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Order &amp; Jenis</th>
                  <th>Client / Freelancer</th>
                  <th>Nominal Refund</th>
                  <th>Status Refund</th>
                  <th>Keterangan</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($pagedItems === []): ?>
                  <tr>
                    <td colspan="6" class="body-sm text-muted" style="text-align:center; padding:28px;">
                      Belum ada antrean atau riwayat refund pada filter saat ini.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($pagedItems as $row): ?>
                    <?php $isSelected = ($selectedOrderId === (int) $row['order_id']); ?>
                    <tr<?= $isSelected ? ' style="background-color: var(--color-primary-tint);"' : '' ?>>
                      <td data-label="Order & Jenis">
                        <strong>#<?= e((string) $row['order_code']) ?></strong>
                        <div class="caption text-muted"><?= e(format_payment_type_label((string) $row['payment_type'])) ?></div>
                      </td>
                      <td data-label="Pihak">
                        <div class="body-sm">Client: <?= e((string) $row['client_name']) ?></div>
                        <div class="caption text-muted">Freelancer: <?= e((string) $row['freelancer_name']) ?></div>
                      </td>
                      <td data-label="Nominal Refund">
                        <strong class="price-text text-primary"><?= e(format_rupiah($row['refund_amount'])) ?></strong>
                        <div class="caption text-muted">Dari bayar: <?= e(format_rupiah($row['paid_amount'])) ?></div>
                      </td>
                      <td data-label="Status Refund">
                        <span class="<?= e(get_refund_status_badge_class((string) $row['refund_status'])) ?>">
                          <?= e(format_refund_status_label((string) $row['refund_status'])) ?>
                        </span>
                      </td>
                      <td data-label="Keterangan">
                        <span class="caption text-muted"><?= e(mb_strimwidth((string) ($row['refund_reason'] ?? '-'), 0, 90, '...')) ?></span>
                      </td>
                      <td data-label="Aksi">
                        <a
                          href="<?= e($buildTabUrl(['order_id' => (int) $row['order_id']])) ?>"
                          class="btn <?= (string) $row['refund_status'] === 'pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm"
                        >
                          <?= (string) $row['refund_status'] === 'pending' ? 'Proses Refund' : 'Lihat Detail' ?>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Navigasi halaman">
            <a href="<?= e($buildTabUrl(['page' => max(1, $currentPage - 1)])) ?>" class="page-link<?= $currentPage <= 1 ? ' is-disabled' : '' ?>">&laquo; Sebelumnya</a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e($buildTabUrl(['page' => $p])) ?>" class="page-link<?= $p === $currentPage ? ' is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a href="<?= e($buildTabUrl(['page' => min($totalPages, $currentPage + 1)])) ?>" class="page-link<?= $currentPage >= $totalPages ? ' is-disabled' : '' ?>">Berikutnya &raquo;</a>
          </nav>
        <?php endif; ?>

        <?php if ($isCaseDisputeActive && $caseOrder !== null && $caseDispute !== null): ?>
          <div id="resolve-dispute-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="resolve-dispute-title">
              <div class="modal-header">
                <h2 id="resolve-dispute-title" class="h4">Tetapkan Keputusan Sengketa — #<?= e((string) $caseOrder['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="resolve_dispute">
                <input type="hidden" name="dispute_id" value="<?= (int) $caseDispute['id'] ?>">
                <input type="hidden" name="order_id" value="<?= (int) $caseOrder['id'] ?>">

                <div class="form-field">
                  <label class="form-label">Keputusan Akhir <span class="form-required">*</span></label>
                  <label class="check-row">
                    <input type="radio" name="decision" value="client_wins" required>
                    <span><strong>Client Menang</strong> — Pesanan dibatalkan dan pembayaran terverifikasi masuk antrean refund 100%.</span>
                  </label>
                  <label class="check-row">
                    <input type="radio" name="decision" value="freelancer_wins" required>
                    <span><strong>Freelancer Menang</strong> — Agreement awal tetap berlaku (jika pelunasan sudah Verified pesanan selesai; jika belum, hasil final tetap terkunci sampai pelunasan diverifikasi).</span>
                  </label>
                </div>

                <div class="form-field">
                  <label for="resolve-note-input" class="form-label">Alasan &amp; Pertimbangan Keputusan Admin <span class="form-required">*</span></label>
                  <textarea
                    id="resolve-note-input"
                    name="resolution_note"
                    class="textarea"
                    minlength="15"
                    maxlength="1500"
                    placeholder="Jelaskan dasar keputusan berdasarkan Agreement terkunci, bukti kerja, dan riwayat chat..."
                    required
                  ><?= e($oldResolutionNote) ?></textarea>
                  <p class="form-hint">Minimal 15 karakter.</p>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-primary">Simpan Keputusan Sengketa</button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($isCaseCancellationPending && $caseOrder !== null): ?>
          <?php
            $cancelType = (string) ($caseOrder['cancellation_type'] ?? '');
            $isAuto100Refund = in_array($cancelType, ['freelancer_request', 'missed_deadline'], true);
            $refundOptions = get_client_cancellation_refund_options();
          ?>
          <div id="approve-cancel-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="approve-cancel-title">
              <div class="modal-header">
                <h2 id="approve-cancel-title" class="h4">Setujui Pembatalan — #<?= e((string) $caseOrder['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="approve_cancellation">
                <input type="hidden" name="order_id" value="<?= (int) $caseOrder['id'] ?>">

                <?php if ($isAuto100Refund): ?>
                  <input type="hidden" name="dp_refund_percent" value="100">
                  <div class="alert alert-info">
                    <div class="alert-content">
                      <span class="body-sm">Sesuai aturan bisnis, pembatalan dari Freelancer setelah DP Verified atau karena melewati deadline menghasilkan <strong>Refund DP 100%</strong> untuk Client.</span>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="form-field">
                    <label class="form-label">Keputusan Refund DP (Matriks Bukti Pekerjaan) <span class="form-required">*</span></label>
                    <?php foreach ($refundOptions as $pct => $label): ?>
                      <label class="check-row">
                        <input type="radio" name="dp_refund_percent" value="<?= (int) $pct ?>" <?= $pct === 100 ? 'checked' : '' ?> required>
                        <span><?= e($label) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="form-field">
                  <label for="approve-cancel-note" class="form-label">Catatan Keputusan Admin <span class="form-required">*</span></label>
                  <textarea
                    id="approve-cancel-note"
                    name="decision_note"
                    class="textarea"
                    minlength="15"
                    maxlength="1500"
                    placeholder="Jelaskan dasar keputusan pembatalan dan evaluasi bukti pekerjaan..."
                    required
                  ><?= e($oldDecisionNote) ?></textarea>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-danger">Setujui Pembatalan</button>
                </div>
              </form>
            </div>
          </div>

          <div id="reject-cancel-modal" class="modal-backdrop is-hidden" aria-hidden="true">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="reject-cancel-title">
              <div class="modal-header">
                <h2 id="reject-cancel-title" class="h4">Tolak Permohonan Pembatalan — #<?= e((string) $caseOrder['order_code']) ?></h2>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
              <form class="stack-md" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="reject_cancellation">
                <input type="hidden" name="order_id" value="<?= (int) $caseOrder['id'] ?>">

                <p class="body-sm text-muted">Menolak pembatalan akan mengembalikan status pesanan ke tahap pengerjaan/pembayaran sebelumnya agar proyek tetap berjalan.</p>

                <div class="form-field">
                  <label for="reject-cancel-note" class="form-label">Alasan Penolakan Pembatalan <span class="form-required">*</span></label>
                  <textarea
                    id="reject-cancel-note"
                    name="decision_note"
                    class="textarea"
                    minlength="15"
                    maxlength="1500"
                    placeholder="Jelaskan alasan penolakan permohonan pembatalan..."
                    required
                  ><?= e($oldDecisionNote) ?></textarea>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                  <button type="submit" class="btn btn-primary">Tolak Pembatalan</button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <?php foreach ($casePayments as $cp): ?>
          <?php if ((string) ($cp['refund_status'] ?? 'none') === 'pending'): ?>
            <?php $cpId = (int) $cp['id']; ?>
            <div id="process-refund-modal-<?= $cpId ?>" class="modal-backdrop is-hidden" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="refund-modal-title-<?= $cpId ?>">
                <div class="modal-header">
                  <h2 id="refund-modal-title-<?= $cpId ?>" class="h4">Proses Pencairan Refund</h2>
                  <button type="button" class="icon-btn" data-modal-close aria-label="Tutup">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  </button>
                </div>
                <form class="stack-md" method="POST" action="">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="process_refund">
                  <input type="hidden" name="payment_id" value="<?= $cpId ?>">

                  <p class="body-sm text-muted">
                    Anda akan menandai refund sebesar <strong><?= e(format_rupiah($cp['refund_amount'])) ?></strong>
                    untuk Order <strong>#<?= e((string) $caseOrder['order_code']) ?></strong> sebagai <strong>Refund Telah Diproses</strong>.
                  </p>

                  <div class="form-field">
                    <label for="refund-note-<?= $cpId ?>" class="form-label">Referensi / Catatan Transfer Refund (Opsional)</label>
                    <textarea
                      id="refund-note-<?= $cpId ?>"
                      name="refund_transfer_note"
                      class="textarea"
                      maxlength="500"
                      placeholder="Contoh: Transfer manual ke rekening Client Ref #RF-20261212-01"
                    ><?= e($oldRefundNote) ?></textarea>
                  </div>

                  <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Tandai Refund Diproses</button>
                  </div>
                </form>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
<?php require_once BASE_PATH . '/app/includes/admin-layout-end.php'; ?>
