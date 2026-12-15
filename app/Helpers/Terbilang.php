<?php
declare(strict_types=1);

namespace App\Helpers;

final class Terbilang
{
    private const SATUAN = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima',
        'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const ROMAWI = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public static function convert(int $angka): string
    {
        if ($angka === 0) {
            return 'nol';
        }
        if ($angka < 0) {
            return 'minus ' . self::convert(abs($angka));
        }
        if ($angka < 12) {
            return self::SATUAN[$angka];
        }
        if ($angka < 20) {
            return self::convert($angka - 10) . ' belas';
        }
        if ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;
            return trim(self::convert($puluh) . ' puluh ' . self::convert($sisa));
        }
        if ($angka < 200) {
            return trim('seratus ' . self::convert($angka - 100));
        }
        if ($angka < 1000) {
            $ratus = intdiv($angka, 100);
            $sisa = $angka % 100;
            return trim(self::convert($ratus) . ' ratus ' . self::convert($sisa));
        }
        if ($angka < 2000) {
            return trim('seribu ' . self::convert($angka - 1000));
        }
        if ($angka < 1000000) {
            $ribu = intdiv($angka, 1000);
            $sisa = $angka % 1000;
            return trim(self::convert($ribu) . ' ribu ' . self::convert($sisa));
        }
        return (string) $angka;
    }

    public static function formatTanggalIndo(string $date): string
    {
        $ts = strtotime($date);
        if ($ts === false) {
            return $date;
        }
        $day = (int) date('j', $ts);
        $month = (int) date('n', $ts);
        $year = date('Y', $ts);
        return $day . ' ' . (self::BULAN[$month] ?? '') . ' ' . $year;
    }

    public static function formatRentangPeriode(string $startDate, string $endDate): string
    {
        $tsStart = strtotime($startDate);
        $tsEnd = strtotime($endDate);
        if ($tsStart === false || $tsEnd === false) {
            return $startDate . ' – ' . $endDate;
        }
        $d1 = (int) date('j', $tsStart);
        $m1 = (int) date('n', $tsStart);
        $y1 = date('Y', $tsStart);
        $d2 = (int) date('j', $tsEnd);
        $m2 = (int) date('n', $tsEnd);
        $y2 = date('Y', $tsEnd);

        if ($m1 === $m2 && $y1 === $y2) {
            return "{$d1} – {$d2} " . (self::BULAN[$m1] ?? '') . " {$y1}";
        }
        return self::formatTanggalIndo($startDate) . ' – ' . self::formatTanggalIndo($endDate);
    }

    public static function romanMonth(int $month): string
    {
        return self::ROMAWI[$month] ?? 'I';
    }
}
