<?php
class ServiceController extends BaseController
{
    // ========================================
    // SERVICES CATALOGUE
    // ========================================

    public function index()
    {
        $services = new ServiceClass();
        $content = new ContentClass();

        $filters = [];

        foreach (
            ['search', 'category', 'species']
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
        // PAGINATION
        // ========================================

        $page = filter_var(
            $_GET['p'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) ?: 1;

        $limit = 12;

        $total = (int) $services->countServices(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        // ========================================
        // SHARED SERVICES CATALOGUE VIEW
        // ========================================

        $this->view('pages/services', [
            'pageTitle' => 'Our Services',

            'catalogueMode' => 'services',

            'isTraining' => false,

            'catalogueRoute' => 'services',

            'detailsRoute' => 'service_details',

            'services' => $services->getServices(
                $filters,
                $limit,
                ($page - 1) * $limit
            ),

            'categories' =>
                $services->getCategories(),

            'featuredServices' =>
                $services->getFeatured(6),

            'programs' => [],

            'tips' => [],

            'videos' => [],

            'filters' => $filters,

            'pagination' => [
                'current_page' => $page,
                'total_services' => $total,
                'total_items' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ],

            'pageContent' =>
                $content->getPageContent('services'),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // SERVICE DETAILS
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
            exit('Service not found.');
        }

        $services = new ServiceClass();
        $content = new ContentClass();
        $reviews = new ReviewClass();

        $service = $services->findBySlug($slug);

        if (!$service || !(int) $service['is_active']) {
            http_response_code(404);
            exit('Service not found.');
        }

        $serviceId = (int) $service['id'];

        // ========================================
        // RELATED SERVICES
        // ========================================

        $relatedServices = [];

        $records = $services->getServices([
            'category' => $service['category']
        ], 5, 0);

        foreach ($records as $record) {
            if ((int) $record['id'] !== $serviceId) {
                $relatedServices[] = $record;
            }
        }

        // ========================================
        // CUSTOMER SESSION
        // ========================================

        $isLoggedIn = Auth::validateSession();

        $pets = [];

        if ($isLoggedIn) {
            header('Cache-Control: no-store');

            $profiles = new PetProfileClass();

            $pets = $profiles->getByUser(
                Auth::id()
            );
        }

        // ========================================
        // SERVICE AVAILABILITY
        // ========================================

        $availability = $services->getAvailability(
            $serviceId
        );

        // ========================================
        // SHARED SERVICE DETAILS VIEW
        // ========================================

        $this->view('pages/service_details', [
            'pageTitle' => $service['name'],

            'catalogueMode' => 'services',

            'isTraining' => false,

            'catalogueRoute' => 'services',

            'detailsRoute' => 'service_details',

            'bookingRoute' => 'appointments',

            'availabilityRoute' =>
                'service_availability',

            'service' => $service,

            'program' => null,

            'isLoggedIn' => $isLoggedIn,

            'pets' => $pets,

            'canBook' => true,

            'canEnroll' => false,

            'remainingCapacity' => null,

            'availability' => $availability,

            'relatedServices' =>
                array_slice($relatedServices, 0, 4),

            'relatedPrograms' => [],

            'reviews' =>
                $reviews->getServiceReviews($serviceId),

            'ratingSummary' =>
                $reviews->getRatingSummary([
                    'review_type' => 'service',
                    'service_id' => $serviceId
                ]),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // SERVICE AVAILABILITY ENDPOINT
    // ========================================

    public function availability()
    {
        header('Cache-Control: no-store');

        $serviceId = filter_var(
            $_GET['service_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$serviceId) {
            $this->json([
                'success' => false,
                'message' => 'Invalid service.'
            ], 400);

            return;
        }

        $date = $_GET['date'] ?? '';

        if (!is_string($date)) {
            $this->json([
                'success' => false,
                'message' => 'Invalid date.'
            ], 400);

            return;
        }

        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $date
            );

            if (
                !$parsed ||
                $parsed->format('Y-m-d') !== $date ||
                $parsed < new DateTimeImmutable('today')
            ) {
                $this->json([
                    'success' => false,
                    'message' => 'Select a valid date.'
                ], 400);

                return;
            }
        }

        $services = new ServiceClass();

        if (!$services->findPublic($serviceId)) {
            $this->json([
                'success' => false,
                'message' => 'Service unavailable.'
            ], 404);

            return;
        }

        $records = $services->getAvailability(
            $serviceId,
            $date ?: null
        );

        $slots = [];

        foreach ($records as $record) {
            $slots[] = [
                'id' => (int) $record['id'],

                'date' =>
                    $record['available_date'],

                'start_time' =>
                    substr($record['start_time'], 0, 5),

                'end_time' =>
                    substr($record['end_time'], 0, 5),

                'remaining_places' =>
                    (int) $record['remaining_places']
            ];
        }

        $this->json([
            'success' => true,
            'service_id' => $serviceId,
            'slots' => $slots
        ]);
    }
}