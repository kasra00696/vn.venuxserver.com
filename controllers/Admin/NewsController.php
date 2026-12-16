<?php

namespace VnServer\Controllers\Admin;

final class NewsController extends AdminController
{
    public function news(): void
    {
        $account = $this->requireAdminAuth(true);
        $adminSlug = $this->adminSlug;
        $isSupport = $account['role'] === 'support';
        $newsScope = $isSupport ? 'WHERE author_admin_id = ?' : '';
        $newsList = $this->db->fetchAll("SELECT * FROM `vn_news` $newsScope ORDER BY `is_pinned` DESC, `id` DESC",
            $isSupport ? [$account['id']] : []);
        require_once dirname(__DIR__, 2) . '/views/admin/news.php';
    }

    public function saveNews(): void
    {
        $account = $this->requireAdminAuth(true);
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $isSupport = $account['role'] === 'support';
        $newsScope = $isSupport ? 'id = ? AND author_admin_id = ?' : 'id = ?';
        $newsParams = $isSupport ? [$id, $account['id']] : [$id];
        $title       = trim($_POST['title'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $title));
        $slug        = trim($slug, '-');
        if (empty($slug)) $slug = 'news-' . time();
        $category    = trim($_POST['category'] ?? 'general');
        $content     = trim($_POST['content'] ?? '');
        $excerpt     = trim($_POST['excerpt'] ?? '') ?: (mb_substr(strip_tags($content), 0, 160) . '...');
        $isPinned    = isset($_POST['is_pinned']) ? 1 : 0;
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        if ($title === '' || strlen($title) > 255 || ($isPublished && $content === '')
            || !preg_match('/^[a-z0-9_-]{1,150}$/iD', $slug)
            || $this->db->fetchOne('SELECT id FROM vn_news WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $_SESSION['flash_error'] = 'عنوان، نشانی یکتا یا محتوای انتشار معتبر نیست.';
            header('Location: /' . $this->adminSlug . '/news', true, 303);
            exit;
        }
        $data = [
            'title'        => $title,
            'slug'         => $slug,
            'category'     => $category,
            'content'      => $content,
            'excerpt'      => $excerpt,
            'is_pinned'    => $isPinned,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? date('Y-m-d H:i:s') : null
        ];

        if ($id) {
            $existing = $this->db->fetchOne("SELECT published_at FROM vn_news WHERE $newsScope", $newsParams);
            if (!$existing) {
                http_response_code(404);
                return;
            }
            if ($isPublished && !empty($existing['published_at'])) {
                $data['published_at'] = $existing['published_at'];
            }
            $this->db->update('vn_news', $data, $newsScope, $newsParams);
            $_SESSION['flash_success'] = "اطلاعیه '{$title}' به‌روزرسانی شد.";
        } else {
            $this->db->insert('vn_news', $data + ['author_admin_id' => $account['id']]);
            $_SESSION['flash_success'] = "خبر/اطلاعیه جدید '{$title}' منتشر گردید.";
        }

        header('Location: /' . $this->adminSlug . '/news');
        exit;
    }

    public function deleteNews(): void
    {
        $account = $this->requireAdminAuth(true);
        $id = (int)($_POST['id'] ?? 0);
        $isSupport = $account['role'] === 'support';
        $deleted = $isSupport
            ? $this->db->delete('vn_news', 'id = ? AND author_admin_id = ?', [$id, $account['id']])
            : $this->db->delete('vn_news', 'id = ?', [$id]);
        if (!$deleted) {
            http_response_code(404);
            return;
        }
        $_SESSION['flash_success'] = 'خبر با موفقیت حذف گردید.';
        header('Location: /' . $this->adminSlug . '/news');
        exit;
    }

    /**
     * مدیریت کوپن‌های تخفیف (Discount Coupons)
     */
}
