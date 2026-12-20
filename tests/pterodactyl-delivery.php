<?php
use VnServer\Core\{CustomBuild, ModuleRegistry, OrderPlacement};

if (PHP_SAPI !== 'cli' || !isset($gameProduct, $db, $delivery)) exit(2);
$registry = new ModuleRegistry($db);
$target = $registry->target($gameProduct);
$driver = $registry->driver($target);
$gameAdmin = $registry->admin('pterodactyl');
check(str_contains($products, 'data-game-load') && str_contains($products, 'module_overrides[pterodactyl][default_variables]'),
    'Group editor renders panel discovery and Egg variables');
check(rejected(fn() => $gameAdmin->validateCustomGroup($gameProduct, $target, true)),
    'Standalone group requires explicit panel identifiers on save');
check(rejected(fn() => $driver->prepareOrder($gameProduct, $resources)),
    'Incomplete standalone group cannot proceed to payment');
$invalidLegacy = $driver->onProvision(['product' => ['module_config' => '{}'], 'specs' => $resources]);
check(!$invalidLegacy['success'] && str_contains($invalidLegacy['message'], 'Nest'), 'Legacy delivery reports missing Egg configuration before creating a user');
$gameFields = [
    'nest_id' => '3', 'egg_id' => '7', 'location_id' => '6', 'allocations' => '2', 'max_customer_ports' => '4',
    'default_variables' => "JAR=paper.jar\nVERSION=latest", 'server_name_tpl' => 'Game {name}',
    'dedicated_ip' => '1', 'disable_oom_killer' => '1', 'port_range_mode' => 'range',
    'port_ranges' => '25565-25600, 27015',
];
$gameSettings = static fn(array $fields) => json_encode(CustomBuild::fromForm([
    'module_overrides' => ['pterodactyl' => $fields],
], 'pterodactyl'), JSON_THROW_ON_ERROR);
foreach (['default_variables' => '', 'port_ranges' => '27015-20000', 'port_range_mode' => 'invalid'] as $field => $bad) {
    check(rejected(fn() => $gameAdmin->validateCustomGroup([
        'custom_settings' => $gameSettings([$field => $bad] + $gameFields),
    ] + $gameProduct, $target, true)), "Reject invalid delivery input $field");
}
$db->update('vn_product_groups', ['custom_settings' => $gameSettings(['port_ranges' => '25000'] + $gameFields)], 'id = ?', [$gameGroup]);
$game = $catalog->customProducts($gameGroup)[0];
$gameAdmin->validateCustomGroup($game, $target, true);
$gamePrice = $quotes->calculate($game, ['ports' => '4'] + $resources);
check($gamePrice['specs']['ports'] === 4 && rejected(fn() => $quotes->calculate($game, ['ports' => '100'] + $resources)),
    'Quote retains selected port count and rejects counts beyond the configured cap');
$gamePrice['custom_preset_source'] = $game['module_config'];
$game['module_config'] = json_encode($driver->standaloneCustomConfig(), JSON_THROW_ON_ERROR);
$game['module_config'] = CustomBuild::moduleConfig($game, 'ssd');
$game['customer_email'] = 'fixture@example.test';
$gameSpecs = ['is_custom' => true, 'server_name' => 'Minecraft', 'hostname' => null] + $gamePrice['specs'];
$game = $driver->prepareOrder($game, $gameSpecs);
$gameOrder = (new OrderPlacement($db, $engine))->place(
    bin2hex(random_bytes(32)), 7, $game, $gameSpecs, $gamePrice, $gamePrice['total_irr'], false
);
check($delivery->recordPayment($gameOrder) && !$delivery->deliver($gameOrder), 'Rejected deployment stays pending');
$orderRow = $db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$gameOrder]);
$pending = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$gameOrder]);
check($orderRow['delivery_state'] === 'review' && str_contains($orderRow['delivery_error'], 'deploy.port_range'),
    'Panel rejection identifies the deployment field');
$db->update('vn_product_groups', ['custom_settings' => $gameSettings($gameFields)], 'id = ?', [$gameGroup]);
$savedPost = $_POST;
$_POST = ['refresh_group_config' => '1'];
$patch = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $patch);
$db->update('vn_orders', $patch, 'id = ?', [$gameOrder]);
check($delivery->deliver($gameOrder) === (int)$pending['id'] && !$delivery->deliver($gameOrder),
    'Corrected Pterodactyl group delivers the same service exactly once');
$active = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$gameOrder]);
check($active['status'] === 'active' && $active['ip_address'] === '192.0.2.1'
    && json_decode($active['module_data'], true)['port'] === 25565, 'Primary allocation is confirmed before activation');
$recovery = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $recovery);
check($recovery['delivery_state'] === 'verifying' && !isset($recovery['product_snapshot']),
    'Existing external server is recovered instead of being created again');
$_POST = $savedPost;
