<?php

use VnServer\Core\CustomBuild;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\SalesCatalog;

putenv('VNSERVER_CONFIG_DIR=' . __DIR__ . '/no-local-config');
require __DIR__ . '/../core/bootstrap.php';

function equal(mixed $actual, mixed $expected, string $message): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($message . ' · ' . var_export($actual, true));
    }
}

function refused(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException($message);
}

$rates = [
    'cpu_core' => ['min_value' => 1, 'max_value' => 12, 'step_value' => 1],
    'ram_gb' => ['min_value' => 0, 'max_value' => 32, 'step_value' => 1],
    'disk_ssd_gb' => ['min_value' => 10, 'max_value' => 200, 'step_value' => 1],
    'disk_nvme_gb' => ['min_value' => 10, 'max_value' => 120, 'step_value' => 1],
    'extra_ip' => ['min_value' => 2, 'max_value' => 6, 'step_value' => 2],
];
$settings = CustomBuild::fromForm([
    'bounds' => ['ram_gb' => ['step' => '2'], 'disk_gb' => ['step' => '10']],
    'ratios' => [
        'ram_cpu' => ['min' => '4', 'max' => '4'],
        'disk_cpu' => ['min' => '20'],
        'disk_ram' => ['max' => '5'],
    ],
    'module_overrides' => ['virtualizor' => ['storage_nvme' => 'fast-pool', 'speed_mbps' => '0', 'unknown' => 'ignored']],
], 'virtualizor');
$product = [
    'module' => 'virtualizor', 'group_module' => 'virtualizor', 'disk_type' => 'ssd',
    'custom_preset_id' => 42, 'custom_template_id' => 43, 'custom_settings' => json_encode($settings, JSON_THROW_ON_ERROR),
    'module_config' => '{"storage":"base-pool","speed_mbps":1000,"os_map":{"default":23}}',
    'default_cpu' => 2, 'default_ram_gb' => 4, 'default_disk_gb' => 40,
];

equal(SalesCatalog::customUrl('cloud-vps', 12), '/client/store/custom/cloud-vps/12', 'Server URL');
$modules = ModuleRegistry::manageable();
equal($modules ? isset($modules[ModuleRegistry::defaultSlug()]) : ModuleRegistry::defaultSlug() === 'none', true, 'Default is a manageable module or none');
if (isset($modules['pterodactyl'])) {
    equal(ModuleRegistry::component('pterodactyl', 'Checkout'), VnServer\Modules\Pterodactyl\Checkout::class, 'Discovered checkout component');
    $game = $modules['pterodactyl'];
    $defaults = $game::customBuildDefaults([]);
    equal([$defaults['nest_id'], $defaults['egg_id'], $defaults['location_id']], [1, 2, 1], 'Game module delivery defaults');
    $settingsGame = CustomBuild::fromForm(['module_overrides' => ['pterodactyl' => [
        'egg_id' => '7', 'location_id' => '3', 'backups' => '0',
    ]]], 'pterodactyl');
    $base = $defaults + ['startup' => 'old', 'resolved_environment' => ['OLD' => 1]];
    equal($game::customBuildConfig($base, $settingsGame['module_overrides'], 'nvme'),
        array_replace($defaults, ['egg_id' => 7, 'location_id' => 3, 'backups' => 0]),
        'Changing the Egg discards stale startup and environment settings');
    equal($game::customBuildConfig($base, ['egg_id' => 2], 'nvme'), $base, 'Same Egg keeps preset settings');
}
equal(ModuleRegistry::component('invalid', 'Checkout'), null, 'Unknown module has no checkout component');
equal(CustomBuild::diskType(['custom_disk_type' => 'nvme'] + $product), 'nvme', 'Server disk overrides preset disk');
equal(CustomBuild::diskType(['group_ram_type' => ' SSD ', 'disk_type' => 'nvme']), 'ssd', 'Recognize legacy storage label');
equal(CustomBuild::diskType(['group_ram_type' => 'DDR4', 'disk_type' => 'nvme']), 'nvme', 'RAM model is not a disk');
equal(CustomBuild::diskType(['group_disk_type' => 'nvme', 'group_ram_type' => 'SSD']), 'nvme', 'Explicit disk wins');
if (isset($modules['virtualizor'])) {
    equal(CustomBuild::ipOptions($product, $rates), [1, 3, 5, 7], 'Extra IP increments');
    equal(json_decode(CustomBuild::moduleConfig($product, 'nvme'), true), [
        'storage' => 'fast-pool', 'speed_mbps' => 0, 'os_map' => ['default' => 23],
    ], 'Apply module overrides and preserve OS mapping');
    $inherited = $modules['virtualizor']::customBuildDefaults($product);
    equal($inherited['storage_ssd'], 'base-pool', 'Preview shows the inherited storage for the preset disk');
    equal(isset($inherited['os_map']), false, 'Preview excludes private module configuration');
}

$limits = CustomBuild::limits($product, $rates, 'ssd');
$inline = CustomBuild::fromForm(['bounds' => ['cpu' => ['min' => '2', 'max' => '6', 'interval' => '2', 'default' => '4']]], 'virtualizor');
$inlineProduct = ['custom_settings' => json_encode($inline, JSON_THROW_ON_ERROR)] + $product;
$cpu = CustomBuild::limits($inlineProduct, $rates, 'ssd')['cpu'];
equal([$cpu['min'], $cpu['max'], $cpu['step'], $cpu['value']], [2, 6, 2, 4], 'Inline defaults and absolute increments start at the selected minimum');
$wanted = ['cpu' => 2, 'ram_gb' => 8, 'disk_gb' => 40, 'ips' => 1, 'disk_type' => 'ssd'];
equal(CustomBuild::suggest($limits, $settings['ratios'], ['cpu' => 4] + $wanted, 'cpu'),
    ['cpu' => 4, 'ram_gb' => 16, 'disk_gb' => 80], 'CPU change adjusts RAM and disk');
equal(CustomBuild::suggest($limits, $settings['ratios'], ['ram_gb' => 20] + $wanted, 'ram_gb'),
    ['cpu' => 5, 'ram_gb' => 20, 'disk_gb' => 100], 'RAM change adjusts CPU and disk');
equal(CustomBuild::suggest($limits, $settings['ratios'], ['disk_gb' => 60] + $wanted, 'disk_gb'),
    ['cpu' => 3, 'ram_gb' => 12, 'disk_gb' => 60], 'Disk change adjusts CPU and RAM');
equal(CustomBuild::suggest($limits, $settings['ratios'], ['cpu' => 10] + $wanted, 'cpu'), null, 'No compatible combination');
equal(CustomBuild::validate($product, $rates, $wanted), $wanted + ['pricing_template_id' => 43], 'Exact quote validates the selected bundle');
refused(fn() => CustomBuild::validate($product, $rates, ['disk_type' => 'nvme'] + $wanted), 'Cannot override the preset disk');
refused(fn() => CustomBuild::validate($product, $rates, ['cpu' => 4] + $wanted), 'CPU ratio must be enforced on direct quote');
refused(fn() => CustomBuild::validate($product, $rates, ['disk_gb' => 45] + $wanted), 'Disk step must be enforced on direct quote');
refused(fn() => CustomBuild::fromForm(['ratios' => ['ram_cpu' => ['min' => '8', 'max' => '4']]], 'virtualizor'), 'Inverted range');

$otherModule = ['module' => 'pterodactyl', 'group_module' => 'pterodactyl'] + $product;
equal(CustomBuild::diskType($otherModule), 'ssd', 'Preset disk is used when server has no override');
equal(CustomBuild::ipOptions($otherModule, $rates), [1], 'Other module declares its own IP capability');

echo "Custom server configuration checks passed.\n";
