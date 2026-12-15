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
$isRenewal = ($template['template_type'] ?? '') === 'renewal';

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

// Terapkan penebalan (bold) pada frasa kunci sesuai Contoh Template Surat.docx
$openingHtml = Response::e($opening);
$boldTargets = [
    'pembuatan kartu parkir berlangganan',
    'perpanjangan parkir berlangganan',
    $rentang,
    "{$slotCount} ({$slotWords}) slot",
];
foreach ($boldTargets as $target) {
    $escaped = Response::e($target);
    $openingHtml = str_replace($escaped, '<strong>' . $escaped . '</strong>', $openingHtml);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 22mm 22mm 20mm 22mm; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #000000; line-height: 1.45; }
  .meta-line { margin: 0 0 2px; }
  .date-right { text-align: right; margin: 10px 0 12px; }
  .date-left { text-align: left; margin: 10px 0 12px; }
  .recipient { margin: 0 0 14px; }
  .subject { font-weight: bold; margin: 0 0 14px; }
  p { margin: 0 0 10px; text-align: justify; }
  table.students { width: 100%; border-collapse: collapse; margin: 10px 0 14px; font-size: 10pt; }
  table.students thead { display: table-header-group; }
  table.students tr { page-break-inside: avoid; }
  table.students th, table.students td { border: 1px solid #000000; padding: 5px 8px; text-align: left; }
  table.students th { font-weight: bold; text-align: center; }
  table.students td.col-no { width: 38px; text-align: center; }
  .attachments { margin: 0 0 12px; font-weight: bold; white-space: pre-line; }
  .signature { margin-top: 18px; page-break-inside: avoid; }
  .sig-space { height: 52px; }
  .sig-name { font-weight: bold; }
</style>
</head>
<body>
  <div class="meta-line">No: <?= Response::e($letterNumber) ?></div>
  <div class="meta-line">Hal: <?= Response::e($template['template_name']) ?></div>

  <div class="<?= $isRenewal ? 'date-right' : 'date-left' ?>">Medan, <?= Response::e($tanggalIndo) ?></div>

  <div class="recipient">
    Kepada Yth.<?= $isRenewal ? '<br>' : ' ' ?><?= Response::e($template['recipient_name']) ?><br>
    <?= Response::e($template['recipient_address']) ?>
  </div>

  <div class="subject">Perihal : <?= Response::e($subject) ?></div>

  <p>Dengan hormat,</p>
  <p><?= $openingHtml ?></p>

  <table class="students">
    <thead>
      <tr>
        <th style="width: 38px;"><?= $isRenewal ? 'No.' : 'No' ?></th>
        <th>Nama</th>
        <th style="width: 135px;">Jenis Kendaraan</th>
        <th style="width: 160px;">Nomor Plat Kendaraan</th>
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

  <p style="margin-bottom: 4px;">Sebagai kelengkapan dokumen, bersama ini kami lampirkan :</p>
  <div class="attachments"><?= Response::e($attachments) ?></div>

  <p><?= Response::e($closing) ?></p>

  <div class="signature">
    <div><?= $isRenewal ? 'Hormat Kami' : 'Hormat Kami,' ?></div>
    <div class="sig-space"></div>
    <div class="sig-name"><?= Response::e($template['signatory_name']) ?></div>
    <div><?= Response::e($template['signatory_title']) ?></div>
  </div>
</body>
</html>
