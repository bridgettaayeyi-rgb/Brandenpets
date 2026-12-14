<?php

class CartController extends BaseController
{
    private function submission()
    {
        if (!Auth::validateSession()) {
            $this->json(['success' => false, 'message' => 'Please log in to continue.', 'login_url' => url('login')], 401);
        }
        if (!Auth::isCustomer()) {
            $this->json(['success' => false, 'message' => 'Please use a customer account to shop.'], 403);
        }
        if (!$this->isPost()) {
            header('Allow: POST');
            $this->json(['success' => false, 'message' => 'Method not allowed.'], 405);
        }
        if (!Security::verifyCsrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->json(['success' => false, 'message' => 'Your security token has expired. Refresh the page and try again.'], 403);
        }

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid submission.'
                ], 400);
            }
        }

        return Auth::id();
    }

    private function respond($result)
    {
        $this->json(
            $result,
            $result['success'] ? 200 : 422
        );
    }

    public function index()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $action = new CartAction();
        $content = new ContentClass();

        $this->view('pages/cart', [
            'pageTitle' => 'Shopping Cart',
            'cart' => $action->getCart(Auth::id()),
            'settings' => $content->getPublicSettings()
        ]);
    }

    public function summary()
    {
        header('Cache-Control: no-store');

        if (!Auth::validateSession()) {
            $this->json([
                'success' => true,
                'item_count' => 0
            ]);
        }

        $action = new CartAction();

        $this->json([
            'success' => true,
            'cart' => $action->getCart(Auth::id())
        ]);
    }

    public function add()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->add($userId, $_POST)
        );
    }

    public function update()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->update($userId, $_POST)
        );
    }

    public function remove()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->remove($userId, $_POST)
        );
    }

    public function clear()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->clear($userId)
        );
    }

    public function applyCoupon()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->applyCoupon($userId, $_POST)
        );
    }

    public function removeCoupon()
    {
        $userId = $this->submission();
        $action = new CartAction();

        $this->respond(
            $action->removeCoupon($userId)
        );
    }
}
