<?php
require_once __DIR__ . '/../core/base_controller.php';

class ReviewController extends BaseController
{
    private $reviews;
    private $content;

    public function __construct()
    {
        $this->reviews = new ReviewClass();
        $this->content = new ContentClass();
    }

    // ==========================================
    // PUBLIC REVIEWS PAGE
    // ==========================================

    public function index()
    {
        $filters = [];

        $reviewType = $_GET['review_type'] ?? '';

        if (in_array(
            $reviewType,
            ['business', 'product', 'service'],
            true
        )) {
            $filters['review_type'] = $reviewType;
        }

        $rating = $_GET['rating'] ?? '';

        if (
            is_string($rating) &&
            preg_match('/^[1-5]$/D', $rating)
        ) {
            $filters['rating'] = (int) $rating;
        }

        $search = $_GET['search'] ?? '';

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

        if (($_GET['verified'] ?? '') === '1') {
            $filters['verified'] = 1;
        }

        $sort = $_GET['sort'] ?? 'newest';

        if (!in_array(
            $sort,
            [
                'newest',
                'oldest',
                'highest_rating',
                'lowest_rating'
            ],
            true
        )) {
            $sort = 'newest';
        }

        $page = filter_var(
            $_GET['p'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $page = $page ?: 1;

        $limit = 12;

        $total = $this->reviews->countReviews(
            $filters
        );

        $totalPages = max(
            1,
            (int) ceil($total / $limit)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $limit;

        $sortMapping = [
            'newest' => 'newest',
            'oldest' => 'oldest',
            'highest_rating' => 'highest',
            'lowest_rating' => 'lowest'
        ];
        
        $reviews = $this->reviews->getReviews(
            array_merge($filters, [
                'sort' => $sortMapping[$sort]
            ]),
            $limit,
            $offset
        );

        $isLoggedIn = Auth::validateSession();

        $canReview = $isLoggedIn
            && Auth::isCustomer();

        $myReviews = [];

        if ($canReview) {
            header('Cache-Control: no-store, private');
            $myReviews = $this->reviews->getByUser(
                Auth::id()
            );
        }

        $this->view('pages/reviews', [
            'pageTitle' => 'Customer Reviews',

            'reviews' => $reviews,

            'featuredReviews' =>
                $this->reviews->getFeatured(6),

            'ratingSummary' => $this->reviews->getRatingSummary(),

            'filters' => $filters,

            'sort' => $sort,

            'pagination' => [
                'current_page' => $page,
                'total_items' => $total,
                'total_pages' => $totalPages,
                'per_page' => $limit,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ],

            'isLoggedIn' => $isLoggedIn,
            'canReview' => $canReview,
            'myReviews' => $myReviews,

            'submitRoute' => 'submit_review',
            'updateRoute' => 'update_review',
            'deleteRoute' => 'delete_review',

            'pageContent' =>
                $this->content->getPageContent(
                    'reviews'
                ),

            'settings' =>
                $this->content->getPublicSettings()
        ]);
    }

    // ==========================================
    // VALIDATE REVIEW REQUEST
    // ==========================================

    private function requireReviewRequest()
    {
        $this->requirePost();

        if (!Auth::validateSession()) {
            $this->json([
                'success' => false,
                'message' => 'Please sign in to continue.',
                'redirect' => url('login')
            ], 401);

            return;
        }

        if (!Auth::isCustomer()) {
            $this->json([
                'success' => false,
                'message' => 'Customer access is required.'
            ], 403);

            return;
        }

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
    }

    // ==========================================
    // SUBMIT REVIEW
    // ==========================================

    public function submit()
    {
        $this->requireReviewRequest();

        $action = new ReviewAction();

        $result = $action->submit(
            Auth::id(),
            $_POST,
            $_FILES
        );

        $this->json(
            $result,
            !empty($result['success']) ? 200 : 422
        );
    }

    // ==========================================
    // UPDATE PERSONAL REVIEW
    // ==========================================

    public function update()
    {
        $this->requireReviewRequest();

        $action = new ReviewAction();

        $result = $action->update(
            Auth::id(),
            $_POST,
            $_FILES
        );

        $this->json(
            $result,
            !empty($result['success']) ? 200 : 422
        );
    }

    // ==========================================
    // DELETE PERSONAL REVIEW
    // ==========================================

    public function delete()
    {
        $this->requireReviewRequest();

        $action = new ReviewAction();

        $result = $action->delete(
            Auth::id(),
            $_POST
        );

        $this->json(
            $result,
            !empty($result['success']) ? 200 : 422
        );
    }
}