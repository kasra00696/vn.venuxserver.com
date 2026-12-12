<?php

namespace VnServer\Core;

final class AccountCaptcha
{
    private const WIDTH = 184;
    private const HEIGHT = 54;
    private const DIGITS = [
        ['01110', '10001', '10011', '10101', '11001', '10001', '01110'],
        ['00100', '01100', '00100', '00100', '00100', '00100', '01110'],
        ['01110', '10001', '00001', '00010', '00100', '01000', '11111'],
        ['11110', '00001', '00001', '01110', '00001', '00001', '11110'],
        ['00010', '00110', '01010', '10010', '11111', '00010', '00010'],
        ['11111', '10000', '10000', '11110', '00001', '00001', '11110'],
        ['01110', '10000', '10000', '11110', '10001', '10001', '01110'],
        ['11111', '00001', '00010', '00100', '01000', '01000', '01000'],
        ['01110', '10001', '10001', '01110', '10001', '10001', '01110'],
        ['01110', '10001', '10001', '01111', '00001', '00001', '01110'],
    ];

    public static function issue(string $form): array
    {
        $now = time();
        $challenges = array_filter(
            $_SESSION['account_captcha'] ?? [],
            static fn(array $challenge): bool => $challenge['expires'] > $now
        );
        $id = bin2hex(random_bytes(16));
        $code = (string) random_int(100000, 999999);
        $challenges[$id] = ['code' => $code, 'form' => $form, 'expires' => $now + 300];
        $_SESSION['account_captcha'] = array_slice($challenges, -8, null, true);

        return ['id' => $id, 'image' => 'data:image/png;base64,' . base64_encode(self::image($code))];
    }

    public static function consume(string $form, string $id, string $answer): bool
    {
        $challenge = $_SESSION['account_captcha'][$id] ?? null;
        if ($challenge === null || $challenge['form'] !== $form) {
            return false;
        }

        unset($_SESSION['account_captcha'][$id]);

        return $challenge['expires'] > time() && hash_equals($challenge['code'], $answer);
    }

    private static function image(string $code): string
    {
        $rows = array_fill(0, self::HEIGHT, str_repeat("\xf5", self::WIDTH));
        for ($i = 0; $i < 680; $i++) {
            $rows[random_int(0, self::HEIGHT - 1)][random_int(0, self::WIDTH - 1)] = chr(random_int(155, 225));
        }

        foreach (str_split($code) as $position => $digit) {
            $left = 12 + $position * 28 + random_int(-2, 2);
            $top = random_int(8, 16);
            $slant = random_int(-3, 3) / 10;
            $shade = chr(random_int(20, 75));
            for ($y = 0; $y < 28; $y++) {
                $glyphRow = self::DIGITS[(int) $digit][intdiv($y, 4)];
                $offset = (int) round(($y - 14) * $slant + 2 * sin($y / 5));
                for ($x = 0; $x < 20; $x++) {
                    if ($glyphRow[intdiv($x, 4)] === '1') {
                        $rows[$top + $y][$left + $offset + $x] = $shade;
                    }
                }
            }
        }

        foreach ([13, 27, 40] as $base) {
            $phase = random_int(0, 60);
            for ($x = 0; $x < self::WIDTH; $x++) {
                $y = $base + (int) round(6 * sin(($x + $phase) / 15));
                $rows[$y][$x] = "\x83";
            }
        }

        $pixels = "\x00" . implode("\x00", $rows);

        return "\x89PNG\r\n\x1a\n"
            . self::pngChunk('IHDR', pack('NNCCCCC', self::WIDTH, self::HEIGHT, 8, 0, 0, 0, 0))
            . self::pngChunk('IDAT', gzcompress($pixels))
            . self::pngChunk('IEND', '');
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
