<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PricingEngine;
use VnServer\Core\PageWindow;
use VnServer\Core\RenewalPayment;
use VnServer\Core\Router;
use VnServer\Core\ServiceCancellation;

final class ServiceController extends ClientController
{
    public function services(): void
    {
        $userId = $this->requireAuth();

        $window = new PageWindow($_GET['page'] ?? null);
        $services = $window->rows($this->db->fetchAll("
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode, " . ServiceCancellation::POLICY_COLUMN . "
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            " . ServiceCancellation::POLICY_JOINS . "
            WHERE s.user_id = ? AND s.status <> 'terminated'
            ORDER BY s.id DESC " . $window->limitSql(), [$userId]));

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
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode, p.disk_type, p.module_config, " . ServiceCancellation::POLICY_COLUMN . "
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            " . ServiceCancellation::POLICY_JOINS . "
            WHERE s.id = ? AND s.user_id = ? AND s.status <> 'terminated'
        ", [$serviceId, $userId]);

        if (!$service) {
            $_SESSION['flash_error'] = 'سرویس مورد نظر یافت نشد.';
            header('Location: /client/services');
            exit;
        }

        $specs = json_decode($service['specs'] ?? '{}', true) ?: [];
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
        if ($service['is_recurring']) {
            $invoice = $this->db->fetchOne("SELECT id, amount_irr, status, due_date FROM vn_invoices WHERE service_id = ? AND user_id = ?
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
                    if ($invoice && $invoice['status'] === 'unpaid' && PricingEngine::payable((int)$invoice['amount_irr'], false)
                        && RenewalPayment::eligible($invoice + ['service_status' => $service['status']] + $service)) {
                        $renewalInfo['pay_invoice_id'] = (int)$invoice['id'];
                        $renewalInfo['csrf'] = $_SESSION['renewal_csrf'] ??= bin2hex(random_bytes(32));
                    }
                }
            } catch (\Throwable $error) {
                error_log("Renewal estimate unavailable for service $serviceId");
            }
        }
        $canCancel = ServiceCancellation::customerAllowed($service);
        $refund = $canCancel && $service['cancel_policy'] === 'refund'
            ? (new ServiceCancellation($this->db, $this->coreBridge))->quote($service)['amount'] : 0;
        $page = \VnServer\Core\ServicePage::for($service['module'], $this->db);
        header('Cache-Control: no-store');
        extract($page->context($moduleInstance, $service, $userId), EXTR_SKIP);
        require_once dirname(__DIR__, 2) . '/views/client/service_detail.php';
    }

    public function cancelService(array $params): void
    {
        $user = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $id = (int)$params['id'];
        try {
            $_SESSION['flash_success'] = (new ServiceCancellation($this->db, $this->coreBridge))
                ->cancel($id, $user, 0, $_POST);
            header('Location: /client/services', true, 303);
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
            header('Location: /client/services/' . $id, true, 303);
        }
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
