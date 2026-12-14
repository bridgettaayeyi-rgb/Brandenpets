<?php
/*
 * Contribution declaration
 *
 * I contributed to the idea and project by doing the following.
 *
 * I supplied the MVC project and specified which shopping, booking and account flows needed to
 * work.
 *
 * Code structure and execution. This is the application entry point. It loads the bootstrap,
 * registers HTTP routes by module, checks maintenance mode, and dispatches to controllers.
 * Address edits use POST. Prescription downloads go through the admin controller so it can check
 * access before reading a file.
 *
 * AI assistance. AI wired in the address and protected prescription routes.
 *
 * Source comparison. 98% of current nonblank lines match the supplied archive, and 2% were added
 * or changed.
 *
 * These percentages describe file changes. They do not attribute original authorship or measure
 * time, design or testing.
 */

// ==============================================
// brandenpets — APPLICATION ENTRY POINT
// ==============================================

$jsonRequest = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
    || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
if ($jsonRequest) { ob_start(); }
require_once __DIR__ . '/core/core.php';
if ($jsonRequest) { ini_set('display_errors', '0'); ini_set('log_errors', '1'); }

// ==============================================
// INITIALISE ROUTER
// ==============================================

$router = new Router();

// ==============================================
// GROUP A: AUTHENTICATION
// ==============================================


$router->get('login', 'AuthController', 'login');
$router->post('login', 'AuthController', 'authenticate');

$router->get('register', 'AuthController', 'register');
$router->post('register', 'AuthController', 'storeRegistration');

$router->get('forgot_password', 'AuthController', 'forgotPassword');
$router->post('forgot_password', 'AuthController', 'sendResetLink');

$router->get('reset_password', 'AuthController', 'resetPassword');
$router->post('reset_password', 'AuthController', 'processPasswordReset');

$router->post('logout', 'AuthController', 'logout');

// ==============================================
// CUSTOMER ACCOUNT
// ==============================================

$router->get('account', 'AccountController', 'dashboard');

$router->get('account_profile', 'AccountController', 'profile');

$router->get('account_pets', 'AccountController', 'myPets');

$router->get('account_orders', 'AccountController', 'orders');

$router->get('account_order_details', 'AccountController', 'orderDetails');

$router->get('account_appointments', 'AccountController', 'appointments');

$router->get('account_training', 'AccountController', 'training');

$router->get('account_pharmacy', 'AccountController', 'pharmacy');

$router->get('account_pet_inquiries', 'AccountController', 'petInquiries');

$router->get('account_notifications', 'AccountController', 'notifications');

$router->get('account_addresses', 'AccountController', 'addresses');
$router->post('account_change_address', 'AccountController', 'changeAddress');

$router->get('account_security', 'AccountController', 'security');

$router->post('update_profile', 'AccountController', 'updateProfile');

$router->post('update_profile_image', 'AccountController', 'updateProfileImage');

$router->post('remove_profile_image', 'AccountController', 'removeProfileImage');

$router->post('change_password', 'AccountController', 'changePassword');

$router->post('notification_action', 'AccountController', 'notificationAction');

// ==============================================
// GROUP B: HOMEPAGE AND ABOUT
// ==============================================

$router->get('home', 'HomeController', 'index');

$router->get('about', 'AboutController', 'index');

$router->get('team', 'AboutController', 'team');

// ==============================================
// SHOP AND PRODUCT CATALOGUE
// ==============================================

$router->get('shop', 'ShopController', 'index');

$router->get('shop_search', 'ShopController', 'search');

$router->get('product_details', 'ProductController', 'details');

$router->get('product_variant', 'ProductController', 'variant');

// ==============================================
// GROUP C: SHOPPING CART
// ==============================================

$router->get('cart', 'CartController', 'index');

$router->get('cart_summary', 'CartController', 'summary');

$router->post('cart_add', 'CartController', 'add');

$router->post('cart_update', 'CartController', 'update');

$router->post('cart_remove', 'CartController', 'remove');

$router->post('cart_clear', 'CartController', 'clear');

$router->post('apply_coupon', 'CartController', 'applyCoupon');

$router->post('remove_coupon', 'CartController', 'removeCoupon');

// ==============================================
// WISHLIST
// ==============================================

$router->get('wishlist', 'WishlistController', 'index');

$router->post('wishlist_toggle', 'WishlistController', 'toggle');

$router->post('wishlist_remove', 'WishlistController', 'remove');

$router->post('wishlist_clear', 'WishlistController', 'clear');

$router->post('wishlist_to_cart', 'WishlistController', 'moveToCart');

// ==============================================
// CHECKOUT
// ==============================================

$router->get('checkout', 'CheckoutController', 'index');

$router->post('place_order', 'CheckoutController', 'placeOrder');

// ==============================================
// PAYSTACK PAYMENT
// ==============================================

$router->get('payment_verify', 'CheckoutController', 'verifyPayment');

$router->post('retry_payment', 'CheckoutController', 'retryPayment');

$router->post('payment_webhook', 'CheckoutController', 'webhook');

// ==============================================
// ORDERS AND TRACKING
// ==============================================

$router->get('order_confirmation', 'OrderController', 'confirmation');

$router->get('track_order', 'OrderController', 'track');

$router->post('cancel_order', 'OrderController', 'cancel');

// ==============================================
// GROUP D: SERVICES
// ==============================================

$router->get('services', 'ServiceController', 'index');

$router->get('service_details', 'ServiceController', 'details');

$router->get('service_availability', 'ServiceController', 'availability');

// ==============================================
// APPOINTMENTS
// ==============================================

$router->get('appointments', 'AppointmentController', 'index');

$router->get('appointment_details', 'AppointmentController', 'details');

$router->post('book_appointment', 'AppointmentController', 'book');

$router->post('reschedule_appointment', 'AppointmentController', 'reschedule');

$router->post('cancel_appointment', 'AppointmentController', 'cancel');

// ==============================================
// TRAINING AND PET CARE EDUCATION
// ==============================================

$router->get('training', 'TrainingController', 'index');

$router->get('training_details', 'TrainingController', 'details');

$router->get('my_training', 'TrainingController', 'myTraining');

$router->get('enrollment_details', 'TrainingController', 'enrollmentDetails');

$router->get('pet_care_tip', 'TrainingController', 'tip');

$router->post('training_enroll', 'TrainingController', 'enroll');

$router->post('training_cancel', 'TrainingController', 'cancel');

// ==============================================
// GROUP E: PET LISTINGS AND ENQUIRIES
// ==============================================

$router->get('pets', 'PetController', 'index');

$router->get('pet_details', 'PetController', 'details');

$router->get('my_pet_inquiries', 'PetController', 'myInquiries');

$router->get('pet_inquiry_details', 'PetController', 'inquiryDetails');

$router->post('pet_inquiry', 'PetController', 'inquire');

// ==============================================
// CUSTOMER PET PROFILES
// ==============================================

$router->get('pet_profiles', 'PetController', 'profiles');

$router->get('pet_profile_details', 'PetController', 'profileDetails');

$router->post('create_pet_profile', 'PetController', 'createProfile');

$router->post('update_pet_profile', 'PetController', 'updateProfile');

$router->post('update_pet_photo', 'PetController', 'updateProfilePhoto');

$router->post('delete_pet_profile', 'PetController', 'deleteProfile');

// ==============================================
// PHARMACY
// ==============================================

$router->get('pharmacy', 'PharmacyController', 'index');

$router->get('pharmacy_details', 'PharmacyController', 'details');

$router->get('pharmacy_search', 'PharmacyController', 'search');

$router->get('my_pharmacy_requests', 'PharmacyController', 'myRequests');

$router->get('pharmacy_request_details', 'PharmacyController', 'requestDetails');

$router->post('pharmacy_request', 'PharmacyController', 'requestApproval');

// ==============================================
// GROUP F: CUSTOMER REVIEWS
// ==============================================

$router->get('reviews', 'ReviewController', 'index');

$router->post('submit_review', 'ReviewController', 'submit');

$router->post('update_review', 'ReviewController', 'update');

$router->post('delete_review', 'ReviewController', 'delete');

// ==============================================
// GALLERY AND COMMUNITY
// ==============================================

$router->get('community', 'CommunityController', 'index');

$router->get('gallery', 'CommunityController', 'gallery');

$router->get('gallery_search', 'CommunityController', 'search');

$router->post('join_community', 'CommunityController', 'submit');

// ==============================================
// FREQUENTLY ASKED QUESTIONS
// ==============================================

$router->get('faq', 'FaqController', 'index');

$router->get('faq_search', 'FaqController', 'search');

// ==============================================
// CONTACT AND CUSTOMER SUPPORT
// ==============================================

$router->get('contact', 'ContactController', 'index');

$router->get('ask_our_team', 'ContactController', 'askOurTeam');

$router->post('submit_contact', 'ContactController', 'submit');

// ==============================================
// GROUP G: HELP CENTRE
// ==============================================

$router->get('help_centre', 'HelpCentreController', 'index');

// ==============================================
// ADMINISTRATIVE DASHBOARD
// ==============================================

$router->get('admin', 'AdminController', 'index');

$router->get('admin_prescription', 'AdminController', 'prescription');

$router->get('admin_data', 'AdminController', 'data');

$router->post('admin_operation', 'AdminController', 'operation');

$router->post('admin_notification', 'AdminController', 'notification');

// ==============================================
// GROUP H: PROMOTIONS AND HOLIDAY DEALS
// ==============================================

$router->get('holiday_deals', 'PromotionController', 'index');

$router->get('promotion_details', 'PromotionController', 'details');

$router->get('active_promotions', 'PromotionController', 'active');

// ==============================================
// APPLICATION MAINTENANCE MODE
// ==============================================

try {

    $content = new ContentClass();

    $maintenanceMode = $content->settingEnabled(
        'maintenance_mode'
    );

    $requestedPage = $_GET['page'] ?? 'home';

    if (!is_string($requestedPage)) {

        http_response_code(400);

        exit('Invalid page request.');
    }

    if ($maintenanceMode) {

        // Preserve payment webhooks and staff
        // access during maintenance.

        $allowedPages = [
            'login',
            'logout',
            'payment_webhook',
            'payment_verify'
        ];

        $isStaff =
            Auth::validateSession() &&
            Auth::isStaff();

        if (
            !$isStaff &&
            !in_array(
                $requestedPage,
                $allowedPages,
                true
            )
        ) {

            http_response_code(503);

            header('Retry-After: 3600');

            exit(
                'brandenpets is currently undergoing '
                . 'scheduled maintenance. '
                . 'Please check back later.'
            );
        }
    }

    // ==========================================
    // DISPATCH INCOMING REQUEST
    // ==========================================

    $router->dispatch();

} catch (Throwable $e) {

    error_log(
        'brandenpets application error: '
        . $e->getMessage()
    );

    http_response_code(500);

    if ($jsonRequest) {
        if (ob_get_level()) { ob_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'An unexpected application error occurred. Please try again later.']);
    } else {
        echo 'An unexpected application error occurred. Please try again later.';
    }
}