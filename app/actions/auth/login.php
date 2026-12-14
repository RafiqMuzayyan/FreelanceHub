<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    redirect('auth/login.php');
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

$oldInput = [
    'email' => $email,
];

$errors = [];

if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid.';
}

if ($password === '') {
    $errors['password'] = 'Kata sandi wajib diisi.';
}

if (!empty($errors)) {
    set_flash('errors', $errors);
    set_flash('old', $oldInput);
    redirect('auth/login.php');
}

// Cari user berdasarkan email
$user = find_user_by_email($email);

if ($user === null || !password_verify($password, $user['password_hash'])) {
    set_flash('error', 'Email atau kata sandi salah.');
    set_flash('old', $oldInput);
    redirect('auth/login.php');
}

// Tolak akun yang berstatus suspended
if (($user['status'] ?? '') !== 'active') {
    set_flash('error', 'Akun Anda sedang ditangguhkan (suspended). Silakan hubungi administrator.');
    set_flash('old', $oldInput);
    redirect('auth/login.php');
}

// Simpan session login dan arahkan ke halaman utama
login_user($user);
set_flash('success', 'Selamat datang kembali, ' . $user['full_name'] . '!');

if($user['account_type'] == 'admin'){
    redirect('admin/dashboard.php');
}else{
    redirect('client/dashboard.php');
}

