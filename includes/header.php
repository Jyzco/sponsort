<?php
/**
 * Reusable SponSort HTML Head & Public/Workspace Header Include
 */
$pageTitle = $pageTitle ?? 'SponSort — Platform Discovery & Pengajuan Sponsorship';
$bodyClass = $bodyClass ?? '';
$flash = function_exists('get_flash') ? get_flash() : null;
$csrfTokenValue = function_exists('csrf_token') ? csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#FBFCFF" />
  <meta name="csrf-token" content="<?= e($csrfTokenValue) ?>" />
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#konten">Langsung ke konten</a>
<?php if ($flash): ?>
  <div class="toast-stack" id="flashToastStack" aria-live="polite">
    <div class="toast toast-<?= e($flash['type']) ?>" role="status">
      <span><?= e($flash['message']) ?></span>
      <button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
  </div>
<?php endif; ?>
