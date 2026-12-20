<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\CustomBuild;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\PricingEngine;

use VnServer\Core\PageWindow;
use VnServer\Core\ProductRemoval;
use VnServer\Core\Router;
use VnServer\Core\SalesCatalog;

final class ProductController extends AdminController
{
    public function products(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $filters = $this->productFilters();
        $groupFilter = $filters['group'] ?? '';
        $statusFilter = $filters['status'] ?? '';
        $query = $filters['q'] ?? '';
        $conditions = ['p.archived_at IS NULL', 'p.custom_only = 0'];
        $params = [];
        if ($groupFilter === 'ungrouped') {
            $conditions[] = 'g.id IS NULL';
        } elseif ($groupFilter !== '') {
            $conditions[] = 'g.id = ?';
            $params[] = (int)$groupFilter;
        }
        if ($statusFilter !== '') {
            $conditions[] = 'p.is_active = ?';
            $params[] = $statusFilter === 'active' ? 1 : 0;
        }
        if ($query !== '') {
            $like = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.slug LIKE ? ESCAPE '!' OR CAST(p.id AS CHAR) = ?)";
            array_push($params, $like, $like, ltrim($query, '#'));
        }

        $catalog = '
            FROM `vn_products` p
            LEFT JOIN `vn_product_groups` g ON p.group_id = g.id';
        $where = ' WHERE ' . implode(' AND ', $conditions);
        $totalProducts = (int)$this->db->fetchColumn('SELECT COUNT(*) FROM vn_products WHERE archived_at IS NULL AND custom_only = 0');
        $resultCount = $filters ? (int)$this->db->fetchColumn('SELECT COUNT(*)' . $catalog . $where, $params) : $totalProducts;
        $page = new PageWindow($_GET['page'] ?? null);
        $products = $page->rows($this->db->fetchAll("
            SELECT p.*, g.name as group_name, g.slug as group_slug, s.name as server_name, t.name as template_name
            $catalog
            LEFT JOIN `vn_module_servers` s ON p.server_id = s.id
            LEFT JOIN `vn_pricing_templates` t ON p.pricing_template_id = t.id
            $where ORDER BY p.sort_order ASC, p.id ASC " . $page->limitSql(), $params));

        $groups = $this->db->fetchAll("
            SELECT g.*,
                   (SELECT COUNT(*) FROM `vn_products` p WHERE p.group_id = g.id AND p.custom_only = 0) as products_count,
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
        $customPresets = $this->db->fetchAll("SELECT id, group_id, name, module, server_id FROM vn_products
            WHERE is_active = 1 AND archived_at IS NULL AND is_onetime = 0 AND is_free = 0 AND custom_only = 0 ORDER BY sort_order, id");

        require dirname(__DIR__, 2) . '/views/admin/products.php';
    }

    private function productFilters(): array
    {
        $group = $_GET['group'] ?? '';
        $status = $_GET['status'] ?? '';
        $query = $_GET['q'] ?? '';

        return array_filter([
            'group' => is_string($group) && ($group === 'ungrouped' || preg_match('/^[1-9][0-9]{0,9}$/D', $group)) ? $group : '',
            'status' => in_array($status, ['active', 'inactive'], true) ? $status : '',
            'q' => is_string($query) ? mb_substr(trim($query), 0, 100, 'UTF-8') : '',
        ], static fn(string $value): bool => $value !== '');
    }

    private function productRedirect(): string
    {
        if (!empty($_POST['from_config'])) {
            return '/' . $this->adminSlug . '/config?tab=products';
        }
        $url = '/' . $this->adminSlug . '/products';
        $filters = $this->productFilters();
        return $filters ? $url . '?' . http_build_query($filters) . '#product-list' : $url;
    }

    public function saveProduct(): void
    {
        $this->requireAdminAuth();
        $fail = function (string $message, int $status = 422): never {
            if (Router::isJsonRequest()) {
                Router::json(['success' => false, 'message' => $message], $status);
            }
            $_SESSION['flash_error'] = $message;
            header('Location: ' . $this->productRedirect(), true, 303);
            exit;
        };
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $groupId     = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $category    = $_POST['category'] ?? 'cloudvps';
        $module      = is_string($_POST['module'] ?? null) ? $_POST['module'] : '';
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
        if ($serverId && !$target) {
            $fail('سرور انتخابی فعال نیست یا به ماژول انتخابی تعلق ندارد.');
        }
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
        try {
            $hardware = $this->hardwareFields();
        } catch (\DomainException $error) {
            $fail($error->getMessage());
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
        $policy = $_POST['cancel_policy'] ?? 'admin';
        if (!in_array($policy, ['admin', 'cancel', 'refund'], true)) {
            $fail('روش لغو سرویس نامعتبر است.');
        }

        $data = [
            'name'                 => $name,
            'slug'                 => $slug,
            'group_id'             => $groupId,
            'pricing_template_id'  => $pricingTemplateId,
            'cancel_policy'        => $policy,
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
        ] + $hardware;

        try {
            if ($id) {
                $updated = $this->db->update('vn_products', $data, 'id = ? AND archived_at IS NULL AND custom_only = 0', [$id]);
                if (!$updated && !$this->db->fetchOne('SELECT id FROM vn_products WHERE id = ? AND archived_at IS NULL AND custom_only = 0', [$id])) {
                    $fail('این محصول دیگر در فهرست محصولات نیست.', 404);
                }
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

        $redirectUrl = $this->productRedirect();
        if (Router::isJsonRequest()) {
            Router::json(['success' => true, 'redirect' => $redirectUrl]);
        }
        header('Location: ' . $redirectUrl, true, 303);
        exit;
    }

    public function deleteProduct(): void
    {
        $this->requireAdminAuth();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        try {
            if ($id === false) {
                throw new \DomainException('شناسهٔ محصول معتبر نیست.');
            }
            (new ProductRemoval($this->db))->remove($id);
            $_SESSION['flash_success'] = 'پلن از فهرست محصولات حذف شد و سوابق سفارش‌ها و سرویس‌ها حفظ شدند.';
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        } catch (\PDOException $error) {
            error_log('Product removal failed: SQLSTATE ' . $error->getCode());
            $_SESSION['flash_error'] = 'حذف محصول انجام نشد. دوباره تلاش کنید.';
        }

        header('Location: ' . $this->productRedirect(), true, 303);
        exit;
    }

    private function hardwareFields(): array
    {
        $hardware = [];
        foreach (['cpu_model' => 'مدل پردازنده', 'ram_type' => 'نوع حافظهٔ رم'] as $field => $label) {
            $raw = $_POST[$field] ?? '';
            if (!is_string($raw) || preg_match('/^[^\x00-\x1f\x7f]{0,100}$/uD', $raw) !== 1) {
                throw new \DomainException($label . ' باید حداکثر ۱۰۰ نویسه و در یک خط باشد.');
            }
            $value = trim($raw);
            $hardware[$field] = $value === '' ? null : $value;
        }
        return $hardware;
    }

    private function groupDiskType(): ?string
    {
        $type = $_POST['custom_disk_type'] ?? '';
        if (!in_array($type, ['', 'ssd', 'nvme'], true)) {
            throw new \DomainException('نوع دیسک سفارش سفارشی نامعتبر است.');
        }
        return $type === '' ? null : $type;
    }

    private function groupPreview(array $settings, string $module, ?int $groupId, ?int $serverId, ?int $presetId, ?string $diskType): array
    {
        $driver = ModuleRegistry::classes()[$module] ?? null;
        if (!$driver) {
            throw new \DomainException('برای ساخت اختصاصی یک ماژول فعال انتخاب کنید.');
        }
        $registry = new ModuleRegistry($this->db);
        $plans = $this->db->fetchAll("SELECT * FROM vn_products WHERE group_id = ? AND module = ?
            AND is_active = 1 AND archived_at IS NULL AND is_onetime = 0 AND is_free = 0 AND custom_only = 0
            ORDER BY sort_order, id", [$groupId, $module]);
        $preset = null;
        foreach ($plans as $plan) {
            if ($presetId && (int)$plan['id'] !== $presetId) continue;
            $node = $registry->target(array_replace($plan, ['server_id' => $plan['server_id'] ?: $serverId]));
            if ($node && (!$serverId || (int)$node['id'] === $serverId)) {
                $preset = $plan;
                break;
            }
        }
        if (!$preset && $presetId) {
            throw new \DomainException('پلن پایه باید فعال و به سرور و ماژول همین گروه متصل باشد.');
        }
        $rates = (new PricingEngine())->getActiveRates();
        $standalone = !$preset && $driver::supportsStandaloneCustomBuild();
        $defaults = $preset || $standalone ? $driver::customBuildDefaults($preset ?? []) : [];
        $product = $preset ?? ['module' => $module, 'disk_type' => 'nvme'];
        $target = $registry->target(['module' => $module, 'server_id' => ($preset['server_id'] ?? null) ?: $serverId]);
        $product['custom_disk_type'] = $target['custom_disk_type'] ?? null;
        $product['group_disk_type'] = $diskType;
        $product['group_ram_type'] = is_string($_POST['ram_type'] ?? null) ? $_POST['ram_type'] : null;
        $product['custom_settings'] = json_encode($settings, JSON_THROW_ON_ERROR);
        $product['custom_preset_id'] = $presetId;
        $product['group_module'] = $module;
        $type = CustomBuild::diskType($product);
        foreach (CustomBuild::RESOURCES as $key => [$label, $rateKey]) {
            $interval = $settings['bounds'][$key]['interval'] ?? null;
            $base = max(1, (int)($rates[$rateKey ?? "disk_{$type}_gb"]['step_value'] ?? 1));
            if ($interval && $interval % $base !== 0) {
                throw new \DomainException("فاصلهٔ انتخاب برای $label باید مضربی از $base باشد.");
            }
        }
        $limits = CustomBuild::limits($product, $rates, $type);
        $initial = CustomBuild::suggest($limits, $settings['ratios'] ?? [], []);
        if (!$initial) {
            throw new \DomainException('برای ' . strtoupper($type) . ' ترکیب قابل فروش پیدا نشد. بازهٔ منابع را بیشتر کنید یا نسبت‌ها را تغییر دهید.');
        }
        return [
            'name' => $preset['name'] ?? null,
            'standalone' => $standalone,
            'defaults' => $defaults,
            'examples' => [$type => ['initial' => $initial, 'limits' => $limits]],
        ];
    }

    public function previewGroup(): void
    {
        $this->requireAdminAuth();
        $module = is_string($_POST['module'] ?? null) ? $_POST['module'] : '';
        try {
            $preview = $this->groupPreview(CustomBuild::fromForm($_POST, $module), $module,
                (int)($_POST['id'] ?? 0), (int)($_POST['server_id'] ?? 0) ?: null, (int)($_POST['custom_preset_id'] ?? 0) ?: null,
                $this->groupDiskType());
            Router::json(['success' => true] + $preview);
        } catch (\DomainException $error) {
            Router::json(['success' => false, 'message' => $error->getMessage()], 422);
        }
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
        $allowCustom = !empty($_POST['allow_custom_specs']);
        $customCancelPolicy = $_POST['custom_cancel_policy'] ?? '';
        $module      = is_string($_POST['module'] ?? null) ? $_POST['module'] : '';
        $serverId    = (int)($_POST['server_id'] ?? 0) ?: null;
        $presetId    = $allowCustom ? ((int)($_POST['custom_preset_id'] ?? 0) ?: null) : null;
        $templateId  = (int)($_POST['custom_pricing_template_id'] ?? 0) ?: null;
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products';
        try {
            $hardware = $this->hardwareFields();
            $diskType = $this->groupDiskType();
            if ($name === '' || !preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/', $slug)) {
                throw new \DomainException('نام گروه و شناسهٔ انگلیسی معتبر وارد کنید.');
            }
            if ($module !== 'none' && !isset(ModuleRegistry::manageable()[$module])) {
                throw new \DomainException('ماژول گروه معتبر نیست.');
            }
            $registry = new \VnServer\Core\ModuleRegistry($this->db);
            if ($serverId !== null && !$registry->target(['server_id' => $serverId, 'module' => $module])) {
                throw new \DomainException('سرور مقصد باید فعال و سازگار با ماژول گروه باشد.');
            }
            if ($allowCustom && ($module === 'none' || !$this->db->fetchOne(
                'SELECT id FROM vn_pricing_templates WHERE id = ? AND is_active = 1', [$templateId]
            ))) {
                throw new \DomainException('برای سفارش اختصاصی، ماژول و الگوی نرخ فعال انتخاب کنید.');
            }
            if ($allowCustom && !in_array($customCancelPolicy, ['', 'admin', 'cancel', 'refund'], true)) {
                throw new \DomainException('روش لغو سرویس سفارشی نامعتبر است.');
            }
            $settings = $allowCustom ? CustomBuild::fromForm($_POST, $module) : [];
            if ($allowCustom) {
                $this->groupPreview($settings, $module, $id, $serverId, $presetId, $diskType);
            }
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
            header('Location: ' . $redirectUrl, true, 303);
            return;
        }

        if (!$allowCustom && $id) {
            $previous = $this->db->fetchOne('SELECT module, custom_preset_id, custom_settings, custom_pricing_template_id
                FROM vn_product_groups WHERE id = ?', [$id]);
            if (($previous['module'] ?? null) === $module) {
                $presetId = $previous['custom_preset_id'];
                $templateId = $previous['custom_pricing_template_id'];
                $settings = CustomBuild::settings($previous);
            }
        }

        $data = [
            'name'                       => $name,
            'slug'                       => $slug,
            'headline'                   => $headline,
            'description'                => $description,
            'allow_custom_specs'         => (int)$allowCustom,
            'custom_pricing_template_id' => $templateId,
            'custom_preset_id'           => $presetId,
            'custom_settings'            => $settings ? json_encode($settings, JSON_THROW_ON_ERROR) : null,
            'custom_disk_type'           => $diskType,
            'module'                     => $module,
            'server_id'                  => $serverId,
            'icon'                       => $icon,
            'sort_order'                 => $sortOrder,
            'is_active'                  => $isActive
        ] + $hardware;

        $editing = (bool)$id;
        if ($allowCustom) {
            $data['custom_cancel_policy'] = $customCancelPolicy === '' ? null : $customCancelPolicy;
        }
        $this->db->beginTransaction();
        try {
            if ($editing) {
                $this->db->fetchOne('SELECT id FROM vn_products WHERE slug = ? AND custom_only = 1 FOR UPDATE', [':custom-group:' . $id]);
                $this->db->update('vn_product_groups', $data, 'id = ?', [$id]);
            } else {
                $id = $this->db->insert('vn_product_groups', $data);
            }
            SalesCatalog::syncGroupProducts($this->db->getPdo(), $id);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        $_SESSION['flash_success'] = $editing ? "گروه محصول '{$name}' ویرایش شد." : "گروه محصول جدید '{$name}' ایجاد گردید.";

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
}
