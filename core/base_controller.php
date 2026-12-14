<?php

require_once __DIR__ . '/config.php';

class BaseController
{
    // Load a view
    protected function view($view, $data = [], $layout = 'main')
    {
        $viewFile = ROOT_PATH . '/views/' . $view . '.php';

        if (!is_file($viewFile)) {
            http_response_code(404);
            requestError('Page not found.', 404);
        }

        extract($data, EXTR_SKIP);

        if ($layout === null) {
            require $viewFile;
            return;
        }

        $layoutFile = ROOT_PATH . '/views/layouts/' . $layout . '.php';

        if (!is_file($layoutFile)) {
            throw new RuntimeException('Layout not found.');
        }

        ob_start();

        require $viewFile;

        $content = ob_get_clean();

        require $layoutFile;
    }

    // Redirect to another page
    protected function redirect($path = '')
    {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
        exit;
    }

    // Return a JSON response
    protected function json($data, $status = 200)
    {
        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($data);

        exit;
    }

    // Store a temporary feedback message
    protected function flash($type, $message)
    {
        $_SESSION['flash'][$type] = $message;
    }

    // Check whether a request uses POST
    protected function isPost()
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // Reject requests that are not POST
    protected function requirePost()
    {
        if (!$this->isPost()) {
            http_response_code(405);
            header('Allow: POST');
            requestError('Method not allowed.', 405);
        }
    }
}
