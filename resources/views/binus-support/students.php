<?php
/** @var array $students */
/** @var string $search */
use App\Helpers\Csrf;
use App\Helpers\Response;
?>
<div class="panel">
  <div class="panel-header">
    <h2>Daftar Akun Mahasiswa</h2>
    <form method="GET" action="<?= Response::e(Response::url('support/students')) ?>" style="display:flex; gap:8px;">
      <input type="text" name="q" class="form-control" placeholder="Cari nama atau NIM..." value="<?= Response::e($search) ?>" style="min-width:240px;">
      <button type="submit" class="btn btn-secondary">Cari</button>
    </form>
  </div>

  <?php if (empty($students)): ?>
    <div class="empty-state">Tidak ada data mahasiswa ditemukan.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>NIM</th>
            <th>Nama Lengkap</th>
            <th>Kontak</th>
            <th>Total Pengajuan</th>
            <th>Status Verifikasi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td class="tabular"><strong><?= Response::e($s['nim']) ?></strong></td>
              <td><?= Response::e($s['full_name']) ?></td>
              <td class="small muted"><?= Response::e($s['phone'] ?: '-') ?><br><?= Response::e($s['email'] ?: '-') ?></td>
              <td class="tabular"><?= (int) $s['total_applications'] ?></td>
              <td>
                <?php if ($s['verification_status'] === 'verified'): ?>
                  <span class="badge badge-success">Terverifikasi</span>
                <?php else: ?>
                  <span class="badge badge-warning">Belum Terverifikasi</span>
                <?php endif; ?>
              </td>
              <td>
                <form method="POST" action="<?= Response::e(Response::url('support/students/' . $s['id'] . '/verify')) ?>">
                  <?= Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-secondary">
                    <?= $s['verification_status'] === 'verified' ? 'Batalkan Verifikasi' : 'Verifikasi Akun' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
