<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\Database;
use VnServer\Core\Router;
use VnServer\Core\VenuxCoreBridge;

abstract class ClientController
{
    protected Database $db;
    protected VenuxCoreBridge $coreBridge;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->coreBridge = new VenuxCoreBridge();
    }

    /**
     * بررسی احراز هویت مشتری
     */

    protected function requireAuth(): int
    {
        if (empty($_SESSION['venux_user']['id']) || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            if (Router::isJsonRequest()) {
                Router::json(['success' => false, 'message' => 'برای ادامه دوباره وارد حساب شوید.'], 401);
            }
            $next = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
                ? ($_SERVER['REQUEST_URI'] ?? '/client') : '/client';
            header('Location: /auth/login?next=' . rawurlencode($next), true, 303);
            exit;
        }
        return (int)$_SESSION['venux_user']['id'];
    }

    protected function formValue(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    protected static function asciiDigits(string $value): string
    {
        return strtr($value, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
    }
}
