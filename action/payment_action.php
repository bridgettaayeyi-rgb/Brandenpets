<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I picked Paystack for the project, so that customers could pay online with a gateway that
 * supports the payment methods they commonly use. I tested the local payment flow, so that I
 * could confirm the whole process worked using test credentials before the site went live.
 *
 * Code structure and execution:
 * I wrote this action to initialize hosted checkout, so that customers enter their card or
 * mobile money details on Paystack's secure page and the site never handles them directly. I
 * also made it handle the later verification, so that an order is only marked as paid after the
 * payment has been confirmed. I made it verify with Paystack before acquiring any database
 * locks, so that the locks are not held open while waiting on a slow network call. I then lock
 * the order and payment, so that two requests (for example, a customer returning to the site
 * and a webhook arriving at the same moment) cannot process the same payment at once. I check
 * for an existing paid result, so that a payment already confirmed is not processed again. I
 * record the confirmation without reserving stock a second time, because stock was already
 * reserved when the order was created and reserving it again would wrongly reduce inventory.
 *
 * AI assistance:
 * I used AI to correct the verification result handling, so that failed or unexpected responses
 * from Paystack are not treated as successful payments. I also used it to add checkout URL
 * reuse, so that a customer who returns to pay an unfinished order is sent to the same checkout
 * instead of creating duplicate payment attempts. Finally, I used it to update the webhook
 * processing, so that payment confirmations from Paystack are handled reliably even if the
 * customer closes the browser before returning to the site.
 */
class PaymentAction
{
    private $db;
    private $orders;
    private $payments;
    private $gateway;

    public function __construct(?PaymentGatewayClass $gateway = null)
    {
        $this->db = Database::connect();
        $this->orders = new OrderClass();
        $this->payments = new PaymentClass();
        $this->gateway = $gateway ?? new PaymentGatewayClass();
    }

    public function initialize($userId, $orderId)
    {
        $order = $this->orders->findCustomerOrder(
            $userId,
            $orderId
        );

        if (
            !$order ||
            $order['order_status'] !== 'pending' ||
            $order['payment_status'] === 'paid'
        ) {
            return [
                'success' => false,
                'message' => 'This order cannot be paid.'
            ];
        }

        $payment = $this->payments->getLatestPayment(
            $orderId
        );

        if (
            !$payment ||
            !in_array(
                $payment['status'],
                ['pending', 'failed', 'abandoned'],
                true
            )
        ) {
            return [
                'success' => false,
                'message' => 'Payment record unavailable.'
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

        try {
            // First check whether payment already succeeded.
            $verification = $this->gateway->verifyPayment(
                $payment['reference'],
                $payment['amount'],
                $payment['currency']
            );

            if (!empty($verification['verified'])) {
                return $this->verify(
                    $payment['reference'],
                    $userId
                );
            }

        } catch (Throwable $e) {
            // An uninitialized reference may not exist yet.
            // Do not interpret this as proof of payment failure.
        }

        try {
            $authorizationUrl = $this->payments->getCheckoutUrl($payment['id'], PAYSTACK_MODE);
            if ($authorizationUrl === null) {
                $result = $this->gateway->initializeTransaction(
                    $user['email'],
                    $payment['amount'],
                    $payment['reference'],
                    [
                        'order_id' => $orderId,
                        'order_number' => $order['order_number']
                    ]
                );
                $authorizationUrl = $result['authorization_url'];
                $this->payments->saveCheckoutUrl($payment['id'], PAYSTACK_MODE, $authorizationUrl);
            }

            return [
                'success' => true,
                'paid' => false,
                'authorization_url' => $authorizationUrl,
                'reference' => $payment['reference']
            ];

        } catch (Throwable $e) {
            error_log(
                'Paystack initialization failed for order '
                . $orderId
            );

            return [
                'success' => false,
                'order_id' => $orderId,
                'message' =>
                    'Your order has been saved, but payment '
                    . 'could not be initialized. Check My Orders.'
            ];
        }
    }

    public function verify($reference, $userId = null)
    {
        if (
            !is_string($reference) ||
            !preg_match(
                '/^[A-Za-z0-9._=-]{1,150}$/D',
                $reference
            )
        ) {
            return [
                'success' => false,
                'message' => 'Invalid payment reference.'
            ];
        }

        $payment = $this->payments->findByReference(
            $reference
        );

        if (!$payment) {
            return [
                'success' => false,
                'message' => 'Payment not found.'
            ];
        }

        $order = $this->orders->findById(
            $payment['order_id']
        );

        if (
            !$order ||
            (
                $userId !== null &&
                (int) $order['user_id'] !== (int) $userId
            )
        ) {
            return [
                'success' => false,
                'message' => 'Payment not found.'
            ];
        }

        // Already processed: do not repeat fulfilment.
        if (
            $payment['status'] === 'success' &&
            $order['payment_status'] === 'paid'
        ) {
            return [
                'success' => true,
                'paid' => true,
                'order_id' => $order['id'],
                'already_processed' => true
            ];
        }

        try {
            $this->payments->getCheckoutUrl($payment['id'], PAYSTACK_MODE);
            // External request occurs before database locks.
            $verified = $this->gateway->verifyPayment(
                $reference,
                $payment['amount'],
                $payment['currency']
            );

        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' =>
                    'Payment verification is temporarily unavailable.'
            ];
        }

        if (empty($verified['verified'])) {
            return [
                'success' => false,
                'message' =>
                    'Payment has not been confirmed. '
                    . 'Check your order again before retrying.'
            ];
        }

        $this->db->begin_transaction();

        try {
            // Always lock order before payment.
            $lockedOrder = $this->orders->lockOrder(
                $order['id']
            );

            $lockedPayment = $this->payments->lockPayment(
                $payment['id']
            );

            if (!$lockedOrder || !$lockedPayment) {
                throw new RuntimeException(
                    'Payment record unavailable.'
                );
            }

            if (
                $lockedPayment['status'] === 'success' &&
                $lockedOrder['payment_status'] === 'paid'
            ) {
                $this->db->commit();

                return [
                    'success' => true,
                    'paid' => true,
                    'order_id' => $order['id'],
                    'already_processed' => true
                ];
            }

            if (
                $lockedOrder['order_status'] !== 'pending' ||
                !in_array(
                    $lockedOrder['payment_status'],
                    ['pending', 'failed'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Payment requires manual reconciliation.'
                );
            }

            $paymentRecorded = $this->payments->markSuccessful(
                $lockedPayment['id'],
                $verified['transaction_id'],
                $verified['payment_method'] ?? null,
                $verified['paid_at']
            );

            if (!$paymentRecorded) {
                throw new RuntimeException('Payment status could not be recorded.');
            }

            $this->orders->updatePaymentStatus(
                $lockedOrder['id'],
                'paid'
            );

            $confirmed = $this->orders->updateStatus(
                $lockedOrder['id'],
                'confirmed',
                null,
                'Payment verified through Paystack.'
            );

            if (!$confirmed) {
                throw new RuntimeException(
                    'Order confirmation failed.'
                );
            }

            if (
                $lockedOrder['delivery_method'] === 'delivery' &&
                !$this->orders->getDelivery($lockedOrder['id'])
            ) {
                $this->orders->createDelivery(
                    $lockedOrder['id'],
                    [
                        'tracking_number' =>
                            $this->orders->generateTrackingNumber()
                    ]
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollback();

            error_log(
                'Verified payment requires reconciliation: '
                . $reference
            );

            return [
                'success' => false,
                'message' =>
                    'Payment requires reconciliation. '
                    . 'Please contact our team before paying again.'
            ];
        }

        // Notifications occur only after the transaction commits.
        try {
            $notifications = new NotificationServiceClass();

            $notifications->paymentSuccessful(
                $payment['id']
            );

        } catch (Throwable $e) {
            error_log(
                'Payment notification failed for order '
                . $order['id']
            );
        }

        return [
            'success' => true,
            'paid' => true,
            'order_id' => $order['id'],
            'already_processed' => false
        ];
    }

    public function webhook($payload, $signature, $signedHeader = '')
    {
        if (!$this->gateway->verifyWebhookSignature(
            $payload,
            $signature,
            $signedHeader
        )) {
            return [
                'success' => false,
                'http_status' => 401
            ];
        }

        try {
            $event = $this->gateway->parseWebhook($payload, $signature, $signedHeader);

            if (($event['event'] ?? '') !== 'charge.success') {
                return [
                    'success' => true,
                    'http_status' => 200
                ];
            }

            $reference = $event['data']['reference'] ?? '';

            if (!is_string($reference) || !$this->payments->findByReference($reference)) {
                // Ignore transactions unrelated to this website.
                return [
                    'success' => true,
                    'http_status' => 200
                ];
            }

            $result = $this->verify($reference);

            return [
                'success' => $result['success'],
                'http_status' => $result['success']
                    ? 200
                    : 503
            ];

        } catch (Throwable $e) {
            return [
                'success' => false,
                'http_status' => 503
            ];
        }
    }
}
