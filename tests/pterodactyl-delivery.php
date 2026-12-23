<?php
use VnServer\Core\{ModuleRegistry, OrderPlacement};

if (PHP_SAPI !== 'cli' || !isset($gameProduct, $db, $delivery)) exit(2);
$registry = new ModuleRegistry($db);
$target = $registry->target($gameProduct);
$driver = $registry->driver($target);
$resolveOwner = new ReflectionMethod($driver, 'getOrCreatePterodactylUser');
$resolve = static fn(int $id, string $email) => $resolveOwner->invoke($driver, ['user_id' => $id, 'product' => ['customer_email' => $email]]);
check(!isset($resolve(81, 'rejected@example.test')['user_id']), 'Unrelated email search results cannot bypass validation');
check($resolve(82, 'race@example.test')['panel_login_only'] === false, 'Concurrent owner creation recovers by external ID');
check($resolve(83, 'unique@example.test')['panel_login_only'], 'Unique validation rule confirms an email conflict');
$gameAdmin = $registry->admin('pterodactyl');
check(str_contains($products, 'group-ptero_default_variables') && str_contains($products, 'ptero_default_variables')
    && str_contains($products, 'id="ptero_cpu_limit"') && !str_contains($products, 'group-ptero_cpu_limit')
    && !str_contains($products, 'group-ptero_memory_mb') && !str_contains($products, 'group-ptero_disk_mb')
    && substr_count($products, '(Resource Limits)') === 1, 'Only the fixed plan form displays Pterodactyl resource limits');
$invalidLegacy = $driver->onProvision(['product' => ['module_config' => '{}'], 'specs' => $resources]);
check(!$invalidLegacy['success'] && str_contains($invalidLegacy['message'], 'Nest'), 'Legacy delivery reports missing Egg configuration before creating a user');
$gameFields = [
    'cpu_limit' => '5', 'memory_mb' => '256', 'disk_mb' => '256', 'swap_mb' => '0', 'io_weight' => '500',
    'nest_id' => '3', 'egg_id' => '7', 'location_id' => '6', 'allocations' => '2', 'max_customer_ports' => '4',
    'docker_image' => 'fixture/java:21',
    'default_variables' => "JAR=paper.jar\nVERSION=latest", 'server_name_tpl' => 'Game {name}',
    'dedicated_ip' => '1', 'disable_oom_killer' => '1', 'port_range_mode' => 'range',
    'port_ranges' => '25565-25600, 27015',
];
$gameSettings = static fn(array $fields) => json_encode($fields, JSON_THROW_ON_ERROR);
$groupPost = $_POST;
$_POST = [];
foreach (array_diff_key($gameFields, array_flip(['cpu_limit', 'memory_mb', 'disk_mb'])) + ['network_type' => 'port'] as $name => $value) {
    $_POST['ptero_' . $name] = $value;
}
$groupConfig = new ReflectionMethod(\VnServer\Controllers\Admin\ProductController::class, 'groupDeliveryConfig');
$controller = new \VnServer\Controllers\Admin\ProductController();
$configured = $groupConfig->invoke($controller, 'pterodactyl', $node);
check($configured['egg_id'] === 7 && $configured['max_customer_ports'] === 4 && !isset($configured['cpu_limit'])
    && !isset($configured['memory_mb']) && !isset($configured['disk_mb']),
    'Pterodactyl group settings save without fixed resource limits');
$_POST = $groupPost;
foreach (['default_variables' => '', 'port_ranges' => '27015-20000', 'cpu_limit' => ''] as $field => $bad) {
    $config = $gameSettings([$field => $bad] + $gameFields);
    check(rejected(fn() => $driver->prepareModuleConfig(['module_config' => $config])), "Reject invalid delivery input $field");
}
$db->update('vn_product_groups', ['custom_delivery_config' => $gameSettings(['port_ranges' => '25000'] + $gameFields)], 'id = ?', [$gameGroup]);
$game = $catalog->customProducts($gameGroup)[0];
$gamePrice = $quotes->calculate($game, ['ports' => '2'] + $resources);
check($gamePrice['specs']['ports'] === 2 && rejected(fn() => $quotes->calculate($game, ['ports' => '100'] + $resources)),
    'Quote retains selected port count and rejects counts beyond the configured cap');
$game['module_config'] = $game['custom_delivery_config'];
$game['customer_email'] = 'fixture@example.test';
$gameSpecs = ['is_custom' => true, 'server_name' => 'Minecraft', 'hostname' => null] + $gamePrice['specs'];
$game = $driver->prepareOrder($game, $gameSpecs);
check(!array_intersect_key(json_decode($game['module_config'], true), array_flip(['cpu_limit', 'memory_mb', 'disk_mb'])),
    'Custom orders discard fixed limits from older group settings');
$gameOrder = (new OrderPlacement($db, $engine))->place(
    bin2hex(random_bytes(32)), 7, $game, $gameSpecs, $gamePrice, $gamePrice['total_irr'], false
);
check($delivery->recordPayment($gameOrder) && !$delivery->deliver($gameOrder), 'Rejected deployment stays pending');
$orderRow = $db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$gameOrder]);
$pending = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$gameOrder]);
check($orderRow['delivery_state'] === 'review' && str_contains($orderRow['delivery_error'], 'پورت آزاد کافی وجود ندارد'),
    'Insufficient free ports keep the order in review with a specific reason');
$db->update('vn_product_groups', ['custom_delivery_config' => $gameSettings($configured)], 'id = ?', [$gameGroup]);
$savedPost = $_POST;
$_POST = ['refresh_group_config' => '1'];
$patch = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $patch);
$db->update('vn_orders', $patch, 'id = ?', [$gameOrder]);
check($delivery->deliver($gameOrder) === null
    && $db->fetchColumn('SELECT status FROM vn_services WHERE id = ?', [$pending['id']]) === 'pending',
    'Confirming only the primary port keeps a two-port order pending');
check($delivery->finish($gameOrder) && !$delivery->deliver($gameOrder),
    'Confirming both ports delivers the same Pterodactyl service exactly once');
$active = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$gameOrder]);
$login = json_decode($active['module_data'], true);
(static function () use ($db, $active, $driver) {
    $page = new \VnServer\Modules\Pterodactyl\ServicePage($db);
    $servicePath = '/client/services/' . $active['id'];
    $clientActions = $driver->getClientActions($active);
    extract($page->context($driver, $active, 7));
    ob_start();
    require $moduleView;
    $html = ob_get_clean();
    $url = 'http://127.0.0.1:34928/server/abcd0701';
    check($showOverview && $clientActions[0]['url'] === $url && $clientActions[0]['target'] === '_blank'
        && str_contains($html, 'href="' . $url . '" target="_blank" rel="noopener noreferrer"')
        && !str_contains($html, '<iframe') && !str_contains($html, '?tab=panel'), 'Panel links open the exact server directly');
    $service = $active;
    $moduleData = json_decode($service['module_data'], true);
    ob_start();
    require $accessView;
    $access = ob_get_clean();
    check(str_contains($access, "copyToClipboard('25565'") && str_contains($access, "copyToClipboard('27015'"),
        'Service access displays the primary port and the additional port');
    check($page->context($driver, $active, 8)['panelUrl'] === null
        && !$driver->enduserPanelUrl(['status' => 'pending'] + $active)
        && !$driver->enduserPanelUrl(['server_identifier' => '../admin'] + $active), 'Panel link requires ownership and a valid active service');
    foreach (['http://panel.example.test', 'https://x@y.test', 'https://panel.test/a', 'https://panel.test?x=1'] as $bad) {
        check(!$driver::validPanelOrigin($bad), 'Reject unsafe panel origin');
    }
    $db->insert('vn_settings', ['setting_key' => 'ptero_panel_url_' . $active['module_server_id'],
        'setting_value' => 'https://panel.example.test:8443/']);
    check($driver->enduserPanelUrl($active) === 'https://panel.example.test:8443/server/abcd0701',
        'Panel links honor the optional public domain');
})();
check($login['panel_login_only'] && $login['ptero_username'] === 'venux_7',
    'Duplicate email creates an isolated account and reuses it on delivery retry');
check($active['status'] === 'active' && $active['ip_address'] === '192.0.2.1'
    && $login['port'] === 25565 && $login['extra_ports'] === [27015],
    'Both assigned ports are saved and the primary is identified by its allocation ID');
$recovery = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $recovery);
check($recovery['delivery_state'] === 'verifying' && !isset($recovery['product_snapshot']),
    'Existing external server is recovered instead of being created again');
$_POST = $savedPost;
