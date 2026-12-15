<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_name($cfg['session_name']);
        session_set_cookie_params([
            'lifetime' => $cfg['session_lifetime'],
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function user(): ?array
    {
        return $_SESSION['auth_user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['auth_user']['id']) ? (int) $_SESSION['auth_user']['id'] : null;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['auth_user']['id']);
    }

    public static function isRole(string $role): bool
    {
        return ($_SESSION['auth_user']['role'] ?? '') === $role;
    }

    public static function loginUser(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'nim' => $user['nim'],
            'role' => $user['role'],
            'verification_status' => $user['verification_status'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function isRateLimited(PDO $pdo, string $nim, string $ip): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE (nim = ? OR ip_address = ?) AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$nim, $ip]);
        return (int) $stmt->fetchColumn() >= 5;
    }

    public static function recordFailedAttempt(PDO $pdo, string $nim, string $ip): void
    {
        $stmt = $pdo->prepare('INSERT INTO login_attempts (nim, ip_address) VALUES (?, ?)');
        $stmt->execute([$nim, $ip]);
    }

    public static function clearAttempts(PDO $pdo, string $nim, string $ip): void
    {
        $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE nim = ? AND ip_address = ?');
        $stmt->execute([$nim, $ip]);
    }
}
