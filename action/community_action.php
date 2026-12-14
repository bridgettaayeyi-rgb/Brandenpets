<?php
class CommunityAction
{
    private $community;
    private $users;
    private $notifications;

    public function __construct()
    {
        $this->community = new CommunityClass();
        $this->users = new UserClass();

        $this->notifications =
            new NotificationServiceClass();
    }

    // ==========================================
    // GENERAL HELPERS
    // ==========================================

    private function failure($message, $errors = [])
    {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }

    private function cleanText($value)
    {
        return is_string($value)
            ? trim($value)
            : '';
    }

    // ==========================================
    // SUBMISSION RATE LIMITING
    // ==========================================

    private function checkRateLimit()
    {
        $now = time();

        $attempts =
            $_SESSION['community_attempts'] ?? [];

        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts = array_values(
            array_filter(
                $attempts,
                function ($timestamp) use ($now) {
                    return is_int($timestamp) &&
                        $timestamp > ($now - 3600);
                }
            )
        );

        if (count($attempts) >= 5) {

            $_SESSION['community_attempts'] =
                $attempts;

            return false;
        }

        $attempts[] = $now;

        $_SESSION['community_attempts'] =
            $attempts;

        return true;
    }

    // ==========================================
    // PREPARE AND VALIDATE SUBMISSION
    // ==========================================

    private function validateSubmission(
        $userId,
        $data
    ) {
        $errors = [];

        $type = $this->cleanText(
            $data['submission_type'] ?? ''
        );

        $allowedTypes = [
            'membership',
            'collaboration',
            'volunteering',
            'partnership'
        ];

        if (!in_array(
            $type,
            $allowedTypes,
            true
        )) {
            $errors['submission_type'] =
                'Select a valid submission type.';
        }

        $fullName = $this->cleanText(
            $data['full_name'] ?? ''
        );

        $email = strtolower(
            $this->cleanText(
                $data['email'] ?? ''
            )
        );

        $phone = $this->cleanText(
            $data['phone'] ?? ''
        );

        $occupation = $this->cleanText(
            $data['occupation'] ?? ''
        );
        
        $interests = $this->cleanText(
            $data['interests'] ?? ''
        );

        $message = $this->cleanText(
            $data['message'] ?? ''
        );

        // Registered customers must use their
        // verified session identity.

        if ($userId !== null) {

            $user = $this->users->findById(
                $userId
            );

            if (
                !$user ||
                $user['status'] !== 'active' ||
                $user['role'] !== 'customer'
            ) {
                return $this->failure(
                    'An active customer account is required.'
                );
            }

            $fullName = $user['name'];
            $email = strtolower($user['email']);

            if ($phone === '') {
                $phone = $user['phone'] ?? '';
            }
        }

        // Validate full name.

        if (
            mb_strlen($fullName) < 2 ||
            mb_strlen($fullName) > 150
        ) {
            $errors['full_name'] =
                'Enter a valid full name.';
        }

        // Validate email address.

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) ||
            mb_strlen($email) > 255
        ) {
            $errors['email'] =
                'Enter a valid email address.';
        }

        // Validate optional phone number.

        if (
            $phone !== '' &&
            !preg_match(
                '/^\+?[0-9]{9,15}$/D',
                $phone
            )
        ) {
            $errors['phone'] =
                'Enter a valid phone number.';
        }

        // Validate optional organisation.

        if (mb_strlen($occupation) > 150) {
            $errors['occupation'] =
                'Occupation or organisation name is too long.';
        }
        
        if (mb_strlen($interests) > 150) {
            $errors['interests'] =
                'Interests must not exceed 150 characters.';
        }

        // Validate submission message.

        if (
            mb_strlen($message) < 10 ||
            mb_strlen($message) > 2000
        ) {
            $errors['message'] =
                'Your message must contain '
                . '10 to 2000 characters.';
        }

        // Required consent for processing
        // the community application.

        $consent =
            ($data['consent'] ?? '') === '1';

        if (!$consent) {
            $errors['consent'] =
                'You must consent to the processing '
                . 'of your submission.';
        }

        // Marketing consent is optional and
        // independent of application consent.

        $marketingConsent =
            ($data['marketing_consent'] ?? '') === '1';

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the information provided.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'submission_type' => $type,
                'full_name' => $fullName,
                'email' => $email,

                'phone' => $phone !== ''
                    ? $phone
                    : null,

                'occupation' => $occupation !== '' ? $occupation : null,
                'interests' => $interests !== '' ? $interests : null,

                'message' => $message,
                'consent' => 1,

                'marketing_consent' =>
                    $marketingConsent ? 1 : 0
            ]
        ];
    }

    // ==========================================
    // SEND SUBMISSION NOTIFICATIONS
    // ==========================================

    private function sendNotifications(
        $submissionId,
        $type
    ) {
        // Notify the applicant.

        try {
            $this->notifications->communityUpdated(
                $submissionId
            );

        } catch (Throwable $e) {
            error_log(
                'Community applicant notification failed.'
            );
        }

        // Notify authorised staff.

        $labels = [
            'membership' => 'membership application',
            'collaboration' => 'collaboration request',
            'volunteering' => 'volunteering application',
            'partnership' => 'partnership request'
        ];

        $label = $labels[$type]
            ?? 'community submission';

        try {
            $this->notifications->notifyStaff(
                'New community submission',
                'A new ' . $label
                    . ' requires your attention.',
                'general',
                $submissionId,
                'manage_community'
            );

        } catch (Throwable $e) {
            error_log(
                'Community staff notification failed.'
            );
        }
    }

    // ==========================================
    // SUBMIT COMMUNITY APPLICATION
    // ==========================================

    public function submit($userId, $data)
    {
        if (!$this->checkRateLimit()) {
            return $this->failure(
                'Too many submission attempts. '
                . 'Please try again later.'
            );
        }

        $validated = $this->validateSubmission(
            $userId,
            $data
        );

        if (!$validated['success']) {
            return $validated;
        }

        $submission = $validated['data'];

        try {

            // Prevent repeated applications of
            // the same type within 24 hours.

            if (
                $this->community->hasRecentSubmission(
                    $submission['email'],
                    $submission['submission_type']
                )
            ) {
                return $this->failure(
                    'You have already submitted a similar '
                    . 'request recently. Please allow our '
                    . 'team time to respond.'
                );
            }

            // CommunityClass creates the record
            // with a pending status.

            $submissionId =
                $this->community->create(
                    $submission,
                    $userId
                );

            if (!$submissionId) {
                throw new RuntimeException(
                    'Community submission could not be saved.'
                );
            }

        } catch (Throwable $e) {

            error_log(
                'Community submission failed.'
            );

            return $this->failure(
                'Unable to submit your request. '
                . 'Please try again later.'
            );
        }

        // Send notifications only after the
        // submission has been successfully saved.

        $this->sendNotifications(
            $submissionId,
            $submission['submission_type']
        );

        return [
            'success' => true,

            'submission_id' => $submissionId,

            'status' => 'pending',

            'message' =>
                'Thank you for your interest in the '
                . 'brandenpets community! Our team will '
                . 'review your submission and contact you.'
        ];
    }
}