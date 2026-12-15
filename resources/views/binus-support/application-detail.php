<?php
/** @var array $app */
/** @var array $documents */
/** @var array $logs */
use App\Helpers\Csrf;
use App\Helpers\Response;
use App\Helpers\Terbilang;
?>
<div class="panel">
  <div class="panel-header">
    <div>
      <h2 class="mono"><?= Response::e($app['registration_number']) ?> — <?= Response::e($app['student_name']) ?></h2>
      <div class="small muted tabular">
        NIM: <?= Response::e($app['student_nim']) ?> &middot;
        <?= Response::e(Response::typeLabel($app['application_type'])) ?> &middot;
        Periode: <?= Response::e($app['period_name']) ?>
      </div>
    </div>
    <span class="badge <?= Response::e(Response::statusClass($app['status'])) ?>">
      <?= Response::e(Response::statusLabel($app['status'])) ?>
    </span>
  </div>

  <div class="two-col">
    <div>
      <h3 style="margin-top:0; font-size:15px;">Informasi Mahasiswa &amp; Kendaraan</h3>
      <div class="table-wrap" style="margin-bottom:18px;">
        <table class="data-table">
          <tbody>
            <tr><th>Nama / NIM</th><td><?= Response::e($app['student_name']) ?> (<span class="tabular"><?= Response::e($app['student_nim']) ?></span>)</td></tr>
            <tr><th>Verifikasi Akun</th><td><?= Response::e($app['student_verification']) ?></td></tr>
            <tr><th>Telepon / Email</th><td><?= Response::e(($app['student_phone'] ?: '-') . ' / ' . ($app['student_email'] ?: '-')) ?></td></tr>
            <tr><th>Kendaraan</th><td><?= Response::e($app['vehicle_type'] . ' — ' . $app['brand'] . ' ' . $app['model'] . ' (' . $app['color'] . ')') ?></td></tr>
            <tr><th>Nomor Plat</th><td class="tabular"><strong><?= Response::e($app['license_plate']) ?></strong></td></tr>
          </tbody>
        </table>
      </div>

      <h3 style="font-size:15px;">Pembayaran &amp; Dokumen Pendukung</h3>
      <div class="table-wrap">
        <table class="data-table">
          <tbody>
            <tr><th>Nominal</th><td class="tabular"><?= Response::e(Response::formatRupiah($app['payment_amount'] ?? 0)) ?></td></tr>
            <tr><th>Metode / Tanggal</th><td class="tabular"><?= Response::e($app['payment_method'] ?? '-') ?> &middot; <?= !empty($app['payment_date']) ? Response::e(Terbilang::formatTanggalIndo($app['payment_date'])) : '-' ?></td></tr>
            <tr><th>Referensi</th><td><?= Response::e($app['payment_reference'] ?: '-') ?></td></tr>
            <tr>
              <th>Bukti Pembayaran</th>
              <td>
                <a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/payment/' . $app['id'])) ?>">Pratinjau Bukti</a>
                <span class="badge <?= ($app['payment_status'] ?? '') === 'verified' ? 'badge-success' : (($app['payment_status'] ?? '') === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= Response::e($app['payment_status'] ?? 'pending') ?>
                </span>
              </td>
            </tr>
            <?php foreach ($documents as $doc): ?>
              <tr>
                <th>Dokumen <?= Response::e(strtoupper($doc['document_type'])) ?></th>
                <td><a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/attachment/' . $doc['id'])) ?>">Pratinjau <?= Response::e($doc['original_filename']) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div>
      <h3 style="margin-top:0; font-size:15px;">Verifikasi Pembayaran</h3>
      <div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/verify-payment')) ?>">
          <?= Csrf::field() ?>
          <input type="hidden" name="payment_decision" value="verified">
          <button type="submit" class="btn btn-sm btn-success">Tandai Pembayaran Valid</button>
        </form>
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/verify-payment')) ?>" data-confirm="Tandai bukti pembayaran tidak valid?">
          <?= Csrf::field() ?>
          <input type="hidden" name="payment_decision" value="rejected">
          <button type="submit" class="btn btn-sm btn-danger">Tolak Bukti Pembayaran</button>
        </form>
      </div>

      <?php if ($app['status'] === 'APPROVED'): ?>
        <div class="alert alert-success">
          <strong>Disetujui</strong> oleh <?= Response::e($app['approved_by_name'] ?: 'BINUS Support') ?>.<br>
          Status PDF Formulir: <strong><?= Response::e($app['doc_gen_status']) ?></strong>
          <?php if (!empty($app['doc_gen_error'])): ?>
            <div class="small"><?= Response::e($app['doc_gen_error']) ?></div>
          <?php endif; ?>
          <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
            <?php if (!empty($app['individual_pdf_path'])): ?>
              <a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/form/' . $app['id'] . '?inline=1')) ?>">Pratinjau Formulir PDF</a>
            <?php endif; ?>
            <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/retry-pdf')) ?>" data-loading="Membuat PDF...">
              <?= Csrf::field() ?>
              <button type="submit" class="btn btn-sm btn-primary">Buat Ulang PDF</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <h3 style="font-size:15px;">Keputusan Individual</h3>
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/approve')) ?>" data-confirm="Setujui pengajuan mahasiswa ini secara individual?" data-loading="Menyetujui..." style="margin-bottom:14px;">
          <?= Csrf::field() ?>
          <div class="form-group">
            <label for="approve_notes">Catatan Persetujuan (Opsional)</label>
            <input type="text" id="approve_notes" name="notes" class="form-control" placeholder="Catatan internal persetujuan">
          </div>
          <button type="submit" class="btn btn-success btn-block">Setujui Pengajuan</button>
        </form>

        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/revision')) ?>" data-loading="Mengirim..." style="margin-bottom:14px;">
          <?= Csrf::field() ?>
          <div class="form-group">
            <label for="revision_notes">Penjelasan Revisi (Wajib untuk Minta Revisi)</label>
            <textarea id="revision_notes" name="notes" class="form-control" required placeholder="Jelaskan dokumen atau data yang perlu diperbaiki mahasiswa..."></textarea>
          </div>
          <button type="submit" class="btn btn-warning btn-block">Minta Revisi</button>
        </form>

        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/reject')) ?>" data-confirm="Tolak pengajuan ini?" data-loading="Menolak...">
          <?= Csrf::field() ?>
          <div class="form-group">
            <label for="reject_notes">Alasan Penolakan (Wajib untuk Menolak)</label>
            <textarea id="reject_notes" name="notes" class="form-control" required placeholder="Tuliskan alasan penolakan yang jelas..."></textarea>
          </div>
          <button type="submit" class="btn btn-danger btn-block">Tolak Pengajuan</button>
        </form>
      <?php endif; ?>

      <h3 style="margin-top:20px; font-size:15px;">Riwayat Peninjauan</h3>
      <ul class="timeline">
        <?php foreach ($logs as $log): ?>
          <li>
            <strong><?= Response::e(Response::statusLabel($log['action'])) ?></strong>
            <div class="small muted"><?= Response::e($log['notes'] ?: '-') ?></div>
            <div class="small muted tabular"><?= Response::e(date('d/m/Y H:i', strtotime($log['created_at']))) ?> &middot; <?= Response::e($log['actor_name'] ?: '-') ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
