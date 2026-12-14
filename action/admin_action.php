<?php
class AdminAction
{
    private $users;
    private $content;
    private $uploads;
    private $notifications;

    public function __construct()
    {
        $this->users = new UserClass();
        $this->content = new ContentClass();
        $this->uploads = new UploadClass();

        $this->notifications =
            new NotificationServiceClass();
    }

    // ==========================================
    // SECTION A: GENERAL HELPERS AND SECURITY
    // ==========================================

    private function success($message, $data = [])
    {
        return array_merge($data, [
            'success' => true,
            'message' => $message
        ]);
    }

    private function failure($message, $errors = [])
    {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }

    // ==========================================
    // MODULE PERMISSION CONFIGURATION
    // ==========================================

    private function getModulePermissions()
    {
        return [
            'overview' => null,

            'customers' => 'manage_customers',
            'staff' => null,

            'categories' => 'manage_products',
            'products' => 'manage_products',
            'inventory' => 'manage_inventory',

            'orders' => 'manage_orders',
            'payments' => 'manage_payments',
            'refunds' => 'manage_refunds',
            'deliveries' => 'manage_orders',

            'pets' => 'manage_pets',
            'pet_inquiries' => 'manage_pets',

            'pet_profiles' =>
                'manage_pet_profiles',

            'pharmacy' => 'manage_pharmacy',

            'pharmacy_requests' =>
                'approve_pharmacy',

            'services' => 'manage_services',

            'availability' =>
                'manage_appointments',

            'appointments' =>
                'manage_appointments',

            'training' => 'manage_training',
            'enrolments' => 'manage_training',
            'pet_care_tips' => 'manage_training',

            'reviews' => 'manage_reviews',
            'gallery' => 'manage_gallery',
            'faqs' => 'manage_faqs',
            'community' => 'manage_community',
            'contacts' => 'manage_contacts',

            'promotions' => 'manage_promotions',

            'content' => 'manage_content',
            'hero_slides' => 'manage_content',
            'team' => 'manage_content',

            'settings' => 'manage_settings',
            'audit_logs' => null
        ];
    }

    // ==========================================
    // ASSIGNABLE STAFF PERMISSIONS
    // ==========================================

    private function getAssignablePermissions()
    {
        $permissions = array_filter(
            $this->getModulePermissions(),
            function ($permission) {
                return is_string($permission);
            }
        );

        return array_values(
            array_unique($permissions)
        );
    }

    // ==========================================
    // VERIFY ACTIVE STAFF ACCOUNT
    // ==========================================

    private function getActiveStaff($staffId)
    {
        $staffId = $this->positiveInteger(
            $staffId
        );

        if (!$staffId) {
            return null;
        }

        $staff = $this->users->findById(
            $staffId
        );

        if (
            !$staff ||
            $staff['status'] !== 'active' ||
            !in_array(
                $staff['role'],
                ['staff', 'admin', 'super_admin'],
                true
            )
        ) {
            return null;
        }

        return $staff;
    }

    // ==========================================
    // INDEPENDENT MODULE AUTHORISATION
    // ==========================================

    private function canAccessModule(
        $staffId,
        $module
    ) {
        $staff = $this->getActiveStaff(
            $staffId
        );

        if (!$staff || !is_string($module)) {
            return false;
        }

        $permissions =
            $this->getModulePermissions();

        if (!array_key_exists(
            $module,
            $permissions
        )) {
            return false;
        }

        $role = $staff['role'];

        // Super administrator-only modules.

        if (in_array(
            $module,
            ['staff', 'audit_logs'],
            true
        )) {
            return $role === 'super_admin';
        }

        // Administrator-only modules.

        if (in_array(
            $module,
            ['refunds', 'settings'],
            true
        )) {
            if (!in_array(
                $role,
                ['admin', 'super_admin'],
                true
            )) {
                return false;
            }
        }

        $permission = $permissions[$module];

        // Professional pharmacy approval
        // never receives an administrator bypass.

        if ($permission === 'approve_pharmacy') {
            return $this->users->hasPermission(
                $staffId,
                'approve_pharmacy'
            );
        }

        if ($permission === null) {
            return true;
        }

        // Administrators receive ordinary
        // administrative permissions.

        if (in_array(
            $role,
            ['admin', 'super_admin'],
            true
        )) {
            return true;
        }

        // Ordinary staff require explicit
        // permission for the requested module.

        return $this->users->hasPermission(
            $staffId,
            $permission
        );
    }

    // ==========================================
    // SUPER ADMINISTRATOR VERIFICATION
    // ==========================================

    private function isSuperAdministrator(
        $staffId
    ) {
        $staff = $this->getActiveStaff(
            $staffId
        );

        return $staff !== null &&
            $staff['role'] === 'super_admin';
    }

    // ==========================================
    // POSITIVE INTEGER VALIDATION
    // ==========================================

    private function positiveInteger($value)
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return null;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        return $result === false
            ? null
            : $result;
    }

    // ==========================================
    // NON-NEGATIVE INTEGER VALIDATION
    // ==========================================

    private function nonNegativeInteger($value)
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return null;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0
                ]
            ]
        );

        return $result === false
            ? null
            : $result;
    }

    // ==========================================
    // TEXT VALIDATION
    // ==========================================

    private function cleanText($value)
    {
        return is_string($value)
            ? trim($value)
            : '';
    }

    private function validText(
        $value,
        $minimum = 1,
        $maximum = 255
    ) {
        if (!is_string($value)) {
            return false;
        }

        $length = mb_strlen(
            trim($value)
        );

        return $length >= $minimum &&
            $length <= $maximum;
    }

    // ==========================================
    // MONEY VALIDATION
    // ==========================================

    private function validMoney($value)
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return false;
        }

        return preg_match(
            '/^[0-9]{1,10}(\.[0-9]{1,2})?$/D',
            (string) $value
        ) === 1;
    }

    private function moneyToMinorUnits($value)
    {
        if (!$this->validMoney($value)) {
            return null;
        }

        $parts = explode(
            '.',
            (string) $value,
            2
        );

        $whole = (int) $parts[0];

        $decimal = str_pad(
            $parts[1] ?? '',
            2,
            '0'
        );

        return ($whole * 100) +
            (int) $decimal;
    }

    // ==========================================
    // BOOLEAN FLAG VALIDATION
    // ==========================================

    private function booleanFlag($value)
    {
        if ($value === '1' || $value === 1) {
            return 1;
        }

        if ($value === '0' || $value === 0) {
            return 0;
        }

        return null;
    }

    // ==========================================
    // DATE VALIDATION
    // ==========================================

    private function validDate($value)
    {
        if (
            !is_string($value) ||
            !preg_match(
                '/^\d{4}-\d{2}-\d{2}$/D',
                $value
            )
        ) {
            return false;
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $value
        );

        return $date &&
            $date->format('Y-m-d') === $value;
    }

    // ==========================================
    // TIME VALIDATION
    // ==========================================

    private function validTime($value)
    {
        if (!is_string($value)) {
            return false;
        }

        return preg_match(
            '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',
            $value
        ) === 1;
    }

    // ==========================================
    // EMAIL VALIDATION
    // ==========================================

    private function validEmail($value)
    {
        return is_string($value) &&
            mb_strlen($value) <= 255 &&
            filter_var(
                $value,
                FILTER_VALIDATE_EMAIL
            ) !== false;
    }

    // ==========================================
    // PHONE VALIDATION
    // ==========================================

    private function validPhone($value)
    {
        if (!is_string($value)) {
            return false;
        }

        if ($value === '') {
            return true;
        }

        return preg_match(
            '/^\+?[0-9]{9,15}$/D',
            $value
        ) === 1;
    }

    // ==========================================
    // SLUG GENERATION
    // ==========================================

    private function generateSlug($value)
    {
        $value = strtolower(
            $this->cleanText($value)
        );

        $value = preg_replace(
            '/[^a-z0-9]+/',
            '-',
            $value
        );

        return trim($value, '-');
    }

    // ==========================================
    // SELECT ALLOWED INPUT FIELDS
    // ==========================================

    private function selectFields(
        $data,
        $allowedFields
    ) {
        return array_intersect_key(
            $data,
            array_flip($allowedFields)
        );
    }

    // ==========================================
    // REJECT NON-SCALAR FORM INPUTS
    // ==========================================

    private function validScalarData(
        $data,
        $allowedArrays = []
    ) {
        if (!is_array($data)) {
            return false;
        }

        foreach ($data as $key => $value) {

            if (is_array($value)) {

                if (!in_array(
                    $key,
                    $allowedArrays,
                    true
                )) {
                    return false;
                }

                foreach ($value as $item) {

                    if (
                        !is_string($item) &&
                        !is_int($item)
                    ) {
                        return false;
                    }
                }

                continue;
            }

            if (
                !is_string($value) &&
                !is_int($value) &&
                $value !== null
            ) {
                return false;
            }
        }

        return true;
    }

    // ==========================================
    // PAGINATION
    // ==========================================

    private function getPagination(
        $filters,
        $total
    ) {
        $limit = $this->positiveInteger(
            $filters['limit'] ?? 20
        ) ?? 20;

        $limit = min($limit, 100);

        $page = $this->positiveInteger(
            $filters['page'] ?? 1
        ) ?? 1;

        $total = max(0, (int) $total);

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        return [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $total,
            'total_pages' => $totalPages,

            'offset' =>
                ($page - 1) * $limit,

            'has_previous' => $page > 1,
            'has_next' => $page < $totalPages
        ];
    }

    // ==========================================
    // SAFE AUDIT DATA
    // ==========================================

    private function sanitiseAuditData($data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $safe = [];

        foreach ($data as $key => $value) {

            // Never store credentials, private
            // documents or authentication tokens
            // inside administrative audit logs.

            if (preg_match(
                '/password|token|secret|api_key|'
                . 'prescription|document|authorization|'
                . 'card_number|cvv|meeting_link/i',
                (string) $key
            )) {
                continue;
            }

            $safe[$key] = is_array($value)
                ? $this->sanitiseAuditData($value)
                : $value;
        }

        return $safe;
    }

    // ==========================================
    // RECORD ADMINISTRATIVE AUDIT LOG
    // ==========================================

    private function audit(
        $staffId,
        $operation,
        $module,
        $recordId = null,
        $description = null,
        $oldValues = null,
        $newValues = null
    ) {
        $result = $this->content->recordAudit(
            $staffId,
            $operation,
            $module,
            $recordId,
            $description,
            $this->sanitiseAuditData($oldValues),
            $this->sanitiseAuditData($newValues)
        );

        if ($result === false) {
            throw new RuntimeException(
                'Administrative audit recording failed.'
            );
        }

        return $result;
    }

    // ==========================================
    // ADMINISTRATIVE IMAGE UPLOAD
    // ==========================================

    private function uploadImage(
        $files,
        $field,
        $folder
    ) {
        if (!isset($files[$field])) {
            return null;
        }

        if (!$this->uploads->hasFile(
            $files[$field]
        )) {
            return null;
        }

        $result = $this->uploads->uploadImage(
            $files[$field],
            $folder
        );

        if (empty($result['path'])) {
            throw new RuntimeException(
                'Image upload failed.'
            );
        }

        return $result['path'];
    }

    // ==========================================
    // ADMINISTRATIVE VIDEO UPLOAD
    // ==========================================

    private function uploadVideo(
        $files,
        $field
    ) {
        if (!isset($files[$field])) {
            return null;
        }

        if (!$this->uploads->hasFile(
            $files[$field]
        )) {
            return null;
        }

        $result = $this->uploads->uploadVideo(
            $files[$field]
        );

        if (empty($result['path'])) {
            throw new RuntimeException(
                'Video upload failed.'
            );
        }

        return $result['path'];
    }

    // ==========================================
    // REMOVE UNUSED PUBLIC UPLOAD
    // ==========================================

    private function removePublicFile($path)
    {
        if (!$path || !is_string($path)) {
            return;
        }

        try {
            $this->uploads->deletePublicFile(
                $path
            );

        } catch (Throwable $e) {
            error_log(
                'Administrative file cleanup failed.'
            );
        }
    }

    // ==========================================
    // SAFE NOTIFICATION EXECUTION
    // ==========================================

    private function sendNotification(
        callable $callback
    ) {
        try {
            return $callback();

        } catch (Throwable $e) {

            error_log(
                'Administrative notification failed.'
            );

            return false;
        }
    }

    // SECTION B WILL BE ADDED BELOW
        // ==========================================
    // SECTION B: ADMINISTRATIVE DATA RETRIEVAL
    // ==========================================

    private function getOverview($staffId)
    {
        $statistics = [];
        $charts = [];
        $recentRecords = [];
        $alerts = [];

        // ======================================
        // CUSTOMER STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'customers'
        )) {
            $statistics['total_customers'] =
                $this->users->countCustomers();
        }

        // ======================================
        // ORDER AND SALES STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'orders'
        )) {
            $orders = new OrderClass();

            $statistics['orders'] =
                $orders->getStatistics();

            $charts['monthly_sales'] =
                $orders->getMonthlySales((int) date('Y'));

            $recentRecords['orders'] =
                $orders->getAllAdmin(
                    [],
                    5,
                    0
                );
        }

        // ======================================
        // PAYMENT STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'payments'
        )) {
            $payments = new PaymentClass();

            $statistics['payments'] =
                $payments->getStatistics();
        }

        // ======================================
        // INVENTORY STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'inventory'
        )) {
            $inventory = new InventoryClass();

            $statistics['inventory'] =
                $inventory->getSummary();

            $alerts['low_stock'] =
                array_slice(
                    $inventory->getLowStock(),
                    0,
                    10
                );

            $alerts['out_of_stock'] =
                array_slice(
                    $inventory->getOutOfStock(),
                    0,
                    10
                );
        }

        // ======================================
        // APPOINTMENT STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'appointments'
        )) {
            $appointments =
                new AppointmentClass();

            $statistics['appointments'] =
                $appointments->getStatistics();

            $recentRecords['appointments'] =
                $appointments->getAllAdmin(
                    ['status' => 'pending'],
                    5,
                    0
                );
        }

        // ======================================
        // TRAINING STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'training'
        )) {
            $training = new TrainingClass();

            $statistics['training'] =
                $training->getStatistics();
        }

        // ======================================
        // PET STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'pets'
        )) {
            $pets = new PetListingClass();

            $inquiries = new PetInquiryClass();

            $statistics['pets'] =
                $pets->getStatistics();

            $statistics['pet_inquiries'] =
                $inquiries->getStatistics();
        }

        // ======================================
        // PHARMACY STOCK ALERTS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'pharmacy'
        )) {
            $pharmacy = new PharmacyClass();

            $alerts['expired_products'] =
                array_slice(
                    $pharmacy->getExpiredProducts(),
                    0,
                    10
                );

            $alerts['expiring_products'] =
                array_slice(
                    $pharmacy->getExpiringProducts(),
                    0,
                    10
                );
        }

        // ======================================
        // PROFESSIONAL PHARMACY REQUESTS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'pharmacy_requests'
        )) {
            $pharmacy = new PharmacyClass();

            $statistics['pharmacy_requests'] =
                $pharmacy->getStatistics();
        }

        // ======================================
        // REVIEW STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'reviews'
        )) {
            $reviews = new ReviewClass();

            $statistics['reviews'] =
                $reviews->getStatistics();
        }

        // ======================================
        // COMMUNITY STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'community'
        )) {
            $community = new CommunityClass();

            $statistics['community'] =
                $community->getStatistics();
        }

        // ======================================
        // CUSTOMER SUPPORT STATISTICS
        // ======================================

        if ($this->canAccessModule(
            $staffId,
            'contacts'
        )) {
            $contacts = new ContactClass();

            $statistics['contacts'] =
                $contacts->getStatistics();

            $alerts['unread_messages'] =
                $contacts->countUnread();
        }

        return $this->success(
            'Dashboard loaded successfully.',
            [
                'module' => 'overview',
                'statistics' => $statistics,
                'charts' => $charts,
                'recent_records' => $recentRecords,
                'alerts' => $alerts,
                'currency' => 'GHS'
            ]
        );
    }

    // ==========================================
    // REMOVE RESTRICTED FIELDS FROM RECORDS
    // ==========================================

    private function sanitiseRecords($records)
    {
        if (!is_array($records)) {
            return $records;
        }

        $safe = [];

        foreach ($records as $key => $value) {

            if (preg_match(
                '/password|token|secret|api_key|'
                . 'prescription_document|'
                . 'prescription_path|'
                . 'document_path|'
                . 'authorization|card_number|cvv/i',
                (string) $key
            )) {
                continue;
            }

            $safe[$key] = is_array($value)
                ? $this->sanitiseRecords($value)
                : $value;
        }

        return $safe;
    }

    // ==========================================
    // FORMAT MODULE DATA RESPONSE
    // ==========================================

    private function moduleResponse(
        $module,
        $records,
        $pagination = null,
        $additionalData = []
    ) {
        return $this->success(
            'Module data retrieved successfully.',
            [
                'module' => $module,

                'records' =>
                    $this->sanitiseRecords(
                        $records
                    ),

                'pagination' => $pagination,

                'additional_data' =>
                    $this->sanitiseRecords(
                        $additionalData
                    )
            ]
        );
    }

    // ==========================================
    // PAGINATE SMALL RECORD COLLECTIONS
    // ==========================================

    private function paginateRecords(
        $module,
        $records,
        $filters,
        $additionalData = []
    ) {
        $records = array_values($records);

        $pagination = $this->getPagination(
            $filters,
            count($records)
        );

        $records = array_slice(
            $records,
            $pagination['offset'],
            $pagination['per_page']
        );

        return $this->moduleResponse(
            $module,
            $records,
            $pagination,
            $additionalData
        );
    }

    // ==========================================
    // PAGINATED DATABASE RESPONSE
    // ==========================================

    private function databasePageResponse(
        $module,
        $records,
        $page,
        $limit,
        $additionalData = []
    ) {
        $hasNext = count($records) > $limit;

        $records = array_slice(
            $records,
            0,
            $limit
        );

        return $this->moduleResponse(
            $module,
            $records,
            [
                'current_page' => $page,
                'per_page' => $limit,
                'total_items' => null,
                'total_pages' => null,
                'has_previous' => $page > 1,
                'has_next' => $hasNext
            ],
            $additionalData
        );
    }

    // ==========================================
    // RETRIEVE ADMINISTRATIVE MODULE DATA
    // ==========================================

    public function getModuleData(
        $staffId,
        $module,
        $filters = []
    ) {
        if (!$this->validAdminActor($staffId)) {
            return $this->failure(
                'An authenticated staff session is required.'
            );
        }

        $staffId = (int) $staffId;

        if (
            !is_string($module) ||
            !is_array($filters)
        ) {
            return $this->failure(
                'Invalid administrative request.'
            );
        }
        
        if (!$this->canAccessModule(
            $staffId,
            $module
        )) {
            return $this->failure(
                'You do not have permission '
                . 'to access this module.'
            );
        }

        if (!$this->validScalarData($filters)) {
            return $this->failure(
                'Invalid filter information.'
            );
        }

        $filters = $this->selectFields(
            $filters,
            [
                'search',
                'status',
                'category',
                'category_id',
                'product_id',
                'service_id',
                'user_id',
                'staff_id',
                'role',
                'type',
                'sort',
                'payment_status',
                'delivery_status',
                'date_from',
                'date_to',
                'id',
                'page',
                'limit',
                'offset'
            ]
        );

        $page = min(
            $this->positiveInteger(
                $filters['page'] ?? 1
            ) ?? 1,
            10000
        );

        $limit = min(
            $this->positiveInteger(
                $filters['limit'] ?? 20
            ) ?? 20,
            100
        );

        $offset = ($page - 1) * $limit;

        $filters['page'] = $page;
        $filters['limit'] = $limit;
        $filters['offset'] = $offset;

        // Retrieve one extra record to determine
        // whether another page exists.

        $fetchLimit = $limit + 1;

        switch ($module) {

            // ==================================
            // DASHBOARD OVERVIEW
            // ==================================

            case 'overview':

                $overview =
                    $this->getOverview($staffId);

                return $this->sanitiseRecords(
                    $overview
                );

            // ==================================
            // CUSTOMERS
            // ==================================

            case 'customers':

                $total =
                    $this->users->countCustomers(
                        $filters
                    );

                $pagination =
                    $this->getPagination(
                        $filters,
                        $total
                    );

                $records =
                    $this->users->getCustomers(
                        $filters,
                        $pagination['per_page'],
                        $pagination['offset']
                    );

                return $this->moduleResponse(
                    $module,
                    $records,
                    $pagination
                );

            // ==================================
            // STAFF AND PERMISSIONS
            // ==================================

            case 'staff':

                $records =
                    $this->users->getStaff();

                foreach ($records as &$record) {

                    $record['permissions'] =
                        $this->users->getPermissions(
                            $record['id']
                        );
                }

                unset($record);

                return $this->paginateRecords(
                    $module,
                    $records,
                    $filters,
                    [
                        'assignable_permissions' =>
                            $this->getAssignablePermissions(),

                        'roles' => [
                            'staff',
                            'admin',
                            'super_admin'
                        ],

                        'statuses' => [
                            'active',
                            'inactive',
                            'suspended'
                        ]
                    ]
                );

            // ==================================
            // PRODUCT CATEGORIES
            // ==================================

            case 'categories':

                $categories =
                    new CategoryClass();

                return $this->paginateRecords(
                    $module,
                    $categories->getWithProductCount(),
                    $filters
                );

            // ==================================
            // PRODUCTS
            // ==================================

            // ==================================
// PRODUCTS
// ==================================

case 'products':

    $products = new ProductClass();
    $categories = new CategoryClass();

    $search = is_string($filters['search'] ?? null)
        ? trim($filters['search'])
        : '';

    $status = is_string($filters['status'] ?? null)
        ? trim($filters['status'])
        : '';

    $filters['product_type'] = 'regular';

    $total = $products->countAdmin(
        $search,
        $status,
        'regular'
    );

    $pagination = $this->getPagination(
        $filters,
        $total
    );

    $records = $products->getAllAdmin(
        $search,
        $status,
        $pagination['per_page'],
        $pagination['offset'],
        'regular'
    );

    return $this->moduleResponse(
        $module,
        $records,
        $pagination,
        [
            'categories' => $categories->getWithProductCount()
        ]
    );
            case 'inventory':

                $inventory =
                    new InventoryClass();

                $records =
                    $inventory->getInventory(
                        $filters,
                        $fetchLimit,
                        $offset
                    );

                return $this->databasePageResponse(
                    $module,
                    $records,
                    $page,
                    $limit,
                    [
                        'summary' =>
                            $inventory->getSummary()
                    ]
                );

            // ==================================
            // ORDERS
            // ==================================

            case 'orders':

                $orders = new OrderClass();

                $total =
                    $orders->countAdmin(
                        $filters
                    );

                $pagination =
                    $this->getPagination(
                        $filters,
                        $total
                    );

                $records =
                    $orders->getAllAdmin(
                        $filters,
                        $pagination['per_page'],
                        $pagination['offset']
                    );

                $additional = [];

                $orderId =
                    $this->positiveInteger(
                        $filters['id'] ?? null
                    );

                if ($orderId) {
                    $additional['selected_order'] =
                        $orders->getDetails(
                            $orderId
                        );
                }

                return $this->moduleResponse(
                    $module,
                    $records,
                    $pagination,
                    $additional
                );

            // ==================================
// PAYMENTS
// ==================================

case 'payments':

    $payments = new PaymentClass();

    $search = is_string($filters['search'] ?? null)
        ? trim($filters['search'])
        : '';

    $status = is_string($filters['status'] ?? null)
        ? trim($filters['status'])
        : '';

    $records = $payments->getAllAdmin(
        $search,
        $status,
        $fetchLimit,
        $offset
    );

    return $this->databasePageResponse(
        $module,
        $records,
        $page,
        $limit,
        [
            'statistics' => $payments->getStatistics()
        ]
    );

            // ==================================
            // REFUNDS
            // ==================================

            // ==================================
// REFUNDS
// ==================================

case 'refunds':

    $payments = new PaymentClass();

    $status = is_string($filters['status'] ?? null)
        ? trim($filters['status'])
        : '';

    $records = $payments->getAllRefunds(
        $status,
        $fetchLimit,
        $offset
    );

    return $this->databasePageResponse(
        $module,
        $records,
        $page,
        $limit
    );

            // ==================================
            // DELIVERIES
            // ==================================

            case 'deliveries':

                $orders = new OrderClass();

                $filters['delivery_method'] =
                    'delivery';

                $records =
                    $orders->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    );

                $deliveries = [];

                foreach ($records as $order) {

                    if (
                        ($order['delivery_method']
                            ?? '') !== 'delivery'
                    ) {
                        continue;
                    }

                    $delivery =
                        $orders->getDelivery(
                            $order['id']
                        );

                    $deliveries[] = [
                        'order' => $order,
                        'delivery' => $delivery
                    ];
                }

                return $this->databasePageResponse(
                    $module,
                    $deliveries,
                    $page,
                    $limit
                );

            // ==================================
            // PET LISTINGS
            // ==================================

            case 'pets':

                $pets = new PetListingClass();

                $total =
                    $pets->countAdmin($filters);

                $pagination =
                    $this->getPagination(
                        $filters,
                        $total
                    );

                $records =
                    $pets->getAllAdmin(
                        $filters,
                        $pagination['per_page'],
                        $pagination['offset']
                    );

                return $this->moduleResponse(
                    $module,
                    $records,
                    $pagination,
                    [
                        'species' =>
                            $pets->getSpecies(),

                        'statistics' =>
                            $pets->getStatistics()
                    ]
                );

            // ==================================
            // PET ENQUIRIES
            // ==================================


case 'pet_inquiries':

    $inquiries = new PetInquiryClass();

    $search = is_string($filters['search'] ?? null)
        ? trim($filters['search'])
        : '';

    $status = is_string($filters['status'] ?? null)
        ? trim($filters['status'])
        : '';

    $records = $inquiries->getAllAdmin(
        $search,
        $status,
        $fetchLimit,
        $offset
    );

    return $this->databasePageResponse(
        $module,
        $records,
        $page,
        $limit
    );

// ==================================
// CUSTOMER PET PROFILES
// ==================================

case 'pet_profiles':

    $profiles = new PetProfileClass();

    $search = is_string($filters['search'] ?? null)
        ? trim($filters['search'])
        : '';

    return $this->databasePageResponse(
        $module,
        $profiles->getAllAdmin(
            $search,
            $fetchLimit,
            $offset
        ),
        $page,
        $limit
    );

            // ==================================
            // PHARMACY PRODUCTS
            // ==================================

            case 'pharmacy':
                $pharmacy = new PharmacyClass();
                $records = array_filter($pharmacy->getAllAdmin(), function ($record) use ($filters) {
                    $search = $filters['search'] ?? '';
                    $status = $filters['status'] ?? '';
                    return ($status === '' || ($record['status'] ?? '') === $status)
                        && ($search === '' || mb_stripos(($record['name'] ?? '') . ' ' . ($record['sku'] ?? ''), $search) !== false);
                });
                return $this->paginateRecords($module, $records, $filters, [
                    'sale_restrictions' => ['unrestricted', 'professional_approval', 'prescription_required']
                ]);

            case 'pharmacy_requests':

                $pharmacy =
                    new PharmacyClass();

                return $this->databasePageResponse(
                    $module,
                    $pharmacy->getAllRequests(
                        $filters['status'] ?? '',
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit
                );

            // ==================================
            // SERVICES
            // ==================================

            case 'services':

                $services =
                    new ServiceClass();

                return $this->databasePageResponse(
                    $module,
                    $services->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'categories' =>
                            $services->getCategories(),

                        'price_types' => [
                            'fixed',
                            'starting_from',
                            'custom_quote',
                            'free'
                        ]
                    ]
                );

            // ==================================
            // SERVICE AVAILABILITY
            // ==================================

            case 'availability':

                $services =
                    new ServiceClass();

                $serviceId =
                    $this->positiveInteger(
                        $filters['service_id']
                            ?? null
                    );

                $records = [];

                if ($serviceId) {

                    $records =
                        $services->getAllAvailability(
                            $serviceId
                        );
                }

                return $this->paginateRecords(
                    $module,
                    $records,
                    $filters,
                    [
                        'selected_service_id' =>
                            $serviceId,

                        'services' =>
                            $services->getAllAdmin()
                    ]
                );

            // ==================================
            // APPOINTMENTS
            // ==================================

            case 'appointments':

                $appointments =
                    new AppointmentClass();

                return $this->databasePageResponse(
                    $module,
                    $appointments->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'statistics' =>
                            $appointments->getStatistics()
                    ]
                );

            // ==================================
            // TRAINING PROGRAMMES
            // ==================================

            case 'training':

                $training =
                    new TrainingClass();

                return $this->databasePageResponse(
                    $module,
                    $training->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'modes' => [
                            'online',
                            'in_person',
                            'hybrid'
                        ],

                        'difficulty_levels' => [
                            'beginner',
                            'intermediate',
                            'advanced',
                            'all_levels'
                        ]
                    ]
                );

            // ==================================
            // TRAINING ENROLMENTS
            // ==================================

            case 'enrolments':

                $training =
                    new TrainingClass();

                return $this->databasePageResponse(
                    $module,
                    $training->getAllEnrollments(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit
                );

            // ==================================
            // PET CARE TIPS
            // ==================================

            case 'pet_care_tips':

                $training =
                    new TrainingClass();

                return $this->databasePageResponse(
                    $module,
                    $training->getAllTips(
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit
                );

            // ==================================
            // REVIEWS
            // ==================================

            case 'reviews':

                $reviews = new ReviewClass();

                return $this->databasePageResponse(
                    $module,
                    $reviews->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'statistics' =>
                            $reviews->getStatistics()
                    ]
                );

            // ==================================
            // GALLERY
            // ==================================

            case 'gallery':

                $gallery = new GalleryClass();

                return $this->databasePageResponse(
                    $module,
                    $gallery->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'categories' =>
                            $gallery->getCategories()
                    ]
                );

            // ==================================
            // FREQUENTLY ASKED QUESTIONS
            // ==================================

            case 'faqs':

                $faqs = new FaqClass();

                return $this->databasePageResponse(
                    $module,
                    $faqs->getAllAdmin(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit,
                    [
                        'categories' =>
                            $faqs->getCategories()
                    ]
                );

            // ==================================
            // COMMUNITY SUBMISSIONS
            // ==================================

            case 'community':

                $community =
                    new CommunityClass();

                $total =
                    $community->countSubmissions(
                        $filters
                    );

                $pagination =
                    $this->getPagination(
                        $filters,
                        $total
                    );

                return $this->moduleResponse(
                    $module,
                    $community->getAllAdmin(
                        $filters,
                        $pagination['per_page'],
                        $pagination['offset']
                    ),
                    $pagination
                );

            // ==================================
            // CUSTOMER MESSAGES
            // ==================================

            case 'contacts':

                $contacts = new ContactClass();

                $total =
                    $contacts->countMessages(
                        $filters
                    );

                $pagination =
                    $this->getPagination(
                        $filters,
                        $total
                    );

                return $this->moduleResponse(
                    $module,
                    $contacts->getAllAdmin(
                        $filters,
                        $pagination['per_page'],
                        $pagination['offset']
                    ),
                    $pagination,
                    [
                        'unread_count' =>
                            $contacts->countUnread()
                    ]
                );

            // ==================================
            // PROMOTIONS
            // ==================================
case 'promotions':

    $promotions = new PromotionClass();

    $search = is_string($filters['search'] ?? null)
        ? trim($filters['search'])
        : '';

    $records = $promotions->getAllAdmin(
        $search,
        $fetchLimit,
        $offset
    );

    return $this->databasePageResponse(
        $module,
        $records,
        $page,
        $limit
    );
            // ==================================
            // WEBSITE CONTENT
            // ==================================

            case 'content':

                return $this->paginateRecords(
                    $module,
                    $this->content->getAllSections(),
                    $filters
                );

            // ==================================
            // HERO SLIDES
            // ==================================

            case 'hero_slides':

                return $this->paginateRecords(
                    $module,
                    $this->content->getHeroSlides(
                        false
                    ),
                    $filters
                );

            // ==================================
            // TEAM MEMBERS
            // ==================================

            case 'team':

                return $this->paginateRecords(
                    $module,
                    $this->content->getTeamMembers(
                        false
                    ),
                    $filters
                );

            // ==================================
            // BUSINESS SETTINGS
            // ==================================

            case 'settings':

                return $this->moduleResponse(
                    $module,
                    $this->content
                        ->getAllSettingsAdmin()
                );

            // ==================================
            // AUDIT LOGS
            // ==================================

            case 'audit_logs':

                return $this->databasePageResponse(
                    $module,
                    $this->content->getAuditLogs(
                        $filters,
                        $fetchLimit,
                        $offset
                    ),
                    $page,
                    $limit
                );

            default:

                return $this->failure(
                    'Invalid administrative module.'
                );
        }
    }

    // SECTION C WILL BE ADDED BELOW
        // ==========================================
    // SECTION C: USER AND STAFF MANAGEMENT
    // ==========================================

    // ==========================================
    // CUSTOMER MANAGEMENT
    // ==========================================

    private function manageCustomers(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'customers'
        )) {
            return $this->failure('Access denied.');
        }

        if ($operation !== 'update_status') {
            return $this->failure(
                'Invalid customer operation.'
            );
        }

        $userId = $this->positiveInteger(
            $data['user_id'] ?? null
        );

        $status = $data['status'] ?? '';

        if (
            !$userId ||
            !in_array(
                $status,
                ['active', 'inactive', 'suspended'],
                true
            )
        ) {
            return $this->failure(
                'Invalid customer or account status.'
            );
        }

        $customer = $this->users->findById(
            $userId
        );

        if (
            !$customer ||
            $customer['role'] !== 'customer'
        ) {
            return $this->failure(
                'Customer account not found.'
            );
        }

        if ($customer['status'] === $status) {
            return $this->success(
                'Customer status is already up to date.'
            );
        }

        $reason = $this->cleanText(
            $data['reason'] ?? ''
        );

        if (
            $status !== 'active' &&
            !$this->validText($reason, 5, 500)
        ) {
            return $this->failure(
                'Provide a reason for restricting '
                . 'this customer account.'
            );
        }

        $updated = $this->users->updateStatus(
            $userId,
            $status
        );

        if (!$updated) {
            return $this->failure(
                'Unable to update customer status.'
            );
        }

        $this->audit(
            $staffId,
            'update_status',
            'customers',
            $userId,
            'Customer account status changed.',
            [
                'status' => $customer['status']
            ],
            [
                'status' => $status,
                'reason' => $reason
            ]
        );

        return $this->success(
            'Customer account status updated.',
            [
                'user_id' => $userId,
                'status' => $status
            ]
        );
    }

    // ==========================================
    // STAFF OPERATION DISPATCHER
    // ==========================================

    private function manageStaff(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->isSuperAdministrator(
            $staffId
        )) {
            return $this->failure(
                'Super administrator access is required.'
            );
        }

        switch ($operation) {

            case 'create':

                return $this->createStaffAccount(
                    $staffId,
                    $data
                );

            case 'update_status':

                return $this->updateStaffStatus(
                    $staffId,
                    $data
                );

            case 'update_role':

                return $this->updateStaffRole(
                    $staffId,
                    $data
                );

            case 'assign_permission':

                return $this->assignStaffPermission(
                    $staffId,
                    $data
                );

            case 'revoke_permission':

                return $this->revokeStaffPermission(
                    $staffId,
                    $data
                );

            default:

                return $this->failure(
                    'Invalid staff operation.'
                );
        }
    }

    // ==========================================
    // FIND STAFF ACCOUNT
    // ==========================================

    private function findStaffAccount($userId)
    {
        $user = $this->users->findById(
            $userId
        );

        if (
            !$user ||
            !in_array(
                $user['role'],
                ['staff', 'admin', 'super_admin'],
                true
            )
        ) {
            return null;
        }

        return $user;
    }

    // ==========================================
    // CREATE STAFF ACCOUNT
    // ==========================================

    private function createStaffAccount(
        $staffId,
        $data
    ) {
        $name = $this->cleanText(
            $data['name'] ?? ''
        );

        $email = strtolower(
            $this->cleanText(
                $data['email'] ?? ''
            )
        );

        $phone = $this->cleanText(
            $data['phone'] ?? ''
        );

        $password = $data['password'] ?? '';

        $confirmation =
            $data['password_confirmation'] ?? '';

        $role = $data['role'] ?? 'staff';

        $errors = [];

        if (!$this->validText($name, 2, 150)) {
            $errors['name'] =
                'Enter a valid staff name.';
        }

        if (!$this->validEmail($email)) {
            $errors['email'] =
                'Enter a valid email address.';
        }

        if (!$this->validPhone($phone)) {
            $errors['phone'] =
                'Enter a valid phone number.';
        }

        if (
            !is_string($password) ||
            strlen($password) < 12 ||
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {
            $errors['password'] =
                'Staff passwords must contain '
                . '12 to 72 bytes.';
        }

        if ($password !== $confirmation) {
            $errors['password_confirmation'] =
                'Passwords do not match.';
        }

        // New super administrators must be
        // provisioned through a controlled process.

        if (!in_array(
            $role,
            ['staff', 'admin'],
            true
        )) {
            $errors['role'] =
                'Select a permitted staff role.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the staff information.',
                $errors
            );
        }

        if ($this->users->emailExists($email)) {
            return $this->failure(
                'An account already uses this email.'
            );
        }

        $passwordHash =
            Security::hashPassword($password);

        try {

            $userId = $this->users->createStaff(
                $name,
                $email,
                $phone,
                $passwordHash,
                $role
            );

        } catch (mysqli_sql_exception $e) {

            if ((int) $e->getCode() === 1062) {
                return $this->failure(
                    'An account already uses this email.'
                );
            }

            throw $e;
        }

        if (!$userId) {
            return $this->failure(
                'Unable to create staff account.'
            );
        }

        // Never record passwords or password
        // hashes in administrative audit logs.

        $this->audit(
            $staffId,
            'create',
            'staff',
            $userId,
            'Staff account created.',
            null,
            [
                'role' => $role
            ]
        );

        return $this->success(
            'Staff account created successfully.',
            [
                'user_id' => $userId,
                'role' => $role
            ]
        );
    }

    // ==========================================
    // UPDATE STAFF ACCOUNT STATUS
    // ==========================================

    private function updateStaffStatus(
        $staffId,
        $data
    ) {
        $userId = $this->positiveInteger(
            $data['user_id'] ?? null
        );

        $status = $data['status'] ?? '';

        if (
            !$userId ||
            !in_array(
                $status,
                ['active', 'inactive', 'suspended'],
                true
            )
        ) {
            return $this->failure(
                'Invalid staff account or status.'
            );
        }

        // Prevent administrators from
        // restricting their own accounts.

        if ($userId === (int) $staffId) {
            return $this->failure(
                'You cannot change your own account status.'
            );
        }

        $staff = $this->findStaffAccount(
            $userId
        );

        if (!$staff) {
            return $this->failure(
                'Staff account not found.'
            );
        }

        // Protect all super administrator accounts
        // from dashboard-based status changes.

        if ($staff['role'] === 'super_admin') {
            return $this->failure(
                'Super administrator accounts cannot '
                . 'be modified through this operation.'
            );
        }

        if ($staff['status'] === $status) {
            return $this->success(
                'Staff status is already up to date.'
            );
        }

        $reason = $this->cleanText(
            $data['reason'] ?? ''
        );

        if (
            $status !== 'active' &&
            !$this->validText($reason, 5, 500)
        ) {
            return $this->failure(
                'Provide a reason for restricting '
                . 'this staff account.'
            );
        }

        // Revoke professional approval before
        // restricting a staff account.

        if (
            $status !== 'active' &&
            $this->users->hasPermission(
                $userId,
                'approve_pharmacy'
            )
        ) {
            $removed = $this->users->removePermission(
                $userId,
                'approve_pharmacy'
            );

            if (!$removed) {
                return $this->failure(
                    'Unable to revoke pharmacy permission.'
                );
            }

            $this->audit(
                $staffId,
                'revoke_permission',
                'staff',
                $userId,
                'Pharmacy approval permission revoked.',
                ['permission' => 'approve_pharmacy'],
                null
            );
        }

        $updated = $this->users->updateStatus(
            $userId,
            $status
        );

        if (!$updated) {
            return $this->failure(
                'Unable to update staff status.'
            );
        }

        $this->audit(
            $staffId,
            'update_status',
            'staff',
            $userId,
            'Staff account status changed.',
            [
                'status' => $staff['status']
            ],
            [
                'status' => $status,
                'reason' => $reason
            ]
        );

        return $this->success(
            'Staff account status updated.',
            [
                'user_id' => $userId,
                'status' => $status
            ]
        );
    }

    // ==========================================
    // UPDATE STAFF ROLE
    // ==========================================

    private function updateStaffRole(
        $staffId,
        $data
    ) {
        $userId = $this->positiveInteger(
            $data['user_id'] ?? null
        );

        $role = $data['role'] ?? '';

        if (
            !$userId ||
            !in_array(
                $role,
                ['staff', 'admin'],
                true
            )
        ) {
            return $this->failure(
                'Invalid staff account or role.'
            );
        }

        if ($userId === (int) $staffId) {
            return $this->failure(
                'You cannot modify your own role.'
            );
        }

        $staff = $this->findStaffAccount(
            $userId
        );

        if (!$staff) {
            return $this->failure(
                'Staff account not found.'
            );
        }

        if ($staff['role'] === 'super_admin') {
            return $this->failure(
                'Super administrator roles cannot '
                . 'be modified through the dashboard.'
            );
        }

        if ($staff['role'] === $role) {
            return $this->success(
                'Staff role is already up to date.'
            );
        }

        $reason = $this->cleanText(
            $data['reason'] ?? ''
        );

        if (!$this->validText($reason, 5, 500)) {
            return $this->failure(
                'Provide a reason for changing this role.'
            );
        }

        // UserClass clears previously assigned
        // permissions whenever a role changes.

        $updated = $this->users->updateRole(
            $userId,
            $role
        );

        if (!$updated) {
            return $this->failure(
                'Unable to update staff role.'
            );
        }

        $this->audit(
            $staffId,
            'update_role',
            'staff',
            $userId,
            'Staff role changed and permissions reset.',
            [
                'role' => $staff['role']
            ],
            [
                'role' => $role,
                'permissions_reset' => true,
                'reason' => $reason
            ]
        );

        return $this->success(
            'Staff role updated. Previous permissions '
            . 'have been cleared.',
            [
                'user_id' => $userId,
                'role' => $role
            ]
        );
    }

    // ==========================================
    // ASSIGN STAFF PERMISSION
    // ==========================================

    private function assignStaffPermission(
        $staffId,
        $data
    ) {
        $userId = $this->positiveInteger(
            $data['user_id'] ?? null
        );

        $permission = $data['permission'] ?? '';

        if (
            !$userId ||
            !in_array(
                $permission,
                $this->getAssignablePermissions(),
                true
            )
        ) {
            return $this->failure(
                'Invalid staff account or permission.'
            );
        }

        if ($userId === (int) $staffId) {
            return $this->failure(
                'You cannot assign permissions to yourself.'
            );
        }

        $staff = $this->findStaffAccount(
            $userId
        );

        if (
            !$staff ||
            $staff['status'] !== 'active'
        ) {
            return $this->failure(
                'An active staff account is required.'
            );
        }

        // Professional approval must not be
        // granted through ordinary permission assignment.

        if ($permission === 'approve_pharmacy') {
            return $this->failure(
                'Professional pharmacy approval requires '
                . 'a separate credential verification process.'
            );
        }

        if ($staff['role'] !== 'staff') {
            return $this->failure(
                'Ordinary permissions are assigned '
                . 'only to staff accounts.'
            );
        }

        // These modules are administrator-only.

        if (in_array(
            $permission,
            ['manage_refunds', 'manage_settings'],
            true
        )) {
            return $this->failure(
                'This permission requires '
                . 'an administrator role.'
            );
        }

        if ($this->users->hasPermission(
            $userId,
            $permission
        )) {
            return $this->success(
                'This permission is already assigned.'
            );
        }

        $assigned = $this->users->addPermission(
            $userId,
            $permission
        );

        if (!$assigned) {
            return $this->failure(
                'Unable to assign staff permission.'
            );
        }

        $this->audit(
            $staffId,
            'assign_permission',
            'staff',
            $userId,
            'Staff permission assigned.',
            null,
            [
                'permission' => $permission
            ]
        );

        return $this->success(
            'Permission assigned successfully.',
            [
                'user_id' => $userId,
                'permission' => $permission
            ]
        );
    }

    // ==========================================
    // REVOKE STAFF PERMISSION
    // ==========================================

    private function revokeStaffPermission(
        $staffId,
        $data
    ) {
        $userId = $this->positiveInteger(
            $data['user_id'] ?? null
        );

        $permission = $data['permission'] ?? '';

        if (
            !$userId ||
            !in_array(
                $permission,
                $this->getAssignablePermissions(),
                true
            )
        ) {
            return $this->failure(
                'Invalid staff account or permission.'
            );
        }

        if ($userId === (int) $staffId) {
            return $this->failure(
                'You cannot modify your own permissions.'
            );
        }

        $staff = $this->findStaffAccount(
            $userId
        );

        if (!$staff) {
            return $this->failure(
                'Staff account not found.'
            );
        }

        // Remove the stored permission even
        // if the target account is inactive.

        $removed = $this->users->removePermission(
            $userId,
            $permission
        );

        if (!$removed) {
            return $this->failure(
                'Permission could not be removed '
                . 'or was not assigned.'
            );
        }

        $this->audit(
            $staffId,
            'revoke_permission',
            'staff',
            $userId,
            'Staff permission revoked.',
            [
                'permission' => $permission
            ],
            null
        );

        return $this->success(
            'Permission revoked successfully.',
            [
                'user_id' => $userId,
                'permission' => $permission
            ]
        );
    }

    // SECTION D WILL BE ADDED BELOW
        // ==========================================
    // SECTION D: E-COMMERCE MANAGEMENT
    // ==========================================

    // ==========================================
    // CATEGORY MANAGEMENT
    // ==========================================

    private function manageCategories(
        $staffId,
        $operation,
        $data
    ) {
        $categories = new CategoryClass();

        $categoryId = $this->positiveInteger(
            $data['category_id'] ?? null
        );

        $existing = $categoryId
            ? $categories->findById($categoryId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Category not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $name = $this->cleanText(
                    $data['name'] ?? ''
                );

                $slug = $this->generateSlug(
                    $data['slug'] ?? $name
                );

                $description = $this->cleanText(
                    $data['description'] ?? ''
                );

                $parentId = $this->positiveInteger(
                    $data['parent_id'] ?? null
                );

                if (
                    !$this->validText($name, 2, 150) ||
                    !$this->validText($slug, 1, 150) ||
                    mb_strlen($description) > 2000
                ) {
                    return $this->failure(
                        'Invalid category information.'
                    );
                }

                if ($categories->slugExists(
                    $slug,
                    $categoryId
                )) {
                    return $this->failure(
                        'This category slug already exists.'
                    );
                }

                // Prevent circular category hierarchies.

                $ancestorId = $parentId;
                $visited = [];

                while ($ancestorId !== null) {

                    if (
                        $ancestorId === $categoryId ||
                        isset($visited[$ancestorId])
                    ) {
                        return $this->failure(
                            'Invalid parent category.'
                        );
                    }

                    $visited[$ancestorId] = true;

                    $ancestor = $categories->findById(
                        $ancestorId
                    );

                    if (!$ancestor) {
                        return $this->failure(
                            'Parent category not found.'
                        );
                    }

                    $ancestorId =
                        $this->positiveInteger(
                            $ancestor['parent_id'] ?? null
                        );
                }

                $categoryData = [
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'parent_id' => $parentId
                ];

                if ($operation === 'create') {

                    $categoryId =
                        $categories->create(
                            $categoryData
                        );

                    $result = $categoryId;

                } else {

                    $result =
                        $categories->update(
                            $categoryId,
                            $categoryData
                        );
                }

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid category status.'
                    );
                }

                $categoryData = [
                    'is_active' => $active
                ];

                $result = $categories->updateStatus(
                    $categoryId,
                    $active
                );

                break;

            case 'delete':

                if (
                    $categories->countProducts(
                        $categoryId
                    ) > 0 ||
                    !empty(
                        $categories->getChildren(
                            $categoryId
                        )
                    )
                ) {
                    return $this->failure(
                        'Remove associated products and '
                        . 'subcategories before deletion.'
                    );
                }

                $categoryData = null;

                $result = $categories->delete(
                    $categoryId
                );

                break;

            default:

                return $this->failure(
                    'Invalid category operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Category operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'categories',
            $categoryId,
            'Category management operation.',
            null,
            $categoryData
        );

        return $this->success(
            'Category operation completed.',
            ['category_id' => $categoryId]
        );
    }

    // ==========================================
    // VALIDATE PRODUCT INFORMATION
    // ==========================================

    private function prepareProductData($data)
    {
        $name = $this->cleanText(
            $data['name'] ?? ''
        );

        $slug = $this->generateSlug(
            $data['slug'] ?? $name
        );

        $sku = strtoupper(
            $this->cleanText(
                $data['sku'] ?? ''
            )
        );

        $categoryId = $this->positiveInteger(
            $data['category_id'] ?? null
        );

        $price = $data['price'] ?? '';

        $salePrice = $data['sale_price'] ?? '';

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $shortDescription = $this->cleanText(
            $data['short_description'] ?? ''
        );

        $brand = $this->cleanText(
            $data['brand'] ?? ''
        );

        $species = $this->cleanText(
            $data['species'] ?? ''
        );

        $errors = [];

        if (!$this->validText($name, 2, 200)) {
            $errors['name'] =
                'Enter a valid product name.';
        }

        if (!$this->validText($slug, 1, 200)) {
            $errors['slug'] =
                'Enter a valid product slug.';
        }

        if (!preg_match(
            '/^[A-Z0-9_-]{2,50}$/D',
            $sku
        )) {
            $errors['sku'] =
                'Enter a valid product SKU.';
        }

        $categories = new CategoryClass();

        if (
            !$categoryId ||
            !$categories->findById($categoryId)
        ) {
            $errors['category_id'] =
                'Select a valid category.';
        }

        if (
            !$this->validMoney($price) ||
            $this->moneyToMinorUnits($price) <= 0
        ) {
            $errors['price'] =
                'Enter a valid product price.';
        }

        if ($salePrice !== '' && $salePrice !== null) {

            if (
                !$this->validMoney($salePrice) ||
                $this->moneyToMinorUnits($salePrice) <= 0 ||
                $this->moneyToMinorUnits($salePrice) >=
                    $this->moneyToMinorUnits($price)
            ) {
                $errors['sale_price'] =
                    'Sale price must be lower '
                    . 'than the regular price.';
            }
        }

        if (mb_strlen($description) > 10000) {
            $errors['description'] =
                'Product description is too long.';
        }

        if (mb_strlen($shortDescription) > 500) {
            $errors['short_description'] =
                'Short description is too long.';
        }

        if (mb_strlen($brand) > 100) {
            $errors['brand'] =
                'Brand name is too long.';
        }

        if (mb_strlen($species) > 100) {
            $errors['species'] =
                'Invalid species information.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the product information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku,
                'category_id' => $categoryId,
                'price' => $price,

                'sale_price' =>
                    $salePrice === ''
                        ? null
                        : $salePrice,

                'description' => $description,

                'short_description' =>
                    $shortDescription,

                'brand' => $brand,
                'species' => $species,

                'product_type' => 'regular'
            ]
        ];
    }

    // ==========================================
    // REGULAR PRODUCT MANAGEMENT
    // ==========================================

    private function manageProducts(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        $products = new ProductClass();

        $productId = $this->positiveInteger(
            $data['product_id'] ?? null
        );

        $existing = $productId
            ? $products->findById($productId)
            : null;

        if ($operation !== 'create') {

            if (
                !$existing ||
                $existing['product_type'] !== 'regular'
            ) {
                return $this->failure(
                    'Regular product not found.'
                );
            }
        }

        $auditData = [];
        $uploadedPath = null;

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareProductData($data);

                if (!$validated['success']) {
                    return $validated;
                }

                $productData = $validated['data'];

                $skuOwner = $products->findBySku(
                    $productData['sku']
                );

                if (
                    $skuOwner &&
                    (int) $skuOwner['id'] !== $productId
                ) {
                    return $this->failure(
                        'This product SKU already exists.'
                    );
                }

                if ($products->slugExists(
                    $productData['slug'],
                    $productId
                )) {
                    return $this->failure(
                        'This product slug already exists.'
                    );
                }

                $productData['suitable_for'] = $productData['species'];
                $productData['status'] = $existing['status'] ?? 'draft';
                $productData['is_featured'] = $existing['is_featured'] ?? 0;
                $productData['low_stock_threshold'] = $existing['low_stock_threshold'] ?? 5;
                $paths = [];
                $db = Database::connect();
                $db->begin_transaction();
                try {
                    $main = $this->uploadImage($files, 'main_image', 'products');
                    if ($main) $paths[] = $main;
                    $extra = isset($files['additional_images'])
                        ? $this->uploads->uploadMultipleImages($files['additional_images'], 'products', 5) : [];
                    foreach ($extra as $img) $paths[] = $img['path'];
                    $productData['image'] = $main ?? ($existing['image'] ?? null) ?? ($extra[0]['path'] ?? null);
                    if ($operation === 'create') {
                        $productId = $products->create($productData);
                        $result = $productId;
                        if (!$result) throw new RuntimeException('Product creation failed.');
                    } else {
                        $result = $products->update($productId, $productData);
                        if ($result === false) throw new RuntimeException('Product update failed.');
                    }
                    $order = count($products->getImages($productId));
                    foreach ($paths as $path) {
                        if (!$products->addImage($productId, $path, $productData['name'], $order++)) {
                            throw new RuntimeException('Image record failed.');
                        }
                    }
                    $db->commit();
                } catch (Throwable $e) {
                    $db->rollback();
                    foreach ($paths as $path) $this->removePublicFile($path);
                    error_log($e->getMessage());
                    return $this->failure('Unable to save product or images.');
                }

                $auditData = $productData;

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid product status.'
                    );
                }

                $result = $products->updateStatus(
                    $productId,
                    $active ? 'active' : 'inactive'
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                $result = $products->setFeatured(
                    $productId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'add_image':

                $uploadedPath = $this->uploadImage(
                    $files,
                    'image',
                    'products'
                );

                if (!$uploadedPath) {
                    return $this->failure(
                        'Select a valid product image.'
                    );
                }

                try {

                    $result = $products->addImage(
                        $productId,
                        $uploadedPath,
                        $existing['name'],
                        count($products->getImages($productId))
                    );

                    if (!$result) {
                        $this->removePublicFile(
                            $uploadedPath
                        );

                        return $this->failure(
                            'Unable to save product image.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile(
                        $uploadedPath
                    );

                    throw $e;
                }

                $auditData = [
                    'image_id' => $result
                ];

                break;

            case 'set_main_image':
            case 'delete_image':

                $imageId = $this->positiveInteger(
                    $data['image_id'] ?? null
                );

                $selectedImage = null;

                foreach (
                    $products->getImages($productId)
                    as $image
                ) {
                    if ((int) $image['id'] === $imageId) {
                        $selectedImage = $image;
                        break;
                    }
                }

                if (!$selectedImage) {
                    return $this->failure(
                        'Product image not found.'
                    );
                }

                if ($operation === 'set_main_image') {

                    $result = $products->updateMainImage(
                        $productId,
                        $selectedImage['image_path']
                    );

                } else {

                    if (
                        ($existing['image'] ?? null) ===
                        $selectedImage['image_path']
                    ) {
                        return $this->failure(
                            'Select another main image before deleting this image.'
                        );
                    }
                    
                    $result = $products->deleteImage(
                        $imageId,
                        $productId
                    );

                    // Physical file cleanup is deferred
                    // until references are verified.
                }

                $auditData = [
                    'image_id' => $imageId
                ];

                break;

            case 'add_variant':
            case 'update_variant':
            case 'delete_variant':

                return $this->manageProductVariants(
                    $staffId,
                    $operation,
                    $productId,
                    $data
                );

            case 'delete':

                // Preserve historical order references.
                // Products are archived instead of deleted.

                $result = $products->updateStatus(
                    $productId,
                    'inactive'
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid product operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Product operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'products',
            $productId,
            'Product management operation.',
            null,
            $auditData
        );

        return $this->success(
            'Product operation completed.',
            ['product_id' => $productId]
        );
    }

    // ==========================================
    // PRODUCT VARIANT MANAGEMENT
    // ==========================================

    private function manageProductVariants(
        $staffId,
        $operation,
        $productId,
        $data
    ) {
        $products = new ProductClass();

        $variantId = $this->positiveInteger(
            $data['variant_id'] ?? null
        );

        $existing = null;

        if ($operation !== 'add_variant') {

            foreach (
                $products->getVariants($productId)
                as $variant
            ) {
                if ((int) $variant['id'] === $variantId) {
                    $existing = $variant;
                    break;
                }
            }

            if (!$existing) {
                return $this->failure(
                    'Product variant not found.'
                );
            }
        }

        if ($operation === 'delete_variant') {

            // Archive instead of deleting variants
            // referenced by historical orders.

            $result = $products->updateVariant(
                $variantId,
                ['is_active' => 0]
            );

            $variantData = [
                'is_active' => 0
            ];

        } else {

            $name = $this->cleanText(
                $data['variant_name'] ?? ''
            );

            $sku = strtoupper(
                $this->cleanText(
                    $data['sku'] ?? ''
                )
            );

            $price = $data['price'] ?? '';

            if (
                !$this->validText($name, 1, 150) ||
                !preg_match(
                    '/^[A-Z0-9_-]{2,50}$/D',
                    $sku
                ) ||
                !$this->validMoney($price) ||
                $this->moneyToMinorUnits($price) <= 0
            ) {
                return $this->failure(
                    'Invalid variant information.'
                );
            }

            if ($products->variantSkuExists(
                $sku,
                $variantId
            )) {
                return $this->failure(
                    'Variant SKU already exists.'
                );
            }

            $variantData = [
                'variant_name' => $name,
                'sku' => $sku,
                'price' => $price
            ];

            if ($operation === 'add_variant') {

                $variantData['stock_quantity'] = 0;
                $variantData['is_active'] = 1;

                $variantId = $products->addVariant(
                    $productId,
                    $variantData
                );

                $result = $variantId;

            } else {

                $result = $products->updateVariant(
                    $variantId,
                    $variantData
                );
            }
        }

        if (
            $result === false ||
            ($operation === 'add_variant' && !$result)
        ) {
            return $this->failure(
                'Unable to save product variant.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'products',
            $productId,
            'Product variant modified.',
            null,
            [
                'variant_id' => $variantId,
                'changes' => $variantData
            ]
        );

        return $this->success(
            'Product variant operation completed.',
            [
                'product_id' => $productId,
                'variant_id' => $variantId
            ]
        );
    }

    // ==========================================
    // INVENTORY MANAGEMENT
    // ==========================================

    private function manageInventory(
        $staffId,
        $operation,
        $data
    ) {
        $inventory = new InventoryClass();
        $products = new ProductClass();

        $productId = $this->positiveInteger(
            $data['product_id'] ?? null
        );

        $variantId = $this->positiveInteger(
            $data['variant_id'] ?? null
        );

        $product = $productId
            ? $products->findById($productId)
            : null;

        if (!$product) {
            return $this->failure(
                'Product not found.'
            );
        }

        // Pharmacy stock changes require
        // pharmacy management permission as well.

        if (
            $product['product_type'] === 'pharmacy' &&
            !$this->canAccessModule(
                $staffId,
                'pharmacy'
            )
        ) {
            return $this->failure(
                'Pharmacy management access is required.'
            );
        }

        if ($variantId !== null) {

            $belongsToProduct = false;

            foreach (
                $products->getVariants($productId)
                as $variant
            ) {
                if ((int) $variant['id'] === $variantId) {
                    $belongsToProduct = true;
                    break;
                }
            }

            if (!$belongsToProduct) {
                return $this->failure(
                    'Invalid product variant.'
                );
            }
        }

        $reason = $this->cleanText(
            $data['reason'] ?? ''
        );

        if (!$this->validText($reason, 5, 500)) {
            return $this->failure(
                'Provide a reason for this stock adjustment.'
            );
        }

        switch ($operation) {

            case 'increase_stock':
            case 'reduce_stock':

                $quantity = $this->positiveInteger(
                    $data['quantity'] ?? null
                );

                if (!$quantity || $quantity > 100000) {
                    return $this->failure(
                        'Invalid stock adjustment quantity.'
                    );
                }

                if ($operation === 'increase_stock') {

                    $result = $inventory->increaseStock(
                        $productId,
                        $quantity,
                        $variantId
                    );

                } else {

                    $result = $inventory->reduceStock(
                        $productId,
                        $quantity,
                        $variantId
                    );
                }

                $auditData = [
                    'quantity' => $quantity
                ];

                break;

            case 'set_stock':

                // Absolute stock replacement requires
                // concurrency-safe stock reconciliation.

                return $this->failure(
                    'Use stock increases or reductions '
                    . 'to adjust inventory.'
                );

            case 'update_threshold':

                $threshold = $this->nonNegativeInteger(
                    $data['threshold'] ?? null
                );

                if (
                    $threshold === null ||
                    $threshold > 100000
                ) {
                    return $this->failure(
                        'Invalid low-stock threshold.'
                    );
                }

                $result = $inventory->updateThreshold(
                    $productId,
                    $threshold,
                    $variantId
                );

                $auditData = [
                    'threshold' => $threshold
                ];

                break;

            default:

                return $this->failure(
                    'Invalid inventory operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Inventory adjustment failed.'
            );
        }

        $auditData['variant_id'] = $variantId;
        $auditData['reason'] = $reason;

        $this->audit(
            $staffId,
            $operation,
            'inventory',
            $productId,
            'Inventory adjusted.',
            null,
            $auditData
        );

        return $this->success(
            'Inventory updated successfully.'
        );
    }

    // ==========================================
    // ORDER MANAGEMENT
    // ==========================================

    private function manageOrders(
        $staffId,
        $operation,
        $data
    ) {
        if ($operation !== 'update_status') {
            return $this->failure(
                'Invalid order operation.'
            );
        }

        $orders = new OrderClass();

        $orderId = $this->positiveInteger(
            $data['order_id'] ?? null
        );

        $status = $data['status'] ?? '';

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        $order = $orderId
            ? $orders->findById($orderId)
            : null;

        if (!$order) {
            return $this->failure(
                'Order not found.'
            );
        }

        if (mb_strlen($notes) > 2000) {
            return $this->failure(
                'Order notes are too long.'
            );
        }

        // Payment confirmation and cancellation
        // require dedicated financial workflows.

        $allowedStatuses = [
            'processing',
            'shipped',
            'delivered'
        ];

        if (!in_array(
            $status,
            $allowedStatuses,
            true
        )) {
            return $this->failure(
                'This order status cannot be '
                . 'changed manually.'
            );
        }

        if ($order['payment_status'] !== 'paid') {
            return $this->failure(
                'Only verified paid orders '
                . 'can be fulfilled.'
            );
        }

        if ($order['order_status'] === $status) {
            return $this->success(
                'Order status is already up to date.'
            );
        }

        if (!$orders->validTransition(
            $order['order_status'],
            $status
        )) {
            return $this->failure(
                'Invalid order status transition.'
            );
        }

        $db = Database::connect();
        $db->begin_transaction();
        try {
        $updated = $orders->updateStatus(
            $orderId,
            $status,
            $staffId,
            $notes
        );

        if ($updated === false) {
            throw new RuntimeException('Unable to update order status.');
        }

        $this->audit(
            $staffId,
            'update_status',
            'orders',
            $orderId,
            'Order status updated.',
            ['status' => $order['order_status']],
            ['status' => $status]
        );

        $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }

        $this->sendNotification(
            function () use ($orderId) {

                return $this->notifications
                    ->orderStatusChanged($orderId);
            }
        );

        return $this->success(
            'Order status updated successfully.'
        );
    }

    // ==========================================
    // DELIVERY MANAGEMENT
    // ==========================================

    private function manageDeliveries(
        $staffId,
        $operation,
        $data
    ) {
        $orders = new OrderClass();

        $orderId = $this->positiveInteger(
            $data['order_id'] ?? null
        );

        $order = $orderId
            ? $orders->findById($orderId)
            : null;

        if (
            !$order ||
            $order['payment_status'] !== 'paid'
        ) {
            return $this->failure(
                'A verified paid order is required.'
            );
        }

        $delivery = $orders->getDelivery(
            $orderId
        );

        if (!$delivery) {
            return $this->failure(
                'Delivery record not found.'
            );
        }

        switch ($operation) {

            case 'update_tracking':

                $trackingNumber = $this->cleanText(
                    $data['tracking_number'] ?? ''
                );

                $courier = $this->cleanText(
                    $data['courier_name'] ?? ''
                );

                if (
                    !$this->validText(
                        $trackingNumber,
                        2,
                        100
                    ) ||
                    !$this->validText(
                        $courier,
                        2,
                        100
                    )
                ) {
                    return $this->failure(
                        'Invalid delivery tracking information.'
                    );
                }

                $deliveryData = [
                    'tracking_number' =>
                        $trackingNumber,

                    'courier_name' => $courier
                ];

                $result = $orders->updateTracking($orderId, $trackingNumber, $courier);

                break;

            case 'update_status':

                $status = $data['status'] ?? '';

                $transitions = [
                    'pending' => [
                        'dispatched'
                    ],

                    'dispatched' => [
                        'in_transit',
                        'failed'
                    ],

                    'in_transit' => [
                        'delivered',
                        'failed'
                    ],

                    'failed' => [
                        'dispatched'
                    ],

                    'delivered' => []
                ];

                $currentStatus =
                    $delivery['status'] ?? '';

                if (!in_array(
                    $status,
                    $transitions[$currentStatus] ?? [],
                    true
                )) {
                    return $this->failure(
                        'Invalid delivery status transition.'
                    );
                }

                $deliveryData = [
                    'status' => $status
                ];

                $result = $orders->updateDeliveryStatus(
                    $orderId,
                    $status
                );

                break;

            default:

                return $this->failure(
                    'Invalid delivery operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Unable to update delivery.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'deliveries',
            $orderId,
            'Delivery information updated.',
            null,
            $deliveryData
        );

        return $this->success(
            'Delivery updated successfully.'
        );
    }

    // ==========================================
    // PAYMENT VERIFICATION
    // ==========================================

    private function managePayments(
        $staffId,
        $operation,
        $data
    ) {
        if ($operation !== 'verify') {
            return $this->failure(
                'Invalid payment operation.'
            );
        }

        $payments = new PaymentClass();

        $paymentId = $this->positiveInteger(
            $data['payment_id'] ?? null
        );

        $payment = $paymentId
            ? $payments->findById($paymentId)
            : null;

        if (!$payment) {
            return $this->failure(
                'Payment record not found.'
            );
        }

        $gateway = new PaymentGatewayClass();

        if (!$gateway->isConfigured()) {
            return $this->failure(
                'Paystack is not configured.'
            );
        }

        // Verify using the stored reference and amount.
        // Never trust amounts submitted by staff.

        $verification = $gateway->verifyPayment(
            $payment['reference'],
            $payment['amount'],
            $payment['currency'] ?? 'GHS'
        );

        $verified =
            ($verification['success'] ?? false) === true;

        $this->audit(
            $staffId,
            'verify',
            'payments',
            $paymentId,
            'Payment verification requested.',
            null,
            ['verified' => $verified]
        );

        // This operation checks the provider only.
        // PaymentAction remains responsible for
        // updating payment and order records.

        return $this->success(
            $verified
                ? 'Payment verified by Paystack.'
                : 'Successful payment could not be verified.',
            [
                'payment_id' => $paymentId,
                'verified' => $verified,

                'local_status' =>
                    $payment['status'],

                'reconciliation_required' =>
                    $verified &&
                    $payment['status'] !== 'success'
            ]
        );
    }

    // ==========================================
    // REFUND MANAGEMENT
    // ==========================================

    private function manageRefunds(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'refunds'
        )) {
            return $this->failure(
                'Administrator access is required.'
            );
        }

        $payments = new PaymentClass();

        switch ($operation) {

            case 'check_eligibility':

                $paymentId = $this->positiveInteger(
                    $data['payment_id'] ?? null
                );

                $payment = $paymentId
                    ? $payments->findById($paymentId)
                    : null;

                if (
                    !$payment ||
                    $payment['status'] !== 'success'
                ) {
                    return $this->failure(
                        'A successful payment is required.'
                    );
                }

                $refundable =
                    $payments->getRefundableAmount(
                        $paymentId
                    );

                return $this->success(
                    'Refund eligibility checked.',
                    [
                        'payment_id' => $paymentId,

                        'original_amount' =>
                            $payment['amount'],

                        'refunded_amount' =>
                            $payments->getRefundedAmount(
                                $paymentId
                            ),

                        'refundable_amount' =>
                            $refundable,

                        'eligible' =>
                            (float) $refundable > 0,

                        'currency' =>
                            $payment['currency'] ?? 'GHS'
                    ]
                );

            case 'create':

                // Do not initiate a financial refund
                // until the transaction-safe workflow
                // has been implemented and tested.

                return $this->failure(
                    'Refund processing is temporarily '
                    . 'disabled pending payment '
                    . 'reconciliation configuration.'
                );

            case 'verify':

                // Provider refund references and
                // response formats must be confirmed
                // before implementing reconciliation.

                return $this->failure(
                    'Refund verification requires '
                    . 'the refund reconciliation workflow.'
                );

            default:

                return $this->failure(
                    'Invalid refund operation.'
                );
        }
    }

    // SECTION E WILL BE ADDED BELOW
        // ==========================================
    // SECTION E: PETS AND PHARMACY MANAGEMENT
    // ==========================================

    // ==========================================
    // VALIDATE PET LISTING INFORMATION
    // ==========================================

    private function preparePetListingData($data)
    {
        $name = $this->cleanText(
            $data['name'] ?? ''
        );

        $species = $this->cleanText(
            $data['species'] ?? ''
        );

        $breed = $this->cleanText(
            $data['breed'] ?? ''
        );

        $sex = $data['sex'] ?? 'unknown';

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $price = $data['price'] ?? '';

        $age = $this->nonNegativeInteger(
            $data['age_months'] ?? null
        );

        $vaccinationStatus = $this->cleanText(
            $data['vaccination_status'] ?? ''
        );

        $errors = [];

        if (!$this->validText($name, 2, 150)) {
            $errors['name'] =
                'Enter a valid pet name.';
        }

        if (!$this->validText($species, 2, 100)) {
            $errors['species'] =
                'Enter a valid species.';
        }

        if (mb_strlen($breed) > 100) {
            $errors['breed'] =
                'Breed name is too long.';
        }

        if (!in_array(
            $sex,
            ['male', 'female', 'unknown'],
            true
        )) {
            $errors['sex'] =
                'Invalid sex selection.';
        }

        if (!$this->validMoney($price)) {
            $errors['price'] =
                'Enter a valid pet price.';
        }

        if ($age === null || $age > 2400) {
            $errors['age_months'] =
                'Enter a valid age in months.';
        }

        if (mb_strlen($description) > 10000) {
            $errors['description'] =
                'Description is too long.';
        }

        if (mb_strlen($vaccinationStatus) > 255) {
            $errors['vaccination_status'] =
                'Vaccination information is too long.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the pet information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'name' => $name,
                'species' => $species,
                'breed' => $breed,
                'sex' => $sex,
                'age_months' => $age,
                'description' => $description,
                'price' => $price,

                'vaccination_status' =>
                    $vaccinationStatus
            ]
        ];
    }

    // ==========================================
    // PET LISTING MANAGEMENT
    // ==========================================

    private function managePets(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'pets'
        )) {
            return $this->failure('Access denied.');
        }

        $pets = new PetListingClass();

        $petId = $this->positiveInteger(
            $data['pet_id'] ?? null
        );

        $existing = $petId
            ? $pets->findById($petId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Pet listing not found.'
            );
        }

        $auditData = [];

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->preparePetListingData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $petData = $validated['data'];

                if ($operation === 'create') {

                    $petData['is_featured'] = 0;

                    $petData['vaccination_verified'] = 0;

                    $petId = $pets->create(
                        $petData
                    );

                    $result = $petId;

                } else {

                    // Changes to vaccination information
                    // require renewed verification.

                    if (
                        ($existing['vaccination_status']
                            ?? '') !==
                        $petData['vaccination_status']
                    ) {
                        $petData[
                            'vaccination_verified'
                        ] = 0;
                    }

                    $result = $pets->update(
                        $petId,
                        $petData
                    );
                }

                $auditData = [
                    'name' => $petData['name'],
                    'species' => $petData['species'],
                    'price' => $petData['price']
                ];

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                $result = $pets->setFeatured(
                    $petId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'verify_vaccination':

                // Ordinary pet-management permission
                // does not establish professional competence.

                return $this->failure(
                    'Vaccination verification requires '
                    . 'an authorised professional '
                    . 'verification workflow.'
                );

            case 'update_status':

                $status = $data['status'] ?? '';

                // Reservation and sale transitions
                // must go through the enquiry workflow.

                $allowedStatuses = [
                    'available',
                    'unavailable'
                ];

                if (!in_array(
                    $status,
                    $allowedStatuses,
                    true
                )) {
                    return $this->failure(
                        'Invalid manual listing status.'
                    );
                }

                if (in_array(
                    $existing['status'],
                    ['reserved', 'sold'],
                    true
                )) {
                    return $this->failure(
                        'Resolve the associated reservation '
                        . 'or sale before changing this listing.'
                    );
                }

                if ($existing['status'] === $status) {
                    return $this->success(
                        'Listing status is already up to date.'
                    );
                }

                if (!$pets->validTransition(
                    $existing['status'],
                    $status
                )) {
                    return $this->failure(
                        'Invalid listing status transition.'
                    );
                }

                $result = $pets->updateStatus(
                    $petId,
                    $status
                );

                $auditData = [
                    'status' => $status
                ];

                break;

            case 'add_image':

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'pets'
                );

                if (!$path) {
                    return $this->failure(
                        'Select a valid pet image.'
                    );
                }

                try {

                    $result = $pets->addImage($petId, $path, $existing['name']);
                    if ($result && empty($existing['main_image'])) {
                        $pets->updateMainImage($petId, $path);
                    }

                    if (!$result) {

                        $this->removePublicFile(
                            $path
                        );

                        return $this->failure(
                            'Unable to save pet image.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile(
                        $path
                    );

                    throw $e;
                }

                $auditData = [
                    'image_id' => $result
                ];

                break;

            case 'set_main_image':
            case 'delete_image':

                $imageId = $this->positiveInteger(
                    $data['image_id'] ?? null
                );

                $selectedImage = null;

                foreach (
                    $pets->getImages($petId)
                    as $image
                ) {
                    if ((int) $image['id'] === $imageId) {
                        $selectedImage = $image;
                        break;
                    }
                }

                if (!$selectedImage) {
                    return $this->failure(
                        'Pet image not found.'
                    );
                }

                if ($operation === 'set_main_image') {

                    $result = $pets->updateMainImage(
                        $petId,
                        $selectedImage['image_path']
                    );

                } else {

                    $result = $pets->deleteImage(
                        $petId, $imageId
                    );
                }

                $auditData = [
                    'image_id' => $imageId
                ];

                break;

            default:

                return $this->failure(
                    'Invalid pet listing operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Pet listing operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'pets',
            $petId,
            'Pet listing modified.',
            null,
            $auditData
        );

        return $this->success(
            'Pet listing operation completed.',
            ['pet_id' => $petId]
        );
    }

    // ==========================================
    // PET ENQUIRY MANAGEMENT
    // ==========================================

    private function managePetInquiries(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'pet_inquiries'
        )) {
            return $this->failure('Access denied.');
        }

        $inquiries = new PetInquiryClass();

        $inquiryId = $this->positiveInteger(
            $data['inquiry_id'] ?? null
        );

        $inquiry = $inquiryId
            ? $inquiries->findById($inquiryId)
            : null;

        if (!$inquiry) {
            return $this->failure(
                'Pet enquiry not found.'
            );
        }

        $response = $this->cleanText(
            $data['response'] ?? ''
        );

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        if (
            mb_strlen($response) > 3000 ||
            mb_strlen($notes) > 2000
        ) {
            return $this->failure(
                'Response or notes are too long.'
            );
        }

        switch ($operation) {

            case 'respond':

                if (!$this->validText(
                    $response,
                    5,
                    3000
                )) {
                    return $this->failure(
                        'Enter a valid customer response.'
                    );
                }

                $result = $inquiries->respond(
                    $inquiryId,
                    $staffId,
                    $response
                );

                break;

            case 'approve':

                // The class must atomically reserve
                // the pet and approve the enquiry.

                $result = $inquiries->approve(
                    $inquiryId,
                    $staffId,
                    $notes
                );

                break;

            case 'decline':

                if (!$this->validText(
                    $response,
                    5,
                    3000
                )) {
                    return $this->failure(
                        'Provide a reason for declining '
                        . 'this enquiry.'
                    );
                }

                $result = $inquiries->decline(
                    $inquiryId,
                    $staffId,
                    $response
                );

                break;

            case 'cancel_reservation':

                if (!$this->validText(
                    $notes,
                    5,
                    2000
                )) {
                    return $this->failure(
                        'Provide a cancellation reason.'
                    );
                }

                $result =
                    $inquiries->cancelReservation(
                        $inquiryId,
                        $staffId,
                        $notes
                    );

                break;

            case 'complete_sale':

                // Pet sales are enquiry-based.
                // This is not a Paystack payment confirmation.

                $confirmed = $this->booleanFlag(
                    $data['sale_confirmed'] ?? null
                );

                if (
                    $confirmed !== 1 ||
                    !$this->validText($notes, 5, 2000)
                ) {
                    return $this->failure(
                        'Confirm that the sale has been '
                        . 'completed and provide a record note.'
                    );
                }

                $result = $inquiries->completeSale(
                    $inquiryId,
                    $staffId,
                    $notes
                );

                break;

            case 'close':

                $result = $inquiries->close(
                    $inquiryId,
                    $staffId,
                    $notes
                );

                break;

            default:

                return $this->failure(
                    'Invalid pet enquiry operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update pet enquiry.'
            );
        }

        $updated = $inquiries->findById(
            $inquiryId
        );

        $this->audit(
            $staffId,
            $operation,
            'pet_inquiries',
            $inquiryId,
            'Pet enquiry updated.',
            [
                'status' =>
                    $inquiry['status']
            ],
            [
                'status' =>
                    $updated['status'] ?? null
            ]
        );

        $this->sendNotification(
            function () use ($inquiryId) {

                return $this->notifications
                    ->petInquiryUpdated(
                        $inquiryId
                    );
            }
        );

        return $this->success(
            'Pet enquiry updated successfully.',
            [
                'inquiry_id' => $inquiryId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // ==========================================
    // CUSTOMER PET PROFILE MANAGEMENT
    // ==========================================

    private function managePetProfiles(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'pet_profiles'
        )) {
            return $this->failure('Access denied.');
        }

        // Customer-owned pet profiles are read-only
        // from the administrative dashboard.

        return $this->failure(
            'Customer pet profiles cannot be modified '
            . 'through the administrative dashboard.'
        );
    }

    // ==========================================
    // VALIDATE PHARMACY PRODUCT INFORMATION
    // ==========================================

    private function preparePharmacyData($data)
    {
        $restriction =
            $data['sale_restriction'] ?? '';

        $allowedRestrictions = [
            'unrestricted',
            'professional_approval',
            'prescription_required'
        ];

        $expiryDate = $data['expiry_date'] ?? '';

        $manufacturer = $this->cleanText(
            $data['manufacturer'] ?? ''
        );

        $activeIngredient = $this->cleanText(
            $data['active_ingredient'] ?? ''
        );

        $dosageForm = $this->cleanText(
            $data['dosage_form'] ?? ''
        );

        $strength = $this->cleanText(
            $data['strength'] ?? ''
        );

        $batchNumber = $this->cleanText(
            $data['batch_number'] ?? ''
        );

        $storageInstructions = $this->cleanText(
            $data['storage_instructions'] ?? ''
        );

        $warnings = $this->cleanText(
            $data['warnings'] ?? ''
        );

        $errors = [];

        if (!in_array(
            $restriction,
            $allowedRestrictions,
            true
        )) {
            $errors['sale_restriction'] =
                'Select a valid sale restriction.';
        }

        if (
            !$this->validDate($expiryDate) ||
            $expiryDate <= date('Y-m-d')
        ) {
            $errors['expiry_date'] =
                'Enter a future expiry date.';
        }

        if (!$this->validText(
            $manufacturer,
            2,
            150
        )) {
            $errors['manufacturer'] =
                'Enter a valid manufacturer.';
        }

        if (!$this->validText(
            $activeIngredient,
            1,
            255
        )) {
            $errors['active_ingredient'] =
                'Enter the active ingredient.';
        }

        if (!$this->validText(
            $dosageForm,
            1,
            100
        )) {
            $errors['dosage_form'] =
                'Enter a valid dosage form.';
        }

        if (!$this->validText(
            $strength,
            1,
            100
        )) {
            $errors['strength'] =
                'Enter the medication strength.';
        }

        if (!$this->validText(
            $batchNumber,
            1,
            100
        )) {
            $errors['batch_number'] =
                'Enter a valid batch number.';
        }

        if (
            mb_strlen($storageInstructions) > 2000 ||
            mb_strlen($warnings) > 3000
        ) {
            $errors['instructions'] =
                'Storage instructions or warnings '
                . 'are too long.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the pharmacy information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'sale_restriction' => $restriction,
                'expiry_date' => $expiryDate,
                'manufacturer' => $manufacturer,

                'active_ingredient' =>
                    $activeIngredient,

                'dosage_form' => $dosageForm,
                'strength' => $strength,
                'batch_number' => $batchNumber,

                'storage_instructions' =>
                    $storageInstructions,

                'warnings' => $warnings
            ]
        ];
    }

    // ==========================================
    // PHARMACY PRODUCT MANAGEMENT
    // ==========================================

    private function managePharmacy(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'pharmacy'
        )) {
            return $this->failure('Access denied.');
        }

        $pharmacy = new PharmacyClass();
        $products = new ProductClass();

        $productId = $this->positiveInteger(
            $data['product_id'] ?? null
        );

        $product = $productId
            ? $products->findById($productId)
            : null;

        if (
            $operation !== 'create' &&
            $operation !== 'deactivate_expired'
        ) {
            if (
                !$product ||
                $product['product_type'] !== 'pharmacy'
            ) {
                return $this->failure(
                    'Pharmacy product not found.'
                );
            }
        }

        switch ($operation) {

            case 'create':

                // Pharmacy creation requires both
                // product and pharmacy management access.

                if (!$this->canAccessModule(
                    $staffId,
                    'products'
                )) {
                    return $this->failure(
                        'Product management access is required.'
                    );
                }

                if (!$this->canAccessModule(
                    $staffId,
                    'pharmacy_requests'
                )) {
                    return $this->failure(
                        'Professional pharmacy authorisation '
                        . 'is required.'
                    );
                }

                $validatedProduct =
                    $this->prepareProductData(
                        $data
                    );

                if (!$validatedProduct['success']) {
                    return $validatedProduct;
                }

                $validatedPharmacy =
                    $this->preparePharmacyData(
                        $data
                    );

                if (!$validatedPharmacy['success']) {
                    return $validatedPharmacy;
                }

                $productData =
                    $validatedProduct['data'];

                $pharmacyData =
                    $validatedPharmacy['data'];

                if (
                    $products->findBySku(
                        $productData['sku']
                    ) ||
                    $products->slugExists(
                        $productData['slug']
                    )
                ) {
                    return $this->failure(
                        'Product SKU or slug already exists.'
                    );
                }

                $productData['product_type'] =
                    'pharmacy';

                $productData['status'] = 'draft';
                $productData['suitable_for'] = $productData['species'];
                $productData['is_featured'] = 0;
                $productData['stock_quantity'] = 0;

                // Both records must be created
                // in the same database transaction.

                $db = Database::connect();

                $db->begin_transaction();

                $main = null;
                try {
                    $main = $this->uploadImage($files, 'main_image', 'products');
                    $productData['image'] = $main;
                    $productId = $products->create(
                        $productData
                    );

                    if (!$productId) {
                        throw new RuntimeException(
                            'Product creation failed.'
                        );
                    }

                    $created = $pharmacy->createDetails(
                        $productId,
                        $pharmacyData
                    );

                    if (!$created) {
                        throw new RuntimeException(
                            'Pharmacy details creation failed.'
                        );
                    }

                    $this->audit(
                        $staffId,
                        'create',
                        'pharmacy',
                        $productId,
                        'Pharmacy product created.',
                        null,
                        [
                            'name' =>
                                $productData['name'],

                            'sale_restriction' =>
                                $pharmacyData[
                                    'sale_restriction'
                                ]
                        ]
                    );

                    $db->commit();

                } catch (Throwable $e) {

                    $db->rollback();
                    $this->removePublicFile($main);
                    throw $e;
                }

                return $this->success(
                    'Pharmacy product created successfully.',
                    ['product_id' => $productId]
                );

            case 'update_details':

                if (!$this->canAccessModule(
                    $staffId,
                    'pharmacy_requests'
                )) {
                    return $this->failure(
                        'Professional pharmacy authorisation '
                        . 'is required.'
                    );
                }

                $validated =
                    $this->preparePharmacyData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $existing =
                    $pharmacy->findByProduct(
                        $productId
                    );

                if (!$existing) {
                    return $this->failure(
                        'Pharmacy details not found.'
                    );
                }

                // Restriction changes can invalidate
                // existing carts and approvals.

                if (
                    $existing['sale_restriction'] !==
                    $validated['data']['sale_restriction']
                ) {
                    return $this->failure(
                        'Sale restriction changes require '
                        . 'approval and cart reconciliation.'
                    );
                }

                $result = $pharmacy->updateDetails(
                    $productId,
                    $validated['data']
                );

                $auditData = [
                    'details_updated' => true
                ];

                break;

            case 'update_product':

                if (!$this->canAccessModule(
                    $staffId,
                    'products'
                )) {
                    return $this->failure(
                        'Product management access is required.'
                    );
                }

                // Only commercial fields can be changed
                // through this operation.

                $price = $data['price'] ?? '';

                $salePrice =
                    $data['sale_price'] ?? '';

                if (
                    !$this->validMoney($price) ||
                    $this->moneyToMinorUnits($price) <= 0
                ) {
                    return $this->failure(
                        'Invalid product price.'
                    );
                }

                if ($salePrice !== '') {

                    if (
                        !$this->validMoney($salePrice) ||
                        $this->moneyToMinorUnits(
                            $salePrice
                        ) <= 0 ||
                        $this->moneyToMinorUnits(
                            $salePrice
                        ) >=
                        $this->moneyToMinorUnits(
                            $price
                        )
                    ) {
                        return $this->failure(
                            'Invalid sale price.'
                        );
                    }
                }

                $productData = array_replace($product, [
                    'price' => $price,

                    'sale_price' =>
                        $salePrice === ''
                            ? null
                            : $salePrice
                ]);

                $main = $this->uploadImage($files, 'main_image', 'products');
                if ($main) $productData['image'] = $main;
                try {
                    $result = $products->update($productId, $productData);
                    if ($result === false) throw new RuntimeException('Update failed.');
                } catch (Throwable $e) {
                    $this->removePublicFile($main);
                    throw $e;
                }

                $auditData = $productData;

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid product status.'
                    );
                }

                if ($active === 1) {

                    if (!$this->canAccessModule(
                        $staffId,
                        'pharmacy_requests'
                    )) {
                        return $this->failure(
                            'Professional authorisation '
                            . 'is required to activate '
                            . 'a pharmacy product.'
                        );
                    }

                    $details =
                        $pharmacy->findByProduct(
                            $productId
                        );

                    if (
                        !$details ||
                        !$this->validDate(
                            $details['expiry_date'] ?? ''
                        ) ||
                        $details['expiry_date'] <=
                            date('Y-m-d')
                    ) {
                        return $this->failure(
                            'Expired or incomplete pharmacy '
                            . 'products cannot be activated.'
                        );
                    }
                }

                $result = $products->updateStatus(
                    $productId,
                    $active ? 'active' : 'inactive'
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'add_image':

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'products'
                );

                if (!$path) {
                    return $this->failure(
                        'Select a valid pharmacy product image.'
                    );
                }

                try {

                    $result = $products->addImage($productId, $path, $product['name'], count($products->getImages($productId)));

                    if (!$result) {

                        $this->removePublicFile(
                            $path
                        );

                        return $this->failure(
                            'Unable to save product image.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile(
                        $path
                    );

                    throw $e;
                }

                $auditData = [
                    'image_id' => $result
                ];

                break;

            case 'deactivate_expired':

                $result =
                    $pharmacy->deactivateExpiredProducts();

                if ($result === false) {
                    return $this->failure(
                        'Unable to deactivate expired products.'
                    );
                }

                $this->audit(
                    $staffId,
                    'deactivate_expired',
                    'pharmacy',
                    null,
                    'Expired pharmacy products deactivated.',
                    null,
                    [
                        'affected_records' =>
                            (int) $result
                    ]
                );

                return $this->success(
                    'Expired pharmacy products deactivated.'
                );

            default:

                return $this->failure(
                    'Invalid pharmacy operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Pharmacy operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'pharmacy',
            $productId,
            'Pharmacy product modified.',
            null,
            $auditData
        );

        return $this->success(
            'Pharmacy product updated successfully.',
            ['product_id' => $productId]
        );
    }

    // ==========================================
    // PROFESSIONAL PHARMACY REQUEST MANAGEMENT
    // ==========================================

    private function managePharmacyRequests(
        $staffId,
        $operation,
        $data
    ) {
        // Explicit permission is mandatory,
        // regardless of administrative role.

        if (!$this->canAccessModule(
            $staffId,
            'pharmacy_requests'
        )) {
            return $this->failure(
                'Professional pharmacy approval '
                . 'permission is required.'
            );
        }

        $pharmacy = new PharmacyClass();

        $requestId = $this->positiveInteger(
            $data['request_id'] ?? null
        );

        $request = $requestId
            ? $pharmacy->findRequest($requestId)
            : null;

        if (!$request) {
            return $this->failure(
                'Pharmacy request not found.'
            );
        }

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        if (!$this->validText($notes, 5, 2000)) {
            return $this->failure(
                'Provide professional review notes.'
            );
        }

        switch ($operation) {

            case 'approve':

                $expires = str_replace('T', ' ', $this->cleanText($data['expires_at'] ?? ''));
                if (strlen($expires) === 16) {
                    $expires .= ':00';
                }

                if (!empty($request['prescription_document']) &&
                    !$this->uploads->resolvePrescription($request['prescription_document'])) {
                    return $this->failure('The prescription file is unavailable for review.');
                }

                try {
                    $result = $pharmacy->approveRequest($requestId, $staffId, $notes, $expires);
                } catch (InvalidArgumentException | RuntimeException $error) {
                    return $this->failure('Approval could not be saved. Check stock, request status and expiry.');
                }
                break;

            case 'decline':

                if ($request['status'] !== 'pending') {
                    return $this->failure(
                        'Only pending requests can be declined.'
                    );
                }

                $result = $pharmacy->declineRequest(
                    $requestId,
                    $staffId,
                    $notes
                );

                break;

            case 'revoke':

                if ($request['status'] !== 'approved') {
                    return $this->failure(
                        'Only approved requests can be revoked.'
                    );
                }

                $result = $pharmacy->revokeApproval(
                    $requestId,
                    $staffId,
                    $notes
                );

                break;

            case 'mark_fulfilled':

                // Fulfilment must be linked to an
                // eligible verified order.

                return $this->failure(
                    'Pharmacy fulfilment must be '
                    . 'processed through the verified '
                    . 'order workflow.'
                );

            default:

                return $this->failure(
                    'Invalid pharmacy request operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update pharmacy request.'
            );
        }

        $updated = $pharmacy->findRequest(
            $requestId
        );

        // Do not include prescriptions or clinical
        // review notes in general audit logs.

        $this->audit(
            $staffId,
            $operation,
            'pharmacy_requests',
            $requestId,
            'Pharmacy request status changed.',
            [
                'status' =>
                    $request['status']
            ],
            [
                'status' =>
                    $updated['status'] ?? null
            ]
        );

        $this->sendNotification(
            function () use ($requestId) {

                return $this->notifications
                    ->pharmacyRequestUpdated(
                        $requestId
                    );
            }
        );

        return $this->success(
            'Pharmacy request updated successfully.',
            [
                'request_id' => $requestId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // SECTION F WILL BE ADDED BELOW
        // ==========================================
    // SECTION F: SERVICES AND TRAINING
    // ==========================================

    // ==========================================
    // VALIDATE SERVICE INFORMATION
    // ==========================================

    private function prepareServiceData($data)
    {
        $name = $this->cleanText(
            $data['name'] ?? ''
        );

        $slug = $this->generateSlug(
            $data['slug'] ?? $name
        );

        $category = $this->cleanText(
            $data['category'] ?? ''
        );

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $shortDescription = $this->cleanText(
            $data['short_description'] ?? ''
        );

        $priceType = $data['price_type'] ?? 'fixed';

        $price = $data['price'] ?? '';

        $duration = $this->positiveInteger(
            $data['duration_minutes'] ?? null
        );

        $errors = [];

        if (!$this->validText($name, 2, 150)) {
            $errors['name'] =
                'Enter a valid service name.';
        }

        if (!$this->validText($slug, 1, 150)) {
            $errors['slug'] =
                'Enter a valid service slug.';
        }

        if (!$this->validText($category, 2, 100)) {
            $errors['category'] =
                'Enter a valid service category.';
        }

        if (!$this->validText(
            $description,
            10,
            10000
        )) {
            $errors['description'] =
                'Enter a valid service description.';
        }

        if (mb_strlen($shortDescription) > 500) {
            $errors['short_description'] =
                'Short description is too long.';
        }

        if (!in_array(
            $priceType,
            [
                'fixed',
                'starting_from',
                'custom_quote',
                'free'
            ],
            true
        )) {
            $errors['price_type'] =
                'Invalid pricing type.';
        }

        if (in_array(
            $priceType,
            ['fixed', 'starting_from'],
            true
        )) {
            if (
                !$this->validMoney($price) ||
                $this->moneyToMinorUnits($price) <= 0
            ) {
                $errors['price'] =
                    'Enter a valid service price.';
            }
        }

        if (!$duration || $duration > 1440) {
            $errors['duration_minutes'] =
                'Enter a valid service duration.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the service information.',
                $errors
            );
        }

        if ($priceType === 'free') {
            $price = '0.00';
        }

        if ($priceType === 'custom_quote') {
            $price = null;
        }

        return [
            'success' => true,

            'data' => [
                'name' => $name,
                'slug' => $slug,
                'category' => $category,
                'description' => $description,

                'short_description' =>
                    $shortDescription,

                'price_type' => $priceType,
                'price' => $price,

                'duration_minutes' =>
                    $duration
            ]
        ];
    }

    // ==========================================
    // SERVICE MANAGEMENT
    // ==========================================

    private function manageServices(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'services'
        )) {
            return $this->failure('Access denied.');
        }

        $services = new ServiceClass();

        $serviceId = $this->positiveInteger(
            $data['service_id'] ?? null
        );

        $existing = $serviceId
            ? $services->findById($serviceId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Service not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareServiceData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $serviceData =
                    $validated['data'];

                if ($services->slugExists(
                    $serviceData['slug'],
                    $operation === 'create'
                        ? null
                        : $serviceId
                )) {
                    return $this->failure(
                        'Service slug already exists.'
                    );
                }

                // Duration changes can invalidate
                // existing appointment schedules.

                if (
                    $operation === 'update' &&
                    (int) $existing['duration_minutes'] !==
                    $serviceData['duration_minutes']
                ) {
                    return $this->failure(
                        'Service duration changes require '
                        . 'appointment schedule reconciliation.'
                    );
                }

                if ($operation === 'create') {

                    $serviceData['is_active'] = 0;
                    $serviceData['is_featured'] = 0;

                    $serviceId = $services->create(
                        $serviceData
                    );

                    $result = $serviceId;

                } else {

                    $result = $services->update(
                        $serviceId,
                        $serviceData
                    );
                }

                $auditData = $serviceData;

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid service status.'
                    );
                }

                $result = $services->setActive(
                    $serviceId,
                    $active
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                $result = $services->setFeatured(
                    $serviceId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'update_image':

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'services'
                );

                if (!$path) {
                    return $this->failure(
                        'Select a valid service image.'
                    );
                }

                try {

                    $result = $services->updateMedia(
                        $serviceId,
                        $path, $existing['video'] ?? null
                    );

                    if (!$result) {

                        $this->removePublicFile($path);

                        return $this->failure(
                            'Unable to update service image.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile($path);

                    throw $e;
                }

                $auditData = [
                    'image_updated' => true
                ];

                break;

            case 'delete':

                // Preserve existing appointment
                // references by archiving services.

                $result = $services->setActive(
                    $serviceId,
                    0
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid service operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Service operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'services',
            $serviceId,
            'Service information modified.',
            null,
            $auditData
        );

        return $this->success(
            'Service operation completed.',
            ['service_id' => $serviceId]
        );
    }

    // ==========================================
    // SERVICE AVAILABILITY MANAGEMENT
    // ==========================================

    private function manageAvailability(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'availability'
        )) {
            return $this->failure('Access denied.');
        }

        $services = new ServiceClass();

        switch ($operation) {

            case 'create':

                $serviceId = $this->positiveInteger(
                    $data['service_id'] ?? null
                );

                $service = $serviceId
                    ? $services->findById($serviceId)
                    : null;

                if (
                    !$service ||
                    (int) $service['is_active'] !== 1
                ) {
                    return $this->failure(
                        'Select an active service.'
                    );
                }

                $date =
                    $data['available_date'] ?? '';

                $startTime =
                    $data['start_time'] ?? '';

                $endTime =
                    $data['end_time'] ?? '';

                $capacity = $this->positiveInteger(
                    $data['capacity'] ?? null
                );

                if (
                    !$this->validDate($date) ||
                    !$this->validTime($startTime) ||
                    !$this->validTime($endTime) ||
                    $endTime <= $startTime ||
                    !$capacity ||
                    $capacity > 100
                ) {
                    return $this->failure(
                        'Invalid appointment availability.'
                    );
                }

                $start = new DateTime(
                    $date . ' ' . $startTime
                );

                $end = new DateTime(
                    $date . ' ' . $endTime
                );

                if ($start <= new DateTime()) {
                    return $this->failure(
                        'Availability must begin in the future.'
                    );
                }

                $minutes = (
                    $end->getTimestamp() -
                    $start->getTimestamp()
                ) / 60;

                if (
                    $minutes <
                    (int) $service['duration_minutes']
                ) {
                    return $this->failure(
                        'The slot is shorter than '
                        . 'the service duration.'
                    );
                }

                $availabilityData = [
                    'available_date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'capacity' => $capacity
                ];

                // Serialise availability creation
                // for the selected service.

                $db = Database::connect();

                $db->begin_transaction();

                try {

                    $lockedService =
                        $services->lockService(
                            $serviceId
                        );

                    if (
                        !$lockedService ||
                        (int) $lockedService['is_active'] !== 1
                    ) {
                        $db->rollback();

                        return $this->failure(
                            'Service is no longer available.'
                        );
                    }

                    if (
                        $minutes <
                        (int) $lockedService['duration_minutes']
                    ) {
                        $db->rollback();

                        return $this->failure(
                            'The service duration has changed.'
                        );
                    }

                    $existingSlots =
                        $services->getAllAvailability(
                            $serviceId
                        );

                    foreach ($existingSlots as $slot) {

                        if (
                            ($slot['available_date'] ?? '') !==
                            $date
                        ) {
                            continue;
                        }

                        $existingStart = substr(
                            $slot['start_time'],
                            0,
                            5
                        );

                        $existingEnd = substr(
                            $slot['end_time'],
                            0,
                            5
                        );

                        if (
                            $startTime < $existingEnd &&
                            $endTime > $existingStart
                        ) {
                            $db->rollback();

                            return $this->failure(
                                'This slot overlaps '
                                . 'existing availability.'
                            );
                        }
                    }

                    $availabilityId =
                        $services->createAvailability(
                            $serviceId,
                            $availabilityData
                        );

                    if (!$availabilityId) {
                        throw new RuntimeException(
                            'Availability creation failed.'
                        );
                    }

                    $this->audit(
                        $staffId,
                        'create',
                        'availability',
                        $availabilityId,
                        'Appointment availability created.',
                        null,
                        $availabilityData
                    );

                    $db->commit();

                } catch (Throwable $e) {

                    $db->rollback();

                    throw $e;
                }

                return $this->success(
                    'Appointment availability created.',
                    [
                        'availability_id' =>
                            $availabilityId
                    ]
                );

            case 'close':

                $availabilityId =
                    $this->positiveInteger(
                        $data['availability_id'] ?? null
                    );

                $reason = $this->cleanText(
                    $data['reason'] ?? ''
                );

                if (
                    !$availabilityId ||
                    !$this->validText($reason, 5, 500)
                ) {
                    return $this->failure(
                        'Select an availability slot '
                        . 'and provide a reason.'
                    );
                }

                $db = Database::connect();

                $db->begin_transaction();

                try {

                    $slot = $services->lockAvailability(
                        $availabilityId
                    );

                    if (!$slot) {
                        $db->rollback();

                        return $this->failure(
                            'Availability slot not found.'
                        );
                    }

                    if (
                        $services->countBookedPlaces(
                            $availabilityId
                        ) > 0
                    ) {
                        $db->rollback();

                        return $this->failure(
                            'Resolve existing appointments '
                            . 'before closing this slot.'
                        );
                    }

                    $result =
                        $services->closeAvailability(
                            $availabilityId
                        );

                    if (!$result) {
                        throw new RuntimeException(
                            'Availability closure failed.'
                        );
                    }

                    $this->audit(
                        $staffId,
                        'close',
                        'availability',
                        $availabilityId,
                        'Appointment availability closed.',
                        null,
                        ['reason' => $reason]
                    );

                    $db->commit();

                } catch (Throwable $e) {

                    $db->rollback();

                    throw $e;
                }

                return $this->success(
                    'Availability slot closed.'
                );

            default:

                return $this->failure(
                    'Invalid availability operation.'
                );
        }
    }

    // ==========================================
    // APPOINTMENT MANAGEMENT
    // ==========================================

    private function manageAppointments(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'appointments'
        )) {
            return $this->failure('Access denied.');
        }

        $appointments = new AppointmentClass();
        $services = new ServiceClass();

        $appointmentId = $this->positiveInteger(
            $data['appointment_id'] ?? null
        );

        $appointment = $appointmentId
            ? $appointments->findById($appointmentId)
            : null;

        if (!$appointment) {
            return $this->failure(
                'Appointment not found.'
            );
        }

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        if (mb_strlen($notes) > 2000) {
            return $this->failure(
                'Appointment notes are too long.'
            );
        }

        switch ($operation) {

            case 'confirm':

                $availabilityId =
                    $this->positiveInteger(
                        $data['availability_id'] ?? null
                    );

                $availability = $availabilityId
                    ? $services->findAvailability(
                        $availabilityId
                    )
                    : null;

                if (
                    !$availability ||
                    (int) $availability['service_id'] !==
                    (int) $appointment['service_id']
                ) {
                    return $this->failure(
                        'Select valid availability '
                        . 'for this service.'
                    );
                }

                $slotStart = new DateTime(
                    $availability['available_date']
                    . ' '
                    . $availability['start_time']
                );

                if ($slotStart <= new DateTime()) {
                    return $this->failure(
                        'The selected slot has already started.'
                    );
                }

                $assignedStaffId =
                    $this->positiveInteger(
                        $data['assigned_staff_id']
                            ?? $staffId
                    );

                if (
                    !$assignedStaffId ||
                    !$this->getActiveStaff(
                        $assignedStaffId
                    )
                ) {
                    return $this->failure(
                        'Select an active staff member.'
                    );
                }

                // AppointmentClass must atomically
                // enforce slot capacity and status.

                $result = $appointments->confirm(
                    $appointmentId,
                    $availabilityId,
                    [
                        'assigned_staff_id' =>
                            $assignedStaffId,

                        'staff_notes' => $notes
                    ]
                );

                break;

            case 'reject_reschedule':

                if (!$this->validText($notes, 5, 2000)) {
                    return $this->failure(
                        'Provide a rescheduling decision reason.'
                    );
                }

                $result =
                    $appointments->rejectReschedule(
                        $appointmentId,
                        $staffId,
                        $notes
                    );

                break;

            case 'decline':

                if (!$this->validText($notes, 5, 2000)) {
                    return $this->failure(
                        'Provide a reason for declining.'
                    );
                }

                $result = $appointments->decline(
                    $appointmentId,
                    $staffId,
                    $notes
                );

                break;

            case 'cancel':

                if (!$this->validText($notes, 5, 2000)) {
                    return $this->failure(
                        'Provide a cancellation reason.'
                    );
                }

                $result =
                    $appointments->cancelByStaff(
                        $appointmentId,
                        $staffId,
                        $notes
                    );

                break;

            case 'complete':
            case 'mark_no_show':

                if ($appointment['status'] !== 'confirmed') {
                    return $this->failure(
                        'Only confirmed appointments '
                        . 'can receive this status.'
                    );
                }

                $availabilityId =
                    $this->positiveInteger(
                        $appointment['availability_id']
                            ?? null
                    );

                $slot = $availabilityId
                    ? $services->findAvailability(
                        $availabilityId
                    )
                    : null;

                if (!$slot) {
                    return $this->failure(
                        'Confirmed appointment schedule '
                        . 'could not be established.'
                    );
                }

                $scheduledEnd = new DateTime(
                    $slot['available_date']
                    . ' '
                    . $slot['end_time']
                );

                if ($scheduledEnd > new DateTime()) {
                    return $this->failure(
                        'The appointment slot has not ended.'
                    );
                }

                if ($operation === 'complete') {

                    $result = $appointments->complete(
                        $appointmentId,
                        $staffId,
                        $notes
                    );

                } else {

                    $result = $appointments->markNoShow(
                        $appointmentId,
                        $staffId,
                        $notes
                    );
                }

                break;

            default:

                return $this->failure(
                    'Invalid appointment operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update appointment.'
            );
        }

        $updated = $appointments->findById(
            $appointmentId
        );

        $this->audit(
            $staffId,
            $operation,
            'appointments',
            $appointmentId,
            'Appointment updated.',
            [
                'status' =>
                    $appointment['status']
            ],
            [
                'status' =>
                    $updated['status'] ?? null
            ]
        );

        $this->sendNotification(
            function () use ($appointmentId) {

                return $this->notifications
                    ->appointmentUpdated(
                        $appointmentId
                    );
            }
        );

        return $this->success(
            'Appointment updated successfully.',
            [
                'appointment_id' => $appointmentId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // ==========================================
    // VALIDATE TRAINING PROGRAMME INFORMATION
    // ==========================================

    private function prepareTrainingData($data)
    {
        $title = $this->cleanText(
            $data['title'] ?? ''
        );

        $slug = $this->generateSlug(
            $data['slug'] ?? $title
        );

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $shortDescription = $this->cleanText(
            $data['short_description'] ?? ''
        );

        $mode = $data['mode'] ?? '';

        $difficulty =
            $data['difficulty_level'] ?? '';

        $price = $data['price'] ?? '';

        $duration = $this->cleanText(
            $data['duration'] ?? ''
        );

        $capacityInput =
            $data['capacity'] ?? '';

        $capacity = $capacityInput === ''
            ? null
            : $this->positiveInteger($capacityInput);

        $errors = [];

        if (!$this->validText($title, 2, 200)) {
            $errors['title'] =
                'Enter a valid programme title.';
        }

        if (!$this->validText($slug, 1, 200)) {
            $errors['slug'] =
                'Enter a valid programme slug.';
        }

        if (!$this->validText(
            $description,
            10,
            10000
        )) {
            $errors['description'] =
                'Enter a valid programme description.';
        }

        if (mb_strlen($shortDescription) > 500) {
            $errors['short_description'] =
                'Short description is too long.';
        }

        if (!in_array(
            $mode,
            ['online', 'in_person', 'hybrid'],
            true
        )) {
            $errors['mode'] =
                'Select a valid training mode.';
        }

        if (!in_array(
            $difficulty,
            [
                'beginner',
                'intermediate',
                'advanced',
                'all_levels'
            ],
            true
        )) {
            $errors['difficulty_level'] =
                'Select a valid difficulty level.';
        }

        if (!$this->validMoney($price)) {
            $errors['price'] =
                'Enter a valid programme price.';
        }

        if (!$this->validText($duration, 1, 100)) {
            $errors['duration'] =
                'Enter a valid programme duration.';
        }

        if (
            $capacityInput !== '' &&
            (!$capacity || $capacity > 10000)
        ) {
            $errors['capacity'] =
                'Enter a valid programme capacity.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the training information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'title' => $title,
                'slug' => $slug,
                'description' => $description,

                'short_description' =>
                    $shortDescription,

                'mode' => $mode,

                'difficulty_level' =>
                    $difficulty,

                'price' => $price,
                'duration' => $duration,
                'capacity' => $capacity
            ]
        ];
    }

    // ==========================================
    // TRAINING PROGRAMME MANAGEMENT
    // ==========================================

    private function manageTraining(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'training'
        )) {
            return $this->failure('Access denied.');
        }

        $training = new TrainingClass();

        $programId = $this->positiveInteger(
            $data['program_id'] ?? null
        );

        $existing = $programId
            ? $training->findById($programId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Training programme not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareTrainingData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $programData =
                    $validated['data'];

                if ($training->slugExists(
                    $programData['slug'],
                    $operation === 'create'
                        ? null
                        : $programId
                )) {
                    return $this->failure(
                        'Programme slug already exists.'
                    );
                }

                if ($operation === 'create') {

                    $programData['is_active'] = 0;

                    $programId = $training->create(
                        $programData
                    );

                    $result = $programId;

                } else {

                    $db = Database::connect();

                    $db->begin_transaction();

                    try {

                        $locked =
                            $training->lockProgram(
                                $programId
                            );

                        if (!$locked) {
                            $db->rollback();

                            return $this->failure(
                                'Training programme not found.'
                            );
                        }

                        $enrolled =
                            $training->countEnrolled(
                                $programId
                            );

                        if (
                            $programData['capacity'] !== null &&
                            $programData['capacity'] < $enrolled
                        ) {
                            $db->rollback();

                            return $this->failure(
                                'Capacity cannot be lower '
                                . 'than existing enrolments.'
                            );
                        }

                        $result = $training->update(
                            $programId,
                            $programData
                        );

                        if ($result === false) {
                            throw new RuntimeException(
                                'Programme update failed.'
                            );
                        }

                        $this->audit(
                            $staffId,
                            'update',
                            'training',
                            $programId,
                            'Training programme updated.',
                            null,
                            $programData
                        );

                        $db->commit();

                    } catch (Throwable $e) {

                        $db->rollback();

                        throw $e;
                    }

                    return $this->success(
                        'Training programme updated.',
                        ['program_id' => $programId]
                    );
                }

                $auditData = $programData;

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid programme status.'
                    );
                }

                $result = $training->setActive(
                    $programId,
                    $active
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'update_image':

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'training'
                );

                if (!$path) {
                    return $this->failure(
                        'Select a valid programme image.'
                    );
                }

                try {

                    $result = $training->updateImage(
                        $programId,
                        $path
                    );

                    if (!$result) {

                        $this->removePublicFile($path);

                        return $this->failure(
                            'Unable to update programme image.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile($path);

                    throw $e;
                }

                $auditData = [
                    'image_updated' => true
                ];

                break;

            case 'delete':

                // Archive instead of removing
                // programmes with enrolment history.

                $result = $training->setActive(
                    $programId,
                    0
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid training operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Training programme operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'training',
            $programId,
            'Training programme modified.',
            null,
            $auditData
        );

        return $this->success(
            'Training programme operation completed.',
            ['program_id' => $programId]
        );
    }

    // ==========================================
    // TRAINING ENROLMENT MANAGEMENT
    // ==========================================

    private function manageEnrolments(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'enrolments'
        )) {
            return $this->failure('Access denied.');
        }

        $training = new TrainingClass();

        $enrollmentId = $this->positiveInteger(
            $data['enrollment_id'] ?? null
        );

        $enrollment = $enrollmentId
            ? $training->findEnrollment(
                $enrollmentId
            )
            : null;

        if (!$enrollment) {
            return $this->failure(
                'Training enrolment not found.'
            );
        }

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        if (mb_strlen($notes) > 2000) {
            return $this->failure(
                'Enrolment notes are too long.'
            );
        }

        switch ($operation) {

            case 'confirm':

                $date =
                    $data['scheduled_date'] ?? '';

                $time =
                    $data['scheduled_time'] ?? '';

                $meetingLink = $this->cleanText(
                    $data['meeting_link'] ?? ''
                );

                $location = $this->cleanText(
                    $data['location'] ?? ''
                );

                if (
                    !$this->validDate($date) ||
                    !$this->validTime($time)
                ) {
                    return $this->failure(
                        'Enter a valid training schedule.'
                    );
                }

                $scheduled = new DateTime(
                    $date . ' ' . $time
                );

                if ($scheduled <= new DateTime()) {
                    return $this->failure(
                        'Training must be scheduled '
                        . 'for a future date and time.'
                    );
                }

                $program = $training->findById(
                    $enrollment['training_id']
                );

                if (
                    !$program ||
                    (int) $program['is_active'] !== 1
                ) {
                    return $this->failure(
                        'Training programme is unavailable.'
                    );
                }

                if (
                    $meetingLink !== '' &&
                    (
                        mb_strlen($meetingLink) > 1000 ||
                        !filter_var(
                            $meetingLink,
                            FILTER_VALIDATE_URL
                        ) ||
                        strtolower(
                            parse_url(
                                $meetingLink,
                                PHP_URL_SCHEME
                            ) ?? ''
                        ) !== 'https'
                    )
                ) {
                    return $this->failure(
                        'Enter a valid HTTPS meeting link.'
                    );
                }

                if (
                    in_array(
                        $program['mode'],
                        ['online', 'hybrid'],
                        true
                    ) &&
                    $meetingLink === ''
                ) {
                    return $this->failure(
                        'A meeting link is required.'
                    );
                }

                if (
                    in_array(
                        $program['mode'],
                        ['in_person', 'hybrid'],
                        true
                    ) &&
                    !$this->validText($location, 2, 255)
                ) {
                    return $this->failure(
                        'A training location is required.'
                    );
                }

                if (mb_strlen($location) > 255) {
                    return $this->failure(
                        'Training location is too long.'
                    );
                }

                // TrainingClass must enforce
                // programme capacity atomically.

                $result = $training->confirmEnrollment(
                    $enrollmentId,
                    [
                        'scheduled_date' => $date,
                        'scheduled_time' => $time,

                        'meeting_link' =>
                            $meetingLink ?: null,

                        'location' =>
                            $location ?: null,

                        'admin_notes' => $notes
                    ]
                );

                break;

            case 'decline':

                if (!$this->validText($notes, 5, 2000)) {
                    return $this->failure(
                        'Provide a reason for declining.'
                    );
                }

                $result = $training->declineEnrollment(
                    $enrollmentId,
                    $staffId,
                    $notes
                );

                break;

            case 'cancel':

                if (!$this->validText($notes, 5, 2000)) {
                    return $this->failure(
                        'Provide a cancellation reason.'
                    );
                }

                $result = $training->cancelByStaff(
                    $enrollmentId,
                    $staffId,
                    $notes
                );

                break;

            case 'start':

                if ($enrollment['status'] !== 'confirmed') {
                    return $this->failure(
                        'Only confirmed enrolments '
                        . 'can be started.'
                    );
                }

                $date =
                    $enrollment['scheduled_date'] ?? '';

                $time = substr(
                    $enrollment['scheduled_time'] ?? '',
                    0,
                    5
                );

                if (
                    !$this->validDate($date) ||
                    !$this->validTime($time)
                ) {
                    return $this->failure(
                        'Training schedule is incomplete.'
                    );
                }

                $scheduled = new DateTime(
                    $date . ' ' . $time
                );

                if ($scheduled > new DateTime()) {
                    return $this->failure(
                        'Training has not reached '
                        . 'its scheduled start time.'
                    );
                }

                $result = $training->startEnrollment(
                    $enrollmentId
                );

                break;

            case 'complete':

                if (
                    $enrollment['status'] !==
                    'in_progress'
                ) {
                    return $this->failure(
                        'Only ongoing training '
                        . 'can be completed.'
                    );
                }

                $result = $training->completeEnrollment(
                    $enrollmentId
                );

                break;

            default:

                return $this->failure(
                    'Invalid enrolment operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update training enrolment.'
            );
        }

        $updated = $training->findEnrollment(
            $enrollmentId
        );

        // Meeting links and private notes are
        // deliberately excluded from audit logs.

        $this->audit(
            $staffId,
            $operation,
            'enrolments',
            $enrollmentId,
            'Training enrolment updated.',
            [
                'status' =>
                    $enrollment['status']
            ],
            [
                'status' =>
                    $updated['status'] ?? null
            ]
        );

        $this->sendNotification(
            function () use ($enrollmentId) {

                return $this->notifications
                    ->trainingUpdated(
                        $enrollmentId
                    );
            }
        );

        return $this->success(
            'Training enrolment updated.',
            [
                'enrollment_id' => $enrollmentId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // ==========================================
    // PET CARE TIP VALIDATION
    // ==========================================

    private function prepareTipData($data)
    {
        $title = $this->cleanText(
            $data['title'] ?? ''
        );

        $category = $this->cleanText(
            $data['category'] ?? ''
        );

        $content = $this->cleanText(
            $data['content'] ?? ''
        );

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $species = $this->cleanText(
            $data['species'] ?? ''
        );

        $type = $data['content_type'] ?? 'article';

        if (!$this->validText($title, 2, 200)) {
            return $this->failure(
                'Enter a valid tip title.'
            );
        }

        if (!$this->validText($category, 2, 100)) {
            return $this->failure(
                'Enter a valid tip category.'
            );
        }

        if (!in_array(
            $type,
            ['article', 'video'],
            true
        )) {
            return $this->failure(
                'Invalid content type.'
            );
        }

        if (
            mb_strlen($description) > 2000 ||
            mb_strlen($species) > 100 ||
            mb_strlen($content) > 20000
        ) {
            return $this->failure(
                'Pet care content exceeds permitted length.'
            );
        }

        if (
            $type === 'article' &&
            !$this->validText($content, 10, 20000)
        ) {
            return $this->failure(
                'Enter valid article content.'
            );
        }

        return [
            'success' => true,

            'data' => [
                'title' => $title,
                'category' => $category,
                'description' => $description,
                'content' => $content,
                'species' => $species,
                'content_type' => $type
            ]
        ];
    }

    // ==========================================
    // PET CARE TIP MANAGEMENT
    // ==========================================

    private function managePetCareTips(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'pet_care_tips'
        )) {
            return $this->failure('Access denied.');
        }

        $training = new TrainingClass();

        $tipId = $this->positiveInteger(
            $data['tip_id'] ?? null
        );

        $existing = $tipId
            ? $training->findTip($tipId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Pet care tip not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareTipData($data);

                if (!$validated['success']) {
                    return $validated;
                }

                $tipData = $validated['data'];

                if ($operation === 'create') {

                    $tipData['is_published'] = 0;
                    $tipData['is_featured'] = 0;

                    $tipId = $training->createTip(
                        $tipData
                    );

                    $result = $tipId;

                } else {

                    // Content changes return
                    // the tip to draft status.

                    $tipData['is_published'] = 0;

                    $result = $training->updateTip(
                        $tipId,
                        $tipData
                    );
                }

                $auditData = [
                    'title' => $tipData['title'],

                    'content_type' =>
                        $tipData['content_type']
                ];

                break;

            case 'update_image':
            case 'update_video':

                if ($operation === 'update_image') {

                    $path = $this->uploadImage(
                        $files,
                        'image',
                        'training'
                    );

                    $mediaData = [
                        'image' => $path
                    ];

                } else {

                    if (
                        ($existing['content_type'] ?? '') !==
                        'video'
                    ) {
                        return $this->failure(
                            'This tip is not video content.'
                        );
                    }

                    $path = $this->uploadVideo(
                        $files,
                        'video'
                    );

                    $mediaData = [
                        'video_url' => $path
                    ];
                }

                if (!$path) {
                    return $this->failure(
                        'Select a valid media file.'
                    );
                }

                // Unpublish before replacing media.

                try {

                    $unpublished = $training->publishTip(
                        $tipId,
                        0
                    );

                    if ($unpublished === false) {
                        throw new RuntimeException(
                            'Unable to unpublish tip.'
                        );
                    }

                    $result = $training->updateTipMedia(
                        $tipId,
                        $operation === 'update_image' ? $path : ($existing['thumbnail'] ?? null),
                        $operation === 'update_video' ? $path : ($existing['video_path'] ?? null),
                        $existing['duration_seconds'] ?? null
                    );

                    if (!$result) {
                        $this->removePublicFile($path);

                        return $this->failure(
                            'Unable to save tip media.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile($path);

                    throw $e;
                }

                $auditData = [
                    'media_updated' => true
                ];

                break;

            case 'publish':

                $published = $this->booleanFlag(
                    $data['is_published'] ?? null
                );

                if ($published === null) {
                    return $this->failure(
                        'Invalid publication status.'
                    );
                }

                if ($published === 1) {

                    if (
                        $existing['content_type'] === 'video' &&
                        empty($existing['video_url'])
                    ) {
                        return $this->failure(
                            'Upload a video before publication.'
                        );
                    }

                    if (
                        $existing['content_type'] === 'article' &&
                        !$this->validText(
                            $existing['content'] ?? '',
                            10,
                            20000
                        )
                    ) {
                        return $this->failure(
                            'Article content is incomplete.'
                        );
                    }

                    $reviewed = $this->booleanFlag(
                        $data['content_reviewed'] ?? null
                    );

                    if ($reviewed !== 1) {
                        return $this->failure(
                            'Confirm that the content '
                            . 'has been reviewed.'
                        );
                    }
                }

                $result = $training->publishTip(
                    $tipId,
                    $published
                );

                $auditData = [
                    'is_published' => $published
                ];

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                if (
                    $featured === 1 &&
                    (int) $existing['is_published'] !== 1
                ) {
                    return $this->failure(
                        'Publish the tip before featuring it.'
                    );
                }

                $result = $training->setTipFeatured(
                    $tipId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'delete':

                // Unpublish instead of permanently
                // deleting educational content.

                $result = $training->publishTip(
                    $tipId,
                    0
                );

                $auditData = [
                    'is_published' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid pet care tip operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Pet care tip operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'pet_care_tips',
            $tipId,
            'Pet care content modified.',
            null,
            $auditData
        );

        return $this->success(
            'Pet care tip operation completed.',
            ['tip_id' => $tipId]
        );
    }

    // SECTION G WILL BE ADDED BELOW
        // ==========================================
    // SECTION G: CUSTOMER ENGAGEMENT
    // ==========================================

    // ==========================================
    // REVIEW MANAGEMENT
    // ==========================================

    private function manageReviews(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'reviews'
        )) {
            return $this->failure('Access denied.');
        }

        $reviews = new ReviewClass();

        $reviewId = $this->positiveInteger(
            $data['review_id'] ?? null
        );

        $review = $reviewId
            ? $reviews->findById($reviewId)
            : null;

        if (!$review) {
            return $this->failure(
                'Review not found.'
            );
        }

        $response = $this->cleanText(
            $data['response'] ?? ''
        );

        $reason = $this->cleanText(
            $data['reason'] ?? ''
        );

        $auditData = [];

        switch ($operation) {

            case 'approve':

                if ($review['status'] === 'approved') {
                    return $this->success(
                        'Review is already approved.'
                    );
                }

                $result = $reviews->approve(
                    $reviewId,
                    $staffId
                );

                break;

            case 'reject':

                if (!$this->validText(
                    $reason,
                    5,
                    500
                )) {
                    return $this->failure(
                        'Provide a moderation reason.'
                    );
                }

                $result = $reviews->reject(
                    $reviewId,
                    $staffId,
                    $reason
                );

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                if (
                    $featured === 1 &&
                    $review['status'] !== 'approved'
                ) {
                    return $this->failure(
                        'Approve the review before '
                        . 'featuring it.'
                    );
                }

                $result = $reviews->setFeatured(
                    $reviewId,
                    $featured
                );

                $auditData['is_featured'] =
                    $featured;

                break;

            case 'respond':

                if ($review['status'] !== 'approved') {
                    return $this->failure(
                        'Only approved reviews '
                        . 'can receive public responses.'
                    );
                }

                if (!$this->validText(
                    $response,
                    5,
                    2000
                )) {
                    return $this->failure(
                        'Enter a valid review response.'
                    );
                }

                $result = $reviews->respond(
                    $reviewId,
                    $staffId,
                    $response
                );

                $auditData['response_updated'] =
                    true;

                break;

            default:

                return $this->failure(
                    'Invalid review operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update review.'
            );
        }

        $updated = $reviews->findById(
            $reviewId
        );

        $auditData['status'] =
            $updated['status'] ?? null;

        $this->audit(
            $staffId,
            $operation,
            'reviews',
            $reviewId,
            'Customer review moderated.',
            [
                'status' => $review['status']
            ],
            $auditData
        );

        if ($operation !== 'set_featured') {

            $this->sendNotification(
                function () use ($reviewId) {

                    return $this->notifications
                        ->reviewUpdated($reviewId);
                }
            );
        }

        return $this->success(
            'Review updated successfully.',
            [
                'review_id' => $reviewId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // ==========================================
    // VALIDATE GALLERY INFORMATION
    // ==========================================

    private function prepareGalleryData($data)
    {
        $title = $this->cleanText(
            $data['title'] ?? ''
        );

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $category = $this->cleanText(
            $data['category'] ?? ''
        );

        $mediaType =
            $data['media_type'] ?? 'image';

        $altText = $this->cleanText(
            $data['alt_text'] ?? ''
        );

        $sortOrder = $this->nonNegativeInteger(
            $data['sort_order'] ?? 0
        );

        $errors = [];

        if (!$this->validText($title, 2, 200)) {
            $errors['title'] =
                'Enter a valid gallery title.';
        }

        if (!$this->validText($category, 2, 100)) {
            $errors['category'] =
                'Enter a valid gallery category.';
        }

        if (mb_strlen($description) > 2000) {
            $errors['description'] =
                'Description is too long.';
        }

        if (!in_array(
            $mediaType,
            ['image', 'video'],
            true
        )) {
            $errors['media_type'] =
                'Invalid media type.';
        }

        if (mb_strlen($altText) > 255) {
            $errors['alt_text'] =
                'Alternative text is too long.';
        }

        if (
            $sortOrder === null ||
            $sortOrder > 100000
        ) {
            $errors['sort_order'] =
                'Invalid display order.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the gallery information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'media_type' => $mediaType,

                'alt_text' =>
                    $altText !== ''
                        ? $altText
                        : $title,

                'sort_order' => $sortOrder
            ]
        ];
    }

    // ==========================================
    // GALLERY MANAGEMENT
    // ==========================================

    private function manageGallery(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'gallery'
        )) {
            return $this->failure('Access denied.');
        }

        $gallery = new GalleryClass();

        $galleryId = $this->positiveInteger(
            $data['gallery_id'] ?? null
        );

        $existing = $galleryId
            ? $gallery->findById($galleryId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Gallery item not found.'
            );
        }

        switch ($operation) {

            case 'create':

                $validated =
                    $this->prepareGalleryData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $galleryData =
                    $validated['data'];

                if (
                    $galleryData['media_type'] ===
                    'image'
                ) {
                    $path = $this->uploadImage(
                        $files,
                        'media',
                        'gallery'
                    );

                } else {

                    $path = $this->uploadVideo(
                        $files,
                        'media'
                    );
                }

                if (!$path) {
                    return $this->failure(
                        'Select a valid gallery media file.'
                    );
                }

                $thumbnail = null;

                try {

                    if (
                        $galleryData['media_type'] ===
                        'video'
                    ) {
                        $thumbnail =
                            $this->uploadImage(
                                $files,
                                'thumbnail',
                                'gallery'
                            );
                    }

                    $galleryData['media_path'] = $path;
                    $galleryData['uploaded_by'] = $staffId;

                    $galleryData['thumbnail'] =
                        $thumbnail;

                    $galleryData['is_published'] = 0;
                    $galleryData['is_featured'] = 0;

                    $galleryId = $gallery->create(
                        $galleryData
                    );

                    if (!$galleryId) {
                        throw new RuntimeException(
                            'Gallery creation failed.'
                        );
                    }

                    $result = $galleryId;

                } catch (Throwable $e) {

                    $this->removePublicFile($path);

                    $this->removePublicFile(
                        $thumbnail
                    );

                    throw $e;
                }

                $auditData = [
                    'title' =>
                        $galleryData['title'],

                    'media_type' =>
                        $galleryData['media_type']
                ];

                break;

            case 'update':

                $validated =
                    $this->prepareGalleryData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $galleryData =
                    $validated['data'];

                if (
                    $galleryData['media_type'] !==
                    $existing['media_type']
                ) {
                    return $this->failure(
                        'Create a new gallery item '
                        . 'to change its media type.'
                    );
                }

                $result = $gallery->update(
                    $galleryId,
                    $galleryData
                );

                $auditData = [
                    'title' =>
                        $galleryData['title'],

                    'category' =>
                        $galleryData['category']
                ];

                break;

            case 'update_media':

                if ($existing['media_type'] === 'image') {

                    $path = $this->uploadImage(
                        $files,
                        'media',
                        'gallery'
                    );

                } else {

                    $path = $this->uploadVideo(
                        $files,
                        'media'
                    );
                }

                if (!$path) {
                    return $this->failure(
                        'Select a valid replacement file.'
                    );
                }

                try {

                    $unpublished =
                        $gallery->setPublished(
                            $galleryId,
                            0
                        );

                    if ($unpublished === false) {
                        throw new RuntimeException(
                            'Unable to unpublish gallery item.'
                        );
                    }

                    $result = $gallery->updateMedia(
                        $galleryId,
                        [
                            'media_path' => $path
                        ]
                    );

                    if (!$result) {

                        $this->removePublicFile($path);

                        return $this->failure(
                            'Unable to replace gallery media.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile($path);

                    throw $e;
                }

                $auditData = [
                    'media_updated' => true
                ];

                break;

            case 'update_thumbnail':

                if ($existing['media_type'] !== 'video') {
                    return $this->failure(
                        'Only video items require thumbnails.'
                    );
                }

                $thumbnail = $this->uploadImage(
                    $files,
                    'thumbnail',
                    'gallery'
                );

                if (!$thumbnail) {
                    return $this->failure(
                        'Select a valid thumbnail image.'
                    );
                }

                try {

                    $result = $gallery->updateMedia(
                        $galleryId,
                        [
                            'thumbnail' => $thumbnail
                        ]
                    );

                    if (!$result) {

                        $this->removePublicFile(
                            $thumbnail
                        );

                        return $this->failure(
                            'Unable to update thumbnail.'
                        );
                    }

                } catch (Throwable $e) {

                    $this->removePublicFile(
                        $thumbnail
                    );

                    throw $e;
                }

                $auditData = [
                    'thumbnail_updated' => true
                ];

                break;

            case 'publish':

                $published = $this->booleanFlag(
                    $data['is_published'] ?? null
                );

                if ($published === null) {
                    return $this->failure(
                        'Invalid publication status.'
                    );
                }

                if ($published === 1) {

                    if (empty($existing['media_url'])) {
                        return $this->failure(
                            'Upload media before publication.'
                        );
                    }

                    $consentConfirmed =
                        $this->booleanFlag(
                            $data['consent_confirmed']
                                ?? null
                        );

                    if ($consentConfirmed !== 1) {
                        return $this->failure(
                            'Confirm that publication '
                            . 'rights and relevant consent '
                            . 'have been obtained.'
                        );
                    }
                }

                $result = $gallery->setPublished(
                    $galleryId,
                    $published
                );

                $auditData = [
                    'is_published' => $published
                ];

                if ($published === 1) {
                    $auditData['consent_confirmed'] =
                        true;
                }

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                if (
                    $featured === 1 &&
                    (int) $existing['is_published'] !== 1
                ) {
                    return $this->failure(
                        'Publish the gallery item '
                        . 'before featuring it.'
                    );
                }

                $result = $gallery->setFeatured(
                    $galleryId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'update_sort_order':

                $sortOrder =
                    $this->nonNegativeInteger(
                        $data['sort_order'] ?? null
                    );

                if (
                    $sortOrder === null ||
                    $sortOrder > 100000
                ) {
                    return $this->failure(
                        'Invalid gallery display order.'
                    );
                }

                $result = $gallery->updateSortOrder(
                    $galleryId,
                    $sortOrder
                );

                $auditData = [
                    'sort_order' => $sortOrder
                ];

                break;

            case 'delete':

                // Archive gallery content instead
                // of immediately deleting media files.

                $result = $gallery->setPublished(
                    $galleryId,
                    0
                );

                $auditData = [
                    'is_published' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid gallery operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Gallery operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'gallery',
            $galleryId,
            'Gallery item modified.',
            null,
            $auditData
        );

        return $this->success(
            'Gallery operation completed.',
            ['gallery_id' => $galleryId]
        );
    }

    // ==========================================
    // FAQ VALIDATION
    // ==========================================

    private function prepareFaqData($data)
    {
        $question = $this->cleanText(
            $data['question'] ?? ''
        );

        $answer = $this->cleanText(
            $data['answer'] ?? ''
        );

        $category = $this->cleanText(
            $data['category'] ?? 'General'
        );

        $sortOrder = $this->nonNegativeInteger(
            $data['sort_order'] ?? 0
        );

        $errors = [];

        if (!$this->validText(
            $question,
            5,
            255
        )) {
            $errors['question'] =
                'Enter a valid question.';
        }

        if (!$this->validText(
            $answer,
            5,
            5000
        )) {
            $errors['answer'] =
                'Enter a valid answer.';
        }

        if (!$this->validText(
            $category,
            2,
            100
        )) {
            $errors['category'] =
                'Enter a valid FAQ category.';
        }

        if (
            $sortOrder === null ||
            $sortOrder > 100000
        ) {
            $errors['sort_order'] =
                'Invalid FAQ display order.';
        }

        if (!empty($errors)) {
            return $this->failure(
                'Please correct the FAQ information.',
                $errors
            );
        }

        return [
            'success' => true,

            'data' => [
                'question' => $question,
                'answer' => $answer,
                'category' => $category,
                'sort_order' => $sortOrder
            ]
        ];
    }

    // ==========================================
    // FAQ MANAGEMENT
    // ==========================================

    private function manageFaqs(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'faqs'
        )) {
            return $this->failure('Access denied.');
        }

        $faqs = new FaqClass();

        $faqId = $this->positiveInteger(
            $data['faq_id'] ?? null
        );

        $existing = $faqId
            ? $faqs->findById($faqId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'FAQ not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareFaqData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $faqData = $validated['data'];

                if ($operation === 'create') {

                    $faqData['is_active'] = 0;
                    $faqData['is_featured'] = 0;

                    $faqId = $faqs->create(
                        $faqData
                    );

                    $result = $faqId;

                } else {

                    $result = $faqs->update(
                        $faqId,
                        $faqData
                    );
                }

                $auditData = [
                    'question' =>
                        $faqData['question'],

                    'category' =>
                        $faqData['category']
                ];

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid FAQ status.'
                    );
                }

                $result = $faqs->setActive(
                    $faqId,
                    $active
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'set_featured':

                $featured = $this->booleanFlag(
                    $data['is_featured'] ?? null
                );

                if ($featured === null) {
                    return $this->failure(
                        'Invalid featured status.'
                    );
                }

                if (
                    $featured === 1 &&
                    (int) $existing['is_active'] !== 1
                ) {
                    return $this->failure(
                        'Activate the FAQ before featuring it.'
                    );
                }

                $result = $faqs->setFeatured(
                    $faqId,
                    $featured
                );

                $auditData = [
                    'is_featured' => $featured
                ];

                break;

            case 'update_sort_order':

                $sortOrder =
                    $this->nonNegativeInteger(
                        $data['sort_order'] ?? null
                    );

                if (
                    $sortOrder === null ||
                    $sortOrder > 100000
                ) {
                    return $this->failure(
                        'Invalid FAQ display order.'
                    );
                }

                $result = $faqs->updateSortOrder(
                    $faqId,
                    $sortOrder
                );

                $auditData = [
                    'sort_order' => $sortOrder
                ];

                break;

            case 'delete':

                // Preserve previously published
                // support information by archiving.

                $result = $faqs->setActive(
                    $faqId,
                    0
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid FAQ operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'FAQ operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'faqs',
            $faqId,
            'FAQ modified.',
            null,
            $auditData
        );

        return $this->success(
            'FAQ operation completed.',
            ['faq_id' => $faqId]
        );
    }

    // ==========================================
    // COMMUNITY SUBMISSION MANAGEMENT
    // ==========================================

    private function manageCommunity(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'community'
        )) {
            return $this->failure('Access denied.');
        }

        $community = new CommunityClass();

        $submissionId = $this->positiveInteger(
            $data['submission_id'] ?? null
        );

        $submission = $submissionId
            ? $community->findById($submissionId)
            : null;

        if (!$submission) {
            return $this->failure(
                'Community submission not found.'
            );
        }

        $notes = $this->cleanText(
            $data['notes'] ?? ''
        );

        if (mb_strlen($notes) > 2000) {
            return $this->failure(
                'Administrative notes are too long.'
            );
        }

        switch ($operation) {

            case 'mark_contacted':

                if ($submission['status'] !== 'pending') {
                    return $this->failure(
                        'Only pending submissions '
                        . 'can be marked as contacted.'
                    );
                }

                $confirmed = $this->booleanFlag(
                    $data['contact_confirmed'] ?? null
                );

                if ($confirmed !== 1) {
                    return $this->failure(
                        'Confirm that the applicant '
                        . 'has been contacted.'
                    );
                }

                $result = $community->markContacted(
                    $submissionId,
                    $staffId,
                    $notes
                );

                break;

            case 'accept':

                if (!in_array(
                    $submission['status'],
                    ['pending', 'contacted'],
                    true
                )) {
                    return $this->failure(
                        'This submission cannot be accepted.'
                    );
                }

                $result = $community->accept(
                    $submissionId,
                    $staffId,
                    $notes
                );

                break;

            case 'decline':

                if (!in_array(
                    $submission['status'],
                    ['pending', 'contacted'],
                    true
                )) {
                    return $this->failure(
                        'This submission cannot be declined.'
                    );
                }

                if (!$this->validText(
                    $notes,
                    5,
                    2000
                )) {
                    return $this->failure(
                        'Provide a reason for declining.'
                    );
                }

                $result = $community->decline(
                    $submissionId,
                    $staffId,
                    $notes
                );

                break;

            case 'reopen':

                if (!in_array(
                    $submission['status'],
                    ['accepted', 'declined'],
                    true
                )) {
                    return $this->failure(
                        'This submission cannot be reopened.'
                    );
                }

                if (!$this->validText(
                    $notes,
                    5,
                    2000
                )) {
                    return $this->failure(
                        'Provide a reason for reopening.'
                    );
                }

                $result = $community->reopen(
                    $submissionId,
                    $staffId,
                    $notes
                );

                break;

            case 'update_notes':

                if (!$this->validText(
                    $notes,
                    1,
                    2000
                )) {
                    return $this->failure(
                        'Enter valid administrative notes.'
                    );
                }

                $result = $community->updateNotes(
                    $submissionId,
                    $staffId,
                    $notes
                );

                break;

            case 'withdraw_marketing_consent':

                // Use the stored applicant email,
                // not an arbitrary submitted email.

                $email =
                    $submission['email'] ?? '';

                if (!$this->validEmail($email)) {
                    return $this->failure(
                        'Applicant email is invalid.'
                    );
                }

                $result =
                    $community->withdrawMarketingConsent(
                        $email
                    );

                if ($result === false) {
                    return $this->failure(
                        'Unable to withdraw marketing consent.'
                    );
                }

                $this->audit(
                    $staffId,
                    $operation,
                    'community',
                    $submissionId,
                    'Marketing consent withdrawn.',
                    null,
                    [
                        'marketing_consent' => 0
                    ]
                );

                return $this->success(
                    'Marketing consent withdrawn.'
                );

            default:

                return $this->failure(
                    'Invalid community operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update community submission.'
            );
        }

        $updated = $community->findById(
            $submissionId
        );

        $this->audit(
            $staffId,
            $operation,
            'community',
            $submissionId,
            'Community submission updated.',
            [
                'status' =>
                    $submission['status']
            ],
            [
                'status' =>
                    $updated['status'] ?? null
            ]
        );

        if ($operation !== 'update_notes') {

            $this->sendNotification(
                function () use ($submissionId) {

                    return $this->notifications
                        ->communityUpdated(
                            $submissionId
                        );
                }
            );
        }

        return $this->success(
            'Community submission updated.',
            [
                'submission_id' => $submissionId,

                'status' =>
                    $updated['status'] ?? null
            ]
        );
    }

    // ==========================================
    // CUSTOMER SUPPORT MANAGEMENT
    // ==========================================

    private function manageContacts(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'contacts'
        )) {
            return $this->failure('Access denied.');
        }

        $contacts = new ContactClass();

        $messageId = $this->positiveInteger(
            $data['message_id'] ?? null
        );

        $message = $messageId
            ? $contacts->findById($messageId)
            : null;

        if (!$message) {
            return $this->failure(
                'Customer message not found.'
            );
        }

        $response = $this->cleanText(
            $data['response'] ?? ''
        );

        switch ($operation) {

            case 'mark_read':

                if ($message['status'] === 'read') {
                    return $this->success(
                        'Message is already marked as read.'
                    );
                }

                if ($message['status'] !== 'unread') {
                    return $this->failure(
                        'This message cannot be marked as read.'
                    );
                }

                $result = $contacts->markRead(
                    $messageId
                );

                break;

            case 'mark_unread':

                if ($message['status'] === 'unread') {
                    return $this->success(
                        'Message is already marked as unread.'
                    );
                }

                if ($message['status'] !== 'read') {
                    return $this->failure(
                        'This message cannot be marked as unread.'
                    );
                }

                $result = $contacts->markUnread(
                    $messageId
                );

                break;

            case 'respond':

                if ($message['status'] === 'closed') {
                    return $this->failure(
                        'Reopen this message before responding.'
                    );
                }

                if (!$this->validText(
                    $response,
                    5,
                    3000
                )) {
                    return $this->failure(
                        'Enter a valid customer response.'
                    );
                }

                if (
                    ($message['admin_response'] ?? '') ===
                    $response &&
                    $message['status'] === 'responded'
                ) {
                    return $this->success(
                        'This response has already been recorded.'
                    );
                }

                $result = $contacts->respond(
                    $messageId,
                    $staffId,
                    $response
                );

                break;

            case 'close':

                if ($message['status'] === 'closed') {
                    return $this->success(
                        'Message is already closed.'
                    );
                }

                $reason = $this->cleanText(
                    $data['reason'] ?? ''
                );

                if (!$this->validText(
                    $reason,
                    5,
                    500
                )) {
                    return $this->failure(
                        'Provide a reason for closing '
                        . 'this enquiry.'
                    );
                }

                $result = $contacts->close(
                    $messageId,
                    $staffId
                );

                break;

            case 'reopen':

                if ($message['status'] !== 'closed') {
                    return $this->failure(
                        'Only closed messages can be reopened.'
                    );
                }

                $result = $contacts->reopen(
                    $messageId,
                    $staffId
                );

                break;

            default:

                return $this->failure(
                    'Invalid customer support operation.'
                );
        }

        if (!$result) {
            return $this->failure(
                'Unable to update customer message.'
            );
        }

        $updated = $contacts->findById(
            $messageId
        );

        $auditData = [
            'status' =>
                $updated['status'] ?? null
        ];

        if ($operation === 'respond') {
            $auditData['response_recorded'] =
                true;
        }

        // Avoid recording customer messages
        // and private responses in audit logs.

        $this->audit(
            $staffId,
            $operation,
            'contacts',
            $messageId,
            'Customer support message updated.',
            [
                'status' => $message['status']
            ],
            $auditData
        );

        $notificationResult = null;

        if ($operation === 'respond') {

            $notificationResult =
                $this->sendNotification(
                    function () use ($messageId) {

                        return $this->notifications
                            ->contactResponse(
                                $messageId
                            );
                    }
                );
        }

        return $this->success(
            $operation === 'respond'
                ? 'Customer response recorded.'
                : 'Customer message updated.',
            [
                'message_id' => $messageId,

                'status' =>
                    $updated['status'] ?? null,

                'unread_count' =>
                    $contacts->countUnread(),

                'notification_result' =>
                    $notificationResult
            ]
        );
    }

    // SECTION H WILL BE ADDED BELOW
        // ==========================================
    // SECTION H: PROMOTIONS AND WEBSITE CONTENT
    // ==========================================

    // ==========================================
    // PROMOTION VALIDATION
    // ==========================================

    private function preparePromotionData($data)
{
    $title = $this->cleanText(
        $data['title'] ?? ''
    );

    $description = $this->cleanText(
        $data['description'] ?? ''
    );

    $code = strtoupper(
        $this->cleanText(
            $data['coupon_code'] ?? ''
        )
    );

    $type = $data['promotion_type'] ?? '';

    $discountType = $data['discount_type'] ?? '';
    $discountValue = $data['discount_value'] ?? '';

    $minimumOrder = $data['minimum_order'] ?? '0';

    $maximumDiscount = $data['maximum_discount'] ?? '';

    $startDate = $data['starts_at'] ?? '';
    $endDate = $data['ends_at'] ?? '';

    $usageLimitInput = $data['usage_limit'] ?? '';

    $usageLimit = $usageLimitInput === ''
        ? null
        : $this->positiveInteger($usageLimitInput);

    $perUserLimit = $this->positiveInteger(
        $data['per_user_limit'] ?? 1
    );

    $errors = [];

    if (!$this->validText($title, 2, 150)) {
        $errors['title'] = 'Enter a valid promotion title.';
    }

    if (mb_strlen($description) > 2000) {
        $errors['description'] = 'Description is too long.';
    }

    if (!in_array(
        $type,
        ['coupon', 'sale', 'holiday_deal'],
        true
    )) {
        $errors['promotion_type'] = 'Invalid promotion type.';
    }

    if ($type === 'coupon') {

        if (!preg_match('/^[A-Z0-9_-]{3,50}$/D', $code)) {
            $errors['coupon_code'] = 'Enter a valid coupon code.';
        }

    } elseif ($code !== '') {

        $errors['coupon_code'] =
            'Only coupon promotions may have a coupon code.';
    }

    if (!in_array(
        $discountType,
        ['percentage', 'fixed'],
        true
    )) {
        $errors['discount_type'] = 'Invalid discount type.';
    }

    if (
        !$this->validMoney($discountValue) ||
        $this->moneyToMinorUnits($discountValue) <= 0
    ) {
        $errors['discount_value'] = 'Invalid discount amount.';

    } elseif (
        $discountType === 'percentage' &&
        $this->moneyToMinorUnits($discountValue) >= 10000
    ) {
        $errors['discount_value'] =
            'Percentage discounts must be below 100%.';
    }

    if (!$this->validMoney($minimumOrder)) {
        $errors['minimum_order'] =
            'Invalid minimum order amount.';
    }

    if ($maximumDiscount !== '') {

        if (
            !$this->validMoney($maximumDiscount) ||
            $this->moneyToMinorUnits($maximumDiscount) <= 0
        ) {
            $errors['maximum_discount'] =
                'Invalid maximum discount amount.';
        }
    }

    if (
        !$this->validDate($startDate) ||
        !$this->validDate($endDate) ||
        $endDate < $startDate ||
        $endDate < date('Y-m-d')
    ) {
        $errors['dates'] =
            'Enter a valid promotion date range.';
    }

    if ($usageLimitInput !== '' && !$usageLimit) {
        $errors['usage_limit'] =
            'Invalid promotion usage limit.';
    }

    if (!$perUserLimit) {
        $errors['per_user_limit'] =
            'Invalid customer usage limit.';
    }

    if (
        $usageLimit !== null &&
        $perUserLimit !== null &&
        $perUserLimit > $usageLimit
    ) {
        $errors['per_user_limit'] =
            'Customer usage limit cannot exceed total usage limit.';
    }

    if (!empty($errors)) {

        return $this->failure(
            'Please correct the promotion information.',
            $errors
        );
    }

    return [
        'success' => true,

        'data' => [
            'title' => $title,
            'description' => $description,

            'coupon_code' =>
                $type === 'coupon' ? $code : null,

            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'minimum_order' => $minimumOrder,

            'maximum_discount' =>
                $maximumDiscount === ''
                    ? null
                    : $maximumDiscount,

            'starts_at' => $startDate . ' 00:00:00',
            'ends_at' => $endDate . ' 23:59:59',

            'usage_limit' => $usageLimit,
            'per_user_limit' => $perUserLimit,

            'is_holiday_deal' =>
                $type === 'holiday_deal' ? 1 : 0
        ]
    ];
}

    // ==========================================
    // PROMOTION MANAGEMENT
    // ==========================================

    private function managePromotions(
        $staffId,
        $operation,
        $data, $files
    ) {
        $promotions = new PromotionClass();

        $promotionId = $this->positiveInteger(
            $data['promotion_id'] ?? null
        );

        $existing = $promotionId
            ? $promotions->findById($promotionId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Promotion not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->preparePromotionData(
                        $data
                    );

                if (!$validated['success']) {
                    return $validated;
                }

                $promotionData = $validated['data'];
                $promotionData['banner_image'] =
                $operation === 'update'
                ? ($existing['banner_image'] ?? null)
                : null;
                
                $promotionData['is_active'] = 0;

                if (
                    $promotionData['coupon_code'] !== null &&
                    $promotions->codeExists(
                        $promotionData['coupon_code'],
                        $operation === 'create'
                            ? null
                            : $promotionId
                    )
                ) {
                    return $this->failure(
                        'Promotion code already exists.'
                    );
                }

                if ($operation === 'create') {

                    $promotionId =
                        $promotions->create(
                            $promotionData
                        );

                    $result = $promotionId;

                } else {

                    if ((int) $existing['is_active'] === 1) {
                        return $this->failure(
                            'Deactivate the promotion '
                            . 'before editing it.'
                        );
                    }

                    if (
                        $promotions->countRedemptions(
                            $promotionId
                        ) > 0
                    ) {
                        return $this->failure(
                            'Previously redeemed promotions '
                            . 'cannot be edited. '
                            . 'Create a new promotion instead.'
                        );
                    }

                    $result = $promotions->update(
                        $promotionId,
                        $promotionData
                    );
                }

                $auditData = $promotionData;

                break;

            case 'update_image':
                $path = $this->uploadImage($files, 'image', 'promotions');
                if (!$path) return $this->failure('Select a valid banner image.');
                try {
                    $result = $promotions->updateBanner($promotionId, $path);
                    if ($result === false) $this->removePublicFile($path);
                } catch (Throwable $e) {
                    $this->removePublicFile($path);
                    throw $e;
                }
                $auditData = ['image_updated' => true];
                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid promotion status.'
                    );
                }

                if (
                    $active === 1 &&
                    strtotime(
                        $existing['ends_at'] ?? ''
                    ) <= time()
                ) {
                    return $this->failure(
                        'Expired promotions cannot '
                        . 'be activated.'
                    );
                }

                $result = $promotions->updateStatus(
                    $promotionId,
                    $active
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'add_product':
            case 'remove_product':

                if ((int) $existing['is_active'] === 1) {
                    return $this->failure(
                        'Deactivate the promotion '
                        . 'before changing its products.'
                    );
                }

                if (
                    $promotions->countRedemptions(
                        $promotionId
                    ) > 0
                ) {
                    return $this->failure(
                        'Previously redeemed promotions '
                        . 'cannot have their products changed.'
                    );
                }

                $productId = $this->positiveInteger(
                    $data['product_id'] ?? null
                );

                $products = new ProductClass();

                $product = $productId
                    ? $products->findById($productId)
                    : null;

                if (!$product) {
                    return $this->failure(
                        'Product not found.'
                    );
                }

                if ($operation === 'add_product') {

                    if (
                        $product['product_type'] !==
                        'regular'
                    ) {
                        return $this->failure(
                            'Pharmacy products are excluded '
                            . 'from promotional campaigns.'
                        );
                    }

                    $result = $promotions->addProduct(
                        $promotionId,
                        $productId
                    );

                } else {

                    $result =
                        $promotions->removeProduct(
                            $promotionId,
                            $productId
                        );
                }

                $auditData = [
                    'product_id' => $productId
                ];

                break;

            case 'delete':

                // Preserve coupon redemption history.

                $result = $promotions->updateStatus(
                    $promotionId,
                    0
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid promotion operation.'
                );
        }

        if (
            $result === false ||
            ($operation === 'create' && !$result)
        ) {
            return $this->failure(
                'Promotion operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'promotions',
            $promotionId,
            'Promotion modified.',
            null,
            $auditData
        );

        return $this->success(
            'Promotion operation completed.',
            ['promotion_id' => $promotionId]
        );
    }

    // ==========================================
    // WEBSITE CONTENT MANAGEMENT
    // ==========================================

    private function manageContent(
        $staffId,
        $operation,
        $data
    ) {
        switch ($operation) {

            case 'save':

                $page = $this->cleanText(
                    $data['page_key'] ?? ''
                );

                $section = $this->cleanText(
                    $data['section_key'] ?? ''
                );

                $title = $this->cleanText(
                    $data['title'] ?? ''
                );

                $subtitle = $this->cleanText(
                    $data['subtitle'] ?? ''
                );

                $body = $this->cleanText(
                    $data['content'] ?? ''
                );

                $allowedPages = [
                    'home',
                    'about',
                    'team',
                    'shop',
                    'services',
                    'training',
                    'appointments',
                    'pets',
                    'pharmacy',
                    'gallery',
                    'community',
                    'reviews',
                    'faq',
                    'contact',
                    'holiday_deals',
                    'help_centre'
                ];

                if (!in_array(
                    $page,
                    $allowedPages,
                    true
                )) {
                    return $this->failure(
                        'Invalid website page.'
                    );
                }

                if (!preg_match(
                    '/^[a-z][a-z0-9_]{0,99}$/D',
                    $section
                )) {
                    return $this->failure(
                        'Invalid content section identifier.'
                    );
                }

                if (
                    mb_strlen($title) > 200 ||
                    mb_strlen($subtitle) > 500 ||
                    mb_strlen($body) > 20000
                ) {
                    return $this->failure(
                        'Website content exceeds '
                        . 'the permitted length.'
                    );
                }

                // Website content is treated as plain text.
                // Views must escape it before rendering.

                $contentData = [
                    'page_key' => $page,
                    'section_key' => $section,
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'content' => $body
                ];

                $result = $this->content->saveSection(
                    $contentData,
                    $staffId
                );

                if ($result === false) {
                    return $this->failure(
                        'Unable to save website content.'
                    );
                }

                $this->audit(
                    $staffId,
                    'save',
                    'content',
                    null,
                    'Website content saved.',
                    null,
                    [
                        'page_key' => $page,
                        'section_key' => $section
                    ]
                );

                return $this->success(
                    'Website content saved successfully.'
                );

            case 'update_status':
            case 'delete':

                $sectionId =
                    $this->positiveInteger(
                        $data['section_id'] ?? null
                    );

                if (
                    !$sectionId ||
                    !$this->content->findSection(
                        $sectionId
                    )
                ) {
                    return $this->failure(
                        'Content section not found.'
                    );
                }

                $active = $operation === 'delete'
                    ? 0
                    : $this->booleanFlag(
                        $data['is_active'] ?? null
                    );

                if ($active === null) {
                    return $this->failure(
                        'Invalid content status.'
                    );
                }

                $result =
                    $this->content->setSectionActive(
                        $sectionId,
                        $active
                    );

                if ($result === false) {
                    return $this->failure(
                        'Unable to update content status.'
                    );
                }

                $this->audit(
                    $staffId,
                    $operation,
                    'content',
                    $sectionId,
                    'Website section status changed.',
                    null,
                    ['is_active' => $active]
                );

                return $this->success(
                    'Website section updated.'
                );

            default:

                return $this->failure(
                    'Invalid website content operation.'
                );
        }
    }

    // ==========================================
    // HERO SLIDE VALIDATION
    // ==========================================

    private function prepareHeroData($data)
    {
        $title = $this->cleanText(
            $data['title'] ?? ''
        );

        $subtitle = $this->cleanText(
            $data['subtitle'] ?? ''
        );

        $description = $this->cleanText(
            $data['description'] ?? ''
        );

        $buttonText = $this->cleanText(
            $data['button_text'] ?? ''
        );

        $buttonPage = $this->cleanText(
            $data['button_page'] ?? ''
        );

        $sortOrder = $this->nonNegativeInteger(
            $data['sort_order'] ?? 0
        );

        $allowedRoutes = [
            'home',
            'shop',
            'about',
            'services',
            'training',
            'appointments',
            'pets',
            'pharmacy',
            'community',
            'reviews',
            'contact',
            'holiday_deals',
            'help_centre'
        ];

        if (!$this->validText($title, 2, 200)) {
            return $this->failure(
                'Enter a valid slide title.'
            );
        }

        if (
            mb_strlen($subtitle) > 255 ||
            mb_strlen($description) > 1000 ||
            mb_strlen($buttonText) > 50
        ) {
            return $this->failure(
                'Hero slide text is too long.'
            );
        }

        if (
            $buttonText !== '' &&
            !in_array(
                $buttonPage,
                $allowedRoutes,
                true
            )
        ) {
            return $this->failure(
                'Select a valid button destination.'
            );
        }

        if (
            $sortOrder === null ||
            $sortOrder > 100000
        ) {
            return $this->failure(
                'Invalid slide display order.'
            );
        }

        return [
            'success' => true,

            'data' => [
                'title' => $title,
                'subtitle' => $subtitle,
                'description' => $description,
                'button_text' => $buttonText,

                'button_link' =>
                    $buttonText !== ''
                        ? url($buttonPage)
                        : null,

                'sort_order' => $sortOrder
            ]
        ];
    }

    // ==========================================
    // HERO SLIDE MANAGEMENT
    // ==========================================

    private function manageHeroSlides(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        $slideId = $this->positiveInteger(
            $data['slide_id'] ?? null
        );

        $existing = $slideId
            ? $this->content->findHeroSlide($slideId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Hero slide not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareHeroData($data);

                if (!$validated['success']) {
                    return $validated;
                }

                $slideData = $validated['data'];

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'hero'
                );

                if (
                    $operation === 'create' &&
                    !$path
                ) {
                    return $this->failure(
                        'A hero slide image is required.'
                    );
                }

                if ($path) {
                    $slideData['image'] = $path;
                }

                try {

                    if ($operation === 'create') {

                        $slideData['is_active'] = 0;

                        $slideId =
                            $this->content
                                ->createHeroSlide(
                                    $slideData
                                );

                        $result = $slideId;

                    } else {

                        $result =
                            $this->content
                                ->updateHeroSlide(
                                    $slideId,
                                    $slideData
                                );
                    }

                    if (
                        $result === false ||
                        ($operation === 'create' && !$result)
                    ) {
                        throw new RuntimeException(
                            'Unable to save hero slide.'
                        );
                    }

                } catch (Throwable $e) {

                    if ($path) {
                        $this->removePublicFile($path);
                    }

                    throw $e;
                }

                $auditData = [
                    'title' => $slideData['title'],
                    'image_updated' => (bool) $path
                ];

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid slide status.'
                    );
                }

                if (
                    $active === 1 &&
                    empty($existing['image'])
                ) {
                    return $this->failure(
                        'Upload a slide image '
                        . 'before activation.'
                    );
                }

                $result = $this->content->setHeroActive(
                    $slideId,
                    $active
                );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'update_sort_order':

                $sortOrder =
                    $this->nonNegativeInteger(
                        $data['sort_order'] ?? null
                    );

                if (
                    $sortOrder === null ||
                    $sortOrder > 100000
                ) {
                    return $this->failure(
                        'Invalid slide display order.'
                    );
                }

                $result = $this->content->updateHeroOrder(
                    $slideId,
                    $sortOrder
                );

                $auditData = [
                    'sort_order' => $sortOrder
                ];

                break;

            case 'delete':

                $result = $this->content->setHeroActive(
                    $slideId,
                    0
                );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid hero slide operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Hero slide operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'hero_slides',
            $slideId,
            'Homepage hero slide modified.',
            null,
            $auditData
        );

        return $this->success(
            'Hero slide operation completed.',
            ['slide_id' => $slideId]
        );
    }

    // ==========================================
    // TEAM MEMBER VALIDATION
    // ==========================================

    private function prepareTeamData($data)
    {
        $name = $this->cleanText(
            $data['name'] ?? ''
        );

        $position = $this->cleanText(
            $data['position'] ?? ''
        );

        $bio = $this->cleanText(
            $data['bio'] ?? ''
        );

        $sortOrder = $this->nonNegativeInteger(
            $data['sort_order'] ?? 0
        );

        if (!$this->validText($name, 2, 150)) {
            return $this->failure(
                'Enter a valid team member name.'
            );
        }

        if (!$this->validText($position, 2, 150)) {
            return $this->failure(
                'Enter a valid team member position.'
            );
        }

        if (mb_strlen($bio) > 5000) {
            return $this->failure(
                'Team member biography is too long.'
            );
        }

        if (
            $sortOrder === null ||
            $sortOrder > 100000
        ) {
            return $this->failure(
                'Invalid team member display order.'
            );
        }

        return [
            'success' => true,

            'data' => [
                'name' => $name,
                'position' => $position,
                'bio' => $bio,
                'sort_order' => $sortOrder
            ]
        ];
    }

    // ==========================================
    // TEAM MEMBER MANAGEMENT
    // ==========================================

    private function manageTeam(
        $staffId,
        $operation,
        $data,
        $files
    ) {
        $memberId = $this->positiveInteger(
            $data['member_id'] ?? null
        );

        $existing = $memberId
            ? $this->content->findTeamMember($memberId)
            : null;

        if (
            $operation !== 'create' &&
            !$existing
        ) {
            return $this->failure(
                'Team member not found.'
            );
        }

        switch ($operation) {

            case 'create':
            case 'update':

                $validated =
                    $this->prepareTeamData($data);

                if (!$validated['success']) {
                    return $validated;
                }

                $memberData = $validated['data'];

                $path = $this->uploadImage(
                    $files,
                    'image',
                    'team'
                );

                if ($path) {
                    $memberData['image'] = $path;
                }

                // New or modified profiles require
                // publication approval.

                $memberData['is_active'] = 0;

                try {

                    if ($operation === 'create') {

                        $memberId =
                            $this->content
                                ->createTeamMember(
                                    $memberData
                                );

                        $result = $memberId;

                    } else {

                        $result =
                            $this->content
                                ->updateTeamMember(
                                    $memberId,
                                    $memberData
                                );
                    }

                    if (
                        $result === false ||
                        ($operation === 'create' && !$result)
                    ) {
                        throw new RuntimeException(
                            'Unable to save team member.'
                        );
                    }

                } catch (Throwable $e) {

                    if ($path) {
                        $this->removePublicFile($path);
                    }

                    throw $e;
                }

                $auditData = [
                    'position' =>
                        $memberData['position'],

                    'image_updated' =>
                        (bool) $path
                ];

                break;

            case 'update_status':

                $active = $this->booleanFlag(
                    $data['is_active'] ?? null
                );

                if ($active === null) {
                    return $this->failure(
                        'Invalid team member status.'
                    );
                }

                if ($active === 1) {

                    $consent = $this->booleanFlag(
                        $data['consent_confirmed'] ?? null
                    );

                    if ($consent !== 1) {
                        return $this->failure(
                            'Confirm that the team member '
                            . 'has consented to publication.'
                        );
                    }
                }

                $result =
                    $this->content->setTeamMemberActive(
                        $memberId,
                        $active
                    );

                $auditData = [
                    'is_active' => $active
                ];

                break;

            case 'delete':

                $result =
                    $this->content->setTeamMemberActive(
                        $memberId,
                        0
                    );

                $auditData = [
                    'is_active' => 0
                ];

                break;

            default:

                return $this->failure(
                    'Invalid team member operation.'
                );
        }

        if ($result === false) {
            return $this->failure(
                'Team member operation failed.'
            );
        }

        $this->audit(
            $staffId,
            $operation,
            'team',
            $memberId,
            'Public team profile modified.',
            null,
            $auditData
        );

        return $this->success(
            'Team member operation completed.',
            ['member_id' => $memberId]
        );
    }

    // ==========================================
    // BUSINESS SETTINGS MANAGEMENT
    // ==========================================

    private function manageSettings(
        $staffId,
        $operation,
        $data
    ) {
        if (!$this->canAccessModule(
            $staffId,
            'settings'
        )) {
            return $this->failure(
                'Administrator access is required.'
            );
        }

        if ($operation !== 'update') {
            return $this->failure(
                'Invalid settings operation.'
            );
        }

        $allowedSettings = [
            'business_name',
            'business_slogan',
            'currency',
            'contact_email',
            'contact_phone',
            'whatsapp_number',
            'business_address',
            'business_hours',
            'google_maps_embed_url',
            'google_maps_directions_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url',
            'delivery_enabled',
            'pickup_enabled',
            'default_delivery_fee',
            'appointment_confirmation_time',
            'holiday_deals_enabled',
            'maintenance_mode'
        ];

        $key = $this->cleanText(
            $data['setting_key'] ?? ''
        );

        $value = $data['setting_value'] ?? '';

        if (!in_array(
            $key,
            $allowedSettings,
            true
        )) {
            return $this->failure(
                'Invalid or restricted setting.'
            );
        }

        if (!is_string($value) && !is_int($value)) {
            return $this->failure(
                'Invalid setting value.'
            );
        }

        $value = trim((string) $value);

        if (mb_strlen($value) > 5000) {
            return $this->failure(
                'Setting value is too long.'
            );
        }

        // Payment processing is configured for GHS.

        if (
            $key === 'currency' &&
            $value !== 'GHS'
        ) {
            return $this->failure(
                'The configured payment currency is GHS.'
            );
        }

        $booleanSettings = [
            'delivery_enabled',
            'pickup_enabled',
            'holiday_deals_enabled',
            'maintenance_mode'
        ];

        if (in_array(
            $key,
            $booleanSettings,
            true
        )) {
            if ($this->booleanFlag($value) === null) {
                return $this->failure(
                    'Invalid setting status.'
                );
            }
        }

        if (
            $key === 'default_delivery_fee' &&
            !$this->validMoney($value)
        ) {
            return $this->failure(
                'Invalid delivery fee.'
            );
        }

        if (
            $key === 'contact_email' &&
            !$this->validEmail($value)
        ) {
            return $this->failure(
                'Invalid business email address.'
            );
        }

        if (
            in_array(
                $key,
                ['contact_phone', 'whatsapp_number'],
                true
            ) &&
            !$this->validPhone($value)
        ) {
            return $this->failure(
                'Invalid business phone number.'
            );
        }

        if (
            $key === 'business_name' &&
            !$this->validText($value, 1, 150)
        ) {
            return $this->failure(
                'Invalid business name.'
            );
        }

        // Prevent unsafe URL schemes and
        // restrict embedded maps to Google.

        if (
            substr($key, -4) === '_url' &&
            $value !== ''
        ) {
            if (
                !filter_var(
                    $value,
                    FILTER_VALIDATE_URL
                ) ||
                strtolower(
                    parse_url(
                        $value,
                        PHP_URL_SCHEME
                    ) ?? ''
                ) !== 'https'
            ) {
                return $this->failure(
                    'Enter a valid HTTPS URL.'
                );
            }

            if ($key === 'google_maps_embed_url') {

                $host = strtolower(
                    parse_url(
                        $value,
                        PHP_URL_HOST
                    ) ?? ''
                );

                $path = parse_url(
                    $value,
                    PHP_URL_PATH
                ) ?? '';

                if (
                    !in_array(
                        $host,
                        ['www.google.com', 'google.com'],
                        true
                    ) ||
                    strpos($path, '/maps/embed') !== 0
                ) {
                    return $this->failure(
                        'Enter a valid Google Maps embed URL.'
                    );
                }
            }
        }

        // Do not disable both fulfilment methods.

        if (
            $value === '0' &&
            in_array(
                $key,
                ['delivery_enabled', 'pickup_enabled'],
                true
            )
        ) {
            $otherKey = $key === 'delivery_enabled'
                ? 'pickup_enabled'
                : 'delivery_enabled';

            if (!$this->content->settingEnabled(
                $otherKey
            )) {
                return $this->failure(
                    'At least one fulfilment method '
                    . 'must remain enabled.'
                );
            }
        }

        $oldValue = $this->content->getSetting(
            $key
        );

        if ((string) $oldValue === $value) {
            return $this->success(
                'Setting is already up to date.'
            );
        }

        $result = $this->content->updateSetting(
            $key,
            $value
        );

        if ($result === false) {
            return $this->failure(
                'Unable to update business setting.'
            );
        }

        $this->audit(
            $staffId,
            'update',
            'settings',
            null,
            'Business setting updated.',
            ['setting_key' => $key],
            [
                'setting_key' => $key,
                'value_changed' => true
            ]
        );

        return $this->success(
            'Business setting updated successfully.',
            ['setting_key' => $key]
        );
    }

    // ==========================================
    // AUTHENTICATED ADMINISTRATIVE ACTOR
    // ==========================================

    private function validAdminActor($staffId)
    {
        $staffId = $this->positiveInteger(
            $staffId
        );

        if (!$staffId) {
            return false;
        }

        if (!Auth::validateSession()) {
            return false;
        }

        if (!Auth::isStaff()) {
            return false;
        }

        if ((int) Auth::id() !== $staffId) {
            return false;
        }

        return (bool) $this->getActiveStaff(
            $staffId
        );
    }

    // ==========================================
    // CENTRAL ADMINISTRATIVE ACTION DISPATCHER
    // ==========================================

    public function execute(
        $staffId,
        $module,
        $operation,
        $data = [],
        $files = []
    ) {
        // Never trust a staff ID supplied
        // independently of the authenticated session.

        if (!$this->validAdminActor($staffId)) {
            return $this->failure(
                'An authenticated staff session is required.'
            );
        }

        $staffId = (int) $staffId;

        if (
            !is_string($module) ||
            !is_string($operation)
        ) {
            return $this->failure(
                'Invalid administrative request.'
            );
        }

        if (!$this->canAccessModule(
            $staffId,
            $module
        )) {
            return $this->failure(
                'You do not have permission '
                . 'to perform this operation.'
            );
        }

        if (
            !is_array($data) ||
            !is_array($files) ||
            !$this->validScalarData($data)
        ) {
            return $this->failure(
                'Invalid administrative form data.'
            );
        }

        if (!preg_match(
            '/^[a-z][a-z0-9_]{0,49}$/D',
            $operation
        )) {
            return $this->failure(
                'Invalid operation identifier.'
            );
        }

        // Explicitly list permitted operations.
        // Never dynamically execute a submitted method name.

        $allowedOperations = [

            'customers' => [
                'update_status'
            ],

            'staff' => [
                'create',
                'update_status',
                'update_role',
                'assign_permission',
                'revoke_permission'
            ],

            'categories' => [
                'create',
                'update',
                'update_status',
                'delete'
            ],

            'products' => [
                'create',
                'update',
                'update_status',
                'set_featured',
                'add_image',
                'set_main_image',
                'delete_image',
                'add_variant',
                'update_variant',
                'delete_variant',
                'delete'
            ],

            'inventory' => [
                'increase_stock',
                'reduce_stock',
                'update_threshold'
            ],

            'orders' => [
                'update_status'
            ],

            'deliveries' => [
                'update_tracking',
                'update_status'
            ],

            'payments' => [
                'verify'
            ],

            'refunds' => [
                'check_eligibility'
            ],

            'promotions' => [
                'create',
                'update',
                'update_image',
                'update_status',
                'add_product',
                'remove_product',
                'delete'
            ],

            'pets' => [
                'create',
                'update',
                'set_featured',
                'update_status',
                'add_image',
                'set_main_image',
                'delete_image'
            ],

            'pet_inquiries' => [
                'respond',
                'approve',
                'decline',
                'cancel_reservation',
                'complete_sale',
                'close'
            ],

            'pharmacy' => [
                'create',
                'update_details',
                'update_product',
                'update_status',
                'add_image',
                'deactivate_expired'
            ],

            'pharmacy_requests' => [
                'approve',
                'decline',
                'revoke'
            ],

            'services' => [
                'create',
                'update',
                'update_status',
                'set_featured',
                'update_image',
                'delete'
            ],

            'availability' => [
                'create',
                'close'
            ],

            'appointments' => [
                'confirm',
                'reject_reschedule',
                'decline',
                'cancel',
                'complete',
                'mark_no_show'
            ],

            'training' => [
                'create',
                'update',
                'update_status',
                'update_image',
                'delete'
            ],

            'enrolments' => [
                'confirm',
                'decline',
                'cancel',
                'start',
                'complete'
            ],

            'pet_care_tips' => [
                'create',
                'update',
                'update_image',
                'update_video',
                'publish',
                'set_featured',
                'delete'
            ],

            'reviews' => [
                'approve',
                'reject',
                'set_featured',
                'respond'
            ],

            'gallery' => [
                'create',
                'update',
                'update_media',
                'update_thumbnail',
                'publish',
                'set_featured',
                'update_sort_order',
                'delete'
            ],

            'faqs' => [
                'create',
                'update',
                'update_status',
                'set_featured',
                'update_sort_order',
                'delete'
            ],

            'community' => [
                'mark_contacted',
                'accept',
                'decline',
                'reopen',
                'update_notes',
                'withdraw_marketing_consent'
            ],

            'contacts' => [
                'mark_read',
                'mark_unread',
                'respond',
                'close',
                'reopen'
            ],

            'content' => [
                'save',
                'update_status',
                'delete'
            ],

            'hero_slides' => [
                'create',
                'update',
                'update_status',
                'update_sort_order',
                'delete'
            ],

            'team' => [
                'create',
                'update',
                'update_status',
                'delete'
            ],

            'settings' => [
                'update'
            ],

            // Read-only administrative modules.

            'overview' => [],
            'pet_profiles' => [],
            'audit_logs' => []
        ];

        if (
            !isset($allowedOperations[$module]) ||
            !in_array(
                $operation,
                $allowedOperations[$module],
                true
            )
        ) {
            return $this->failure(
                'This operation is not permitted '
                . 'for the selected module.'
            );
        }

        // ======================================
        // DISPATCH TO MODULE-SPECIFIC METHODS
        // ======================================

        switch ($module) {

            case 'customers':

                return $this->manageCustomers(
                    $staffId, $operation, $data
                );

            case 'staff':

                return $this->manageStaff(
                    $staffId, $operation, $data
                );

            case 'categories':

                return $this->manageCategories(
                    $staffId, $operation, $data
                );

            case 'products':

                return $this->manageProducts(
                    $staffId, $operation, $data, $files
                );

            case 'inventory':

                return $this->manageInventory(
                    $staffId, $operation, $data
                );

            case 'orders':

                return $this->manageOrders(
                    $staffId, $operation, $data
                );

            case 'deliveries':

                return $this->manageDeliveries(
                    $staffId, $operation, $data
                );

            case 'payments':

                return $this->managePayments(
                    $staffId, $operation, $data
                );

            case 'refunds':

                return $this->manageRefunds(
                    $staffId, $operation, $data
                );

            case 'promotions':

                return $this->managePromotions(
                    $staffId, $operation, $data, $files
                );

            case 'pets':

                return $this->managePets(
                    $staffId, $operation, $data, $files
                );

            case 'pet_inquiries':

                return $this->managePetInquiries(
                    $staffId, $operation, $data
                );

            case 'pharmacy':

                return $this->managePharmacy(
                    $staffId, $operation, $data, $files
                );

            case 'pharmacy_requests':

                return $this->managePharmacyRequests(
                    $staffId, $operation, $data
                );

            case 'services':

                return $this->manageServices(
                    $staffId, $operation, $data, $files
                );

            case 'availability':

                return $this->manageAvailability(
                    $staffId, $operation, $data
                );

            case 'appointments':

                return $this->manageAppointments(
                    $staffId, $operation, $data
                );

            case 'training':

                return $this->manageTraining(
                    $staffId, $operation, $data, $files
                );

            case 'enrolments':

                return $this->manageEnrolments(
                    $staffId, $operation, $data
                );

            case 'pet_care_tips':

                return $this->managePetCareTips(
                    $staffId, $operation, $data, $files
                );

            case 'reviews':

                return $this->manageReviews(
                    $staffId, $operation, $data
                );

            case 'gallery':

                return $this->manageGallery(
                    $staffId, $operation, $data, $files
                );

            case 'faqs':

                return $this->manageFaqs(
                    $staffId, $operation, $data
                );

            case 'community':

                return $this->manageCommunity(
                    $staffId, $operation, $data
                );

            case 'contacts':

                return $this->manageContacts(
                    $staffId, $operation, $data
                );

            case 'content':

                return $this->manageContent(
                    $staffId, $operation, $data
                );

            case 'hero_slides':

                return $this->manageHeroSlides(
                    $staffId, $operation, $data, $files
                );

            case 'team':

                return $this->manageTeam(
                    $staffId, $operation, $data, $files
                );

            case 'settings':

                return $this->manageSettings(
                    $staffId, $operation, $data
                );

            default:

                return $this->failure(
                    'Invalid administrative module.'
                );
        }
    }
}