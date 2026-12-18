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
    $errorCode = 403;
    require BASE_PATH . '/pages/error.php';
    exit;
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

function get_avatar_initials(string $name): string
{
    $name = trim((string) preg_replace('/\s+/', ' ', $name));
    if ($name === '') {
        return 'U';
    }

    $parts = explode(' ', $name);
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    }

    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $second = mb_substr($parts[1], 0, 1, 'UTF-8');

    return mb_strtoupper($first . $second, 'UTF-8');
}

function render_avatar(?string $avatarPath, string $name, string $size = 'sm', ?string $resolvedUrl = null): string
{
    $rawPath = trim((string) ($avatarPath ?? ''));
    $isExternal = str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://');
    $hasAvatar = $rawPath !== '' && ($isExternal || is_file(BASE_PATH . '/' . ltrim($rawPath, '/')));

    $sizeClass = $size !== '' ? ' avatar-' . $size : '';
    $classes = 'avatar' . $sizeClass . ($hasAvatar ? '' : ' avatar-initials');

    if ($hasAvatar) {
        if ($resolvedUrl !== null && trim($resolvedUrl) !== '') {
            $url = $resolvedUrl;
        } elseif ($isExternal) {
            $url = $rawPath;
        } else {
            $url = app_url(ltrim($rawPath, '/'));
        }
        $inner = '<img src="' . e($url) . '" alt="' . e($name) . '">';
    } else {
        $inner = e(get_avatar_initials($name));
    }

    return '<span class="' . e($classes) . '">' . $inner . '</span>';
}