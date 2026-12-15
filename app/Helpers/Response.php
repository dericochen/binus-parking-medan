<?php
declare(strict_types=1);

namespace App\Helpers;

final class Response
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = ''): string
    {
        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        $base = $cfg['url'];
        $path = ltrim($path, '/');
        return $path === '' ? $base : $base . '/' . $path;
    }

    public static function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http') ? $path : self::url($path);
        header('Location: ' . $target);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash(): ?array
    {
        if (empty($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function view(string $view, array $data = [], ?string $layout = 'app'): void
    {
        $viewPath = dirname(__DIR__, 2) . '/resources/views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($viewPath)) {
            http_response_code(500);
            echo 'View tidak ditemukan.';
            exit;
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutPath = dirname(__DIR__, 2) . '/resources/views/layouts/' . $layout . '.php';
        if (!is_file($layoutPath)) {
            echo $content;
            return;
        }
        require $layoutPath;
    }

    public static function formatRupiah(float|int|string $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'SUBMITTED' => 'Diajukan',
            'UNDER_REVIEW' => 'Sedang Ditinjau',
            'REVISION_REQUIRED' => 'Perlu Revisi',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            default => $status,
        };
    }

    public static function statusClass(string $status): string
    {
        return match ($status) {
            'SUBMITTED' => 'badge-neutral',
            'UNDER_REVIEW' => 'badge-info',
            'REVISION_REQUIRED' => 'badge-warning',
            'APPROVED' => 'badge-success',
            'REJECTED' => 'badge-danger',
            default => 'badge-neutral',
        };
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'new_membership' => 'Pendaftaran Baru',
            'renewal' => 'Perpanjangan',
            default => $type,
        };
    }
}
