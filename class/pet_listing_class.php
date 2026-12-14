<?php

require_once __DIR__ . '/../core/base_class.php';

class PetListingClass extends BaseClass
{
    // Create a pet listing
    public function create($data)
    {
        $sql = "INSERT INTO pet_listings
                (
                    name, species, breed,
                    date_of_birth, age_months,
                    sex, size, weight, colour,
                    price, description, temperament,
                    health_information,
                    vaccination_status,
                    vaccination_verified,
                    care_requirements,
                    main_image,
                    status,
                    is_featured
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'ssssisssssssssisssi',
            [
                $data['name'],
                $data['species'],
                $data['breed'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['age_months'] ?? null,
                $data['sex'] ?? 'unknown',
                $data['size'] ?? null,
                $data['weight'] ?? null,
                $data['colour'] ?? null,
                $data['price'],
                $data['description'] ?? null,
                $data['temperament'] ?? null,
                $data['health_information'] ?? null,
                $data['vaccination_status'] ?? null,
                $data['vaccination_verified'] ?? 0,
                $data['care_requirements'] ?? null,
                $data['main_image'] ?? null,
                $data['status'] ?? 'unavailable',
                $data['is_featured'] ?? 0
            ]
        );
    }

    // Retrieve a pet listing
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_listings
             WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve a publicly visible pet
    public function findPublic($id)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_listings
             WHERE id = ?
             AND status IN (
                 'available',
                 'reserved',
                 'sold'
             )",
            'i',
            [$id]
        );
    }

    // Lock listing inside a transaction
    public function lockListing($id)
    {
        return $this->fetchOne(
            "SELECT * FROM pet_listings
             WHERE id = ? FOR UPDATE",
            'i',
            [$id]
        );
    }

    // Build pet search filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ["status IN ('available', 'reserved')"];

        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                name LIKE ?
                OR species LIKE ?
                OR breed LIKE ?
                OR description LIKE ?
            )";

            $types .= 'ssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        foreach (
            ['species', 'breed', 'sex', 'size', 'status']
            as $field
        ) {
            if (!empty($filters[$field])) {
                $conditions[] = $field . ' = ?';
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (
            isset($filters['min_price']) &&
            $filters['min_price'] !== ''
        ) {
            $conditions[] = 'price >= ?';
            $types .= 's';
            $params[] = $filters['min_price'];
        }

        if (
            isset($filters['max_price']) &&
            $filters['max_price'] !== ''
        ) {
            $conditions[] = 'price <= ?';
            $types .= 's';
            $params[] = $filters['max_price'];
        }

        if (!empty($filters['featured'])) {
            $conditions[] = 'is_featured = 1';
        }

        if (!empty($filters['vaccination_verified'])) {
            $conditions[] = 'vaccination_verified = 1';
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve filtered public pet listings
    public function getListings(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sortOptions = [
            'newest' => 'created_at DESC',
            'oldest' => 'created_at ASC',
            'price_low' => 'price ASC',
            'price_high' => 'price DESC',
            'name_asc' => 'name ASC'
        ];

        $sort = $sortOptions[
            $filters['sort'] ?? 'newest'
        ] ?? $sortOptions['newest'];

        $sql = "SELECT *
                FROM pet_listings
                WHERE " . $query['where'] . "
                ORDER BY " . $sort . ", id DESC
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

    // Count filtered public listings
    public function countListings($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM pet_listings
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve featured available pets
    public function getFeatured($limit = 6)
    {
        return $this->getListings(
            [
                'featured' => true,
                'status' => 'available'
            ],
            $limit
        );
    }

    // Retrieve available species
    public function getSpecies()
    {
        $records = $this->fetchAll(
            "SELECT DISTINCT species
             FROM pet_listings
             WHERE status IN (
                 'available',
                 'reserved'
             )
             ORDER BY species ASC"
        );

        return array_column($records, 'species');
    }

    // Retrieve breeds by species
    public function getBreeds($species = null)
{
    $sql = "SELECT DISTINCT breed
            FROM pet_listings
            WHERE breed IS NOT NULL
            AND breed != ''
            AND status IN ('available', 'reserved')";

    $types = '';
    $params = [];

    if ($species !== null && $species !== '') {
        $sql .= " AND species = ?";
        $types = 's';
        $params[] = $species;
    }

    $sql .= " ORDER BY breed ASC";

    $records = $this->fetchAll(
        $sql,
        $types,
        $params
    );

    return array_column($records, 'breed');
}
    // Retrieve pet listings for admin
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters(
            $filters,
            true
        );

        $sql = "SELECT *
                FROM pet_listings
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

    public function countAdmin($filters = [])
    {
        $query = $this->buildFilters(
            $filters,
            true
        );

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM pet_listings
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Update pet information
    // Status and verification are managed separately
    public function update($id, $data)
    {
        $sql = "UPDATE pet_listings
                SET name = ?,
                    species = ?,
                    breed = ?,
                    date_of_birth = ?,
                    age_months = ?,
                    sex = ?,
                    size = ?,
                    weight = ?,
                    colour = ?,
                    price = ?,
                    description = ?,
                    temperament = ?,
                    health_information = ?,
                    vaccination_status = ?,
                    care_requirements = ?,
                    is_featured = ?,

                    vaccination_verified = 0

                WHERE id = ?";

        return $this->modify(
            $sql,
            'ssssissssssssssii',
            [
                $data['name'],
                $data['species'],
                $data['breed'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['age_months'] ?? null,
                $data['sex'] ?? 'unknown',
                $data['size'] ?? null,
                $data['weight'] ?? null,
                $data['colour'] ?? null,
                $data['price'],
                $data['description'] ?? null,
                $data['temperament'] ?? null,
                $data['health_information'] ?? null,
                $data['vaccination_status'] ?? null,
                $data['care_requirements'] ?? null,
                $data['is_featured'] ?? 0,
                $id
            ]
        );
    }

    // Update vaccination verification
    // Authorized staff only, after checking records
    public function verifyVaccination(
        $id,
        $verified = true
    ) {
        return $this->modify(
            "UPDATE pet_listings
             SET vaccination_verified = ?
             WHERE id = ?",
            'ii',
            [$verified ? 1 : 0, $id]
        );
    }

    // Update featured status
    public function setFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE pet_listings
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // Check permitted listing status transitions
    public function validTransition($old, $new)
    {
        $transitions = [
            'unavailable' => ['available'],
            'available' => [
                'reserved',
                'unavailable'
            ],
            'reserved' => [
                'available',
                'sold',
                'unavailable'
            ],
            'sold' => []
        ];

        return in_array(
            $new,
            $transitions[$old] ?? [],
            true
        );
    }

    // Change listing status
    // Caller must coordinate associated enquiries
    // within the same database transaction
    public function updateStatus($id, $status)
    {
        $pet = $this->lockListing($id);

        if (!$pet) {
            throw new RuntimeException(
                'Pet listing not found.'
            );
        }

        if ($pet['status'] === $status) {
            return true;
        }

        if (!$this->validTransition(
            $pet['status'],
            $status
        )) {
            throw new RuntimeException(
                'Invalid pet listing status transition.'
            );
        }

        return $this->modify(
            "UPDATE pet_listings
             SET status = ?
             WHERE id = ?
             AND status = ?",
            'sis',
            [$status, $id, $pet['status']]
        ) === 1;
    }

    // Check whether a pet accepts purchase enquiries
    public function isAvailable($id)
    {
        $pet = $this->findById($id);

        return $pet !== null &&
            $pet['status'] === 'available';
    }

    // ==========================================
    // PET LISTING IMAGES
    // ==========================================

    public function getImages($petId)
    {
        return $this->fetchAll(
            "SELECT * FROM pet_listing_images
             WHERE pet_listing_id = ?
             ORDER BY sort_order ASC, id ASC",
            'i',
            [$petId]
        );
    }

    public function addImage(
        $petId,
        $imagePath,
        $altText = null,
        $sortOrder = 0
    ) {
        return $this->insert(
            "INSERT INTO pet_listing_images
             (
                 pet_listing_id,
                 image_path,
                 alt_text,
                 sort_order
             )
             VALUES (?, ?, ?, ?)",
            'issi',
            [
                $petId,
                $imagePath,
                $altText,
                $sortOrder
            ]
        );
    }

    public function updateMainImage($petId, $image)
    {
        return $this->modify(
            "UPDATE pet_listings
             SET main_image = ?
             WHERE id = ?",
            'si',
            [$image, $petId]
        );
    }

    public function updateImageOrder(
        $petId,
        $imageId,
        $sortOrder
    ) {
        return $this->modify(
            "UPDATE pet_listing_images
             SET sort_order = ?
             WHERE id = ?
             AND pet_listing_id = ?",
            'iii',
            [$sortOrder, $imageId, $petId]
        );
    }

    public function deleteImage($petId, $imageId)
    {
        return $this->modify(
            "DELETE FROM pet_listing_images
             WHERE id = ?
             AND pet_listing_id = ?",
            'ii',
            [$imageId, $petId]
        );
    }

    // Retrieve listing details and photographs
    public function getDetails($id)
    {
        $pet = $this->findPublic($id);

        if (!$pet) {
            return null;
        }

        $pet['images'] = $this->getImages($id);

        return $pet;
    }

    // Statistics for admin dashboard
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_pets,

                COALESCE(SUM(
                    status = 'available'
                ), 0) AS available_pets,

                COALESCE(SUM(
                    status = 'reserved'
                ), 0) AS reserved_pets,

                COALESCE(SUM(
                    status = 'sold'
                ), 0) AS sold_pets,

                COALESCE(SUM(
                    status = 'unavailable'
                ), 0) AS unavailable_pets

             FROM pet_listings"
        );
    }
}
