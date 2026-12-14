<?php

require_once __DIR__ . '/notification_class.php';
require_once __DIR__ . '/email_class.php';
require_once __DIR__ . '/user_class.php';
require_once __DIR__ . '/../core/base_class.php';

class NotificationServiceClass extends BaseClass
{
    private $notifications;
    private $email;
    private $users;

    public function __construct()
    {
        parent::__construct();

        $this->notifications = new NotificationClass();
        $this->email = new EmailClass();
        $this->users = new UserClass();
    }

    // ==========================================
    // GENERAL NOTIFICATION DELIVERY
    // ==========================================

    public function notify(
        $userId,
        $title,
        $message,
        $type = 'general',
        $relatedId = null,
        $actionUrl = null,
        $sendEmail = false
    ) {
        $user = $this->users->findById($userId);
    
        if (!$user || $user['status'] !== 'active') {
            return [
                'success' => false,
                'notification_id' => null,
                'email_sent' => false,
                'message' => 'Active recipient not found.'
            ];
        }
    
        try {
            $notificationId = $this->notifications->create(
                $userId,
                [
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'related_id' => $relatedId,
                    'action_url' => $actionUrl
                ]
            );
    
            if (!$notificationId) {
                return [
                    'success' => false,
                    'notification_id' => null,
                    'email_sent' => false,
                    'message' => 'Notification could not be created.'
                ];
            }
    
        } catch (Throwable $e) {
            error_log(
                'Notification creation failed for user ID: '
                . $userId
            );
    
            return [
                'success' => false,
                'notification_id' => null,
                'email_sent' => false,
                'message' => 'Notification could not be created.'
            ];
        }
    
        $emailSent = null;
    
        // Email failure must not undo a successfully
        // created in-app notification.
    
        if ($sendEmail) {
            try {
                $emailSent = (bool) $this->email
                    ->sendNotification(
                        $user['email'],
                        $user['name'],
                        $title,
                        $message
                    );
    
                if (!$emailSent) {
                    error_log(
                        'Notification email delivery failed. '
                        . 'Notification ID: '
                        . $notificationId
                    );
                }
    
            } catch (Throwable $e) {
                $emailSent = false;
    
                error_log(
                    'Notification email error. '
                    . 'Notification ID: '
                    . $notificationId
                );
            }
        }
    
        return [
            'success' => true,
            'notification_id' => $notificationId,
            'email_sent' => $emailSent
        ];
    }
    private function skipped()
    {
    return [
        'success' => false,
        'notification_id' => null,
        'email_sent' => null,
        'message' => 'Notification event is not applicable.'
    ];
    }

    // ==========================================
    // ACCOUNT NOTIFICATIONS
    // ==========================================

    public function welcome($userId)
    {
        return $this->notify(
            $userId,
            'Welcome to brandenpets!',
            'Your account has been created successfully. '
            . 'Explore our shop, services and pet-care community.',
            'account',
            $userId,
            url('account'),
            true
        );
    }

    public function passwordChanged($userId)
    {
        return $this->notify(
            $userId,
            'Password changed',
            'Your account password has been updated. '
            . 'If you did not make this change, '
            . 'contact our support team immediately.',
            'account',
            $userId,
            url('account_security'),
            true
        );
    }

    // ==========================================
    // ORDER NOTIFICATIONS
    // ==========================================

    public function orderCreated($orderId)
    {
        $order = $this->fetchOne(
            "SELECT id,
                    user_id,
                    order_number,
                    total_amount,
                    order_status,
                    payment_status

             FROM orders
             WHERE id = ?",
            'i',
            [$orderId]
        );

        if (
            !$order ||
            $order['order_status'] !== 'pending' ||
            $order['payment_status'] !== 'pending'
        ) {
            return $this->skipped();
        }

        return $this->notify(
            $order['user_id'],
            'Order received',
            'Your order ' . $order['order_number']
            . ' has been created. Your total is GHS '
            . number_format(
                (float) $order['total_amount'],
                2
            )
            . '. Payment is awaiting confirmation.',
            'order',
            $orderId,
            url('account_order_details', ['id' => $orderId]),
            true
        );
    }

    public function orderStatusChanged($orderId)
    {
        $order = $this->fetchOne(
            "SELECT id,
                    user_id,
                    order_number,
                    order_status

             FROM orders
             WHERE id = ?",
            'i',
            [$orderId]
        );

        if (!$order) {
            return $this->skipped();
        }

        $number = $order['order_number'];

        $messages = [
            'confirmed' => [
                'Order confirmed',
                'Your order ' . $number
                . ' has been confirmed.'
            ],

            'processing' => [
                'Order being prepared',
                'We are preparing your order ' . $number . '.'
            ],

            'shipped' => [
                'Order dispatched',
                'Your order ' . $number
                . ' has been dispatched.'
            ],

            'delivered' => [
                'Order delivered',
                'Your order ' . $number
                . ' has been marked as delivered.'
            ],

            'cancelled' => [
                'Order cancelled',
                'Your order ' . $number
                . ' has been cancelled. '
                . 'Check your order details for payment '
                . 'or refund information.'
            ]
        ];

        $status = $order['order_status'];

        if (!isset($messages[$status])) {
            return $this->skipped();
        }

        return $this->notify(
            $order['user_id'],
            $messages[$status][0],
            $messages[$status][1],
            'order',
            $orderId,
            url('account_order_details', ['id' => $orderId]),
            true
        );
    }

    // ==========================================
    // PAYMENT NOTIFICATIONS
    // ==========================================

    public function paymentSuccessful($paymentId)
    {
        $payment = $this->fetchOne(
            "SELECT p.id,
                    p.amount,
                    p.currency,
                    p.status,
                    p.verified_at,
                    o.id AS order_id,
                    o.user_id,
                    o.order_number,
                    o.payment_status

             FROM payments p

             INNER JOIN orders o
                 ON p.order_id = o.id

             WHERE p.id = ?",
            'i',
            [$paymentId]
        );

        if (
            !$payment ||
            $payment['status'] !== 'success' ||
            empty($payment['verified_at']) ||
            $payment['payment_status'] !== 'paid'
        ) {
            return $this->skipped();
        }

        return $this->notify(
            $payment['user_id'],
            'Payment successful',
            'Your payment of '
            . $payment['currency'] . ' '
            . number_format(
                (float) $payment['amount'],
                2
            )
            . ' for order '
            . $payment['order_number']
            . ' has been verified successfully.',
            'payment',
            $paymentId,
            url(
                'account_order_details',
                ['id' => $payment['order_id']]
            ),
            true
        );
    }

    public function paymentFailed($paymentId)
    {
        $payment = $this->fetchOne(
            "SELECT p.id,
                    p.status,
                    o.id AS order_id,
                    o.user_id,
                    o.order_number,
                    o.payment_status,
                    o.order_status

             FROM payments p

             INNER JOIN orders o
                 ON p.order_id = o.id

             WHERE p.id = ?",
            'i',
            [$paymentId]
        );

        if (
            !$payment ||
            !in_array(
                $payment['status'],
                ['failed', 'abandoned'],
                true
            ) ||
            !in_array(
                $payment['payment_status'],
                ['pending', 'failed'],
                true
            )
        ) {
            return $this->skipped();
        }

        return $this->notify(
            $payment['user_id'],
            'Payment not completed',
            'Payment for order '
            . $payment['order_number']
            . ' was not completed. '
            . 'Review your order status before attempting '
            . 'another payment.',
            'payment',
            $paymentId,
            url(
                'account_order_details',
                ['id' => $payment['order_id']]
            ),
            true
        );
    }

    public function refundCompleted($refundId)
    {
        $refund = $this->fetchOne(
            "SELECT r.id,
                    r.amount,
                    r.status,
                    p.currency,
                    o.id AS order_id,
                    o.user_id,
                    o.order_number

             FROM refunds r

             INNER JOIN payments p
                 ON r.payment_id = p.id

             INNER JOIN orders o
                 ON p.order_id = o.id

             WHERE r.id = ?",
            'i',
            [$refundId]
        );

        if (
            !$refund ||
            $refund['status'] !== 'completed'
        ) {
            return $this->skipped();
        }

        return $this->notify(
            $refund['user_id'],
            'Refund processed',
            'A refund of '
            . $refund['currency'] . ' '
            . number_format(
                (float) $refund['amount'],
                2
            )
            . ' for order '
            . $refund['order_number']
            . ' has been marked as completed. '
            . 'Your payment provider may require '
            . 'additional processing time.',
            'payment',
            $refundId,
            url(
                'account_order_details',
                ['id' => $refund['order_id']]
            ),
            true
        );
    }

    // ==========================================
    // APPOINTMENT NOTIFICATIONS
    // ==========================================

    public function appointmentUpdated($appointmentId)
    {
        $record = $this->fetchOne(
            "SELECT a.*,
                    s.name AS service_name

             FROM appointments a

             INNER JOIN services s
                 ON a.service_id = s.id

             WHERE a.id = ?",
            'i',
            [$appointmentId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $service = $record['service_name'];
        $number = $record['appointment_number'];

        $schedule = '';

        if (
            !empty($record['confirmed_date']) &&
            !empty($record['confirmed_time'])
        ) {
            $schedule = ' on '
                . date(
                    'd M Y',
                    strtotime($record['confirmed_date'])
                )
                . ' at '
                . date(
                    'g:i A',
                    strtotime($record['confirmed_time'])
                );
        }

        $messages = [
            'pending' => [
                'Appointment request received',
                'Your request for ' . $service
                . ' (' . $number . ') has been received. '
                . 'Our team will review your request.'
            ],

            'confirmed' => [
                'Appointment confirmed',
                'Your ' . $service
                . ' appointment has been confirmed'
                . $schedule . '.'
            ],

            'reschedule_requested' => [
                'Reschedule request received',
                'Your appointment rescheduling request '
                . 'has been received. '
                . 'Please await confirmation.'
            ],

            'completed' => [
                'Appointment completed',
                'Your ' . $service
                . ' appointment has been completed. '
                . 'We would love to hear your feedback.'
            ],

            'cancelled' => [
                'Appointment cancelled',
                'Your ' . $service
                . ' appointment has been cancelled.'
            ],

            'declined' => [
                'Appointment request declined',
                'We could not confirm your request for '
                . $service . '. '
                . 'Please contact us or request another date.'
            ],

            'no_show' => [
                'Appointment missed',
                'Your ' . $service
                . ' appointment has been marked as missed. '
                . 'Contact our team if you need assistance.'
            ]
        ];

        $status = $record['status'];

        if (!isset($messages[$status])) {
            return $this->skipped();
        }

        return $this->notify(
            $record['user_id'],
            $messages[$status][0],
            $messages[$status][1],
            'appointment',
            $appointmentId,
            url('account_appointments'),
            true
        );
    }

    // ==========================================
    // TRAINING NOTIFICATIONS
    // ==========================================

    public function trainingUpdated($enrollmentId)
    {
        $record = $this->fetchOne(
            "SELECT te.*,
                    tp.title AS training_title

             FROM training_enrollments te

             INNER JOIN training_programs tp
                 ON te.training_id = tp.id

             WHERE te.id = ?",
            'i',
            [$enrollmentId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $title = $record['training_title'];

        $messages = [
            'pending' => [
                'Training request received',
                'Your enrolment request for '
                . $title . ' has been received.'
            ],

            'confirmed' => [
                'Training enrolment confirmed',
                'Your enrolment in '
                . $title . ' has been confirmed. '
                . 'Sign in to view your lesson schedule.'
            ],

            'in_progress' => [
                'Training started',
                'Your training programme '
                . $title . ' is now in progress.'
            ],

            'completed' => [
                'Training completed',
                'Congratulations on completing '
                . $title . '!'
            ],

            'cancelled' => [
                'Training cancelled',
                'Your enrolment in '
                . $title . ' has been cancelled.'
            ],

            'declined' => [
                'Training request declined',
                'We could not confirm your enrolment in '
                . $title . '. Please contact our team.'
            ]
        ];

        if (!isset($messages[$record['status']])) {
            return $this->skipped();
        }

        $message = $messages[$record['status']];

        return $this->notify(
            $record['user_id'],
            $message[0],
            $message[1],
            'training',
            $enrollmentId,
            url('account_training'),
            true
        );
    }

    // ==========================================
    // PET INQUIRY NOTIFICATIONS
    // ==========================================

    public function petInquiryUpdated($inquiryId)
    {
        $record = $this->fetchOne(
            "SELECT pi.*,
                    pl.name AS pet_name

             FROM pet_inquiries pi

             INNER JOIN pet_listings pl
                 ON pi.pet_listing_id = pl.id

             WHERE pi.id = ?",
            'i',
            [$inquiryId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $messages = [
            'pending' => 'Your pet inquiry has been received.',

            'responded' => 'Our team has responded '
                . 'to your pet inquiry.',

            'approved' => 'Your pet inquiry has been approved. '
                . 'Our team will guide you through the next steps.',

            'declined' => 'We could not approve your pet inquiry.',

            'closed' => 'Your pet inquiry has been closed.'
        ];

        if (!isset($messages[$record['status']])) {
            return $this->skipped();
        }

        $title = 'Pet inquiry update';

        $message = 'Regarding '
            . $record['pet_name'] . ': '
            . $messages[$record['status']];

        if (!empty($record['user_id'])) {
            return $this->notify(
                $record['user_id'],
                $title,
                $message,
                'pet_inquiry',
                $inquiryId,
                url('account_pet_inquiries'),
                true
            );
        }

        return $this->notifyGuest(
            $record['email'],
            $record['name'],
            $title,
            $message
        );
    }

    // ==========================================
    // PHARMACY NOTIFICATIONS
    // ==========================================

    public function pharmacyRequestUpdated($requestId)
    {
        $record = $this->fetchOne(
            "SELECT id,
                    user_id,
                    status

             FROM pharmacy_requests
             WHERE id = ?",
            'i',
            [$requestId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $messages = [
            'pending' => 'Your pharmacy request has been received '
                . 'and is awaiting review.',

            'approved' => 'Your pharmacy request has been approved. '
                . 'Sign in or contact our team for the next steps.',

            'declined' => 'Your pharmacy request could not be approved. '
                . 'Please contact our team for assistance.',

            'expired' => 'Your pharmacy request has expired.',

            'fulfilled' => 'Your pharmacy request has been fulfilled.'
        ];

        if (!isset($messages[$record['status']])) {
            return $this->skipped();
        }

        // Do not expose prescription details in emails.
        return $this->notify(
            $record['user_id'],
            'Pharmacy request update',
            $messages[$record['status']],
            'pharmacy',
            $requestId,
            url('account_pharmacy'),
            true
        );
    }

    // ==========================================
    // COMMUNITY NOTIFICATIONS
    // ==========================================

    public function communityUpdated($submissionId)
    {
        $record = $this->fetchOne(
            "SELECT * FROM community_submissions
             WHERE id = ?",
            'i',
            [$submissionId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $messages = [
            'pending' => 'Thank you for your interest in '
                . 'the brandenpets community.',

            'contacted' => 'Our team has reviewed your submission '
                . 'and marked it as contacted.',

            'accepted' => 'Your community submission has been accepted. '
                . 'We look forward to connecting with you.',

            'declined' => 'Thank you for your interest. '
                . 'We could not accept your submission at this time.'
        ];

        if (!isset($messages[$record['status']])) {
            return $this->skipped();
        }

        $title = 'Community submission update';
        $message = $messages[$record['status']];

        if (!empty($record['user_id'])) {
            return $this->notify(
                $record['user_id'],
                $title,
                $message,
                'general',
                $submissionId,
                url('community'),
                true
            );
        }

        return $this->notifyGuest(
            $record['email'],
            $record['full_name'],
            $title,
            $message
        );
    }

    // ==========================================
    // REVIEW NOTIFICATIONS
    // ==========================================

    public function reviewUpdated($reviewId)
    {
        $record = $this->fetchOne(
            "SELECT id,
                    user_id,
                    status

             FROM reviews
             WHERE id = ?",
            'i',
            [$reviewId]
        );

        if (!$record) {
            return $this->skipped();
        }

        $messages = [
            'pending' => 'Your review has been submitted '
                . 'and is awaiting moderation.',

            'approved' => 'Your review has been approved '
                . 'and published.',

            'rejected' => 'Your review could not be published. '
                . 'You may contact our team for clarification.'
        ];

        if (!isset($messages[$record['status']])) {
            return $this->skipped();
        }

        return $this->notify(
            $record['user_id'],
            'Review update',
            $messages[$record['status']],
            'general',
            $reviewId,
            url('reviews'),
            false
        );
    }

    // ==========================================
    // CONTACT AND SUPPORT NOTIFICATIONS
    // ==========================================

    public function contactResponse($messageId)
{
    $record = $this->fetchOne(
        "SELECT * FROM contact_messages
         WHERE id = ?",
        'i',
        [$messageId]
    );

    if (
        !$record ||
        empty($record['admin_response']) ||
        $record['status'] !== 'responded'
    ) {
        return $this->skipped();
    }

    $title = 'Response from brandenpets';

    $message = $record['admin_response'];

    // Registered customers receive an in-app
    // notification and an email response.

    if (!empty($record['user_id'])) {
        return $this->notify(
            $record['user_id'],
            $title,
            $message,
            'support',
            $messageId,
            url('account_notifications'),
            true
        );
    }

    // Guests receive their response by email.

    return $this->notifyGuest(
        $record['email'],
        $record['full_name'],
        $title,
        $message
    );
    }

        // ==========================================
    // STAFF NOTIFICATIONS
    // ==========================================

    public function notifyStaff(
        $title,
        $message,
        $type = 'support',
        $relatedId = null,
        $permission = null
    ) {
        if (
            $permission !== null &&
            (
                !is_string($permission) ||
                preg_match(
                    '/^[a-z][a-z0-9_]{0,49}$/D',
                    $permission
                ) !== 1 ||
                $permission === 'manage_ai'
            )
        ) {
            return 0;
        }

        $sql = "SELECT u.id
                FROM users u
                WHERE u.status = 'active'";

        $types = '';
        $params = [];

        // Professional pharmacy approval requires
        // explicit permission for every staff role.

        if ($permission === 'approve_pharmacy') {

            $sql .= " AND u.role IN (
                        'staff',
                        'admin',
                        'super_admin'
                      )
                      AND EXISTS (
                          SELECT 1
                          FROM staff_permissions sp
                          WHERE sp.user_id = u.id
                          AND sp.permission = ?
                      )";

            $types = 's';
            $params[] = $permission;

        } else {

            $sql .= " AND (
                        u.role IN (
                            'admin',
                            'super_admin'
                        )";

            if ($permission !== null) {
                $sql .= " OR (
                            u.role = 'staff'
                            AND EXISTS (
                                SELECT 1
                                FROM staff_permissions sp
                                WHERE sp.user_id = u.id
                                AND sp.permission = ?
                            )
                          )";

                $types = 's';
                $params[] = $permission;
            }

            $sql .= ")";
        }

        try {
            $staff = $this->fetchAll(
                $sql,
                $types,
                $params
            );

            if (empty($staff)) {
                return 0;
            }

            return $this->notifications->createForUsers(
                array_column($staff, 'id'),
                [
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'related_id' => $relatedId,
                    'action_url' => url('admin')
                ]
            );

        } catch (Throwable $e) {
            error_log(
                'Staff notification delivery failed.'
            );

            return 0;
        }
    }

    // ==========================================
    // GUEST EMAIL NOTIFICATIONS
    // ==========================================

    public function notifyGuest(
        $email,
        $name,
        $title,
        $message
    ) {
        if (!filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )) {
            return [
                'success' => false,
                'notification_id' => null,
                'email_sent' => false
            ];
        }

        try {
            $sent = (bool) $this->email
                ->sendNotification(
                    $email,
                    $name,
                    $title,
                    $message
                );

        } catch (Throwable $e) {
            $sent = false;
        }

        return [
            'success' => $sent,
            'notification_id' => null,
            'email_sent' => $sent
        ];
    }
}
