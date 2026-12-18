<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Renders PHP templates from app/Views, optionally wrapped in a layout.
 *
 * Templates get their data as local variables and must escape output with e().
 * The layout receives the rendered page as $content plus the same data.
 */
final class View
{
    /** @var array<string, callable(): array<string, mixed>> */
    private array $composers = [];

    public function __construct(private string $viewsPath)
    {
    }

    /**
     * Register a view composer: a callable that supplies shared data (current user, menu,
     * notifications) every time the given template or layout is rendered.
     *
     * @param callable(): array<string, mixed> $composer
     */
    public function composer(string $template, callable $composer): void
    {
        $this->composers[$template] = $composer;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->renderFile($template, $this->compose($template, $data));
        if ($layout === null) {
            return $content;
        }
        $layoutName = 'layouts/' . $layout;
        return $this->renderFile($layoutName, $this->compose($layoutName, $data + ['content' => $content]));
    }

    /**
     * Explicit data wins over composed data.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function compose(string $template, array $data): array
    {
        return isset($this->composers[$template]) ? $data + ($this->composers[$template])() : $data;
    }

    /** Render a partial from inside a template: $this->partial('partials/flash', [...]). */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($template, $data);
    }

    public function exists(string $template): bool
    {
        return is_file($this->path($template));
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->path($template);
        if (!is_file($file)) {
            throw new RuntimeException("View '{$template}' not found.");
        }
        $level = ob_get_level();
        ob_start();
        try {
            (function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })->call($this, $file, $data);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
        return (string) ob_get_clean();
    }

    private function path(string $template): string
    {
        if (str_contains($template, '..')) {
            throw new RuntimeException('Invalid view name.');
        }
        return $this->viewsPath . '/' . $template . '.php';
    }
}
