<?php
// Run only with PHP's local development server as a router for billing.php.
if (PHP_SAPI !== 'cli-server' || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1') exit;
header('Content-Type: application/json');
session_id('billingfixture' . $_SERVER['SERVER_PORT']);
session_start();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/wallet-topup-fixture') {
    $_SESSION['topup_fixture_state'] = $_GET['state'] ?? 'pending';
    echo '{}';
    exit;
}
if ($path === '/api/auth.php') {
    $action = $_GET['action'] ?? '';
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $raw = file_get_contents('php://input');
    $request = json_decode($raw, true);
    $token = str_repeat('c', 64);
    $legacy = str_repeat('b', 64);
    $wrongClient = str_repeat('d', 64);
    $outage = str_repeat('e', 64);
    $status = 400;
    $result = ['success' => false];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $auth === 'Service vnserver:' . str_repeat('a', 64)) {
        if ($action === 'login' && ($request['identifier'] ?? '') === 'fixture' && ($request['password'] ?? '') === 'fixture-password') {
            $hasFactor = ($request['otp'] ?? '') === '012345';
            if ($hasFactor) {
                // Each module-matrix run signs in again against the same fixture server.
                unset($_SESSION['identity_revoked']);
            }
            $status = $hasFactor ? 200 : 401;
            $result = $hasFactor ? ['success' => true, 'token_data' => ['token' => $token]]
                : ['success' => false, 'error_code' => 'OTP_REQUIRED'];
            $handoff = $request['browser_handoff'] ?? [];
            if ($hasFactor && ($handoff['redirect_uri'] ?? '') === 'https://portal.example.test/auth/callback'
                && ($handoff['browser_challenge'] ?? '') === str_repeat('a', 64)
                && preg_match('/^[a-f0-9]{64}$/D', $handoff['state'] ?? '')) {
                $result['browser_handoff'] = ['code' => str_repeat('d', 64), 'expires_in' => 90];
            }
        } elseif ($action === 'register' && ($request['username'] ?? '') === 'fixture-signup'
            && ($request['display_name'] ?? '') === 'fixture-signup' && ($request['phone'] ?? '') === '09123456789'
            && ($request['email'] ?? '') === 'fixture@example.test') {
            $status = 422;
            $result = ['success' => false, 'message' => 'Fixture accepted the registration payload.'];
        } elseif ($action === 'sms_request' && ($request['phone'] ?? '') === '09123456789') {
            $status = 200;
            $result = ['success' => true, 'request_id' => str_repeat('f', 48), 'expires_in' => 180, 'retry_after' => 60];
        } elseif ($action === 'sms_verify' && ($request['request_id'] ?? '') === str_repeat('f', 48)
            && ($request['code'] ?? '') === '001234') {
            $handoff = $request['browser_handoff'] ?? null;
            if ($handoff === null) {
                $status = 200;
                $result = ['success' => true, 'token_data' => ['token' => $token]];
            } elseif (($handoff['redirect_uri'] ?? '') === 'https://portal.example.test/auth/callback'
                && ($handoff['browser_challenge'] ?? '') === str_repeat('a', 64)
                && preg_match('/^[a-f0-9]{64}$/D', $handoff['state'] ?? '')) {
                $status = 200;
                $result = ['success' => true, 'token_data' => ['token' => $token],
                    'browser_handoff' => ['code' => str_repeat('d', 64), 'expires_in' => 90]];
            }
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'exchange_code' && $auth === ''
        && ($request['client_id'] ?? '') === 'vnserver' && ($request['code'] ?? '') === str_repeat('b', 64)
        && ($request['code_verifier'] ?? '') === str_repeat('a', 64)
        && ($request['redirect_uri'] ?? '') === 'https://portal.example.test/auth/callback') {
        $status = 200;
        $result = ['success' => true, 'token_data' => ['token' => $token]];
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $raw === '{}') {
        if ($auth === 'Bearer ' . str_repeat('f', 64)) {
            http_response_code(401);
            header('Content-Type: text/html');
            echo '<p>Upstream authentication error</p>';
            exit;
        }
        if ($auth === 'Bearer ' . $outage) {
            $status = 503;
        } elseif ($action === 'verify_token') {
            $status = 401;
            if ($auth === 'Bearer ' . $wrongClient || $auth === 'Bearer ' . $legacy
                || ($auth === 'Bearer ' . $token && empty($_SESSION['identity_revoked']))) {
                $status = 200;
                $clientId = match ($auth) {
                    'Bearer ' . $token => 'vnserver',
                    'Bearer ' . $legacy => null,
                    default => 'other',
                };
                $result = ['success' => true, 'client_id' => $clientId,
                    'user' => ['id' => 417, 'uuid' => 'e29284df-eee8-4ed1-b182-f19916aabfa5', 'username' => 'fixture']];
            }
        } elseif ($action === 'logout' && $auth === 'Bearer ' . $token) {
            $status = 200;
            $result = ['success' => true, 'scope' => 'global', 'revoked' => empty($_SESSION['identity_revoked'])];
            $_SESSION['identity_revoked'] = true;
        }
    }
    header('X-Request-ID: fixture-identity');
    http_response_code($status);
    echo json_encode($result);
    exit;
}
if ($path === '/forgot_password.php' && ($_GET['format'] ?? '') === 'json' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('X-Request-ID: fixture-recovery');
    $request = json_decode(file_get_contents('php://input'), true);
    $fields = match ($request['action'] ?? '') {
        'request_otp' => in_array([$request['identifier'] ?? '', $request['channel'] ?? ''], [
            ['09123456789', 'sms'], ['12345', 'auto'], ['fixture@example.test', 'email'],
        ], true) ? ['request_id' => 1234567890123, 'expires_in_seconds' => 300] : null,
        'verify_otp' => ($request['request_id'] ?? null) === 1234567890123 && ($request['code'] ?? '') === '001234'
            ? ['reset_token' => str_repeat('e', 64)] : null,
        'complete_reset' => ($request['reset_token'] ?? '') === str_repeat('e', 64)
            && ($request['new_password'] ?? '') === 'fixture-new-password' ? [] : null,
        default => null,
    };
    http_response_code($fields === null ? 400 : 200);
    echo json_encode($fields === null ? ['success' => false, 'message' => 'Unexpected recovery request']
        : ['success' => true] + $fields);
    exit;
}
if ($path === '/api/system.php') {
    $request = json_decode(file_get_contents('php://input'), true);
    $action = $request['action'];
    if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'System vns_' . str_repeat('a', 64)
        || ($request['client_id'] ?? null) !== 'vnserver'
        || isset($request['user_token']) || isset($request['token']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(403);
        exit;
    }
    $user = $request['user_id'] ?? 0;
    $resource = $_GET['resource'];
    if ($resource === 'payments') {
        $state = $_SESSION['topup_fixture_state'] ?? 'pending';
        if ($action === 'status') {
            $number = $request['invoice_num'] ?? '';
            $payment = $_SESSION['direct_fixture_payments'][$number] ?? null;
            if ($state === 'denied') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'System scope required']);
            } elseif (!$payment || $user !== $payment['user_id']) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Payment not found']);
            } else {
                $paid = in_array($state, ['paid', 'wrong_amount', 'wrong_type'], true);
                unset($payment['user_id']);
                $payment['status'] = $paid ? 'paid' : (in_array($state, ['expired', 'recover_expired'], true) ? 'expired' : 'pending');
                $payment['payment_ref_id'] = $paid ? '12345' : null;
                if ($state === 'wrong_amount') $payment['amount_irr']++;
                if ($state === 'wrong_type') $payment['type'] = 'purchase';
                echo json_encode(['success' => true] + $payment);
            }
            exit;
        }
        $key = $request['idempotency_key'] ?? '';
        $order = $request['order_id'] ?? null;
        $valid = match ($action) {
            'topup' => preg_match('/^WALLET-CORE-[a-f0-9]{32}$/D', $key) && $order === null,
            'purchase' => $order === $key && str_starts_with($key, 'ORD-'),
            default => false,
        };
        if (!$valid || $user !== 7 || ($request['return_url'] ?? '') !== 'https://portal.example.test/order/callback') {
            http_response_code(400);
            echo json_encode(['success' => false]);
            exit;
        }
        $number = 'INV-' . md5($key);
        $payment = ['type' => $action, 'order_id' => $order, 'user_id' => $user,
            'invoice_num' => $number, 'amount_irr' => $request['amount_irr']];
        $_SESSION['direct_fixture_payments'][$number] ??= $payment;
        unset($payment['user_id']);
        echo json_encode(['success' => true, 'payable' => true, 'status' => 'pending',
            'payment_url' => 'https://sandbox.zarinpal.com/pg/StartPay/A123'] + $payment);
        exit;
    }
    if ($resource === 'wallet') {
        $ref = $request['reference_id'] ?? '';
        if ($action === 'balance') {
            echo json_encode(['success'=>true,'user_id'=>$user,'balance_irr'=>1000000]);
        } elseif ($action === 'transactions') {
            echo json_encode(['success'=>true,'user_id'=>$user,'transactions'=>[]]);
        } elseif ($action === 'transaction_status') {
            if (!isset($_SESSION['receipts'][$ref])) http_response_code(404);
            echo json_encode($_SESSION['receipts'][$ref] ?? ['success'=>false,'error_code'=>'TRANSACTION_NOT_FOUND']);
        } elseif (in_array($action, ['withdraw','deposit'], true)) {
            if ($action === 'deposit' && !isset($request['amount_irr'])) {
                $allowed = ($_SESSION['topup_fixture_state'] ?? '') !== 'denied';
                http_response_code($allowed ? 400 : 403);
                echo json_encode(['success' => false, 'message' => $allowed ? 'Invalid amount_irr' : 'System scope required']);
                exit;
            }
            if (str_starts_with($ref, 'vns.topup.')) {
                if (!in_array($_SESSION['topup_fixture_state'] ?? '', ['paid', 'receipt_lost'], true) || isset($_SESSION['receipts'][$ref])
                    || $user !== 7 || $request['amount_irr'] !== 125000) {
                    http_response_code(409);
                    echo json_encode(['success' => false]);
                    exit;
                }
            }
            if ($request['amount_irr'] > 1000000) {
                http_response_code(409);
                echo json_encode(['success'=>false,'error_code'=>'INSUFFICIENT_BALANCE']);
                exit;
            }
            $id = $_SESSION['next_receipt_id'] = ($_SESSION['next_receipt_id'] ?? 0) + 1;
            $_SESSION['receipts'][$ref] = ['success'=>true,'transaction_id'=>$id,'status'=>'posted'] + $request;
            if ($ref === 'lost' || (str_starts_with($ref, 'vns.topup.') && $_SESSION['topup_fixture_state'] === 'receipt_lost')) {
                http_response_code(503);
            }
            echo json_encode(['success'=>true,'transaction_id'=>$id]);
        }
        exit;
    }
    if ($resource !== 'invoices') exit;
    if ($action === 'verify' && !isset($request['invoice_num'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'شماره فاکتور یا شناسه درگاه لازم است.']);
        exit;
    }
    if (($request['invoice_num'] ?? '') === 'expired') unset($_SESSION['receipts']);
    if ($action === 'list') {
        echo json_encode(['success'=>true,'user_id'=>$user,'invoices'=>[]]);
        exit;
    }
    if (in_array($request['client_order_id'] ?? '', ['missing-response','ambiguous'], true)) {
        if ($action === 'create' && $user === 7) {
            http_response_code(503);
        } elseif ($action === 'status' && $request['client_order_id'] === 'ambiguous') {
            http_response_code(409);
            echo json_encode(['success'=>false,'error_code'=>'AMBIGUOUS_CLIENT_ORDER_ID']);
        } elseif ($action === 'status') {
            echo json_encode(['success'=>true,'status'=>'pending','amount_irr'=>100000,
                'invoice_num'=>'INV-' . str_repeat('f', 32),'client_order_id'=>'missing-response']);
        }
        exit;
    }
    if ($action === 'create') {
        if (($request['payment_kind'] ?? '') === 'order'
            && ($request['amount_irr'] ?? null) === 125000 && $user === 7
            && preg_match('/^WALLET-FUND-[a-f0-9]{32}$/D', $request['client_order_id'] ?? '')
            && ($request['callback_url'] ?? '') === 'https://portal.example.test/order/callback'
            && ($request['idempotency_key'] ?? '') === $request['client_order_id']) {
            $number = 'INV-' . substr($request['client_order_id'], 12);
            $_SESSION['topup_fixture_invoices'][$number] = $request['client_order_id'];
            echo json_encode(['success' => true, 'invoice_num' => $number, 'amount_irr' => 125000]);
            exit;
        }
        if (($request['idempotency_key'] ?? '') !== hash('sha256', 'INV-REN-LOCAL:expired')) {
            http_response_code(400);
            exit;
        }
        echo json_encode(['success'=>true, 'invoice_num'=>'replacement', 'payment_url'=>'http://127.0.0.1:34928/pay']);
    } else {
        $ref = $request['invoice_num'] ?? $_GET['invoice_num'];
        if (isset($_SESSION['direct_fixture_payments'][$ref])) {
            $payment = $_SESSION['direct_fixture_payments'][$ref];
            $state = $_SESSION['topup_fixture_state'] ?? '';
            $paid = $action === 'verify' && in_array($state, ['recover_paid', 'recover_expired', 'verify_wrong_order'], true);
            if ($paid && $state !== 'verify_wrong_order') $_SESSION['topup_fixture_state'] = 'paid';
            echo json_encode(['success' => true, 'invoice_num' => $ref,
                'client_order_id' => $state === 'verify_wrong_order' ? 'ORD-OTHER' : $payment['order_id'],
                'amount_irr' => $payment['amount_irr'], 'status' => $paid ? 'paid' : ($state === 'expired' ? 'expired' : 'pending'),
                'payment_ref_id' => $paid ? '12345' : null, 'verification_status' => $paid ? 'settled' : 'not_confirmed']);
            exit;
        }
        if (isset($_SESSION['topup_fixture_invoices'][$ref])) {
            $state = $_SESSION['topup_fixture_state'] ?? 'pending';
            $paid = in_array($state, ['paid', 'deposit_unavailable', 'wrong_amount', 'receipt_lost'], true);
            echo json_encode(['success' => true, 'invoice_num' => $ref,
                'client_order_id' => $_SESSION['topup_fixture_invoices'][$ref],
                'status' => $paid ? 'paid' : 'pending', 'amount_irr' => $state === 'wrong_amount' ? 10000 : 125000,
                'payment_ref_id' => $paid ? '12345' : null,
                'verification_status' => $paid ? 'settled' : 'not_confirmed']);
            exit;
        }
        echo json_encode(['success'=>true, 'invoice_num'=>$ref, 'client_order_id'=>'INV-REN-LOCAL',
            'amount_irr'=>100000, 'status'=>$ref === 'expired' ? 'expired' : 'paid',
            'verification_status'=>$action === 'verify' ? 'not_confirmed' : null]);
    }
    exit;
}
if ($path === '/reset') {
    $_SESSION = ['cpu' => 1, 'suspended' => false, 'deleted' => false, 'next_receipt_id' => $_SESSION['next_receipt_id'] ?? 0];
    exit;
}
$action = $_GET['act'] ?? basename($path);
if ($path === '/api/application/nests/3/eggs/7') {
    echo json_encode(['attributes' => [
        'id' => 7, 'nest' => 3, 'startup' => 'java -jar {{JAR}}', 'docker_images' => ['Java' => 'fixture/java:21'],
        'relationships' => ['variables' => ['data' => [
            ['attributes' => ['env_variable' => 'JAR', 'rules' => 'required|string', 'default_value' => '']],
            ['attributes' => ['env_variable' => 'VERSION', 'rules' => 'string', 'default_value' => 'latest']],
        ]]],
    ]]);
    exit;
}
if ($path === '/api/application/locations/6') {
    echo json_encode(['attributes' => ['id' => 6]]);
    exit;
}
if (str_starts_with($path, '/api/application/users/external/')) {
    $owner = $_SESSION['owners'][basename($path)] ?? null;
    if (!$owner) http_response_code(404);
    echo json_encode(['attributes' => $owner]);
    exit;
}
if ($path === '/api/application/users') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(['data' => [['attributes' => ['id' => 99, 'email' => 'fixture@example.test', 'root_admin' => true]]]]);
        exit;
    }
    $request = json_decode(file_get_contents('php://input'), true);
    $key = $request['external_id'];
    $owner = ['id' => 17, 'external_id' => $key, 'username' => $request['username'],
        'email' => $request['email'], 'root_admin' => false];
    if ($request['email'] === 'race@example.test') {
        $_SESSION['owners'][$key] = $owner;
    }
    if (isset($_SESSION['owners'][$key]) || !str_ends_with($request['email'], '@venux.invalid')) {
        http_response_code(422);
        $meta = ['source_field' => 'email'];
        if ($request['email'] === 'unique@example.test') $meta['rule'] = 'unique';
        echo json_encode(['errors' => [['meta' => $meta]]]);
        exit;
    }
    $_SESSION['owners'][$key] = $owner;
    echo json_encode(['attributes' => $owner]);
    exit;
}
if ($path === '/api/application/nodes/deployable') {
    $_SESSION['gameTest'] = true;
    if (($_GET['location_ids'] ?? []) !== ['6'] || ($_GET['memory'] ?? '') !== '4096' || ($_GET['disk'] ?? '') !== '40960') {
        http_response_code(422);
        echo '{}';
        exit;
    }
    echo json_encode(['data' => [['attributes' => ['id' => 8]]]]);
    exit;
}
if ($path === '/api/application/nodes/8/allocations') {
    $page = (int)($_GET['page'] ?? 0);
    $rows = $page === 1 ? [
        [90, '192.0.2.9', 25565, true],
        [91, '192.0.2.9', 25566, false],
        [92, '192.0.2.9', 25567, false],
        [97, '192.0.2.1', 25564, false],
        [98, '192.0.2.1', 25565, false],
    ] : [[99, '192.0.2.1', 27015, false]];
    echo json_encode([
        'data' => array_map(static fn(array $row) => ['attributes' => array_combine(['id', 'ip', 'port', 'assigned'], $row)], $rows),
        'meta' => ['pagination' => ['total_pages' => 2]],
    ]);
    exit;
}
if ($path === '/api/application/servers' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!empty($_SESSION['game']) || $payload['user'] !== 17 || $payload['egg'] !== 7
        || $payload['name'] !== 'Game Minecraft' || $payload['docker_image'] !== 'fixture/java:21'
        || $payload['startup'] !== 'java -jar {{JAR}}' || !$payload['oom_disabled']
        || isset($payload['deploy']) || $payload['allocation'] !== ['default' => 98, 'additional' => [99]]
        || $payload['environment'] !== ['JAR' => 'paper.jar', 'VERSION' => 'latest']
        || $payload['limits']['cpu'] !== 200 || $payload['limits']['memory'] !== 4096 || $payload['limits']['disk'] !== 40960
        || $payload['limits']['swap'] !== 0 || $payload['limits']['io'] !== 500 || $payload['feature_limits']['allocations'] !== 2) {
        http_response_code(400);
        echo '{}';
        exit;
    }
    $_SESSION['game'] = ['id' => 701, 'identifier' => 'abcd0701', 'external_id' => $payload['external_id']];
    echo json_encode(['attributes' => $_SESSION['game']]);
    exit;
}
if (str_starts_with($path, '/api/application/servers/external/') && !empty($_SESSION['gameTest'])) {
    if (($_SESSION['game']['external_id'] ?? '') !== basename($path)) {
        http_response_code(404);
        echo '{}';
    } else {
        echo json_encode(['attributes' => $_SESSION['game']]);
    }
    exit;
}
if ($path === '/api/application/servers/701' && !empty($_SESSION['game'])) {
    $allocations = [['attributes' => ['id' => 98, 'ip' => '192.0.2.1', 'port' => 25565]]];
    if (!empty($_SESSION['gamePrimarySeen'])) {
        array_unshift($allocations, ['attributes' => ['id' => 99, 'ip' => '192.0.2.1', 'port' => 27015]]);
    }
    $_SESSION['gamePrimarySeen'] = true;
    echo json_encode(['attributes' => $_SESSION['game'] + [
        'status' => null, 'suspended' => false, 'allocation' => 98,
        'relationships' => ['allocations' => ['data' => $allocations]],
    ]]);
    exit;
}
if ($action === 'suspend' || $action === 'unsuspend') $_SESSION['suspended'] = $action === 'suspend';
if (isset($_GET['delete']) || $_SERVER['REQUEST_METHOD'] === 'DELETE') $_SESSION['deleted'] = true;
if ($path === '/index.php') {
    if ($action === 'ostemplates') {
        echo json_encode(['oslist' => ['kvm' => [900 => ['name' => 'Fixture Linux', 'osid' => 900]]]]);
        exit;
    }
    if ($action === 'addvs' && ($_POST['hostname'] ?? '') === 'custom-virtualizor.example.test') {
        if ((int)$_POST['cores'] !== 2 || (int)$_POST['ram'] !== 4096 || (int)$_POST['space'] !== 40
            || (int)$_POST['num_ips'] !== 2 || (int)$_POST['osid'] !== 900 || (int)$_POST['swap'] !== 512
            || (int)($_POST['speed'] ?? 0) !== 10000 || ($_POST['storage'] ?? '') !== 'fixture-storage' || isset($_POST['plid'])) {
            http_response_code(422);
            echo '{}';
            exit;
        }
        echo json_encode(['newvs' => ['vpsid' => 741, 'ip' => '192.0.2.2']]);
        exit;
    }
    if ($action === 'vs' && (int)($_GET['vs_status'] ?? 0) === 741) {
        echo json_encode(['status' => [741 => ['status' => 1]]]);
        exit;
    }
    if (isset($_POST['cores'])) $_SESSION['cpu'] = (int)$_POST['cores'];
    if (isset($_POST['ram'])) $_SESSION['ram'] = (int)$_POST['ram'];
    if (isset($_POST['space'])) $_SESSION['space'] = (int)$_POST['space'];
    $vps = ['vpsid' => 42, 'hostname' => 'example.test', 'uid' => 1, 'virt' => 'kvm',
        'suspended' => (int)$_SESSION['suspended'], 'cores' => $_SESSION['cpu'], 'ram' => $_SESSION['ram'] ?? 1024, 'space' => $_SESSION['space'] ?? 20, 'bandwidth' => 100];
    echo json_encode(['done' => true, 'vs' => $_SESSION['deleted'] ? [] : [$vps], 'vps' => $vps]);
} elseif ($_SESSION['deleted'] && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(404);
    echo '{}';
} else {
    if ($action === 'build') {
        $build = json_decode(file_get_contents('php://input'), true);
        $_SESSION['cpu'] = $build['cpu'] / 100;
        $_SESSION['ram'] = $build['memory'];
        $_SESSION['disk'] = $build['disk'];
    }
    echo json_encode(['attributes' => ['identifier' => 'demo', 'id' => 42, 'allocation' => 1,
        ...(str_contains($path, '/external/') ? ['external_id' => basename($path)] : []), 'suspended' => $_SESSION['suspended'],
        'limits' => ['cpu' => $_SESSION['cpu'] * 100, 'memory' => $_SESSION['ram'] ?? 1024, 'disk' => $_SESSION['disk'] ?? 20480, 'swap' => 0, 'io' => 500],
        'feature_limits' => ['backups' => 0, 'allocations' => 1, 'databases' => 0]]]);
}
