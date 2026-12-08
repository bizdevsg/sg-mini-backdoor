<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Error API dengan code sendiri (UPPERCASE_SNAKE_CASE). Dirender oleh ApiErrorRenderer
 * ke format standar, jadi cukup dilempar dari controller, request, atau middleware.
 */
class ApiException extends HttpException
{
    /**
     * @param  array<string, mixed>|null  $details
     * @param  array<string, string>  $headers
     */
    public function __construct(
        int $status,
        public readonly string $errorCode,
        string $message,
        public readonly ?array $details = null,
        array $headers = [],
    ) {
        parent::__construct($status, $message, null, $headers);
    }
}
