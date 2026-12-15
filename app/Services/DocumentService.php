<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\FileUpload;
use App\Helpers\Terbilang;
use App\Models\Application;
use App\Models\Setting;
use Dompdf\Dompdf;
use Dompdf\Options;
use FPDF;
use PDO;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;
use ZipArchive;

final class DocumentService
{
    private static function renderTemplate(string $templatePath, array $vars): string
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException('Template dokumen tidak ditemukan.');
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        require $templatePath;
        return (string) ob_get_clean();
    }

    private static function renderHtmlToPdf(string $html, string $outputPath): void
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dir = dirname($outputPath);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal membuat direktori output PDF.');
        }

        $bytes = $dompdf->output();
        if ($bytes === '' || file_put_contents($outputPath, $bytes) === false) {
            throw new RuntimeException('Gagal menulis file PDF ke penyimpanan.');
        }
    }

    /**
     * Membuat PDF formulir aplikasi individual untuk 1 pengajuan yang sudah APPROVED.
     * Jika $includeAttachments = true, seluruh gambar (JPG/PNG) & PDF lampiran ikut dimasukkan ke dalam PDF.
     */
    public static function generateIndividualApplicationPdf(PDO $pdo, int $applicationId, bool $includeAttachments = true): string
    {
        $app = Application::findByIdWithRelations($pdo, $applicationId);
        if (!$app) {
            throw new RuntimeException('Pengajuan tidak ditemukan.');
        }
        if ($app['status'] !== 'APPROVED') {
            throw new RuntimeException('Hanya pengajuan yang sudah disetujui yang dapat dibuatkan dokumen.');
        }

        $pdo->prepare("UPDATE applications SET doc_gen_status = 'pending', doc_gen_error = NULL WHERE id = ?")
            ->execute([$applicationId]);

        try {
            $documents = Application::documents($pdo, $applicationId);
            $embeddedImages = [];
            $pdfAttachmentsToMerge = [];

            if ($includeAttachments) {
                $items = [];
                if (!empty($app['proof_file']) && !empty($app['proof_mime'])) {
                    $items[] = [
                        'label' => 'Bukti Pembayaran',
                        'path' => FileUpload::absolutePath('payment-proofs', $app['proof_file']),
                        'mime' => $app['proof_mime'],
                    ];
                }
                foreach ($documents as $doc) {
                    $items[] = [
                        'label' => 'Dokumen ' . strtoupper($doc['document_type']),
                        'path' => FileUpload::absolutePath('student-documents', $doc['stored_filename']),
                        'mime' => $doc['mime_type'],
                    ];
                }

                foreach ($items as $item) {
                    if (!is_file($item['path']) || !is_readable($item['path'])) {
                        continue;
                    }
                    if ($item['mime'] === 'image/jpeg' || $item['mime'] === 'image/png') {
                        $raw = file_get_contents($item['path']);
                        if ($raw !== false) {
                            $embeddedImages[] = [
                                'label' => $item['label'],
                                'dataUri' => 'data:' . $item['mime'] . ';base64,' . base64_encode($raw),
                            ];
                        }
                    } elseif ($item['mime'] === 'application/pdf') {
                        $pdfAttachmentsToMerge[] = $item['path'];
                    }
                }
            }

            $templatePath = dirname(__DIR__, 2) . '/resources/templates/forms/application_form.php';
            $html = self::renderTemplate($templatePath, [
                'app' => $app,
                'documents' => $documents,
                'embeddedImages' => $embeddedImages,
            ]);

            $filename = ($includeAttachments ? 'form_' : 'summary_')
                . preg_replace('/[^A-Za-z0-9_-]/', '_', $app['registration_number']) . '.pdf';
            $outputPath = FileUpload::absolutePath('generated-letters', $filename);

            if (!empty($pdfAttachmentsToMerge)) {
                $tempForm = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'form_' . bin2hex(random_bytes(6)) . '.pdf';
                self::renderHtmlToPdf($html, $tempForm);
                try {
                    self::mergePdfs(array_merge([$tempForm], $pdfAttachmentsToMerge), $outputPath);
                } finally {
                    @unlink($tempForm);
                }
            } else {
                self::renderHtmlToPdf($html, $outputPath);
            }

            if ($includeAttachments) {
                $pdo->prepare(
                    "UPDATE applications SET doc_gen_status = 'generated', individual_pdf_path = ?, doc_gen_error = NULL WHERE id = ?"
                )->execute([$filename, $applicationId]);
            }

            return $outputPath;
        } catch (Throwable $e) {
            if ($includeAttachments) {
                $pdo->prepare(
                    "UPDATE applications SET doc_gen_status = 'failed', doc_gen_error = ? WHERE id = ?"
                )->execute([$e->getMessage(), $applicationId]);
            }
            throw new RuntimeException('Gagal membuat PDF formulir mahasiswa: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Mengubah file gambar JPG/PNG menjadi satu halaman PDF A4 tanpa distorsi rasio aspek.
     */
    public static function convertImageToPdf(string $imagePath, string $outputPdfPath): void
    {
        if (!is_file($imagePath) || !is_readable($imagePath)) {
            throw new RuntimeException('File gambar lampiran tidak ditemukan atau tidak dapat dibaca.');
        }

        $info = @getimagesize($imagePath);
        if ($info === false) {
            throw new RuntimeException('File gambar lampiran rusak atau format tidak valid: ' . basename($imagePath));
        }

        [$imgW, $imgH] = $info;
        if ($imgW <= 0 || $imgH <= 0) {
            throw new RuntimeException('Dimensi gambar lampiran tidak valid.');
        }

        $orientation = $imgW > $imgH ? 'L' : 'P';
        $pdf = new FPDF($orientation, 'mm', 'A4');
        $pdf->AddPage();

        $pageW = $pdf->GetPageWidth();
        $pageH = $pdf->GetPageHeight();
        $margin = 14;
        $maxW = $pageW - ($margin * 2);
        $maxH = $pageH - ($margin * 2);

        $ratio = min($maxW / $imgW, $maxH / $imgH);
        $renderW = $imgW * $ratio;
        $renderH = $imgH * $ratio;
        $x = ($pageW - $renderW) / 2;
        $y = ($pageH - $renderH) / 2;

        $type = match ($info[2]) {
            IMAGETYPE_JPEG => 'JPG',
            IMAGETYPE_PNG => 'PNG',
            default => throw new RuntimeException('Format gambar harus JPG atau PNG.'),
        };

        $pdf->Image($imagePath, $x, $y, $renderW, $renderH, $type);
        $pdf->Output('F', $outputPdfPath);

        if (!is_file($outputPdfPath) || filesize($outputPdfPath) === 0) {
            throw new RuntimeException('Gagal mengonversi gambar menjadi halaman PDF.');
        }
    }

    /**
     * Menggabungkan daftar file PDF menjadi satu PDF utuh menggunakan FPDI dengan orientasi asli tiap halaman.
     */
    public static function mergePdfs(array $pdfPaths, string $outputPath): void
    {
        if (empty($pdfPaths)) {
            throw new RuntimeException('Tidak ada file PDF untuk digabungkan.');
        }

        $fpdi = new Fpdi();

        foreach ($pdfPaths as $path) {
            if (!is_file($path) || !is_readable($path) || filesize($path) === 0) {
                throw new RuntimeException('File PDF hilang atau rusak saat penggabungan: ' . basename($path));
            }

            try {
                $pageCount = $fpdi->setSourceFile($path);
                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $tplId = $fpdi->importPage($pageNo);
                    $size = $fpdi->getTemplateSize($tplId);
                    $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                    $fpdi->AddPage($orientation, [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tplId);
                }
            } catch (Throwable $e) {
                throw new RuntimeException('File PDF tidak dapat diproses (' . basename($path) . '): ' . $e->getMessage(), 0, $e);
            }
        }

        $dir = dirname($outputPath);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal menyiapkan folder hasil cetak.');
        }

        $fpdi->Output('F', $outputPath);
        if (!is_file($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException('Gagal menyimpan PDF gabungan.');
        }
    }

    private static function attachmentAsPdf(string $sourcePath, string $mime, string $tempDir, string $prefix): string
    {
        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            throw new RuntimeException('File lampiran tidak ditemukan: ' . basename($sourcePath));
        }

        if ($mime === 'application/pdf') {
            return $sourcePath;
        }

        if ($mime === 'image/jpeg' || $mime === 'image/png') {
            $tempPdf = $tempDir . DIRECTORY_SEPARATOR . $prefix . '.pdf';
            self::convertImageToPdf($sourcePath, $tempPdf);
            return $tempPdf;
        }

        throw new RuntimeException('Tipe file lampiran tidak didukung: ' . $mime);
    }

    public static function suggestNextLetterNumber(PDO $pdo, string $templateFormat, string $letterDate): string
    {
        $ts = strtotime($letterDate) ?: time();
        $monthRoman = Terbilang::romanMonth((int) date('n', $ts));
        $year = date('Y', $ts);

        $count = (int) $pdo->query('SELECT COUNT(*) FROM generated_letters')->fetchColumn() + 1;
        $seq = str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        return strtr($templateFormat, [
            '{seq}' => $seq,
            '{roman_month}' => $monthRoman,
            '{year}' => $year,
        ]);
    }

    /**
     * Mengompilasi surat kolektif + seluruh dokumen mahasiswa terpilih menjadi:
     * 1) Satu PDF gabungan siap cetak
     * 2) Satu arsip ZIP berisi PDF per mahasiswa
     */
    public static function compileBatchPackage(
        PDO $pdo,
        array $applicationIds,
        string $letterNumber,
        string $letterDate,
        int $supportUserId
    ): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $applicationIds), fn ($v) => $v > 0)));
        if (empty($ids)) {
            throw new RuntimeException('Pilih minimal satu pengajuan yang telah disetujui.');
        }

        $letterNumber = trim($letterNumber);
        if ($letterNumber === '') {
            throw new RuntimeException('Nomor surat resmi wajib diisi.');
        }

        $dupCheck = $pdo->prepare('SELECT COUNT(*) FROM generated_letters WHERE letter_number = ?');
        $dupCheck->execute([$letterNumber]);
        if ((int) $dupCheck->fetchColumn() > 0) {
            throw new RuntimeException("Nomor surat '{$letterNumber}' sudah pernah digunakan. Gunakan nomor surat yang unik.");
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT a.*, u.full_name AS student_name, u.nim AS student_nim,
                    v.vehicle_type, v.license_plate,
                    pay.proof_file, pay.proof_mime
             FROM applications a
             JOIN users u ON u.id = a.student_id
             JOIN vehicles v ON v.id = a.vehicle_id
             LEFT JOIN payments pay ON pay.application_id = a.id
             WHERE a.id IN ({$placeholders})
             ORDER BY u.full_name ASC, a.id ASC"
        );
        $stmt->execute($ids);
        $applications = $stmt->fetchAll();

        if (count($applications) !== count($ids)) {
            throw new RuntimeException('Sebagian pengajuan tidak ditemukan.');
        }

        $firstType = $applications[0]['application_type'];
        $firstPeriodId = (int) $applications[0]['parking_period_id'];

        foreach ($applications as $app) {
            if ($app['status'] !== 'APPROVED') {
                throw new RuntimeException("Pengajuan {$app['registration_number']} ({$app['student_name']}) belum berstatus Disetujui.");
            }
            if ($app['application_type'] !== $firstType || (int) $app['parking_period_id'] !== $firstPeriodId) {
                throw new RuntimeException('Semua pengajuan dalam satu batch harus memiliki Jenis Pengajuan dan Periode Parkir yang sama.');
            }
        }

        $period = Setting::findPeriod($pdo, $firstPeriodId);
        $template = Setting::findTemplateByType($pdo, $firstType);
        if (!$period || !$template) {
            throw new RuntimeException('Periode parkir atau template surat resmi tidak ditemukan.');
        }

        $settings = Setting::allSettings($pdo);
        $reqKey = $firstType === 'renewal' ? 'renewal_required_docs' : 'new_required_docs';
        $reqRaw = $settings[$reqKey] ?? ($firstType === 'new_membership' ? 'ktp,stnk' : 'none');
        $requiredDocTypes = array_values(array_filter(array_map('trim', explode(',', $reqRaw)), fn ($d) => $d !== '' && $d !== 'none'));

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'binus_parkir_' . bin2hex(random_bytes(6));
        if (!mkdir($tempDir, 0750, true) && !is_dir($tempDir)) {
            throw new RuntimeException('Gagal membuat direktori kerja sementara.');
        }

        try {
            // 1. Render Surat Resmi Kolektif
            $letterHtml = self::renderTemplate(
                dirname(__DIR__, 2) . '/resources/templates/letters/collective_letter.php',
                [
                    'template' => $template,
                    'applications' => $applications,
                    'period' => $period,
                    'letterNumber' => $letterNumber,
                    'letterDate' => $letterDate,
                ]
            );
            $safeLetterName = 'surat_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $letterNumber) . '.pdf';
            $letterPdfPath = FileUpload::absolutePath('generated-letters', $safeLetterName);
            self::renderHtmlToPdf($letterHtml, $letterPdfPath);

            // 2. Kumpulkan dokumen per mahasiswa secara deterministik dan terverifikasi kepemilikannya
            $combinedList = [$letterPdfPath];
            $individualPdfFiles = [];

            foreach ($applications as $app) {
                $appId = (int) $app['id'];
                $studentPdfs = [];

                // 2a. Formulir Pengajuan Individual (ringkas, karena lampiran JPG/PDF akan digabungkan utuh di bawah)
                $formPath = self::generateIndividualApplicationPdf($pdo, $appId, false);
                $studentPdfs[] = $formPath;

                // 2b. Bukti Pembayaran (wajib)
                if (empty($app['proof_file']) || empty($app['proof_mime'])) {
                    throw new RuntimeException("Bukti pembayaran untuk {$app['student_name']} ({$app['registration_number']}) tidak ditemukan.");
                }
                $proofSource = FileUpload::absolutePath('payment-proofs', $app['proof_file']);
                $studentPdfs[] = self::attachmentAsPdf($proofSource, $app['proof_mime'], $tempDir, "proof_{$appId}");

                // 2c. Dokumen Pendukung sesuai konfigurasi jenis pengajuan
                $docs = Application::documents($pdo, $appId);
                $docsByType = [];
                foreach ($docs as $doc) {
                    $docsByType[$doc['document_type']] = $doc;
                }

                foreach ($requiredDocTypes as $reqType) {
                    if (!isset($docsByType[$reqType])) {
                        throw new RuntimeException(
                            "Dokumen wajib " . strtoupper($reqType) . " milik {$app['student_name']} ({$app['registration_number']}) tidak ditemukan."
                        );
                    }
                    $doc = $docsByType[$reqType];
                    $docSource = FileUpload::absolutePath('student-documents', $doc['stored_filename']);
                    $studentPdfs[] = self::attachmentAsPdf($docSource, $doc['mime_type'], $tempDir, "doc_{$appId}_{$reqType}");
                }

                foreach ($studentPdfs as $sp) {
                    $combinedList[] = $sp;
                }

                // Buat PDF individual per mahasiswa untuk paket ZIP
                $safeStudentName = preg_replace('/[^A-Za-z0-9_-]/', '_', $app['student_nim'] . '_' . $app['student_name']);
                $indivOut = $tempDir . DIRECTORY_SEPARATOR . $safeStudentName . '.pdf';
                self::mergePdfs($studentPdfs, $indivOut);
                $individualPdfFiles[$safeStudentName . '.pdf'] = $indivOut;
            }

            // 3. Gabungkan semua menjadi satu PDF Batch
            $batchNumber = 'BATCH-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $periodSlug = preg_replace('/[^A-Za-z0-9_-]/', '_', $period['name']);
            $typeSlug = $firstType === 'renewal' ? 'Perpanjangan' : 'Parkir_Baru';
            $combinedFilename = "{$typeSlug}_{$periodSlug}_{$batchNumber}.pdf";
            $combinedOutPath = FileUpload::absolutePath('print-batches', $combinedFilename);
            self::mergePdfs($combinedList, $combinedOutPath);

            // 4. Buat ZIP jika ZipArchive tersedia
            $zipFilename = null;
            if (class_exists(ZipArchive::class)) {
                $zipFilename = "{$typeSlug}_{$periodSlug}_{$batchNumber}.zip";
                $zipOutPath = FileUpload::absolutePath('print-batches', $zipFilename);
                $zip = new ZipArchive();
                if ($zip->open($zipOutPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Gagal membuat paket arsip ZIP.');
                }
                foreach ($individualPdfFiles as $entryName => $localPath) {
                    $zip->addFile($localPath, $entryName);
                }
                $zip->close();
            }

            // 5. Simpan record ke database dalam transaksi
            $pdo->beginTransaction();

            $lStmt = $pdo->prepare(
                "INSERT INTO generated_letters (letter_number, application_type, parking_period_id, letter_date, generated_by, file_path, generation_status)
                 VALUES (?, ?, ?, ?, ?, ?, 'generated')"
            );
            $lStmt->execute([$letterNumber, $firstType, $firstPeriodId, $letterDate, $supportUserId, $safeLetterName]);
            $letterId = (int) $pdo->lastInsertId();

            $bStmt = $pdo->prepare(
                "INSERT INTO print_batches (batch_number, generated_letter_id, application_type, parking_period_id, combined_pdf_path, zip_path, total_students, generated_by, print_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'NOT_PRINTED')"
            );
            $bStmt->execute([
                $batchNumber,
                $letterId,
                $firstType,
                $firstPeriodId,
                $combinedFilename,
                $zipFilename,
                count($applications),
                $supportUserId,
            ]);
            $batchId = (int) $pdo->lastInsertId();

            $biStmt = $pdo->prepare('INSERT INTO print_batch_items (print_batch_id, application_id) VALUES (?, ?)');
            foreach ($applications as $app) {
                $biStmt->execute([$batchId, (int) $app['id']]);
            }

            $pdo->commit();

            return [
                'batch_id' => $batchId,
                'batch_number' => $batchNumber,
                'letter_number' => $letterNumber,
                'combined_pdf' => $combinedFilename,
                'zip_file' => $zipFilename,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            // Bersihkan file sementara
            if (is_dir($tempDir)) {
                foreach (glob($tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $tmpFile) {
                    @unlink($tmpFile);
                }
                @rmdir($tempDir);
            }
        }
    }
}
