<?php
namespace VnServer\Modules\Virtualizor;

final class Checkout extends \VnServer\Core\ModuleCheckout
{
    public const NEEDS_EMAIL = true;
    private ?array $osCatalog = null;

    public function storeNetwork(array $product): array
    {
        $config = json_decode($product['module_config'] ?? '{}', true) ?: [];
        return [
            'speed_mbps' => $product['port_speed_mbps'] ?? $config['speed_mbps'] ?? null,
            'bandwidth_gb' => (int)($config['bandwidth_gb'] ?? 0),
        ];
    }

    public function ready(): bool
    {
        return \VnServer\Core\ServiceCredentials::available();
    }

    public function quote(array $product, array &$priceData, string $selectedOs = ''): array
    {
        $osTemplates = $this->osCatalog ??= $this->db->fetchAll("SELECT * FROM `vn_os_templates` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC");
        $config = json_decode($product['module_config'] ?? '{}', true) ?: [];
        $osTemplates = array_values(array_filter($osTemplates, static fn(array $os) => !empty($config['os_map'][$os['slug']])));
        $osTemplates = array_merge($osTemplates, array_values($config['virtualizor_os_templates'] ?? []));
        if (!$osTemplates) {
            throw new \DomainException('سیستم‌عامل قابل تحویل برای محصول تنظیم نشده است.');
        }
        $osSlugs = array_column($osTemplates, 'slug');
        if (!in_array($selectedOs, $osSlugs, true)) {
            $defaultSlug = empty($config['os_template'])
                ? false : array_search((int)$config['os_template'], $config['os_map'] ?? [], true);
            $selectedOs = in_array($defaultSlug, $osSlugs, true) ? $defaultSlug : ($osSlugs[0] ?? '');
        }
        foreach ($osTemplates as $template) {
            if ($template['slug'] === $selectedOs) {
                $priceData['total_irr'] += \VnServer\Core\PricingEngine::wholeToman((int)$template['price_extra_irr']);
                $priceData['total_toman'] = intdiv($priceData['total_irr'], 10);
                $priceData['is_free'] = $priceData['total_irr'] === 0 && $priceData['is_free'];
                break;
            }
        }
        return compact('osTemplates', 'selectedOs') + ['checkoutView' => __DIR__ . '/checkout_fields.php'];
    }

    public function operatingSystem(array $product, string $hostname): array
    {
        $config = json_decode($product['module_config'] ?? '{}', true) ?: [];
        $slug = is_string($_POST['os_template'] ?? null) ? $_POST['os_template'] : '';
        $os = $config['virtualizor_os_templates'][$slug]
            ?? $this->db->fetchOne('SELECT * FROM vn_os_templates WHERE slug = ? AND is_active = 1', [$slug]);
        if (!$os || strlen($hostname) > 150 || !str_contains($hostname, '.')
            || !filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new \DomainException('نام میزبان یا سیستم‌عامل معتبر نیست.');
        }
        $osId = $os ? ($config['os_map'][$os['slug']] ?? null) : null;
        if ($os && (!is_scalar($osId) || !ctype_digit((string)$osId) || (int)$osId < 1)) {
            throw new \DomainException('شناسه سیستم‌عامل در پنل مقصد تنظیم نشده است.');
        }
        return [$os, $osId];
    }
}
