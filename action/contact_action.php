<?php
class ContactAction
{
    private $contacts;
    private $users;
    private $notifications;

    public function __construct()
    {
        $this->contacts = new ContactClass();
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
            $_SESSION['contact_attempts'] ?? [];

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

            $_SESSION['contact_attempts'] =
                $attempts;

            return false;
        }

        $attempts[] = $now;

        $_SESSION['contact_attempts'] =
            $attempts;

        return true;
    }

    // ==========================================
    // VALIDATE CONTACT MESSAGE
    // ==========================================

    private function validateMessage($userId, $data)
    {
        $errors = [];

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

        $subject = $this->cleanText(
            $data['subject'] ?? ''
        );

        $message = $this->cleanText(
            $data['message'] ?? ''
        );

        $source = $this->cleanText(
            $data['source'] ?? 'contact'
        );

        // Registered customers must use
        // their existing account identity.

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

            $email = strtolower(
                $user['email']
            );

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

        // Validate message subject.

        if (
            mb_strlen($subject) < 3 ||
            mb_strlen($subject) > 200
        ) {
            $errors['subject'] =
                'Enter a subject between '
                . '3 and 200 characters.';
        }

        // Validate message content.

        if (
            mb_strlen($message) < 10 ||
            mb_strlen($message) > 3000
        ) {
            $errors['message'] =
                'Your message must contain '
                . '10 to 3000 characters.';
        }

        // Validate enquiry source.

        $allowedSources = [
            'contact',
            'ask_our_team',
            'community',
            'help_centre',
            'other'
        ];

        if (!in_array(
            $source,
            $allowedSources,
            true
        )) {
            $errors['source'] =
                'Invalid enquiry source.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the information provided.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'full_name' => $fullName,
                'email' => $email,

                'phone' => $phone !== ''
                    ? $phone
                    : null,

                'subject' => $subject,
                'message' => $message,
                'source' => $source
            ]
        ];
    }

    // ==========================================
    // NOTIFY CUSTOMER AND STAFF
    // ==========================================

    private function sendNotifications(
        $messageId,
        $userId,
        $data
    ) {
        $title = 'Message received';

        $message =
            'Thank you for contacting brandenpets. '
            . 'We have received your enquiry and '
            . 'our team will respond as soon as possible.';

        // Registered customers receive
        // an in-app acknowledgement.

        if ($userId !== null) {

            try {
                $this->notifications->notify(
                    $userId,
                    $title,
                    $message,
                    'support',
                    $messageId,
                    url('account_notifications'),
                    false
                );

            } catch (Throwable $e) {
                error_log(
                    'Contact acknowledgement failed.'
                );
            }
        }

        // Guest acknowledgements are displayed
        // through the successful form response.
        // Avoid sending automatic emails to
        // unverified guest email addresses.

        $sourceLabels = [
            'contact' => 'contact enquiry',
            'ask_our_team' => 'Ask Our Team enquiry',
            'community' => 'community enquiry',
            'help_centre' => 'support request',
            'other' => 'customer enquiry'
        ];

        $label = $sourceLabels[$data['source']]
            ?? 'customer enquiry';

        // Notify authorised support staff.

        try {
            $this->notifications->notifyStaff(
                'New customer message',
                'A new ' . $label
                    . ' requires your attention.',
                'support',
                $messageId,
                'manage_contacts'
            );

        } catch (Throwable $e) {
            error_log(
                'Contact staff notification failed.'
            );
        }
    }

    // ==========================================
    // SUBMIT CONTACT MESSAGE
    // ==========================================

    public function submit($userId, $data)
    {
        // Session-based submission limit.

        if (!$this->checkRateLimit()) {
            return $this->failure(
                'Too many submission attempts. '
                . 'Please try again later.'
            );
        }

        // Validate submitted information.

        $validated = $this->validateMessage(
            $userId,
            $data
        );

        if (!$validated['success']) {
            return $validated;
        }

        $contactData = $validated['data'];

        try {

            // Database-based email rate limit.
            // Maximum five messages per hour.

            $recentMessages =
                $this->contacts->countRecentMessages(
                    $contactData['email']
                );

            if ($recentMessages >= 5) {
                return $this->failure(
                    'Too many messages have been submitted. '
                    . 'Please allow our team time to respond.'
                );
            }

            // ContactClass creates the message
            // with an unread status.

            $messageId = $this->contacts->create(
                $contactData,
                $userId
            );

            if (!$messageId) {
                throw new RuntimeException(
                    'Contact message could not be saved.'
                );
            }

        } catch (Throwable $e) {

            error_log(
                'Contact message submission failed.'
            );

            return $this->failure(
                'Unable to submit your message. '
                . 'Please try again later.'
            );
        }

        // Notifications must only be sent
        // after successful database storage.

        $this->sendNotifications(
            $messageId,
            $userId,
            $contactData
        );

        return [
            'success' => true,

            'message_id' => $messageId,

            'status' => 'unread',

            'message' =>
                'Thank you for contacting brandenpets! '
                . 'Your message has been received. '
                . 'Our team will get back to you.'
        ];
    }
}