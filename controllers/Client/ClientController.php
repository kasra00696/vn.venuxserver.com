<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\Database;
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
        $next = $_SERVER['REQUEST_URI'] ?? '/client';
        if (empty($_SESSION['venux_user']['id']) || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            header('Location: /auth/login?next=' . rawurlencode($next));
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
