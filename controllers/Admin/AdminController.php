<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\Database;
use VnServer\Core\PricingEngine;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Core\StaffAccess;

abstract class AdminController
{
    protected Database $db;
    protected PricingEngine $pricingEngine;
    protected VenuxCoreBridge $coreBridge;
    protected string $adminSlug;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pricingEngine = new PricingEngine();
        $this->coreBridge = new VenuxCoreBridge();
        $this->adminSlug = 'admin';
    }

    /**
     * دروازه احراز هویت امنیتی ادمین (PIN Security Gate)
     */

    protected function requireAdminAuth(bool $allowSupport = false): array
    {
        $account = StaffAccess::account();
        if (!$account || $account['must_change_password']) {
            header('Location: /admin/' . ($account ? 'accounts' : 'login'), true, 303);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \VnServer\Core\Csrf::check();
        }
        if (!$allowSupport && $account['role'] !== 'full') {
            http_response_code(403);
            exit('دسترسی به این بخش مجاز نیست.');
        }
        return $account;
    }

    /**
     * صفحه ورود اختصاصی و مخفی ادمین با گذرواژه امنیتی
     */
}
