<?php
class PharmacyAction
{
    private $pharmacy;
    private $products;
    private $pets;
    private $uploads;

    public function __construct()
    {
        $this->pharmacy = new PharmacyClass();
        $this->products = new ProductClass();
        $this->pets = new PetProfileClass();
        $this->uploads = new UploadClass();
    }

    private function failure($message)
    {
        return [
            'success' => false,
            'message' => $message
        ];
    }

    private function positiveInteger($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $number === false ? null : $number;
    }

    public function prepareFilters($data)
    {
        $filters = [];

        foreach (['search', 'species'] as $field) {
            $value = $data[$field] ?? '';

            if (is_string($value) && trim($value) !== '') {
                $filters[$field] = mb_substr(
                    trim($value),
                    0,
                    100
                );
            }
        }

        $restriction = $data['restriction'] ?? '';

        if (in_array(
            $restriction,
            [
                'unrestricted',
                'professional_approval',
                'prescription_required'
            ],
            true
        )) {
            $filters['sale_restriction'] = $restriction;
        }

        $categoryId = $this->positiveInteger(
            $data['category_id'] ?? null
        );

        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }

        return $filters;
    }

    public function getCatalogue($data)
    {
        $filters = $this->prepareFilters($data);

        $limit = 12;

        $page = $this->positiveInteger(
            $data['p'] ?? 1
        ) ?? 1;

        $total = (int) $this->pharmacy->countProducts(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        return [
            'products' => $this->pharmacy->getProducts(
                $filters,
                $limit,
                ($page - 1) * $limit
            ),

            'filters' => $filters,

            'pagination' => [
                'current_page' => $page,
                'total_products' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ]
        ];
    }

    public function requestApproval($userId, $data, $files = [])
    {
        $users = new UserClass();

        $user = $users->findById($userId);

        if (
            !$user ||
            $user['status'] !== 'active' ||
            $user['role'] !== 'customer'
        ) {
            return $this->failure(
                'An active account is required.'
            );
        }

        $productId = $this->positiveInteger(
            $data['product_id'] ?? null
        );

        $quantity = $this->positiveInteger(
            $data['quantity'] ?? 1
        );

        if (!$productId || !$quantity || $quantity > 100) {
            return $this->failure(
                'Invalid pharmacy product or quantity.'
            );
        }

        $product = $this->products->findById(
            $productId
        );

        if (
            !$product ||
            $product['status'] !== 'active' ||
            $product['product_type'] !== 'pharmacy'
        ) {
            return $this->failure(
                'Pharmacy product unavailable.'
            );
        }

        $categories = new CategoryClass();

        $category = $categories->findById(
            $product['category_id']
        );

        if (!$category || !(int) $category['is_active']) {
            return $this->failure(
                'Pharmacy product unavailable.'
            );
        }

        $details = $this->pharmacy->findByProduct(
            $productId
        );

        if (!$details) {
            return $this->failure(
                'Pharmacy information is unavailable.'
            );
        }

        if (
            !empty($details['expiry_date']) &&
            $details['expiry_date'] <= date('Y-m-d')
        ) {
            return $this->failure(
                'This product is unavailable.'
            );
        }

        $restriction = $details['sale_restriction'];

        if ($restriction === 'unrestricted') {
            return $this->failure(
                'This product does not require approval. '
                . 'Use the shopping cart.'
            );
        }

        if (!in_array(
            $restriction,
            [
                'professional_approval',
                'prescription_required'
            ],
            true
        )) {
            return $this->failure(
                'Product approval requirements are unavailable.'
            );
        }

        $inventory = new InventoryClass();

        if (!$inventory->hasEnoughStock(
            $productId,
            $quantity,
            null
        )) {
            return $this->failure(
                'The requested quantity is unavailable.'
            );
        }

        $petId = null;

        if (
            isset($data['pet_profile_id']) &&
            $data['pet_profile_id'] !== ''
        ) {
            $petId = $this->positiveInteger(
                $data['pet_profile_id']
            );

            if (
                !$petId ||
                !$this->pets->belongsToUser(
                    $petId,
                    $userId
                )
            ) {
                return $this->failure(
                    'Invalid pet profile.'
                );
            }
        }

        $message = $data['customer_message'] ?? '';

        if (
            !is_string($message) ||
            mb_strlen($message) > 2000
        ) {
            return $this->failure(
                'Your message must not exceed 2,000 characters.'
            );
        }

        $hasPrescription =
            isset($files['prescription']) &&
            $this->uploads->hasFile(
                $files['prescription']
            );

        if (
            $restriction === 'prescription_required' &&
            !$hasPrescription
        ) {
            return $this->failure(
                'A prescription document is required.'
            );
        }

        $consent = $data['consent'] ?? '';

        if (!in_array($consent, ['1', 1, true], true)) {
            return $this->failure(
                'Confirm that the information supplied '
                . 'may be reviewed for this pharmacy request.'
            );
        }

        // Limit repeated requests and document uploads.
        $now = time();

        $attempts =
            $_SESSION['pharmacy_request_attempts'] ?? [];

        $attempts = array_values(
            array_filter($attempts, function ($timestamp) use ($now) {
                return $timestamp > $now - 3600;
            })
        );

        if (count($attempts) >= 5) {
            return $this->failure(
                'Too many requests. Please try again later.'
            );
        }

        $attempts[] = $now;

        $_SESSION['pharmacy_request_attempts'] = $attempts;

        $document = null;

        try {
            if ($hasPrescription) {
                $upload = $this->uploads->uploadPrescription(
                    $files['prescription']
                );

                $document = $upload['path'];
            }

            $requestId = $this->pharmacy->createRequest(
                $userId,
                [
                    'product_id' => $productId,
                    'pet_profile_id' => $petId,
                    'quantity' => $quantity,

                    'prescription_document' =>
                        $document,

                    'customer_message' =>
                        trim($message)
                ]
            );

            if (!$requestId) {
                throw new RuntimeException(
                    'Request creation failed.'
                );
            }

        } catch (Throwable $e) {
            if ($document) {
                try {
                    $this->uploads->deletePrescription(
                        $document
                    );
                } catch (Throwable $cleanupError) {
                    error_log(
                        'Prescription cleanup failed.'
                    );
                }
            }

            error_log('Pharmacy request failed.');

            return $this->failure(
                'Unable to submit pharmacy request. '
                . 'Check your document, product availability '
                . 'and existing requests.'
            );
        }

        try {
            $notifications = new NotificationServiceClass();

            $notifications->notify(
                $userId,
                'Pharmacy request received',
                'Your pharmacy request is awaiting review.',
                'pharmacy',
                $requestId,
                url('my_pharmacy_requests'),
                true
            );

            $notifications->notifyStaff(
                'New pharmacy approval request',
                'A pharmacy request requires professional review.',
                'pharmacy',
                $requestId,
                'manage_pharmacy'
            );

        } catch (Throwable $e) {
            error_log('Pharmacy notification failed.');
        }

        return [
            'success' => true,
            'request_id' => $requestId,
            'status' => 'pending',
            'message' =>
                'Your request has been submitted for review. '
                . 'Approval does not automatically complete a purchase.'
        ];
    }

    public function getRequests($userId)
    {
        $requests = $this->pharmacy->getRequestsByUser(
            $userId
        );

        foreach ($requests as &$request) {
            unset(
                $request['prescription_document'],
                $request['reviewer_notes'],
                $request['reviewed_by']
            );

            if (
                $request['status'] === 'approved' &&
                !empty($request['expires_at']) &&
                strtotime($request['expires_at']) <= time()
            ) {
                $request['status'] = 'expired';
            }
        }

        unset($request);

        return $requests;
    }

    public function getRequestDetails($userId, $requestId)
    {
        $request = $this->pharmacy->findCustomerRequest(
            $userId,
            $requestId
        );

        if (!$request) {
            return null;
        }

        $allowedFields = [
            'id',
            'product_id',
            'product_name',
            'pet_profile_id',
            'pet_name',
            'quantity',
            'customer_message',
            'status',
            'created_at',
            'reviewed_at',
            'expires_at'
        ];

        $request = array_intersect_key(
            $request,
            array_flip($allowedFields)
        );

        if (
            $request['status'] === 'approved' &&
            !empty($request['expires_at']) &&
            strtotime($request['expires_at']) <= time()
        ) {
            $request['status'] = 'expired';
        }

        return $request;
    }
}
