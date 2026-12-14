<?php

class PetController extends BaseController
{
    // ========================================
    // AUTHENTICATION AND SUBMISSION SECURITY
    // ========================================

    private function submission($loginRequired = true)
    {
        if ($loginRequired) {
            Auth::requireLogin();
        }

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

        return Auth::validateSession()
            ? Auth::id()
            : null;
    }

    private function respond($result)
    {
        $this->json(
            $result,
            $result['success'] ? 200 : 422
        );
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

    // ========================================
    // PUBLIC PET CATALOGUE
    // ========================================

    public function index()
    {
        $pets = new PetListingClass();
        $content = new ContentClass();

        $filters = [];

        foreach (
            ['search', 'species', 'breed', 'size']
            as $field
        ) {
            $value = $_GET[$field] ?? '';

            if (is_string($value) && trim($value) !== '') {
                $filters[$field] = mb_substr(
                    trim($value),
                    0,
                    100
                );
            }
        }

        // ========================================
        // PET FILTERS
        // ========================================

        $sex = $_GET['sex'] ?? '';

        if (in_array(
            $sex,
            ['male', 'female', 'unknown'],
            true
        )) {
            $filters['sex'] = $sex;
        }

        $status = $_GET['status'] ?? '';

        if (in_array(
            $status,
            ['available', 'reserved'],
            true
        )) {
            $filters['status'] = $status;
        }

        foreach (['min_price', 'max_price'] as $field) {
            $value = $_GET[$field] ?? '';

            if (
                is_string($value) &&
                preg_match(
                    '/^\d{1,10}(\.\d{1,2})?$/D',
                    $value
                )
            ) {
                $filters[$field] = $value;
            }
        }

        if (
            isset($filters['min_price'], $filters['max_price']) &&
            (float) $filters['min_price'] >
                (float) $filters['max_price']
        ) {
            unset(
                $filters['min_price'],
                $filters['max_price']
            );
        }

        if (($_GET['vaccination_verified'] ?? '') === '1') {
            $filters['vaccination_verified'] = true;
        }

        // ========================================
        // SORTING
        // ========================================

        $sort = $_GET['sort'] ?? 'newest';

        if (!in_array(
            $sort,
            [
                'newest',
                'oldest',
                'price_low',
                'price_high',
                'name_asc'
            ],
            true
        )) {
            $sort = 'newest';
        }

        // ========================================
        // PAGINATION
        // ========================================

        $limit = 12;

        $page = $this->positiveInteger(
            $_GET['p'] ?? 1
        ) ?? 1;

        $total = (int) $pets->countListings(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        // ========================================
        // PET CATALOGUE VIEW
        // ========================================

        $this->view('pages/pets', [
            'pageTitle' => 'Find Your New Companion',

            'catalogueRoute' => 'pets',

            'detailsRoute' => 'pet_details',

            'inquiriesRoute' =>
                'account_pet_inquiries',

            'pets' => $pets->getListings(
                array_merge($filters, ['sort' => $sort]), $limit,($page - 1) * $limit),

            'featuredPets' =>
                $pets->getFeatured(6),

            'species' =>
                $pets->getSpecies(),

            'breeds' =>
                $pets->getBreeds(
                    $filters['species'] ?? null
                ),

            'filters' => $filters,

            'sort' => $sort,

            'pagination' => [
                'current_page' => $page,
                'total_pets' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ],

            'isLoggedIn' =>
                Auth::validateSession(),

            'pageContent' =>
                $content->getPageContent('pets'),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // INDIVIDUAL PET LISTING
    // ========================================

    public function details()
    {
        $petId = $this->positiveInteger(
            $_GET['id'] ?? null
        );

        if (!$petId) {
            http_response_code(404);
            exit('Pet not found.');
        }

        $pets = new PetListingClass();
        $content = new ContentClass();

        $pet = $pets->findPublic($petId);

        if (!$pet) {
            http_response_code(404);
            exit('Pet not found.');
        }

        // ========================================
        // RELATED PETS
        // ========================================

        $related = $pets->getListings(
            [
                'species' => $pet['species'],
                'sort' => 'newest'
            ],
            5,
            0
        );

        $relatedPets = [];

        foreach ($related as $record) {
            if ((int) $record['id'] !== $petId) {
                $relatedPets[] = $record;
            }
        }

        // ========================================
        // CUSTOMER SESSION
        // ========================================

        $customer = null;

        $isLoggedIn = Auth::validateSession();

        if ($isLoggedIn) {
            header('Cache-Control: no-store');

            $users = new UserClass();

            $user = $users->findById(
                Auth::id()
            );

            if ($user) {
                $customer = array_intersect_key(
                    $user,
                    array_flip([
                        'id',
                        'name',
                        'email',
                        'phone'
                    ])
                );
            }
        }

        // ========================================
        // PET DETAILS VIEW
        // ========================================

        $this->view('pages/pet_details', [
            'pageTitle' => $pet['name'],

            'catalogueRoute' => 'pets',

            'detailsRoute' => 'pet_details',

            'inquiryRoute' => 'pet_inquiry',

            'inquiriesRoute' =>
                'account_pet_inquiries',

            'pet' => $pet,

            'images' =>
                $pets->getImages($petId),

            'relatedPets' =>
                array_slice($relatedPets, 0, 4),

            'canInquire' =>
                $pet['status'] === 'available',

            'isLoggedIn' => $isLoggedIn,

            'customer' => $customer,

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // SUBMIT PET ENQUIRY
    // ========================================

    public function inquire()
    {
        // Guests and authenticated users
        // can submit pet enquiries.

        $userId = $this->submission(false);

        $action = new PetInquiryAction();

        $this->respond(
            $action->submit($userId, $_POST)
        );
    }

    // ========================================
    // MY PET ENQUIRIES
    // ========================================

    public function myInquiries()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $this->redirect(
            '?page=account_pet_inquiries'
        );
    }

    // ========================================
    // INDIVIDUAL ENQUIRY DETAILS
    // ========================================

    public function inquiryDetails()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $inquiryId = $this->positiveInteger(
            $_GET['id'] ?? null
        );

        $action = new PetInquiryAction();

        $inquiry = $inquiryId
            ? $action->getDetails(
                Auth::id(),
                $inquiryId
            )
            : null;

        if (!$inquiry) {
            $this->json([
                'success' => false,
                'message' => 'Enquiry not found.'
            ], 404);

            return;
        }

        $this->json([
            'success' => true,
            'inquiry' => $inquiry
        ]);
    }

    // ========================================
    // MY PET PROFILES
    // ========================================

    public function profiles()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $this->redirect(
            '?page=account_pets'
        );
    }

    // ========================================
    // INDIVIDUAL PET PROFILE DETAILS
    // ========================================

    public function profileDetails()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $petId = $this->positiveInteger(
            $_GET['id'] ?? null
        );

        $action = new PetProfileAction();

        $details = $petId
            ? $action->getDetails(
                Auth::id(),
                $petId
            )
            : null;

        if (!$details) {
            $this->json([
                'success' => false,
                'message' => 'Pet profile not found.'
            ], 404);

            return;
        }

        $this->json([
            'success' => true,
            'details' => $details
        ]);
    }

    // ========================================
    // CREATE PET PROFILE
    // ========================================

    public function createProfile()
    {
        $userId = $this->submission();

        $action = new PetProfileAction();

        $this->respond(
            $action->create(
                $userId,
                $_POST,
                $_FILES
            )
        );
    }

    // ========================================
    // UPDATE PET PROFILE
    // ========================================

    public function updateProfile()
    {
        $userId = $this->submission();

        $action = new PetProfileAction();

        $this->respond(
            $action->update($userId, $_POST)
        );
    }

    // ========================================
    // UPDATE PET PROFILE PHOTO
    // ========================================

    public function updateProfilePhoto()
    {
        $userId = $this->submission();

        $action = new PetProfileAction();

        $this->respond(
            $action->updatePhoto(
                $userId,
                $_POST,
                $_FILES
            )
        );
    }

    // ========================================
    // DELETE PET PROFILE
    // ========================================

    public function deleteProfile()
    {
        $userId = $this->submission();

        $action = new PetProfileAction();

        $this->respond(
            $action->delete($userId, $_POST)
        );
    }
}