<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PageWindow;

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
        \VnServer\Core\Csrf::check();

        $subject    = (is_string($_POST['subject'] ?? null) ? trim($_POST['subject']) : '');
        $department = $_POST['department'] ?? 'general';
        $priority   = $_POST['priority'] ?? 'normal';
        $serviceId  = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
        $message    = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if ($subject === '' || strlen($subject) > 255 || $message === '' || strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'عنوان و متن تیکت نمی‌تواند خالی باشد.';
            header('Location: /client/tickets/new');
            exit;
        }

        if (!is_string($department) || !$this->db->fetchOne('SELECT id FROM vn_ticket_departments WHERE slug = ? AND is_active = 1', [$department])
            || !in_array($priority, ['low', 'normal', 'high', 'urgent'], true)
            || ($serviceId && !$this->db->fetchOne("SELECT id FROM vn_services WHERE id = ? AND user_id = ? AND status <> 'terminated'", [$serviceId, $userId]))) {
            $_SESSION['flash_error'] = 'دپارتمان، اولویت یا سرویس انتخاب‌شده معتبر نیست.';
            header('Location: /client/tickets/new');
            exit;
        }

        // آپلود فایل پیوست در صورت وجود
        $attachmentPath = null;
        try {
            $attachmentPath = $this->handleFileUpload();
            $this->db->beginTransaction();

        $ticketNumber = 'TK-' . date('Ymd') . '-' . bin2hex(random_bytes(6));
        $ticketId = $this->db->insert('vn_tickets', [
            'ticket_number' => $ticketNumber,
            'user_id'       => $userId,
            'service_id'    => $serviceId,
            'department'    => $department,
            'subject'       => $subject,
            'priority'      => $priority,
            'status'        => 'open',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachment_path' => $attachmentPath,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            if ($attachmentPath) {
                @unlink(dirname(__DIR__, 2) . $attachmentPath);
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

        $window = new PageWindow($_GET['page'] ?? null);
        $replies = array_reverse($window->rows($this->db->fetchAll(
            "SELECT * FROM vn_ticket_replies WHERE ticket_id = ? ORDER BY id DESC " . $window->limitSql(), [$ticketId])));

        require_once dirname(__DIR__, 2) . '/views/client/ticket_detail.php';
    }

    /**
     * ارسال پاسخ جدید مشتری در تیکت
     */

    public function replyTicket(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $ticketId = (int)($params['id'] ?? 0);
        if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed'", [$ticketId, $userId])) {
            http_response_code(404);
            return;
        }
        $message = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if ($message === '' || strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'متن پاسخ نمی‌تواند خالی باشد.';
            header('Location: /client/tickets/' . $ticketId);
            exit;
        }

        $attachmentPath = null;
        try {
            $attachmentPath = $this->handleFileUpload();
            $this->db->beginTransaction();
            if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed' FOR UPDATE", [$ticketId, $userId])) {
                throw new \DomainException('تیکت برای پاسخ‌گویی در دسترس نیست.');
            }

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachment_path' => $attachmentPath,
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
            if ($attachmentPath) {
                @unlink(dirname(__DIR__, 2) . $attachmentPath);
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پیام یا پیوست انجام نشد.';
            header('Location: ' . '/client/tickets/' . $ticketId, true, 303);
            exit;
        }
        $_SESSION['flash_success'] = 'پاسخ شما با موفقیت ارسال شد.';
        header('Location: /client/tickets/' . $ticketId);
        exit;
    }

    /**
     * لیست فاکتورهای مالی مشتری
     */

    public function downloadTicketAttachment(array $params): void
    {
        $userId = (int)($_SESSION['venux_user']['id'] ?? 0);
        [$staffScope, $staffParams] = \VnServer\Core\StaffAccess::ticketScope(
            \VnServer\Core\StaffAccess::account(),
            't.department'
        );
        $attachment = $this->db->fetchOne(
            "SELECT r.attachment_path FROM vn_ticket_replies r JOIN vn_tickets t ON t.id = r.ticket_id
             WHERE r.id = ? AND ((? > 0 AND t.user_id = ?) OR ($staffScope))",
            [(int)$params['id'], $userId, $userId, ...$staffParams]
        );
        $name = basename($attachment['attachment_path'] ?? '');
        if (!preg_match('/^att_[a-f0-9_]+\.[a-z]+$/D', $name)) {
            http_response_code(404);
            return;
        }
        $file = dirname(__DIR__, 2) . '/uploads/tickets/' . $name;
        if (!is_file($file)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($file);
    }

    private function handleFileUpload(): ?string
    {
        $file = $_FILES['attachment'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $types = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
            'pdf' => 'application/pdf', 'txt' => 'text/plain', 'log' => 'text/plain', 'zip' => 'application/zip',
        ];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > 10485760
            || !isset($types[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $types[$ext]) {
            throw new \DomainException('نوع یا حجم پیوست معتبر نیست. سقف حجم ۱۰ مگابایت است.');
        }
        $dir = dirname(__DIR__, 2) . '/uploads/tickets';
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Attachment directory unavailable');
        }
        $name = 'att_' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new \RuntimeException('Attachment could not be saved');
        }
        return '/uploads/tickets/' . $name;
    }
}
