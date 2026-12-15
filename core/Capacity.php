<?php
namespace VnServer\Core;

final class Capacity
{
    // Always call inside the node lock when reserving. Catalog reads are advisory.
    public static function remaining(Database $db, array $node): int
    {
        $reserved = $db->fetchColumn("SELECT COUNT(*) FROM vn_orders WHERE status IN ('pending_payment','processing')
            AND COALESCE(delivery_state,'') <> 'payment_expired'
            AND JSON_UNQUOTE(JSON_EXTRACT(product_snapshot, '$.server_id')) = ?", [(string)$node['id']]);
        $used = $db->fetchColumn("SELECT COUNT(*) FROM vn_services WHERE module_server_id = ?
            AND status IN ('active','suspended')", [$node['id']]);
        return max(0, (int)$node['max_accounts'] - $used - $reserved);
    }
}
