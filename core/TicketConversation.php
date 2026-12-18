<?php

namespace VnServer\Core;

final class TicketConversation
{
    public function __construct(private Database $db, private int $ticketId, private int $viewerId, private bool $staff) {}

    public function page(mixed $requestedPage): array
    {
        $lastRead = (int)$this->db->fetchColumn(
            'SELECT last_reply_id FROM vn_ticket_reads WHERE ticket_id = ? AND viewer_id = ? AND is_staff = ?',
            [$this->ticketId, $this->viewerId, (int)$this->staff]
        );
        $firstUnread = (int)$this->db->fetchColumn(
            'SELECT MIN(id) FROM vn_ticket_replies WHERE ticket_id = ? AND is_admin = ? AND id > ?',
            [$this->ticketId, (int)!$this->staff, $lastRead]
        );
        if ($requestedPage === null && $firstUnread > 0) {
            $newer = (int)$this->db->fetchColumn(
                'SELECT COUNT(*) FROM vn_ticket_replies WHERE ticket_id = ? AND id > ?',
                [$this->ticketId, $firstUnread]
            );
            $requestedPage = PageWindow::pageForOffset($newer);
        }
        $window = new PageWindow($requestedPage);
        $replies = $window->rows($this->db->fetchAll(
            'SELECT * FROM vn_ticket_replies WHERE ticket_id = ? ORDER BY id DESC ' . $window->limitSql(),
            [$this->ticketId]
        ));
        return [$window, array_reverse($replies), $firstUnread, $lastRead];
    }

    public function markRead(mixed $reply): void
    {
        $replyId = filter_var($reply, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($replyId === false || !$this->db->fetchColumn(
            'SELECT id FROM vn_ticket_replies WHERE id = ? AND ticket_id = ? AND is_admin = ?',
            [$replyId, $this->ticketId, (int)!$this->staff]
        )) {
            http_response_code(404);
            return;
        }
        $this->db->query(
            'INSERT INTO vn_ticket_reads (ticket_id, viewer_id, is_staff, last_reply_id) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE last_reply_id = GREATEST(last_reply_id, VALUES(last_reply_id))',
            [$this->ticketId, $this->viewerId, (int)$this->staff, $replyId]
        );
        http_response_code(204);
    }
}
