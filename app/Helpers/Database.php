<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;
    private static bool $bootstrapped = false;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $cfg = require dirname(__DIR__, 2) . '/config/database.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['database'],
                $cfg['charset']
            );

            self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        if (!self::$bootstrapped) {
            self::$bootstrapped = true;
            $hasUsers = self::$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if ($hasUsers === false) {
                $base = dirname(__DIR__, 2) . '/database/';
                if (is_file($base . 'schema.sql')) {
                    self::$pdo->exec((string) file_get_contents($base . 'schema.sql'));
                }
                if (is_file($base . 'seed.sql')) {
                    self::$pdo->exec((string) file_get_contents($base . 'seed.sql'));
                }
            } else {
                // Sinkronkan penandatangan default dari Contoh Template Surat.docx jika masih placeholder
                self::$pdo->exec(
                    "UPDATE letter_templates
                     SET signatory_name = 'Heru Wijaya', signatory_title = 'Building Management Binus @Medan'
                     WHERE signatory_name LIKE '[NAMA PENANDATANGAN%'"
                );
            }
        }

        return self::$pdo;
    }
}
