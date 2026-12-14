<?php
class ReviewAction
{
    private $reviews;
    private $users;
    private $products;
    private $services;
    private $uploads;
    private $notifications;

    public function __construct()
    {
        $this->reviews = new ReviewClass();
        $this->users = new UserClass();
        $this->products = new ProductClass();
        $this->services = new ServiceClass();
        $this->uploads = new UploadClass();
        $this->notifications =
            new NotificationServiceClass();
    }

    // ==========================================
    // GENERAL HELPERS
    // ==========================================

    private function failure($message, $errors = [])
    {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];
    }

    private function positiveInteger($value)
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return null;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $result === false
            ? null
            : $result;
    }

    private function activeCustomer($userId)
    {
        $user = $this->users->findById($userId);

        return $user &&
            $user['status'] === 'active' &&
            $user['role'] === 'customer';
    }

    // ==========================================
    // VALIDATE REVIEW CONTENT
    // ==========================================

    private function validateContent($data)
    {
        $errors = [];

        $rating = $this->positiveInteger(
            $data['rating'] ?? null
        );

        $title = is_string($data['title'] ?? '')
            ? trim($data['title'] ?? '')
            : '';

        $reviewText = is_string(
            $data['review_text'] ?? ''
        )
            ? trim($data['review_text'] ?? '')
            : '';

        if (
            $rating === null ||
            $rating > 5
        ) {
            $errors['rating'] =
                'Select a rating between 1 and 5.';
        }

        if (mb_strlen($title) > 150) {
            $errors['title'] =
                'The title cannot exceed 150 characters.';
        }

        if (
            mb_strlen($reviewText) < 10 ||
            mb_strlen($reviewText) > 2000
        ) {
            $errors['review_text'] =
                'Your review must contain 10 to 2000 characters.';
        }

        return [
            'errors' => $errors,

            'data' => [
                'rating' => $rating,
                'title' => $title !== ''
                    ? $title
                    : null,
                'review_text' => $reviewText
            ]
        ];
    }

    // ==========================================
    // VALIDATE REVIEW TARGET
    // ==========================================

    private function validateTarget($data)
    {
        $type = $data['review_type'] ?? 'business';

        if (!in_array(
            $type,
            ['business', 'product', 'service'],
            true
        )) {
            return $this->failure(
                'Invalid review type.'
            );
        }

        $target = [
            'review_type' => $type,
            'product_id' => null,
            'service_id' => null,
            'order_id' => null,
            'appointment_id' => null
        ];

        // Product review

        if ($type === 'product') {

            $productId = $this->positiveInteger(
                $data['product_id'] ?? null
            );

            if (!$productId) {
                return $this->failure(
                    'Select a valid product.'
                );
            }

            $product = $this->products->findById(
                $productId
            );

            if (
                !$product ||
                $product['status'] !== 'active'
            ) {
                return $this->failure(
                    'This product is unavailable.'
                );
            }

            $target['product_id'] = $productId;

            if (
                isset($data['order_id']) &&
                $data['order_id'] !== ''
            ) {
                $orderId = $this->positiveInteger(
                    $data['order_id']
                );

                if (!$orderId) {
                    return $this->failure(
                        'Invalid order reference.'
                    );
                }

                $target['order_id'] = $orderId;
            }
        }

        // Service review

        if ($type === 'service') {

            $serviceId = $this->positiveInteger(
                $data['service_id'] ?? null
            );

            if (!$serviceId) {
                return $this->failure(
                    'Select a valid service.'
                );
            }

            $service = $this->services->findPublic(
                $serviceId
            );

            if (!$service) {
                return $this->failure(
                    'This service is unavailable.'
                );
            }

            $target['service_id'] = $serviceId;

            if (
                isset($data['appointment_id']) &&
                $data['appointment_id'] !== ''
            ) {
                $appointmentId =
                    $this->positiveInteger(
                        $data['appointment_id']
                    );

                if (!$appointmentId) {
                    return $this->failure(
                        'Invalid appointment reference.'
                    );
                }

                $target['appointment_id'] =
                    $appointmentId;
            }
        }

        return [
            'success' => true,
            'data' => $target
        ];
    }

    // ==========================================
    // REVIEW IMAGE UPLOAD
    // ==========================================

    private function uploadImage($files)
    {
        if (
            !isset($files['review_image']) ||
            !$this->uploads->hasFile(
                $files['review_image']
            )
        ) {
            return null;
        }

        $result = $this->uploads->uploadImage(
            $files['review_image'],
            'reviews'
        );

        if (empty($result['path'])) {
            throw new RuntimeException(
                'Review image upload failed.'
            );
        }

        return $result['path'];
    }

    private function removeImage($path)
    {
        if (!$path) {
            return;
        }

        try {
            $this->uploads->deletePublicFile($path);

        } catch (Throwable $e) {
            error_log(
                'Review image cleanup failed.'
            );
        }
    }

    // ==========================================
    // NOTIFY STAFF FOR MODERATION
    // ==========================================

    private function notifyModerators($reviewId)
    {
        try {
            $this->notifications->notifyStaff(
                'Review awaiting moderation',
                'A customer review requires your attention.',
                'general',
                $reviewId,
                'manage_reviews'
            );

        } catch (Throwable $e) {
            error_log(
                'Review moderation notification failed.'
            );
        }
    }

    // ==========================================
    // SUBMIT NEW REVIEW
    // ==========================================

    public function submit(
        $userId,
        $data,
        $files = []
    ) {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active customer account is required.'
            );
        }

        $content = $this->validateContent($data);

        if (!empty($content['errors'])) {
            return $this->failure(
                'Please correct the review information.',
                $content['errors']
            );
        }

        $target = $this->validateTarget($data);

        if (!$target['success']) {
            return $target;
        }

        $image = null;

        try {
            $image = $this->uploadImage($files);

            $reviewData = array_merge(
                $content['data'],
                $target['data'],
                ['image' => $image]
            );

            // ReviewClass must independently verify
            // purchase and appointment references.
            // New reviews must default to pending.

            $reviewId = $this->reviews->create(
                $userId,
                $reviewData
            );

            if (!$reviewId) {
                throw new RuntimeException(
                    'Review could not be created.'
                );
            }

        } catch (Throwable $e) {

            $this->removeImage($image);

            error_log('Review submission failed.');

            return $this->failure(
                'Unable to submit your review. '
                . 'Please check your information or '
                . 'whether you have already submitted a review.'
            );
        }

        $this->notifyModerators($reviewId);

        return [
            'success' => true,
            'review_id' => $reviewId,
            'status' => 'pending',
            'message' =>
                'Thank you for sharing your experience! '
                . 'Your review is awaiting moderation.'
        ];
    }

    // ==========================================
    // UPDATE EXISTING REVIEW
    // ==========================================

    public function update(
        $userId,
        $data,
        $files = []
    ) {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active customer account is required.'
            );
        }

        $reviewId = $this->positiveInteger(
            $data['review_id'] ?? null
        );

        if (!$reviewId) {
            return $this->failure(
                'Invalid review reference.'
            );
        }

        $review = $this->reviews->findById(
            $reviewId
        );

        if (
            !$review ||
            (int) $review['user_id'] !== (int) $userId
        ) {
            return $this->failure(
                'Review not found.'
            );
        }

        $content = $this->validateContent($data);

        if (!empty($content['errors'])) {
            return $this->failure(
                'Please correct the review information.',
                $content['errors']
            );
        }

        $oldImage = $review['image'] ?? null;
        $newImage = null;

        $removeExisting =
            ($data['remove_image'] ?? '') === '1';

        try {
            $newImage = $this->uploadImage($files);

            $image = $oldImage;

            if ($removeExisting) {
                $image = null;
            }

            if ($newImage !== null) {
                $image = $newImage;
            }

            $reviewData = $content['data'];

            $reviewData['image'] = $image;

            // Review type and original target cannot
            // be changed through this operation.
            // ReviewClass resets moderation status.

            $updated = $this->reviews->update(
                $userId,
                $reviewId,
                $reviewData
            );

            if (!$updated) {
                $this->removeImage($newImage);

                return $this->failure(
                    'No review changes were saved.'
                );
            }

        } catch (Throwable $e) {

            $this->removeImage($newImage);

            error_log('Review update failed.');

            return $this->failure(
                'Unable to update your review.'
            );
        }

        if (
            $oldImage &&
            $oldImage !== $image
        ) {
            $this->removeImage($oldImage);
        }

        $this->notifyModerators($reviewId);

        return [
            'success' => true,
            'review_id' => $reviewId,
            'status' => 'pending',
            'message' =>
                'Your review has been updated '
                . 'and submitted for moderation.'
        ];
    }

    // ==========================================
    // DELETE PERSONAL REVIEW
    // ==========================================

    public function delete($userId, $data)
    {
        if (!$this->activeCustomer($userId)) {
            return $this->failure(
                'An active customer account is required.'
            );
        }

        $reviewId = $this->positiveInteger(
            $data['review_id'] ?? null
        );

        if (!$reviewId) {
            return $this->failure(
                'Invalid review reference.'
            );
        }

        $review = $this->reviews->findById(
            $reviewId
        );

        if (
            !$review ||
            (int) $review['user_id'] !== (int) $userId
        ) {
            return $this->failure(
                'Review not found.'
            );
        }

        try {
            $deleted =
                $this->reviews->deleteByCustomer(
                    $userId,
                    $reviewId
                );

            if (!$deleted) {
                return $this->failure(
                    'Unable to delete your review.'
                );
            }

        } catch (Throwable $e) {

            error_log('Review deletion failed.');

            return $this->failure(
                'Unable to delete your review.'
            );
        }

        $this->removeImage(
            $review['image'] ?? null
        );

        return [
            'success' => true,
            'message' =>
                'Your review has been deleted successfully.'
        ];
    }
}