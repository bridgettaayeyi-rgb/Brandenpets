<?php

require_once __DIR__ . '/../core/base_controller.php';

class ContactController extends BaseController
{
    private $content;
    private $users;

    public function __construct()
    {
        $this->content = new ContentClass();
        $this->users = new UserClass();
    }

    // ==========================================
    // VALIDATE CONTACT SOURCE
    // ==========================================

    private function getSource($source)
    {
        $allowed = [
            'contact',
            'ask_our_team',
            'community',
            'help_centre',
            'other'
        ];

        return in_array($source, $allowed, true)
            ? $source
            : 'contact';
    }

    // ==========================================
    // PUBLIC CONTACT PAGE
    // ==========================================

    public function index()
    {
        $source = $this->getSource(
            $_GET['source'] ?? 'contact'
        );

        $isLoggedIn = Auth::validateSession();
        if ($isLoggedIn) {
            header('Cache-Control: no-store, private');
        }

        $customer = null;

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
            }
        }

        $settings = $this->content
            ->getPublicSettings();

        $subjects = [
            'General enquiry',
            'Product enquiry',
            'Order and delivery assistance',
            'Appointment assistance',
            'Training and pet care',
            'Pet enquiry',
            'Pharmacy assistance',
            'Community and collaboration',
            'Feedback or complaint',
            'Other'
        ];

        $this->view('pages/contact', [
            'pageTitle' => 'Contact Us',

            'source' => $source,

            'subjects' => $subjects,

            'isLoggedIn' => $isLoggedIn,

            'customer' => $customer,

            'canSubmit' =>
                !$isLoggedIn || $customer !== null,

            'teamMembers' =>
                $this->content->getTeamMembers(),

            'contactInformation' => [
                'email' =>
                    $settings['contact_email'] ?? '',

                'phone' =>
                    $settings['contact_phone'] ?? '',

                'whatsapp' =>
                    $settings['whatsapp_number'] ?? '',

                'address' =>
                    $settings['business_address'] ?? '',

                'hours' =>
                    $settings['business_hours'] ?? '',

                'map_embed_url' =>
                    $settings['google_maps_embed_url']
                    ?? '',

                'map_directions_url' =>
                    $settings['google_maps_directions_url']
                    ?? ''
            ],

            'socialLinks' => [
                'instagram' =>
                    $settings['instagram_url'] ?? '',

                'facebook' =>
                    $settings['facebook_url'] ?? '',

                'tiktok' =>
                    $settings['tiktok_url'] ?? ''
            ],

            'submitRoute' => 'submit_contact',

            'faqRoute' => 'faq',

            'helpCentreRoute' => 'help_centre',

            'pageContent' =>
                $this->content->getPageContent(
                    'contact'
                ),

            'settings' => $settings
        ]);
    }

    // ==========================================
    // ASK OUR TEAM
    // ==========================================

    public function askOurTeam()
    {
        $this->redirect(
            '?page=contact&source=ask_our_team'
        );
    }

    // ==========================================
    // SUBMIT CONTACT MESSAGE
    // ==========================================

    public function submit()
    {
        $this->requirePost();

        Security::requireCsrf();

        // Reject manipulated form inputs.

        foreach ($_POST as $value) {

            if (!is_string($value)) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid request data.'
                ], 422);

                return;
            }
        }

        // Guests may submit contact messages.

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

        $data = $_POST;

        // Accept only supported contact sources.

        $data['source'] = $this->getSource(
            $data['source'] ?? 'contact'
        );

        $action = new ContactAction();

        $result = $action->submit(
            $userId,
            $data
        );

        $this->json(
            $result,
            !empty($result['success']) ? 200 : 422
        );
    }
}