<?php
namespace VnServer\Modules\Pterodactyl;

use VnServer\Core\CustomBuild;

final class Checkout extends \VnServer\Core\ModuleCheckout
{
    public const NEEDS_HOSTNAME = false;
    public const NEEDS_EMAIL = true;

    public function portCount(array $product, bool $custom): int
    {
        $config = $custom
            ? CustomBuild::moduleConfig($product, CustomBuild::diskType($product))
            : ($product['module_config'] ?? '{}');
        return PterodactylModule::allocationCount(json_decode($config, true) ?: []);
    }

    public function serverName(string $name, array $product): string
    {
        return $name === '' ? $product['name'] : $name;
    }
}
