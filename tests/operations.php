<?php
use VnServer\Core\{StaffAccess, BillingDates, Capacity, OrderPlacement, PageWindow, ProductRemoval, SalesCatalog, SystemHealth};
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
$ticketId = $db->insert('vn_tickets',['ticket_number'=>'FIXTURE','subject'=>'help','user_id'=>7]);
$firstReply = $db->insert('vn_ticket_replies', [
    'ticket_id' => $ticketId, 'user_id' => 7, 'message' => 'message-1.',
    'attachment_path' => '/uploads/tickets/att_a1.txt',
]);
for ($i=2; $i<=50; ++$i) $db->insert('vn_ticket_replies',['ticket_id'=>$ticketId,'user_id'=>7,'message'=>"message-$i."]);
$staffReply = $db->insert('vn_ticket_replies', [
    'ticket_id' => $ticketId, 'user_id' => 1, 'is_admin' => 1, 'message' => 'message-51.',
    'attachments' => '[{"file":"att_a2.txt","label":"support.txt"}]',
]);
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
$ticketList = (new Admin\TicketController())->tickets(...);
$found = renderPage('/admin/tickets?customer=7&q=FIX&department=general', $ticketList);
check(str_contains($found, "/admin/tickets/$ticketId\"") && str_contains($found, 'status=open&amp;department=general&amp;q=FIX&amp;customer=7'),
    'ticket search retains customer and query when filtering status');
foreach (['customer=8&q=help', 'q=%25', 'q=F_X'] as $filter) {
    $missing = renderPage('/admin/tickets?' . $filter, $ticketList);
    check(!str_contains($missing, "/admin/tickets/$ticketId\""), "ticket filters exclude nonmatches $filter");
}
$db->update('vn_admin_users', ['role'=>'support'], 'id = ?', [StaffAccess::userId()]);
$restricted = renderPage('/admin/tickets?q=FIX&customer=7', $ticketList);
check(!str_contains($restricted, "/admin/tickets/$ticketId\""), 'ticket search respects department access');
$db->update('vn_admin_users', ['role'=>'full'], 'id = ?', [StaffAccess::userId()]);
renderPage('/admin', (new Admin\DashboardController())->dashboard(...));
$productName = 'Archived history fixture';
$retiredProduct = ['name' => $productName, 'slug' => 'history-fixture'];
$retiredProduct['id'] = $db->insert('vn_products', $retiredProduct);
$retiredProductId = $retiredProduct['id'];
$historicalOrder = $db->insert('vn_orders', [
    'order_number' => 'ORD-HISTORY', 'user_id' => 7, 'product_id' => $retiredProductId,
    'specs' => '{}', 'subtotal_irr' => 10000, 'total_amount_irr' => 10000, 'status' => 'pending_payment',
]);
$historicalService = $db->insert('vn_services', [
    'product_id' => $retiredProductId, 'order_id' => $historicalOrder, 'module' => 'manual', 'status' => 'suspended',
] + $baseService);
$removeProduct = fn() => (new ProductRemoval($db))->remove($retiredProductId);
$db->update('vn_orders', ['status' => 'cancelled'], 'id = ?', [$historicalOrder]);
check(rejected($removeProduct), 'suspended service prevents product removal even after order cancellation');
$db->update('vn_services', ['status' => 'terminated'], 'id = ?', [$historicalService]);
$db->update('vn_orders', ['status' => 'processing'], 'id = ?', [$historicalOrder]);
check(rejected($removeProduct), 'order awaiting delivery prevents product removal');
$db->update('vn_orders', ['status' => 'cancelled'], 'id = ?', [$historicalOrder]);
$removeProduct();
$removeProduct();
check($db->fetchColumn('SELECT status FROM vn_orders WHERE id = ?', [$historicalOrder]) === 'cancelled'
    && $db->fetchColumn('SELECT status FROM vn_services WHERE id = ?', [$historicalService]) === 'terminated',
    'product removal preserves cancelled order and terminated service');
check((new SalesCatalog($db))->find($retiredProductId) === null, 'archived product is unavailable in the sales catalog');
$checkoutError = '';
try {
    (new OrderPlacement($db, $engine))->place(bin2hex(random_bytes(32)), 7,
        $retiredProduct + ['server_id' => $product['server_id']], [], ['billing_cycle' => 'monthly', 'total_irr' => 10000,
            'coupon_code' => null, 'subtotal_irr' => 10000], 10000, false);
} catch (DomainException $error) {
    $checkoutError = $error->getMessage();
}
check($checkoutError === 'این محصول دیگر برای سفارش در دسترس نیست.', 'archived product cannot be ordered from stale checkout');
$db->insert('vn_products', ['name' => 'Replacement fixture', 'slug' => $retiredProduct['slug']]);
$products = renderPage('/admin/products', (new Admin\ProductController())->products(...));
check(!str_contains($products, $productName) && str_contains($products, 'Replacement fixture'),
    'archive hides product in admin and releases its slug');
check(str_contains($products, 'id="modal-group"') && str_contains($products, 'id="modal-product"')
    && str_contains($products, '/assets/js/admin-products.js'), 'product forms and script rendered');
check(!preg_match('/name="(?:disk_type|custom_disk_type|cpu_model|ram_type)"/', $products),
    'Hardware model inputs are absent from both product forms');
$mainGroup = $db->insert('vn_product_groups', ['name' => 'Main group', 'slug' => 'main-group']);
$otherGroup = $db->insert('vn_product_groups', ['name' => 'Other group', 'slug' => 'other-group']);
$mainOffering = $db->insert('vn_products', ['name' => 'Main offering', 'slug' => 'main-offering', 'group_id' => $mainGroup]);
$db->insert('vn_products', ['name' => 'Inactive offering', 'slug' => 'inactive-offering', 'group_id' => $mainGroup, 'is_active' => 0]);
$secondOffering = $db->insert('vn_products', ['name' => 'Second offering', 'slug' => 'second-offering', 'group_id' => $mainGroup]);
$db->insert('vn_products', ['name' => 'Other offering', 'slug' => 'other-offering', 'group_id' => $otherGroup]);
$renderProducts = (new Admin\ProductController())->products(...);
$groupProducts = renderPage('/admin/products?group=' . $mainGroup, $renderProducts);
check(str_contains($groupProducts, '/order/main-offering') && str_contains($groupProducts, '/order/inactive-offering')
    && !str_contains($groupProducts, '/order/other-offering') && !str_contains($groupProducts, '/order/history-fixture')
    && str_contains($groupProducts, '/admin/products?group=' . $mainGroup . '#product-list'),
    'product group filters only the table and links back from the group card');
$filtered = renderPage('/admin/products?group=' . $mainGroup . '&status=inactive&q=offering', $renderProducts);
check(str_contains($filtered, '/order/inactive-offering') && !str_contains($filtered, '/order/main-offering')
    && str_contains($filtered, '/products/delete?group=' . $mainGroup . '&amp;status=inactive&amp;q=offering'),
    'product search, group and status combine and persist in actions');
$ungrouped = renderPage('/admin/products?group=ungrouped', $renderProducts);
check(str_contains($ungrouped, '/order/history-fixture') && !str_contains($ungrouped, '/order/main-offering'),
    'ungrouped filter finds only products without a group');
$emptyProducts = renderPage('/admin/products?group=' . $mainGroup . '&q=%25', $renderProducts);
check(str_contains($emptyProducts, 'محصولی با فیلترهای انتخاب‌شده پیدا نشد.') && !str_contains($emptyProducts, '/order/main-offering'),
    'search treats SQL wildcards as literal text and shows the filtered empty state');
for ($i = 1; $i <= 51; ++$i) {
    $db->insert('vn_products', ['name' => "Paged offering $i", 'slug' => "paged-offering-$i", 'group_id' => $otherGroup]);
}
$pageQuery = 'group=' . $otherGroup . '&q=paged';
$firstProducts = renderPage('/admin/products?' . $pageQuery, $renderProducts);
$nextProducts = renderPage('/admin/products?page=2&' . $pageQuery, $renderProducts);
check(str_contains($firstProducts, '?page=2&amp;group=' . $otherGroup . '&amp;q=paged#product-list')
    && !str_contains($firstProducts, '/order/paged-offering-51')
    && str_contains($nextProducts, '/order/paged-offering-51') && !str_contains($nextProducts, '/order/paged-offering-50'),
    'pagination keeps product filters and returns the remaining matching item');
check(preg_match('/<select id="product-copy-source".*?<\/select>/s', $firstProducts, $copyPicker)
    && str_contains($copyPicker[0], 'paged-offering-51')
    && str_contains($copyPicker[0], 'inactive-offering')
    && !str_contains($copyPicker[0], $productName),
    'copy picker includes products across filters and pages and excludes archived products');
renderPage('/admin/services?q=demo', (new Admin\ServiceController())->services(...));
$queue = renderPage('/admin/services?tab=orders', (new Admin\ServiceController())->services(...));
check(str_contains($queue, 'value="cancel-order"'), 'cancel control in admin queue');
$db->update('vn_tickets', ['status' => 'answered'], 'id = ?', [$ticketId]);
$openOrder = $db->fetchOne("SELECT id, order_number FROM vn_orders WHERE status = 'processing' LIMIT 1");
$queueList = (new Admin\ServiceController())->services(...);
$matchedQueue = renderPage('/admin/services?tab=orders&q=' . urlencode($openOrder['order_number']), $queueList);
check(str_contains($matchedQueue, 'id="order-' . $openOrder['id'] . '"') && str_contains($matchedQueue, 'name="return_q"'),
    'order search finds matching order and retains the query on actions');
$invoiceNumber = $db->fetchColumn('SELECT invoice_number FROM vn_invoices WHERE order_id = ?', [$openOrder['id']]);
$invoiceQueue = renderPage('/admin/services?tab=orders&q=' . urlencode($invoiceNumber), $queueList);
check(str_contains($invoiceQueue, 'id="order-' . $openOrder['id'] . '"'), 'invoice search finds its open order');
$emptyQueue = renderPage('/admin/services?tab=orders&q=%25', $queueList);
check(!str_contains($emptyQueue, 'class="service-order"'), 'order search treats percent literally');
$messages = renderPage("/admin/tickets/$ticketId?page=1", fn() => (new Admin\TicketController())->ticketDetail(['id'=>$ticketId]));
check(str_contains($messages, 'message-51.') && !str_contains($messages, 'message-1.')
    && str_contains($messages, "/ticket-attachments/$staffReply?file=0")
    && str_contains($messages, "action=\"/admin/tickets/$ticketId/reply\""), 'staff can reopen an answered ticket and see the reply form and attachment');
$logs = renderPage('/admin/logs?filter=errors', (new Admin\SystemController())->logs(...));
check(str_contains($logs,'vn-level-rose'), 'error level label');
$db->update('vn_services', ['pending_operation' => json_encode([
    'key' => 'reconcile-fixture', 'action' => 'onTerminate', 'started' => time() - 301, 'patch' => ['status' => 'terminated'],
], JSON_THROW_ON_ERROR)], 'id = ?', [$serviceId]);
$serviceDetail = renderPage('/admin/services/' . $serviceId, fn()=>(new Admin\ServiceController())->serviceDetail(['id'=>$serviceId]));
check(str_contains($serviceDetail, 'id="reconcile-title"') && str_contains($serviceDetail, 'name="verified"')
    && !str_contains($serviceDetail, 'name="reference"') && !str_contains($serviceDetail, 'onTerminate'), 'plain-language reconciliation form');
$db->update('vn_services', ['pending_operation' => null], 'id = ?', [$serviceId]);
$health = renderPage('/admin/health', (new Admin\SystemController())->health(...));
check(str_contains($health, '>Cron Job مالی</h2>')
    && str_contains($health, 'اجرا ثبت نشده'), 'billing Cron Job shows when no run was recorded');
$cronState = static fn() => (new SystemHealth($db))->checks()['Cron Job مالی'][0];
$db->insert('vn_settings', ['setting_key' => 'billing_last_success_at', 'setting_value' => (string)time()]);
check($cronState() === 'فعال، آخرین اجرا موفق', 'existing billing success is visible after upgrade');
SystemHealth::recordBillingRun($db);
check($cronState() === 'پایان اجرا ثبت نشده', 'billing Cron Job start is visible');
SystemHealth::recordBillingRun($db, 2);
check($cronState() === 'آخرین اجرا با خطا پایان یافت', 'cron failure takes precedence over earlier success');
SystemHealth::recordBillingRun($db, 0);
check($cronState() === 'فعال، آخرین اجرا موفق', 'billing Cron Job recovery is visible');
$db->update('vn_settings', ['setting_value' => json_encode(['at' => time() - 301, 'errors' => 0])],
    'setting_key = ?', ['billing_last_run']);
check($cronState() === 'فعالیت اخیر ثبت نشده', 'billing Cron Job reports a stale run');
$db->query("DELETE FROM vn_settings WHERE setting_key IN ('billing_last_run', 'billing_last_success_at')");
check(str_contains($health, '/admin/health/database/download')
    && str_contains($health, '/admin/health/database/restore')
    && str_contains($health, 'name="csrf"'), 'database backup controls on the health page');
$db->insert('vn_invoices', [
    'invoice_number' => 'INV-ORD-HISTORY', 'user_id' => 7, 'order_id' => $historicalOrder,
    'type' => 'new_service', 'description' => 'Order ORD-HISTORY', 'amount_irr' => 0,
    'status' => 'paid', 'payment_method' => 'free', 'due_date' => '2026-12-05',
]);
$invoiceService = $db->insert('vn_services', ['module' => 'manual', 'server_name' => 'Invoice preview service'] + $baseService);
$payableInvoice = $db->insert('vn_invoices', [
    'invoice_number' => 'INV-REN-PREVIEW', 'user_id' => 7, 'service_id' => $invoiceService,
    'type' => 'renewal', 'description' => 'تمدید سرویس Invoice preview service', 'amount_irr' => 2500000,
    'status' => 'unpaid', 'due_date' => $baseService['next_due_date'],
]);
$_SESSION['flash_error'] = '<client notice>';
$invoices = renderPage('/client/invoices', (new Client\BillingController())->invoices(...));
check(str_contains($invoices, 'client-billing.css') && str_contains($invoices, 'id="invoice-list"')
    && !str_contains($invoices, 'id="order-tracking"') && str_contains($invoices, 'href="/client/orders"')
    && substr_count($invoices, 'href="/client/invoices" aria-current="page"') === 2, 'separate invoices page and billing navigation');
check(str_contains($invoices, '&lt;client notice&gt;') && !isset($_SESSION['flash_error'])
    && str_contains($invoices, '/assets/js/panel-theme.js'), 'shared client messages and theme');
check(str_contains($invoices, '<h2><bdi>' . $productName . '</bdi></h2>')
    && str_contains($invoices, 'بدون نیاز به پرداخت') && !str_contains($invoices, 'Order ORD-HISTORY')
    && preg_match('~<details class="invoice-details">(?:(?!</details>).)*INV-ORD-HISTORY~s', $invoices) === 1,
    'free historical invoice shows the product, with its full number in expandable details');
check(str_contains($invoices, 'action="/client/invoices/' . $payableInvoice . '/pay"')
    && str_contains($invoices, 'name="csrf" value="' . $_SESSION['renewal_csrf'] . '"')
    && str_contains($invoices, 'href="/client/invoices?status=unpaid"'), 'renewal payment and unpaid filter remain available');
$terminatedOrder = $db->insert('vn_orders', [
    'order_number' => 'ORD-TERMINATED', 'user_id' => 7, 'product_id' => $product['id'],
    'specs' => '{}', 'subtotal_irr' => 0, 'total_amount_irr' => 0, 'status' => 'completed',
    'delivery_state' => 'delivered', 'payment_method' => 'free',
]);
$terminatedService = $db->insert('vn_services', [
    'order_id' => $terminatedOrder, 'module' => 'manual', 'status' => 'terminated',
] + $baseService);
$replacedOrder = $db->insert('vn_orders', [
    'order_number' => 'ORD-REPLACED', 'user_id' => 7, 'product_id' => $product['id'],
    'specs' => '{}', 'subtotal_irr' => 0, 'total_amount_irr' => 0, 'status' => 'completed',
    'delivery_state' => 'delivered', 'payment_method' => 'free',
]);
$activeReplacement = $db->insert('vn_services', [
    'order_id' => $replacedOrder, 'module' => 'manual', 'status' => 'active',
] + $baseService);
$db->insert('vn_services', [
    'order_id' => $replacedOrder, 'module' => 'manual', 'status' => 'terminated',
] + $baseService);
$orders = renderPage('/client/orders', (new Client\BillingController())->orders(...));
check(str_contains($orders, 'id="order-tracking"') && !str_contains($orders, 'id="invoice-list"')
    && str_contains($orders, 'ORD-HISTORY') && str_contains($orders, $productName), 'separate order history preserves archived products');
preg_match('~ORD-TERMINATED</bdi>(.*?)</article>~s', $orders, $terminatedRow);
check(str_contains($terminatedRow[1] ?? '', 'سرویس خاتمه یافته است')
    && !str_contains($terminatedRow[1], '/client/services/' . $terminatedService), 'delivered order with terminated service hides the service link');
preg_match('~ORD-REPLACED</bdi>(.*?)</article>~s', $orders, $replacementRow);
check(str_contains($replacementRow[1] ?? '', 'سرویس آماده است')
    && str_contains($replacementRow[1], '/client/services/' . $activeReplacement . '"'), 'order links to the available service even when a newer row is terminated');
$walletPath = '/client/wallet/topup';
$invoicePath = '/client/invoices?status=paid';
$router = new \VnServer\Core\Router();
require dirname(__DIR__) . '/routes/public.php';
require dirname(__DIR__) . '/routes/auth.php';
require dirname(__DIR__) . '/routes/client.php';
require dirname(__DIR__) . '/routes/admin.php';
require dirname(__DIR__) . '/routes/orders.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$invoiceForm = renderPage($invoicePath, $router->dispatch(...));
$invoiceRequestKey = array_key_last($_SESSION['wallet_topups']);
check(str_contains($invoiceForm, 'id="wallet-topup"') && str_contains($invoiceForm, 'aria-controls="wallet-topup"')
    && str_contains($invoiceForm, 'name="request_key" value="' . $invoiceRequestKey . '"'), 'invoice page renders the wallet dialog and request key');
$wallet = (new Client\BillingController())->walletTopup(...);
$topup = renderPage($walletPath, $wallet);
$requestKey = array_key_last($_SESSION['wallet_topups']);
check(str_contains($invoices, 'href="' . $walletPath . '"')
    && str_contains($topup, 'action="' . $walletPath . '"')
    && str_contains($topup, 'name="request_key" value="' . $requestKey . '"'), 'open wallet form from billing');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['csrf' => $_SESSION['csrf'], 'request_key' => $requestKey, 'amount' => '۹٩۹'];
$topup = renderPage($walletPath, $wallet);
check(str_contains($topup, 'role="alert"') && str_contains($topup, 'name="amount" value="999"')
    && !isset($_SESSION['wallet_topups'][$requestKey]['amount']), 'normalize wallet amount and reject amounts below the minimum');
$_POST['request_key'] = $invoiceRequestKey;
$invoiceError = renderPage($invoicePath, $router->dispatch(...));
check(str_contains($invoiceError, 'data-open-on-load') && str_contains($invoiceError, 'class="wallet-topup-error" role="alert"')
    && str_contains($invoiceError, 'name="amount" value="999"') && str_contains($invoiceError, '/client/invoices?status=paid" aria-current="true"')
    && !isset($_SESSION['wallet_topups'][$invoiceRequestKey]['amount']), 'invoice dialog keeps the invalid amount and current filter');
$_SESSION['venux_token'] = 'wallet-fixture';
$_POST['amount'] = '۱۲۵۰۰';
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=denied');
$statusDenied = renderPage($invoicePath, $router->dispatch(...));
check(str_contains($statusDenied, 'پرداخت آنلاین فعلاً در دسترس نیست')
    && $db->fetchColumn('SELECT core_invoice_num FROM vn_wallet_topups WHERE request_key = ?', [$invoiceRequestKey]) === null,
    'missing payment status scope blocks checkout before Core issues an invoice');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=pending');
ob_start();
$router->dispatch();
$responseBody = ob_get_clean();
check(http_response_code() === 303 && $responseBody === '' && $_SESSION['wallet_topups'][$invoiceRequestKey]['amount'] === 12500,
    'invoice dialog submits a wallet topup and redirects to the gateway');
$directKey = $invoiceRequestKey;
$directInvoice = 'INV-' . md5($directKey);
$directResult = $walletPath . '?' . http_build_query(['order' => $directKey, 'invoice' => $directInvoice]);
$directTopup = $db->fetchOne('SELECT * FROM vn_wallet_topups WHERE request_key = ?', [$directKey]);
$topups = new \VnServer\Core\WalletTopup($db, new \VnServer\Core\VenuxCoreBridge());
check(str_starts_with($directKey, 'WALLET-CORE-') && $directTopup['core_invoice_num'] === $directInvoice
    && $topups->checkout($directKey, 7, 125000)['invoice_num'] === $directInvoice
    && $topups->status($directKey, $directInvoice, 8) === 'not_found',
    'direct topup persists one invoice and keeps status scoped to its account');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/order/callback?invoice_num=' . $directInvoice . '&status=success';
$_GET = ['invoice_num' => $directInvoice, 'status' => 'success'];
$router->dispatch();
check(http_response_code() === 303 && !$db->fetchColumn('SELECT credited_at FROM vn_wallet_topups WHERE request_key = ?', [$directKey]),
    'invoice-only callback checks Core instead of trusting browser success');
foreach (['wrong_amount', 'wrong_type'] as $state) {
    file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=' . $state);
    check($topups->reconcile($directTopup) === 'unconfirmed', 'direct topup rejects ' . $state);
}
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=recover_paid');
$redirectsAfterTopup = static function (string $url) use ($router): bool {
    http_response_code(200);
    unset($_SESSION['flash_success']);
    $_SERVER['REQUEST_URI'] = $url;
    parse_str(parse_url($url, PHP_URL_QUERY), $_GET);
    ob_start();
    $router->dispatch();
    $body = ob_get_clean();
    return http_response_code() === 303 && $body === ''
        && ($_SESSION['flash_success'] ?? '') === 'پرداخت تأیید شد و کیف پول شارژ شد.';
};
check($topups->reconcile($directTopup) === 'credited' && $topups->reconcile($directTopup) === 'credited'
    && $redirectsAfterTopup($directResult)
    && !$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', ['vns.topup.' . $directInvoice])
    && $db->fetchColumn('SELECT check_after FROM vn_wallet_topups WHERE request_key = ?', [$directKey]) === null,
    'direct topup recovers and redirects after Core credit without a second deposit');

// Keep exercising topups issued under the previous API.
$invoiceRequestKey = 'WALLET-FUND-' . bin2hex(random_bytes(16));
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=denied');
check(!isset($topups->checkout($invoiceRequestKey, 7, 125000)['invoice_num']), 'legacy topup still checks deposit scope');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=pending');
$legacyCheckout = $topups->checkout($invoiceRequestKey, 7, 125000);
check($legacyCheckout['invoice_num'] === 'INV-' . substr($invoiceRequestKey, 12), 'legacy request keeps its original invoice API');
unset($_SESSION['venux_token']);
http_response_code(200);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST = [];
$invoiceNumber = 'INV-' . substr($invoiceRequestKey, 12);
$topupWhere = [$invoiceRequestKey];
$receiptRef = 'vns.topup.' . $invoiceNumber;
$callback = '/order/callback?' . http_build_query(['order_id' => $invoiceRequestKey, 'invoice_num' => $invoiceNumber, 'status' => 'success']);
$resultUrl = $walletPath . '?' . http_build_query(['order' => $invoiceRequestKey, 'invoice' => $invoiceNumber]);
$_SERVER['REQUEST_URI'] = $callback;
parse_str(parse_url($callback, PHP_URL_QUERY), $_GET);
$router->dispatch();
check(http_response_code() === 303 && !$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', [$receiptRef]),
    'a browser callback claiming success cannot credit an unpaid invoice');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=wrong_amount');
renderPage($resultUrl, $router->dispatch(...));
check(!$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', [$receiptRef]),
    'paid invoice with a mismatched amount cannot credit a wallet');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=deposit_unavailable');
$waitingCredit = renderPage($resultUrl, $router->dispatch(...));
check(str_contains($waitingCredit, 'ثبت شارژ کیف پول در حال پیگیری است')
    && $db->fetchColumn('SELECT check_after FROM vn_wallet_topups WHERE request_key = ?', $topupWhere) !== null
    && !$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', [$receiptRef]),
    'verified payment with unavailable deposit is queued and does not ask for repayment');
$pendingTopup = $db->fetchOne('SELECT * FROM vn_wallet_topups WHERE request_key = ?', $topupWhere);
check($topups->status($invoiceRequestKey, $invoiceNumber, 8) === 'not_found', 'wallet receipts are scoped to the issuing account');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=receipt_lost');
check($topups->reconcile($pendingTopup) === 'credit_pending', 'a lost deposit response leaves credit pending until the receipt can be read');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=paid');
check($topups->reconcile($pendingTopup) === 'credited' && $topups->reconcile($pendingTopup) === 'credited',
    'retry settles a pending topup once, even with repeated reconciliation of the same state');
$walletReceipt = $db->fetchOne('SELECT * FROM vn_wallet_receipts WHERE reference_id = ?', [$receiptRef]);
check($redirectsAfterTopup($resultUrl)
    && (int)$walletReceipt['user_id'] === 7 && (int)$walletReceipt['amount_irr'] === 125000
    && $walletReceipt['direction'] === 'deposit'
    && $db->fetchColumn('SELECT check_after FROM vn_wallet_topups WHERE request_key = ?', $topupWhere) === null,
    'confirmed deposit records the correct account and amount and clears the retry schedule');
http_response_code(200);
foreach (['mobile', 'desktop'] as $menu) {
    foreach (['services', 'categories', 'billing'] as $section) {
        $id = "$menu-$section-menu";
        check(substr_count($invoices, "id=\"$id\"") === 1 && str_contains($invoices, "aria-controls=\"$id\""),
            "unique $menu $section menu and control");
    }
}
unset($_SESSION['flash_success']);
renderPage('/client', (new Client\DashboardController())->dashboard(...));
$oneTime = $db->insert('vn_services', ['module'=>'manual','is_recurring'=>0] + $baseService);
$db->update('vn_products', ['cancel_policy'=>'cancel'], 'id = ?', [$product['id']]);
$waiting = $db->insert('vn_services', ['module'=>'manual','status'=>'pending'] + $baseService);
$info = renderPage('/client/services/' . $oneTime, fn()=>(new Client\ServiceController())->serviceDetail(['id'=>$oneTime]));
check(str_contains($info, 'id="cancel-service"'), 'customer cancellation after activation');
check(str_contains($info, 'این سرویس تمدید دوره‌ای ندارد') && !str_contains($info,'تمدید خودکار از کیف پول'), 'one-time details');
$cards = renderPage('/client/services', (new Client\ServiceController())->services(...));
check(str_contains($cards, "href=\"/client/services/$waiting\"") && str_contains($cards, "href=\"/client/services/$oneTime\"")
    && !str_contains($cards, '?cancel=1') && !\VnServer\Core\ServiceCancellation::customerAllowed($service($waiting) + ['cancel_policy'=>'cancel']),
    'cards open service details and pending services are ineligible for cancellation');
renderPage('/client/tickets', (new Client\TicketController())->tickets(...));
check(str_contains($groupProducts, '/products/reorder?page=1&amp;group=' . $mainGroup)
    && str_contains($groupProducts, 'data-reorder-grip'), 'product order controls are available on a filtered list');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/products/reorder?group=' . $mainGroup;
$_GET = ['group' => (string)$mainGroup];
$_POST = ['csrf' => $_SESSION['csrf'], 'move' => "$secondOffering:$mainOffering:before"];
$router->dispatch();
check(http_response_code() === 303 && isset($_SESSION['flash_success']), 'product reorder saves through the admin POST route');
$_POST['move'] = "$mainOffering:$retiredProductId:before";
unset($_SESSION['flash_success']);
$router->dispatch();
check(isset($_SESSION['flash_error']), 'product reorder rejects an archived drop target');
$_SERVER['REQUEST_URI'] = '/admin/products/groups/reorder?group=' . $mainGroup;
$_POST['move'] = "$otherGroup:$mainGroup:before";
$router->dispatch();
check(http_response_code() === 303 && isset($_SESSION['flash_success']), 'group reorder saves through the admin POST route');
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
http_response_code(200);
$reorderedProducts = renderPage('/admin/products?group=' . $mainGroup, $router->dispatch(...));
check(strpos($reorderedProducts, '/order/second-offering') < strpos($reorderedProducts, '/order/main-offering')
    && array_column((new SalesCatalog($db))->groupProducts($mainGroup), 'id') === [$secondOffering, $mainOffering],
    'product order persists on reload and uses the same sort column as the sales catalog');
check(str_contains($reorderedProducts, '/products/groups/reorder?page=1&amp;group=' . $mainGroup)
    && strpos($reorderedProducts, 'data-reorder-id="' . $otherGroup . '"') < strpos($reorderedProducts, 'data-reorder-id="' . $mainGroup . '"')
    && (int)$db->fetchColumn('SELECT sort_order FROM vn_product_groups WHERE id = ?', [$otherGroup])
        < (int)$db->fetchColumn('SELECT sort_order FROM vn_product_groups WHERE id = ?', [$mainGroup])
    && !str_contains($reorderedProducts, 'name="sort_order"'), 'group order persists and numeric sort inputs are absent');
\VnServer\Core\ClientSessions::refreshCurrent();
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach (['accounts', 'config', 'servers', 'rates', 'customers', 'departments', 'os-templates', 'news'] as $section) {
    $adminPage = renderPage("/admin/$section" . ($section === 'config' ? '?tab=general' : ''), $router->dispatch(...));
    if ($section === 'config') {
        check(str_contains($adminPage, 'name="system_api_key"') && !str_contains($adminPage, getenv('VENUX_SYSTEM_API_KEY')),
            'General settings can rotate the System key without exposing it');
        check(str_contains($adminPage, 'name="landing_groups[/minecraft]"') && str_contains($adminPage, 'name="landing_groups[/]"'),
            'General settings expose a group selector for each public landing address');
    }
    if ($section === 'servers') {
        check(str_contains($adminPage, 'value="manual"') && str_contains($adminPage, 'name="manual_location"'),
            'Server form supports manual nodes without a provider');
        check(str_contains($adminPage, 'name="custom_disk_type"') && str_contains($adminPage, 'name="cpu_model"')
            && str_contains($adminPage, 'name="ram_type"'), 'Server form owns all three hardware fields');
        check(!str_contains($adminPage, '"api_key":') && !str_contains($adminPage, '"api_secret":'),
            'server edit payload excludes stored credentials');
    }
    if ($section === 'servers' && ($argv[2] ?? '') === 'replacement') {
        check(str_contains($adminPage, 'value="sample-cloud" data-requires-secret="0"')
            && str_contains($adminPage, 'data-https="9443"'), 'server form uses replacement port and optional secret');
    }
    check(str_contains($adminPage, '<h1'), "admin heading $section");
}
$customerList = (new Admin\CustomerController())->customers(...);
$longName = str_repeat('الف', 25);
$db->insert('vn_users', ['id'=>9876, 'display_name'=>$longName, 'last_vnserver_login_at'=>'2026-01-01 10:00:00']);
$customerPage = renderPage('/admin/customers?q=' . urlencode($longName), $customerList);
check(str_contains($customerPage, '/admin/tickets?customer=9876') && str_contains($customerPage, 'tab=orders&amp;customer=9876'),
    'long Persian customer search links to support and delivery');
$noCustomers = renderPage('/admin/customers?q=%25', $customerList);
check(!str_contains($noCustomers, 'customer=9876'), 'customer search treats percent literally');
renderPage('/client/profile', $router->dispatch(...));
$newTicket = renderPage('/client/tickets/new', $router->dispatch(...));
check(str_contains($newTicket, 'name="attachments[]"'), 'ticket submission accepts attachments');
$firstNews = $db->insert('vn_news', ['title'=>'First', 'slug'=>'first', 'content'=>'Earlier article']);
$newsSlug = $firstNews . '-update';
$newsId = $db->insert('vn_news', ['title'=>'Second', 'slug'=>$newsSlug, 'content'=>'Latest article']);
$db->insert('vn_news', ['title'=>'Unpublished fixture', 'slug'=>'draft', 'content'=>'draft', 'is_published'=>0]);
$newsIndex = renderPage('/client/news', $router->dispatch(...));
check(str_contains($newsIndex, "/client/news/$newsId") && !str_contains($newsIndex, 'Unpublished fixture'), 'only published news appears');
$newsPage = renderPage('/client/news/' . $newsSlug, $router->dispatch(...));
check(str_contains($newsPage, 'Latest article') && (int)$db->fetchColumn('SELECT views_count FROM vn_news WHERE id = ?', [$newsId]) === 1,
    'numeric prefix of news slug does not select an unrelated article');
$older = renderPage("/client/tickets/$ticketId?page=2", $router->dispatch(...));
check(str_contains($older, 'message-1.') && !str_contains($older, 'message-51.')
    && str_contains($older, "/ticket-attachments/$firstReply?file=0")
    && str_contains($older, "action=\"/client/tickets/$ticketId/reply\"")
    && str_contains($older, 'name="attachments[]"'), 'customer can reopen an answered ticket from its paginated URL and see legacy files and the reply form');
$emptyOrderPage = renderPage('/client/orders?page=2', $router->dispatch(...));
check(str_contains($emptyOrderPage, 'سفارشی در این صفحه نیست.')
    && str_contains($emptyOrderPage, 'href="?page=1#order-tracking"'), 'order route paginates independently of invoices');
$sessionPage = renderPage('/client/sessions', $router->dispatch(...));
check(substr_count($sessionPage, 'href="/client/sessions" aria-current="page"') === 2
    && str_contains($sessionPage, 'نشست فعلی') && str_contains($sessionPage, 'action="/auth/logout"'),
    'sessions page highlights both menus and provides current-session logout');
foreach ([
    '/configure' => 'GET',
    '/configure/vps' => 'GET',
    '/configure/minecraft' => 'GET',
    '/client/dashboard' => 'GET',
    '/vx-manage-x79/login' => 'GET',
    '/client/store/checkout' => 'POST',
    '/admin/rates/update' => 'POST',
] as $retired => $method) {
    $_SERVER['REQUEST_METHOD'] = $method;
    $page = renderPage($retired, $router->dispatch(...));
    check(http_response_code() === 404 && str_contains($page, 'status-card'), "retired page $retired");
}
$_SERVER['REQUEST_METHOD'] = 'GET';
http_response_code(200);
$landingViews = [];
foreach (\VnServer\Core\PublicSite::paths() as $path) {
    $filesBefore = get_included_files();
    $page = renderPage($path, $router->dispatch(...));
    $slug = ltrim($path, '/') ?: 'index';
    $view = realpath(dirname(__DIR__) . '/views/landing/' . $slug . '.php');
    check(in_array($view, array_diff(get_included_files(), $filesBefore), true), "dedicated template $path");
    $landingViews[] = $view;
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $page, $json);
    json_decode($json[1], true, 512, JSON_THROW_ON_ERROR);
    check(substr_count($page, '<h1') === 1 && str_contains($page, 'rel="canonical"'), "SEO $path");
}
check(!array_diff(array_map('realpath', glob(dirname(__DIR__) . '/views/landing/*.php')), $landingViews), 'all landing templates have routes');
$login = renderPage('/auth/login?next=%2Fclient', $router->dispatch(...));
$register = renderPage('/auth/register?next=%2Fclient', $router->dispatch(...));
check(str_contains($login, 'action="/auth/login?next=%2Fclient"') && str_contains($login, 'name="identifier"')
    && !str_contains($login, 'name="captcha_id"'), 'initial login form has no captcha');
check(str_contains($register, 'action="/auth/register?next=%2Fclient"') && str_contains($register, 'name="password_confirmation"')
    && str_contains($register, 'name="captcha_id"'), 'registration form and shared captcha');
$notFound = renderPage('/missing-page', $router->dispatch(...));
check(http_response_code() === 404 && str_contains($notFound, 'status-card'), 'not found page');
for ($i=0; $i<5; ++$i) $staff->authenticate('fixture','invalid');
check(!$staff->authenticate('fixture',$password),'persistent login limit');
session_destroy();
