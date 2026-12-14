<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I specified a booking flow tied to customer pet profiles, so that each booking is linked to a
 * specific pet and the clinic knows exactly which animal the appointment is for. I also wanted
 * customers to see a confirmation after booking, so that they know the booking went through and
 * do not submit it a second time out of uncertainty.
 *
 * Code structure and execution:
 * I structured the booking flow so that a customer chooses one of their own pet profiles and
 * submits a booking for it, which keeps the booking data accurate and tied to the right
 * customer. I made the flow end in a confirmation, so that the customer gets clear feedback
 * on the outcome of their request.
 *
 * AI assistance:
 * I used AI to restrict the booking routes to customers, so that only logged-in customers can
 * create bookings and other users cannot reach them. I also used it to add the browser
 * confirmation view alongside the JSON response, so that the same booking action works both for
 * scripted requests and for customers using the site in their browser.
 */

class AppointmentController extends BaseController
{
    // ========================================
    // AUTHENTICATION AND SUBMISSION SECURITY
    // ========================================

    private function submission()
    {
        Auth::requireCustomer();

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
    // APPOINTMENT BOOKING PAGE
    // ========================================

    public function index()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $services = new ServiceClass();
        $pets = new PetProfileClass();
        $content = new ContentClass();

        $serviceId = filter_var(
            $_GET['service_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $selectedService = null;
        $availability = [];

        if ($serviceId) {
            $selectedService = $services->findPublic(
                $serviceId
            );

            if (!$selectedService) {
                http_response_code(404);
                exit('Service unavailable.');
            }

            $availability = $services->getAvailability(
                $serviceId
            );
        }

        $this->view('pages/appointments', [
            'pageTitle' => 'Book an Appointment',

            'services' =>
                $services->getServices([], 100, 0),

            'selectedService' => $selectedService,

            'selectedServiceId' =>
                $selectedService['id'] ?? null,

            'availability' => $availability,

            'pets' =>
                $pets->getByUser(Auth::id()),

            'isLoggedIn' => true,

            'bookingRoute' => 'book_appointment',

            'availabilityRoute' =>
                'service_availability',

            'historyRoute' =>
                'account_appointments',

            'confirmationTime' =>
                $content->getSetting(
                    'appointment_confirmation_time'
                ),

            'pageContent' =>
                $content->getPageContent('appointments'),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // SUBMIT APPOINTMENT BOOKING
    // ========================================

    public function book()
    {
        $userId = $this->submission();

        $action = new BookingAction();

        $this->respond(
            $action->book($userId, $_POST)
        );
    }

    // ========================================
    // APPOINTMENT HISTORY
    // ========================================

    public function history()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $params = [
            'page' => 'account_appointments'
        ];

        $status = $_GET['status'] ?? '';

        $allowedStatuses = [
            'pending',
            'confirmed',
            'reschedule_requested',
            'completed',
            'cancelled',
            'declined',
            'no_show'
        ];

        if (
            is_string($status) &&
            in_array($status, $allowedStatuses, true)
        ) {
            $params['status'] = $status;
        }

        $page = filter_var(
            $_GET['p'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($page && $page > 1) {
            $params['p'] = $page;
        }

        $this->redirect(
            '?' . http_build_query($params)
        );
    }

    // ========================================
    // INDIVIDUAL APPOINTMENT DETAILS
    // ========================================

    public function details()
    {
        Auth::requireCustomer();

        header('Cache-Control: no-store');

        $appointmentId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$appointmentId) {
            $this->json([
                'success' => false,
                'message' => 'Appointment not found.'
            ], 404);

            return;
        }

        $appointments = new AppointmentClass();

        $appointment =
            $appointments->findCustomerAppointment(
                Auth::id(),
                $appointmentId
            );

        if (!$appointment) {
            $this->json([
                'success' => false,
                'message' => 'Appointment not found.'
            ], 404);

            return;
        }

        // Expose customer-facing information only.

        $allowedFields = [
            'id',
            'appointment_number',
            'service_id',
            'service_name',
            'pet_profile_id',
            'pet_name',
            'preferred_date',
            'preferred_time',
            'confirmed_date',
            'confirmed_time',
            'confirmed_duration_minutes',
            'quoted_price',
            'final_price',
            'customer_notes',
            'cancellation_reason',
            'status',
            'created_at',
            'confirmed_at',
            'completed_at'
        ];

        $publicAppointment = array_intersect_key(
            $appointment,
            array_flip($allowedFields)
        );

        if (!expectsJson()) {
            $this->view('pages/appointment_confirmation', [
                'pageTitle' => 'Appointment Request',
                'appointment' => $publicAppointment
            ]);
            return;
        }

        $this->json([
            'success' => true,
            'appointment' => $publicAppointment
        ]);
    }

    // ========================================
    // REQUEST APPOINTMENT RESCHEDULING
    // ========================================

    public function reschedule()
    {
        $userId = $this->submission();

        $action = new BookingAction();

        $this->respond(
            $action->reschedule($userId, $_POST)
        );
    }

    // ========================================
    // CANCEL APPOINTMENT
    // ========================================

    public function cancel()
    {
        $userId = $this->submission();

        $action = new BookingAction();

        $this->respond(
            $action->cancel($userId, $_POST)
        );
    }
}