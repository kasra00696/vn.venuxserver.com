<?php

namespace VnServer\Controllers\Client;

final class NewsController extends ClientController
{
    public function news(): void
    {
        $userId = !empty($_SESSION['venux_user']['id']) ? (int)$_SESSION['venux_user']['id'] : null;
        $currentUser = $_SESSION['venux_user'] ?? [];

        $newsList = $this->db->fetchAll("
            SELECT * FROM `vn_news`
            WHERE `is_published` = 1
            ORDER BY `is_pinned` DESC, `id` DESC
        ");

        $pageTitle = 'اخبار و اطلاعیه‌های سامانه | پرتال مشتریان ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/news.php';
    }

    /**
     * مشاهده متن کامل یک خبر یا اطلاعیه
     */

    public function newsDetail(array $params): void
    {
        $userId = !empty($_SESSION['venux_user']['id']) ? (int)$_SESSION['venux_user']['id'] : null;
        $currentUser = $_SESSION['venux_user'] ?? [];
        $idOrSlug = (string)($params['id'] ?? '');

        $numericId = ctype_digit($idOrSlug) ? $idOrSlug : null;
        $article = $this->db->fetchOne("
            SELECT * FROM `vn_news`
            WHERE (`id` = ? OR `slug` = ?) AND `is_published` = 1
            ORDER BY (`id` = ?) DESC LIMIT 1
        ", [$numericId, $idOrSlug, $numericId]);

        if (!$article) {
            header('Location: /client/news');
            exit;
        }

        try {
            $this->db->query("UPDATE `vn_news` SET `views_count` = `views_count` + 1 WHERE id = ?", [$article['id']]);
        } catch (\Throwable $t) {}

        $recentNews = $this->db->fetchAll("
            SELECT * FROM `vn_news`
            WHERE `is_published` = 1 AND id != ?
            ORDER BY id DESC LIMIT 5
        ", [$article['id']]);

        $pageTitle = $article['title'] . ' | اخبار ونوکس سرور';
        require_once dirname(__DIR__, 2) . '/views/client/news_detail.php';
    }
}
