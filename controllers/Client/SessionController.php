<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\ClientSessions;
use VnServer\Core\Csrf;

final class SessionController extends ClientController
{
    public function sessions(): void
    {
        $userId = $this->requireAuth();
        $sessions = (new ClientSessions($this->db))->activeFor($userId);
        $currentSessionId = ClientSessions::currentId();
        $pageTitle = 'نشست‌های حساب | پرتال مشتریان ونوکس';
        require dirname(__DIR__, 2) . '/views/client/sessions.php';
    }

    public function revoke(): void
    {
        $userId = $this->requireAuth();
        Csrf::check();
        $id = filter_var($this->formValue('session_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false && $id !== ClientSessions::currentId() && (new ClientSessions($this->db))->revoke($userId, $id)) {
            $_SESSION['flash_success'] = 'نشست موردنظر پایان یافت.';
        } else {
            $_SESSION['flash_error'] = 'نشست موردنظر برای خروج در دسترس نیست.';
        }
        header('Location: /client/sessions', true, 303);
    }
}
