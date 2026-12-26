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
            SELECT p.*, g.name as group_name, g.slug as group_slug, node.name as server_name, t.name as template_name, " . ModuleRegistry::HARDWARE_COLUMNS . "
            $catalog " . ModuleRegistry::PRODUCT_SERVER_JOIN . "
            LEFT JOIN `vn_pricing_templates` t ON p.pricing_template_id = t.id
            $where ORDER BY p.sort_order ASC, p.id ASC " . $page->limitSql(), $params));
        // A node's disk can change without the product being saved again.
        $prices = new PricingEngine();
        foreach ($products as $index => $product) {
            if ($product['pricing_type'] === 'template' && !$product['is_onetime']) {
                $products[$index]['price_monthly_irr'] = $prices->calculatePrice($product)['total_irr'];
                $products[$index]['price_quarterly_irr'] = $prices->calculatePrice($product, [], 'quarterly')['total_irr'];
            }
        }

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
            SELECT id, name, module, hostname, status, custom_disk_type
            FROM `vn_module_servers`
            ORDER BY id DESC
        ");

        $rates = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` ORDER BY `id` ASC");
        $copySources = $this->db->fetchAll(
            'SELECT id, name, slug, group_id FROM vn_products
             WHERE archived_at IS NULL AND custom_only = 0 ORDER BY name, id'
        );
        $hasGroupBuilder = true;

        require dirname(__DIR__, 2) . '/views/admin/products.php';
    }

    private function copySource(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM vn_products WHERE id = ? AND archived_at IS NULL AND custom_only = 0',
            [$id]
        ) ?: null;
    }

    public function productCopy(): void
    {
        $this->requireAdminAuth();
        header('Cache-Control: no-store');
        $id = filter_var($_GET['source'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $id ? $this->copySource($id) : null;
        if (!$product) {
            Router::json(['message' => 'محصول مبنا دیگر در فهرست محصولات نیست.'], 404);
        }

        $number = 1;
        do {
            $suffix = $number === 1 ? '-copy' : '-copy-' . $number;
            $slug = substr($product['slug'], 0, 100 - strlen($suffix)) . $suffix;
            ++$number;
        } while ($this->db->fetchColumn('SELECT id FROM vn_products WHERE slug = ?', [$slug]));

        Router::json(['product' => $product, 'slug' => $slug]);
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
        $source = null;
        if (!$id && !empty($_POST['copy_source_id'])) {
            $sourceId = filter_var($_POST['copy_source_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $source = $sourceId ? $this->copySource($sourceId) : null;
            if (!$source) {
                $fail('محصول مبنا دیگر در فهرست محصولات نیست.', 404);
            }
        }
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $groupId     = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $category    = $_POST['category'] ?? $source['category'] ?? 'cloudvps';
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
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target(['module' => $module, 'server_id' => $serverId]);
        $diskType = $target['custom_disk_type'] ?? 'nvme';
        $description = trim($_POST['description'] ?? $source['description'] ?? '');

        // قیمت‌گذاری
        $priceMonthly    = (int)($_POST['price_monthly_irr'] ?? 0);
        $priceQuarterly  = (int)($_POST['price_quarterly_irr'] ?? 0);
        $priceSemiannual = (int)($_POST['price_semiannual_irr'] ?? 0);
        $priceAnnual     = (int)($_POST['price_annual_irr'] ?? 0);
        $priceOnetime    = (int)($_POST['price_onetime_irr'] ?? $source['price_onetime_irr'] ?? 0);
        $isOnetime       = (int)!empty($_POST['is_onetime'] ?? $source['is_onetime']);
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
        $isManual = $module === 'manual';
        $moduleAdmin = $registry->admin($module);
        if (!$isManual && !$moduleAdmin) $fail('ماژول محصول معتبر نیست.');
        if ($isManual && !$serverId) $fail('سرور مقصد را برای تحویل دستی انتخاب کنید.');
        $moduleConfig = $moduleAdmin?->config($fail) ?? [];
        if ($module === 'virtualizor' && ($source['module'] ?? null) === $module) {
            $sourceConfig = json_decode($source['module_config'] ?? '{}', true);
            $moduleConfig['speed_mbps'] = $sourceConfig['speed_mbps'] ?? $moduleConfig['speed_mbps'];
        }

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
        if (min($cpu, $ram, $disk, $ips) < 1) {
            $fail('مقادیر پردازنده، حافظه، دیسک و تعداد IP را بررسی کنید.');
        }
        if ($groupId && !$this->db->fetchOne('SELECT id FROM vn_product_groups WHERE id = ?', [$groupId])) {
            $fail('گروه انتخاب‌شده دیگر وجود ندارد.');
        }
        if (isset($_POST['is_active'])) {
            if (!$target || (!$isManual && !$registry->driver($target))) {
                $fail('برای پلن فعال، یک نود معتبر و سازگار با ماژول انتخاب کنید.');
            }
            if ($isManual && !\VnServer\Core\ServiceCredentials::available()) {
                $fail('برای فعال‌کردن تحویل دستی، کلید رمزگذاری اطلاعات ورود سرویس باید روی سرور تنظیم شده باشد.');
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
                if ($moduleAdmin) {
                    $moduleConfig = $moduleAdmin->activate($moduleConfig, $registry->driver($target), $fail);
                }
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
            'module_config'        => !empty($moduleConfig) ? json_encode($moduleConfig, JSON_UNESCAPED_UNICODE) : null,
            'features'             => !empty($features) ? json_encode(array_values($features), JSON_UNESCAPED_UNICODE) : null,
            'description'          => $description,
            'is_active'            => isset($_POST['is_active']) ? 1 : 0
        ];

        try {
            if ($id) {
                $updated = $this->db->update('vn_products', $data, 'id = ? AND archived_at IS NULL AND custom_only = 0', [$id]);
                if (!$updated && !$this->db->fetchOne('SELECT id FROM vn_products WHERE id = ? AND archived_at IS NULL AND custom_only = 0', [$id])) {
                    $fail('این محصول دیگر در فهرست محصولات نیست.', 404);
                }
                $_SESSION['flash_success'] = "پلن '{$name}' با موفقیت ویرایش شد.";
            } else {
                if ($source) {
                    // Legacy resource limits have no controls in the product form.
                    $data += array_intersect_key($source, array_flip([
                        'min_cpu', 'max_cpu', 'min_ram_gb', 'max_ram_gb', 'min_disk_gb', 'max_disk_gb',
                    ]));
                }
                $data['sort_order'] = (int)$this->db->fetchColumn(
                    'SELECT MAX(sort_order) FROM vn_products WHERE archived_at IS NULL AND custom_only = 0'
                );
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

    public function reorderProducts(): void
    {
        $this->reorder(false);
    }

    public function reorderGroups(): void
    {
        $this->reorder(true);
    }

    private function reorder(bool $groups): void
    {
        $this->requireAdminAuth();
        $move = $_POST['move'] ?? '';
        $query = http_build_query(['page' => (new PageWindow($_GET['page'] ?? null))->number] + $this->productFilters());
        $redirect = '/' . $this->adminSlug . '/products?' . $query . ($groups ? '#product-groups' : '#product-list');
        $table = $groups ? 'vn_product_groups' : 'vn_products';
        $where = $groups ? '' : 'WHERE archived_at IS NULL AND custom_only = 0';

        if (!is_string($move) || !preg_match('/\A([1-9][0-9]{0,9}):([1-9][0-9]{0,9}):(before|after)\z/', $move, $parts)
            || $parts[1] === $parts[2]) {
            $_SESSION['flash_error'] = 'جابه‌جایی معتبر نیست.';
            header('Location: ' . $redirect, true, 303);
            return;
        }

        try {
            $this->db->beginTransaction();
            $rows = $this->db->fetchAll("SELECT id, sort_order FROM $table $where ORDER BY sort_order, id FOR UPDATE");
            $current = array_map('intval', array_column($rows, 'id'));
            $id = (int)$parts[1];
            $anchor = (int)$parts[2];
            $from = array_search($id, $current, true);
            if ($from === false || !in_array($anchor, $current, true)) {
                throw new \DomainException('یکی از موارد دیگر در فهرست نیست. صفحه را دوباره بررسی کنید.');
            }

            $ordered = $current;
            array_splice($ordered, $from, 1);
            $to = array_search($anchor, $ordered, true) + (int)($parts[3] === 'after');
            array_splice($ordered, $to, 0, [$id]);
            if ($ordered !== $current) {
                $ranks = array_column($rows, 'sort_order', 'id');
                foreach ($ordered as $rank => $productId) {
                    if ((int)$ranks[$productId] !== $rank) {
                        $this->db->update($table, ['sort_order' => $rank], 'id = ?', [$productId]);
                    }
                }
            }
            $this->db->commit();
            $_SESSION['flash_success'] = $groups ? 'ترتیب گروه‌ها ذخیره شد.' : 'ترتیب محصولات ذخیره شد.';
        } catch (\DomainException $error) {
            $this->db->rollBack();
            $_SESSION['flash_error'] = $error->getMessage();
        } catch (\PDOException $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Reorder for $table failed: SQLSTATE " . $error->getCode());
            $_SESSION['flash_error'] = 'ذخیرهٔ ترتیب انجام نشد. دوباره تلاش کنید.';
        }

        header('Location: ' . $redirect, true, 303);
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

    private function groupPreview(array $settings, string $module, ?int $serverId): array
    {
        $driver = ModuleRegistry::manageable()[$module] ?? null;
        if (!$driver || !$driver::supportsStandaloneCustomBuild()) {
            throw new \DomainException('ماژول برای سفارش سفارشی در دسترس نیست.');
        }
        $target = $serverId ? (new ModuleRegistry($this->db))->target(['module' => $module, 'server_id' => $serverId]) : null;
        if (!$target) {
            throw new \DomainException('سرور مقصد فعال و سازگار با ماژول انتخاب کنید.');
        }
        $rates = (new PricingEngine())->getActiveRates();
        $product = ModuleRegistry::hardware($target) + CustomBuild::GROUP_RESOURCE_DEFAULTS
            + ['custom_settings' => json_encode($settings, JSON_THROW_ON_ERROR)];
        $type = CustomBuild::diskType($product);
        foreach (CustomBuild::RESOURCES as $key => [$label, $rateKey]) {
            if ($key === 'disk_gb') {
                continue;
            }
            $interval = $settings['bounds'][$key]['interval'] ?? null;
            $base = max(1, (int)($rates[$rateKey]['step_value'] ?? 1));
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
            'examples' => [$type => ['initial' => $initial, 'limits' => $limits]],
        ];
    }

    public function previewGroup(): void
    {
        $this->requireAdminAuth();
        $module = is_string($_POST['module'] ?? null) ? $_POST['module'] : '';
        try {
            $serverId = (int)($_POST['server_id'] ?? 0) ?: null;
            $preview = $this->groupPreview(CustomBuild::fromForm($_POST), $module, $serverId);
            if (!empty($_POST['validate_delivery'])) {
                $this->groupDeliveryConfig($module, $serverId);
            }
            Router::json(['success' => true] + $preview);
        } catch (\DomainException $error) {
            Router::json(['success' => false, 'message' => $error->getMessage()], 422);
        }
    }

    private function groupDeliveryConfig(string $module, ?int $serverId): array
    {
        $registry = new ModuleRegistry($this->db);
        $target = $serverId ? $registry->target(['module' => $module, 'server_id' => $serverId]) : null;
        $driver = $target ? $registry->driver($target) : null;
        $admin = $registry->admin($module);
        if (!$driver || !$admin || !$driver::supportsStandaloneCustomBuild()) {
            throw new \DomainException('پنل مقصد برای تنظیم تحویل سفارش سفارشی در دسترس نیست.');
        }
        $fail = static function (string $message): never {
            throw new \DomainException($message);
        };
        return $admin->activate($admin->config($fail, true), $driver, $fail);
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
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $allowCustom = !empty($_POST['allow_custom_specs']);
        $customCancelPolicy = $_POST['custom_cancel_policy'] ?? 'admin';
        $module      = is_string($_POST['module'] ?? null) ? $_POST['module'] : '';
        $serverId    = (int)($_POST['server_id'] ?? 0) ?: null;
        $templateId  = (int)($_POST['custom_pricing_template_id'] ?? 0) ?: null;
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products#product-groups';
        try {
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
            if (!in_array($customCancelPolicy, ['admin', 'cancel', 'refund'], true)) {
                throw new \DomainException('روش لغو سرویس گروه نامعتبر است.');
            }
            $settings = $allowCustom ? CustomBuild::fromForm($_POST) : [];
            $delivery = null;
            if ($allowCustom) {
                $this->groupPreview($settings, $module, $serverId);
                $delivery = $this->groupDeliveryConfig($module, $serverId);
            }
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
            header('Location: ' . $redirectUrl, true, 303);
            return;
        }

        if (!$allowCustom && $id) {
            $previous = $this->db->fetchOne('SELECT module, custom_settings, custom_delivery_config, custom_config_ready, custom_pricing_template_id, server_id
                FROM vn_product_groups WHERE id = ?', [$id]);
            if (($previous['module'] ?? null) === $module) {
                $delivery = json_decode($previous['custom_delivery_config'] ?? '', true);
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
            'custom_delivery_config'    => $delivery !== null ? json_encode($delivery, JSON_THROW_ON_ERROR) : null,
            'custom_config_ready'        => (int)($delivery !== null && ($allowCustom || (!empty($previous['custom_config_ready']) && (int)$previous['server_id'] === $serverId))),
            'custom_settings'            => $settings ? json_encode($settings, JSON_THROW_ON_ERROR) : null,
            'module'                     => $module,
            'server_id'                  => $serverId,
            'icon'                       => $icon,
            'is_active'                  => $isActive
        ];

        $editing = (bool)$id;
        $data['custom_cancel_policy'] = $customCancelPolicy;
        $data['allow_resize'] = (int)($allowCustom && !empty($_POST['allow_resize']));
        $this->db->beginTransaction();
        try {
            if ($editing) {
                $this->db->fetchOne('SELECT id FROM vn_products WHERE slug = ? AND custom_only = 1 FOR UPDATE', [':custom-group:' . $id]);
                $this->db->update('vn_product_groups', $data, 'id = ?', [$id]);
            } else {
                $data['sort_order'] = (int)$this->db->fetchColumn('SELECT MAX(sort_order) FROM vn_product_groups');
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

        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=products' : '/' . $this->adminSlug . '/products#product-groups';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * مدیریت سرورهای کاربران
     */
}
