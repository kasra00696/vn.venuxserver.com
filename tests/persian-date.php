<?php

use VnServer\Core\PersianDate;

require __DIR__ . '/../core/PersianDate.php';

function expectDate(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

expectDate(PersianDate::display('2025-03-20'), '۱۴۰۳/۱۲/۳۰');
expectDate(PersianDate::display('2025-03-21'), '۱۴۰۴/۰۱/۰۱');
expectDate(PersianDate::display('2026-03-20'), '۱۴۰۴/۱۲/۲۹');
expectDate(PersianDate::display('2026-03-20 23:59:59', 'H:i:s'), '۱۴۰۴/۱۲/۲۹ ۲۳:۵۹:۵۹');
expectDate(PersianDate::display(strtotime('2026-03-20 21:00:00 UTC'), 'H:i'), '۱۴۰۵/۰۱/۰۱ ۰۰:۳۰');
expectDate(PersianDate::display('0000-00-00'), '—');
expectDate(PersianDate::display(null), '—');

expectDate(PersianDate::parse('۱۴۰۳/۱۲/۳۰'), '2025-03-20');
expectDate(PersianDate::parse('١٤٠٤/١/١'), '2025-03-21');
expectDate(PersianDate::parse('1405-01-01'), '2026-03-21');
expectDate(PersianDate::parse('۱۴۰۴/۱۲/۳۰'), null);
expectDate(PersianDate::parse('۱۴۰۵/۰۷/۳۱'), null);
expectDate(PersianDate::parse('۱۴۰۵/۱۳/۰۱'), null);
expectDate(PersianDate::parse('۱۴۰۵/۰۱-۰۱'), null);
expectDate(PersianDate::parse(['۱۴۰۵/۰۱/۰۱']), null);
expectDate(PersianDate::monthStart(1405, 1), '2026-03-21');
expectDate(PersianDate::monthStart(1405, 7), '2026-09-23');
expectDate(PersianDate::monthStart(1405, 12), '2027-02-20');

echo "Persian calendar checks passed.\n";
