<?php

namespace VnServer\Controllers\Admin;

final class CustomerController extends AdminController
{
    public function customers(): void
    {
        $this->requireAdminAuth();
        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $page = max(1, min(100000, (int)($_GET['page'] ?? 1)));
        $offset = ($page - 1) * 50;
        $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $customers = $this->db->fetchAll(
            "SELECT u.id, u.username, u.display_name, u.email, u.phone, u.last_vnserver_login_at,
                (SELECT COUNT(*) FROM vn_services s WHERE s.user_id = u.id AND s.status <> 'terminated') AS service_count
             FROM vn_users u WHERE u.last_vnserver_login_at IS NOT NULL
               AND (? = '' OR CAST(u.id AS CHAR) = ? OR u.username LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR u.phone LIKE ? ESCAPE '!')
             ORDER BY u.last_vnserver_login_at DESC, u.id DESC LIMIT 51 OFFSET $offset",
            [$search, ltrim($search, '#'), $like, $like, $like, $like]
        );
        $hasNext = count($customers) > 50;
        $customers = array_slice($customers, 0, 50);
        require dirname(__DIR__, 2) . '/views/admin/customers.php';
    }
}
