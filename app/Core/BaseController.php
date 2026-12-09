<?php

class BaseController extends ViewController
{
    private LayoutServiceInterface $layoutService;

    public function __construct(LayoutServiceInterface $layoutService)
    {
        $this->layoutService = $layoutService;
    }

    public function render(string $view, array $data = [], ?string $layout = 'layouts/user/main.php'): void
    {
        $this->renderView($view, array_merge($this->layoutService->getLayoutData(), $data), $layout);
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
