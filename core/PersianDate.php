<?php

namespace VnServer\Core;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class PersianDate
{
    public const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    private const DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    public static function display(string|int|DateTimeInterface|null $value, string $clock = ''): string
    {
        if (is_string($value)) {
            // SQL calendar values without an offset keep their stored day and clock.
            $pattern = '/\A\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?\z/';
            if (!preg_match($pattern, $value)) {
                return '—';
            }
            $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
            if (!$date || $date->format($format) !== $value) {
                return '—';
            }
        } elseif ($value !== null) {
            $date = is_int($value) ? new DateTimeImmutable('@' . $value) : DateTimeImmutable::createFromInterface($value);
            $date = $date->setTimezone(new DateTimeZone('Asia/Tehran'));
        } else {
            return '—';
        }

        [$year, $month, $day] = self::parts($date);
        $text = sprintf('%04d/%02d/%02d', $year, $month, $day);
        return self::digits($clock === '' ? $text : $text . ' ' . $date->format($clock));
    }

    public static function digits(string $value): string
    {
        return strtr($value, self::DIGITS);
    }

    /** @return array{int, int, int} */
    public static function parts(DateTimeInterface $date): array
    {
        $day = new DateTimeImmutable($date->format('Y-m-d'), new DateTimeZone('UTC'));
        $year = (int)$day->format('Y') - 621;
        $start = self::newYear($year);
        if ($day < $start) {
            $start = self::newYear(--$year);
        }

        $offset = (int)$start->diff($day)->days;
        if ($offset < 186) {
            return [$year, intdiv($offset, 31) + 1, $offset % 31 + 1];
        }
        $offset -= 186;
        return [$year, intdiv($offset, 30) + 7, $offset % 30 + 1];
    }

    public static function parse(mixed $input): ?string
    {
        if (!is_string($input)) {
            return null;
        }
        $input = strtr(trim($input), array_flip(self::DIGITS) + array_flip(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']));
        if (!preg_match('/\A([0-9]{4})([\/-])([0-9]{1,2})\2([0-9]{1,2})\z/', $input, $parts)) {
            return null;
        }

        [, $year, , $month, $day] = $parts;
        $year = (int)$year;
        $month = (int)$month;
        $day = (int)$day;
        if ($year < 1 || $year >= 3178 || $month < 1 || $month > 12 || $day < 1 || $day > ($month <= 6 ? 31 : 30)) {
            return null;
        }

        $start = self::newYear($year);
        $date = $start->modify('+' . (min(6, $month - 1) * 31 + max(0, $month - 7) * 30 + $day - 1) . ' days');
        return $month === 12 && $day === 30 && $date >= self::newYear($year + 1) ? null : $date->format('Y-m-d');
    }

    public static function monthStart(int $year, int $month): string
    {
        $offset = min(6, $month - 1) * 31 + max(0, $month - 7) * 30;
        return self::newYear($year)->modify("+$offset days")->format('Y-m-d');
    }

    private static function newYear(int $year): DateTimeImmutable
    {
        // Borkowski's March equinox calculation, using the break years in Table III.
        // https://www.astro.uni.torun.pl/~kb/Papers/EMP/PersianC-EMP.htm
        $previous = -61;
        $persianLeaps = -14;
        foreach ([9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060,
            2097, 2192, 2262, 2324, 2394, 2456, 3178] as $next) {
            $span = $next - $previous;
            if ($year < $next) {
                break;
            }
            $persianLeaps += intdiv($span, 33) * 8 + intdiv($span % 33, 4);
            $previous = $next;
        }
        $elapsed = $year - $previous;
        $persianLeaps += intdiv($elapsed, 33) * 8 + intdiv($elapsed % 33 + 3, 4);
        if ($span % 33 === 4 && $span - $elapsed === 4) {
            $persianLeaps++;
        }
        $gregorian = $year + 621;
        $gregorianLeaps = intdiv($gregorian, 4) - intdiv((intdiv($gregorian, 100) + 1) * 3, 4) - 150;
        $marchDay = 20 + $persianLeaps - $gregorianLeaps;
        return new DateTimeImmutable(sprintf('%04d-03-%02d', $gregorian, $marchDay), new DateTimeZone('UTC'));
    }
}
