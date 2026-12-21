<?php
namespace VnServer\Core;

use DomainException;

final class ResizeQuote
{
    private PricingEngine $pricing;

    public function __construct(private Database $db, private VenuxCoreBridge $bridge)
    {
        $this->pricing = new PricingEngine();
    }

    public function context(int $id, int $user, bool $lock = false): array
    {
        $service = $this->db->fetchOne("SELECT s.*, cancellation_group.custom_settings,
            cancellation_group.custom_cancel_policy, cancellation_group.custom_pricing_template_id,
            node.custom_disk_type
            FROM vn_services s JOIN vn_products p ON p.id = s.product_id
            " . ServiceCancellation::POLICY_JOINS . "
            JOIN vn_module_servers node ON node.id = s.module_server_id AND node.module = s.module
            JOIN vn_pricing_templates t ON t.id = cancellation_group.custom_pricing_template_id
            WHERE s.id = ? AND s.user_id = ? AND s.status = 'active' AND s.is_recurring = 1
              AND s.block_customer_resize = 0 AND s.renewal_override_irr IS NULL AND p.is_free = 0 AND p.is_onetime = 0
              AND cancellation_group.is_active = 1 AND cancellation_group.allow_resize = 1
              AND cancellation_group.allow_custom_specs = 1 AND cancellation_group.custom_config_ready = 1
              AND cancellation_group.module = s.module AND node.status = 'active'
              AND t.is_active = 1 AND t.is_free = 0" . ($lock ? ' FOR UPDATE' : ''), [$id, $user]);
        if (!$service || !isset(PricingEngine::BILLING_CYCLES[$service['billing_cycle']])
            || !in_array($service['module'], ['virtualizor', 'pterodactyl'], true)
            || !(new ModuleRegistry($this->db))->forService($service)?->canResizeResources($service)) {
            throw new DomainException('تغییر منابع این سرویس در دسترس نیست.');
        }

        $specs = json_decode($service['specs'] ?? '', true) ?: [];
        $product = ['disk_type' => $service['custom_disk_type'] ?? 'nvme', 'custom_settings' => $service['custom_settings']];
        $fields = CustomBuild::limits($product, $this->pricing->getActiveRates(), $product['disk_type']);
        $refund = $service['custom_cancel_policy'] === 'refund';
        if (!$fields) throw new DomainException('محدودهٔ منابع گروه معتبر نیست.');
        foreach ($fields as $key => &$field) {
            $current = (int)($specs[$key] ?? 0);
            if ($current < 1) throw new DomainException('اطلاعات منابع فعلی کامل نیست.');
            $field['value'] = $current;
            if ($key === 'disk_gb' || !$refund) {
                $steps = max(0, (int)ceil(($current - $field['min']) / $field['step']));
                $field['min'] += $steps * $field['step'];
            }
            // A legacy plan may sit between steps. Keep its exact current value selectable.
            if ($current < $field['min'] || $current > $field['max'] || ($current - $field['min']) % $field['step']) {
                $field['allowed'] = $field['min'] <= $field['max'] ? range($field['min'], $field['max'], $field['step']) : [];
                $field['allowed'][] = $current;
                sort($field['allowed']);
                $field['min'] = min($field['allowed']);
                $field['max'] = max($field['allowed']);
                $field['step'] = 1;
            }
        }
        unset($field);
        return compact('service', 'fields', 'specs', 'refund', 'product');
    }

    public function calculate(array $context, array $input): array
    {
        ['service' => $service, 'fields' => $fields, 'specs' => $specs, 'product' => $product] = $context;
        ServiceOperation::guard($service);
        $today = date('Y-m-d');
        $end = $service['next_due_date'];
        if ($end <= date('Y-m-d', strtotime('+1 day'))) {
            throw new DomainException('برای تغییر منابع باید بیش از یک روز تا سررسید باقی مانده باشد.');
        }
        if ($this->db->fetchColumn("SELECT id FROM vn_invoices WHERE service_id = ? AND type = 'renewal'
            AND (status = 'unpaid' OR (status = 'paid' AND due_date >= ?)) LIMIT 1", [$service['id'], $end])) {
            throw new DomainException('ابتدا وضعیت فاکتور تمدید را مشخص کنید.');
        }

        $old = $new = [];
        foreach ($fields as $key => $field) {
            $old[$key] = $field['value'];
            $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
            if ($value === false || $value < $field['min'] || $value > $field['max']
                || ($value - $field['min']) % $field['step'] || (isset($field['allowed']) && !in_array($value, $field['allowed'], true))) {
                throw new DomainException('مقدار مجاز را انتخاب کنید. ' . $field['label']);
            }
            $new[$key] = $value;
        }
        $fixed = $input['adjust_resource'] ?? '';
        if (!is_string($fixed) || !isset($fields[$fixed])) $fixed = '';
        $ratios = CustomBuild::settings($product)['ratios'] ?? [];
        $proposal = CustomBuild::suggest($fields, $ratios, $new, $fixed);
        if (!$proposal || (!$fixed && $proposal !== $new)) {
            throw new DomainException('ترکیب منابع با محدودیت‌های گروه سازگار نیست.');
        }
        foreach ($fields as $key => $field) {
            if (isset($field['allowed']) && !in_array($proposal[$key], $field['allowed'], true)) {
                throw new DomainException('گام منابع با محدودیت‌های گروه سازگار نیست.');
            }
        }
        $new = $proposal;
        $template = (int)$service['custom_pricing_template_id'];
        $base = ['is_custom' => true, 'resized' => true, 'pricing_template_id' => $template, 'disk_type' => $product['disk_type']];
        $price = function (array $resources) use ($service, $specs, $base): int {
            $copy = $service;
            $copy['specs'] = json_encode($resources + $base + $specs, JSON_THROW_ON_ERROR);
            $result = $this->pricing->renewalQuote($copy);
            if (($result['breakdown']['template_id'] ?? null) !== $base['pricing_template_id']
                || !PricingEngine::payable($result['total_irr'], false)) {
                throw new DomainException('تعرفهٔ تغییر منابع در دسترس نیست.');
            }
            return $result['total_irr'];
        };
        $current = $this->pricing->renewalQuote($service)['total_irr'];
        $before = $price($old);
        $after = $price($new);
        $difference = $after - $before;
        $amount = 0;
        $parts = [];
        $days = 0;
        $months = PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'];
        $anchor = (int)($service['billing_day'] ?: substr($end, -2));
        // Include prepaid periods. Use the same calendar anchor as renewal.
        for ($until = $end; $until > $today; $until = $start) {
            $previous = (new \DateTimeImmutable($until))->modify('first day of this month')->modify("-$months months");
            $start = $previous->format('Y-m-') . sprintf('%02d', min($anchor, (int)$previous->format('t')));
            $days += (new \DateTimeImmutable(max($start, $today)))->diff(new \DateTimeImmutable($until))->days;
            $amount += ServiceCancellation::remaining(abs($difference), $start, $until,
                $difference > 0 ? date('Y-m-d', strtotime('-1 day')) : $today);
        }
        if ($difference < 0) {
            if (!$context['refund']) throw new DomainException('بازپرداخت برای این گروه فعال نیست.');
            $credit = (new ServiceCancellation($this->db, $this->bridge))->quote($service);
            // Discounted purchases only release the paid share of the removed capacity.
            $limit = $amount;
            $amount = 0;
            foreach ($credit['parts'] as $part) {
                if (!$limit) break;
                // DECIMAL avoids float rounding and overflow on annual invoices.
                $share = (int)$this->db->fetchColumn('SELECT (CAST(? AS DECIMAL(40,0)) * ? DIV ?) DIV 10',
                    [$part['amount'], abs($difference), $before]) * 10;
                if (!$share) continue;
                if (!$part['reference']) throw new DomainException('شناسهٔ پرداخت برای بازپرداخت موجود نیست.');
                $part['amount'] = min($share, $limit);
                $parts[] = $part;
                $limit -= $part['amount'];
                $amount -= $part['amount'];
            }
        }
        if ($amount > 0 && !PricingEngine::payable($amount, false)) {
            throw new DomainException('حداقل پرداخت درگاه ۱٬۰۰۰ تومان است. منابع بیشتری انتخاب کنید.');
        }
        $node = (int)$service['module_server_id'];
        $identifier = $service['server_identifier'];
        return compact('old', 'new', 'base', 'current', 'before', 'after', 'amount', 'parts', 'days', 'today', 'end', 'node', 'identifier');
    }
}
