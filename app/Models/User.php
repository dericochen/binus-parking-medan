<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class User
{
    public static function findByNim(PDO $pdo, string $nim): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE nim = ? LIMIT 1');
        $stmt->execute([$nim]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT id, full_name, nim, phone, email, role, verification_status, created_at, updated_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function createStudent(PDO $pdo, string $fullName, string $nim, string $passwordHash): int
    {
        $stmt = $pdo->prepare(
            "INSERT INTO users (full_name, nim, password, role, verification_status) VALUES (?, ?, ?, 'student', 'unverified')"
        );
        $stmt->execute([$fullName, $nim, $passwordHash]);
        return (int) $pdo->lastInsertId();
    }

    public static function updateProfile(PDO $pdo, int $userId, string $fullName, ?string $phone, ?string $email): void
    {
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?');
        $stmt->execute([$fullName, $phone, $email, $userId]);
    }

    public static function allStudents(PDO $pdo, string $search = ''): array
    {
        $sql = "SELECT u.id, u.full_name, u.nim, u.phone, u.email, u.verification_status, u.created_at,
                       (SELECT COUNT(*) FROM applications a WHERE a.student_id = u.id) AS total_applications
                FROM users u
                WHERE u.role = 'student'";
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.nim LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY u.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function setVerificationStatus(PDO $pdo, int $userId, string $status): void
    {
        $stmt = $pdo->prepare("UPDATE users SET verification_status = ? WHERE id = ? AND role = 'student'");
        $stmt->execute([$status, $userId]);
    }
}
