<?php
/** @var array $settings */
/** @var array $periods */
/** @var array $templates */
use App\Helpers\Csrf;
use App\Helpers\Response;

$newDocs = array_map('trim', explode(',', $settings['new_required_docs'] ?? 'ktp,stnk'));
$renDocs = array_map('trim', explode(',', $settings['renewal_required_docs'] ?? 'none'));
?>
<div class="two-col">
  <section class="panel">
    <div class="panel-header">
      <h2>Pengaturan Pembayaran &amp; Syarat Dokumen</h2>
    </div>
    <form method="POST" action="<?= Response::e(Response::url('support/settings/general')) ?>" data-loading="Menyimpan...">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label for="payment_instructions">Instruksi Pembayaran (ditampilkan ke mahasiswa)</label>
        <textarea id="payment_instructions" name="payment_instructions" class="form-control" required><?= Response::e($settings['payment_instructions'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label for="payment_methods">Metode Pembayaran (pisahkan dengan koma)</label>
        <input type="text" id="payment_methods" name="payment_methods" class="form-control" required value="<?= Response::e($settings['payment_methods'] ?? 'Transfer Bank,QRIS') ?>">
      </div>
      <div class="form-group">
        <label>Dokumen Wajib — Pendaftaran Baru</label>
        <label style="font-weight:400;"><input type="checkbox" name="new_required_docs[]" value="ktp" <?= in_array('ktp', $newDocs, true) ? 'checked' : '' ?>> Fotokopi KTP</label>
        <label style="font-weight:400;"><input type="checkbox" name="new_required_docs[]" value="stnk" <?= in_array('stnk', $newDocs, true) ? 'checked' : '' ?>> Fotokopi STNK</label>
      </div>
      <div class="form-group">
        <label>Dokumen Wajib — Perpanjangan</label>
        <label style="font-weight:400;"><input type="checkbox" name="renewal_required_docs[]" value="ktp" <?= in_array('ktp', $renDocs, true) ? 'checked' : '' ?>> Fotokopi KTP</label>
        <label style="font-weight:400;"><input type="checkbox" name="renewal_required_docs[]" value="stnk" <?= in_array('stnk', $renDocs, true) ? 'checked' : '' ?>> Fotokopi STNK</label>
      </div>
      <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
    </form>
  </section>

  <section class="panel">
    <div class="panel-header">
      <h2>Periode Parkir</h2>
    </div>
    <form method="POST" action="<?= Response::e(Response::url('support/settings/period')) ?>" data-loading="Menyimpan..." style="margin-bottom:18px;">
      <?= Csrf::field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label for="p_name">Nama Periode (mis. Desember 2026)</label>
          <input type="text" id="p_name" name="name" class="form-control" required placeholder="Februari 2027">
        </div>
        <div class="form-group">
          <label for="p_start">Tanggal Mulai</label>
          <input type="date" id="p_start" name="start_date" class="form-control tabular" required>
        </div>
        <div class="form-group">
          <label for="p_end">Tanggal Selesai</label>
          <input type="date" id="p_end" name="end_date" class="form-control tabular" required>
        </div>
        <div class="form-group">
          <label for="p_new">Tarif Daftar Baru (Rp)</label>
          <input type="number" id="p_new" name="payment_amount" class="form-control tabular" required min="0" value="150000">
        </div>
        <div class="form-group">
          <label for="p_ren">Tarif Perpanjangan (Rp)</label>
          <input type="number" id="p_ren" name="renewal_amount" class="form-control tabular" required min="0" value="120000">
        </div>
        <div class="form-group" style="display:flex; align-items:center; padding-top:22px;">
          <label style="margin:0; font-weight:500;"><input type="checkbox" name="application_open" value="1" checked> Pendaftaran Dibuka</label>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Tambah / Perbarui Periode</button>
    </form>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Periode</th><th>Rentang</th><th>Baru / Perpanjangan</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($periods as $p): ?>
            <tr>
              <td><strong><?= Response::e($p['name']) ?></strong></td>
              <td class="tabular small"><?= Response::e($p['start_date'] . ' s/d ' . $p['end_date']) ?></td>
              <td class="tabular small"><?= Response::e(Response::formatRupiah($p['payment_amount'])) ?> / <?= Response::e(Response::formatRupiah($p['renewal_amount'])) ?></td>
              <td><span class="badge <?= (int) $p['application_open'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int) $p['application_open'] === 1 ? 'Dibuka' : 'Ditutup' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php foreach ($templates as $tpl): ?>
  <section class="panel">
    <div class="panel-header">
      <h2>Template Surat: <?= Response::e(Response::typeLabel($tpl['template_type'])) ?></h2>
      <span class="small muted">Placeholder: <code>{nomor_surat}</code>, <code>{tanggal_surat}</code>, <code>{bulan_periode}</code>, <code>{rentang_periode}</code>, <code>{jumlah_slot}</code>, <code>{jumlah_terbilang}</code></span>
    </div>
    <form method="POST" action="<?= Response::e(Response::url('support/settings/template')) ?>" data-loading="Menyimpan template...">
      <?= Csrf::field() ?>
      <input type="hidden" name="template_type" value="<?= Response::e($tpl['template_type']) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Hal (Header Surat)</label>
          <input type="text" name="template_name" class="form-control" required value="<?= Response::e($tpl['template_name']) ?>">
        </div>
        <div class="form-group">
          <label>Perihal</label>
          <input type="text" name="letter_subject" class="form-control" required value="<?= Response::e($tpl['letter_subject']) ?>">
        </div>
        <div class="form-group">
          <label>Kepada Yth.</label>
          <input type="text" name="recipient_name" class="form-control" required value="<?= Response::e($tpl['recipient_name']) ?>">
        </div>
        <div class="form-group">
          <label>Alamat Tujuan</label>
          <input type="text" name="recipient_address" class="form-control" required value="<?= Response::e($tpl['recipient_address']) ?>">
        </div>
        <div class="form-group">
          <label>Nama Penandatangan Resmi</label>
          <input type="text" name="signatory_name" class="form-control" required value="<?= Response::e($tpl['signatory_name']) ?>">
        </div>
        <div class="form-group">
          <label>Jabatan Penandatangan</label>
          <input type="text" name="signatory_title" class="form-control" required value="<?= Response::e($tpl['signatory_title']) ?>">
        </div>
        <div class="form-group">
          <label>Format Nomor Surat</label>
          <input type="text" name="number_format" class="form-control mono" required value="<?= Response::e($tpl['number_format']) ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Paragraf Pembuka</label>
        <textarea name="opening_text" class="form-control" required><?= Response::e($tpl['opening_text']) ?></textarea>
      </div>
      <div class="form-group">
        <label>Daftar Lampiran</label>
        <textarea name="attachments_text" class="form-control" required><?= Response::e($tpl['attachments_text']) ?></textarea>
      </div>
      <div class="form-group">
        <label>Paragraf Penutup</label>
        <textarea name="closing_text" class="form-control" required><?= Response::e($tpl['closing_text']) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Simpan Template <?= Response::e(Response::typeLabel($tpl['template_type'])) ?></button>
    </form>
  </section>
<?php endforeach; ?>
