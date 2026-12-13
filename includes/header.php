<?php
// Pembuka dokumen HTML global: meta CSRF, toast flash message, dan state user untuk JS.
$pageTitle = $pageTitle ?? 'SponSort - Platform Discovery & Pengajuan Sponsorship';
$bodyClass = $bodyClass ?? '';
$flash = function_exists('get_flash') ? get_flash() : null;
$csrfTokenValue = function_exists('csrf_token') ? csrf_token() : '';
$clearDrafts = [];
if (!empty($_SESSION['clear_drafts']) && is_array($_SESSION['clear_drafts'])) {
  $clearDrafts = array_values(array_unique(array_map('strval', $_SESSION['clear_drafts'])));
  unset($_SESSION['clear_drafts']);
}
$sessionUid = (int)($user['user_id'] ?? ($_SESSION['user_id'] ?? 0));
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

<body class="<?= e($bodyClass) ?>" data-uid="<?= $sessionUid ?>" data-clear-drafts="<?= e(implode(',', $clearDrafts)) ?>">
  <a class="skip-link" href="#konten">Langsung ke konten</a>
  <?php if ($flash):
    $toastRole = in_array($flash['type'], ['danger', 'error', 'warn', 'warning'], true) ? 'alert' : 'status';
  ?>
    <div class="toast-stack" id="flashToastStack" aria-live="polite">
      <div class="toast toast-<?= e($flash['type']) ?>" role="<?= $toastRole ?>">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
      </div>
    </div>
  <?php endif; ?>
