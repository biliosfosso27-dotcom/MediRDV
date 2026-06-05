<!DOCTYPE html>
<html lang="fr" data-app-url="<?= APP_URL ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title ?? APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Newsreader:opsz,wght@6..72,400;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/main.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/components.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/responsive.css">
  <!-- CSRF token disponible en JS -->
  <meta name="csrf" content="<?= htmlspecialchars(csrfToken()) ?>">
  <!-- CSS modules par rôle -->
  <?php if (currentRole() === 'patient'): ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/patient.css">
  <?php elseif (currentRole() === 'medecin'): ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/public/css/medecin.css">
  <?php endif; ?>
  <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="role-<?= htmlspecialchars(currentRole() ?? 'public') ?>">

<?php include __DIR__ . '/navbar.php'; ?>

<main class="main-content">
  <?php
    $flash_success = getFlash('success');
    $flash_error   = getFlash('error');
    $flash_info    = getFlash('info');
    if ($flash_success): ?>
      <div class="toast-static toast-success"><?= $flash_success ?></div>
    <?php endif;
    if ($flash_error): ?>
      <div class="toast-static toast-error"><?= $flash_error ?></div>
    <?php endif;
    if ($flash_info): ?>
      <div class="toast-static toast-info"><?= $flash_info ?></div>
    <?php endif; ?>

  <?= $content ?>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<!-- Toast JS -->
<div class="toast" id="js-toast" aria-live="polite"></div>

<script src="<?= APP_URL ?>/public/js/app.js"></script>
<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
