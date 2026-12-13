<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Permintaan logout tidak valid.');
    redirect('index.php');
}

logout_user();

// Mulai session baru sementara untuk mengirim pesan flash
session_start();
set_flash('success', 'Anda telah berhasil keluar dari akun.');
redirect('auth/login.php');