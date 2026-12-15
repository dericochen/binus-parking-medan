<?php
/** @var array $result */
/** @var array $filters */
/** @var array $periods */
use App\Helpers\Response;
?>
<div class="panel">
  <div class="panel-header">
    <h2>Daftar Pengajuan Parkir (<?= (int) $result['total'] ?>)</h2>
    <a class="btn btn-primary btn-sm" href="<?= Response::e(Response::url('support/print-center')) ?>">Buka Pusat Cetak</a>
  </div>

  <form method="GET" action="<?= Response::e(Response::url('support/applications')) ?>" class="filter-bar">
    <div>
      <label class="small muted">Cari Nama / NIM / Plat / Reg</label>
      <input type="text" name="q" class="form-control" value="<?= Response::e($filters['search']) ?>" placeholder="Kata kunci...">
    </div>
    <div>
      <label class="small muted">Jenis Pengajuan</label>
      <select name="type" class="form-control">
        <option value="">Semua Jenis</option>
        <option value="new_membership" <?= $filters['application_type'] === 'new_membership' ? 'selected' : '' ?>>Pendaftaran Baru</option>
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
    <div>
      <label class="small muted">Status</label>
      <select name="status" class="form-control">
        <option value="">Semua Status</option>
        <?php foreach (['SUBMITTED', 'UNDER_REVIEW', 'REVISION_REQUIRED', 'APPROVED', 'REJECTED'] as $st): ?>
          <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= Response::e(Response::statusLabel($st)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="small muted">Tanggal Pengajuan</label>
      <input type="date" name="date" class="form-control tabular" value="<?= Response::e($filters['submitted_date']) ?>">
    </div>
    <div style="display:flex; gap:6px;">
      <button type="submit" class="btn btn-primary">Filter</button>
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
            <th>No. Registrasi</th>
            <th>Mahasiswa</th>
            <th>Jenis</th>
            <th>Periode</th>
            <th>Kendaraan</th>
            <th>Pembayaran</th>
            <th>Status</th>
            <th>Tgl Ajuan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($result['rows'] as $row): ?>
            <tr>
              <td class="mono small"><?= Response::e($row['registration_number']) ?></td>
              <td>
                <strong><?= Response::e($row['student_name']) ?></strong>
                <div class="small muted tabular"><?= Response::e($row['student_nim']) ?></div>
              </td>
              <td><?= Response::e(Response::typeLabel($row['application_type'])) ?></td>
              <td><?= Response::e($row['period_name']) ?></td>
              <td class="tabular"><?= Response::e($row['vehicle_type'] . ' (' . $row['license_plate'] . ')') ?></td>
              <td>
                <?php $ps = $row['payment_status'] ?? 'pending'; ?>
                <span class="badge <?= $ps === 'verified' ? 'badge-success' : ($ps === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= $ps === 'verified' ? 'Terverifikasi' : ($ps === 'rejected' ? 'Ditolak' : 'Menunggu') ?>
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
          <?php
            $qs = http_build_query(array_merge($_GET, ['page' => $i]));
          ?>
          <a class="btn btn-sm <?= $i === $result['page'] ? 'btn-primary' : 'btn-secondary' ?>" href="<?= Response::e(Response::url('support/applications?' . $qs)) ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
