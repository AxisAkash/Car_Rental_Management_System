<?php
/**
 * Central error handling.
 *
 * - PHP warnings and notices become exceptions, so nothing fails silently.
 * - Uncaught exceptions are logged to storage/logs and the visitor sees a friendly
 *   error page (or a JSON message for fetch() calls). Details are shown only when
 *   APP_ENV is "development".
 */
class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $severity)) {
            return false; // silenced with @
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(Throwable $e): void
    {
        if ($e instanceof HttpException) {
            self::render($e->status(), $e->getMessage());
            return;
        }
        self::log($e);
        self::render(500, '', $e);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if ($error !== null && in_array($error['type'], $fatal, true)) {
            self::handleException(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
        }
    }

    public static function log(Throwable $e): void
    {
        $entry = sprintf(
            "[%s] %s: %s in %s:%d\nURL: %s %s\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            $_SERVER['REQUEST_URI'] ?? '',
            $e->getTraceAsString()
        );
        $dir = storage_path('logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!@error_log($entry, 3, $dir . '/app-' . date('Y-m') . '.log')) {
            error_log($entry); // fall back to the server's own error log
        }
    }

    public static function render(int $status, string $message = '', ?Throwable $e = null): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($status);
        }

        $defaults = [
            403 => 'Your account does not have access to this page.',
            404 => 'The link may be broken, or the page may have moved.',
            419 => 'Your session expired. Refresh the page and try again.',
            429 => 'Too many requests. Please wait a moment and try again.',
            500 => 'Please try again in a moment. If it keeps happening, let us know.',
        ];
        $message = $message !== '' ? $message : ($defaults[$status] ?? $defaults[500]);

        if (Request::wantsJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['success' => false, 'message' => $message]);
            return;
        }

        $view = in_array($status, [403, 404, 500], true) ? $status : ($status >= 500 ? 500 : 403);
        $debug = APP_DEBUG && $e !== null ? get_class($e) . ': ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')' : null;

        try {
            View::render('errors/' . $view, ['title' => 'Error ' . $status, 'message' => $message, 'debug' => $debug, 'pageType' => 'app']);
        } catch (Throwable $renderError) {
            // The layout itself failed (e.g. the database is down): print a bare page.
            echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
                . '<p style="font-family:sans-serif;padding:2rem">' . e($message) . ' <a href="' . e(url('/')) . '">Go home</a></p>';
        }
    }
}
