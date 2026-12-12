<?php

declare(strict_types=1);

/**
 * Menghasilkan atau mengambil CSRF token dari session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Memverifikasi CSRF token yang dikirim melalui form POST.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan flash sementara di session (untuk pola PRG).
 */
function set_flash(string $key, mixed $value): void
{
    $_SESSION['flash'][$key] = $value;
}

/**
 * Mengambil dan langsung menghapus pesan flash dari session.
 */
function get_flash(string $key, mixed $default = null): mixed
{
    if (!isset($_SESSION['flash'][$key])) {
        return $default;
    }

    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $value;
}

/**
 * Mencari data user berdasarkan email.
 */
function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email, password_hash, full_name, account_type, status
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc() ?: null;
    $stmt->close();

    return $user;
}

/**
 * Mencari data user berdasarkan username.
 */
function find_user_by_username(string $username): ?array
{
    $stmt = db()->prepare(
        'SELECT id, username, email
         FROM users
         WHERE username = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc() ?: null;
    $stmt->close();

    return $user;
}

/**
 * Menyimpan session login user dan memperbarui last_activity_at.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'account_type' => $user['account_type'],
    ];

    $_SESSION['last_activity'] = time();

    $userId = (int) $user['id'];
    $stmt = db()->prepare('UPDATE users SET last_activity_at = NOW() WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Menghapus session login user (Logout).
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Memeriksa batas waktu tidak aktif (30 menit = 1800 detik).
 * Jika lewat 30 menit, user otomatis di-logout.
 */
function check_session_timeout(int $timeoutSeconds = 1800): void
{
    if (!is_logged_in()) {
        return;
    }

    $lastActivity = $_SESSION['last_activity'] ?? time();

    if ((time() - $lastActivity) > $timeoutSeconds) {
        logout_user();

        // Mulai session baru agar bisa mengirim pesan flash
        session_start();
        set_flash('error', 'Sesi Anda telah berakhir karena tidak aktif selama 30 menit. Silakan masuk kembali.');
        redirect('auth/login.php');
    }

    $_SESSION['last_activity'] = time();
}