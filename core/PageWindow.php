<?php

namespace VnServer\Core;

final class PageWindow
{
    private const SIZE = 50;
    public readonly int $number;
    public bool $hasNext = false;

    public function __construct(mixed $value)
    {
        $this->number = is_scalar($value) ? max(1, min(100000, (int)$value)) : 1;
    }

    public function limitSql(): string
    {
        return 'LIMIT ' . (self::SIZE + 1) . ' OFFSET ' . (($this->number - 1) * self::SIZE);
    }

    public static function pageForOffset(int $offset): int
    {
        return intdiv($offset, self::SIZE) + 1;
    }

    public function rows(array $rows): array
    {
        $this->hasNext = count($rows) > self::SIZE;
        return array_slice($rows, 0, self::SIZE);
    }
}
