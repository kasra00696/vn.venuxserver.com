<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\BillingDates;

final class DashboardController extends ClientController
{
    public function dashboard(): void
    {
        $userId = $this->requireAuth();
        $balance = $this->coreBridge->balance($userId);
        if ($balance !== null) $_SESSION['venux_user']['balance_irr'] = $balance;

        $servicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `user_id` = ? AND `status` = 'active'", [$userId]);
        $ticketsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `user_id` = ? AND `status` != 'closed'", [$userId]);
        $unpaidInvoicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_invoices` WHERE `user_id` = ? AND `status` = 'unpaid'", [$userId]);
        $totalInvoicesCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_invoices` WHERE `user_id` = ?", [$userId]);

        $renewalDays = BillingDates::renewalDays($this->db);
        $renewalCutoff = (new \DateTimeImmutable('today'))->modify("+$renewalDays days")->format('Y-m-d');
        $upcoming = $this->db->fetchAll("SELECT id, server_name, next_due_date, COUNT(*) OVER () AS renewal_count FROM vn_services
            WHERE user_id = ? AND is_recurring = 1 AND status IN ('active','suspended')
            AND next_due_date <= ? ORDER BY next_due_date, id LIMIT 5", [$userId, $renewalCutoff]);
        $renewalCount = (int)($upcoming[0]['renewal_count'] ?? 0);
        $recentServices = $this->db->fetchAll("
            SELECT s.*, p.name as product_name, p.category
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.user_id = ? AND s.status <> 'terminated'
            ORDER BY s.id DESC LIMIT 5
        ", [$userId]);

        $recentTickets = $this->db->fetchAll("
            SELECT * FROM `vn_tickets` WHERE `user_id` = ? ORDER BY `updated_at` DESC LIMIT 5
        ", [$userId]);

        $latestNews = $this->db->fetchAll("
            SELECT * FROM `vn_news` WHERE `is_published` = 1 ORDER BY `is_pinned` DESC, `id` DESC LIMIT 3
        ");

        $currentUser = $_SESSION['venux_user'] ?? [];
        require_once dirname(__DIR__, 2) . '/views/client/dashboard.php';
    }

    /**
     * لیست تمام سرویس‌های کاربر
     */
}
