<?php
// Run only with PHP's local development server as a router for billing.php.
if (PHP_SAPI !== 'cli-server' || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1') exit;
header('Content-Type: application/json');
session_id('billingfixture' . $_SERVER['SERVER_PORT']);
session_start();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/api/invoices.php') {
    $request = json_decode(file_get_contents('php://input'), true);
    $action = $_GET['action'];
    if ($action === 'create') {
        if (($request['idempotency_key'] ?? '') !== hash('sha256', 'INV-REN-LOCAL:expired')) {
            http_response_code(400);
            exit;
        }
        echo json_encode(['success'=>true, 'invoice_num'=>'replacement', 'payment_url'=>'http://127.0.0.1:34928/pay']);
    } else {
        $ref = $request['invoice_num'] ?? $_GET['invoice_num'];
        echo json_encode(['success'=>true, 'invoice_num'=>$ref, 'client_order_id'=>'INV-REN-LOCAL',
            'amount_irr'=>100000, 'status'=>$ref === 'expired' ? 'expired' : 'paid',
            'verification_status'=>$action === 'verify' ? 'not_confirmed' : null]);
    }
    exit;
}
if ($path === '/reset') {
    $_SESSION = ['cpu' => 1, 'suspended' => false, 'deleted' => false];
    exit;
}
$action = $_GET['act'] ?? basename($path);
if ($action === 'suspend' || $action === 'unsuspend') $_SESSION['suspended'] = $action === 'suspend';
if (isset($_GET['delete']) || $_SERVER['REQUEST_METHOD'] === 'DELETE') $_SESSION['deleted'] = true;
if ($path === '/index.php') {
    if ($action === 'ostemplates') {
        echo json_encode(['oslist' => ['kvm' => [900 => ['name' => 'Fixture Linux', 'osid' => 900]]]]);
        exit;
    }
    if (isset($_POST['cores'])) $_SESSION['cpu'] = (int)$_POST['cores'];
    $vps = ['vpsid' => 42, 'hostname' => 'example.test', 'uid' => 1, 'virt' => 'kvm',
        'suspended' => (int)$_SESSION['suspended'], 'cores' => $_SESSION['cpu'], 'ram' => 1024, 'space' => 20, 'bandwidth' => 100];
    echo json_encode(['done' => true, 'vs' => $_SESSION['deleted'] ? [] : [$vps], 'vps' => $vps]);
} elseif ($_SESSION['deleted'] && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(404);
    echo '{}';
} else {
    if ($action === 'build') $_SESSION['cpu'] = json_decode(file_get_contents('php://input'), true)['cpu'] / 100;
    echo json_encode(['attributes' => ['identifier' => 'demo', 'id' => 42, 'allocation' => 1,
        ...(str_contains($path, '/external/') ? ['external_id' => basename($path)] : []), 'suspended' => $_SESSION['suspended'],
        'limits' => ['cpu' => $_SESSION['cpu'] * 100, 'memory' => 1024, 'disk' => 20480, 'swap' => 0, 'io' => 500],
        'feature_limits' => ['backups' => 0, 'allocations' => 1, 'databases' => 0]]]);
}
