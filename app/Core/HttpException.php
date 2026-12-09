<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Thrown to stop the request with an HTTP error page (403, 404, 405, 429...).
 */
final class HttpException extends RuntimeException
{
    public const CSRF_MESSAGE = 'Your session expired or the form was submitted twice. Please go back and try again.';

    public function __construct(private int $statusCode, string $message = '')
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode), $statusCode);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request.',
            403 => 'You do not have permission to access this page.',
            404 => 'The page you are looking for could not be found.',
            405 => 'This action is not allowed for the requested page.',
            419 => self::CSRF_MESSAGE,
            429 => 'Too many attempts. Please wait a few minutes and try again.',
            default => 'Something went wrong on our side. Please try again later.',
        };
    }
}
