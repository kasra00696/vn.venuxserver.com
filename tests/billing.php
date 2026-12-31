<?php
// Start php -S 127.0.0.1:34928 tests/provider.php, then php tests/billing.php <local disposable MariaDB port>.
use VnServer\Core\{AdminServiceSettings, ClientSessions, Database, OrderDelivery, OrderPlacement, OrderQuote, PricingEngine,
    RenewalPayment, SchemaMigrations, ServiceOperation, VenuxCoreBridge, CustomBuild, SalesCatalog};

if (PHP_SAPI !== 'cli' || empty($argv[1])) exit(2);
ini_set('display_errors', 'stderr');
ob_start();
session_start();
set_error_handler(static function ($level, $message, $file, $line) {
    if (!(error_reporting() & $level)) return false;
    throw new ErrorException($message, 0, $level, $file, $line);
});
putenv('VNSERVER_CONFIG_DIR=' . __DIR__ . '/no-local-config');
putenv('VNSERVER_ADMIN_TOTP_1');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
define('VENUX_CORE_URL', 'http://127.0.0.1:34928');
define('VNSERVER_BASE_URL', 'https://portal.example.test');
putenv('VENUX_SYSTEM_API_KEY=vns_' . str_repeat('a', 64));
define('VENUX_API_SECRET', str_repeat('a', 64));
require dirname(__DIR__) . '/core/bootstrap.php';
function check(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
    echo "PASS $message\n";
}
function rejected(callable $fn): bool
{
    try { $fn(); } catch (DomainException) { return true; }
    return false;
}
class TestBridge extends VenuxCoreBridge
{
    public array $responses = [];
    public string $verification = 'not_confirmed';
    public function __construct() {}
    public function getInvoiceStatus(string $invoiceNum, ?string $userToken = null): array
    {
        return ['success' => true, 'invoice' => ['invoice_num' => $invoiceNum] + $this->responses[$invoiceNum]];
    }
    public function verifyInvoice(string $reference): array
    {
        $row = $this->getInvoiceStatus($reference);
        $row['invoice']['verification_status'] = $this->verification;
        return $row;
    }
}
$port = (int)$argv[1];
$pdo = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", getenv('TEST_USER') ?: 'root', getenv('TEST_PASSWORD') ?: '',
    [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
$name = 'billing_test_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
register_shutdown_function(static function () use ($pdo, $name) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $pdo->exec("DROP DATABASE $name");
});
$pdo->exec("USE $name");
$completed = false;
register_shutdown_function(static function () use (&$completed) {
    if (!$completed) {
        fwrite(STDERR, "Billing suite ended before the final assertion. Check redirects and required PHP extensions.\n");
        exit(1);
    }
});
$migrations = new SchemaMigrations($pdo);
check($migrations->run() === range(1, 28) && !$migrations->run(), 'install and rerun migrations');
$reflection = new ReflectionClass(Database::class);
$db = $reflection->newInstanceWithoutConstructor();
$reflection->getProperty('pdo')->setValue($db, $pdo);
$reflection->getProperty('instance')->setValue(null, $db);
$sessions = new ClientSessions($db);
$_SESSION = ['venux_user' => ['id' => 7], 'venux_core_sso_confirmed_at' => time(), 'venux_token' => 'fixture'];
ClientSessions::refreshCurrent();
$firstSession = $_SESSION;
$firstId = ClientSessions::currentId();
unset($_SESSION['venux_client_session_id']);
ClientSessions::refreshCurrent();
$secondId = ClientSessions::currentId();
check($firstId > 0 && $secondId !== $firstId
    && array_map('intval', array_column($sessions->activeFor(7), 'id')) === [$secondId, $firstId],
    'existing browser sessions are registered and current session appears first');
check(!$sessions->revoke(8, $firstId) && !$sessions->activeFor(8) && $sessions->revoke(7, $firstId),
    'session listing and revocation are scoped to the account');
$secondSession = $_SESSION;
$_SESSION = $firstSession;
ClientSessions::refreshCurrent();
check(!isset($_SESSION['venux_user']) && !isset($_SESSION['venux_token']) && !empty($_SESSION['venux_sso_paused']),
    'revoked browser loses portal access and silent SSO is paused');
$_SESSION = $secondSession;
ClientSessions::refreshCurrent();
check(ClientSessions::currentId() === $secondId && count($sessions->activeFor(7)) === 1,
    'the other browser remains signed in');
$sessions->forgetCurrent();
$_SESSION = [];
check(!$sessions->activeFor(7), 'signing out removes the current browser from the list');
$http = new VenuxCoreBridge();
check($http->acceptsSystemKey('vns_' . str_repeat('a', 64)), 'System key validation uses the registered service');
$token = str_repeat('c', 64);
$auth = new \VnServer\Controllers\Client\AuthController();
$smsLog = tempnam(sys_get_temp_dir(), 'venux-sms-log-');
$previousLog = ini_set('error_log', $smsLog);
try {
    $sms = $http->requestLoginSms('09123456789');
    $loggedSms = file_get_contents($smsLog);
    check(str_contains($loggedSms, 'sms_request accepted HTTP 200, X-Request-ID fixture-identity')
        && !str_contains($loggedSms, '09123456789') && !str_contains($loggedSms, VENUX_API_SECRET),
        'accepted SMS requests are logged with a trace and without credentials or recipient');
} finally {
    ini_set('error_log', $previousLog);
    unlink($smsLog);
}
check(($http->login('fixture', 'fixture-password', '', [])['error_code'] ?? '') === 'OTP_REQUIRED'
    && $http->login('fixture', 'fixture-password', '012345', [])['success']
    && $http->verifyLoginSms($sms['request_id'], '001234', '', [])['success'],
    'Managed Core service sends password MFA and SMS proofs as strings');
check($http->verifyToken(str_repeat('d', 64))['error_code'] === 'INVALID_TOKEN'
    && $http->verifyToken(str_repeat('e', 64))['error_code'] === 'CORE_UNAVAILABLE',
    'Core identity rejects tokens issued to another service and distinguishes upstream outage');
check($http->exchangeCode(str_repeat('b', 64), str_repeat('a', 64))['success']
    && !$http->exchangeCode(str_repeat('b', 64), str_repeat('f', 64))['success'], 'SSO exchange sends the original PKCE verifier');
$db->query('INSERT INTO vn_users (id, display_name) VALUES (417, ?)', ['Local name']);
$_SERVER['HTTP_HOST'] = 'portal.example.test';
$submitLogin = static function () use ($auth): string {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SESSION['venux_browser_check'] = ['challenge' => str_repeat('a', 64), 'expires' => time() + 600];
    $captchaId = \VnServer\Core\AccountCaptcha::issue('login')['id'];
    $_POST = [
        'identifier' => 'fixture', 'password' => 'fixture-password', 'otp' => '012345',
        'csrf' => \VnServer\Core\Csrf::token(), 'captcha_id' => $captchaId,
        'captcha_answer' => $_SESSION['account_captcha'][$captchaId]['code'],
    ];
    ob_start();
    $auth->startLogin();
    $html = ob_get_clean();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    return $html;
};
$handoffPage = $submitLogin();
$handoffState = $_SESSION['venux_handoff']['state'] ?? '';
check(str_contains($handoffPage, 'name="handoff_code"') && !str_contains($handoffPage, $token)
    && $handoffState !== '' && !isset($_SESSION['venux_user']), 'Password form starts browser handoff without exposing the token or opening a local session');
$_GET = ['state' => $handoffState, 'error' => 'invalid_handoff'];
$auth->authCallback();
check(empty($_SESSION['venux_user']) && !isset($_SESSION['venux_handoff']), 'Failed browser handoff consumes the state without authenticating');
$_GET = ['state' => $handoffState, 'session' => 'created'];
$auth->authCallback();
check(!isset($_SESSION['venux_user']), 'A consumed handoff callback cannot be replayed');
$submitLogin();
$pending = $_SESSION['venux_handoff'];
$_GET = ['state' => $pending['state'], 'session' => 'created'];
$oldSessionId = session_id();
$auth->authCallback();
check(session_id() !== $oldSessionId && ClientSessions::verifyCurrent() === 'active'
    && $db->fetchColumn('SELECT core_uuid FROM vn_users WHERE id = 417') === 'e29284df-eee8-4ed1-b182-f19916aabfa5'
    && $db->fetchColumn('SELECT display_name FROM vn_users WHERE id = 417') === 'Local name'
    && !$sessions->bindIdentity(['id' => 418, 'uuid' => 'e29284df-eee8-4ed1-b182-f19916aabfa5']),
    'Confirmed handoff rotates the session and binds the legacy customer without transferring ownership');
$_SESSION['venux_token'] = str_repeat('e', 64);
check(ClientSessions::verifyCurrent() === 'unavailable' && (int)$_SESSION['venux_user']['id'] === 417
    && $http->logout($_SESSION['venux_token']) === null, 'A Core outage preserves the session for retry');
$_SESSION['venux_token'] = str_repeat('f', 64);
check(ClientSessions::verifyCurrent() === 'unavailable' && (int)$_SESSION['venux_user']['id'] === 417
    && $http->logout($_SESSION['venux_token']) === null, 'A non-API 401 response cannot invalidate the local session');
$_SESSION['venux_token'] = $token;
check($http->logout($token) === true && $http->logout($token) === false
    && ClientSessions::verifyCurrent() === 'guest' && !isset($_SESSION['venux_token']),
    'Global logout invalidates access on the next protected request and reports already revoked credentials');
$fileClientToken = str_repeat('b', 64);
check($http->verifyToken($fileClientToken)['error_code'] === 'INVALID_TOKEN'
    && $http->verifyToken(str_repeat('d', 64), true)['error_code'] === 'INVALID_TOKEN',
    'An unbound token or a token for another client cannot use file-client compatibility');
$_SESSION['venux_handoff'] = array_replace($pending, ['token' => $fileClientToken]);
$auth->authCallback();
check(!empty($_SESSION['venux_file_identity']) && ClientSessions::verifyCurrent() === 'active',
    'Confirmed browser handoff can use an audience-less token issued for the file-configured client');
$sessions->forgetCurrent();
$_SESSION = $_GET = [];
$submitAccount = static function (callable $handler, array $fields, string $captchaForm = ''): string {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = $fields + ['csrf' => \VnServer\Core\Csrf::token()];
    if ($captchaForm !== '') {
        $id = \VnServer\Core\AccountCaptcha::issue($captchaForm)['id'];
        $_POST += ['captcha_id' => $id, 'captcha_answer' => $_SESSION['account_captcha'][$id]['code']];
    }
    ob_start();
    $handler();
    $html = ob_get_clean();
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    return $html;
};
$_SESSION['venux_browser_check'] = ['challenge' => str_repeat('a', 64), 'expires' => time() + 600];
$registration = [
    'username' => 'fixture-signup', 'display_name' => 'ignored-display-name',
    'phone' => '09123456789', 'email' => 'fixture@example.test',
    'password' => 'fixture-password', 'password_confirmation' => 'fixture-password',
];
foreach (['phone', 'email'] as $requiredField) {
    $missingContact = $submitAccount($auth->startRegister(...), [$requiredField => ''] + $registration, 'register');
    check(str_contains($missingContact, 'id="auth-' . $requiredField . '-error" data-field-error>'),
        "Registration requires $requiredField on the server");
}
$registered = $submitAccount($auth->startRegister(...), $registration, 'register');
check(str_contains($registered, 'Fixture accepted the registration payload.'), 'Registration sends the username as the display name to Core');
$_SESSION = [];
$submitAccount($auth->requestSms(...), ['phone' => '(+۹۸) ۹۱۲-۳۴۵-۶۷۸۹']);
check(($_SESSION['account_sms']['phone'] ?? '') === '09123456789' && empty($_SESSION['venux_handoff']),
    'Request an SMS with a normalized mobile number before obtaining the browser handoff');
check($_SESSION['account_sms']['trace'] === 'fixture-identity', 'Retain the Core SMS request reference');
$submitAccount($auth->verifySms(...), ['code' => '۰۰۱۲۳۴']);
check(isset($_SESSION['account_sms']['id']) && empty($_SESSION['venux_handoff']) && empty($_SESSION['venux_user']),
    'Keep the SMS challenge while refreshing the browser check');
$_SESSION['venux_browser_check'] = ['challenge' => str_repeat('a', 64), 'expires' => time() + 600];
$smsHandoff = $submitAccount($auth->verifySms(...), ['code' => '۰۰۱۲۳۴']);
check(str_contains($smsHandoff, 'name="handoff_code"') && !str_contains($smsHandoff, $token)
    && !isset($_SESSION['account_sms']) && isset($_SESSION['venux_handoff']),
    'Verify the SMS code as a string and use the authenticated browser handoff');
$_SESSION = [];
$blockedSms = $submitAccount($auth->requestSms(...), ['phone' => 'invalid']);
check(str_contains($blockedSms, 'id="auth-captcha_answer-error" data-field-error>'),
    'The fourth SMS attempt requires captcha even in a fresh session');
$solvedSms = $submitAccount($auth->requestSms(...), ['phone' => 'invalid'], 'sms');
check(str_contains($solvedSms, 'id="auth-phone-error" data-field-error>'),
    'A valid captcha allows the next SMS submission to proceed to validation');
$invalidRecovery = $submitAccount($auth->forgotPassword(...), [
    'action' => 'request_otp', 'recovery_method' => 'phone', 'identifier' => 'fixture@example.test',
]);
check(!isset($_SESSION['account_reset']) && str_contains($invalidRecovery, 'id="auth-identifier-error" data-field-error>'),
    'Mobile recovery rejects a non-phone identifier and shows its field error');
foreach (['12345', 'fixture@example.test', '۰۰۹۸ (۹۱۲) ۳۴۵۶۷۸۹'] as $identifier) {
    unset($_SESSION['account_reset']);
    $submitAccount($auth->forgotPassword(...), ['action' => 'request_otp', 'identifier' => $identifier], 'reset');
    check(($_SESSION['account_reset']['id'] ?? null) === 1234567890123, 'Request recovery on the matching Core channel');
}
check($_SESSION['account_reset']['trace'] === 'fixture-recovery', 'Retain the Core recovery request reference');
ob_start();
$auth->forgotPassword();
$recoveryCodeView = ob_get_clean();
check(($_SESSION['account_reset']['channel'] ?? '') === 'sms' && str_contains($recoveryCodeView, 'data-sms-code data-otp-submit'),
    'Enable browser SMS autofill for the mobile recovery challenge');
$blockedRecovery = $submitAccount($auth->forgotPassword(...), ['action' => 'verify_otp', 'code' => '۰۰۱۲۳۴']);
check(!isset($_SESSION['account_reset']['token'])
    && str_contains($blockedRecovery, 'id="auth-captcha_answer-error" data-field-error>'),
    'Recovery requires captcha after three submissions even on the code step');
$submitAccount($auth->forgotPassword(...), ['action' => 'verify_otp', 'code' => '۰۰۱۲۳۴'], 'reset');
check(($_SESSION['account_reset']['token'] ?? '') === str_repeat('e', 64), 'Verify the recovery code with its leading zeroes');
$submitAccount($auth->forgotPassword(...), ['action' => 'complete_reset', 'new_password' => 'fixture-new-password',
    'password_confirmation' => 'fixture-new-password'], 'reset');
check(!isset($_SESSION['account_reset']) && !empty($_SESSION['account_notice']), 'Complete recovery and return to sign-in');
$_SESSION = [];
$previousAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$_SERVER['REMOTE_ADDR'] = '192.0.2.41';
$_SESSION['venux_browser_check'] = ['challenge' => str_repeat('a', 64), 'expires' => time() + 600];
$loginAttempt = ['identifier' => 'fixture', 'password' => str_repeat('a', 4097)];
for ($attempt = 0; $attempt < 3; ++$attempt) {
    $loginForm = $submitAccount($auth->startLogin(...), $loginAttempt);
    check(!str_contains($loginForm, 'id="auth-captcha_answer-error" data-field-error>'),
        'Each of the first three password submissions can proceed without captcha');
}
$blockedLogin = $submitAccount($auth->startLogin(...), $loginAttempt);
check(str_contains($blockedLogin, 'id="auth-captcha_answer-error" data-field-error>'),
    'The fourth password submission requires captcha');
if ($previousAddress === null) {
    unset($_SERVER['REMOTE_ADDR']);
} else {
    $_SERVER['REMOTE_ADDR'] = $previousAddress;
}
$_SESSION = [];
$testConfig = sys_get_temp_dir() . '/vn-config-' . bin2hex(random_bytes(6));
mkdir($testConfig, 0700);
$originalConfig = getenv('VNSERVER_CONFIG_DIR');
putenv('VNSERVER_CONFIG_DIR=' . $testConfig);
try {
    $fixtureKey = getenv('VENUX_SYSTEM_API_KEY');
    check($http->acceptsSystemKey($fixtureKey) && !$http->acceptsSystemKey('invalid')
        && \VnServer\Core\SystemKey::save('vns_' . str_repeat('b', 64))
        && \VnServer\Core\SystemKey::save($fixtureKey) && !\VnServer\Core\SystemKey::save('invalid')
        && \VnServer\Core\SystemKey::read() === $fixtureKey, 'Rotate a local System key and preserve it on invalid input');
} finally {
    putenv('VNSERVER_CONFIG_DIR=' . $originalConfig);
    if (is_file($testConfig . '/system_key.local.php')) unlink($testConfig . '/system_key.local.php');
    rmdir($testConfig);
}
check((new RenewalPayment($db, $http))->status(['invoice_number'=>'INV-REN-LOCAL',
    'amount_irr'=>100000, 'core_invoice_num'=>'expired'], true) === 'expired_unpaid', 'Core expiry verification HTTP contract');
check($http->balance(7) === 1000000 && $http->history(7, true)['success']
    && $http->history(7, false)['success'], 'System API scopes and user histories');
$receipt = $http->transfer('withdraw', 7, 100000, 'lost');
$retry = $http->transfer('withdraw', 7, 100000, 'lost');
check(!$receipt['success'] && $retry['success'] && $retry['status'] === 'posted'
    && !$http->transfer('withdraw', 8, 100000, 'lost')['success']
    && !$http->transfer('deposit', 7, 100000, 'lost')['success']
    && !$http->transfer('withdraw', 7, 200000, 'lost')['success'], 'Recover lost response and reject mismatched receipts');
check($http->refundServiceInvoice('fixture', 7, 50000) && $http->refundServiceInvoice('fixture', 7, 50000)
    && !$http->refundServiceInvoice('fixture', 7, 60000), 'Stable refund reference prevents duplicate credit');
check($http->createInvoice(100000, 'test', '/callback', 'missing-response', 7)['success']
    && !$http->createInvoice(100000, 'test', '/callback', 'ambiguous', 7)['success']
    && !$http->createInvoice(120000, 'test', '/callback', 'missing-response', 7)['success'],
    'Recover an invoice after lost create response and block ambiguous or mismatched orders');
$bridge = new TestBridge();
$engine = new PricingEngine();
$product = ['module' => 'retired_fixture', 'name' => 'demo', 'slug' => 'demo', 'price_monthly_irr' => 100010,
    'cpu_model' => 'Plan CPU', 'ram_type' => 'DDR5'];
$product['id'] = $db->insert('vn_products', $product);
$product['server_id'] = $db->insert('vn_module_servers', ['name' => 'test', 'module' => $product['module'],
    'hostname' => '127.0.0.1', 'api_key' => 'fixture', 'max_accounts' => 1, 'cpu_model' => 'Node CPU', 'ram_type' => 'DDR4',
    'port_speed_mbps' => 100]);
check(!(new SalesCatalog($db))->isReady($product), 'removed module cannot be sold through another provider');
$db->insert('vn_discounts', ['code' => 'SAVE', 'value' => 7, 'usage_limit' => 1]);
foreach ([100000,100010,100100,1000000] as $base) {
    foreach (array_keys(PricingEngine::BILLING_CYCLES) as $cycle) {
        foreach ([null,'SAVE'] as $coupon) {
            $r = $engine->calculatePrice(['price_monthly_irr' => $base] + $product, [], $cycle, $coupon);
            if (!PricingEngine::payable($r['total_irr'], false) || $r['total_irr'] !==
                $r['subtotal_before_discount_irr'] - $r['cycle_discount_amount_irr'] - $r['coupon_discount_irr']) {
                throw new RuntimeException('discount arithmetic');
            }
        }
    }
}
check(true, '32 price, cycle and coupon combinations');
$smallDisk = (new OrderQuote($engine))->calculate([
    'pricing_type' => 'resource_template', 'default_disk_gb' => 1, 'min_disk_gb' => 10,
] + $product, []);
check($smallDisk['specs']['disk_gb'] === 1 && $smallDisk['breakdown']['disk']['quantity'] === 1,
    'A fixed plan with 1 GB of disk is quoted and billed for 1 GB');
check(rejected(fn() => (new OrderQuote($engine))->calculate(['price_monthly_irr' => 9900] + $product, []))
    && PricingEngine::payable(0, true) && !PricingEngine::payable(0, false), 'minimum and explicit free checkout');
$r = $engine->calculatePrice($product, [], 'quarterly', 'SAVE');
$place = fn() => (new OrderPlacement($db, $engine))->place(bin2hex(random_bytes(32)), 7, $product,
    ['hostname' => 'example.test'], $r, $r['total_irr'], false);
$delivery = new OrderDelivery($db, $bridge);
$id = $place();
$fixedSpecs = json_decode($db->fetchColumn('SELECT specs FROM vn_orders WHERE id = ?', [$id]), true, 512, JSON_THROW_ON_ERROR);
check($fixedSpecs['cpu_model'] === 'Node CPU' && $fixedSpecs['ram_type'] === 'DDR4' && $fixedSpecs['port_speed_mbps'] === 100,
    'Fixed order records hardware and port speed from its server');
check($delivery->beginIssuance($id) && $delivery->beginIssuance($id) && rejected($place), 'retry shares reservation');
$db->query("UPDATE vn_orders SET reservation_until = NOW() WHERE id = ?", [$id]);
$delivery->expireReservations();
check(!$delivery->attachInvoice($id, 'late') && !$delivery->beginIssuance($id), 'stale response cannot expose checkout');
$next = $place();
check($delivery->beginIssuance($next) && $delivery->attachInvoice($next, 'new') && !$delivery->attachInvoice($next, 'other'),
    'capacity, hostname and coupon released, single reference retained');
$directOrder = $db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$next]);
$purchase = $http->createPurchase(7, (int)$directOrder['total_amount_irr'], $directOrder['order_number']);
check((int)$directOrder['direct_checkout'] === 1 && $purchase['success']
    && $purchase['payment_url'] === 'https://sandbox.zarinpal.com/pg/StartPay/A123'
    && $http->createPurchase(7, (int)$directOrder['total_amount_irr'], $directOrder['order_number'])['invoice_num'] === $purchase['invoice_num'],
    'new orders use direct Core checkout with a stable retry key');
$directOrder['core_invoice_num'] = $purchase['invoice_num'];
$directDelivery = new OrderDelivery($db, $http);
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=pending');
check($directDelivery->gatewayStatus($directOrder) === 'pending', 'direct order can resume an unpaid invoice');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=paid');
check($directDelivery->gatewayPaid($directOrder)
    && !$directDelivery->gatewayPaid(['user_id' => 8] + $directOrder)
    && !$directDelivery->gatewayPaid(['order_number' => 'ORD-OTHER'] + $directOrder)
    && !$directDelivery->gatewayPaid(['total_amount_irr' => 12345] + $directOrder),
    'direct orders accept only the paid invoice for their account, order and amount');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=verify_wrong_order');
check($directDelivery->gatewayStatus($directOrder, verifyPending: true) === 'pending',
    'gateway recovery rejects a receipt for a different order');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=recover_expired');
check($directDelivery->gatewayStatus($directOrder) === 'expired'
    && $directDelivery->gatewayStatus($directOrder, verifyPending: true) === 'paid',
    'scheduled gateway verification recovers payment even after the checkout link expires');
file_get_contents('http://127.0.0.1:34928/wallet-topup-fixture?state=pending');
$db->update('vn_orders', ['direct_checkout' => 0], 'id = ?', [$id]);
$order = $db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$id]);
$bridge->responses['late'] = ['status'=>'paid','client_order_id'=>$order['order_number'],'amount_irr'=>$r['total_irr']];
check($delivery->confirmCallback($order, 'late') && $delivery->recordPayment($id) && !$delivery->recordPayment($id)
    && $db->fetchColumn('SELECT delivery_state FROM vn_orders WHERE id = ?', [$id]) === 'review', 'late payment held for review once');
$baseService = ['user_id'=>7, 'product_id'=>$product['id'], 'specs'=>'{"cpu":1}', 'hostname'=>'example.test',
    'next_due_date'=>date('Y-m-d'), 'is_recurring'=>1, 'status'=>'active'];
$walletDelivery = new OrderDelivery($db, $http);
$walletId = $db->insert('vn_orders', [
    'order_number'=>'ORD-WALLET-TEST','user_id'=>7,'product_id'=>$product['id'],'specs'=>'{}',
    'product_snapshot'=>'{}','subtotal_irr'=>100000,'total_amount_irr'=>100000,'payment_method'=>'wallet',
    'delivery_state'=>'issuing','reservation_until'=>$db->fetchColumn('SELECT NOW() + INTERVAL 10 MINUTE'),
]);
check(!$walletDelivery->recordPayment($walletId) && $walletDelivery->walletPayment($walletId) === 'paid'
    && $walletDelivery->walletPayment($walletId) !== 'paid'
    && (int)$db->fetchColumn("SELECT COUNT(*) FROM vn_invoices WHERE order_id = ? AND payment_method = 'wallet' AND status = 'paid'", [$walletId]) === 1,
    'Wallet checkout requires a verified receipt and records a single payment');
$walletExpiry = [
    'user_id' => 7, 'product_id' => $product['id'], 'specs' => '{}', 'product_snapshot' => '{"server_id":999999}',
    'subtotal_irr' => 100000, 'total_amount_irr' => 100000, 'payment_method' => 'wallet', 'delivery_state' => 'issuing',
    'reservation_until' => $db->fetchColumn('SELECT NOW() - INTERVAL 1 MINUTE'),
];
$expiredWalletId = $db->insert('vn_orders', ['order_number' => 'ORD-WALLET-EXPIRED'] + $walletExpiry);
$walletNode = ['id' => 999999, 'max_accounts' => 1];
check(\VnServer\Core\Capacity::remaining($db, $walletNode) === 0, 'Pending wallet order has reserved capacity');
$walletDelivery->expireReservations();
check(\VnServer\Core\Capacity::remaining($db, $walletNode) === 1
    && $walletDelivery->walletPayment($expiredWalletId) === 'expired'
    && !$db->fetchColumn('SELECT core_invoice_num FROM vn_orders WHERE id = ?', [$expiredWalletId])
    && !$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', ['vns.order.ORD-WALLET-EXPIRED']),
    'Expired wallet checkout releases capacity and never makes a new withdrawal');
$lateWalletId = $db->insert('vn_orders', ['order_number' => 'ORD-WALLET-LATE'] + $walletExpiry);
check($http->transfer('withdraw', 7, 100000, 'vns.order.ORD-WALLET-LATE')['success'], 'Core has a receipt from an earlier wallet withdrawal');
$walletDelivery->expireReservations();
check($walletDelivery->walletPayment($lateWalletId) === 'paid' && $walletDelivery->walletPayment($lateWalletId) !== 'paid'
    && $db->fetchColumn('SELECT delivery_state FROM vn_orders WHERE id = ?', [$lateWalletId]) === 'review',
    'A verified wallet receipt after expiry is recorded once and held for delivery review');
$db->delete('vn_invoices', 'order_id = ?', [$lateWalletId]);
$db->delete('vn_orders', 'id IN (?, ?)', [$expiredWalletId, $lateWalletId]);
$walletService = $db->insert('vn_services', ['module'=>'manual','auto_renew'=>1,'auto_renew_limit_irr'=>100000] + $baseService);
$walletInvoice = $db->insert('vn_invoices', ['type'=>'renewal','invoice_number'=>'INV-WALLET-TEST','amount_irr'=>100000,
    'description'=>'test','due_date'=>date('Y-m-d'),'user_id'=>7,'service_id'=>$walletService]);
$walletRenewal = new RenewalPayment($db, $http);
check($walletRenewal->payFromWallet($walletService, $walletInvoice, 1)
    && !$walletRenewal->payFromWallet($walletService, $walletInvoice, 1)
    && $db->fetchColumn("SELECT status FROM vn_invoices WHERE id = ?", [$walletInvoice]) === 'paid',
    'Automatic renewal persists intent and confirms the System receipt without user token');
$db->query('DELETE FROM vn_invoices WHERE id = ? OR order_id = ?', [$walletInvoice, $walletId]);
$db->delete('vn_services', 'id = ?', [$walletService]);
$db->delete('vn_orders', 'id = ?', [$walletId]);
$serviceId = $db->insert('vn_services', ['module'=>'manual'] + $baseService);
$service = fn($id) => $db->fetchOne('SELECT * FROM vn_services WHERE id = ?', [$id]);
$invoiceId = $db->insert('vn_invoices', ['type'=>'renewal','invoice_number'=>'INV-REN-TEST','amount_irr'=>100000,
    'description'=>'test','due_date'=>date('Y-m-d'),'user_id'=>7,'service_id'=>$serviceId,
    'payment_method'=>'gateway','core_invoice_num'=>'old']);
$invoice = fn() => $db->fetchOne('SELECT * FROM vn_invoices WHERE id = ?', [$invoiceId]);
$renew = new RenewalPayment($db, $bridge);
$fields = ['client_order_id'=>'INV-REN-TEST','amount_irr'=>100000];
$bridge->responses['old'] = ['status'=>'expired'] + $fields;
$bridge->verification = 'gateway_review';
check(!$renew->safeToClose($invoice()), 'ambiguous expiry blocks termination');
$bridge->verification = 'not_confirmed';
check($renew->status($invoice(), true) === 'expired_unpaid', 'verified expiry permits replacement');
$renew->remember($invoiceId, 'old', 'watch');
$db->update('vn_invoices',['core_invoice_num'=>'replacement'],'id = ?',[$invoiceId]);
$bridge->responses['old']['status'] = 'paid';
$bridge->responses['replacement'] = ['status'=>'paid'] + $fields;
$row = ['service_status'=>'suspended','suspend_reason'=>'manual'] + $invoice() + $baseService;
check(!RenewalPayment::eligible($row) && RenewalPayment::eligible(['suspend_reason'=>'billing_overdue'] + $row),
    'manual vs billing suspension');
$db->update('vn_services',['status'=>'suspended','suspend_reason'=>'manual'],'id = ?',[$serviceId]);
check($renew->recordGatewayPayment($invoice(),'old') && !$renew->apply($invoice())
    && $service($serviceId)['status'] === 'suspended', 'late settlement never unlocks manual suspension');
$db->update('vn_services',['status'=>'active','suspend_reason'=>null],'id = ?',[$serviceId]);
check($renew->apply($invoice()) && !$renew->apply($invoice()) && !$renew->recordGatewayPayment($invoice(),'replacement')
    && $db->fetchColumn("SELECT state FROM vn_renewal_attempts WHERE reference = 'replacement'") === 'review',
    'one renewal only, second payment flagged');
$installed = \VnServer\Core\ModuleRegistry::classes();
foreach (array_intersect(['pterodactyl', 'virtualizor'], array_keys($installed)) as $module) {
    file_get_contents('http://127.0.0.1:34928/reset');
    $node = $db->insert('vn_module_servers', ['module'=>$module,'name'=>'fixture','hostname'=>'127.0.0.1',
        'port'=>34928,'is_ssl'=>0,'api_key'=>'fixture','api_secret'=>'fixture']);
    $binding = ['module_server_id'=>$node,'module'=>$module,'module_data'=>'{"pterodactyl_server_id":42,"virtualizor_vps_id":42}'];
    $sid = $db->insert('vn_services', ['server_identifier'=>$module === 'virtualizor' ? '42' : 'demo'] + $binding + $baseService);
    $pending = $db->insert('vn_services', ['status'=>'pending','order_id'=>$id] + $binding + $baseService);
    $db->beginTransaction();
    check(rejected(fn() => $delivery->closeRefundedServices($id)), "$module refund refused while server exists");
    $db->rollBack();
    $settings = new AdminServiceSettings($db);
    $input = ['section'=>'resources','confirm_resize'=>'1','cpu'=>'2',
        'version'=>AdminServiceSettings::version($service($sid), 'resources')];
    $preview = $settings->preview($service($sid), $input);
    check(rejected(fn() => $settings->save($sid, 1, $input + ['quote_signature'=>'stale'])), "$module stale preview rejected");
    $settings->save($sid, 1, $input + ['quote_signature'=>$preview['signature']]);
    check(json_decode($service($sid)['specs'], true)['cpu'] === 2, "$module resize verified");
    foreach (['onSuspend'=>'suspended','onUnsuspend'=>'active','onTerminate'=>'terminated'] as $method=>$status) {
        $db->beginTransaction();
        $locked = $db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$sid]);
        $patch = ['status'=>$status];
        if ($method === 'onUnsuspend') $patch['next_due_date'] = date('Y-m-d', strtotime('+1 month'));
        ServiceOperation::lifecycle($db, $locked, $method, $patch);
        $db->commit();
        check($service($sid)['status'] === $status && !$service($sid)['pending_operation'], "$module $method");
    }
    $db->beginTransaction();
    $delivery->closeRefundedServices($id);
    $db->commit();
    check($service($pending)['status'] === 'terminated', "$module refund releases hostname");
    file_get_contents('http://127.0.0.1:34928/reset');
    $cancelTarget = $db->insert('vn_services', ['server_identifier' => $module === 'virtualizor' ? '42' : 'demo'] + $binding + $baseService);
    (new \VnServer\Core\ServiceCancellation($db, $bridge))->cancel($cancelTarget, 0, 1, ['mode'=>'cancel', 'confirmed'=>'1']);
    check($service($cancelTarget)['status'] === 'terminated' && $service($cancelTarget)['cancellation'],
        "$module admin cancellation confirmed by provider");
}
$db->beginTransaction();
check(rejected(fn() => ServiceOperation::run($db, $service($serviceId), 'resize', ['specs'=>'{"cpu":4}'], fn() => false)),
    'lost provider response');
check(rejected(fn() => ServiceOperation::guard($service($serviceId))), 'no blind retry');
$op = json_decode($service($serviceId)['pending_operation'], true);
$db->beginTransaction();
check(rejected(fn() => ServiceOperation::reconcile($db, $serviceId, $op['key'], true, 1)), 'manual reconciliation waits five minutes');
$db->rollBack();
$op['started'] -= 301;
$db->update('vn_services',['pending_operation'=>json_encode($op)],'id = ?',[$serviceId]);
$db->beginTransaction();
ServiceOperation::reconcile($db, $serviceId, $op['key'], true, 1);
$db->rollBack();
check((bool)$service($serviceId)['pending_operation'], 'intent survives local rollback');
$db->beginTransaction();
ServiceOperation::reconcile($db, $serviceId, $op['key'], true, 1);
$db->commit();
check(!$service($serviceId)['pending_operation'] && $service($serviceId)['specs'] === '{"cpu":4}', 'reconciled once');
require __DIR__ . '/cancellation.php';
require __DIR__ . '/operations.php';

$template = $db->insert('vn_pricing_templates', [
    'name' => 'Custom resource rates', 'slug' => 'custom-fixture-rates', 'rate_cpu_core_irr' => 100000, 'is_active' => 1,
]);
$catalog = new SalesCatalog($db);
$resources = ['is_custom' => '1', 'cpu' => 2, 'ram_gb' => 4, 'disk_gb' => 40, 'ips' => 1];
require dirname(__DIR__) . '/routes/orders.php';
$quotes = new OrderQuote($engine);

$previousManualKey = getenv('VNSERVER_CREDENTIAL_KEY');
putenv('VNSERVER_CREDENTIAL_KEY=' . base64_encode(random_bytes(32)));
$manualNode = $db->insert('vn_module_servers', [
    'name' => 'Manual fixture node', 'module' => 'manual', 'hostname' => 'Frankfurt', 'api_key' => '',
    'custom_disk_type' => 'ssd', 'max_accounts' => 1,
]);
$manualProductId = $db->insert('vn_products', [
    'name' => 'Manual VPS fixture', 'slug' => 'manual-vps-fixture', 'module' => 'manual',
    'server_id' => $manualNode, 'is_active' => 1, 'price_monthly_irr' => 100000,
]);
$manualProduct = $catalog->find($manualProductId);
check($catalog->isReady($manualProduct) && !$catalog->isReady(['server_id' => null] + $manualProduct),
    'Manual VPS is available only with an explicit available manual node and no API credentials');
check(str_contains($products, 'value="manual"'), 'Product form supports manual delivery');
$manualCheckout = renderPage('/order/checkout?product_id=' . $manualProductId, $router->dispatch(...));
check(str_contains($manualCheckout, 'name="checkout_key"') && !str_contains($manualCheckout, 'name="hostname"'),
    'Manual VPS reaches customer checkout without a hostname requirement');
$manualPrice = $quotes->calculate($manualProduct, []);
$manualOrder = (new OrderPlacement($db, $engine))->place(
    bin2hex(random_bytes(32)), 7, $manualProduct, ['server_name' => 'Manual fixture'] + $manualPrice['specs'],
    $manualPrice, $manualPrice['total_irr'], false
);
$manualDelivery = new \VnServer\Core\ManualDelivery($db);
$manualAccess = ['ip' => '192.0.2.45', 'name' => 'Manual fixture', 'access_user' => 'admin',
    'access_password' => 'fixture-only-password', 'confirmed' => '1'];
$manualShip = fn(array $access) => $manualDelivery->deliver($manualOrder, 1, $access);
check(rejected(fn() => $manualShip($manualAccess)), 'Manual delivery rejects unpaid orders');
check($delivery->recordPayment($manualOrder) && !$delivery->deliver($manualOrder)
    && $db->fetchColumn('SELECT delivery_state FROM vn_orders WHERE id = ?', [$manualOrder]) === 'manual_pending',
    'Paid manual VPS enters the manual queue and cannot start automatic provisioning');
$manualQueue = renderPage('/admin/services?tab=orders&q=' . $manualOrder, (new \VnServer\Controllers\Admin\ServiceController())->services(...));
check(str_contains($manualQueue, 'در انتظار تحویل دستی') && str_contains($manualQueue, 'Manual fixture node')
    && str_contains($manualQueue, 'name="access_password"'), 'Staff delivery queue shows the manual node and access form');
check(rejected(fn() => $manualShip(['access_password' => ''] + $manualAccess)), 'Manual VPS delivery requires a password');
$db->update('vn_module_servers', ['status' => 'disabled'], 'id = ?', [$manualNode]);
check(!(new SalesCatalog($db))->isReady($manualProduct), 'Disabling the manual node stops new orders');
$manualServiceId = $manualShip($manualAccess);
$manualService = $db->fetchOne('SELECT * FROM vn_services WHERE id = ?', [$manualServiceId]);
check($manualService['status'] === 'active' && (int)$manualService['module_server_id'] === $manualNode
    && $manualService['ip_address'] === $manualAccess['ip']
    && !str_contains($manualService['module_data'], $manualAccess['access_password'])
    && rejected(fn() => $manualShip($manualAccess)),
    'Manual delivery activates exactly once, retains the ordered node and encrypts the password');
$manualDetail = renderPage('/client/services/' . $manualServiceId,
    fn() => (new \VnServer\Controllers\Client\ServiceController())->serviceDetail(['id' => $manualServiceId]));
check(str_contains($manualDetail, $manualAccess['ip']) && str_contains($manualDetail, 'id="root-user-val"')
    && str_contains($manualDetail, $manualAccess['access_password']), 'Service owner sees the manual VPS access details');
putenv($previousManualKey === false ? 'VNSERVER_CREDENTIAL_KEY' : 'VNSERVER_CREDENTIAL_KEY=' . $previousManualKey);

if (isset($installed['pterodactyl'])) {
    $node = $db->insert('vn_module_servers', [
        'cpu_model' => 'Game CPU', 'ram_type' => 'DDR5 ECC', 'custom_disk_type' => 'nvme', 'anti_ddos' => 1,
        'name' => 'Custom fixture', 'module' => 'pterodactyl', 'hostname' => '127.0.0.1',
        'port' => 34928, 'is_ssl' => 0,
        'api_key' => 'fixture', 'max_accounts' => 4, 'status' => 'active',
    ]);
    $newerNode = $db->insert('vn_module_servers', [
        'name' => 'Other active server', 'module' => 'pterodactyl', 'hostname' => '127.0.0.1',
        'cpu_model' => 'Auto CPU', 'ram_type' => 'DDR4', 'custom_disk_type' => 'ssd', 'anti_ddos' => 0,
        'api_key' => 'fixture', 'max_accounts' => 4, 'status' => 'active',
    ]);
    $group = $db->insert('vn_product_groups', [
        'name' => 'Custom fixtures', 'slug' => 'custom-fixtures', 'module' => 'pterodactyl',
        'cpu_model' => 'Group CPU', 'ram_type' => 'DDR4 ECC',
        'server_id' => $node, 'allow_custom_specs' => 1, 'custom_pricing_template_id' => $template,
        'custom_settings' => '{"ratios":{"ram_cpu":{"min":2}},"module_overrides":{"backups":4}}',
    ]);
    $presetFields = [
        'group_id' => $group, 'module' => 'pterodactyl', 'server_id' => $node, 'is_active' => 1,
        'cpu_model' => 'Preset CPU', 'ram_type' => 'DDR5',
        'module_config' => '{"location_id":1,"egg_id":2,"nest_id":1,"backups":2,"allocations":3}',
    ];
    $preset = $db->insert('vn_products', ['name' => 'Custom preset', 'slug' => 'custom-fixture-preset', 'server_id' => null] + $presetFields);
    $other = $db->insert('vn_products', ['name' => 'Other plan', 'slug' => 'custom-fixture-other'] + $presetFields);
    check($catalog->find($preset)['cpu_model'] === 'Auto CPU' && $catalog->find($other)['cpu_model'] === 'Game CPU'
        && $catalog->find($preset)['anti_ddos'] === 0 && $catalog->find($other)['anti_ddos'] === 1
        && $engine->calculatePrice($preset)['specs']['disk_type'] === 'ssd',
        'Fixed products use their explicit or automatically resolved destination');
    $db->update('vn_product_groups', ['custom_preset_id' => $preset], 'id = ?', [$group]);
    $db->query('DELETE FROM vn_schema_migrations WHERE version = 20');
    check($migrations->run() === [20], 'Legacy preset migrates to independent group delivery');
    $selected = $catalog->customProduct($catalog->find($preset), $node);
    check($selected && $selected['server_id'] === $node && count($catalog->customProducts('custom-fixtures')) === 1
        && $catalog->customProduct($catalog->find($preset))['server_id'] === $node
        && (int)$selected['id'] !== $preset
        && $catalog->customProduct($catalog->find($preset), $newerNode) === null,
        'Unbound preset uses the group server instead of the newer server of the same module');
    $customPath = SalesCatalog::customUrl('custom-fixtures', $node);
    $otherGroup = $db->insert('vn_product_groups', [
        'name' => 'Another custom group', 'slug' => 'another-custom-group', 'module' => 'pterodactyl',
        'allow_custom_specs' => 1, 'custom_pricing_template_id' => $template,
    ]);
    $otherPreset = $db->insert('vn_products', [
        'name' => 'Another group preset', 'slug' => 'another-group-preset', 'group_id' => $otherGroup, 'server_id' => null,
    ] + $presetFields);
    check(!$catalog->customProducts($otherGroup), 'Unconfigured group is unavailable for custom sales');
    $landing = new \VnServer\Core\LandingOffers($db);
    check(rejected(fn() => $landing->validateAssignments(['/admin' => (string)$group]))
        && rejected(fn() => $landing->validateAssignments(['/minecraft' => '99999999'])),
        'Landing assignments reject unknown paths and groups');
    $db->insert('vn_settings', [
        'setting_key' => \VnServer\Core\LandingOffers::SETTING_KEY,
        'setting_value' => json_encode($landing->validateAssignments(['/minecraft' => (string)$group, '/vps' => (string)$group, '/' => (string)$group]), JSON_THROW_ON_ERROR),
    ]);
    $db->update('vn_products', [
        'price_monthly_irr' => 13500000, 'price_quarterly_irr' => 36000000,
        'features' => '["Landing feature <safe>"]',
    ], 'id = ?', [$preset]);
    $db->update('vn_products', ['is_free' => 1], 'id = ?', [$other]);
    $landingShell = renderPage('/minecraft', $router->dispatch(...));
    check(str_contains($landingShell, 'data-landing-offers="/api/landing/offers/minecraft"')
        && !str_contains($landingShell, 'custom-fixture-preset') && str_contains($landingShell, '/client/store'),
        'Landing shell loads independently and links to the shop while plans load');
    $landingPage = renderPage('/api/landing/offers/minecraft', $router->dispatch(...));
    check(str_contains($landingPage, '۱٬۳۵۰٬۰۰۰') && str_contains($landingPage, '۳٬۶۰۰٬۰۰۰')
        && str_contains($landingPage, 'Landing feature &lt;safe&gt;')
        && str_contains($landingPage, '/order/checkout?product=custom-fixture-preset')
        && str_contains($landingPage, 'ثبت سفارش رایگان') && str_contains($landingPage, 'Other plan')
        && str_contains($landingPage, 'ساخت سرور سفارشی <bdi>Custom fixtures')
        && str_contains($landingPage, '/client/store/custom/custom-fixtures')
        && !str_contains($landingPage, 'id="related-product-title"'),
        'Mapped landing renders live group prices, free product and custom order CTA');
    foreach (['/vps', '/'] as $path) {
        $page = renderPage($path, $router->dispatch(...));
        $offersPath = rtrim('/api/landing/offers' . $path, '/');
        $cards = renderPage($offersPath, $router->dispatch(...));
        check(str_contains($cards, '/order/checkout?product=custom-fixture-preset')
            && str_contains($page, 'data-landing-offers="' . $offersPath . '"') && substr_count($page, 'id="choices"') === 1,
            "Landing cards load separately from navigation at $path");
    }
    $db->update('vn_products', ['price_monthly_irr' => 17400000, 'price_quarterly_irr' => 0], 'id = ?', [$preset]);
    $db->update('vn_products', ['is_active' => 0], 'id = ?', [$other]);
    $landingPage = renderPage('/api/landing/offers/minecraft', $router->dispatch(...));
    check(str_contains($landingPage, '۱٬۷۴۰٬۰۰۰') && !str_contains($landingPage, 'Other plan'),
        'Landing immediately tracks price edits and product deactivation');
    $quarterlyLanding = $landingPage;
    $db->update('vn_settings', ['setting_value' => json_encode(['/minecraft' => $otherGroup])], 'setting_key = ?', [\VnServer\Core\LandingOffers::SETTING_KEY]);
    $landingPage = renderPage('/api/landing/offers/minecraft', $router->dispatch(...));
    check(str_contains($landingPage, 'Another group preset') && !str_contains($landingPage, 'custom-fixture-preset')
        && !str_contains($landingPage, 'id="landing-custom-title"'), 'Changing the group swaps the cards and removes the custom CTA');
    $db->query('DELETE FROM vn_settings WHERE setting_key = ?', [\VnServer\Core\LandingOffers::SETTING_KEY]);
    $db->update('vn_products', ['is_active' => 1, 'is_free' => 0], 'id = ?', [$other]);
    $db->insert('vn_discounts', ['code' => 'OLDGROUP', 'value' => 10, 'product_id' => $preset, 'custom_order_only' => 1]);
    check($engine->validateCoupon('OLDGROUP', 100000, 7, (int)$selected['id'], true)['valid'],
        'Existing coupon follows the group to its independent checkout identity');
    $db->update('vn_products', ['module_config' => '{}'], 'id = ?', [$preset]);
    check(json_decode($catalog->customProducts($group)[0]['custom_delivery_config'], true)['backups'] === 4,
        'Editing the old preset no longer changes group delivery');
    $groupPath = SalesCatalog::customUrl('custom-fixtures');
    $store = renderPage('/client/store?group=custom-fixtures', $router->dispatch(...));
    foreach ([$quarterlyLanding, $store] as $offerPage) {
        check(str_contains($offerPage, 'class="store-plan"') && str_contains($offerPage, '۴٬۹۵۹٬۰۰۰')
            && str_contains($offerPage, '۵٪ تخفیف') && str_contains($offerPage, 'تعداد پورت'),
            'Landing and store show matching quarterly totals, discounts and network specs');
    }
    check(substr_count($store, 'href="' . $groupPath . '"') === 1
        && str_contains($store, 'ساخت سرور سفارشی') && !str_contains($store, 'طراحی سرور دلخواه'),
        'Group card has a single custom order link and the generic menu entry is gone');
    $groupBuilder = renderPage($groupPath, $router->dispatch(...));
    check(str_contains($groupBuilder, 'name="product_id" value="' . $selected['id'] . '"')
        && str_contains($groupBuilder, 'href="/client/store?group=custom-fixtures"')
        && !str_contains($groupBuilder, 'name="product_id" value="' . $otherPreset . '"'),
        'Group order form uses its own preset and links back to its group');
    $noBuilder = renderPage(SalesCatalog::customUrl('unknown-group'), $router->dispatch(...));
    check(http_response_code() === 404 && !str_contains($noBuilder, 'data-resource-quote'), 'Unknown group cannot fall back to another group');
    http_response_code(200);
    $_SERVER['REQUEST_URI'] = '/client/store/custom';
    $_GET = [];
    ob_start();
    $router->dispatch();
    check(ob_get_clean() === '' && http_response_code() === 302, 'Legacy custom store URL redirects without rendering a builder');
    http_response_code(200);
    $builder = renderPage($customPath, $router->dispatch(...));
    check(str_contains($builder, 'data-summary-option="ports">۳</dd>') && !str_contains($builder, '<select name="ips"'),
        'Game order uses preset port allocations instead of the IP selector');
    check(str_contains($builder, 'name="custom_server_id" value="' . $node . '"') && str_contains($builder, 'Custom fixtures')
        && !str_contains($builder, 'name="hostname"') && str_contains($builder, 'data-quote-price') && str_contains($builder, 'data-resource-step')
        && !str_contains($builder, 'name="disk_type"')
        && str_contains($builder, 'method="post" action="/order/process"')
        && str_contains($builder, 'name="checkout_key"') && str_contains($builder, 'name="coupon_code"')
        && str_contains($builder, 'name="os_template"'),
        'Group and server builder includes the checkout fields and submits directly to order processing');
    $missingServer = renderPage(SalesCatalog::customUrl('custom-fixtures', $node + 1), $router->dispatch(...));
    check(http_response_code() === 404 && !str_contains($missingServer, 'name="custom_server_id"'), 'Unknown server route cannot fall back to another preset');
    http_response_code(200);
    $checkoutHtml = renderPage('/order/checkout?' . http_build_query([
        'product' => 'custom-fixture-preset', 'custom_server_id' => $node,
    ] + $resources), $router->dispatch(...));
    check(str_contains($checkoutHtml, 'name="checkout_key"') && str_contains($checkoutHtml, 'href="' . $customPath . '"'),
        'Custom form selection reaches checkout and can return to the same server');
    check(rejected(fn() => $quotes->calculate($selected, ['ram_gb' => 1] + $resources)), 'Custom quote rejects incompatible resource ratios');
    $customPrice = $quotes->calculate($selected, $resources);
    $selected['module_config'] = $selected['custom_delivery_config'];
    $customOrder = static fn() => (new OrderPlacement($db, $engine))->place(
        bin2hex(random_bytes(32)), 7, $selected, ['is_custom' => true] + $customPrice['specs'], $customPrice, $customPrice['total_irr'], false
    );
    $id = $customOrder();
    $snapshot = json_decode($db->fetchColumn('SELECT product_snapshot FROM vn_orders WHERE id = ?', [$id]), true, 512, JSON_THROW_ON_ERROR);
    check($snapshot['server_id'] === $node && json_decode($snapshot['module_config'], true)['backups'] === 4,
        'Custom order retains selected server and applied module configuration');
    $orderedSpecs = json_decode($db->fetchColumn('SELECT specs FROM vn_orders WHERE id = ?', [$id]), true, 512, JSON_THROW_ON_ERROR);
    check($orderedSpecs['cpu_model'] === 'Game CPU' && $orderedSpecs['ram_type'] === 'DDR5 ECC' && $orderedSpecs['anti_ddos'] === 1,
        'Custom order uses the selected server rather than group or preset labels');
    $db->update('vn_module_servers', ['cpu_model' => 'Changed CPU'], 'id = ?', [$node]);
    check(rejected($customOrder), 'A changed server model invalidates the previous hardware quote');
    $db->update('vn_module_servers', ['cpu_model' => 'Game CPU'], 'id = ?', [$node]);
    $db->update('vn_module_servers', ['custom_disk_type' => 'ssd'], 'id = ?', [$node]);
    $db->update('vn_module_servers', ['custom_disk_type' => 'nvme'], 'id = ?', [$newerNode]);
    $boundService = $db->insert('vn_services', [
        'module' => 'pterodactyl', 'module_server_id' => $node, 'product_id' => $preset,
        'hostname' => 'hardware.test', 'status' => 'suspended',
        'specs' => '{"cpu_model":"Old CPU","ram_type":"Old RAM","disk_type":"nvme"}',
    ] + $baseService);
    $detail = renderPage('/client/services/' . $boundService, $router->dispatch(...));
    check(str_contains($detail, 'Game CPU') && str_contains($detail, 'DDR5 ECC') && str_contains($detail, 'SSD')
        && !str_contains($detail, 'Old CPU') && !str_contains($detail, 'Auto CPU')
        && $engine->calculateRenewalPrice($boundService)['specs']['disk_type'] === 'ssd',
        'Service details and renewal use the bound server even when the product targets a different node');
    $ssdProduct = (new SalesCatalog($db))->customProduct($catalog->find($selected['id']), $node);
    check($quotes->calculate($ssdProduct, $resources)['specs']['disk_type'] === 'ssd'
        && rejected(fn() => $quotes->calculate($ssdProduct, ['disk_type' => 'nvme'] + $resources))
        && rejected($customOrder), 'Server disk setting controls new quotes and invalidates a conflicting checkout');
    $db->update('vn_product_groups', ['custom_disk_type' => 'nvme'], 'id = ?', [$group]);
    $groupDiskProduct = $catalog->customProduct($catalog->find($selected['id']), $node);
    check($quotes->calculate($groupDiskProduct, $resources)['specs']['disk_type'] === 'ssd'
        && rejected($customOrder), 'Legacy group disk cannot override the server disk');
    $db->update('vn_module_servers', ['custom_disk_type' => 'nvme'], 'id = ?', [$node]);
    $db->update('vn_product_groups', ['custom_delivery_config' => '{"backups":5,"location_id":1,"egg_id":2,"nest_id":1}'], 'id = ?', [$group]);
    check(rejected($customOrder), 'Custom order rejects group changes before reservation');
    $db->update('vn_module_servers', ['custom_disk_type' => 'ssd'], 'id = ?', [$node]);

    $gameGroup = $db->insert('vn_product_groups', [
        'name' => 'Minecraft', 'slug' => 'minecraft-intel', 'module' => 'pterodactyl',
        'custom_disk_type' => 'nvme', 'custom_config_ready' => 1,
        'custom_delivery_config' => '{"allocations":4,"location_id":6,"egg_id":7,"nest_id":3}',
        'server_id' => $node, 'allow_custom_specs' => 1, 'custom_pricing_template_id' => $template,
    ]);
    SalesCatalog::syncGroupProducts($pdo, $gameGroup);
    $gamePath = SalesCatalog::customUrl('minecraft-intel', $node);
    $gamePage = renderPage($gamePath, $router->dispatch(...));
    check(str_contains($gamePage, 'data-resource-quote') && !str_contains($gamePage, 'name="hostname"'),
        'Pterodactyl group without a preset renders the custom order form');
    $gameProduct = $catalog->customProducts($gameGroup)[0];
    check(str_contains($gamePage, 'Game CPU') && str_contains($gamePage, 'DDR5 ECC')
        && str_contains($gamePage, 'data-summary-disk>SSD</dd>') && str_contains($gamePage, 'data-summary-option="ports">۴</dd>')
        && str_contains($gamePage, 'readonly value="۴"') && !str_contains($gamePage, 'تعداد آی‌پی')
        && $quotes->calculate($gameProduct, $resources)['specs']['disk_type'] === 'ssd',
        'Standalone group shows the quoted SSD and configured port count');
    check(!$catalog->isReady($gameProduct) && !$catalog->customProduct($gameProduct, $newerNode),
        'Standalone game product stays custom-only and pinned to the group server');
    $gameCheckout = renderPage('/order/checkout?' . http_build_query([
        'product' => $gameProduct['slug'], 'custom_server_id' => $node,
    ] + $resources), $router->dispatch(...));
    check(str_contains($gameCheckout, 'name="checkout_key"') && str_contains($gameCheckout, $gamePath)
        && str_contains($gameCheckout, 'تعداد پورت') && str_contains($gameCheckout, '4 عدد') && str_contains($gameCheckout, '40 GB SSD'),
        'Standalone game order reaches checkout');
    $db->update('vn_product_groups', ['custom_delivery_config' => '{"allocations":2,"max_customer_ports":4,"location_id":6,"egg_id":7,"nest_id":3}'], 'id = ?', [$gameGroup]);
    $portPage = renderPage($gamePath, $router->dispatch(...));
    check(str_contains($portPage, '<select name="ports"') && !str_contains($portPage, '<option value="5"'),
        'Configurable game group offers only allowed port counts');
    $db->update('vn_product_groups', ['custom_delivery_config' => '{"network_type":"ip","location_id":6,"egg_id":7,"nest_id":3}'], 'id = ?', [$gameGroup]);
    $ipPage = renderPage($gamePath, $router->dispatch(...));
    $ipProduct = $catalog->customProducts($gameGroup)[0];
    check(str_contains($ipPage, 'تعداد آی‌پی') && !str_contains($ipPage, 'name="ports"')
        && $quotes->calculate($ipProduct, $resources)['specs']['network_type'] === 'ip'
        && rejected(fn() => $quotes->calculate($ipProduct, ['ips' => 2] + $resources)),
        'Dedicated game network offers one IP and rejects additional addresses');
    require __DIR__ . '/pterodactyl-delivery.php';
}

if (isset($installed['virtualizor'])) {
    $standaloneNode = $db->insert('vn_module_servers', [
        'name' => 'Standalone fixture', 'module' => 'virtualizor', 'hostname' => '127.0.0.1',
        'port' => 34928, 'is_ssl' => 0, 'api_key' => 'fixture', 'api_secret' => 'fixture', 'max_accounts' => 4, 'status' => 'active',
        'port_speed_mbps' => 10000,
    ]);
    $standaloneGroup = $db->insert('vn_product_groups', [
        'name' => 'Group with no plans', 'slug' => 'standalone-fixture', 'module' => 'virtualizor',
        'server_id' => $standaloneNode, 'allow_custom_specs' => 1, 'custom_pricing_template_id' => $template,
        'custom_settings' => '{"bounds":{"cpu":{"default":3}},"module_overrides":{"swap_mb":512,"storage_nvme":"fixture-storage","max_customer_ips":2,"speed_mbps":1000,"bandwidth_gb":2000}}',
    ]);
    $db->query('DELETE FROM vn_schema_migrations WHERE version = 20');
    check($migrations->run() === [20], 'Migration enables direct custom orders for existing groups with no plans');
    SalesCatalog::syncGroupProducts($pdo, $standaloneGroup);
    $priorCredential = getenv('VNSERVER_CREDENTIAL_KEY');
    putenv('VNSERVER_CREDENTIAL_KEY=' . base64_encode(random_bytes(32)));
    $savedForm = $_POST;
    $_POST = ['id' => $standaloneGroup, 'virt_type' => 'kvm', 'virt_ips' => '1', 'virt_max_customer_ips' => '2',
        'virt_storage' => 'fixture-storage', 'virt_bandwidth_gb' => '100'];
    $groupConfig = new ReflectionMethod(\VnServer\Controllers\Admin\ProductController::class, 'groupDeliveryConfig');
    $configured = $groupConfig->invoke(new \VnServer\Controllers\Admin\ProductController(), 'virtualizor', $standaloneNode);
    $_POST = $savedForm;
    check($configured['os_map']['virtualizor-os-900'] === 900 && $configured['storage'] === 'fixture-storage'
        && !isset($configured['cores'], $configured['plan_id'])
        && !str_contains($products, 'name="virt_speed_mbps"')
        && str_contains($products, 'group-virt_storage') && !str_contains($products, 'group-virt_cores'),
        'Shared Virtualizor admin form validates the OS and storage without a fixed resource plan');
    check($configured['bandwidth_gb'] === 2000 && str_contains($products, 'id="virt_bandwidth_gb"')
        && !str_contains($products, 'id="group-virt_bandwidth_gb"'),
        'Bandwidth is editable on fixed plans only and saving custom settings preserves the existing cap');
    $standaloneProducts = $catalog->customProducts($standaloneGroup);
    check(count($standaloneProducts) === 1 && !$catalog->isReady($standaloneProducts[0])
        && $standaloneProducts[0]['server_id'] === $standaloneNode, 'Direct custom identity is stable and cannot be sold as a fixed plan');
    $standalonePath = SalesCatalog::customUrl('standalone-fixture', $standaloneNode);
    $standalonePage = renderPage($standalonePath, $router->dispatch(...));
    check(str_contains($standalonePage, '<select name="ips"') && !str_contains($standalonePage, 'data-summary-option="ports"'),
        'Virtualizor keeps its IP selector');
    check(str_contains($standalonePage, 'data-resource-quote') && str_contains($standalonePage, 'name="hostname"')
        && str_contains($standalonePage, '10 Gbps') && !str_contains($standalonePage, 'پلن پایه'),
        'Existing group without products renders a standalone resource form');
    $standalone = $standaloneProducts[0];
    $standaloneCheckout = renderPage('/order/checkout?' . http_build_query([
        'product' => $standalone['slug'], 'custom_server_id' => $standaloneNode, 'os_template' => 'virtualizor-os-900',
    ] + $resources), $router->dispatch(...));
    check(str_contains($standaloneCheckout, 'name="checkout_key"') && str_contains($standaloneCheckout, 'Fixture Linux'),
        'Standalone checkout loads operating systems from its module server');
    $standaloneSession = end($_SESSION['order_checkouts']);
    $standalonePrice = $quotes->calculate($standalone, $resources);
    $standalone['module_config'] = $standaloneSession['standalone_config'];
    $standaloneOrder = (new OrderPlacement($db, $engine))->place(
        bin2hex(random_bytes(32)), 7, $standalone, ['is_custom' => true, 'os_template' => '900'] + $standalonePrice['specs'],
        $standalonePrice, $standalonePrice['total_irr'], false
    );
    $standaloneSnapshot = json_decode($db->fetchColumn('SELECT product_snapshot FROM vn_orders WHERE id = ?', [$standaloneOrder]), true, 512, JSON_THROW_ON_ERROR);
    check(json_decode($standaloneSnapshot['module_config'], true)['swap_mb'] === 512 && $standaloneSnapshot['port_speed_mbps'] === 10000,
        'Standalone order retains the group overrides and node port speed in its delivery snapshot');
    $virtualPrice = $quotes->calculate($standalone, ['ips' => 2] + $resources);
    check(rejected(fn() => $quotes->calculate($standalone, ['ips' => 3] + $resources)),
        'Virtualizor rejects IP counts above the module cap');
    $standalone['customer_email'] = 'fixture@example.test';
    $virtualOrder = (new OrderPlacement($db, $engine))->place(
        bin2hex(random_bytes(32)), 7, $standalone, [
            'is_custom' => true, 'os_template' => '900', 'server_name' => 'Fixture',
            'hostname' => 'custom-virtualizor.example.test',
        ] + $virtualPrice['specs'], $virtualPrice, $virtualPrice['total_irr'], false
    );
    $db->update('vn_module_servers', ['port_speed_mbps' => 100], 'id = ?', [$standaloneNode]);
    check($delivery->recordPayment($virtualOrder) && $delivery->deliver($virtualOrder),
        'Virtualizor delivers the ordered resources, IP count and port speed from the order snapshot');
    require __DIR__ . '/virtualizor-guest-password.php';
    $db->update('vn_module_servers', ['port_speed_mbps' => 10000], 'id = ?', [$standaloneNode]);
    putenv($priorCredential === false ? 'VNSERVER_CREDENTIAL_KEY' : 'VNSERVER_CREDENTIAL_KEY=' . $priorCredential);
    $standaloneId = (int)$standalone['id'];
    $discountPage = renderPage('/admin/discounts', $router->dispatch(...));
    check(str_contains($discountPage, "value=\"custom:$standaloneId\"")
        && !str_contains($discountPage, "value=\"$standaloneId\""), 'Standalone custom product appears as a custom coupon target');
    $customCouponId = $db->insert('vn_discounts', [
        'code' => 'CUSTOMFREE', 'value' => 100, 'product_id' => $standaloneId,
        'custom_order_only' => 1, 'usage_limit' => 1,
    ]);
    $freeCustomPrice = $quotes->calculate($standalone, ['coupon' => 'CUSTOMFREE'] + $resources, 7);
    check($freeCustomPrice['coupon_valid'] && $freeCustomPrice['is_free'] && $freeCustomPrice['total_irr'] === 0
        && !$engine->validateCoupon('CUSTOMFREE', 100000, 7, $standaloneId)['valid']
        && !$engine->validateCoupon('CUSTOMFREE', 100000, 7, (int)$product['id'], true)['valid'],
        '100 percent custom coupon applies only to the selected product and only to custom orders');
    $freeCustomOrder = (new OrderPlacement($db, $engine))->place(
        bin2hex(random_bytes(32)), 7, $standalone, ['is_custom' => true, 'os_template' => '900'] + $freeCustomPrice['specs'],
        $freeCustomPrice, 0, true
    );
    check((new OrderDelivery($db, $bridge))->recordPayment($freeCustomOrder)
        && $db->fetchColumn('SELECT payment_method FROM vn_orders WHERE id = ?', [$freeCustomOrder]) === 'free'
        && (int)$db->fetchColumn('SELECT times_used FROM vn_discounts WHERE id = ?', [$customCouponId]) === 1,
        'Free custom order is queued without a gateway invoice and uses one coupon redemption');
}
if (($argv[2] ?? '') === 'empty') {
    check(!$installed && \VnServer\Core\ModuleRegistry::defaultSlug() === 'none', 'no provider installed');
    check(str_contains($products, 'ماژول قابل مدیریت نصب نشده است'), 'product form explains missing modules');
}
if (($argv[2] ?? '') === 'replacement') {
    require __DIR__ . '/replacement.php';
}
require __DIR__ . '/service-resize.php';
$backup = new \VnServer\Core\DatabaseBackup($db->getPdo());
$backupFile = tmpfile();
$originalLimit = $db->fetchColumn('SELECT HEX(bucket) FROM vn_login_limits LIMIT 1');
$sessionVersion = (int)$db->fetchColumn("SELECT session_version FROM vn_admin_users WHERE username = 'fixture'");
$backup->export($backupFile);
$db->insert('vn_settings', ['setting_key' => 'after-backup', 'setting_value' => 'keep on rollback']);
$incomplete = tmpfile();
rewind($backupFile);
stream_copy_to_stream($backupFile, $incomplete, fstat($backupFile)['size'] - 1);
rewind($incomplete);
check(rejected(fn() => $backup->restore($incomplete))
    && $db->fetchColumn("SELECT setting_value FROM vn_settings WHERE setting_key = 'after-backup'") === 'keep on rollback',
    'incomplete database backup rolls back data replacement');
rewind($backupFile);
$backup->restore($backupFile);
check($originalLimit !== false && $db->fetchColumn('SELECT HEX(bucket) FROM vn_login_limits LIMIT 1') === $originalLimit
    && $db->fetchColumn("SELECT setting_value FROM vn_settings WHERE setting_key = 'after-backup'") === false
    && (int)$db->fetchColumn("SELECT session_version FROM vn_admin_users WHERE username = 'fixture'") > $sessionVersion,
    'database backup restores binary data, replaces later records and expires admin sessions');
fclose($incomplete);
fclose($backupFile);
$completed = true;
