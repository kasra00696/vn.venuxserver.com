<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\BillingDates;
use VnServer\Core\PricingEngine;
use VnServer\Core\PageWindow;
use VnServer\Core\PersianDate;
use VnServer\Core\RenewalPayment;
use VnServer\Core\Router;
use VnServer\Core\ServiceCancellation;

use VnServer\Core\{Csrf, ResizeQuote, ServiceResize};

final class ServiceController extends ClientController
{
    public function services(): void
    {
        $userId = $this->requireAuth();

        $window = new PageWindow($_GET['page'] ?? null);
        $services = $window->rows($this->db->fetchAll("
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.user_id = ? AND s.status <> 'terminated'
            ORDER BY s.id DESC " . $window->limitSql(), [$userId]));
        $cancelSuccess = $_SESSION['service_cancel_success'] ?? null;
        unset($_SESSION['service_cancel_success']);

        require_once dirname(__DIR__, 2) . '/views/client/services.php';
    }

    /**
     * مشاهده جزئیات یک سرور و ابزارهای کنترلی (کنسول VNC، ریبوت و ...)
     */

    public function serviceDetail(array $params): void
    {
        $userId = $this->requireAuth();
        $serviceId = (int)($params['id'] ?? 0);

        $service = $this->db->fetchOne("
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode, p.module_config,
                node.cpu_model, node.ram_type, node.custom_disk_type, node.anti_ddos,
                p.is_onetime AS product_is_onetime, " . ServiceCancellation::POLICY_COLUMN . "
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            LEFT JOIN vn_module_servers node ON node.id = s.module_server_id AND node.module = s.module
            " . ServiceCancellation::POLICY_JOINS . "
            WHERE s.id = ? AND s.user_id = ? AND s.status <> 'terminated'
        ", [$serviceId, $userId]);

        if (!$service) {
            $_SESSION['flash_error'] = 'سرویس مورد نظر یافت نشد.';
            header('Location: /client/services');
            exit;
        }

        $specs = json_decode($service['specs'] ?? '{}', true) ?: [];
        $specs = \VnServer\Core\ModuleRegistry::hardware($service) + $specs;
        if ($service['module'] !== 'manual' && !\VnServer\Core\ModuleRegistry::supportsResourceResize($service['module'])) {
            $displaySpecs = json_decode($service['display_specs'] ?? '', true);
            if (is_array($displaySpecs)) {
                foreach (['cpu', 'ram_gb', 'disk_gb'] as $key) {
                    if (isset($displaySpecs[$key]) && is_int($displaySpecs[$key]) && $displaySpecs[$key] > 0) {
                        $specs[$key] = $displaySpecs[$key];
                    }
                }
            }
        }
        $moduleData = \VnServer\Core\ServiceCredentials::reveal(json_decode($service['module_data'] ?? '{}', true) ?: []);

        // بارگذاری ماژول درایور جهت استخراج دکمه‌های کنترلی فرانت‌اند
        $moduleInstance = (new \VnServer\Core\ModuleRegistry($this->db))->forService($service);
        $clientActions = [];
        if ($moduleInstance && empty($service['pending_operation']) && $service['status'] === 'active') {
            $clientActions = $moduleInstance->getClientActions($service);
        }

        $renewalInfo = null;
        $renewalUnavailable = 'فاکتور تمدید در دسترس نیست';
        if ($service['is_recurring']) {
            $invoice = $this->db->fetchOne("SELECT id, amount_irr, status, due_date, payment_method FROM vn_invoices WHERE service_id = ? AND user_id = ?
                AND due_date = ? AND type = 'renewal' AND status IN ('unpaid','paid')
                ORDER BY (status = 'paid') DESC, id DESC LIMIT 1",
                [$serviceId, $userId, $service['next_due_date']]);
            try {
                $quote = $invoice ? null : (new PricingEngine())->renewalQuote($service);
                if ($invoice || PricingEngine::payable($quote['total_irr'], $quote['is_free'])) {
                    $renewalInfo = [
                        'amount' => $invoice['amount_irr'] ?? $quote['total_irr'],
                        'status' => $invoice ? ($invoice['status'] === 'paid' ? 'پرداخت‌شده، در انتظار اعمال تمدید' : 'فاکتور این دوره صادر شده است')
                            : ($service['renewal_override_irr'] !== null ? 'نرخ ثابت تمدید' : 'برآورد با نرخ امروز'),
                    ];
                    if ($invoice && RenewalPayment::walletPending($invoice)) {
                        $renewalUnavailable = 'پرداخت از کیف پول در حال بررسی است';
                    } elseif ($invoice && $invoice['status'] === 'unpaid' && PricingEngine::payable((int)$invoice['amount_irr'], false)
                        && RenewalPayment::eligible($invoice + ['service_status' => $service['status']] + $service)) {
                        $renewalInfo['pay_invoice_id'] = (int)$invoice['id'];
                        $renewalInfo['csrf'] = $_SESSION['renewal_csrf'] ??= bin2hex(random_bytes(32));
                    } elseif ($invoice && $invoice['status'] === 'paid') {
                        $renewalUnavailable = 'در انتظار اعمال تمدید';
                    } elseif (!$invoice && !$quote['is_free'] && $service['status'] === 'active'
                        && empty($service['pending_operation']) && ($service['module_server_id'] || !$service['product_is_onetime'])) {
                        $dueDate = $service['next_due_date'];
                        $due = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate ?? '');
                        if ($due && $due->format('Y-m-d') === $dueDate) {
                            $days = (int)(new \DateTimeImmutable('today'))->diff($due)->format('%r%a')
                                - BillingDates::renewalDays($this->db);
                            $renewalUnavailable = $days > 0
                                ? 'فاکتور ' . PersianDate::digits((string)$days) . ' روز دیگر در دسترس است'
                                : 'در انتظار صدور فاکتور تمدید';
                        }
                    }
                }
            } catch (\Throwable $error) {
                error_log("Renewal estimate unavailable for service $serviceId");
            }
        }
        $canCancel = ServiceCancellation::customerAllowed($service);
        $refund = $canCancel && $service['cancel_policy'] === 'refund'
            ? (new ServiceCancellation($this->db, $this->coreBridge))->quote($service)['amount'] : 0;
        $cancelError = $_SESSION['service_cancel_error'][$serviceId] ?? null;
        unset($_SESSION['service_cancel_error'][$serviceId]);
        $autoRenewMessage = $_SESSION['auto_renew_message'][$serviceId] ?? null;
        unset($_SESSION['auto_renew_message'][$serviceId]);
        $autoRenewEnabled = !empty($service['auto_renew']) && !empty($service['auto_renew_limit_irr']);
        $autoRenewOffer = (int)($renewalInfo['amount'] ?? 0);
        $canEnableAutoRenew = RenewalPayment::eligible(['service_status' => $service['status'],
            'due_date' => $service['next_due_date']] + $service)
            && !empty($service['next_due_date']) && PricingEngine::payable($autoRenewOffer, false);
        $resize = null;
        $resizeHistory = ServiceResize::history($this->db, $serviceId, $userId);
        try {
            $resize = (new ResizeQuote($this->db, $this->coreBridge))->context($serviceId, $userId);
        } catch (\DomainException) {
            // Previous requests remain visible after a group stops offering changes.
        }
        $hasResize = $resize || $resizeHistory;
        $resizeTab = $hasResize && ($_GET['tab'] ?? '') === 'resize';
        $customStorePage = $resizeTab;
        $resizeBusy = ServiceResize::busy($this->db, $serviceId);
        $canCancel = $canCancel && !$resizeBusy;
        $page = \VnServer\Core\ServicePage::for($service['module'], $this->db);
        header('Cache-Control: no-store');
        extract($page->context($moduleInstance, $service, $userId), EXTR_SKIP);
        require dirname(__DIR__, 2) . '/views/client/service_detail.php';
    }

    public function resizeQuote(array $params): void
    {
        $user = $this->requireAuth();
        Csrf::check();
        $id = (int)$params['id'];
        $input = json_decode(file_get_contents('php://input'), true);
        $pricing = new ResizeQuote($this->db, $this->coreBridge);
        try {
            $quote = $pricing->calculate($pricing->context($id, $user), is_array($input) ? $input : []);
            $key = ServiceResize::signature($id, $quote);
            $_SESSION['resize_quotes'][$id] = [$key, time() + 600];
            Router::json(['success' => true, 'checkout_key' => $key, 'specs' => $quote['new'],
                'changed' => $quote['old'] !== $quote['new'], 'amount' => $quote['amount'],
                'current' => $quote['current'], 'after' => $quote['after'], 'days' => $quote['days']]);
        } catch (\DomainException $error) {
            Router::json(['success' => false, 'message' => $error->getMessage()], 422);
        }
    }

    public function resizeService(array $params): void
    {
        $user = $this->requireAuth();
        Csrf::check();
        $id = (int)$params['id'];
        $target = "/client/services/$id?tab=resize";
        try {
            [$key, $expiry] = $_SESSION['resize_quotes'][$id] ?? ['', 0];
            unset($_SESSION['resize_quotes'][$id]);
            if (time() > $expiry || $key !== ($_POST['checkout_key'] ?? '') || ($_POST['confirmed'] ?? '') !== '1') {
                throw new \DomainException('قیمت را دوباره بررسی و تغییر را تأیید کنید.');
            }
            $url = (new ServiceResize($this->db, $this->coreBridge))->submit($id, $user, $_POST, $key, $_SESSION['venux_token'] ?? '');
            if ($url) $target = $url;
        } catch (\DomainException $error) {
            $_SESSION['resize_error'][$id] = $error->getMessage();
        }
        header('Location: ' . $target, true, 303);
    }

    public function cancelService(array $params): void
    {
        $user = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $id = (int)$params['id'];
        try {
            $_SESSION['service_cancel_success'] = (new ServiceCancellation($this->db, $this->coreBridge))
                ->cancel($id, $user, 0, $_POST);
            header('Location: /client/services', true, 303);
        } catch (\DomainException $error) {
            $_SESSION['service_cancel_error'][$id] = $error->getMessage();
            header('Location: /client/services/' . $id . '#service-renewal', true, 303);
        }
    }

    public function updateAutoRenew(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $id = (int)$params['id'];
        $requested = $_POST['enabled'] ?? null;
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne("SELECT s.*, p.name AS product_name
                FROM vn_services s JOIN vn_products p ON p.id = s.product_id
                WHERE s.id = ? AND s.user_id = ? AND s.status <> 'terminated' AND s.is_recurring = 1
                FOR UPDATE", [$id, $userId]);
            if (!$service || !in_array($requested, ['0', '1'], true)) {
                throw new \DomainException('تغییر تنظیم تمدید خودکار برای این سرویس ممکن نیست.');
            }
            $enabled = $requested === '1';
            $request = ['service_id' => $id, 'user_id' => $userId, 'user_token' => $_SESSION['venux_token'] ?? ''];
            if ($enabled) {
                if (empty($service['next_due_date']) || !RenewalPayment::eligible([
                    'service_status' => $service['status'], 'due_date' => $service['next_due_date'],
                ] + $service)) {
                    throw new \DomainException('تمدید خودکار در وضعیت فعلی سرویس قابل فعال‌سازی نیست.');
                }
                $invoice = $this->db->fetchOne("SELECT amount_irr FROM vn_invoices WHERE service_id = ? AND user_id = ?
                    AND due_date = ? AND type = 'renewal' AND status IN ('unpaid', 'paid')
                    ORDER BY (status = 'paid') DESC, id DESC LIMIT 1", [$id, $userId, $service['next_due_date']]);
                $amount = (int)($invoice['amount_irr'] ?? (new PricingEngine())->renewalQuote($service)['total_irr']);
                if (!PricingEngine::payable($amount, false) || (string)$amount !== ($_POST['max_amount_irr'] ?? null)) {
                    throw new \DomainException('مبلغ تمدید تغییر کرده است. مبلغ تازه را بررسی کنید.');
                }
                $request += ['due_date' => $service['next_due_date'], 'amount_irr' => $amount];
            }
            $result = $this->coreBridge->walletRenewal($enabled ? 'enable' : 'disable', $request);
            if (($result['success'] ?? false) !== true || ($result['enabled'] ?? null) !== $enabled) {
                $errorCode = $result['error_code'] ?? '';
                if ($errorCode === 'RENEWAL_SESSION_REQUIRED') {
                    throw new \DomainException('نشست شما در کیف پول معتبر نیست. دوباره وارد حساب شوید.');
                }
                if (in_array($errorCode, ['RENEWAL_UNSUPPORTED', 'RENEWAL_PERMISSION_REQUIRED'], true)) {
                    error_log("Core wallet renewal configuration error for service $id ($errorCode)");
                    throw new \DomainException('تغییر تنظیم تمدید خودکار فعلاً در دسترس نیست. با پشتیبانی تماس بگیرید.');
                }
                throw new \DomainException('تغییر تمدید خودکار توسط کیف پول تأیید نشد. دوباره تلاش کنید.');
            }
            $this->db->update('vn_services', ['auto_renew' => (int)$enabled,
                'auto_renew_limit_irr' => $enabled ? $amount : null], 'id = ?', [$id]);
            $this->db->commit();
            $message = $enabled ? 'تمدید خودکار فعال شد.' : 'تمدید خودکار غیرفعال شد.';
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            if (!$error instanceof \DomainException) error_log("Auto renewal preference update failed for service $id");
            $message = $error instanceof \DomainException ? $error->getMessage() : 'ذخیرهٔ تنظیم تمدید خودکار انجام نشد.';
        }
        $_SESSION['auto_renew_message'][$id] = $message;
        header('Location: /client/services/' . $id . '#service-renewal', true, 303);
    }

    public function performServiceAction(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $serviceId = (int)($params['id'] ?? 0);
        $action = $params['action'] ?? '';

        $service = $this->db->fetchOne("SELECT * FROM `vn_services` WHERE `id` = ? AND `user_id` = ?", [$serviceId, $userId]);
        if (!$service) {
            Router::json(['success' => false, 'message' => 'سرویس یافت نشد.'], 404);
        }

        if (!empty($service['pending_operation'])) {
            Router::json(['success' => false, 'message' => 'وضعیت سرویس در دست بررسی است.'], 409);
        }
        if ($action === 'rename') {
            $input = $_POST['server_name'] ?? null;
            $name = is_string($input) ? preg_replace('/^\s+|\s+$/u', '', $input) : null;
            if ($service['status'] === 'terminated') {
                $_SESSION['flash_error'] = 'نام سرویس خاتمه‌یافته قابل تغییر نیست.';
            } elseif ($name === null || !preg_match('/\A[^\p{Cc}]{1,150}\z/u', $name)) {
                $_SESSION['flash_error'] = 'نام سرویس باید بین ۱ تا ۱۵۰ کاراکتر باشد.';
            } else {
                $this->db->update('vn_services', ['server_name' => $name], "id = ? AND user_id = ? AND status <> 'terminated'", [$serviceId, $userId]);
                $_SESSION['flash_success'] = 'نام سرویس به‌روز شد.';
            }
            header('Location: /client/services/' . $serviceId, true, 303);
            exit;
        }

        if ($service['status'] !== 'active') {
            http_response_code(409);
            return;
        }

        $moduleInstance = (new \VnServer\Core\ModuleRegistry($this->db))->forService($service);
        if (!$moduleInstance) {
            Router::json(['success' => false, 'message' => 'ماژول این سرویس یافت نشد.'], 400);
        }

        \VnServer\Core\ServicePage::for($service['module'], $this->db)
            ->action($moduleInstance, $service, $userId, $action);

        $service['module_data'] = json_decode($service['module_data'] ?? '{}', true) ?: [];
        $result = $moduleInstance->executeClientAction($action, $service);

        if (!empty($result['success']) && !empty($result['redirect_url']) && !Router::isJsonRequest()) {
            header('Referrer-Policy: no-referrer');
            header('Cache-Control: no-store');
            header('Location: ' . $result['redirect_url'], true, 303);
            exit;
        }
        if (Router::isJsonRequest()) {
            Router::json($result);
        } else {
            if ($result['success']) {
                $_SESSION['flash_success'] = $result['message'];
            } else {
                $_SESSION['flash_error'] = $result['message'];
            }
            header('Location: /client/services/' . $serviceId);
            exit;
        }
    }

    /**
     * لیست تیکت‌های پشتیبانی
     */
}
