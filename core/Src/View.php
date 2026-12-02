<?php
namespace Src;

final class View
{
    public function __construct(private string $view = '', private array $data = []) {}

    public function render(string $view = '', array $data = []): string
    {
        $root = dirname(__DIR__, 2) . app()->settings->getViewsPath();
        $viewFile = $root . '/' . str_replace('.', '/', $view ?: $this->view) . '.php';
        $layout = $root . '/layouts/main.php';
        extract(array_merge($this->data, $data), EXTR_SKIP);

        $level = ob_get_level();
        ob_start();
        try {
            require $viewFile;
            $content = ob_get_clean();
            ob_start();
            require $layout;
            return ob_get_clean();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function __toString(): string
    {
        return $this->render();
    }
}
