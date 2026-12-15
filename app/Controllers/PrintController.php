<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Models\Setting;
use App\Services\DocumentService;
use Throwable;

final class PrintController
{
    public function index(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $filterType = Validator::cleanString($_GET['type'] ?? '', 30);
        $filterPeriod = (int) ($_GET['period'] ?? 0);

        $where = ["a.status = 'APPROVED'"];
        $params = [];
        if ($filterType !== '') {
            $where[] = 'a.application_type = ?';
            $params[] = $filterType;
        }
        if ($filterPeriod > 0) {
            $where[] = 'a.parking_period_id = ?';
            $params[] = $filterPeriod;
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $pdo->prepare(
            "SELECT a.*, u.full_name AS student_name, u.nim AS student_nim,
                    v.vehicle_type, v.license_plate, p.name AS period_name
             FROM applications a
             JOIN users u ON u.id = a.student_id
             JOIN vehicles v ON v.id = a.vehicle_id
             JOIN parking_periods p ON p.id = a.parking_period_id
             WHERE {$whereSql}
             ORDER BY a.parking_period_id DESC, a.application_type ASC, u.full_name ASC"
        );
        $stmt->execute($params);
        $readyApps = $stmt->fetchAll();

        $batches = $pdo->query(
            'SELECT b.*, p.name AS period_name, l.letter_number,
                    gen.full_name AS generated_by_name,
                    prt.full_name AS printed_by_name
             FROM print_batches b
             JOIN parking_periods p ON p.id = b.parking_period_id
             LEFT JOIN generated_letters l ON l.id = b.generated_letter_id
             JOIN users gen ON gen.id = b.generated_by
             LEFT JOIN users prt ON prt.id = b.printed_by
             ORDER BY b.created_at DESC
             LIMIT 50'
        )->fetchAll();

        $templates = Setting::allTemplates($pdo);
        $defaultFormat = $templates[0]['number_format'] ?? '{seq}/{roman_month}/BM-MDN/{year}';
        $suggestedNumber = DocumentService::suggestNextLetterNumber($pdo, $defaultFormat, date('Y-m-d'));

        Response::view('print/index', [
            'pageTitle' => 'Pusat Cetak & Kompilasi Dokumen',
            'readyApps' => $readyApps,
            'batches' => $batches,
            'periods' => Setting::allPeriods($pdo),
            'filterType' => $filterType,
            'filterPeriod' => $filterPeriod,
            'suggestedNumber' => $suggestedNumber,
        ], 'app');
    }

    public function generateBatch(): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $appIds = $_POST['application_ids'] ?? [];
        $letterNumber = Validator::cleanString($_POST['letter_number'] ?? '', 100);
        $letterDate = Validator::cleanString($_POST['letter_date'] ?? date('Y-m-d'), 20);

        if (!is_array($appIds) || empty($appIds)) {
            Response::flash('error', 'Pilih minimal satu pengajuan yang sudah disetujui.');
            Response::redirect('support/print-center');
        }

        if (!Validator::validDate($letterDate)) {
            Response::flash('error', 'Tanggal surat tidak valid.');
            Response::redirect('support/print-center');
        }

        try {
            $result = DocumentService::compileBatchPackage(
                $pdo,
                $appIds,
                $letterNumber,
                $letterDate,
                (int) Auth::id()
            );

            AuditLog::record(
                $pdo,
                Auth::id(),
                'GENERATE_PRINT_BATCH',
                'print_batch',
                $result['batch_id'],
                "Batch {$result['batch_number']} (Surat {$result['letter_number']}) berhasil dibuat."
            );

            Response::flash(
                'success',
                "Paket cetak {$result['batch_number']} berhasil dibuat. Silakan pratinjau/unduh PDF dan konfirmasi setelah dicetak fisik."
            );
        } catch (Throwable $e) {
            Response::flash('error', 'Gagal membuat paket cetak: ' . $e->getMessage());
        }

        Response::redirect('support/print-center');
    }

    public function confirmPrinted(int $batchId): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM print_batches WHERE id = ? LIMIT 1');
        $stmt->execute([$batchId]);
        $batch = $stmt->fetch();

        if (!$batch) {
            Response::flash('error', 'Batch cetak tidak ditemukan.');
            Response::redirect('support/print-center');
        }

        if ($batch['print_status'] === 'PRINTED') {
            $pdo->prepare('UPDATE print_batches SET reprint_count = reprint_count + 1 WHERE id = ?')
                ->execute([$batchId]);
            AuditLog::record($pdo, Auth::id(), 'REPRINT_BATCH', 'print_batch', $batchId, "Cetak ulang batch {$batch['batch_number']}.");
            Response::flash('success', "Cetak ulang untuk {$batch['batch_number']} dicatat.");
        } else {
            $pdo->prepare("UPDATE print_batches SET print_status = 'PRINTED', printed_by = ?, printed_at = NOW() WHERE id = ?")
                ->execute([Auth::id(), $batchId]);
            AuditLog::record($pdo, Auth::id(), 'CONFIRM_PRINTED', 'print_batch', $batchId, "Konfirmasi cetak fisik batch {$batch['batch_number']}.");
            Response::flash('success', "Batch {$batch['batch_number']} dikonfirmasi sudah dicetak fisik.");
        }

        Response::redirect('support/print-center');
    }
}
