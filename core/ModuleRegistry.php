<?php

namespace VnServer\Core;


final class ModuleRegistry
{
    public function __construct(private Database $db) {}

    private static function manifests(): array
    {
        static $modules;
        if ($modules !== null) return $modules;
        $modules = [];
        foreach (glob(dirname(__DIR__) . '/modules/*/module.json') ?: [] as $manifest) {
            $directory = basename(dirname($manifest));
            $metadata = json_decode(file_get_contents($manifest), true);
            if (!is_array($metadata)) continue;
            $slug = $metadata['slug'] ?? $directory;
            if (!is_string($slug)) continue;
            if (!preg_match('/^[a-z][a-z0-9_]{0,49}$/D', $slug)) continue;
            $name = ucfirst($directory);
            $driver = $metadata['driver'] ?? ('VnServer\\Modules\\' . $name . '\\' . $name . 'Module');
            if (is_string($driver) && is_subclass_of($driver, BaseServiceModule::class)) {
                $modules[$slug] ??= array_replace($metadata, ['driver' => $driver]);
            }
        }
        return $modules;
    }

    public static function classes(): array
    {
        static $classes;
        return $classes ??= array_map(static fn(array $manifest) => $manifest['driver'], self::manifests());
    }

    public static function defaultSlug(): string
    {
        $modules = self::manifests();
        foreach ($modules as $slug => $metadata) {
            if (!empty($metadata['default'])) {
                return $slug;
            }
        }
        return array_key_first($modules) ?? 'none';
    }

    public static function label(string $slug): string
    {
        $metadata = self::manifests()[$slug] ?? null;
        return $metadata ? ($metadata['label'] ?? $metadata['driver']::LABEL) : ($slug === 'manual' ? 'تحویل دستی' : $slug);
    }

    public static function component(string $slug, string $component): ?string
    {
        $metadata = self::manifests()[$slug] ?? null;
        if (!$metadata) return null;
        $driver = $metadata['driver'];
        $class = $metadata[$component] ?? (substr($driver, 0, strrpos($driver, '\\') + 1) . $component);
        return is_string($class) && class_exists($class) ? $class : null;
    }

    public function admin(string $slug): ?object
    {
        $class = self::component($slug, 'Admin');
        return $class ? new $class($this->db) : null;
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
