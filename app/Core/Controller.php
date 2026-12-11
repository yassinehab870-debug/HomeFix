<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller: thin helpers for rendering views and redirecting with flash messages.
 * Controllers hold no SQL and no business rules; they call services.
 */
abstract class Controller
{
    public function __construct(protected View $view, protected Session $session)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], ?string $layout = 'dashboard', int $status = 200): Response
    {
        return new Response($this->view->render($template, $data, $layout), $status);
    }

    protected function redirect(string $path, ?string $success = null, ?string $error = null): RedirectResponse
    {
        if ($success !== null) {
            $this->session->flash('success', $success);
        }
        if ($error !== null) {
            $this->session->flash('error', $error);
        }
        return new RedirectResponse($path);
    }

    /** Back to the previous page of this site, or to $fallback. */
    protected function back(
        Request $request,
        string $fallback,
        ?string $success = null,
        ?string $error = null
    ): RedirectResponse {
        $response = $this->redirect($fallback, $success, $error);
        $referer = $request->sameOriginReferer();

        return $referer === null ? $response : RedirectResponse::toUrl($referer);
    }
}
