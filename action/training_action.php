<?php
class TrainingAction
{
    private $training;
    private $pets;

    public function __construct()
    {
        $this->training = new TrainingClass();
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

    private function activeCustomer($userId)
{
    $users = new UserClass();
    $user = $users->findById($userId);

    return $user
        && $user['status'] === 'active'
        && $user['role'] === 'customer';
}

    public function prepareFilters($data)
    {
        $filters = [];

        foreach (['search', 'species'] as $field) {
            $value = $data[$field] ?? '';

            if (is_string($value) && trim($value) !== '') {
                $filters[$field] = mb_substr(
                    trim($value),
                    0,
                    100
                );
            }
        }

        $mode = $data['mode'] ?? '';

        if (in_array(
            $mode,
            ['online', 'in_person', 'hybrid'],
            true
        )) {
            $filters['mode'] = $mode;
        }

        $difficulty = $data['difficulty'] ?? '';

        if (in_array(
            $difficulty,
            [
                'beginner',
                'intermediate',
                'advanced',
                'all_levels'
            ],
            true
        )) {
            $filters['difficulty'] = $difficulty;
        }

        if (in_array(
            $data['free_only'] ?? null,
            ['1', 1, true],
            true
        )) {
            $filters['free_only'] = true;
        }

        return $filters;
    }

    public function getPrograms($data)
    {
        $filters = $this->prepareFilters($data);

        $limit = 12;

        $page = $this->positiveInteger(
            $data['p'] ?? 1
        ) ?? 1;

        $total = (int) $this->training->countPrograms(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        return [
            'programs' => $this->training->getPrograms(
                $filters,
                $limit,
                ($page - 1) * $limit
            ),

            'filters' => $filters,

            'pagination' => [
                'current_page' => $page,
                'total_programs' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ]
        ];
    }

    public function enroll($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $trainingId = $this->positiveInteger(
            $data['training_id'] ?? null
        );

        if (!$trainingId) {
            return $this->failure(
                'Invalid training programme.'
            );
        }

        $program = $this->training->findPublic(
            $trainingId
        );

        if (!$program) {
            return $this->failure(
                'This training programme is unavailable.'
            );
        }

        $remaining = $this->training->getRemainingCapacity(
            $trainingId
        );

        if ($remaining !== null && $remaining <= 0) {
            return $this->failure(
                'This training programme is currently full.'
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

        $preferredDate = $data['preferred_date'] ?? '';

        if (!is_string($preferredDate)) {
            return $this->failure(
                'Invalid preferred date.'
            );
        }

        if ($preferredDate !== '') {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $preferredDate
            );

            if (
                !$date ||
                $date->format('Y-m-d') !== $preferredDate ||
                $date < new DateTimeImmutable('today')
            ) {
                return $this->failure(
                    'Select today or a future training date.'
                );
            }
        }

        $notes = $data['customer_notes'] ?? '';

        if (
            !is_string($notes) ||
            mb_strlen($notes) > 2000
        ) {
            return $this->failure(
                'Training notes must not exceed 2,000 characters.'
            );
        }

        try {
            $enrollmentId = $this->training->createEnrollment(
                $userId,
                [
                    'training_id' => $trainingId,
                    'pet_profile_id' => $petId,

                    'preferred_date' =>
                        $preferredDate ?: null,

                    'customer_notes' => trim($notes)
                ]
            );

            if (!$enrollmentId) {
                return $this->failure(
                    'Unable to enrol. Check existing enrolments '
                    . 'and programme availability.'
                );
            }

        } catch (Throwable $e) {
            error_log('Training enrolment failed.');

            return $this->failure(
                'Unable to submit training enrolment.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->notify(
                $userId,
                'Training enrolment received',
                'Your enrolment for ' . $program['title']
                    . ' is awaiting confirmation.',
                'training',
                $enrollmentId,
                url('my_training'),
                true
            );

            $notifications->notifyStaff(
                'New training enrolment',
                'A customer has requested enrolment in '
                    . $program['title'] . '.',
                'training',
                $enrollmentId,
                'manage_training'
            );

        } catch (Throwable $e) {
            error_log('Training notification failed.');
        }

        return [
            'success' => true,
            'enrollment_id' => $enrollmentId,
            'status' => 'pending',
            'message' =>
                'Your enrolment request has been submitted.'
        ];
    }

    public function cancel($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $enrollmentId = $this->positiveInteger(
            $data['enrollment_id'] ?? null
        );

        if (!$enrollmentId) {
            return $this->failure(
                'Invalid training enrolment.'
            );
        }

        try {
            $result = $this->training->cancelByCustomer(
                $userId,
                $enrollmentId
            );

            if (!$result) {
                return $this->failure(
                    'This enrolment cannot be cancelled.'
                );
            }

        } catch (Throwable $e) {
            error_log('Training cancellation failed.');

            return $this->failure(
                'Unable to cancel enrolment.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->trainingUpdated(
                $enrollmentId
            );

            $notifications->notifyStaff(
                'Training enrolment cancelled',
                'A customer has cancelled a training enrolment.',
                'training',
                $enrollmentId,
                'manage_training'
            );

        } catch (Throwable $e) {
            error_log('Training cancellation notification failed.');
        }

        return [
            'success' => true,
            'status' => 'cancelled',
            'message' =>
                'Your training enrolment has been cancelled.'
        ];
    }

    public function getEnrollments($userId)
    {
        return $this->training->getEnrollmentsByUser(
            $userId
        );
    }
}
