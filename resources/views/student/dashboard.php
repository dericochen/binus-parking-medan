<?php
/** @var array $user */
/** @var array $applications */
/** @var ?array $activeApp */
/** @var array $notifications */
/** @var int $unreadCount */
use App\Helpers\Csrf;
use App\Helpers\Response;
use App\Helpers\Terbilang;
?>
<div class="panel">
  <div class="panel-header">
    <div>
      <h2>Selamat Datang, <?= Response::e($user['full_name']) ?></h2>
      <div class="small muted tabular">
        NIM: <?= Response::e($user['nim']) ?> &middot;
        Status Akun:
        <?php if ($user['verification_status'] === 'verified'): ?>
          <span class="badge badge-success">Terverifikasi BINUS Support</span>
        <?php else: ?>
          <span class="badge badge-warning">Belum Terverifikasi</span>
        <?php endif; ?>
      </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn btn-primary" href="<?= Response::e(Response::url('student/apply/new')) ?>">Daftar Parkir Baru</a>
      <a class="btn btn-secondary" href="<?= Response::e(Response::url('student/apply/renewal')) ?>">Perpanjangan Parkir</a>
    </div>
  </div>
</div>

<div class="two-col">
  <section class="panel">
    <div class="panel-header">
      <h2>Pengajuan Terakhir</h2>
    </div>
    <?php if ($activeApp): ?>
      <p style="margin:0 0 8px;">
        <strong class="mono"><?= Response::e($activeApp['registration_number']) ?></strong>
        &mdash; <?= Response::e(Response::typeLabel($activeApp['application_type'])) ?>
      </p>
      <p class="small muted" style="margin:0 0 12px;">
        Periode: <?= Response::e($activeApp['period_name']) ?> &middot;
        Kendaraan: <?= Response::e($activeApp['vehicle_type'] . ' — ' . $activeApp['license_plate']) ?>
      </p>
      <div style="margin-bottom:14px;">
        Status: <span class="badge <?= Response::e(Response::statusClass($activeApp['status'])) ?>"><?= Response::e(Response::statusLabel($activeApp['status'])) ?></span>
      </div>
      <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('student/applications/' . $activeApp['id'])) ?>">Lihat Detail &amp; Timeline</a>
    <?php else: ?>
      <div class="empty-state">
        Anda belum memiliki pengajuan parkir. Silakan pilih <strong>Daftar Parkir Baru</strong> atau <strong>Perpanjangan Parkir</strong>.
      </div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-header">
      <h2>Notifikasi Terbaru <?php if ($unreadCount > 0): ?><span class="badge badge-info"><?= $unreadCount ?> baru</span><?php endif; ?></h2>
      <?php if ($unreadCount > 0): ?>
        <form method="POST" action="<?= Response::e(Response::url('student/notifications/read')) ?>">
          <?= Csrf::field() ?>
          <button type="submit" class="btn btn-sm btn-secondary">Tandai Dibaca</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (empty($notifications)): ?>
      <div class="empty-state">Belum ada notifikasi.</div>
    <?php else: ?>
      <ul class="timeline">
        <?php foreach ($notifications as $n): ?>
          <li>
            <strong><?= Response::e($n['title']) ?></strong>
            <?php if ((int) $n['is_read'] === 0): ?><span class="badge badge-info">Baru</span><?php endif; ?>
            <div class="small muted"><?= Response::e($n['message']) ?></div>
            <div class="small muted tabular"><?= Response::e(Terbilang::formatTanggalIndo(substr($n['created_at'], 0, 10))) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <div class="panel-header">
    <h2>Riwayat Pengajuan Parkir</h2>
  </div>
  <?php if (empty($applications)): ?>
    <div class="empty-state">Belum ada riwayat pengajuan.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>No. Registrasi</th>
            <th>Jenis</th>
            <th>Periode</th>
            <th>Kendaraan</th>
            <th>Nominal</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($applications as $app): ?>
            <tr>
              <td class="mono"><?= Response::e($app['registration_number']) ?></td>
              <td><?= Response::e(Response::typeLabel($app['application_type'])) ?></td>
              <td><?= Response::e($app['period_name']) ?></td>
              <td class="tabular"><?= Response::e($app['vehicle_type'] . ' (' . $app['license_plate'] . ')') ?></td>
              <td class="tabular"><?= Response::e(Response::formatRupiah($app['payment_amount'] ?? 0)) ?></td>
              <td><span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>"><?= Response::e(Response::statusLabel($app['status'])) ?></span></td>
              <td class="tabular"><?= Response::e(date('d/m/Y', strtotime($app['submitted_at']))) ?></td>
              <td><a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('student/applications/' . $app['id'])) ?>">Detail</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
