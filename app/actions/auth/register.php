<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

// Hanya izinkan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/register.php');
}

// Validasi CSRF token
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    redirect('auth/register.php');
}

// Ambil dan bersihkan input
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
$agreeTerms = isset($_POST['agree_terms']);

// Simpan input lama (kecuali password) untuk ditampilkan kembali jika ada error
$oldInput = [
    'full_name' => $fullName,
    'username' => $username,
    'email' => $email,
];

$errors = [];

// Validasi Nama Lengkap
if ($fullName === '') {
    $errors['full_name'] = 'Nama lengkap wajib diisi.';
} elseif (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
    $errors['full_name'] = 'Nama lengkap harus antara 3 hingga 100 karakter.';
}

// Validasi Username
if ($username === '') {
    $errors['username'] = 'Username wajib diisi.';
} elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
    $errors['username'] = 'Username hanya boleh berisi huruf, angka, dan underscore (3–30 karakter).';
} elseif (find_user_by_username($username) !== null) {
    $errors['username'] = 'Username sudah digunakan. Silakan pilih username lain.';
}

// Validasi Email
if ($email === '') {
    $errors['email'] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid.';
} elseif (find_user_by_email($email) !== null) {
    $errors['email'] = 'Email sudah terdaftar. Silakan gunakan email lain atau masuk.';
}

// Validasi Password
if ($password === '') {
    $errors['password'] = 'Kata sandi wajib diisi.';
} elseif (strlen($password) < 8) {
    $errors['password'] = 'Kata sandi minimal 8 karakter.';
}

// Validasi Konfirmasi Password
if ($passwordConfirm === '') {
    $errors['password_confirm'] = 'Konfirmasi kata sandi wajib diisi.';
} elseif ($password !== $passwordConfirm) {
    $errors['password_confirm'] = 'Konfirmasi kata sandi tidak cocok.';
}

// Validasi Persetujuan Syarat & Ketentuan
if (!$agreeTerms) {
    $errors['agree_terms'] = 'Anda harus menyetujui Terms & Conditions dan Privacy Policy.';
}

// Jika ada error, kembalikan ke halaman register
if (!empty($errors)) {
    set_flash('errors', $errors);
    set_flash('old', $oldInput);
    redirect('auth/register.php');
}

// Hash password dan simpan ke database
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$accountType = 'user';
$status = 'active';

$stmt = db()->prepare(
    'INSERT INTO users (username, email, password_hash, full_name, account_type, status)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('ssssss', $username, $email, $passwordHash, $fullName, $accountType, $status);

if ($stmt->execute()) {
    $stmt->close();
    set_flash('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.');
    redirect('auth/login.php');
} else {
    $stmt->close();
    set_flash('error', 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
    set_flash('old', $oldInput);
    redirect('auth/register.php');
}