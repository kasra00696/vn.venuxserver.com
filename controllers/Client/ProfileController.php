<?php

namespace VnServer\Controllers\Client;

final class ProfileController extends ClientController
{
    public function profile(): void
    {
        $userId = $this->requireAuth();
        $token = $_SESSION['venux_token'] ?? '';
        if ($token !== '') {
            $profile = $this->coreBridge->verifyToken($token);
            if (!empty($profile['success']) && (int)($profile['user']['id'] ?? 0) === $userId) {
                $_SESSION['venux_user']['is_verified'] = $profile['user']['is_verified'] ?? null;
            }
        }
        $currentUser = $_SESSION['venux_user'] ?? [];

        // ایجاد جدول vn_users در صورت عدم وجود جهت ذخیره ایمن تغییرات پروفایل
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vn_users` (
                    `id` BIGINT UNSIGNED NOT NULL,
                    `username` VARCHAR(100) NULL,
                    `display_name` VARCHAR(150) NULL,
                    `email` VARCHAR(191) NULL,
                    `phone` VARCHAR(50) NULL,
                    `password` VARCHAR(255) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // بررسی وجود رکورد کاربر در دیتابیس
            $localUser = $this->db->fetchOne("SELECT * FROM `vn_users` WHERE `id` = ?", [$userId]);
            if ($localUser) {
                if (!empty($localUser['display_name'])) $currentUser['display_name'] = $localUser['display_name'];
                if (!empty($localUser['email'])) $currentUser['email'] = $localUser['email'];
                if (!empty($localUser['phone'])) $currentUser['phone'] = $localUser['phone'];
                if (!empty($localUser['username'])) $currentUser['username'] = $localUser['username'];
                $_SESSION['venux_user'] = array_merge($_SESSION['venux_user'], $currentUser);
            } else {
                $this->db->query("
                    INSERT INTO `vn_users` (`id`, `username`, `display_name`, `email`, `phone`, `created_at`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE `updated_at` = NOW()
                ", [
                    $userId,
                    $currentUser['username'] ?? '',
                    $currentUser['display_name'] ?? '',
                    $currentUser['email'] ?? '',
                    $currentUser['phone'] ?? ''
                ]);
            }
        } catch (\Throwable $t) {
            error_log("Profile sync error: " . $t->getMessage());
        }

        $servicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `user_id` = ? AND `status` = 'active'", [$userId]);
        $ticketsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `user_id` = ? AND `status` != 'closed'", [$userId]);

        $pageTitle = 'مشخصات من و تنظیمات حساب | پرتال مشتریان ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/profile.php';
    }

    /**
     * به‌روزرسانی مشخصات و تغییر رمز عبور کاربر
     */

    public function updateProfile(): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $displayName = trim($_POST['display_name'] ?? '');
        if ($displayName === '' || strlen($displayName) > 150) {
            $_SESSION['flash_error'] = 'نام نمایشی معتبر نیست.';
        } else {
            $this->db->query(
                'INSERT INTO vn_users (id, display_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE display_name = VALUES(display_name)',
                [$userId, $displayName]
            );
            $_SESSION['venux_user']['display_name'] = $displayName;
            $_SESSION['flash_success'] = 'نام نمایشی ذخیره شد.';
        }
        header('Location: /client/profile', true, 303);
        exit;
    }
}
