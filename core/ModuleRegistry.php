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
        $duplicates = [];
        foreach (glob(dirname(__DIR__) . '/modules/*/module.json') ?: [] as $manifest) {
            $directory = basename(dirname($manifest));
            $metadata = json_decode(file_get_contents($manifest), true);
            if (!is_array($metadata) || ($metadata['enabled'] ?? true) !== true) continue;
            $slug = $metadata['slug'] ?? $directory;
            if (!is_string($slug)) continue;
            if (!preg_match('/^[a-z][a-z0-9_-]{0,49}$/D', $slug) || in_array($slug, ['manual', 'none'], true)) continue;
            if (isset($modules[$slug]) || isset($duplicates[$slug])) {
                unset($modules[$slug]);
                $duplicates[$slug] = true;
                error_log("Duplicate infrastructure module identifier: $slug");
                continue;
            }
            $name = ucfirst($directory);
            $driver = $metadata['driver'] ?? ('VnServer\\Modules\\' . $name . '\\' . $name . 'Module');
            if (is_string($driver) && is_subclass_of($driver, BaseServiceModule::class)
                && (new \ReflectionClass($driver))->isInstantiable()) {
                $modules[$slug] = array_replace($metadata, ['driver' => $driver, 'directory' => dirname($manifest)]);
            }
        }
        return $modules;
    }

    public static function classes(): array
    {
        static $classes;
        return $classes ??= array_map(static fn(array $manifest) => $manifest['driver'], self::manifests());
    }

    public static function adminClass(string $slug): ?string
    {
        $class = self::component($slug, 'Admin');
        if (!$class || !defined($class . '::REQUIRES_SECRET')) return null;
        $required = ['config', 'activate', 'retry', 'portError', 'test'];
        return array_diff($required, get_class_methods($class)) ? null : $class;
    }

    public static function manageable(): array
    {
        static $classes;
        return $classes ??= array_filter(self::classes(), self::adminClass(...), ARRAY_FILTER_USE_KEY);
    }

    public static function defaultSlug(): string
    {
        $modules = array_intersect_key(self::manifests(), self::manageable());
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
        if (!$metadata) return $slug === 'manual' ? 'تحویل دستی' : $slug;
        return is_string($metadata['label'] ?? null) ? $metadata['label'] : $metadata['driver']::LABEL;
    }

    public static function component(string $slug, string $component): ?string
    {
        $metadata = self::manifests()[$slug] ?? null;
        if (!$metadata) return null;
        $driver = $metadata['driver'];
        $class = $metadata[$component] ?? (substr($driver, 0, strrpos($driver, '\\') + 1) . $component);
        return is_string($class) && class_exists($class) && (new \ReflectionClass($class))->isInstantiable() ? $class : null;
    }

    public static function requiresCheckout(string $slug): bool
    {
        return isset(self::manifests()[$slug]['Checkout']);
    }

    public static function reviewFields(string $slug): ?string
    {
        $directory = self::manifests()[$slug]['directory'] ?? null;
        if (!$directory) return null;
        $path = $directory . '/review_fields.php';
        return is_file($path) ? $path : null;
    }

    public static function defaultPort(string $slug, bool $ssl): int
    {
        $driver = self::classes()[$slug] ?? null;
        return $driver ? (int)($ssl ? $driver::HTTPS_PORT : $driver::HTTP_PORT) : 0;
    }

    public function admin(string $slug): ?object
    {
        $class = self::adminClass($slug);
        return $class ? new $class($this->db) : null;
    }

    public static function supportsResourceResize(string $module): bool
    {
        $driver = self::classes()[$module] ?? null;
        return $driver !== null && $driver::supportsResourceResize();
    }

    // Same destination as target() for fixed plans, including automatic selection.
    public const PRODUCT_SERVER_JOIN = " LEFT JOIN vn_module_servers node ON node.module = p.module
        AND node.id = COALESCE(p.server_id, (SELECT MAX(n.id) FROM vn_module_servers n
            WHERE n.module = p.module AND n.status = 'active')) ";

    public const HARDWARE_COLUMNS = 'node.cpu_model, node.ram_type, node.custom_disk_type AS disk_type, node.port_speed_mbps, node.anti_ddos';
    public const ANTI_DDOS_LABELS = ['' => 'مشخص نشده', 1 => 'دارد', 0 => 'ندارد'];

    public static function antiDdosLabel(array $specs): string
    {
        return self::ANTI_DDOS_LABELS[$specs['anti_ddos'] ?? ''] ?? self::ANTI_DDOS_LABELS[''];
    }

    public const PORT_SPEEDS = [1000 => '1 Gbps', 10000 => '10 Gbps', 100 => '100 Mbps'];

    public static function hardware(?array $server): array
    {
        return [
            'cpu_model' => $server['cpu_model'] ?? null,
            'ram_type' => $server['ram_type'] ?? null,
            'disk_type' => $server['custom_disk_type'] ?? null,
            'anti_ddos' => isset($server['anti_ddos']) ? (int)$server['anti_ddos'] : null,
        ] + (isset($server['port_speed_mbps']) ? ['port_speed_mbps' => (int)$server['port_speed_mbps']] : []);
    }

    public function target(array $product): ?array
    {
        $id = (int)($product['server_id'] ?? 0);
        $module = $product['module'];
        if ($module === 'manual' ? $id < 1 : !isset(self::classes()[$module])) return null;
        return $id > 0
            ? $this->db->fetchOne("SELECT * FROM vn_module_servers WHERE id = ? AND module = ? AND status = 'active'", [$id, $module])
            : $this->db->fetchOne("SELECT * FROM vn_module_servers WHERE module = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$module]);
    }

    public function forService(array $service): ?BaseServiceModule
    {
        if (!isset(self::classes()[$service['module']])) return null;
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
