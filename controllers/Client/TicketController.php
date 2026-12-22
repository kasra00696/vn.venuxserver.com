<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PageWindow;
use VnServer\Core\PersianDate;
use VnServer\Core\StaffAccess;
use VnServer\Core\TicketAttachments;
use VnServer\Core\TicketConversation;

final class TicketController extends ClientController
{
    public function tickets(): void
    {
        $userId = $this->requireAuth();

        $window = new PageWindow($_GET['page'] ?? null);
        $tickets = $window->rows($this->db->fetchAll("
            SELECT t.*, s.server_name, d.name as department_name
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            LEFT JOIN `vn_ticket_departments` d ON t.department = d.slug
            WHERE t.user_id = ?
            ORDER BY t.updated_at DESC, t.id DESC " . $window->limitSql(), [$userId]));

        require_once dirname(__DIR__, 2) . '/views/client/tickets.php';
    }

    /**
     * فرم ایجاد تیکت جدید
     */

    public function newTicketForm(): void
    {
        $userId = $this->requireAuth();

        $userServices = $this->db->fetchAll("
            SELECT id, server_name, ip_address FROM `vn_services` WHERE `user_id` = ? AND `status` != 'terminated'
        ", [$userId]);

        $departments = $this->db->fetchAll("
            SELECT * FROM `vn_ticket_departments` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC
        ");

        require_once dirname(__DIR__, 2) . '/views/client/new_ticket.php';
    }

    /**
     * ثبت تیکت جدید
     */

    public function submitNewTicket(): void
    {
        $userId = $this->requireAuth();
        TicketAttachments::checkPostSize();
        \VnServer\Core\Csrf::check();

        $subject    = (is_string($_POST['subject'] ?? null) ? trim($_POST['subject']) : '');
        $department = $_POST['department'] ?? 'general';
        $serviceId  = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
        $message    = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if ($subject === '' || strlen($subject) > 255 || strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'عنوان یا طول متن تیکت معتبر نیست.';
            header('Location: /client/tickets/new');
            exit;
        }

        if (!is_string($department) || !$this->db->fetchOne('SELECT id FROM vn_ticket_departments WHERE slug = ? AND is_active = 1', [$department])
            || ($serviceId && !$this->db->fetchOne("SELECT id FROM vn_services WHERE id = ? AND user_id = ? AND status <> 'terminated'", [$serviceId, $userId]))) {
            $_SESSION['flash_error'] = 'دپارتمان یا سرویس انتخاب‌شده معتبر نیست.';
            header('Location: /client/tickets/new');
            exit;
        }

        $attachments = [];
        try {
            $attachments = TicketAttachments::store();
            if ($message === '' && !$attachments) {
                throw new \DomainException('متن تیکت را وارد کنید یا فایل پیوست کنید.');
            }
            $this->db->beginTransaction();

        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Tehran'));
        [$year, $month, $day] = PersianDate::parts($today);
        $ticketNumber = sprintf('TK-%04d%02d%02d-', $year, $month, $day) . bin2hex(random_bytes(6));
        $ticketId = $this->db->insert('vn_tickets', [
            'ticket_number' => $ticketNumber,
            'user_id'       => $userId,
            'service_id'    => $serviceId,
            'department'    => $department,
            'subject'       => $subject,
            'status'        => 'open',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachments'     => TicketAttachments::encode($attachments),
            'created_at'      => date('Y-m-d H:i:s')
        ]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            TicketAttachments::delete($attachments);
            if (!$error instanceof \DomainException) {
                error_log('New ticket failed: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پیام یا پیوست انجام نشد.';
            header('Location: ' . '/client/tickets/new', true, 303);
            exit;
        }
        $_SESSION['flash_success'] = "تیکت شما با شماره {$ticketNumber} با موفقیت ثبت شد و کارشناسان در اسرع وقت پاسخ خواهند داد.";
        header('Location: /client/tickets/' . $ticketId);
        exit;
    }

    /**
     * نمایش صفحه تیکت و گفت‌وگوها
     */

    public function ticketDetail(array $params): void
    {
        $userId = $this->requireAuth();
        $ticketId = (int)($params['id'] ?? 0);

        $ticket = $this->db->fetchOne("
            SELECT t.*, s.server_name, s.ip_address
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            WHERE t.id = ? AND t.user_id = ?
        ", [$ticketId, $userId]);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'تیکت مورد نظر یافت نشد.';
            header('Location: /client/tickets');
            exit;
        }

        [$window, $replies, $firstUnread, $lastRead] =
            (new TicketConversation($this->db, $ticketId, $userId, false))->page($_GET['page'] ?? null);
        $chatForStaff = false;

        require_once dirname(__DIR__, 2) . '/views/client/ticket_detail.php';
    }

    public function readTicket(array $params): void
    {
        $ticketId = (int)($params['id'] ?? 0);
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $ticket = $this->db->fetchColumn('SELECT id FROM vn_tickets WHERE id = ? AND user_id = ?', [$ticketId, $userId]);
        if (!$ticket) {
            http_response_code(404);
            return;
        }
        (new TicketConversation($this->db, $ticketId, $userId, false))->markRead($_POST['reply_id'] ?? null);
    }

    public function closeTicket(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $ticketId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ticketId === false || !$this->db->fetchColumn(
            'SELECT id FROM vn_tickets WHERE id = ? AND user_id = ?',
            [$ticketId, $userId]
        )) {
            http_response_code(404);
            return;
        }

        if ($this->db->update('vn_tickets', [
            'status' => 'closed',
            'updated_at' => date('Y-m-d H:i:s'),
        ], "id = ? AND user_id = ? AND status <> 'closed'", [$ticketId, $userId]) === 1) {
            $_SESSION['flash_success'] = 'تیکت بسته شد.';
        }
        header('Location: /client/tickets/' . $ticketId, true, 303);
        exit;
    }

    /**
     * ارسال پاسخ جدید مشتری در تیکت
     */
    public function replyTicket(array $params): void
    {
        $userId = $this->requireAuth();
        TicketAttachments::checkPostSize();
        \VnServer\Core\Csrf::check();
        $ticketId = (int)($params['id'] ?? 0);
        if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed'", [$ticketId, $userId])) {
            http_response_code(404);
            return;
        }
        $message = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if (strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'متن پاسخ بیش از حد طولانی است.';
            header('Location: /client/tickets/' . $ticketId);
            exit;
        }

        $attachments = [];
        try {
            $attachments = TicketAttachments::store();
            if ($message === '' && !$attachments) {
                throw new \DomainException('متن پاسخ را وارد کنید یا فایل پیوست کنید.');
            }
            $this->db->beginTransaction();
            if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed' FOR UPDATE", [$ticketId, $userId])) {
                throw new \DomainException('تیکت برای پاسخ‌گویی در دسترس نیست.');
            }

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachments'     => TicketAttachments::encode($attachments),
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        // تغییر وضعیت به پاسخ مشتری
        $this->db->update('vn_tickets', [
            'status'     => 'customer_reply',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$ticketId]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            TicketAttachments::delete($attachments);
            if (!$error instanceof \DomainException) {
                error_log('Customer ticket reply failed: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پیام یا پیوست انجام نشد.';
            header('Location: ' . '/client/tickets/' . $ticketId, true, 303);
            exit;
        }
        $_SESSION['flash_success'] = 'پاسخ شما با موفقیت ارسال شد.';
        header('Location: /client/tickets/' . $ticketId);
        exit;
    }

    public function downloadTicketAttachment(array $params): void
    {
        $identity = \VnServer\Core\ClientSessions::verifyCurrent();
        $userId = $identity === 'active' ? (int)$_SESSION['venux_user']['id'] : 0;
        [$staffScope, $staffParams] = StaffAccess::ticketScope(StaffAccess::account(), 't.department');
        $reply = $this->db->fetchOne(
            "SELECT r.attachment_path, r.attachments FROM vn_ticket_replies r JOIN vn_tickets t ON t.id = r.ticket_id
             WHERE r.id = ? AND ((? > 0 AND t.user_id = ?) OR ($staffScope))",
            [(int)$params['id'], $userId, $userId, ...$staffParams]
        );
        $fileIndex = filter_var($_GET['file'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $file = $reply && $fileIndex !== false ? (TicketAttachments::forReply($reply)[$fileIndex] ?? null) : null;
        if (!$file) {
            if ($identity === 'unavailable') {
                require dirname(__DIR__, 2) . '/views/client/core_unavailable.php';
                return;
            }
            http_response_code(404);
            return;
        }
        TicketAttachments::download($file);
    }
}
