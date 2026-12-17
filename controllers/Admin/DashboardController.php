<?php

namespace VnServer\Controllers\Admin;

final class DashboardController extends AdminController
{
    public function dashboard(): void
    {
        $account = $this->requireAdminAuth(true);
        if ($account['role'] === 'support') {
            header('Location: /admin/tickets', true, 303);
            return;
        }

        $stalled = (new \VnServer\Core\SystemHealth($this->db))->stalled();
        $operations = $this->db->fetchAll("SELECT id FROM vn_services WHERE pending_operation IS NOT NULL ORDER BY id");
        $openCancellations = $this->db->fetchAll("SELECT id FROM vn_services WHERE status = 'terminated'
            AND (JSON_UNQUOTE(JSON_EXTRACT(cancellation, '$.state')) = 'pending'
                OR JSON_UNQUOTE(JSON_EXTRACT(cancellation, '$.manual')) = 'true')");
        $paymentReviews = $this->db->fetchAll("SELECT a.reference, i.service_id, i.invoice_number,
            (i.status <> 'paid' OR BINARY i.core_invoice_num <> BINARY a.reference) AS extra_payment
            FROM vn_renewal_attempts a
            JOIN vn_invoices i ON i.id = a.invoice_id WHERE a.state = 'review' ORDER BY a.checked_at");
        $totalServices     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services`");
        $activeServices    = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `status` = 'active'");
        $pendingOrders     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_orders` WHERE `status` = 'pending_payment' AND COALESCE(delivery_state, '') <> 'payment_expired'");
        $openTickets       = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `status` IN ('open', 'customer_reply')");
        $monthlyRevenueIrr = (int)$this->db->fetchColumn("SELECT SUM(`current_monthly_rate_irr`) FROM `vn_services` WHERE `status` = 'active'");

        $recentOrders = $this->db->fetchAll("
            SELECT o.*, p.name as product_name
            FROM `vn_orders` o
            JOIN `vn_products` p ON o.product_id = p.id
            ORDER BY o.id DESC LIMIT 6
        ");

        $recentTickets = $this->db->fetchAll("
            SELECT * FROM `vn_tickets` ORDER BY `updated_at` DESC LIMIT 6
        ");

        // ۱. تراز مالی و لجر تراکنش‌ها (WHMCS Invoicing)
        $todayRevenueIrr = (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(amount_irr), 0)
            FROM `vn_invoices`
            WHERE `status` = 'paid'
              AND (DATE(`paid_at`) = CURDATE() OR (`paid_at` IS NULL AND DATE(`created_at`) = CURDATE()))
        ");
        $todayRevenueIrr += (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(total_amount_irr), 0)
            FROM `vn_orders`
            WHERE `status` = 'completed'
              AND DATE(`created_at`) = CURDATE()
              AND `id` NOT IN (SELECT `order_id` FROM `vn_invoices` WHERE `order_id` IS NOT NULL AND `status` = 'paid')
        ");

        $thisMonthRevenueIrr = (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(amount_irr), 0)
            FROM `vn_invoices`
            WHERE `status` = 'paid'
              AND (
                  (YEAR(`paid_at`) = YEAR(CURDATE()) AND MONTH(`paid_at`) = MONTH(CURDATE()))
                  OR (`paid_at` IS NULL AND YEAR(`created_at`) = YEAR(CURDATE()) AND MONTH(`created_at`) = MONTH(CURDATE()))
              )
        ");
        $thisMonthRevenueIrr += (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(total_amount_irr), 0)
            FROM `vn_orders`
            WHERE `status` = 'completed'
              AND YEAR(`created_at`) = YEAR(CURDATE()) AND MONTH(`created_at`) = MONTH(CURDATE())
              AND `id` NOT IN (SELECT `order_id` FROM `vn_invoices` WHERE `order_id` IS NOT NULL AND `status` = 'paid')
        ");

        $thisYearRevenueIrr = (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(amount_irr), 0)
            FROM `vn_invoices`
            WHERE `status` = 'paid'
              AND (
                  YEAR(`paid_at`) = YEAR(CURDATE())
                  OR (`paid_at` IS NULL AND YEAR(`created_at`) = YEAR(CURDATE()))
              )
        ");
        $thisYearRevenueIrr += (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(total_amount_irr), 0)
            FROM `vn_orders`
            WHERE `status` = 'completed'
              AND YEAR(`created_at`) = YEAR(CURDATE())
              AND `id` NOT IN (SELECT `order_id` FROM `vn_invoices` WHERE `order_id` IS NOT NULL AND `status` = 'paid')
        ");

        $totalRevenueIrr = (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(amount_irr), 0)
            FROM `vn_invoices`
            WHERE `status` = 'paid'
        ");
        $totalRevenueIrr += (int)$this->db->fetchColumn("
            SELECT COALESCE(SUM(total_amount_irr), 0)
            FROM `vn_orders`
            WHERE `status` = 'completed'
              AND `id` NOT IN (SELECT `order_id` FROM `vn_invoices` WHERE `order_id` IS NOT NULL AND `status` = 'paid')
        ");

        // ۲. داده‌های واقعی نمودار بررسی اجمالی سیستم (System Overview)
        $chartData = $this->getSystemOverviewChartData();

        $adminSlug = $this->adminSlug;
        require_once dirname(__DIR__, 2) . '/views/admin/dashboard.php';
    }

    /**
     * استخراج داده‌های واقعی نمودار بررسی اجمالی سیستم (System Overview)
     */

    private function getSystemOverviewChartData(): array
    {
        // ۱. داده‌های امروز (Today): ۱۲ بازه ۲ ساعته
        $todayLabels = ['00:00', '02:00', '04:00', '06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00', '22:00'];
        $todayOrders = array_fill(0, 12, 0);
        $todayActivated = array_fill(0, 12, 0);
        $todayRevenue = array_fill(0, 12, 0);

        try {
            $ordersToday = $this->db->fetchAll("
                SELECT `created_at`, `status`
                FROM `vn_orders`
                WHERE DATE(`created_at`) = CURDATE()
            ");
            foreach ($ordersToday as $o) {
                $h = (int)date('H', strtotime($o['created_at']));
                $slot = min(11, max(0, (int)floor($h / 2)));
                $todayOrders[$slot]++;
                if ($o['status'] === 'completed') {
                    $todayActivated[$slot]++;
                }
            }

            foreach ($this->dashboardReceipts('today') as $inv) {
                $h = (int)date('H', strtotime($inv['p_time']));
                $slot = min(11, max(0, (int)floor($h / 2)));
                $todayRevenue[$slot] += (int)$inv['amount_irr'];
            }
        } catch (\Throwable $e) {}

        // ۲. داده‌های ۲۸ روز گذشته: ۴ بازه هفتگی
        $monthLabels = ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴'];
        $monthOrders = [0, 0, 0, 0];
        $monthActivated = [0, 0, 0, 0];
        $monthRevenue = [0, 0, 0, 0];

        try {
            $ordersMonth = $this->db->fetchAll("
                SELECT `created_at`, `status`
                FROM `vn_orders`
                WHERE `created_at` >= DATE_SUB(NOW(), INTERVAL 28 DAY)
            ");
            $now = time();
            foreach ($ordersMonth as $o) {
                $diffDays = ($now - strtotime($o['created_at'])) / 86400;
                $idx = 3;
                if ($diffDays >= 21) {
                    $idx = 0; // هفته ۱ (۲۸ الی ۲۱ روز قبل)
                } elseif ($diffDays >= 14) {
                    $idx = 1; // هفته ۲ (۲۱ الی ۱۴ روز قبل)
                } elseif ($diffDays >= 7) {
                    $idx = 2; // هفته ۳ (۱۴ الی ۷ روز قبل)
                }
                $monthOrders[$idx]++;
                if ($o['status'] === 'completed') {
                    $monthActivated[$idx]++;
                }
            }

            foreach ($this->dashboardReceipts('month') as $inv) {
                $diffDays = ($now - strtotime($inv['p_time'])) / 86400;
                $idx = 3;
                if ($diffDays >= 21) {
                    $idx = 0;
                } elseif ($diffDays >= 14) {
                    $idx = 1;
                } elseif ($diffDays >= 7) {
                    $idx = 2;
                }
                $monthRevenue[$idx] += (int)$inv['amount_irr'];
            }
        } catch (\Throwable $e) {}

        // ۳. ماه جاری و ۱۱ ماه قبل، مطابق تقویم گزارش درآمد
        $monthNames = ['ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'];
        $firstMonth = new \DateTimeImmutable('first day of this month midnight');
        $firstMonth = $firstMonth->modify('-11 months');
        $yearLabels = [];
        $monthIndexes = [];
        for ($index = 0; $index < 12; $index++) {
            $month = $firstMonth->modify("+$index months");
            $yearLabels[] = $monthNames[(int)$month->format('n') - 1];
            $monthIndexes[$month->format('Y-m')] = $index;
        }
        $yearOrders = array_fill(0, 12, 0);
        $yearActivated = array_fill(0, 12, 0);
        $yearRevenue = array_fill(0, 12, 0);

        try {
            $yearStart = $firstMonth->format('Y-m-d H:i:s');
            $ordersYear = $this->db->fetchAll("
                SELECT `created_at`, `status`
                FROM `vn_orders`
                WHERE `created_at` >= ? AND `created_at` <= NOW()
            ", [$yearStart]);
            foreach ($ordersYear as $o) {
                $index = $monthIndexes[substr($o['created_at'], 0, 7)];
                $yearOrders[$index]++;
                if ($o['status'] === 'completed') {
                    $yearActivated[$index]++;
                }
            }

            foreach ($this->dashboardReceipts('year', $yearStart) as $inv) {
                $index = $monthIndexes[substr($inv['p_time'], 0, 7)];
                $yearRevenue[$index] += (int)$inv['amount_irr'];
            }
        } catch (\Throwable $e) {}

        return [
            'today' => [
                'labels'    => $todayLabels,
                'orders'    => $todayOrders,
                'activated' => $todayActivated,
                'revenue'   => array_map(static fn (int $amount) => $amount / 10000, $todayRevenue),
            ],
            'month' => [
                'labels'    => $monthLabels,
                'orders'    => $monthOrders,
                'activated' => $monthActivated,
                'revenue'   => array_map(static fn (int $amount) => $amount / 10000, $monthRevenue),
            ],
            'year' => [
                'labels'    => $yearLabels,
                'orders'    => $yearOrders,
                'activated' => $yearActivated,
                'revenue'   => array_map(static fn (int $amount) => $amount / 10000, $yearRevenue),
            ],
        ];
    }

    private function dashboardReceipts(string $period, ?string $yearStart = null): array
    {
        $start = match ($period) {
            'today' => 'CURDATE()',
            'month' => 'DATE_SUB(NOW(), INTERVAL 28 DAY)',
            'year' => '?',
        };
        $params = $period === 'year' ? [$yearStart, $yearStart] : [];

        return $this->db->fetchAll("
            SELECT COALESCE(i.paid_at, i.created_at) AS p_time, i.amount_irr
            FROM vn_invoices i
            WHERE i.status = 'paid' AND COALESCE(i.paid_at, i.created_at) BETWEEN $start AND NOW()
            UNION ALL
            SELECT o.created_at, o.total_amount_irr
            FROM vn_orders o
            WHERE o.status = 'completed' AND o.created_at BETWEEN $start AND NOW()
              AND NOT EXISTS (
                  SELECT 1 FROM vn_invoices i WHERE i.order_id = o.id AND i.status = 'paid'
              )
        ", $params);
    }

    /**
     * مدیریت نرخ‌های روز منابع سخت‌افزاری و تمپلیت‌های قیمت‌گذاری
     */
}
