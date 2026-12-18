<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Carries per-field errors and the submitted input so the form can be re-displayed.
 */
final class ValidationException extends RuntimeException
{
    /** Fields never echoed back into a form. */
    private const SENSITIVE = ['password', 'confirm_password', 'current_password', 'new_password', Csrf::FIELD];

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed>  $input
     */
    public function __construct(private array $errors, private array $input = [])
    {
        parent::__construct('The submitted data is invalid.');
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed> Submitted input minus passwords and the CSRF token. */
    public function oldInput(): array
    {
        return array_diff_key($this->input, array_flip(self::SENSITIVE));
    }

    /** Convenience for services: fail on a single field. */
    public static function withMessage(string $field, string $message): self
    {
        return new self([$field => $message]);
    }
}
