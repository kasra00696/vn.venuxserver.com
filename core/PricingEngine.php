<?php
/**
 * vnserver - Dynamic Resource-Based & Hybrid Pricing Engine
 * موتور محاسبه زنده و هیبریدی قیمت سرورها بر اساس نرخ روز سخت‌افزار و تخفیف‌ها
 * فرمول: Total = BaseFee + (CPU * Rate_cpu) + (RAM * Rate_ram) + (Disk * Rate_disk) + (ExtraIP * Rate_ip)
 */

namespace VnServer\Core;

class PricingEngine
{
    private Database $db;
    private static ?array $cachedRates = null;

    // ضریب ماه‌های دوره‌های صورتحساب و درصد تخفیف دوره‌ای
    public const BILLING_CYCLES = [
        'monthly'       => ['months' => 1,  'discount_percent' => 0,  'label' => 'ماهانه'],
        'quarterly'     => ['months' => 3,  'discount_percent' => 5,  'label' => 'سه ماهه (۵٪ تخفیف)'],
        'semi_annually' => ['months' => 6,  'discount_percent' => 10, 'label' => 'شش ماهه (۱۰٪ تخفیف)'],
        'annually'      => ['months' => 12, 'discount_percent' => 15, 'label' => 'سالانه (۱۵٪ تخفیف)']
    ];

    /** Round positive charges to the nearest whole toman without floats. */
    public static function wholeToman(int $irr): int
    {
        return intdiv($irr + 5, 10) * 10;
    }

    public static function cycleDiscount(int $subtotal, int $percent): int
    {
        return self::wholeToman(intdiv($subtotal * $percent, 100));
    }

    public static function payable(int $irr, bool $free): bool
    {
        return ($irr === 0 && $free) || ($irr >= 10000 && $irr % 10 === 0);
    }

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * دریافت تمام نرخ‌های روز سخت‌افزار از جدول vn_resource_rates
     * با تغییر در دیتابیس، این متد بلافاصله نرخ‌های تازه را در لندینگ، اسلایدرها و فاکتورها بازمی‌گرداند
     */
    public function getActiveRates(bool $forceRefresh = false): array
    {
        if (self::$cachedRates === null || $forceRefresh) {
            $rows = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` WHERE `is_active` = 1");
            $indexed = [];
            foreach ($rows as $row) {
                $indexed[$row['resource_key']] = $row;
            }
            self::$cachedRates = $indexed;
        }
        return self::$cachedRates;
    }

    /**
     * به‌روزرسانی نرخ یک منبع خاص در یک نقطه متمرکز (توسط پنل ادمین)
     */
    public function updateRate(string $resourceKey, int $rateMonthlyIrr): bool
    {
        $res = $this->db->update(
            'vn_resource_rates',
            ['rate_monthly_irr' => $rateMonthlyIrr],
            '`resource_key` = ?',
            [$resourceKey]
        );
        self::$cachedRates = null; // پاکسازی کش برای اعمال فوری
        return $res > 0;
    }

    /**
     * محاسبه زنده قیمت یک سفارش یا پیش‌نمایش اسلایدر
     *
     * @param array $product اطلاعات پلن یا محصول (یا آی‌دی محصول)
     * @param array $specs مقادیر انتخابی منابع (cpu, ram_gb, disk_gb, ips, disk_type)
     * @param string $billingCycle دوره پرداخت (monthly, quarterly, semi_annually, annually)
     * @param string|null $couponCode کد تخفیف اختیاری
     * @param int|null $userId شناسه کاربر (برای اعتبارسنجی تخفیف سفارش اول)
     * @return array شامل ریز هزینه‌ها، تخفیف، مبلغ کل به ریال و تومان
     */
    public function calculatePrice($product, array $specs = [], string $billingCycle = 'monthly', ?string $couponCode = null, ?int $userId = null): array
    {
        if (is_numeric($product)) {
            $product = $this->db->fetchOne("SELECT p.*, " . ModuleRegistry::HARDWARE_COLUMNS . " FROM vn_products p " . ModuleRegistry::PRODUCT_SERVER_JOIN . " WHERE p.id = ?", [$product]);
        }

        if (!$product) {
            throw new \InvalidArgumentException("محصول یا پلن درخواستی یافت نشد.");
        }

        $rates = $this->getActiveRates();

        // استخراج و اعتبارسنجی مقادیر منابع درخواستی
        $custom = !empty($specs['is_custom']);
        if (!$custom) {
            $specs = [
                'cpu' => $product['default_cpu'] ?? 2,
                'ram_gb' => $product['default_ram_gb'] ?? 4,
                'disk_gb' => $product['default_disk_gb'] ?? 40,
                'ips' => $product['default_ips'] ?? 1,
                'disk_type' => $product['disk_type'] ?? 'nvme',
            ];
        }
        $cpu = isset($specs['cpu']) ? (int)$specs['cpu'] : (int)($product['default_cpu'] ?? 2);
        $ram = isset($specs['ram_gb']) ? (int)$specs['ram_gb'] : (int)($product['default_ram_gb'] ?? 4);
        $disk = isset($specs['disk_gb']) ? (int)$specs['disk_gb'] : (int)($product['default_disk_gb'] ?? 40);
        $ips = isset($specs['ips']) ? (int)$specs['ips'] : (int)($product['default_ips'] ?? 1);
        $diskType = $specs['disk_type'] ?? ($product['disk_type'] ?? 'nvme');

        // محدودسازی به حداقل و حداکثر تعریف‌شده برای محصول
        if ($custom && !empty($specs['resized'])) {
            // Fixed plans can have narrower bounds than the group's validated custom range.
            foreach (CustomBuild::RESOURCES as $field => [, , $suffix]) {
                $product['min_' . $suffix] = $product['max_' . $suffix] = (int)$specs[$field];
            }
        }
        $minCpu = (int)($product['min_cpu'] ?? 1);
        $maxCpu = (int)($product['max_cpu'] ?? 32);
        $minRam = (int)($product['min_ram_gb'] ?? 1);
        $maxRam = (int)($product['max_ram_gb'] ?? 64);
        $minDisk = $custom ? (int)($product['min_disk_gb'] ?? 10) : 1;
        $maxDisk = (int)($product['max_disk_gb'] ?? 1000);

        $cpu = max($minCpu, min($maxCpu, $cpu));
        $ram = max($minRam, min($maxRam, $ram));
        $disk = max($minDisk, min($maxDisk, $disk));
        $ips = max(1, min(8, $ips));

        $pricingType = $product['pricing_type'] ?? 'manual';
        $isFreeProduct = !empty($product['is_free']);

        // بررسی اتصال به تمپلیت قیمت‌گذاری منابع سخت‌افزاری
        $templateId = !empty($specs['pricing_template_id']) ? (int)$specs['pricing_template_id'] : null;
        if (!$templateId && !empty($specs['is_custom']) && !empty($product['group_id'])) {
            try {
                $groupRow = $this->db->fetchOne("SELECT custom_pricing_template_id FROM `vn_product_groups` WHERE id = ?", [$product['group_id']]);
                if (!empty($groupRow['custom_pricing_template_id'])) {
                    $templateId = (int)$groupRow['custom_pricing_template_id'];
                    $pricingType = 'template';
                }
            } catch (\Throwable $t) {}
        }
        if (!$templateId && ($pricingType === 'template' || !empty($specs['is_custom'])) && !empty($product['pricing_template_id'])) {
            $templateId = (int)$product['pricing_template_id'];
        }

        $template = null;
        if (!empty($templateId)) {
            $template = $this->db->fetchOne("SELECT * FROM `vn_pricing_templates` WHERE `id` = ? AND is_active = 1", [$templateId]);
            if ($template) {
                $pricingType = 'template';
            }
        }

        if (!$template && $pricingType === 'manual' && (int)($product['price_monthly_irr'] ?? 0) === 0) {
            $pricingType = ($product['pricing_mode'] ?? '') === 'resource_formula' ? 'resource_template' : 'manual';
            if ($pricingType === 'manual') {
                $product['price_monthly_irr'] = (int)($product['base_price_irr'] ?? 0);
            }
        }

        if ($pricingType === 'template' && !$template) {
            $pricingType = 'manual';
            $product['price_monthly_irr'] = 0;
        }
        $isFree = $isFreeProduct || ($template && !empty($template['is_free']));

        $monthlyTotalIrr = 0;
        $breakdown = [];

        if ($isFree) {
            // حالت پلن کاملاً رایگان (Free Plan)
            $monthlyTotalIrr = 0;
            $breakdown = [
                'mode'       => 'free',
                'is_free'    => true,
                'template'   => $template ? $template['name'] : null,
                'cpu'        => ['quantity' => $cpu, 'rate' => 0, 'total' => 0],
                'ram'        => ['quantity' => $ram, 'rate' => 0, 'total' => 0],
                'disk'       => ['quantity' => $disk, 'rate' => 0, 'total' => 0, 'type' => $diskType],
                'ip'         => ['quantity' => $ips, 'rate' => 0, 'total' => 0]
            ];
        } elseif ($pricingType === 'manual' || $pricingType === 'manual_cycles') {
            // حالت قیمت‌گذاری دوره‌ای دستی و اختصاصی (۱ ماهه، ۳ ماهه، ۶ ماهه، سالانه)
            $monthlyTotalIrr = (int)($product['price_monthly_irr'] ?? 0);
            $breakdown = [
                'mode'       => 'manual_cycles',
                'is_manual'  => true,
                'cpu'        => ['quantity' => $cpu, 'rate' => 0, 'total' => 0],
                'ram'        => ['quantity' => $ram, 'rate' => 0, 'total' => 0],
                'disk'       => ['quantity' => $disk, 'rate' => 0, 'total' => 0, 'type' => $diskType],
                'ip'         => ['quantity' => $ips, 'rate' => 0, 'total' => 0]
            ];
        } else {
            // حالت محاسبه پویا با تمپلیت نرخ منابع سخت‌افزاری (هسته پردازنده، رم، دیسک، آی‌پی)
            if ($template) {
                $rateCpu  = (int)($template['rate_cpu_core_irr'] ?? 200000);
                $rateRam  = (int)($template['rate_ram_gb_irr'] ?? 150000);
                $diskKey  = ($diskType === 'ssd') ? 'rate_disk_ssd_irr' : 'rate_disk_nvme_irr';
                $rateDisk = (int)($template[$diskKey] ?? ($template['rate_disk_nvme_irr'] ?? 20000));
                $rateIp   = (int)($template['rate_extra_ip_irr'] ?? 400000);
                $baseFee  = (int)($template['base_fee_irr'] ?? 0);
            } else {
                // نرخ‌های سراسری پیش‌فرض در صورت نبود تمپلیت
                $rateCpu  = (int)($rates['cpu_core']['rate_monthly_irr'] ?? 4500000);
                $rateRam  = (int)($rates['ram_gb']['rate_monthly_irr'] ?? 2800000);
                $diskKey  = ($diskType === 'ssd') ? 'disk_ssd_gb' : 'disk_nvme_gb';
                $rateDisk = (int)($rates[$diskKey]['rate_monthly_irr'] ?? 350000);
                $rateIp   = (int)($rates['extra_ip']['rate_monthly_irr'] ?? 4000000);
                $baseFee  = (int)($product['base_price_irr'] ?? 0);
            }

            $costCpu  = $cpu * $rateCpu;
            $costRam  = $ram * $rateRam;
            $costDisk = $disk * $rateDisk;
            $extraIps = max(0, $ips - 1);
            $costIp   = $extraIps * $rateIp;

            $monthlyTotalIrr = $baseFee + $costCpu + $costRam + $costDisk + $costIp;

            $breakdown = [
                'mode'          => 'resource_template',
                'template_id'   => $template ? (int)$template['id'] : null,
                'template_name' => $template ? $template['name'] : 'نرخ روز سخت‌افزار',
                'base_fee'      => $baseFee,
                'cpu'           => ['quantity' => $cpu, 'rate' => $rateCpu, 'total' => $costCpu],
                'ram'           => ['quantity' => $ram, 'rate' => $rateRam, 'total' => $costRam],
                'disk'          => ['quantity' => $disk, 'rate' => $rateDisk, 'total' => $costDisk, 'type' => $diskType],
                'extra_ip'      => ['quantity' => $extraIps, 'rate' => $rateIp, 'total' => $costIp]
            ];
        }

        // اعمال دوره صورتحساب (Billing Cycle)
        $cycleInfo = self::BILLING_CYCLES[$billingCycle] ?? self::BILLING_CYCLES['monthly'];
        $months = $cycleInfo['months'];
        $cycleDiscountPercent = $cycleInfo['discount_percent'];

        // پشتیبانی از قیمت‌های دستی دوره‌ای تعریف‌شده توسط ادمین در محصول
        $hasCustomCyclePrice = false;
        $customCyclePriceIrr = 0;

        if ($isFree) {
            $hasCustomCyclePrice = true;
            $customCyclePriceIrr = 0;
        } elseif (!empty($product['is_onetime']) && !empty($product['price_onetime_irr'])) {
            $hasCustomCyclePrice = true;
            $customCyclePriceIrr = (int)$product['price_onetime_irr'];
        } elseif ($pricingType === 'manual' || $pricingType === 'manual_cycles') {
            if ($billingCycle === 'monthly' && isset($product['price_monthly_irr'])) {
                $hasCustomCyclePrice = true;
                $customCyclePriceIrr = (int)$product['price_monthly_irr'];
            } elseif ($billingCycle === 'quarterly' && !empty($product['price_quarterly_irr'])) {
                $hasCustomCyclePrice = true;
                $customCyclePriceIrr = (int)$product['price_quarterly_irr'];
            } elseif ($billingCycle === 'semi_annually' && !empty($product['price_semiannual_irr'])) {
                $hasCustomCyclePrice = true;
                $customCyclePriceIrr = (int)$product['price_semiannual_irr'];
            } elseif ($billingCycle === 'annually' && !empty($product['price_annual_irr'])) {
                $hasCustomCyclePrice = true;
                $customCyclePriceIrr = (int)$product['price_annual_irr'];
            }
        }

        if ($hasCustomCyclePrice) {
            $subtotalBeforeCycleDiscount = self::wholeToman($customCyclePriceIrr);
            $cycleDiscountAmount = 0;
            $subtotalIrr = $subtotalBeforeCycleDiscount;
        } else {
            $subtotalBeforeCycleDiscount = self::wholeToman($monthlyTotalIrr * $months);
            $cycleDiscountAmount = self::cycleDiscount($subtotalBeforeCycleDiscount, $cycleDiscountPercent);
            $subtotalIrr = $subtotalBeforeCycleDiscount - $cycleDiscountAmount;
        }

        // اعمال کوپن تخفیف
        $couponData = null;
        $couponDiscountIrr = 0;
        if (!empty($couponCode)) {
            $couponResult = $this->validateCoupon($couponCode, $subtotalIrr, $userId, (int)$product['id'], $custom);
            if ($couponResult['valid']) {
                $couponData = $couponResult['coupon'];
                $couponDiscountIrr = $couponResult['discount_amount_irr'];
            }
        }

        $finalTotalIrr = max(0, $subtotalIrr - $couponDiscountIrr);
        $finalTotalToman = (int)floor($finalTotalIrr / 10);

        return [
            'success'               => true,
            'product_id'            => (int)$product['id'],
            'product_name'          => $product['name'],
            'pricing_mode'          => $breakdown['mode'] ?? $pricingType,
            'specs'                 => [
                'cpu'       => $cpu,
                'ram_gb'    => $ram,
                'disk_gb'   => $disk,
                'ips'       => $ips,
                'disk_type' => $diskType
            ],
            'monthly_rate_irr'      => $monthlyTotalIrr,
            'monthly_rate_toman'    => (int)floor($monthlyTotalIrr / 10),
            'billing_cycle'         => $billingCycle,
            'billing_cycle_info'    => $cycleInfo,
            'months'                => $months,
            'subtotal_before_discount_irr' => $subtotalBeforeCycleDiscount,
            'cycle_discount_amount_irr'    => $cycleDiscountAmount,
            'subtotal_irr'          => $subtotalIrr,
            'coupon_code'           => $couponData['code'] ?? null,
            'coupon_valid'          => !empty($couponResult['valid']),
            'coupon_message'        => !empty($couponCode) ? ($couponResult['message'] ?? null) : null,
            'coupon_discount_irr'   => $couponDiscountIrr,
            'is_free'               => $finalTotalIrr === 0 && ($isFree || $couponDiscountIrr > 0),
            'total_irr'             => $finalTotalIrr,
            'total_toman'           => $finalTotalToman,
            'total_toman_formatted' => ($finalTotalToman === 0 ? 'رایگان (Free)' : number_format($finalTotalToman) . ' تومان'),
            'breakdown'             => $breakdown
        ];
    }

    /**
     * محاسبه مبلغ فاکتور تمدید با نرخ اختصاصی سرویس یا نرخ روز
     */
    public function calculateRenewalPrice(int $serviceId): array
    {
        $service = $this->db->fetchOne("
            SELECT s.*, p.name AS product_name
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.id = ?
        ", [$serviceId]);

        if (!$service) {
            throw new \RuntimeException("سرویس جهت محاسبه تمدید یافت نشد.");
        }

        return $this->renewalQuote($service);
    }

    public function renewalQuote(array $service): array
    {
        $specs = json_decode($service['specs'] ?? '[]', true) ?: [];
        $cycle = $service['billing_cycle'] ?: 'monthly';
        if ($service['renewal_override_irr'] === null) {
            $product = $this->db->fetchOne('SELECT * FROM vn_products WHERE id = ?', [$service['product_id']]);
            if (!$product) {
                throw new \InvalidArgumentException('محصول سرویس یافت نشد.');
            }
            $server = $this->db->fetchOne('SELECT custom_disk_type FROM vn_module_servers WHERE id = ? AND module = ?',
                [$service['module_server_id'] ?? null, $service['module'] ?? null]);
            $product['disk_type'] = $specs['disk_type'] = $server['custom_disk_type'] ?? 'nvme';
            return $this->calculatePrice($product, $specs, $cycle, null, (int)$service['user_id']);
        }

        $total = (int)$service['renewal_override_irr'];
        $toman = intdiv($total, 10);
        $cycleInfo = self::BILLING_CYCLES[$cycle] ?? self::BILLING_CYCLES['monthly'];
        $cycleInfo['discount_percent'] = 0;
        $monthly = intdiv($total, $cycleInfo['months']);
        return [
            'success' => true,
            'product_id' => (int)$service['product_id'],
            'product_name' => $service['product_name'],
            'pricing_mode' => 'service_override',
            'specs' => $specs,
            'monthly_rate_irr' => $monthly,
            'monthly_rate_toman' => intdiv($monthly, 10),
            'billing_cycle' => $cycle,
            'billing_cycle_info' => $cycleInfo,
            'months' => $cycleInfo['months'],
            'subtotal_before_discount_irr' => $total,
            'cycle_discount_amount_irr' => 0,
            'subtotal_irr' => $total,
            'coupon_code' => null,
            'coupon_valid' => false,
            'coupon_message' => null,
            'coupon_discount_irr' => 0,
            'is_free' => $total === 0,
            'total_irr' => $total,
            'total_toman' => $toman,
            'total_toman_formatted' => $total === 0 ? 'رایگان' : number_format($toman) . ' تومان',
            'breakdown' => ['mode' => 'service_override'],
        ];
    }

    /**
     * اعتبارسنجی جامع کد تخفیف با بررسی تاریخ، حداقل خرید، سقف و سفارش اول
     */
    public function validateCoupon(string $code, int $subtotalIrr, ?int $userId = null, ?int $productId = null, bool $custom = false): array
    {
        $code = strtoupper(trim($code));
        $coupon = $this->db->fetchOne("SELECT * FROM `vn_discounts` WHERE `code` = ? AND `is_active` = 1", [$code]);

        if (!$coupon) {
            return ['valid' => false, 'message' => 'کد تخفیف واردشده نامعتبر یا غیرفعال است.'];
        }
        if (!empty($coupon['custom_order_only']) && (!$custom || empty($coupon['product_id']))) {
            return ['valid' => false, 'message' => 'این کد تخفیف فقط برای سفارش سفارشی محصول تعیین‌شده قابل استفاده است.'];
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($coupon['valid_from']) && $now < $coupon['valid_from']) {
            return ['valid' => false, 'message' => 'زمان استفاده از این کد تخفیف هنوز آغاز نشده است.'];
        }

        if (!empty($coupon['valid_until']) && $now > $coupon['valid_until']) {
            return ['valid' => false, 'message' => 'مهلت اعتبار این کد تخفیف به پایان رسیده است.'];
        }

        if ($coupon['usage_limit'] !== null && (int)$coupon['times_used'] >= (int)$coupon['usage_limit']) {
            return ['valid' => false, 'message' => 'ظرفیت استفاده از این کد تخفیف تکمیل شده است.'];
        }

        if ($subtotalIrr < (int)$coupon['min_order_irr']) {
            $minToman = number_format((int)($coupon['min_order_irr'] / 10));
            return ['valid' => false, 'message' => "حداقل مبلغ سفارش برای استفاده از این کوپن {$minToman} تومان می‌باشد."];
        }

        // بررسی تخصیص به سرویس یا محصول مشخص
        if (!empty($coupon['product_id'])) {
            $matches = (int)$coupon['product_id'] === (int)$productId;
            if (!$matches && $custom && $productId) {
                // Keep discounts issued for the group's previous custom checkout identity.
                $matches = (bool)$this->db->fetchColumn('SELECT 1 FROM vn_products p
                    JOIN vn_product_groups g ON g.id = p.group_id
                    JOIN vn_products legacy ON legacy.id = g.custom_preset_id AND legacy.group_id = g.id AND legacy.module = p.module
                    WHERE p.id = ? AND p.custom_only = 1 AND legacy.id = ?', [$productId, $coupon['product_id']]);
            }
            if (!$matches) {
                $allowedProduct = $this->db->fetchOne("SELECT name FROM `vn_products` WHERE id = ?", [$coupon['product_id']]);
                $allowedName = $allowedProduct['name'] ?? 'سرویس خاص';
                return ['valid' => false, 'message' => "این کد تخفیف فقط برای سرویس «{$allowedName}» قابل استفاده می‌باشد."];
            }
        }

        // بررسی تخفیف سفارش اول
        if (!empty($coupon['first_order_only']) && $userId) {
            $existingOrders = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM `vn_orders` WHERE `user_id` = ? AND `status` IN ('completed', 'processing')",
                [$userId]
            );
            if ($existingOrders > 0) {
                return ['valid' => false, 'message' => 'این کد تخفیف فقط مختص اولین خرید کاربران جدید می‌باشد.'];
            }
        }

        // محاسبه مبلغ کسر تخفیف
        $discountAmount = 0;
        if ($coupon['type'] === 'percent') {
            $discountAmount = intdiv($subtotalIrr * (int)$coupon['value'], 100);
            if (!empty($coupon['max_discount_irr']) && $discountAmount > (int)$coupon['max_discount_irr']) {
                $discountAmount = (int)$coupon['max_discount_irr'];
            }
        } else {
            $discountAmount = (int)$coupon['value'];
        }

        // Never exceed a coupon cap or turn a partial discount into a free order.
        $discountAmount = intdiv(min($subtotalIrr, $discountAmount), 10) * 10;

        return [
            'valid'               => true,
            'coupon'              => $coupon,
            'discount_amount_irr' => $discountAmount,
            'message'             => 'کد تخفیف با موفقیت اعمال گردید.'
        ];
    }
}
