<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I specified the dashboard and delivery address workflows, so that customers could view their
 * account information and manage where their orders are sent from one place. I tested the
 * website locally to confirm that these workflows behaved correctly before deployment.
 *
 * Code structure and execution:
 * I wrote the account controller to check customer access before doing anything else, so that
 * only authenticated customers can see or change account data. I made it supply the shared
 * dashboard view with the relevant records, so that the page displays only what belongs to the
 * logged-in customer. I routed delivery address requests through the same authentication and
 * CSRF checks used elsewhere, so that address changes are protected in the same way as every
 * other sensitive form. I delegated database writes to the address model, so that the controller
 * stays focused on request handling and the data logic lives in one place. After each action, I
 * redirect back with feedback, so that the customer knows whether the change succeeded and a
 * page refresh does not resubmit the form.
 *
 * AI assistance:
 * I used AI to connect the address list and forms to the model and to apply the shared
 * submission checks, so that the address pages were wired up consistently with the rest of the
 * site's security measures.
 */

class AccountController extends BaseController
{
    // ========================================
    // AUTHENTICATION AND SECURITY
    // ========================================

    private function customerId()
{
    Auth::requireLogin();

    header('Cache-Control: no-store, private');

    $userId = Auth::id();

    $user = (new UserClass())->findById($userId);

    if (
        !$user ||
        $user['status'] !== 'active' ||
        $user['role'] !== 'customer'
    ) {
        http_response_code(403);
        exit('Access denied. Customer account required.');
    }

    return $userId;
}

    private function requireSubmission()
    {
        $this->requirePost();
        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                http_response_code(400);
                exit('Invalid form submission.');
            }
        }
    }

    // ========================================
    // SHARED ACCOUNT DASHBOARD
    // ========================================

    private function renderAccount(
        $tab,
        $title,
        $data = []
    ) {
        $userId = $this->customerId();

        $users = new UserClass();
        $notifications = new NotificationClass();

        $data['activeTab'] = $tab;
        $data['pageTitle'] = $title;
        $data['customer'] = $users->findById($userId);

        $data['unreadNotifications'] =
            $notifications->countUnread($userId);

        $this->view(
            'account/dashboard',
            $data,
            'account'
        );
    }

    // ========================================
    // DASHBOARD OVERVIEW
    // ========================================

    public function dashboard()
    {
        $userId = $this->customerId();

        $orders = new OrderClass();
        $pets = new PetProfileClass();
        $appointments = new AppointmentClass();
        $wishlist = new WishlistClass();

        $this->renderAccount(
            'overview',
            'My Account',
            [
                'orderCount' =>
                    $orders->countCustomerOrders($userId),

                'petCount' =>
                    $pets->countByUser($userId),

                'wishlistCount' =>
                    $wishlist->countItems($userId),

                'recentOrders' =>
                    $orders->getCustomerOrders($userId),

                'upcomingAppointments' =>
                    $appointments->getUpcoming($userId)
            ]
        );
    }

    // ========================================
    // CUSTOMER PROFILE
    // ========================================

    public function profile()
    {
        $this->renderAccount(
            'profile',
            'My Profile'
        );
    }

    // ========================================
    // MY PETS
    // ========================================

    public function myPets()
    {
        $userId = $this->customerId();

        $action = new PetProfileAction();

        $this->renderAccount(
            'my_pets',
            'My Pets',
            [
                'pets' => $action->getProfiles($userId)
            ]
        );
    }

    // ========================================
    // ORDERS
    // ========================================

    public function orders()
    {
        $userId = $this->customerId();

        $orders = new OrderClass();

        $this->renderAccount(
            'orders',
            'My Orders',
            [
                'orders' =>
                    $orders->getCustomerOrders($userId),

                'selectedOrder' => null
            ]
        );
    }

    public function orderDetails()
    {
        $userId = $this->customerId();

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

        $order = $orders->getCustomerDetails(
            $userId,
            $orderId
        );

        if (!$order) {
            http_response_code(404);
            exit('Order not found.');
        }

        $this->renderAccount(
            'orders',
            'Order Details',
            [
                'orders' =>
                    $orders->getCustomerOrders($userId),

                'selectedOrder' => $order
            ]
        );
    }

    // ========================================
    // APPOINTMENTS
    // ========================================

    public function appointments()
    {
    $userId = $this->customerId();

    $action = new BookingAction();

    $result = $action->getAppointments(
        $userId,
        $_GET
    );

    $this->renderAccount(
        'appointments',
        'My Appointments',
        [
            'appointments' =>
                $result['appointments'],

            'upcomingAppointments' =>
                $result['upcoming'],

            'statusFilter' =>
                $result['status'],

            'pagination' =>
                $result['pagination']
        ]
    );
    }

    // ========================================
    // TRAINING
    // ========================================

    public function training()
    {
        $userId = $this->customerId();

        $training = new TrainingClass();

        $enrollments =
            $training->getEnrollmentsByUser($userId);

        foreach ($enrollments as &$enrollment) {
            unset($enrollment['admin_notes']);

            if (!in_array(
                $enrollment['status'] ?? '',
                ['confirmed', 'in_progress'],
                true
            )) {
                unset($enrollment['meeting_link']);
            }
        }

        unset($enrollment);

        $this->renderAccount(
            'training',
            'My Training',
            [
                'enrollments' => $enrollments
            ]
        );
    }

    // ========================================
    // PHARMACY REQUESTS
    // ========================================

    public function pharmacy()
    {
        $userId = $this->customerId();

        $action = new PharmacyAction();

        $this->renderAccount(
            'pharmacy',
            'My Pharmacy Requests',
            [
                'requests' =>
                    $action->getRequests($userId)
            ]
        );
    }

    // ========================================
    // PET PURCHASE ENQUIRIES
    // ========================================

    public function petInquiries()
    {
        $userId = $this->customerId();

        $action = new PetInquiryAction();

        $this->renderAccount(
            'pet_inquiries',
            'My Pet Enquiries',
            [
                'inquiries' =>
                    $action->getInquiries($userId)
            ]
        );
    }

    // ========================================
    // NOTIFICATIONS
    // ========================================

    public function addresses()
    {
        $userId = $this->customerId();
        $this->renderAccount('addresses', 'Delivery Addresses', [
            'addresses' => (new AddressClass())->getByUser($userId)
        ]);
    }

    public function changeAddress()
    {
        $userId = $this->customerId();
        $this->requireSubmission();
        $intent = $_POST['intent'] ?? '';
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $addresses = new AddressClass();

        try {
            if ($intent === 'create') {
                $addresses->save($userId, null, $_POST);
            } elseif ($intent === 'edit' && $id) {
                $addresses->save($userId, $id, $_POST);
            } elseif ($intent === 'delete' && $id && $addresses->deleteForUser($userId, $id)) {
                $this->flash('success', 'Address deleted.');
                $this->redirect('?page=account_addresses');
            } else {
                throw new InvalidArgumentException('Address unavailable.');
            }
            $this->flash('success', 'Address saved.');
        } catch (InvalidArgumentException $error) {
            $this->flash('error', $error->getMessage());
        }

        $this->redirect('?page=account_addresses');
    }

    public function notifications()
    {
        $userId = $this->customerId();

        $notifications = new NotificationClass();

        $this->renderAccount(
            'notifications',
            'My Notifications',
            [
                'notifications' =>
                    $notifications->getByUser($userId)
            ]
        );
    }

    // ========================================
    // ACCOUNT SECURITY
    // ========================================

    public function security()
    {
        $this->renderAccount(
            'security',
            'Account Security'
        );
    }

    // ========================================
    // UPDATE CUSTOMER PROFILE
    // ========================================

    public function updateProfile()
    {
        $userId = $this->customerId();

        $this->requireSubmission();

        $action = new AccountAction();

        $result = $action->updateProfile(
            $userId,
            $_POST
        );

        $this->flash(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );

        $this->redirect('?page=account_profile');
    }

    // ========================================
    // PROFILE IMAGE UPLOAD
    // ========================================

    public function updateProfileImage()
    {
        $userId = $this->customerId();

        $this->requireSubmission();

        $action = new AccountAction();

        try {
            $result = $action->updateProfileImage(
                $userId,
                $_FILES['profile_image'] ?? []
            );

            $this->flash(
                $result['success'] ? 'success' : 'error',
                $result['message']
            );

        } catch (Throwable $e) {
            error_log('Profile image upload failed.');

            $this->flash(
                'error',
                'Image upload failed. Select a supported image and try again.'
            );
        }

        $this->redirect('?page=account_profile');
    }

    // ========================================
    // REMOVE PROFILE IMAGE
    // ========================================

    public function removeProfileImage()
    {
        $userId = $this->customerId();

        $this->requireSubmission();

        $action = new AccountAction();

        $result = $action->removeProfileImage(
            $userId
        );

        $this->flash(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );

        $this->redirect('?page=account_profile');
    }

    // ========================================
    // CHANGE PASSWORD
    // ========================================

    public function changePassword()
    {
        $userId = $this->customerId();

        $this->requireSubmission();

        $action = new PasswordAction();

        $result = $action->changePassword(
            $userId,
            $_POST
        );

        $this->flash(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );

        $this->redirect('?page=account_security');
    }

    // ========================================
    // NOTIFICATION OPERATIONS
    // ========================================

    public function notificationAction()
    {
        $userId = $this->customerId();

        $this->requireSubmission();

        $action = new AccountAction();

        $operation = $_POST['operation'] ?? '';

        $id = filter_var(
            $_POST['notification_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (
            in_array(
                $operation,
                ['read', 'unread', 'delete'],
                true
            ) &&
            !$id
        ) {
            $this->json([
                'success' => false,
                'message' => 'Invalid notification.'
            ], 422);

            return;
        }

        switch ($operation) {
            case 'read':
                $result = $action->markNotificationRead(
                    $userId,
                    $id
                );
                break;

            case 'unread':
                $result = $action->markNotificationUnread(
                    $userId,
                    $id
                );
                break;

            case 'read_all':
                $result =
                    $action->markAllNotificationsRead($userId);
                break;

            case 'delete':
                $result = $action->deleteNotification(
                    $userId,
                    $id
                );
                break;

            case 'delete_read':
                $result =
                    $action->deleteReadNotifications($userId);
                break;

            default:
                $this->json([
                    'success' => false,
                    'message' => 'Invalid operation.'
                ], 400);

                return;
        }

        $this->json(
            $result,
            $result['success'] ? 200 : 404
        );
    }
}
