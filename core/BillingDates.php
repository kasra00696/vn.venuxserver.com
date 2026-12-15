<?php

namespace VnServer\Core;

final class BillingDates
{
    public static function advance(string $date, int $months, ?int $anchor = null): string
    {
        $base = new \DateTimeImmutable($date);
        $target = $base->modify('first day of this month')->modify("+$months months");
        $day = min(max(1, $anchor ?? (int)$base->format('j')), (int)$target->format('t'));
        return $target->setDate((int)$target->format('Y'), (int)$target->format('n'), $day)->format('Y-m-d');
    }
}
