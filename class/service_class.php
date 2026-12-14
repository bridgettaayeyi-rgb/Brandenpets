<?php

require_once __DIR__ . '/../core/base_class.php';

class ServiceClass extends BaseClass
{
    // Create a service
    public function create($data)
    {
        $sql = "INSERT INTO services
                (
                    name,
                    slug,
                    category,
                    short_description,
                    description,
                    suitable_species,
                    price,
                    duration_minutes,
                    price_type,
                    requirements,
                    preparation_instructions,
                    image,
                    video,
                    is_featured,
                    is_active
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'sssssssisssssii',
            [
                $data['name'],
                $data['slug'],
                $data['category'] ?? null,
                $data['short_description'] ?? null,
                $data['description'] ?? null,
                $data['suitable_species'] ?? null,
                $data['price'] ?? null,
                $data['duration_minutes'] ?? null,
                $data['price_type'] ?? 'fixed',
                $data['requirements'] ?? null,
                $data['preparation_instructions'] ?? null,
                $data['image'] ?? null,
                $data['video'] ?? null,
                $data['is_featured'] ?? 0,
                $data['is_active'] ?? 0
            ]
        );
    }

    // Retrieve a service by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM services WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve an active service
    public function findPublic($id)
    {
        return $this->fetchOne(
            "SELECT * FROM services
             WHERE id = ?
             AND is_active = 1",
            'i',
            [$id]
        );
    }

    // Retrieve a service using its URL slug
    public function findBySlug($slug)
    {
        return $this->fetchOne(
            "SELECT * FROM services
             WHERE slug = ?
             AND is_active = 1",
            's',
            [$slug]
        );
    }

    // Check whether a slug already exists
    public function slugExists($slug, $excludeId = null)
    {
        $sql = "SELECT id FROM services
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

    // Lock service during booking operations
    public function lockService($id)
    {
        return $this->fetchOne(
            "SELECT * FROM services
             WHERE id = ? FOR UPDATE",
            'i',
            [$id]
        );
    }

    // Build reusable service filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ['is_active = 1'];

        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                name LIKE ?
                OR category LIKE ?
                OR description LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['category'])) {
            $conditions[] = 'category = ?';
            $types .= 's';
            $params[] = $filters['category'];
        }

        if (!empty($filters['species'])) {
            $conditions[] = 'suitable_species LIKE ?';
            $types .= 's';

            $params[] =
                '%' . $filters['species'] . '%';
        }

        if (!empty($filters['featured'])) {
            $conditions[] = 'is_featured = 1';
        }

        if (
            $admin &&
            isset($filters['is_active']) &&
            $filters['is_active'] !== ''
        ) {
            $conditions[] = 'is_active = ?';
            $types .= 'i';
            $params[] = (int) $filters['is_active'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve public services
    public function getServices(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT * FROM services
                WHERE " . $query['where'] . "
                ORDER BY is_featured DESC,
                         name ASC, id ASC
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

    // Count public services
    public function countServices($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM services
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve homepage featured services
    public function getFeatured($limit = 6)
    {
        return $this->getServices(
            ['featured' => true],
            $limit
        );
    }

    // Retrieve service categories
    public function getCategories()
    {
        $records = $this->fetchAll(
            "SELECT DISTINCT category
             FROM services
             WHERE is_active = 1
             AND category IS NOT NULL
             AND category != ''
             ORDER BY category ASC"
        );

        return array_column($records, 'category');
    }

    // Retrieve services for admin
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters(
            $filters,
            true
        );

        $sql = "SELECT * FROM services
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

    // Update service information
    public function update($id, $data)
    {
        $sql = "UPDATE services
                SET name = ?,
                    slug = ?,
                    category = ?,
                    short_description = ?,
                    description = ?,
                    suitable_species = ?,
                    price = ?,
                    duration_minutes = ?,
                    price_type = ?,
                    requirements = ?,
                    preparation_instructions = ?,
                    is_featured = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'sssssssisssii',
            [
                $data['name'],
                $data['slug'],
                $data['category'] ?? null,
                $data['short_description'] ?? null,
                $data['description'] ?? null,
                $data['suitable_species'] ?? null,
                $data['price'] ?? null,
                $data['duration_minutes'] ?? null,
                $data['price_type'] ?? 'fixed',
                $data['requirements'] ?? null,
                $data['preparation_instructions'] ?? null,
                $data['is_featured'] ?? 0,
                $id
            ]
        );
    }

    // Update service media
    public function updateMedia($id, $image, $video = null)
    {
        return $this->modify(
            "UPDATE services
             SET image = ?, video = ?
             WHERE id = ?",
            'ssi',
            [$image, $video, $id]
        );
    }

    // Publish or deactivate a service
    public function setActive($id, $active)
    {
        return $this->modify(
            "UPDATE services
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$active ? 1 : 0, $id]
        );
    }

    public function setFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE services
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // ==========================================
    // SERVICE AVAILABILITY
    // ==========================================

    // Create an available appointment slot
    public function createAvailability(
        $serviceId,
        $data
    ) {
        $date = $data['available_date'];
        $start = $data['start_time'];
        $end = $data['end_time'];
        $capacity = $data['capacity'] ?? 1;
        $staffId = $data['staff_id'] ?? null;

        $startDate = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $start
        );

        $endDate = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $end
        );

        if (
            !$startDate ||
            !$endDate ||
            $startDate->format('Y-m-d H:i')
                !== $date . ' ' . $start ||
            $endDate->format('Y-m-d H:i')
                !== $date . ' ' . $end ||
            $startDate <= new DateTime() ||
            $endDate <= $startDate ||
            filter_var(
                $capacity,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Invalid availability date, time or capacity.'
            );
        }

        $this->beginTransaction();

        try {
            $service = $this->lockService($serviceId);

            if (!$service) {
                throw new RuntimeException(
                    'Service not found.'
                );
            }

            $minutes = (
                $endDate->getTimestamp() -
                $startDate->getTimestamp()
            ) / 60;

            if (
                !empty($service['duration_minutes']) &&
                $minutes < $service['duration_minutes']
            ) {
                throw new RuntimeException(
                    'Slot is shorter than service duration.'
                );
            }

            if ($staffId !== null) {
                $staff = $this->fetchOne(
                    "SELECT id FROM users
                     WHERE id = ?
                     AND status = 'active'
                     AND role IN (
                         'staff',
                         'admin',
                         'super_admin'
                     )
                     FOR UPDATE",
                    'i',
                    [$staffId]
                );

                if (!$staff) {
                    throw new RuntimeException(
                        'Invalid staff member.'
                    );
                }

                // One staff member per appointment
                if ((int) $capacity !== 1) {
                    throw new RuntimeException(
                        'Staff-specific slots must have capacity one.'
                    );
                }

                // Prevent overlapping staff schedules
                $overlap = $this->fetchOne(
                    "SELECT id FROM service_availability
                     WHERE staff_id = ?
                     AND available_date = ?
                     AND is_available = 1
                     AND start_time < ?
                     AND end_time > ?
                     LIMIT 1",
                    'isss',
                    [$staffId, $date, $end, $start]
                );

                if ($overlap) {
                    throw new RuntimeException(
                        'Staff member already has an overlapping slot.'
                    );
                }
            } else {
                // Prevent duplicate or overlapping pooled slots
                $overlap = $this->fetchOne(
                    "SELECT id FROM service_availability
                     WHERE service_id = ?
                     AND staff_id IS NULL
                     AND available_date = ?
                     AND is_available = 1
                     AND start_time < ?
                     AND end_time > ?
                     LIMIT 1",
                    'isss',
                    [$serviceId, $date, $end, $start]
                );

                if ($overlap) {
                    throw new RuntimeException(
                        'An overlapping availability slot exists.'
                    );
                }
            }

            $id = $this->insert(
                "INSERT INTO service_availability
                 (
                     service_id,
                     staff_id,
                     available_date,
                     start_time,
                     end_time,
                     capacity,
                     is_available
                 )
                 VALUES (?, ?, ?, ?, ?, ?, 1)",
                'iisssi',
                [
                    $serviceId,
                    $staffId,
                    $date,
                    $start,
                    $end,
                    $capacity
                ]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve availability by ID
    public function findAvailability($id)
    {
        return $this->fetchOne(
            "SELECT * FROM service_availability
             WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Lock an availability slot
    public function lockAvailability($id)
    {
        return $this->fetchOne(
            "SELECT * FROM service_availability
             WHERE id = ? FOR UPDATE",
            'i',
            [$id]
        );
    }

    // Count occupied appointment places
    public function countBookedPlaces(
        $availabilityId,
        $excludeAppointmentId = null
    ) {
        $sql = "SELECT COUNT(*) AS total
                FROM appointments
                WHERE availability_id = ?
                AND status IN (
                    'confirmed',
                    'reschedule_requested',
                    'completed',
                    'no_show'
                )";

        $types = 'i';
        $params = [$availabilityId];

        if ($excludeAppointmentId !== null) {
            $sql .= " AND id != ?";
            $types .= 'i';
            $params[] = $excludeAppointmentId;
        }

        $result = $this->fetchOne(
            $sql,
            $types,
            $params
        );

        return (int) $result['total'];
    }

    // Retrieve available future appointment slots
    public function getAvailability(
        $serviceId,
        $date = null
    ) {
        $sql = "SELECT sa.*,
                       u.name AS staff_name,

                       sa.capacity - (
                           SELECT COUNT(*)
                           FROM appointments a
                           WHERE a.availability_id = sa.id
                           AND a.status IN (
                               'confirmed',
                               'reschedule_requested',
                               'completed',
                               'no_show'
                           )
                       ) AS remaining_places

                FROM service_availability sa

                INNER JOIN services s
                    ON sa.service_id = s.id

                LEFT JOIN users u
                    ON sa.staff_id = u.id

                WHERE sa.service_id = ?
                AND sa.is_available = 1
                AND s.is_active = 1

                AND (
                    sa.staff_id IS NULL
                    OR (
                        u.status = 'active'
                        AND u.role IN (
                            'staff',
                            'admin',
                            'super_admin'
                        )
                    )
                )

                AND TIMESTAMP(
                    sa.available_date,
                    sa.start_time
                ) > NOW()";

        $types = 'i';
        $params = [$serviceId];

        if ($date !== null) {
            $sql .= " AND sa.available_date = ?";
            $types .= 's';
            $params[] = $date;
        }

        $sql .= " HAVING remaining_places > 0
                  ORDER BY available_date ASC,
                           start_time ASC
                  LIMIT 200";

        return $this->fetchAll(
            $sql,
            $types,
            $params
        );
    }

    // Retrieve availability records for admin
    public function getAllAvailability($serviceId)
    {
        return $this->fetchAll(
            "SELECT sa.*,
                    u.name AS staff_name

             FROM service_availability sa

             LEFT JOIN users u
                 ON sa.staff_id = u.id

             WHERE sa.service_id = ?

             ORDER BY sa.available_date DESC,
                      sa.start_time ASC",
            'i',
            [$serviceId]
        );
    }

    // Close an unused availability slot
    public function closeAvailability($id)
    {
        $this->beginTransaction();

        try {
            $slot = $this->lockAvailability($id);

            if (!$slot) {
                throw new RuntimeException(
                    'Availability slot not found.'
                );
            }

            if ($this->countBookedPlaces($id) > 0) {
                throw new RuntimeException(
                    'Resolve existing appointments first.'
                );
            }

            $this->modify(
                "UPDATE service_availability
                 SET is_available = 0
                 WHERE id = ?",
                'i',
                [$id]
            );

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Service statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_services,

                COALESCE(SUM(
                    is_active = 1
                ), 0) AS active_services,

                COALESCE(SUM(
                    is_active = 0
                ), 0) AS inactive_services,

                COALESCE(SUM(
                    is_featured = 1
                    AND is_active = 1
                ), 0) AS featured_services

             FROM services"
        );
    }
}
