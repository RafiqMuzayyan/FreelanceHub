<?php

declare(strict_types=1);

/**
 * Mengamankan output HTML dari XSS.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Membuat URL berdasarkan base URL aplikasi.
 */
function app_url(string $path = ''): string
{
    $baseUrl = rtrim(APP_URL, '/');

    if ($path === '') {
        return $baseUrl . '/';
    }

    return $baseUrl . '/' . ltrim($path, '/');
}

/**
 * Mengarahkan pengguna ke halaman lain.
 */
function redirect(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Memeriksa apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

/**
 * Menghentikan akses dengan HTTP 403.
 */
function abort_forbidden(): void
{
    http_response_code(403);
    exit('403 - Forbidden');
}

function f(string $fullName): string
{
    $cleanName = trim($fullName);
    if ($cleanName === '') {
        return '';
    }

    // Pisahkan kata berdasarkan satu atau lebih spasi
    $words = preg_split('/\s+/', $cleanName);

    // Jika kata pertama hanya 2 karakter (atau kurang) DAN ada kata kedua
    if (mb_strlen($words[0]) <= 2 && isset($words[1])) {
        return mb_substr($words[1], 0, 7);
    }

    return $words[0];
}