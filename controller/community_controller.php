<?php

require_once __DIR__ . '/../core/base_controller.php';

class CommunityController extends BaseController
{
    private $gallery;
    private $content;

    public function __construct()
    {
        $this->gallery = new GalleryClass();
        $this->content = new ContentClass();
    }

    // ==========================================
    // PREPARE GALLERY FILTERS
    // ==========================================

    private function prepareFilters($data)
    {
        $filters = [];

        $category = $data['category'] ?? '';

        if (is_string($category)) {
            $category = mb_substr(
                trim($category),
                0,
                100
            );

            if ($category !== '') {
                $filters['category'] = $category;
            }
        }

        $mediaType = $data['media_type'] ?? '';

        if (in_array(
            $mediaType,
            ['image', 'video'],
            true
        )) {
            $filters['media_type'] = $mediaType;
        }

        $search = $data['search'] ?? '';

        if (is_string($search)) {
            $search = mb_substr(
                trim($search),
                0,
                100
            );

            if ($search !== '') {
                $filters['search'] = $search;
            }
        }

        if (($data['featured'] ?? '') === '1') {
            $filters['featured'] = 1;
        }

        return $filters;
    }

    // ==========================================
    // GALLERY DATA AND PAGINATION
    // ==========================================

    private function getGalleryData($data)
    {
        $filters = $this->prepareFilters($data);

        $page = filter_var(
            $data['p'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $page = $page ?: 1;

        $limit = 12;

        $total = $this->gallery->countGallery(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $limit;

        $items = $this->gallery->getGallery(
            $filters,
            $limit,
            $offset
        );

        return [
            'items' => $items,
            'filters' => $filters,

            'pagination' => [
                'current_page' => $page,
                'total_items' => $total,
                'total_pages' => $totalPages,
                'per_page' => $limit,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ]
        ];
    }

    // ==========================================
    // COMMUNITY AND GALLERY PAGE
    // ==========================================

    public function index()
    {
        $result = $this->getGalleryData($_GET);

        $section = $_GET['section'] ?? 'gallery';

        if (!in_array(
            $section,
            [
                'gallery',
                'join_community',
                'collaboration',
                'location'
            ],
            true
        )) {
            $section = 'gallery';
        }

        $isLoggedIn = Auth::validateSession();
        if ($isLoggedIn) {
            header('Cache-Control: private, no-store');
        }

        $customer = null;

        if ($isLoggedIn && Auth::isCustomer()) {
            $users = new UserClass();

            $user = $users->findById(
                Auth::id()
            );

            if ($user) {
                $customer = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone']
                ];
            }
        }

        $this->view('pages/community', [
            'pageTitle' => 'Gallery & Community',

            'activeSection' => $section,

            'galleryItems' => $result['items'],

            'featuredGallery' =>
                $this->gallery->getFeatured(6),

            'categories' =>
                $this->gallery->getCategories(),

            'filters' => $result['filters'],

            'pagination' => $result['pagination'],

            'submissionTypes' => [
                'membership' => 'Community Membership',
                'collaboration' => 'Collaboration',
                'volunteering' => 'Volunteering',
                'partnership' => 'Partnership'
            ],

            'isLoggedIn' => $isLoggedIn,

            'customer' => $customer,

            'canSubmit' =>
                !$isLoggedIn || $customer !== null,

            'galleryRoute' => 'gallery',

            'searchRoute' => 'gallery_search',

            'submitRoute' => 'join_community',

            'pageContent' =>
                $this->content->getPageContent(
                    'community'
                ),

            'galleryContent' =>
                $this->content->getPageContent(
                    'gallery'
                ),

            'settings' =>
                $this->content->getPublicSettings()
        ]);
    }

    // ==========================================
    // GALLERY NAVIGATION
    // ==========================================

    public function gallery()
    {
        $_GET['section'] = 'gallery';

        $this->index();
    }

    // ==========================================
    // GALLERY SEARCH
    // ==========================================

    public function search()
    {
        $result = $this->getGalleryData($_GET);

        $items = [];

        foreach ($result['items'] as $item) {
            $items[] = array_intersect_key(
                $item,
                array_flip([
                    'id',
                    'title',
                    'description',
                    'category',
                    'media_type',
                    'media_url',
                    'media_path',
                    'thumbnail',
                    'thumbnail_url',
                    'alt_text',
                    'is_featured',
                    'created_at'
                ])
            );
        }

        $this->json([
            'success' => true,
            'items' => $items,
            'filters' => $result['filters'],
            'pagination' => $result['pagination']
        ]);
    }

    // ==========================================
    // COMMUNITY SUBMISSION
    // ==========================================

    public function submit()
    {
        $this->requirePost();

        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid request data.'
                ], 422);

                return;
            }
        }

        $userId = null;

        if (Auth::validateSession()) {

            if (!Auth::isCustomer()) {
                $this->json([
                    'success' => false,
                    'message' =>
                        'Please use a customer account.'
                ], 403);

                return;
            }

            $userId = Auth::id();
        }

        $action = new CommunityAction();

        $result = $action->submit(
            $userId,
            $_POST
        );

        $this->json(
            $result,
            !empty($result['success']) ? 200 : 422
        );
    }
}