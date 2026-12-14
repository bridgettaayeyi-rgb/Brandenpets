<?php

class AboutController extends BaseController
{
    // ========================================
    // SHARED ABOUT US VIEW
    // ========================================

    private function renderAbout($section = '')
    {
        $content = new ContentClass();
        $gallery = new GalleryClass();
        $reviews = new ReviewClass();

        $allowedSections = [
            'our_story',
            'mission_vision',
            'value_proposition',
            'how_we_work',
            'our_team'
        ];

        if (
            !is_string($section) ||
            !in_array($section, $allowedSections, true)
        ) {
            $section = '';
        }

        $this->view('pages/about', [
            'pageTitle' => 'About Us',

            'settings' =>
                $content->getPublicSettings(),

            'pageContent' =>
                $content->getPageContent('about'),

            'teamContent' =>
                $content->getPageContent('team'),

            'teamMembers' =>
                $content->getTeamMembers(true),

            'galleryImages' =>
                $gallery->getImages(),

            'featuredReviews' =>
                $reviews->getFeatured(4),

            'activeSection' => $section
        ]);
    }

    // ========================================
    // ABOUT US
    // ========================================

    public function index()
    {
        $section = $_GET['section'] ?? '';

        $this->renderAbout($section);
    }

    // ========================================
    // MEET OUR TEAM
    // ========================================

    public function team()
    {
        $this->renderAbout('our_team');
    }
}