<?php
/**
 * Base controller with helpers for rendering views and JSON.
 */
class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        View::render($view, $data, $layout);
    }

    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    protected function isAjax(): bool
    {
        return Request::wantsJson();
    }

    /** Stop the request with an error page, e.g. $this->abort(404). */
    protected function abort(int $status, string $message = ''): never
    {
        throw new HttpException($status, $message);
    }
}
