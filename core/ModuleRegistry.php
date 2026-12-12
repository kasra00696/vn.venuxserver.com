<?php

namespace VnServer\Core;


final class ModuleRegistry
{
    public const DEFAULT_MODULE = 'virtualizor';

    public function __construct(private Database $db) {}

    public static function classes(): array
    {
        static $modules;
        if ($modules !== null) return $modules;
        $modules = [];
        foreach (glob(dirname(__DIR__) . '/modules/*/module.json') ?: [] as $manifest) {
            $slug = basename(dirname($manifest));
            if (!preg_match('/^[a-z][a-z0-9_]*$/D', $slug)) continue;
            $name = ucfirst($slug);
            $driver = 'VnServer\\Modules\\' . $name . '\\' . $name . 'Module';
            if (is_subclass_of($driver, BaseServiceModule::class)) $modules[$slug] = $driver;
        }
        return $modules;
    }

    public function admin(string $slug): ?object
    {
        if (!isset(self::classes()[$slug])) return null;
        $class = 'VnServer\\Modules\\' . ucfirst($slug) . '\\Admin';
        return class_exists($class) ? new $class($this->db) : null;
    }

    public static function supportsResourceResize(string $module): bool
    {
        $driver = self::classes()[$module] ?? null;
        return $driver !== null && $driver::supportsResourceResize();
    }

    public function target(array $product): ?array
    {
        $id = (int)($product['server_id'] ?? 0);
        $module = $product['module'];
        return $id > 0
            ? $this->db->fetchOne("SELECT * FROM vn_module_servers WHERE id = ? AND module = ? AND status = 'active'", [$id, $module])
            : $this->db->fetchOne("SELECT * FROM vn_module_servers WHERE module = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$module]);
    }

    public function forService(array $service): ?BaseServiceModule
    {
        $target = $this->db->fetchOne(
            'SELECT * FROM vn_module_servers WHERE id = ? AND module = ?',
            [$service['module_server_id'] ?? 0, $service['module']]
        );
        return $target ? $this->driver($target) : null;
    }

    public function driver(array $target): ?BaseServiceModule
    {
        $host = parse_url('https://' . preg_replace('#^https?://#i', '', trim($target['hostname'])), PHP_URL_HOST);
        if (!$host || empty($target['api_key'])) {
            return null;
        }
        $scheme = $target['is_ssl'] ? 'https' : 'http';
        $port = (int)$target['port'];
        $config = [
            'panel_url' => $scheme . '://' . $host . ($port ? ':' . $port : ''),
            'api_key' => $target['api_key'],
            'api_pass' => $target['api_secret'] ?? '',
        ];
        $class = self::classes()[$target['module']] ?? null;
        return $class ? $class::connect($target, $config) : null;
    }
}
