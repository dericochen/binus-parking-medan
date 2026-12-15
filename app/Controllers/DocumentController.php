<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\FileUpload;
use App\Middleware\AuthMiddleware;
use App\Models\Application;

final class DocumentController
{
    private function streamFile(string $fullPath, string $mime, string $downloadName, bool $inline = true): never
    {
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            http_response_code(404);
            echo 'File tidak ditemukan di penyimpanan.';
            exit;
        }

        $disposition = $inline ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($fullPath));
        header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($fullPath);
        exit;
    }

    public function downloadPaymentProof(int $appId): void
    {
        AuthMiddleware::requireAuth();
        $pdo = Database::connection();
        $app = Application::findByIdWithRelations($pdo, $appId);

        if (!$app || (Auth::isRole('student') && (int) $app['student_id'] !== (int) Auth::id())) {
            http_response_code(403);
            echo 'Akses ditolak.';
            exit;
        }

        if (empty($app['proof_file'])) {
            http_response_code(404);
            echo 'Bukti pembayaran tidak ditemukan.';
            exit;
        }

        $path = FileUpload::absolutePath('payment-proofs', $app['proof_file']);
        $this->streamFile($path, $app['proof_mime'] ?: 'application/octet-stream', 'Bukti_Bayar_' . $app['registration_number'], true);
    }

    public function downloadApplicationDoc(int $docId): void
    {
        AuthMiddleware::requireAuth();
        $pdo = Database::connection();

        $stmt = $pdo->prepare(
            'SELECT d.*, a.student_id, a.registration_number
             FROM application_documents d
             JOIN applications a ON a.id = d.application_id
             WHERE d.id = ? LIMIT 1'
        );
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();

        if (!$doc || (Auth::isRole('student') && (int) $doc['student_id'] !== (int) Auth::id())) {
            http_response_code(403);
            echo 'Akses ditolak.';
            exit;
        }

        $path = FileUpload::absolutePath('student-documents', $doc['stored_filename']);
        $this->streamFile($path, $doc['mime_type'], $doc['original_filename'], true);
    }

    public function downloadIndividualForm(int $appId): void
    {
        AuthMiddleware::requireAuth();
        $pdo = Database::connection();
        $app = Application::findByIdWithRelations($pdo, $appId);

        if (!$app || (Auth::isRole('student') && (int) $app['student_id'] !== (int) Auth::id())) {
            http_response_code(403);
            echo 'Akses ditolak.';
            exit;
        }

        if ($app['status'] !== 'APPROVED' || empty($app['individual_pdf_path'])) {
            http_response_code(404);
            echo 'Formulir PDF belum tersedia.';
            exit;
        }

        $path = FileUpload::absolutePath('generated-letters', $app['individual_pdf_path']);
        $this->streamFile($path, 'application/pdf', 'Formulir_' . $app['registration_number'] . '.pdf', isset($_GET['inline']));
    }

    public function downloadBatchPdf(int $batchId): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM print_batches WHERE id = ? LIMIT 1');
        $stmt->execute([$batchId]);
        $batch = $stmt->fetch();

        if (!$batch || empty($batch['combined_pdf_path'])) {
            http_response_code(404);
            echo 'PDF batch tidak ditemukan.';
            exit;
        }

        $inline = isset($_GET['inline']);
        if (!$inline) {
            $pdo->prepare('UPDATE print_batches SET download_count = download_count + 1 WHERE id = ?')->execute([$batchId]);
            AuditLog::record($pdo, Auth::id(), 'DOWNLOAD_BATCH_PDF', 'print_batch', $batchId, "Mengunduh PDF {$batch['batch_number']}.");
        }

        $path = FileUpload::absolutePath('print-batches', $batch['combined_pdf_path']);
        $this->streamFile($path, 'application/pdf', $batch['combined_pdf_path'], $inline);
    }

    public function downloadBatchZip(int $batchId): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM print_batches WHERE id = ? LIMIT 1');
        $stmt->execute([$batchId]);
        $batch = $stmt->fetch();

        if (!$batch || empty($batch['zip_path'])) {
            http_response_code(404);
            echo 'Paket ZIP tidak tersedia.';
            exit;
        }

        AuditLog::record($pdo, Auth::id(), 'DOWNLOAD_BATCH_ZIP', 'print_batch', $batchId, "Mengunduh ZIP {$batch['batch_number']}.");
        $path = FileUpload::absolutePath('print-batches', $batch['zip_path']);
        $this->streamFile($path, 'application/zip', $batch['zip_path'], false);
    }
}
