<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Application
{
    public static function generateRegNumber(PDO $pdo): string
    {
        $prefix = 'PKR-' . date('Ym') . '-';
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE registration_number LIKE ?');
        $stmt->execute([$prefix . '%']);
        $seq = (int) $stmt->fetchColumn() + 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public static function forStudent(PDO $pdo, int $studentId): array
    {
        $stmt = $pdo->prepare(
            'SELECT a.*, p.name AS period_name, p.start_date, p.end_date,
                    v.vehicle_type, v.brand, v.model, v.color, v.license_plate,
                    pay.amount AS payment_amount, pay.verification_status AS payment_status
             FROM applications a
             JOIN parking_periods p ON p.id = a.parking_period_id
             JOIN vehicles v ON v.id = a.vehicle_id
             LEFT JOIN payments pay ON pay.application_id = a.id
             WHERE a.student_id = ?
             ORDER BY a.submitted_at DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public static function latestVehicleForStudent(PDO $pdo, int $studentId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT v.* FROM vehicles v
             WHERE v.student_id = ?
             ORDER BY v.updated_at DESC, v.id DESC
             LIMIT 1'
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function hasApprovedMembership(PDO $pdo, int $studentId): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'APPROVED'"
        );
        $stmt->execute([$studentId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function hasDuplicateActiveApplication(PDO $pdo, int $studentId, int $periodId, string $type): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM applications
             WHERE student_id = ? AND parking_period_id = ? AND application_type = ?
               AND status IN ('SUBMITTED', 'UNDER_REVIEW', 'REVISION_REQUIRED', 'APPROVED')"
        );
        $stmt->execute([$studentId, $periodId, $type]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function findByIdWithRelations(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT a.*,
                    u.full_name AS student_name, u.nim AS student_nim, u.phone AS student_phone,
                    u.email AS student_email, u.verification_status AS student_verification,
                    v.vehicle_type, v.brand, v.model, v.color, v.license_plate,
                    p.name AS period_name, p.start_date, p.end_date, p.payment_amount AS period_new_amount, p.renewal_amount AS period_renewal_amount,
                    pay.id AS payment_id, pay.amount AS payment_amount, pay.payment_date, pay.payment_method,
                    pay.payment_reference, pay.proof_file, pay.proof_mime, pay.proof_size,
                    pay.verification_status AS payment_status, pay.verified_at AS payment_verified_at,
                    approver.full_name AS approved_by_name
             FROM applications a
             JOIN users u ON u.id = a.student_id
             JOIN vehicles v ON v.id = a.vehicle_id
             JOIN parking_periods p ON p.id = a.parking_period_id
             LEFT JOIN payments pay ON pay.application_id = a.id
             LEFT JOIN users approver ON approver.id = a.approved_by
             WHERE a.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function documents(PDO $pdo, int $applicationId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM application_documents WHERE application_id = ? ORDER BY FIELD(document_type, "ktp", "stnk", "other"), id ASC');
        $stmt->execute([$applicationId]);
        return $stmt->fetchAll();
    }

    public static function logs(PDO $pdo, int $applicationId): array
    {
        $stmt = $pdo->prepare(
            'SELECT al.*, u.full_name AS actor_name, u.role AS actor_role
             FROM approval_logs al
             LEFT JOIN users u ON u.id = al.support_user_id
             WHERE al.application_id = ?
             ORDER BY al.created_at ASC, al.id ASC'
        );
        $stmt->execute([$applicationId]);
        return $stmt->fetchAll();
    }

    public static function filterForSupport(PDO $pdo, array $filters, int $page = 1, int $perPage = 15): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['application_type'])) {
            $where[] = 'a.application_type = ?';
            $params[] = $filters['application_type'];
        }
        if (!empty($filters['parking_period_id'])) {
            $where[] = 'a.parking_period_id = ?';
            $params[] = (int) $filters['parking_period_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['submitted_date'])) {
            $where[] = 'DATE(a.submitted_at) = ?';
            $params[] = $filters['submitted_date'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.full_name LIKE ? OR u.nim LIKE ? OR v.license_plate LIKE ? OR a.registration_number LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM applications a
             JOIN users u ON u.id = a.student_id
             JOIN vehicles v ON v.id = a.vehicle_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT a.*, u.full_name AS student_name, u.nim AS student_nim,
                       v.vehicle_type, v.license_plate, p.name AS period_name,
                       pay.verification_status AS payment_status
                FROM applications a
                JOIN users u ON u.id = a.student_id
                JOIN vehicles v ON v.id = a.vehicle_id
                JOIN parking_periods p ON p.id = a.parking_period_id
                LEFT JOIN payments pay ON pay.application_id = a.id
                WHERE {$whereSql}
                ORDER BY a.submitted_at DESC, a.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function supportDashboardStats(PDO $pdo): array
    {
        return [
            'total_students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
            'total_applications' => (int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn(),
            'pending_review' => (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status IN ('SUBMITTED', 'UNDER_REVIEW')")->fetchColumn(),
            'approved' => (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'APPROVED'")->fetchColumn(),
            'rejected' => (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'REJECTED'")->fetchColumn(),
            'revision_required' => (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'REVISION_REQUIRED'")->fetchColumn(),
            'ready_to_print' => (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'APPROVED'")->fetchColumn(),
            'generated_batches' => (int) $pdo->query('SELECT COUNT(*) FROM print_batches')->fetchColumn(),
            'printed_batches' => (int) $pdo->query("SELECT COUNT(*) FROM print_batches WHERE print_status = 'PRINTED'")->fetchColumn(),
        ];
    }
}
