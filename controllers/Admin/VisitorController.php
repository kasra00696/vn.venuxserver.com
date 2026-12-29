<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\VisitorAnalytics;

final class VisitorController extends AdminController
{
    public function index(): void
    {
        $this->requireAdminAuth();
        $periods = ['1' => 'امروز', '7' => '۷ روز', '30' => '۳۰ روز', '90' => '۹۰ روز'];
        $days = $_GET['days'] ?? '7';
        $days = is_string($days) && isset($periods[$days]) ? (int) $days : 7;
        $to = VisitorAnalytics::today();
        $from = $to->modify('-' . ($days - 1) . ' days');
        $report = null;
        try {
            $report = (new VisitorAnalytics($this->db->getPdo()))->report($from, $to);
        } catch (\Throwable $error) {
            error_log('Visitor analytics report failed (' . $error->getCode() . ')');
        }

        require dirname(__DIR__, 2) . '/views/admin/visitors.php';
    }
}
