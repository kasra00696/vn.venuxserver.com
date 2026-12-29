<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\VisitorAnalytics;
use VnServer\Core\PublicSite;

final class VisitorController extends AdminController
{
    public function index(): void
    {
        $this->requireAdminAuth();
        $periods = ['1' => 'امروز', '7' => '۷ روز', '30' => '۳۰ روز', '90' => '۹۰ روز'];
        $days = $_GET['days'] ?? '7';
        $days = is_string($days) && isset($periods[$days]) ? (int) $days : 7;
        $metric = $_GET['metric'] ?? 'views';
        $metric = in_array($metric, ['views', 'visitors', 'clicks', 'bots'], true) ? $metric : 'views';
        $pageLabels = ['/' => 'صفحه اصلی'];
        foreach (PublicSite::catalog() as $slug => $group) {
            $pageLabels['/' . $slug] = $group[0];
            foreach ($group[3] as $slug => $item) {
                $pageLabels['/' . $slug] = $item[0];
            }
        }
        $page = $_GET['page'] ?? null;
        $page = is_string($page) && isset($pageLabels[$page]) ? $page : null;
        $to = VisitorAnalytics::today();
        $from = $to->modify('-' . ($days - 1) . ' days');
        $report = null;
        try {
            $report = (new VisitorAnalytics($this->db->getPdo()))->report($from, $to, $page, $metric);
        } catch (\Throwable $error) {
            error_log('Visitor analytics report failed (' . $error->getCode() . ')');
        }

        require dirname(__DIR__, 2) . '/views/admin/visitors.php';
    }
}
