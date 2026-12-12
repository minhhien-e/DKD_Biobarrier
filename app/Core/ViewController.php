<?php

abstract class ViewController
{
    protected function renderView(string $view, array $data, ?string $layout): void
    {
        $cleanView = ltrim($view, '/');
        $viewFile = VIEWS_PATH . '/pages/' . $cleanView;
        if (!is_file($viewFile)) {
            $viewFile = VIEWS_PATH . '/' . $cleanView;
        }

        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        $t = Translator::translate(...);
        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $pageContent = ob_get_clean();

        if ($layout !== null) {
            $layoutFile = VIEWS_PATH . '/' . ltrim($layout, '/');
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }

            ob_start();
            require $layoutFile;
            $content = ob_get_clean();
        } else {
            $content = $pageContent;
        }

        require VIEWS_PATH . '/index.php';
    }
}
