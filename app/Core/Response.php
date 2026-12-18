<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP response value object. Controllers return one; the front controller sends it.
 */
class Response
{
    /**
     * Sent with every page (Checkpoint 8). Scripts only from this site (no inline JS, D14);
     * inline style attributes and Google Fonts are allowed because the Phase 1 markup uses them.
     * nosniff, X-Frame-Options and Referrer-Policy come from .htaccess for every file.
     */
    public const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; "
            . "form-action 'self'; frame-ancestors 'self'",
    ];

    /** @param array<string, string> $headers */
    public function __construct(
        protected string $body = '',
        protected int $status = 200,
        protected array $headers = []
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public function body(): string
    {
        return $this->body;
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function withHeader(string $name, string $value): static
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            if (!isset($this->headers['Content-Type'])) {
                header('Content-Type: text/html; charset=UTF-8');
            }
            foreach ($this->headers + self::SECURITY_HEADERS as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo $this->body;
    }
}
