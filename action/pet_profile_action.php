<?php
class PetProfileAction
{
    private $pets;
    private $uploads;

    public function __construct()
    {
        $this->pets = new PetProfileClass();
        $this->uploads = new UploadClass();
    }

    private function failure($message)
    {
        return [
            'success' => false,
            'message' => $message
        ];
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

    private function activeUser($userId)
    {
        $users = new UserClass();
        $user = $users->findById($userId);

        return $user && $user['status'] === 'active';
    }

    private function validate($data)
    {
        $fields = [
            'name' => 100,
            'species' => 100,
            'breed' => 100,
            'allergies' => 2000,
            'care_notes' => 2000,
            'vaccination_status' => 255
        ];

        $clean = [];

        foreach ($fields as $field => $maximum) {
            $value = $data[$field] ?? '';

            if (!is_string($value)) {
                throw new InvalidArgumentException(
                    'Invalid pet information.'
                );
            }

            $value = trim($value);

            if (mb_strlen($value) > $maximum) {
                throw new InvalidArgumentException(
                    ucfirst(str_replace('_', ' ', $field))
                    . ' is too long.'
                );
            }

            $clean[$field] = $value ?: null;
        }

        if (!$clean['name'] || !$clean['species']) {
            throw new InvalidArgumentException(
                'Pet name and species are required.'
            );
        }

        $sex = $data['sex'] ?? 'unknown';

        if (!in_array(
            $sex,
            ['male', 'female', 'unknown'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid pet sex.'
            );
        }

        $clean['sex'] = $sex;

        $birthDate = $data['date_of_birth'] ?? '';

        if (!is_string($birthDate)) {
            throw new InvalidArgumentException(
                'Invalid date of birth.'
            );
        }

        $clean['date_of_birth'] = null;

        if ($birthDate !== '') {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $birthDate
            );

            if (
                !$date ||
                $date->format('Y-m-d') !== $birthDate ||
                $date > new DateTimeImmutable('today')
            ) {
                throw new InvalidArgumentException(
                    'Enter a valid date of birth.'
                );
            }

            $clean['date_of_birth'] = $birthDate;
        }

        $age = $data['estimated_age_months'] ?? '';

        $clean['estimated_age_months'] = null;

        if ($age !== '' && $age !== null) {
            if (!is_string($age) && !is_int($age)) {
                throw new InvalidArgumentException(
                    'Invalid estimated age.'
                );
            }

            $age = filter_var(
                $age,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2400
                    ]
                ]
            );

            if ($age === false) {
                throw new InvalidArgumentException(
                    'Enter a valid age in months.'
                );
            }

            $clean['estimated_age_months'] = $age;
        }

        // Date of birth takes precedence over estimated age.
        if ($clean['date_of_birth'] !== null) {
            $clean['estimated_age_months'] = null;
        }

        $weight = $data['weight'] ?? '';

        $clean['weight'] = null;

        if ($weight !== '' && $weight !== null) {
            if (
                !is_scalar($weight) ||
                is_bool($weight) ||
                !preg_match(
                    '/^\d{1,4}(\.\d{1,2})?$/D',
                    (string) $weight
                ) ||
                (float) $weight <= 0
            ) {
                throw new InvalidArgumentException(
                    'Enter a valid weight in kilograms.'
                );
            }

            $clean['weight'] = number_format(
                (float) $weight,
                2,
                '.',
                ''
            );
        }

        return $clean;
    }

    public function create($userId, $data, $files = [])
    {
        if (!$this->activeUser($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $photo = null;

        try {
            $clean = $this->validate($data);

            if (
                isset($files['photo']) &&
                $this->uploads->hasFile($files['photo'])
            ) {
                $upload = $this->uploads->uploadImage(
                    $files['photo'],
                    'profiles'
                );

                $photo = $upload['path'];
            }

            $clean['photo'] = $photo;

            $petId = $this->pets->create(
                $userId,
                $clean
            );

            if (!$petId) {
                throw new RuntimeException(
                    'Pet profile creation failed.'
                );
            }

        } catch (InvalidArgumentException $e) {
            if ($photo) {
                $this->uploads->deletePublicFile($photo);
            }

            return $this->failure($e->getMessage());

        } catch (Throwable $e) {
            if ($photo) {
                $this->uploads->deletePublicFile($photo);
            }

            error_log('Pet profile creation failed.');

            return $this->failure(
                'Unable to create pet profile. Check your information and image.'
            );
        }

        return [
            'success' => true,
            'pet_id' => $petId,
            'message' => 'Pet profile created successfully.'
        ];
    }

    public function update($userId, $data)
    {
        if (!$this->activeUser($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $petId = $this->positiveInteger(
            $data['pet_id'] ?? null
        );

        if (
            !$petId ||
            !$this->pets->belongsToUser($petId, $userId)
        ) {
            return $this->failure(
                'Pet profile not found.'
            );
        }

        try {
            $clean = $this->validate($data);

            $this->pets->update(
                $userId,
                $petId,
                $clean
            );

        } catch (InvalidArgumentException $e) {
            return $this->failure($e->getMessage());

        } catch (Throwable $e) {
            error_log('Pet profile update failed.');

            return $this->failure(
                'Unable to update pet profile.'
            );
        }

        return [
            'success' => true,
            'message' => 'Pet profile updated.'
        ];
    }

    public function updatePhoto($userId, $data, $files)
    {
        if (!$this->activeUser($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $petId = $this->positiveInteger(
            $data['pet_id'] ?? null
        );

        if (!$petId) {
            return $this->failure('Invalid pet profile.');
        }

        $pet = $this->pets->findByOwner(
            $userId,
            $petId
        );

        if (!$pet) {
            return $this->failure(
                'Pet profile not found.'
            );
        }

        if (
            !isset($files['photo']) ||
            !$this->uploads->hasFile($files['photo'])
        ) {
            return $this->failure(
                'Select a pet photograph.'
            );
        }

        $newPhoto = null;

        try {
            $upload = $this->uploads->uploadImage(
                $files['photo'],
                'profiles'
            );

            $newPhoto = $upload['path'];

            $updated = $this->pets->updatePhoto(
                $userId,
                $petId,
                $newPhoto
            );

            if (!$updated) {
                throw new RuntimeException(
                    'Photo update failed.'
                );
            }

        } catch (Throwable $e) {
            if ($newPhoto) {
                $this->uploads->deletePublicFile($newPhoto);
            }

            return $this->failure(
                'Unable to upload pet photograph. '
                . 'Use a supported image within the upload limit.'
            );
        }

        if (!empty($pet['photo'])) {
            try {
                $this->uploads->deletePublicFile(
                    $pet['photo']
                );
            } catch (Throwable $e) {
                error_log('Old pet photo cleanup failed.');
            }
        }

        return [
            'success' => true,
            'photo' => $this->uploads->getPublicUrl(
                $newPhoto
            ),
            'message' => 'Pet photograph updated.'
        ];
    }

    public function delete($userId, $data)
    {
        if (!$this->activeUser($userId)) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $petId = $this->positiveInteger(
            $data['pet_id'] ?? null
        );

        if (!$petId) {
            return $this->failure('Invalid pet profile.');
        }

        $pet = $this->pets->findByOwner(
            $userId,
            $petId
        );

        if (!$pet) {
            return $this->failure(
                'Pet profile not found.'
            );
        }

        try {
            if (!$this->pets->delete($userId, $petId)) {
                return $this->failure(
                    'This pet profile cannot be deleted '
                    . 'while it has active bookings or requests.'
                );
            }

        } catch (Throwable $e) {
            return $this->failure(
                'Unable to delete pet profile.'
            );
        }

        if (!empty($pet['photo'])) {
            try {
                $this->uploads->deletePublicFile(
                    $pet['photo']
                );
            } catch (Throwable $e) {
                error_log('Pet photo cleanup failed.');
            }
        }

        return [
            'success' => true,
            'message' => 'Pet profile deleted.'
        ];
    }

    public function getProfiles($userId)
    {
    $profiles = $this->pets->getByUser($userId);

    foreach ($profiles as &$profile) {
        $profile['age_months'] =
            $this->pets->getAgeMonths(
                $userId,
                $profile['id']
            );
    }

    unset($profile);

    return $profiles;
    }

    public function getDetails($userId, $petId)
    {
        $pet = $this->pets->findByOwner(
            $userId,
            $petId
        );

        if (!$pet) {
            return null;
        }

        $appointments = $this->pets->getAppointments(
            $userId,
            $petId
        );

        $training = $this->pets->getTrainingHistory(
            $userId,
            $petId
        );

        // Remove internal staff information.
        foreach ($appointments as &$appointment) {
            unset(
                $appointment['staff_notes'],
                $appointment['assigned_staff_id']
            );
        }

        unset($appointment);

        foreach ($training as &$enrollment) {
            unset($enrollment['admin_notes']);

            if (!in_array(
                $enrollment['status'],
                ['confirmed', 'in_progress'],
                true
            )) {
                unset($enrollment['meeting_link']);
            }
        }

        unset($enrollment);

        return [
            'pet' => $pet,
            'appointments' => $appointments,
            'training' => $training
        ];
    }
}
