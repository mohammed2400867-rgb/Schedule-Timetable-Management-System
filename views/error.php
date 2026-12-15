<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body>
<div class="auth-page">
  <div class="auth-card text-center">
    <div class="auth-logo" style="margin-bottom:1.25rem;">
      <div class="auth-logo-icon">⚠️</div>
      <h1><?= e((string) ($status ?? 404)) ?> — <?= e($title ?? 'Error') ?></h1>
      <p><?= e($message ?? 'Something went wrong.') ?></p>
    </div>
    <?php $backHref = !empty($user) ? AuthMiddleware::defaultHomeFor($user['role']) : url('/'); ?>
    <a href="<?= e($backHref) ?>" class="btn btn-primary btn-block" style="justify-content:center;">← Back to Home</a>
  </div>
</div>
</body>
</html>
