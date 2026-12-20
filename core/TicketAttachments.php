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

        $mime = new \finfo(FILEINFO_MIME_TYPE);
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
            if (!isset(self::MIME_TYPES[$extension]) || $mime->file($file['temp']) !== self::MIME_TYPES[$extension]) {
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
