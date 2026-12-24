<?php
/** @var array $result */
/** @var array $filters */
/** @var array $periods */
use App\Helpers\Response;

$statusOptions = [
    '' => 'Semua',
    'SUBMITTED' => 'Menunggu',
    'UNDER_REVIEW' => 'Ditinjau',
    'REVISION_REQUIRED' => 'Revisi',
    'APPROVED' => 'Disetujui',
    'REJECTED' => 'Ditolak',
];
?>
<div class="panel">
  <div class="panel-header">
    <div>
      <h2>Daftar Pengajuan Parkir</h2>
      <div class="small muted"><?= (int) $result['total'] ?> pengajuan ditemukan</div>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= Response::e(Response::url('support/print-center')) ?>">Pusat Cetak</a>
  </div>

  <div class="status-tabs">
    <?php foreach ($statusOptions as $stKey => $stLabel): ?>
      <?php
        $qsArr = array_filter([
            'status' => $stKey,
            'q' => $filters['search'],
            'type' => $filters['application_type'],
            'period' => (int) $filters['parking_period_id'] > 0 ? (int) $filters['parking_period_id'] : '',
        ], static fn($v) => $v !== '');
        $href = Response::url('support/applications' . (!empty($qsArr) ? '?' . http_build_query($qsArr) : ''));
      ?>
      <a class="status-tab <?= $filters['status'] === $stKey ? 'active' : '' ?>" href="<?= Response::e($href) ?>">
        <?= Response::e($stLabel) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <form method="GET" action="<?= Response::e(Response::url('support/applications')) ?>" class="filter-bar">
    <?php if ($filters['status'] !== ''): ?>
      <input type="hidden" name="status" value="<?= Response::e($filters['status']) ?>">
    <?php endif; ?>
    <div style="grid-column: span 2;">
      <label class="small muted">Cari Nama / NIM / Plat / Reg</label>
      <input type="text" name="q" class="form-control" value="<?= Response::e($filters['search']) ?>" placeholder="Kata kunci...">
    </div>
    <div>
      <label class="small muted">Jenis</label>
      <select name="type" class="form-control">
        <option value="">Semua Jenis</option>
        <option value="new_membership" <?= $filters['application_type'] === 'new_membership' ? 'selected' : '' ?>>Baru</option>
        <option value="renewal" <?= $filters['application_type'] === 'renewal' ? 'selected' : '' ?>>Perpanjangan</option>
      </select>
    </div>
    <div>
      <label class="small muted">Periode</label>
      <select name="period" class="form-control">
        <option value="0">Semua Periode</option>
        <?php foreach ($periods as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (int) $filters['parking_period_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Response::e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex; gap:6px;">
      <button type="submit" class="btn btn-primary">Cari</button>
      <a class="btn btn-secondary" href="<?= Response::e(Response::url('support/applications')) ?>">Reset</a>
    </div>
  </form>

  <?php if (empty($result['rows'])): ?>
    <div class="empty-state">Tidak ada pengajuan yang sesuai filter.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Mahasiswa</th>
            <th>Kendaraan</th>
            <th>Jenis / Periode</th>
            <th>Pembayaran</th>
            <th>Status</th>
            <th>Tgl Ajuan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($result['rows'] as $row): ?>
            <tr>
              <td>
                <strong><?= Response::e($row['student_name']) ?></strong>
                <div class="small muted mono"><?= Response::e($row['student_nim']) ?> &middot; <?= Response::e($row['registration_number']) ?></div>
              </td>
              <td class="tabular">
                <strong><?= Response::e($row['license_plate']) ?></strong>
                <div class="small muted"><?= Response::e($row['vehicle_type']) ?></div>
              </td>
              <td class="small">
                <div><?= Response::e(Response::typeLabel($row['application_type'])) ?></div>
                <div class="muted"><?= Response::e($row['period_name']) ?></div>
              </td>
              <td>
                <?php $ps = $row['payment_status'] ?? 'pending'; ?>
                <span class="badge <?= $ps === 'verified' ? 'badge-success' : ($ps === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= $ps === 'verified' ? 'Valid' : ($ps === 'rejected' ? 'Ditolak' : 'Menunggu') ?>
                </span>
              </td>
              <td><span class="badge <?= Response::e(Response::statusClass($row['status'])) ?>"><?= Response::e(Response::statusLabel($row['status'])) ?></span></td>
              <td class="tabular small"><?= Response::e(date('d/m/Y', strtotime($row['submitted_at']))) ?></td>
              <td><a class="btn btn-sm btn-primary" href="<?= Response::e(Response::url('support/applications/' . $row['id'])) ?>">Tinjau</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($result['total_pages'] > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $result['total_pages']; $i++): ?>
          <?php $qs = http_build_query(array_merge($_GET, ['page' => $i])); ?>
          <a class="btn btn-sm <?= $i === $result['page'] ? 'btn-primary' : 'btn-secondary' ?>" href="<?= Response::e(Response::url('support/applications?' . $qs)) ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
