<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Reads what people type into sheet cells. Both methods return null for a blank cell
 * and false when the text cannot be read without guessing.
 */
class SheetValue
{
    public const MT = ['mt', 't', 'tons', 'metric tons'];

    public const HA = ['ha', 'has', 'hectare', 'hectares'];

    public const PERCENT = ['%'];

    private const MONTH = '(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?';

    /** Accepts exactly one number, optionally followed by one of the column's units. */
    public static function number(mixed $raw, array $units = []): float|false|null
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }
        $text = preg_replace('/^(?:₱|php\b|about\b|approx\b\.?|est\b\.?)\s*/iu', '', $text);

        $unit = $units ? '(?:\s*(?:'.implode('|', array_map(fn ($u) => preg_quote($u, '/'), $units)).'))?' : '';
        if (! preg_match('/^(-?(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d+)?)'.$unit.'(?:\s+est\.?)?$/iu', $text, $m)) {
            return false;
        }

        return (float) str_replace(',', '', $m[1]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable}|false|null first and last day */
    public static function dateRange(mixed $raw): array|false|null
    {
        // Google Sheets sends date cells as day numbers counted from 1899-12-30 (here: 1970 to 2099).
        if (is_int($raw) || is_float($raw)) {
            if ($raw < 25569 || $raw > 73051) {
                return false;
            }
            $date = CarbonImmutable::create(1899, 12, 30)->addDays((int) $raw);

            return [$date, $date];
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m)) {
            return self::range([$m[1], $m[2], $m[3]], [$m[1], $m[2], $m[3]]);
        }

        $text = preg_replace('/\s*(?:–|—|-|\bto\b)\s*/iu', '-', $text);
        $M = self::MONTH;
        $day = '(\d{1,2})';
        $year = ',?\s+(\d{4})';
        $match = function (string $pattern) use ($text, &$m): bool {
            return (bool) preg_match('/^'.$pattern.'$/i', $text, $m);
        };

        return match (true) {
            $match("$M\s+$day$year") => self::range([$m[3], self::month($m[1]), $m[2]], [$m[3], self::month($m[1]), $m[2]]),
            $match("$M$year") => self::range([$m[2], self::month($m[1]), 1], [$m[2], self::month($m[1]), null]),
            $match("$M\s+$day-$day$year") => self::range([$m[4], self::month($m[1]), $m[2]], [$m[4], self::month($m[1]), $m[3]]),
            $match("$M\s+$day-$M\s+$day$year") => self::range([$m[5], self::month($m[1]), $m[2]], [$m[5], self::month($m[3]), $m[4]]),
            $match("$M-$M$year") => self::range([$m[3], self::month($m[1]), 1], [$m[3], self::month($m[2]), null]),
            $match("$M$year-$M$year") => self::range([$m[2], self::month($m[1]), 1], [$m[4], self::month($m[3]), null]),
            default => false,
        };
    }

    private static function month(string $name): int
    {
        return array_search(strtolower(substr($name, 0, 3)), ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], true) + 1;
    }

    /** Each end is [year, month, day]; a null day means the last day of that month. */
    private static function range(array $from, array $to): array|false
    {
        $build = function (array $part): ?CarbonImmutable {
            [$y, $mo, $d] = $part;
            if (! checkdate((int) $mo, (int) ($d ?? 1), (int) $y)) {
                return null;
            }
            $date = CarbonImmutable::create((int) $y, (int) $mo, (int) ($d ?? 1));

            return $d === null ? $date->endOfMonth()->startOfDay() : $date;
        };
        [$start, $end] = [$build($from), $build($to)];

        return $start && $end && $end->greaterThanOrEqualTo($start) ? [$start, $end] : false;
    }
}
