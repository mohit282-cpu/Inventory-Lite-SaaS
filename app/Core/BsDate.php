<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Bikram Sambat (B.S.) <-> Gregorian (A.D.) Calendar Converter & Nepal Fiscal Year Engine.
 * Reference epoch: 2075/01/01 BS == 2018-04-14 AD.
 */
final class BsDate
{
    public const MONTHS_EN = [
        'Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin',
        'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra',
    ];

    public const MONTHS_NE = [
        'बैशाख', 'जेठ', 'असार', 'साउन', 'भदौ', 'असोज',
        'कार्तिक', 'मंसिर', 'पुस', 'माघ', 'फागुन', 'चैत',
    ];

    /**
     * Exact days in each BS month for BS years 2075..2090.
     */
    private const MONTH_DAYS = [
        2075 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2076 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2077 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2078 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2079 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2080 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2081 => [31, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2082 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2083 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2084 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2085 => [31, 32, 31, 32, 30, 31, 30, 30, 29, 29, 30, 30],
        2086 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2087 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2088 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2089 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2090 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
    ];

    public static function adToBs(string|DateTimeImmutable|null $input = null): array
    {
        $tz = new DateTimeZone('Asia/Kathmandu');
        if ($input === null || $input === '') {
            $dt = new DateTimeImmutable('now', $tz);
        } elseif ($input instanceof DateTimeImmutable) {
            $dt = $input->setTimezone($tz);
        } else {
            try {
                $dt = (new DateTimeImmutable($input, $tz))->setTimezone($tz);
            } catch (\Throwable) {
                $dt = new DateTimeImmutable('now', $tz);
            }
        }

        $epoch = new DateTimeImmutable('2018-04-14 00:00:00', $tz);
        $diffDays = (int) $epoch->diff($dt->setTime(0, 0, 0))->format('%r%a');

        if ($diffDays < 0) {
            return ['year' => 2075, 'month' => 1, 'day' => 1];
        }

        $bsYear = 2075;
        $bsMonth = 1;
        $remaining = $diffDays;

        while ($bsYear <= 2090) {
            $daysInYear = array_sum(self::MONTH_DAYS[$bsYear]);
            if ($remaining < $daysInYear) {
                break;
            }
            $remaining -= $daysInYear;
            $bsYear++;
        }

        if ($bsYear > 2090) {
            return ['year' => 2090, 'month' => 12, 'day' => 31];
        }

        foreach (self::MONTH_DAYS[$bsYear] as $idx => $daysInMonth) {
            if ($remaining < $daysInMonth) {
                $bsMonth = $idx + 1;
                break;
            }
            $remaining -= $daysInMonth;
        }

        return [
            'year' => $bsYear,
            'month' => $bsMonth,
            'day' => $remaining + 1,
        ];
    }

    public static function format(string|DateTimeImmutable|null $input = null, string $style = 'short'): string
    {
        $bs = self::adToBs($input);
        if ($style === 'medium') {
            return sprintf('%d %s %d', $bs['year'], self::MONTHS_EN[$bs['month'] - 1], $bs['day']);
        }
        if ($style === 'ne') {
            return self::toNepaliDigits(sprintf('%d %s %d', $bs['year'], self::MONTHS_NE[$bs['month'] - 1], $bs['day']));
        }
        return sprintf('%04d/%02d/%02d', $bs['year'], $bs['month'], $bs['day']);
    }

    public static function currentFiscalYear(string|DateTimeImmutable|null $input = null): string
    {
        $bs = self::adToBs($input);
        // Nepal fiscal year starts on Shrawan 1 (month 4)
        $startYear = $bs['month'] >= 4 ? $bs['year'] : $bs['year'] - 1;
        $endShort = substr((string) ($startYear + 1), -2);
        return $startYear . '/' . $endShort;
    }

    public static function toNepaliDigits(string|int|float $value): string
    {
        return strtr((string) $value, [
            '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४',
            '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९',
        ]);
    }
}
