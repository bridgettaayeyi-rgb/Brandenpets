<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I included pharmacy requests and professional review in the project requirements, so that
 * medication requests are not handled automatically but are checked by a qualified person
 * before they are approved.
 *
 * Code structure and execution:
 * I wrote the controller to decide which modules each staff member can open, so that staff only
 * see the parts of the system that match their role. I made it check state-changing submissions
 * before calling the admin action, so that forged or accidental requests cannot change data. I
 * made the prescription endpoint resolve the attachment only after checking staff and reviewer
 * permissions, so that no file is located or opened for someone who is not allowed to see it. I
 * then made it serve the file as a private attachment, so that prescriptions, which are
 * sensitive medical documents, are never exposed through a public link or displayed in a way
 * that other pages could cache or share.
 *
 * AI assistance:
 * I used AI to add a download endpoint that checks reviewer permissions before serving private
 * prescription files, so that only authorised reviewers can download them and the check cannot
 * be skipped by requesting the file directly.
 */

require_once __DIR__ . '/../core/base_controller.php';

class AdminController extends BaseController
{
    private $content;
    private $users;
    private $notifications;

    public function __construct()
    {
        $this->content = new ContentClass();
        $this->users = new UserClass();
        $this->notifications = new NotificationClass();
    }

    // ==========================================
    // ADMINISTRATIVE MODULE CONFIGURATION
    // ==========================================

    private function getModules()
    {
        return [

            'overview' => [
                'title' => 'Overview',
                'icon' => 'layout-dashboard',
                'group' => 'Dashboard',
                'permission' => null
            ],

            // USER MANAGEMENT

            'customers' => [
                'title' => 'Customers',
                'icon' => 'users',
                'group' => 'User Management',
                'permission' => 'manage_customers'
            ],

            'staff' => [
                'title' => 'Staff and Permissions',
                'icon' => 'shield',
                'group' => 'User Management',
                'permission' => null,
                'super_admin_only' => true
            ],

            // E-COMMERCE

            'categories' => [
                'title' => 'Categories',
                'icon' => 'layers',
                'group' => 'E-Commerce',
                'permission' => 'manage_products'
            ],

            'products' => [
                'title' => 'Products',
                'icon' => 'package',
                'group' => 'E-Commerce',
                'permission' => 'manage_products'
            ],

            'inventory' => [
                'title' => 'Inventory',
                'icon' => 'warehouse',
                'group' => 'E-Commerce',
                'permission' => 'manage_inventory'
            ],

            'orders' => [
                'title' => 'Orders',
                'icon' => 'shopping-bag',
                'group' => 'E-Commerce',
                'permission' => 'manage_orders'
            ],

            'payments' => [
                'title' => 'Payments',
                'icon' => 'credit-card',
                'group' => 'E-Commerce',
                'permission' => 'manage_payments'
            ],

            'refunds' => [
                'title' => 'Refunds',
                'icon' => 'rotate-ccw',
                'group' => 'E-Commerce',
                'permission' => 'manage_refunds',
                'admin_only' => true
            ],

            'deliveries' => [
                'title' => 'Deliveries',
                'icon' => 'truck',
                'group' => 'E-Commerce',
                'permission' => 'manage_orders'
            ],

            'promotions' => [
                'title' => 'Promotions',
                'icon' => 'tag',
                'group' => 'E-Commerce',
                'permission' => 'manage_promotions'
            ],

            // PET MANAGEMENT

            'pets' => [
                'title' => 'Pet Listings',
                'icon' => 'paw-print',
                'group' => 'Pet Management',
                'permission' => 'manage_pets'
            ],

            'pet_inquiries' => [
                'title' => 'Pet Enquiries',
                'icon' => 'message-circle',
                'group' => 'Pet Management',
                'permission' => 'manage_pets'
            ],

            'pet_profiles' => [
                'title' => 'Customer Pet Profiles',
                'icon' => 'heart',
                'group' => 'Pet Management',
                'permission' => 'manage_pet_profiles'
            ],

            // PHARMACY

            'pharmacy' => [
                'title' => 'Pharmacy Products',
                'icon' => 'pill',
                'group' => 'Pharmacy',
                'permission' => 'manage_pharmacy'
            ],

            'pharmacy_requests' => [
                'title' => 'Pharmacy Requests',
                'icon' => 'clipboard-check',
                'group' => 'Pharmacy',
                'permission' => 'approve_pharmacy'
            ],

            // SERVICES AND TRAINING

            'services' => [
                'title' => 'Services',
                'icon' => 'scissors',
                'group' => 'Services and Training',
                'permission' => 'manage_services'
            ],

            'availability' => [
                'title' => 'Availability',
                'icon' => 'calendar-days',
                'group' => 'Services and Training',
                'permission' => 'manage_appointments'
            ],

            'appointments' => [
                'title' => 'Appointments',
                'icon' => 'calendar-check',
                'group' => 'Services and Training',
                'permission' => 'manage_appointments'
            ],

            'training' => [
                'title' => 'Training Programmes',
                'icon' => 'graduation-cap',
                'group' => 'Services and Training',
                'permission' => 'manage_training'
            ],

            'enrolments' => [
                'title' => 'Training Enrolments',
                'icon' => 'clipboard-list',
                'group' => 'Services and Training',
                'permission' => 'manage_training'
            ],

            'pet_care_tips' => [
                'title' => 'Pet Care Tips',
                'icon' => 'book-open',
                'group' => 'Services and Training',
                'permission' => 'manage_training'
            ],

            // CUSTOMER ENGAGEMENT

            'reviews' => [
                'title' => 'Reviews',
                'icon' => 'star',
                'group' => 'Customer Engagement',
                'permission' => 'manage_reviews'
            ],

            'gallery' => [
                'title' => 'Gallery',
                'icon' => 'image',
                'group' => 'Customer Engagement',
                'permission' => 'manage_gallery'
            ],

            'faqs' => [
                'title' => 'FAQs',
                'icon' => 'help-circle',
                'group' => 'Customer Engagement',
                'permission' => 'manage_faqs'
            ],

            'community' => [
                'title' => 'Community',
                'icon' => 'users',
                'group' => 'Customer Engagement',
                'permission' => 'manage_community'
            ],

            'contacts' => [
                'title' => 'Customer Messages',
                'icon' => 'mail',
                'group' => 'Customer Engagement',
                'permission' => 'manage_contacts'
            ],

            // WEBSITE MANAGEMENT

            'content' => [
                'title' => 'Website Content',
                'icon' => 'file-text',
                'group' => 'Website Management',
                'permission' => 'manage_content'
            ],

            'hero_slides' => [
                'title' => 'Hero Slideshow',
                'icon' => 'images',
                'group' => 'Website Management',
                'permission' => 'manage_content'
            ],

            'team' => [
                'title' => 'Team Members',
                'icon' => 'contact',
                'group' => 'Website Management',
                'permission' => 'manage_content'
            ],

            'settings' => [
                'title' => 'Business Settings',
                'icon' => 'settings',
                'group' => 'System Management',
                'permission' => 'manage_settings',
                'admin_only' => true
            ],

            'audit_logs' => [
                'title' => 'Audit Logs',
                'icon' => 'history',
                'group' => 'System Management',
                'permission' => null,
                'super_admin_only' => true
            ]
        ];
    }

    // ==========================================
    // ADMINISTRATIVE ACCESS CONTROL
    // ==========================================

    private function canAccessModule($module)
    {
        if (!Auth::isStaff()) {
            return false;
        }

        if (
            !empty($module['super_admin_only']) &&
            !Auth::isSuperAdmin()
        ) {
            return false;
        }

        if (
            !empty($module['admin_only']) &&
            !Auth::isAdmin()
        ) {
            return false;
        }

        $permission = $module['permission'] ?? null;

        if ($permission === null) {
            return true;
        }

        // Pharmacy approval requires explicit
        // permission, including for administrators.

        if ($permission === 'approve_pharmacy') {
            return Auth::canApprovePharmacy();
        }

        return Auth::hasPermission($permission);
    }

    // ==========================================
    // BUILD PERMISSION-BASED SIDEBAR
    // ==========================================

    private function getAccessibleModules()
    {
        $accessible = [];

        foreach (
            $this->getModules() as $key => $module
        ) {
            if ($this->canAccessModule($module)) {

                $module['key'] = $key;

                $module['url'] = url(
                    'admin',
                    ['module' => $key]
                );

                $accessible[$key] = $module;
            }
        }

        return $accessible;
    }

    private function groupModules($modules)
    {
        $grouped = [];

        foreach ($modules as $module) {

            $group = $module['group'];

            if (!isset($grouped[$group])) {
                $grouped[$group] = [];
            }

            $grouped[$group][] = $module;
        }

        return $grouped;
    }

    // ==========================================
    // PREPARE ADMINISTRATIVE FILTERS
    // ==========================================

    private function prepareFilters($data)
    {
        $filters = [];

        $textFields = [
            'search' => 150,
            'status' => 50,
            'category' => 100,
            'role' => 30,
            'type' => 50,
            'sort' => 50,
            'payment_status' => 50,
            'delivery_status' => 50
        ];

        foreach ($textFields as $field => $limit) {

            $value = $data[$field] ?? '';

            if (is_string($value)) {

                $value = mb_substr(
                    trim($value),
                    0,
                    $limit
                );

                if ($value !== '') {
                    $filters[$field] = $value;
                }
            }
        }

        $integerFields = [
            'id',
            'category_id',
            'product_id',
            'service_id',
            'user_id',
            'staff_id'
        ];

        foreach ($integerFields as $field) {

            $value = filter_var(
                $data[$field] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($value !== false) {
                $filters[$field] = $value;
            }
        }

        foreach (
            ['date_from', 'date_to'] as $field
        ) {
            $value = $data[$field] ?? '';

            if (
                is_string($value) &&
                preg_match(
                    '/^\d{4}-\d{2}-\d{2}$/D',
                    $value
                )
            ) {
                $date = DateTime::createFromFormat(
                    '!Y-m-d',
                    $value
                );

                if (
                    $date &&
                    $date->format('Y-m-d') === $value
                ) {
                    $filters[$field] = $value;
                }
            }
        }

        $page = filter_var(
            $data['p'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $filters['page'] = min(
            $page ?: 1,
            10000
        );

        $filters['limit'] = 20;

        $filters['offset'] =
            ($filters['page'] - 1) *
            $filters['limit'];

        return $filters;
    }

    // ==========================================
    // ADMINISTRATIVE DASHBOARD
    // ==========================================

    public function index()
    {
        header('Cache-Control: no-store, private');
        Auth::requireStaff();

        $modules = $this->getAccessibleModules();

        $activeModule = $_GET['module']
            ?? 'overview';

        if (
            !is_string($activeModule) ||
            !isset($modules[$activeModule])
        ) {
            http_response_code(403);

            echo 'You do not have permission '
                . 'to access this module.';

            return;
        }

        $staff = $this->users->findById(
            Auth::id()
        );

        if (!$staff) {
            Auth::logout();

            $this->redirect('?page=login');

            return;
        }

        $filters = $this->prepareFilters($_GET);

        $action = new AdminAction();

        try {
            $moduleData = $action->getModuleData(
                Auth::id(),
                $activeModule,
                $filters
            );

        } catch (Throwable $e) {

            error_log(
                'Administrative module loading failed.'
            );

            $moduleData = [
                'success' => false,
                'message' =>
                    'Unable to load this module.',
                'records' => []
            ];
        }

        // Only expose required staff information.

        $staffProfile = [
            'id' => $staff['id'],
            'name' => $staff['name'],
            'email' => $staff['email'],
            'role' => $staff['role'],
            'profile_image' =>
                $staff['profile_image'] ?? null
        ];

        $this->view('admin/dashboard', [
            'pageTitle' =>
                $modules[$activeModule]['title']
                . ' | Administration',

            'activeModule' => $activeModule,

            'moduleTitle' =>
                $modules[$activeModule]['title'],

            'modules' => $modules,

            'sidebarGroups' =>
                $this->groupModules($modules),

            'moduleData' => $moduleData,

            'filters' => $filters,

            'staff' => $staffProfile,

            'isAdmin' => Auth::isAdmin(),

            'isSuperAdmin' =>
                Auth::isSuperAdmin(),

            'canApprovePharmacy' =>
                Auth::canApprovePharmacy(),

            'permissions' =>
                $this->users->getPermissions(
                    Auth::id()
                ),

            'unreadNotifications' =>
                $this->notifications->countUnread(
                    Auth::id()
                ),

            'recentNotifications' =>
                $this->notifications->getRecent(
                    Auth::id(),
                    5
                ),

            'adminRoute' => 'admin',

            'dataRoute' => 'admin_data',

            'operationRoute' => 'admin_operation',

            'notificationRoute' =>
                'admin_notification',

            'logoutRoute' => 'logout',

            'settings' =>
                $this->content->getPublicSettings()

        ], null);
    }

    // ==========================================
    // DYNAMIC MODULE DATA
    // ==========================================

    public function prescription()
    {
        Auth::requireStaff();
        Auth::requirePharmacyApprover();

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $request = $id ? (new PharmacyClass())->findRequest($id) : null;
        $path = $request && !empty($request['prescription_document'])
            ? (new UploadClass())->resolvePrescription($request['prescription_document'])
            : null;
        if ($path === null || !is_readable($path)) {
            requestError('Prescription unavailable.', 404);
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        header('Cache-Control: no-store, private');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="prescription-' . $id . '.' . $extension . '"');
        readfile($path);
        exit;
    }

    public function data()
    {
        header('Cache-Control: no-store, private');
        if (!Auth::validateSession()) {

            $this->json([
                'success' => false,
                'message' => 'Please log in again.'
            ], 401);

            return;
        }

        $modules = $this->getAccessibleModules();

        $module = $_GET['module'] ?? '';

        if (
            !is_string($module) ||
            !isset($modules[$module])
        ) {
            $this->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);

            return;
        }

        $filters = $this->prepareFilters($_GET);

        try {
            $action = new AdminAction();

            $result = $action->getModuleData(
                Auth::id(),
                $module,
                $filters
            );

            $this->json(
                $result,
                !empty($result['success'])
                    ? 200
                    : 422
            );

        } catch (Throwable $e) {

            error_log(
                'Administrative data retrieval failed.'
            );

            $this->json([
                'success' => false,
                'message' => 'Unable to retrieve data.'
            ], 500);
        }
    }

    // ==========================================
    // ADMINISTRATIVE OPERATIONS
    // ==========================================

    public function operation()
    {
        header('Cache-Control: no-store, private');
        $this->requirePost();

        if (!Auth::validateSession()) {

            $this->json([
                'success' => false,
                'message' => 'Please log in again.'
            ], 401);

            return;
        }

        if (!Auth::isStaff()) {

            $this->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);

            return;
        }

        Security::requireCsrf();

        $module = $_POST['module'] ?? '';

        $operation = $_POST['operation'] ?? '';

        $modules = $this->getAccessibleModules();

        if (
            !is_string($module) ||
            !isset($modules[$module])
        ) {
            $this->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);

            return;
        }

        if (
            !is_string($operation) ||
            !preg_match(
                '/^[a-z][a-z0-9_]{0,49}$/D',
                $operation
            )
        ) {
            $this->json([
                'success' => false,
                'message' => 'Invalid operation.'
            ], 422);

            return;
        }

        $data = $_POST;

        unset(
            $data['module'],
            $data['operation'],
            $data['csrf_token']
        );

        try {

            $action = new AdminAction();

            // AdminAction must independently
            // authorise each individual operation.

            $result = $action->execute(
                Auth::id(),
                $module,
                $operation,
                $data,
                $_FILES
            );

            $this->json(
                $result,
                !empty($result['success'])
                    ? 200
                    : 422
            );

        } catch (Throwable $e) {

            error_log(
                'Administrative operation failed.'
            );

            $this->json([
                'success' => false,
                'message' =>
                    'Unable to complete this operation.'
            ], 500);
        }
    }

    // ==========================================
    // STAFF NOTIFICATION MANAGEMENT
    // ==========================================

    public function notification()
    {
        header('Cache-Control: no-store, private');
        $this->requirePost();

        if (!Auth::validateSession()) {

            $this->json([
                'success' => false,
                'message' => 'Please log in again.'
            ], 401);

            return;
        }

        if (!Auth::isStaff()) {

            $this->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);

            return;
        }

        Security::requireCsrf();

        $operation = $_POST['operation'] ?? '';

        $allowed = [
            'mark_read',
            'mark_unread',
            'mark_all_read',
            'delete'
        ];

        if (!in_array(
            $operation,
            $allowed,
            true
        )) {
            $this->json([
                'success' => false,
                'message' => 'Invalid operation.'
            ], 422);

            return;
        }

        $userId = Auth::id();

        $notificationId = filter_var(
            $_POST['notification_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (
            $operation !== 'mark_all_read' &&
            !$notificationId
        ) {
            $this->json([
                'success' => false,
                'message' => 'Invalid notification.'
            ], 422);

            return;
        }

        if (
            $operation !== 'mark_all_read' &&
            !$this->notifications->findById(
                $userId,
                $notificationId
            )
        ) {
            $this->json([
                'success' => false,
                'message' => 'Notification not found.'
            ], 404);

            return;
        }

        try {

            switch ($operation) {

                case 'mark_read':

                    $result =
                        $this->notifications->markRead(
                            $userId,
                            $notificationId
                        );

                    break;

                case 'mark_unread':

                    $result =
                        $this->notifications->markUnread(
                            $userId,
                            $notificationId
                        );

                    break;

                case 'mark_all_read':

                    $result =
                        $this->notifications->markAllRead(
                            $userId
                        );

                    break;

                case 'delete':

                    $result =
                        $this->notifications->delete(
                            $userId,
                            $notificationId
                        );

                    break;
            }

            if ($result === false) {

                $this->json([
                    'success' => false,
                    'message' =>
                        'Unable to update notification.'
                ], 422);

                return;
            }

            $this->json([
                'success' => true,

                'unread_count' =>
                    $this->notifications->countUnread(
                        $userId
                    ),

                'message' => 'Notification updated.'
            ]);

        } catch (Throwable $e) {

            error_log(
                'Staff notification operation failed.'
            );

            $this->json([
                'success' => false,
                'message' =>
                    'Unable to update notification.'
            ], 500);
        }
    }
}