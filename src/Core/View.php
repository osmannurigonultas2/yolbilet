<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public function __construct(private string $directory)
    {
    }

    public function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        $file = $this->directory . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        if ($layout === '') {
            echo $content;
            return;
        }
        require $this->directory . '/' . $layout . '.php';
    }
}
