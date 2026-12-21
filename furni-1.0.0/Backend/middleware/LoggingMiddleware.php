<?php

class LoggingMiddleware
{
    private static float $startTime;
    private static string $requestId;

    public static function start(): void
    {
        self::$startTime = microtime(true);
        self::$requestId = bin2hex(random_bytes(8));

        header('X-Request-ID: ' . self::$requestId);

        register_shutdown_function([self::class, 'finish']);
    }

    public static function finish(): void
    {
        $status = http_response_code() ?: 200;

        $lastError = error_get_last();

        if ($lastError && in_array($lastError['type'], [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_COMPILE_ERROR,
            E_USER_ERROR
        ], true)) {
            $status = 500;
        }

        $user = null;

        if (class_exists('Flight', false)) {
            $user = Flight::get('user');
        }

        $context = [
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
            'path' => parse_url(
                $_SERVER['REQUEST_URI'] ?? '/',
                PHP_URL_PATH
            ),
            'status' => $status,
            'user_id' => $user['id'] ?? null,
            'role' => $user['role'] ?? 'guest',
            'duration_ms' => round(
                (microtime(true) - self::$startTime) * 1000,
                2
            )
        ];

        self::write('INFO', 'Request completed', $context);

        if ($status >= 400) {
            self::write('ERROR', 'Request failed', $context);
        }
    }

    public static function error(
        string $message,
        array $context = []
    ): void {
        self::write('ERROR', $message, $context);
    }

    private static function write(
        string $level,
        string $message,
        array $context = []
    ): void {
        $directory = __DIR__ . '/../logs';

        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }

        $entry = [
            'timestamp' => date('c'),
            'level' => $level,
            'request_id' => self::$requestId ?? null,
            'message' => $message,
            'context' => $context
        ];

        $file = $directory . '/' .
            ($level === 'ERROR' ? 'error.log' : 'info.log');

        $line = json_encode(
            $entry,
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE
        );

        if (file_put_contents(
            $file,
            $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        ) === false) {
            error_log('Unable to write FurniEra log.');
        }
    }
}