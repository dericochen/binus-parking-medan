<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

final class AuditLog
{
    public static function record(
        PDO $pdo,
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?string $details = null
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $entityType, $entityId, $details]);
    }

    public static function notify(PDO $pdo, int $userId, string $title, string $message): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $message]);
    }
}
