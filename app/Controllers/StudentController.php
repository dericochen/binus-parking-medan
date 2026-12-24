<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\FileUpload;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use RuntimeException;
use Throwable;

final class StudentController
{
    public function dashboard(): void
    {
        AuthMiddleware::requireRole('student');
        $pdo = Database::connection();
        $uid = (int) Auth::id();

        $user = User::findById($pdo, $uid);
        $applications = Application::forStudent($pdo, $uid);
        $activeApp = $applications[0] ?? null;
        $canRenew = Application::hasApprovedMembership($pdo, $uid);

        $notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
        $notifStmt->execute([$uid]);
        $notifications = $notifStmt->fetchAll();

        $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $unreadStmt->execute([$uid]);
        $unreadCount = (int) $unreadStmt->fetchColumn();

        Response::view('student/dashboard', [
            'pageTitle' => 'Dashboard Mahasiswa',
            'user' => $user,
            'applications' => $applications,
            'activeApp' => $activeApp,
            'canRenew' => $canRenew,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ], 'app');
    }

    public function profile(): void
    {
        AuthMiddleware::requireRole('student');
        $pdo = Database::connection();
        $user = User::findById($pdo, (int) Auth::id());

        Response::view('student/profile', [
            'pageTitle' => 'Profil Mahasiswa',
            'user' => $user,
        ], 'app');
    }

    public function updateProfile(): void
    {
        AuthMiddleware::requireRole('student');
        AuthMiddleware::requireCsrf();

        $uid = (int) Auth::id();
        $fullName = Validator::cleanString($_POST['full_name'] ?? '', 150);
        $phone = Validator::cleanString($_POST['phone'] ?? '', 30);
        $email = Validator::cleanString($_POST['email'] ?? '', 150);

        if ($fullName === '') {
            Response::flash('error', 'Nama lengkap tidak boleh kosong.');
            Response::redirect('student/profile');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::flash('error', 'Format email tidak valid.');
            Response::redirect('student/profile');
        }

        $pdo = Database::connection();
        User::updateProfile($pdo, $uid, $fullName, $phone ?: null, $email ?: null);
        $_SESSION['auth_user']['full_name'] = $fullName;
        AuditLog::record($pdo, $uid, 'UPDATE_PROFILE', 'user', $uid, 'Memperbarui profil mahasiswa.');

        Response::flash('success', 'Profil berhasil diperbarui.');
        Response::redirect('student/profile');
    }

    public function showApply(string $type): void
    {
        AuthMiddleware::requireRole('student');
        $appType = $type === 'renewal' ? 'renewal' : 'new_membership';

        $pdo = Database::connection();
        $uid = (int) Auth::id();
        if ($appType === 'renewal' && !Application::hasApprovedMembership($pdo, $uid)) {
            Response::flash('warning', 'Anda harus melakukan Pendaftaran Baru dan disetujui terlebih dahulu sebelum dapat mengajukan perpanjangan.');
            Response::redirect('student/apply/new');
        }
        $user = User::findById($pdo, $uid);
        $periods = Setting::allPeriods($pdo, true);
        $settings = Setting::allSettings($pdo);
        $lastVehicle = $appType === 'renewal' ? Application::latestVehicleForStudent($pdo, $uid) : null;

        $reqKey = $appType === 'renewal' ? 'renewal_required_docs' : 'new_required_docs';
        $reqRaw = $settings[$reqKey] ?? ($appType === 'new_membership' ? 'ktp,stnk' : 'none');
        $requiredDocs = array_values(array_filter(array_map('trim', explode(',', $reqRaw)), fn ($d) => $d !== '' && $d !== 'none'));

        Response::view('student/apply', [
            'pageTitle' => $appType === 'renewal' ? 'Perpanjangan Parkir' : 'Pendaftaran Parkir Baru',
            'appType' => $appType,
            'user' => $user,
            'periods' => $periods,
            'settings' => $settings,
            'lastVehicle' => $lastVehicle,
            'requiredDocs' => $requiredDocs,
        ], 'app');
    }

    public function submitApply(): void
    {
        AuthMiddleware::requireRole('student');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $uid = (int) Auth::id();

        $appType = ($_POST['application_type'] ?? '') === 'renewal' ? 'renewal' : 'new_membership';
        if ($appType === 'renewal' && !Application::hasApprovedMembership($pdo, $uid)) {
            Response::flash('error', 'Perpanjangan tidak dapat dilakukan sebelum Pendaftaran Baru Anda disetujui.');
            Response::redirect('student/apply/new');
        }
        $periodId = (int) ($_POST['parking_period_id'] ?? 0);
        $phone = Validator::cleanString($_POST['phone'] ?? '', 30);
        $vehicleType = ($_POST['vehicle_type'] ?? '') === 'Mobil' ? 'Mobil' : (($_POST['vehicle_type'] ?? '') === 'Motor' ? 'Motor' : '');
        $brand = Validator::cleanString($_POST['brand'] ?? '', 80);
        $model = Validator::cleanString($_POST['model'] ?? '', 80);
        $color = Validator::cleanString($_POST['color'] ?? '', 50);
        $plate = Validator::normalizePlate($_POST['license_plate'] ?? '');
        $paymentDate = Validator::cleanString($_POST['payment_date'] ?? '', 20);
        $paymentMethod = Validator::cleanString($_POST['payment_method'] ?? '', 80);
        $paymentRef = Validator::cleanString($_POST['payment_reference'] ?? '', 120);

        $period = Setting::findPeriod($pdo, $periodId);
        if (!$period || (int) $period['application_open'] !== 1) {
            Response::flash('error', 'Periode parkir tidak valid atau sudah ditutup.');
            Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
        }

        if ($vehicleType === '' || $brand === '' || $model === '' || $color === '' || $plate === '') {
            Response::flash('error', 'Seluruh informasi kendaraan wajib diisi.');
            Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
        }

        if (!Validator::validDate($paymentDate) || $paymentMethod === '') {
            Response::flash('error', 'Tanggal dan metode pembayaran wajib diisi dengan benar.');
            Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
        }

        if (Application::hasDuplicateActiveApplication($pdo, $uid, $periodId, $appType)) {
            Response::flash('error', 'Anda sudah memiliki pengajuan aktif untuk periode dan jenis yang sama.');
            Response::redirect('student/dashboard');
        }

        $settings = Setting::allSettings($pdo);
        $reqKey = $appType === 'renewal' ? 'renewal_required_docs' : 'new_required_docs';
        $reqRaw = $settings[$reqKey] ?? ($appType === 'new_membership' ? 'ktp,stnk' : 'none');
        $requiredDocs = array_values(array_filter(array_map('trim', explode(',', $reqRaw)), fn ($d) => $d !== '' && $d !== 'none'));

        if (empty($_FILES['payment_proof']) || ($_FILES['payment_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::flash('error', 'Bukti pembayaran wajib diunggah.');
            Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
        }

        foreach ($requiredDocs as $docType) {
            $field = 'doc_' . $docType;
            if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Response::flash('error', 'Dokumen pendukung (' . strtoupper($docType) . ') wajib diunggah.');
                Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
            }
        }

        $amount = $appType === 'renewal' ? (float) $period['renewal_amount'] : (float) $period['payment_amount'];

        try {
            $proofMeta = FileUpload::store($_FILES['payment_proof'], 'payment-proofs');
            $docMetas = [];
            foreach (['ktp', 'stnk'] as $docType) {
                $field = 'doc_' . $docType;
                if (!empty($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $docMetas[$docType] = FileUpload::store($_FILES[$field], 'student-documents');
                }
            }
        } catch (RuntimeException $e) {
            Response::flash('error', $e->getMessage());
            Response::redirect('student/apply/' . ($appType === 'renewal' ? 'renewal' : 'new'));
        }

        try {
            $pdo->beginTransaction();

            if ($phone !== '') {
                $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, $uid]);
            }

            $vStmt = $pdo->prepare(
                'INSERT INTO vehicles (student_id, vehicle_type, brand, model, color, license_plate) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $vStmt->execute([$uid, $vehicleType, $brand, $model, $color, $plate]);
            $vehicleId = (int) $pdo->lastInsertId();

            $regNo = Application::generateRegNumber($pdo);
            $aStmt = $pdo->prepare(
                "INSERT INTO applications (registration_number, student_id, vehicle_id, application_type, parking_period_id, status)
                 VALUES (?, ?, ?, ?, ?, 'SUBMITTED')"
            );
            $aStmt->execute([$regNo, $uid, $vehicleId, $appType, $periodId]);
            $appId = (int) $pdo->lastInsertId();

            $pStmt = $pdo->prepare(
                "INSERT INTO payments (application_id, amount, payment_date, payment_method, payment_reference, proof_file, proof_mime, proof_size, verification_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );
            $pStmt->execute([
                $appId,
                $amount,
                $paymentDate,
                $paymentMethod,
                $paymentRef ?: null,
                $proofMeta['stored_filename'],
                $proofMeta['mime_type'],
                $proofMeta['file_size'],
            ]);

            $dStmt = $pdo->prepare(
                'INSERT INTO application_documents (application_id, document_type, original_filename, stored_filename, mime_type, file_size)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($docMetas as $docType => $meta) {
                $dStmt->execute([
                    $appId,
                    $docType,
                    $meta['original_filename'],
                    $meta['stored_filename'],
                    $meta['mime_type'],
                    $meta['file_size'],
                ]);
            }

            $pdo->prepare(
                "INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'SUBMITTED', 'Pengajuan dikirim oleh mahasiswa.')"
            )->execute([$appId, $uid]);

            AuditLog::record($pdo, $uid, 'SUBMIT_APPLICATION', 'application', $appId, "Pengajuan {$regNo} ({$appType}) berhasil dibuat.");
            $pdo->commit();

            Response::flash('success', "Pengajuan {$regNo} berhasil dikirim dan menunggu peninjauan BINUS Support.");
            Response::redirect('student/applications/' . $appId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::flash('error', 'Terjadi kesalahan saat menyimpan pengajuan.');
            Response::redirect('student/dashboard');
        }
    }

    public function showApplication(int $id): void
    {
        AuthMiddleware::requireRole('student');
        $pdo = Database::connection();
        $uid = (int) Auth::id();

        $app = Application::findByIdWithRelations($pdo, $id);
        if (!$app || (int) $app['student_id'] !== $uid) {
            http_response_code(403);
            Response::view('errors/403', ['pageTitle' => 'Akses Ditolak'], 'app');
            return;
        }

        $documents = Application::documents($pdo, $id);
        $logs = Application::logs($pdo, $id);

        Response::view('student/application-detail', [
            'pageTitle' => 'Detail Pengajuan ' . $app['registration_number'],
            'app' => $app,
            'documents' => $documents,
            'logs' => $logs,
        ], 'app');
    }

    public function resubmitRevision(int $id): void
    {
        AuthMiddleware::requireRole('student');
        AuthMiddleware::requireCsrf();

        $pdo = Database::connection();
        $uid = (int) Auth::id();
        $app = Application::findByIdWithRelations($pdo, $id);

        if (!$app || (int) $app['student_id'] !== $uid) {
            http_response_code(403);
            Response::view('errors/403', ['pageTitle' => 'Akses Ditolak'], 'app');
            return;
        }

        if ($app['status'] !== 'REVISION_REQUIRED') {
            Response::flash('error', 'Hanya pengajuan berstatus Perlu Revisi yang dapat diperbarui.');
            Response::redirect('student/applications/' . $id);
        }

        $vehicleType = ($_POST['vehicle_type'] ?? '') === 'Mobil' ? 'Mobil' : 'Motor';
        $brand = Validator::cleanString($_POST['brand'] ?? '', 80);
        $model = Validator::cleanString($_POST['model'] ?? '', 80);
        $color = Validator::cleanString($_POST['color'] ?? '', 50);
        $plate = Validator::normalizePlate($_POST['license_plate'] ?? '');
        $paymentRef = Validator::cleanString($_POST['payment_reference'] ?? '', 120);
        $note = Validator::cleanString($_POST['revision_note'] ?? '', 500);

        if ($brand === '' || $model === '' || $color === '' || $plate === '') {
            Response::flash('error', 'Data kendaraan wajib dilengkapi.');
            Response::redirect('student/applications/' . $id);
        }

        try {
            $newProof = null;
            if (!empty($_FILES['payment_proof']) && ($_FILES['payment_proof']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $newProof = FileUpload::store($_FILES['payment_proof'], 'payment-proofs');
            }

            $newDocs = [];
            foreach (['ktp', 'stnk'] as $docType) {
                $field = 'doc_' . $docType;
                if (!empty($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $newDocs[$docType] = FileUpload::store($_FILES[$field], 'student-documents');
                }
            }

            $pdo->beginTransaction();

            $pdo->prepare(
                'UPDATE vehicles SET vehicle_type = ?, brand = ?, model = ?, color = ?, license_plate = ? WHERE id = ?'
            )->execute([$vehicleType, $brand, $model, $color, $plate, (int) $app['vehicle_id']]);

            if ($newProof !== null) {
                $pdo->prepare(
                    "UPDATE payments SET proof_file = ?, proof_mime = ?, proof_size = ?, payment_reference = ?, verification_status = 'pending' WHERE application_id = ?"
                )->execute([
                    $newProof['stored_filename'],
                    $newProof['mime_type'],
                    $newProof['file_size'],
                    $paymentRef ?: $app['payment_reference'],
                    $id,
                ]);
            } elseif ($paymentRef !== '') {
                $pdo->prepare('UPDATE payments SET payment_reference = ? WHERE application_id = ?')
                    ->execute([$paymentRef, $id]);
            }

            foreach ($newDocs as $docType => $meta) {
                $pdo->prepare('DELETE FROM application_documents WHERE application_id = ? AND document_type = ?')
                    ->execute([$id, $docType]);
                $pdo->prepare(
                    'INSERT INTO application_documents (application_id, document_type, original_filename, stored_filename, mime_type, file_size)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $id,
                    $docType,
                    $meta['original_filename'],
                    $meta['stored_filename'],
                    $meta['mime_type'],
                    $meta['file_size'],
                ]);
            }

            $pdo->prepare("UPDATE applications SET status = 'SUBMITTED' WHERE id = ?")->execute([$id]);
            $pdo->prepare(
                "INSERT INTO approval_logs (application_id, support_user_id, action, notes) VALUES (?, ?, 'RESUBMITTED', ?)"
            )->execute([$id, $uid, $note !== '' ? $note : 'Mahasiswa mengirim ulang revisi pengajuan.']);

            AuditLog::record($pdo, $uid, 'RESUBMIT_APPLICATION', 'application', $id, 'Mengirim ulang revisi pengajuan.');
            $pdo->commit();

            Response::flash('success', 'Revisi berhasil dikirim dan menunggu peninjauan ulang.');
            Response::redirect('student/applications/' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Response::flash('error', $e->getMessage() ?: 'Gagal mengirim revisi.');
            Response::redirect('student/applications/' . $id);
        }
    }

    public function markNotificationsRead(): void
    {
        AuthMiddleware::requireRole('student');
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([(int) Auth::id()]);
        Response::redirect('student/dashboard');
    }
}
