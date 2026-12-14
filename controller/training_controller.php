<?php
class TrainingController extends BaseController
{
    // ========================================
    // AUTHENTICATION AND SUBMISSION SECURITY
    // ========================================

    private function submission()
    {
        Auth::requireLogin();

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

        return Auth::id();
    }

    private function respond($result)
    {
        $this->json(
            $result,
            $result['success'] ? 200 : 422
        );
    }

    // ========================================
    // TRAINING CATALOGUE
    // ========================================

    public function index()
    {
        $action = new TrainingAction();
        $training = new TrainingClass();
        $content = new ContentClass();

        $result = $action->getPrograms($_GET);

        // ========================================
        // PET-CARE TIP FILTERS
        // ========================================

        $tipFilters = [];

        foreach (
            ['category', 'species', 'search']
            as $field
        ) {
            $value = $_GET['tip_' . $field] ?? '';

            if (is_string($value) && trim($value) !== '') {
                $tipFilters[$field] = mb_substr(
                    trim($value),
                    0,
                    100
                );
            }
        }

        $tips = $training->getTips(
            $tipFilters,
            12,
            0
        );

        $videos = $training->getFeaturedVideos(6);

        $pagination = $result['pagination'];

        // ========================================
        // SHARED SERVICES CATALOGUE VIEW
        // ========================================

        $this->view('pages/services', [
            'pageTitle' => 'Learn Pet Care',

            'catalogueMode' => 'training',

            'isTraining' => true,

            'catalogueRoute' => 'training',

            'detailsRoute' => 'training_details',

            'services' => [],

            'categories' => [],

            'featuredServices' => [],

            'programs' =>
                $result['programs'],

            'filters' =>
                $result['filters'],

            'pagination' => $pagination,

            'tips' => $tips,

            'videos' => $videos,

            'petCareTips' => $tips,

            'tipFilters' => $tipFilters,

            'featuredVideos' => $videos,

            'pageContent' =>
                $content->getPageContent('training'),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // TRAINING PROGRAMME DETAILS
    // ========================================

    public function details()
    {
        $slug = $_GET['slug'] ?? '';

        if (
            !is_string($slug) ||
            trim($slug) === '' ||
            strlen($slug) > 255
        ) {
            http_response_code(404);
            exit('Training programme not found.');
        }

        $training = new TrainingClass();
        $content = new ContentClass();

        $program = $training->findBySlug($slug);

        if (!$program || !(int) $program['is_active']) {
            http_response_code(404);
            exit('Training programme not found.');
        }

        $trainingId = (int) $program['id'];

        // ========================================
        // CUSTOMER SESSION AND PET PROFILES
        // ========================================

        $pets = [];

        $isLoggedIn = Auth::validateSession();

        if ($isLoggedIn) {
            header('Cache-Control: no-store');

            $petProfiles = new PetProfileClass();

            $pets = $petProfiles->getByUser(
                Auth::id()
            );
        }

        // ========================================
        // PROGRAMME CAPACITY
        // ========================================

        $remaining = $training->getRemainingCapacity(
            $trainingId
        );

        $canEnroll =
            $remaining === null ||
            $remaining > 0;

        // ========================================
        // RELATED TRAINING PROGRAMMES
        // ========================================

        $relatedPrograms = [];

        $records = $training->getPrograms(
            [],
            5,
            0
        );

        foreach ($records as $record) {
            if ((int) $record['id'] !== $trainingId) {
                $relatedPrograms[] = $record;
            }
        }

        // ========================================
        // SHARED SERVICE DETAILS VIEW
        // ========================================

        $this->view('pages/service_details', [
            'pageTitle' => $program['title'],

            'catalogueMode' => 'training',

            'isTraining' => true,

            'catalogueRoute' => 'training',

            'detailsRoute' => 'training_details',

            'bookingRoute' => null,

            'enrollmentRoute' => 'training_enroll',

            'availabilityRoute' => null,

            'service' => null,

            'program' => $program,

            'pets' => $pets,

            'isLoggedIn' => $isLoggedIn,

            'canBook' => false,

            'canEnroll' => $canEnroll,

            'remainingCapacity' => $remaining,

            'availability' => [],

            'relatedServices' => [],

            'relatedPrograms' =>
                array_slice($relatedPrograms, 0, 4),

            'reviews' => [],

            'ratingSummary' => null,

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // ENROL IN TRAINING
    // ========================================

    public function enroll()
    {
        $userId = $this->submission();

        $action = new TrainingAction();

        $this->respond(
            $action->enroll($userId, $_POST)
        );
    }

    // ========================================
    // CANCEL TRAINING ENROLMENT
    // ========================================

    public function cancel()
    {
        $userId = $this->submission();

        $action = new TrainingAction();

        $this->respond(
            $action->cancel($userId, $_POST)
        );
    }

    // ========================================
    // MY TRAINING
    // ========================================

    public function myTraining()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $this->redirect(
            '?page=account_training'
        );
    }

    // ========================================
    // INDIVIDUAL ENROLMENT DETAILS
    // ========================================

    public function enrollmentDetails()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $enrollmentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$enrollmentId) {
            $this->json([
                'success' => false,
                'message' => 'Enrolment not found.'
            ], 404);

            return;
        }

        $training = new TrainingClass();

        $enrollment = $training->findCustomerEnrollment(
            Auth::id(),
            $enrollmentId
        );

        if (!$enrollment) {
            $this->json([
                'success' => false,
                'message' => 'Enrolment not found.'
            ], 404);

            return;
        }

        $allowedFields = [
            'id',
            'training_id',
            'training_title',
            'pet_profile_id',
            'pet_name',
            'preferred_date',
            'confirmed_date',
            'confirmed_time',
            'meeting_link',
            'agreed_price',
            'customer_notes',
            'status',
            'created_at',
            'completed_at'
        ];

        $enrollment = array_intersect_key(
            $enrollment,
            array_flip($allowedFields)
        );

        if (!in_array(
            $enrollment['status'] ?? '',
            ['confirmed', 'in_progress'],
            true
        )) {
            unset($enrollment['meeting_link']);
        }

        $this->json([
            'success' => true,
            'enrollment' => $enrollment
        ]);
    }

    // ========================================
    // INDIVIDUAL PET-CARE TIP
    // ========================================

    public function tip()
    {
        $slug = $_GET['slug'] ?? '';

        if (
            !is_string($slug) ||
            trim($slug) === '' ||
            strlen($slug) > 255
        ) {
            $this->json([
                'success' => false,
                'message' => 'Pet-care tip not found.'
            ], 404);

            return;
        }

        $training = new TrainingClass();

        $tip = $training->findPublicTip($slug);

        if (!$tip) {
            $this->json([
                'success' => false,
                'message' => 'Pet-care tip not found.'
            ], 404);

            return;
        }

        $this->json([
            'success' => true,

            'tip' => [
                'title' => $tip['title'],

                'slug' => $tip['slug'],

                'category' => $tip['category'],

                'species' => $tip['species'],

                'short_description' =>
                    $tip['short_description'],

                'content' => $tip['content'],

                'thumbnail' => $tip['thumbnail'],

                'video_path' => $tip['video_path'],

                'duration_seconds' =>
                    $tip['duration_seconds']
            ]
        ]);
    }
}