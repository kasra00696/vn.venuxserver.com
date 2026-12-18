<?php

namespace VnServer\Core;

final class ProductRemoval
{
    public function __construct(private Database $db) {}

    public function remove(int $id): void
    {
        $this->db->beginTransaction();
        try {
            // Checkout locks this same row before creating an order.
            $product = $this->db->fetchOne('SELECT archived_at FROM vn_products WHERE id = ? AND custom_only = 0 FOR UPDATE', [$id]);
            if (!$product) {
                throw new \DomainException('محصول پیدا نشد.');
            }
            if ($product['archived_at'] === null) {
                if ($this->db->fetchOne("SELECT id FROM vn_services WHERE product_id = ? AND status <> 'terminated' LIMIT 1", [$id])) {
                    throw new \DomainException('این محصول هنوز سرویس خاتمه‌نیافته دارد. ابتدا وضعیت سرویس را در مدیریت سرویس‌ها تعیین کنید.');
                }
                if ($this->db->fetchOne("SELECT id FROM vn_orders WHERE product_id = ? AND status IN ('pending_payment', 'processing', 'failed') LIMIT 1", [$id])) {
                    throw new \DomainException('این محصول هنوز سفارش تعیین‌تکلیف‌نشده دارد. ابتدا وضعیت سفارش را در مدیریت سرویس‌ها تعیین کنید.');
                }

                // Keep the product ID and name for historical joins and release the public slug.
                $this->db->query("UPDATE vn_products SET archived_at = NOW(), is_active = 0, group_id = NULL,
                    pricing_template_id = NULL, slug = ? WHERE id = ?",
                    ['~archived~' . $id, $id]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
