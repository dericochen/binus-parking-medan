<?php
declare(strict_types=1);

$detectedUrl = '';
if (!empty($_SERVER['HTTP_HOST'])) {
    $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'))
        ? 'https'
        : 'http';
    $detectedUrl = $scheme . '://' . $_SERVER['HTTP_HOST'];
}

return [
    'name' => $_ENV['APP_NAME'] ?? 'BINUS Parking Membership',
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim($_ENV['APP_URL'] ?? ($detectedUrl ?: 'http://localhost/binus-parking/public'), '/'),
    'base_path' => dirname(__DIR__),
    'storage_path' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage',
    'session_name' => $_ENV['SESSION_NAME'] ?? 'binus_parking_sid',
    'session_lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 7200),
    'max_upload_bytes' => ((int) ($_ENV['MAX_UPLOAD_MB'] ?? 5)) * 1024 * 1024,
    'allowed_mimes' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ],
];
