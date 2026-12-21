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
    && !str_contains($products, 'group-ptero_cpu_limit'), 'Shared group module form keeps delivery options while sourcing CPU from the customer');
$invalidLegacy = $driver->onProvision(['product' => ['module_config' => '{}'], 'specs' => $resources]);
check(!$invalidLegacy['success'] && str_contains($invalidLegacy['message'], 'Nest'), 'Legacy delivery reports missing Egg configuration before creating a user');
$gameFields = [
    'nest_id' => '3', 'egg_id' => '7', 'location_id' => '6', 'allocations' => '2', 'max_customer_ports' => '4',
    'default_variables' => "JAR=paper.jar\nVERSION=latest", 'server_name_tpl' => 'Game {name}',
    'dedicated_ip' => '1', 'disable_oom_killer' => '1', 'port_range_mode' => 'range',
    'port_ranges' => '25565-25600, 27015',
];
$gameSettings = static fn(array $fields) => json_encode($fields, JSON_THROW_ON_ERROR);
$groupPost = $_POST;
$_POST = [];
foreach ($gameFields + ['network_type' => 'port'] as $name => $value) {
    $_POST['ptero_' . $name] = $value;
}
$groupConfig = new ReflectionMethod(\VnServer\Controllers\Admin\ProductController::class, 'groupDeliveryConfig');
$controller = new \VnServer\Controllers\Admin\ProductController();
$configured = $groupConfig->invoke($controller, 'pterodactyl', $node);
check($configured['egg_id'] === 7 && $configured['max_customer_ports'] === 4 && !isset($configured['cpu_limit']),
    'Shared Pterodactyl admin form saves validated group settings without fixed CPU');
$_POST = $groupPost;
foreach (['default_variables' => '', 'port_ranges' => '27015-20000'] as $field => $bad) {
    $config = $gameSettings([$field => $bad] + $gameFields);
    check(rejected(fn() => $driver->prepareModuleConfig(['module_config' => $config])), "Reject invalid delivery input $field");
}
$db->update('vn_product_groups', ['custom_delivery_config' => $gameSettings(['port_ranges' => '25000'] + $gameFields)], 'id = ?', [$gameGroup]);
$game = $catalog->customProducts($gameGroup)[0];
$gamePrice = $quotes->calculate($game, ['ports' => '4'] + $resources);
check($gamePrice['specs']['ports'] === 4 && rejected(fn() => $quotes->calculate($game, ['ports' => '100'] + $resources)),
    'Quote retains selected port count and rejects counts beyond the configured cap');
$game['module_config'] = $game['custom_delivery_config'];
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
$db->update('vn_product_groups', ['custom_delivery_config' => $gameSettings($gameFields)], 'id = ?', [$gameGroup]);
$savedPost = $_POST;
$_POST = ['refresh_group_config' => '1'];
$patch = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $patch);
$db->update('vn_orders', $patch, 'id = ?', [$gameOrder]);
check($delivery->deliver($gameOrder) === (int)$pending['id'] && !$delivery->deliver($gameOrder),
    'Corrected Pterodactyl group delivers the same service exactly once');
$active = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$gameOrder]);
$login = json_decode($active['module_data'], true);
(static function () use ($db, $active, $driver, $login) {
    $page = new \VnServer\Modules\Pterodactyl\ServicePage($db);
    $servicePath = '/client/services/' . $active['id'];
    $service = $active;
    $clientActions = $driver->getClientActions($active);
    $before = $_GET;
    $_GET['tab'] = 'panel';
    extract($page->context($driver, $active, 7));
    $_GET = $before;
    ob_start();
    require $moduleView;
    $html = ob_get_clean();
    check(!$showOverview && $clientActions[0]['url'] === $servicePath . '?tab=panel'
        && str_contains($html, 'href="' . $servicePath . '?tab=panel" aria-current="page"')
        && str_contains($html, 'id="game-panel"') && str_contains($html, 'sandbox="allow-scripts allow-modals"')
        && !str_contains($html, '<iframe src="http:'), 'HTTP API uses the isolated local panel');
    $preview = $driver->panelBridge()->request($active, []);
    check($preview['needsClient'] && $preview['body']['attributes']['identifier'] === 'abcd0701'
        && !str_contains(json_encode($preview), 'private-secret'), 'Panel preview excludes Application secrets');
    $bridge = new \VnServer\Modules\Pterodactyl\PanelBridge('http://127.0.0.1:34928', 'fixture', 'ptlc_test');
    $panel = $bridge->request($active, []);
    check($panel['status'] === 200 && !$panel['body']['meta']['is_server_owner']
        && !str_contains(json_encode($panel), 'ptlc_test'), 'Panel limits permissions and keeps the key on the server');
    check($bridge->request($active, ['path' => 'files/contents', 'query' => 'file=eula.txt'])['body'] === 'eula=false',
        'Panel reads actual plain text through the scoped client API');
    foreach (['../other/files/list', 'websocket', 'users/1', 'files/write'] as $path) {
        try {
            $bridge->request($active, ['path' => $path]);
            throw new RuntimeException("Unexpected operation $path");
        } catch (InvalidArgumentException $expected) {}
    }
    foreach (['http://panel.example.test', 'https://x@y.test', 'https://panel.test/a', 'https://panel.test?x=1'] as $bad) {
        check(!$driver::validPanelOrigin($bad), 'Reject unsafe panel origin');
    }
    $db->insert('vn_settings', ['setting_key' => 'ptero_panel_url_' . $active['module_server_id'],
        'setting_value' => 'https://panel.example.test:8443/']);
    $_GET['tab'] = 'panel';
    extract($page->context($driver, $active, 7));
    check($page->context($driver, $active, 8)['embeddedPanelUrl'] === null, 'Panel requires service ownership');
    $_GET = $before;
    ob_start();
    require $moduleView;
    $html = ob_get_clean();
    check(str_contains($html, '<iframe src="https://panel.example.test:8443/server/abcd0701"')
        && !str_contains($html, '127.0.0.1') && !str_contains($html, '4,096 MB'),
        'Panel embeds the actual server page using the public HTTPS origin independently of HTTP API');
})();
check($login['panel_login_only'] && $login['ptero_username'] === 'venux_7',
    'Duplicate email creates an isolated account and reuses it on delivery retry');
check($active['status'] === 'active' && $active['ip_address'] === '192.0.2.1'
    && json_decode($active['module_data'], true)['port'] === 25565, 'Primary allocation is confirmed before activation');
$recovery = ['delivery_state' => 'queued'];
$gameAdmin->retry($game, $pending, $orderRow, $gameOrder, $recovery);
check($recovery['delivery_state'] === 'verifying' && !isset($recovery['product_snapshot']),
    'Existing external server is recovered instead of being created again');
$_POST = $savedPost;
