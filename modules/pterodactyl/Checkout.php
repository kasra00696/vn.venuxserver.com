<?php
namespace VnServer\Modules\Pterodactyl;

final class Checkout extends \VnServer\Core\ModuleCheckout
{
    public const NEEDS_HOSTNAME = false;
    public const NEEDS_EMAIL = true;

    public function serverName(string $name, array $product): string
    {
        return $name === '' ? $product['name'] : $name;
    }
}
