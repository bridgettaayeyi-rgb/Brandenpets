<?php

require_once __DIR__ . '/../core/base_class.php';
require_once __DIR__ . '/service_class.php';
require_once __DIR__ . '/pet_profile_class.php';

class AppointmentClass extends BaseClass
{
    // Generate a unique appointment number
    public function generateAppointmentNumber()
    {
        return 'PL-APT-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(8)));
    }

    // Validate a future appointment date and time
    private function validateSchedule($date, $time)
    {
        $value = $date . ' ' . $time;

        $schedule = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $value
        );

        if (
            !$schedule ||
            $schedule->format('Y-m-d H:i') !== $value ||
            $schedule <= new DateTime()
        ) {
            throw new InvalidArgumentException(
                'A valid future appointment time is required.'
            );
        }

        return $schedule;
    }

    // Validate a non-negative monetary amount
    private function validatePrice($price)
    {
        if (
            (!is_string($price) && !is_int($price)) ||
            !preg_match(
                '/^\d{1,10}(\.\d{1,2})?$/',
                (string) $price
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid service price.'
            );
        }
    }

    // Submit a new appointment request
    public function create($userId, $data)
    {
        $serviceId = $data['service_id'];
        $petId = $data['pet_profile_id'] ?? null;
        $availabilityId = $data['availability_id'] ?? null;

        $date = $data['preferred_date'];
        $time = $data['preferred_time'];

        $this->validateSchedule($date, $time);

        $services = new ServiceClass();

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

            $service = $services->lockService(
                $serviceId
            );

            if (
                !$service ||
                !(int) $service['is_active']
            ) {
                throw new RuntimeException(
                    'Service is unavailable.'
                );
            }

            // Validate ownership of selected pet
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

            // Validate requested availability
            if ($availabilityId !== null) {
                $slot = $services->lockAvailability(
                    $availabilityId
                );

                if (
                    !$slot ||
                    !(int) $slot['is_available'] ||
                    (int) $slot['service_id']
                        !== (int) $serviceId ||
                    $slot['available_date'] !== $date ||
                    substr($slot['start_time'], 0, 5)
                        !== $time
                ) {
                    throw new RuntimeException(
                        'Invalid appointment slot.'
                    );
                }

                if (
                    $services->countBookedPlaces(
                        $availabilityId
                    ) >= (int) $slot['capacity']
                ) {
                    throw new RuntimeException(
                        'This appointment slot is full.'
                    );
                }
            }

            // Prevent duplicate active booking requests
            $existing = $this->fetchOne(
                "SELECT id FROM appointments
                 WHERE user_id = ?
                 AND service_id = ?
                 AND pet_profile_id <=> ?
                 AND preferred_date = ?
                 AND preferred_time = ?
                 AND status IN (
                     'pending',
                     'confirmed',
                     'reschedule_requested'
                 )
                 LIMIT 1",
                'iiiss',
                [
                    $userId,
                    $serviceId,
                    $petId,
                    $date,
                    $time
                ]
            );

            if ($existing) {
                throw new RuntimeException(
                    'A matching appointment already exists.'
                );
            }

            // Fixed and free services have known prices
            $quotedPrice = null;

            if ($service['price_type'] === 'fixed') {
                $quotedPrice = $service['price'];
                $this->validatePrice($quotedPrice);
            }

            if ($service['price_type'] === 'free') {
                $quotedPrice = '0.00';
            }

            $sql = "INSERT INTO appointments
                    (
                        appointment_number,
                        user_id,
                        service_id,
                        pet_profile_id,
                        availability_id,
                        preferred_date,
                        preferred_time,
                        quoted_price,
                        customer_notes,
                        status
                    )
                    VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        'pending'
                    )";

            $id = $this->insert(
                $sql,
                'siiiissss',
                [
                    $this->generateAppointmentNumber(),
                    $userId,
                    $serviceId,
                    $petId,
                    $availabilityId,
                    $date,
                    $time,
                    $quotedPrice,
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

    // Retrieve appointment details
    public function findById($id)
    {
        $sql = "SELECT a.*,
                       s.name AS service_name,
                       s.price_type,
                       s.duration_minutes,
                       p.name AS pet_name,
                       p.species AS pet_species,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       u.phone AS customer_phone,
                       staff.name AS staff_name

                FROM appointments a

                INNER JOIN services s
                    ON a.service_id = s.id

                INNER JOIN users u
                    ON a.user_id = u.id

                LEFT JOIN pet_profiles p
                    ON a.pet_profile_id = p.id

                LEFT JOIN users staff
                    ON a.assigned_staff_id = staff.id

                WHERE a.id = ?";

        return $this->fetchOne(
            $sql,
            'i',
            [$id]
        );
    }

    // Lock an appointment during updates
    public function lockAppointment($id)
    {
        return $this->fetchOne(
            "SELECT * FROM appointments
             WHERE id = ? FOR UPDATE",
            'i',
            [$id]
        );
    }

    // Retrieve a customer's own appointment
    public function findCustomerAppointment(
        $userId,
        $appointmentId
    ) {
        $record = $this->findById($appointmentId);

        if (
            !$record ||
            (int) $record['user_id'] !== (int) $userId
        ) {
            return null;
        }

        unset($record['staff_notes']);

        return $record;
    }

    // Retrieve customer appointment by reference
    public function findByNumber(
        $userId,
        $appointmentNumber
    ) {
        $record = $this->fetchOne(
            "SELECT id FROM appointments
             WHERE user_id = ?
             AND appointment_number = ?",
            'is',
            [$userId, $appointmentNumber]
        );

        return $record
            ? $this->findCustomerAppointment(
                $userId,
                $record['id']
            )
            : null;
    }

    // Retrieve customer's appointments
    public function getByUser(
        $userId,
        $status = '',
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT a.id,
                       a.appointment_number,
                       a.preferred_date,
                       a.preferred_time,
                       a.confirmed_date,
                       a.confirmed_time,
                       a.confirmed_duration_minutes,
                       a.quoted_price,
                       a.final_price,
                       a.customer_notes,
                       a.cancellation_reason,
                       a.status,
                       a.created_at,
                       s.name AS service_name,
                       s.image AS service_image,
                       p.name AS pet_name,
                       staff.name AS staff_name

                FROM appointments a

                INNER JOIN services s
                    ON a.service_id = s.id

                LEFT JOIN pet_profiles p
                    ON a.pet_profile_id = p.id

                LEFT JOIN users staff
                    ON a.assigned_staff_id = staff.id

                WHERE a.user_id = ?";

        $types = 'i';
        $params = [$userId];

        if ($status !== '') {
            $sql .= " AND a.status = ?";
            $types .= 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY a.created_at DESC, a.id DESC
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

    // Retrieve upcoming confirmed appointments
    public function getUpcoming($userId)
    {
        return $this->fetchAll(
            "SELECT a.id,
                    a.appointment_number,
                    a.confirmed_date,
                    a.confirmed_time,
                    a.confirmed_duration_minutes,
                    a.quoted_price,
                    a.status,
                    s.name AS service_name,
                    p.name AS pet_name

             FROM appointments a

             INNER JOIN services s
                 ON a.service_id = s.id

             LEFT JOIN pet_profiles p
                 ON a.pet_profile_id = p.id

             WHERE a.user_id = ?

             AND a.status IN (
                 'confirmed',
                 'reschedule_requested'
             )

             AND TIMESTAMP(
                 a.confirmed_date,
                 a.confirmed_time
             ) > NOW()

             ORDER BY a.confirmed_date ASC,
                      a.confirmed_time ASC",
            'i',
            [$userId]
        );
    }

    // ==========================================
    // APPOINTMENT CONFIRMATION
    // ==========================================

    // Confirm or reschedule an appointment
    public function confirm(
        $appointmentId,
        $availabilityId,
        $data = []
    ) {
        $services = new ServiceClass();

        $this->beginTransaction();

        try {
            $appointment = $this->lockAppointment(
                $appointmentId
            );

            if (
                !$appointment ||
                !in_array(
                    $appointment['status'],
                    ['pending', 'reschedule_requested'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Appointment cannot be confirmed.'
                );
            }

            $service = $services->lockService(
                $appointment['service_id']
            );

            if (
                !$service ||
                !(int) $service['is_active']
            ) {
                throw new RuntimeException(
                    'Service is unavailable.'
                );
            }

            $slot = $services->lockAvailability(
                $availabilityId
            );

            if (
                !$slot ||
                !(int) $slot['is_available'] ||
                (int) $slot['service_id'] !==
                    (int) $appointment['service_id']
            ) {
                throw new RuntimeException(
                    'Invalid availability slot.'
                );
            }

            $date = $slot['available_date'];
            $time = substr($slot['start_time'], 0, 5);

            $start = $this->validateSchedule(
                $date,
                $time
            );

            // Prevent overbooking
            $booked = $services->countBookedPlaces(
                $availabilityId,
                $appointmentId
            );

            if ($booked >= (int) $slot['capacity']) {
                throw new RuntimeException(
                    'Appointment slot is fully booked.'
                );
            }

            // Determine confirmed service duration
            $duration = $data['duration_minutes']
                ?? $service['duration_minutes'];

            if (
                filter_var(
                    $duration,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                ) === false
            ) {
                throw new RuntimeException(
                    'A valid service duration is required.'
                );
            }

            $duration = (int) $duration;

            $end = clone $start;
            $end->modify('+' . $duration . ' minutes');

            $slotEnd = new DateTime(
                $date . ' ' . $slot['end_time']
            );

            if ($end > $slotEnd) {
                throw new RuntimeException(
                    'Service duration exceeds slot duration.'
                );
            }

            // Determine assigned staff member
            $staffId = $data['staff_id']
                ?? $slot['staff_id'];

            if (
                $slot['staff_id'] !== null &&
                (int) $staffId !==
                    (int) $slot['staff_id']
            ) {
                throw new RuntimeException(
                    'Assigned staff must match the slot.'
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
                        'Invalid assigned staff member.'
                    );
                }

                // Prevent staff double-booking
                $conflict = $this->fetchOne(
                    "SELECT id FROM appointments

                     WHERE assigned_staff_id = ?
                     AND id != ?
                     AND confirmed_date = ?

                     AND status IN (
                         'confirmed',
                         'reschedule_requested',
                         'completed',
                         'no_show'
                     )

                     AND confirmed_time < ?

                     AND ADDTIME(
                         confirmed_time,
                         SEC_TO_TIME(
                             confirmed_duration_minutes * 60
                         )
                     ) > ?

                     LIMIT 1",
                    'iisss',
                    [
                        $staffId,
                        $appointmentId,
                        $date,
                        $end->format('H:i:s'),
                        $time
                    ]
                );

                if ($conflict) {
                    throw new RuntimeException(
                        'Staff member has another appointment.'
                    );
                }
            }

            // Determine the confirmed quoted price
            if ($service['price_type'] === 'free') {
                $price = '0.00';

            } elseif (
                $service['price_type'] === 'fixed'
            ) {
                $price = $appointment['quoted_price']
                    ?? $service['price'];

            } else {
                $price = $data['quoted_price'] ?? null;
            }

            $this->validatePrice($price);

            if (
                $service['price_type'] === 'starting_from' &&
                $service['price'] !== null &&
                (float) $price < (float) $service['price']
            ) {
                throw new RuntimeException(
                    'Quote is below the starting price.'
                );
            }

            $sql = "UPDATE appointments

                    SET availability_id = ?,
                        assigned_staff_id = ?,
                        confirmed_date = ?,
                        confirmed_time = ?,
                        confirmed_duration_minutes = ?,
                        quoted_price = ?,
                        staff_notes = ?,
                        status = 'confirmed',
                        confirmed_at = NOW()

                    WHERE id = ?";

            $affected = $this->modify(
                $sql,
                'iississi',
                [
                    $availabilityId,
                    $staffId,
                    $date,
                    $time,
                    $duration,
                    $price,
                    $data['staff_notes'] ?? null,
                    $appointmentId
                ]
            );

            if ($affected !== 1) {
                throw new RuntimeException(
                    'Appointment confirmation failed.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Customer requests a different date and time
    public function requestReschedule(
        $userId,
        $appointmentId,
        $date,
        $time,
        $notes = null
    ) {
        $this->validateSchedule($date, $time);

        return $this->modify(
            "UPDATE appointments

             SET preferred_date = ?,
                 preferred_time = ?,
                 customer_notes = ?,
                 status = 'reschedule_requested'

             WHERE id = ?
             AND user_id = ?
             AND status IN (
                 'confirmed',
                 'reschedule_requested'
             )

             AND TIMESTAMP(
                 confirmed_date,
                 confirmed_time
             ) > NOW()",
            'sssii',
            [
                $date,
                $time,
                $notes,
                $appointmentId,
                $userId
            ]
        ) === 1;
    }

    // Reject reschedule request but keep original booking
    public function rejectReschedule(
        $appointmentId,
        $notes = null
    ) {
        return $this->modify(
            "UPDATE appointments

             SET status = 'confirmed',
                 preferred_date = confirmed_date,
                 preferred_time = confirmed_time,
                 staff_notes = ?

             WHERE id = ?
             AND status = 'reschedule_requested'
             AND confirmed_date IS NOT NULL",
            'si',
            [$notes, $appointmentId]
        ) === 1;
    }

    // Decline a pending appointment
    public function decline(
        $appointmentId,
        $notes
    ) {
        return $this->modify(
            "UPDATE appointments
             SET status = 'declined',
                 staff_notes = ?
             WHERE id = ?
             AND status = 'pending'",
            'si',
            [$notes, $appointmentId]
        ) === 1;
    }

    // Customer cancels their own appointment
    public function cancelByCustomer(
        $userId,
        $appointmentId,
        $reason
    ) {
        return $this->modify(
            "UPDATE appointments

             SET status = 'cancelled',
                 cancellation_reason = ?

             WHERE id = ?
             AND user_id = ?

             AND (
                 status = 'pending'
                 OR (
                     status IN (
                         'confirmed',
                         'reschedule_requested'
                     )
                     AND TIMESTAMP(
                         confirmed_date,
                         confirmed_time
                     ) > NOW()
                 )
             )",
            'sii',
            [$reason, $appointmentId, $userId]
        ) === 1;
    }

    // Authorized staff cancels an appointment
    public function cancelByStaff(
        $appointmentId,
        $reason
    ) {
        return $this->modify(
            "UPDATE appointments

             SET status = 'cancelled',
                 cancellation_reason = ?

             WHERE id = ?

             AND status IN (
                 'pending',
                 'confirmed',
                 'reschedule_requested'
             )",
            'si',
            [$reason, $appointmentId]
        ) === 1;
    }

    // Mark an appointment as completed
    public function complete(
        $appointmentId,
        $finalPrice = null,
        $notes = null
    ) {
        $this->beginTransaction();

        try {
            $appointment = $this->lockAppointment(
                $appointmentId
            );

            if (
                !$appointment ||
                $appointment['status'] !== 'confirmed'
            ) {
                throw new RuntimeException(
                    'A confirmed appointment is required.'
                );
            }

            $price = $finalPrice
                ?? $appointment['quoted_price'];

            $this->validatePrice($price);

            $affected = $this->modify(
                "UPDATE appointments

                 SET status = 'completed',
                     final_price = ?,
                     staff_notes = ?,
                     completed_at = NOW()

                 WHERE id = ?
                 AND status = 'confirmed'

                 AND TIMESTAMP(
                     confirmed_date,
                     confirmed_time
                 ) <= NOW()",
                'ssi',
                [
                    $price,
                    $notes,
                    $appointmentId
                ]
            );

            if ($affected !== 1) {
                throw new RuntimeException(
                    'Appointment cannot be completed yet.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Mark customer as absent after scheduled service ends
    public function markNoShow(
        $appointmentId,
        $notes = null
    ) {
        return $this->modify(
            "UPDATE appointments

             SET status = 'no_show',
                 staff_notes = ?

             WHERE id = ?
             AND status = 'confirmed'

             AND DATE_ADD(
                 TIMESTAMP(
                     confirmed_date,
                     confirmed_time
                 ),
                 INTERVAL confirmed_duration_minutes MINUTE
             ) <= NOW()",
            'si',
            [$notes, $appointmentId]
        ) === 1;
    }

    // ==========================================
    // ADMIN APPOINTMENT MANAGEMENT
    // ==========================================

    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT a.*,
                       s.name AS service_name,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       u.phone AS customer_phone,
                       p.name AS pet_name,
                       staff.name AS staff_name

                FROM appointments a

                INNER JOIN services s
                    ON a.service_id = s.id

                INNER JOIN users u
                    ON a.user_id = u.id

                LEFT JOIN pet_profiles p
                    ON a.pet_profile_id = p.id

                LEFT JOIN users staff
                    ON a.assigned_staff_id = staff.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $sql .= " AND (
                a.appointment_number LIKE ?
                OR u.name LIKE ?
                OR u.email LIKE ?
                OR s.name LIKE ?
            )";

            $types .= 'ssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['status'])) {
            $sql .= " AND a.status = ?";
            $types .= 's';
            $params[] = $filters['status'];
        }

        if (!empty($filters['service_id'])) {
            $sql .= " AND a.service_id = ?";
            $types .= 'i';
            $params[] = $filters['service_id'];
        }

        if (!empty($filters['staff_id'])) {
            $sql .= " AND a.assigned_staff_id = ?";
            $types .= 'i';
            $params[] = $filters['staff_id'];
        }

        if (!empty($filters['date'])) {
            $sql .= " AND COALESCE(
                a.confirmed_date,
                a.preferred_date
            ) = ?";

            $types .= 's';
            $params[] = $filters['date'];
        }

        $sql .= " ORDER BY a.created_at DESC, a.id DESC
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

    // Retrieve daily staff schedule
    public function getStaffSchedule($staffId, $date)
    {
        return $this->fetchAll(
            "SELECT a.*,
                    s.name AS service_name,
                    p.name AS pet_name,
                    u.name AS customer_name

             FROM appointments a

             INNER JOIN services s
                 ON a.service_id = s.id

             INNER JOIN users u
                 ON a.user_id = u.id

             LEFT JOIN pet_profiles p
                 ON a.pet_profile_id = p.id

             WHERE a.assigned_staff_id = ?
             AND a.confirmed_date = ?

             AND a.status IN (
                 'confirmed',
                 'reschedule_requested',
                 'completed',
                 'no_show'
             )

             ORDER BY a.confirmed_time ASC",
            'is',
            [$staffId, $date]
        );
    }

    // Appointment statistics for admin dashboard
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_appointments,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_appointments,

                COALESCE(SUM(
                    status = 'confirmed'
                ), 0) AS confirmed_appointments,

                COALESCE(SUM(
                    status = 'reschedule_requested'
                ), 0) AS reschedule_requests,

                COALESCE(SUM(
                    status = 'completed'
                ), 0) AS completed_appointments,

                COALESCE(SUM(
                    status = 'cancelled'
                ), 0) AS cancelled_appointments,

                COALESCE(SUM(
                    status = 'declined'
                ), 0) AS declined_appointments,

                COALESCE(SUM(
                    status = 'no_show'
                ), 0) AS no_show_appointments,

                COALESCE(SUM(
                    CASE
                        WHEN status = 'completed'
                        THEN final_price
                        ELSE 0
                    END
                ), 0) AS completed_service_value

             FROM appointments"
        );
    }
}
