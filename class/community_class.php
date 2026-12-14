<?php

require_once __DIR__ . '/../core/base_class.php';

class CommunityClass extends BaseClass
{
    // Submit community application
    public function create($data, $userId = null)
    {
        $type = $data['submission_type']
            ?? 'membership';

        $allowedTypes = [
            'membership',
            'collaboration',
            'volunteering',
            'partnership'
        ];

        if (!in_array($type, $allowedTypes, true)) {
            throw new InvalidArgumentException(
                'Invalid community submission type.'
            );
        }

        $email = trim($data['email']);

        if (!filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )) {
            throw new InvalidArgumentException(
                'Invalid email address.'
            );
        }

        $name = trim($data['full_name']);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Full name is required.'
            );
        }

        // Marketing consent must be explicitly provided
        $consent = in_array(
            $data['marketing_consent'] ?? false,
            [true, 1, '1'],
            true
        ) ? 1 : 0;

        return $this->insert(
            "INSERT INTO community_submissions
             (
                 user_id,
                 full_name,
                 email,
                 phone,
                 occupation,
                 interests,
                 message,
                 submission_type,
                 marketing_consent,
                 status
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?, ?, ?,
                 'pending'
             )",
            'isssssssi',
            [
                $userId,
                $name,
                $email,
                $data['phone'] ?? null,
                $data['occupation'] ?? null,
                $data['interests'] ?? null,
                $data['message'] ?? null,
                $type,
                $consent
            ]
        );
    }

    // Retrieve submission by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM community_submissions
             WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve submissions belonging to customer
    public function getByUser($userId)
    {
        return $this->fetchAll(
            "SELECT id,
                    full_name,
                    email,
                    submission_type,
                    interests,
                    message,
                    marketing_consent,
                    status,
                    created_at

             FROM community_submissions

             WHERE user_id = ?

             ORDER BY created_at DESC, id DESC",
            'i',
            [$userId]
        );
    }

    // Check for recent matching submissions
    // Used by the action to discourage repeated requests
    public function hasRecentSubmission(
        $email,
        $type
    ) {
        return $this->fetchOne(
            "SELECT id FROM community_submissions

             WHERE email = ?
             AND submission_type = ?
             AND status IN ('pending', 'contacted')

             AND created_at >= DATE_SUB(
                 NOW(),
                 INTERVAL 24 HOUR
             )

             LIMIT 1",
            'ss',
            [$email, $type]
        ) !== null;
    }

    // ==========================================
    // ADMIN COMMUNITY MANAGEMENT
    // ==========================================

    private function buildFilters($filters)
    {
        $conditions = ['1 = 1'];
        $types = '';
        $params = [];

        foreach (
            ['status', 'submission_type'] as $field
        ) {
            if (!empty($filters[$field])) {
                $conditions[] = $field . ' = ?';
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                full_name LIKE ?
                OR email LIKE ?
                OR phone LIKE ?
                OR occupation LIKE ?
                OR interests LIKE ?
            )";

            $types .= 'sssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (
            isset($filters['marketing_consent']) &&
            $filters['marketing_consent'] !== ''
        ) {
            $conditions[] = 'marketing_consent = ?';
            $types .= 'i';

            $params[] =
                (int) $filters['marketing_consent'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve community submissions
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT * FROM community_submissions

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

    // Count community submissions
    public function countSubmissions($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM community_submissions
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Mark submission as contacted
    public function markContacted($id, $notes = null)
    {
        return $this->modify(
            "UPDATE community_submissions

             SET status = 'contacted',
                 admin_notes = COALESCE(
                     ?, admin_notes
                 )

             WHERE id = ?
             AND status = 'pending'",
            'si',
            [$notes, $id]
        ) === 1;
    }

    // Accept community application
    public function accept($id, $notes = null)
    {
        return $this->modify(
            "UPDATE community_submissions

             SET status = 'accepted',
                 admin_notes = COALESCE(
                     ?, admin_notes
                 )

             WHERE id = ?
             AND status IN ('pending', 'contacted')",
            'si',
            [$notes, $id]
        ) === 1;
    }

    // Decline community application
    public function decline($id, $notes = null)
    {
        return $this->modify(
            "UPDATE community_submissions

             SET status = 'declined',
                 admin_notes = COALESCE(
                     ?, admin_notes
                 )

             WHERE id = ?
             AND status IN ('pending', 'contacted')",
            'si',
            [$notes, $id]
        ) === 1;
    }

    // Reopen a declined submission
    public function reopen($id)
    {
        return $this->modify(
            "UPDATE community_submissions

             SET status = 'pending'

             WHERE id = ?
             AND status = 'declined'",
            'i',
            [$id]
        ) === 1;
    }

    // Update internal administrative notes
    public function updateNotes($id, $notes)
    {
        return $this->modify(
            "UPDATE community_submissions
             SET admin_notes = ?
             WHERE id = ?",
            'si',
            [$notes, $id]
        );
    }

    // Withdraw marketing consent for an email address
    // The caller must verify the requester's identity
    public function withdrawMarketingConsent($email)
    {
        return $this->modify(
            "UPDATE community_submissions

             SET marketing_consent = 0

             WHERE email = ?
             AND marketing_consent = 1",
            's',
            [$email]
        );
    }

    // Community statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_submissions,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_submissions,

                COALESCE(SUM(
                    status = 'accepted'
                ), 0) AS accepted_submissions,

                COALESCE(SUM(
                    status = 'contacted'
                ), 0) AS contacted_submissions,

                COALESCE(SUM(
                    status = 'declined'
                ), 0) AS declined_submissions,

                COALESCE(SUM(
                    submission_type = 'membership'
                    AND status = 'accepted'
                ), 0) AS accepted_memberships,

                COALESCE(SUM(
                    submission_type = 'collaboration'
                ), 0) AS collaboration_requests,

                COALESCE(SUM(
                    submission_type = 'volunteering'
                ), 0) AS volunteer_requests,

                COALESCE(SUM(
                    submission_type = 'partnership'
                ), 0) AS partnership_requests,

                COUNT(DISTINCT CASE
                    WHEN marketing_consent = 1
                    THEN email
                    ELSE NULL
                END) AS consenting_email_addresses

             FROM community_submissions"
        );
    }
}
