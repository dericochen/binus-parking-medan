<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Setting
{
    public static function allSettings(PDO $pdo): array
    {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public static function get(PDO $pdo, string $key, string $default = ''): string
    {
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : $default;
    }

    public static function set(PDO $pdo, string $key, string $value): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $stmt->execute([$key, $value]);
    }

    public static function allPeriods(PDO $pdo, bool $onlyOpen = false): array
    {
        $sql = 'SELECT * FROM parking_periods';
        if ($onlyOpen) {
            $sql .= ' WHERE application_open = 1';
        }
        $sql .= ' ORDER BY start_date DESC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function findPeriod(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM parking_periods WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function allTemplates(PDO $pdo): array
    {
        return $pdo->query('SELECT * FROM letter_templates ORDER BY id ASC')->fetchAll();
    }

    public static function findTemplateByType(PDO $pdo, string $type): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM letter_templates WHERE template_type = ? LIMIT 1');
        $stmt->execute([$type]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
