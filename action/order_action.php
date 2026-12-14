<?php
class OrderAction
{
    private $orders;

    public function __construct()
    {
        $this->orders = new OrderClass();
    }

    public function getDetails($userId, $orderId)
    {
        return $this->orders->getCustomerDetails(
            $userId,
            $orderId
        );
    }

    public function track($userId, $data)
    {
        $trackingNumber = $data['tracking_number'] ?? '';

        if (!is_string($trackingNumber)) {
            return [
                'success' => false,
                'message' => 'Invalid tracking number.'
            ];
        }

        $trackingNumber = trim($trackingNumber);

        if (
            $trackingNumber === '' ||
            strlen($trackingNumber) > 100
        ) {
            return [
                'success' => false,
                'message' => 'Enter a valid tracking number.'
            ];
        }

        $tracking = $this->orders->trackOrder(
            $userId,
            $trackingNumber
        );

        if (!$tracking) {
            return [
                'success' => false,
                'message' => 'Tracking information not found.'
            ];
        }

        return [
            'success' => true,
            'tracking' => $tracking
        ];
    }

    public function requestCancellation($userId, $data)
    {
        $orderId = filter_var(
            $data['order_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $reason = $data['reason'] ?? '';

        if (!is_string($reason)) {
            $reason = '';
        }

        $reason = trim($reason);

        if (
            !$orderId ||
            $reason === '' ||
            mb_strlen($reason) > 500
        ) {
            return [
                'success' => false,
                'message' =>
                    'Provide a valid order and cancellation reason.'
            ];
        }

        $order = $this->orders->findCustomerOrder(
            $userId,
            $orderId
        );

        if (
            !$order ||
            !in_array(
                $order['order_status'],
                ['pending', 'confirmed', 'processing'],
                true
            )
        ) {
            return [
                'success' => false,
                'message' =>
                    'This order cannot be cancelled through this form.'
            ];
        }

        $users = new UserClass();
        $user = $users->findById($userId);

        if (!$user || $user['status'] !== 'active') {
            return [
                'success' => false,
                'message' => 'Active account required.'
            ];
        }

        $contacts = new ContactClass();

        if ($contacts->countRecentMessages($user['email']) >= 5) {
            return [
                'success' => false,
                'message' =>
                    'Too many support requests. Try again later.'
            ];
        }

        $messageId = $contacts->create([
            'full_name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? null,

            'subject' =>
                'Cancellation request: '
                . $order['order_number'],

            'message' =>
                'Order: ' . $order['order_number']
                . "\nReason: " . $reason,

            'source' => 'other'
        ], $userId);

        try {
            $notifications = new NotificationServiceClass();

            $notifications->notifyStaff(
                'Order cancellation request',
                'A customer has requested order cancellation.',
                'order',
                $orderId,
                'manage_orders'
            );

        } catch (Throwable $e) {
            error_log(
                'Cancellation notification failed.'
            );
        }

        return [
            'success' => true,
            'request_id' => $messageId,
            'message' =>
                'Your cancellation request has been submitted. '
                . 'The order is not cancelled until our team confirms it.'
        ];
    }
}
