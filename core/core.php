<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I supplied a PHP project with a shared bootstrap and wanted it to work both locally and after
 * deployment, so that I would not have to maintain separate versions of the code for each
 * environment.
 *
 * Code structure and execution:
 * I wrote the bootstrap to start the session, configure the session cookie and load the common
 * MVC classes, so that every request begins from the same secure and consistent setup. I
 * registered autoloading for controllers, actions and domain classes, so that classes load
 * automatically and I do not need to require each file by hand. I then supplied shared helpers
 * for routes, assets, escaping and request errors, so that this logic lives in one place and
 * stays consistent across the whole site.
 *
 * AI assistance:
 * I used AI to adjust the secure cookie detection for the configured HTTPS site URL, so that the
 * session cookie is marked secure when the deployed site runs over HTTPS but still works on my
 * local setup.
 *
 * Source comparison:
 * Approximately 60% of this file is my own work and 40% was done with AI assistance. The
 * bootstrap structure, autoloading and shared helpers are mine, while the AI contributed the
 * secure cookie detection adjustment.
 */
require_once __DIR__ . '/config.php';

// Configure and start the session
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $secure = parse_url(BASE_URL, PHP_URL_SCHEME) === 'https' || !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_name('petsandlocks_session');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Load core files
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/base_class.php';
require_once __DIR__ . '/base_controller.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/router.php';

// Apply security headers
Security::headers();

// Automatically load classes, controllers and actions
spl_autoload_register(function ($className) {

    $fileName = preg_replace(
        '/([a-z0-9])([A-Z])/',
        '$1_$2',
        $className
    );

    $fileName = strtolower($fileName) . '.php';

    $folders = [
        ROOT_PATH . '/class/',
        ROOT_PATH . '/controller/',
        ROOT_PATH . '/action/'
    ];

    foreach ($folders as $folder) {

        $file = $folder . $fileName;

        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Generate a website URL
function url($page = 'home', $params = [])
{
    $query = array_merge($params, ['page' => $page]);

    return BASE_URL . '/?' . http_build_query($query);
}

// Generate an asset URL
function asset($path)
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

// Escape output
function e($value)
{
    return Security::escape($value);
}

// Retrieve and remove a temporary message
function flash($type)
{
    $message = $_SESSION['flash'][$type] ?? null;

    unset($_SESSION['flash'][$type]);

    return $message;
}

// Keep API failures machine-readable while retaining ordinary browser responses.
function expectsJson()
{
    return stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function requestError($message, $status)
{
    http_response_code($status);
    if (expectsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message]);
        exit;
    }
    exit($message);
}
