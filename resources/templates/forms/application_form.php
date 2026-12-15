<?php
/** @var array $app */
/** @var array $documents */
/** @var array $embeddedImages */
use App\Helpers\Response;
use App\Helpers\Terbilang;

$embeddedImages = $embeddedImages ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 18mm 18mm; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5pt; color: #111827; line-height: 1.45; }
  .header { border-bottom: 2px solid #1E3A5F; padding-bottom: 10px; margin-bottom: 16px; }
  .header h1 { margin: 0; font-size: 14pt; color: #1E3A5F; }
  .header p { margin: 3px 0 0; font-size: 9.5pt; color: #475569; }
  .title-box { background: #F1F5F9; border-left: 4px solid #1E3A5F; padding: 8px 12px; margin-bottom: 14px; }
  .title-box strong { font-size: 11pt; color: #0F172A; }
  table.info { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  table.info td { padding: 6px 8px; border: 1px solid #CBD5E1; vertical-align: top; }
  table.info td.label { width: 34%; background: #F8FAFC; font-weight: bold; color: #334155; }
  h2 { font-size: 11pt; color: #1E3A5F; margin: 14px 0 6px; border-bottom: 1px solid #CBD5E1; padding-bottom: 3px; }
  .footer { margin-top: 22px; font-size: 9pt; color: #475569; border-top: 1px solid #CBD5E1; padding-top: 8px; }
  .attachment-page { page-break-before: always; text-align: center; }
  .attachment-title { font-size: 11pt; font-weight: bold; color: #1E3A5F; margin-bottom: 10px; text-align: left; border-bottom: 1px solid #CBD5E1; padding-bottom: 4px; }
  .attachment-img { max-width: 100%; max-height: 235mm; border: 1px solid #CBD5E1; }
</style>
</head>
<body>
  <div class="header">
    <h1>FORMULIR PENDAFTARAN PARKIR BERLANGGANAN</h1>
    <p>BINUS @Medan — Sistem Manajemen Keanggotaan Parkir Mahasiswa</p>
  </div>

  <div class="title-box">
    <strong>No. Registrasi: <?= Response::e($app['registration_number']) ?></strong><br>
    <span>Jenis Pengajuan: <?= Response::e(Response::typeLabel($app['application_type'])) ?> | Periode: <?= Response::e($app['period_name']) ?></span>
  </div>

  <h2>1. Data Mahasiswa</h2>
  <table class="info">
    <tr><td class="label">Nama Lengkap</td><td><?= Response::e($app['student_name']) ?></td></tr>
    <tr><td class="label">NIM</td><td><?= Response::e($app['student_nim']) ?></td></tr>
    <tr><td class="label">Nomor Telepon</td><td><?= Response::e($app['student_phone'] ?: '-') ?></td></tr>
    <tr><td class="label">Email</td><td><?= Response::e($app['student_email'] ?: '-') ?></td></tr>
  </table>

  <h2>2. Data Kendaraan</h2>
  <table class="info">
    <tr><td class="label">Jenis Kendaraan</td><td><?= Response::e($app['vehicle_type']) ?></td></tr>
    <tr><td class="label">Merek / Model</td><td><?= Response::e($app['brand'] . ' ' . $app['model']) ?></td></tr>
    <tr><td class="label">Warna</td><td><?= Response::e($app['color']) ?></td></tr>
    <tr><td class="label">Nomor Plat Kendaraan</td><td><strong><?= Response::e($app['license_plate']) ?></strong></td></tr>
  </table>

  <h2>3. Informasi Pembayaran &amp; Persetujuan</h2>
  <table class="info">
    <tr><td class="label">Nominal Pembayaran</td><td><?= Response::e(Response::formatRupiah($app['payment_amount'] ?? 0)) ?></td></tr>
    <tr><td class="label">Metode Pembayaran</td><td><?= Response::e($app['payment_method'] ?? '-') ?></td></tr>
    <tr><td class="label">Tanggal Pembayaran</td><td><?= !empty($app['payment_date']) ? Response::e(Terbilang::formatTanggalIndo($app['payment_date'])) : '-' ?></td></tr>
    <tr><td class="label">Referensi Pembayaran</td><td><?= Response::e($app['payment_reference'] ?: '-') ?></td></tr>
    <tr><td class="label">Status Persetujuan</td><td>Disetujui oleh <?= Response::e($app['approved_by_name'] ?: 'BINUS Support') ?> (<?= !empty($app['approved_at']) ? Response::e(Terbilang::formatTanggalIndo(substr($app['approved_at'], 0, 10))) : '-' ?>)</td></tr>
  </table>

  <h2>4. Lampiran Dokumen Terdaftar</h2>
  <table class="info">
    <tr><td class="label">Bukti Pembayaran</td><td>Terlampir pada halaman berikutnya</td></tr>
    <?php foreach ($documents as $doc): ?>
      <tr>
        <td class="label"><?= Response::e(strtoupper($doc['document_type'])) ?></td>
        <td>Terlampir pada halaman berikutnya</td>
      </tr>
    <?php endforeach; ?>
  </table>

  <div class="footer">
    Dokumen ini dibuat secara otomatis oleh Sistem Parkir BINUS @Medan pada <?= Response::e(date('d/m/Y H:i')) ?> WIB.
  </div>

  <?php foreach ($embeddedImages as $img): ?>
    <div class="attachment-page">
      <div class="attachment-title"><?= Response::e($img['label']) ?> — <?= Response::e($app['student_name']) ?> (<?= Response::e($app['student_nim']) ?>)</div>
      <img class="attachment-img" src="<?= $img['dataUri'] ?>" alt="<?= Response::e($img['label']) ?>">
    </div>
  <?php endforeach; ?>
</body>
</html>
