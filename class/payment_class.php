<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I set the requirement for an order to be paid and processed only once, even when verification
 * is repeated, so that a customer is never charged twice, stock is never adjusted twice, and
 * the same payment cannot create duplicate confirmations when a webhook and a browser return
 * arrive for the same order.
 *
 * Code structure and execution:
 * I wrote the payment model to store and look up payment records by reference, so that every
 * payment can be traced back to one unique transaction and found quickly when Paystack reports
 * on it. I made it store the authorization URL together with its environment, so that the retry
 * flow can reuse the same checkout link for an unfinished payment and never mixes a test link
 * with a live one. I used locked status updates, so that two requests changing the same payment
 * at once cannot overwrite each other, and so that the payment action can tell a new
 * confirmation from a replay and only act on the first.
 *
 * AI assistance:
 * I used AI to add persistence for the hosted checkout URL and its test or live environment, so
 * that a customer who returns to an unfinished order is sent back to the correct checkout page
 * instead of starting a duplicate payment, and so that a stored link from one environment is
 * never used in the other.
 */

require_once __DIR__ . '/../core/base_class.php';

class PaymentClass extends BaseClass
{
    // Generate a unique payment reference
    public function getCheckoutUrl($paymentId, $mode)
    {
        $checkout = $this->fetchOne(
            'SELECT environment, authorization_url FROM payment_checkout_sessions WHERE payment_id = ?',
            'i',
            [$paymentId]
        );

        if ($checkout && $checkout['environment'] !== $mode) {
            throw new RuntimeException('Payment was initialized in a different environment.');
        }

        return $checkout['authorization_url'] ?? null;
    }

    public function saveCheckoutUrl($paymentId, $mode, $url)
    {
        $this->insert(
            'INSERT INTO payment_checkout_sessions (payment_id, environment, authorization_url)
             VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE payment_id = payment_id',
            'iss',
            [$paymentId, $mode, $url]
        );
    }

    public function generateReference()
    {
        return 'PL-PAY-' .
            strtoupper(bin2hex(random_bytes(16)));
    }

    // Create a pending payment record
    public function create($data)
    {
        $sql = "INSERT INTO payments
                (
                    order_id,
                    reference,
                    provider,
                    amount,
                    currency,
                    status
                )
                VALUES (?, ?, ?, ?, ?, 'pending')";

        return $this->insert(
            $sql,
            'issss',
            [
                $data['order_id'],
                $data['reference']
                    ?? $this->generateReference(),
                $data['provider'] ?? 'paystack',
                $data['amount'],
                $data['currency'] ?? 'GHS'
            ]
        );
    }

    // Find payment by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM payments WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Find payment by reference
    public function findByReference($reference)
    {
        return $this->fetchOne(
            "SELECT * FROM payments
             WHERE reference = ?",
            's',
            [$reference]
        );
    }

    // Lock payment record during transaction
    public function lockPayment($paymentId)
    {
        return $this->fetchOne(
            "SELECT * FROM payments
             WHERE id = ? FOR UPDATE",
            'i',
            [$paymentId]
        );
    }

    // Retrieve all payment attempts for an order
    public function getOrderPayments($orderId)
    {
        return $this->fetchAll(
            "SELECT * FROM payments
             WHERE order_id = ?
             ORDER BY created_at DESC, id DESC",
            'i',
            [$orderId]
        );
    }

    // Retrieve latest payment attempt
    public function getLatestPayment($orderId)
    {
        return $this->fetchOne(
            "SELECT * FROM payments
             WHERE order_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT 1",
            'i',
            [$orderId]
        );
    }

    // Retrieve successful payment
    public function getSuccessfulPayment($orderId)
    {
        return $this->fetchOne(
            "SELECT * FROM payments
             WHERE order_id = ?
             AND status = 'success'
             ORDER BY id ASC
             LIMIT 1",
            'i',
            [$orderId]
        );
    }

    // Check whether payment has already succeeded
    public function isPaid($orderId)
    {
        return $this->getSuccessfulPayment(
            $orderId
        ) !== null;
    }

    // Record successful payment after API verification
    // Caller must hold order and payment locks
    public function markSuccessful(
        $paymentId,
        $providerTransactionId,
        $paymentMethod,
        $paidAt
    ) {
        $payment = $this->lockPayment($paymentId);

        if (!$payment) {
            throw new RuntimeException(
                'Payment record not found.'
            );
        }

        // Handle repeated verification requests
        if ($payment['status'] === 'success') {
            if (
                (string) $payment['provider_transaction_id']
                !== (string) $providerTransactionId
            ) {
                throw new RuntimeException(
                    'Payment transaction mismatch.'
                );
            }

            return true;
        }

        if ($payment['status'] === 'refunded') {
            throw new RuntimeException(
                'Payment has already been refunded.'
            );
        }

        $sql = "UPDATE payments
                SET provider_transaction_id = ?,
                    payment_method = ?,
                    status = 'success',
                    verified_at = NOW(),
                    paid_at = ?
                WHERE id = ?
                AND status IN (
                    'pending',
                    'failed',
                    'abandoned'
                )";

        return $this->modify(
            $sql,
            'sssi',
            [
                $providerTransactionId,
                $paymentMethod,
                $paidAt,
                $paymentId
            ]
        ) === 1;
    }

    // Record a failed payment attempt
    public function markFailed($paymentId)
    {
        return $this->modify(
            "UPDATE payments
             SET status = 'failed',
                 verified_at = NOW()
             WHERE id = ?
             AND status = 'pending'",
            'i',
            [$paymentId]
        );
    }

    // Record abandoned payment attempt
    public function markAbandoned($paymentId)
    {
        return $this->modify(
            "UPDATE payments
             SET status = 'abandoned'
             WHERE id = ?
             AND status = 'pending'",
            'i',
            [$paymentId]
        );
    }

    // Mark payment as fully refunded
    // Only after completed refunds equal payment amount
    public function markRefunded($paymentId)
    {
        return $this->modify(
            "UPDATE payments
             SET status = 'refunded'
             WHERE id = ?
             AND status = 'success'
             AND amount = (
                 SELECT COALESCE(SUM(r.amount), 0)
                 FROM refunds r
                 WHERE r.payment_id = ?
                 AND r.status = 'completed'
             )",
            'ii',
            [$paymentId, $paymentId]
        );
    }

    // ==========================================
    // REFUND MANAGEMENT
    // ==========================================

    // Generate internal refund reference
    public function generateRefundReference()
    {
        return 'PL-REF-' .
            strtoupper(bin2hex(random_bytes(16)));
    }

    // Calculate amount already refunded
    public function getRefundedAmount($paymentId)
    {
        $result = $this->fetchOne(
            "SELECT COALESCE(SUM(amount), 0.00) AS total
             FROM refunds
             WHERE payment_id = ?
             AND status = 'completed'",
            'i',
            [$paymentId]
        );

        return $result['total'];
    }

    // Calculate amount available for new refunds
    public function getRefundableAmount($paymentId)
    {
        $sql = "SELECT GREATEST(
                    p.amount - COALESCE((
                        SELECT SUM(r.amount)
                        FROM refunds r
                        WHERE r.payment_id = p.id
                        AND r.status IN (
                            'pending',
                            'processing',
                            'completed'
                        )
                    ), 0),
                    0
                ) AS refundable_amount

                FROM payments p

                WHERE p.id = ?
                AND p.status = 'success'";

        $result = $this->fetchOne(
            $sql,
            'i',
            [$paymentId]
        );

        return $result['refundable_amount'] ?? '0.00';
    }

    // Convert monetary amount to integer pesewas
    private function toPesewas($amount)
    {
        $amount = (string) $amount;

        if (!preg_match(
            '/^\d{1,10}(\.\d{1,2})?$/',
            $amount
        )) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }

        $parts = explode('.', $amount, 2);

        return ((int) $parts[0] * 100) +
            (int) str_pad(
                $parts[1] ?? '',
                2,
                '0',
                STR_PAD_RIGHT
            );
    }

    // Create a pending refund
    public function createRefund(
        $paymentId,
        $amount,
        $reason,
        $processedBy = null
    ) {
        $amountPesewas = $this->toPesewas($amount);

        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException(
                'Refund amount must be positive.'
            );
        }

        $this->beginTransaction();

        try {
            $payment = $this->lockPayment($paymentId);

            if (
                !$payment ||
                $payment['status'] !== 'success'
            ) {
                throw new RuntimeException(
                    'Only successful payments can be refunded.'
                );
            }

            $available = $this->toPesewas(
                $this->getRefundableAmount($paymentId)
            );

            if ($amountPesewas > $available) {
                throw new RuntimeException(
                    'Refund exceeds available amount.'
                );
            }

            $sql = "INSERT INTO refunds
                    (
                        payment_id,
                        processed_by,
                        refund_reference,
                        amount,
                        reason,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, 'pending')";

            $refundId = $this->insert(
                $sql,
                'iisss',
                [
                    $paymentId,
                    $processedBy,
                    $this->generateRefundReference(),
                    $amount,
                    $reason
                ]
            );

            $this->commit();

            return $refundId;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve refund by ID
    public function findRefund($refundId)
    {
        return $this->fetchOne(
            "SELECT * FROM refunds WHERE id = ?",
            'i',
            [$refundId]
        );
    }

    // Retrieve refund by reference
    public function findRefundByReference($reference)
    {
        return $this->fetchOne(
            "SELECT * FROM refunds
             WHERE refund_reference = ?",
            's',
            [$reference]
        );
    }

    // Retrieve refunds for a payment
    public function getRefunds($paymentId)
    {
        return $this->fetchAll(
            "SELECT * FROM refunds
             WHERE payment_id = ?
             ORDER BY created_at DESC, id DESC",
            'i',
            [$paymentId]
        );
    }

    // Update refund status
    // Completion requires verified provider evidence
    public function updateRefundStatus(
        $refundId,
        $status
    ) {
        $transitions = [
            'pending' => ['processing', 'failed'],
            'processing' => ['completed', 'failed'],
            'completed' => [],
            'failed' => []
        ];

        $refund = $this->findRefund($refundId);

        if (!$refund) {
            throw new RuntimeException(
                'Refund not found.'
            );
        }

        if ($refund['status'] === $status) {
            return true;
        }

        if (!in_array(
            $status,
            $transitions[$refund['status']] ?? [],
            true
        )) {
            throw new RuntimeException(
                'Invalid refund status transition.'
            );
        }

        $sql = "UPDATE refunds
                SET status = ?,

                    processed_at = CASE
                        WHEN ? IN ('completed', 'failed')
                        THEN NOW()
                        ELSE processed_at
                    END

                WHERE id = ?
                AND status = ?";

        return $this->modify(
            $sql,
            'ssis',
            [
                $status,
                $status,
                $refundId,
                $refund['status']
            ]
        ) === 1;
    }

    // ==========================================
    // ADMIN PAYMENT MANAGEMENT
    // ==========================================

    // Retrieve payments for admin
    public function getAllAdmin(
        $search = '',
        $status = '',
        $limit = 20,
        $offset = 0
    ) {
        $search = '%' . $search . '%';

        $sql = "SELECT p.*,
                       o.order_number,
                       u.name AS customer_name,
                       u.email AS customer_email

                FROM payments p

                INNER JOIN orders o
                    ON p.order_id = o.id

                INNER JOIN users u
                    ON o.user_id = u.id

                WHERE (
                    p.reference LIKE ?
                    OR o.order_number LIKE ?
                    OR u.name LIKE ?
                    OR u.email LIKE ?
                )";

        $types = 'ssss';

        $params = [
            $search,
            $search,
            $search,
            $search
        ];

        if ($status !== '') {
            $sql .= " AND p.status = ?";
            $types .= 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY p.created_at DESC, p.id DESC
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

    // Retrieve all refunds for admin
    public function getAllRefunds(
        $status = '',
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT r.*,
                       p.reference AS payment_reference,
                       o.order_number,
                       u.name AS customer_name

                FROM refunds r

                INNER JOIN payments p
                    ON r.payment_id = p.id

                INNER JOIN orders o
                    ON p.order_id = o.id

                INNER JOIN users u
                    ON o.user_id = u.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        if ($status !== '') {
            $sql .= " AND r.status = ?";
            $types .= 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY r.created_at DESC, r.id DESC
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

    // Payment statistics for admin dashboard
    public function getStatistics()
    {
        $sql = "SELECT COUNT(*) AS total_payments,

                       COALESCE(SUM(
                           status = 'success'
                       ), 0) AS successful_payments,

                       COALESCE(SUM(
                           status = 'failed'
                       ), 0) AS failed_payments,

                       COALESCE(SUM(
                           status = 'pending'
                       ), 0) AS pending_payments,

                       COALESCE(SUM(
                           CASE
                               WHEN status IN (
                                   'success', 'refunded'
                               )
                               THEN amount
                               ELSE 0
                           END
                       ), 0) AS gross_collections,

                       (
                           SELECT COALESCE(
                               SUM(amount), 0
                           )
                           FROM refunds
                           WHERE status = 'completed'
                       ) AS total_refunds

                FROM payments";

        $result = $this->fetchOne($sql);

        $net = $this->fetchOne(
            "SELECT
                COALESCE((
                    SELECT SUM(amount)
                    FROM payments
                    WHERE status IN (
                        'success', 'refunded'
                    )
                ), 0)
                -
                COALESCE((
                    SELECT SUM(amount)
                    FROM refunds
                    WHERE status = 'completed'
                ), 0) AS net_collections"
        );

        $result['net_collections'] =
            $net['net_collections'];

        return $result;
    }
}
