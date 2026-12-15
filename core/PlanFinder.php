<?php
namespace VnServer\Core;

final class PlanFinder
{
    /** Rank comparable offers separately for each category and billing basis. */
    public static function select(array $products, array $filters, PricingEngine $engine): array
    {
        $groups = [];
        foreach ($products as $plan) {
            if ($filters['category'] !== '' && $plan['category'] !== $filters['category']) continue;
            $price = $engine->calculatePrice($plan);
            if (!PricingEngine::payable($price['total_irr'], $price['is_free'])) continue;
            $specs = $price['specs'];
            if ($specs['cpu'] < $filters['cpu'] || $specs['ram_gb'] < $filters['ram']
                || $specs['disk_gb'] < $filters['disk']
                || ($filters['budget'] !== null && $price['total_toman'] > $filters['budget'])) continue;
            $key = $plan['category'] . ':' . $plan['module'] . ':' . (int)$plan['is_onetime'];
            $groups[$key][] = ['plan' => $plan, 'specs' => $specs, 'amount' => $price['total_toman']];
        }
        foreach ($groups as &$offers) {
            usort($offers, static fn($a, $b) => [$a['amount'], $a['plan']['id']] <=> [$b['amount'], $b['plan']['id']]);
        }
        return $groups;
    }

    public static function filters(array $query): array
    {
        $filters = ['category' => is_string($query['category'] ?? null) ? $query['category'] : ''];
        foreach (['cpu','ram','disk','budget'] as $name) {
            $value = filter_var($query[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $filters[$name] = $value === false ? ($name === 'budget' ? null : 0) : $value;
        }
        return $filters;
    }
}
