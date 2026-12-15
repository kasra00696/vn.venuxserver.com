<?php
/**
 * vnserver - Master Administrator Controller (Secure & Hidden Engine)
 * پنل مدیریت مرکزی با آدرس کاملاً اختصاصی، مخفی و درگاه امنیتی چندمرحله‌ای
 */

namespace VnServer\Controllers;

use VnServer\Core\Database;
use VnServer\Core\AdminServiceSettings;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\PageWindow;
use VnServer\Core\PricingEngine;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Core\Router;
use VnServer\Core\StaffAccess;

class AdminController
{
    private Database $db;
    private PricingEngine $pricingEngine;
    private VenuxCoreBridge $coreBridge;
    private string $adminSlug;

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
    private function requireAdminAuth(bool $allowSupport = false): array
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

        require_once dirname(__DIR__) . '/views/admin/login.php';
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
        require dirname(__DIR__) . '/views/admin/accounts.php';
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
    public function dashboard(): void
    {
        $account = $this->requireAdminAuth(true);
        if ($account['role'] === 'support') {
            header('Location: /admin/tickets', true, 303);
            return;
        }

        $stalled = (new \VnServer\Core\SystemHealth($this->db))->stalled();
        $operations = $this->db->fetchAll("SELECT id FROM vn_services WHERE pending_operation IS NOT NULL ORDER BY id");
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
        require_once dirname(__DIR__) . '/views/admin/dashboard.php';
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
    public function rates(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $rates = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` ORDER BY `id` ASC");
        $pricingTemplates = $this->db->fetchAll("
            SELECT t.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.pricing_template_id = t.id) as products_count 
            FROM `vn_pricing_templates` t 
            ORDER BY t.sort_order ASC, t.id ASC
        ");

        require_once dirname(__DIR__) . '/views/admin/rates.php';
    }

    public function updateRates(): void
    {
        $this->requireAdminAuth();
        $rates = $_POST['rates'] ?? [];
        foreach (is_array($rates) ? $rates : [] as $key => $rateData) {
            $monthlyIrr = (int)($rateData['rate_monthly_irr'] ?? 0);
            $minVal     = (int)($rateData['min_value'] ?? 1);
            $maxVal     = (int)($rateData['max_value'] ?? 128);
            $stepVal    = (int)($rateData['step_value'] ?? 1);

            if ($monthlyIrr < 0 || $minVal < 0 || $maxVal < $minVal || $stepVal < 1) {
                $_SESSION['flash_error'] = 'نرخ، محدوده یا گام منبع معتبر نیست.';
                header('Location: /' . $this->adminSlug . '/rates', true, 303);
                exit;
            }
            $this->db->update('vn_resource_rates', [
                'rate_monthly_irr' => $monthlyIrr,
                'min_value'        => $minVal,
                'max_value'        => $maxVal,
                'step_value'       => $stepVal
            ], '`resource_key` = ?', [$key]);
        }

        $_SESSION['flash_success'] = 'نرخ‌های روز منابع با موفقیت به‌روزرسانی شدند.';
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=rates' : '/' . $this->adminSlug . '/rates';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * ثبت و ویرایش تمپلیت قیمت‌گذاری و نرخ منابع (Pricing Template)
     */
    public function savePricingTemplate(): void
    {
        $this->requireAdminAuth();
        $id              = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name            = trim($_POST['name'] ?? '');
        $slug            = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug            = trim($slug, '-');
        $description     = trim($_POST['description'] ?? '');
        $isFree          = !empty($_POST['is_free']) ? 1 : 0;

        // نرخ منابع سخت‌افزاری (هسته پردازنده، رم، دیسک، آی‌پی، هزینه پایه)
        $rateCpuCoreIrr  = $isFree ? 0 : (int)($_POST['rate_cpu_core_irr'] ?? 0);
        $rateRamGbIrr    = $isFree ? 0 : (int)($_POST['rate_ram_gb_irr'] ?? 0);
        $rateDiskNvmeIrr = $isFree ? 0 : (int)($_POST['rate_disk_nvme_irr'] ?? 0);
        $rateDiskSsdIrr  = $isFree ? 0 : (int)($_POST['rate_disk_ssd_irr'] ?? 0);
        $rateExtraIpIrr  = $isFree ? 0 : (int)($_POST['rate_extra_ip_irr'] ?? 0);
        $baseFeeIrr      = $isFree ? 0 : (int)($_POST['base_fee_irr'] ?? 0);

        $sortOrder       = (int)($_POST['sort_order'] ?? 0);
        $isActive        = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name)) {
            $_SESSION['flash_error'] = 'نام نمایشی تمپلیت الزامی است.';
            header('Location: /' . $this->adminSlug . '/rates');
            exit;
        }

        $data = [
            'name'               => $name,
            'slug'               => $slug,
            'description'        => $description,
            'is_free'            => $isFree,
            'rate_cpu_core_irr'  => $rateCpuCoreIrr,
            'rate_ram_gb_irr'    => $rateRamGbIrr,
            'rate_disk_nvme_irr' => $rateDiskNvmeIrr,
            'rate_disk_ssd_irr'  => $rateDiskSsdIrr,
            'rate_extra_ip_irr'  => $rateExtraIpIrr,
            'base_fee_irr'       => $baseFeeIrr,
            'sort_order'         => $sortOrder,
            'is_active'          => $isActive
        ];

        if ($id) {
            $this->db->update('vn_pricing_templates', $data, 'id = ?', [$id]);

            // همگام‌سازی فوری قیمت محصولات متصل به این تمپلیت بر اساس فرمول نرخ منابع
            $connectedProducts = $this->db->fetchAll("SELECT id, default_cpu, default_ram_gb, default_disk_gb, default_ips, disk_type FROM `vn_products` WHERE `pricing_template_id` = ? AND `pricing_type` = 'template'", [$id]);
            foreach ($connectedProducts as $p) {
                if ($isFree) {
                    $this->db->update('vn_products', [
                        'is_free'              => 1,
                        'price_monthly_irr'    => 0,
                        'price_quarterly_irr'  => 0,
                        'price_semiannual_irr' => 0,
                        'price_annual_irr'     => 0,
                        'base_price_irr'       => 0
                    ], 'id = ?', [$p['id']]);
                } else {
                    $costCpu  = (int)$p['default_cpu'] * $rateCpuCoreIrr;
                    $costRam  = (int)$p['default_ram_gb'] * $rateRamGbIrr;
                    $diskRate = ($p['disk_type'] === 'ssd') ? $rateDiskSsdIrr : $rateDiskNvmeIrr;
                    $costDisk = (int)$p['default_disk_gb'] * $diskRate;
                    $extraIps = max(0, (int)$p['default_ips'] - 1);
                    $costIp   = $extraIps * $rateExtraIpIrr;

                    $m = $baseFeeIrr + $costCpu + $costRam + $costDisk + $costIp;
                    $m = \VnServer\Core\PricingEngine::wholeToman($m);
                    $q = $m * 3 - \VnServer\Core\PricingEngine::cycleDiscount($m * 3, 5);
                    $s = $m * 6 - \VnServer\Core\PricingEngine::cycleDiscount($m * 6, 10);
                    $a = $m * 12 - \VnServer\Core\PricingEngine::cycleDiscount($m * 12, 15);

                    $this->db->update('vn_products', [
                        'is_free'              => 0,
                        'price_monthly_irr'    => $m,
                        'price_quarterly_irr'  => $q,
                        'price_semiannual_irr' => $s,
                        'price_annual_irr'     => $a,
                        'base_price_irr'       => $m
                    ], 'id = ?', [$p['id']]);
                }
            }

            $_SESSION['flash_success'] = "تمپلیت نرخ منابع '{$name}' به‌روزرسانی شد و محصولات متصل همگام شدند.";
        } else {
            $this->db->insert('vn_pricing_templates', $data);
            $_SESSION['flash_success'] = "تمپلیت نرخ منابع '{$name}' با موفقیت تعریف گردید.";
        }

        header('Location: /' . $this->adminSlug . '/rates');
        exit;
    }

    /**
     * حذف تمپلیت قیمت‌گذاری
     */
    public function deletePricingTemplate(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $references = (int)$this->db->fetchColumn(
                'SELECT (SELECT COUNT(*) FROM vn_products WHERE pricing_template_id = ?) +
                        (SELECT COUNT(*) FROM vn_product_groups WHERE custom_pricing_template_id = ?)',
                [$id, $id]
            );
            if ($references) {
                $_SESSION['flash_error'] = 'ابتدا قالب قیمت جایگزین را برای محصولات و گروه‌ها تعیین کنید.';
            } else {
                $this->db->delete('vn_pricing_templates', 'id = ?', [$id]);
                $_SESSION['flash_success'] = 'قالب قیمت حذف شد.';
            }
        }
        header('Location: /' . $this->adminSlug . '/rates');
        exit;
    }

    /**
     * مدیریت پلن‌ها و محصولات
     */
    public function products(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $products = $this->db->fetchAll("
            SELECT p.*, g.name as group_name, g.slug as group_slug, s.name as server_name, t.name as template_name
            FROM `vn_products` p 
            LEFT JOIN `vn_product_groups` g ON p.group_id = g.id 
            LEFT JOIN `vn_module_servers` s ON p.server_id = s.id 
            LEFT JOIN `vn_pricing_templates` t ON p.pricing_template_id = t.id
            ORDER BY p.sort_order ASC, p.id ASC
        ");

        $groups = $this->db->fetchAll("
            SELECT g.*, 
                   (SELECT COUNT(*) FROM `vn_products` p WHERE p.group_id = g.id) as products_count,
                   t.name as custom_template_name
            FROM `vn_product_groups` g 
            LEFT JOIN `vn_pricing_templates` t ON g.custom_pricing_template_id = t.id
            ORDER BY g.sort_order ASC, g.id ASC
        ");

        $pricingTemplates = $this->db->fetchAll("
            SELECT t.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.pricing_template_id = t.id) as products_count 
            FROM `vn_pricing_templates` t 
            ORDER BY t.sort_order ASC, t.id ASC
        ");

        $servers = $this->db->fetchAll("
            SELECT id, name, module, hostname, status 
            FROM `vn_module_servers` 
            ORDER BY id ASC
        ");

        $rates = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` ORDER BY `id` ASC");

        require_once dirname(__DIR__) . '/views/admin/products.php';
    }

    public function saveProduct(): void
    {
        $this->requireAdminAuth();
        $fail = function (string $message, int $status = 422): never {
            if (Router::isJsonRequest()) {
                Router::json(['success' => false, 'message' => $message], $status);
            }
            $_SESSION['flash_error'] = $message;
            header('Location: /' . $this->adminSlug . '/products', true, 303);
            exit;
        };
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $groupId     = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $category    = $_POST['category'] ?? 'cloudvps';
        $module      = $_POST['module'] ?? \VnServer\Core\ModuleRegistry::DEFAULT_MODULE;
        $serverId    = !empty($_POST['server_id']) ? (int)$_POST['server_id'] : null;
        $pricingType = $_POST['pricing_type'] ?? 'manual'; // template vs manual
        $pricingTemplateId = !empty($_POST['pricing_template_id']) ? (int)$_POST['pricing_template_id'] : null;
        $isFree = !empty($_POST['is_free']) ? 1 : 0;
        if ($isFree) {
            $pricingType = 'manual';
            $pricingTemplateId = null;
        }

        $cpu         = (int)($_POST['default_cpu'] ?? 2);
        $ram         = (int)($_POST['default_ram_gb'] ?? 4);
        $disk        = (int)($_POST['default_disk_gb'] ?? 40);
        $ips         = (int)($_POST['default_ips'] ?? 1);
        $diskType    = $_POST['disk_type'] ?? 'nvme';
        $description = trim($_POST['description'] ?? '');

        // قیمت‌گذاری
        $priceMonthly    = (int)($_POST['price_monthly_irr'] ?? 0);
        $priceQuarterly  = (int)($_POST['price_quarterly_irr'] ?? 0);
        $priceSemiannual = (int)($_POST['price_semiannual_irr'] ?? 0);
        $priceAnnual     = (int)($_POST['price_annual_irr'] ?? 0);
        $priceOnetime    = (int)($_POST['price_onetime_irr'] ?? 0);
        $isOnetime       = !empty($_POST['is_onetime']) ? 1 : 0;
        $basePrice       = (int)($_POST['base_price_irr'] ?? 0);

        if ($isFree) {
            $priceMonthly = $priceQuarterly = $priceSemiannual = $priceAnnual = $priceOnetime = $basePrice = 0;
        } elseif ($pricingType === 'template' && $pricingTemplateId > 0) {
            $tmpl = $this->db->fetchOne("SELECT * FROM `vn_pricing_templates` WHERE `id` = ?", [$pricingTemplateId]);
            if ($tmpl) {
                if (!empty($tmpl['is_free'])) {
                    $isFree = 1;
                    $priceMonthly = $priceQuarterly = $priceSemiannual = $priceAnnual = $priceOnetime = $basePrice = 0;
                } else {
                    $rateCpu  = (int)($tmpl['rate_cpu_core_irr'] ?? 0);
                    $rateRam  = (int)($tmpl['rate_ram_gb_irr'] ?? 0);
                    $diskRate = ($diskType === 'ssd') ? (int)($tmpl['rate_disk_ssd_irr'] ?? 0) : (int)($tmpl['rate_disk_nvme_irr'] ?? 0);
                    $rateIp   = (int)($tmpl['rate_extra_ip_irr'] ?? 0);
                    $baseFee  = (int)($tmpl['base_fee_irr'] ?? 0);

                    $costCpu  = $cpu * $rateCpu;
                    $costRam  = $ram * $rateRam;
                    $costDisk = $disk * $diskRate;
                    $extraIps = max(0, $ips - 1);
                    $costIp   = $extraIps * $rateIp;

                    $priceMonthly    = $baseFee + $costCpu + $costRam + $costDisk + $costIp;
                    $priceQuarterly  = (int)floor($priceMonthly * 3 * 0.95);
                    $priceSemiannual = (int)floor($priceMonthly * 6 * 0.90);
                    $priceAnnual     = (int)floor($priceMonthly * 12 * 0.85);
                    $basePrice       = $priceMonthly;
                }
            }
        } else {
            $pricingTemplateId = null;
            $basePrice = $isOnetime ? $priceOnetime : $priceMonthly;
        }

        $pricingMode = ($pricingType === 'template') ? 'resource_formula' : 'fixed';

        // تنظیمات اختصاصی ماژول
        $registry = new \VnServer\Core\ModuleRegistry($this->db);
        $moduleAdmin = $registry->admin($module);
        if (!$moduleAdmin) $fail('ماژول محصول معتبر نیست.');
        $moduleConfig = $moduleAdmin->config($fail);

        $targetProduct = ['module' => $module, 'server_id' => $serverId];
        $target = $registry->target($targetProduct);
        if ($name === '' || strlen($name) > 150) {
            $fail('نام محصول الزامی است و نباید از ۱۵۰ بایت بیشتر باشد.');
        }
        if (!preg_match('/^[a-z0-9_-]{1,100}$/iD', $slug)) {
            $fail('شناسهٔ یکتا باید شامل حروف انگلیسی، عدد، خط تیره یا زیرخط باشد.');
        }
        if ($this->db->fetchOne('SELECT id FROM vn_products WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $fail('این شناسهٔ یکتا قبلاً برای محصول دیگری ثبت شده است.');
        }
        if (!in_array($diskType, ['nvme', 'ssd'], true) || min($cpu, $ram, $disk, $ips) < 1) {
            $fail('نوع دیسک و مقادیر پردازنده، حافظه، دیسک و تعداد IP را بررسی کنید.');
        }
        if ($groupId && !$this->db->fetchOne('SELECT id FROM vn_product_groups WHERE id = ?', [$groupId])) {
            $fail('گروه انتخاب‌شده دیگر وجود ندارد.');
        }
        if (isset($_POST['is_active'])) {
            if (!$target || !$registry->driver($target)) {
                $fail('برای پلن فعال، یک نود معتبر و سازگار با ماژول انتخاب کنید.');
            }
            if (!$isFree && $pricingType === 'template' && !$this->db->fetchOne(
                'SELECT id FROM vn_pricing_templates WHERE id = ? AND is_active = 1', [$pricingTemplateId]
            )) {
                $fail('یک تمپلیت قیمت‌گذاری فعال انتخاب کنید.');
            }
            if (!$isFree && ($isOnetime ? $priceOnetime : $priceMonthly) < 10000) {
                $fail('قیمت پایهٔ پلن فعال باید حداقل ۱٬۰۰۰ تومان باشد یا پلن را رایگان کنید.');
            }
            try {
                $moduleConfig = $moduleAdmin->activate($moduleConfig, $registry->driver($target), $fail);
            } catch (\DomainException $error) {
                $fail($error->getMessage());
            }
        }

        $featuresRaw = $_POST['features_raw'] ?? '';
        $features = array_filter(array_map('trim', explode("\n", $featuresRaw)));

        $data = [
            'name'                 => $name,
            'slug'                 => $slug,
            'group_id'             => $groupId,
            'pricing_template_id'  => $pricingTemplateId,
            'is_free'              => $isFree,
            'category'             => $category,
            'module'               => $module,
            'server_id'            => $serverId,
            'pricing_type'         => $pricingType,
            'pricing_mode'         => $pricingMode,
            'base_price_irr'       => $basePrice,
            'price_monthly_irr'    => $priceMonthly,
            'price_quarterly_irr'  => $priceQuarterly,
            'price_semiannual_irr' => $priceSemiannual,
            'price_annual_irr'     => $priceAnnual,
            'price_onetime_irr'    => $priceOnetime,
            'is_onetime'           => $isOnetime,
            'default_cpu'          => $cpu,
            'default_ram_gb'       => $ram,
            'default_disk_gb'      => $disk,
            'default_ips'          => $ips,
            'disk_type'            => $diskType,
            'module_config'        => !empty($moduleConfig) ? json_encode($moduleConfig, JSON_UNESCAPED_UNICODE) : null,
            'features'             => !empty($features) ? json_encode(array_values($features), JSON_UNESCAPED_UNICODE) : null,
            'description'          => $description,
            'sort_order'           => (int)($_POST['sort_order'] ?? 0),
            'is_active'            => isset($_POST['is_active']) ? 1 : 0
        ];

        try {
            if ($id) {
                $this->db->update('vn_products', $data, 'id = ?', [$id]);
                $_SESSION['flash_success'] = "پلن '{$name}' با موفقیت ویرایش شد.";
            } else {
                $this->db->insert('vn_products', $data);
                $_SESSION['flash_success'] = "پلن جدید '{$name}' با موفقیت ایجاد گردید.";
            }
        } catch (\PDOException $error) {
            if ((int)($error->errorInfo[1] ?? 0) === 1062) {
                $fail('این شناسهٔ یکتا قبلاً ثبت شده است.', 409);
            }
            error_log('Product save failed: SQLSTATE ' . $error->getCode());
            $fail('ذخیرهٔ محصول در دیتابیس انجام نشد.', 500);
        }

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products';
        if (Router::isJsonRequest()) {
            Router::json(['success' => true, 'redirect' => $redirectUrl]);
        }
        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    public function deleteProduct(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);

        $activeServices = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `product_id` = ?", [$id]);
        if ($activeServices > 0) {
            $_SESSION['flash_error'] = "امکان حذف این محصول وجود ندارد؛ زیرا تعداد {$activeServices} سرور فعال متصل به آن در دیتابیس ثبت شده است.";
        } else {
            $this->db->delete('vn_products', 'id = ?', [$id]);
            $_SESSION['flash_success'] = 'پلن با موفقیت حذف شد.';
        }

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function saveGroup(): void
    {
        $this->requireAdminAuth();
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $headline    = trim($_POST['headline'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon        = trim($_POST['icon'] ?? 'server');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        $data = [
            'name'                       => $name,
            'slug'                       => $slug,
            'headline'                   => $headline,
            'description'                => $description,
            'allow_custom_specs'         => !empty($_POST['allow_custom_specs']) ? 1 : 0,
            'custom_pricing_template_id' => !empty($_POST['custom_pricing_template_id']) ? (int)$_POST['custom_pricing_template_id'] : null,
            'module'                     => trim($_POST['module'] ?? \VnServer\Core\ModuleRegistry::DEFAULT_MODULE),
            'server_id'                  => !empty($_POST['server_id']) ? (int)$_POST['server_id'] : null,
            'icon'                       => $icon,
            'sort_order'                 => $sortOrder,
            'is_active'                  => $isActive
        ];

        if ($id) {
            $this->db->update('vn_product_groups', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = "گروه محصول '{$name}' ویرایش شد.";
        } else {
            $this->db->insert('vn_product_groups', $data);
            $_SESSION['flash_success'] = "گروه محصول جدید '{$name}' ایجاد گردید.";
        }

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteGroup(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);

        // جدا کردن اتصال محصولات از این گروه بدون حذف خود محصولات
        $this->db->query("UPDATE `vn_products` SET `group_id` = NULL WHERE `group_id` = ?", [$id]);
        $this->db->delete('vn_product_groups', 'id = ?', [$id]);

        $_SESSION['flash_success'] = 'گروه محصول با موفقیت حذف شد و محصولات زیرمجموعه از حالت گروه خارج شدند.';

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * مدیریت سرورهای کاربران
     */
    public function customers(): void
    {
        $this->requireAdminAuth();
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $page = max(1, min(100000, (int)($_GET['page'] ?? 1)));
        $offset = ($page - 1) * 50;
        $like = '%' . substr($search, 0, 100) . '%';
        $customers = $this->db->fetchAll(
            "SELECT u.id, u.username, u.display_name, u.email, u.phone, u.last_vnserver_login_at,
                (SELECT COUNT(*) FROM vn_services s WHERE s.user_id = u.id AND s.status <> 'terminated') AS service_count
             FROM vn_users u WHERE u.last_vnserver_login_at IS NOT NULL
               AND (CAST(u.id AS CHAR) = ? OR u.username LIKE ? OR u.display_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
             ORDER BY u.last_vnserver_login_at DESC, u.id DESC LIMIT 51 OFFSET $offset",
            [$search, $like, $like, $like, $like]
        );
        $hasNext = count($customers) > 50;
        $customers = array_slice($customers, 0, 50);
        require dirname(__DIR__) . '/views/admin/customers.php';
    }

    public function deliverOrder(array $params): void
    {
        $this->requireAdminAuth();
        $id = (int)$params['id'];
        $delivery = new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge);
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'manual') {
                (new \VnServer\Core\ManualDelivery($this->db))->deliver($id, \VnServer\Core\StaffAccess::userId(), $_POST);
                $_SESSION['flash_success'] = 'سرویس دستی به حساب مشتری تحویل داده شد.';
            } elseif ($action === 'run') {
                $serviceId = $delivery->deliver($id);
                $state = $this->db->fetchOne('SELECT delivery_state, delivery_error FROM vn_orders WHERE id = ?', [$id]);
                if ($serviceId || ($state['delivery_state'] ?? null) === 'delivered') {
                    $_SESSION['flash_success'] = 'سرور آماده و تحویل شد.';
                } elseif (!empty($state['delivery_error'])) {
                    $_SESSION['flash_error'] = $state['delivery_error'];
                } else {
                    $_SESSION['flash_success'] = 'وضعیت سفارش را در فهرست تحویل بررسی کنید.';
                }
            } elseif ($action === 'check') {
                $order = $this->db->fetchOne("SELECT * FROM vn_orders WHERE id = ? AND payment_method = 'gateway'", [$id]);
                if (!$order || !$delivery->gatewayPaid($order)) {
                    throw new \DomainException('درگاه پرداخت این سفارش را تأیید نکرد.');
                }
                $delivery->recordPayment($id);
                $_SESSION['flash_success'] = 'پرداخت درگاه تأیید شد. وضعیت و گزینه‌های تحویل را ببینید.';
            } elseif ($action === 'verify') {
                \VnServer\Core\Csrf::check();
                if (!$delivery->finish($id, $reason)) {
                    throw new \DomainException($reason ?? 'پنل مقصد هنوز آماده‌بودن سرور را تأیید نکرده است.');
                }
                $_SESSION['flash_success'] = 'سرور آماده و تحویل شد.';
            } else {
                throw new \DomainException('عملیات تحویل معتبر نیست.');
            }
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        }
        $this->returnToOrderQueue($id);
    }

    public function services(): void
    {
        $this->requireAdminAuth();
        $customerId = filter_var($_GET['customer'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $customer = $customerId ? $this->db->fetchOne(
            'SELECT id, username, display_name FROM vn_users WHERE id = ?', [$customerId]
        ) : null;
        $tab = ($_GET['tab'] ?? (isset($_GET['orders_page']) ? 'orders' : 'services')) === 'orders' ? 'orders' : 'services';
        $page = new PageWindow($_GET['page'] ?? null);
        $orderPage = new PageWindow($_GET['orders_page'] ?? null);
        $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $statuses = [
            'active' => ['فعال', 'success'],
            'suspended' => ['معلق', 'warning'],
            'pending' => ['در انتظار راه‌اندازی', 'info'],
            'terminated' => ['حذف‌شده', 'neutral'],
        ];
        $modules = ['manual' => 'تحویل دستی', 'virtualizor' => 'Virtualizor', 'pterodactyl' => 'Pterodactyl'];
        $status = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
        $module = is_string($_GET['module'] ?? null) && isset($modules[$_GET['module']]) ? $_GET['module'] : '';
        $services = [];
        if ($tab === 'services') {
            $conditions = [];
            $filters = [];
            foreach (['s.user_id' => $customerId, 's.status' => $status, 's.module' => $module] as $column => $value) {
                if ($value !== '' && $value !== 0) {
                    $conditions[] = "$column = ?";
                    $filters[] = $value;
                }
            }
            if ($query !== '') {
                $like = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $searchId = filter_var(ltrim($query, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
                $conditions[] = "(s.id = ? OR s.user_id = ? OR s.server_name LIKE ? ESCAPE '!'
                    OR s.hostname LIKE ? ESCAPE '!' OR s.ip_address LIKE ? ESCAPE '!'
                    OR u.username LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!'
                    OR u.email LIKE ? ESCAPE '!' OR EXISTS (SELECT 1 FROM vn_invoices i WHERE i.service_id = s.id
                    AND (i.invoice_number = ? OR i.core_invoice_num = ?)))";
                array_push($filters, $searchId, $searchId, $like, $like, $like, $like, $like, $like, $query, $query);
            }
            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $services = $page->rows($this->db->fetchAll(
                "SELECT s.id, s.user_id, s.server_name, s.hostname, s.ip_address, s.module, s.status, s.next_due_date,
                        s.is_recurring, p.name AS product_name, u.username, u.display_name
                 FROM vn_services s JOIN vn_products p ON s.product_id = p.id LEFT JOIN vn_users u ON u.id = s.user_id
                 $where ORDER BY s.id DESC " . $page->limitSql(), $filters
            ));
        }
        $openOrders = "WHERE (o.status IN ('processing', 'failed')
            OR (o.delivery_state = 'refunded' AND EXISTS (
                SELECT 1 FROM vn_services rs WHERE rs.order_id = o.id AND rs.status = 'pending'))
            OR (o.status = 'pending_payment' AND (o.core_invoice_num IS NOT NULL OR COALESCE(o.delivery_state, '') <> 'payment_expired')))";
        $orderFilters = $customerId ? [$customerId] : [];
        if ($orderFilters) {
            $openOrders .= ' AND o.user_id = ?';
        }
        $orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId) {
            $openOrders .= ' AND o.id = ?';
            $orderFilters[] = $orderId;
        } elseif (!empty($_GET['stalled'])) {
            $openOrders .= " AND o.status = 'processing' AND (o.delivery_state = 'review'
                OR COALESCE(o.delivery_since, o.created_at) <= NOW() - INTERVAL 15 MINUTE)";
        }
        $orderCount = (int)$this->db->fetchColumn('SELECT COUNT(*) FROM vn_orders o ' . $openOrders, $orderFilters);
        $deliveryOrders = $tab === 'orders' ? $orderPage->rows($this->db->fetchAll(
            "SELECT o.id, o.user_id, o.order_number, o.delivery_state, o.delivery_attempts, o.total_amount_irr,
                    o.delivery_error, o.payment_method, o.core_invoice_num, p.name AS product_name,
                    JSON_UNQUOTE(JSON_EXTRACT(o.product_snapshot, '$.module')) AS delivery_module,
                    (o.updated_at < NOW() - INTERVAL 15 MINUTE) AS stale, i.status AS payment_status, i.amount_irr AS payment_amount,
                    EXISTS (SELECT 1 FROM vn_services s WHERE s.order_id = o.id AND COALESCE(s.server_identifier, '') <> '') AS has_identifier,
                    EXISTS (SELECT 1 FROM vn_services s WHERE s.order_id = o.id
                        AND (s.server_identifier IS NOT NULL OR s.status IN ('active', 'suspended'))) AS has_server
             FROM vn_orders o JOIN vn_products p ON p.id = o.product_id
             LEFT JOIN vn_invoices i ON i.order_id = o.id AND i.type = 'new_service'
             $openOrders ORDER BY o.id DESC " . $orderPage->limitSql(), $orderFilters
        )) : [];
        $adminSlug = $this->adminSlug;
        require_once dirname(__DIR__) . '/views/admin/services.php';
    }

    public function serviceDetail(array $params): void
    {
        $this->requireAdminAuth();
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $service = $id ? $this->db->fetchOne(
            'SELECT s.*, p.name AS product_name, u.username, u.display_name,
                    t.name AS target_name, t.hostname AS target_host, t.port AS target_port, t.is_ssl AS target_ssl
             FROM vn_services s JOIN vn_products p ON p.id = s.product_id LEFT JOIN vn_users u ON u.id = s.user_id
             LEFT JOIN vn_module_servers t ON t.id = s.module_server_id AND t.module = s.module WHERE s.id = ?', [$id]
        ) : null;
        if (!$service) {
            $_SESSION['flash_error'] = 'سرویس یافت نشد.';
            header('Location: /' . $this->adminSlug . '/services', true, 303);
            return;
        }

        header('Cache-Control: no-store');
        $editable = in_array($service['status'], ['active', 'suspended'], true);
        $isManual = $service['module'] === 'manual';
        $moduleServers = ($editable || $service['status'] === 'pending') && !$isManual
            && !$service['module_server_id'] && $service['server_identifier']
            ? $this->db->fetchAll('SELECT id, name FROM vn_module_servers WHERE module = ? ORDER BY name', [$service['module']])
            : [];
        $logs = $this->db->fetchAll(
            'SELECT action, status, created_at FROM vn_service_logs WHERE service_id = ? ORDER BY id DESC LIMIT 10', [$id]
        );
        $power = [];
        $driver = $service['status'] === 'active' && !$isManual && $service['server_identifier']
            ? (new ModuleRegistry($this->db))->forService($service) : null;
        $canResize = $driver?->canResizeResources($service) ?? false;
        $canEditDisplayResources = $editable && !$isManual && !ModuleRegistry::supportsResourceResize($service['module']);
        if ($driver) {
            $power = array_intersect_key(
                self::SERVICE_POWER,
                array_flip(array_column($driver->getClientActions($service), 'action'))
            );
        }
        $adminSlug = $this->adminSlug;
        require dirname(__DIR__) . '/views/admin/service_detail.php';
    }

    private const SERVICE_POWER = [
        'start' => 'روشن کردن',
        'reboot' => 'راه‌اندازی مجدد',
        'restart' => 'راه‌اندازی مجدد',
        'poweroff' => 'خاموش کردن',
        'stop' => 'خاموش کردن',
    ];

    public function updateServiceSettings(array $params): void
    {
        $this->requireAdminAuth();
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        try {
            if (($_POST['section'] ?? '') === 'resources' && !isset($_POST['quote_signature'])) {
                $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ?', [$id]);
                if (!$service) throw new \DomainException('سرویس یافت نشد.');
                $preview = (new AdminServiceSettings($this->db))->preview($service, $_POST);
                $adminSlug = $this->adminSlug;
                require dirname(__DIR__) . '/views/admin/resource_preview.php';
                return;
            }
            $_SESSION['flash_success'] = (new AdminServiceSettings($this->db))->save($id, StaffAccess::userId(), $_POST);
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        }
        header('Location: /' . $this->adminSlug . '/services/' . $id, true, 303);
    }

    public function reviewOrder(array $params): void
    {
        $this->requireAdminAuth();
        \VnServer\Core\Csrf::check();
        $id = (int)$params['id'];
        $action = $_POST['resolution'] ?? '';
        $note = is_string($_POST['reference'] ?? null) ? trim($_POST['reference']) : '';
        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne(
                "SELECT *, (updated_at < NOW() - INTERVAL 15 MINUTE) AS stale FROM vn_orders WHERE id = ? FOR UPDATE",
                [$id]
            );
            $invoice = $this->db->fetchOne("SELECT * FROM vn_invoices WHERE order_id = ? AND type = 'new_service' FOR UPDATE", [$id]);
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE order_id = ? FOR UPDATE', [$id]);
            if ($action === 'close-refunded' && ($order['status'] ?? '') === 'cancelled'
                && $order['delivery_state'] === 'refunded' && ($invoice['status'] ?? '') === 'refunded') {
                (new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge))->closeRefundedServices($id);
                $this->db->commit();
                $_SESSION['flash_success'] = 'وضعیت سرویس بازپرداخت‌شده بررسی و ثبت شد.';
                $this->returnToOrderQueue($id);
            }
            if (!$order || !$invoice || $invoice['status'] !== 'paid' || $note === '' || strlen($note) > 500
                || !($order['delivery_state'] === 'review' || ($order['delivery_state'] === 'creating' && $order['stale']))) {
                throw new \DomainException('وضعیت سفارش یا مرجع بررسی معتبر نیست.');
            }
            if ($action === 'recover' && !empty($service['server_identifier'])) {
                $patch = ['delivery_state' => 'verifying'];
            } elseif ($action === 'retry' && empty($service['server_identifier']) && $order['product_snapshot']) {
                $patch = ['delivery_state' => 'queued'];
                $product = json_decode($order['product_snapshot'], true, 512, JSON_THROW_ON_ERROR);
                $handler = (new \VnServer\Core\ModuleRegistry($this->db))->admin($product['module'] ?? '');
                if (!$handler) throw new \DomainException('ماژول برای بررسی مجدد در دسترس نیست.');
                $handler->retry($product, $service, $order, $id, $patch);
            } elseif ($action === 'refund' && empty($service['server_identifier']) && (int)$invoice['amount_irr'] > 0) {
                if ($order['delivery_state'] !== 'review') {
                    throw new \DomainException('ابتدا منتظر پایان بررسی خودکار ساخت بمانید.');
                }
                (new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge))->closeRefundedServices($id);
                $this->db->update('vn_invoices', ['status' => 'refunded'], 'id = ?', [$invoice['id']]);
                $patch = ['status' => 'cancelled', 'delivery_state' => 'refunded'];
            } else {
                throw new \DomainException('این تصمیم برای وضعیت فعلی سفارش مجاز نیست.');
            }
            $this->db->update('vn_orders', $patch + ['notes' => 'Staff ' . \VnServer\Core\StaffAccess::userId() . ': ' . $note], 'id = ?', [$id]);
            $this->db->commit();
            $_SESSION['flash_success'] = 'نتیجهٔ بررسی سفارش ثبت شد.';
        } catch (\Throwable $error) {
            $this->db->rollBack();
            if (!$error instanceof \DomainException) {
                throw $error;
            }
            $_SESSION['flash_error'] = $error->getMessage();
        }
        $this->returnToOrderQueue($id);
    }

    private function returnToOrderQueue(int $id): void
    {
        $customer = filter_var($_POST['return_customer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $page = (new PageWindow($_POST['return_page'] ?? null))->number;
        $query = http_build_query(['tab' => 'orders', 'customer' => $customer, 'orders_page' => $page > 1 ? $page : null]);
        header('Location: /' . $this->adminSlug . '/services?' . $query . '#order-' . $id, true, 303);
        exit;
    }

    public function serviceAction(array $params): void
    {
        $this->requireAdminAuth();
        \VnServer\Core\Csrf::check();
        $serviceId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $action    = $params['action'] ?? '';
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$serviceId]);
            if (!$service) {
                throw new \DomainException('سرویس یافت نشد.');
            }
            $status = $service['status'] ?? '';
            if ($action === 'payment-review') {
                $reference = trim((string)($_POST['reference'] ?? ''));
                $evidence = trim((string)($_POST['evidence'] ?? ''));
                if (!$reference || !$evidence || strlen($evidence) > 160 || $this->db->query(
                    "UPDATE vn_renewal_attempts a JOIN vn_invoices i ON i.id = a.invoice_id
                     SET a.state = 'resolved' WHERE i.service_id = ? AND a.reference = ? AND a.state = 'review'
                     AND (i.status <> 'paid' OR BINARY i.core_invoice_num <> BINARY a.reference)",
                    [$serviceId, $reference]
                )->rowCount() !== 1) {
                    throw new \DomainException('پرداخت اصلی تا اعمال تمدید باز می‌ماند. مرجع رسیدگی را بررسی کنید.');
                }
                $this->logAdminServiceAction($service, 'payment_review', $reference . ' / ' . $evidence);
                $this->db->commit();
                $_SESSION['flash_success'] = 'مرجع رسیدگی مالی ثبت شد.';
                $this->returnToService($serviceId);
            }
            if ($action === 'reconcile') {
                $resolution = $_POST['resolution'] ?? '';
                if (!in_array($resolution, ['applied', 'unchanged'], true) || ($_POST['verified'] ?? '') !== '1') {
                    throw new \DomainException('وضعیت مقصد را تأیید کنید.');
                }
                \VnServer\Core\ServiceOperation::resolve($this->db, $serviceId, (string)($_POST['key'] ?? ''),
                    $resolution === 'applied', StaffAccess::userId(), trim((string)($_POST['reference'] ?? '')));
                $this->db->commit();
                $_SESSION['flash_success'] = 'نتیجهٔ تطبیق ثبت شد.';
                $this->returnToService($serviceId);
            }
            \VnServer\Core\ServiceOperation::guard($service);
            if ($action === 'bind') {
                $targetId = filter_var($_POST['module_server_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $target = $targetId ? $this->db->fetchOne('SELECT id FROM vn_module_servers WHERE id = ? AND module = ?', [$targetId, $service['module']]) : null;
                if (!$target || $service['module'] === 'manual' || $service['module_server_id'] || !$service['server_identifier']
                    || !in_array($status, ['active', 'suspended', 'pending'], true) || ($_POST['verified_binding'] ?? null) !== '1') {
                    throw new \DomainException('پنل و شناسهٔ سرویس را در مقصد بررسی و تأیید کنید.');
                }
                $this->db->update('vn_services', ['module_server_id' => $target['id']], 'id = ?', [$serviceId]);
                $this->logAdminServiceAction($service, $action, 'Panel #' . $target['id']);
                $this->db->commit();
                $_SESSION['flash_success'] = 'پنل مقصد ثبت شد.';
                $this->returnToService($serviceId);
            }
            if (isset(self::SERVICE_POWER[$action])) {
                if ($status !== 'active' || !$service['server_identifier'] || $service['module'] === 'manual') {
                    throw new \DomainException('کنترل برق برای این سرویس در دسترس نیست.');
                }
                $driver = (new ModuleRegistry($this->db))->forService($service);
                $result = $driver?->executeClientAction($action, $service);
                if (empty($result['success'])) {
                    throw new \DomainException($result['message'] ?? 'ارتباط با کنترل‌پنل در دسترس نیست.');
                }
                $this->logAdminServiceAction($service, 'admin_' . $action, 'Power command accepted');
                $this->db->commit();
                $_SESSION['flash_success'] = $result['message'] ?? 'فرمان به پنل مقصد ارسال شد.';
                $this->returnToService($serviceId);
            }
            $at = date('Y-m-d H:i:s');
            [$method, $patch] = match (true) {
                $action === 'suspend' && $status === 'active' =>
                    ['onSuspend', ['status' => 'suspended', 'suspended_at' => $at, 'suspend_reason' => 'manual', 'billing_notice_sent_at' => null]],
                $action === 'unsuspend' && $status === 'suspended' =>
                    ['onUnsuspend', ['status' => 'active', 'suspended_at' => null, 'suspend_reason' => null, 'billing_notice_sent_at' => null]],
                $action === 'terminate' && in_array($status, ['active', 'suspended'], true) =>
                    ['onTerminate', ['status' => 'terminated', 'terminated_at' => $at]],
                default => throw new \DomainException('تغییر وضعیت انتخاب‌شده برای این سرویس مجاز نیست.'),
            };
            if ($action === 'terminate') {
                if (($_POST['confirm_terminate'] ?? null) !== '1') {
                    throw new \DomainException('حذف دائمی سرویس را تأیید کنید.');
                }
                $renewals = $this->db->fetchAll(
                    "SELECT * FROM vn_invoices WHERE service_id = ?
                     AND type = 'renewal' AND (status = 'unpaid' OR (status = 'paid' AND due_date >= ?)) FOR UPDATE",
                    [$serviceId, $service['next_due_date']]
                );
                foreach ($renewals as $renewal) {
                    if ($renewal['status'] === 'paid') {
                        throw new \DomainException('تمدید پرداخت‌شده در انتظار اعمال است. پیش از حذف، آن را بررسی کنید.');
                    }
                    if (!(new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge))->safeToClose($renewal)) {
                        throw new \DomainException('وضعیت پرداخت تمدید هنوز قطعی نیست و سرویس حذف نشد.');
                    }
                }
            }
            if ($service['module'] === 'manual') {
                if (($_POST['external_confirmed'] ?? null) !== '1') {
                    throw new \DomainException('ابتدا تغییر را روی سرور دستی انجام دهید و سپس تأیید کنید.');
                }
                $this->db->update('vn_services', $patch, 'id = ?', [$serviceId]);
                if ($action === 'terminate') {
                    $this->db->update('vn_invoices', ['status' => 'cancelled'],
                        "service_id = ? AND type = 'renewal' AND status = 'unpaid'", [$serviceId]);
                }
                $this->logAdminServiceAction($service, $action, $patch['status']);
            } else {
                \VnServer\Core\ServiceOperation::lifecycle($this->db, $service, $method, $patch, StaffAccess::userId());
            }
            $this->db->commit();
            $_SESSION['flash_success'] = 'وضعیت سرویس به‌روز شد.';
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            if (!$error instanceof \DomainException) {
                throw $error;
            }
            $_SESSION['flash_error'] = $error->getMessage();
        }

        $this->returnToService($serviceId);
    }

    private function logAdminServiceAction(array $service, string $action, string $message): void
    {
        $this->db->insert('vn_service_logs', [
            'service_id' => $service['id'], 'module' => $service['module'], 'action' => $action,
            'status' => 'success', 'message' => 'Staff ' . StaffAccess::userId() . ': ' . $message,
        ]);
    }

    private function returnToService(int $serviceId): void
    {
        header('Location: /' . $this->adminSlug . '/services/' . $serviceId, true, 303);
        exit;
    }

    /**
     * مدیریت تیکت‌های پشتیبانی
     */
    public function tickets(): void
    {
        $account = $this->requireAdminAuth(true);
        $statusFilter = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
        $deptFilter = is_string($_GET['department'] ?? null) ? trim($_GET['department']) : '';

        $sql = "SELECT t.*, s.server_name FROM `vn_tickets` t LEFT JOIN `vn_services` s ON t.service_id = s.id";
        [$scope, $params] = StaffAccess::ticketScope($account, 't.department');
        $where = [$scope];

        if (!empty($statusFilter)) {
            $where[] = "t.status = ?";
            $params[] = $statusFilter;
        }

        if (!empty($deptFilter)) {
            $where[] = "t.department = ?";
            $params[] = $deptFilter;
        }

        $sql .= " WHERE " . implode(' AND ', $where);
        $window = new PageWindow($_GET['page'] ?? null);
        $sql .= " ORDER BY t.updated_at DESC, t.id DESC " . $window->limitSql();

        $tickets = $window->rows($this->db->fetchAll($sql, $params));
        [$departmentScope, $departmentParams] = StaffAccess::ticketScope($account, 'd.slug');
        $departments = $this->db->fetchAll("
            SELECT d.*, 
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug AND t.status IN ('open', 'customer_reply')) as active_count,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug) as total_count
            FROM `vn_ticket_departments` d 
            WHERE $departmentScope
            ORDER BY d.sort_order ASC, d.id ASC
        ", $departmentParams);

        $adminSlug = $this->adminSlug;
        require_once dirname(__DIR__) . '/views/admin/tickets.php';
    }

    public function ticketDetail(array $params): void
    {
        $account = $this->requireAdminAuth(true);
        [$scope, $scopeParams] = StaffAccess::ticketScope($account, 't.department');
        $ticketId = (int)($params['id'] ?? 0);
        $ticket = $this->db->fetchOne("
            SELECT t.*, s.server_name, s.ip_address
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            WHERE t.id = ? AND $scope
        ", [$ticketId, ...$scopeParams]);

        if (!$ticket) {
            header('Location: /' . $this->adminSlug . '/tickets');
            exit;
        }

        $window = new PageWindow($_GET['page'] ?? null);
        $replies = array_reverse($window->rows($this->db->fetchAll(
            "SELECT * FROM vn_ticket_replies WHERE ticket_id = ? ORDER BY id DESC " . $window->limitSql(), [$ticketId])));
        $adminSlug = $this->adminSlug;
        require_once dirname(__DIR__) . '/views/admin/ticket_detail.php';
    }

    public function replyTicket(array $params): void
    {
        $account = $this->requireAdminAuth(true);
        [$scope, $scopeParams] = StaffAccess::ticketScope($account, 'department');
        $ticketId = (int)($params['id'] ?? 0);
        $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
        $status = $_POST['status'] ?? 'answered';
        $ticketUrl = '/' . $this->adminSlug . '/tickets/' . $ticketId;

        if ($message === '' || strlen($message) > 16000 || !in_array($status, ['open', 'answered', 'closed'], true)) {
            $_SESSION['flash_error'] = 'متن یا وضعیت پاسخ معتبر نیست.';
            header('Location: ' . $ticketUrl, true, 303);
            exit;
        }

        $this->db->beginTransaction();
        try {
            $ticket = $this->db->fetchOne("SELECT * FROM vn_tickets WHERE id = ? AND $scope FOR UPDATE", [$ticketId, ...$scopeParams]);
            if (!$ticket) {
                $this->db->commit();
                http_response_code(404);
                return;
            }
            $this->db->insert('vn_ticket_replies', [
                'ticket_id' => $ticketId,
                'user_id' => (int)$account['id'],
                'is_admin' => 1,
                'message' => $message,
            ]);
            $this->db->update('vn_tickets', ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$ticketId]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        // ارسال خودکار پیامک اطلاع‌رسانی به موبایل مشتری
        $customerUser = $this->db->fetchOne("SELECT phone FROM `vn_users` WHERE `id` = ?", [$ticket['user_id']]);
        $userPhone = $customerUser['phone'] ?? null;
        $sent = false;
        if ($userPhone) {
            $result = $this->coreBridge->sendSms(
                $userPhone,
                "پاسخ جدیدی برای تیکت {$ticket['ticket_number']} در پرتال ونوکس سرور ارسال گردید.\nمشاهده: " . VNSERVER_BASE_URL . "/client/tickets/{$ticketId}",
                (int)$ticket['user_id']
            );
            $sent = ($result['success'] ?? false) === true;
        }

        $_SESSION['flash_success'] = $sent ? 'پاسخ ثبت شد و پیامک ارسال شد.' : 'پاسخ ثبت شد.';
        header('Location: /' . $this->adminSlug . '/tickets/' . $ticketId);
        exit;
    }

    /**
     * مدیریت دپارتمان‌های تیکتینگ
     */
    public function departments(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $departments = $this->db->fetchAll("
            SELECT d.*, 
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug) as total_tickets_count,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug AND t.status IN ('open', 'customer_reply')) as active_tickets_count
            FROM `vn_ticket_departments` d
            ORDER BY d.sort_order ASC, d.id ASC
        ");
        require_once dirname(__DIR__) . '/views/admin/departments.php';
    }

    public function saveDepartment(): void
    {
        $this->requireAdminAuth();
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $description = trim($_POST['description'] ?? '');
        $icon        = trim($_POST['icon'] ?? 'life-buoy');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        $data = [
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
            'icon'        => $icon,
            'sort_order'  => $sortOrder,
            'is_active'   => $isActive
        ];

        if ($id) {
            $this->db->update('vn_ticket_departments', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = "دپارتمان '{$name}' با موفقیت ویرایش شد.";
        } else {
            $this->db->insert('vn_ticket_departments', $data);
            $_SESSION['flash_success'] = "دپارتمان جدید '{$name}' ایجاد گردید.";
        }

        header('Location: /' . $this->adminSlug . '/departments');
        exit;
    }

    public function deleteDepartment(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        $dept = $this->db->fetchOne("SELECT * FROM `vn_ticket_departments` WHERE id = ?", [$id]);
        if ($dept) {
            $ticketCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `department` = ?", [$dept['slug']]);
            if ($ticketCount > 0) {
                $_SESSION['flash_error'] = "امکان حذف این دپارتمان وجود ندارد؛ زیرا تعداد {$ticketCount} تیکت در این دپارتمان ثبت شده است.";
            } else {
                $this->db->delete('vn_ticket_departments', 'id = ?', [$id]);
                $_SESSION['flash_success'] = "دپارتمان '{$dept['name']}' حذف گردید.";
            }
        }
        header('Location: /' . $this->adminSlug . '/departments');
        exit;
    }

    /**
     * مدیریت سیستم‌عامل‌ها و تمپلیت‌ها
     */
    public function osTemplates(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $osTemplates = $this->db->fetchAll("SELECT * FROM `vn_os_templates` ORDER BY `sort_order` ASC, `id` ASC");
        require_once dirname(__DIR__) . '/views/admin/os_templates.php';
    }

    public function saveOsTemplate(): void
    {
        $this->requireAdminAuth();
        $id            = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name          = trim($_POST['name'] ?? '');
        $slug          = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '-', $name));
        $slug          = trim($slug, '-');
        $family        = trim($_POST['family'] ?? 'linux');
        $version       = trim($_POST['version'] ?? '');
        $badge         = trim($_POST['badge'] ?? '');
        $iconLetter    = trim($_POST['icon_letter'] ?? strtoupper(substr($name, 0, 1)));
        $colorClass    = trim($_POST['color_class'] ?? 'orange');
        $priceExtraIrr = (int)($_POST['price_extra_irr'] ?? 0);
        $sortOrder     = (int)($_POST['sort_order'] ?? 0);
        $isActive      = isset($_POST['is_active']) ? 1 : 0;

        $data = [
            'name'            => $name,
            'slug'            => $slug,
            'family'          => $family,
            'version'         => $version,
            'badge'           => $badge,
            'icon_letter'     => $iconLetter,
            'color_class'     => $colorClass,
            'price_extra_irr' => $priceExtraIrr,
            'sort_order'      => $sortOrder,
            'is_active'       => $isActive
        ];

        if ($id) {
            $this->db->update('vn_os_templates', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = "سیستم‌عامل '{$name}' به‌روزرسانی شد.";
        } else {
            $this->db->insert('vn_os_templates', $data);
            $_SESSION['flash_success'] = "سیستم‌عامل '{$name}' به گزینه‌های انتخاب سرور اضافه گردید.";
        }

        header('Location: /' . $this->adminSlug . '/os-templates');
        exit;
    }

    public function deleteOsTemplate(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        $this->db->delete('vn_os_templates', 'id = ?', [$id]);
        $_SESSION['flash_success'] = 'سیستم‌عامل با موفقیت حذف گردید.';
        header('Location: /' . $this->adminSlug . '/os-templates');
        exit;
    }

    /**
     * مدیریت اخبار و اطلاعیه‌ها
     */
    public function news(): void
    {
        $account = $this->requireAdminAuth(true);
        $adminSlug = $this->adminSlug;
        $isSupport = $account['role'] === 'support';
        $newsScope = $isSupport ? 'WHERE author_admin_id = ?' : '';
        $newsList = $this->db->fetchAll("SELECT * FROM `vn_news` $newsScope ORDER BY `is_pinned` DESC, `id` DESC",
            $isSupport ? [$account['id']] : []);
        require_once dirname(__DIR__) . '/views/admin/news.php';
    }

    public function saveNews(): void
    {
        $account = $this->requireAdminAuth(true);
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $isSupport = $account['role'] === 'support';
        $newsScope = $isSupport ? 'id = ? AND author_admin_id = ?' : 'id = ?';
        $newsParams = $isSupport ? [$id, $account['id']] : [$id];
        $title       = trim($_POST['title'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $title));
        $slug        = trim($slug, '-');
        if (empty($slug)) $slug = 'news-' . time();
        $category    = trim($_POST['category'] ?? 'general');
        $content     = trim($_POST['content'] ?? '');
        $excerpt     = trim($_POST['excerpt'] ?? '') ?: (mb_substr(strip_tags($content), 0, 160) . '...');
        $isPinned    = isset($_POST['is_pinned']) ? 1 : 0;
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        if ($title === '' || strlen($title) > 255 || ($isPublished && $content === '')
            || !preg_match('/^[a-z0-9_-]{1,150}$/iD', $slug)
            || $this->db->fetchOne('SELECT id FROM vn_news WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $_SESSION['flash_error'] = 'عنوان، نشانی یکتا یا محتوای انتشار معتبر نیست.';
            header('Location: /' . $this->adminSlug . '/news', true, 303);
            exit;
        }
        $data = [
            'title'        => $title,
            'slug'         => $slug,
            'category'     => $category,
            'content'      => $content,
            'excerpt'      => $excerpt,
            'is_pinned'    => $isPinned,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? date('Y-m-d H:i:s') : null
        ];

        if ($id) {
            $existing = $this->db->fetchOne("SELECT published_at FROM vn_news WHERE $newsScope", $newsParams);
            if (!$existing) {
                http_response_code(404);
                return;
            }
            if ($isPublished && !empty($existing['published_at'])) {
                $data['published_at'] = $existing['published_at'];
            }
            $this->db->update('vn_news', $data, $newsScope, $newsParams);
            $_SESSION['flash_success'] = "اطلاعیه '{$title}' به‌روزرسانی شد.";
        } else {
            $this->db->insert('vn_news', $data + ['author_admin_id' => $account['id']]);
            $_SESSION['flash_success'] = "خبر/اطلاعیه جدید '{$title}' منتشر گردید.";
        }

        header('Location: /' . $this->adminSlug . '/news');
        exit;
    }

    public function deleteNews(): void
    {
        $account = $this->requireAdminAuth(true);
        $id = (int)($_POST['id'] ?? 0);
        $isSupport = $account['role'] === 'support';
        $deleted = $isSupport
            ? $this->db->delete('vn_news', 'id = ? AND author_admin_id = ?', [$id, $account['id']])
            : $this->db->delete('vn_news', 'id = ?', [$id]);
        if (!$deleted) {
            http_response_code(404);
            return;
        }
        $_SESSION['flash_success'] = 'خبر با موفقیت حذف گردید.';
        header('Location: /' . $this->adminSlug . '/news');
        exit;
    }

    /**
     * مدیریت کوپن‌های تخفیف (Discount Coupons)
     */
    public function discounts(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $discounts = $this->db->fetchAll("
            SELECT d.*, p.name as product_name 
            FROM `vn_discounts` d 
            LEFT JOIN `vn_products` p ON d.product_id = p.id 
            ORDER BY d.id DESC
        ");
        $products = $this->db->fetchAll("SELECT id, name, category FROM `vn_products` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC");

        require_once dirname(__DIR__) . '/views/admin/discounts.php';
    }

    public function saveDiscount(): void
    {
        $this->requireAdminAuth();
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $type        = $_POST['type'] ?? 'percent';
        $value       = (int)($_POST['value'] ?? 0);
        $productId   = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $maxDiscount = !empty($_POST['max_discount_irr']) ? (int)$_POST['max_discount_irr'] : null;
        $minOrder    = (int)($_POST['min_order_irr'] ?? 0);
        $usageLimit  = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
        $firstOrder  = isset($_POST['first_order_only']) ? 1 : 0;
        $validUntil  = !empty($_POST['valid_until']) ? $_POST['valid_until'] . ' 23:59:59' : null;

        if (empty($code) || !in_array($type, ['percent', 'fixed'], true) || $value < 0 || ($type === 'percent' && $value > 100)) {
            $_SESSION['flash_error'] = 'کد تخفیف الزامی است.';
            header('Location: /' . $this->adminSlug . '/discounts');
            exit;
        }

        $this->db->insert('vn_discounts', [
            'code'             => $code,
            'type'             => $type,
            'value'            => $value,
            'product_id'       => $productId,
            'max_discount_irr' => $maxDiscount,
            'min_order_irr'    => $minOrder,
            'usage_limit'      => $usageLimit,
            'first_order_only' => $firstOrder,
            'valid_until'      => $validUntil,
            'is_active'        => 1,
            'created_at'       => date('Y-m-d H:i:s')
        ]);

        $_SESSION['flash_success'] = "کد تخفیف {$code} با موفقیت ثبت شد.";
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=discounts' : '/' . $this->adminSlug . '/discounts';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteDiscount(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->delete('vn_discounts', 'id = ?', [$id]);
            $_SESSION['flash_success'] = 'کد تخفیف با موفقیت حذف گردید.';
        }
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=discounts' : '/' . $this->adminSlug . '/discounts';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * مرکز جامع پیکربندی سیستم (WHMCS-style Configuration Hub)
     */
    public function config(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $serversCount      = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_module_servers`");
        $productsCount     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_products`");
        $discountsCount    = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_discounts`");
        $departmentsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_ticket_departments`");
        $osTemplatesCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_os_templates`");
        $newsCount         = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_news`");

        // بارگذاری داده‌های کلیه بخش‌های پیکربندی جهت مدیریت یکپارچه
        $servers   = $this->db->fetchAll("SELECT * FROM `vn_module_servers` ORDER BY `id` DESC");
        $groups    = $this->db->fetchAll("
            SELECT g.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.group_id = g.id) as products_count 
            FROM `vn_product_groups` g 
            ORDER BY g.sort_order ASC, g.id ASC
        ");
        $products  = $this->db->fetchAll("
            SELECT p.*, g.name as group_name, g.slug as group_slug, s.name as server_name, t.name as template_name 
            FROM `vn_products` p 
            LEFT JOIN `vn_product_groups` g ON p.group_id = g.id 
            LEFT JOIN `vn_module_servers` s ON p.server_id = s.id 
            LEFT JOIN `vn_pricing_templates` t ON p.pricing_template_id = t.id 
            ORDER BY p.sort_order ASC, p.id ASC
        ");
        $pricingTemplates = $this->db->fetchAll("
            SELECT t.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.pricing_template_id = t.id) as products_count 
            FROM `vn_pricing_templates` t 
            ORDER BY t.sort_order ASC, t.id ASC
        ");
        $rates     = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` ORDER BY `id` ASC");
        $discounts = $this->db->fetchAll("SELECT * FROM `vn_discounts` ORDER BY `id` DESC");

        $rawSettings = $this->db->fetchAll("SELECT * FROM `vn_settings`");
        $settings = [];
        foreach ($rawSettings as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $systemLogs = $this->db->fetchAll("SELECT * FROM `vn_system_logs` ORDER BY `id` DESC LIMIT 50");
        $activeTab  = (!empty($_GET['tab']) && $_GET['tab'] !== 'overview') ? $_GET['tab'] : '';

        require_once dirname(__DIR__) . '/views/admin/config.php';
    }

    public function saveConfig(): void
    {
        $this->requireAdminAuth();
        $submitted = $_POST['settings'] ?? [];
        $redirectTab = $_POST['redirect_tab'] ?? 'automation';

        if (array_key_exists('enamad_url', $submitted)) {
            $url = is_string($submitted['enamad_url']) ? trim($submitted['enamad_url']) : null;
            if ($url === null || ($url !== '' && !\VnServer\Core\PublicSite::validEnamadUrl($url))) {
                $_SESSION['flash_error'] = 'لینک اینماد باید یک آدرس HTTPS از دامنه enamad.ir باشد.';
                header('Location: /' . $this->adminSlug . '/config?tab=general');
                exit;
            }
            $submitted['enamad_url'] = $url;
        }

        foreach ($submitted as $k => $v) {
            $this->db->query("
                INSERT INTO `vn_settings` (`setting_key`, `setting_value`)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)
            ", [$k, $v]);
        }

        $_SESSION['flash_success'] = 'تنظیمات پیکربندی پلتفرم با موفقیت ذخیره شدند.';
        header('Location: /' . $this->adminSlug . '/config?tab=' . urlencode($redirectTab));
        exit;
    }

    /**
     * مدیریت سرورها و نودهای متصل به ماژول‌ها
     */
    public function servers(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $servers = $this->db->fetchAll("
            SELECT s.*,
                   (SELECT COUNT(*) FROM `vn_products` p WHERE p.server_id = s.id) as products_count,
                   (SELECT COUNT(*) FROM `vn_services` srv JOIN `vn_products` pr ON srv.product_id = pr.id WHERE pr.server_id = s.id) as services_count
            FROM `vn_module_servers` s
            ORDER BY s.id DESC
        ");
        require_once dirname(__DIR__) . '/views/admin/servers.php';
    }

    public function saveServer(): void
    {
        $this->requireAdminAuth();

        $serverId    = (int)($_POST['server_id'] ?? $_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $module      = trim($_POST['module'] ?? \VnServer\Core\ModuleRegistry::DEFAULT_MODULE);
        $hostname    = trim($_POST['hostname'] ?? '');
        $port        = (int)($_POST['port'] ?? 443);
        $isSsl       = (int)($_POST['is_ssl'] ?? 1);
        $apiKey      = trim($_POST['api_key'] ?? '');
        $apiSecret   = trim($_POST['api_secret'] ?? '');
        $maxAccounts = (int)($_POST['max_accounts'] ?? 100);

        $moduleAdmin = (new \VnServer\Core\ModuleRegistry($this->db))->admin($module);
        if (empty($name) || empty($hostname) || empty($apiKey) || !$moduleAdmin
            || $port < 1 || $port > 65535 || $maxAccounts < 1 || ($moduleAdmin::REQUIRES_SECRET && !$serverId && $apiSecret === '')) {
            $_SESSION['flash_error'] = 'نام، آدرس سرور و کلید API الزامی می‌باشند.';
            header('Location: /' . $this->adminSlug . '/servers');
            exit;
        }

        if (($portError = $moduleAdmin->portError($port, (bool)$isSsl))) {
            $_SESSION['flash_error'] = $portError;
            header('Location: /' . $this->adminSlug . '/servers', true, 303);
            exit;
        }

        if ($serverId > 0) {
            $saved = $this->db->fetchOne('SELECT * FROM vn_module_servers WHERE id = ?', [$serverId]);
            if (!$saved || ($saved['module'] !== $module || $saved['hostname'] !== $hostname
                || (int)$saved['port'] !== $port || (bool)$saved['is_ssl'] !== (bool)$isSsl)) {
                $_SESSION['flash_error'] = 'برای تغییر مقصد اتصال، یک پنل جدا ثبت کنید.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
        }

        if ($serverId > 0) {
            $updateData = [
                'name'         => $name,
                'module'       => $module,
                'hostname'     => $hostname,
                'port'         => $port,
                'is_ssl'       => $isSsl,
                'api_key'      => $apiKey,
                'max_accounts' => $maxAccounts
            ];
            // در صورت پر بودن رمز جدید، آن را آپدیت کن؛ در غیر اینصورت رمز قبلی دست‌نخورده باقی بماند
            if ($apiSecret !== '') {
                $updateData['api_secret'] = $apiSecret;
            }

            $this->db->update('vn_module_servers', $updateData, 'id = ?', [$serverId]);
            $_SESSION['flash_success'] = "مشخصات سرور {$name} با موفقیت ویرایش و بروزرسانی شد.";
        } else {
            $this->db->insert('vn_module_servers', [
                'name'         => $name,
                'module'       => $module,
                'hostname'     => $hostname,
                'port'         => $port,
                'is_ssl'       => $isSsl,
                'api_key'      => $apiKey,
                'api_secret'   => $apiSecret,
                'max_accounts' => $maxAccounts,
                'status'       => 'active',
                'created_at'   => date('Y-m-d H:i:s')
            ]);
            $_SESSION['flash_success'] = "سرور {$name} با موفقیت ذخیره شد. اکنون می‌توانید اتصال آن را تست فرمایید.";
        }

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteServer(): void
    {
        $this->requireAdminAuth();
        $serverId = (int)($_POST['server_id'] ?? 0);
        if ($serverId > 0) {
            // بررسی اتصال سرویس‌ها و محصولات
            $usedInProducts = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_products` WHERE `server_id` = ?", [$serverId]);
            $usedInServices = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` s JOIN `vn_products` p ON s.product_id = p.id WHERE s.module_server_id = ? OR (s.module_server_id IS NULL AND p.server_id = ?)", [$serverId, $serverId]);

            $usedInOrders = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM vn_orders WHERE status IN ('pending_payment', 'processing') AND COALESCE(delivery_state, '') <> 'payment_expired' AND JSON_UNQUOTE(JSON_EXTRACT(product_snapshot, '$.server_id')) = ?",
                [(string)$serverId]
            );
            if ($usedInProducts > 0 || $usedInServices > 0 || $usedInOrders > 0) {
                $_SESSION['flash_error'] = "امکان حذف این سرور وجود ندارد؛ زیرا تعداد {$usedInServices} سرویس و {$usedInProducts} محصول فعال به این نود متصل هستند. لطفاً ابتدا سرویس‌ها یا محصولات متصل را انتقال داده یا حذف فرمایید.";
                $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
                header('Location: ' . $redirectUrl);
                exit;
            }

            $this->db->delete('vn_module_servers', 'id = ?', [$serverId]);
            $_SESSION['flash_success'] = 'سرور با موفقیت حذف گردید.';
        }
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * متد تست زنده اتصال به سرور و اعتبارسنجی API (AJAX JSON)
     */
    public function testServerConnection(): void
    {
        $this->requireAdminAuth();

        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?: $_POST;

        $serverId = (int)($data['server_id'] ?? 0);
        if ($serverId > 0 && empty($data['hostname'])) {
            $srv = $this->db->fetchOne("SELECT * FROM `vn_module_servers` WHERE `id` = ?", [$serverId]);
            if (!$srv) {
                Router::json(['success' => false, 'message' => 'سرور مورد نظر یافت نشد.'], 404);
            }
            $module    = $srv['module'];
            $hostname  = $srv['hostname'];
            $port      = (int)$srv['port'];
            $isSsl     = (bool)$srv['is_ssl'];
            $apiKey    = $srv['api_key'];
            $apiSecret = $srv['api_secret'];
        } else {
            $module    = trim($data['module'] ?? \VnServer\Core\ModuleRegistry::DEFAULT_MODULE);
            $hostname  = trim($data['hostname'] ?? '');
            $port      = (int)($data['port'] ?? 443);
            $isSsl     = !empty($data['is_ssl']);
            $apiKey    = trim($data['api_key'] ?? '');
            $apiSecret = trim($data['api_secret'] ?? '');

            // در صورتی که در حالت ویرایش باشد و رمز را خالی گذاشته باشد، از سکرت ذخیره‌شده قبلی استفاده شود
            if ($serverId > 0 && empty($apiSecret)) {
                $savedSecret = $this->db->fetchColumn("SELECT `api_secret` FROM `vn_module_servers` WHERE `id` = ?", [$serverId]);
                if (!empty($savedSecret)) {
                    $apiSecret = (string)$savedSecret;
                }
            }
        }

        if (empty($hostname) || empty($apiKey)) {
            Router::json(['success' => false, 'message' => 'آدرس سرور و کلید API الزامی هستند.'], 400);
        }

        $handler = (new \VnServer\Core\ModuleRegistry($this->db))->admin($module);
        if (!$handler) Router::json(['success' => false, 'message' => 'ماژول معتبر نیست.'], 400);
        [$success, $message, $latency] = $handler->test($hostname, $port, (bool)$isSsl, $apiKey, $apiSecret);

        // به‌روزرسانی وضعیت در دیتابیس
        if ($serverId > 0 && $success) {
            $this->db->update('vn_module_servers', [
                'last_ping_ms' => $latency,
                'last_ping_at' => date('Y-m-d H:i:s'),
                'status'       => 'active'
            ], 'id = ?', [$serverId]);
        }

        try {
            $this->db->insert('vn_system_logs', [
                'channel'    => 'module',
                'level'      => $success ? 'info' : 'error',
                'message'    => "تست اتصال به سرور {$hostname} ({$module}) - " . ($success ? "موفق ({$latency}ms)" : "ناموفق"),
                'details'    => $message,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Throwable $t) {}

        Router::json([
            'success'    => $success,
            'latency_ms' => $latency,
            'message'    => $message,
            'module'     => $module
        ]);
    }

    /**
     * لاگ‌ها و رویدادهای سیستم
     */
    public function logs(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $filter = $_GET['filter'] ?? 'all';

        $sql = "SELECT * FROM `vn_system_logs`";
        $params = [];
        if ($filter === 'modules') {
            $params = array_merge(['module'], array_keys(\VnServer\Core\ModuleRegistry::classes()));
            $sql .= ' WHERE channel IN (' . implode(',', array_fill(0, count($params), '?')) . ')';
        } elseif ($filter === 'cron') {
            $sql .= " WHERE `channel` = 'cron'";
        } elseif ($filter === 'errors') {
            $sql .= " WHERE `level` = 'error'";
        }
        $sql .= " ORDER BY `id` DESC LIMIT 100";
        try {
            $logs = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $t) {
            $logs = [];
            $logFailed = true;
            error_log('System log listing failed: ' . $t->getMessage());
        }

        require_once dirname(__DIR__) . '/views/admin/logs.php';
    }

    public function clearLogs(): void
    {
        $this->requireAdminAuth();
        $this->db->query("TRUNCATE TABLE `vn_service_logs`");
        try {
            $this->db->query("TRUNCATE TABLE `vn_system_logs`");
        } catch (\Throwable $t) {}

        $_SESSION['flash_success'] = 'کلیه لاگ‌های سیستمی با موفقیت پاکسازی شدند.';
        header('Location: /' . $this->adminSlug . '/logs');
        exit;
    }

    /**
     * سلامت، دیاگنوستیک و پایش سیستم
     */
    public function health(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $checks = (new \VnServer\Core\SystemHealth($this->db))->checks();
        $checkedAt = gmdate('Y-m-d H:i:s');

        require_once dirname(__DIR__) . '/views/admin/health.php';
    }
    public function liveModuleData(array $params): void
    {
        $this->requireAdminAuth();
        $handler = (new \VnServer\Core\ModuleRegistry($this->db))->admin($params['module'] ?? '');
        if (!$handler || $handler::LIVE_ENDPOINT !== $params['endpoint']) Router::json(['success' => false], 404);
        $handler->live();
    }
}
