<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\PageWindow;
use VnServer\Core\StaffAccess;
use VnServer\Core\TicketAttachments;
use VnServer\Core\TicketConversation;

final class TicketController extends AdminController
{
    public function tickets(): void
    {
        $account = $this->requireAdminAuth(true);
        $statusFilter = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
        $deptFilter = is_string($_GET['department'] ?? null) ? trim($_GET['department']) : '';

        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $customerId = filter_var($_GET['customer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $sql = "SELECT t.*, s.server_name FROM `vn_tickets` t LEFT JOIN `vn_services` s ON t.service_id = s.id";
        [$scope, $params] = StaffAccess::ticketScope($account, 't.department');
        $where = [$scope];

        if ($customerId) {
            $where[] = 't.user_id = ?';
            $params[] = $customerId;
        }
        if ($search !== '') {
            $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(t.ticket_number LIKE ? ESCAPE '!' OR t.subject LIKE ? ESCAPE '!' OR s.server_name LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        if (!empty($statusFilter)) {
            $where[] = "t.status = ?";
            $params[] = $statusFilter;
        }

        if (!empty($deptFilter)) {
            $where[] = "t.department = ?";
            $params[] = $deptFilter;
        }

        $sql .= " WHERE " . implode(' AND ', $where);
        $window = new PageWindow($_GET['page'] ?? null);
        $sql .= " ORDER BY t.updated_at DESC, t.id DESC " . $window->limitSql();

        $tickets = $window->rows($this->db->fetchAll($sql, $params));
        [$departmentScope, $departmentParams] = StaffAccess::ticketScope($account, 'd.slug');
        $departments = $this->db->fetchAll("
            SELECT d.*,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug AND t.status IN ('open', 'customer_reply')) as active_count,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug) as total_count
            FROM `vn_ticket_departments` d
            WHERE $departmentScope
            ORDER BY d.sort_order ASC, d.id ASC
        ", $departmentParams);

        $adminSlug = $this->adminSlug;
        require dirname(__DIR__, 2) . '/views/admin/tickets.php';
    }

    public function ticketDetail(array $params): void
    {
        $account = $this->requireAdminAuth(true);
        [$scope, $scopeParams] = StaffAccess::ticketScope($account, 't.department');
        $ticketId = (int)($params['id'] ?? 0);
        $ticket = $this->db->fetchOne("
            SELECT t.*, s.server_name, s.ip_address
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            WHERE t.id = ? AND $scope
        ", [$ticketId, ...$scopeParams]);

        if (!$ticket) {
            header('Location: /' . $this->adminSlug . '/tickets');
            exit;
        }

        [$window, $replies, $firstUnread, $lastRead] =
            (new TicketConversation($this->db, $ticketId, (int)$account['id'], true))->page($_GET['page'] ?? null);
        $chatForStaff = true;
        $adminSlug = $this->adminSlug;
        $replySmsEnabled = $this->replySmsEnabled();
        require_once dirname(__DIR__, 2) . '/views/admin/ticket_detail.php';
    }

    public function readTicket(array $params): void
    {
        $ticketId = (int)($params['id'] ?? 0);
        $account = $this->requireAdminAuth(true);
        [$scope, $scopeParams] = StaffAccess::ticketScope($account, 'department');
        $ticket = $this->db->fetchColumn("SELECT id FROM vn_tickets WHERE id = ? AND $scope", [$ticketId, ...$scopeParams]);
        if (!$ticket) {
            http_response_code(404);
            return;
        }
        (new TicketConversation($this->db, $ticketId, (int)$account['id'], true))->markRead($_POST['reply_id'] ?? null);
    }

    public function replyTicket(array $params): void
    {
        TicketAttachments::checkPostSize();
        $account = $this->requireAdminAuth(true);
        [$scope, $scopeParams] = StaffAccess::ticketScope($account, 'department');
        $ticketId = (int)($params['id'] ?? 0);
        $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
        $status = $_POST['status'] ?? 'answered';
        $ticketUrl = '/' . $this->adminSlug . '/tickets/' . $ticketId;

        if (strlen($message) > 16000 || !in_array($status, ['open', 'answered', 'closed'], true)) {
            $_SESSION['flash_error'] = 'متن یا وضعیت پاسخ معتبر نیست.';
            header('Location: ' . $ticketUrl, true, 303);
            exit;
        }

        $attachments = [];
        try {
            $this->db->beginTransaction();
            $ticket = $this->db->fetchOne("SELECT * FROM vn_tickets WHERE id = ? AND $scope FOR UPDATE", [$ticketId, ...$scopeParams]);
            if (!$ticket) {
                $this->db->rollBack();
                http_response_code(404);
                return;
            }
            $attachments = TicketAttachments::store(staff: true);
            if ($message === '' && !$attachments) {
                throw new \DomainException('متن پاسخ را وارد کنید یا فایل پیوست کنید.');
            }
            $this->db->insert('vn_ticket_replies', [
                'ticket_id' => $ticketId,
                'user_id' => (int)$account['id'],
                'is_admin' => 1,
                'message' => $message,
                'attachments' => TicketAttachments::encode($attachments),
            ]);
            $this->db->update('vn_tickets', ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$ticketId]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            TicketAttachments::delete($attachments);
            if (!($error instanceof \DomainException)) {
                error_log('Admin ticket reply failed: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پاسخ یا پیوست انجام نشد.';
            header('Location: ' . $ticketUrl, true, 303);
            exit;
        }

        $_SESSION['flash_success'] = 'پاسخ ثبت شد.';
        $this->notifyCustomer($ticket);
        header('Location: ' . $ticketUrl, true, 303);
        exit;
    }

    private function replySmsEnabled(): bool
    {
        $setting = $this->db->fetchColumn("SELECT setting_value FROM vn_settings WHERE setting_key = 'ticket_reply_sms'");
        return $setting === false || (string)$setting === '1';
    }

    private function notifyCustomer(array $ticket): void
    {
        try {
            if (!$this->replySmsEnabled()) return;

            $phone = $this->db->fetchColumn("SELECT phone FROM vn_users WHERE id = ?", [$ticket['user_id']]);
            if (!$phone) return;

            $result = $this->coreBridge->sendSms(
                $phone,
                "پاسخ جدیدی برای تیکت {$ticket['ticket_number']} در پرتال ونوکس سرور ارسال گردید.\nمشاهده: " .
                    VNSERVER_BASE_URL . "/client/tickets/" . $ticket['id'],
                (int)$ticket['user_id']
            );
            if (($result['success'] ?? false) === true) {
                $_SESSION['flash_success'] = 'پاسخ ثبت شد و پیامک ارسال شد.';
                return;
            }
        } catch (\Throwable $error) {
            error_log('Ticket reply SMS failed: ' . get_class($error));
        }
        $_SESSION['flash_error'] = 'ارسال پیامک انجام نشد.';
    }

    /**
     * مدیریت دپارتمان‌های تیکتینگ
     */

    public function departments(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $departments = $this->db->fetchAll("
            SELECT d.*,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug) as total_tickets_count,
                   (SELECT COUNT(*) FROM `vn_tickets` t WHERE t.department = d.slug AND t.status IN ('open', 'customer_reply')) as active_tickets_count
            FROM `vn_ticket_departments` d
            ORDER BY d.sort_order ASC, d.id ASC
        ");
        require_once dirname(__DIR__, 2) . '/views/admin/departments.php';
    }

    public function saveDepartment(): void
    {
        $this->requireAdminAuth();
        $id          = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', $name));
        $slug        = trim($slug, '-');
        $description = trim($_POST['description'] ?? '');
        $icon        = trim($_POST['icon'] ?? 'life-buoy');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        $data = [
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
            'icon'        => $icon,
            'sort_order'  => $sortOrder,
            'is_active'   => $isActive
        ];

        if ($id) {
            $this->db->update('vn_ticket_departments', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = "دپارتمان '{$name}' با موفقیت ویرایش شد.";
        } else {
            $this->db->insert('vn_ticket_departments', $data);
            $_SESSION['flash_success'] = "دپارتمان جدید '{$name}' ایجاد گردید.";
        }

        header('Location: /' . $this->adminSlug . '/departments');
        exit;
    }

    public function deleteDepartment(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        $dept = $this->db->fetchOne("SELECT * FROM `vn_ticket_departments` WHERE id = ?", [$id]);
        if ($dept) {
            $ticketCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `department` = ?", [$dept['slug']]);
            if ($ticketCount > 0) {
                $_SESSION['flash_error'] = "امکان حذف این دپارتمان وجود ندارد؛ زیرا تعداد {$ticketCount} تیکت در این دپارتمان ثبت شده است.";
            } else {
                $this->db->delete('vn_ticket_departments', 'id = ?', [$id]);
                $_SESSION['flash_success'] = "دپارتمان '{$dept['name']}' حذف گردید.";
            }
        }
        header('Location: /' . $this->adminSlug . '/departments');
        exit;
    }

    /**
     * مدیریت سیستم‌عامل‌ها و تمپلیت‌ها
     */
}
