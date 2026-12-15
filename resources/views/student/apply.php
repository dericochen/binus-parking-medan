<?php
/** @var string $appType */
/** @var array $user */
/** @var array $periods */
/** @var array $settings */
/** @var ?array $lastVehicle */
/** @var array $requiredDocs */
use App\Helpers\Csrf;
use App\Helpers\Response;

$methods = array_filter(array_map('trim', explode(',', $settings['payment_methods'] ?? 'Transfer Bank')));
$isRenewal = $appType === 'renewal';
?>
<div class="panel">
  <div class="panel-header">
    <h2><?= $isRenewal ? 'Formulir Perpanjangan Parkir Berlangganan' : 'Formulir Pendaftaran Parkir Baru' ?></h2>
    <span class="badge <?= $isRenewal ? 'badge-info' : 'badge-success' ?>">
      <?= $isRenewal ? 'Perpanjangan' : 'Pendaftaran Baru' ?>
    </span>
  </div>

  <?php if (empty($periods)): ?>
    <div class="alert alert-warning">Saat ini belum ada periode parkir yang dibuka untuk pendaftaran.</div>
  <?php else: ?>
    <div class="alert alert-info">
      <strong>Instruksi Pembayaran:</strong><br>
      <?= Response::e($settings['payment_instructions'] ?? 'Hubungi BINUS Support untuk informasi pembayaran.') ?>
    </div>

    <form method="POST" action="<?= Response::e(Response::url('student/apply')) ?>" enctype="multipart/form-data" data-loading="Mengirim pengajuan...">
      <?= Csrf::field() ?>
      <input type="hidden" name="application_type" value="<?= Response::e($appType) ?>">

      <div class="form-grid">
        <div class="form-group">
          <label>Nama Mahasiswa</label>
          <input type="text" class="form-control" value="<?= Response::e($user['full_name']) ?>" disabled>
        </div>
        <div class="form-group">
          <label>NIM</label>
          <input type="text" class="form-control tabular" value="<?= Response::e($user['nim']) ?>" disabled>
        </div>
        <div class="form-group">
          <label for="phone">Nomor Telepon / WhatsApp Aktif</label>
          <input type="text" id="phone" name="phone" class="form-control tabular" required value="<?= Response::e($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
        </div>
        <div class="form-group">
          <label for="parking_period_id">Periode Parkir</label>
          <select id="parking_period_id" name="parking_period_id" class="form-control" required>
            <?php foreach ($periods as $p): ?>
              <?php $fee = $isRenewal ? $p['renewal_amount'] : $p['payment_amount']; ?>
              <option value="<?= (int) $p['id'] ?>">
                <?= Response::e($p['name']) ?> (<?= Response::e(Response::formatRupiah($fee)) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h3 style="margin: 18px 0 12px; font-size: 15px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px;">
        Informasi Kendaraan <?= $isRenewal && $lastVehicle ? '<span class="small muted">(diambil dari pengajuan sebelumnya, dapat diperbarui)</span>' : '' ?>
      </h3>

      <div class="form-grid">
        <div class="form-group">
          <label for="vehicle_type">Jenis Kendaraan</label>
          <select id="vehicle_type" name="vehicle_type" class="form-control" required>
            <option value="Mobil" <?= ($lastVehicle['vehicle_type'] ?? '') === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
            <option value="Motor" <?= ($lastVehicle['vehicle_type'] ?? '') === 'Motor' ? 'selected' : '' ?>>Motor</option>
          </select>
        </div>
        <div class="form-group">
          <label for="license_plate">Nomor Plat Kendaraan</label>
          <input type="text" id="license_plate" name="license_plate" class="form-control tabular" required maxlength="25" value="<?= Response::e($lastVehicle['license_plate'] ?? '') ?>" placeholder="Contoh: BK 1234 ABC">
        </div>
        <div class="form-group">
          <label for="brand">Merek Kendaraan</label>
          <input type="text" id="brand" name="brand" class="form-control" required maxlength="80" value="<?= Response::e($lastVehicle['brand'] ?? '') ?>" placeholder="Contoh: Honda / Toyota">
        </div>
        <div class="form-group">
          <label for="model">Model / Tipe</label>
          <input type="text" id="model" name="model" class="form-control" required maxlength="80" value="<?= Response::e($lastVehicle['model'] ?? '') ?>" placeholder="Contoh: Brio / Vario 125">
        </div>
        <div class="form-group">
          <label for="color">Warna Kendaraan</label>
          <input type="text" id="color" name="color" class="form-control" required maxlength="50" value="<?= Response::e($lastVehicle['color'] ?? '') ?>" placeholder="Contoh: Hitam">
        </div>
      </div>

      <h3 style="margin: 18px 0 12px; font-size: 15px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px;">
        Informasi &amp; Bukti Pembayaran
      </h3>

      <div class="form-grid">
        <div class="form-group">
          <label for="payment_method">Metode Pembayaran</label>
          <select id="payment_method" name="payment_method" class="form-control" required>
            <?php foreach ($methods as $m): ?>
              <option value="<?= Response::e($m) ?>"><?= Response::e($m) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="payment_date">Tanggal Pembayaran</label>
          <input type="date" id="payment_date" name="payment_date" class="form-control tabular" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label for="payment_reference">Nomor Referensi / Catatan Transfer (Opsional)</label>
          <input type="text" id="payment_reference" name="payment_reference" class="form-control" maxlength="120" placeholder="Contoh: TRF-20261201">
        </div>
        <div class="form-group">
          <label for="payment_proof">Unggah Bukti Pembayaran (Wajib: JPG, PNG, PDF maks. 5 MB)</label>
          <input type="file" id="payment_proof" name="payment_proof" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
        </div>
      </div>

      <?php if (!empty($requiredDocs)): ?>
        <h3 style="margin: 18px 0 12px; font-size: 15px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px;">
          Dokumen Pendukung Wajib
        </h3>
        <div class="form-grid">
          <?php if (in_array('ktp', $requiredDocs, true)): ?>
            <div class="form-group">
              <label for="doc_ktp">Fotokopi / Scan KTP (JPG, PNG, PDF maks. 5 MB)</label>
              <input type="file" id="doc_ktp" name="doc_ktp" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
            </div>
          <?php endif; ?>
          <?php if (in_array('stnk', $requiredDocs, true)): ?>
            <div class="form-group">
              <label for="doc_stnk">Fotokopi / Scan STNK (JPG, PNG, PDF maks. 5 MB)</label>
              <input type="file" id="doc_stnk" name="doc_stnk" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div style="margin-top: 20px; display: flex; gap: 10px;">
        <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
        <a class="btn btn-secondary" href="<?= Response::e(Response::url('student/dashboard')) ?>">Batal</a>
      </div>
    </form>
  <?php endif; ?>
</div>
