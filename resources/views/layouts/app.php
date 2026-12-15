<?php
use App\Helpers\Auth;
use App\Helpers\Csrf;
use App\Helpers\Response;

$user = Auth::user();
$flash = Response::getFlash();
$uri = $_SERVER['REQUEST_URI'] ?? '';
$isSupport = Auth::isRole('binus_support');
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
  <div class="app-shell">
    <aside class="sidebar" data-sidebar aria-label="Navigasi Utama">
      <div class="sidebar-brand">
        <div class="org">BINUS @Medan</div>
        <div class="title">Parkir Berlangganan</div>
      </div>

      <nav class="sidebar-nav">
        <?php if ($isSupport): ?>
          <a class="nav-link <?= str_contains($uri, '/support/dashboard') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/dashboard')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            <span>Dashboard</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/support/applications') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/applications')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            <span>Pengajuan Parkir</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/support/print-center') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/print-center')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span>Pusat Cetak</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/support/students') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/students')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>Data Mahasiswa</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/support/settings') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/settings')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1.02 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <span>Pengaturan &amp; Surat</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/support/audit-logs') ? 'active' : '' ?>" href="<?= Response::e(Response::url('support/audit-logs')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
            <span>Log Audit</span>
          </a>
        <?php else: ?>
          <a class="nav-link <?= str_contains($uri, '/student/dashboard') ? 'active' : '' ?>" href="<?= Response::e(Response::url('student/dashboard')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            <span>Dashboard</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/student/apply/new') ? 'active' : '' ?>" href="<?= Response::e(Response::url('student/apply/new')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            <span>Pendaftaran Baru</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/student/apply/renewal') ? 'active' : '' ?>" href="<?= Response::e(Response::url('student/apply/renewal')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            <span>Perpanjangan Parkir</span>
          </a>
          <a class="nav-link <?= str_contains($uri, '/student/profile') ? 'active' : '' ?>" href="<?= Response::e(Response::url('student/profile')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Profil Saya</span>
          </a>
        <?php endif; ?>
      </nav>

      <?php if ($user): ?>
        <div class="sidebar-footer">
          <div class="user-name"><?= Response::e($user['full_name']) ?></div>
          <div class="user-meta tabular"><?= Response::e($user['nim']) ?> &middot; <?= $isSupport ? 'BINUS Support' : 'Mahasiswa' ?></div>
          <form method="POST" action="<?= Response::e(Response::url('logout')) ?>">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-sm btn-ghost-light">Keluar</button>
          </form>
        </div>
      <?php endif; ?>
    </aside>

    <div class="main-wrap">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="menu-toggle" data-sidebar-toggle aria-label="Buka menu navigasi">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <h1><?= Response::e($pageTitle ?? 'BINUS Parking') ?></h1>
        </div>
        <div class="small muted">BINUS @Medan</div>
      </header>

      <main class="main-content">
        <?php if ($flash): ?>
          <div class="alert alert-<?= Response::e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'success' ? 'success' : 'info'))) ?>" role="alert">
            <?= Response::e($flash['message']) ?>
          </div>
        <?php endif; ?>
        <?= $content ?>
      </main>
    </div>
  </div>
  <script src="<?= Response::e(Response::url('assets/js/app.js')) ?>"></script>
</body>
</html>
