<?php

namespace VnServer\Core;

final class BillingDates
{
    public static function advance(string $date, int $months): string
    {
        $base = new \DateTimeImmutable($date);
        $target = $base->modify('first day of this month')->modify("+$months months");
        $day = min((int)$base->format('j'), (int)$target->format('t'));
        return $target->setDate((int)$target->format('Y'), (int)$target->format('n'), $day)->format('Y-m-d');
    }
}
