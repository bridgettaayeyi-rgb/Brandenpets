<?php

require_once __DIR__ . '/../core/base_class.php';
require_once __DIR__ . '/pet_listing_class.php';

class PetInquiryClass extends BaseClass
{
    // Submit a pet purchase enquiry
    public function create($petId, $data, $userId = null)
    {
        $listing = new PetListingClass();

        $this->beginTransaction();

        try {
            $pet = $listing->lockListing($petId);

            if (
                !$pet ||
                $pet['status'] !== 'available'
            ) {
                throw new RuntimeException(
                    'This pet is not available for enquiries.'
                );
            }

            // Prevent duplicate active enquiries
            if ($userId !== null) {
                $existing = $this->fetchOne(
                    "SELECT id FROM pet_inquiries
                     WHERE pet_listing_id = ?
                     AND user_id = ?
                     AND status IN (
                         'pending',
                         'responded',
                         'approved'
                     )
                     LIMIT 1",
                    'ii',
                    [$petId, $userId]
                );
            } else {
                $existing = $this->fetchOne(
                    "SELECT id FROM pet_inquiries
                     WHERE pet_listing_id = ?
                     AND email = ?
                     AND status IN (
                         'pending',
                         'responded',
                         'approved'
                     )
                     LIMIT 1",
                    'is',
                    [$petId, $data['email']]
                );
            }

            if ($existing) {
                throw new RuntimeException(
                    'An active enquiry already exists for this pet.'
                );
            }

            $sql = "INSERT INTO pet_inquiries
                    (
                        pet_listing_id,
                        user_id,
                        name,
                        email,
                        phone,
                        message,
                        status
                    )
                    VALUES (
                        ?, ?, ?, ?, ?, ?, 'pending'
                    )";

            $id = $this->insert(
                $sql,
                'iissss',
                [
                    $petId,
                    $userId,
                    $data['name'],
                    $data['email'],
                    $data['phone'] ?? null,
                    $data['message']
                ]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve enquiry details
    public function findById($id)
    {
        $sql = "SELECT pi.*,
                       pl.name AS pet_name,
                       pl.species,
                       pl.breed,
                       pl.price,
                       pl.main_image,
                       pl.status AS pet_status,
                       u.name AS handled_by_name

                FROM pet_inquiries pi

                INNER JOIN pet_listings pl
                    ON pi.pet_listing_id = pl.id

                LEFT JOIN users u
                    ON pi.handled_by = u.id

                WHERE pi.id = ?";

        return $this->fetchOne(
            $sql,
            'i',
            [$id]
        );
    }

    // Retrieve a customer's own enquiry
    public function findCustomerInquiry(
        $userId,
        $inquiryId
    ) {
        $record = $this->findById($inquiryId);

        if (
            !$record ||
            $record['user_id'] === null ||
            (int) $record['user_id'] !== (int) $userId
        ) {
            return null;
        }

        return $record;
    }

    // Retrieve customer's enquiries
    public function getByUser($userId)
    {
        $sql = "SELECT pi.*,
                       pl.name AS pet_name,
                       pl.species,
                       pl.breed,
                       pl.price,
                       pl.main_image,
                       pl.status AS pet_status

                FROM pet_inquiries pi

                INNER JOIN pet_listings pl
                    ON pi.pet_listing_id = pl.id

                WHERE pi.user_id = ?

                ORDER BY pi.created_at DESC,
                         pi.id DESC";

        return $this->fetchAll(
            $sql,
            'i',
            [$userId]
        );
    }

    // Retrieve enquiries for a particular pet
    public function getByPet($petId)
    {
        return $this->fetchAll(
            "SELECT * FROM pet_inquiries
             WHERE pet_listing_id = ?
             ORDER BY created_at DESC, id DESC",
            'i',
            [$petId]
        );
    }

    // Retrieve enquiries for admin
    public function getAllAdmin(
        $search = '',
        $status = '',
        $limit = 20,
        $offset = 0
    ) {
        $search = '%' . $search . '%';

        $sql = "SELECT pi.*,
                       pl.name AS pet_name,
                       pl.price,
                       pl.status AS pet_status,
                       u.name AS handled_by_name

                FROM pet_inquiries pi

                INNER JOIN pet_listings pl
                    ON pi.pet_listing_id = pl.id

                LEFT JOIN users u
                    ON pi.handled_by = u.id

                WHERE (
                    pi.name LIKE ?
                    OR pi.email LIKE ?
                    OR pl.name LIKE ?
                )";

        $types = 'sss';
        $params = [$search, $search, $search];

        if ($status !== '') {
            $sql .= " AND pi.status = ?";
            $types .= 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY pi.created_at DESC,
                           pi.id DESC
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

    // Respond to an enquiry
    public function respond(
        $inquiryId,
        $staffId,
        $response
    ) {
        return $this->modify(
            "UPDATE pet_inquiries
             SET admin_response = ?,
                 handled_by = ?,
                 responded_at = NOW(),
                 status = 'responded'
             WHERE id = ?
             AND status IN (
                 'pending',
                 'responded'
             )",
            'sii',
            [$response, $staffId, $inquiryId]
        ) === 1;
    }

    // Approve an enquiry and reserve the pet
    public function approve(
        $inquiryId,
        $staffId,
        $response
    ) {
        $inquiry = $this->findById($inquiryId);

        if (!$inquiry) {
            throw new RuntimeException(
                'Enquiry not found.'
            );
        }

        $listing = new PetListingClass();

        $this->beginTransaction();

        try {
            // Always lock the pet before the enquiry
            $pet = $listing->lockListing(
                $inquiry['pet_listing_id']
            );

            $current = $this->fetchOne(
                "SELECT * FROM pet_inquiries
                 WHERE id = ? FOR UPDATE",
                'i',
                [$inquiryId]
            );

            if (!$pet || !$current) {
                throw new RuntimeException(
                    'Pet or enquiry not found.'
                );
            }

            // Handle repeated approval requests
            if (
                $current['status'] === 'approved' &&
                $pet['status'] === 'reserved'
            ) {
                $this->commit();
                return true;
            }

            if (
                $pet['status'] !== 'available' ||
                !in_array(
                    $current['status'],
                    ['pending', 'responded'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'This enquiry cannot be approved.'
                );
            }

            $affected = $this->modify(
                "UPDATE pet_inquiries
                 SET status = 'approved',
                     handled_by = ?,
                     admin_response = ?,
                     responded_at = NOW()
                 WHERE id = ?",
                'isi',
                [$staffId, $response, $inquiryId]
            );

            if ($affected !== 1) {
                throw new RuntimeException(
                    'Enquiry approval failed.'
                );
            }

            if (!$listing->updateStatus(
                $pet['id'],
                'reserved'
            )) {
                throw new RuntimeException(
                    'Pet reservation failed.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Decline an unapproved enquiry
    public function decline(
        $inquiryId,
        $staffId,
        $response
    ) {
        return $this->modify(
            "UPDATE pet_inquiries
             SET status = 'declined',
                 handled_by = ?,
                 admin_response = ?,
                 responded_at = NOW()
             WHERE id = ?
             AND status IN (
                 'pending',
                 'responded'
             )",
            'isi',
            [$staffId, $response, $inquiryId]
        ) === 1;
    }

    // Cancel an approved reservation
    // Make the pet available again
    public function cancelReservation(
        $inquiryId,
        $staffId,
        $response
    ) {
        $inquiry = $this->findById($inquiryId);

        if (!$inquiry) {
            return false;
        }

        $listing = new PetListingClass();

        $this->beginTransaction();

        try {
            $pet = $listing->lockListing(
                $inquiry['pet_listing_id']
            );

            $current = $this->fetchOne(
                "SELECT * FROM pet_inquiries
                 WHERE id = ? FOR UPDATE",
                'i',
                [$inquiryId]
            );

            if (
                !$pet ||
                !$current ||
                $pet['status'] !== 'reserved' ||
                $current['status'] !== 'approved'
            ) {
                throw new RuntimeException(
                    'No active reservation to cancel.'
                );
            }

            $affected = $this->modify(
                "UPDATE pet_inquiries
                 SET status = 'closed',
                     handled_by = ?,
                     admin_response = ?,
                     responded_at = NOW()
                 WHERE id = ?",
                'isi',
                [$staffId, $response, $inquiryId]
            );

            if (
                $affected !== 1 ||
                !$listing->updateStatus(
                    $pet['id'],
                    'available'
                )
            ) {
                throw new RuntimeException(
                    'Reservation cancellation failed.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Complete a confirmed pet sale
    // Staff must independently confirm payment and handover
    public function completeSale(
        $inquiryId,
        $staffId,
        $response
    ) {
        $inquiry = $this->findById($inquiryId);

        if (!$inquiry) {
            throw new RuntimeException(
                'Enquiry not found.'
            );
        }

        $listing = new PetListingClass();

        $this->beginTransaction();

        try {
            $pet = $listing->lockListing(
                $inquiry['pet_listing_id']
            );

            $current = $this->fetchOne(
                "SELECT * FROM pet_inquiries
                 WHERE id = ? FOR UPDATE",
                'i',
                [$inquiryId]
            );

            if (
                !$pet ||
                !$current ||
                $pet['status'] !== 'reserved' ||
                $current['status'] !== 'approved'
            ) {
                throw new RuntimeException(
                    'An approved reservation is required.'
                );
            }

            if (!$listing->updateStatus(
                $pet['id'],
                'sold'
            )) {
                throw new RuntimeException(
                    'Could not complete pet sale.'
                );
            }

            $this->modify(
                "UPDATE pet_inquiries
                 SET status = 'closed',
                     handled_by = ?,
                     admin_response = ?,
                     responded_at = NOW()
                 WHERE id = ?",
                'isi',
                [$staffId, $response, $inquiryId]
            );

            // Close other outstanding enquiries
            $this->modify(
                "UPDATE pet_inquiries
                 SET status = 'declined',
                     handled_by = ?,
                     admin_response =
                         'This pet is no longer available.',
                     responded_at = NOW()
                 WHERE pet_listing_id = ?
                 AND id != ?
                 AND status IN (
                     'pending',
                     'responded'
                 )",
                'iii',
                [
                    $staffId,
                    $pet['id'],
                    $inquiryId
                ]
            );

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Close an unresolved or declined enquiry
    public function close($inquiryId, $staffId)
    {
        return $this->modify(
            "UPDATE pet_inquiries
             SET status = 'closed',
                 handled_by = ?,
                 responded_at = NOW()
             WHERE id = ?
             AND status IN (
                 'pending',
                 'responded',
                 'declined'
             )",
            'ii',
            [$staffId, $inquiryId]
        ) === 1;
    }

    // Enquiry statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_inquiries,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_inquiries,

                COALESCE(SUM(
                    status = 'responded'
                ), 0) AS responded_inquiries,

                COALESCE(SUM(
                    status = 'approved'
                ), 0) AS approved_inquiries,

                COALESCE(SUM(
                    status = 'declined'
                ), 0) AS declined_inquiries,

                COALESCE(SUM(
                    status = 'closed'
                ), 0) AS closed_inquiries

             FROM pet_inquiries"
        );
    }
}
