<?php

require_once __DIR__ . '/../core/base_class.php';

class ContactClass extends BaseClass
{
    // Submit contact message
    public function create($data, $userId = null)
    {
        $source = $data['source'] ?? 'contact';

        $allowedSources = [
            'contact',
            'ask_our_team',
            'community',
            'help_centre',
            'other'
        ];

        if (!in_array(
            $source,
            $allowedSources,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid message source.'
            );
        }

        $name = trim($data['full_name']);
        $email = trim($data['email']);
        $subject = trim($data['subject']);
        $message = trim($data['message']);

        if (!filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )) {
            throw new InvalidArgumentException(
                'Invalid email address.'
            );
        }

        if (
            $name === '' ||
            $subject === '' ||
            $message === ''
        ) {
            throw new InvalidArgumentException(
                'Name, subject and message are required.'
            );
        }

        return $this->insert(
            "INSERT INTO contact_messages
             (
                 user_id,
                 full_name,
                 email,
                 phone,
                 subject,
                 message,
                 source,
                 status
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?,
                 'unread'
             )",
            'issssss',
            [
                $userId,
                $name,
                $email,
                $data['phone'] ?? null,
                $subject,
                $message,
                $source
            ]
        );
    }

    // Retrieve contact message by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT cm.*,
                    u.name AS responder_name

             FROM contact_messages cm

             LEFT JOIN users u
                 ON cm.responded_by = u.id

             WHERE cm.id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve customer's own message
    public function findCustomerMessage(
        $userId,
        $messageId
    ) {
        return $this->fetchOne(
            "SELECT id,
                    full_name,
                    email,
                    subject,
                    message,
                    source,
                    status,
                    admin_response,
                    created_at,
                    responded_at

             FROM contact_messages

             WHERE id = ?
             AND user_id = ?",
            'ii',
            [$messageId, $userId]
        );
    }

    // Retrieve customer contact history
    public function getByUser(
        $userId,
        $limit = 20,
        $offset = 0
    ) {
        return $this->fetchAll(
            "SELECT id,
                    subject,
                    message,
                    source,
                    status,
                    admin_response,
                    created_at,
                    responded_at

             FROM contact_messages

             WHERE user_id = ?

             ORDER BY created_at DESC, id DESC

             LIMIT ? OFFSET ?",
            'iii',
            [
                $userId,
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );
    }

    // Count recently submitted messages
    // Supports rate limiting in ContactAction
    public function countRecentMessages($email)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total

             FROM contact_messages

             WHERE email = ?

             AND created_at >= DATE_SUB(
                 NOW(),
                 INTERVAL 1 HOUR
             )",
            's',
            [$email]
        );

        return (int) $result['total'];
    }

    // ==========================================
    // ADMIN CONTACT MANAGEMENT
    // ==========================================

    private function buildFilters($filters)
    {
        $conditions = ['1 = 1'];
        $types = '';
        $params = [];

        foreach (['status', 'source'] as $field) {
            if (!empty($filters[$field])) {
                $conditions[] = 'cm.' . $field . ' = ?';
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                cm.full_name LIKE ?
                OR cm.email LIKE ?
                OR cm.subject LIKE ?
                OR cm.message LIKE ?
            )";

            $types .= 'ssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve messages for admin dashboard
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT cm.*,
                       u.name AS responder_name

                FROM contact_messages cm

                LEFT JOIN users u
                    ON cm.responded_by = u.id

                WHERE " . $query['where'] . "

                ORDER BY
                    CASE
                        WHEN cm.status = 'unread'
                        THEN 0
                        ELSE 1
                    END ASC,
                    cm.created_at DESC,
                    cm.id DESC

                LIMIT ? OFFSET ?";

        $params = $query['params'];

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $query['types'] . 'ii',
            $params
        );
    }

    // Count messages
    public function countMessages($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM contact_messages cm
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Count unread messages
    public function countUnread()
    {
        return $this->countMessages([
            'status' => 'unread'
        ]);
    }

    // Mark message as read
    public function markRead($id)
    {
        return $this->modify(
            "UPDATE contact_messages

             SET status = 'read'

             WHERE id = ?
             AND status = 'unread'",
            'i',
            [$id]
        ) === 1;
    }

    // Mark message as unread
    public function markUnread($id)
    {
        return $this->modify(
            "UPDATE contact_messages

             SET status = 'unread'

             WHERE id = ?
             AND status = 'read'",
            'i',
            [$id]
        ) === 1;
    }

    // Save staff response
    public function respond(
        $id,
        $staffId,
        $response
    ) {
        if (trim($response) === '') {
            throw new InvalidArgumentException(
                'Response cannot be empty.'
            );
        }

        return $this->modify(
            "UPDATE contact_messages

             SET admin_response = ?,
                 responded_by = ?,
                 responded_at = NOW(),
                 status = 'responded'

             WHERE id = ?
             AND status IN ('unread', 'read')",
            'sii',
            [$response, $staffId, $id]
        ) === 1;
    }

    // Close a contact enquiry
    public function close($id)
    {
        return $this->modify(
            "UPDATE contact_messages

             SET status = 'closed'

             WHERE id = ?
             AND status IN ('read', 'responded')",
            'i',
            [$id]
        ) === 1;
    }

    // Reopen a closed enquiry
    public function reopen($id)
    {
        return $this->modify(
            "UPDATE contact_messages

             SET status = CASE
                 WHEN responded_at IS NOT NULL
                 THEN 'responded'
                 ELSE 'read'
             END

             WHERE id = ?
             AND status = 'closed'",
            'i',
            [$id]
        ) === 1;
    }

    // Contact statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_messages,

                COALESCE(SUM(
                    status = 'unread'
                ), 0) AS unread_messages,

                COALESCE(SUM(
                    status = 'read'
                ), 0) AS read_messages,

                COALESCE(SUM(
                    status = 'responded'
                ), 0) AS responded_messages,

                COALESCE(SUM(
                    status = 'closed'
                ), 0) AS closed_messages,

                COALESCE(SUM(
                    source = 'ask_our_team'
                ), 0) AS team_enquiries,

                COALESCE(SUM(
                    source = 'help_centre'
                ), 0) AS help_centre_enquiries,

                ROUND(AVG(
                    CASE
                        WHEN responded_at IS NOT NULL
                        THEN TIMESTAMPDIFF(
                            MINUTE,
                            created_at,
                            responded_at
                        )
                        ELSE NULL
                    END
                ), 1) AS average_response_minutes

             FROM contact_messages"
        );
    }
}
