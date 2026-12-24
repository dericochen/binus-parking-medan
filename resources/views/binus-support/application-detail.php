<?php
/** @var array $app */
/** @var array $documents */
/** @var array $logs */
use App\Helpers\Csrf;
use App\Helpers\Response;
use App\Helpers\Terbilang;
?>
<div style="margin-bottom:14px;">
  <a class="btn btn-sm btn-secondary" href="<?= Response::e(Response::url('support/applications')) ?>">&larr; Kembali ke Daftar</a>
</div>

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
      <h3 style="margin-top:0; font-size:15px;">Data Mahasiswa &amp; Kendaraan</h3>
      <div class="table-wrap" style="margin-bottom:18px;">
        <table class="data-table">
          <tbody>
            <tr><th>Nama / NIM</th><td><?= Response::e($app['student_name']) ?> (<span class="tabular"><?= Response::e($app['student_nim']) ?></span>)</td></tr>
            <tr><th>Telepon / Email</th><td><?= Response::e(($app['student_phone'] ?: '-') . ' / ' . ($app['student_email'] ?: '-')) ?></td></tr>
            <tr><th>Kendaraan</th><td><?= Response::e($app['vehicle_type'] . ' — ' . $app['brand'] . ' ' . $app['model'] . ' (' . $app['color'] . ')') ?></td></tr>
            <tr><th>Nomor Plat</th><td class="tabular"><strong><?= Response::e($app['license_plate']) ?></strong></td></tr>
          </tbody>
        </table>
      </div>

      <h3 style="font-size:15px;">Pembayaran &amp; Dokumen</h3>
      <div class="table-wrap">
        <table class="data-table">
          <tbody>
            <tr><th>Nominal</th><td class="tabular"><strong><?= Response::e(Response::formatRupiah($app['payment_amount'] ?? 0)) ?></strong></td></tr>
            <tr><th>Metode / Tanggal</th><td class="tabular"><?= Response::e($app['payment_method'] ?? '-') ?> &middot; <?= !empty($app['payment_date']) ? Response::e(Terbilang::formatTanggalIndo($app['payment_date'])) : '-' ?></td></tr>
            <?php if (!empty($app['payment_reference'])): ?>
              <tr><th>Referensi</th><td><?= Response::e($app['payment_reference']) ?></td></tr>
            <?php endif; ?>
            <tr>
              <th>Bukti Bayar</th>
              <td style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/payment/' . $app['id'])) ?>">Lihat Bukti</a>
                <span class="badge <?= ($app['payment_status'] ?? '') === 'verified' ? 'badge-success' : (($app['payment_status'] ?? '') === 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                  <?= ($app['payment_status'] ?? '') === 'verified' ? 'Valid' : (($app['payment_status'] ?? '') === 'rejected' ? 'Ditolak' : 'Belum Dicek') ?>
                </span>
              </td>
            </tr>
            <?php foreach ($documents as $doc): ?>
              <tr>
                <th><?= Response::e(strtoupper($doc['document_type'])) ?></th>
                <td><a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/attachment/' . $doc['id'])) ?>">Lihat <?= Response::e($doc['original_filename']) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div>
      <h3 style="margin-top:0; font-size:15px;">1. Cek Pembayaran</h3>
      <div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/verify-payment')) ?>">
          <?= Csrf::field() ?>
          <input type="hidden" name="payment_decision" value="verified">
          <button type="submit" class="btn btn-sm btn-success">Pembayaran Valid</button>
        </form>
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/verify-payment')) ?>" data-confirm="Tandai bukti pembayaran tidak valid?">
          <?= Csrf::field() ?>
          <input type="hidden" name="payment_decision" value="rejected">
          <button type="submit" class="btn btn-sm btn-danger">Tolak Bukti</button>
        </form>
      </div>

      <?php if ($app['status'] === 'APPROVED'): ?>
        <div class="alert alert-success">
          <strong>Disetujui</strong> oleh <?= Response::e($app['approved_by_name'] ?: 'BINUS Support') ?>.<br>
          Status PDF: <strong><?= Response::e($app['doc_gen_status']) ?></strong>
          <?php if (!empty($app['doc_gen_error'])): ?>
            <div class="small"><?= Response::e($app['doc_gen_error']) ?></div>
          <?php endif; ?>
          <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
            <?php if (!empty($app['individual_pdf_path'])): ?>
              <a class="btn btn-sm btn-secondary" target="_blank" href="<?= Response::e(Response::url('documents/form/' . $app['id'] . '?inline=1')) ?>">Lihat PDF</a>
            <?php endif; ?>
            <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/retry-pdf')) ?>" data-loading="Membuat PDF...">
              <?= Csrf::field() ?>
              <button type="submit" class="btn btn-sm btn-primary">Buat Ulang PDF</button>
            </form>
            <a class="btn btn-sm btn-success" href="<?= Response::e(Response::url('support/print-center')) ?>">Ke Pusat Cetak</a>
          </div>
        </div>
      <?php else: ?>
        <h3 style="font-size:15px;">2. Keputusan</h3>
        <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/approve')) ?>" data-confirm="Setujui pengajuan mahasiswa ini?" data-loading="Menyetujui..." style="margin-bottom:10px;">
          <?= Csrf::field() ?>
          <div class="form-group">
            <label for="approve_notes">Catatan (Opsional)</label>
            <input type="text" id="approve_notes" name="notes" class="form-control" placeholder="Contoh: Pembayaran sudah sesuai">
          </div>
          <button type="submit" class="btn btn-success btn-block">Setujui Pengajuan</button>
        </form>

        <details class="disclosure-box">
          <summary>Perlu revisi atau ingin menolak?</summary>
          <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/revision')) ?>" data-loading="Mengirim..." style="margin:12px 0 16px;">
            <?= Csrf::field() ?>
            <div class="form-group">
              <label for="revision_notes">Catatan Revisi (Wajib)</label>
              <textarea id="revision_notes" name="notes" class="form-control" required placeholder="Jelaskan bagian yang perlu diperbaiki mahasiswa..."></textarea>
            </div>
            <button type="submit" class="btn btn-warning btn-sm">Minta Revisi</button>
          </form>

          <form method="POST" action="<?= Response::e(Response::url('support/applications/' . $app['id'] . '/reject')) ?>" data-confirm="Tolak pengajuan ini?" data-loading="Menolak...">
            <?= Csrf::field() ?>
            <div class="form-group">
              <label for="reject_notes">Alasan Penolakan (Wajib)</label>
              <textarea id="reject_notes" name="notes" class="form-control" required placeholder="Tuliskan alasan penolakan..."></textarea>
            </div>
            <button type="submit" class="btn btn-danger btn-sm">Tolak Pengajuan</button>
          </form>
        </details>
      <?php endif; ?>

      <h3 style="margin-top:20px; font-size:15px;">Riwayat</h3>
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
