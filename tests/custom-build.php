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
]);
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
    $base = ['nest_id' => 1, 'egg_id' => 2, 'location_id' => 1, 'startup' => 'old', 'resolved_environment' => ['OLD' => 1]];
    equal($game::migrateCustomConfig($base, ['egg_id' => 7, 'location_id' => 3, 'backups' => 0], 1, 'nvme'),
        ['nest_id' => 1, 'egg_id' => 7, 'location_id' => 3, 'backups' => 0],
        'Changing the Egg discards stale startup and environment settings');
    equal($game::migrateCustomConfig($base, ['egg_id' => 2], 1, 'nvme'), $base, 'Same Egg keeps preset settings');
}
equal(ModuleRegistry::component('invalid', 'Checkout'), null, 'Unknown module has no checkout component');
equal(CustomBuild::diskType(['group_disk_type' => 'nvme', 'group_ram_type' => 'NVMe'] + $product), 'ssd', 'Ignore legacy group hardware');
if (isset($modules['virtualizor'])) {
    equal(CustomBuild::networkOptions($product, $rates)['options'], [1, 3, 5, 7], 'Extra IP increments');
    $capped = ['custom_delivery_config' => '{"max_customer_ips":4}'] + $product;
    equal(CustomBuild::networkOptions($capped, $rates)['options'], [1, 3], 'IP cap intersects the pricing increments');
    equal($modules['virtualizor']::migrateCustomConfig(json_decode($product['module_config'], true),
        ['storage_nvme' => 'fast-pool', 'speed_mbps' => 0], 1, 'nvme'), [
        'storage' => 'fast-pool', 'speed_mbps' => 0, 'os_map' => ['default' => 23], 'virt_type' => 'kvm', 'ips' => 1,
    ], 'Apply legacy storage overrides and preserve the OS mapping');
}

$limits = CustomBuild::limits($product, $rates, 'ssd');
$inline = CustomBuild::fromForm(['bounds' => ['cpu' => ['min' => '2', 'max' => '6', 'interval' => '2', 'default' => '4']]]);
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
$expected = array_slice($wanted, 0, 3, true) + (isset($modules['virtualizor']) ? ['network_type' => 'ip'] : []) + $wanted + ['pricing_template_id' => 43];
equal(CustomBuild::validate($product, $rates, $wanted), $expected, 'Exact quote validates the selected bundle');
refused(fn() => CustomBuild::validate($product, $rates, ['disk_type' => 'nvme'] + $wanted), 'Cannot override the preset disk');
refused(fn() => CustomBuild::validate($product, $rates, ['cpu' => 4] + $wanted), 'CPU ratio must be enforced on direct quote');
refused(fn() => CustomBuild::validate($product, $rates, ['disk_gb' => 45] + $wanted), 'Disk step must be enforced on direct quote');
refused(fn() => CustomBuild::fromForm(['ratios' => ['ram_cpu' => ['min' => '8', 'max' => '4']]]), 'Inverted range');

$diskRates = $rates;
$diskRates['disk_ssd_gb']['step_value'] = 20;
$diskBounds = ['min' => '15', 'max' => '100', 'default' => '20'];
foreach ([5 => [15, 100, 5, 20], 10 => [15, 95, 10, 25], 0 => [30, 90, 20, 30]] as $interval => $expectedDisk) {
    $diskSettings = CustomBuild::fromForm(['bounds' => ['disk_gb' => $diskBounds + ['interval' => (string)$interval]]]);
    $diskProduct = ['custom_settings' => json_encode($diskSettings, JSON_THROW_ON_ERROR)] + $product;
    $disk = CustomBuild::initialFields($diskProduct, $diskRates)['disk_gb'];
    equal([$disk['min'], $disk['max'], $disk['step'], $disk['value']], $expectedDisk, 'Disk step or automatic fallback');
    equal(CustomBuild::validate($diskProduct, $diskRates, ['disk_gb' => $disk['value']] + $wanted)['disk_gb'],
        $disk['value'], 'The customer can order capacity on the configured disk step');
    refused(fn() => CustomBuild::validate($diskProduct, $diskRates, ['disk_gb' => $disk['value'] + 1] + $wanted),
        'The customer cannot order capacity between disk steps');
}
refused(fn() => CustomBuild::fromForm(['bounds' => ['disk_gb' => ['interval' => '7']]]),
    'Explicit disk step must be a multiple of five');

$otherModule = ['module' => 'pterodactyl', 'group_module' => 'pterodactyl'] + $product;
equal(CustomBuild::diskType($otherModule), 'ssd', 'Preset disk is used when server has no override');
equal(CustomBuild::networkOptions($otherModule, $rates)['field'] ?? null, isset($modules['pterodactyl']) ? 'ports' : null, 'Game module declares its own network input');

echo "Custom server configuration checks passed.\n";
