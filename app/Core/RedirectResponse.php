<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Redirect to an app route path (resolved with url()) or, via toUrl(), to a ready URL.
 */
final class RedirectResponse extends Response
{
    public function __construct(string $path, int $status = 302)
    {
        parent::__construct('', $status, ['Location' => url($path)]);
    }

    /** Redirect to a URL that is already complete (absolute URL or asset path). */
    public static function toUrl(string $url, int $status = 302): self
    {
        $response = new self('/', $status);
        $response->headers['Location'] = $url;
        return $response;
    }

    public function location(): string
    {
        return $this->headers['Location'];
    }
}
