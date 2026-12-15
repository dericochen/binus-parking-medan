<?php
use App\Helpers\Response;
$flash = Response::getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= Response::e($pageTitle ?? 'BINUS Parking Membership') ?></title>
  <link rel="stylesheet" href="<?= Response::e(Response::url('assets/css/app.css')) ?>">
</head>
<body>
  <main class="auth-shell">
    <div class="auth-card">
      <div class="auth-brand">
        <div class="eyebrow">BINUS @Medan</div>
        <h1>Sistem Keanggotaan Parkir</h1>
      </div>
      <?php if ($flash): ?>
        <div class="alert alert-<?= Response::e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'success' ? 'success' : 'info')) ?>" role="alert">
          <?= Response::e($flash['message']) ?>
        </div>
      <?php endif; ?>
      <?= $content ?>
    </div>
  </main>
  <script src="<?= Response::e(Response::url('assets/js/app.js')) ?>"></script>
</body>
</html>
