<?php

class CheckoutController extends BaseController
{
    private function submission()
    {
        Auth::requireCustomer();
        $this->requirePost();
        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                http_response_code(400);
                exit('Invalid submission.');
            }
        }

        return Auth::id();
    }

    public function index()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $action = new CheckoutAction();

        $checkout = $action->getCheckout(Auth::id());

        if (empty($checkout['cart']['items'])) {
            $this->flash(
                'error',
                'Your shopping cart is empty.'
            );

            $this->redirect('?page=cart');
        }

        $this->view('pages/checkout', [
            'pageTitle' => 'Checkout',
            'checkout' => $checkout
        ]);
    }

    public function placeOrder()
    {
        $userId = $this->submission();

        $checkout = new CheckoutAction();

        $result = $checkout->placeOrder(
            $userId,
            $_POST
        );

        if (!$result['success']) {
            $this->flash(
                'error',
                $result['message']
            );

            $this->redirect('?page=checkout');
        }

        $payment = new PaymentAction();

        $paymentResult = $payment->initialize(
            $userId,
            $result['order_id']
        );

        $this->handlePaymentResult(
            $paymentResult,
            $result['order_id']
        );
    }

    private function handlePaymentResult($result, $orderId)
    {
        if (!$result['success']) {
            $this->flash(
                'error',
                $result['message']
            );

            $this->redirect(
                '?page=account_order_details&id='
                . (int) $orderId
            );
        }

        if (!empty($result['paid'])) {
            $this->redirect(
                '?page=order_confirmation&id='
                . (int) $orderId
            );
        }

        $authorizationUrl =
            $result['authorization_url'] ?? '';

        $parts = parse_url($authorizationUrl);

        if (
            !$parts ||
            ($parts['scheme'] ?? '') !== 'https' ||
            ($parts['host'] ?? '') !== 'checkout.paystack.com' ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            (
                isset($parts['port']) &&
                $parts['port'] !== 443
            )
        ) {
            $this->flash(
                'error',
                'Invalid payment authorization URL.'
            );

            $this->redirect(
                '?page=account_order_details&id='
                . (int) $orderId
            );
        }

        header('Location: ' . $authorizationUrl);
        exit;
    }

    public function retryPayment()
    {
        $userId = $this->submission();

        $orderId = filter_var(
            $_POST['order_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$orderId) {
            $this->flash(
                'error',
                'Invalid order.'
            );

            $this->redirect('?page=account_orders');
        }

        $payment = new PaymentAction();

        $result = $payment->initialize(
            $userId,
            $orderId
        );

        $this->handlePaymentResult(
            $result,
            $orderId
        );
    }

    public function verifyPayment()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $reference = $_GET['reference'] ?? '';

        $payment = new PaymentAction();

        $result = $payment->verify(
            $reference,
            Auth::id()
        );

        if (!$result['success']) {
            $this->flash(
                'error',
                $result['message']
            );

            $this->redirect('?page=account_orders');
        }

        $this->redirect(
            '?page=order_confirmation&id='
            . (int) $result['order_id']
        );
    }

    public function webhook()
    {
        $this->requirePost();

        // Paystack uses a signed request instead of CSRF.
        $payload = file_get_contents(
            'php://input',
            false,
            null,
            0,
            1048577
        );

        if (
            $payload === false ||
            strlen($payload) > 1048576
        ) {
            $this->json([
                'success' => false
            ], 413);
        }

        $signature =
            $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

        $payment = new PaymentAction();

        $result = $payment->webhook(
            $payload,
            $signature,
            $_SERVER['HTTP_PAYSTACK_SIGNATURE'] ?? ''
        );

        $this->json(
            ['success' => $result['success']],
            $result['http_status']
        );
    }
}
