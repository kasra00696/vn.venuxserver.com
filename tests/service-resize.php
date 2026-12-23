<?php
use VnServer\Core\{ResizeQuote, ServiceResize, ServiceCancellation};
use VnServer\Controllers\Client\ServiceController;

if (!isset($db, $installed)) exit(2);
$resizeBridge = new class extends TestBridge {
    public array $credits = [];
    public int $reversed = 0;
    public function refundServiceInvoice(string $number, int $user, int $amount, bool $preview = false): bool
    {
        if ($user !== 7 || $amount !== $this->responses[$number]['amount_irr']) return false;
        $this->reversed++;
        return true;
    }
    public bool $online = false;
    public function resizeRefund(string $number, int $user, int $amount, string $key, bool $preview): bool
    {
        if ($preview) return true;
        $this->credits[$number . $key] = $amount;
        return $this->online;
    }
    public function createInvoice(int $amountIrr, string $description, string $callbackUrl, string $clientOrderId,
        int $userId, ?string $idempotencyKey = null, string $paymentKind = 'order',
        #[\SensitiveParameter] ?string $systemKey = null): array
    {
        $number = 'INV-' . bin2hex(random_bytes(16));
        $this->responses[$number] = ['status'=>'paid', 'client_order_id'=>$clientOrderId, 'amount_irr'=>$amountIrr];
        return ['success'=>true, 'invoice'=>['invoice_num'=>$number]];
    }
};
$pricing = new ResizeQuote($db, $resizeBridge);
$resizer = new ServiceResize($db, $resizeBridge);
$cancellation = new ServiceCancellation($db, $resizeBridge);
foreach (array_intersect(['virtualizor', 'pterodactyl'], array_keys($installed)) as $module) {
    file_get_contents('http://127.0.0.1:34928/reset');
    $node = $db->insert('vn_module_servers', ['module'=>$module, 'name'=>'resize', 'hostname'=>'127.0.0.1',
        'port'=>34928, 'is_ssl'=>0, 'api_key'=>'fixture', 'api_secret'=>'fixture', 'custom_disk_type'=>'nvme']);
    $group = $db->insert('vn_product_groups', ['name'=>'resize', 'slug'=>'resize-'.$module, 'module'=>$module,
        'allow_custom_specs'=>1, 'custom_config_ready'=>1, 'custom_pricing_template_id'=>$template,
        'custom_cancel_policy'=>'cancel', 'server_id'=>$node]);
    $productId = $db->insert('vn_products', ['module'=>$module, 'name'=>'resize', 'slug'=>'resize-'.$module,
        'group_id'=>$group, 'price_monthly_irr'=>100000, 'cancel_policy'=>'refund', 'max_cpu'=>1]);
    $due = date('Y-m-d', strtotime('+20 days'));
    $initial = ['cpu'=>1, 'ram_gb'=>1, 'disk_gb'=>20];
    $sid = $db->insert('vn_services', ['product_id'=>$productId, 'module'=>$module, 'module_server_id'=>$node,
        'server_identifier'=>$module === 'virtualizor' ? '42' : 'demo', 'specs'=>json_encode($initial),
        'module_data'=>'{"pterodactyl_server_id":42,"virtualizor_vps_id":42}', 'next_due_date'=>$due] + $baseService);
    $db->insert('vn_invoices', ['type'=>'new_service', 'invoice_number'=>'base-'.$sid, 'amount_irr'=>100000,
        'user_id'=>7, 'service_id'=>$sid, 'status'=>'paid', 'description'=>'test', 'due_date'=>date('Y-m-d'),
        'core_invoice_num'=>'purchase-'.$sid, 'period_start'=>date('Y-m-d', strtotime('-10 days')), 'period_end'=>$due]);
    check(rejected(fn() => $pricing->context($sid, 7)), "$module resize disabled by default");
    $db->update('vn_product_groups', ['allow_resize'=>1], 'id = ?', [$group]);
    check(rejected(fn() => $pricing->context($sid, 8)), "$module resize owner only");
    $settings = new \VnServer\Core\AdminServiceSettings($db);
    foreach (['1', '0'] as $block) {
        $settings->save($sid, 1, ['section'=>'resize_access', 'block_customer_resize'=>$block,
            'version'=>$settings::version($service($sid), 'resize_access')]);
        check(rejected(fn() => $pricing->context($sid, 7)) === ($block === '1'), "$module service exception $block");
    }
    $context = $pricing->context($sid, 7);
    $html = renderPage("/client/services/$sid?tab=resize", fn() => (new ServiceController())->serviceDetail(['id'=>$sid]));
    check(substr_count($html, 'data-resource-slider=') === 3 && !str_contains($html, 'name="ips"'), "$module shared sliders");
    $upgrade = ['cpu'=>3, 'ram_gb'=>4, 'disk_gb'=>40];
    $quote = $pricing->calculate($context, $upgrade);
    check(rejected(fn() => $resizer->submit($sid, 7, $upgrade, 'stale', 'token')), "$module reject stale resize");
    $resizer->submit($sid, 7, $upgrade, ServiceResize::signature($sid, $quote), 'token');
    $request = ServiceResize::history($db, $sid, 7)[0]['id'];
    check(ServiceResize::busy($db, $sid) && json_decode($service($sid)['specs'], true) === $initial, "$module wait for payment");
    $resizer->process($request);
    $resizer->process($request);
    $changed = $service($sid);
    check(!ServiceResize::busy($db, $sid) && $changed['next_due_date'] === $due
        && !array_diff_assoc($upgrade, json_decode($changed['specs'], true))
        && $engine->renewalQuote($changed)['total_irr'] === $quote['after'], "$module resize paid once and renewal updated");
    $lower = ['cpu'=>2, 'ram_gb'=>2, 'disk_gb'=>40];
    check(rejected(fn() => $pricing->calculate($pricing->context($sid, 7), $lower)), "$module group blocks decrease despite product refund");
    $db->update('vn_product_groups', ['custom_cancel_policy'=>'refund'], 'id = ?', [$group]);
    $context = $pricing->context($sid, 7);
    check(rejected(fn() => $pricing->calculate($context, $initial)), "$module cannot shrink disk");
    $db->query("UPDATE vn_service_resizes SET created_at = NOW() - INTERVAL 1 HOUR WHERE id = ?", [$request]);
    $before = $cancellation->quote($changed)['amount'];
    $quote = $pricing->calculate($context, $lower);
    $resizeBridge->online = false;
    $resizer->submit($sid, 7, $lower, ServiceResize::signature($sid, $quote), 'token');
    check($quote['amount'] < 0 && ServiceResize::busy($db, $sid), "$module credit retry pending");
    $resizeBridge->online = true;
    $request = ServiceResize::history($db, $sid, 7)[0]['id'];
    $resizer->process($request);
    $resizer->process($request);
    check(!ServiceResize::busy($db, $sid) && $cancellation->quote($service($sid))['amount'] === $before + $quote['amount'],
        "$module downgrade excluded from cancellation credit");
    $db->query("UPDATE vn_service_resizes SET created_at = NOW() - INTERVAL 1 HOUR WHERE id = ?", [$request]);
    $next = $pricing->calculate($pricing->context($sid, 7), $upgrade);
    $resizer->submit($sid, 7, $upgrade, ServiceResize::signature($sid, $next), 'token');
    $request = ServiceResize::history($db, $sid, 7)[0]['id'];
    $db->update('vn_product_groups', ['allow_resize'=>0], 'id = ?', [$group]);
    $previous = $resizeBridge->reversed;
    $resizer->process($request);
    $resizer->process($request);
    check($resizeBridge->reversed === $previous + 1 && ServiceResize::history($db, $sid, 7)[0]['status'] === 'refunded'
        && !array_diff_assoc($lower, json_decode($service($sid)['specs'], true)), "$module changed policy reverses payment once");
}
