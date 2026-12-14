<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I configured my Paystack test credentials in XAMPP and tested checkout locally, so that I
 * could confirm the payment flow worked end to end without using real money.
 *
 * Code structure and execution:
 * I designed this configuration so that the same application runs in both development and
 * hosting without code changes. I made it read the public base URL, the database connection
 * values and the private storage path from environment variables, so that secrets and
 * environment-specific settings stay out of the source code and are not exposed if the code is
 * shared. I made the payment mode select the matching keys and determine which environment the
 * gateway accepts, so that test keys can never be used for live payments by accident, and live
 * keys are only used when the site is deliberately switched to live mode.
 *
 * AI assistance:
 * I used AI to add the configuration for separate test and live keys, the database credentials
 * and the private file storage, so that each of these settings was cleanly separated and kept
 * out of the code.
 *
 * Source comparison:
 * Approximately 60% of this file is my own work and 40% was done with AI assistance. The
 * overall configuration design and my local testing are mine, while the AI contributed the
 * separate key, database and storage settings.
 */
// Application settings
define('APP_NAME', 'brandenpets');
define('BASE_URL', rtrim(getenv('PETSLOCKS_BASE_URL') ?: 'http://localhost/petsandlocks', '/'));
define('ROOT_PATH', dirname(__DIR__));

// Set PETSLOCKS_BASE_URL to the public HTTPS URL in hosting configuration.
// PHP requires mysqli with mysqlnd, mbstring, curl, fileinfo, and sessions.
// Import database/database.sql into the schema named by PETSLOCKS_DB_NAME.
// Review the sample catalogue and configure delivery fees in the admin dashboard.
// Database settings
define('DB_HOST', getenv('PETSLOCKS_DB_HOST') ?: 'localhost');
define('DB_PORT', (int) (getenv('PETSLOCKS_DB_PORT') ?: 3306));
define('DB_SOCKET', getenv('PETSLOCKS_DB_SOCKET') ?: null);
define('DB_NAME', getenv('PETSLOCKS_DB_NAME') ?: 'petsandlocks_db');
define('DB_USER', getenv('PETSLOCKS_DB_USER') ?: 'root');
define('DB_PASS', getenv('PETSLOCKS_DB_PASSWORD') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Application environment
define('APP_ENV', getenv('PETSLOCKS_APP_ENV') ?: 'production');

// Application timezone
date_default_timezone_set('Africa/Accra');

// Error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}
// Email configuration
define('MAIL_FROM_ADDRESS', getenv('PETSLOCKS_MAIL_FROM_ADDRESS') ?: '');
define('MAIL_FROM_NAME', 'brandenpets');

// ==========================================
// PAYSTACK CONFIGURATION
// Set PAYSTACK_MODE and matching mode-specific keys on the server.
// Register PAYSTACK_WEBHOOK_URL in the same Paystack environment.
// Assign approve_pharmacy only to an active staff account whose credentials the business has verified.
// Set PETSLOCKS_PRIVATE_UPLOAD_PATH to a directory outside the HTTP document root.
// ==========================================

define('PAYSTACK_MODE', getenv('PAYSTACK_MODE') ?: 'test');
$paystackPrefix = in_array(PAYSTACK_MODE, ['test', 'live'], true)
    ? 'PAYSTACK_' . strtoupper(PAYSTACK_MODE)
    : null;
define('PAYSTACK_PUBLIC_KEY', $paystackPrefix
    ? (getenv($paystackPrefix . '_PUBLIC_KEY') ?: getenv('PAYSTACK_PUBLIC_KEY') ?: '')
    : '');
define('PAYSTACK_SECRET_KEY', $paystackPrefix
    ? (getenv($paystackPrefix . '_SECRET_KEY') ?: getenv('PAYSTACK_SECRET_KEY') ?: '')
    : '');
define('PAYSTACK_WEBHOOK_SECRET', $paystackPrefix
    ? (getenv($paystackPrefix . '_WEBHOOK_SECRET') ?: '')
    : '');

define('PAYSTACK_BASE_URL',
    'https://api.paystack.co'
);

define('PAYSTACK_CURRENCY', 'GHS');

define('PAYSTACK_CALLBACK_URL',
    BASE_URL . '/?page=payment_verify'
);

define('PAYSTACK_WEBHOOK_URL',
    BASE_URL . '/?page=payment_webhook'
);

// File upload configuration
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

// Private files must remain outside the public web root.
define(
    'PRIVATE_UPLOAD_PATH',
    getenv('PETSLOCKS_PRIVATE_UPLOAD_PATH')
        ?: dirname(dirname(ROOT_PATH))
            . '/petsandlocks_private'
);

define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024);
define('MAX_DOCUMENT_SIZE', 5 * 1024 * 1024);

