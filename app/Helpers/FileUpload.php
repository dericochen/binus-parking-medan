<?php
declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

final class FileUpload
{
    public static function store(array $file, string $subDir): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload file gagal atau file tidak ditemukan.');
        }

        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $cfg['max_upload_bytes']) {
            $maxMb = (int) ($cfg['max_upload_bytes'] / 1048576);
            throw new RuntimeException("Ukuran file melebihi batas maksimal {$maxMb} MB.");
        }

        $tmpPath = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new RuntimeException('File upload tidak valid.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!isset($cfg['allowed_mimes'][$mime])) {
            throw new RuntimeException('Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.');
        }

        $ext = $cfg['allowed_mimes'][$mime];
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = $cfg['storage_path'] . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Gagal menyiapkan direktori penyimpanan.');
        }

        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedName;
        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $targetPath)
            : copy($tmpPath, $targetPath);

        if (!$moved) {
            throw new RuntimeException('Gagal menyimpan file yang diunggah.');
        }

        return [
            'original_filename' => basename((string) ($file['name'] ?? $storedName)),
            'stored_filename' => $storedName,
            'mime_type' => $mime,
            'file_size' => $size,
        ];
    }

    public static function absolutePath(string $subDir, string $storedFilename): string
    {
        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        $safe = basename($storedFilename);
        return $cfg['storage_path'] . DIRECTORY_SEPARATOR . $subDir . DIRECTORY_SEPARATOR . $safe;
    }
}
