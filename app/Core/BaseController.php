<?php

class BaseController
{
    private LayoutServiceInterface $layoutService;

    public function __construct(LayoutServiceInterface $layoutService)
    {
        $this->layoutService = $layoutService;
    }

    public function render(string $view, array $data = [], ?string $layout = 'layouts/user/main.php'): void
    {
        $cleanView = ltrim($view, '/');
        $viewFile = VIEWS_PATH . '/pages/' . $cleanView;
        if (!is_file($viewFile)) {
            $viewFile = VIEWS_PATH . '/' . $cleanView;
        }

        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        $data = array_merge($this->layoutService->getLayoutData(), $data);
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

    public function renderNotFound(string $message = 'Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.'): void
    {
        http_response_code(404);
        $this->render('errors/404.php', [
            'pageTitle' => '404 - Không tìm thấy trang - ' . APP_NAME,
            'errorMessage' => $message,
        ]);
    }
}
