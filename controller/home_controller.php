<?php

class HomeController extends BaseController
{
    public function index()
    {
        $content = new ContentClass();
        $products = new ProductClass();
        $categories = new CategoryClass();
        $services = new ServiceClass();
        $reviews = new ReviewClass();
        $faqs = new FaqClass();
        $training = new TrainingClass();
        $pets = new PetListingClass();
        $gallery = new GalleryClass();
        $promotions = new PromotionClass();

        $holidayDeals = [];

        if ($content->settingEnabled('holiday_deals_enabled')) {
            $holidayDeals = $promotions->getHolidayDeals();
        }

        $this->view('pages/home', [
            'pageTitle' => 'Home',

            'settings' =>
                $content->getPublicSettings(),

            'pageContent' =>
                $content->getPageContent('home'),

            'heroSlides' =>
                $content->getHeroSlides(true),

            'featuredProducts' =>
                $products->getFeatured(8),

            'newArrivals' =>
                $products->getNewArrivals(8),

            'categories' =>
                $categories->getActive(),

            'featuredServices' =>
                $services->getFeatured(6),

            'featuredPets' =>
                $pets->getFeatured(4),

            'teamMembers' =>
                $content->getTeamMembers(true),

            'featuredReviews' =>
                $reviews->getFeatured(6),

            'ratingSummary' =>
                $reviews->getRatingSummary([
                    'review_type' => 'business'
                ]),

            'featuredFaqs' =>
                $faqs->getFeatured(4),

            'petCareVideos' =>
                $training->getFeaturedVideos(4),

            'featuredGallery' =>
                $gallery->getFeatured(6),

            'holidayDeals' =>
                $holidayDeals
        ]);
    }
}
