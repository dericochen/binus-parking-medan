<?php
/** @var array $stats */
/** @var array $recentApps */
/** @var array $recentLogs */
use App\Helpers\Response;
?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Total Mahasiswa</div><div class="stat-value"><?= $stats['total_students'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Total Pengajuan</div><div class="stat-value"><?= $stats['total_applications'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Menunggu Tinjauan</div><div class="stat-value"><?= $stats['pending_review'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Perlu Revisi</div><div class="stat-value"><?= $stats['revision_required'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Disetujui</div><div class="stat-value"><?= $stats['approved'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Ditolak</div><div class="stat-value"><?= $stats['rejected'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Siap Cetak</div><div class="stat-value"><?= $stats['ready_to_print'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Batch Terbuat / Tercetak</div><div class="stat-value"><?= $stats['generated_batches'] ?> / <?= $stats['printed_batches'] ?></div></div>
</div>

<div class="two-col">
  <section class="panel">
    <div class="panel-header">
      <h2>Pengajuan Terbaru</h2>
      <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/applications')) ?>">Lihat Semua</a>
    </div>
    <?php if (empty($recentApps)): ?>
      <div class="empty-state">Belum ada pengajuan masuk.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Registrasi</th>
              <th>Mahasiswa</th>
              <th>Jenis / Plat</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentApps as $app): ?>
              <tr>
                <td class="mono small"><?= Response::e($app['registration_number']) ?></td>
                <td>
                  <strong><?= Response::e($app['student_name']) ?></strong>
                  <div class="small muted tabular"><?= Response::e($app['student_nim']) ?></div>
                </td>
                <td>
                  <?= Response::e(Response::typeLabel($app['application_type'])) ?>
                  <div class="small muted tabular"><?= Response::e($app['license_plate']) ?> &middot; <?= Response::e($app['period_name']) ?></div>
                </td>
                <td><span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>"><?= Response::e(Response::statusLabel($app['status'])) ?></span></td>
                <td><a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/applications/' . $app['id'])) ?>">Tinjau</a></td>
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
      <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/audit-logs')) ?>">Log Lengkap</a>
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
