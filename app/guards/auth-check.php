<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Periksa status login
if (!is_logged_in()) {
    redirect('auth/login.php');
}