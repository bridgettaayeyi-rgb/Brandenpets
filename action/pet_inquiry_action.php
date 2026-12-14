<?php
class PetInquiryAction
{
    private $pets;
    private $inquiries;

    public function __construct()
    {
        $this->pets = new PetListingClass();
        $this->inquiries = new PetInquiryClass();
    }

    private function failure($message)
    {
        return [
            'success' => false,
            'message' => $message
        ];
    }

    public function submit($userId, $data)
    {
        $petId = filter_var(
            $data['pet_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$petId) {
            return $this->failure('Invalid pet listing.');
        }

        $pet = $this->pets->findPublic($petId);

        if (!$pet || $pet['status'] !== 'available') {
            return $this->failure(
                'This pet is no longer available for enquiries.'
            );
        }

        if ($userId !== null) {
            $users = new UserClass();
            $user = $users->findById($userId);

            if (
                !$user ||
                $user['status'] !== 'active' ||
                $user['role'] !== 'customer'
            ) {
                return $this->failure(
                    'An active account is required.'
                );
            }

            $name = $user['name'];
            $email = $user['email'];

            $phone = !empty($user['phone'])
                ? $user['phone']
                : ($data['phone'] ?? '');

        } else {
            $name = $data['name'] ?? '';
            $email = $data['email'] ?? '';
            $phone = $data['phone'] ?? '';
        }

        $message = $data['message'] ?? '';

        foreach (
            [$name, $email, $phone, $message]
            as $value
        ) {
            if (!is_string($value)) {
                return $this->failure(
                    'Invalid enquiry information.'
                );
            }
        }

        $name = trim($name);
        $email = strtolower(trim($email));
        $phone = trim($phone);
        $message = trim($message);

        if ($name === '' || mb_strlen($name) > 150) {
            return $this->failure(
                'Enter your full name.'
            );
        }

        if (
            strlen($email) > 255 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return $this->failure(
                'Enter a valid email address.'
            );
        }

        if (!preg_match('/^\+?[0-9]{9,15}$/D', $phone)) {
            return $this->failure(
                'Enter a valid phone number.'
            );
        }

        if (
            mb_strlen($message) < 10 ||
            mb_strlen($message) > 2000
        ) {
            return $this->failure(
                'Your enquiry must contain between '
                . '10 and 2,000 characters.'
            );
        }

        // Basic session-based submission limit.
        $now = time();

        $attempts = $_SESSION['pet_inquiry_attempts'] ?? [];

        $attempts = array_values(
            array_filter($attempts, function ($timestamp) use ($now) {
                return $timestamp > $now - 3600;
            })
        );

        if (count($attempts) >= 5) {
            return $this->failure(
                'Too many enquiries. Please try again later.'
            );
        }

        $attempts[] = $now;

        $_SESSION['pet_inquiry_attempts'] = $attempts;

        try {
            $inquiryId = $this->inquiries->create(
                $petId,
                [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'message' => $message
                ],
                $userId
            );

            if (!$inquiryId) {
                return $this->failure(
                    'Unable to submit enquiry. You may already '
                    . 'have an active enquiry for this pet.'
                );
            }

        } catch (Throwable $e) {
            error_log('Pet enquiry submission failed.');

            return $this->failure(
                'Unable to submit your enquiry.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            if ($userId !== null) {
                $notifications->notify(
                    $userId,
                    'Pet enquiry received',
                    'Your enquiry about ' . $pet['name']
                        . ' has been received.',
                    'pet_inquiry',
                    $inquiryId,
                    url('my_pet_inquiries'),
                    true
                );
            }

            $notifications->notifyStaff(
                'New pet purchase enquiry',
                'A customer has enquired about '
                    . $pet['name'] . '.',
                'pet_inquiry',
                $inquiryId,
                'manage_pets'
            );

        } catch (Throwable $e) {
            error_log('Pet enquiry notification failed.');
        }

        return [
            'success' => true,
            'inquiry_id' => $inquiryId,
            'status' => 'pending',
            'message' =>
                'Your enquiry has been submitted. '
                . 'Our team will contact you to discuss the next steps.'
        ];
    }

    public function getInquiries($userId)
    {
        $records = $this->inquiries->getByUser($userId);

        foreach ($records as &$record) {
            unset($record['handled_by']);
        }

        unset($record);

        return $records;
    }

    public function getDetails($userId, $inquiryId)
    {
        $inquiry = $this->inquiries->findCustomerInquiry(
            $userId,
            $inquiryId
        );

        if (!$inquiry) {
            return null;
        }

        $allowedFields = [
            'id',
            'pet_listing_id',
            'pet_name',
            'name',
            'email',
            'phone',
            'message',
            'admin_response',
            'status',
            'created_at',
            'responded_at'
        ];

        return array_intersect_key(
            $inquiry,
            array_flip($allowedFields)
        );
    }
}
