<?php
class BookingAction
{
    private $appointments;
    private $services;
    private $pets;

    public function __construct()
    {
        $this->appointments = new AppointmentClass();
        $this->services = new ServiceClass();
        $this->pets = new PetProfileClass();
    }

    private function positiveInteger($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $number === false ? null : $number;
    }

    private function failure($message)
    {
        return [
            'success' => false,
            'message' => $message
        ];
    }

    private function validSchedule($date, $time)
    {
        if (!is_string($date) || !is_string($time)) {
            return false;
        }

        $schedule = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time
        );

        return $schedule !== false
            && $schedule->format('Y-m-d H:i')
                === $date . ' ' . $time
            && $schedule > new DateTimeImmutable();
    }

    private function activeCustomer($userId)
{
    $users = new UserClass();
    $user = $users->findById($userId);

    return $user
        && $user['status'] === 'active'
        && $user['role'] === 'customer';
}

    public function getBookingData($userId, $serviceId)
    {
        $service = $this->services->findPublic(
            $serviceId
        );

        if (!$service) {
            return null;
        }

        $content = new ContentClass();

        return [
            'service' => $service,

            'pets' =>
                $this->pets->getByUser($userId),

            'availability' =>
                $this->services->getAvailability(
                    $serviceId
                ),

            'confirmation_time' =>
                $content->getSetting(
                    'appointment_confirmation_time'
                )
        ];
    }

    public function book($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $serviceId = $this->positiveInteger(
            $data['service_id'] ?? null
        );

        if (!$serviceId) {
            return $this->failure('Invalid service.');
        }

        $service = $this->services->findPublic(
            $serviceId
        );

        if (!$service) {
            return $this->failure(
                'This service is unavailable.'
            );
        }

        $petId = null;

        if (
            isset($data['pet_profile_id']) &&
            $data['pet_profile_id'] !== ''
        ) {
            $petId = $this->positiveInteger(
                $data['pet_profile_id']
            );

            if (
                !$petId ||
                !$this->pets->belongsToUser(
                    $petId,
                    $userId
                )
            ) {
                return $this->failure(
                    'Invalid pet profile.'
                );
            }
        }

        $date = $data['preferred_date'] ?? '';
        $time = $data['preferred_time'] ?? '';

        if (!$this->validSchedule($date, $time)) {
            return $this->failure(
                'Select a valid future date and time.'
            );
        }

        $availabilityId = null;

        if (
            isset($data['availability_id']) &&
            $data['availability_id'] !== ''
        ) {
            $availabilityId = $this->positiveInteger(
                $data['availability_id']
            );

            if (!$availabilityId) {
                return $this->failure(
                    'Invalid appointment slot.'
                );
            }

            $slot = $this->services->findAvailability(
                $availabilityId
            );

            if (
                !$slot ||
                (int) $slot['service_id'] !== $serviceId ||
                !(int) $slot['is_available'] ||
                $slot['available_date'] !== $date ||
                substr($slot['start_time'], 0, 5) !== $time
            ) {
                return $this->failure(
                    'The selected appointment slot is unavailable.'
                );
            }

            $booked = $this->services->countBookedPlaces(
                $availabilityId
            );

            if ($booked >= (int) $slot['capacity']) {
                return $this->failure(
                    'This appointment slot is fully booked.'
                );
            }
        }

        $notes = $data['customer_notes'] ?? '';

        if (!is_string($notes)) {
            return $this->failure('Invalid booking notes.');
        }

        $notes = trim($notes);

        if (mb_strlen($notes) > 2000) {
            return $this->failure(
                'Booking notes must not exceed 2,000 characters.'
            );
        }

        try {
            $appointmentId = $this->appointments->create(
                $userId,
                [
                    'service_id' => $serviceId,
                    'pet_profile_id' => $petId,
                    'availability_id' => $availabilityId,
                    'preferred_date' => $date,
                    'preferred_time' => $time,
                    'customer_notes' => $notes
                ]
            );

            if (!$appointmentId) {
                return $this->failure(
                    'Unable to create appointment. '
                    . 'Check your selected date and existing bookings.'
                );
            }

        } catch (Throwable $e) {
            error_log(
                'Appointment creation failed: '
                . get_class($e)
            );

            return $this->failure(
                'Unable to submit your appointment request.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->notify(
                $userId,
                'Appointment request received',
                'Your request for ' . $service['name']
                    . ' is awaiting confirmation.',
                'appointment',
                $appointmentId,
                url('account_appointments'),
                true
            );

            $notifications->notifyStaff(
                'New appointment request',
                'A customer has requested '
                    . $service['name'] . '.',
                'appointment',
                $appointmentId,
                'manage_appointments'
            );

        } catch (Throwable $e) {
            error_log('Booking notification failed.');
        }

        return [
            'success' => true,
            'appointment_id' => $appointmentId,
            'confirmation_url' => url('appointment_details', ['id' => $appointmentId]),
            'status' => 'pending',
            'message' =>
                'Your appointment request has been submitted. '
                . 'Our team will contact you to confirm your booking.'
        ];
    }

    public function reschedule($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $appointmentId = $this->positiveInteger(
            $data['appointment_id'] ?? null
        );

        $date = $data['preferred_date'] ?? '';
        $time = $data['preferred_time'] ?? '';
        $notes = $data['customer_notes'] ?? '';

        if (
            !$appointmentId ||
            !$this->validSchedule($date, $time) ||
            !is_string($notes) ||
            mb_strlen($notes) > 2000
        ) {
            return $this->failure(
                'Provide a valid appointment, date and time.'
            );
        }

        $appointment =
            $this->appointments->findCustomerAppointment(
                $userId,
                $appointmentId
            );

        if (!$appointment) {
            return $this->failure(
                'Appointment not found.'
            );
        }

        if (!in_array(
            $appointment['status'],
            ['confirmed', 'reschedule_requested'],
            true
        )) {
            return $this->failure(
                'This appointment cannot be rescheduled.'
            );
        }

        try {
            $result = $this->appointments->requestReschedule(
                $userId,
                $appointmentId,
                $date,
                $time,
                trim($notes)
            );

            if (!$result) {
                return $this->failure(
                    'Unable to reschedule this appointment.'
                );
            }

        } catch (Throwable $e) {
            error_log('Reschedule request failed.');

            return $this->failure(
                'Unable to submit rescheduling request.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->notifyStaff(
                'Appointment rescheduling requested',
                'A customer has requested a new appointment time.',
                'appointment',
                $appointmentId,
                'manage_appointments'
            );

        } catch (Throwable $e) {
            error_log('Rescheduling notification failed.');
        }

        return [
            'success' => true,
            'status' => 'reschedule_requested',
            'message' =>
                'Rescheduling requested. Your original appointment '
                . 'remains reserved until our team confirms a change.'
        ];
    }

    public function cancel($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $appointmentId = $this->positiveInteger(
            $data['appointment_id'] ?? null
        );

        $reason = $data['reason'] ?? '';

        if (
            !$appointmentId ||
            !is_string($reason) ||
            trim($reason) === '' ||
            mb_strlen($reason) > 500
        ) {
            return $this->failure(
                'Provide a valid cancellation reason.'
            );
        }

        try {
            $result = $this->appointments->cancelByCustomer(
                $userId,
                $appointmentId,
                trim($reason)
            );

            if (!$result) {
                return $this->failure(
                    'This appointment cannot be cancelled.'
                );
            }

        } catch (Throwable $e) {
            error_log('Appointment cancellation failed.');

            return $this->failure(
                'Unable to cancel appointment.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->appointmentUpdated(
                $appointmentId
            );

            $notifications->notifyStaff(
                'Appointment cancelled',
                'A customer has cancelled an appointment.',
                'appointment',
                $appointmentId,
                'manage_appointments'
            );

        } catch (Throwable $e) {
            error_log('Cancellation notification failed.');
        }

        return [
            'success' => true,
            'status' => 'cancelled',
            'message' =>
                'Your appointment has been cancelled.'
        ];
    }

    public function getAppointments($userId, $data = [])
    {
        $status = $data['status'] ?? '';

        $allowed = [
            '',
            'pending',
            'confirmed',
            'reschedule_requested',
            'completed',
            'cancelled',
            'declined',
            'no_show'
        ];

        if (!in_array($status, $allowed, true)) {
            $status = '';
        }

        $page = $this->positiveInteger(
            $data['p'] ?? 1
        ) ?? 1;

        $page = min($page, 1000);

        $limit = 20;
        $offset = ($page - 1) * $limit;

        $appointments = $this->appointments->getByUser(
            $userId,
            $status,
            $limit + 1,
            $offset
        );

        $hasNext = count($appointments) > $limit;

        return [
            'appointments' =>
                array_slice($appointments, 0, $limit),

            'upcoming' =>
                $this->appointments->getUpcoming($userId),

            'status' => $status,

            'pagination' => [
                'current_page' => $page,
                'has_previous' => $page > 1,
                'has_next' => $hasNext
            ]
        ];
    }
}
