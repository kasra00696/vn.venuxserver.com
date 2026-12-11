<?php
namespace VnServer\Core;

class ModuleCheckout
{
    public const NEEDS_EMAIL = false;

    public function __construct(protected Database $db) {}

    public static function for(string $slug, Database $db): self
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/D', $slug)) {
            $class = 'VnServer\\Modules\\' . ucfirst($slug) . '\\Checkout';
            if (is_subclass_of($class, self::class)) return new $class($db);
        }
        return new self($db);
    }

    public function quote(array $product, array &$priceData): array { return []; }
    public function ready(): bool { return true; }
    public function serverName(string $name, array $product): string { return $name; }
    public function operatingSystem(array $product, string $hostname): array { return [null, null]; }
}
