<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\Csrf;
use App\Helpers\Response;

final class AuthMiddleware
{
    public static function requireAuth(): void
    {
        if (!Auth::check()) {
            Response::flash('error', 'Silakan masuk terlebih dahulu.');
            Response::redirect('login');
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (!Auth::isRole($role)) {
            http_response_code(403);
            Response::view('errors/403', ['pageTitle' => 'Akses Ditolak'], 'app');
            exit;
        }
    }

    public static function requireCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                http_response_code(419);
                Response::flash('error', 'Sesi formulir kedaluwarsa. Silakan ulangi aksi Anda.');
                $ref = $_SERVER['HTTP_REFERER'] ?? Response::url('');
                header('Location: ' . $ref);
                exit;
            }
        }
    }
}
