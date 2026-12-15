<?php
declare(strict_types=1);

namespace App\Helpers;

final class Validator
{
    public static function cleanString(?string $value, int $maxLen = 255): string
    {
        $v = trim((string) $value);
        if (mb_strlen($v) > $maxLen) {
            $v = mb_substr($v, 0, $maxLen);
        }
        return $v;
    }

    public static function normalizePlate(string $plate): string
    {
        $clean = preg_replace('/\s+/', ' ', strtoupper(trim($plate)));
        return (string) $clean;
    }

    public static function validNim(string $nim): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{5,25}$/', $nim);
    }

    public static function validDate(string $date): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}
