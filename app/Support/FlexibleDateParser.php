<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FlexibleDateParser
{
    /**
     * Peta nama bulan Indonesia (lengkap & singkatan) ke bahasa Inggris.
     *
     * @var array<string, string>
     */
    private const MONTH_MAP = [
        'januari'   => 'January',
        'jan'       => 'Jan',
        'februari'  => 'February',
        'pebruari'  => 'February',
        'feb'       => 'Feb',
        'maret'     => 'March',
        'mar'       => 'Mar',
        'april'     => 'April',
        'apr'       => 'Apr',
        'mei'       => 'May',
        'juni'      => 'June',
        'jun'       => 'Jun',
        'juli'      => 'July',
        'jul'       => 'Jul',
        'agustus'   => 'August',
        'agu'       => 'Aug',
        'agt'       => 'Aug',
        'august'    => 'August',
        'september' => 'September',
        'sept'      => 'Sep',
        'sep'       => 'Sep',
        'oktober'   => 'October',
        'okt'       => 'Oct',
        'november'  => 'November',
        'nopember'  => 'November',
        'nop'       => 'Nov',
        'nov'       => 'Nov',
        'desember'  => 'December',
        'des'       => 'Dec',
    ];

    /**
     * Daftar format tanggal yang didukung secara berurutan (strict match).
     *
     * @var list<string>
     */
    private const FORMATS = [
        // ISO & format tahun di depan
        'Y-m-d',
        'Y/m/d',
        'Y.m.d',
        'Y m d',
        'Y-m-d H:i:s',
        'Y-m-d H:i',
        'Y/m/d H:i:s',
        'Y/m/d H:i',
        'Ymd',

        // Day-first (prioritas standar Indonesia)
        'd/m/Y',
        'j/n/Y',
        'd-m-Y',
        'j-n-Y',
        'd.m.Y',
        'j.n.Y',
        'd m Y',
        'j n Y',
        'd/m/y',
        'j/n/y',
        'd-m-y',
        'j-n-y',
        'd.m.y',
        'j.n.y',
        'd m y',
        'j n y',
        'd/m/Y H:i:s',
        'd/m/Y H:i',
        'd-m-Y H:i:s',
        'd-m-Y H:i',

        // Month-first (fallback otomatis bila angka tengah > 12, misal 2/13/26)
        'm/d/Y',
        'n/j/Y',
        'm-d-Y',
        'n-j-Y',
        'm.d.Y',
        'n.j.Y',
        'm d Y',
        'n j Y',
        'm/d/y',
        'n/j/y',
        'm-d-y',
        'n-j-y',
        'm.d.y',
        'n.j.y',
        'm d y',
        'n j y',
        'm/d/Y H:i:s',
        'm/d/Y H:i',

        // Format bulan teks (Indonesia & Inggris)
        'd F Y',
        'j F Y',
        'd M Y',
        'j M Y',
        'd-F-Y',
        'j-F-Y',
        'd-M-Y',
        'j-M-Y',
        'd/F/Y',
        'j/F/Y',
        'd/M/Y',
        'j/M/Y',
        'd F y',
        'j F y',
        'd M y',
        'j M y',
        'F d, Y',
        'F j, Y',
        'M d, Y',
        'M j, Y',
        'F d Y',
        'M d Y',
        'Y F d',
        'Y M d',
    ];

    /**
     * Parse berbagai format tanggal (Excel serial, angka, teks Indonesia/Inggris,
     * pemisah /, -, ., atau spasi) menjadi objek Carbon.
     */
    public static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($value instanceof Carbon) {
                return self::isValidYear($value) ? $value->copy() : null;
            }

            if ($value instanceof DateTimeInterface) {
                $carbon = Carbon::instance($value);
                return self::isValidYear($carbon) ? $carbon : null;
            }

            // Excel serial date (baik tipe int/float maupun string angka serial seperti "46066")
            if (is_numeric($value)) {
                $num = (float) $value;
                $rawStr = trim((string) $value);
                $isCompactYmd = preg_match('/^(19|20)\d{6}$/', $rawStr) === 1;

                if (!$isCompactYmd && $num > 0 && $num < 100000) {
                    $dateTime = ExcelDate::excelToDateTimeObject($num);
                    $carbon = Carbon::instance($dateTime);
                    return self::isValidYear($carbon) ? $carbon : null;
                }
            }

            $dateString = self::normalizeString((string) $value);
            if ($dateString === '') {
                return null;
            }

            foreach (self::FORMATS as $format) {
                try {
                    $date = Carbon::createFromFormat('!' . $format, $dateString);
                    $errors = Carbon::getLastErrors();
                    $hasErrors = is_array($errors)
                        && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);

                    if ($date !== false && !$hasErrors && self::isValidYear($date)) {
                        return $date;
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            // Fallback terakhir menggunakan Carbon::parse
            $parsed = Carbon::parse($dateString);
            return self::isValidYear($parsed) ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function normalizeString(string $raw): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $raw) ?? $raw);
        if ($normalized === '') {
            return '';
        }

        // Terjemahkan nama bulan Indonesia ke bahasa Inggris secara word-boundary
        return preg_replace_callback('/\b([a-zA-Z]+)\b/', static function (array $matches): string {
            $lower = strtolower($matches[1]);
            return self::MONTH_MAP[$lower] ?? $matches[1];
        }, $normalized) ?? $normalized;
    }

    private static function isValidYear(Carbon $date): bool
    {
        return $date->year > 1900 && $date->year < 2100;
    }
}
