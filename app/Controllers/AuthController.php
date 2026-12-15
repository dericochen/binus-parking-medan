<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\AuditLog;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;
use App\Models\User;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            Response::redirect(Auth::isRole('binus_support') ? 'support/dashboard' : 'student/dashboard');
        }
        Response::view('auth/login', ['pageTitle' => 'Masuk — BINUS Parking'], 'auth');
    }

    public function login(): void
    {
        AuthMiddleware::requireCsrf();

        $nim = Validator::cleanString($_POST['nim'] ?? '', 30);
        $password = (string) ($_POST['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        if ($nim === '' || $password === '') {
            Response::flash('error', 'NIM / Username dan kata sandi wajib diisi.');
            Response::redirect('login');
        }

        $pdo = Database::connection();

        if (Auth::isRateLimited($pdo, $nim, $ip)) {
            Response::flash('error', 'Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam 15 menit.');
            Response::redirect('login');
        }

        $user = User::findByNim($pdo, $nim);
        if (!$user || !password_verify($password, $user['password'])) {
            Auth::recordFailedAttempt($pdo, $nim, $ip);
            Response::flash('error', 'NIM atau kata sandi tidak sesuai.');
            Response::redirect('login');
        }

        Auth::clearAttempts($pdo, $nim, $ip);
        Auth::loginUser($user);
        AuditLog::record($pdo, (int) $user['id'], 'LOGIN', 'user', (int) $user['id'], 'Login berhasil.');

        if ($user['role'] === 'binus_support') {
            Response::redirect('support/dashboard');
        }
        Response::redirect('student/dashboard');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            Response::redirect(Auth::isRole('binus_support') ? 'support/dashboard' : 'student/dashboard');
        }
        Response::view('auth/register', ['pageTitle' => 'Registrasi Mahasiswa — BINUS Parking'], 'auth');
    }

    public function register(): void
    {
        AuthMiddleware::requireCsrf();

        $fullName = Validator::cleanString($_POST['full_name'] ?? '', 150);
        $nim = Validator::cleanString($_POST['nim'] ?? '', 30);
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($fullName === '' || $nim === '' || $password === '' || $confirm === '') {
            Response::flash('error', 'Semua field registrasi wajib diisi.');
            Response::redirect('register');
        }

        if (!Validator::validNim($nim)) {
            Response::flash('error', 'Format NIM tidak valid (5–25 karakter alfanumerik).');
            Response::redirect('register');
        }

        if (strlen($password) < 8) {
            Response::flash('error', 'Kata sandi minimal 8 karakter.');
            Response::redirect('register');
        }

        if ($password !== $confirm) {
            Response::flash('error', 'Konfirmasi kata sandi tidak cocok.');
            Response::redirect('register');
        }

        $pdo = Database::connection();
        if (User::findByNim($pdo, $nim) !== null) {
            Response::flash('error', 'NIM sudah terdaftar. Silakan masuk menggunakan akun Anda.');
            Response::redirect('register');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $userId = User::createStudent($pdo, $fullName, $nim, $hash);
        AuditLog::record($pdo, $userId, 'REGISTER', 'user', $userId, 'Registrasi akun mahasiswa baru (status: unverified).');

        Response::flash('success', 'Registrasi berhasil. Silakan masuk dengan NIM dan kata sandi Anda.');
        Response::redirect('login');
    }

    public function logout(): void
    {
        AuthMiddleware::requireCsrf();
        $pdo = Database::connection();
        $uid = Auth::id();
        if ($uid !== null) {
            AuditLog::record($pdo, $uid, 'LOGOUT', 'user', $uid, 'Logout.');
        }
        Auth::logout();
        Response::redirect('login');
    }
}
