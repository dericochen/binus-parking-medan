<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use App\Services\DocumentService;
use Throwable;

final class SupportController
{
    public function dashboard(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $stats = Application::supportDashboardStats($pdo);
        $recentApps = $pdo->query(
            'SELECT a.id, a.registration_number, a.application_type, a.status, a.submitted_at,
                    u.full_name AS student_name, u.nim AS student_nim,
                    v.license_plate, p.name AS period_name
             FROM applications a
             JOIN users u ON u.id = a.student_id
             JOIN vehicles v ON v.id = a.vehicle_id
             JOIN parking_periods p ON p.id = a.parking_period_id
             ORDER BY a.submitted_at DESC LIMIT 8'
        )->fetchAll();

        $recentLogs = $pdo->query(
            'SELECT l.*, u.full_name AS actor_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             ORDER BY l.created_at DESC LIMIT 10'
        )->fetchAll();

        Response::view('binus-support/dashboard', [
            'pageTitle' => 'Dashboard BINUS Support',
            'stats' => $stats,
            'recentApps' => $recentApps,
            'recentLogs' => $recentLogs,
        ], 'app');
    }

    public function students(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();
        $search = Validator::cleanString($_GET['q'] ?? '', 100);
        $students = User::allStudents($pdo, $search);

        Response::view('binus-support/students', [
            'pageTitle' => 'Data Mahasiswa',
            'students' => $students,
            'search' => $search,
        ], 'app');
    }

    public function toggleStudentVerification(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();

        $student = User::findById($pdo, $id);
        if (!$student || $student['role'] !== 'student') {
            Response::flash('error', 'Akun mahasiswa tidak ditemukan.');
            Response::redirect('support/students');
        }

        $next = $student['verification_status'] === 'verified' ? 'unverified' : 'verified';
        User::setVerificationStatus($pdo, $id, $next);
        AuditLog::record($pdo, Auth::id(), 'VERIFY_STUDENT', 'user', $id, "Status verifikasi diubah menjadi {$next}.");

        Response::flash('success', "Status verifikasi {$student['full_name']} diubah menjadi {$next}.");
        Response::redirect('support/students');
    }

    public function applications(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $filters = [
            'application_type' => Validator::cleanString($_GET['type'] ?? '', 30),
            'parking_period_id' => (int) ($_GET['period'] ?? 0),
            'status' => Validator::cleanString($_GET['status'] ?? '', 30),
            'submitted_date' => Validator::cleanString($_GET['date'] ?? '', 20),
            'search' => Validator::cleanString($_GET['q'] ?? '', 100),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = Application::filterForSupport($pdo, $filters, $page, 15);
        $periods = Setting::allPeriods($pdo);

        Response::view('binus-support/applications', [
            'pageTitle' => 'Daftar Pengajuan Parkir',
            'result' => $result,
            'filters' => $filters,
            'periods' => $periods,
        ], 'app');
    }

    public function applicationDetail(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app) {
            http_response_code(404);
            Response::view('errors/404', ['pageTitle' => 'Tidak Ditemukan'], 'app');
            return;
        }

        if ($app['status'] === 'SUBMITTED') {
            $pdo->prepare("UPDATE applications SET status = 'UNDER_REVIEW' WHERE id = ? AND status = 'SUBMITTED'")
                ->execute([$id]);
            $pdo->prepare("INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'UNDER_REVIEW', 'Pengajuan dibuka untuk peninjauan.')")
                ->execute([$id, Auth::id()]);
            $app = Application::findByIdWithRelations($pdo, $id);
        }

        $documents = Application::documents($pdo, $id);
        $logs = Application::logs($pdo, $id);

        Response::view('binus-support/application-detail', [
            'pageTitle' => 'Tinjau Pengajuan ' . $app['registration_number'],
            'app' => $app,
            'documents' => $documents,
            'logs' => $logs,
        ], 'app');
    }

    public function verifyPayment(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app) {
            Response::flash('error', 'Pengajuan tidak ditemukan.');
            Response::redirect('support/applications');
        }

        $decision = ($_POST['payment_decision'] ?? '') === 'rejected' ? 'rejected' : 'verified';
        $pdo->prepare('UPDATE payments SET verification_status = ?, verified_by = ?, verified_at = NOW() WHERE application_id = ?')
            ->execute([$decision, Auth::id(), $id]);

        AuditLog::record($pdo, Auth::id(), 'VERIFY_PAYMENT', 'application', $id, "Pembayaran ditandai {$decision}.");
        Response::flash('success', 'Status verifikasi pembayaran diperbarui.');
        Response::redirect('support/applications/' . $id);
    }

    public function approveApplication(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $supportId = (int) Auth::id();
        $notes = Validator::cleanString($_POST['notes'] ?? '', 500);

        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app) {
            Response::flash('error', 'Pengajuan tidak ditemukan.');
            Response::redirect('support/applications');
        }

        if ($app['status'] === 'APPROVED') {
            Response::flash('info', 'Pengajuan ini sudah berstatus Disetujui.');
            Response::redirect('support/applications/' . $id);
        }

        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "UPDATE applications SET status = 'APPROVED', approved_by = ?, approved_at = NOW(), doc_gen_status = 'pending' WHERE id = ?"
            )->execute([$supportId, $id]);

            if (($app['payment_status'] ?? 'pending') === 'pending') {
                $pdo->prepare(
                    "UPDATE payments SET verification_status = 'verified', verified_by = ?, verified_at = NOW() WHERE application_id = ?"
                )->execute([$supportId, $id]);
            }

            $pdo->prepare(
                "INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'APPROVED', ?)"
            )->execute([$id, $supportId, $notes !== '' ? $notes : 'Pengajuan disetujui secara individual.']);

            AuditLog::notify(
                $pdo,
                (int) $app['student_id'],
                'Pengajuan Parkir Disetujui',
                "Pengajuan {$app['registration_number']} ({$app['period_name']}) telah disetujui oleh BINUS Support."
            );
            AuditLog::record($pdo, $supportId, 'APPROVE_APPLICATION', 'application', $id, "Menyetujui pengajuan {$app['registration_number']}.");

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::flash('error', 'Gagal menyetujui pengajuan.');
            Response::redirect('support/applications/' . $id);
        }

        // Pembuatan PDF individual berjalan terpisah agar kegagalan PDF tidak membatalkan persetujuan
        try {
            DocumentService::generateIndividualApplicationPdf($pdo, $id);
            Response::flash('success', 'Pengajuan disetujui dan formulir PDF berhasil disiapkan untuk Print Center.');
        } catch (Throwable $e) {
            Response::flash('warning', 'Pengajuan berhasil disetujui, namun pembuatan PDF gagal: ' . $e->getMessage() . ' (Gunakan tombol Buat Ulang PDF).');
        }

        Response::redirect('support/applications/' . $id);
    }

    public function rejectApplication(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $reason = Validator::cleanString($_POST['notes'] ?? '', 1000);
        if ($reason === '') {
            Response::flash('error', 'Alasan penolakan wajib diisi.');
            Response::redirect('support/applications/' . $id);
        }

        $pdo = Database::connection();
        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app) {
            Response::flash('error', 'Pengajuan tidak ditemukan.');
            Response::redirect('support/applications');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE applications SET status = 'REJECTED' WHERE id = ?")->execute([$id]);
            $pdo->prepare(
                "INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'REJECTED', ?)"
            )->execute([$id, Auth::id(), $reason]);

            AuditLog::notify(
                $pdo,
                (int) $app['student_id'],
                'Pengajuan Parkir Ditolak',
                "Pengajuan {$app['registration_number']} ditolak: {$reason}"
            );
            AuditLog::record($pdo, Auth::id(), 'REJECT_APPLICATION', 'application', $id, $reason);
            $pdo->commit();

            Response::flash('success', 'Pengajuan telah ditolak.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::flash('error', 'Gagal menolak pengajuan.');
        }

        Response::redirect('support/applications/' . $id);
    }

    public function requestRevision(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();

        $reason = Validator::cleanString($_POST['notes'] ?? '', 1000);
        if ($reason === '') {
            Response::flash('error', 'Penjelasan revisi wajib diisi.');
            Response::redirect('support/applications/' . $id);
        }

        $pdo = Database::connection();
        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app) {
            Response::flash('error', 'Pengajuan tidak ditemukan.');
            Response::redirect('support/applications');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE applications SET status = 'REVISION_REQUIRED' WHERE id = ?")->execute([$id]);
            $pdo->prepare(
                "INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'REVISION_REQUIRED', ?)"
            )->execute([$id, Auth::id(), $reason]);

            AuditLog::notify(
                $pdo,
                (int) $app['student_id'],
                'Revisi Diperlukan',
                "Pengajuan {$app['registration_number']} memerlukan revisi: {$reason}"
            );
            AuditLog::record($pdo, Auth::id(), 'REQUEST_REVISION', 'application', $id, $reason);
            $pdo->commit();

            Response::flash('success', 'Permintaan revisi dikirim ke mahasiswa.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::flash('error', 'Gagal mengirim permintaan revisi.');
        }

        Response::redirect('support/applications/' . $id);
    }

    public function retryDocumentGeneration(int $id): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();

        try {
            DocumentService::generateIndividualApplicationPdf($pdo, $id);
            AuditLog::record($pdo, Auth::id(), 'RETRY_DOC_GEN', 'application', $id, 'PDF formulir berhasil dibuat ulang.');
            Response::flash('success', 'PDF formulir mahasiswa berhasil dibuat ulang.');
        } catch (Throwable $e) {
            Response::flash('error', $e->getMessage());
        }

        Response::redirect('support/applications/' . $id);
    }

    public function settings(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        Response::view('binus-support/settings', [
            'pageTitle' => 'Pengaturan Sistem & Template',
            'settings' => Setting::allSettings($pdo),
            'periods' => Setting::allPeriods($pdo),
            'templates' => Setting::allTemplates($pdo),
        ], 'app');
    }

    public function saveSettings(): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();

        $instructions = Validator::cleanString($_POST['payment_instructions'] ?? '', 2000);
        $methods = Validator::cleanString($_POST['payment_methods'] ?? '', 255);
        $newDocs = $_POST['new_required_docs'] ?? [];
        $renDocs = $_POST['renewal_required_docs'] ?? [];

        $newDocStr = is_array($newDocs) && count($newDocs) > 0
            ? implode(',', array_intersect($newDocs, ['ktp', 'stnk']))
            : 'none';
        $renDocStr = is_array($renDocs) && count($renDocs) > 0
            ? implode(',', array_intersect($renDocs, ['ktp', 'stnk']))
            : 'none';

        Setting::set($pdo, 'payment_instructions', $instructions);
        Setting::set($pdo, 'payment_methods', $methods ?: 'Transfer Bank');
        Setting::set($pdo, 'new_required_docs', $newDocStr);
        Setting::set($pdo, 'renewal_required_docs', $renDocStr);

        AuditLog::record($pdo, Auth::id(), 'UPDATE_SETTINGS', 'system_settings', null, 'Memperbarui konfigurasi pembayaran dan syarat dokumen.');
        Response::flash('success', 'Pengaturan aplikasi dan dokumen berhasil disimpan.');
        Response::redirect('support/settings');
    }

    public function savePeriod(): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();

        $name = Validator::cleanString($_POST['name'] ?? '', 100);
        $startDate = Validator::cleanString($_POST['start_date'] ?? '', 20);
        $endDate = Validator::cleanString($_POST['end_date'] ?? '', 20);
        $payAmount = (float) ($_POST['payment_amount'] ?? 0);
        $renAmount = (float) ($_POST['renewal_amount'] ?? 0);
        $open = isset($_POST['application_open']) ? 1 : 0;

        if ($name === '' || !Validator::validDate($startDate) || !Validator::validDate($endDate)) {
            Response::flash('error', 'Nama periode dan tanggal mulai/selesai wajib valid.');
            Response::redirect('support/settings');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO parking_periods (name, start_date, end_date, payment_amount, renewal_amount, application_open)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), end_date = VALUES(end_date),
               payment_amount = VALUES(payment_amount), renewal_amount = VALUES(renewal_amount), application_open = VALUES(application_open)'
        );
        $stmt->execute([$name, $startDate, $endDate, $payAmount, $renAmount, $open]);

        AuditLog::record($pdo, Auth::id(), 'SAVE_PERIOD', 'parking_period', null, "Menyimpan periode parkir {$name}.");
        Response::flash('success', "Periode parkir '{$name}' berhasil disimpan.");
        Response::redirect('support/settings');
    }

    public function saveTemplate(): void
    {
        AuthMiddleware::requireRole('binus_support');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();

        $type = ($_POST['template_type'] ?? '') === 'renewal' ? 'renewal' : 'new_membership';
        $stmt = $pdo->prepare(
            'UPDATE letter_templates
             SET template_name = ?, letter_subject = ?, recipient_name = ?, recipient_address = ?,
                 opening_text = ?, attachments_text = ?, closing_text = ?,
                 signatory_name = ?, signatory_title = ?, number_format = ?
             WHERE template_type = ?'
        );
        $stmt->execute([
            Validator::cleanString($_POST['template_name'] ?? '', 150),
            Validator::cleanString($_POST['letter_subject'] ?? '', 255),
            Validator::cleanString($_POST['recipient_name'] ?? '', 150),
            Validator::cleanString($_POST['recipient_address'] ?? '', 150),
            trim((string) ($_POST['opening_text'] ?? '')),
            trim((string) ($_POST['attachments_text'] ?? '')),
            trim((string) ($_POST['closing_text'] ?? '')),
            Validator::cleanString($_POST['signatory_name'] ?? '', 150),
            Validator::cleanString($_POST['signatory_title'] ?? '', 150),
            Validator::cleanString($_POST['number_format'] ?? '', 100),
            $type,
        ]);

        AuditLog::record($pdo, Auth::id(), 'UPDATE_TEMPLATE', 'letter_template', null, "Memperbarui template surat {$type}.");
        Response::flash('success', 'Template surat resmi berhasil diperbarui.');
        Response::redirect('support/settings');
    }

    public function auditLogs(): void
    {
        AuthMiddleware::requireRole('binus_support');
        $pdo = Database::connection();

        $logs = $pdo->query(
            'SELECT l.*, u.full_name AS actor_name, u.nim AS actor_nim, u.role AS actor_role
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             ORDER BY l.created_at DESC
             LIMIT 100'
        )->fetchAll();

        Response::view('binus-support/audit-logs', [
            'pageTitle' => 'Log Aktivitas & Audit',
            'logs' => $logs,
        ], 'app');
    }
}
