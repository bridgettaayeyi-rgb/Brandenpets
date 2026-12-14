<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I used Paystack as the checkout provider, so that customers could pay online through a
 * gateway that supports the payment methods they commonly use in Ghana. I set up my test
 * credentials locally, so that I could develop and test the payment flow without using real
 * money or exposing live keys on my machine.
 *
 * Code structure and execution:
 * I wrote the gateway to convert GHS amounts into pesewas, because Paystack expects amounts in
 * the smallest currency unit and a wrong conversion would charge the customer the wrong amount.
 * I made it call Paystack over HTTPS with cURL, so that payment data is encrypted in transit. I
 * made it validate the returned reference, amount, currency and mode, so that a response is only
 * accepted when it matches the order I actually created and cannot be swapped for a cheaper or
 * test payment. I made the webhook checks use the raw request body and an HMAC rather than the
 * parsed JSON, because re-encoding parsed data can change the bytes and break the signature
 * comparison, and because verifying the signature proves the request genuinely came from
 * Paystack and not from someone imitating it.
 *
 * AI assistance:
 * I used AI to add mode-specific key validation, so that test keys are only accepted in test
 * mode and live keys only in live mode, which prevents the two from being mixed up by accident.
 * I also used it to add support for timestamped webhook signatures, so that signed webhook
 * requests are checked against their timestamp and an old, captured request cannot be replayed
 * later to trigger a false confirmation.
 */

require_once __DIR__ . '/../core/config.php';

class PaymentGatewayClass
{
    private $secretKey;
    private $baseUrl;
    private $currency;

    public function __construct()
    {
        $this->secretKey = PAYSTACK_SECRET_KEY;
        $this->baseUrl = PAYSTACK_BASE_URL;
        $this->currency = PAYSTACK_CURRENCY;
    }

    // Check whether Paystack is configured
    public function isConfigured()
    {
        return (PAYSTACK_MODE !== 'live' || parse_url(BASE_URL, PHP_URL_SCHEME) === 'https') &&
            !empty($this->secretKey) &&
            preg_match(
                '/^sk_' . preg_quote(PAYSTACK_MODE, '/') . '_[a-zA-Z0-9]+$/D',
                $this->secretKey
            ) === 1;
    }

    // Convert Ghana cedis into pesewas
    public function toMinorUnits($amount)
    {
        if (
            !is_string($amount) &&
            !is_int($amount)
        ) {
            throw new InvalidArgumentException(
                'Amount must be a decimal string or integer.'
            );
        }

        $amount = (string) $amount;

        if (!preg_match(
            '/^\d{1,10}(\.\d{1,2})?$/',
            $amount
        )) {
            throw new InvalidArgumentException(
                'Invalid payment amount.'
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

    // Convert pesewas into Ghana cedis
    public function fromMinorUnits($amount)
    {
        if (
            !is_int($amount) ||
            $amount < 0
        ) {
            throw new InvalidArgumentException(
                'Invalid minor-unit amount.'
            );
        }

        return intdiv($amount, 100) . '.' .
            str_pad(
                (string) ($amount % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    // ==========================================
    // REUSABLE PAYSTACK API REQUEST
    // ==========================================

    private function request(
        $method,
        $endpoint,
        $data = null
    ) {
        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'Paystack is not configured.'
            );
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'PHP cURL extension is unavailable.'
            );
        }

        $url = rtrim($this->baseUrl, '/') .
            '/' . ltrim($endpoint, '/');

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Could not initialize payment request.'
            );
        }

        try {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,

                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' .
                        $this->secretKey,

                    'Content-Type: application/json',
                    'Accept: application/json'
                ]
            ]);

            if ($data !== null) {
                curl_setopt(
                    $ch,
                    CURLOPT_POSTFIELDS,
                    json_encode(
                        $data,
                        JSON_THROW_ON_ERROR
                    )
                );
            }

            $response = curl_exec($ch);

            $httpCode = curl_getinfo(
                $ch,
                CURLINFO_HTTP_CODE
            );

            if ($response === false) {
                error_log(
                    'Paystack connection error: ' .
                    curl_error($ch)
                );

                throw new RuntimeException(
                    'Payment service is temporarily unavailable.'
                );
            }

            $result = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR |
                JSON_BIGINT_AS_STRING
            );

            if (
                $httpCode < 200 ||
                $httpCode >= 300 ||
                !is_array($result) ||
                ($result['status'] ?? false) !== true
            ) {
                error_log(
                    'Paystack request failed. HTTP status: ' .
                    $httpCode
                );

                throw new RuntimeException(
                    'The payment provider could not complete the request.'
                );
            }

            return $result['data'] ?? [];

        } finally {
            curl_close($ch);
        }
    }

    // ==========================================
    // INITIALIZE PAYMENT
    // ==========================================

    public function initializeTransaction(
        $email,
        $amount,
        $reference,
        $metadata = []
    ) {
        if (!filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )) {
            throw new InvalidArgumentException(
                'Invalid customer email.'
            );
        }

        if (
            !is_string($reference) ||
            !preg_match(
                '/^[a-zA-Z0-9.\-=]{1,100}$/',
                $reference
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid payment reference.'
            );
        }

        $amountPesewas = $this->toMinorUnits($amount);

        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException(
                'Payment amount must be positive.'
            );
        }

        $data = [
            'email' => $email,
            'amount' => $amountPesewas,
            'currency' => $this->currency,
            'reference' => $reference,
            'callback_url' => PAYSTACK_CALLBACK_URL,
            'metadata' => $metadata
        ];

        $result = $this->request(
            'POST',
            '/transaction/initialize',
            $data
        );

        if (
            empty($result['authorization_url']) ||
            empty($result['access_code']) ||
            ($result['reference'] ?? '') !== $reference
        ) {
            throw new RuntimeException(
                'Invalid payment initialization response.'
            );
        }

        // Validate hosted checkout destination
        $checkoutUrl = parse_url(
            $result['authorization_url']
        );

        if (
            ($checkoutUrl['scheme'] ?? '') !== 'https' ||
            ($checkoutUrl['host'] ?? '')
                !== 'checkout.paystack.com' ||
            isset($checkoutUrl['user']) ||
            isset($checkoutUrl['pass'])
        ) {
            throw new RuntimeException(
                'Invalid payment checkout URL.'
            );
        }

        return [
            'authorization_url' =>
                $result['authorization_url'],

            'access_code' =>
                $result['access_code'],

            'reference' =>
                $result['reference']
        ];
    }

    // ==========================================
    // VERIFY PAYMENT
    // ==========================================

    // Retrieve transaction directly from Paystack
    public function verifyTransaction($reference)
    {
        if (
            !is_string($reference) ||
            !preg_match(
                '/^[a-zA-Z0-9.\-=]{1,100}$/',
                $reference
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid payment reference.'
            );
        }

        return $this->request(
            'GET',
            '/transaction/verify/' .
                rawurlencode($reference)
        );
    }

    // Verify payment against local payment record
    public function verifyPayment(
        $reference,
        $expectedAmount,
        $expectedCurrency = 'GHS'
    ) {
        $transaction = $this->verifyTransaction(
            $reference
        );

        $expectedPesewas = $this->toMinorUnits(
            $expectedAmount
        );

        $actualAmount = filter_var(
            $transaction['amount'] ?? null,
            FILTER_VALIDATE_INT
        );

        $expectedDomain =
            strpos($this->secretKey, 'sk_test_') === 0
            ? 'test'
            : 'live';

        $checks = [
            'successful' =>
                ($transaction['status'] ?? '')
                    === 'success',

            'reference_matches' =>
                ($transaction['reference'] ?? '')
                    === $reference,

            'amount_matches' =>
                $actualAmount !== false &&
                $actualAmount === $expectedPesewas,

            'currency_matches' =>
                ($transaction['currency'] ?? '')
                    === $expectedCurrency,

            'environment_matches' =>
                ($transaction['domain'] ?? '')
                    === $expectedDomain,

            'transaction_id_exists' =>
                !empty($transaction['id'])
        ];

        $verified = !in_array(
            false,
            $checks,
            true
        );

        $paidAt = null;

        if ($verified) {
            if (empty($transaction['paid_at'])) {
                throw new RuntimeException(
                    'Verified transaction has no payment date.'
                );
            }

            $date = new DateTime(
                $transaction['paid_at']
            );

            $date->setTimezone(
                new DateTimeZone('Africa/Accra')
            );

            $paidAt = $date->format(
                'Y-m-d H:i:s'
            );
        }

        return [
            'verified' => $verified,

            'checks' => $checks,

            'status' =>
                $transaction['status'] ?? 'unknown',

            'reference' =>
                $transaction['reference'] ?? null,

            'transaction_id' =>
                isset($transaction['id'])
                ? (string) $transaction['id']
                : null,

            'amount' =>
                $actualAmount !== false &&
                $actualAmount >= 0
                ? $this->fromMinorUnits($actualAmount)
                : null,

            'currency' =>
                $transaction['currency'] ?? null,

            'payment_method' =>
                $transaction['channel'] ?? null,

            'paid_at' => $paidAt
        ];
    }

    // ==========================================
    // WEBHOOK SECURITY
    // ==========================================

    public function verifyWebhookSignature($rawBody, $signature, $signedHeader = '')
    {
        if (!$this->isConfigured() || !is_string($rawBody)) {
            return false;
        }

        if (PAYSTACK_WEBHOOK_SECRET === '') {
            return $signedHeader === '' && is_string($signature) && hash_equals(
                hash_hmac('sha512', $rawBody, $this->secretKey),
                $signature
            );
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signedHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                if ($timestamp !== null || !preg_match('/^[0-9]{1,10}$/D', $value)) {
                    return false;
                }
                $timestamp = $value;
            } elseif ($key === 'v1' && preg_match('/^whk_[A-Za-z0-9_-]+:([a-f0-9]{128})$/D', $value, $match)) {
                $signatures[] = $match[1];
            }
        }

        if ($timestamp === null || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha512', $timestamp . '.' . $rawBody, PAYSTACK_WEBHOOK_SECRET);
        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }

    public function parseWebhook($rawBody, $signature, $signedHeader = '')
    {
        if (!$this->verifyWebhookSignature($rawBody, $signature, $signedHeader)) {
            throw new RuntimeException('Invalid webhook signature.');
        }

        $event = json_decode(
            $rawBody,
            true,
            512,
            JSON_THROW_ON_ERROR |
            JSON_BIGINT_AS_STRING
        );

        if (
            !is_array($event) ||
            empty($event['event']) ||
            !isset($event['data'])
        ) {
            throw new RuntimeException(
                'Invalid webhook payload.'
            );
        }

        return $event;
    }

    // ==========================================
    // REFUND API
    // ==========================================

    // Submit a refund to Paystack
    public function createRefund(
        $transactionReference,
        $amount,
        $customerNote = null,
        $merchantNote = null
    ) {
        $amountPesewas = $this->toMinorUnits(
            $amount
        );

        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException(
                'Refund amount must be positive.'
            );
        }

        $data = [
            'transaction' => $transactionReference,
            'amount' => $amountPesewas,
            'currency' => $this->currency
        ];

        if ($customerNote !== null) {
            $data['customer_note'] = $customerNote;
        }

        if ($merchantNote !== null) {
            $data['merchant_note'] = $merchantNote;
        }

        return $this->request(
            'POST',
            '/refund',
            $data
        );
    }

    // Retrieve refund status from Paystack
    public function verifyRefund($providerRefundId)
    {
        return $this->request(
            'GET',
            '/refund/' .
                rawurlencode(
                    (string) $providerRefundId
                )
        );
    }
}
