<?php

require_once __DIR__ . '/../core/base_class.php';
require_once __DIR__ . '/pet_profile_class.php';

class TrainingClass extends BaseClass
{
    // ==========================================
    // TRAINING PROGRAMMES
    // ==========================================

    // Create a training programme
    public function create($data)
    {
        $sql = "INSERT INTO training_programs
                (
                    title,
                    slug,
                    description,
                    learning_outcomes,
                    requirements,
                    suitable_species,
                    instructor_id,
                    price,
                    duration_minutes,
                    number_of_sessions,
                    difficulty,
                    mode,
                    location,
                    image,
                    capacity,
                    is_active
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'ssssssisiissssii',
            [
                $data['title'],
                $data['slug'],
                $data['description'] ?? null,
                $data['learning_outcomes'] ?? null,
                $data['requirements'] ?? null,
                $data['suitable_species'] ?? null,
                $data['instructor_id'] ?? null,
                $data['price'] ?? '0.00',
                $data['duration_minutes'],
                $data['number_of_sessions'] ?? 1,
                $data['difficulty'] ?? 'all_levels',
                $data['mode'] ?? 'in_person',
                $data['location'] ?? null,
                $data['image'] ?? null,
                $data['capacity'] ?? null,
                $data['is_active'] ?? 0
            ]
        );
    }

    // Retrieve programme by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT tp.*,
                    u.name AS instructor_name

             FROM training_programs tp

             LEFT JOIN users u
                 ON tp.instructor_id = u.id

             WHERE tp.id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve an active programme
    public function findPublic($id)
    {
        return $this->fetchOne(
            "SELECT tp.*,
                    u.name AS instructor_name

             FROM training_programs tp

             LEFT JOIN users u
                 ON tp.instructor_id = u.id

             WHERE tp.id = ?
             AND tp.is_active = 1",
            'i',
            [$id]
        );
    }

    // Retrieve programme by slug
    public function findBySlug($slug)
    {
        return $this->fetchOne(
            "SELECT tp.*,
                    u.name AS instructor_name

             FROM training_programs tp

             LEFT JOIN users u
                 ON tp.instructor_id = u.id

             WHERE tp.slug = ?
             AND tp.is_active = 1",
            's',
            [$slug]
        );
    }

    // Lock programme during enrolment
    public function lockProgram($id)
    {
        return $this->fetchOne(
            "SELECT * FROM training_programs
             WHERE id = ? FOR UPDATE",
            'i',
            [$id]
        );
    }

    // Check slug availability
    public function slugExists(
        $slug,
        $excludeId = null
    ) {
        $sql = "SELECT id FROM training_programs
                WHERE slug = ?";

        $types = 's';
        $params = [$slug];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $types .= 'i';
            $params[] = $excludeId;
        }

        return $this->fetchOne(
            $sql,
            $types,
            $params
        ) !== null;
    }

    // Build programme filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ['tp.is_active = 1'];

        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                tp.title LIKE ?
                OR tp.description LIKE ?
                OR tp.learning_outcomes LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        foreach (['mode', 'difficulty'] as $field) {
            if (!empty($filters[$field])) {
                $conditions[] = 'tp.' . $field . ' = ?';
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['species'])) {
            $conditions[] =
                'tp.suitable_species LIKE ?';

            $types .= 's';

            $params[] =
                '%' . $filters['species'] . '%';
        }

        if (!empty($filters['free_only'])) {
            $conditions[] = 'tp.price = 0';
        }

        if (
            $admin &&
            isset($filters['is_active']) &&
            $filters['is_active'] !== ''
        ) {
            $conditions[] = 'tp.is_active = ?';
            $types .= 'i';
            $params[] = (int) $filters['is_active'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve public training programmes
    public function getPrograms(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT tp.*,
                       u.name AS instructor_name

                FROM training_programs tp

                LEFT JOIN users u
                    ON tp.instructor_id = u.id

                WHERE " . $query['where'] . "

                ORDER BY tp.created_at DESC,
                         tp.id DESC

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

    // Count public training programmes
    public function countPrograms($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM training_programs tp
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve programmes for admin
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters(
            $filters,
            true
        );

        $sql = "SELECT tp.*,
                       u.name AS instructor_name

                FROM training_programs tp

                LEFT JOIN users u
                    ON tp.instructor_id = u.id

                WHERE " . $query['where'] . "

                ORDER BY tp.created_at DESC,
                         tp.id DESC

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

    // Update programme information
    public function update($id, $data)
    {
        $sql = "UPDATE training_programs

                SET title = ?,
                    slug = ?,
                    description = ?,
                    learning_outcomes = ?,
                    requirements = ?,
                    suitable_species = ?,
                    instructor_id = ?,
                    price = ?,
                    duration_minutes = ?,
                    number_of_sessions = ?,
                    difficulty = ?,
                    mode = ?,
                    location = ?,
                    capacity = ?

                WHERE id = ?";

        return $this->modify(
            $sql,
            'ssssssisiisssii',
            [
                $data['title'],
                $data['slug'],
                $data['description'] ?? null,
                $data['learning_outcomes'] ?? null,
                $data['requirements'] ?? null,
                $data['suitable_species'] ?? null,
                $data['instructor_id'] ?? null,
                $data['price'] ?? '0.00',
                $data['duration_minutes'],
                $data['number_of_sessions'] ?? 1,
                $data['difficulty'] ?? 'all_levels',
                $data['mode'] ?? 'in_person',
                $data['location'] ?? null,
                $data['capacity'] ?? null,
                $id
            ]
        );
    }

    // Update programme image
    public function updateImage($id, $image)
    {
        return $this->modify(
            "UPDATE training_programs
             SET image = ?
             WHERE id = ?",
            'si',
            [$image, $id]
        );
    }

    // Publish or deactivate a programme
    public function setActive($id, $active)
    {
        return $this->modify(
            "UPDATE training_programs
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$active ? 1 : 0, $id]
        );
    }

    // ==========================================
    // TRAINING ENROLMENTS
    // ==========================================

    // Count active confirmed participants
    public function countEnrolled(
        $trainingId,
        $excludeEnrollmentId = null
    ) {
        $sql = "SELECT COUNT(*) AS total
                FROM training_enrollments

                WHERE training_id = ?

                AND status IN (
                    'confirmed',
                    'in_progress'
                )";

        $types = 'i';
        $params = [$trainingId];

        if ($excludeEnrollmentId !== null) {
            $sql .= " AND id != ?";
            $types .= 'i';
            $params[] = $excludeEnrollmentId;
        }

        $result = $this->fetchOne(
            $sql,
            $types,
            $params
        );

        return (int) $result['total'];
    }

    // Retrieve remaining programme capacity
    // Null means no specified capacity limit
    public function getRemainingCapacity($trainingId)
    {
        $program = $this->findById($trainingId);

        if (!$program) {
            throw new RuntimeException(
                'Training programme not found.'
            );
        }

        if ($program['capacity'] === null) {
            return null;
        }

        return max(
            0,
            (int) $program['capacity'] -
            $this->countEnrolled($trainingId)
        );
    }

    // Submit an enrolment request
    public function createEnrollment($userId, $data)
    {
        $trainingId = $data['training_id'];
        $petId = $data['pet_profile_id'] ?? null;
        $date = $data['preferred_date'] ?? null;

        if ($date !== null) {
            $preferred = DateTime::createFromFormat(
                '!Y-m-d',
                $date
            );

            if (
                !$preferred ||
                $preferred->format('Y-m-d') !== $date ||
                $preferred < new DateTime('today')
            ) {
                throw new InvalidArgumentException(
                    'Invalid preferred training date.'
                );
            }
        }

        $this->beginTransaction();

        try {
            $user = $this->fetchOne(
                "SELECT id FROM users
                 WHERE id = ?
                 AND status = 'active'
                 FOR UPDATE",
                'i',
                [$userId]
            );

            if (!$user) {
                throw new RuntimeException(
                    'An active account is required.'
                );
            }

            $program = $this->lockProgram(
                $trainingId
            );

            if (
                !$program ||
                !(int) $program['is_active']
            ) {
                throw new RuntimeException(
                    'Training programme is unavailable.'
                );
            }

            if (
                $program['capacity'] !== null &&
                $this->countEnrolled($trainingId) >=
                    (int) $program['capacity']
            ) {
                throw new RuntimeException(
                    'Training programme is full.'
                );
            }

            if ($petId !== null) {
                $pet = $this->fetchOne(
                    "SELECT id FROM pet_profiles
                     WHERE id = ?
                     AND user_id = ?
                     FOR UPDATE",
                    'ii',
                    [$petId, $userId]
                );

                if (!$pet) {
                    throw new RuntimeException(
                        'Invalid pet profile.'
                    );
                }
            }

            // Prevent duplicate active enrolments
            $existing = $this->fetchOne(
                "SELECT id FROM training_enrollments

                 WHERE user_id = ?
                 AND training_id = ?
                 AND pet_profile_id <=> ?

                 AND status IN (
                     'pending',
                     'confirmed',
                     'in_progress'
                 )

                 LIMIT 1",
                'iii',
                [$userId, $trainingId, $petId]
            );

            if ($existing) {
                throw new RuntimeException(
                    'An active enrolment already exists.'
                );
            }

            $sql = "INSERT INTO training_enrollments
                    (
                        training_id,
                        user_id,
                        pet_profile_id,
                        preferred_date,
                        agreed_price,
                        customer_notes,
                        status
                    )
                    VALUES (
                        ?, ?, ?, ?, ?, ?, 'pending'
                    )";

            $id = $this->insert(
                $sql,
                'iiisss',
                [
                    $trainingId,
                    $userId,
                    $petId,
                    $date,
                    $program['price'],
                    $data['customer_notes'] ?? null
                ]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve enrolment details
    public function findEnrollment($id)
    {
        $sql = "SELECT te.*,
                       tp.title AS training_title,
                       tp.mode,
                       tp.location,
                       tp.duration_minutes,
                       tp.number_of_sessions,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       p.name AS pet_name,
                       instructor.name AS instructor_name

                FROM training_enrollments te

                INNER JOIN training_programs tp
                    ON te.training_id = tp.id

                INNER JOIN users u
                    ON te.user_id = u.id

                LEFT JOIN pet_profiles p
                    ON te.pet_profile_id = p.id

                LEFT JOIN users instructor
                    ON tp.instructor_id = instructor.id

                WHERE te.id = ?";

        return $this->fetchOne(
            $sql,
            'i',
            [$id]
        );
    }

    // Retrieve customer-owned enrolment
    public function findCustomerEnrollment(
        $userId,
        $enrollmentId
    ) {
        $record = $this->findEnrollment(
            $enrollmentId
        );

        if (
            !$record ||
            (int) $record['user_id'] !== (int) $userId
        ) {
            return null;
        }

        unset($record['admin_notes']);

        if (!in_array(
            $record['status'],
            ['confirmed', 'in_progress'],
            true
        )) {
            $record['meeting_link'] = null;
        }

        return $record;
    }

    // Retrieve customer's training history
    public function getEnrollmentsByUser($userId)
    {
        $sql = "SELECT te.id,
                       te.training_id,
                       te.preferred_date,
                       te.confirmed_date,
                       te.confirmed_time,
                       te.agreed_price,
                       te.customer_notes,
                       te.status,
                       te.created_at,
                       te.completed_at,

                       CASE
                           WHEN te.status IN (
                               'confirmed',
                               'in_progress'
                           )
                           THEN te.meeting_link
                           ELSE NULL
                       END AS meeting_link,

                       tp.title AS training_title,
                       tp.mode,
                       tp.image,
                       tp.location,
                       p.name AS pet_name

                FROM training_enrollments te

                INNER JOIN training_programs tp
                    ON te.training_id = tp.id

                LEFT JOIN pet_profiles p
                    ON te.pet_profile_id = p.id

                WHERE te.user_id = ?

                ORDER BY te.created_at DESC,
                         te.id DESC";

        return $this->fetchAll(
            $sql,
            'i',
            [$userId]
        );
    }

    // Confirm a training enrolment
    public function confirmEnrollment(
        $enrollmentId,
        $data
    ) {
        $date = $data['confirmed_date'];
        $time = $data['confirmed_time'];

        $schedule = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time
        );

        if (
            !$schedule ||
            $schedule->format('Y-m-d H:i')
                !== $date . ' ' . $time ||
            $schedule <= new DateTime()
        ) {
            throw new InvalidArgumentException(
                'A valid future training schedule is required.'
            );
        }

        $record = $this->findEnrollment(
            $enrollmentId
        );

        if (!$record) {
            throw new RuntimeException(
                'Enrolment not found.'
            );
        }

        $this->beginTransaction();

        try {
            // Serialize confirmation by programme
            $program = $this->lockProgram(
                $record['training_id']
            );

            $enrollment = $this->fetchOne(
                "SELECT * FROM training_enrollments
                 WHERE id = ? FOR UPDATE",
                'i',
                [$enrollmentId]
            );

            if (
                !$program ||
                !(int) $program['is_active'] ||
                !$enrollment ||
                $enrollment['status'] !== 'pending'
            ) {
                throw new RuntimeException(
                    'Enrolment cannot be confirmed.'
                );
            }

            if (
                $program['capacity'] !== null &&
                $this->countEnrolled(
                    $program['id'],
                    $enrollmentId
                ) >= (int) $program['capacity']
            ) {
                throw new RuntimeException(
                    'Training programme is full.'
                );
            }

            $meetingLink =
                $data['meeting_link'] ?? null;

            // Validate meeting URL
            if (!empty($meetingLink)) {
                if (
                    !filter_var(
                        $meetingLink,
                        FILTER_VALIDATE_URL
                    ) ||
                    parse_url(
                        $meetingLink,
                        PHP_URL_SCHEME
                    ) !== 'https'
                ) {
                    throw new InvalidArgumentException(
                        'A valid HTTPS meeting link is required.'
                    );
                }
            }

            if (
                $program['mode'] === 'online' &&
                empty($meetingLink)
            ) {
                throw new RuntimeException(
                    'Online training requires a meeting link.'
                );
            }

            $price = $data['agreed_price']
                ?? $enrollment['agreed_price'];

            if (
                (!is_string($price) && !is_int($price)) ||
                !preg_match(
                    '/^\d{1,10}(\.\d{1,2})?$/',
                    (string) $price
                )
            ) {
                throw new InvalidArgumentException(
                    'Invalid training price.'
                );
            }

            $affected = $this->modify(
                "UPDATE training_enrollments

                 SET confirmed_date = ?,
                     confirmed_time = ?,
                     meeting_link = ?,
                     agreed_price = ?,
                     admin_notes = ?,
                     status = 'confirmed'

                 WHERE id = ?
                 AND status = 'pending'",
                'sssssi',
                [
                    $date,
                    $time,
                    $meetingLink,
                    $price,
                    $data['admin_notes'] ?? null,
                    $enrollmentId
                ]
            );

            if ($affected !== 1) {
                throw new RuntimeException(
                    'Enrolment confirmation failed.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Decline pending enrolment
    public function declineEnrollment(
        $enrollmentId,
        $notes
    ) {
        return $this->modify(
            "UPDATE training_enrollments

             SET status = 'declined',
                 admin_notes = ?

             WHERE id = ?
             AND status = 'pending'",
            'si',
            [$notes, $enrollmentId]
        ) === 1;
    }

    // Customer cancels their own enrolment
    public function cancelByCustomer(
        $userId,
        $enrollmentId
    ) {
        return $this->modify(
            "UPDATE training_enrollments

             SET status = 'cancelled',
                 meeting_link = NULL

             WHERE id = ?
             AND user_id = ?

             AND (
                 status = 'pending'
                 OR (
                     status = 'confirmed'
                     AND TIMESTAMP(
                         confirmed_date,
                         confirmed_time
                     ) > NOW()
                 )
             )",
            'ii',
            [$enrollmentId, $userId]
        ) === 1;
    }

    // Staff cancels enrolment
    public function cancelByStaff(
        $enrollmentId,
        $notes = null
    ) {
        return $this->modify(
            "UPDATE training_enrollments

             SET status = 'cancelled',
                 admin_notes = ?,
                 meeting_link = NULL

             WHERE id = ?

             AND status IN (
                 'pending',
                 'confirmed',
                 'in_progress'
             )",
            'si',
            [$notes, $enrollmentId]
        ) === 1;
    }

    // Mark training as started
    public function startEnrollment($enrollmentId)
    {
        return $this->modify(
            "UPDATE training_enrollments

             SET status = 'in_progress'

             WHERE id = ?
             AND status = 'confirmed'

             AND TIMESTAMP(
                 confirmed_date,
                 confirmed_time
             ) <= NOW()",
            'i',
            [$enrollmentId]
        ) === 1;
    }

    // Mark training as completed
    public function completeEnrollment(
        $enrollmentId,
        $notes = null
    ) {
        return $this->modify(
            "UPDATE training_enrollments

             SET status = 'completed',
                 admin_notes = ?,
                 completed_at = NOW(),
                 meeting_link = NULL

             WHERE id = ?
             AND status = 'in_progress'",
            'si',
            [$notes, $enrollmentId]
        ) === 1;
    }

    // Retrieve enrolments for admin
    public function getAllEnrollments(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT te.*,
                       tp.title AS training_title,
                       tp.mode,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       p.name AS pet_name

                FROM training_enrollments te

                INNER JOIN training_programs tp
                    ON te.training_id = tp.id

                INNER JOIN users u
                    ON te.user_id = u.id

                LEFT JOIN pet_profiles p
                    ON te.pet_profile_id = p.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND te.status = ?";
            $types .= 's';
            $params[] = $filters['status'];
        }

        if (!empty($filters['training_id'])) {
            $sql .= " AND te.training_id = ?";
            $types .= 'i';
            $params[] = $filters['training_id'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $sql .= " AND (
                u.name LIKE ?
                OR u.email LIKE ?
                OR tp.title LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY te.created_at DESC,
                           te.id DESC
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

    // ==========================================
    // PET-CARE TIPS
    // ==========================================

    // Create educational article or video
    public function createTip($data)
    {
        $sql = "INSERT INTO pet_care_tips
                (
                    title,
                    slug,
                    category,
                    species,
                    short_description,
                    content,
                    thumbnail,
                    video_path,
                    duration_seconds,
                    author_id,
                    is_featured,
                    is_published
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'ssssssssiiii',
            [
                $data['title'],
                $data['slug'],
                $data['category'] ?? null,
                $data['species'] ?? null,
                $data['short_description'] ?? null,
                $data['content'] ?? null,
                $data['thumbnail'] ?? null,
                $data['video_path'] ?? null,
                $data['duration_seconds'] ?? null,
                $data['author_id'] ?? null,
                $data['is_featured'] ?? 0,
                $data['is_published'] ?? 0
            ]
        );
    }

    // Retrieve tip by ID
    public function findTip($id)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_care_tips
             WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve published tip
    public function findPublicTip($slug)
    {
        return $this->fetchOne(
            "SELECT pct.*,
                    u.name AS author_name

             FROM pet_care_tips pct

             LEFT JOIN users u
                 ON pct.author_id = u.id

             WHERE pct.slug = ?
             AND pct.is_published = 1",
            's',
            [$slug]
        );
    }

    // Retrieve published pet-care tips
    public function getTips(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $sql = "SELECT pct.*,
                       u.name AS author_name

                FROM pet_care_tips pct

                LEFT JOIN users u
                    ON pct.author_id = u.id

                WHERE pct.is_published = 1";

        $types = '';
        $params = [];

        if (!empty($filters['category'])) {
            $sql .= " AND pct.category = ?";
            $types .= 's';
            $params[] = $filters['category'];
        }

        if (!empty($filters['species'])) {
            $sql .= " AND pct.species LIKE ?";
            $types .= 's';

            $params[] =
                '%' . $filters['species'] . '%';
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $sql .= " AND (
                pct.title LIKE ?
                OR pct.short_description LIKE ?
                OR pct.content LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['featured'])) {
            $sql .= " AND pct.is_featured = 1";
        }

        if (!empty($filters['video_only'])) {
            $sql .= " AND pct.video_path IS NOT NULL
                      AND pct.video_path != ''";
        }

        $sql .= " ORDER BY pct.is_featured DESC,
                           pct.created_at DESC,
                           pct.id DESC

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

    // Retrieve homepage pet-care videos
    public function getFeaturedVideos($limit = 6)
    {
        return $this->getTips(
            [
                'featured' => true,
                'video_only' => true
            ],
            $limit
        );
    }

    // Retrieve all educational content for admin
    public function getAllTips(
        $limit = 20,
        $offset = 0
    ) {
        return $this->fetchAll(
            "SELECT pct.*,
                    u.name AS author_name

             FROM pet_care_tips pct

             LEFT JOIN users u
                 ON pct.author_id = u.id

             ORDER BY pct.created_at DESC,
                      pct.id DESC

             LIMIT ? OFFSET ?",
            'ii',
            [
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );
    }

    // Update educational content
    // Edited content must be reviewed before republication
    public function updateTip($id, $data)
    {
        $sql = "UPDATE pet_care_tips

                SET title = ?,
                    slug = ?,
                    category = ?,
                    species = ?,
                    short_description = ?,
                    content = ?,
                    is_featured = ?,
                    is_published = 0

                WHERE id = ?";

        return $this->modify(
            $sql,
            'ssssssii',
            [
                $data['title'],
                $data['slug'],
                $data['category'] ?? null,
                $data['species'] ?? null,
                $data['short_description'] ?? null,
                $data['content'] ?? null,
                $data['is_featured'] ?? 0,
                $id
            ]
        );
    }

    // Update tip image or video
    public function updateTipMedia(
        $id,
        $thumbnail,
        $videoPath,
        $durationSeconds = null
    ) {
        return $this->modify(
            "UPDATE pet_care_tips

             SET thumbnail = ?,
                 video_path = ?,
                 duration_seconds = ?,
                 is_published = 0

             WHERE id = ?",
            'ssii',
            [
                $thumbnail,
                $videoPath,
                $durationSeconds,
                $id
            ]
        );
    }

    // Publish or unpublish educational content
    public function publishTip($id, $published = true)
    {
        return $this->modify(
            "UPDATE pet_care_tips
             SET is_published = ?
             WHERE id = ?",
            'ii',
            [$published ? 1 : 0, $id]
        );
    }

    // Feature educational content on homepage
    public function setTipFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE pet_care_tips
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // Delete unpublished educational content
    public function deleteTip($id)
    {
        return $this->modify(
            "DELETE FROM pet_care_tips
             WHERE id = ?
             AND is_published = 0",
            'i',
            [$id]
        ) === 1;
    }

    // ==========================================
    // TRAINING STATISTICS
    // ==========================================

    public function getStatistics()
    {
        $programs = $this->fetchOne(
            "SELECT COUNT(*) AS total_programs,

                COALESCE(SUM(
                    is_active = 1
                ), 0) AS active_programs

             FROM training_programs"
        );

        $enrollments = $this->fetchOne(
            "SELECT COUNT(*) AS total_enrollments,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_enrollments,

                COALESCE(SUM(
                    status = 'confirmed'
                ), 0) AS confirmed_enrollments,

                COALESCE(SUM(
                    status = 'in_progress'
                ), 0) AS active_enrollments,

                COALESCE(SUM(
                    status = 'completed'
                ), 0) AS completed_enrollments,

                COALESCE(SUM(
                    status = 'cancelled'
                ), 0) AS cancelled_enrollments,

                COALESCE(SUM(
                    CASE
                        WHEN status = 'completed'
                        THEN agreed_price
                        ELSE 0
                    END
                ), 0) AS completed_training_value

             FROM training_enrollments"
        );

        $tips = $this->fetchOne(
            "SELECT COUNT(*) AS total_tips,

                COALESCE(SUM(
                    is_published = 1
                ), 0) AS published_tips

             FROM pet_care_tips"
        );

        return array_merge(
            $programs,
            $enrollments,
            $tips
        );
    }
}
