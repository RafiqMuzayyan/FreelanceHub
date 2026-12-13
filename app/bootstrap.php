<?php

declare(strict_types=1);

// Lokasi utama proyek
define('BASE_PATH', dirname(__DIR__));

// Memuat konfigurasi aplikasi
$appConfig = require BASE_PATH . '/app/config/app.php';

// Menentukan konfigurasi global
define('APP_NAME', $appConfig['name']);
define('APP_ENV', $appConfig['environment']);
define('APP_DEBUG', $appConfig['debug']);
define('APP_URL', rtrim($appConfig['base_url'], '/'));

// Mengatur zona waktu
date_default_timezone_set($appConfig['timezone']);

// Mengatur error reporting
error_reporting(E_ALL);

ini_set(
    'display_errors',
    APP_DEBUG ? '1' : '0'
);

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memuat fungsi umum
require_once BASE_PATH . '/app/functions/helpers.php';

// Memuat koneksi database
require_once BASE_PATH . '/app/config/database.php';

// Memuat fungsi autentikasi
require_once BASE_PATH . '/app/functions/auth.php';

//Memuat fungsi notifikasi jirr
require_once BASE_PATH . '/app/functions/notification.php';

// Periksa batas waktu tidak aktif (30 menit)
check_session_timeout();