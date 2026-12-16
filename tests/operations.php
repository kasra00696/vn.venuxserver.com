<?php
use VnServer\Core\{StaffAccess, BillingDates, Capacity, PlanFinder, PageWindow, SystemHealth};
use VnServer\Controllers\{Admin, Client};
if (PHP_SAPI !== 'cli' || !isset($db, $engine)) exit(2);
check(StaffAccess::otpStep('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 59) === 1
    && StaffAccess::otpStep('bad', '123456', 59) === null, 'TOTP test vector');
$staff = new StaffAccess($db);
check(!$staff->authenticate('absent', 'no account') && !$db->fetchColumn('SELECT COUNT(*) FROM vn_admin_users'), 'no default administrator');
$password = bin2hex(random_bytes(16));
$db->insert('vn_admin_users', ['username'=>'fixture','password_hash'=>password_hash($password,PASSWORD_DEFAULT)]);
check($staff->authenticate('fixture',$password), 'staff sign-in');
check(BillingDates::advance('2027-01-31', 1) === '2027-02-28' &&
    BillingDates::advance('2027-02-28', 1, 31) === '2027-03-31' &&
    BillingDates::advance('2024-01-31', 1) === '2024-02-29', 'billing anchor and leap year');
check(Capacity::remaining($db, ['id'=>$product['server_id'],'max_accounts'=>1]) === 0, 'full node unavailable');
check(count((new SystemHealth($db))->stalled()) >= 1, 'review queue visible');
$window = new PageWindow('2');
check(count($window->rows(range(1,51))) === 50 && $window->hasNext && $window->limitSql() === 'LIMIT 51 OFFSET 50', 'page boundaries');
$nodeId = $db->insert('vn_module_servers', ['name'=>'Plans','module'=>'pterodactyl','hostname'=>'127.0.0.1',
    'port'=>34928,'is_ssl'=>0,'api_key'=>'fixture']);
$plans = [];
foreach ([2,6] as $cpu) {
    $row = ['name'=>'Plan-'.$cpu,'slug'=>'minecraft-'.$cpu,'module'=>'pterodactyl','server_id'=>$nodeId,
        'category'=>'gameserver','default_cpu'=>$cpu,'price_monthly_irr'=>$cpu*100000,'is_onetime'=>0];
    $row['id'] = $db->insert('vn_products',$row);
    $plans[] = $row;
}
$ranked = PlanFinder::select(array_reverse($plans), PlanFinder::filters([]), $engine);
check(reset($ranked)[0]['amount'] === 20000 && !PlanFinder::select($plans, PlanFinder::filters(['budget'=>'0']), $engine), 'comparable pricing and zero budget');
$ticketId = $db->insert('vn_tickets',['ticket_number'=>'FIXTURE','subject'=>'help','user_id'=>7]);
for ($i=1; $i<=51; ++$i) $db->insert('vn_ticket_replies',['ticket_id'=>$ticketId,'user_id'=>7,'message'=>"message-$i."]);
$_SESSION['venux_user'] = ['id'=>7, 'username'=>'sample'];
$_SESSION['venux_core_sso_confirmed_at'] = time();
$db->insert('vn_system_logs', ['channel'=>'cron','level'=>'error','message'=>'test']);
function renderPage(string $url, callable $render): string
{
    $_SERVER['REQUEST_URI'] = $url;
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $_GET);
    ob_start();
    $render();
    $html = ob_get_clean();
    check(strlen($html)>100, "render $url");
    return $html;
}
$_SESSION['flash_success'] = '<admin notice>';
$adminTickets = renderPage('/admin/tickets', (new Admin\TicketController())->tickets(...));
check(str_contains($adminTickets, '&lt;admin notice&gt;') && !isset($_SESSION['flash_success'])
    && str_contains($adminTickets, '/assets/js/panel-theme.js'), 'shared admin messages and theme');
renderPage('/admin', (new Admin\DashboardController())->dashboard(...));
$products = renderPage('/admin/products', (new Admin\ProductController())->products(...));
check(str_contains($products, 'id="modal-group"') && str_contains($products, 'id="modal-product"')
    && str_contains($products, '/assets/js/admin-products.js'), 'product forms and script rendered');
renderPage('/admin/services?q=demo', (new Admin\ServiceController())->services(...));
$messages = renderPage('/admin/tickets/1',fn()=>(new Admin\TicketController())->ticketDetail(['id'=>$ticketId]));
check(str_contains($messages,'message-51.') && !str_contains($messages,'message-1.'), 'latest messages first page');
$logs = renderPage('/admin/logs?filter=errors', (new Admin\SystemController())->logs(...));
check(str_contains($logs,'vn-level-rose'), 'error level label');
renderPage('/admin/services/' . $serviceId, fn()=>(new Admin\ServiceController())->serviceDetail(['id'=>$serviceId]));
renderPage('/admin/health', (new Admin\SystemController())->health(...));
$_SESSION['flash_error'] = '<client notice>';
$invoices = renderPage('/client/invoices', (new Client\BillingController())->invoices(...));
check(str_contains($invoices, '&lt;client notice&gt;') && !isset($_SESSION['flash_error'])
    && str_contains($invoices, '/assets/js/panel-theme.js'), 'shared client messages and theme');
foreach (['mobile', 'desktop'] as $menu) {
    foreach (['services', 'categories'] as $section) {
        $id = "$menu-$section-menu";
        check(substr_count($invoices, "id=\"$id\"") === 1 && str_contains($invoices, "aria-controls=\"$id\""),
            "unique $menu $section menu and control");
    }
}
renderPage('/client', (new Client\DashboardController())->dashboard(...));
$oneTime = $db->insert('vn_services', ['module'=>'manual','is_recurring'=>0] + $baseService);
$info = renderPage('/client/services/' . $oneTime, fn()=>(new Client\ServiceController())->serviceDetail(['id'=>$oneTime]));
check(str_contains($info, 'این سرویس تمدید دوره‌ای ندارد') && !str_contains($info,'تمدید خودکار از کیف پول'), 'one-time details');
renderPage('/client/services', (new Client\ServiceController())->services(...));
renderPage('/client/tickets', (new Client\TicketController())->tickets(...));
$older = renderPage('/client/tickets/1?page=2',fn()=>(new Client\TicketController())->ticketDetail(['id'=>$ticketId]));
check(str_contains($older,'message-1.') && !str_contains($older,'message-51.'), 'earlier replies on second page');
$router = new \VnServer\Core\Router();
require dirname(__DIR__) . '/routes/public.php';
require dirname(__DIR__) . '/routes/auth.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$html = renderPage('/configure/minecraft?cpu=5', $router->dispatch(...));
check(str_contains($html, 'Plan-6') && !str_contains($html,'Plan-2'), 'resource filters rendered');
$landingViews = [];
foreach (\VnServer\Core\PublicSite::paths() as $path) {
    $filesBefore = get_included_files();
    $page = renderPage($path, $router->dispatch(...));
    $slug = ltrim($path, '/') ?: 'index';
    $view = dirname(__DIR__) . '/views/landing/' . $slug . '.php';
    check(in_array($view, array_diff(get_included_files(), $filesBefore), true), "dedicated template $path");
    $landingViews[] = $view;
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $page, $json);
    json_decode($json[1], true, 512, JSON_THROW_ON_ERROR);
    check(substr_count($page, '<h1') === 1 && str_contains($page, 'rel="canonical"'), "SEO $path");
}
check(!array_diff(glob(dirname(__DIR__) . '/views/landing/*.php'), $landingViews), 'all landing templates have routes');
$login = renderPage('/auth/login?next=%2Fclient', $router->dispatch(...));
$register = renderPage('/auth/register?next=%2Fclient', $router->dispatch(...));
check(str_contains($login, 'action="/auth/login?next=%2Fclient"') && str_contains($login, 'name="identifier"')
    && str_contains($login, 'name="captcha_id"'), 'login form and shared captcha');
check(str_contains($register, 'action="/auth/register?next=%2Fclient"') && str_contains($register, 'name="password_confirmation"')
    && str_contains($register, 'name="captcha_id"'), 'registration form and shared captcha');
$notFound = renderPage('/missing-page', $router->dispatch(...));
check(http_response_code() === 404 && str_contains($notFound, 'status-card'), 'not found page');
for ($i=0; $i<5; ++$i) $staff->authenticate('fixture','invalid');
check(!$staff->authenticate('fixture',$password),'persistent login limit');
session_destroy();
