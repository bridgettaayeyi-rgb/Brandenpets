<?php

class OrderController extends BaseController
{
    public function confirmation()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $orderId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$orderId) {
            http_response_code(404);
            exit('Order not found.');
        }

        $orders = new OrderClass();

        $order = $orders->findCustomerOrder(
            Auth::id(),
            $orderId
        );

        if (!$order) {
            http_response_code(404);
            exit('Order not found.');
        }

        if ($order['payment_status'] !== 'paid') {
            $this->flash(
                'error',
                'Payment has not been confirmed.'
            );

            $this->redirect(
                '?page=account_order_details&id='
                . $orderId
            );
        }

        $this->view('pages/order_confirmation', [
            'pageTitle' => 'Order Confirmation',
            'order' => $orders->getCustomerDetails(
                Auth::id(),
                $orderId
            )
        ]);
    }

    public function track()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $action = new OrderAction();

        $result = $action->track(
            Auth::id(),
            $_GET
        );

        $this->json(
            $result,
            $result['success'] ? 200 : 404
        );
    }

    public function cancel()
    {
        Auth::requireCustomer();

        $this->requirePost();
        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid submission.'
                ], 400);
            }
        }

        $action = new OrderAction();

        $result = $action->requestCancellation(
            Auth::id(),
            $_POST
        );

        $this->json(
            $result,
            $result['success'] ? 200 : 422
        );
    }
}
