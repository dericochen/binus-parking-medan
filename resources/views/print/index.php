<?php
/** @var array $readyApps */
/** @var array $batches */
/** @var array $periods */
/** @var string $filterType */
/** @var int $filterPeriod */
/** @var string $suggestedNumber */
use App\Helpers\Csrf;
use App\Helpers\Response;
use App\Helpers\Terbilang;
?>
<section class="panel">
  <div class="panel-header">
    <div>
      <h2>Siap Cetak</h2>
      <div class="small muted">Centang mahasiswa yang disetujui &rarr; Generate PDF &rarr; Cetak &amp; Konfirmasi.</div>
    </div>
    <form method="GET" action="<?= Response::e(Response::url('support/print-center')) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
      <select name="type" class="form-control" style="width:auto;">
        <option value="">Semua Jenis</option>
        <option value="new_membership" <?= $filterType === 'new_membership' ? 'selected' : '' ?>>Pendaftaran Baru</option>
        <option value="renewal" <?= $filterType === 'renewal' ? 'selected' : '' ?>>Perpanjangan</option>
      </select>
      <select name="period" class="form-control" style="width:auto;">
        <option value="0">Semua Periode</option>
        <?php foreach ($periods as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= $filterPeriod === (int) $p['id'] ? 'selected' : '' ?>><?= Response::e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Filter</button>
    </form>
  </div>

  <?php if (empty($readyApps)): ?>
    <div class="empty-state">Belum ada pengajuan berstatus Disetujui yang siap dicetak.</div>
  <?php else: ?>
    <form method="POST" action="<?= Response::e(Response::url('support/print-center/generate')) ?>" data-loading="Mengompilasi PDF & ZIP...">
      <?= Csrf::field() ?>
      <div class="form-grid" style="margin-bottom:14px;">
        <div class="form-group">
          <label for="letter_number">Nomor Surat Resmi Kolektif</label>
          <input type="text" id="letter_number" name="letter_number" class="form-control mono" required value="<?= Response::e($suggestedNumber) ?>">
          <div class="form-help">Konfirmasi atau sesuaikan nomor surat resmi. Duplikasi nomor akan ditolak.</div>
        </div>
        <div class="form-group">
          <label for="letter_date">Tanggal Surat</label>
          <input type="date" id="letter_date" name="letter_date" class="form-control tabular" required value="<?= date('Y-m-d') ?>">
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:40px;"><input type="checkbox" data-select-all aria-label="Pilih semua"></th>
              <th>Mahasiswa</th>
              <th>NIM</th>
              <th>Plat Nomor</th>
              <th>Jenis</th>
              <th>Periode</th>
              <th>Tgl Disetujui</th>
              <th>Status PDF</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($readyApps as $app): ?>
              <tr>
                <td>
                  <input type="checkbox" name="application_ids[]" value="<?= (int) $app['id'] ?>"
                         data-batch-item
                         data-type="<?= Response::e($app['application_type']) ?>"
                         data-period="<?= (int) $app['parking_period_id'] ?>">
                </td>
                <td><strong><?= Response::e($app['student_name']) ?></strong></td>
                <td class="tabular"><?= Response::e($app['student_nim']) ?></td>
                <td class="tabular"><?= Response::e($app['license_plate']) ?></td>
                <td><?= Response::e(Response::typeLabel($app['application_type'])) ?></td>
                <td><?= Response::e($app['period_name']) ?></td>
                <td class="tabular small"><?= !empty($app['approved_at']) ? Response::e(date('d/m/Y', strtotime($app['approved_at']))) : '-' ?></td>
                <td>
                  <span class="badge <?= $app['doc_gen_status'] === 'generated' ? 'badge-success' : ($app['doc_gen_status'] === 'failed' ? 'badge-danger' : 'badge-warning') ?>">
                    <?= Response::e($app['doc_gen_status']) ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top:14px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <span class="small" data-selection-info>Belum ada mahasiswa dipilih.</span>
        <button type="submit" class="btn btn-primary">Generate Surat Kolektif &amp; Gabungkan PDF</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-header">
    <h2>Riwayat Batch &amp; Konfirmasi Cetak Fisik</h2>
  </div>
  <?php if (empty($batches)): ?>
    <div class="empty-state">Belum ada batch cetak yang dibuat.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Batch / No. Surat</th>
            <th>Jenis &amp; Periode</th>
            <th>Mahasiswa</th>
            <th>Dibuat Oleh</th>
            <th>Status Cetak</th>
            <th>Dokumen</th>
            <th>Konfirmasi Fisik</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($batches as $b): ?>
            <tr>
              <td>
                <strong class="mono small"><?= Response::e($b['batch_number']) ?></strong>
                <div class="small muted mono"><?= Response::e($b['letter_number'] ?: '-') ?></div>
              </td>
              <td>
                <?= Response::e(Response::typeLabel($b['application_type'])) ?>
                <div class="small muted"><?= Response::e($b['period_name']) ?></div>
              </td>
              <td class="tabular"><?= (int) $b['total_students'] ?> mahasiswa</td>
              <td class="small">
                <?= Response::e($b['generated_by_name']) ?>
                <div class="muted tabular"><?= Response::e(date('d/m/Y H:i', strtotime($b['created_at']))) ?></div>
              </td>
              <td>
                <?php if ($b['print_status'] === 'PRINTED'): ?>
                  <span class="badge badge-success">SUDAH DICETAK</span>
                  <div class="small muted">
                    Oleh <?= Response::e($b['printed_by_name'] ?: '-') ?>
                    (<?= !empty($b['printed_at']) ? Response::e(Terbilang::formatTanggalIndo(substr($b['printed_at'], 0, 10))) : '-' ?>)
                    <?php if ((int) $b['reprint_count'] > 0): ?>
                      &middot; Cetak ulang: <?= (int) $b['reprint_count'] ?>x
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <span class="badge badge-warning">BELUM DICETAK</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                  <a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/batch/' . $b['id'] . '/pdf?inline=1')) ?>">Pratinjau PDF</a>
                  <a class="btn btn-sm btn-primary" href="<?= Response::e(Response::url('documents/batch/' . $b['id'] . '/pdf')) ?>">Unduh PDF (<?= (int) $b['download_count'] ?>)</a>
                  <?php if (!empty($b['zip_path'])): ?>
                    <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('documents/batch/' . $b['id'] . '/zip')) ?>">Unduh ZIP</a>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <form method="POST" action="<?= Response::e(Response::url('support/print-center/batches/' . $b['id'] . '/confirm-print')) ?>"
                      data-confirm="<?= $b['print_status'] === 'PRINTED' ? 'Catat cetak ulang fisik untuk batch ini?' : 'Konfirmasi bahwa dokumen ini sudah benar-benar dicetak secara fisik?' ?>">
                  <?= Csrf::field() ?>
                  <button type="submit" class="btn btn-sm <?= $b['print_status'] === 'PRINTED' ? 'btn-secondary' : 'btn-success' ?>">
                    <?= $b['print_status'] === 'PRINTED' ? 'Catat Cetak Ulang' : 'Konfirmasi Sudah Dicetak' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
