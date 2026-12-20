<?php
use VnServer\Core\{ModuleRegistry, OrderPlacement, ServiceCredentials};

if (PHP_SAPI !== 'cli' || !isset($db, $engine)) exit(2);
$slug = 'sample-cloud';
$registry = new ModuleRegistry($db);
check(array_keys($installed) === [$slug] && ModuleRegistry::defaultSlug() === $slug
    && ModuleRegistry::defaultPort($slug, true) === 9443 && ModuleRegistry::label($slug) === 'Sample cloud',
    'replacement module supplies defaults');
check(str_contains(file_get_contents(ModuleRegistry::reviewFields($slug)), 'Sample retry fields'),
    'review template follows the actual module directory');
check(!$registry->forService(['module'=>'retired_fixture', 'module_server_id'=>$product['server_id']]),
    'historical service cannot fall back to the new provider');
$legacyId = $db->insert('vn_services', [
    'module'=>'retired_fixture', 'module_data'=>'{"root_password":"fixture","ptero_password":"discard"}',
] + $baseService);
putenv('VNSERVER_CREDENTIAL_KEY=' . base64_encode(random_bytes(32)));
ServiceCredentials::migrateLegacy($db);
$legacy = json_decode($service($legacyId)['module_data'], true, 512, JSON_THROW_ON_ERROR);
check(!isset($legacy['root_password']) && !isset($legacy['ptero_password'])
    && ServiceCredentials::reveal($legacy)['root_password'] === 'fixture', 'legacy conversion runs without the original module');
$targetId = $db->insert('vn_module_servers', [
    'module'=>$slug, 'name'=>'Sample', 'hostname'=>'example.test', 'api_key'=>'fixture', 'port'=>9443, 'status'=>'active',
]);
$planId = $db->insert('vn_products', [
    'name'=>'Replacement plan', 'slug'=>'sample-plan', 'module'=>$slug, 'server_id'=>$targetId, 'is_free'=>1,
]);
$plan = $catalog->find($planId);
putenv('VNSERVER_CREDENTIAL_KEY');
check(!$catalog->isReady($plan), 'missing key blocks sales for a module with credentials');
putenv('VNSERVER_CREDENTIAL_KEY=' . base64_encode(random_bytes(32)));
check($catalog->isReady($plan), 'replacement plan is orderable');
$price = $quotes->calculate($plan, []);
$stalePlan = ['module'=>'retired_fixture'] + $plan;
check(rejected(fn() => (new OrderPlacement($db, $engine))->place(bin2hex(random_bytes(32)), 7, $stalePlan,
    $price['specs'], $price, 0, true)), 'stale module selection cannot reserve a replacement target');
$orderId = (new OrderPlacement($db, $engine))->place(bin2hex(random_bytes(32)), 7, $plan,
    ['server_name'=>'Sample instance', 'hostname'=>null] + $price['specs'], $price, 0, true);
check($delivery->recordPayment($orderId), 'replacement order queued');
$instanceId = $delivery->deliver($orderId);
check((bool)$instanceId, 'replacement module provisions the service');
$instance = $service($instanceId);
$stored = json_decode($instance['module_data'], true, 512, JSON_THROW_ON_ERROR);
check(!isset($stored['console_token']) && ServiceCredentials::reveal($stored)['console_token'] === 'fixture',
    'driver-specific credentials are sealed');
$driver = $registry->forService($instance);
check($driver->adminActions($instance) === ['refresh'=>'Refresh']
    && $driver->executeClientAction('refresh', $instance)['success'], 'replacement module supplies its own admin action');
