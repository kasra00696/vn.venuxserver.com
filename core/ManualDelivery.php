<?php

namespace VnServer\Core;

final class ManualDelivery
{
    public function __construct(private Database $db) {}

    public function deliver(int $orderId, int $staffId, array $input): int
    {
        foreach (['ip', 'name', 'access_user', 'access_password'] as $field) {
            if (isset($input[$field]) && !is_string($input[$field])) {
                throw new \DomainException('مشخصات تحویل معتبر نیست.');
            }
        }
        $ip = trim($input['ip'] ?? '');
        $name = trim((string)($input['name'] ?? ''));
        $username = trim((string)($input['access_user'] ?? ''));
        $password = (string)($input['access_password'] ?? '');
        if (!$staffId || ($input['confirmed'] ?? null) !== '1' || !filter_var($ip, FILTER_VALIDATE_IP)
            || $name === '' || strlen($name) > 150
            || strlen($username) > 100 || strlen($password) > 255) {
            throw new \DomainException('نام سرویس، IP معتبر و تأیید بررسی پنل لازم است.');
        }
        if ($password !== '' && !ServiceCredentials::available()) {
            throw new \DomainException('برای ثبت رمز اولیه، کلید رمزگذاری سرویس باید تنظیم شده باشد.');
        }
        $access = ['root_user' => $username];
        if ($password !== '') {
            $access['root_password'] = $password;
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$orderId]);
            $invoice = $this->db->fetchOne(
                "SELECT * FROM vn_invoices WHERE order_id = ? AND type = 'new_service' FOR UPDATE", [$orderId]
            );
            $services = $this->db->fetchAll('SELECT * FROM vn_services WHERE order_id = ? ORDER BY id DESC FOR UPDATE', [$orderId]);
            if (!$order || !in_array($order['status'], ['processing', 'failed'], true)
                || !in_array($order['delivery_state'], [null, 'queued', 'review', 'manual_pending'], true)
                || !$invoice || $invoice['status'] !== 'paid' || (int)$invoice['user_id'] !== (int)$order['user_id']
                || (int)$invoice['amount_irr'] !== (int)$order['total_amount_irr']) {
                throw new \DomainException('تحویل دستی فقط برای سفارش پرداخت‌شده‌ای که ساخت آن در جریان نیست مجاز است.');
            }
            $pending = null;
            foreach ($services as $service) {
                if ($service['server_identifier'] || in_array($service['status'], ['active', 'suspended'], true)) {
                    throw new \DomainException('این سفارش سرویس ثبت‌شده دارد. وضعیت همان سرویس را در پنل بررسی کنید.');
                }
                if ($service['status'] === 'pending') {
                    $pending ??= (int)$service['id'];
                }
            }

            $product = json_decode($order['product_snapshot'] ?? '', true)
                ?: $this->db->fetchOne('SELECT is_onetime FROM vn_products WHERE id = ?', [$order['product_id']]);
            $targetId = null;
            if (($product['module'] ?? null) === 'manual') {
                if ($username === '' || $password === '') {
                    throw new \DomainException('نام کاربری و رمز اولیهٔ سرور را وارد کنید.');
                }
                $target = $this->db->fetchOne(
                    "SELECT id FROM vn_module_servers WHERE id = ? AND module = 'manual' FOR UPDATE",
                    [(int)($product['server_id'] ?? 0)]
                );
                if (!$target) {
                    throw new \DomainException('سرور دستی ثبت‌شده در سفارش در دسترس نیست.');
                }
                $targetId = (int)$target['id'];
            }
            $months = PricingEngine::BILLING_CYCLES[$order['billing_cycle']]['months'] ?? 1;
            $values = [
                'order_id' => $orderId, 'user_id' => $order['user_id'], 'product_id' => $order['product_id'],
                'module' => 'manual', 'module_server_id' => $targetId, 'server_name' => $name, 'hostname' => null,
                'status' => 'active', 'ip_address' => $ip, 'specs' => $order['specs'],
                'module_data' => json_encode(ServiceCredentials::seal($access), JSON_THROW_ON_ERROR),
                'billing_cycle' => $order['billing_cycle'], 'is_recurring' => empty($product['is_onetime']) ? 1 : 0,
                'current_monthly_rate_irr' => intdiv((int)$order['subtotal_irr'], $months),
                'billing_day' => (int)date('j'), 'next_due_date' => BillingDates::advance(date('Y-m-d'), $months), 'auto_renew' => 0,
            ];
            $serviceId = $pending ?? $this->db->insert('vn_services', $values);
            if ($pending) {
                $this->db->update('vn_services', $values, 'id = ?', [$serviceId]);
            }
            $this->db->update('vn_invoices', [
                'service_id' => $serviceId, 'period_start' => date('Y-m-d'), 'period_end' => $values['next_due_date'],
            ], 'id = ?', [$invoice['id']]);
            $this->db->update('vn_orders', [
                'status' => 'completed', 'delivery_state' => 'delivered', 'delivery_error' => null,
                'notes' => trim(($order['notes'] ?? '') . "\nStaff $staffId: manual delivery confirmed"),
            ], 'id = ?', [$orderId]);
            $this->db->commit();
            return $serviceId;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
