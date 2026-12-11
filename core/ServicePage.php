<?php
namespace VnServer\Core;

class ServicePage
{
    public function __construct(protected Database $db) {}

    public static function for(string $module, Database $db): self
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/D', $module)) {
            $class = 'VnServer\\Modules\\' . ucfirst($module) . '\\ServicePage';
            if (is_subclass_of($class, self::class)) {
                return new $class($db);
            }
        }
        return new self($db);
    }

    public function context(?BaseServiceModule $driver, array $service, int $userId): array
    {
        return [];
    }

    public function action(BaseServiceModule $driver, array $service, int $userId, string $action): void {}
}
