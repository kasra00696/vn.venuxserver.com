<?php
namespace VnServer\Core;

class ServicePage
{
    public function __construct(protected Database $db) {}

    public static function for(string $module, Database $db): self
    {
        $class = ModuleRegistry::component($module, 'ServicePage');
        return $class && is_subclass_of($class, self::class) ? new $class($db) : new self($db);
    }

    public function context(?BaseServiceModule $driver, array $service, int $userId): array
    {
        return [];
    }

    public function action(BaseServiceModule $driver, array $service, int $userId, string $action): void {}
}
