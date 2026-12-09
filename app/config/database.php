<?php

declare(strict_types=1);

function db(): mysqli
{
    static $connection = null;

    // Gunakan koneksi yang sudah dibuat
    if ($connection instanceof mysqli) {
        return $connection;
    }

    // Membaca konfigurasi .env
    $envPath = BASE_PATH . '/.env';

    if (!is_file($envPath)) {
        throw new RuntimeException('.env file tidak ditemukan.');
    }

    $env = parse_ini_file($envPath, false, INI_SCANNER_RAW);

    if ($env === false) {
        throw new RuntimeException('.env gagal dibaca.');
    }

    $requiredKeys = [
        'DB_HOST',
        'DB_PORT',
        'DB_NAME',
        'DB_USER',
        'DB_PASS'
    ];

    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $env)) {
            throw new RuntimeException(
                "Konfigurasi {$key} tidak ditemukan di .env."
            );
        }
    }

    // Mengaktifkan mode exception MySQLi
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $connection = new mysqli(
            $env['DB_HOST'],
            $env['DB_USER'],
            $env['DB_PASS'],
            $env['DB_NAME'],
            (int) $env['DB_PORT']
        );

        // Mengatur karakter database
        $connection->set_charset('utf8mb4');

        return $connection;

    } catch (mysqli_sql_exception $e) {
        error_log('Database Error: ' . $e->getMessage());

        throw new RuntimeException(
            'Koneksi database gagal. Periksa konfigurasi database.',
            0,
            $e
        );
    }
}