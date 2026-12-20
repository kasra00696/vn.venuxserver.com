<?php
namespace VnServer\Modules\Pterodactyl;

final class Checkout extends \VnServer\Core\ModuleCheckout
{
    public const NEEDS_HOSTNAME = false;
    public const NEEDS_EMAIL = true;

    public function portCount(array $product): int
    {
        $config = $product['module_config'] ?? '{}';
        return PterodactylModule::allocationCount(json_decode($config, true) ?: []);
    }

    public function serverName(string $name, array $product): string
    {
        return $name === '' ? $product['name'] : $name;
    }
}
