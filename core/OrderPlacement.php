<?php

namespace VnServer\Core;

final class OrderPlacement
{
    public function __construct(private Database $db, private PricingEngine $pricingEngine) {}

    public function place(
        string $key,
        int $userId,
        array $product,
        array $specs,
        array $calc,
        int $amount,
        bool $free
    ): int {
        $productId = (int)$product['id'];
        $hostname = $specs['hostname'] ?? '';
        $cycle = $calc['billing_cycle'];
        $osExtra = $amount - $calc['total_irr'];
        if (!PricingEngine::payable($amount, $free)) {
            throw new \DomainException('مبلغ این سفارش قابل پرداخت نیست.');
        }
        $this->db->beginTransaction();
        try {
            $lockedProduct = $this->db->fetchOne('SELECT * FROM vn_products WHERE id = ? AND is_active = 1 AND archived_at IS NULL FOR UPDATE', [$productId]);
            if (!$lockedProduct || $lockedProduct['module'] !== $product['module']) {
                throw new \DomainException('این محصول دیگر برای سفارش در دسترس نیست.');
            }
            if (!empty($lockedProduct['custom_only']) && empty($specs['is_custom'])) {
                throw new \DomainException('این محصول فقط برای سفارش سفارشی فعال است.');
            }
            $group = null;
            if (!empty($specs['is_custom'])) {
                $group = $this->db->fetchOne('SELECT * FROM vn_product_groups WHERE id = ? FOR UPDATE', [$lockedProduct['group_id']]);
                if (!$group || !$group['is_active'] || !$group['allow_custom_specs'] || $lockedProduct['is_free'] || $lockedProduct['is_onetime']
                    || (int)$group['id'] !== (int)$product['group_id']
                    || (!empty($lockedProduct['server_id']) && (int)$lockedProduct['server_id'] !== (int)$product['server_id'])
                    || $lockedProduct['module_config'] !== ($calc['custom_preset_source'] ?? null)
                    || $group['module'] !== $product['group_module'] || $group['custom_settings'] !== $product['custom_settings']
                    || (int)$group['server_id'] !== (int)$product['custom_group_server_id']
                    || (int)$group['custom_preset_id'] !== (int)$product['custom_preset_id']
                    || (int)$group['custom_pricing_template_id'] !== (int)$product['custom_template_id']) {
                    throw new \DomainException('تنظیمات سرویس اختصاصی تغییر کرده است. پیش‌فاکتور جدید بگیرید.');
                }
            }
            $this->db->query('INSERT INTO vn_users (id) VALUES (?) ON DUPLICATE KEY UPDATE id = VALUES(id)', [$userId]);
            $this->db->fetchOne('SELECT id FROM vn_users WHERE id = ? FOR UPDATE', [$userId]);
            // Reserve capacity, hostname and coupon under the same transaction.
            $lockedTarget = $this->db->fetchOne('SELECT * FROM vn_module_servers WHERE id = ? FOR UPDATE', [$product['server_id']]);
            if (!$lockedTarget || $lockedTarget['status'] !== 'active' || $lockedTarget['module'] !== $lockedProduct['module'] || !Capacity::remaining($this->db, $lockedTarget)) {
                throw new \DomainException('ظرفیت پنل برای سفارش جدید کافی نیست.');
            }
            if (!empty($specs['is_custom']) && ($specs['disk_type'] ?? null) !== CustomBuild::diskType([
                'group_disk_type' => $group['custom_disk_type'],
                'group_ram_type' => $group['ram_type'],
                'custom_disk_type' => $lockedTarget['custom_disk_type'],
                'disk_type' => $lockedProduct['disk_type'],
            ])) {
                throw new \DomainException('نوع دیسک سفارش تغییر کرده است. پیش‌فاکتور جدید بگیرید.');
            }
            if ($hostname !== '' && ($this->db->fetchOne(
                "SELECT id FROM vn_services WHERE hostname = ? AND status <> 'terminated' LIMIT 1", [$hostname]
            ) || $this->db->fetchOne(
                "SELECT id FROM vn_orders WHERE status IN ('pending_payment', 'processing') AND COALESCE(delivery_state, '') <> 'payment_expired' AND JSON_UNQUOTE(JSON_EXTRACT(specs, '$.hostname')) = ? LIMIT 1", [$hostname]
            ))) {
                throw new \DomainException('نام میزبان قبلاً رزرو شده است.');
            }

            $discount = $calc['coupon_code']
                ? $this->db->fetchOne('SELECT * FROM vn_discounts WHERE code = ? FOR UPDATE', [$calc['coupon_code']])
                : null;
            if ($calc['coupon_code']) {
                $checked = $this->pricingEngine->validateCoupon(
                    $calc['coupon_code'], $calc['subtotal_irr'], $userId, $productId, !empty($specs['is_custom'])
                );
                $reserved = $discount ? count($this->db->fetchAll(
                    "SELECT id FROM vn_orders WHERE discount_id = ? AND status = 'pending_payment' AND COALESCE(delivery_state, '') <> 'payment_expired' FOR UPDATE", [$discount['id']]
                )) : 0;
                if (!empty($discount['first_order_only']) && $this->db->fetchOne(
                    "SELECT id FROM vn_orders WHERE user_id = ? AND status IN ('pending_payment', 'processing', 'completed') AND COALESCE(delivery_state, '') <> 'payment_expired' LIMIT 1 FOR UPDATE",
                    [$userId]
                )) {
                    throw new \DomainException('قبلاً برای این حساب سفارشی ثبت شده است.');
                }
                if (!$discount || !$checked['valid'] || (int)($checked['discount_amount_irr'] ?? -1) !== $calc['coupon_discount_irr']
                    || ((int)$discount['usage_limit'] > 0 && $reserved + (int)$discount['times_used'] >= (int)$discount['usage_limit'])) {
                    throw new \DomainException('اعتبار یا ظرفیت کوپن تغییر کرده است.');
                }
            }
            // Delivery copies the order specs to the service, preserving the hardware labels sold at checkout.
            $hardware = $group ?? $lockedProduct;
            $specs['cpu_model'] = $hardware['cpu_model'];
            $specs['ram_type'] = $group && CustomBuild::diskFromMemoryLabel($hardware['ram_type']) ? null : $hardware['ram_type'];
            $id = $this->db->insert('vn_orders', [
                'order_number' => 'ORD-' . bin2hex(random_bytes(16)),
                'checkout_key' => $key,
                'user_id' => $userId,
                'product_id' => $productId,
                'product_snapshot' => json_encode($product, JSON_THROW_ON_ERROR),
                'billing_cycle' => $cycle,
                'specs' => json_encode($specs, JSON_THROW_ON_ERROR),
                'subtotal_irr' => $calc['subtotal_irr'] + $osExtra,
                'discount_id' => $discount['id'] ?? null,
                'discount_amount_irr' => $calc['coupon_discount_irr'],
                'total_amount_irr' => $amount,
                'payment_method' => $free ? 'free' : 'gateway',
            ]);
            if (!$free) {
                $this->db->query('UPDATE vn_orders SET reservation_until = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?', [$id]);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
