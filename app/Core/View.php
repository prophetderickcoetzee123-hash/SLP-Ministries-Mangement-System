<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Render a view inside a layout. Usage: $view->render('dashboard/index', $data, 'app'); */
    public function render(string $view, array $data = [], string $layout = 'app'): void
    {
        $content = $this->partial($view, $data);

        $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout [{$layout}] not found.");
        }

        extract($data, EXTR_SKIP);
        $content = $content; // layout consumes $content
        require $layoutFile;
    }

    /** Render a partial/view and return its output as a string. */
    public function partial(string $view, array $data = []): string
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View [{$view}] not found at {$file}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
