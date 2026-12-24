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
  <div class="panel-header" style="margin-bottom:0;">
    <div>
      <h2>Halo, <?= Response::e($user['full_name']) ?></h2>
      <div class="small muted tabular">
        NIM: <?= Response::e($user['nim']) ?> &middot;
        <?php if ($user['verification_status'] === 'verified'): ?>
          <span class="badge badge-success">Akun Terverifikasi</span>
        <?php else: ?>
          <span class="badge badge-warning">Menunggu Verifikasi</span>
        <?php endif; ?>
      </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-primary" href="<?= Response::e(Response::url('student/apply/new')) ?>">Daftar Baru</a>
      <a class="btn btn-secondary" href="<?= Response::e(Response::url('student/apply/renewal')) ?>">Perpanjangan</a>
    </div>
  </div>
</div>

<?php if ($activeApp): ?>
  <?php
    $st = $activeApp['status'];
    $step1 = 'done';
    $step2 = in_array($st, ['APPROVED', 'REJECTED', 'REVISION_REQUIRED'], true) ? 'done' : 'current';
    $step3 = match ($st) {
        'APPROVED' => 'done',
        'REJECTED' => 'danger',
        'REVISION_REQUIRED' => 'warning',
        default => '',
    };
  ?>
  <section class="panel">
    <div class="panel-header">
      <div>
        <h2>Status Pengajuan Terakhir</h2>
        <div class="small muted">
          <span class="mono"><?= Response::e($activeApp['registration_number']) ?></span> &middot;
          <?= Response::e(Response::typeLabel($activeApp['application_type'])) ?> &middot;
          <?= Response::e($activeApp['period_name']) ?> &middot;
          <span class="tabular"><?= Response::e($activeApp['license_plate']) ?></span>
        </div>
      </div>
      <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <?php if ($st === 'APPROVED' && !empty($activeApp['individual_pdf_path'])): ?>
          <a class="btn btn-sm btn-success" href="<?= Response::e(Response::url('documents/form/' . $activeApp['id'])) ?>">Unduh PDF</a>
        <?php elseif ($st === 'REVISION_REQUIRED'): ?>
          <a class="btn btn-sm btn-warning" href="<?= Response::e(Response::url('student/applications/' . $activeApp['id'])) ?>">Perbaiki &amp; Kirim Ulang</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('student/applications/' . $activeApp['id'])) ?>">Lihat Detail</a>
      </div>
    </div>

    <div class="step-tracker" style="margin-bottom:0;">
      <div class="step-item <?= $step1 ?>">
        <span class="step-num">1</span>
        <div>
          <div style="font-weight:600; font-size:13.5px;">Dikirim</div>
          <div class="small" style="opacity:.85;">Data &amp; bukti terkirim</div>
        </div>
      </div>
      <div class="step-item <?= $step2 ?>">
        <span class="step-num">2</span>
        <div>
          <div style="font-weight:600; font-size:13.5px;">Dicek Support</div>
          <div class="small" style="opacity:.85;"><?= $st === 'SUBMITTED' ? 'Menunggu antrian' : ($st === 'UNDER_REVIEW' ? 'Sedang diperiksa' : 'Selesai dicek') ?></div>
        </div>
      </div>
      <div class="step-item <?= $step3 ?>">
        <span class="step-num">3</span>
        <div>
          <div style="font-weight:600; font-size:13.5px;"><?= Response::e(Response::statusLabel($st)) ?></div>
          <div class="small" style="opacity:.85;">
            <?= $st === 'APPROVED' ? 'Formulir PDF siap' : ($st === 'REVISION_REQUIRED' ? 'Perlu perbaikan data' : ($st === 'REJECTED' ? 'Cek alasan di detail' : 'Menunggu keputusan')) ?>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>

<div class="two-col">
  <section class="panel">
    <div class="panel-header">
      <h2>Riwayat Pengajuan</h2>
      <span class="badge badge-neutral"><?= count($applications) ?></span>
    </div>
    <?php if (empty($applications)): ?>
      <div class="empty-state">
        Belum ada pengajuan. Klik <strong>Daftar Baru</strong> di atas untuk mulai.
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Registrasi</th>
              <th>Periode</th>
              <th>Plat</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($applications as $app): ?>
              <tr>
                <td>
                  <div class="mono small"><?= Response::e($app['registration_number']) ?></div>
                  <div class="small muted"><?= Response::e(Response::typeLabel($app['application_type'])) ?></div>
                </td>
                <td class="small"><?= Response::e($app['period_name']) ?></td>
                <td class="tabular small"><?= Response::e($app['license_plate']) ?></td>
                <td><span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>"><?= Response::e(Response::statusLabel($app['status'])) ?></span></td>
                <td><a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('student/applications/' . $app['id'])) ?>">Detail</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-header">
      <h2>Notifikasi <?php if ($unreadCount > 0): ?><span class="badge badge-info"><?= $unreadCount ?> baru</span><?php endif; ?></h2>
      <?php if ($unreadCount > 0): ?>
        <form method="POST" action="<?= Response::e(Response::url('student/notifications/read')) ?>">
          <?= Csrf::field() ?>
          <button type="submit" class="btn btn-sm btn-secondary">Tandai Dibaca</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (empty($notifications)): ?>
      <div class="empty-state">Tidak ada notifikasi baru.</div>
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
