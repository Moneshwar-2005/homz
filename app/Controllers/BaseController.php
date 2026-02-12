<?php

abstract class BaseController
{
    /**
     * Render a view.
     * 
     * @param string $view Path to the view file (e.g., 'auth.login')
     * @param array $data Data to pass to the view
     * @param string|null $layout Layout to use (optional, null for no layout)
     */
    protected function render(string $view, array $data = [], ?string $layout = 'app')
    {
        // Automatically inject user data into all views
        $data['auth'] = [
            'check' => Auth::check(),
            'user' => Auth::user(),
            'id' => Auth::id(),
            'role' => Auth::role()
        ];

        view($view, $data, $layout);
    }

    /**
     * Get the authenticated user ID.
     */
    protected function userId(): ?int
    {
        return Auth::id();
    }

    /**
     * Get the authenticated user object.
     */
    protected function user()
    {
        return Auth::user();
    }

    /**
     * Send a JSON response.
     * 
     * @param mixed $data Data to encode as JSON
     * @param int $status HTTP status code
     */
    protected function jsonResponse($data, int $status = 200)
    {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    /**
     * Redirect to a URL.
     * 
     * @param string $url The URL to redirect to
     */
    protected function redirect(string $url)
    {
        redirect($url);
    }

    /**
     * Helper to get POST data.
     * 
     * @param string|null $key Specific key to get, or null for all
     * @param mixed $default Default value if key is not set
     */
    protected function request(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }

    /**
     * Helper to get GET data.
     * 
     * @param string|null $key Specific key to get, or null for all
     * @param mixed $default Default value if key is not set
     */
    protected function query(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }
}
