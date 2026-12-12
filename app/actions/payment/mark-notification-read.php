<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['mark_single_read', 'mark_all_read'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
    redirect('pages/notifications.php');
}

/**
 * Memastikan path redirect internal aman (mencegah open redirect).
 */
$sanitizeInternalPath = static function (?string $rawPath, string $fallback = 'pages/notifications.php'): string {
    $candidate = trim((string) $rawPath);

    if ($candidate === '' || str_contains($candidate, "\r") || str_contains($candidate, "\n")) {
        return $fallback;
    }

    if (str_starts_with($candidate, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $candidate) === 1) {
        return $fallback;
    }

    $trimmed = ltrim($candidate, '/');

    if (
        preg_match('/^(client|freelance|admin|pages)\/[a-zA-Z0-9._\/-]+(\?[a-zA-Z0-9_=&%.-]+)?$/', $trimmed) === 1
        || preg_match('/^index\.php(\?[a-zA-Z0-9_=&%.-]+)?$/', $trimmed) === 1
    ) {
        return $trimmed;
    }

    return $fallback;
};

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$redirectTarget = $sanitizeInternalPath($_POST['redirect_to'] ?? null, 'pages/notifications.php');

if ($postAction === 'mark_single_read') {
    $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);

    if ($notificationId !== false && $notificationId !== null && $notificationId > 0) {
        mark_notification_as_read($notificationId, $currentUserId);
    }

    $actionUrl = $sanitizeInternalPath($_POST['action_url'] ?? null, $redirectTarget);
    redirect($actionUrl);
}

// mark_all_read
$markedCount = mark_all_notifications_as_read($currentUserId);

if ($markedCount > 0) {
    set_flash('success', "{$markedCount} notifikasi ditandai sudah dibaca.");
} else {
    set_flash('success', 'Seluruh notifikasi sudah dalam status dibaca.');
}

redirect($redirectTarget);
