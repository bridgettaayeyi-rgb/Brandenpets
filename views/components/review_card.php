
<?php
/**
 * =========================================================
 * brandenpets
 * REUSABLE CUSTOMER REVIEW CARD
 *
 * Required variable:
 * $review
 * =========================================================
 */

if (
    !isset($review) ||
    !is_array($review) ||
    empty($review['id'])
) {
    return;
}


/* =========================================================
   01. REVIEW MODERATION

   Never display explicitly unapproved reviews.
========================================================= */

if (
    isset($review['status']) &&
    $review['status'] !== 'approved'
) {
    return;
}

if (
    isset($review['is_approved']) &&
    (int) $review['is_approved'] !== 1
) {
    return;
}


/* =========================================================
   02. REVIEW INFORMATION
========================================================= */

$reviewId = (int) $review['id'];

$reviewTitle = trim(
    strip_tags(
        (string) ($review['title'] ?? '')
    )
);

$reviewComment = trim(
    strip_tags(
        (string) (
            $review['comment']
            ?? $review['review_text']
            ?? $review['content']
            ?? ''
        )
    )
);

$reviewRating = (int) (
    $review['rating'] ?? 0
);

if (
    $reviewRating < 1 ||
    $reviewRating > 5
) {
    return;
}

if ($reviewComment === '') {
    return;
}


/* =========================================================
   03. CUSTOMER INFORMATION
========================================================= */

$reviewCustomerName = trim(
    (string) (
        $review['customer_name']
        ?? $review['user_name']
        ?? $review['name']
        ?? ''
    )
);

if ($reviewCustomerName === '') {
    $reviewCustomerName = 'brandenpets Customer';
}


/*
 * Display the customer's first name and last initial
 * rather than unnecessarily exposing their full name.
 */

$reviewNameParts = preg_split(
    '/\s+/u',
    $reviewCustomerName,
    -1,
    PREG_SPLIT_NO_EMPTY
);

$reviewDisplayName = $reviewCustomerName;

$reviewInitials = '';

if (!empty($reviewNameParts)) {

    $reviewFirstName = $reviewNameParts[0];

    $reviewInitials = mb_strtoupper(
        mb_substr($reviewFirstName, 0, 1)
    );

    if (count($reviewNameParts) > 1) {

        $reviewLastName = end($reviewNameParts);

        $reviewLastInitial = mb_strtoupper(
            mb_substr($reviewLastName, 0, 1)
        );

        $reviewDisplayName =
            $reviewFirstName .
            ' ' .
            $reviewLastInitial .
            '.';

        $reviewInitials .= $reviewLastInitial;

    } else {

        $reviewDisplayName = $reviewFirstName;

    }
}

if ($reviewInitials === '') {
    $reviewInitials = 'P';
}


/* =========================================================
   04. REVIEW CATEGORY
========================================================= */

$reviewType = strtolower(
    (string) (
        $review['review_type'] ?? 'business'
    )
);

$reviewTypeLabel = match ($reviewType) {
    'product' => 'Product Review',
    'service' => 'Service Experience',
    'business' => 'Store Experience',
    default => 'Customer Review'
};

$reviewSubject = '';

if ($reviewType === 'product') {

    $reviewSubject = trim(
        (string) ($review['product_name'] ?? '')
    );

} elseif ($reviewType === 'service') {

    $reviewSubject = trim(
        (string) ($review['service_name'] ?? '')
    );

}


/* =========================================================
   05. VERIFIED CUSTOMER STATUS

   Only display verification when explicitly supplied
   by the backend.
========================================================= */

$reviewIsVerifiedPurchase =
    $reviewType === 'product' &&
    (int) (
        $review['is_verified_purchase'] ?? 0
    ) === 1;

$reviewIsVerifiedService =
    $reviewType === 'service' &&
    (int) (
        $review['is_verified_service'] ?? 0
    ) === 1;


/* =========================================================
   06. REVIEW DATE
========================================================= */

$reviewDateLabel = '';

$reviewDateAttribute = '';

if (!empty($review['created_at'])) {

    try {

        $reviewDate = new DateTimeImmutable(
            $review['created_at']
        );

        $reviewDateLabel =
            $reviewDate->format('d M Y');

        $reviewDateAttribute =
            $reviewDate->format('Y-m-d');

    } catch (Throwable $exception) {

        $reviewDateLabel = '';

    }
}


/* =========================================================
   07. CUSTOMER PROFILE IMAGE
========================================================= */

$reviewAvatar = '';

$reviewAvatarPath =
    $review['profile_image']
    ?? $review['customer_image']
    ?? '';

if (is_string($reviewAvatarPath)) {

    $reviewAvatarPath = trim($reviewAvatarPath);

    if (
        $reviewAvatarPath !== '' &&
        strpos($reviewAvatarPath, '..') === false &&
        strpos($reviewAvatarPath, '\\') === false &&
        strpos($reviewAvatarPath, '//') !== 0 &&
        !preg_match(
            '/[\x00-\x1F\x7F]/',
            $reviewAvatarPath
        )
    ) {

        if (
            filter_var(
                $reviewAvatarPath,
                FILTER_VALIDATE_URL
            )
        ) {

            $reviewAvatarScheme = strtolower(
                parse_url(
                    $reviewAvatarPath,
                    PHP_URL_SCHEME
                ) ?? ''
            );

            if (
                in_array(
                    $reviewAvatarScheme,
                    ['http', 'https'],
                    true
                )
            ) {

                $reviewAvatar = $reviewAvatarPath;

            }

        } elseif (
            strpos($reviewAvatarPath, 'uploads/') === 0 ||
            strpos($reviewAvatarPath, 'assets/') === 0
        ) {

            $reviewAvatar =
                BASE_URL . '/' . $reviewAvatarPath;

        } else {

            $reviewAvatar = asset(
                ltrim($reviewAvatarPath, '/')
            );

        }
    }
}


/* =========================================================
   08. LONG REVIEW HANDLING

   Keep cards compact while allowing customers
   to expand longer testimonials.
========================================================= */

$reviewIsLong =
    mb_strlen($reviewComment) > 220;

$reviewExcerpt = $reviewIsLong
    ? mb_substr($reviewComment, 0, 217) . '...'
    : $reviewComment;

?>


<article
    class="review-card"
    data-review-card
    data-review-id="<?= $reviewId ?>"
    data-review-rating="<?= $reviewRating ?>"
    data-review-type="<?= e($reviewType) ?>"
>

    <!-- =============================================
         STAR RATING AND QUOTATION ICON
    ============================================== -->

    <div class="review-card__header">

        <div
            class="review-card__stars"
            aria-label="<?= $reviewRating ?> out of 5 stars"
        >

            <?php for ($star = 1; $star <= 5; $star++): ?>

                <svg
                    viewBox="0 0 24 24"
                    width="19"
                    height="19"
                    class="<?= $star <= $reviewRating
                        ? 'is-filled'
                        : '' ?>"
                    fill="currentColor"
                    aria-hidden="true"
                >

                    <path d="
                        M12 2
                        l3.1 6.3
                        6.9 1
                        -5 4.9
                        1.2 6.9
                        L12 17.8
                        l-6.2 3.3
                        1.2-6.9
                        -5-4.9
                        6.9-1Z
                    "/>

                </svg>

            <?php endfor; ?>

        </div>


        <span
            class="review-card__quote-icon"
            aria-hidden="true"
        >

            <svg
                viewBox="0 0 48 48"
                width="43"
                height="43"
                fill="currentColor"
            >

                <path d="
                    M20 9
                    C10 12 5 19 5 29
                    V38 H20 V23 H12
                    C13 18 16 15 22 13Z

                    M42 9
                    C32 12 27 19 27 29
                    V38 H42 V23 H34
                    C35 18 38 15 44 13Z
                "/>

            </svg>

        </span>

    </div>


    <!-- =============================================
         REVIEW CONTENT
    ============================================== -->

    <div class="review-card__content">

        <?php if ($reviewTitle !== ''): ?>

            <h3 class="review-card__title">

                <?= e($reviewTitle) ?>

            </h3>

        <?php endif; ?>


        <?php if ($reviewIsLong): ?>

            <details class="review-card__expand">

                <summary>

                    <span class="review-card__excerpt">

                        &ldquo;<?= e($reviewExcerpt) ?>&rdquo;

                    </span>

                    <span class="review-card__read-more">
                        Read full review
                    </span>

                    <span class="review-card__read-less">
                        Show less
                    </span>

                </summary>

                <blockquote class="review-card__comment">

                    &ldquo;<?= e($reviewComment) ?>&rdquo;

                </blockquote>

            </details>

        <?php else: ?>

            <blockquote class="review-card__comment">

                &ldquo;<?= e($reviewComment) ?>&rdquo;

            </blockquote>

        <?php endif; ?>

    </div>


    <!-- =============================================
         REVIEW CATEGORY
    ============================================== -->

    <div class="review-card__subject">

        <span class="review-card__type">

            <?= e($reviewTypeLabel) ?>

        </span>

        <?php if ($reviewSubject !== ''): ?>

            <span
                class="review-card__subject-dot"
                aria-hidden="true"
            >
                &bull;
            </span>

            <span class="review-card__subject-name">

                <?= e($reviewSubject) ?>

            </span>

        <?php endif; ?>

    </div>


    <!-- =============================================
         CUSTOMER IDENTITY
    ============================================== -->

    <div class="review-card__footer">

        <div class="review-card__customer">

            <span
                class="review-card__avatar"
                aria-hidden="true"
            >

                <span class="review-card__initials">

                    <?= e($reviewInitials) ?>

                </span>

                <?php if ($reviewAvatar !== ''): ?>

                    <img
                        src="<?= e($reviewAvatar) ?>"
                        alt=""
                        width="52"
                        height="52"
                        loading="lazy"
                        decoding="async"
                        data-review-avatar
                    >

                <?php endif; ?>

            </span>


            <div class="review-card__customer-details">

                <span class="review-card__customer-name">

                    <?= e($reviewDisplayName) ?>

                </span>


                <?php if (
                    $reviewIsVerifiedPurchase ||
                    $reviewIsVerifiedService
                ): ?>

                    <span class="review-card__verified">

                        <svg
                            viewBox="0 0 24 24"
                            width="15"
                            height="15"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m8 12 3 3 5-6"/>
                        </svg>

                        <?= $reviewIsVerifiedPurchase
                            ? 'Verified Purchase'
                            : 'Verified Service' ?>

                    </span>

                <?php else: ?>

                    <span class="review-card__customer-label">
                        Customer
                    </span>

                <?php endif; ?>

            </div>

        </div>


        <?php if ($reviewDateLabel !== ''): ?>

            <time
                class="review-card__date"
                datetime="<?= e($reviewDateAttribute) ?>"
            >

                <?= e($reviewDateLabel) ?>

            </time>

        <?php endif; ?>

    </div>

</article>
