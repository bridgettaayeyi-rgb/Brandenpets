<?php

require_once __DIR__ . '/../core/base_class.php';

class PetProfileClass extends BaseClass
{
    // Create a customer's pet profile
    public function create($userId, $data)
    {
        $sql = "INSERT INTO pet_profiles
                (
                    user_id,
                    name,
                    species,
                    breed,
                    date_of_birth,
                    estimated_age_months,
                    sex,
                    weight,
                    photo,
                    allergies,
                    care_notes,
                    vaccination_status
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'issssissssss',
            [
                $userId,
                $data['name'],
                $data['species'],
                $data['breed'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['estimated_age_months'] ?? null,
                $data['sex'] ?? 'unknown',
                $data['weight'] ?? null,
                $data['photo'] ?? null,
                $data['allergies'] ?? null,
                $data['care_notes'] ?? null,
                $data['vaccination_status'] ?? null
            ]
        );
    }

    // Retrieve a pet profile by ID
    // For authorized staff use
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_profiles
             WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve a pet belonging to a specific customer
    public function findByOwner($userId, $petId)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_profiles
             WHERE id = ?
             AND user_id = ?",
            'ii',
            [$petId, $userId]
        );
    }

    // Check pet ownership
    public function belongsToUser($petId, $userId)
    {
        return $this->findByOwner(
            $userId,
            $petId
        ) !== null;
    }

    // Retrieve all pets belonging to a customer
    public function getByUser($userId)
    {
        return $this->fetchAll(
            "SELECT * FROM pet_profiles
             WHERE user_id = ?
             ORDER BY name ASC, id ASC",
            'i',
            [$userId]
        );
    }

    // Count customer's pets
    public function countByUser($userId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM pet_profiles
             WHERE user_id = ?",
            'i',
            [$userId]
        );

        return (int) $result['total'];
    }

    // Update pet information
    public function update($userId, $petId, $data)
    {
        $sql = "UPDATE pet_profiles
                SET name = ?,
                    species = ?,
                    breed = ?,
                    date_of_birth = ?,
                    estimated_age_months = ?,
                    sex = ?,
                    weight = ?,
                    allergies = ?,
                    care_notes = ?,
                    vaccination_status = ?
                WHERE id = ?
                AND user_id = ?";

        return $this->modify(
            $sql,
            'ssssisssssii',
            [
                $data['name'],
                $data['species'],
                $data['breed'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['estimated_age_months'] ?? null,
                $data['sex'] ?? 'unknown',
                $data['weight'] ?? null,
                $data['allergies'] ?? null,
                $data['care_notes'] ?? null,
                $data['vaccination_status'] ?? null,
                $petId,
                $userId
            ]
        );
    }

    // Update pet photograph
    public function updatePhoto(
        $userId,
        $petId,
        $photo
    ) {
        return $this->modify(
            "UPDATE pet_profiles
             SET photo = ?
             WHERE id = ?
             AND user_id = ?",
            'sii',
            [$photo, $petId, $userId]
        );
    }

    // Calculate pet age in months
    public function getAgeMonths($userId, $petId)
    {
        $pet = $this->findByOwner(
            $userId,
            $petId
        );

        if (!$pet) {
            return null;
        }

        if (!empty($pet['date_of_birth'])) {
            $birth = new DateTime(
                $pet['date_of_birth']
            );

            $today = new DateTime('today');

            if ($birth > $today) {
                return null;
            }

            $age = $birth->diff($today);

            return ($age->y * 12) + $age->m;
        }

        if ($pet['estimated_age_months'] === null) {
            return null;
        }

        $created = new DateTime(
            $pet['created_at']
        );

        $created->setTime(0, 0, 0);

        $today = new DateTime('today');

        $elapsed = $created->diff($today);

        return (int) $pet['estimated_age_months'] +
            ($elapsed->y * 12) +
            $elapsed->m;
    }

    // Retrieve appointments associated with a pet
    public function getAppointments($userId, $petId)
    {
        $sql = "SELECT a.*,
                       s.name AS service_name

                FROM appointments a

                INNER JOIN services s
                    ON a.service_id = s.id

                INNER JOIN pet_profiles p
                    ON a.pet_profile_id = p.id

                WHERE p.id = ?
                AND p.user_id = ?
                AND a.user_id = ?

                ORDER BY a.created_at DESC";

        return $this->fetchAll(
            $sql,
            'iii',
            [$petId, $userId, $userId]
        );
    }

    // Retrieve training enrolments associated with a pet
    public function getTrainingHistory(
        $userId,
        $petId
    ) {
        $sql = "SELECT te.*,
                       tp.title AS training_title

                FROM training_enrollments te

                INNER JOIN training_programs tp
                    ON te.training_id = tp.id

                INNER JOIN pet_profiles p
                    ON te.pet_profile_id = p.id

                WHERE p.id = ?
                AND p.user_id = ?
                AND te.user_id = ?

                ORDER BY te.created_at DESC";

        return $this->fetchAll(
            $sql,
            'iii',
            [$petId, $userId, $userId]
        );
    }

    // Retrieve pet profiles for authorized staff
    public function getAllAdmin(
        $search = '',
        $limit = 20,
        $offset = 0
    ) {
        $search = '%' . $search . '%';

        $sql = "SELECT p.*,
                       u.name AS owner_name,
                       u.email AS owner_email

                FROM pet_profiles p

                INNER JOIN users u
                    ON p.user_id = u.id

                WHERE (
                    p.name LIKE ?
                    OR p.species LIKE ?
                    OR p.breed LIKE ?
                    OR u.name LIKE ?
                )

                ORDER BY p.created_at DESC

                LIMIT ? OFFSET ?";

        return $this->fetchAll(
            $sql,
            'ssssii',
            [
                $search,
                $search,
                $search,
                $search,
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );
    }

    // Delete a customer's pet profile
    // Prevent deletion while active requests exist
    public function delete($userId, $petId)
    {
        $sql = "DELETE FROM pet_profiles
                WHERE id = ?
                AND user_id = ?

                AND NOT EXISTS (
                    SELECT 1
                    FROM appointments a
                    WHERE a.pet_profile_id = ?
                    AND a.status IN (
                        'pending',
                        'confirmed',
                        'reschedule_requested'
                    )
                )

                AND NOT EXISTS (
                    SELECT 1
                    FROM training_enrollments te
                    WHERE te.pet_profile_id = ?
                    AND te.status IN (
                        'pending',
                        'confirmed',
                        'in_progress'
                    )
                )

                AND NOT EXISTS (
                    SELECT 1
                    FROM pharmacy_requests pr
                    WHERE pr.pet_profile_id = ?
                    AND pr.status IN (
                        'pending',
                        'approved'
                    )
                )";

        return $this->modify(
            $sql,
            'iiiii',
            [
                $petId,
                $userId,
                $petId,
                $petId,
                $petId
            ]
        ) === 1;
    }
}
