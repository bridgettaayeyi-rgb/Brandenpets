<?php

require_once __DIR__ . '/../core/base_controller.php';

class FaqController extends BaseController
{
    private $faqs;
    private $content;

    public function __construct()
    {
        $this->faqs = new FaqClass();
        $this->content = new ContentClass();
    }

    // ==========================================
    // PREPARE FAQ FILTERS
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

        $search = $data['search'] ?? '';

        if (is_string($search)) {
            $search = mb_substr(
                trim($search),
                0,
                150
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
    // GROUP FAQS BY CATEGORY
    // ==========================================

    private function groupFaqs($faqs)
    {
        $grouped = [];

        foreach ($faqs as $faq) {

            $category = $faq['category']
                ?? 'General';

            if (trim($category) === '') {
                $category = 'General';
            }

            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }

            $grouped[$category][] = $faq;
        }

        return $grouped;
    }

    // ==========================================
    // PUBLIC FAQ PAGE
    // ==========================================

    public function index()
    {
        $filters = $this->prepareFilters($_GET);

        $groupedFaqs = $this->faqs->getGroupedFaqs(
            $filters
        );
        
        $faqs = [];
        
        foreach ($groupedFaqs as $records) {
            foreach ($records as $record) {
                $faqs[] = $record;
            }
        }

        $this->view('pages/faq', [
            'pageTitle' =>
                'Frequently Asked Questions',

            'faqs' => $faqs,

            'groupedFaqs' => $groupedFaqs,

            'featuredFaqs' =>
                $this->faqs->getFeatured(4),

            'categories' =>
                $this->faqs->getCategories(),

            'filters' => $filters,

            'totalFaqs' => count($faqs),

            'selectedCategory' =>
                $filters['category'] ?? '',

            'searchQuery' =>
                $filters['search'] ?? '',

            'searchRoute' => 'faq_search',

            'helpCentreRoute' => 'help_centre',

            'contactRoute' => 'contact',

            'pageContent' =>
                $this->content->getPageContent(
                    'faq'
                ),

            'settings' =>
                $this->content->getPublicSettings()
        ]);
    }

    // ==========================================
    // FAQ SEARCH
    // ==========================================

    public function search()
    {
        $filters = $this->prepareFilters($_GET);

        $grouped = $this->faqs->getGroupedFaqs(
            $filters
        );
        
        $records = [];
        
        foreach ($grouped as $items) {
            foreach ($items as $item) {
                $records[] = $item;
            }
        }

        $faqs = [];

        foreach ($records as $record) {

            $faqs[] = [
                'id' => (int) $record['id'],

                'question' =>
                    $record['question'],

                'answer' =>
                    $record['answer'],

                'category' =>
                    $record['category']
                    ?? 'General',

                'is_featured' =>
                    (int) (
                        $record['is_featured'] ?? 0
                    )
            ];
        }

        $this->json([
            'success' => true,

            'faqs' => $faqs,

            'groupedFaqs' =>
                $this->groupFaqs($faqs),

            'total' => count($faqs),

            'filters' => $filters,

            'message' => empty($faqs)
                ? 'No matching questions found.'
                : 'Questions retrieved successfully.'
        ]);
    }
}