<?php

require_once __DIR__ . '/LoggingMiddleware.php';

class ErrorMiddleware
{
    public static function handle(Throwable $e): void
    {
        $status = match (true) {
            $e instanceof UnexpectedValueException => 401,
            $e instanceof DomainException => 403,
            $e instanceof InvalidArgumentException => 400,
            $e instanceof OutOfBoundsException => 404,
            default => 500
        };

        LoggingMiddleware::error('Application exception', [
            'type' => get_class($e),
            'status' => $status,
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]);

        Flight::json([
            'error' => $status === 500
                ? 'Internal server error'
                : $e->getMessage()
        ], $status);
    }
}