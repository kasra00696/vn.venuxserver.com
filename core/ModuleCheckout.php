<?php
namespace VnServer\Core;

class ModuleCheckout
{
    public const NEEDS_HOSTNAME = true;
    public const NEEDS_EMAIL = false;

    public function __construct(protected Database $db) {}

    public static function for(string $slug, Database $db): self
    {
        if ($slug === 'manual') {
            return new class($db) extends ModuleCheckout {
                public const NEEDS_HOSTNAME = false;

                public function ready(): bool { return ServiceCredentials::available(); }
            };
        }
        $class = ModuleRegistry::component($slug, 'Checkout');
        $driver = ModuleRegistry::classes()[$slug] ?? null;
        if (!$driver || ($driver::CREDENTIAL_FIELDS && !ServiceCredentials::available())
            || (!$class && ModuleRegistry::requiresCheckout($slug))
            || ($class && !is_subclass_of($class, self::class))) {
            return new class($db) extends ModuleCheckout {
                public function ready(): bool { return false; }
            };
        }
        return $class ? new $class($db) : new self($db);
    }

    public function quote(array $product, array &$priceData, string $selectedOs = ''): array { return []; }
    public function ready(): bool { return true; }
    public function portCount(array $product): ?int { return null; }
    public function storeNetwork(array $product): array
    {
        return ['ports' => $this->portCount($product), 'speed_mbps' => $product['port_speed_mbps'] ?? null];
    }
    public function serverName(string $name, array $product): string { return $name; }
    public function operatingSystem(array $product, string $hostname): array { return [null, null]; }
}
