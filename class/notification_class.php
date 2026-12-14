<?php

require_once __DIR__ . '/../core/base_class.php';

class NotificationClass extends BaseClass
{
    private $allowedTypes = [
        'order',
        'payment',
        'appointment',
        'training',
        'pet_inquiry',
        'pharmacy',
        'promotion',
        'account',
        'support',
        'general'
    ];

    // ==========================================
    // CREATE NOTIFICATIONS
    // ==========================================

    public function create($userId, $data)
    {
        $type = $data['type'] ?? 'general';

        if (!in_array(
            $type,
            $this->allowedTypes,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid notification type.'
            );
        }

        $title = trim($data['title'] ?? '');
        $message = trim($data['message'] ?? '');

        if ($title === '' || $message === '') {
            throw new InvalidArgumentException(
                'Notification title and message are required.'
            );
        }

        return $this->insert(
            "INSERT INTO notifications
             (
                 user_id,
                 title,
                 message,
                 type,
                 related_id,
                 action_url,
                 is_read
             )
             VALUES (?, ?, ?, ?, ?, ?, 0)",
            'isssis',
            [
                $userId,
                $title,
                $message,
                $type,
                $data['related_id'] ?? null,
                $data['action_url'] ?? null
            ]
        );
    }

    // Create notifications for multiple users
    public function createForUsers($userIds, $data)
    {
        $userIds = array_unique($userIds);
        $created = 0;

        $this->beginTransaction();

        try {
            foreach ($userIds as $userId) {
                $this->create($userId, $data);
                $created++;
            }

            $this->commit();

            return $created;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // ==========================================
    // CUSTOMER NOTIFICATIONS
    // ==========================================

    public function findById($userId, $notificationId)
    {
        return $this->fetchOne(
            "SELECT * FROM notifications

             WHERE id = ?
             AND user_id = ?",
            'ii',
            [$notificationId, $userId]
        );
    }

    private function buildFilters($userId, $filters)
    {
        $conditions = ['user_id = ?'];
        $types = 'i';
        $params = [$userId];

        if (!empty($filters['unread_only'])) {
            $conditions[] = 'is_read = 0';
        }

        if (!empty($filters['type'])) {
            $conditions[] = 'type = ?';
            $types .= 's';
            $params[] = $filters['type'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                title LIKE ?
                OR message LIKE ?
            )";

            $types .= 'ss';
            $params[] = $search;
            $params[] = $search;
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    public function getByUser(
        $userId,
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters(
            $userId,
            $filters
        );

        $sql = "SELECT * FROM notifications

                WHERE " . $query['where'] . "

                ORDER BY created_at DESC, id DESC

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

    public function countNotifications(
        $userId,
        $filters = []
    ) {
        $query = $this->buildFilters(
            $userId,
            $filters
        );

        $record = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM notifications
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $record['total'];
    }

    public function countUnread($userId)
    {
        return $this->countNotifications(
            $userId,
            ['unread_only' => true]
        );
    }

    // Retrieve recent notifications for the bell
    public function getRecent($userId, $limit = 5)
    {
        return $this->getByUser(
            $userId,
            [],
            $limit
        );
    }

    public function getUnread(
        $userId,
        $limit = 20,
        $offset = 0
    ) {
        return $this->getByUser(
            $userId,
            ['unread_only' => true],
            $limit,
            $offset
        );
    }

    // ==========================================
    // READ STATUS
    // ==========================================

    public function markRead(
        $userId,
        $notificationId
    ) {
        return $this->modify(
            "UPDATE notifications

             SET is_read = 1,
                 read_at = NOW()

             WHERE id = ?
             AND user_id = ?
             AND is_read = 0",
            'ii',
            [$notificationId, $userId]
        ) === 1;
    }

    public function markUnread(
        $userId,
        $notificationId
    ) {
        return $this->modify(
            "UPDATE notifications

             SET is_read = 0,
                 read_at = NULL

             WHERE id = ?
             AND user_id = ?
             AND is_read = 1",
            'ii',
            [$notificationId, $userId]
        ) === 1;
    }

    public function markAllRead($userId)
    {
        return $this->modify(
            "UPDATE notifications

             SET is_read = 1,
                 read_at = NOW()

             WHERE user_id = ?
             AND is_read = 0",
            'i',
            [$userId]
        );
    }

    // ==========================================
    // DELETE NOTIFICATIONS
    // ==========================================

    public function delete(
        $userId,
        $notificationId
    ) {
        return $this->modify(
            "DELETE FROM notifications

             WHERE id = ?
             AND user_id = ?",
            'ii',
            [$notificationId, $userId]
        ) === 1;
    }

    public function deleteAllRead($userId)
    {
        return $this->modify(
            "DELETE FROM notifications

             WHERE user_id = ?
             AND is_read = 1",
            'i',
            [$userId]
        );
    }

    public function deleteAll($userId)
    {
        return $this->modify(
            "DELETE FROM notifications
             WHERE user_id = ?",
            'i',
            [$userId]
        );
    }

    // ==========================================
    // ADMIN NOTIFICATION MANAGEMENT
    // ==========================================

    public function getAllAdmin(
        $filters = [],
        $limit = 50,
        $offset = 0
    ) {
        $sql = "SELECT n.*,
                       u.name AS customer_name,
                       u.email AS customer_email

                FROM notifications n

                INNER JOIN users u
                    ON n.user_id = u.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        if (!empty($filters['type'])) {
            $sql .= " AND n.type = ?";
            $types .= 's';
            $params[] = $filters['type'];
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND n.user_id = ?";
            $types .= 'i';
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['unread_only'])) {
            $sql .= " AND n.is_read = 0";
        }

        $sql .= " ORDER BY n.created_at DESC,
                           n.id DESC
                  LIMIT ? OFFSET ?";

        $types .= 'ii';

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $types,
            $params
        );
    }

    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_notifications,

                COALESCE(SUM(
                    is_read = 0
                ), 0) AS unread_notifications,

                COALESCE(SUM(
                    is_read = 1
                ), 0) AS read_notifications,

                COALESCE(SUM(
                    type = 'order'
                ), 0) AS order_notifications,

                COALESCE(SUM(
                    type = 'appointment'
                ), 0) AS appointment_notifications,

                COALESCE(SUM(
                    type = 'payment'
                ), 0) AS payment_notifications,

                COALESCE(SUM(
                    type = 'promotion'
                ), 0) AS promotion_notifications

             FROM notifications"
        );
    }
}
