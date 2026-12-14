-- Import into the database selected in the hosting control panel or MySQL client.
-- The schema and seed inserts preserve existing tables and records.
-- The original archive had two identical full schema files and a duplicate demo seed.

-- ==========================================
-- 1. USERS
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    phone VARCHAR(30),
    password VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255),

    role ENUM(
        'customer',
        'staff',
        'admin',
        'super_admin'
    ) NOT NULL DEFAULT 'customer',

    status ENUM(
        'active',
        'suspended',
        'inactive'
    ) NOT NULL DEFAULT 'active',

    email_verified_at DATETIME DEFAULT NULL,
    last_login DATETIME DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- 2. PASSWORD RESETS
-- ==========================================

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 3. STAFF PERMISSIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS staff_permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    permission VARCHAR(100) NOT NULL,

    UNIQUE (user_id, permission),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 4. CUSTOMER ADDRESSES
-- ==========================================

CREATE TABLE IF NOT EXISTS addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    region VARCHAR(100),
    digital_address VARCHAR(30),
    country VARCHAR(100) DEFAULT 'Ghana',
    delivery_notes TEXT,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 5. CUSTOMER PET PROFILES
-- ==========================================

CREATE TABLE IF NOT EXISTS pet_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    species VARCHAR(80) NOT NULL,
    breed VARCHAR(100),
    date_of_birth DATE,
    estimated_age_months INT UNSIGNED,

    sex ENUM(
        'male',
        'female',
        'unknown'
    ) DEFAULT 'unknown',

    weight DECIMAL(6,2),
    photo VARCHAR(255),
    allergies TEXT,
    care_notes TEXT,
    vaccination_status VARCHAR(100),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
-- ==========================================
-- 6. PRODUCT CATEGORIES
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (parent_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 7. PRODUCTS
-- ==========================================

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    sku VARCHAR(100) NOT NULL UNIQUE,
    brand VARCHAR(100),
    description TEXT,
    short_description VARCHAR(500),
    price DECIMAL(12,2) UNSIGNED NOT NULL,
    sale_price DECIMAL(12,2) UNSIGNED DEFAULT NULL,
    stock_quantity INT UNSIGNED DEFAULT 0,
    low_stock_threshold INT UNSIGNED DEFAULT 5,
    image VARCHAR(255),
    suitable_for VARCHAR(150),

    product_type ENUM(
        'regular',
        'pharmacy'
    ) DEFAULT 'regular',

    status ENUM(
        'active',
        'inactive',
        'draft'
    ) DEFAULT 'draft',

    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_product_status (status),
    INDEX idx_product_name (name),

    FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ==========================================
-- 8. PRODUCT IMAGES
-- ==========================================

CREATE TABLE IF NOT EXISTS product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(200),
    sort_order INT UNSIGNED DEFAULT 0,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 9. PRODUCT VARIANTS
-- ==========================================

CREATE TABLE IF NOT EXISTS product_variants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    sku VARCHAR(100) NOT NULL UNIQUE,
    variant_name VARCHAR(150) NOT NULL,
    size VARCHAR(80),
    colour VARCHAR(80),
    price DECIMAL(12,2) UNSIGNED NOT NULL,
    stock_quantity INT UNSIGNED DEFAULT 0,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,

    UNIQUE (product_id, id),

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 10. SHOPPING CARTS
-- ==========================================

CREATE TABLE IF NOT EXISTS carts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 11. CART ITEMS
-- ==========================================

CREATE TABLE IF NOT EXISTS cart_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED DEFAULT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (cart_id)
        REFERENCES carts(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id, variant_id)
        REFERENCES product_variants(product_id, id)
        ON DELETE CASCADE,

    CHECK (quantity > 0)
) ENGINE=InnoDB;


-- ==========================================
-- 12. WISHLISTS
-- ==========================================

CREATE TABLE IF NOT EXISTS wishlists (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE (user_id, product_id),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
-- ==========================================
-- 13. PROMOTIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    coupon_code VARCHAR(80) UNIQUE,

    discount_type ENUM(
        'percentage',
        'fixed'
    ) NOT NULL,

    discount_value DECIMAL(12,2) UNSIGNED NOT NULL,
    minimum_order DECIMAL(12,2) UNSIGNED DEFAULT 0,
    maximum_discount DECIMAL(12,2) UNSIGNED,
    usage_limit INT UNSIGNED,
    per_user_limit INT UNSIGNED DEFAULT 1,
    banner_image VARCHAR(255),
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    is_holiday_deal BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- 14. PROMOTION PRODUCTS
-- ==========================================

CREATE TABLE IF NOT EXISTS promotion_products (
    promotion_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,

    PRIMARY KEY (promotion_id, product_id),

    FOREIGN KEY (promotion_id)
        REFERENCES promotions(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 15. ORDERS
-- ==========================================

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    promotion_id INT UNSIGNED DEFAULT NULL,

    subtotal DECIMAL(12,2) UNSIGNED NOT NULL,
    discount DECIMAL(12,2) UNSIGNED DEFAULT 0,
    delivery_fee DECIMAL(12,2) UNSIGNED DEFAULT 0,
    total_amount DECIMAL(12,2) UNSIGNED NOT NULL,
    currency CHAR(3) DEFAULT 'GHS',

    order_status ENUM(
        'pending',
        'confirmed',
        'processing',
        'shipped',
        'delivered',
        'cancelled'
    ) DEFAULT 'pending',

    payment_status ENUM(
        'pending',
        'paid',
        'failed',
        'partially_refunded',
        'refunded'
    ) DEFAULT 'pending',

    delivery_method ENUM(
        'delivery',
        'pickup'
    ) DEFAULT 'delivery',

    recipient_name VARCHAR(150),
    recipient_phone VARCHAR(30),
    delivery_address TEXT,
    digital_address VARCHAR(30),
    customer_notes TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_order_status (order_status),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (promotion_id)
        REFERENCES promotions(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 16. ORDER ITEMS
-- ==========================================

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED DEFAULT NULL,
    variant_id INT UNSIGNED DEFAULT NULL,
    product_name VARCHAR(200) NOT NULL,
    variant_name VARCHAR(150),
    sku VARCHAR(100),
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
    total_price DECIMAL(12,2) UNSIGNED NOT NULL,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL,

    FOREIGN KEY (variant_id)
        REFERENCES product_variants(id)
        ON DELETE SET NULL,

    CHECK (quantity > 0)
) ENGINE=InnoDB;


-- ==========================================
-- 17. ORDER STATUS HISTORY
-- ==========================================

CREATE TABLE IF NOT EXISTS order_status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    changed_by INT UNSIGNED DEFAULT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (changed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 18. PAYMENTS
-- ==========================================

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    reference VARCHAR(150) NOT NULL UNIQUE,
    provider VARCHAR(50) DEFAULT 'paystack',
    provider_transaction_id VARCHAR(150) UNIQUE,
    payment_method VARCHAR(50),
    amount DECIMAL(12,2) UNSIGNED NOT NULL,
    currency CHAR(3) DEFAULT 'GHS',

    status ENUM(
        'pending',
        'success',
        'failed',
        'abandoned',
        'refunded'
    ) DEFAULT 'pending',

    verified_at DATETIME,
    paid_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS payment_checkout_sessions (
    payment_id INT UNSIGNED PRIMARY KEY,
    environment ENUM('test', 'live') NOT NULL,
    authorization_url VARCHAR(512) NOT NULL,

    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 19. REFUNDS
-- ==========================================

CREATE TABLE IF NOT EXISTS refunds (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id INT UNSIGNED NOT NULL,
    processed_by INT UNSIGNED DEFAULT NULL,
    refund_reference VARCHAR(150) UNIQUE,
    amount DECIMAL(12,2) UNSIGNED NOT NULL,
    reason TEXT,

    status ENUM(
        'pending',
        'processing',
        'completed',
        'failed'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME,

    FOREIGN KEY (payment_id)
        REFERENCES payments(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (processed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 20. DELIVERIES
-- ==========================================

CREATE TABLE IF NOT EXISTS deliveries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    tracking_number VARCHAR(100) UNIQUE,
    courier_name VARCHAR(100),
    courier_phone VARCHAR(30),
    estimated_delivery DATE,

    status ENUM(
        'pending',
        'dispatched',
        'in_transit',
        'delivered',
        'failed',
        'returned'
    ) DEFAULT 'pending',

    dispatched_at DATETIME,
    delivered_at DATETIME,
    delivery_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- ==========================================
-- 21. COUPON REDEMPTIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS coupon_redemptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    promotion_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    discount_amount DECIMAL(12,2) UNSIGNED NOT NULL,
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (promotion_id)
        REFERENCES promotions(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ==========================================
-- 22. PET LISTINGS
-- ==========================================

CREATE TABLE IF NOT EXISTS pet_listings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    species VARCHAR(80) NOT NULL,
    breed VARCHAR(100),
    date_of_birth DATE,
    age_months INT UNSIGNED,
    sex ENUM('male', 'female', 'unknown')
        DEFAULT 'unknown',
    size VARCHAR(50),
    weight DECIMAL(6,2),
    colour VARCHAR(100),
    price DECIMAL(12,2) UNSIGNED NOT NULL,
    description TEXT,
    temperament TEXT,
    health_information TEXT,
    vaccination_status VARCHAR(150),
    vaccination_verified BOOLEAN DEFAULT FALSE,
    care_requirements TEXT,
    main_image VARCHAR(255),

    status ENUM(
        'available',
        'reserved',
        'sold',
        'unavailable'
    ) DEFAULT 'available',

    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_pet_status (status),
    INDEX idx_pet_species (species)
) ENGINE=InnoDB;


-- ==========================================
-- 23. PET LISTING IMAGES
-- ==========================================

CREATE TABLE IF NOT EXISTS pet_listing_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pet_listing_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(200),
    sort_order INT UNSIGNED DEFAULT 0,

    FOREIGN KEY (pet_listing_id)
        REFERENCES pet_listings(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 24. PET INQUIRIES
-- ==========================================

CREATE TABLE IF NOT EXISTS pet_inquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pet_listing_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    phone VARCHAR(30),
    message TEXT NOT NULL,
    admin_response TEXT,
    handled_by INT UNSIGNED DEFAULT NULL,

    status ENUM(
        'pending',
        'responded',
        'approved',
        'declined',
        'closed'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME,

    FOREIGN KEY (pet_listing_id)
        REFERENCES pet_listings(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL,

    FOREIGN KEY (handled_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 25. PHARMACY DETAILS
-- ==========================================

CREATE TABLE IF NOT EXISTS pharmacy_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL UNIQUE,
    active_ingredients TEXT,
    intended_use TEXT,
    suitable_species VARCHAR(200),
    usage_instructions TEXT,
    warnings TEXT,
    contraindications TEXT,
    storage_instructions TEXT,
    manufacturer VARCHAR(150),
    batch_number VARCHAR(100),
    expiry_date DATE,

    sale_restriction ENUM(
        'unrestricted',
        'professional_approval',
        'prescription_required'
    ) NOT NULL DEFAULT 'professional_approval',

    regulatory_reference VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 26. PHARMACY REQUESTS
-- ==========================================

CREATE TABLE IF NOT EXISTS pharmacy_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    pet_profile_id INT UNSIGNED DEFAULT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    prescription_document VARCHAR(255),
    customer_message TEXT,
    reviewer_notes TEXT,
    reviewed_by INT UNSIGNED DEFAULT NULL,

    status ENUM(
        'pending',
        'approved',
        'declined',
        'expired',
        'fulfilled'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME,
    expires_at DATETIME,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (pet_profile_id)
        REFERENCES pet_profiles(id)
        ON DELETE SET NULL,

    FOREIGN KEY (reviewed_by)
        REFERENCES users(id)
        ON DELETE SET NULL,

    CHECK (quantity > 0)
) ENGINE=InnoDB;

-- ==========================================
-- 27. SERVICES
-- ==========================================

CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    category VARCHAR(100),
    short_description VARCHAR(500),
    description TEXT,
    suitable_species VARCHAR(200),
    price DECIMAL(12,2) UNSIGNED,
    duration_minutes INT UNSIGNED,

    price_type ENUM(
        'fixed',
        'starting_from',
        'custom_quote',
        'free'
    ) DEFAULT 'fixed',

    requirements TEXT,
    preparation_instructions TEXT,
    image VARCHAR(255),
    video VARCHAR(255),
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- 28. SERVICE AVAILABILITY
-- ==========================================

CREATE TABLE IF NOT EXISTS service_availability (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED DEFAULT NULL,
    available_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 1,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_service_date (service_id, available_date),

    FOREIGN KEY (service_id)
        REFERENCES services(id)
        ON DELETE CASCADE,

    FOREIGN KEY (staff_id)
        REFERENCES users(id)
        ON DELETE SET NULL,

    CHECK (end_time > start_time),
    CHECK (capacity > 0)
) ENGINE=InnoDB;


-- ==========================================
-- 29. APPOINTMENTS
-- ==========================================

CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    pet_profile_id INT UNSIGNED DEFAULT NULL,
    availability_id INT UNSIGNED DEFAULT NULL,
    assigned_staff_id INT UNSIGNED DEFAULT NULL,

    preferred_date DATE NOT NULL,
    preferred_time TIME,
    confirmed_date DATE,
    confirmed_time TIME,
    confirmed_duration_minutes INT UNSIGNED,

    quoted_price DECIMAL(12,2) UNSIGNED,
    final_price DECIMAL(12,2) UNSIGNED,
    customer_notes TEXT,
    staff_notes TEXT,
    cancellation_reason TEXT,

    status ENUM(
        'pending',
        'confirmed',
        'reschedule_requested',
        'completed',
        'cancelled',
        'declined',
        'no_show'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    confirmed_at DATETIME,
    completed_at DATETIME,

    INDEX idx_appointment_status (status),
    INDEX idx_appointment_date (confirmed_date),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (service_id)
        REFERENCES services(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (pet_profile_id)
        REFERENCES pet_profiles(id)
        ON DELETE SET NULL,

    FOREIGN KEY (availability_id)
        REFERENCES service_availability(id)
        ON DELETE SET NULL,

    FOREIGN KEY (assigned_staff_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 30. TRAINING PROGRAMMES
-- ==========================================

CREATE TABLE IF NOT EXISTS training_programs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    learning_outcomes TEXT,
    requirements TEXT,
    suitable_species VARCHAR(200),
    instructor_id INT UNSIGNED DEFAULT NULL,
    price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
    duration_minutes INT UNSIGNED,
    number_of_sessions INT UNSIGNED DEFAULT 1,

    difficulty ENUM(
        'beginner',
        'intermediate',
        'advanced',
        'all_levels'
    ) DEFAULT 'all_levels',

    mode ENUM(
        'online',
        'in_person',
        'hybrid'
    ) DEFAULT 'in_person',

    location VARCHAR(255),
    image VARCHAR(255),
    capacity INT UNSIGNED,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (instructor_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 31. TRAINING ENROLMENTS
-- ==========================================

CREATE TABLE IF NOT EXISTS training_enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    training_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    pet_profile_id INT UNSIGNED DEFAULT NULL,
    preferred_date DATE,
    confirmed_date DATE,
    confirmed_time TIME,
    meeting_link VARCHAR(500),
    agreed_price DECIMAL(12,2) UNSIGNED,
    customer_notes TEXT,
    admin_notes TEXT,

    status ENUM(
        'pending',
        'confirmed',
        'in_progress',
        'completed',
        'cancelled',
        'declined'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME,

    FOREIGN KEY (training_id)
        REFERENCES training_programs(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (pet_profile_id)
        REFERENCES pet_profiles(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 32. PET CARE TIPS
-- ==========================================

CREATE TABLE IF NOT EXISTS pet_care_tips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    category VARCHAR(100),
    species VARCHAR(100),
    short_description VARCHAR(500),
    content TEXT,
    thumbnail VARCHAR(255),
    video_path VARCHAR(500),
    duration_seconds INT UNSIGNED,
    author_id INT UNSIGNED DEFAULT NULL,
    is_featured BOOLEAN DEFAULT FALSE,
    is_published BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (author_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 33. REVIEWS
-- ==========================================

CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED DEFAULT NULL,
    service_id INT UNSIGNED DEFAULT NULL,
    order_id INT UNSIGNED DEFAULT NULL,
    appointment_id INT UNSIGNED DEFAULT NULL,

    review_type ENUM(
        'business',
        'product',
        'service'
    ) DEFAULT 'business',

    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(150),
    review_text TEXT NOT NULL,
    image VARCHAR(255),
    is_verified BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    admin_response TEXT,
    moderated_by INT UNSIGNED DEFAULT NULL,

    status ENUM(
        'pending',
        'approved',
        'rejected'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_review_status (status),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL,

    FOREIGN KEY (service_id)
        REFERENCES services(id)
        ON DELETE SET NULL,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE SET NULL,

    FOREIGN KEY (appointment_id)
        REFERENCES appointments(id)
        ON DELETE SET NULL,

    FOREIGN KEY (moderated_by)
        REFERENCES users(id)
        ON DELETE SET NULL,

    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;


-- ==========================================
-- 34. GALLERY
-- ==========================================

CREATE TABLE IF NOT EXISTS gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(100),

    media_type ENUM(
        'image',
        'video'
    ) DEFAULT 'image',

    media_path VARCHAR(500) NOT NULL,
    thumbnail VARCHAR(255),
    alt_text VARCHAR(200),
    uploaded_by INT UNSIGNED DEFAULT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_published BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (uploaded_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 35. COMMUNITY SUBMISSIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS community_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    phone VARCHAR(30),
    occupation VARCHAR(100),
    interests TEXT,
    message TEXT,

    submission_type ENUM(
        'membership',
        'collaboration',
        'volunteering',
        'partnership'
    ) DEFAULT 'membership',

    marketing_consent BOOLEAN DEFAULT FALSE,
    admin_notes TEXT,

    status ENUM(
        'pending',
        'accepted',
        'declined',
        'contacted'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 36. FREQUENTLY ASKED QUESTIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    question VARCHAR(500) NOT NULL,
    answer TEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_faq_category (category)
) ENGINE=InnoDB;


-- ==========================================
-- 37. CONTACT MESSAGES
-- ==========================================

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    phone VARCHAR(30),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    source ENUM(
        'contact',
        'ask_our_team',
        'community',
        'help_centre',
        'other'
    ) DEFAULT 'contact',

    status ENUM(
        'unread',
        'read',
        'responded',
        'closed'
    ) DEFAULT 'unread',

    admin_response TEXT,
    responded_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL,

    FOREIGN KEY (responded_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 38. NOTIFICATIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    type ENUM(
        'order',
        'payment',
        'appointment',
        'training',
        'pet_inquiry',
        'pharmacy',
        'promotion',
        'account',
        'support',
        'general'
    ) DEFAULT 'general',

    related_id INT UNSIGNED DEFAULT NULL,
    action_url VARCHAR(500),
    is_read BOOLEAN DEFAULT FALSE,
    read_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_user_notifications (user_id, is_read),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 39. WEBSITE CONTENT
-- ==========================================

CREATE TABLE IF NOT EXISTS site_content (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_name VARCHAR(100) NOT NULL,
    section_key VARCHAR(150) NOT NULL,
    heading VARCHAR(250),
    subheading VARCHAR(250),
    content TEXT,
    image VARCHAR(255),
    video VARCHAR(500),
    button_text VARCHAR(100),
    button_url VARCHAR(500),
    sort_order INT UNSIGNED DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE (page_name, section_key),

    FOREIGN KEY (updated_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 40. HERO SLIDES
-- ==========================================

CREATE TABLE IF NOT EXISTS hero_slides (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    headline VARCHAR(200) NOT NULL,
    description VARCHAR(500),
    image VARCHAR(255) NOT NULL,
    mobile_image VARCHAR(255),
    primary_button_text VARCHAR(100),
    primary_button_url VARCHAR(500),
    secondary_button_text VARCHAR(100),
    secondary_button_url VARCHAR(500),

    text_alignment ENUM(
        'left',
        'center',
        'right'
    ) DEFAULT 'left',

    sort_order INT UNSIGNED DEFAULT 0,
    display_duration_ms INT UNSIGNED DEFAULT 5000,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- 41. TEAM MEMBERS
-- ==========================================

CREATE TABLE IF NOT EXISTS team_members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    full_name VARCHAR(150) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    biography TEXT,
    qualifications TEXT,
    specialisation VARCHAR(200),
    photo VARCHAR(255),
    email VARCHAR(191),
    linkedin_url VARCHAR(500),
    sort_order INT UNSIGNED DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 42. WEBSITE SETTINGS
-- ==========================================

CREATE TABLE IF NOT EXISTS site_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(150) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(100),
    description VARCHAR(255),
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (updated_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 43. AI CONVERSATIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS ai_conversations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    conversation_token VARCHAR(64) NOT NULL UNIQUE,
    title VARCHAR(200),

    status ENUM(
        'active',
        'resolved',
        'escalated',
        'closed'
    ) DEFAULT 'active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    closed_at DATETIME,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 44. AI MESSAGES
-- ==========================================

CREATE TABLE IF NOT EXISTS ai_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,

    sender ENUM(
        'user',
        'assistant',
        'staff'
    ) NOT NULL,

    message TEXT NOT NULL,
    intent VARCHAR(100),
    model_name VARCHAR(100),
    input_tokens INT UNSIGNED,
    output_tokens INT UNSIGNED,
    source_references TEXT,
    is_flagged BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_conversation_messages (
        conversation_id,
        created_at
    ),

    FOREIGN KEY (conversation_id)
        REFERENCES ai_conversations(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==========================================
-- 45. AI KNOWLEDGE BASE
-- ==========================================

CREATE TABLE IF NOT EXISTS ai_knowledge (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    knowledge_key VARCHAR(150) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    keywords TEXT,
    source_url VARCHAR(500),

    source_type ENUM(
        'faq',
        'website',
        'policy',
        'service',
        'product',
        'pet_care',
        'manual'
    ) DEFAULT 'manual',

    is_approved BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    approved_by INT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FULLTEXT INDEX idx_knowledge_search (
        title,
        content,
        keywords
    ),

    FOREIGN KEY (approved_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 46. AI HUMAN ESCALATIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS ai_escalations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    assigned_staff_id INT UNSIGNED DEFAULT NULL,
    customer_name VARCHAR(150),
    customer_email VARCHAR(191),
    customer_phone VARCHAR(30),
    reason VARCHAR(255) NOT NULL,
    conversation_summary TEXT,
    staff_response TEXT,

    priority ENUM(
        'low',
        'normal',
        'high',
        'urgent'
    ) DEFAULT 'normal',

    status ENUM(
        'pending',
        'assigned',
        'in_progress',
        'resolved',
        'closed'
    ) DEFAULT 'pending',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME,

    INDEX idx_escalation_status (status, priority),

    FOREIGN KEY (conversation_id)
        REFERENCES ai_conversations(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL,

    FOREIGN KEY (assigned_staff_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- ==========================================
-- 47. AI FEEDBACK
-- ==========================================

CREATE TABLE IF NOT EXISTS ai_feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    message_id INT UNSIGNED DEFAULT NULL,
    user_id INT UNSIGNED DEFAULT NULL,

    feedback_type ENUM(
        'helpful',
        'not_helpful'
    ) NOT NULL,

    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (conversation_id)
        REFERENCES ai_conversations(id)
        ON DELETE CASCADE,

    FOREIGN KEY (message_id)
        REFERENCES ai_messages(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- 48. ADMIN AUDIT LOGS
-- ==========================================

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(100) NOT NULL,
    record_id INT UNSIGNED DEFAULT NULL,
    description TEXT,
    old_values LONGTEXT,
    new_values LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_audit_module (module),
    INDEX idx_audit_date (created_at),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- INITIAL WEBSITE SETTINGS
-- ==========================================

INSERT IGNORE INTO site_settings
(setting_key, setting_value, setting_group, description)
VALUES
(
    'business_name',
    'brandenpets',
    'general',
    'Website and business name'
),
(
    'business_slogan',
    'Look Good, Feel Great',
    'general',
    'Proposed business slogan'
),
(
    'currency',
    'GHS',
    'general',
    'Website currency'
),
(
    'contact_email',
    '',
    'contact',
    'Business email address'
),
(
    'contact_phone',
    '',
    'contact',
    'Business phone number'
),
(
    'whatsapp_number',
    '',
    'contact',
    'Business WhatsApp number'
),
(
    'business_address',
    '',
    'contact',
    'Physical business location'
),
(
    'business_hours',
    '',
    'contact',
    'Business opening hours'
),
(
    'google_maps_embed_url',
    '',
    'contact',
    'Google Maps embedded location'
),
(
    'google_maps_directions_url',
    '',
    'contact',
    'Google Maps directions link'
),
(
    'instagram_url',
    '',
    'social',
    'Instagram page'
),
(
    'facebook_url',
    '',
    'social',
    'Facebook page'
),
(
    'tiktok_url',
    '',
    'social',
    'TikTok page'
),
(
    'delivery_enabled',
    '1',
    'shop',
    'Enable delivery'
),
(
    'pickup_enabled',
    '1',
    'shop',
    'Enable customer pickup'
),
(
    'default_delivery_fee',
    '',
    'shop',
    'Default delivery fee; configure before checkout'
),
(
    'appointment_confirmation_time',
    '',
    'appointments',
    'Expected appointment confirmation time'
),
(
    'holiday_deals_enabled',
    '0',
    'promotions',
    'Enable seasonal holiday deals'
),
(
    'maintenance_mode',
    '0',
    'general',
    'Enable website maintenance mode'
);

-- Optional demonstration data. Prices and stock are illustrative, not verified.
START TRANSACTION;
INSERT INTO categories (name,slug) SELECT 'Dog Food','dog-food' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='dog-food');
INSERT INTO categories (name,slug) SELECT 'Cat Food','cat-food' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='cat-food');
INSERT INTO categories (name,slug) SELECT 'Accessories','accessories' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='accessories');
INSERT INTO categories (name,slug) SELECT 'Grooming','grooming' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='grooming');
INSERT INTO categories (name,slug) SELECT 'Toys','toys' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='toys');
INSERT INTO categories (name,slug) SELECT 'Pet Wellness','pet-wellness' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='pet-wellness');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Adult Dog Dry Food 2kg','adult-dog-dry-food-2kg','DEMO-ADULT-DOG-DRY-FOOD-2KG',150,20,'active',1 FROM categories WHERE slug='dog-food' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='adult-dog-dry-food-2kg' OR sku='DEMO-ADULT-DOG-DRY-FOOD-2KG');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Puppy Dry Food 1kg','puppy-dry-food-1kg','DEMO-PUPPY-DRY-FOOD-1KG',95,15,'active',1 FROM categories WHERE slug='dog-food' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='puppy-dry-food-1kg' OR sku='DEMO-PUPPY-DRY-FOOD-1KG');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Adult Cat Dry Food 1kg','adult-cat-dry-food-1kg','DEMO-ADULT-CAT-DRY-FOOD-1KG',85,18,'active',1 FROM categories WHERE slug='cat-food' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='adult-cat-dry-food-1kg' OR sku='DEMO-ADULT-CAT-DRY-FOOD-1KG');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Adjustable Dog Collar','adjustable-dog-collar','DEMO-ADJUSTABLE-DOG-COLLAR',45,25,'active',1 FROM categories WHERE slug='accessories' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='adjustable-dog-collar' OR sku='DEMO-ADJUSTABLE-DOG-COLLAR');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Pet Feeding Bowl','pet-feeding-bowl','DEMO-PET-FEEDING-BOWL',55,20,'active',1 FROM categories WHERE slug='accessories' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='pet-feeding-bowl' OR sku='DEMO-PET-FEEDING-BOWL');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Soft Grooming Brush','soft-grooming-brush','DEMO-SOFT-GROOMING-BRUSH',40,15,'active',1 FROM categories WHERE slug='grooming' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='soft-grooming-brush' OR sku='DEMO-SOFT-GROOMING-BRUSH');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Rubber Chew Toy','rubber-chew-toy','DEMO-RUBBER-CHEW-TOY',35,25,'active',1 FROM categories WHERE slug='toys' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='rubber-chew-toy' OR sku='DEMO-RUBBER-CHEW-TOY');
INSERT INTO products (category_id,name,slug,sku,price,stock_quantity,status,is_featured) SELECT id,'Pet First Aid Kit (non-medicated)','pet-first-aid-kit-non-medicated','DEMO-PET-FIRST-AID-KIT-NON-MEDICATED',120,10,'active',1 FROM categories WHERE slug='pet-wellness' AND NOT EXISTS (SELECT 1 FROM products WHERE slug='pet-first-aid-kit-non-medicated' OR sku='DEMO-PET-FIRST-AID-KIT-NON-MEDICATED');
INSERT INTO services (name,slug,price,duration_minutes,is_featured,is_active) SELECT 'Basic Bath and Brush','basic-bath-and-brush',100,45,1,1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE slug='basic-bath-and-brush');
INSERT INTO services (name,slug,price,duration_minutes,is_featured,is_active) SELECT 'Full Grooming','full-grooming',200,90,1,1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE slug='full-grooming');
INSERT INTO services (name,slug,price,duration_minutes,is_featured,is_active) SELECT 'Basic Obedience Training','basic-obedience-training',150,60,1,1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE slug='basic-obedience-training');
INSERT INTO services (name,slug,price,duration_minutes,is_featured,is_active) SELECT 'Nail Trimming','nail-trimming',40,20,1,1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE slug='nail-trimming');
INSERT INTO faqs (category,question,answer,is_featured,is_active) SELECT 'General','How do I book a service?','Browse the Services page and sign in to request an appointment.',1,1 WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question='How do I book a service?');
INSERT INTO faqs (category,question,answer,is_featured,is_active) SELECT 'General','How do I enquire about a pet?','Open a pet listing and submit an enquiry.',1,1 WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question='How do I enquire about a pet?');
INSERT INTO faqs (category,question,answer,is_featured,is_active) SELECT 'General','Where can I view my orders?','Sign in and open your account dashboard.',1,1 WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question='Where can I view my orders?');
INSERT INTO faqs (category,question,answer,is_featured,is_active) SELECT 'General','How can I contact the team?','Use the contact form on the Contact page.',1,1 WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question='How can I contact the team?');
COMMIT;

-- Fill missing editorial fields on the supplied sample services.
UPDATE services SET short_description = COALESCE(NULLIF(short_description, ''), 'A gentle wash, brush and tidy for your pet.'),
    image = COALESCE(NULLIF(image, ''), 'assets/images/services/service-banner.jpg')
WHERE slug = 'basic-bath-and-brush';
UPDATE services SET short_description = COALESCE(NULLIF(short_description, ''), 'A full grooming session with brushing, bathing, drying and coat care.'),
    image = COALESCE(NULLIF(image, ''), 'assets/images/home/appointments.webp')
WHERE slug = 'full-grooming';
UPDATE services SET short_description = COALESCE(NULLIF(short_description, ''), 'Practice everyday cues and build communication with your pet.'),
    image = COALESCE(NULLIF(image, ''), 'assets/images/services/training-banner.jpg')
WHERE slug = 'basic-obedience-training';
UPDATE services SET short_description = COALESCE(NULLIF(short_description, ''), 'Request a nail trim and let the team know if your pet needs extra time.')
WHERE slug = 'nail-trimming';

INSERT IGNORE INTO site_content (page_name, section_key, heading, content, image)
VALUES ('home', 'home_story_description', 'Our story',
        'brandenpets brings everyday pet essentials and personalised care together. Browse the shop, request a grooming appointment or explore training and care resources.',
        'assets/images/home/our-story.jpg');

-- Rename the existing business setting when upgrading from the previous brand.
UPDATE site_settings SET setting_value = 'brandenpets'
WHERE setting_key = 'business_name'
  AND LOWER(REPLACE(REPLACE(setting_value, ' ', ''), '&amp;', '&'))
      IN (CONCAT('pets', '&', 'locks'), CONCAT('pets', 'and', 'locks'));

-- Update the previous brand in editorial text without changing links or media.
SET @previous_brand_pattern = CONCAT('(?i)(^|(?<=[^[:alnum:]_]))', 'pets', '([[:space:]]*(&amp;|&#38;|&)[[:space:]]*|[[:space:]]+and[[:space:]]+)', 'locks', '(?![[:alnum:]_])');
UPDATE site_content
SET heading = REGEXP_REPLACE(heading, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    subheading = REGEXP_REPLACE(subheading, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    content = REGEXP_REPLACE(content, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    button_text = REGEXP_REPLACE(button_text, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets')
WHERE CONCAT_WS(' ', heading, subheading, content, button_text) REGEXP (CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci);
UPDATE hero_slides
SET headline = REGEXP_REPLACE(headline, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    description = REGEXP_REPLACE(description, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    primary_button_text = REGEXP_REPLACE(primary_button_text, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets'),
    secondary_button_text = REGEXP_REPLACE(secondary_button_text, CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'brandenpets')
WHERE CONCAT_WS(' ', headline, description, primary_button_text, secondary_button_text) REGEXP (CONVERT(@previous_brand_pattern USING utf8mb4) COLLATE utf8mb4_unicode_ci);
