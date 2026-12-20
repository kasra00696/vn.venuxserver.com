<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\PersianDate;
use VnServer\Core\SalesCatalog;

final class PricingController extends AdminController
{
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

        require_once dirname(__DIR__, 2) . '/views/admin/rates.php';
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
            $connectedProducts = $this->db->fetchAll("SELECT p.id, default_cpu, default_ram_gb, default_disk_gb, default_ips, node.custom_disk_type AS disk_type FROM vn_products p " . \VnServer\Core\ModuleRegistry::PRODUCT_SERVER_JOIN . " WHERE `pricing_template_id` = ? AND `pricing_type` = 'template'", [$id]);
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
        $products = $this->db->fetchAll("SELECT id, name, category FROM vn_products WHERE is_active = 1 AND archived_at IS NULL AND custom_only = 0 ORDER BY sort_order, id");
        $customProducts = (new SalesCatalog($this->db))->customCouponProducts();

        require_once dirname(__DIR__, 2) . '/views/admin/discounts.php';
    }

    public function saveDiscount(): void
    {
        $this->requireAdminAuth();
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $type        = $_POST['type'] ?? 'percent';
        $value       = (int)($_POST['value'] ?? 0);
        $target      = $_POST['product_id'] ?? '';
        $maxDiscount = !empty($_POST['max_discount_irr']) ? (int)$_POST['max_discount_irr'] : null;
        $minOrder    = (int)($_POST['min_order_irr'] ?? 0);
        $usageLimit  = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
        $firstOrder  = isset($_POST['first_order_only']) ? 1 : 0;
        $expiryInput = $_POST['valid_until_persian'] ?? '';
        $expiryDate  = PersianDate::parse($expiryInput);
        if (!empty($_POST['valid_until']) || ((!is_string($expiryInput) || trim($expiryInput) !== '') && $expiryDate === null)) {
            $_SESSION['flash_error'] = 'تاریخ انقضای شمسی را به شکل ۱۴۰۵/۱۲/۲۹ وارد کنید.';
            header('Location: /' . $this->adminSlug . '/discounts', true, 303);
            return;
        }
        $validUntil = $expiryDate === null ? null : $expiryDate . ' 23:59:59';

        $customOnly = is_string($target) && str_starts_with($target, 'custom:');
        $productId = null;
        if ($target !== '') {
            $productId = filter_var($customOnly ? substr($target, 7) : $target, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $validTarget = $productId !== false && ($customOnly
                ? (new SalesCatalog($this->db))->customCouponProducts($productId)
                : $this->db->fetchColumn('SELECT id FROM vn_products WHERE id = ? AND is_active = 1 AND archived_at IS NULL AND custom_only = 0', [$productId]));
            if (!$validTarget) {
                $_SESSION['flash_error'] = 'محصول انتخاب‌شده برای این کوپن معتبر نیست.';
                header('Location: /' . $this->adminSlug . '/discounts', true, 303);
                return;
            }
        }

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
            'custom_order_only' => (int)$customOnly,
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
}
