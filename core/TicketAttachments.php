<?php

namespace VnServer\Core;

final class TicketAttachments
{
    public const CUSTOMER_MAX_FILES = 3;
    public const CUSTOMER_MAX_BYTES = 5 * 1024 * 1024;
    private const DIRECTORY = __DIR__ . '/../uploads/tickets/';
    private const MIME_TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'pdf' => 'application/pdf', 'txt' => 'text/plain', 'log' => 'text/plain',
        'zip' => 'application/zip',
    ];

    public static function accept(): string
    {
        return '.' . implode(',.', array_keys(self::MIME_TYPES));
    }

    public static function uploadLimit(bool $staff): int
    {
        $serverLimit = self::iniBytes('upload_max_filesize');
        if ($staff) {
            return max(0, $serverLimit);
        }
        return $serverLimit > 0 ? min($serverLimit, self::CUSTOMER_MAX_BYTES) : self::CUSTOMER_MAX_BYTES;
    }

    public static function postLimit(): int
    {
        return self::iniBytes('post_max_size');
    }

    public static function checkPostSize(): void
    {
        $limit = self::postLimit();
        if ($limit > 0 && !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
            http_response_code(413);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('حجم کل درخواست از سقف بارگذاری سرور بیشتر است. فایل‌های کمتری یا فایل‌های کوچک‌تری انتخاب کنید و دوباره بفرستید.');
        }
    }

    private static function iniBytes(string $setting): int
    {
        $value = trim((string)ini_get($setting));
        if (function_exists('ini_parse_quantity')) {
            return ini_parse_quantity($value);
        }
        return (int)$value * match (strtolower(substr($value, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };
    }

    public static function store(bool $staff = false): array
    {
        $upload = $_FILES['attachments'] ?? $_FILES['attachment'] ?? [];
        $files = [];
        foreach ((array)($upload['error'] ?? []) as $key => $error) {
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            $files[] = [
                'error' => $error,
                'name' => ((array)($upload['name'] ?? []))[$key] ?? null,
                'temp' => ((array)($upload['tmp_name'] ?? []))[$key] ?? null,
                'size' => ((array)($upload['size'] ?? []))[$key] ?? null,
            ];
        }

        $expected = $_POST['attachment_count'] ?? '';
        if ($expected !== '' && (string)count($files) !== $expected) {
            throw new \DomainException('همهٔ فایل‌ها دریافت نشدند. تعداد یا حجم فایل‌ها را کمتر کنید و دوباره بفرستید.');
        }
        if (!$staff && count($files) > self::CUSTOMER_MAX_FILES) {
            throw new \DomainException('برای هر پیام حداکثر ۳ فایل می‌توانید پیوست کنید.');
        }
        if (!$files) return [];

        $mime = class_exists(\finfo::class) ? new \finfo(FILEINFO_MIME_TYPE) : null;
        foreach ($files as &$file) {
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                throw new \DomainException('حجم یکی از فایل‌ها از سقف بارگذاری سرور بیشتر است.');
            }
            if ($file['error'] !== UPLOAD_ERR_OK || !is_string($file['name']) ||
                !is_string($file['temp']) || !is_uploaded_file($file['temp']) ||
                !is_int($file['size']) || $file['size'] < 1) {
                throw new \DomainException('بارگذاری یکی از فایل‌ها کامل نشد. نوع و حجم فایل را بررسی کنید.');
            }
            if (!$staff && $file['size'] > self::CUSTOMER_MAX_BYTES) {
                throw new \DomainException('حجم هر پیوست می‌تواند حداکثر ۵ مگابایت باشد.');
            }
            $name = basename(str_replace('\\', '/', $file['name']));
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $expectedMime = self::MIME_TYPES[$extension] ?? null;
            if ($expectedMime === null || !self::matchesType($file['temp'], $expectedMime, $mime)) {
                throw new \DomainException('نوع یکی از فایل‌های پیوست پشتیبانی نمی‌شود.');
            }
            $file['stored'] = 'att_' . bin2hex(random_bytes(16)) . '.' . $extension;
            $file['label'] = trim(preg_replace('/[\x00-\x1f\x7f]/', '', $name));
        }
        unset($file);

        if (!is_dir(self::DIRECTORY) && !@mkdir(self::DIRECTORY, 0750, true) && !is_dir(self::DIRECTORY)) {
            throw new \RuntimeException('Ticket attachment directory unavailable');
        }

        $stored = [];
        try {
            foreach ($files as $file) {
                if (!move_uploaded_file($file['temp'], self::DIRECTORY . $file['stored'])) {
                    throw new \RuntimeException('Ticket attachment could not be saved');
                }
                $stored[] = ['file' => $file['stored'], 'label' => $file['label']];
            }
        } catch (\Throwable $error) {
            self::delete($stored);
            throw $error;
        }
        return $stored;
    }

    private static function matchesType(string $path, string $mime, ?\finfo $fileInfo): bool
    {
        if ($fileInfo !== null) {
            return $fileInfo->file($path) === $mime;
        }
        if (str_starts_with($mime, 'image/')) {
            return (@getimagesize($path)['mime'] ?? null) === $mime;
        }

        $sample = file_get_contents($path, false, null, 0, 8192);
        if ($sample === false) {
            return false;
        }
        if ($mime === 'text/plain' && strlen($sample) === 8192 && filesize($path) > 8192) {
            $sample = preg_replace('/[\xC2-\xF4][\x80-\xBF]{0,2}$/D', '', $sample);
        }
        return match ($mime) {
            'application/pdf' => preg_match('/^%PDF-[12]\.\d(?:\r|\n)/', $sample) === 1,
            'application/zip' => self::isZip($path, $sample),
            'text/plain' => preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $sample) === 0
                && preg_match('//u', $sample) === 1,
            default => false,
        };
    }

    private static function isZip(string $path, string $sample): bool
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::RDONLY | \ZipArchive::CHECKCONS) !== true) {
                return false;
            }
            $zip->close();
            return true;
        }
        if (!str_starts_with($sample, "PK\x03\x04") && !str_starts_with($sample, "PK\x05\x06")) {
            return false;
        }
        // The end record is within the last 22 bytes plus a ZIP comment of up to 65,535 bytes.
        $tail = file_get_contents($path, false, null, max(0, filesize($path) - 65557));
        if ($tail === false || ($end = strrpos($tail, "PK\x05\x06")) === false || strlen($tail) - $end < 22) {
            return false;
        }
        $commentLength = unpack('vlength', $tail, $end + 20)['length'];
        return strlen($tail) - $end === 22 + $commentLength;
    }

    public static function delete(array $files): void
    {
        foreach ($files as $file) {
            @unlink(self::DIRECTORY . $file['file']);
        }
    }

    public static function encode(array $files): ?string
    {
        return $files ? json_encode($files, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) : null;
    }

    public static function forReply(array $reply): array
    {
        $files = [];
        $legacy = basename($reply['attachment_path'] ?? '');
        if (self::validFilename($legacy)) {
            $files[] = ['file' => $legacy, 'label' => null];
        }
        foreach ((array)json_decode($reply['attachments'] ?? '[]', true) as $file) {
            if (is_string($file['file'] ?? null) && self::validFilename($file['file']) && is_string($file['label'] ?? null)) {
                $files[] = $file;
            }
        }
        return $files;
    }

    public static function download(array $file): void
    {
        $path = self::DIRECTORY . $file['file'];
        if (!is_file($path) || is_link($path)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="' . $file['file'] . '"; filename*=UTF-8\'\'' .
            rawurlencode($file['label'] ?? $file['file']));
        readfile($path);
    }

    private static function validFilename(string $name): bool
    {
        return preg_match('/^att_[a-f0-9_]+\.[a-z]+$/D', $name) === 1;
    }
}
