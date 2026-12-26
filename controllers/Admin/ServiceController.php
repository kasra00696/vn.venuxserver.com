<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\AdminServiceSettings;
use VnServer\Core\PersianDate;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\PageWindow;
use VnServer\Core\StaffAccess;

final class ServiceController extends AdminController
{
    public function deliverOrder(array $params): void
    {
        $this->requireAdminAuth();
        $id = (int)$params['id'];
        $delivery = new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge);
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'manual') {
                (new \VnServer\Core\ManualDelivery($this->db))->deliver($id, \VnServer\Core\StaffAccess::userId(), $_POST);
                $_SESSION['flash_success'] = 'سرویس دستی به حساب مشتری تحویل داده شد.';
            } elseif ($action === 'run') {
                $serviceId = $delivery->deliver($id);
                $state = $this->db->fetchOne('SELECT delivery_state, delivery_error FROM vn_orders WHERE id = ?', [$id]);
                if ($serviceId || ($state['delivery_state'] ?? null) === 'delivered') {
                    $_SESSION['flash_success'] = 'سرور آماده و تحویل شد.';
                } elseif (!empty($state['delivery_error'])) {
                    $_SESSION['flash_error'] = $state['delivery_error'];
                } else {
                    $_SESSION['flash_success'] = 'وضعیت سفارش را در فهرست تحویل بررسی کنید.';
                }
            } elseif ($action === 'check') {
                $order = $this->db->fetchOne("SELECT * FROM vn_orders WHERE id = ? AND payment_method = 'gateway'", [$id]);
                if (!$order || !$delivery->gatewayPaid($order)) {
                    throw new \DomainException('درگاه پرداخت این سفارش را تأیید نکرد.');
                }
                $delivery->recordPayment($id);
                $_SESSION['flash_success'] = 'پرداخت درگاه تأیید شد. وضعیت و گزینه‌های تحویل را ببینید.';
            } elseif ($action === 'verify') {
                \VnServer\Core\Csrf::check();
                if (!$delivery->finish($id, $reason)) {
                    throw new \DomainException($reason ?? 'پنل مقصد هنوز آماده‌بودن سرور را تأیید نکرده است.');
                }
                $_SESSION['flash_success'] = 'سرور آماده و تحویل شد.';
            } else {
                throw new \DomainException('عملیات تحویل معتبر نیست.');
            }
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        }
        $this->returnToOrderQueue($id);
    }

    public function services(): void
    {
        $this->requireAdminAuth();
        $customerId = filter_var($_GET['customer'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $customer = $customerId ? $this->db->fetchOne(
            'SELECT id, username, display_name FROM vn_users WHERE id = ?', [$customerId]
        ) : null;
        $tab = ($_GET['tab'] ?? (isset($_GET['orders_page']) ? 'orders' : 'services')) === 'orders' ? 'orders' : 'services';
        $page = new PageWindow($_GET['page'] ?? null);
        $orderPage = new PageWindow($_GET['orders_page'] ?? null);
        $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $statuses = [
            'active' => ['فعال', 'success'],
            'suspended' => ['معلق', 'warning'],
            'pending' => ['در انتظار راه‌اندازی', 'info'],
            'terminated' => ['حذف‌شده', 'neutral'],
        ];
        $modules = ['manual' => ModuleRegistry::label('manual')];
        foreach (array_keys(ModuleRegistry::classes()) as $slug) {
            $modules[$slug] = ModuleRegistry::label($slug);
        }
        foreach ($this->db->fetchAll('SELECT DISTINCT module FROM vn_services') as $row) {
            $modules[$row['module']] ??= $row['module'] . ' (نصب نیست)';
        }
        $status = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
        $module = is_string($_GET['module'] ?? null) && isset($modules[$_GET['module']]) ? $_GET['module'] : '';
        $services = [];
        if ($tab === 'services') {
            $conditions = [];
            $filters = [];
            foreach (['s.user_id' => $customerId, 's.status' => $status, 's.module' => $module] as $column => $value) {
                if ($value !== '' && $value !== 0) {
                    $conditions[] = "$column = ?";
                    $filters[] = $value;
                }
            }
            if ($query !== '') {
                $like = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $searchId = filter_var(ltrim($query, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
                $conditions[] = "(s.id = ? OR s.user_id = ? OR s.server_name LIKE ? ESCAPE '!'
                    OR s.hostname LIKE ? ESCAPE '!' OR s.ip_address LIKE ? ESCAPE '!'
                    OR u.username LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!'
                    OR u.email LIKE ? ESCAPE '!' OR EXISTS (SELECT 1 FROM vn_invoices i WHERE i.service_id = s.id
                    AND (i.invoice_number = ? OR i.core_invoice_num = ?)))";
                array_push($filters, $searchId, $searchId, $like, $like, $like, $like, $like, $like, $query, $query);
            }
            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $services = $page->rows($this->db->fetchAll(
                "SELECT s.id, s.user_id, s.server_name, s.hostname, s.ip_address, s.module, s.status, s.next_due_date,
                        s.is_recurring, p.name AS product_name, u.username, u.display_name
                 FROM vn_services s JOIN vn_products p ON s.product_id = p.id LEFT JOIN vn_users u ON u.id = s.user_id
                 $where ORDER BY s.id DESC " . $page->limitSql(), $filters
            ));
        }
        $openOrders = "WHERE (o.status IN ('processing', 'failed')
            OR (o.delivery_state = 'refunded' AND EXISTS (
                SELECT 1 FROM vn_services rs WHERE rs.order_id = o.id AND rs.status = 'pending'))
            OR (o.status = 'pending_payment' AND (o.core_invoice_num IS NOT NULL OR COALESCE(o.delivery_state, '') <> 'payment_expired')))";
        $orderFilters = $customerId ? [$customerId] : [];
        if ($orderFilters) {
            $openOrders .= ' AND o.user_id = ?';
        }
        $orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId) {
            $openOrders .= ' AND o.id = ?';
            $orderFilters[] = $orderId;
        } elseif (!empty($_GET['stalled'])) {
            $openOrders .= " AND o.status = 'processing' AND (o.delivery_state = 'review'
                OR COALESCE(o.delivery_since, o.created_at) <= NOW() - INTERVAL 15 MINUTE)";
        }
        if ($tab === 'orders' && $query !== '') {
            $like = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $searchId = filter_var(ltrim($query, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $openOrders .= " AND (o.id = ? OR o.user_id = ? OR o.order_number LIKE ? ESCAPE '!'
                OR o.core_invoice_num = ? OR EXISTS (SELECT 1 FROM vn_invoices inv
                    WHERE inv.order_id = o.id AND (inv.invoice_number = ? OR inv.core_invoice_num = ?)))";
            array_push($orderFilters, $searchId, $searchId, $like, $query, $query, $query);
        }
        $orderCount = (int)$this->db->fetchColumn('SELECT COUNT(*) FROM vn_orders o ' . $openOrders, $orderFilters);
        $deliveryOrders = $tab === 'orders' ? $orderPage->rows($this->db->fetchAll(
            "SELECT o.id, o.user_id, o.order_number, o.delivery_state, o.delivery_attempts, o.total_amount_irr,
                    o.delivery_error, o.payment_method, o.core_invoice_num, p.name AS product_name,
                    JSON_UNQUOTE(JSON_EXTRACT(o.product_snapshot, '$.module')) AS delivery_module,
                    JSON_UNQUOTE(JSON_EXTRACT(o.specs, '$.server_name')) AS requested_server_name,
                    node.name AS delivery_server_name,
                    JSON_UNQUOTE(JSON_EXTRACT(o.specs, '$.is_custom')) IN ('true', '1') AS custom_build,
                    (o.updated_at < NOW() - INTERVAL 15 MINUTE) AS stale, i.status AS payment_status, i.amount_irr AS payment_amount,
                    (SELECT MAX(s.id) FROM vn_services s WHERE s.order_id = o.id AND s.status <> 'terminated') AS service_id,
                    EXISTS (SELECT 1 FROM vn_services s WHERE s.order_id = o.id AND COALESCE(s.server_identifier, '') <> '') AS has_identifier,
                    EXISTS (SELECT 1 FROM vn_services s WHERE s.order_id = o.id
                        AND (s.server_identifier IS NOT NULL OR s.status IN ('active', 'suspended'))) AS has_server
             FROM vn_orders o JOIN vn_products p ON p.id = o.product_id
             LEFT JOIN vn_module_servers node ON node.module = 'manual'
                AND node.id = JSON_UNQUOTE(JSON_EXTRACT(o.product_snapshot, '$.server_id'))
                AND JSON_UNQUOTE(JSON_EXTRACT(o.product_snapshot, '$.module')) = 'manual'
             LEFT JOIN vn_invoices i ON i.order_id = o.id AND i.type = 'new_service'
             $openOrders ORDER BY o.id DESC " . $orderPage->limitSql(), $orderFilters
        )) : [];
        $adminSlug = $this->adminSlug;
        require dirname(__DIR__, 2) . '/views/admin/services.php';
    }

    public function serviceDetail(array $params): void
    {
        $this->requireAdminAuth();
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $service = $id ? $this->db->fetchOne(
            'SELECT s.*, p.name AS product_name, u.username, u.display_name,
                    t.cpu_model, t.ram_type, t.custom_disk_type, t.anti_ddos, t.name AS target_name, t.hostname AS target_host, t.port AS target_port, t.is_ssl AS target_ssl
             FROM vn_services s JOIN vn_products p ON p.id = s.product_id LEFT JOIN vn_users u ON u.id = s.user_id
             LEFT JOIN vn_module_servers t ON t.id = s.module_server_id AND t.module = s.module WHERE s.id = ?', [$id]
        ) : null;
        if (!$service) {
            $_SESSION['flash_error'] = 'سرویس یافت نشد.';
            header('Location: /' . $this->adminSlug . '/services', true, 303);
            return;
        }

        header('Cache-Control: no-store');
        $editable = in_array($service['status'], ['active', 'suspended'], true);
        $isManual = $service['module'] === 'manual';
        $moduleServers = ($editable || $service['status'] === 'pending') && !$isManual
            && !$service['module_server_id'] && $service['server_identifier']
            ? $this->db->fetchAll('SELECT id, name FROM vn_module_servers WHERE module = ? ORDER BY name', [$service['module']])
            : [];
        $logs = $this->db->fetchAll(
            'SELECT action, status, created_at FROM vn_service_logs WHERE service_id = ? ORDER BY id DESC LIMIT 10', [$id]
        );
        $driver = $service['status'] === 'active' && !$isManual && $service['server_identifier']
            ? (new ModuleRegistry($this->db))->forService($service) : null;
        $canResize = $driver?->canResizeResources($service) ?? false;
        $canEditDisplayResources = $editable && !$isManual && !ModuleRegistry::supportsResourceResize($service['module']);
        $moduleActions = $driver?->adminActions($service) ?? [];
        $adminSlug = $this->adminSlug;
        $refund = $service['status'] !== 'terminated'
            ? (new \VnServer\Core\ServiceCancellation($this->db, $this->coreBridge))->quote($service)['amount'] : 0;
        $resizeHistory = \VnServer\Core\ServiceResize::history($this->db, $id, (int)$service['user_id']);
        require dirname(__DIR__, 2) . '/views/admin/service_detail.php';
    }

    public function updateServiceSettings(array $params): void
    {
        $this->requireAdminAuth();
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        try {
            if (($_POST['section'] ?? '') === 'resources' && !isset($_POST['quote_signature'])) {
                $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ?', [$id]);
                if (!$service) throw new \DomainException('سرویس یافت نشد.');
                $preview = (new AdminServiceSettings($this->db))->preview($service, $_POST);
                $adminSlug = $this->adminSlug;
                require dirname(__DIR__, 2) . '/views/admin/resource_preview.php';
                return;
            }
            $input = $_POST;
            if (($input['section'] ?? '') === 'billing' && array_key_exists('next_due_date_persian', $input)) {
                $input['next_due_date'] = PersianDate::parse($input['next_due_date_persian']);
                if ($input['next_due_date'] === null) {
                    throw new \DomainException('تاریخ سررسید شمسی را به شکل ۱۴۰۵/۱۲/۲۹ وارد کنید.');
                }
            }
            $_SESSION['flash_success'] = (new AdminServiceSettings($this->db))->save($id, StaffAccess::userId(), $input);
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        }
        header('Location: /' . $this->adminSlug . '/services/' . $id, true, 303);
    }

    public function reviewOrder(array $params): void
    {
        $this->requireAdminAuth();
        \VnServer\Core\Csrf::check();
        $id = (int)$params['id'];
        $action = $_POST['resolution'] ?? '';
        if ($action === 'cancel-order') {
            try {
                $_SESSION['flash_success'] = (new \VnServer\Core\ServiceCancellation($this->db, $this->coreBridge))
                    ->cancelOrder($id, StaffAccess::userId(), $_POST);
            } catch (\DomainException $error) {
                $_SESSION['flash_error'] = $error->getMessage();
            }
            $this->returnToOrderQueue($id);
        }
        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne(
                "SELECT *, (updated_at < NOW() - INTERVAL 15 MINUTE) AS stale FROM vn_orders WHERE id = ? FOR UPDATE",
                [$id]
            );
            $invoice = $this->db->fetchOne("SELECT * FROM vn_invoices WHERE order_id = ? AND type = 'new_service' FOR UPDATE", [$id]);
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE order_id = ? FOR UPDATE', [$id]);
            if ($action === 'close-refunded' && ($order['status'] ?? '') === 'cancelled'
                && $order['delivery_state'] === 'refunded' && ($invoice['status'] ?? '') === 'refunded') {
                (new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge))->closeRefundedServices($id);
                $this->db->commit();
                $_SESSION['flash_success'] = 'وضعیت سرویس بازپرداخت‌شده بررسی و ثبت شد.';
                $this->returnToOrderQueue($id);
            }
            if (!$order || !$invoice || $invoice['status'] !== 'paid'
                || !($order['delivery_state'] === 'review' || ($order['delivery_state'] === 'creating' && $order['stale']))) {
                throw new \DomainException('وضعیت سفارش برای بررسی معتبر نیست.');
            }
            if ($action === 'recover' && !empty($service['server_identifier'])) {
                $patch = ['delivery_state' => 'verifying'];
            } elseif ($action === 'retry' && empty($service['server_identifier']) && $order['product_snapshot']) {
                if (($_POST['confirmed'] ?? '') !== '1') {
                    throw new \DomainException('ابتدا نبودن سرور در پنل مقصد را تأیید کنید.');
                }
                $patch = ['delivery_state' => 'queued'];
                $product = json_decode($order['product_snapshot'], true, 512, JSON_THROW_ON_ERROR);
                $handler = (new \VnServer\Core\ModuleRegistry($this->db))->admin($product['module'] ?? '');
                if (!$handler) throw new \DomainException('ماژول برای بررسی مجدد در دسترس نیست.');
                $handler->retry($product, $service, $order, $id, $patch);
            } elseif ($action === 'refund' && empty($service['server_identifier']) && (int)$invoice['amount_irr'] > 0) {
                if ($order['delivery_state'] !== 'review') {
                    throw new \DomainException('ابتدا منتظر پایان بررسی خودکار ساخت بمانید.');
                }
                if (($_POST['confirmed'] ?? '') !== '1') {
                    throw new \DomainException('ابتدا انجام بازپرداخت را تأیید کنید.');
                }
                (new \VnServer\Core\OrderDelivery($this->db, $this->coreBridge))->closeRefundedServices($id);
                $this->db->update('vn_invoices', ['status' => 'refunded'], 'id = ?', [$invoice['id']]);
                $patch = ['status' => 'cancelled', 'delivery_state' => 'refunded'];
            } else {
                throw new \DomainException('این تصمیم برای وضعیت فعلی سفارش مجاز نیست.');
            }
            $this->db->update('vn_orders', $patch + ['notes' => 'Staff ' . \VnServer\Core\StaffAccess::userId() . ': ' . $action], 'id = ?', [$id]);
            $this->db->commit();
            $_SESSION['flash_success'] = 'نتیجهٔ بررسی سفارش ثبت شد.';
        } catch (\Throwable $error) {
            $this->db->rollBack();
            if (!$error instanceof \DomainException) {
                throw $error;
            }
            $_SESSION['flash_error'] = $error->getMessage();
        }
        $this->returnToOrderQueue($id);
    }

    private function returnToOrderQueue(int $id): void
    {
        $customer = filter_var($_POST['return_customer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $page = (new PageWindow($_POST['return_page'] ?? null))->number;
        $query = http_build_query([
            'tab' => 'orders', 'customer' => $customer, 'orders_page' => $page > 1 ? $page : null,
            'q' => is_string($_POST['return_q'] ?? null) ? mb_substr($_POST['return_q'], 0, 100) : null,
            'stalled' => !empty($_POST['return_stalled']) ? 1 : null,
        ]);
        header('Location: /' . $this->adminSlug . '/services?' . $query . '#order-' . $id, true, 303);
        exit;
    }

    public function serviceAction(array $params): void
    {
        $this->requireAdminAuth();
        \VnServer\Core\Csrf::check();
        $serviceId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $action    = $params['action'] ?? '';
        if ($action === 'cancel') {
            try {
                $_SESSION['flash_success'] = (new \VnServer\Core\ServiceCancellation($this->db, $this->coreBridge))
                    ->cancel($serviceId, 0, StaffAccess::userId(), $_POST);
            } catch (\DomainException $error) {
                $_SESSION['flash_error'] = $error->getMessage();
            }
            $this->returnToService($serviceId);
        }
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$serviceId]);
            if (!$service) {
                throw new \DomainException('سرویس یافت نشد.');
            }
            $status = $service['status'] ?? '';
            if ($action === 'finish-removal' && $status === 'terminated' && ($_POST['removed'] ?? '') === '1') {
                $record = json_decode($service['cancellation'] ?? '', true);
                if (empty($record['manual'])) throw new \DomainException('درخواستی برای حذف دستی وجود ندارد.');
                $record['manual'] = false;
                $this->db->update('vn_services', ['cancellation' => json_encode($record, JSON_THROW_ON_ERROR)], 'id = ?', [$serviceId]);
                $this->logAdminServiceAction($service, 'finish-removal', 'confirmed');
                $this->db->commit();
                $_SESSION['flash_success'] = 'حذف دستی تأیید شد.';
                $this->returnToService($serviceId);
            }
            if ($action === 'payment-review') {
                $reference = $_POST['reference'] ?? null;
                if (!is_string($reference) || $reference === '' || ($_POST['confirmed'] ?? '') !== '1' || $this->db->query(
                    "UPDATE vn_renewal_attempts a JOIN vn_invoices i ON i.id = a.invoice_id
                     SET a.state = 'resolved' WHERE i.service_id = ? AND a.reference = ? AND a.state = 'review'
                     AND (i.status <> 'paid' OR BINARY i.core_invoice_num <> BINARY a.reference)",
                    [$serviceId, $reference]
                )->rowCount() !== 1) {
                    throw new \DomainException('ثبت رسیدگی ممکن نیست. وضعیت پرداخت را در پیشخوان بررسی کنید.');
                }
                $this->logAdminServiceAction($service, 'payment_review', $reference . ' / confirmed by staff');
                $this->db->commit();
                $_SESSION['flash_success'] = 'رسیدگی به پرداخت اضافی ثبت شد.';
                $this->returnToService($serviceId);
            }
            if ($action === 'reconcile') {
                $resolution = $_POST['resolution'] ?? '';
                if (!in_array($resolution, ['applied', 'unchanged'], true) || ($_POST['verified'] ?? '') !== '1') {
                    throw new \DomainException('وضعیت مقصد را تأیید کنید.');
                }
                \VnServer\Core\ServiceOperation::reconcile($this->db, $serviceId, (string)($_POST['key'] ?? ''),
                    $resolution === 'applied', StaffAccess::userId());
                $this->db->commit();
                $_SESSION['flash_success'] = 'نتیجهٔ تطبیق ثبت شد.';
                $this->returnToService($serviceId);
            }
            \VnServer\Core\ServiceOperation::guard($service);
            if ($action === 'bind') {
                $targetId = filter_var($_POST['module_server_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $target = $targetId ? $this->db->fetchOne('SELECT id FROM vn_module_servers WHERE id = ? AND module = ?', [$targetId, $service['module']]) : null;
                if (!$target || $service['module'] === 'manual' || $service['module_server_id'] || !$service['server_identifier']
                    || !in_array($status, ['active', 'suspended', 'pending'], true) || ($_POST['verified_binding'] ?? null) !== '1') {
                    throw new \DomainException('پنل و شناسهٔ سرویس را در مقصد بررسی و تأیید کنید.');
                }
                $this->db->update('vn_services', ['module_server_id' => $target['id']], 'id = ?', [$serviceId]);
                $this->logAdminServiceAction($service, $action, 'Panel #' . $target['id']);
                $this->db->commit();
                $_SESSION['flash_success'] = 'پنل مقصد ثبت شد.';
                $this->returnToService($serviceId);
            }
            if (!in_array($action, ['suspend', 'unsuspend', 'terminate'], true)) {
                if ($status !== 'active' || !$service['server_identifier'] || $service['module'] === 'manual') {
                    throw new \DomainException('فرمان ماژول برای این سرویس در دسترس نیست.');
                }
                $driver = (new ModuleRegistry($this->db))->forService($service);
                if (!$driver || !isset($driver->adminActions($service)[$action])) {
                    throw new \DomainException('ماژول این فرمان مدیریتی را ارائه نمی‌کند.');
                }
                $result = $driver->executeClientAction($action, $service);
                if (empty($result['success'])) {
                    throw new \DomainException($result['message'] ?? 'ارتباط با کنترل‌پنل در دسترس نیست.');
                }
                $this->logAdminServiceAction($service, 'admin_' . $action, 'Module command accepted');
                $this->db->commit();
                $_SESSION['flash_success'] = $result['message'] ?? 'فرمان به پنل مقصد ارسال شد.';
                $this->returnToService($serviceId);
            }
            $at = date('Y-m-d H:i:s');
            [$method, $patch] = match (true) {
                $action === 'suspend' && $status === 'active' =>
                    ['onSuspend', ['status' => 'suspended', 'suspended_at' => $at, 'suspend_reason' => 'manual', 'billing_notice_sent_at' => null]],
                $action === 'unsuspend' && $status === 'suspended' =>
                    ['onUnsuspend', ['status' => 'active', 'suspended_at' => null, 'suspend_reason' => null, 'billing_notice_sent_at' => null]],
                $action === 'terminate' && in_array($status, ['active', 'suspended'], true) =>
                    ['onTerminate', ['status' => 'terminated', 'terminated_at' => $at]],
                default => throw new \DomainException('تغییر وضعیت انتخاب‌شده برای این سرویس مجاز نیست.'),
            };
            if ($action === 'suspend' && $this->db->fetchOne(
                "SELECT id FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal'
                    AND ((status = 'unpaid' AND payment_method = 'wallet_pending')
                      OR (status = 'paid' AND payment_method = 'wallet')) LIMIT 1 FOR UPDATE",
                [$serviceId, $service['next_due_date']]
            )) {
                throw new \DomainException('تمدید از کیف پول در حال بررسی یا اعمال است. پس از تعیین وضعیت فاکتور دوباره تلاش کنید.');
            }
            if ($action === 'terminate') {
                if (($_POST['confirm_terminate'] ?? null) !== '1') {
                    throw new \DomainException('حذف دائمی سرویس را تأیید کنید.');
                }
                $renewals = $this->db->fetchAll(
                    "SELECT * FROM vn_invoices WHERE service_id = ?
                     AND type = 'renewal' AND (status = 'unpaid' OR (status = 'paid' AND due_date >= ?)) FOR UPDATE",
                    [$serviceId, $service['next_due_date']]
                );
                foreach ($renewals as $renewal) {
                    if ($renewal['status'] === 'paid') {
                        throw new \DomainException('تمدید پرداخت‌شده در انتظار اعمال است. پیش از حذف، آن را بررسی کنید.');
                    }
                    if (!(new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge))->safeToClose($renewal)) {
                        throw new \DomainException('وضعیت پرداخت تمدید هنوز قطعی نیست و سرویس حذف نشد.');
                    }
                }
            }
            if ($service['module'] === 'manual') {
                if (($_POST['external_confirmed'] ?? null) !== '1') {
                    throw new \DomainException('ابتدا تغییر را روی سرور دستی انجام دهید و سپس تأیید کنید.');
                }
                $this->db->update('vn_services', $patch, 'id = ?', [$serviceId]);
                if ($action === 'terminate') {
                    $this->db->update('vn_invoices', ['status' => 'cancelled'],
                        "service_id = ? AND type = 'renewal' AND status = 'unpaid'", [$serviceId]);
                }
                $this->logAdminServiceAction($service, $action, $patch['status']);
            } else {
                \VnServer\Core\ServiceOperation::lifecycle($this->db, $service, $method, $patch, StaffAccess::userId());
            }
            $this->db->commit();
            $_SESSION['flash_success'] = 'وضعیت سرویس به‌روز شد.';
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            if (!$error instanceof \DomainException) {
                throw $error;
            }
            $_SESSION['flash_error'] = $error->getMessage();
        }

        $this->returnToService($serviceId);
    }

    private function logAdminServiceAction(array $service, string $action, string $message): void
    {
        $this->db->insert('vn_service_logs', [
            'service_id' => $service['id'], 'module' => $service['module'], 'action' => $action,
            'status' => 'success', 'message' => 'Staff ' . StaffAccess::userId() . ': ' . $message,
        ]);
    }

    private function returnToService(int $serviceId): void
    {
        header('Location: /' . $this->adminSlug . '/services/' . $serviceId, true, 303);
        exit;
    }

    /**
     * مدیریت تیکت‌های پشتیبانی
     */
}
