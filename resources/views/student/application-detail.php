<?php
/** @var array $app */
/** @var array $documents */
/** @var array $logs */
use App\Helpers\Csrf;
use App\Helpers\Response;
use App\Helpers\Terbilang;

$lastRevisionNote = '';
if ($app['status'] === 'REVISION_REQUIRED') {
    foreach (array_reverse($logs) as $l) {
        if ($l['action'] === 'REVISION_REQUIRED') {
            $lastRevisionNote = $l['notes'] ?? '';
            break;
        }
    }
}
?>
<div class="panel">
  <div class="panel-header">
    <div>
      <h2 class="mono"><?= Response::e($app['registration_number']) ?></h2>
      <div class="small muted">
        <?= Response::e(Response::typeLabel($app['application_type'])) ?> &middot; Periode <?= Response::e($app['period_name']) ?>
      </div>
    </div>
    <span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>">
      <?= Response::e(Response::statusLabel($app['status'])) ?>
    </span>
  </div>

  <?php if ($app['status'] === 'REVISION_REQUIRED'): ?>
    <div class="alert alert-warning">
      <strong>Permintaan Revisi dari BINUS Support:</strong><br>
      <?= Response::e($lastRevisionNote ?: 'Silakan periksa kembali data atau lampiran Anda.') ?>
    </div>
  <?php elseif ($app['status'] === 'APPROVED'): ?>
    <div class="alert alert-success">
      <strong>Pengajuan Disetujui</strong> oleh <?= Response::e($app['approved_by_name'] ?: 'BINUS Support') ?>
      pada <?= !empty($app['approved_at']) ? Response::e(date('d/m/Y H:i', strtotime($app['approved_at']))) : '-' ?>.
      <?php if (!empty($app['individual_pdf_path'])): ?>
        <div style="margin-top: 10px;">
          <a class="btn btn-sm btn-success" href="<?= Response::e(Response::url('documents/form/' . $app['id'])) ?>">Unduh Formulir Persetujuan (PDF)</a>
        </div>
      <?php endif; ?>
    </div>
  <?php elseif ($app['status'] === 'REJECTED'): ?>
    <div class="alert alert-error">
      <strong>Pengajuan Ditolak.</strong> Silakan periksa catatan penolakan pada riwayat di bawah.
    </div>
  <?php endif; ?>

  <div class="two-col">
    <div>
      <h3 style="margin-top:0; font-size:15px;">Data Kendaraan &amp; Pembayaran</h3>
      <div class="table-wrap">
        <table class="data-table">
          <tbody>
            <tr><th>Jenis Kendaraan</th><td><?= Response::e($app['vehicle_type']) ?></td></tr>
            <tr><th>Merek / Model</th><td><?= Response::e($app['brand'] . ' ' . $app['model']) ?></td></tr>
            <tr><th>Warna</th><td><?= Response::e($app['color']) ?></td></tr>
            <tr><th>Nomor Plat</th><td class="tabular"><strong><?= Response::e($app['license_plate']) ?></strong></td></tr>
            <tr><th>Nominal Bayar</th><td class="tabular"><?= Response::e(Response::formatRupiah($app['payment_amount'] ?? 0)) ?></td></tr>
            <tr><th>Tanggal / Metode</th><td class="tabular"><?= !empty($app['payment_date']) ? Response::e(Terbilang::formatTanggalIndo($app['payment_date'])) : '-' ?> (<?= Response::e($app['payment_method'] ?? '-') ?>)</td></tr>
            <tr>
              <th>Bukti Pembayaran</th>
              <td><a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/payment/' . $app['id'])) ?>">Lihat Bukti</a></td>
            </tr>
            <?php foreach ($documents as $doc): ?>
              <tr>
                <th>Dokumen <?= Response::e(strtoupper($doc['document_type'])) ?></th>
                <td><a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/attachment/' . $doc['id'])) ?>">Lihat <?= Response::e($doc['original_filename']) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div>
      <h3 style="margin-top:0; font-size:15px;">Timeline Status</h3>
      <ul class="timeline">
        <?php foreach ($logs as $log): ?>
          <li>
            <strong><?= Response::e(Response::statusLabel($log['action'])) ?></strong>
            <div class="small muted"><?= Response::e($log['notes'] ?: '-') ?></div>
            <div class="small muted tabular">
              <?= Response::e(date('d/m/Y H:i', strtotime($log['created_at']))) ?>
              <?= !empty($log['actor_name']) ? ' &middot; ' . Response::e($log['actor_name']) : '' ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php if ($app['status'] === 'REVISION_REQUIRED'): ?>
  <div class="panel">
    <div class="panel-header">
      <h2>Kirim Ulang Revisi Pengajuan</h2>
    </div>
    <form method="POST" action="<?= Response::e(Response::url('student/applications/' . $app['id'] . '/resubmit')) ?>" enctype="multipart/form-data" data-loading="Mengirim revisi...">
      <?= Csrf::field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label for="vehicle_type">Jenis Kendaraan</label>
          <select id="vehicle_type" name="vehicle_type" class="form-control">
            <option value="Mobil" <?= $app['vehicle_type'] === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
            <option value="Motor" <?= $app['vehicle_type'] === 'Motor' ? 'selected' : '' ?>>Motor</option>
          </select>
        </div>
        <div class="form-group">
          <label for="license_plate">Nomor Plat</label>
          <input type="text" id="license_plate" name="license_plate" class="form-control tabular" required value="<?= Response::e($app['license_plate']) ?>">
        </div>
        <div class="form-group">
          <label for="brand">Merek</label>
          <input type="text" id="brand" name="brand" class="form-control" required value="<?= Response::e($app['brand']) ?>">
        </div>
        <div class="form-group">
          <label for="model">Model</label>
          <input type="text" id="model" name="model" class="form-control" required value="<?= Response::e($app['model']) ?>">
        </div>
        <div class="form-group">
          <label for="color">Warna</label>
          <input type="text" id="color" name="color" class="form-control" required value="<?= Response::e($app['color']) ?>">
        </div>
        <div class="form-group">
          <label for="payment_reference">Referensi Pembayaran</label>
          <input type="text" id="payment_reference" name="payment_reference" class="form-control" value="<?= Response::e($app['payment_reference'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="payment_proof">Ganti Bukti Pembayaran (Opsional jika tidak diminta)</label>
          <input type="file" id="payment_proof" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        </div>
        <div class="form-group">
          <label for="doc_ktp">Ganti KTP (Opsional)</label>
          <input type="file" id="doc_ktp" name="doc_ktp" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        </div>
        <div class="form-group">
          <label for="doc_stnk">Ganti STNK (Opsional)</label>
          <input type="file" id="doc_stnk" name="doc_stnk" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        </div>
        <div class="form-group">
          <label for="revision_note">Catatan Perbaikan</label>
          <input type="text" id="revision_note" name="revision_note" class="form-control" placeholder="Jelaskan bagian yang sudah diperbaiki">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Kirim Ulang Pengajuan</button>
    </form>
  </div>
<?php endif; ?>
