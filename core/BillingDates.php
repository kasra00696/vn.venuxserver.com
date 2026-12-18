<?php

namespace VnServer\Core;

final class BillingDates
{
    public const RENEWAL_DAYS_KEY = 'renewal_invoice_days';
    public const DEFAULT_RENEWAL_DAYS = 10;
    public const MAX_RENEWAL_DAYS = 365;

    public static function parseRenewalDays(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) return null;
        $days = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => self::MAX_RENEWAL_DAYS],
        ]);
        return $days === false ? null : $days;
    }

    public static function renewalDays(Database $db): int
    {
        return self::parseRenewalDays($db->fetchColumn(
            'SELECT setting_value FROM vn_settings WHERE setting_key = ?', [self::RENEWAL_DAYS_KEY]
        )) ?? self::DEFAULT_RENEWAL_DAYS;
    }

    public static function advance(string $date, int $months, ?int $anchor = null): string
    {
        $base = new \DateTimeImmutable($date);
        $target = $base->modify('first day of this month')->modify("+$months months");
        $day = min(max(1, $anchor ?? (int)$base->format('j')), (int)$target->format('t'));
        return $target->setDate((int)$target->format('Y'), (int)$target->format('n'), $day)->format('Y-m-d');
    }
}
