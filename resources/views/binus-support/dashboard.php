<?php
/** @var array $stats */
/** @var array $recentApps */
/** @var array $recentLogs */
use App\Helpers\Response;
?>
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));">
  <a class="stat-card stat-card-link" href="<?= Response::e(Response::url('support/applications?status=SUBMITTED')) ?>">
    <div class="stat-label">Menunggu Tinjauan</div>
    <div class="stat-value" style="color:var(--color-secondary);"><?= (int) $stats['pending_review'] ?></div>
  </a>
  <a class="stat-card stat-card-link" href="<?= Response::e(Response::url('support/applications?status=REVISION_REQUIRED')) ?>">
    <div class="stat-label">Perlu Revisi</div>
    <div class="stat-value" style="color:var(--color-warning);"><?= (int) $stats['revision_required'] ?></div>
  </a>
  <a class="stat-card stat-card-link" href="<?= Response::e(Response::url('support/print-center')) ?>">
    <div class="stat-label">Siap Cetak</div>
    <div class="stat-value" style="color:var(--color-primary);"><?= (int) $stats['ready_to_print'] ?></div>
  </a>
  <a class="stat-card stat-card-link" href="<?= Response::e(Response::url('support/applications?status=APPROVED')) ?>">
    <div class="stat-label">Disetujui</div>
    <div class="stat-value" style="color:var(--color-accent-ink);"><?= (int) $stats['approved'] ?></div>
  </a>
</div>

<div class="two-col">
  <section class="panel">
    <div class="panel-header">
      <h2>Pengajuan Terbaru</h2>
      <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/applications')) ?>">Lihat Semua (<?= (int) $stats['total_applications'] ?>)</a>
    </div>
    <?php if (empty($recentApps)): ?>
      <div class="empty-state">Belum ada pengajuan masuk.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mahasiswa</th>
              <th>Plat / Periode</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentApps as $app): ?>
              <tr>
                <td>
                  <strong><?= Response::e($app['student_name']) ?></strong>
                  <div class="small muted tabular"><?= Response::e($app['student_nim']) ?></div>
                </td>
                <td>
                  <div class="tabular small"><strong><?= Response::e($app['license_plate']) ?></strong></div>
                  <div class="small muted"><?= Response::e(Response::typeLabel($app['application_type'])) ?> &middot; <?= Response::e($app['period_name']) ?></div>
                </td>
                <td><span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>"><?= Response::e(Response::statusLabel($app['status'])) ?></span></td>
                <td><a class="btn btn-sm btn-primary" href="<?= Response::e(Response::url('support/applications/' . $app['id'])) ?>">Tinjau</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-header">
      <h2>Aktivitas Terbaru</h2>
      <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/audit-logs')) ?>">Semua Log</a>
    </div>
    <?php if (empty($recentLogs)): ?>
      <div class="empty-state">Belum ada aktivitas tercatat.</div>
    <?php else: ?>
      <ul class="timeline">
        <?php foreach ($recentLogs as $log): ?>
          <li>
            <strong><?= Response::e($log['action']) ?></strong>
            <div class="small muted"><?= Response::e($log['details'] ?: '-') ?></div>
            <div class="small muted tabular"><?= Response::e(date('d/m/Y H:i', strtotime($log['created_at']))) ?> &middot; <?= Response::e($log['actor_name'] ?: 'Sistem') ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
