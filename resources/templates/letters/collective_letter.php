<?php
/** @var array $template */
/** @var array $applications */
/** @var array $period */
/** @var string $letterNumber */
/** @var string $letterDate */
use App\Helpers\Response;
use App\Helpers\Terbilang;

$slotCount = count($applications);
$slotWords = Terbilang::convert($slotCount);
$rentang = Terbilang::formatRentangPeriode($period['start_date'], $period['end_date']);
$tanggalIndo = Terbilang::formatTanggalIndo($letterDate);

$replacements = [
    '{nomor_surat}' => $letterNumber,
    '{tanggal_surat}' => $tanggalIndo,
    '{bulan_periode}' => $period['name'],
    '{rentang_periode}' => $rentang,
    '{jumlah_slot}' => (string) $slotCount,
    '{jumlah_terbilang}' => $slotWords,
];

$subject = strtr($template['letter_subject'], $replacements);
$opening = strtr($template['opening_text'], $replacements);
$attachments = strtr($template['attachments_text'], $replacements);
$closing = strtr($template['closing_text'], $replacements);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 22mm 22mm 20mm 22mm; }
  body { font-family: DejaVu Serif, Georgia, "Times New Roman", serif; font-size: 11pt; color: #000000; line-height: 1.5; }
  .letterhead-placeholder {
    border-bottom: 2px solid #1E3A5F;
    padding-bottom: 8px;
    margin-bottom: 16px;
    font-family: DejaVu Sans, Arial, sans-serif;
  }
  .letterhead-placeholder .org { font-size: 13pt; font-weight: bold; color: #1E3A5F; letter-spacing: 0.03em; }
  .letterhead-placeholder .sub { font-size: 8.5pt; color: #475569; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  .meta-table td { vertical-align: top; padding: 1px 0; }
  .meta-right { text-align: right; }
  .recipient { margin: 10px 0 14px; }
  .subject { font-weight: bold; margin: 12px 0; }
  p { margin: 0 0 10px; text-align: justify; }
  table.students { width: 100%; border-collapse: collapse; margin: 12px 0 14px; font-size: 10.5pt; }
  table.students thead { display: table-header-group; }
  table.students tr { page-break-inside: avoid; }
  table.students th, table.students td { border: 1px solid #000000; padding: 6px 8px; text-align: left; }
  table.students th { background: #F1F5F9; font-weight: bold; text-align: center; }
  table.students td.col-no { width: 38px; text-align: center; }
  .attachments { margin: 10px 0 12px; white-space: pre-line; }
  .signature { margin-top: 26px; page-break-inside: avoid; }
  .sig-space { height: 58px; }
  .sig-name { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>
  <div class="letterhead-placeholder">
    <div class="org">BINUS @MEDAN</div>
    <div class="sub">Dokumen Resmi Permohonan Parkir Berlangganan</div>
  </div>

  <table class="meta-table">
    <tr>
      <td style="width: 60%;">No: <?= Response::e($letterNumber) ?></td>
      <td class="meta-right" style="width: 40%;">Medan, <?= Response::e($tanggalIndo) ?></td>
    </tr>
    <tr>
      <td colspan="2">Hal: <?= Response::e($template['template_name']) ?></td>
    </tr>
  </table>

  <div class="recipient">
    Kepada Yth.<br>
    <strong><?= Response::e($template['recipient_name']) ?></strong><br>
    <?= Response::e($template['recipient_address']) ?>
  </div>

  <div class="subject">
    Perihal : <?= Response::e($subject) ?>
  </div>

  <p>Dengan hormat,</p>
  <p><?= Response::e($opening) ?></p>

  <table class="students">
    <thead>
      <tr>
        <th style="width: 38px;">No.</th>
        <th>Nama</th>
        <th style="width: 130px;">Jenis Kendaraan</th>
        <th style="width: 155px;">Nomor Plat Kendaraan</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($applications as $idx => $app): ?>
        <tr>
          <td class="col-no"><?= $idx + 1 ?></td>
          <td><?= Response::e($app['student_name']) ?></td>
          <td><?= Response::e($app['vehicle_type']) ?></td>
          <td><?= Response::e($app['license_plate']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p>Sebagai kelengkapan dokumen, bersama ini kami lampirkan :</p>
  <div class="attachments"><?= Response::e($attachments) ?></div>

  <p><?= Response::e($closing) ?></p>

  <div class="signature">
    <div>Hormat Kami,</div>
    <div class="sig-space"></div>
    <div class="sig-name"><?= Response::e($template['signatory_name']) ?></div>
    <div><?= Response::e($template['signatory_title']) ?></div>
  </div>
</body>
</html>
