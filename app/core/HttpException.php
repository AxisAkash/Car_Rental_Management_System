<?php
/**
 * Thrown to stop a request with an HTTP error page (403, 404, ...).
 * The ErrorHandler turns it into the matching error page or JSON response.
 */
class HttpException extends RuntimeException
{
    public function __construct(private int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public function status(): int
    {
        return $this->status;
    }
}
