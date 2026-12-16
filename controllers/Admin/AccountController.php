<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\StaffAccess;

final class AccountController extends AdminController
{
    public function loginGate(): void
    {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \VnServer\Core\Csrf::check();
            $username = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $attempts = array_values(array_filter($_SESSION['admin_login_attempts'] ?? [], static fn(int $at): bool => $at > time() - 300));
            if (count($attempts) >= 5) {
                $error = 'تعداد تلاش‌ها زیاد است. چند دقیقهٔ دیگر دوباره امتحان کنید.';
            } elseif (strlen($password) <= 72 && (new \VnServer\Core\StaffAccess($this->db))->authenticate($username, $password, is_string($_POST['otp'] ?? null) ? trim($_POST['otp']) : '')) {
                unset($_SESSION['admin_login_attempts']);
                header('Location: /admin', true, 303);
                exit;
            } else {
                $_SESSION['admin_login_attempts'] = [...$attempts, time()];
                $error = 'نام کاربری یا رمز عبور اشتباه است.';
            }
        }

        require_once dirname(__DIR__, 2) . '/views/admin/login.php';
        exit;
    }

    /**
     * خروج امن از پنل مدیریت
     */

    public function accounts(): void
    {
        $account = StaffAccess::account();
        if (!$account) {
            header('Location: /admin/login', true, 303);
            exit;
        }
        if ($account['role'] !== 'full') {
            http_response_code(403);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \VnServer\Core\Csrf::check();
            try {
                $staff = new StaffAccess($this->db);
                $id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($id === false) {
                    throw new \DomainException('شناسهٔ مدیر معتبر نیست.');
                }
                if (($_POST['action'] ?? '') === 'delete') {
                    $staff->delete($id, $account);
                    $_SESSION['flash_success'] = 'حساب مدیر حذف شد.';
                } else {
                    $username = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
                    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                    $staff->save($id, $username, $password, $account, $_POST);
                    $_SESSION['flash_success'] = 'حساب مدیر ذخیره شد.';
                }
            } catch (\DomainException $error) {
                $_SESSION['flash_error'] = $error->getMessage();
            }
            header('Location: /admin/accounts', true, 303);
            exit;
        }
        $accounts = $account['must_change_password'] ? [$account]
            : $this->db->fetchAll('SELECT id, username, `role`, department_ids, is_active FROM vn_admin_users ORDER BY username');
        $departments = $account['must_change_password'] ? []
            : $this->db->fetchAll('SELECT id, name FROM vn_ticket_departments ORDER BY sort_order, id');
        $adminSlug = 'admin';
        require dirname(__DIR__, 2) . '/views/admin/accounts.php';
    }

    public function logout(): void
    {
        \VnServer\Core\Csrf::check();
        unset($_SESSION['vn_local_admin']);
        session_regenerate_id(true);
        header('Location: /');
        exit;
    }

    /**
     * پیشخوان اصلی ادمین
     */
}
