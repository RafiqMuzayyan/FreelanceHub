<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'FreelanceHub';
$assetBase = $assetBase ?? app_url('assets');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/tokens.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/reset.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/base.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/typography.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/layout.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/components.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/public.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/dashboard.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/forms.css">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/css/responsive.css">
</head>
<body>
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>