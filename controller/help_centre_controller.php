<?php

require_once __DIR__ . '/../core/base_controller.php';

class HelpCentreController extends BaseController
{
    private $faqs;
    private $content;
    private $contacts;
    private $users;

    public function __construct()
    {
        $this->faqs = new FaqClass();
        $this->content = new ContentClass();
        $this->contacts = new ContactClass();
        $this->users = new UserClass();
    }

    // ==========================================
    // SUPPORT TOPICS
    // ==========================================

    private function getSupportTopics()
    {
        return [
            [
                'key' => 'orders',
                'title' => 'Orders and Delivery',
                'description' =>
                    'Track your orders and get assistance '
                    . 'with purchases and deliveries.',
                'icon' => 'package',
                'route' => 'account_orders',
                'requires_login' => true
            ],

            [
                'key' => 'payments',
                'title' => 'Payments and Refunds',
                'description' =>
                    'Get assistance with payments, '
                    . 'failed transactions and refunds.',
                'icon' => 'credit-card',
                'route' => 'contact',
                'params' => [
                    'source' => 'help_centre'
                ],
                'requires_login' => false
            ],

            [
                'key' => 'appointments',
                'title' => 'Appointments',
                'description' =>
                    'Manage bookings, cancellations '
                    . 'and appointment rescheduling.',
                'icon' => 'calendar',
                'route' => 'account_appointments',
                'requires_login' => true
            ],

            [
                'key' => 'training',
                'title' => 'Training and Pet Care',
                'description' =>
                    'Get assistance with training '
                    . 'programmes and pet-care lessons.',
                'icon' => 'graduation-cap',
                'route' => 'training',
                'requires_login' => false
            ],

            [
                'key' => 'pets',
                'title' => 'Pet Enquiries',
                'description' =>
                    'Learn about available pets '
                    . 'and the enquiry process.',
                'icon' => 'paw-print',
                'route' => 'pets',
                'requires_login' => false
            ],

            [
                'key' => 'pharmacy',
                'title' => 'Pharmacy Assistance',
                'description' =>
                    'Get information about pet medication, '
                    . 'prescriptions and approval requests.',
                'icon' => 'pill',
                'route' => 'pharmacy',
                'requires_login' => false
            ],

            [
                'key' => 'account',
                'title' => 'Account and Security',
                'description' =>
                    'Manage your account information, '
                    . 'password and security settings.',
                'icon' => 'shield',
                'route' => 'account_security',
                'requires_login' => true
            ],

            [
                'key' => 'community',
                'title' => 'Community and Collaboration',
                'description' =>
                    'Get assistance with community '
                    . 'membership and collaboration.',
                'icon' => 'users',
                'route' => 'community',
                'requires_login' => false
            ]
        ];
    }

    // ==========================================
    // PREPARE FAQ FILTERS
    // ==========================================

    private function prepareFilters($data)
    {
        $filters = [];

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

        return $filters;
    }

    // ==========================================
    // PREPARE CUSTOMER SUPPORT HISTORY
    // ==========================================

    private function getSupportHistory($userId)
    {
        $records = $this->contacts->getByUser(
            $userId
        );

        $messages = [];

        foreach ($records as $record) {

            // Only expose customer-facing information.

            $messages[] = array_intersect_key(
                $record,
                array_flip([
                    'id',
                    'subject',
                    'message',
                    'source',
                    'status',
                    'admin_response',
                    'created_at',
                    'responded_at',
                    'updated_at'
                ])
            );
        }

        return array_slice(
            $messages,
            0,
            10
        );
    }

    // ==========================================
    // PUBLIC HELP CENTRE
    // ==========================================

    public function index()
    {
        $filters = $this->prepareFilters($_GET);

        $isLoggedIn = Auth::validateSession();
        if ($isLoggedIn) {
            header('Cache-Control: no-store, private');
        }

        $customer = null;

        $supportMessages = [];

        if ($isLoggedIn && Auth::isCustomer()) {

            $user = $this->users->findById(
                Auth::id()
            );

            if ($user) {

                $customer = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? ''
                ];

                $supportMessages =
                    $this->getSupportHistory(
                        Auth::id()
                    );
            }
        }

        $topics = $this->getSupportTopics();

        // Prepare support topic destinations.

        foreach ($topics as &$topic) {

            if (
                $topic['requires_login'] &&
                $customer === null
            ) {
                $topic['url'] = url('login');

            } else {

                $topic['url'] = url(
                    $topic['route'],
                    $topic['params'] ?? []
                );
            }
        }

        unset($topic);

        $settings = $this->content
            ->getPublicSettings();

        $searchResults = [];

        if (!empty($filters)) {

            $searchResults =
                $this->faqs->getFaqs(
                    $filters
                );
        }

        $this->view('pages/help_centre', [
            'pageTitle' => 'Help Centre',

            'supportTopics' => $topics,

            'featuredFaqs' =>
                $this->faqs->getFeatured(6),

            'faqCategories' =>
                $this->faqs->getCategories(),

            'searchResults' => $searchResults,

            'filters' => $filters,

            'searchQuery' =>
                $filters['search'] ?? '',

            'selectedCategory' =>
                $filters['category'] ?? '',

            'isLoggedIn' => $isLoggedIn,

            'customer' => $customer,

            'supportMessages' => $supportMessages,

            'canSubmit' =>
                !$isLoggedIn || $customer !== null,

            'contactInformation' => [
                'email' =>
                    $settings['contact_email'] ?? '',

                'phone' =>
                    $settings['contact_phone'] ?? '',

                'whatsapp' =>
                    $settings['whatsapp_number'] ?? '',

                'hours' =>
                    $settings['business_hours'] ?? ''
            ],

            'searchRoute' => 'faq_search',

            'submitRoute' => 'submit_contact',

            'contactRoute' => 'contact',

            'faqRoute' => 'faq',

            'trackOrderRoute' => 'track_order',

            'loginRoute' => 'login',

            'notificationRoute' =>
                'account_notifications',

            'supportSource' => 'help_centre',

            'pageContent' =>
                $this->content->getPageContent(
                    'help_centre'
                ),

            'settings' => $settings
        ]);
    }
}