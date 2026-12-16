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
}
